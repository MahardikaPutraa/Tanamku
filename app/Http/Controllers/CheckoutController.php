<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Order;
use App\Models\Plant;
use App\Models\Store;
use App\Services\MidtransService;
use App\Services\ShippingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CheckoutController extends Controller
{
    /**
     * Form checkout untuk satu toko.
     */
    public function create(Request $request, Store $store, MidtransService $midtrans)
    {
        abort_if(! $store->isAktif(), 404);

        if (! auth()->user()->hasVerifiedEmail()) {
            return redirect()->route('verification.notice')
                ->with('error', 'Silakan verifikasi email Anda terlebih dahulu sebelum melakukan checkout.');
        }

        $selectedIds = array_values(array_filter(array_map('intval', (array) $request->input('items', []))));
        $items = $this->itemKeranjang($store, $selectedIds);

        if ($items->isEmpty()) {
            return redirect()->route('carts.index')
                ->with('error', 'Pilih minimal satu produk di keranjang untuk checkout.');
        }

        $user = auth()->user();
        $total = $items->sum(fn (CartItem $item) => $item->subtotal);
        $midtransSiap = $midtrans->isConfigured();
        $shipping = ShippingService::daftarKurirUntukToko(
            $store,
            (int) $items->sum('jumlah'),
            $user->latitude,
            $user->longitude
        );
        $opsiKurir = $shipping['kurir'];
        $jarakKm = $shipping['jarak_km'];

        return view('checkout.create', compact('store', 'items', 'total', 'user', 'midtransSiap', 'opsiKurir', 'jarakKm'));
    }

    /**
     * Buat pesanan, kurangi stok, hapus item terpilih dari keranjang,
     * lalu arahkan ke halaman pesanan (Midtrans Snap).
     */
    public function store(Request $request, Store $store, MidtransService $midtrans)
    {
        abort_if(! $store->isAktif(), 403, 'Toko ini belum aktif.');

        if (! auth()->user()->hasVerifiedEmail()) {
            return redirect()->route('verification.notice')
                ->with('error', 'Silakan verifikasi email Anda terlebih dahulu sebelum melakukan checkout.');
        }

        $selectedIds = array_values(array_filter(array_map('intval', (array) $request->input('items', []))));
        $items = $this->itemKeranjang($store, $selectedIds);

        if ($items->isEmpty()) {
            return redirect()->route('carts.index')
                ->with('error', 'Pilih minimal satu produk di keranjang untuk checkout.');
        }

        $metodeBoleh = match ($store->metode_serah) {
            'ambil' => ['ambil'],
            'kirim' => ['kirim'],
            default => ['ambil', 'kirim'],
        };

        $isAmbil = $request->input('metode_serah') === 'ambil';

        $data = $request->validate([
            'nama_penerima' => ['required', 'string', 'max:100'],
            'no_hp' => ['required', 'string', 'max:20', 'regex:/^[0-9\+\-\s]{8,20}$/'],
            'alamat' => [$isAmbil ? 'nullable' : 'required', 'string', $isAmbil ? 'max:500' : 'min:10', 'max:500'],
            'patokan' => ['nullable', 'string', 'max:255'],
            'latitude' => [$isAmbil ? 'nullable' : 'required', 'numeric', 'between:-90,90'],
            'longitude' => [$isAmbil ? 'nullable' : 'required', 'numeric', 'between:-180,180'],
            'metode_serah' => ['required', 'in:' . implode(',', $metodeBoleh)],
            'kurir' => [$isAmbil ? 'nullable' : 'required', 'in:jne,jnt,sicepat,instan'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'no_hp.regex' => 'Nomor HP hanya boleh berisi angka, spasi, tanda + atau -.',
            'alamat.required' => 'Alamat pengiriman wajib diisi untuk pesanan yang dikirim.',
            'alamat.min' => 'Alamat pengiriman terlalu pendek, minimal 10 karakter.',
            'latitude.required' => 'Silakan tentukan titik alamat Anda di peta untuk menghitung ongkos kirim.',
            'longitude.required' => 'Silakan tentukan titik alamat Anda di peta untuk menghitung ongkos kirim.',
            'metode_serah.in' => 'Metode penyerahan tidak tersedia di toko ini.',
            'kurir.required' => 'Pilih kurir pengiriman terlebih dahulu.',
        ]);

        $metodePembayaran = 'midtrans';
        $totalItemQty = (int) $items->sum('jumlah');
        $buyerLat = isset($data['latitude']) ? (float) $data['latitude'] : null;
        $buyerLng = isset($data['longitude']) ? (float) $data['longitude'] : null;
        $jarakKm = null;

        if ($isAmbil) {
            $kurirKode = 'ambil';
            $layananKurir = 'Ambil di Toko';
            $ongkir = 0;
        } else {
            $shipping = ShippingService::daftarKurirUntukToko($store, $totalItemQty, $buyerLat, $buyerLng);
            $jarakKm = $shipping['jarak_km'];
            $kurirDipilih = $data['kurir'] ?? 'jne';
            $kurirInfo = $shipping['kurir'][$kurirDipilih] ?? $shipping['kurir']['jne'];

            if (empty($kurirInfo['available'])) {
                return back()->with('error', $kurirInfo['reason'] ?? 'Kurir tidak tersedia untuk jarak Anda.')->withInput();
            }

            $kurirKode = $kurirInfo['kode'];
            $layananKurir = $kurirInfo['nama'] . ' (' . $kurirInfo['estimasi'] . ')';
            $ongkir = $kurirInfo['tarif'];
        }

        $alamatFinal = $isAmbil
            ? (! empty($data['alamat']) ? $data['alamat'] : ('Ambil di toko (' . $store->nama_toko . ' - ' . $store->alamat . ', ' . $store->kota . ')'))
            : $data['alamat'];

        try {
            $order = DB::transaction(function () use ($items, $store, $data, $alamatFinal, $metodePembayaran, $kurirKode, $layananKurir, $ongkir, $buyerLat, $buyerLng, $jarakKm) {
                // Kunci baris produk dan validasi stok terkini secara atomik (mencegah race condition)
                foreach ($items as $item) {
                    $plant = Plant::whereKey($item->plant_id)->lockForUpdate()->first();

                    if (! $plant || ! $plant->is_active) {
                        throw new \RuntimeException(($item->plant->nama ?? 'Produk') . ' sudah tidak dijual.');
                    }

                    if ($item->jumlah > $plant->stok) {
                        throw new \RuntimeException('Stok ' . $plant->nama . ' tersisa ' . $plant->stok . ' unit.');
                    }
                }

                $total = $items->sum(fn (CartItem $item) => $item->subtotal) + $ongkir;

                $order = Order::create([
                    'buyer_id' => auth()->id(),
                    'store_id' => $store->id,
                    'nama_penerima' => $data['nama_penerima'],
                    'no_hp' => $data['no_hp'],
                    'alamat' => $alamatFinal,
                    'patokan' => $data['patokan'] ?? null,
                    'latitude' => $buyerLat,
                    'longitude' => $buyerLng,
                    'metode_serah' => $data['metode_serah'],
                    'metode_pembayaran' => $metodePembayaran,
                    'kurir' => $kurirKode,
                    'layanan_kurir' => $layananKurir,
                    'ongkir' => $ongkir,
                    'jarak_km' => $jarakKm,
                    'catatan' => $data['catatan'] ?? null,
                    'total_harga' => $total,
                    'status' => 'baru',
                    'payment_status' => 'unpaid',
                ]);

                foreach ($items as $item) {
                    $order->items()->create([
                        'plant_id' => $item->plant_id,
                        'nama_produk' => $item->plant->nama,
                        'harga_satuan' => $item->plant->harga,
                        'jumlah' => $item->jumlah,
                        'subtotal' => $item->subtotal,
                    ]);

                    // Stok dikurangi secara aman di dalam lock transaksi
                    Plant::whereKey($item->plant_id)->decrement('stok', $item->jumlah);
                }

                // Kosongkan keranjang khusus toko ini saja.
                CartItem::where('user_id', auth()->id())
                    ->whereIn('id', $items->pluck('id'))
                    ->delete();

                return $order;
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

        // Simpan data kontak terakhir ke profil pembeli (alamat hanya jika dikirim).
        $updateProfil = ['no_hp' => $data['no_hp']];
        if (! $isAmbil && ! empty($data['alamat'])) {
            $updateProfil['alamat'] = $data['alamat'];
            $updateProfil['patokan'] = $data['patokan'] ?? null;
            $updateProfil['latitude'] = $buyerLat;
            $updateProfil['longitude'] = $buyerLng;
        }
        auth()->user()->update($updateProfil);

        if ($midtrans->isConfigured()) {
            try {
                $midtrans->createSnapToken($order);

                return redirect()
                    ->route('orders.show', $order)
                    ->with('success', 'Pesanan ' . $order->kode_pesanan . ' dibuat. Silakan selesaikan pembayaran.');
            } catch (\RuntimeException $e) {
                return redirect()
                    ->route('orders.show', $order)
                    ->with('error', 'Pesanan dibuat, tetapi gagal menyiapkan pembayaran: ' . $e->getMessage());
            }
        }

        return redirect()
            ->route('orders.show', $order)
            ->with('success', 'Pesanan ' . $order->kode_pesanan . ' dibuat. Silakan selesaikan pembayaran.');
    }

    /**
     * Form checkout gabungan (multi-toko) dari keranjang.
     */
    public function createMulti(Request $request, MidtransService $midtrans)
    {
        if (! auth()->user()->hasVerifiedEmail()) {
            return redirect()->route('verification.notice')
                ->with('error', 'Silakan verifikasi email Anda terlebih dahulu sebelum melakukan checkout.');
        }

        $selectedIds = array_values(array_filter(array_map('intval', (array) $request->input('items', []))));

        $items = CartItem::with(['plant.store'])
            ->where('user_id', auth()->id())
            ->when(! empty($selectedIds), fn ($q) => $q->whereIn('id', $selectedIds))
            ->get()
            ->filter(fn (CartItem $item) => $item->plant
                && $item->plant->is_active
                && $item->plant->store
                && $item->plant->store->isAktif());

        if ($items->isEmpty()) {
            return redirect()->route('carts.index')
                ->with('error', 'Pilih minimal satu produk di keranjang untuk checkout.');
        }

        $perToko = $items->groupBy(fn (CartItem $item) => $item->plant->store_id);
        $user = auth()->user();
        $shippingPerToko = $perToko->map(fn ($storeItems) => ShippingService::daftarKurirUntukToko(
            $storeItems->first()->plant->store,
            (int) $storeItems->sum('jumlah'),
            $user->latitude,
            $user->longitude
        ));
        $kurirPerToko = $shippingPerToko->map(fn ($s) => $s['kurir']);
        $jarakPerToko = $shippingPerToko->map(fn ($s) => $s['jarak_km']);
        $total = $items->sum(fn (CartItem $item) => $item->subtotal);
        $midtransSiap = $midtrans->isConfigured();

        return view('checkout.multi', compact('perToko', 'kurirPerToko', 'jarakPerToko', 'items', 'total', 'user', 'midtransSiap'));
    }

    /**
     * Proses checkout gabungan (multi-toko): buat 1 Order per toko, 1 Snap Token gabungan.
     */
    public function storeMulti(Request $request, MidtransService $midtrans)
    {
        if (! auth()->user()->hasVerifiedEmail()) {
            return redirect()->route('verification.notice')
                ->with('error', 'Silakan verifikasi email Anda terlebih dahulu sebelum melakukan checkout.');
        }

        $selectedIds = array_values(array_filter(array_map('intval', (array) $request->input('items', []))));

        $items = CartItem::with(['plant.store'])
            ->where('user_id', auth()->id())
            ->when(! empty($selectedIds), fn ($q) => $q->whereIn('id', $selectedIds))
            ->get()
            ->filter(fn (CartItem $item) => $item->plant
                && $item->plant->is_active
                && $item->plant->store
                && $item->plant->store->isAktif());

        if ($items->isEmpty()) {
            return redirect()->route('carts.index')
                ->with('error', 'Pilih minimal satu produk di keranjang untuk checkout.');
        }

        $perToko = $items->groupBy(fn (CartItem $item) => $item->plant->store_id);
        $metodeInput = (array) $request->input('metode_serah', []);
        $kurirInput = (array) $request->input('kurir', []);

        $adaKirim = false;
        $metodePerToko = [];
        foreach ($perToko as $storeId => $storeItems) {
            $store = $storeItems->first()->plant->store;
            $boleh = match ($store->metode_serah) {
                'ambil' => ['ambil'],
                'kirim' => ['kirim'],
                default => ['ambil', 'kirim'],
            };
            $dipilih = $metodeInput[$storeId] ?? $boleh[0];
            if (! in_array($dipilih, $boleh, true)) {
                return back()->with('error', 'Metode penyerahan tidak valid untuk toko ' . $store->nama_toko)->withInput();
            }
            $metodePerToko[$storeId] = $dipilih;
            if ($dipilih === 'kirim') {
                $adaKirim = true;
            }
        }

        $data = $request->validate([
            'nama_penerima' => ['required', 'string', 'max:100'],
            'no_hp' => ['required', 'string', 'max:20', 'regex:/^[0-9\+\-\s]{8,20}$/'],
            'alamat' => [$adaKirim ? 'required' : 'nullable', 'string', $adaKirim ? 'min:10' : 'max:500', 'max:500'],
            'patokan' => ['nullable', 'string', 'max:255'],
            'latitude' => [$adaKirim ? 'required' : 'nullable', 'numeric', 'between:-90,90'],
            'longitude' => [$adaKirim ? 'required' : 'nullable', 'numeric', 'between:-180,180'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'no_hp.regex' => 'Nomor HP hanya boleh berisi angka, spasi, tanda + atau -.',
            'alamat.required' => 'Alamat pengiriman wajib diisi untuk toko dengan metode dikirim.',
            'alamat.min' => 'Alamat pengiriman terlalu pendek, minimal 10 karakter.',
            'latitude.required' => 'Silakan tentukan titik lokasi Anda di peta untuk menghitung ongkos kirim.',
            'longitude.required' => 'Silakan tentukan titik lokasi Anda di peta untuk menghitung ongkos kirim.',
        ]);

        $buyerLat = isset($data['latitude']) ? (float) $data['latitude'] : null;
        $buyerLng = isset($data['longitude']) ? (float) $data['longitude'] : null;
        $kurirPerToko = [];

        foreach ($perToko as $storeId => $storeItems) {
            $store = $storeItems->first()->plant->store;
            if ($metodePerToko[$storeId] === 'kirim') {
                $shipping = ShippingService::daftarKurirUntukToko($store, (int) $storeItems->sum('jumlah'), $buyerLat, $buyerLng);
                $kurirDipilih = $kurirInput[$storeId] ?? 'jne';
                $kurirInfo = $shipping['kurir'][$kurirDipilih] ?? $shipping['kurir']['jne'];

                if (empty($kurirInfo['available'])) {
                    return back()->with('error', $store->nama_toko . ': ' . ($kurirInfo['reason'] ?? 'Kurir tidak tersedia untuk jarak Anda.'))->withInput();
                }

                $kurirPerToko[$storeId] = [
                    'kurir' => $kurirInfo['kode'],
                    'layanan_kurir' => $kurirInfo['nama'] . ' (' . $kurirInfo['estimasi'] . ')',
                    'ongkir' => $kurirInfo['tarif'],
                    'jarak_km' => $shipping['jarak_km'],
                ];
            } else {
                $kurirPerToko[$storeId] = [
                    'kurir' => 'ambil',
                    'layanan_kurir' => 'Ambil di Toko',
                    'ongkir' => 0,
                    'jarak_km' => null,
                ];
            }
        }

        try {
            $orders = DB::transaction(function () use ($perToko, $items, $data, $metodePerToko, $kurirPerToko, $buyerLat, $buyerLng) {
                foreach ($items as $item) {
                    $plant = Plant::whereKey($item->plant_id)->lockForUpdate()->first();

                    if (! $plant || ! $plant->is_active) {
                        throw new \RuntimeException(($item->plant->nama ?? 'Produk') . ' sudah tidak dijual.');
                    }

                    if ($item->jumlah > $plant->stok) {
                        throw new \RuntimeException('Stok ' . $plant->nama . ' tersisa ' . $plant->stok . ' unit.');
                    }
                }

                $createdOrders = collect();

                foreach ($perToko as $storeId => $storeItems) {
                    $store = $storeItems->first()->plant->store;
                    $metode = $metodePerToko[$storeId];
                    $alamatFinal = $metode === 'ambil'
                        ? (! empty($data['alamat']) ? $data['alamat'] : ('Ambil di toko (' . $store->nama_toko . ' - ' . $store->alamat . ', ' . $store->kota . ')'))
                        : $data['alamat'];

                    $shippingInfo = $kurirPerToko[$storeId];
                    $storeTotal = $storeItems->sum(fn (CartItem $item) => $item->subtotal) + $shippingInfo['ongkir'];

                    $order = Order::create([
                        'buyer_id' => auth()->id(),
                        'store_id' => $store->id,
                        'nama_penerima' => $data['nama_penerima'],
                        'no_hp' => $data['no_hp'],
                        'alamat' => $alamatFinal,
                        'patokan' => $data['patokan'] ?? null,
                        'latitude' => $buyerLat,
                        'longitude' => $buyerLng,
                        'metode_serah' => $metode,
                        'metode_pembayaran' => 'midtrans',
                        'kurir' => $shippingInfo['kurir'],
                        'layanan_kurir' => $shippingInfo['layanan_kurir'],
                        'ongkir' => $shippingInfo['ongkir'],
                        'jarak_km' => $shippingInfo['jarak_km'],
                        'catatan' => $data['catatan'] ?? null,
                        'total_harga' => $storeTotal,
                        'status' => 'baru',
                        'payment_status' => 'unpaid',
                    ]);

                    foreach ($storeItems as $item) {
                        $order->items()->create([
                            'plant_id' => $item->plant_id,
                            'nama_produk' => $item->plant->nama,
                            'harga_satuan' => $item->plant->harga,
                            'jumlah' => $item->jumlah,
                            'subtotal' => $item->subtotal,
                        ]);

                        Plant::whereKey($item->plant_id)->decrement('stok', $item->jumlah);
                    }

                    $createdOrders->push($order);
                }

                CartItem::where('user_id', auth()->id())
                    ->whereIn('id', $items->pluck('id'))
                    ->delete();

                return $createdOrders;
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

        $updateProfil = ['no_hp' => $data['no_hp']];
        if ($adaKirim && ! empty($data['alamat'])) {
            $updateProfil['alamat'] = $data['alamat'];
            $updateProfil['patokan'] = $data['patokan'] ?? null;
            $updateProfil['latitude'] = $buyerLat;
            $updateProfil['longitude'] = $buyerLng;
        }
        auth()->user()->update($updateProfil);

        $firstOrder = $orders->first();

        if ($midtrans->isConfigured()) {
            try {
                $midtrans->createSnapTokenForOrders($orders);

                return redirect()
                    ->route('orders.show', $firstOrder)
                    ->with('success', $orders->count() . ' pesanan berhasil dibuat dalam 1 pembayaran. Silakan selesaikan pembayaran.');
            } catch (\RuntimeException $e) {
                return redirect()
                    ->route('orders.show', $firstOrder)
                    ->with('error', 'Pesanan dibuat, tetapi gagal menyiapkan pembayaran: ' . $e->getMessage());
            }
        }

        return redirect()
            ->route('orders.show', $firstOrder)
            ->with('success', $orders->count() . ' pesanan berhasil dibuat. Silakan selesaikan pembayaran.');
    }

    /**
     * API JSON untuk menghitung jarak & ongkir kurir secara real-time saat pin peta berubah.
     */
    public function quoteShipping(Request $request)
    {
        $data = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'stores' => ['required', 'array', 'min:1'],
            'stores.*.id' => ['required', 'integer', 'exists:stores,id'],
            'stores.*.qty' => ['required', 'integer', 'min:1'],
        ]);

        $lat = (float) $data['latitude'];
        $lng = (float) $data['longitude'];
        $result = [];

        foreach ($data['stores'] as $row) {
            $store = Store::find($row['id']);
            if ($store) {
                $result[$store->id] = ShippingService::daftarKurirUntukToko($store, (int) $row['qty'], $lat, $lng);
            }
        }

        return response()->json(['stores' => $result]);
    }

    /**
     * Ambil isi keranjang user untuk satu toko (opsional filter ID item terpilih).
     */
    private function itemKeranjang(Store $store, array $selectedIds = [])
    {
        return CartItem::with('plant')
            ->where('user_id', auth()->id())
            ->whereHas('plant', fn ($q) => $q->where('store_id', $store->id))
            ->when(! empty($selectedIds), fn ($q) => $q->whereIn('id', $selectedIds))
            ->get();
    }
}
