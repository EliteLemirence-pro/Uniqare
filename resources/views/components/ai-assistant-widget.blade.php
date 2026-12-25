@auth
    @if (\Illuminate\Support\Facades\Route::has('assistant.chat'))
        @php
            $aiUser = auth()->user();
            $aiIsAdmin = $aiUser->role === 'admin';
            $aiAccentBtn = $aiIsAdmin
                ? 'bg-slate-900 hover:bg-slate-800 text-white'
                : 'bg-teal-700 hover:bg-teal-800 text-white';
            $aiHeaderBg = $aiIsAdmin
                ? 'from-slate-900 via-slate-800 to-slate-900'
                : 'from-teal-700 via-teal-700 to-teal-900';
            $aiInitialPrompts = config('ai_assistant.quick_prompts.' . ($aiIsAdmin ? 'admin' : 'patient'), []);
            $aiTitle = $aiIsAdmin ? 'Uniqare Ops Assistant' : 'Uniqare Assistant';
            $aiSubtitle = $aiIsAdmin
                ? 'Live clinic counts & quick triage help'
                : 'Vitals, visits, pharmacy & health guide';
        @endphp

        {{-- Floating AI Chat Trigger --}}
        <button type="button"
            id="uq-ai-toggle"
            aria-label="Open Uniqare AI Assistant"
            aria-expanded="false"
            aria-controls="uq-ai-panel"
            style="bottom: max(1rem, env(safe-area-inset-bottom));"
            class="fixed right-4 sm:right-5 z-40 inline-flex items-center gap-2 px-4 py-3 rounded-full shadow-lg border border-white/20 {{ $aiAccentBtn }} transition transform hover:scale-[1.03] active:scale-[0.98] focus:outline-none focus:ring-2 focus:ring-offset-2 {{ $aiIsAdmin ? 'focus:ring-slate-600' : 'focus:ring-teal-500' }}">
            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-4 4v-4z"/>
            </svg>
            <span class="text-xs sm:text-sm font-bold tracking-tight whitespace-nowrap">Ask AI</span>
        </button>

        {{-- Responsive Chat Panel (Bottom sheet on phones, floating card on desktop) --}}
        <section id="uq-ai-panel"
            role="dialog"
            aria-modal="false"
            aria-label="{{ $aiTitle }}"
            style="bottom: max(0.75rem, env(safe-area-inset-bottom));"
            class="hidden fixed inset-x-3 sm:inset-x-auto sm:right-5 z-40 sm:w-[24rem] max-h-[82dvh] sm:max-h-[580px] flex flex-col bg-white rounded-3xl border border-slate-200 shadow-2xl overflow-hidden transition-colors duration-200">

            {{-- Header --}}
            <div class="bg-gradient-to-br {{ $aiHeaderBg }} text-white px-4 py-3.5 flex items-center justify-between gap-3 shrink-0">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-9 h-9 rounded-2xl bg-white/15 border border-white/20 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z"/>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5">
                            <h2 class="text-sm font-extrabold truncate">{{ $aiTitle }}</h2>
                            <span id="uq-ai-mode-badge" class="px-1.5 py-0.5 rounded-full bg-white/15 text-[10px] font-bold uppercase tracking-wide shrink-0">Ready</span>
                        </div>
                        <p class="text-[11px] text-white/80 truncate">{{ $aiSubtitle }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-1 shrink-0">
                    <button type="button" id="uq-ai-clear" title="Clear chat" aria-label="Clear chat history"
                        class="w-9 h-9 rounded-xl bg-white/10 hover:bg-white/20 flex items-center justify-center transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                    </button>
                    <button type="button" id="uq-ai-close" title="Close chat" aria-label="Close AI assistant"
                        class="w-9 h-9 rounded-xl bg-white/10 hover:bg-white/20 flex items-center justify-center transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            </div>

            {{-- Safety Notice --}}
            <div class="px-4 py-2 bg-amber-50 border-b border-amber-200 text-[11px] text-amber-900 leading-snug shrink-0">
                General info &amp; navigation only — not a medical diagnosis. Emergencies: <strong>call 999</strong>.
            </div>

            {{-- Message List --}}
            <div id="uq-ai-messages" class="flex-1 min-h-[200px] overflow-y-auto px-4 py-3 space-y-3 bg-slate-50">
                {{-- Populated dynamically via safe DOM nodes --}}
            </div>

            {{-- Quick Prompt Chips --}}
            <div id="uq-ai-chips" class="px-3 py-2 bg-white border-t border-slate-100 flex gap-1.5 overflow-x-auto shrink-0">
                @foreach ($aiInitialPrompts as $prompt)
                    <button type="button"
                        data-ai-prompt="{{ $prompt }}"
                        class="px-3 py-1.5 rounded-full bg-slate-100 hover:bg-slate-200 border border-slate-200 text-[11px] font-semibold text-slate-700 whitespace-nowrap transition shrink-0">
                        {{ $prompt }}
                    </button>
                @endforeach
            </div>

            {{-- Input Bar (text-base prevents iOS Safari auto-zoom on focus) --}}
            <form id="uq-ai-form" data-no-loading class="p-3 bg-white border-t border-slate-200 flex items-end gap-2 shrink-0">
                <label for="uq-ai-input" class="sr-only">Ask Uniqare Assistant</label>
                <input id="uq-ai-input"
                    type="text"
                    maxlength="{{ (int) config('ai_assistant.max_message_length', 600) }}"
                    autocomplete="off"
                    placeholder="{{ $aiIsAdmin ? 'Ask about escalations, stock, bookings...' : 'Ask about vitals, visits, pharmacy...' }}"
                    class="flex-1 min-w-0 rounded-2xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-base sm:text-sm text-slate-900 focus:outline-none focus:ring-2 {{ $aiIsAdmin ? 'focus:ring-slate-500' : 'focus:ring-teal-600' }}">
                <button type="submit"
                    id="uq-ai-send"
                    aria-label="Send message"
                    class="min-w-[44px] h-[44px] px-3 rounded-2xl {{ $aiAccentBtn }} flex items-center justify-center shrink-0 transition disabled:opacity-60 disabled:cursor-wait">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                    </svg>
                </button>
            </form>
        </section>

        <script>
            (function () {
                const toggleBtn = document.getElementById('uq-ai-toggle');
                const panel = document.getElementById('uq-ai-panel');
                const closeBtn = document.getElementById('uq-ai-close');
                const clearBtn = document.getElementById('uq-ai-clear');
                const messagesEl = document.getElementById('uq-ai-messages');
                const chipsEl = document.getElementById('uq-ai-chips');
                const modeBadge = document.getElementById('uq-ai-mode-badge');
                const form = document.getElementById('uq-ai-form');
                const input = document.getElementById('uq-ai-input');
                const sendBtn = document.getElementById('uq-ai-send');

                if (!toggleBtn || !panel || !form || !input) return;

                const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
                const historyUrl = @json(route('assistant.history'));
                const chatUrl = @json(route('assistant.chat'));
                const clearUrl = @json(route('assistant.clear'));
                const isAdmin = @json($aiIsAdmin);
                let historyLoaded = false;
                let sending = false;

                function toneClass(tone) {
                    if (tone === 'rose') return 'bg-rose-50 text-rose-700 border-rose-200 hover:bg-rose-100';
                    if (tone === 'amber') return 'bg-amber-50 text-amber-800 border-amber-200 hover:bg-amber-100';
                    if (tone === 'slate') return 'bg-slate-100 text-slate-700 border-slate-200 hover:bg-slate-200';
                    return 'bg-teal-50 text-teal-800 border-teal-200 hover:bg-teal-100';
                }

                function modeLabel(mode) {
                    if (mode === 'gemini' || mode === 'openai') return 'Live AI';
                    return 'Smart';
                }

                function scrollToBottom() {
                    messagesEl.scrollTop = messagesEl.scrollHeight;
                }

                function appendWelcome() {
                    appendMessage({
                        role: 'assistant',
                        text: isAdmin
                            ? 'Hi! Ask me for a live summary of escalations, pharmacy inventory, active orders, today\'s bookings, or patient emergency contacts.'
                            : 'Hi! Ask me about your latest vitals and BMI, upcoming visits, Medical ID, pharmacy orders, or Wellness Points.',
                        time: 'Now',
                        actions: [],
                    });
                }

                function appendMessage(msg) {
                    const isUser = msg.role === 'user';
                    const wrap = document.createElement('div');
                    wrap.className = isUser ? 'flex justify-end' : 'flex justify-start';

                    const card = document.createElement('div');
                    card.className = isUser
                        ? (isAdmin
                            ? 'max-w-[85%] rounded-2xl rounded-br-md bg-slate-900 text-white px-3.5 py-2.5 text-sm leading-relaxed shadow-sm'
                            : 'max-w-[85%] rounded-2xl rounded-br-md bg-teal-700 text-white px-3.5 py-2.5 text-sm leading-relaxed shadow-sm')
                        : (msg.is_emergency
                            ? 'max-w-[90%] rounded-2xl rounded-bl-md bg-rose-50 border border-rose-200 text-rose-800 px-3.5 py-2.5 text-sm leading-relaxed shadow-sm space-y-2'
                            : 'max-w-[90%] rounded-2xl rounded-bl-md bg-white border border-slate-200 text-slate-800 px-3.5 py-2.5 text-sm leading-relaxed shadow-sm space-y-2');

                    const body = document.createElement('p');
                    body.className = 'whitespace-pre-wrap break-words';
                    body.textContent = String(msg.text || '');
                    card.appendChild(body);

                    if (!isUser && Array.isArray(msg.actions) && msg.actions.length > 0) {
                        const actionsRow = document.createElement('div');
                        actionsRow.className = 'flex flex-wrap gap-1.5 pt-1';

                        msg.actions.forEach((act) => {
                            if (!act || !act.label) return;

                            if (act.action === 'sos') {
                                const btn = document.createElement('button');
                                btn.type = 'button';
                                btn.className = `px-2.5 py-1 rounded-xl border text-[11px] font-bold transition ${toneClass(act.tone)}`;
                                btn.textContent = String(act.label);
                                btn.addEventListener('click', () => {
                                    closePanel();
                                    if (typeof window.openSosModal === 'function') {
                                        window.openSosModal();
                                    }
                                });
                                actionsRow.appendChild(btn);
                                return;
                            }

                            const href = String(act.url || '');
                            if (href.startsWith('/') || href.startsWith('http://') || href.startsWith('https://') || href.startsWith('tel:')) {
                                const link = document.createElement('a');
                                link.href = href;
                                link.className = `inline-flex items-center px-2.5 py-1 rounded-xl border text-[11px] font-bold transition ${toneClass(act.tone)}`;
                                link.textContent = String(act.label);
                                actionsRow.appendChild(link);
                            }
                        });

                        if (actionsRow.children.length > 0) {
                            card.appendChild(actionsRow);
                        }
                    }

                    if (msg.time) {
                        const meta = document.createElement('span');
                        meta.className = isUser ? 'block text-[10px] text-white/75 mt-1 text-right' : 'block text-[10px] text-slate-500 mt-1';
                        meta.textContent = String(msg.time);
                        card.appendChild(meta);
                    }

                    wrap.appendChild(card);
                    messagesEl.appendChild(wrap);
                    scrollToBottom();
                    return wrap;
                }

                function appendTyping() {
                    const wrap = document.createElement('div');
                    wrap.id = 'uq-ai-typing';
                    wrap.className = 'flex justify-start';
                    wrap.innerHTML = '<div class="rounded-2xl rounded-bl-md bg-white border border-slate-200 px-3.5 py-2.5 text-xs text-slate-500 shadow-sm">Thinking...</div>';
                    messagesEl.appendChild(wrap);
                    scrollToBottom();
                }

                function removeTyping() {
                    document.getElementById('uq-ai-typing')?.remove();
                }

                async function loadHistory() {
                    if (historyLoaded) return;
                    historyLoaded = true;
                    try {
                        const res = await fetch(historyUrl, { headers: { Accept: 'application/json' } });
                        if (!res.ok) throw new Error('history');
                        const data = await res.json();
                        if (modeBadge && data.mode) modeBadge.textContent = modeLabel(data.mode);
                        messagesEl.innerHTML = '';
                        if (Array.isArray(data.messages) && data.messages.length > 0) {
                            data.messages.forEach(appendMessage);
                        } else {
                            appendWelcome();
                        }
                    } catch (e) {
                        messagesEl.innerHTML = '';
                        appendWelcome();
                    }
                }

                function openPanel() {
                    panel.classList.remove('hidden');
                    toggleBtn.classList.add('hidden');
                    toggleBtn.setAttribute('aria-expanded', 'true');
                    loadHistory();
                    if (window.innerWidth >= 640) {
                        setTimeout(() => input.focus(), 60);
                    }
                }

                function closePanel() {
                    panel.classList.add('hidden');
                    toggleBtn.classList.remove('hidden');
                    toggleBtn.setAttribute('aria-expanded', 'false');
                }

                async function sendMessage(rawText) {
                    const text = String(rawText || '').trim();
                    if (!text || sending) return;

                    sending = true;
                    sendBtn.disabled = true;
                    input.value = '';
                    appendMessage({ role: 'user', text, time: 'Sending...' });
                    appendTyping();

                    try {
                        const res = await fetch(chatUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrf,
                            },
                            body: JSON.stringify({ message: text }),
                        });

                        removeTyping();

                        if (!res.ok) {
                            const errData = await res.json().catch(() => ({}));
                            const msg = errData.message || 'Could not reach the assistant right now. Please try again.';
                            appendMessage({ role: 'assistant', text: msg, time: 'Error' });
                        } else {
                            const data = await res.json();
                            if (modeBadge && data.mode && data.mode !== 'safety') {
                                modeBadge.textContent = modeLabel(data.mode);
                            }
                            appendMessage({
                                role: 'assistant',
                                text: data.reply || 'No reply received.',
                                actions: data.actions || [],
                                is_emergency: Boolean(data.is_emergency),
                                time: data.time || 'Now',
                            });
                        }
                    } catch (e) {
                        removeTyping();
                        appendMessage({
                            role: 'assistant',
                            text: 'Network error — please check that php artisan serve is still running and try again.',
                            time: 'Error',
                        });
                    } finally {
                        sending = false;
                        sendBtn.disabled = false;
                    }
                }

                toggleBtn.addEventListener('click', openPanel);
                closeBtn?.addEventListener('click', closePanel);

                clearBtn?.addEventListener('click', async () => {
                    try {
                        await fetch(clearUrl, {
                            method: 'POST',
                            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                        });
                    } catch (e) {}
                    messagesEl.innerHTML = '';
                    appendWelcome();
                });

                chipsEl?.querySelectorAll('[data-ai-prompt]').forEach((btn) => {
                    btn.addEventListener('click', () => sendMessage(btn.dataset.aiPrompt));
                });

                form.addEventListener('submit', (e) => {
                    e.preventDefault();
                    sendMessage(input.value);
                });

                document.addEventListener('keydown', (e) => {
                    if (e.key === 'Escape' && !panel.classList.contains('hidden')) {
                        closePanel();
                    }
                });
            })();
        </script>
    @endif
@endauth
