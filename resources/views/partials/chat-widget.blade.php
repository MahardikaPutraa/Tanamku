@auth
    @if ((auth()->user()->isBuyer() || auth()->user()->isSeller()) && ! request()->routeIs('profile.*'))
        @php
            $cwUser = auth()->user();
            $cwIsSeller = $cwUser->isSeller();
        @endphp

        <div id="tk-chat-widget" class="fixed {{ request()->routeIs('plants.*', 'profile.*') ? 'bottom-5' : 'bottom-20 md:bottom-5' }} right-4 sm:right-5 z-[65]">
            {{-- Tombol Pill Mengambang (Kanan Bawah) --}}
            <button type="button" id="tk-chat-launcher"
                    class="inline-flex items-center justify-center gap-1.5 sm:gap-2 min-w-[104px] sm:min-w-[116px] px-3 sm:px-4 py-2.5 sm:py-3 rounded-2xl bg-primary text-white text-xs sm:text-sm font-extrabold shadow-xl shadow-primary/30 hover:bg-primary-hover hover:scale-105 active:scale-95 transition-all">
                <svg class="w-4 h-4 sm:w-5 sm:h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                </svg>
                <span>Chat</span>
                <span id="tk-chat-unread-badge" class="hidden min-w-[1.25rem] h-5 px-1.5 rounded-full bg-rose-500 text-white text-[10px] font-black flex items-center justify-center">0</span>
            </button>

            {{-- Kotak Popup Chat Kanan Bawah --}}
            <div id="tk-chat-panel"
                 class="hidden w-[calc(100vw-2rem)] sm:w-[370px] h-[470px] max-h-[75vh] bg-white rounded-2xl border border-slate-200/90 shadow-2xl flex flex-col overflow-hidden">

                {{-- Header Panel --}}
                <div class="px-4 py-3 bg-primary text-white flex items-center justify-between gap-2 shrink-0">
                    <div class="flex items-center gap-2 min-w-0">
                        <button type="button" id="tk-chat-back-btn" class="hidden p-1 rounded-lg hover:bg-white/15 transition-colors" title="Kembali ke daftar chat">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/>
                            </svg>
                        </button>
                        <div class="min-w-0">
                            <p id="tk-chat-title" class="text-sm font-extrabold truncate">Chat TanamKu</p>
                            <p id="tk-chat-subtitle" class="text-[10px] text-emerald-100 truncate">Percakapan aman di dalam platform</p>
                        </div>
                    </div>

                    <button type="button" id="tk-chat-close-btn" class="p-1.5 rounded-lg hover:bg-white/15 transition-colors" title="Tutup">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                {{-- VIEW 1: Daftar Percakapan --}}
                <div id="tk-chat-list-view" class="flex-1 overflow-y-auto divide-y divide-slate-100 bg-white">
                    <div class="p-6 text-center text-xs text-slate-400">Memuat percakapan...</div>
                </div>

                {{-- VIEW 2: Ruang Obrolan Aktif --}}
                <div id="tk-chat-room-view" class="hidden flex-1 flex flex-col min-h-0">
                    {{-- Konteks Tanaman (jika ada) --}}
                    <a id="tk-chat-plant-bar" href="#" class="hidden px-3.5 py-2 bg-emerald-50/80 border-b border-emerald-100 flex items-center justify-between gap-2 text-[11px] hover:bg-emerald-100/60 transition-colors shrink-0">
                        <span id="tk-chat-plant-name" class="font-bold text-emerald-950 truncate"></span>
                        <span id="tk-chat-plant-price" class="font-extrabold text-primary shrink-0"></span>
                    </a>

                    {{-- Peringatan Pesan Sensitif --}}
                    <div id="tk-chat-sensitive-alert" class="hidden mx-3 mt-2.5 px-3 py-2 rounded-xl bg-rose-50 border border-rose-200 text-[11px] text-rose-800 font-semibold flex items-start gap-1.5 shrink-0">
                        <span class="shrink-0">⚠️</span>
                        <span id="tk-chat-sensitive-text"></span>
                    </div>

                    {{-- Area Pesan --}}
                    <div id="tk-chat-messages" class="flex-1 overflow-y-auto p-3.5 space-y-2.5 bg-slate-50/60"></div>

                    {{-- Tanya Cepat (khusus buyer & ada produk) --}}
                    @if (! $cwIsSeller)
                        <div id="tk-chat-quick-bar" class="hidden px-3 py-1.5 bg-white border-t border-slate-100 flex items-center gap-1.5 overflow-x-auto shrink-0">
                            @foreach (['Ready kak?', 'Bisa kirim hari ini?', 'Kondisi daun aman?'] as $qText)
                                <button type="button"
                                        class="tk-quick-chip px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-[10px] font-bold text-emerald-800 hover:bg-emerald-100 whitespace-nowrap transition-colors"
                                        data-text="{{ $qText }}">
                                    {{ $qText }}
                                </button>
                            @endforeach
                        </div>
                    @endif

                    {{-- Input Kirim Pesan --}}
                    <form id="tk-chat-form" class="p-2.5 border-t border-slate-200/80 bg-white flex items-center gap-2 shrink-0">
                        <input type="text" id="tk-chat-input" required maxlength="1000" autocomplete="off"
                               placeholder="Tulis pesan... (tanpa no. HP / WA)"
                               class="flex-1 px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs outline-none focus:bg-white focus:border-primary focus:ring-2 focus:ring-primary/20 transition">
                        <button type="submit" id="tk-chat-submit"
                                class="px-3.5 py-2 rounded-xl bg-primary text-white text-xs font-bold hover:bg-primary-hover active:scale-95 transition-all shrink-0">
                            Kirim
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <script>
            (function () {
                const launcher = document.getElementById('tk-chat-launcher');
                const panel = document.getElementById('tk-chat-panel');
                const closeBtn = document.getElementById('tk-chat-close-btn');
                const backBtn = document.getElementById('tk-chat-back-btn');
                const titleEl = document.getElementById('tk-chat-title');
                const subtitleEl = document.getElementById('tk-chat-subtitle');
                const badgeEl = document.getElementById('tk-chat-unread-badge');
                const listView = document.getElementById('tk-chat-list-view');
                const roomView = document.getElementById('tk-chat-room-view');
                const plantBar = document.getElementById('tk-chat-plant-bar');
                const plantNameEl = document.getElementById('tk-chat-plant-name');
                const plantPriceEl = document.getElementById('tk-chat-plant-price');
                const quickBar = document.getElementById('tk-chat-quick-bar');
                const alertBox = document.getElementById('tk-chat-sensitive-alert');
                const alertText = document.getElementById('tk-chat-sensitive-text');
                const msgBox = document.getElementById('tk-chat-messages');
                const form = document.getElementById('tk-chat-form');
                const input = document.getElementById('tk-chat-input');
                const submitBtn = document.getElementById('tk-chat-submit');

                const myId = {{ (int) $cwUser->id }};
                const csrfToken = @json(csrf_token());
                const listUrl = @json(route('chat.widget.list'));
                let activeConvId = null;
                let lastMsgId = 0;
                let pollTimer = null;

                function showPanel() {
                    panel.classList.remove('hidden');
                    launcher.classList.add('hidden');
                }

                function hidePanel() {
                    panel.classList.add('hidden');
                    launcher.classList.remove('hidden');
                    if (pollTimer) {
                        clearInterval(pollTimer);
                        pollTimer = null;
                    }
                }

                async function loadList() {
                    activeConvId = null;
                    if (pollTimer) {
                        clearInterval(pollTimer);
                        pollTimer = null;
                    }
                    backBtn.classList.add('hidden');
                    roomView.classList.add('hidden');
                    listView.classList.remove('hidden');
                    titleEl.textContent = 'Chat TanamKu';
                    subtitleEl.textContent = '🛡️ Anti-bypass aktif (tanpa WA / No. HP)';

                    try {
                        const res = await fetch(listUrl, { headers: { 'Accept': 'application/json' } });
                        const data = await res.json();
                        updateBadge(data.unread_total || 0);

                        if (!data.items || data.items.length === 0) {
                            listView.innerHTML = '<div class="p-8 text-center text-xs text-slate-400"><p class="font-bold text-slate-600 mb-1">Belum ada percakapan</p><p>Klik tombol "Chat & Tanya Penjual" di halaman tanaman untuk mulai bertanya.</p></div>';
                            return;
                        }

                        listView.innerHTML = '';
                        data.items.forEach((c) => {
                            const row = document.createElement('button');
                            row.type = 'button';
                            row.className = 'w-full text-left px-4 py-3 flex items-center gap-3 hover:bg-emerald-50/50 transition-colors';
                            row.innerHTML =
                                '<div class="w-9 h-9 rounded-xl bg-primary-light text-primary font-black text-xs flex items-center justify-center shrink-0 uppercase">' + escapeHtml(c.name.charAt(0)) + '</div>' +
                                '<div class="min-w-0 flex-1">' +
                                    '<div class="flex items-center justify-between gap-2">' +
                                        '<p class="text-xs font-bold text-slate-900 truncate">' + escapeHtml(c.name) + '</p>' +
                                        '<span class="text-[10px] text-slate-400 shrink-0">' + escapeHtml(c.time) + '</span>' +
                                    '</div>' +
                                    (c.plant_name ? '<p class="text-[10px] text-emerald-700 font-semibold truncate">🌿 ' + escapeHtml(c.plant_name) + '</p>' : '') +
                                    '<p class="text-[11px] text-slate-500 truncate">' + escapeHtml(c.last_message) + '</p>' +
                                '</div>' +
                                (c.unread > 0 ? '<span class="min-w-[1.2rem] h-5 px-1 rounded-full bg-primary text-white text-[10px] font-black flex items-center justify-center shrink-0">' + c.unread + '</span>' : '');
                            row.addEventListener('click', () => openConversation(c.id));
                            listView.appendChild(row);
                        });
                    } catch (e) {
                        listView.innerHTML = '<div class="p-6 text-center text-xs text-rose-500">Gagal memuat daftar chat.</div>';
                    }
                }

                function escapeHtml(str) {
                    return String(str || '').replace(/[&<>"']/g, (m) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
                }

                function updateBadge(count) {
                    if (!badgeEl) return;
                    badgeEl.textContent = count;
                    badgeEl.classList.toggle('hidden', count <= 0);
                }

                function appendMsg(item) {
                    if (msgBox.querySelector('[data-msg-id="' + item.id + '"]')) return;
                    const emptyEl = msgBox.querySelector('.tk-empty-msg');
                    if (emptyEl) emptyEl.remove();

                    const isMe = item.sender_id === myId;
                    const wrap = document.createElement('div');
                    wrap.className = 'flex ' + (isMe ? 'justify-end' : 'justify-start');
                    wrap.dataset.msgId = item.id;

                    const bubble = document.createElement('div');
                    bubble.className = 'max-w-[82%] rounded-2xl px-3.5 py-2 text-xs shadow-2xs ' +
                        (isMe ? 'bg-primary text-white rounded-br-sm' : 'bg-white border border-slate-200/80 text-slate-800 rounded-bl-sm');

                    const p = document.createElement('p');
                    p.className = 'whitespace-pre-wrap break-words leading-relaxed';
                    p.textContent = item.body;

                    const t = document.createElement('span');
                    t.className = 'block text-[9px] mt-1 ' + (isMe ? 'text-emerald-100 text-right' : 'text-slate-400');
                    t.textContent = item.time;

                    bubble.appendChild(p);
                    bubble.appendChild(t);
                    wrap.appendChild(bubble);
                    msgBox.appendChild(wrap);
                    if (item.id > lastMsgId) lastMsgId = item.id;
                    msgBox.scrollTop = msgBox.scrollHeight;
                }

                async function openConversation(convId) {
                    showPanel();
                    activeConvId = convId;
                    lastMsgId = 0;
                    alertBox.classList.add('hidden');
                    backBtn.classList.remove('hidden');
                    listView.classList.add('hidden');
                    roomView.classList.remove('hidden');
                    msgBox.innerHTML = '<div class="py-10 text-center text-xs text-slate-400">Memuat pesan...</div>';

                    try {
                        const res = await fetch('/chat/' + convId + '/pesan?after_id=0', { headers: { 'Accept': 'application/json' } });
                        const data = await res.json();

                        if (data.conversation) {
                            titleEl.textContent = data.conversation.name;
                            subtitleEl.textContent = data.conversation.subtitle || 'TanamKu Chat';
                            if (data.conversation.plant) {
                                plantBar.href = data.conversation.plant.url;
                                plantNameEl.textContent = '🌿 ' + data.conversation.plant.nama;
                                plantPriceEl.textContent = data.conversation.plant.harga;
                                plantBar.classList.remove('hidden');
                                if (quickBar) quickBar.classList.remove('hidden');
                            } else {
                                plantBar.classList.add('hidden');
                                if (quickBar) quickBar.classList.add('hidden');
                            }
                        }

                        msgBox.innerHTML = '';
                        if (!data.items || data.items.length === 0) {
                            msgBox.innerHTML = '<div class="tk-empty-msg py-10 text-center text-xs text-slate-400">Belum ada pesan. Tanyakan stok atau kondisi tanaman di sini.</div>';
                        } else {
                            data.items.forEach(appendMsg);
                        }

                        if (pollTimer) clearInterval(pollTimer);
                        pollTimer = setInterval(async () => {
                            if (!activeConvId) return;
                            try {
                                const r = await fetch('/chat/' + activeConvId + '/pesan?after_id=' + lastMsgId, { headers: { 'Accept': 'application/json' } });
                                if (!r.ok) return;
                                const d = await r.json();
                                if (Array.isArray(d.items)) d.items.forEach(appendMsg);
                            } catch (e) {}
                        }, 4000);
                    } catch (e) {
                        msgBox.innerHTML = '<div class="py-10 text-center text-xs text-rose-500">Gagal membuka percakapan.</div>';
                    }
                }

                function hasObviousOffPlatformSignal(text) {
                    const low = text.toLowerCase();
                    const digits = low.replace(/\D/g, '');
                    if (digits.length >= 8) return true;
                    if (/\b(whatsapp|whatsap|watsap|wasap|wassap|wawa|wa|w\.a|telegram|t\.me|wa\.me)\b/i.test(low)) return true;
                    if (/https?:\/\/|www\./i.test(low)) return true;
                    return false;
                }

                form.addEventListener('submit', async function (e) {
                    e.preventDefault();
                    if (!activeConvId) return;
                    const text = input.value.trim();
                    if (!text) return;

                    alertBox.classList.add('hidden');
                    if (hasObviousOffPlatformSignal(text)) {
                        alertText.textContent = @json(config('chat_moderation.rejection_message'));
                        alertBox.classList.remove('hidden');
                        return;
                    }

                    submitBtn.disabled = true;

                    try {
                        const res = await fetch('/chat/' + activeConvId + '/kirim', {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            body: JSON.stringify({ body: text }),
                        });
                        const data = await res.json();
                        if (!res.ok || !data.ok) {
                            alertText.textContent = data.message || 'Pesan tidak dapat dikirim.';
                            alertBox.classList.remove('hidden');
                        } else {
                            appendMsg(data.item);
                            input.value = '';
                        }
                    } catch (err) {
                        alertText.textContent = 'Koneksi bermasalah. Coba lagi.';
                        alertBox.classList.remove('hidden');
                    } finally {
                        submitBtn.disabled = false;
                        input.focus();
                    }
                });

                document.querySelectorAll('.tk-quick-chip').forEach((chip) => {
                    chip.addEventListener('click', () => {
                        input.value = chip.dataset.text || '';
                        input.focus();
                    });
                });

                launcher.addEventListener('click', () => {
                    showPanel();
                    loadList();
                });
                closeBtn.addEventListener('click', hidePanel);
                backBtn.addEventListener('click', loadList);

                // Refresh badge unread saat halaman dimuat
                fetch(listUrl, { headers: { 'Accept': 'application/json' } })
                    .then((r) => r.ok ? r.json() : null)
                    .then((d) => { if (d) updateBadge(d.unread_total || 0); })
                    .catch(() => {});

                window.TanamKuChatWidget = {
                    openList: () => { showPanel(); loadList(); },
                    openConversation: (id) => openConversation(id),
                };
            })();
        </script>
    @endif
@endauth
