@extends('layouts.app')

@section('title', 'Chat — TanamKu')

@section('content')
    @php
        $user = auth()->user();
        $isSeller = $user->isSeller();
        $namaLawan = $isSeller ? ($conversation->buyer?->name ?? 'Pembeli') : ($conversation->store?->nama_toko ?? 'Toko');
    @endphp

    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8">
        @include('partials.alert')

        <div class="mb-4 flex items-center justify-between gap-3">
            <a href="{{ route('chat.index') }}" class="text-xs font-bold text-slate-600 hover:text-primary transition-colors">
                ← Semua Percakapan
            </a>
            <span class="text-[11px] font-semibold text-amber-800 bg-amber-50 border border-amber-200 px-3 py-1 rounded-full">
                🛡️ Anti-Bypass Aktif (No. HP / WA / Link diblokir)
            </span>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            {{-- Sidebar Daftar Percakapan (Desktop) --}}
            <div class="hidden lg:block lg:col-span-4 bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden h-[36rem] flex flex-col">
                <div class="px-5 py-4 border-b border-slate-100">
                    <h2 class="text-sm font-extrabold text-slate-900">Daftar Chat</h2>
                </div>
                <div class="divide-y divide-slate-100 overflow-y-auto flex-1">
                    @foreach ($conversations as $conv)
                        @php
                            $label = $isSeller ? ($conv->buyer?->name ?? 'Pembeli') : ($conv->store?->nama_toko ?? 'Toko');
                            $active = $conv->id === $conversation->id;
                        @endphp
                        <a href="{{ route('chat.show', $conv) }}"
                           class="px-4 py-3.5 flex items-center gap-3 transition-colors {{ $active ? 'bg-emerald-50/80 border-l-4 border-primary' : 'hover:bg-slate-50' }}">
                            <div class="w-9 h-9 rounded-xl bg-primary-light text-primary font-black text-xs flex items-center justify-center shrink-0 uppercase">
                                {{ mb_substr($label, 0, 1) }}
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-bold text-slate-900 truncate">{{ $label }}</p>
                                <p class="text-[11px] text-slate-500 truncate">{{ $conv->latestMessage?->body ?? 'Mulai percakapan...' }}</p>
                            </div>
                            @if ($conv->unread_count > 0)
                                <span class="min-w-[1.2rem] h-5 px-1 rounded-full bg-primary text-white text-[10px] font-black flex items-center justify-center">
                                    {{ $conv->unread_count }}
                                </span>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- Ruang Chat Utama --}}
            <div class="lg:col-span-8 bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden flex flex-col h-[36rem]">
                {{-- Header Chat --}}
                <div class="px-5 py-4 border-b border-slate-100 bg-slate-50/60 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-2xl bg-primary text-white font-black text-sm flex items-center justify-center shrink-0 uppercase">
                            {{ mb_substr($namaLawan, 0, 1) }}
                        </div>
                        <div class="min-w-0">
                            <p class="text-sm font-extrabold text-slate-900 truncate">{{ $namaLawan }}</p>
                            <p class="text-[11px] text-slate-500">
                                {{ $isSeller ? 'Pembeli TanamKu' : '📍 ' . ($conversation->store?->kota ?? '') . ' · Toko Terverifikasi ✓' }}
                            </p>
                        </div>
                    </div>

                    @if ($conversation->plant)
                        <a href="{{ route('plants.show', $conversation->plant) }}"
                           class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-white border border-slate-200 hover:border-primary text-[11px] sm:text-xs font-bold text-slate-700 shrink-0 transition-colors">
                            <span>🌿 {{ Str::limit($conversation->plant->nama, 20) }}</span>
                            <span class="text-primary hidden sm:inline">{{ $conversation->plant->harga_rupiah }}</span>
                        </a>
                    @endif
                </div>

                @if (! $isSeller && $conversation->plant)
                    <div class="px-4 py-2 bg-emerald-50/60 border-b border-emerald-100 flex items-center gap-2 overflow-x-auto">
                        <span class="text-[11px] font-bold text-emerald-800 shrink-0">Tanya cepat:</span>
                        @foreach (['Apakah tanaman ini ready?', 'Tinggi & kondisi daunnya gimana?', 'Bisa kirim hari ini?'] as $quickText)
                            <button type="button"
                                    onclick="const inp = document.getElementById('chat-input-body'); inp.value = @js($quickText); inp.focus();"
                                    class="px-2.5 py-1 rounded-full bg-white border border-emerald-200 text-[11px] font-semibold text-emerald-800 hover:bg-emerald-100 whitespace-nowrap transition-colors">
                                {{ $quickText }}
                            </button>
                        @endforeach
                    </div>
                @endif

                {{-- Banner Peringatan Pesan Sensitif (muncul saat diblokir) --}}
                <div id="chat-sensitive-alert" class="hidden mx-4 mt-3 px-4 py-3 rounded-2xl bg-rose-50 border border-rose-200 text-xs text-rose-800 font-semibold flex items-start gap-2">
                    <span class="shrink-0">⚠️</span>
                    <span id="chat-sensitive-text"></span>
                </div>

                {{-- Daftar Pesan --}}
                <div id="chat-messages-box" class="flex-1 overflow-y-auto p-4 sm:p-5 space-y-3 bg-slate-50/40">
                    @forelse ($conversation->messages as $msg)
                        @php $isMe = $msg->sender_id === $user->id; @endphp
                        <div class="flex {{ $isMe ? 'justify-end' : 'justify-start' }}" data-msg-id="{{ $msg->id }}">
                            <div class="max-w-[80%] sm:max-w-[70%] rounded-2xl px-4 py-2.5 text-xs sm:text-sm shadow-2xs {{ $isMe ? 'bg-primary text-white rounded-br-sm' : 'bg-white border border-slate-200/80 text-slate-800 rounded-bl-sm' }}">
                                <p class="whitespace-pre-wrap break-words leading-relaxed">{{ $msg->body }}</p>
                                <span class="block text-[10px] mt-1 {{ $isMe ? 'text-emerald-100 text-right' : 'text-slate-400' }}">
                                    {{ $msg->created_at->format('H:i') }}
                                </span>
                            </div>
                        </div>
                    @empty
                        <div id="chat-empty-state" class="h-full flex flex-col items-center justify-center text-center text-slate-400 py-10">
                            <p class="text-sm font-bold text-slate-500">Belum ada pesan</p>
                            <p class="text-xs mt-1 max-w-xs">Mulai tanyakan stok, ukuran pot, atau tips perawatan langsung di sini.</p>
                        </div>
                    @endforelse
                </div>

                {{-- Form Kirim Pesan --}}
                <form method="POST" action="{{ route('chat.store', $conversation) }}" id="chat-send-form"
                      class="p-3 sm:p-4 border-t border-slate-100 bg-white flex items-center gap-2.5">
                    @csrf
                    <input type="text" name="body" id="chat-input-body" required maxlength="1000" autocomplete="off"
                           placeholder="Tulis pesan... (dilarang kirim nomor HP / WA / link luar)"
                           class="flex-1 px-4 py-2.5 rounded-2xl border border-slate-200 bg-slate-50 text-xs sm:text-sm outline-none focus:bg-white focus:border-primary focus:ring-2 focus:ring-primary/20 transition">
                    <button type="submit" id="chat-send-btn"
                            class="px-5 py-2.5 rounded-2xl bg-primary text-white text-xs sm:text-sm font-bold hover:bg-primary-hover active:scale-95 transition-all shrink-0 shadow-xs">
                        Kirim
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const box = document.getElementById('chat-messages-box');
        const form = document.getElementById('chat-send-form');
        const input = document.getElementById('chat-input-body');
        const btn = document.getElementById('chat-send-btn');
        const alertBox = document.getElementById('chat-sensitive-alert');
        const alertText = document.getElementById('chat-sensitive-text');
        const myId = {{ (int) $user->id }};
        const pollUrl = @json(route('chat.poll', $conversation));

        let lastId = 0;
        box.querySelectorAll('[data-msg-id]').forEach((el) => {
            const id = parseInt(el.dataset.msgId || '0', 10);
            if (id > lastId) lastId = id;
        });

        function scrollBottom() {
            box.scrollTop = box.scrollHeight;
        }
        scrollBottom();

        function appendMessage(item) {
            if (box.querySelector('[data-msg-id="' + item.id + '"]')) return;
            const empty = document.getElementById('chat-empty-state');
            if (empty) empty.remove();

            const isMe = item.sender_id === myId;
            const wrapper = document.createElement('div');
            wrapper.className = 'flex ' + (isMe ? 'justify-end' : 'justify-start');
            wrapper.dataset.msgId = item.id;

            const bubble = document.createElement('div');
            bubble.className = 'max-w-[80%] sm:max-w-[70%] rounded-2xl px-4 py-2.5 text-xs sm:text-sm shadow-2xs ' +
                (isMe ? 'bg-primary text-white rounded-br-sm' : 'bg-white border border-slate-200/80 text-slate-800 rounded-bl-sm');

            const p = document.createElement('p');
            p.className = 'whitespace-pre-wrap break-words leading-relaxed';
            p.textContent = item.body;

            const time = document.createElement('span');
            time.className = 'block text-[10px] mt-1 ' + (isMe ? 'text-emerald-100 text-right' : 'text-slate-400');
            time.textContent = item.time;

            bubble.appendChild(p);
            bubble.appendChild(time);
            wrapper.appendChild(bubble);
            box.appendChild(wrapper);
            if (item.id > lastId) lastId = item.id;
            scrollBottom();
        }

        form.addEventListener('submit', async function (e) {
            e.preventDefault();
            const text = input.value.trim();
            if (!text) return;

            alertBox.classList.add('hidden');
            btn.disabled = true;

            try {
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: new FormData(form),
                });
                const data = await res.json();

                if (!res.ok || !data.ok) {
                    alertText.textContent = data.message || 'Pesan tidak dapat dikirim.';
                    alertBox.classList.remove('hidden');
                } else {
                    appendMessage(data.item);
                    input.value = '';
                }
            } catch (err) {
                alertText.textContent = 'Gagal mengirim pesan. Periksa koneksi Anda.';
                alertBox.classList.remove('hidden');
            } finally {
                btn.disabled = false;
                input.focus();
            }
        });

        setInterval(async function () {
            try {
                const res = await fetch(pollUrl + '?after_id=' + lastId, {
                    headers: { 'Accept': 'application/json' },
                });
                if (!res.ok) return;
                const data = await res.json();
                if (Array.isArray(data.items)) {
                    data.items.forEach(appendMessage);
                }
            } catch (e) {}
        }, 4000);
    });
</script>
@endpush
