@extends('layouts.app')

@section('title', 'Keranjang — TanamKu')

@section('content')
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10">
        @include('partials.alert')

        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
            <div>
                <nav class="flex items-center gap-2 text-xs text-slate-500 mb-2">
                    <a href="{{ route('home') }}" class="hover:text-primary transition-colors">Beranda</a>
                    <span class="text-slate-400">/</span>
                    <span class="text-slate-900 font-semibold">Keranjang Belanja</span>
                </nav>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Keranjang Belanja</h1>
                <p class="mt-1 text-sm text-slate-600">
                    Pemesanan diproses per toko untuk menghubungkan Anda langsung dengan masing-masing penjual.
                </p>
            </div>
            <a href="{{ route('plants.index') }}" class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-slate-100 text-sm font-bold text-slate-700 hover:bg-slate-200 active-press transition-all shadow-2xs">
                ← Lanjut Belanja
            </a>
        </div>

        @if ($perToko->isEmpty())
            <div class="mt-8 text-center py-20 bg-white rounded-3xl border border-dashed border-slate-200 shadow-xs max-w-md mx-auto">
                <div class="w-16 h-16 mx-auto rounded-full bg-emerald-50 flex items-center justify-center text-emerald-600 mb-4">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                </div>
                <h3 class="text-base font-bold text-slate-900">Keranjang masih kosong</h3>
                <p class="mt-1.5 text-xs text-slate-500 max-w-xs mx-auto">Yuk cari tanaman hias impian Anda dari ratusan koleksi terbaik di katalog TanamKu.</p>
                <a href="{{ route('plants.index') }}" class="mt-5 inline-flex px-6 py-2.5 rounded-xl bg-primary text-white text-sm font-bold hover:bg-primary-hover shadow-sm active-press transition-all">
                    Jelajahi Katalog Tanaman
                </a>
            </div>
        @else
            <div class="mt-8 space-y-6">
                @foreach ($perToko as $storeId => $items)
                    @php
                        $store = $items->first()->plant->store;
                        $subtotal = $items->sum(fn ($i) => $i->subtotal);
                    @endphp

                    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden js-store-card" data-store-id="{{ $store->id }}">
                        {{-- Header Toko --}}
                        <div class="px-5 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <label class="relative inline-flex items-center cursor-pointer shrink-0 select-none" title="Pilih semua produk dari toko ini">
                                    <input type="checkbox" checked
                                           class="js-store-check peer sr-only"
                                           data-store-id="{{ $store->id }}">
                                    <span class="js-store-box w-5 h-5 rounded-lg border-2 border-slate-300 bg-white flex items-center justify-center transition-all duration-150 hover:border-primary peer-checked:bg-primary peer-checked:border-primary peer-focus-visible:ring-2 peer-focus-visible:ring-primary/30 shadow-2xs">
                                        <svg class="js-check-icon w-3.5 h-3.5 text-white transition-transform duration-150" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
                                        </svg>
                                        <svg class="js-indeterminate-icon w-3.5 h-3.5 text-white hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 12h14"/>
                                        </svg>
                                    </span>
                                </label>
                                <a href="{{ route('stores.show', $store) }}" class="flex items-center gap-3 min-w-0 group">
                                    <div class="w-10 h-10 rounded-xl bg-primary-light overflow-hidden flex items-center justify-center text-primary text-sm font-bold shrink-0 group-hover:scale-105 shadow-2xs transition-transform">
                                        @if ($store->logo_url)
                                            <img src="{{ $store->logo_url }}" alt="" class="w-full h-full object-cover">
                                        @else
                                            {{ mb_substr($store->nama_toko, 0, 1) }}
                                        @endif
                                    </div>
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1.5">
                                            <p class="text-sm font-bold text-slate-900 group-hover:text-primary transition-colors truncate">{{ $store->nama_toko }}</p>
                                            <span class="text-emerald-600 font-bold shrink-0 text-xs" title="Toko Terverifikasi">✓</span>
                                        </div>
                                        <p class="text-[11px] text-slate-500 font-medium">📍 {{ $store->kota }} · {{ $store->metode_serah_label }}</p>
                                    </div>
                                </a>
                            </div>
                            <span class="text-xs font-semibold text-slate-500 bg-white px-3 py-1 rounded-full border border-slate-200 shadow-2xs shrink-0">{{ $items->count() }} Produk</span>
                        </div>

                        {{-- Daftar Produk di Toko Ini --}}
                        <div class="divide-y divide-slate-100">
                            @foreach ($items as $item)
                                <div class="js-cart-row px-4 sm:px-6 py-4 sm:py-5 flex flex-col sm:flex-row sm:items-center gap-4 transition-opacity duration-200">
                                    <div class="flex items-center gap-3.5 min-w-0 flex-1">
                                        <label class="relative inline-flex items-center cursor-pointer shrink-0 select-none">
                                            <input type="checkbox" checked
                                                   class="js-item-check peer sr-only"
                                                   data-store-id="{{ $store->id }}"
                                                   data-item-id="{{ $item->id }}"
                                                   data-subtotal="{{ (float) $item->subtotal }}">
                                            <span class="w-5 h-5 rounded-lg border-2 border-slate-300 bg-white flex items-center justify-center transition-all duration-150 hover:border-primary peer-checked:bg-primary peer-checked:border-primary peer-focus-visible:ring-2 peer-focus-visible:ring-primary/30 shadow-2xs">
                                                <svg class="w-3.5 h-3.5 text-white opacity-0 scale-75 peer-checked:opacity-100 peer-checked:scale-100 transition-all duration-150 [.peer:checked+&amp;]:opacity-100 [.peer:checked+&amp;]:scale-100" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
                                                </svg>
                                            </span>
                                        </label>

                                        <a href="{{ route('plants.show', $item->plant) }}" class="w-16 sm:w-20 h-16 sm:h-20 rounded-2xl bg-slate-50 border border-slate-200/80 overflow-hidden shrink-0 shadow-2xs block">
                                            @if ($item->plant->foto_url)
                                                <img src="{{ $item->plant->foto_url }}" alt="{{ $item->plant->nama }}" class="w-full h-full object-cover">
                                            @endif
                                        </a>

                                        <div class="min-w-0 flex-1">
                                            <a href="{{ route('plants.show', $item->plant) }}" class="text-sm sm:text-base font-bold text-slate-900 hover:text-primary transition-colors block truncate">
                                                {{ $item->plant->nama }}
                                            </a>
                                            <div class="flex items-center gap-2 mt-1">
                                                <span class="text-xs font-extrabold text-primary">{{ $item->plant->harga_rupiah }}</span>
                                                <span class="text-slate-300">·</span>
                                                <span class="text-[11px] text-slate-500">Stok: {{ $item->plant->stok }}</span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="flex items-center justify-between sm:justify-end gap-4 w-full sm:w-auto pt-3 sm:pt-0 border-t sm:border-t-0 border-slate-100">
                                        <form method="POST" action="{{ route('carts.update', $item) }}" class="flex items-center gap-1.5">
                                            @csrf
                                            @method('PATCH')
                                            <input type="number" name="jumlah" value="{{ $item->jumlah }}" min="1" max="{{ $item->plant->stok }}"
                                                   class="w-16 sm:w-20 px-2 py-1.5 rounded-xl border border-slate-200 text-sm font-bold text-center outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 shadow-2xs">
                                            <button type="submit" class="px-3 py-1.5 rounded-xl text-xs font-bold text-primary bg-primary/10 hover:bg-primary/20 transition-colors">
                                                Ubah
                                            </button>
                                        </form>

                                        <div class="text-right sm:w-32">
                                            <span class="text-[10px] text-slate-400 block font-medium">Subtotal</span>
                                            <p class="text-sm sm:text-base font-black text-slate-900">{{ $item->subtotal_rupiah }}</p>
                                        </div>

                                        <form method="POST" action="{{ route('carts.destroy', $item) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-2 rounded-xl text-slate-400 hover:text-danger hover:bg-red-50 transition-colors" title="Hapus item">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        {{-- Footer Subtotal Toko --}}
                        <div class="px-5 py-3.5 bg-slate-50/80 border-t border-slate-100 flex items-center justify-between gap-3">
                            <span class="text-xs sm:text-sm text-slate-600 font-medium">
                                Subtotal toko (<span class="js-store-selected-count" data-store-id="{{ $store->id }}">{{ $items->count() }}</span> item terpilih)
                            </span>
                            <span class="font-black text-slate-900 text-sm sm:text-base js-store-subtotal" data-store-id="{{ $store->id }}">
                                Rp {{ number_format($subtotal, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Ringkasan Total & Checkout Gabungan --}}
            <div class="mt-8 bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 sticky bottom-16 md:bottom-4 z-30">
                <div>
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">
                        Total Terpilih (<span id="cart-selected-count">{{ $perToko->flatten(1)->count() }}</span> item)
                    </span>
                    <span id="cart-grand-total" class="text-2xl sm:text-3xl font-black text-primary block mt-0.5">
                        Rp {{ number_format($totalSemua, 0, ',', '.') }}
                    </span>
                </div>

                <form method="GET" action="{{ route('checkout.multi') }}" id="js-multi-checkout-form" class="shrink-0">
                    <div id="js-multi-hidden-items"></div>
                    <button type="submit" id="js-multi-checkout-btn"
                            class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-7 py-3.5 rounded-2xl bg-emerald-600 text-white text-sm sm:text-base font-extrabold hover:bg-emerald-700 active-press shadow-lg shadow-emerald-600/25 transition-all disabled:opacity-50 disabled:cursor-not-allowed">
                        <span>Checkout Sekarang</span>
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                        </svg>
                    </button>
                </form>
            </div>
        @endif
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const formatRupiah = (angka) => 'Rp ' + Math.round(angka).toLocaleString('id-ID');

        function recalculateCart() {
            let grandTotal = 0;
            const allChecked = [];

            document.querySelectorAll('.js-store-card').forEach((card) => {
                const itemChecks = Array.from(card.querySelectorAll('.js-item-check'));
                const checkedItems = itemChecks.filter((cb) => cb.checked);
                allChecked.push(...checkedItems);

                const storeSubtotal = checkedItems.reduce((sum, cb) => sum + parseFloat(cb.dataset.subtotal || '0'), 0);
                grandTotal += storeSubtotal;

                const storeCheck = card.querySelector('.js-store-check');
                const storeBox = card.querySelector('.js-store-box');
                const checkIcon = card.querySelector('.js-check-icon');
                const indetIcon = card.querySelector('.js-indeterminate-icon');
                if (storeCheck) {
                    const allStoreChecked = itemChecks.length > 0 && checkedItems.length === itemChecks.length;
                    const someChecked = checkedItems.length > 0 && checkedItems.length < itemChecks.length;
                    storeCheck.checked = allStoreChecked;
                    storeCheck.indeterminate = someChecked;

                    if (storeBox && checkIcon && indetIcon) {
                        const isActive = allStoreChecked || someChecked;
                        storeBox.classList.toggle('bg-primary', isActive);
                        storeBox.classList.toggle('border-primary', isActive);
                        storeBox.classList.toggle('bg-white', !isActive);
                        storeBox.classList.toggle('border-slate-300', !isActive);
                        checkIcon.classList.toggle('hidden', !allStoreChecked);
                        indetIcon.classList.toggle('hidden', !someChecked);
                    }
                }

                itemChecks.forEach((cb) => {
                    const row = cb.closest('.js-cart-row');
                    const icon = cb.parentElement ? cb.parentElement.querySelector('svg') : null;
                    if (icon) {
                        icon.classList.toggle('opacity-0', !cb.checked);
                        icon.classList.toggle('scale-75', !cb.checked);
                        icon.classList.toggle('opacity-100', cb.checked);
                        icon.classList.toggle('scale-100', cb.checked);
                    }
                    if (row) {
                        row.classList.toggle('opacity-60', !cb.checked);
                    }
                });

                const countEl = card.querySelector('.js-store-selected-count');
                if (countEl) countEl.textContent = checkedItems.length;

                const subtotalEl = card.querySelector('.js-store-subtotal');
                if (subtotalEl) subtotalEl.textContent = formatRupiah(storeSubtotal);
            });

            const grandTotalEl = document.getElementById('cart-grand-total');
            if (grandTotalEl) grandTotalEl.textContent = formatRupiah(grandTotal);

            const selectedCountEl = document.getElementById('cart-selected-count');
            if (selectedCountEl) selectedCountEl.textContent = allChecked.length;

            const multiBtn = document.getElementById('js-multi-checkout-btn');
            if (multiBtn) multiBtn.disabled = allChecked.length === 0;

            const hiddenBox = document.getElementById('js-multi-hidden-items');
            if (hiddenBox) {
                hiddenBox.innerHTML = '';
                allChecked.forEach((cb) => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'items[]';
                    input.value = cb.dataset.itemId;
                    hiddenBox.appendChild(input);
                });
            }
        }

        document.querySelectorAll('.js-store-check').forEach((storeCheck) => {
            storeCheck.addEventListener('change', function () {
                const card = this.closest('.js-store-card');
                card.querySelectorAll('.js-item-check').forEach((cb) => {
                    cb.checked = this.checked;
                });
                recalculateCart();
            });
        });

        document.querySelectorAll('.js-item-check').forEach((itemCheck) => {
            itemCheck.addEventListener('change', recalculateCart);
        });

        recalculateCart();
    });
</script>
@endpush
