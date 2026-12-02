@extends('layouts.app')

@section('title', 'Lengkapi Alamat & Titik Peta — TanamKu')

@section('content')
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        @include('partials.alert')

        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-6 sm:p-8">
            <div class="pb-5 border-b border-slate-100">
                <span class="inline-block text-[11px] font-extrabold uppercase tracking-wider text-primary bg-emerald-50 px-3 py-1 rounded-full border border-emerald-200 mb-2">
                    Alamat Pengiriman Pembeli
                </span>
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Lengkapi Alamat &amp; Titik Peta</h1>
                <p class="mt-1 text-xs sm:text-sm text-slate-500">
                    Pilih lokasi rumah/tujuan Anda di peta dan isi patokan agar kurir mudah menemukan alamat serta menghitung ongkir Instan secara akurat.
                </p>
            </div>

            <form method="POST" action="{{ route('profile.address.update') }}" class="mt-6 space-y-5">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="no_hp" class="block text-xs font-bold text-slate-700 mb-1.5">Nomor HP Aktif <span class="text-red-500">*</span></label>
                        <input type="text" id="no_hp" name="no_hp" required maxlength="20"
                               value="{{ old('no_hp', $user->no_hp) }}"
                               placeholder="08xxxxxxxxxx"
                               class="w-full px-4 py-2.5 rounded-xl border text-sm outline-none transition @error('no_hp') border-red-400 @else border-slate-200 focus:border-primary focus:ring-2 focus:ring-primary/20 @enderror">
                        @error('no_hp')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="kota" class="block text-xs font-bold text-slate-700 mb-1.5">Kota / Kabupaten <span class="text-red-500">*</span></label>
                        <input type="text" id="kota" name="kota" required maxlength="100"
                               value="{{ old('kota', $user->kota) }}"
                               placeholder="Contoh: Jakarta Barat / Bandung"
                               class="w-full px-4 py-2.5 rounded-xl border text-sm outline-none transition @error('kota') border-red-400 @else border-slate-200 focus:border-primary focus:ring-2 focus:ring-primary/20 @enderror">
                        @error('kota')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>

                @include('partials.map-picker', [
                    'lat' => $user->latitude,
                    'lng' => $user->longitude,
                    'alamatId' => 'alamat',
                    'kotaId' => 'kota',
                ])

                <div>
                    <label for="alamat" class="block text-xs font-bold text-slate-700 mb-1.5">Alamat Lengkap <span class="text-red-500">*</span></label>
                    <textarea id="alamat" name="alamat" rows="3" required maxlength="500"
                              placeholder="Nama jalan, nomor rumah, RT/RW, kelurahan, kecamatan"
                              class="w-full px-4 py-2.5 rounded-xl border text-sm outline-none transition resize-none @error('alamat') border-red-400 @else border-slate-200 focus:border-primary focus:ring-2 focus:ring-primary/20 @enderror">{{ old('alamat', $user->alamat) }}</textarea>
                    @error('alamat')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="patokan" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Patokan Lokasi <span class="font-normal text-slate-400">(opsional, sangat membantu kurir)</span>
                    </label>
                    <input type="text" id="patokan" name="patokan" maxlength="255"
                           value="{{ old('patokan', $user->patokan) }}"
                           placeholder="Contoh: Rumah pagar hijau sebelah minimarket / depan masjid"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition">
                </div>

                <div class="pt-2 flex flex-col sm:flex-row gap-3">
                    <button type="submit"
                            class="flex-1 py-3 px-6 rounded-xl bg-primary text-white text-sm font-bold shadow-md hover:bg-primary-hover transition-all">
                        Simpan Alamat &amp; Lanjut Belanja
                    </button>
                    <a href="{{ route('plants.index') }}"
                       class="py-3 px-5 rounded-xl bg-slate-100 text-slate-700 text-sm font-bold text-center hover:bg-slate-200 transition-colors">
                        Nanti Saja
                    </a>
                </div>
            </form>
        </div>
    </div>
@endsection
