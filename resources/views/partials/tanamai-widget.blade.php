@php
    $sembunyikanTanamAi = request()->routeIs('admin.*', 'profile.*', 'login', 'register', 'register.*', 'password.*');
    $chatWidgetTampil = auth()->check() && (auth()->user()->isBuyer() || auth()->user()->isSeller());
    $posisiBottomAi = request()->routeIs('plants.*') ? 'bottom-5' : 'bottom-20 md:bottom-5';
    $posisiBottomLauncher = $chatWidgetTampil
        ? (request()->routeIs('plants.*') ? 'bottom-[4.25rem] sm:bottom-[4.75rem]' : 'bottom-[7.85rem] md:bottom-[4.75rem]')
        : $posisiBottomAi;
@endphp

@unless ($sembunyikanTanamAi)
    {{-- Tombol Pill Mengambang TanamAI (Kanan Bawah, bertumpuk di atas Chat) --}}
    <div id="tk-ai-launcher-wrap" class="fixed {{ $posisiBottomLauncher }} right-4 sm:right-5 z-[65]">
        <button type="button" id="tk-ai-launcher"
                class="inline-flex items-center justify-center gap-1.5 sm:gap-2 min-w-[104px] sm:min-w-[116px] px-3 sm:px-4 py-2.5 sm:py-3 rounded-2xl bg-emerald-600 text-white text-xs sm:text-sm font-extrabold shadow-xl shadow-emerald-600/25 hover:bg-emerald-700 hover:scale-105 active:scale-95 transition-all"
                title="Tanya TanamAI seputar perawatan tanaman">
            <svg class="w-4 h-4 sm:w-5 sm:h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/>
            </svg>
            <span>TanamAI</span>
        </button>
    </div>

    {{-- Drawer Chat TanamAI --}}
    <div id="tk-ai-panel"
         class="hidden fixed {{ $posisiBottomAi }} right-4 sm:right-5 z-[72] w-[calc(100vw-2rem)] sm:w-[390px] h-[500px] max-h-[78vh] bg-white rounded-3xl border border-slate-200 shadow-2xl flex flex-col overflow-hidden">
        {{-- Header --}}
        <div class="px-4 py-3 bg-gradient-to-r from-emerald-700 to-primary text-white flex items-center justify-between gap-2 shrink-0">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-8 h-8 rounded-xl bg-white/15 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="text-sm font-extrabold leading-tight truncate">TanamAI</p>
                    <p class="text-[10px] text-emerald-100 truncate">Asisten Khusus Tanaman &amp; Perawatan</p>
                </div>
            </div>
            <div class="flex items-center gap-1 shrink-0">
                <button type="button" id="tk-ai-reset"
                        class="px-2 py-1 rounded-lg text-[10px] font-bold bg-white/15 hover:bg-white/25 transition-colors"
                        title="Mulai percakapan baru">
                    Reset
                </button>
                <button type="button" id="tk-ai-close"
                        class="p-1.5 rounded-lg hover:bg-white/20 transition-colors"
                        aria-label="Tutup TanamAI">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </div>

        {{-- Banner Konteks Tanaman (jika dibuka dari detail tanaman) --}}
        <div id="tk-ai-context" class="hidden px-4 py-2 bg-emerald-50 border-b border-emerald-100 flex items-center justify-between gap-2 text-xs shrink-0">
            <p class="text-emerald-800 truncate">
                <span class="font-semibold">Tanaman:</span>
                <span id="tk-ai-context-name" class="font-extrabold"></span>
            </p>
            <button type="button" id="tk-ai-context-clear" class="text-[11px] font-bold text-emerald-700 hover:text-rose-600 shrink-0">
                Ganti
            </button>
        </div>

        {{-- Daftar Pesan --}}
        <div id="tk-ai-messages" class="flex-1 overflow-y-auto p-4 space-y-3 bg-slate-50/70 text-xs sm:text-sm"></div>

        {{-- Saran Pertanyaan Cepat --}}
        <div id="tk-ai-chips" class="px-3 py-2 bg-white border-t border-slate-100 flex items-center gap-1.5 overflow-x-auto shrink-0"></div>

        {{-- Form Input --}}
        <form id="tk-ai-form" class="p-3 bg-white border-t border-slate-200 flex items-center gap-2 shrink-0">
            <input type="text" id="tk-ai-input" maxlength="600" autocomplete="off"
                   placeholder="Tanya cara merawat tanaman..."
                   class="flex-1 px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs sm:text-sm outline-none focus:bg-white focus:border-primary focus:ring-2 focus:ring-primary/20">
            <button type="submit" id="tk-ai-send"
                    class="px-3.5 py-2 rounded-xl bg-primary text-white text-xs font-extrabold hover:bg-primary-hover transition-colors disabled:opacity-50 shrink-0">
                Kirim
            </button>
        </form>
    </div>

    <script>
        (function () {
            const launcher = document.getElementById('tk-ai-launcher');
            const panel = document.getElementById('tk-ai-panel');
            const closeBtn = document.getElementById('tk-ai-close');
            const resetBtn = document.getElementById('tk-ai-reset');
            const contextBar = document.getElementById('tk-ai-context');
            const contextName = document.getElementById('tk-ai-context-name');
            const contextClear = document.getElementById('tk-ai-context-clear');
            const messagesEl = document.getElementById('tk-ai-messages');
            const chipsEl = document.getElementById('tk-ai-chips');
            const form = document.getElementById('tk-ai-form');
            const input = document.getElementById('tk-ai-input');
            const sendBtn = document.getElementById('tk-ai-send');

            if (!launcher || !panel || !form) return;

            const endpoint = @json(route('tanam-ai.ask'));
            const csrfToken = @json(csrf_token());

            let activePlant = null;
            let history = [];
            let isSending = false;

            function escapeHtml(str) {
                return String(str)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            }

            function formatText(str) {
                return escapeHtml(str)
                    .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
                    .replace(/\n/g, '<br>');
            }

            function renderWelcome() {
                messagesEl.innerHTML = '';
                const greeting = activePlant
                    ? `Halo! Saya **TanamAI**. Silakan tanya apa saja tentang perawatan **${activePlant.name}** (penyiraman, cahaya, media tanam, hama, dll.).`
                    : 'Halo! Saya **TanamAI**, asisten khusus tanaman hias. Tanya soal cara menyiram, pencahayaan, media tanam, hama, atau rekomendasi tanaman ya!';
                appendBubble('model', greeting, false);
                renderChips();
            }

            function renderChips() {
                const suggestions = activePlant
                    ? [
                        `Apakah ${activePlant.name} mudah dirawat?`,
                        'Cara menyiram & cahaya yang cocok',
                        'Tips agar daun tidak cepat layu',
                    ]
                    : [
                        'Tanaman hias yang mudah dirawat pemula',
                        'Cara mengatasi daun menguning',
                        'Jadwal siram tanaman indoor',
                    ];

                chipsEl.innerHTML = suggestions.map(text => (
                    `<button type="button" class="js-tk-ai-chip whitespace-nowrap px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-bold hover:bg-emerald-100 transition-colors">${escapeHtml(text)}</button>`
                )).join('');

                chipsEl.querySelectorAll('.js-tk-ai-chip').forEach((btn, idx) => {
                    btn.addEventListener('click', () => sendMessage(suggestions[idx]));
                });
            }

            function setPlantContext(plant) {
                if (plant && plant.id && plant.name) {
                    activePlant = { id: plant.id, name: plant.name };
                    contextName.textContent = plant.name;
                    contextBar.classList.remove('hidden');
                } else {
                    activePlant = null;
                    contextName.textContent = '';
                    contextBar.classList.add('hidden');
                }
                renderChips();
            }

            function appendBubble(role, text, saveHistory = true) {
                const isUser = role === 'user';
                const row = document.createElement('div');
                row.className = `flex ${isUser ? 'justify-end' : 'justify-start'}`;

                const bubble = document.createElement('div');
                bubble.className = isUser
                    ? 'max-w-[85%] px-3.5 py-2.5 rounded-2xl rounded-br-sm bg-primary text-white text-xs sm:text-[13px] leading-relaxed shadow-2xs'
                    : 'max-w-[88%] px-3.5 py-2.5 rounded-2xl rounded-bl-sm bg-white border border-slate-200 text-slate-700 text-xs sm:text-[13px] leading-relaxed shadow-2xs';
                bubble.innerHTML = formatText(text);

                row.appendChild(bubble);
                messagesEl.appendChild(row);
                messagesEl.scrollTop = messagesEl.scrollHeight;

                if (saveHistory) {
                    history.push({ role: isUser ? 'user' : 'model', text });
                    if (history.length > 10) history = history.slice(-10);
                }
            }

            function appendTyping() {
                const row = document.createElement('div');
                row.id = 'tk-ai-typing';
                row.className = 'flex justify-start';
                row.innerHTML = '<div class="px-3.5 py-2.5 rounded-2xl rounded-bl-sm bg-white border border-slate-200 text-slate-400 text-xs font-semibold">TanamAI sedang mengetik...</div>';
                messagesEl.appendChild(row);
                messagesEl.scrollTop = messagesEl.scrollHeight;
            }

            function removeTyping() {
                document.getElementById('tk-ai-typing')?.remove();
            }

            async function sendMessage(rawText) {
                const text = String(rawText || '').trim();
                if (!text || isSending) return;

                isSending = true;
                sendBtn.disabled = true;
                input.value = '';

                const previousHistory = history.slice();
                appendBubble('user', text, true);
                appendTyping();

                try {
                    const res = await fetch(endpoint, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({
                            message: text,
                            plant_id: activePlant ? activePlant.id : null,
                            history: previousHistory,
                        }),
                    });

                    const json = await res.json();
                    removeTyping();

                    if (!res.ok || !json.reply) {
                        appendBubble('model', json.message || 'Maaf, TanamAI sedang sibuk. Coba lagi sebentar ya.', false);
                    } else {
                        appendBubble('model', json.reply, true);
                    }
                } catch (err) {
                    removeTyping();
                    appendBubble('model', 'Maaf, koneksi ke TanamAI terganggu. Silakan coba lagi.', false);
                } finally {
                    isSending = false;
                    sendBtn.disabled = false;
                    input.focus();
                }
            }

            function openPanel(plant = null) {
                if (plant && plant.id) {
                    const changed = !activePlant || String(activePlant.id) !== String(plant.id);
                    setPlantContext(plant);
                    if (changed) {
                        history = [];
                        renderWelcome();
                    }
                } else if (messagesEl.children.length === 0) {
                    renderWelcome();
                }

                panel.classList.remove('hidden');
                setTimeout(() => input.focus(), 60);
            }

            function closePanel() {
                panel.classList.add('hidden');
            }

            launcher.addEventListener('click', () => {
                if (panel.classList.contains('hidden')) {
                    openPanel(activePlant);
                } else {
                    closePanel();
                }
            });

            closeBtn.addEventListener('click', closePanel);

            resetBtn.addEventListener('click', () => {
                history = [];
                renderWelcome();
            });

            contextClear.addEventListener('click', () => {
                setPlantContext(null);
                history = [];
                renderWelcome();
            });

            form.addEventListener('submit', (e) => {
                e.preventDefault();
                sendMessage(input.value);
            });

            window.TanamAiWidget = {
                open: openPanel,
                ask: function (question, plant = null) {
                    openPanel(plant);
                    sendMessage(question);
                },
            };

            @if (request()->routeIs('plants.show') && isset($plant))
                setPlantContext({ id: {{ $plant->id }}, name: @json($plant->nama) });
            @endif
        })();
    </script>
@endunless
