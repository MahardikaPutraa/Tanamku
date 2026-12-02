@extends('layouts.app')

@section('title', 'Checkout Gabungan — TanamKu')

@section('content')
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        @include('partials.alert')

        <nav class="text-xs text-gray-500 mb-5">
            <a href="{{ route('carts.index') }}" class="hover:text-primary">Keranjang</a>
            <span class="mx-1.5">/</span>
            <span class="text-gray-800 font-medium">Checkout Gabungan</span>
        </nav>

        <h1 class="text-2xl font-extrabold text-gray-900 tracking-tight">
            Checkout {{ $perToko->count() > 1 ? $perToko->count() . ' Toko Sekaligus' : $perToko->first()->first()->plant->store->nama_toko }}
        </h1>
        <p class="mt-1 text-sm text-gray-600">
            Semua produk terpilih akan diproses dalam 1 kali pembayaran aman melalui Midtrans di TanamKu.
        </p>

        {{-- ALUR CHECKOUT STEPPER --}}
        <div class="mt-6 p-3 sm:p-4 rounded-2xl bg-white border border-slate-200/80 shadow-2xs">
            <div class="grid grid-cols-3 gap-1.5 sm:gap-2 text-center text-[11px] sm:text-xs">
                <div class="flex items-center gap-1.5 sm:gap-2 justify-center text-emerald-700 font-semibold">
                    <span class="w-5 h-5 sm:w-6 sm:h-6 rounded-full bg-emerald-100 flex items-center justify-center text-[10px] sm:text-xs shrink-0 font-bold">✓</span>
                    <span class="truncate">1. Keranjang</span>
                </div>
                <div class="flex items-center gap-1.5 sm:gap-2 justify-center text-primary font-bold">
                    <span class="w-5 h-5 sm:w-6 sm:h-6 rounded-full bg-primary text-white flex items-center justify-center text-[10px] sm:text-xs shrink-0 shadow-2xs font-extrabold">2</span>
                    <span class="truncate">2. Data &amp; Pengiriman</span>
                </div>
                <div class="flex items-center gap-1.5 sm:gap-2 justify-center text-slate-400 font-medium">
                    <span class="w-5 h-5 sm:w-6 sm:h-6 rounded-full bg-slate-100 flex items-center justify-center text-[10px] sm:text-xs shrink-0 font-semibold">3</span>
                    <span class="truncate">3. Pembayaran</span>
                </div>
            </div>
        </div>

        <div class="mt-6 grid grid-cols-1 lg:grid-cols-5 gap-6">
            {{-- FORM --}}
            <div class="lg:col-span-3">
                <form method="POST" action="{{ route('checkout.multi.store') }}" class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-5 sm:p-7 space-y-6">
                    @csrf
                    @foreach ($items as $item)
                        <input type="hidden" name="items[]" value="{{ $item->id }}">
                    @endforeach

                    {{-- METODE PENYERAHAN PER TOKO --}}
                    <div class="space-y-3">
                        <span class="block text-xs font-bold uppercase tracking-wider text-slate-700">Metode Penyerahan per Toko</span>
                        @foreach ($perToko as $storeId => $storeItems)
                            @php
                                $store = $storeItems->first()->plant->store;
                                $tersediaKirim = $store->metode_serah === 'keduanya' || $store->metode_serah === 'kirim';
                                $tersediaAmbil = $store->metode_serah === 'keduanya' || $store->metode_serah === 'ambil';
                                $defaultMetode = old('metode_serah.' . $store->id, $store->metode_serah === 'ambil' ? 'ambil' : 'kirim');
                            @endphp
                            <div class="p-4 rounded-2xl border border-slate-200/90 bg-slate-50/50 space-y-3">
                                <div class="flex items-center justify-between gap-2">
                                    <div>
                                        <p class="text-sm font-bold text-slate-900">{{ $store->nama_toko }}</p>
                                        <p class="text-[11px] text-slate-500">📍 {{ $store->kota }} · {{ $storeItems->count() }} item</p>
                                    </div>
                                    <span class="text-[11px] font-bold text-primary">Rp {{ number_format($storeItems->sum(fn ($i) => $i->subtotal), 0, ',', '.') }}</span>
                                </div>

                                <div class="grid grid-cols-2 gap-2.5">
                                    <label class="cursor-pointer {{ $tersediaKirim ? '' : 'opacity-40 pointer-events-none' }}">
                                        <input type="radio" name="metode_serah[{{ $store->id }}]" value="kirim"
                                               class="js-multi-metode peer sr-only"
                                               data-store-id="{{ $store->id }}"
                                               @checked($defaultMetode === 'kirim')
                                               @disabled(! $tersediaKirim)>
                                        <div class="rounded-xl border-2 border-slate-200 bg-white px-3 py-2.5 text-center transition-all peer-checked:border-primary peer-checked:bg-emerald-50/60">
                                            <span class="block text-xs font-bold text-slate-800">Dikirim Ekspedisi</span>
                                            <span class="block text-[10px] text-slate-500">Kirim ke alamat</span>
                                        </div>
                                    </label>

                                    <label class="cursor-pointer {{ $tersediaAmbil ? '' : 'opacity-40 pointer-events-none' }}">
                                        <input type="radio" name="metode_serah[{{ $store->id }}]" value="ambil"
                                               class="js-multi-metode peer sr-only"
                                               data-store-id="{{ $store->id }}"
                                               @checked($defaultMetode === 'ambil')
                                               @disabled(! $tersediaAmbil)>
                                        <div class="rounded-xl border-2 border-slate-200 bg-white px-3 py-2.5 text-center transition-all peer-checked:border-primary peer-checked:bg-emerald-50/60">
                                            <span class="block text-xs font-bold text-slate-800">Ambil di Toko</span>
                                            <span class="block text-[10px] text-slate-500">Bebas ongkir</span>
                                        </div>
                                    </label>
                                </div>

                                {{-- Kurir Toko Ini --}}
                                @php
                                    $opsiToko = $kurirPerToko[$storeId] ?? [];
                                    $jarakToko = $jarakPerToko[$storeId] ?? null;
                                    $defaultKurirToko = old('kurir.' . $store->id, 'jne');
                                    if (! ($opsiToko[$defaultKurirToko]['available'] ?? true)) {
                                        $defaultKurirToko = 'jne';
                                    }
                                @endphp
                                <div class="js-multi-kurir-box {{ $defaultMetode === 'ambil' ? 'hidden' : '' }} pt-2 border-t border-slate-200/70" data-store-id="{{ $store->id }}">
                                    <div class="flex items-center justify-between gap-2 mb-2">
                                        <span class="block text-[11px] font-bold text-slate-600">Pilih Kurir Pengiriman:</span>
                                        <span class="js-multi-jarak text-[10px] font-semibold text-primary" data-store-id="{{ $store->id }}">
                                            {{ $jarakToko !== null ? number_format($jarakToko, 1, ',', '.') . ' km' : '' }}
                                        </span>
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                        @foreach ($opsiToko as $kode => $k)
                                            @php $avail = $k['available'] ?? true; @endphp
                                            <label class="js-multi-kurir-card {{ $avail ? 'cursor-pointer' : 'opacity-50 cursor-not-allowed' }}" data-store-id="{{ $store->id }}" data-kurir="{{ $kode }}">
                                                <input type="radio" name="kurir[{{ $store->id }}]" value="{{ $kode }}"
                                                       data-store-id="{{ $store->id }}"
                                                       data-tarif="{{ $k['tarif'] }}"
                                                       class="js-multi-kurir peer sr-only"
                                                       @checked($defaultKurirToko === $kode)
                                                       @disabled(! $avail)>
                                                <div class="rounded-xl border border-slate-200 bg-white px-3 py-2 flex items-center justify-between gap-1.5 transition-all peer-checked:border-primary peer-checked:bg-emerald-50/60">
                                                    <div class="min-w-0">
                                                        <span class="block text-[11px] font-bold text-slate-800 truncate">{{ $k['nama'] }}</span>
                                                        <span class="js-multi-kurir-sub block text-[10px] text-slate-500">
                                                            @if (! $avail && ! empty($k['reason']))
                                                                {{ $k['reason'] }}
                                                            @else
                                                                {{ $k['estimasi'] }}
                                                            @endif
                                                        </span>
                                                    </div>
                                                    <span class="js-multi-kurir-tarif text-[11px] font-extrabold text-primary shrink-0">
                                                        {{ $avail ? 'Rp ' . number_format($k['tarif'], 0, ',', '.') : 'N/A' }}
                                                    </span>
                                                </div>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- NAMA PENERIMA --}}
                    <div>
                        <label for="nama_penerima" class="block text-xs font-bold text-slate-700 mb-1.5">Nama Penerima / Pengambil</label>
                        <input type="text" id="nama_penerima" name="nama_penerima" required maxlength="100"
                               value="{{ old('nama_penerima', $user->name) }}"
                               class="w-full px-4 py-2.5 rounded-xl border text-sm outline-none transition shadow-2xs
                                      @error('nama_penerima') border-red-400 @else border-slate-200 focus:border-primary focus:ring-2 focus:ring-primary/20 @enderror">
                        @error('nama_penerima')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    {{-- NOMOR HP --}}
                    <div>
                        <label for="no_hp" class="block text-xs font-bold text-slate-700 mb-1.5">Nomor HP Aktif</label>
                        <input type="text" id="no_hp" name="no_hp" required maxlength="20" placeholder="08xxxxxxxxxx"
                               value="{{ old('no_hp', $user->no_hp) }}"
                               class="w-full px-4 py-2.5 rounded-xl border text-sm outline-none transition shadow-2xs
                                      @error('no_hp') border-red-400 @else border-slate-200 focus:border-primary focus:ring-2 focus:ring-primary/20 @enderror">
                        @error('no_hp')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    {{-- ALAMAT PENGIRIMAN --}}
                    <div id="field-alamat-multi" class="space-y-4">
                        @include('partials.map-picker', [
                            'lat' => $user->latitude,
                            'lng' => $user->longitude,
                            'alamatId' => 'alamat',
                        ])

                        <div>
                            <label for="alamat" class="block text-xs font-bold text-slate-700 mb-1.5">
                                Alamat Lengkap Pengiriman <span class="text-red-500">*</span>
                            </label>
                            <textarea id="alamat" name="alamat" rows="3" maxlength="500"
                                      placeholder="Jalan, nomor rumah, RT/RW, kelurahan, kecamatan, kota tujuan pengiriman"
                                      class="w-full px-4 py-2.5 rounded-xl border text-sm outline-none transition resize-none shadow-2xs
                                             @error('alamat') border-red-400 @else border-slate-200 focus:border-primary focus:ring-2 focus:ring-primary/20 @enderror">{{ old('alamat', $user->alamat) }}</textarea>
                            @error('alamat')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label for="patokan" class="block text-xs font-bold text-slate-700 mb-1.5">
                                Patokan Lokasi <span class="font-normal text-slate-400">(opsional)</span>
                            </label>
                            <input type="text" id="patokan" name="patokan" maxlength="255"
                                   value="{{ old('patokan', $user->patokan) }}"
                                   placeholder="Contoh: Rumah pagar hijau sebelah minimarket / depan masjid"
                                   class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition shadow-2xs">
                        </div>
                    </div>

                    {{-- CATATAN --}}
                    <div>
                        <label for="catatan" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Catatan untuk Penjual <span class="font-normal text-slate-400">(opsional)</span>
                        </label>
                        <textarea id="catatan" name="catatan" rows="2" maxlength="500"
                                  placeholder="Contoh: mohon dipacking rapi dan aman"
                                  class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 resize-none shadow-2xs">{{ old('catatan') }}</textarea>
                    </div>

                    {{-- METODE PEMBAYARAN --}}
                    <div>
                        <span class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2.5">Metode Pembayaran</span>
                        <div class="rounded-2xl border-2 border-primary bg-emerald-50/50 p-4 flex items-center justify-between gap-3 shadow-2xs">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="text-sm font-bold text-slate-900">Pembayaran Aman via Midtrans</span>
                                    <span class="text-[10px] font-extrabold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800">Gabungan</span>
                                </div>
                                <p class="text-[11px] text-slate-600 mt-1">
                                    QRIS, Virtual Account (BCA, BRI, BNI, Mandiri), GoPay, dan ShopeePay untuk semua toko terpilih sekaligus.
                                </p>
                            </div>
                        </div>
                    </div>

                    <button type="submit"
                            class="w-full py-3.5 rounded-xl bg-emerald-600 text-white text-sm font-bold shadow-md hover:bg-emerald-700 active-press transition-all flex items-center justify-center gap-2">
                        <span>Buat Pesanan &amp; Bayar Sekarang</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                        </svg>
                    </button>
                </form>
            </div>

            {{-- RINGKASAN --}}
            <div class="lg:col-span-2">
                <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-6 sticky top-24 space-y-5">
                    <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider">Ringkasan Pesanan</h2>

                    @foreach ($perToko as $storeItems)
                        @php $store = $storeItems->first()->plant->store; @endphp
                        <div class="pb-4 border-b border-slate-100 last:border-0 last:pb-0">
                            <p class="text-xs font-extrabold text-primary mb-2">{{ $store->nama_toko }}</p>
                            <div class="space-y-2">
                                @foreach ($storeItems as $item)
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0 flex-1">
                                            <p class="text-sm font-bold text-slate-900 truncate">{{ $item->plant->nama }}</p>
                                            <p class="text-xs text-slate-500">{{ $item->jumlah }} × {{ $item->plant->harga_rupiah }}</p>
                                        </div>
                                        <p class="text-sm font-black text-slate-900 whitespace-nowrap">{{ $item->subtotal_rupiah }}</p>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach

                    <div class="pt-4 border-t border-slate-100 space-y-2 text-xs">
                        <div class="flex items-center justify-between text-slate-600">
                            <span>Subtotal Produk</span>
                            <span class="font-bold text-slate-900">Rp {{ number_format($total, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex items-center justify-between text-slate-600">
                            <span>Total Ongkos Kirim</span>
                            <span id="multi-summary-ongkir" class="font-bold text-slate-900">Rp 0</span>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-200 flex items-center justify-between">
                        <span class="text-sm font-bold text-slate-700">Total Pembayaran</span>
                        <span id="multi-summary-total" class="text-xl font-black text-primary">Rp {{ number_format($total, 0, ',', '.') }}</span>
                    </div>

                    <div class="p-4 rounded-2xl bg-sky-50 border border-sky-200 text-[11px] text-sky-950 leading-relaxed">
                        Pembayaran diproses aman melalui <strong>TanamKu (Midtrans)</strong>. Pesanan otomatis diteruskan ke masing-masing toko setelah lunas.
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const fieldAlamat = document.getElementById('field-alamat-multi');
        const inputAlamat = document.getElementById('alamat');
        const ongkirEl = document.getElementById('multi-summary-ongkir');
        const totalEl = document.getElementById('multi-summary-total');
        const subtotalProduk = {{ (float) $total }};
        const formatRupiah = (n) => 'Rp ' + Math.round(n).toLocaleString('id-ID');

        function syncAll() {
            const checkedMetode = Array.from(document.querySelectorAll('.js-multi-metode:checked'));
            const needsShipping = checkedMetode.some((el) => el.value === 'kirim');

            if (fieldAlamat) fieldAlamat.classList.toggle('hidden', !needsShipping);
            if (inputAlamat) {
                if (needsShipping) {
                    inputAlamat.setAttribute('required', 'required');
                } else {
                    inputAlamat.removeAttribute('required');
                }
            }

            let totalOngkir = 0;
            checkedMetode.forEach((metodeEl) => {
                const storeId = metodeEl.dataset.storeId;
                const kurirBox = document.querySelector('.js-multi-kurir-box[data-store-id="' + storeId + '"]');
                if (kurirBox) {
                    kurirBox.classList.toggle('hidden', metodeEl.value === 'ambil');
                }
                if (metodeEl.value === 'kirim') {
                    const activeKurir = document.querySelector('.js-multi-kurir[data-store-id="' + storeId + '"]:checked');
                    if (activeKurir) {
                        totalOngkir += parseFloat(activeKurir.dataset.tarif || '0');
                    }
                }
            });

            if (ongkirEl) ongkirEl.textContent = totalOngkir > 0 ? formatRupiah(totalOngkir) : 'Gratis';
            if (totalEl) totalEl.textContent = formatRupiah(subtotalProduk + totalOngkir);
        }

        document.querySelectorAll('.js-multi-metode, .js-multi-kurir').forEach((radio) => {
            radio.addEventListener('change', syncAll);
        });

        window.addEventListener('tanamku:coords-changed', async function (e) {
            const { lat, lng } = e.detail || {};
            if (!lat || !lng) return;

            const storesPayload = [
                @foreach ($perToko as $storeId => $storeItems)
                    { id: {{ (int) $storeId }}, qty: {{ (int) $storeItems->sum('jumlah') }} },
                @endforeach
            ];

            try {
                const res = await fetch(@json(route('checkout.shipping.quote')), {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': @json(csrf_token()),
                    },
                    body: JSON.stringify({ latitude: lat, longitude: lng, stores: storesPayload }),
                });
                const data = await res.json();
                Object.entries(data.stores || {}).forEach(([storeId, info]) => {
                    const jarakEl = document.querySelector('.js-multi-jarak[data-store-id="' + storeId + '"]');
                    if (jarakEl && info.jarak_km !== null) {
                        jarakEl.textContent = Number(info.jarak_km).toLocaleString('id-ID') + ' km';
                    }

                    Object.entries(info.kurir || {}).forEach(([kode, k]) => {
                        const card = document.querySelector('.js-multi-kurir-card[data-store-id="' + storeId + '"][data-kurir="' + kode + '"]');
                        if (!card) return;
                        const radio = card.querySelector('.js-multi-kurir');
                        const sub = card.querySelector('.js-multi-kurir-sub');
                        const tarifEl = card.querySelector('.js-multi-kurir-tarif');

                        if (radio) {
                            radio.dataset.tarif = k.tarif;
                            radio.disabled = !k.available;
                            if (!k.available && radio.checked) {
                                radio.checked = false;
                                const jne = document.querySelector('.js-multi-kurir[data-store-id="' + storeId + '"][value="jne"]');
                                if (jne) jne.checked = true;
                            }
                        }
                        card.classList.toggle('opacity-50', !k.available);
                        card.classList.toggle('cursor-not-allowed', !k.available);
                        card.classList.toggle('cursor-pointer', k.available);
                        if (sub) sub.textContent = k.available ? k.estimasi : (k.reason || 'Tidak tersedia');
                        if (tarifEl) tarifEl.textContent = k.available ? formatRupiah(k.tarif) : 'N/A';
                    });
                });

                syncAll();
            } catch (err) {}
        });

        syncAll();
    });
</script>
@endpush
