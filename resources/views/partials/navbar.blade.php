@php
    $u = auth()->user();
    $keranjang = $u && $u->isBuyer() ? $u->cartCount() : 0;
    $sembunyikanPencarian = request()->routeIs('login', 'register', 'register.*', 'password.*', 'profile.*');

    $tautan = [];

    if ($u) {
        if ($u->isBuyer()) {
            $tautan[] = ['Pesanan Saya', route('orders.mine'), 'orders.mine'];
            $tautan[] = ['Alamat', route('profile.address'), 'profile.address'];
            $tautan[] = ['Chat', route('chat.index'), 'chat.*'];
        } elseif ($u->isSeller()) {
            $tautan[] = ['Dashboard', route('seller.dashboard'), 'seller.dashboard'];
            $tautan[] = ['Produk', route('seller.plants.index'), 'seller.plants.*'];
            $tautan[] = ['Pesanan', route('seller.orders.index'), 'seller.orders.*'];
            $tautan[] = ['Chat', route('chat.index'), 'chat.*'];
            $tautan[] = [
                'Toko',
                $u->store ? route('stores.show', $u->store) : route('seller.store.edit'),
                'stores.show',
            ];
        } else {
            $tautan[] = ['Dashboard', route('admin.dashboard'), 'admin.dashboard'];
            $tautan[] = ['Toko', route('admin.stores.index'), 'admin.stores.*'];
            $tautan[] = ['Pengguna', route('admin.users.index'), 'admin.users.*'];
        }
    }
@endphp

<header class="bg-white/95 backdrop-blur-md sticky top-0 z-50 border-b border-slate-200/80 shadow-xs">
    {{-- Main Navbar --}}
    <div class="w-full px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between gap-4 h-16 sm:h-20">

            {{-- Brand Logo & Back Button (Mobile Katalog/Detail) --}}
            <div class="flex items-center gap-2.5 sm:gap-3 shrink-0">
                @if (request()->routeIs('plants.*'))
                    <a href="{{ request()->routeIs('plants.show') ? route('plants.index') : route('home') }}"
                       class="md:hidden p-2 -ml-1 rounded-xl text-slate-700 hover:text-primary hover:bg-slate-100 active:scale-95 transition-all"
                       aria-label="Kembali ke Beranda" title="Kembali">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/>
                        </svg>
                    </a>
                @elseif (request()->routeIs('profile.*'))
                    <a href="{{ request()->routeIs('profile.edit') ? route('home') : route('profile.edit') }}"
                       class="inline-flex p-2 -ml-1 rounded-xl text-slate-700 hover:text-primary hover:bg-slate-100 active:scale-95 transition-all"
                       aria-label="Kembali" title="Kembali">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/>
                        </svg>
                    </a>
                @endif
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 group">
                    <div class="w-10 h-10 rounded-2xl bg-gradient-to-br from-primary to-emerald-700 flex items-center justify-center text-white shadow-md shadow-primary/25 group-hover:scale-105 group-hover:rotate-3 transition-transform">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path>
                        </svg>
                    </div>
                    <div>
                        <span class="text-2xl font-black tracking-tight text-primary">
                            Tanam<span class="text-emerald-500">Ku</span>
                        </span>
                        <span class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest leading-none">Marketplace</span>
                    </div>
                </a>

                {{-- Nav Links (Desktop - Tokopedia Style) --}}
                <nav class="hidden md:flex items-center gap-1 ml-2">
                    <a href="{{ route('plants.index') }}"
                       class="px-3 py-1.5 rounded-xl text-sm font-bold transition-all {{ request()->routeIs('plants.*') ? 'text-primary bg-primary-light shadow-2xs' : 'text-slate-700 hover:text-primary hover:bg-slate-100/80' }}">
                        Kategori
                    </a>
                </nav>
            </div>

            {{-- Global Search Bar (Tokopedia Style Wide Search) --}}
            @if (! $sembunyikanPencarian)
                <form method="GET" action="{{ route('plants.index') }}" class="hidden lg:block flex-1 mx-2 xl:mx-4">
                    <div class="relative flex items-center">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/>
                            </svg>
                        </span>
                        <input type="text" name="q" value="{{ request('q') }}"
                               placeholder="Cari monstera, sukulen, aglaonema, kaktus..."
                               class="w-full pl-10 pr-20 py-2.5 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm text-slate-800 outline-none transition focus:border-primary focus:ring-2 focus:ring-primary/20 shadow-2xs">
                        <button type="submit" class="absolute right-1.5 px-3 py-1.5 rounded-lg bg-primary text-white text-xs font-bold hover:bg-primary-hover shadow-2xs transition-all">
                            Cari
                        </button>
                    </div>
                </form>
            @endif

            {{-- Right Actions: Cart, Orders, Chat, Store/Admin & Profile --}}
            <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
                @auth
                    @if ($u->isBuyer())
                        <a href="{{ route('carts.index') }}"
                           class="relative p-2 rounded-xl hover:bg-slate-100 transition-all text-slate-600 hover:text-primary"
                           title="Keranjang Belanja">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                            </svg>
                            <span id="navbar-cart-badge"
                                  class="absolute -top-0.5 -right-0.5 min-w-[1.15rem] h-[1.15rem] px-1 rounded-full bg-rose-600 text-white text-[10px] font-black flex items-center justify-center shadow-xs {{ $keranjang > 0 ? '' : 'hidden' }}">
                                {{ $keranjang }}
                            </span>
                        </a>

                        <a href="{{ route('orders.mine') }}"
                           class="hidden sm:inline-flex p-2 rounded-xl hover:bg-slate-100 transition-all {{ request()->routeIs('orders.*') ? 'text-primary bg-primary-light/60' : 'text-slate-600 hover:text-primary' }}"
                           title="Pesanan Saya">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                            </svg>
                        </a>
                    @endif

                    @if ($u->isBuyer() || $u->isSeller())
                        <a href="{{ route('chat.index') }}"
                           onclick="if (window.TanamKuChatWidget) { event.preventDefault(); window.TanamKuChatWidget.openList(); }"
                           class="hidden sm:inline-flex p-2 rounded-xl hover:bg-slate-100 transition-all {{ request()->routeIs('chat.*') ? 'text-primary bg-primary-light/60' : 'text-slate-600 hover:text-primary' }}"
                           title="Pesan / Chat">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                        </a>
                    @endif

                    <span class="hidden sm:block h-6 w-px bg-slate-200 mx-1"></span>

                    @if ($u->isSeller())
                        <a href="{{ route('seller.dashboard') }}"
                           class="hidden md:inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl hover:bg-slate-100 text-xs font-bold text-slate-700 hover:text-primary transition-colors"
                           title="Dashboard Toko">
                            <span class="w-6 h-6 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center text-[11px] font-black">🏪</span>
                            <span class="max-w-[6.5rem] truncate">{{ $u->store->nama_toko ?? 'Toko' }}</span>
                        </a>
                    @elseif ($u->isAdmin())
                        <a href="{{ route('admin.dashboard') }}"
                           class="hidden md:inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl hover:bg-slate-100 text-xs font-bold text-slate-700 hover:text-primary transition-colors"
                           title="Dashboard Admin">
                            <span class="w-6 h-6 rounded-lg bg-primary-light text-primary flex items-center justify-center text-[11px] font-black">⚡</span>
                            <span>Admin</span>
                        </a>
                    @endif

                    {{-- Clickable User Profile Pill (Desktop/Tablet - Mobile uses Bottom Bar Akun) --}}
                    <a href="{{ route('profile.edit') }}"
                       class="hidden md:flex items-center gap-2 px-2 py-1.5 rounded-xl hover:bg-slate-100/90 transition-all group {{ request()->routeIs('profile.*') ? 'bg-primary-light/60' : '' }}"
                       title="Pengaturan Profil & Alamat">
                        @if ($u->avatar_url)
                            <img src="{{ $u->avatar_url }}" alt="{{ $u->name }}"
                                 class="w-8 h-8 rounded-full object-cover border border-slate-200 shadow-2xs">
                        @else
                            <div class="w-8 h-8 rounded-full bg-gradient-to-br from-primary-light to-emerald-100 text-primary font-black text-xs flex items-center justify-center border border-primary/20 shadow-2xs uppercase">
                                {{ mb_substr($u->name, 0, 1) }}
                            </div>
                        @endif
                        <div class="hidden xl:block leading-tight text-left">
                            <p class="text-xs font-bold text-slate-800 group-hover:text-primary max-w-[7.5rem] truncate transition-colors">{{ $u->name }}</p>
                        </div>
                    </a>
                @else
                    <div class="flex items-center gap-2">
                        <a href="{{ route('login') }}"
                           class="px-4 py-2 rounded-xl text-xs font-bold text-slate-700 hover:text-primary hover:bg-slate-100 transition-colors">
                            Masuk
                        </a>
                        <a href="{{ route('register') }}"
                           class="px-4 py-2 rounded-xl bg-primary text-white text-xs font-extrabold shadow-sm hover:bg-primary-hover hover:shadow-md transition-all active:scale-95">
                            Daftar
                        </a>
                    </div>
                @endauth
            </div>

        </div>

        {{-- Mobile Quick Search Bar (Marketplace Mobile Standard) --}}
        @if (! $sembunyikanPencarian)
            <div class="block lg:hidden pb-3 pt-0">
                <form method="GET" action="{{ route('plants.index') }}" class="relative flex items-center">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/>
                        </svg>
                    </span>
                    <input type="text" name="q" value="{{ request('q') }}"
                           placeholder="Cari monstera, sukulen, aglaonema..."
                           class="w-full pl-9 pr-16 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs text-slate-800 outline-none transition focus:bg-white focus:border-primary focus:ring-2 focus:ring-primary/20 shadow-2xs">
                    <button type="submit" class="absolute right-1 px-3 py-1 rounded-lg bg-primary text-white text-[11px] font-bold shadow-2xs">
                        Cari
                    </button>
                </form>
            </div>
        @endif

        {{-- Tokopedia-style Delivery Address Sub-bar --}}
        @auth
            @if ($u->isBuyer() && ! $sembunyikanPencarian)
                <div class="hidden sm:flex items-center justify-end pb-2 -mt-1 text-[11px] text-slate-500">
                    <a href="{{ route('profile.addresses.index') }}"
                       class="inline-flex items-center gap-1 hover:text-primary transition-colors">
                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <span>Dikirim ke</span>
                        <span class="font-bold text-slate-800 max-w-[16rem] truncate">{{ $u->kota ?: 'Pilih Alamat' }}</span>
                        <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </a>
                </div>
            @endif
        @endauth
    </div>
</header>
