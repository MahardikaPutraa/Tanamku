<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

class MidtransService
{
    public function isConfigured(): bool
    {
        return ! empty(config('services.midtrans.server_key'))
            && ! empty(config('services.midtrans.client_key'));
    }

    public function isProduction(): bool
    {
        return (bool) config('services.midtrans.is_production', false);
    }

    public function clientKey(): ?string
    {
        return config('services.midtrans.client_key');
    }

    public function snapJsUrl(): string
    {
        return $this->isProduction()
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';
    }

    private function snapApiUrl(): string
    {
        return $this->isProduction()
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }

    private function coreApiBaseUrl(): string
    {
        return $this->isProduction()
            ? 'https://api.midtrans.com/v2'
            : 'https://api.sandbox.midtrans.com/v2';
    }

    /**
     * Buat Snap Token Midtrans untuk satu pesanan (atau grup pesanan) dan simpan ke database.
     */
    public function createSnapToken(Order $order, bool $forceNew = false): string
    {
        if (! $forceNew && ! empty($order->snap_token) && $order->payment_status === 'pending') {
            return $order->snap_token;
        }

        if (! empty($order->midtrans_order_id) && ! $forceNew) {
            $grouped = Order::where('midtrans_order_id', $order->midtrans_order_id)->get();
            if ($grouped->count() > 1) {
                return $this->createSnapTokenForOrders($grouped, $forceNew);
            }
        }

        return $this->createSnapTokenForOrders(collect([$order]), $forceNew);
    }

    /**
     * Buat satu Snap Token Midtrans gabungan untuk beberapa pesanan (multi-toko).
     */
    public function createSnapTokenForOrders(Collection $orders, bool $forceNew = false): string
    {
        if (! $this->isConfigured()) {
            throw new \RuntimeException('Kredensial Midtrans belum dikonfigurasi.');
        }

        $first = $orders->first();
        if (! $first) {
            throw new \RuntimeException('Tidak ada pesanan untuk dibayar.');
        }

        if (! $forceNew && ! empty($first->snap_token) && $first->payment_status === 'pending') {
            return $first->snap_token;
        }

        $orders->each(fn (Order $o) => $o->loadMissing(['items', 'buyer', 'store']));

        $midtransOrderId = ($orders->count() > 1 ? 'TMK-GRP-' . now()->format('YmdHis') : $first->kode_pesanan . '-' . now()->format('His'));
        $grossAmount = (int) round((float) $orders->sum('total_harga'));

        $itemDetails = $orders->flatMap(function (Order $order) {
            $items = $order->items->map(function ($item) {
                return [
                    'id' => (string) $item->plant_id,
                    'price' => (int) round((float) $item->harga_satuan),
                    'quantity' => (int) $item->jumlah,
                    'name' => mb_substr($item->nama_produk, 0, 50),
                ];
            });

            if ((float) $order->ongkir > 0) {
                $items->push([
                    'id' => 'ONGKIR-' . $order->id,
                    'price' => (int) round((float) $order->ongkir),
                    'quantity' => 1,
                    'name' => mb_substr('Ongkir ' . ($order->layanan_kurir ?: 'Ekspedisi'), 0, 50),
                ]);
            }

            return $items;
        })->values()->all();

        $payload = [
            'transaction_details' => [
                'order_id' => $midtransOrderId,
                'gross_amount' => $grossAmount,
            ],
            'item_details' => $itemDetails,
            'customer_details' => [
                'first_name' => mb_substr($first->nama_penerima, 0, 50),
                'email' => $first->buyer?->email ?? 'pembeli@tanamku.test',
                'phone' => $first->no_hp,
            ],
            'callbacks' => [
                'finish' => route('orders.show', $first),
            ],
        ];

        $response = Http::withBasicAuth((string) config('services.midtrans.server_key'), '')
            ->acceptJson()
            ->timeout(15)
            ->post($this->snapApiUrl(), $payload);

        if (! $response->successful() || empty($response->json('token'))) {
            $msg = $response->json('error_messages.0') ?? $response->json('status_message') ?? 'Gagal membuat transaksi Midtrans.';
            throw new \RuntimeException($msg);
        }

        $token = (string) $response->json('token');

        Order::whereIn('id', $orders->pluck('id'))->update([
            'midtrans_order_id' => $midtransOrderId,
            'snap_token' => $token,
            'payment_status' => 'pending',
        ]);

        $orders->each(function (Order $o) use ($midtransOrderId, $token) {
            $o->midtrans_order_id = $midtransOrderId;
            $o->snap_token = $token;
            $o->payment_status = 'pending';
        });

        return $token;
    }

    /**
     * Verifikasi SHA-512 signature webhook dari Midtrans.
     */
    public function verifySignature(string $orderId, string $statusCode, string $grossAmount, string $signatureKey): bool
    {
        if ($signatureKey === '') {
            return false;
        }

        $keys = array_filter([
            (string) config('services.midtrans.signature_key'),
            (string) config('services.midtrans.server_key'),
        ]);

        foreach ($keys as $secret) {
            $expected = hash('sha512', $orderId . $statusCode . $grossAmount . $secret);
            if (hash_equals($expected, $signatureKey)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Terapkan payload status transaksi Midtrans ke model Order.
     */
    public function applyNotification(Order $order, array $payload): Order
    {
        $transactionStatus = (string) ($payload['transaction_status'] ?? '');
        $fraudStatus = $payload['fraud_status'] ?? null;

        $paymentStatus = match ($transactionStatus) {
            'capture' => $fraudStatus === 'challenge' ? 'pending' : 'paid',
            'settlement' => 'paid',
            'pending' => 'pending',
            'deny', 'cancel' => 'failed',
            'expire' => 'expired',
            default => $order->payment_status ?: 'pending',
        };

        $updates = ['payment_status' => $paymentStatus];

        if ($paymentStatus === 'paid' && is_null($order->paid_at)) {
            $updates['paid_at'] = now();
        }

        $order->update($updates);

        return $order->fresh();
    }

    /**
     * Sinkronisasi status transaksi langsung dari Midtrans API (berguna saat testing lokal / fallback webhook).
     */
    public function syncOrderStatus(Order $order): Order
    {
        if (! $this->isConfigured() || empty($order->midtrans_order_id)) {
            return $order;
        }

        $response = Http::withBasicAuth((string) config('services.midtrans.server_key'), '')
            ->acceptJson()
            ->timeout(15)
            ->get($this->coreApiBaseUrl() . '/' . urlencode($order->midtrans_order_id) . '/status');

        if (! $response->successful()) {
            return $order;
        }

        $data = $response->json();
        if (is_array($data) && isset($data['transaction_status'])) {
            $grouped = Order::where('midtrans_order_id', $order->midtrans_order_id)->get();
            foreach ($grouped as $itemOrder) {
                $this->applyNotification($itemOrder, $data);
            }

            return $order->fresh();
        }

        return $order;
    }
}
