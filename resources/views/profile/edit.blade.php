@extends('layouts.app')

@section('title', 'Akun Saya — TanamKu')

@section('content')
    <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-10 space-y-5">
        @include('partials.alert')

        {{-- Ringkasan Akun --}}
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-5 sm:p-6 flex items-center gap-4">
            <div class="shrink-0">
                @if ($user->avatar_url)
                    <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}"
                         class="w-16 h-16 rounded-full object-cover border-2 border-primary/30 shadow-sm">
                @else
                    <div class="w-16 h-16 rounded-full bg-gradient-to-br from-primary-light to-emerald-100 text-primary font-black text-xl flex items-center justify-center border-2 border-primary/20 shadow-sm uppercase">
                        {{ mb_substr($user->name, 0, 1) }}
                    </div>
                @endif
            </div>

            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-lg sm:text-xl font-extrabold text-slate-900 truncate">{{ $user->name }}</h1>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-primary-light text-primary border border-primary/20">
                        {{ $user->isAdmin() ? 'Super Admin' : ($user->isSeller() ? 'Penjual' : 'Pembeli') }}
                    </span>
                </div>
                <p class="text-xs text-slate-500 truncate mt-0.5">{{ $user->email }}</p>
                <div class="mt-2">
                    @if ($user->hasVerifiedEmail())
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                            ✓ Email Terverifikasi
                        </span>
                    @else
                        <a href="{{ route('verification.notice') }}"
                           class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200 hover:bg-amber-100 transition-colors">
                            ! Verifikasi Email Sekarang
                        </a>
                    @endif
                </div>
            </div>
        </div>

        {{-- Daftar Menu Akun (Ketuk untuk masuk lebih dalam) --}}
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm divide-y divide-slate-100 overflow-hidden">
            <a href="{{ route('profile.biodata') }}"
               class="flex items-center justify-between gap-4 p-4 sm:p-5 hover:bg-slate-50/80 transition-colors group">
                <div class="flex items-center gap-3.5 min-w-0">
                    <div class="w-10 h-10 rounded-2xl bg-primary-light text-primary flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <p class="text-sm font-extrabold text-slate-900 group-hover:text-primary transition-colors">Edit Profil &amp; Foto</p>
                        <p class="text-xs text-slate-500 truncate">Foto profil, nama lengkap, nomor HP, &amp; email</p>
                    </div>
                </div>
                <svg class="w-5 h-5 text-slate-400 group-hover:text-primary shrink-0 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </a>

            <a href="{{ route('profile.addresses.index') }}"
               class="flex items-center justify-between gap-4 p-4 sm:p-5 hover:bg-slate-50/80 transition-colors group">
                <div class="flex items-center gap-3.5 min-w-0">
                    <div class="w-10 h-10 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <p class="text-sm font-extrabold text-slate-900 group-hover:text-primary transition-colors">Daftar Alamat</p>
                            @if ($addressCount > 0)
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">{{ $addressCount }}</span>
                            @endif
                        </div>
                        <p class="text-xs text-slate-500 truncate">
                            @if ($primaryAddress)
                                {{ $primaryAddress->label }} — {{ $primaryAddress->kota }}
                            @elseif ($user->kota)
                                {{ $user->kota }}
                            @else
                                Tambah alamat pengiriman &amp; pin peta
                            @endif
                        </p>
                    </div>
                </div>
                <svg class="w-5 h-5 text-slate-400 group-hover:text-primary shrink-0 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </a>

            <a href="{{ route('profile.security') }}"
               class="flex items-center justify-between gap-4 p-4 sm:p-5 hover:bg-slate-50/80 transition-colors group">
                <div class="flex items-center gap-3.5 min-w-0">
                    <div class="w-10 h-10 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <p class="text-sm font-extrabold text-slate-900 group-hover:text-primary transition-colors">Keamanan &amp; Kata Sandi</p>
                        <p class="text-xs text-slate-500 truncate">Ubah kata sandi &amp; status verifikasi akun</p>
                    </div>
                </div>
                <svg class="w-5 h-5 text-slate-400 group-hover:text-primary shrink-0 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </a>

            @if ($user->isBuyer())
                <a href="{{ route('orders.mine') }}"
                   class="flex items-center justify-between gap-4 p-4 sm:p-5 hover:bg-slate-50/80 transition-colors group">
                    <div class="flex items-center gap-3.5 min-w-0">
                        <div class="w-10 h-10 rounded-2xl bg-sky-50 text-sky-600 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <p class="text-sm font-extrabold text-slate-900 group-hover:text-primary transition-colors">Pesanan Saya</p>
                            <p class="text-xs text-slate-500 truncate">Lacak pengiriman, resi, &amp; riwayat transaksi</p>
                        </div>
                    </div>
                    <svg class="w-5 h-5 text-slate-400 group-hover:text-primary shrink-0 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>
            @elseif ($user->isSeller())
                <a href="{{ route('seller.dashboard') }}"
                   class="flex items-center justify-between gap-4 p-4 sm:p-5 hover:bg-slate-50/80 transition-colors group">
                    <div class="flex items-center gap-3.5 min-w-0">
                        <div class="w-10 h-10 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0 text-base">🏪</div>
                        <div class="min-w-0">
                            <p class="text-sm font-extrabold text-slate-900 group-hover:text-primary transition-colors">Dashboard Toko</p>
                            <p class="text-xs text-slate-500 truncate">Kelola produk &amp; pesanan toko Anda</p>
                        </div>
                    </div>
                    <svg class="w-5 h-5 text-slate-400 group-hover:text-primary shrink-0 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>
            @elseif ($user->isAdmin())
                <a href="{{ route('admin.dashboard') }}"
                   class="flex items-center justify-between gap-4 p-4 sm:p-5 hover:bg-slate-50/80 transition-colors group">
                    <div class="flex items-center gap-3.5 min-w-0">
                        <div class="w-10 h-10 rounded-2xl bg-primary-light text-primary flex items-center justify-center shrink-0 text-base">⚡</div>
                        <div class="min-w-0">
                            <p class="text-sm font-extrabold text-slate-900 group-hover:text-primary transition-colors">Dashboard Admin</p>
                            <p class="text-xs text-slate-500 truncate">Panel pengelolaan platform TanamKu</p>
                        </div>
                    </div>
                    <svg class="w-5 h-5 text-slate-400 group-hover:text-primary shrink-0 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>
            @endif
        </div>

        {{-- Keluar dari Akun --}}
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit"
                    class="w-full py-3.5 rounded-2xl bg-white border border-rose-200 text-rose-600 text-sm font-extrabold shadow-2xs hover:bg-rose-600 hover:text-white transition-all">
                Keluar dari Akun
            </button>
        </form>
    </div>
@endsection
