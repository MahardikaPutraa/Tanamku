@extends('layouts.app')

@section('title', 'Pesanan ' . $order->kode_pesanan . ' — TanamKu')

@section('content')
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        @include('partials.alert')

        <nav class="text-xs text-slate-400 mb-5 font-medium flex items-center gap-1.5">
            @if (auth()->user()->isBuyer())
                <a href="{{ route('orders.mine') }}" class="hover:text-primary transition-colors">Pesanan Saya</a>
            @elseif (auth()->user()->isSeller())
                <a href="{{ route('seller.orders.index') }}" class="hover:text-primary transition-colors">Pesanan Masuk</a>
            @else
                <a href="{{ route('admin.orders.index') }}" class="hover:text-primary transition-colors">Semua Pesanan</a>
            @endif
            <span>/</span>
            <span class="text-slate-700 font-bold font-mono">{{ $order->kode_pesanan }}</span>
        </nav>

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Pesanan {{ $order->kode_pesanan }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ $order->created_at->format('d F Y, H:i') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 self-start">
                @if ($order->isMidtrans())
                    <span class="px-3.5 py-1.5 rounded-full text-xs font-extrabold border {{ $order->payment_status_badge }} shadow-2xs">
                        Pembayaran: {{ $order->payment_status_label }}
                    </span>
                @endif
                <span class="px-3.5 py-1.5 rounded-full text-xs font-extrabold border {{ $order->status_badge }} shadow-2xs">
                    {{ $order->status_label }}
                </span>
            </div>
        </div>

        {{-- Status Pembayaran & Aksi Pembeli --}}
        @if (auth()->user()->isBuyer())
            @if ($order->status === 'batal')
                <div class="mt-6 bg-red-50/80 border border-red-200/90 rounded-2xl p-5 shadow-xs">
                    <p class="text-sm font-bold text-red-900">Pesanan ini dibatalkan</p>
                    <p class="mt-1 text-xs text-red-800 leading-relaxed">
                        Karena pesanan sudah dibatalkan, transaksi ini telah ditutup.
                        Silakan buat pesanan baru bila masih ingin membeli tanaman.
                    </p>
                    <a href="{{ route('plants.index') }}"
                       class="mt-4 inline-flex px-4 py-2 rounded-xl bg-white border border-red-300 text-xs font-bold text-red-800 hover:bg-red-50 transition-colors shadow-2xs">
                        Kembali ke Katalog
                    </a>
                </div>
            @elseif ($order->isPaid())
                @if (session('success') || $order->status === 'baru')
                    <div id="paid-temp-banner" class="mt-6 bg-emerald-50/90 border border-emerald-200 rounded-2xl p-5 sm:p-6 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 transition-all duration-500">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="w-6 h-6 rounded-full bg-emerald-600 text-white flex items-center justify-center text-xs font-bold">✓</span>
                                <p class="text-sm font-extrabold text-emerald-950">Pembayaran Berhasil (Lunas)</p>
                            </div>
                            <p class="mt-1 text-xs text-emerald-800 leading-relaxed">
                                Pembayaran via Midtrans sebesar <strong>Rp {{ number_format($groupedOrders->count() > 1 ? $groupedTotal : $order->total_harga, 0, ',', '.') }}</strong> telah diterima{{ $order->paid_at ? ' pada ' . $order->paid_at->format('d M Y, H:i') : '' }}.
                                @if ($groupedOrders->count() > 1)
                                    ({{ $groupedOrders->count() }} toko sekaligus: {{ $groupedOrders->pluck('kode_pesanan')->implode(', ') }}).
                                @endif
                                @if ($order->status === 'baru')
                                    Pesanan Anda sedang diteruskan ke penjual untuk segera diproses.
                                @endif
                            </p>
                        </div>
                        <span class="self-start sm:self-center px-3.5 py-1.5 rounded-xl bg-white border border-emerald-200 text-xs font-extrabold text-emerald-800">
                            Lunas via Midtrans
                        </span>
                    </div>
                    <script>
                        setTimeout(function () {
                            const b = document.getElementById('paid-temp-banner');
                            if (!b) return;
                            b.style.opacity = '0';
                            b.style.transform = 'translateY(-6px)';
                            setTimeout(() => b.remove(), 500);
                        }, 5000);
                    </script>
                @endif
            @else
                <div class="mt-6 bg-gradient-to-br from-amber-50 to-orange-50/50 border border-amber-200/90 rounded-2xl p-5 sm:p-6 shadow-xs">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-amber-500 animate-pulse"></span>
                                <p class="text-sm font-extrabold text-amber-950">Selesaikan Pembayaran via Midtrans</p>
                            </div>
                                <p class="mt-1 text-xs text-amber-900/90 leading-relaxed">
                                    @if ($groupedOrders->count() > 1)
                                        Total tagihan gabungan ({{ $groupedOrders->count() }} toko):
                                        <strong>Rp {{ number_format($groupedTotal, 0, ',', '.') }}</strong>.
                                        Sekali bayar akan langsung melunasi semua pesanan:
                                        {{ $groupedOrders->pluck('kode_pesanan')->implode(', ') }}.
                                    @else
                                        Total tagihan <strong>{{ $order->total_harga_rupiah }}</strong>. Pilih QRIS, Virtual Account, atau E-Wallet melalui popup pembayaran aman TanamKu.
                                    @endif
                                </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            @if ($midtransSiap)
                                <button type="button" id="btn-bayar-midtrans"
                                        class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl bg-primary text-white text-sm font-extrabold hover:bg-primary-hover hover:scale-[1.02] active:scale-95 shadow-md shadow-primary/20 transition-all">
                                    <span>Bayar Sekarang</span>
                                </button>
                            @endif
                            @if ($order->midtrans_order_id)
                                <form method="POST" action="{{ route('orders.midtrans.sync', $order) }}">
                                    @csrf
                                    <button type="submit"
                                            class="w-full sm:w-auto px-4 py-3 rounded-xl bg-white border border-amber-300 text-xs font-bold text-amber-900 hover:bg-amber-50 transition-colors">
                                        Cek Status
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @endif

            {{-- Timeline Pengiriman / Status Pesanan --}}
            @if ($order->status !== 'batal')
                @php
                    $stepPaid = $order->isPaid();
                    $stepProses = in_array($order->status, ['diproses', 'dikirim', 'selesai'], true);
                    $stepKirim = in_array($order->status, ['dikirim', 'selesai'], true);
                    $stepSelesai = $order->status === 'selesai';
                @endphp
                <div class="mt-4 bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
                        <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-700">Lacak Pengiriman &amp; Status</h2>
                        @if ($order->dikirim_at)
                            <span class="text-xs text-slate-500 font-semibold">Dikirim {{ $order->dikirim_at->format('d M Y, H:i') }}</span>
                        @endif
                    </div>

                    @if ($order->layanan_kurir || $order->no_resi)
                        <div class="mb-4 grid grid-cols-1 sm:grid-cols-2 gap-3 p-4 rounded-2xl bg-slate-50/90 border border-slate-200/80">
                            @if ($order->layanan_kurir)
                                <div>
                                    <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-400">Kurir Pengiriman</span>
                                    <p class="text-base sm:text-lg font-extrabold text-slate-900 mt-0.5">{{ $order->layanan_kurir }}</p>
                                </div>
                            @endif
                            @if ($order->no_resi)
                                <div>
                                    <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-400">Nomor Resi</span>
                                    <p class="text-base sm:text-xl font-mono font-black tracking-wide text-primary mt-0.5 select-all">{{ $order->no_resi }}</p>
                                </div>
                            @endif
                        </div>
                    @endif

                    <div class="grid grid-cols-4 gap-2 text-center text-[11px]">
                        <div class="p-2.5 rounded-xl border {{ $stepPaid ? 'bg-emerald-50 border-emerald-200 text-emerald-800 font-bold' : 'bg-slate-50 border-slate-200 text-slate-400' }}">
                            <span class="block text-sm mb-0.5">{{ $stepPaid ? '✓' : '1' }}</span>
                            Dibayar
                        </div>
                        <div class="p-2.5 rounded-xl border {{ $stepProses ? 'bg-emerald-50 border-emerald-200 text-emerald-800 font-bold' : 'bg-slate-50 border-slate-200 text-slate-400' }}">
                            <span class="block text-sm mb-0.5">{{ $stepProses ? '✓' : '2' }}</span>
                            Diproses
                        </div>
                        <div class="p-2.5 rounded-xl border {{ $stepKirim ? 'bg-emerald-50 border-emerald-200 text-emerald-800 font-bold' : 'bg-slate-50 border-slate-200 text-slate-400' }}">
                            <span class="block text-sm mb-0.5">{{ $stepKirim ? '✓' : '3' }}</span>
                            {{ $order->metode_serah === 'ambil' ? 'Siap Diambil' : 'Dikirim' }}
                        </div>
                        <div class="p-2.5 rounded-xl border {{ $stepSelesai ? 'bg-emerald-50 border-emerald-200 text-emerald-800 font-bold' : 'bg-slate-50 border-slate-200 text-slate-400' }}">
                            <span class="block text-sm mb-0.5">{{ $stepSelesai ? '✓' : '4' }}</span>
                            Selesai
                        </div>
                    </div>
                </div>
            @endif

            {{-- Tombol Konfirmasi Selesai oleh Pembeli --}}
            @if (in_array($order->status, ['diproses', 'dikirim'], true))
                <div class="mt-4 bg-sky-50/80 border border-sky-200/90 rounded-2xl p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 shadow-xs">
                    <div>
                        <p class="text-sm font-bold text-sky-950">Tanaman sudah Anda terima dengan baik?</p>
                        <p class="mt-1 text-xs text-sky-700 leading-relaxed">
                            Jika Anda sudah menerima pesanan dengan baik, silakan konfirmasi untuk menyelesaikan transaksi dan memberi rating & ulasan.
                        </p>
                    </div>
                    <form method="POST" action="{{ route('orders.complete', $order) }}" class="shrink-0">
                        @csrf
                        @method('PATCH')
                        <button type="submit" onclick="return confirm('Konfirmasi bahwa pesanan ini sudah Anda terima dengan baik?')"
                                class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-primary text-white text-xs font-bold hover:bg-primary-hover transition-all shadow-xs hover:shadow">
                            ✓ Pesanan Diterima & Selesai
                        </button>
                    </form>
                </div>
            @endif
        @endif

        <div class="mt-6 grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Item Produk --}}
            @php
                $tampilGabungan = auth()->user()->isBuyer() && $groupedOrders->count() > 1;
                $totalItemTampil = $tampilGabungan
                    ? $groupedOrders->sum(fn ($o) => $o->items->count())
                    : $order->items->count();
            @endphp
            <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">
                        {{ $tampilGabungan ? 'Rincian Produk (' . $groupedOrders->count() . ' Toko)' : 'Rincian Produk' }}
                    </h2>
                    <span class="text-xs text-slate-500 font-semibold">{{ $totalItemTampil }} item</span>
                </div>

                @if ($tampilGabungan)
                    <div class="divide-y divide-slate-200">
                        @foreach ($groupedOrders as $gOrder)
                            <div>
                                <div class="px-5 py-2.5 bg-slate-50/80 flex items-center justify-between gap-2 text-xs">
                                    <span class="font-extrabold text-primary">{{ $gOrder->store->nama_toko }}</span>
                                    <span class="font-mono text-[11px] text-slate-500">{{ $gOrder->kode_pesanan }}</span>
                                </div>
                                <div class="divide-y divide-slate-100">
                                    @foreach ($gOrder->items as $item)
                                        <div class="px-5 py-4 flex items-center gap-4 hover:bg-slate-50/50 transition-colors">
                                            <div class="w-14 h-14 rounded-xl bg-slate-50 border border-slate-200/80 overflow-hidden shrink-0 flex items-center justify-center">
                                                @if ($item->plant?->foto_url)
                                                    <img src="{{ $item->plant->foto_url }}" alt="" class="w-full h-full object-cover">
                                                @else
                                                    <span class="text-2xl">🌿</span>
                                                @endif
                                            </div>
                                            <div class="flex-1 min-w-0">
                                                <p class="text-xs font-bold text-slate-900 truncate">{{ $item->nama_produk }}</p>
                                                <p class="text-[11px] text-slate-500 mt-0.5">{{ $item->jumlah }} × {{ $item->harga_satuan_rupiah }}</p>
                                            </div>
                                            <p class="text-sm font-extrabold text-slate-900 whitespace-nowrap">{{ $item->subtotal_rupiah }}</p>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="divide-y divide-slate-100">
                        @foreach ($order->items as $item)
                            <div class="px-5 py-4 flex items-center gap-4 hover:bg-slate-50/50 transition-colors">
                                <div class="w-14 h-14 rounded-xl bg-slate-50 border border-slate-200/80 overflow-hidden shrink-0 flex items-center justify-center">
                                    @if ($item->plant?->foto_url)
                                        <img src="{{ $item->plant->foto_url }}" alt="" class="w-full h-full object-cover">
                                    @else
                                        <span class="text-2xl">🌿</span>
                                    @endif
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-xs font-bold text-slate-900 truncate">{{ $item->nama_produk }}</p>
                                    <p class="text-[11px] text-slate-500 mt-0.5">{{ $item->jumlah }} × {{ $item->harga_satuan_rupiah }}</p>
                                </div>
                                <p class="text-sm font-extrabold text-slate-900 whitespace-nowrap">{{ $item->subtotal_rupiah }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="px-5 py-4 bg-slate-50/80 border-t border-slate-100 flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-600 uppercase tracking-wider">Total Pembayaran</span>
                    <span class="text-lg font-extrabold text-primary">
                        {{ $tampilGabungan ? 'Rp ' . number_format($groupedTotal, 0, ',', '.') : $order->total_harga_rupiah }}
                    </span>
                </div>
            </div>

            {{-- Ulasan & Rating Produk (Bila Pesanan Sudah Dibayar / Dikirim / Selesai & User adalah Pembeli) --}}
            @if (in_array($order->status, ['sudah_dibayar', 'diproses', 'dikirim', 'selesai'], true) && auth()->user()->isBuyer())
                <div id="ulasan-pesanan" class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 sm:p-6 space-y-6">
                    <div class="pb-3 border-b border-slate-100">
                        <h2 class="text-base font-extrabold text-slate-900 tracking-tight">Beri Rating &amp; Ulasan Tanaman</h2>
                        <p class="mt-1 text-xs text-slate-500">Rating Anda akan langsung tampil di halaman katalog dan produk.</p>
                    </div>

                    <div class="space-y-6 divide-y divide-slate-100">
                        @foreach ($order->items as $item)
                            @php
                                $ulasan = $order->reviews->firstWhere('plant_id', $item->plant_id);
                            @endphp
                            <div class="pt-4 first:pt-0">
                                <div class="flex items-center gap-3 mb-3">
                                    <div class="w-10 h-10 rounded-xl bg-slate-100 border border-slate-200/80 overflow-hidden shrink-0 flex items-center justify-center">
                                        @if ($item->plant?->foto_url)
                                            <img src="{{ $item->plant->foto_url }}" alt="" class="w-full h-full object-cover">
                                        @else
                                            <span class="text-base">🌿</span>
                                        @endif
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold text-slate-900 truncate">{{ $item->nama_produk }}</p>
                                        <p class="text-[11px] text-slate-500 font-semibold">{{ $item->subtotal_rupiah }}</p>
                                    </div>
                                </div>

                                @if ($ulasan)
                                    <div class="p-4 rounded-xl bg-emerald-50/70 border border-emerald-200/80">
                                        <div class="flex items-center justify-between mb-1.5">
                                            <div class="flex items-center text-amber-400">
                                                @for ($i = 1; $i <= 5; $i++)
                                                    <svg class="w-4 h-4 {{ $i <= $ulasan->rating ? 'fill-current' : 'text-slate-200 fill-current' }}" viewBox="0 0 20 20">
                                                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                                    </svg>
                                                @endfor
                                                <span class="text-xs font-bold text-slate-800 ml-2">Rating: {{ $ulasan->rating }} / 5</span>
                                            </div>
                                            <span class="text-[10px] font-bold text-emerald-700 bg-emerald-100 px-2.5 py-0.5 rounded-full border border-emerald-200">✓ Sudah Diulas</span>
                                        </div>
                                        @if ($ulasan->komentar)
                                            <p class="text-xs text-slate-700 mt-2 italic bg-white/70 p-2.5 rounded-lg border border-emerald-100">"{{ $ulasan->komentar }}"</p>
                                        @endif
                                    </div>
                                @elseif ($item->plant_id)
                                    <form method="POST" action="{{ route('reviews.store', $order) }}" class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 space-y-3 js-star-rating-form">
                                        @csrf
                                        <input type="hidden" name="plant_id" value="{{ $item->plant_id }}">
                                        <input type="hidden" name="rating" value="5" class="js-star-rating-input">

                                        <div>
                                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Pilih Rating Bintang</label>
                                            <div class="flex flex-wrap items-center gap-2">
                                                <div class="flex items-center gap-1 js-star-buttons" role="radiogroup" aria-label="Rating Bintang">
                                                    @for ($star = 1; $star <= 5; $star++)
                                                        <button type="button"
                                                                data-star="{{ $star }}"
                                                                class="js-star-btn p-1 rounded-lg text-amber-400 hover:scale-110 transition-transform focus:outline-none"
                                                                title="{{ $star }} Bintang">
                                                            <svg class="w-7 h-7 fill-current" viewBox="0 0 20 20">
                                                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                                            </svg>
                                                        </button>
                                                    @endfor
                                                </div>
                                                <span class="text-xs font-bold text-slate-700 js-star-label">5 / 5 — Sangat Puas</span>
                                            </div>
                                        </div>

                                        <div>
                                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Ulasan Anda (Opsional)</label>
                                            <textarea name="komentar" rows="2" placeholder="Bagikan kondisi kesegaran tanaman, packing aman, dsb..."
                                                      class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition bg-white resize-none"></textarea>
                                        </div>

                                        <button type="submit" class="px-4 py-2 rounded-xl bg-primary text-white text-xs font-bold hover:bg-primary-hover shadow-2xs transition-all">
                                            Kirim Rating &amp; Ulasan
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Info Toko & Pengiriman --}}
            <div class="space-y-4">
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5">
                    <div class="flex items-center gap-2 mb-3 pb-2 border-b border-slate-100">
                        <span class="w-2 h-2 rounded-full bg-primary"></span>
                        <h2 class="text-xs font-bold text-slate-500 uppercase tracking-wider">Toko Penjual</h2>
                    </div>
                    @if ($tampilGabungan)
                        <div class="space-y-3 divide-y divide-slate-100">
                            @foreach ($groupedOrders as $gOrder)
                                <div class="pt-2.5 first:pt-0">
                                    <p class="text-sm font-bold text-slate-900">{{ $gOrder->store->nama_toko }}</p>
                                    <p class="text-xs text-slate-500 mt-0.5">📍 {{ $gOrder->store->kota }}</p>
                                    <a href="{{ route('stores.show', $gOrder->store) }}" class="mt-1.5 inline-flex items-center gap-1 text-xs font-bold text-primary hover:underline">
                                        Kunjungi Halaman Toko →
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-sm font-bold text-slate-900">{{ $order->store->nama_toko }}</p>
                        <p class="text-xs text-slate-500 mt-0.5">📍 {{ $order->store->kota }}</p>
                        <a href="{{ route('stores.show', $order->store) }}" class="mt-3.5 inline-flex items-center gap-1 text-xs font-bold text-primary hover:underline">
                            Kunjungi Halaman Toko →
                        </a>
                    @endif
                </div>

                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5">
                    <div class="flex items-center gap-2 mb-3 pb-2 border-b border-slate-100">
                        <span class="w-2 h-2 rounded-full bg-primary"></span>
                        <h2 class="text-xs font-bold text-slate-500 uppercase tracking-wider">
                            {{ $order->metode_serah === 'ambil' ? 'Pengambilan di Toko' : 'Informasi Pengiriman' }}
                        </h2>
                    </div>
                    <dl class="space-y-2 text-xs">
                        <div class="flex justify-between gap-3">
                            <dt class="text-slate-400 font-medium">{{ $order->metode_serah === 'ambil' ? 'Nama Pengambil' : 'Penerima' }}</dt>
                            <dd class="text-slate-900 font-bold text-right">{{ $order->nama_penerima }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-slate-400 font-medium">No. HP</dt>
                            <dd class="text-slate-900 font-mono text-right">{{ $order->no_hp }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-slate-400 font-medium">Metode Penyerahan</dt>
                            <dd class="text-slate-900 font-bold text-right">{{ $order->metode_serah_label }}</dd>
                        </div>
                        @if ($order->layanan_kurir)
                            <div class="flex justify-between gap-3">
                                <dt class="text-slate-400 font-medium">Kurir</dt>
                                <dd class="text-slate-900 font-bold text-right">{{ $order->layanan_kurir }}</dd>
                            </div>
                        @endif
                        <div class="flex justify-between gap-3">
                            <dt class="text-slate-400 font-medium">Ongkos Kirim</dt>
                            <dd class="text-slate-900 font-bold text-right">{{ $order->ongkir_rupiah }}</dd>
                        </div>
                        @if ($order->no_resi)
                            <div class="flex justify-between gap-3">
                                <dt class="text-slate-400 font-medium">No. Resi</dt>
                                <dd class="text-primary font-mono font-bold text-right">{{ $order->no_resi }}</dd>
                            </div>
                        @endif
                        @if ($order->metode_serah === 'ambil')
                            <div class="pt-2 border-t border-slate-100">
                                <dt class="font-bold text-emerald-800">Alamat Toko (Lokasi Pengambilan):</dt>
                                <dd class="mt-1 text-slate-900 font-bold">{{ $order->store->nama_toko }}</dd>
                                <dd class="text-slate-600 mt-0.5 leading-relaxed">{{ $order->store->alamat }}, {{ $order->store->kota }}</dd>
                            </div>
                        @else
                            <div class="pt-2 border-t border-slate-100">
                                <dt class="text-slate-400 font-medium">Alamat Tujuan Pengiriman:</dt>
                                <dd class="mt-1 text-slate-900 leading-relaxed font-medium">{{ $order->alamat }}</dd>
                                @if ($order->patokan)
                                    <dd class="mt-1 text-[11px] text-slate-600">Patokan: <span class="font-semibold">{{ $order->patokan }}</span></dd>
                                @endif
                                @if ($order->latitude && $order->longitude)
                                    <dd class="mt-1">
                                        <a href="https://maps.google.com/?q={{ $order->latitude }},{{ $order->longitude }}" target="_blank" rel="noopener"
                                           class="text-[11px] font-bold text-primary hover:underline">
                                            📍 Lihat Titik di Google Maps →
                                        </a>
                                    </dd>
                                @endif
                            </div>
                        @endif
                        @if ($order->catatan)
                            <div class="pt-2 border-t border-slate-100">
                                <dt class="text-slate-400 font-medium">Catatan Khusus:</dt>
                                <dd class="mt-1 text-slate-800 italic bg-slate-50 p-2 rounded-lg border border-slate-100 leading-relaxed">"{{ $order->catatan }}"</dd>
                            </div>
                        @endif
                    </dl>
                </div>
            </div>
        </div>
    </div>
@endsection

@if (auth()->user()->isBuyer() && $order->isMidtrans() && $midtransSiap && ! $order->isPaid() && $order->status !== 'batal')
    @push('scripts')
        <script src="{{ $midtransSnapUrl }}" data-client-key="{{ $midtransClientKey }}"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const btnBayar = document.getElementById('btn-bayar-midtrans');
                if (!btnBayar) return;

                let snapToken = @json($order->snap_token);
                const csrfToken = @json(csrf_token());
                const tokenUrl = @json(route('orders.midtrans.token', $order));
                const syncUrl = @json(route('orders.midtrans.sync', $order));

                async function syncAndReload() {
                    try {
                        await fetch(syncUrl, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': csrfToken,
                                'Accept': 'application/json',
                            },
                        });
                    } catch (e) {}
                    window.location.reload();
                }

                btnBayar.addEventListener('click', async function () {
                    btnBayar.disabled = true;
                    const originalText = btnBayar.innerHTML;
                    btnBayar.textContent = 'Memuat pembayaran...';

                    try {
                        if (!snapToken) {
                            const res = await fetch(tokenUrl, {
                                method: 'POST',
                                headers: {
                                    'X-CSRF-TOKEN': csrfToken,
                                    'Accept': 'application/json',
                                },
                            });
                            const data = await res.json();
                            if (!res.ok || !data.snap_token) {
                                alert(data.message || 'Gagal memulai pembayaran Midtrans.');
                                btnBayar.disabled = false;
                                btnBayar.innerHTML = originalText;
                                return;
                            }
                            snapToken = data.snap_token;
                        }

                        if (typeof window.snap === 'undefined') {
                            alert('Script Midtrans Snap gagal dimuat. Silakan refresh halaman.');
                            btnBayar.disabled = false;
                            btnBayar.innerHTML = originalText;
                            return;
                        }

                        window.snap.pay(snapToken, {
                            onSuccess: function () { syncAndReload(); },
                            onPending: function () { syncAndReload(); },
                            onError: function () {
                                alert('Pembayaran gagal diproses. Silakan coba lagi.');
                                btnBayar.disabled = false;
                                btnBayar.innerHTML = originalText;
                            },
                            onClose: function () {
                                btnBayar.disabled = false;
                                btnBayar.innerHTML = originalText;
                            },
                        });
                    } catch (err) {
                        alert('Terjadi kesalahan koneksi. Silakan coba lagi.');
                        btnBayar.disabled = false;
                        btnBayar.innerHTML = originalText;
                    }
                });
            });
        </script>
    @endpush
@endif

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const labels = {
                1: '1 / 5 — Kecewa',
                2: '2 / 5 — Kurang',
                3: '3 / 5 — Cukup',
                4: '4 / 5 — Puas',
                5: '5 / 5 — Sangat Puas',
            };

            document.querySelectorAll('.js-star-rating-form').forEach((form) => {
                const input = form.querySelector('.js-star-rating-input');
                const labelEl = form.querySelector('.js-star-label');
                const buttons = form.querySelectorAll('.js-star-btn');

                function renderStars(val) {
                    buttons.forEach((btn) => {
                        const star = Number(btn.dataset.star);
                        btn.classList.toggle('text-amber-400', star <= val);
                        btn.classList.toggle('text-slate-300', star > val);
                    });
                    if (labelEl) labelEl.textContent = labels[val] || '';
                }

                renderStars(Number(input?.value || 5));

                buttons.forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const val = Number(btn.dataset.star);
                        if (input) input.value = String(val);
                        renderStars(val);
                    });
                    btn.addEventListener('mouseenter', () => {
                        renderStars(Number(btn.dataset.star));
                    });
                });

                form.querySelector('.js-star-buttons')?.addEventListener('mouseleave', () => {
                    renderStars(Number(input?.value || 5));
                });
            });
        });
    </script>
@endpush
