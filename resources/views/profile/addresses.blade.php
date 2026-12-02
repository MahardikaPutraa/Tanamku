@extends('layouts.app')

@section('title', 'Daftar Alamat — TanamKu')

@section('content')
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-10 space-y-5">
        @include('partials.alert')

        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-6 sm:p-8 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-100">
                <div>
                    <h1 class="text-lg sm:text-xl font-extrabold text-slate-900">Daftar Alamat Pengiriman</h1>
                    <p class="text-xs text-slate-500 mt-0.5">Kelola alamat rumah, kantor, atau lokasi lain beserta titik peta.</p>
                </div>
                <button type="button" id="toggle-add-address-btn"
                        class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-primary-light text-primary text-xs font-extrabold hover:bg-emerald-100 transition-colors">
                    <span>+ Tambah Alamat Baru</span>
                </button>
            </div>

            @if ($addresses->isNotEmpty())
                <div class="space-y-3">
                    @foreach ($addresses as $addr)
                        <div class="p-4 sm:p-5 rounded-2xl border transition-all {{ $addr->is_primary ? 'border-primary bg-emerald-50/40 shadow-2xs' : 'border-slate-200 bg-white' }}">
                            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                                <div class="space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-xs font-extrabold text-slate-900">{{ $addr->label }}</span>
                                        @if ($addr->is_primary)
                                            <span class="px-2 py-0.5 rounded-md bg-primary text-white text-[10px] font-extrabold uppercase tracking-wide">
                                                Utama
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-sm font-bold text-slate-800">
                                        {{ $addr->nama_penerima }}
                                        <span class="font-normal text-slate-500">({{ $addr->no_hp }})</span>
                                    </p>
                                    <p class="text-xs text-slate-600 leading-relaxed">{{ $addr->alamat }}</p>
                                    <p class="text-xs font-semibold text-slate-700">{{ $addr->kota }}</p>
                                    @if ($addr->patokan)
                                        <p class="text-[11px] text-slate-500">Patokan: {{ $addr->patokan }}</p>
                                    @endif
                                </div>

                                <div class="flex items-center gap-2 shrink-0">
                                    @if (! $addr->is_primary)
                                        <form method="POST" action="{{ route('profile.addresses.primary', $addr) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                    class="px-3 py-1.5 rounded-xl border border-primary/40 text-primary text-xs font-bold hover:bg-primary hover:text-white transition-colors">
                                                Jadikan Utama
                                            </button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('profile.addresses.destroy', $addr) }}"
                                          onsubmit="return confirm('Hapus alamat ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="px-3 py-1.5 rounded-xl border border-rose-200 text-rose-600 text-xs font-bold hover:bg-rose-50 transition-colors">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @elseif ($user->alamat || $user->kota)
                <div class="p-4 sm:p-5 rounded-2xl border border-primary bg-emerald-50/40">
                    <div class="flex items-center gap-2 mb-1">
                        <span class="text-xs font-extrabold text-slate-900">Alamat Saat Ini</span>
                        <span class="px-2 py-0.5 rounded-md bg-primary text-white text-[10px] font-extrabold uppercase">Utama</span>
                    </div>
                    <p class="text-xs text-slate-700">{{ $user->alamat }}</p>
                    <p class="text-xs font-semibold text-slate-800 mt-0.5">{{ $user->kota }}</p>
                    @if ($user->patokan)
                        <p class="text-[11px] text-slate-500 mt-0.5">Patokan: {{ $user->patokan }}</p>
                    @endif
                </div>
            @else
                <div class="p-6 rounded-2xl bg-slate-50 border border-dashed border-slate-300 text-center">
                    <p class="text-sm font-bold text-slate-700">Belum ada alamat tersimpan</p>
                    <p class="text-xs text-slate-500 mt-1">Tambahkan alamat pengiriman pertama Anda di bawah ini agar checkout lebih cepat.</p>
                </div>
            @endif

            @php
                $tampilkanFormAlamat = $addresses->isEmpty() || $errors->hasAny(['label', 'nama_penerima', 'no_hp', 'kota', 'alamat', 'latitude', 'longitude']);
            @endphp
            <div id="add-address-panel" class="{{ $tampilkanFormAlamat ? '' : 'hidden' }} pt-4 border-t border-slate-100">
                <h2 class="text-sm font-extrabold text-slate-900 mb-4">Tambah Alamat Baru</h2>

                <form method="POST" action="{{ route('profile.addresses.store') }}" class="space-y-4">
                    @csrf

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label for="label_alamat" class="block text-xs font-bold text-slate-700 mb-1.5">Label Alamat <span class="text-red-500">*</span></label>
                            <input type="text" id="label_alamat" name="label" required maxlength="50"
                                   value="{{ old('label', 'Rumah') }}"
                                   placeholder="Rumah / Kantor / Kos"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                            @error('label')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="nama_penerima" class="block text-xs font-bold text-slate-700 mb-1.5">Nama Penerima <span class="text-red-500">*</span></label>
                            <input type="text" id="nama_penerima" name="nama_penerima" required maxlength="100"
                                   value="{{ old('nama_penerima', $user->name) }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                            @error('nama_penerima')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="no_hp_alamat" class="block text-xs font-bold text-slate-700 mb-1.5">No. HP Penerima <span class="text-red-500">*</span></label>
                            <input type="text" id="no_hp_alamat" name="no_hp" required maxlength="20"
                                   value="{{ old('no_hp', $user->no_hp) }}"
                                   placeholder="08xxxxxxxxxx"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                            @error('no_hp')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="kota_baru" class="block text-xs font-bold text-slate-700 mb-1.5">Kota / Kabupaten <span class="text-red-500">*</span></label>
                            <input type="text" id="kota_baru" name="kota" required maxlength="100"
                                   value="{{ old('kota', $user->kota) }}"
                                   placeholder="Contoh: Kota Jakarta Selatan"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                            @error('kota')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="patokan_baru" class="block text-xs font-bold text-slate-700 mb-1.5">Patokan (Opsional)</label>
                            <input type="text" id="patokan_baru" name="patokan" maxlength="255"
                                   value="{{ old('patokan') }}"
                                   placeholder="Contoh: Rumah pagar hijau sebelah masjid"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
                        </div>
                    </div>

                    <div>
                        <label for="alamat_baru" class="block text-xs font-bold text-slate-700 mb-1.5">Alamat Lengkap <span class="text-red-500">*</span></label>
                        <textarea id="alamat_baru" name="alamat" rows="2" required maxlength="500"
                                  placeholder="Nama jalan, nomor rumah, RT/RW, kelurahan, kecamatan..."
                                  class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">{{ old('alamat') }}</textarea>
                        @error('alamat')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Pin Lokasi di Peta <span class="text-red-500">*</span></label>
                        @include('partials.map-picker', [
                            'lat' => old('latitude', $user->latitude),
                            'lng' => old('longitude', $user->longitude),
                            'alamatId' => 'alamat_baru',
                            'kotaId' => 'kota_baru',
                        ])
                        @error('latitude')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                        <input type="checkbox" name="is_primary" value="1" checked
                               class="rounded border-slate-300 text-primary focus:ring-primary">
                        <span>Jadikan sebagai alamat utama</span>
                    </label>

                    <div class="flex items-center justify-between gap-2 pt-2">
                        <a href="{{ route('profile.edit') }}"
                           class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 transition-colors">
                            Kembali
                        </a>
                        <button type="submit"
                                class="px-6 py-2.5 rounded-xl bg-primary text-white text-xs sm:text-sm font-extrabold shadow-sm hover:bg-primary-hover transition-all active:scale-95">
                            Simpan Alamat Baru
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const toggleBtn = document.getElementById('toggle-add-address-btn');
                const panel = document.getElementById('add-address-panel');
                if (toggleBtn && panel) {
                    toggleBtn.addEventListener('click', function () {
                        panel.classList.toggle('hidden');
                        if (!panel.classList.contains('hidden')) {
                            window.dispatchEvent(new Event('resize'));
                            panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
                        }
                    });
                }
            });
        </script>
    @endpush
@endsection
