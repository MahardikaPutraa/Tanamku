@extends('layouts.app')

@section('title', $store->nama_toko . ' — TanamKu')

@section('content')
    <div class="bg-gradient-to-r from-emerald-50/80 via-white to-teal-50/50 border-b border-slate-200/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
            <nav class="text-xs text-slate-500 mb-5 flex items-center gap-1.5 flex-wrap">
                <a href="{{ route('home') }}" class="hover:text-primary transition-colors">Beranda</a>
                <span class="text-slate-400">/</span>
                <a href="{{ route('plants.index') }}" class="hover:text-primary transition-colors">Katalog</a>
                <span class="text-slate-400">/</span>
                <span class="text-slate-800 font-semibold truncate">{{ $store->nama_toko }}</span>
            </nav>

            <div class="flex flex-col sm:flex-row sm:items-start gap-5 sm:gap-6">
                <div class="w-20 h-20 sm:w-24 sm:h-24 rounded-2xl bg-white border border-slate-200/80 shadow-md overflow-hidden flex items-center justify-center text-primary text-3xl font-extrabold shrink-0">
                    @if ($store->logo_url)
                        <img src="{{ $store->logo_url }}" alt="{{ $store->nama_toko }}" class="w-full h-full object-cover">
                    @else
                        {{ mb_substr($store->nama_toko, 0, 1) }}
                    @endif
                </div>

                <div class="flex-1 min-w-0">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">{{ $store->nama_toko }}</h1>
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200 shadow-xs">
                            ✓ Terverifikasi
                        </span>
                    </div>

                    <div class="mt-2.5 flex flex-wrap items-center gap-2 text-xs">
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-600 font-medium shadow-2xs">
                            <svg class="w-3.5 h-3.5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            {{ $store->kota }}
                        </span>
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-600 font-medium shadow-2xs">
                            <svg class="w-3.5 h-3.5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                            </svg>
                            {{ $store->metode_serah_label }}
                        </span>
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-50 border border-emerald-200/80 text-emerald-800 font-bold shadow-2xs">
                            🌿 {{ $store->plants()->where('is_active', true)->count() }} produk
                        </span>
                    </div>

                    <p class="mt-3.5 text-sm text-slate-700 leading-relaxed max-w-3xl">{{ $store->deskripsi }}</p>
                    <p class="mt-2 text-xs text-slate-500 flex items-center gap-1">
                        <span>Alamat toko:</span>
                        <span class="font-medium text-slate-700">{{ $store->alamat }}</span>
                    </p>
                </div>

                @if (! auth()->check() || auth()->user()->isBuyer())
                    <form method="POST" action="{{ route('chat.start', $store) }}" class="js-start-chat-form shrink-0 w-full sm:w-auto">
                        @csrf
                        <button type="submit"
                                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-bold shadow-sm hover:bg-emerald-700 hover:shadow transition-all">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                            </svg>
                            <span>Chat Penjual</span>
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        @include('partials.alert')

        @if ($plants->isEmpty())
            <p class="text-center py-16 text-sm text-gray-500">Toko ini belum menampilkan produk.</p>
        @else
            <div class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-6">
                @foreach ($plants as $plant)
                    @include('partials.plant-card', ['plant' => $plant])
                @endforeach
            </div>

            <div class="mt-10">{{ $plants->links() }}</div>
        @endif
    </div>
@endsection
