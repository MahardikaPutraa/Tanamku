@extends('layouts.app')

@section('title', 'Keamanan & Kata Sandi — TanamKu')

@section('content')
    <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-10 space-y-5">
        @include('partials.alert')

        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-6 sm:p-8 space-y-6">
            <div class="pb-4 border-b border-slate-100">
                <h1 class="text-lg sm:text-xl font-extrabold text-slate-900">Keamanan &amp; Kata Sandi</h1>
                <p class="text-xs text-slate-500 mt-0.5">Kelola kata sandi dan status verifikasi email akun Anda.</p>
            </div>

            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/70 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-bold text-slate-700">Status Verifikasi Email</p>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $user->email }}</p>
                </div>
                @if ($user->hasVerifiedEmail())
                    <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        ✓ Terverifikasi
                    </span>
                @else
                    <a href="{{ route('verification.notice') }}"
                       class="inline-flex items-center justify-center px-4 py-2 rounded-xl bg-amber-500 text-white text-xs font-bold hover:bg-amber-600 transition-colors">
                        Verifikasi Email Sekarang
                    </a>
                @endif
            </div>

            <form method="POST" action="{{ route('profile.password.update') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="password" class="block text-xs font-bold text-slate-700 mb-1.5">Kata Sandi Baru <span class="text-red-500">*</span></label>
                    <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password"
                           placeholder="Minimal 8 karakter"
                           class="w-full px-4 py-2.5 rounded-xl border text-sm outline-none transition @error('password') border-red-400 @else border-slate-200 focus:border-primary focus:ring-2 focus:ring-primary/20 @enderror">
                    @error('password')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-xs font-bold text-slate-700 mb-1.5">Konfirmasi Kata Sandi Baru <span class="text-red-500">*</span></label>
                    <input type="password" id="password_confirmation" name="password_confirmation" required minlength="8" autocomplete="new-password"
                           placeholder="Ulangi kata sandi baru"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/20">
                </div>

                <div class="flex items-center justify-between gap-3 pt-2">
                    <a href="{{ route('profile.edit') }}"
                       class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 transition-colors">
                        Kembali
                    </a>
                    <button type="submit"
                            class="px-6 py-2.5 rounded-xl bg-primary text-white text-xs sm:text-sm font-extrabold shadow-sm hover:bg-primary-hover transition-all active:scale-95">
                        Simpan Kata Sandi
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
