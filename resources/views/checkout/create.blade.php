@extends('layouts.app')

@section('title', 'Checkout — ' . $store->nama_toko)

@section('content')
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        @include('partials.alert')

        <nav class="text-xs text-gray-500 mb-5">
            <a href="{{ route('carts.index') }}" class="hover:text-primary">Keranjang</a>
            <span class="mx-1.5">/</span>
            <span class="text-gray-800 font-medium">Checkout</span>
        </nav>

        <h1 class="text-2xl font-extrabold text-gray-900 tracking-tight">Checkout ke {{ $store->nama_toko }}</h1>
        <p class="mt-1 text-sm text-gray-600">
            Pesanan dicatat dan pembayaran diproses langsung secara aman di dalam sistem TanamKu.
        </p>

        @php
            $tersediaKirim = $store->metode_serah === 'keduanya' || $store->metode_serah === 'kirim';
            $tersediaAmbil = $store->metode_serah === 'keduanya' || $store->metode_serah === 'ambil';
            $defaultMetode = old('metode_serah', $store->metode_serah === 'ambil' ? 'ambil' : 'kirim');
            $isAmbilAwal = $defaultMetode === 'ambil';
        @endphp

        {{-- ALUR CHECKOUT STEPPER --}}
        <div class="mt-6 p-3 sm:p-4 rounded-2xl bg-white border border-slate-200/80 shadow-2xs">
            <div class="grid grid-cols-3 gap-1.5 sm:gap-2 text-center text-[11px] sm:text-xs">
                <div class="flex items-center gap-1.5 sm:gap-2 justify-center text-emerald-700 font-semibold">
                    <span class="w-5 h-5 sm:w-6 sm:h-6 rounded-full bg-emerald-100 flex items-center justify-center text-[10px] sm:text-xs shrink-0 font-bold">✓</span>
                    <span class="truncate">1. Keranjang</span>
                </div>
                <div class="flex items-center gap-1.5 sm:gap-2 justify-center text-primary font-bold">
                    <span class="w-5 h-5 sm:w-6 sm:h-6 rounded-full bg-primary text-white flex items-center justify-center text-[10px] sm:text-xs shrink-0 shadow-2xs font-extrabold">2</span>
                    <span id="stepper-step2-text" class="truncate">{{ $isAmbilAwal ? '2. Ambil di Toko' : '2. Data Pengiriman' }}</span>
                </div>
                <div class="flex items-center gap-1.5 sm:gap-2 justify-center text-slate-400 font-medium">
                    <span class="w-5 h-5 sm:w-6 sm:h-6 rounded-full bg-slate-100 flex items-center justify-center text-[10px] sm:text-xs shrink-0 font-semibold">3</span>
                    <span id="stepper-step3-text" class="truncate">3. Pembayaran</span>
                </div>
            </div>
        </div>

        <div class="mt-6 grid grid-cols-1 lg:grid-cols-5 gap-6">
            {{-- FORM --}}
            <div class="lg:col-span-3">
                <form method="POST" action="{{ route('checkout.store', $store) }}" class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-5 sm:p-7 space-y-5 sm:space-y-6">
                    @csrf
                    @foreach ($items as $item)
                        <input type="hidden" name="items[]" value="{{ $item->id }}">
                    @endforeach

                    {{-- PILIHAN METODE PENYERAHAN --}}
                    <div>
                        <div class="flex items-center justify-between mb-2.5">
                            <span class="block text-xs font-bold uppercase tracking-wider text-slate-700">Pilih Metode Penyerahan</span>
                            <span class="text-[11px] text-slate-500 font-medium">Toko: {{ $store->metode_serah_label }}</span>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            {{-- Opsi Kirim --}}
                            <label class="cursor-pointer {{ $tersediaKirim ? '' : 'opacity-40 pointer-events-none' }}">
                                <input type="radio" name="metode_serah" value="kirim" class="peer sr-only"
                                       @checked($defaultMetode === 'kirim')
                                       @disabled(! $tersediaKirim)>
                                <div class="rounded-2xl border-2 border-slate-200 p-4 text-center transition-all peer-checked:border-primary peer-checked:bg-emerald-50/50 peer-checked:shadow-sm">
                                    <div class="w-9 h-9 mx-auto rounded-xl bg-slate-100 peer-checked:bg-primary-light flex items-center justify-center text-slate-700 mb-2">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0" />
                                        </svg>
                                    </div>
                                    <span class="block text-sm font-bold text-slate-800">Dikirim Ekspedisi</span>
                                    <span class="block text-[11px] text-slate-500 mt-0.5">Kirim ke alamat Anda</span>
                                </div>
                            </label>

                            {{-- Opsi Ambil di Toko --}}
                            <label class="cursor-pointer {{ $tersediaAmbil ? '' : 'opacity-40 pointer-events-none' }}">
                                <input type="radio" name="metode_serah" value="ambil" class="peer sr-only"
                                       @checked($defaultMetode === 'ambil')
                                       @disabled(! $tersediaAmbil)>
                                <div class="rounded-2xl border-2 border-slate-200 p-4 text-center transition-all peer-checked:border-primary peer-checked:bg-emerald-50/50 peer-checked:shadow-sm">
                                    <div class="w-9 h-9 mx-auto rounded-xl bg-slate-100 peer-checked:bg-primary-light flex items-center justify-center text-slate-700 mb-2">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                        </svg>
                                    </div>
                                    <span class="block text-sm font-bold text-slate-800">Ambil di Toko</span>
                                    <span class="block text-[11px] text-slate-500 mt-0.5">Bebas biaya ongkir</span>
                                </div>
                            </label>
                        </div>
                        @error('metode_serah')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    {{-- BOX INFORMASI LOKASI TOKO (HANYA MUNCUL SAAT "AMBIL DI TOKO") --}}
                    <div id="box-alamat-toko" class="{{ $isAmbilAwal ? '' : 'hidden' }} p-5 rounded-2xl bg-emerald-50 border border-emerald-200 text-slate-800 transition-all">
                        <div class="flex items-start gap-3">
                            <div class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center shrink-0 mt-0.5 shadow-xs">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2">
                                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-emerald-800">Lokasi Pengambilan (Alamat Toko)</span>
                                    <span class="text-[10px] font-bold bg-emerald-200 text-emerald-900 px-2.5 py-0.5 rounded-full">Bebas Ongkir</span>
                                </div>
                                <h3 class="text-base font-bold text-slate-900 mt-1">{{ $store->nama_toko }}</h3>
                                <p class="text-xs text-slate-700 mt-1 leading-relaxed">{{ $store->alamat }}</p>
                                <p class="text-xs font-semibold text-emerald-900 mt-1">Kota: {{ $store->kota }}</p>

                                <div class="mt-2.5 p-3 rounded-xl bg-white/90 border border-emerald-100 text-[11px] text-emerald-900 leading-snug">
                                    📍 <strong>Panduan:</strong> Anda tidak perlu mengisi alamat rumah. Selesaikan pembayaran di TanamKu dan pantau status pesanan hingga siap diambil di toko.
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- NAMA --}}
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="nama_penerima" id="label-nama-penerima" class="block text-xs font-bold text-slate-700">
                                {{ $isAmbilAwal ? 'Nama Pengambil' : 'Nama Penerima' }}
                            </label>
                            <span id="hint-nama-penerima" class="text-[11px] text-slate-400">
                                {{ $isAmbilAwal ? 'Orang yang akan mengambil tanaman di toko' : 'Nama penerima paket pesanan' }}
                            </span>
                        </div>
                        <input type="text" id="nama_penerima" name="nama_penerima" required maxlength="100"
                               value="{{ old('nama_penerima', $user->name) }}"
                               class="w-full px-4 py-2.5 rounded-xl border text-sm outline-none transition shadow-2xs
                                      @error('nama_penerima') border-red-400 @else border-slate-200 focus:border-primary focus:ring-2 focus:ring-primary/20 @enderror">
                        @error('nama_penerima')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    {{-- NOMOR HP / WHATSAPP --}}
                    <div>
                        <label for="no_hp" class="block text-xs font-bold text-slate-700 mb-1.5">Nomor HP / WhatsApp Aktif</label>
                        <input type="text" id="no_hp" name="no_hp" required maxlength="20" placeholder="08xxxxxxxxxx"
                               value="{{ old('no_hp', $user->no_hp) }}"
                               class="w-full px-4 py-2.5 rounded-xl border text-sm outline-none transition shadow-2xs
                                      @error('no_hp') border-red-400 @else border-slate-200 focus:border-primary focus:ring-2 focus:ring-primary/20 @enderror">
                        @error('no_hp')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    {{-- ALAMAT PENGIRIMAN (HANYA DITAMPILKAN SAAT METODE "DIKIRIM") --}}
                    <div id="field-alamat-pengiriman" class="{{ $isAmbilAwal ? 'hidden' : '' }} space-y-4">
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
                                      {{ $isAmbilAwal ? '' : 'required' }}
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

                    {{-- PILIHAN KURIR PENGIRIMAN (HANYA MUNCUL SAAT "DIKIRIM") --}}
                    @php
                        $defaultKurir = old('kurir', 'jne');
                        if (! ($opsiKurir[$defaultKurir]['available'] ?? true)) {
                            $defaultKurir = 'jne';
                        }
                    @endphp
                    <div id="field-kurir-pengiriman" class="{{ $isAmbilAwal ? 'hidden' : '' }}">
                        <div class="flex items-center justify-between gap-2 mb-2.5">
                            <span class="block text-xs font-bold uppercase tracking-wider text-slate-700">Pilih Kurir Pengiriman</span>
                            <span id="checkout-jarak-badge" class="text-[11px] font-semibold text-primary">
                                {{ $jarakKm !== null ? 'Jarak dari toko: ' . number_format($jarakKm, 1, ',', '.') . ' km' : '' }}
                            </span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            @foreach ($opsiKurir as $kode => $k)
                                @php $avail = $k['available'] ?? true; @endphp
                                <label class="js-kurir-card {{ $avail ? 'cursor-pointer' : 'opacity-50 cursor-not-allowed' }}" data-kurir="{{ $kode }}">
                                    <input type="radio" name="kurir" value="{{ $kode }}"
                                           data-tarif="{{ $k['tarif'] }}"
                                           class="js-kurir-radio peer sr-only"
                                           @checked($defaultKurir === $kode)
                                           @disabled(! $avail)>
                                    <div class="rounded-2xl border-2 border-slate-200 p-3.5 transition-all peer-checked:border-primary peer-checked:bg-emerald-50/50 peer-checked:shadow-2xs flex items-center justify-between gap-2">
                                        <div class="min-w-0">
                                            <span class="block text-xs font-extrabold text-slate-900">{{ $k['nama'] }}</span>
                                            <span class="js-kurir-sub block text-[11px] text-slate-500 mt-0.5">
                                                @if (! $avail && ! empty($k['reason']))
                                                    {{ $k['reason'] }}
                                                @else
                                                    Estimasi {{ $k['estimasi'] }}{{ $kode === 'instan' && ! empty($k['reason']) ? ' · ' . $k['reason'] : '' }}
                                                @endif
                                            </span>
                                        </div>
                                        <span class="js-kurir-tarif text-xs font-black text-primary whitespace-nowrap">
                                            {{ $avail ? 'Rp ' . number_format($k['tarif'], 0, ',', '.') : 'N/A' }}
                                        </span>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                        @error('kurir')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    {{-- CATATAN --}}
                    <div>
                        <label for="catatan" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Catatan untuk Penjual <span class="font-normal text-slate-400">(opsional)</span>
                        </label>
                        <textarea id="catatan" name="catatan" rows="2" maxlength="500"
                                  placeholder="{{ $isAmbilAwal ? 'Contoh: perkiraan saya ambil hari Sabtu sekitar jam 14:00' : 'Contoh: mohon dipacking kardus tebal, kirim sore hari' }}"
                                  class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 resize-none shadow-2xs">{{ old('catatan') }}</textarea>
                    </div>

                    {{-- METODE PEMBAYARAN --}}
                    <div>
                        <span class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2.5">Metode Pembayaran</span>
                        <div class="rounded-2xl border-2 border-primary bg-emerald-50/50 p-4 flex items-center justify-between gap-3 shadow-2xs">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="text-sm font-bold text-slate-900">Pembayaran Aman via Midtrans</span>
                                    <span class="text-[10px] font-extrabold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800">Terverifikasi</span>
                                </div>
                                <p class="text-[11px] text-slate-600 mt-1">
                                    QRIS, Virtual Account (BCA, BRI, BNI, Mandiri), GoPay, dan ShopeePay langsung di dalam TanamKu.
                                </p>
                            </div>
                        </div>
                    </div>

                    <button type="submit" id="btn-submit-checkout"
                            class="w-full py-3.5 rounded-xl bg-emerald-600 text-white text-sm font-bold shadow-md hover:bg-emerald-700 active-press transition-all flex items-center justify-center gap-2">
                        <span id="btn-submit-text">Buat Pesanan &amp; Bayar Sekarang</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                        </svg>
                    </button>
                </form>
            </div>

            {{-- RINGKASAN --}}
            <div class="lg:col-span-2">
                <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-6 sticky top-24">
                    <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider">Ringkasan Pesanan</h2>

                    <div class="mt-4 space-y-3">
                        @foreach ($items as $item)
                            <div class="flex items-start justify-between gap-3 pb-2 border-b border-slate-100 last:border-0 last:pb-0">
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-bold text-slate-900 truncate">{{ $item->plant->nama }}</p>
                                    <p class="text-xs text-slate-500 mt-0.5">{{ $item->jumlah }} × {{ $item->plant->harga_rupiah }}</p>
                                </div>
                                <p class="text-sm font-black text-slate-900 whitespace-nowrap">{{ $item->subtotal_rupiah }}</p>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-4 pt-4 border-t border-slate-100 space-y-2 text-xs">
                        <div class="flex items-center justify-between text-slate-600">
                            <span>Subtotal Produk</span>
                            <span class="font-bold text-slate-900">Rp {{ number_format($total, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex items-center justify-between text-slate-600">
                            <span>Ongkos Kirim</span>
                            <span id="summary-ongkir" class="font-bold text-slate-900">
                                {{ $isAmbilAwal ? 'Gratis' : 'Rp ' . number_format($opsiKurir[$defaultKurir]['tarif'] ?? 15000, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>

                    <div class="mt-3 pt-3 border-t border-slate-200 flex items-center justify-between">
                        <span class="text-sm font-bold text-slate-700">Total Pembayaran</span>
                        <span id="summary-total" class="text-xl font-black text-primary">
                            Rp {{ number_format($total + ($isAmbilAwal ? 0 : ($opsiKurir[$defaultKurir]['tarif'] ?? 15000)), 0, ',', '.') }}
                        </span>
                    </div>

                    {{-- KOTAK INFORMASI STATUS METODE DI RINGKASAN --}}
                    <div id="ringkasan-metode-info" class="mt-5 p-4 rounded-2xl bg-sky-50 border border-sky-200 text-[11px] text-sky-950 leading-relaxed">
                        @if ($isAmbilAwal)
                            Pesanan akan <strong>diambil langsung</strong> di toko <strong>{{ $store->nama_toko }}</strong>. Pembayaran diproses aman melalui sistem TanamKu.
                        @else
                            Pembayaran diproses aman melalui <strong>TanamKu (Midtrans)</strong>. Dana diteruskan ke penjual <strong>{{ $store->nama_toko }}</strong> setelah pesanan diproses.
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const radios = document.querySelectorAll('input[name="metode_serah"]');
        const boxToko = document.getElementById('box-alamat-toko');
        const fieldAlamat = document.getElementById('field-alamat-pengiriman');
        const fieldKurir = document.getElementById('field-kurir-pengiriman');
        const inputAlamat = document.getElementById('alamat');
        const labelNama = document.getElementById('label-nama-penerima');
        const hintNama = document.getElementById('hint-nama-penerima');
        const stepperText = document.getElementById('stepper-step2-text');
        const inputCatatan = document.getElementById('catatan');
        const ringkasanInfo = document.getElementById('ringkasan-metode-info');
        const summaryOngkir = document.getElementById('summary-ongkir');
        const summaryTotal = document.getElementById('summary-total');
        const subtotalProduk = {{ (float) $total }};
        const namaToko = @json($store->nama_toko);
        const formatRupiah = (n) => 'Rp ' + Math.round(n).toLocaleString('id-ID');

        function updateTotals() {
            const activeMetode = document.querySelector('input[name="metode_serah"]:checked')?.value || 'kirim';
            let ongkir = 0;
            if (activeMetode !== 'ambil') {
                const activeKurir = document.querySelector('.js-kurir-radio:checked');
                ongkir = activeKurir ? parseFloat(activeKurir.dataset.tarif || '0') : 0;
            }
            if (summaryOngkir) summaryOngkir.textContent = ongkir > 0 ? formatRupiah(ongkir) : 'Gratis';
            if (summaryTotal) summaryTotal.textContent = formatRupiah(subtotalProduk + ongkir);
        }

        function toggleMetode(metode) {
            if (metode === 'ambil') {
                if (boxToko) boxToko.classList.remove('hidden');
                if (fieldAlamat) fieldAlamat.classList.add('hidden');
                if (fieldKurir) fieldKurir.classList.add('hidden');
                if (inputAlamat) inputAlamat.removeAttribute('required');
                if (labelNama) labelNama.textContent = 'Nama Pengambil';
                if (hintNama) hintNama.textContent = 'Orang yang akan mengambil tanaman di toko';
                if (stepperText) stepperText.textContent = '2. Pengambilan di Toko';
                if (inputCatatan && !inputCatatan.value) {
                    inputCatatan.placeholder = 'Contoh: perkiraan saya ambil hari Sabtu sekitar jam 14:00';
                }
                if (ringkasanInfo) {
                    ringkasanInfo.className = 'mt-5 p-3.5 rounded-lg bg-emerald-50 border border-emerald-200 text-[11px] text-emerald-950 leading-relaxed';
                    ringkasanInfo.innerHTML = 'Pesanan akan <strong>diambil langsung</strong> di toko <strong>' + namaToko + '</strong> (bebas ongkir). Pembayaran diproses aman melalui sistem TanamKu.';
                }
            } else {
                if (boxToko) boxToko.classList.add('hidden');
                if (fieldAlamat) fieldAlamat.classList.remove('hidden');
                if (fieldKurir) fieldKurir.classList.remove('hidden');
                if (inputAlamat) inputAlamat.setAttribute('required', 'required');
                if (labelNama) labelNama.textContent = 'Nama Penerima';
                if (hintNama) hintNama.textContent = 'Nama penerima paket pesanan';
                if (stepperText) stepperText.textContent = '2. Data Pengiriman';
                if (inputCatatan && !inputCatatan.value) {
                    inputCatatan.placeholder = 'Contoh: mohon dipacking kardus tebal, kirim sore hari';
                }
                if (ringkasanInfo) {
                    ringkasanInfo.className = 'mt-5 p-3.5 rounded-lg bg-sky-50 border border-sky-200 text-[11px] text-sky-900 leading-relaxed';
                    ringkasanInfo.innerHTML = 'Pembayaran diproses aman melalui <strong>TanamKu (Midtrans)</strong>. Dana diteruskan ke penjual <strong>' + namaToko + '</strong> setelah pesanan diproses.';
                }
            }
            updateTotals();
        }

        document.querySelectorAll('.js-kurir-radio').forEach((r) => {
            r.addEventListener('change', updateTotals);
        });

        window.addEventListener('tanamku:coords-changed', async function (e) {
            const { lat, lng } = e.detail || {};
            if (!lat || !lng) return;

            try {
                const res = await fetch(@json(route('checkout.shipping.quote')), {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': @json(csrf_token()),
                    },
                    body: JSON.stringify({
                        latitude: lat,
                        longitude: lng,
                        stores: [{ id: {{ (int) $store->id }}, qty: {{ (int) $items->sum('jumlah') }} }],
                    }),
                });
                const data = await res.json();
                const info = data.stores?.[{{ (int) $store->id }}];
                if (!info) return;

                const jarakBadge = document.getElementById('checkout-jarak-badge');
                if (jarakBadge && info.jarak_km !== null) {
                    jarakBadge.textContent = 'Jarak dari toko: ' + Number(info.jarak_km).toLocaleString('id-ID') + ' km';
                }

                Object.entries(info.kurir || {}).forEach(([kode, k]) => {
                    const card = document.querySelector('.js-kurir-card[data-kurir="' + kode + '"]');
                    if (!card) return;
                    const radio = card.querySelector('.js-kurir-radio');
                    const sub = card.querySelector('.js-kurir-sub');
                    const tarifEl = card.querySelector('.js-kurir-tarif');

                    if (radio) {
                        radio.dataset.tarif = k.tarif;
                        radio.disabled = !k.available;
                        if (!k.available && radio.checked) {
                            radio.checked = false;
                            const jne = document.querySelector('.js-kurir-radio[value="jne"]');
                            if (jne) jne.checked = true;
                        }
                    }
                    card.classList.toggle('opacity-50', !k.available);
                    card.classList.toggle('cursor-not-allowed', !k.available);
                    card.classList.toggle('cursor-pointer', k.available);

                    if (sub) {
                        sub.textContent = k.available
                            ? ('Estimasi ' + k.estimasi + (kode === 'instan' && k.reason ? ' · ' + k.reason : ''))
                            : (k.reason || 'Tidak tersedia');
                    }
                    if (tarifEl) {
                        tarifEl.textContent = k.available ? formatRupiah(k.tarif) : 'N/A';
                    }
                });

                updateTotals();
            } catch (err) {}
        });

        radios.forEach(function (radio) {
            radio.addEventListener('change', function () {
                toggleMetode(this.value);
            });
        });

        const activeRadio = document.querySelector('input[name="metode_serah"]:checked');
        if (activeRadio) {
            toggleMetode(activeRadio.value);
        }
    });
</script>
@endpush
