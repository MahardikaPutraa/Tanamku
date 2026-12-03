@extends('layouts.app')

@section('title', 'Katalog Tanaman — TanamKu')

@section('content')
    <div class="bg-gradient-to-b from-white to-slate-50/50 border-b border-slate-200/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10">
            <nav class="flex items-center gap-2 text-xs text-slate-500 mb-3">
                <a href="{{ route('home') }}" class="hover:text-primary transition-colors flex items-center gap-1">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                    </svg>
                    Beranda
                </a>
                <span class="text-slate-400">/</span>
                <span class="text-slate-800 font-semibold">Katalog Tanaman</span>
            </nav>

            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-slate-900 tracking-tight">Katalog Tanaman Hias</h1>
                    <p class="mt-1.5 text-sm text-slate-600">Jelajahi {{ $plants->total() }} koleksi tanaman segar dari penjual lokal terpercaya di berbagai kota.</p>
                </div>
            </div>

            @php
                $activeFilterCount = collect([
                    request('kategori'),
                    request('urut'),
                    request('kota'),
                    request('harga_min') ?: request('harga_max'),
                ])->filter()->count();
            @endphp

            {{-- MOBILE COMPACT FILTER & CATEGORY BAR (Tokopedia / Shopee Style) --}}
            <div class="mt-4 md:hidden space-y-2.5">
                <div class="flex items-center gap-2 overflow-x-auto pb-1 no-scrollbar">
                    <button type="button" id="open-mobile-filter"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full border text-xs font-extrabold whitespace-nowrap shrink-0 transition-all {{ $activeFilterCount > 0 ? 'bg-primary text-white border-primary shadow-xs' : 'bg-white text-slate-700 border-slate-200 hover:border-primary/40' }}">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                        </svg>
                        <span>Filter</span>
                        @if ($activeFilterCount > 0)
                            <span class="px-1.5 py-0.2 rounded-full bg-white text-primary text-[10px] font-black">{{ $activeFilterCount }}</span>
                        @endif
                    </button>

                    <a href="{{ route('plants.index', request()->except('kategori')) }}"
                       class="px-3.5 py-2 rounded-full border text-xs font-bold whitespace-nowrap shrink-0 transition-all {{ ! request('kategori') ? 'bg-emerald-50 text-primary border-primary/40' : 'bg-white text-slate-600 border-slate-200' }}">
                        Semua
                    </a>

                    @foreach ($categories as $kategori)
                        <a href="{{ route('plants.index', array_merge(request()->except('page'), ['kategori' => $kategori->slug])) }}"
                           class="px-3.5 py-2 rounded-full border text-xs font-bold whitespace-nowrap shrink-0 transition-all {{ request('kategori') === $kategori->slug ? 'bg-emerald-50 text-primary border-primary/40' : 'bg-white text-slate-600 border-slate-200' }}">
                            {{ $kategori->nama }}
                        </a>
                    @endforeach
                </div>

                @if (request()->hasAny(['q', 'kategori', 'urut', 'kota', 'harga_min', 'harga_max']))
                    <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                        @if (request('q'))
                            <a href="{{ route('plants.index', request()->except('q')) }}"
                               class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 font-semibold">
                                "{{ request('q') }}" <span class="font-bold">×</span>
                            </a>
                        @endif
                        @if (request('urut'))
                            <a href="{{ route('plants.index', request()->except('urut')) }}"
                               class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 font-semibold">
                                {{ request('urut') === 'murah' ? 'Termurah' : 'Termahal' }} <span class="font-bold">×</span>
                            </a>
                        @endif
                        @if (request('kota'))
                            <a href="{{ route('plants.index', request()->except('kota')) }}"
                               class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 font-semibold">
                                {{ request('kota') }} <span class="font-bold">×</span>
                            </a>
                        @endif
                        @if (request('harga_min') || request('harga_max'))
                            <a href="{{ route('plants.index', request()->except(['harga_min', 'harga_max'])) }}"
                               class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 font-semibold">
                                Rp {{ number_format((float) request('harga_min', 0), 0, ',', '.') }}–{{ request('harga_max') ? number_format((float) request('harga_max'), 0, ',', '.') : 'Maks' }} <span class="font-bold">×</span>
                            </a>
                        @endif
                        <a href="{{ route('plants.index') }}" class="px-2 py-1 text-rose-600 font-bold">Reset</a>
                    </div>
                @endif
            </div>

            {{-- MOBILE FILTER BOTTOM SHEET MODAL --}}
            <div id="mobile-filter-backdrop" class="hidden fixed inset-0 z-[75] bg-slate-900/50 backdrop-blur-xs md:hidden"></div>
            <div id="mobile-filter-sheet" class="hidden fixed inset-x-0 bottom-0 z-[80] bg-white rounded-t-3xl shadow-2xl max-h-[85vh] flex flex-col md:hidden">
                <div class="px-5 pt-4 pb-3 border-b border-slate-100 flex items-center justify-between shrink-0">
                    <div class="flex items-center gap-2">
                        <span class="w-8 h-1 rounded-full bg-slate-300 absolute top-2 left-1/2 -translate-x-1/2"></span>
                        <h2 class="text-base font-extrabold text-slate-900">Filter Katalog</h2>
                    </div>
                    <button type="button" id="close-mobile-filter" class="p-1.5 rounded-xl text-slate-400 hover:text-slate-700 hover:bg-slate-100">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <form method="GET" action="{{ route('plants.index') }}" class="flex-1 overflow-y-auto px-5 py-4 space-y-5">
                    @if (request('q'))
                        <input type="hidden" name="q" value="{{ request('q') }}">
                    @endif

                    {{-- Urutkan (Pills) --}}
                    <div>
                        <p class="text-xs font-extrabold text-slate-800 mb-2.5">Urutkan</p>
                        <div class="grid grid-cols-3 gap-2">
                            @foreach (['' => 'Terbaru', 'murah' => 'Termurah', 'mahal' => 'Termahal'] as $val => $label)
                                <label class="cursor-pointer">
                                    <input type="radio" name="urut" value="{{ $val }}" class="peer sr-only" @checked((string) request('urut', '') === (string) $val)>
                                    <span class="block text-center py-2 px-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 peer-checked:bg-primary-light peer-checked:text-primary peer-checked:border-primary transition-all">
                                        {{ $label }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    {{-- Kategori (Pills) --}}
                    <div>
                        <p class="text-xs font-extrabold text-slate-800 mb-2.5">Kategori Tanaman</p>
                        <div class="flex flex-wrap gap-2">
                            <label class="cursor-pointer">
                                <input type="radio" name="kategori" value="" class="peer sr-only" @checked(! request('kategori'))>
                                <span class="inline-block py-1.5 px-3 rounded-full border border-slate-200 text-xs font-bold text-slate-600 peer-checked:bg-primary-light peer-checked:text-primary peer-checked:border-primary transition-all">
                                    Semua
                                </span>
                            </label>
                            @foreach ($categories as $kategori)
                                <label class="cursor-pointer">
                                    <input type="radio" name="kategori" value="{{ $kategori->slug }}" class="peer sr-only" @checked(request('kategori') === $kategori->slug)>
                                    <span class="inline-block py-1.5 px-3 rounded-full border border-slate-200 text-xs font-bold text-slate-600 peer-checked:bg-primary-light peer-checked:text-primary peer-checked:border-primary transition-all">
                                        {{ $kategori->nama }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    {{-- Kota Penjual (Pills) --}}
                    <div>
                        <p class="text-xs font-extrabold text-slate-800 mb-2">Kota Penjual</p>
                        <div class="flex flex-wrap gap-2">
                            <label class="cursor-pointer">
                                <input type="radio" name="kota" value="" class="peer sr-only" @checked(! request('kota'))>
                                <span class="inline-block py-1.5 px-3 rounded-full border border-slate-200 text-xs font-bold text-slate-600 peer-checked:bg-primary-light peer-checked:text-primary peer-checked:border-primary transition-all">
                                    Semua Kota
                                </span>
                            </label>
                            @foreach ($cities as $city)
                                <label class="cursor-pointer">
                                    <input type="radio" name="kota" value="{{ $city }}" class="peer sr-only" @checked(request('kota') === $city)>
                                    <span class="inline-block py-1.5 px-3 rounded-full border border-slate-200 text-xs font-bold text-slate-600 peer-checked:bg-primary-light peer-checked:text-primary peer-checked:border-primary transition-all">
                                        {{ $city }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    {{-- Rentang Harga --}}
                    <div>
                        <p class="text-xs font-extrabold text-slate-800 mb-2">Rentang Harga</p>
                        <div class="flex items-center gap-2">
                            <div class="relative flex-1">
                                <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-xs text-slate-400 font-semibold pointer-events-none">Rp</span>
                                <input type="number" name="harga_min" value="{{ request('harga_min') }}" placeholder="Min" min="0" step="5000"
                                       class="w-full pl-8 pr-3 py-2.5 rounded-xl border border-slate-200 text-xs outline-none focus:border-primary">
                            </div>
                            <span class="text-slate-400 text-xs font-bold">—</span>
                            <div class="relative flex-1">
                                <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-xs text-slate-400 font-semibold pointer-events-none">Rp</span>
                                <input type="number" name="harga_max" value="{{ request('harga_max') }}" placeholder="Max" min="0" step="5000"
                                       class="w-full pl-8 pr-3 py-2.5 rounded-xl border border-slate-200 text-xs outline-none focus:border-primary">
                            </div>
                        </div>
                    </div>

                    <div class="pt-2 pb-2 flex items-center gap-2.5 sticky bottom-0 bg-white">
                        <a href="{{ route('plants.index') }}"
                           class="w-1/3 py-3 rounded-xl border border-slate-200 text-center text-xs font-bold text-slate-600 hover:bg-slate-50">
                            Reset
                        </a>
                        <button type="submit"
                                class="w-2/3 py-3 rounded-xl bg-primary text-white text-xs font-extrabold shadow-sm hover:bg-primary-hover">
                            Terapkan Filter
                        </button>
                    </div>
                </form>
            </div>

            {{-- DESKTOP FORM FILTER & PENCARIAN MARKETPLACE --}}
            <form method="GET" action="{{ route('plants.index') }}" class="hidden md:block mt-6 bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 space-y-4">
                <div class="flex flex-col lg:flex-row gap-3">
                    {{-- Input Pencarian Utama --}}
                    <div class="relative flex-grow">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/>
                            </svg>
                        </span>
                        <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari tanaman, misal: Monstera, Calathea, Kaktus..."
                               class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition bg-slate-50/50 focus:bg-white shadow-2xs">
                    </div>

                    @php
                        $katTerpilih = $categories->firstWhere('slug', request('kategori'));
                        $urutLabel = match (request('urut')) {
                            'murah' => 'Harga Terendah',
                            'mahal' => 'Harga Tertinggi',
                            default => 'Urutkan: Terbaru',
                        };
                    @endphp

                    {{-- Kategori Custom Dropdown --}}
                    <div class="relative lg:w-52 js-custom-dropdown">
                        <input type="hidden" name="kategori" value="{{ request('kategori') }}">
                        <button type="button"
                                class="js-dropdown-trigger w-full flex items-center justify-between gap-2 pl-3.5 pr-3 py-2.5 rounded-xl border border-slate-200 text-sm bg-white hover:border-primary/50 focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition shadow-2xs text-left">
                            <span class="js-dropdown-label truncate font-medium text-slate-700">{{ $katTerpilih?->nama ?? 'Semua Kategori' }}</span>
                            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>
                        <div class="js-dropdown-menu hidden absolute left-0 right-0 mt-1.5 z-40 bg-white rounded-2xl border border-slate-200 shadow-xl py-1.5 max-h-60 overflow-y-auto">
                            <button type="button" data-value="" data-label="Semua Kategori"
                                    class="js-dropdown-option w-full px-3.5 py-2 text-left text-xs sm:text-sm flex items-center justify-between hover:bg-emerald-50 {{ ! request('kategori') ? 'text-primary font-bold bg-emerald-50/60' : 'text-slate-700' }}">
                                <span>Semua Kategori</span>
                                @if (! request('kategori'))<span class="text-primary text-xs">✓</span>@endif
                            </button>
                            @foreach ($categories as $kategori)
                                <button type="button" data-value="{{ $kategori->slug }}" data-label="{{ $kategori->nama }}"
                                        class="js-dropdown-option w-full px-3.5 py-2 text-left text-xs sm:text-sm flex items-center justify-between hover:bg-emerald-50 {{ request('kategori') === $kategori->slug ? 'text-primary font-bold bg-emerald-50/60' : 'text-slate-700' }}">
                                    <span>{{ $kategori->nama }}</span>
                                    @if (request('kategori') === $kategori->slug)<span class="text-primary text-xs">✓</span>@endif
                                </button>
                            @endforeach
                        </div>
                    </div>

                    {{-- Urutkan Custom Dropdown --}}
                    <div class="relative lg:w-48 js-custom-dropdown">
                        <input type="hidden" name="urut" value="{{ request('urut') }}">
                        <button type="button"
                                class="js-dropdown-trigger w-full flex items-center justify-between gap-2 pl-3.5 pr-3 py-2.5 rounded-xl border border-slate-200 text-sm bg-white hover:border-primary/50 focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition shadow-2xs text-left">
                            <span class="js-dropdown-label truncate font-medium text-slate-700">{{ $urutLabel }}</span>
                            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>
                        <div class="js-dropdown-menu hidden absolute left-0 right-0 mt-1.5 z-40 bg-white rounded-2xl border border-slate-200 shadow-xl py-1.5">
                            @foreach (['' => 'Urutkan: Terbaru', 'murah' => 'Harga Terendah', 'mahal' => 'Harga Tertinggi'] as $val => $label)
                                <button type="button" data-value="{{ $val }}" data-label="{{ $label }}"
                                        class="js-dropdown-option w-full px-3.5 py-2 text-left text-xs sm:text-sm flex items-center justify-between hover:bg-emerald-50 {{ (string) request('urut', '') === (string) $val ? 'text-primary font-bold bg-emerald-50/60' : 'text-slate-700' }}">
                                    <span>{{ $label }}</span>
                                    @if ((string) request('urut', '') === (string) $val)<span class="text-primary text-xs">✓</span>@endif
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Baris Filter Lanjutan (Kota, Rentang Harga, Tombol) --}}
                <div class="flex flex-col lg:flex-row items-center gap-3 pt-1 border-t border-slate-100">
                    <div class="relative w-full lg:w-56 js-custom-dropdown">
                        <input type="hidden" name="kota" value="{{ request('kota') }}">
                        <button type="button"
                                class="js-dropdown-trigger w-full flex items-center justify-between gap-2 pl-3.5 pr-3 py-2.5 rounded-xl border border-slate-200 text-sm bg-white hover:border-primary/50 focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition shadow-2xs text-left">
                            <span class="js-dropdown-label truncate font-medium text-slate-700">{{ request('kota') ?: 'Semua Kota Penjual' }}</span>
                            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>
                        <div class="js-dropdown-menu hidden absolute left-0 right-0 mt-1.5 z-40 bg-white rounded-2xl border border-slate-200 shadow-xl py-1.5 max-h-60 overflow-y-auto">
                            <button type="button" data-value="" data-label="Semua Kota Penjual"
                                    class="js-dropdown-option w-full px-3.5 py-2 text-left text-xs sm:text-sm flex items-center justify-between hover:bg-emerald-50 {{ ! request('kota') ? 'text-primary font-bold bg-emerald-50/60' : 'text-slate-700' }}">
                                <span>Semua Kota Penjual</span>
                                @if (! request('kota'))<span class="text-primary text-xs">✓</span>@endif
                            </button>
                            @foreach ($cities as $city)
                                <button type="button" data-value="{{ $city }}" data-label="{{ $city }}"
                                        class="js-dropdown-option w-full px-3.5 py-2 text-left text-xs sm:text-sm flex items-center justify-between hover:bg-emerald-50 {{ request('kota') === $city ? 'text-primary font-bold bg-emerald-50/60' : 'text-slate-700' }}">
                                    <span>{{ $city }}</span>
                                    @if (request('kota') === $city)<span class="text-primary text-xs">✓</span>@endif
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="w-full lg:flex-1 flex items-center gap-2">
                        <div class="relative flex-1">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-xs text-slate-400 font-semibold pointer-events-none">Rp</span>
                            <input type="number" name="harga_min" value="{{ request('harga_min') }}" placeholder="Harga Min" min="0" step="5000"
                                   class="w-full pl-8 pr-3 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition shadow-2xs">
                        </div>
                        <span class="text-slate-400 text-xs font-bold">—</span>
                        <div class="relative flex-1">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-xs text-slate-400 font-semibold pointer-events-none">Rp</span>
                            <input type="number" name="harga_max" value="{{ request('harga_max') }}" placeholder="Harga Max" min="0" step="5000"
                                   class="w-full pl-8 pr-3 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none transition shadow-2xs">
                        </div>
                    </div>

                    <div class="w-full lg:w-auto flex gap-2 shrink-0">
                        <button type="submit" class="flex-1 lg:flex-none px-6 py-2.5 rounded-xl bg-primary text-white text-sm font-bold hover:bg-primary-hover active-press transition-all shadow-sm hover:shadow-md">
                            Terapkan Filter
                        </button>

                        @if (request()->hasAny(['q', 'kategori', 'urut', 'toko', 'kota', 'harga_min', 'harga_max']))
                            <a href="{{ route('plants.index') }}" class="px-4 py-2.5 rounded-xl text-sm font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 active-press transition-colors text-center">
                                Reset
                            </a>
                        @endif
                    </div>
                </div>

                {{-- Tag Filter Aktif --}}
                @if (request()->hasAny(['q', 'kategori', 'kota', 'harga_min', 'harga_max']))
                    <div class="pt-2 flex flex-wrap items-center gap-1.5 text-xs border-t border-slate-100">
                        <span class="text-slate-400 text-[11px] font-semibold mr-1">Filter Aktif:</span>

                        @if (request('q'))
                            <a href="{{ route('plants.index', request()->except('q')) }}"
                               class="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 hover:bg-emerald-100 font-medium transition">
                                Cari: "{{ request('q') }}" <span class="font-bold">×</span>
                            </a>
                        @endif

                        @if (request('kategori'))
                            @php $katAktif = $categories->firstWhere('slug', request('kategori')); @endphp
                            <a href="{{ route('plants.index', request()->except('kategori')) }}"
                               class="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 hover:bg-emerald-100 font-medium transition">
                                Kategori: {{ $katAktif?->nama ?? request('kategori') }} <span class="font-bold">×</span>
                            </a>
                        @endif

                        @if (request('kota'))
                            <a href="{{ route('plants.index', request()->except('kota')) }}"
                               class="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 hover:bg-emerald-100 font-medium transition">
                                Kota: {{ request('kota') }} <span class="font-bold">×</span>
                            </a>
                        @endif

                        @if (request('harga_min') || request('harga_max'))
                            <a href="{{ route('plants.index', request()->except(['harga_min', 'harga_max'])) }}"
                               class="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 hover:bg-emerald-100 font-medium transition">
                                Harga: Rp {{ number_format((float) request('harga_min', 0), 0, ',', '.') }} – {{ request('harga_max') ? 'Rp ' . number_format((float) request('harga_max'), 0, ',', '.') : 'Maks' }} <span class="font-bold">×</span>
                            </a>
                        @endif

                        <a href="{{ route('plants.index') }}" class="text-[11px] text-slate-500 hover:text-danger underline ml-2 transition">
                            Hapus semua filter
                        </a>
                    </div>
                @endif
            </form>
        </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        @include('partials.alert')

        @if ($plants->isEmpty())
            <div class="text-center py-20 bg-white rounded-3xl border border-dashed border-slate-200 shadow-xs max-w-lg mx-auto">
                <div class="w-16 h-16 mx-auto rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center mb-4">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path>
                    </svg>
                </div>
                <h3 class="text-lg font-bold text-slate-900">Tidak ada produk yang cocok</h3>
                <p class="mt-1.5 text-sm text-slate-500 max-w-xs mx-auto">Coba gunakan kata kunci pencarian yang lebih umum atau sesuaikan filter harga dan kategori.</p>
                <a href="{{ route('plants.index') }}" class="mt-6 inline-flex px-6 py-2.5 rounded-xl bg-primary text-white text-sm font-bold hover:bg-primary-hover shadow-sm active-press transition-all">
                    Tampilkan Semua Produk
                </a>
            </div>
        @else
            <div class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-6">
                @foreach ($plants as $plant)
                    @include('partials.plant-card', ['plant' => $plant])
                @endforeach
            </div>

            <div class="mt-10">{{ $plants->links() }}</div>
        @endif
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const openBtn = document.getElementById('open-mobile-filter');
                const closeBtn = document.getElementById('close-mobile-filter');
                const backdrop = document.getElementById('mobile-filter-backdrop');
                const sheet = document.getElementById('mobile-filter-sheet');

                if (!openBtn || !sheet || !backdrop) return;

                function openSheet() {
                    backdrop.classList.remove('hidden');
                    sheet.classList.remove('hidden');
                    document.body.classList.add('overflow-hidden');
                }

                function closeSheet() {
                    backdrop.classList.add('hidden');
                    sheet.classList.add('hidden');
                    document.body.classList.remove('overflow-hidden');
                }

                openBtn?.addEventListener('click', openSheet);
                closeBtn?.addEventListener('click', closeSheet);
                backdrop?.addEventListener('click', closeSheet);

                // Custom Desktop Dropdowns (menggantikan native <select>)
                const dropdowns = document.querySelectorAll('.js-custom-dropdown');
                dropdowns.forEach((dd) => {
                    const trigger = dd.querySelector('.js-dropdown-trigger');
                    const menu = dd.querySelector('.js-dropdown-menu');
                    const labelEl = dd.querySelector('.js-dropdown-label');
                    const hiddenInput = dd.querySelector('input[type="hidden"]');

                    trigger?.addEventListener('click', (e) => {
                        e.stopPropagation();
                        const willOpen = menu.classList.contains('hidden');
                        document.querySelectorAll('.js-dropdown-menu').forEach((m) => m.classList.add('hidden'));
                        if (willOpen) menu.classList.remove('hidden');
                    });

                    dd.querySelectorAll('.js-dropdown-option').forEach((opt) => {
                        opt.addEventListener('click', () => {
                            if (hiddenInput) hiddenInput.value = opt.dataset.value ?? '';
                            if (labelEl) labelEl.textContent = opt.dataset.label ?? opt.textContent.trim();
                            dd.querySelectorAll('.js-dropdown-option').forEach((o) => {
                                o.classList.remove('text-primary', 'font-bold', 'bg-emerald-50/60');
                                o.classList.add('text-slate-700');
                            });
                            opt.classList.add('text-primary', 'font-bold', 'bg-emerald-50/60');
                            opt.classList.remove('text-slate-700');
                            menu.classList.add('hidden');
                        });
                    });
                });

                document.addEventListener('click', () => {
                    document.querySelectorAll('.js-dropdown-menu').forEach((m) => m.classList.add('hidden'));
                });
            });
        </script>
    @endpush
@endsection
