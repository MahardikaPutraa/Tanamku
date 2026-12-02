<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\MidtransService;
use Illuminate\Http\Request;

class MidtransController extends Controller
{
    /**
     * Webhook notification dari Midtrans.
     */
    public function callback(Request $request, MidtransService $midtrans)
    {
        $orderId = (string) $request->input('order_id', '');
        $statusCode = (string) $request->input('status_code', '');
        $grossAmount = (string) $request->input('gross_amount', '');
        $signatureKey = (string) $request->input('signature_key', '');

        if (! $midtrans->verifySignature($orderId, $statusCode, $grossAmount, $signatureKey)) {
            return response()->json(['message' => 'Invalid signature'], 403);
        }

        $orders = Order::where('midtrans_order_id', $orderId)->get();
        if ($orders->isEmpty()) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        foreach ($orders as $order) {
            $midtrans->applyNotification($order, $request->all());
        }

        return response()->json(['message' => 'OK']);
    }

    /**
     * Buat atau ambil ulang Snap Token untuk pesanan milik pembeli.
     */
    public function createToken(Order $order, MidtransService $midtrans)
    {
        abort_if($order->buyer_id !== auth()->id(), 403);

        if ($order->status === 'batal' || $order->isPaid()) {
            return response()->json(['message' => 'Pesanan tidak dapat dibayar ulang.'], 422);
        }

        try {
            $forceNew = in_array($order->payment_status, ['failed', 'expired'], true);
            $token = $midtrans->createSnapToken($order, $forceNew);

            return response()->json(['snap_token' => $token]);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * Sinkronisasi status pembayaran langsung dari Midtrans API.
     */
    public function syncStatus(Request $request, Order $order, MidtransService $midtrans)
    {
        abort_if($order->buyer_id !== auth()->id(), 403);

        $updated = $midtrans->syncOrderStatus($order);

        if ($request->expectsJson()) {
            return response()->json([
                'payment_status' => $updated->payment_status,
                'payment_status_label' => $updated->payment_status_label,
            ]);
        }

        $message = $updated->isPaid()
            ? 'Pembayaran berhasil diverifikasi: Lunas.'
            : 'Status pembayaran saat ini: ' . $updated->payment_status_label . '.';

        return back()->with($updated->isPaid() ? 'success' : 'info', $message);
    }
}
