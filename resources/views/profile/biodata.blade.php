@extends('layouts.app')

@section('title', 'Edit Profil & Foto — TanamKu')

@section('content')
    <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-10 space-y-5">
        @include('partials.alert')

        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-6 sm:p-8">
            <div class="pb-4 border-b border-slate-100">
                <h1 class="text-lg sm:text-xl font-extrabold text-slate-900">Edit Profil &amp; Foto</h1>
                <p class="text-xs text-slate-500 mt-0.5">Ubah foto profil, nama lengkap, nomor telepon, atau alamat email Anda.</p>
            </div>

            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="mt-6 space-y-5">
                @csrf

                <div class="flex flex-col sm:flex-row sm:items-center gap-4 p-4 rounded-2xl bg-slate-50 border border-slate-200/70">
                    <div class="shrink-0">
                        @if ($user->avatar_url)
                            <img id="avatar-preview-form" src="{{ $user->avatar_url }}" alt="{{ $user->name }}"
                                 class="w-16 h-16 rounded-full object-cover border border-slate-200 bg-white">
                        @else
                            <div id="avatar-fallback-form"
                                 class="w-16 h-16 rounded-full bg-primary-light text-primary font-black text-xl flex items-center justify-center border border-primary/20 uppercase">
                                {{ mb_substr($user->name, 0, 1) }}
                            </div>
                            <img id="avatar-preview-form" src="" alt="{{ $user->name }}"
                                 class="hidden w-16 h-16 rounded-full object-cover border border-slate-200 bg-white">
                        @endif
                    </div>
                    <div class="flex-1">
                        <label for="avatar" class="block text-xs font-bold text-slate-700 mb-1">Foto Profil</label>
                        <input type="file" id="avatar" name="avatar" accept="image/jpeg,image/png,image/webp"
                               class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-primary-light file:text-primary hover:file:bg-emerald-100 cursor-pointer">
                        <p class="mt-1 text-[11px] text-slate-400">Format JPG, PNG, atau WEBP maksimal 2 MB.</p>
                        @error('avatar')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div>
                    <label for="name" class="block text-xs font-bold text-slate-700 mb-1.5">Nama Lengkap <span class="text-red-500">*</span></label>
                    <input type="text" id="name" name="name" required maxlength="100"
                           value="{{ old('name', $user->name) }}"
                           class="w-full px-4 py-2.5 rounded-xl border text-sm outline-none transition @error('name') border-red-400 @else border-slate-200 focus:border-primary focus:ring-2 focus:ring-primary/20 @enderror">
                    @error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="no_hp" class="block text-xs font-bold text-slate-700 mb-1.5">Nomor Telepon / WhatsApp <span class="text-red-500">*</span></label>
                    <input type="text" id="no_hp" name="no_hp" required maxlength="20"
                           value="{{ old('no_hp', $user->no_hp) }}"
                           placeholder="08xxxxxxxxxx"
                           class="w-full px-4 py-2.5 rounded-xl border text-sm outline-none transition @error('no_hp') border-red-400 @else border-slate-200 focus:border-primary focus:ring-2 focus:ring-primary/20 @enderror">
                    @error('no_hp')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="email" class="block text-xs font-bold text-slate-700 mb-1.5">Alamat Email <span class="text-red-500">*</span></label>
                    <input type="email" id="email" name="email" required maxlength="150"
                           value="{{ old('email', $user->email) }}"
                           class="w-full px-4 py-2.5 rounded-xl border text-sm outline-none transition @error('email') border-red-400 @else border-slate-200 focus:border-primary focus:ring-2 focus:ring-primary/20 @enderror">
                    <p class="mt-1 text-[11px] text-slate-400">Jika email diubah, Anda akan diminta melakukan verifikasi ulang.</p>
                    @error('email')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>

                <div class="flex items-center justify-between gap-3 pt-2">
                    <a href="{{ route('profile.edit') }}"
                       class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 transition-colors">
                        Kembali
                    </a>
                    <button type="submit"
                            class="px-6 py-2.5 rounded-xl bg-primary text-white text-xs sm:text-sm font-extrabold shadow-sm hover:bg-primary-hover transition-all active:scale-95">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const avatarInput = document.getElementById('avatar');
                const previewForm = document.getElementById('avatar-preview-form');
                const fallbackForm = document.getElementById('avatar-fallback-form');

                if (avatarInput) {
                    avatarInput.addEventListener('change', function (e) {
                        const file = e.target.files?.[0];
                        if (!file) return;
                        const reader = new FileReader();
                        reader.onload = function (ev) {
                            const src = ev.target?.result;
                            if (!src) return;
                            if (previewForm) {
                                previewForm.src = src;
                                previewForm.classList.remove('hidden');
                            }
                            if (fallbackForm) fallbackForm.classList.add('hidden');
                        };
                        reader.readAsDataURL(file);
                    });
                }
            });
        </script>
    @endpush
@endsection
