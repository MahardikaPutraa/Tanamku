@extends('layouts.app')

@section('title', 'Chat — TanamKu')

@section('content')
    @php $user = auth()->user(); @endphp
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10">
        @include('partials.alert')

        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Pesan &amp; Tanya Penjual</h1>
                <p class="mt-1 text-sm text-slate-600">
                    Diskusikan kondisi tanaman, perawatan, atau pengiriman secara aman di dalam TanamKu.
                </p>
            </div>
            <a href="{{ route('plants.index') }}"
               class="inline-flex items-center justify-center px-4 py-2 rounded-xl bg-slate-100 text-xs font-bold text-slate-700 hover:bg-slate-200 transition-colors">
                ← Kembali ke Katalog
            </a>
        </div>

        <div class="mt-6 rounded-2xl bg-amber-50/90 border border-amber-200 px-4 py-3 text-xs text-amber-950 flex items-start gap-2.5">
            <span class="text-base leading-none">🛡️</span>
            <p class="leading-relaxed">
                <strong>Perlindungan TanamKu:</strong> Demi keamanan transaksi, sistem otomatis memblokir pesan yang berisi nomor HP, WhatsApp, media sosial, tautan luar, atau ajakan transaksi di luar TanamKu.
            </p>
        </div>

        <div class="mt-6 bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden divide-y divide-slate-100">
            @forelse ($conversations as $conv)
                @php
                    $isSeller = $user->isSeller();
                    $namaLawan = $isSeller ? ($conv->buyer?->name ?? 'Pembeli') : ($conv->store?->nama_toko ?? 'Toko');
                    $subLawan = $isSeller ? 'Pembeli' : ('📍 ' . ($conv->store?->kota ?? ''));
                @endphp
                <a href="{{ route('chat.show', $conv) }}"
                   class="px-5 py-4 flex items-center justify-between gap-4 hover:bg-emerald-50/40 transition-colors">
                    <div class="flex items-center gap-3.5 min-w-0 flex-1">
                        <div class="w-11 h-11 rounded-2xl bg-primary-light text-primary font-black text-sm flex items-center justify-center shrink-0 border border-primary/20 uppercase">
                            {{ mb_substr($namaLawan, 0, 1) }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2">
                                <p class="text-sm font-bold text-slate-900 truncate">{{ $namaLawan }}</p>
                                <span class="text-[11px] text-slate-400 shrink-0">{{ $subLawan }}</span>
                            </div>
                            @if ($conv->plant)
                                <p class="text-[11px] text-emerald-700 font-semibold truncate mt-0.5">🌿 {{ $conv->plant->nama }}</p>
                            @endif
                            <p class="text-xs text-slate-500 truncate mt-0.5">
                                {{ $conv->latestMessage?->body ?? 'Belum ada pesan. Mulai percakapan sekarang.' }}
                            </p>
                        </div>
                    </div>

                    <div class="text-right shrink-0 flex flex-col items-end gap-1">
                        <span class="text-[11px] text-slate-400">
                            {{ $conv->last_message_at?->diffForHumans() ?? '' }}
                        </span>
                        @if ($conv->unread_count > 0)
                            <span class="min-w-[1.25rem] h-5 px-1.5 rounded-full bg-primary text-white text-[10px] font-black flex items-center justify-center">
                                {{ $conv->unread_count }}
                            </span>
                        @endif
                    </div>
                </a>
            @empty
                <div class="px-6 py-16 text-center">
                    <p class="text-sm font-bold text-slate-700">Belum ada percakapan</p>
                    <p class="mt-1 text-xs text-slate-500">
                        {{ $user->isSeller() ? 'Pesan dari calon pembeli akan muncul di sini.' : 'Buka halaman tanaman atau toko lalu klik "Tanya Penjual" untuk mulai chat.' }}
                    </p>
                </div>
            @endforelse
        </div>
    </div>
@endsection
