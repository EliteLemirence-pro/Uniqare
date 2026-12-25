@extends('layouts.app')

@section('title', 'Wellness Rewards')

@section('content')
    <div class="max-w-4xl mx-auto space-y-5">
        {{-- Dark Forest Hero Banner (matching Figma) --}}
        <div class="rounded-3xl bg-gradient-to-br from-[#0e3438] via-[#0c2b30] to-slate-950 text-white p-6 sm:p-8 shadow-sm relative overflow-hidden">
            {{-- Subtle geometric hills & moon accent --}}
            <svg class="pointer-events-none absolute right-0 bottom-0 h-44 w-64 opacity-25" viewBox="0 0 260 160" fill="none">
                <circle cx="195" cy="42" r="24" fill="#d9f99d" />
                <path d="M0 160 L85 75 L165 135 L220 92 L260 130 L260 160 Z" fill="#14b8a6" />
                <path d="M40 160 L125 98 L210 160 Z" fill="#0d9488" />
            </svg>

            <div class="relative flex flex-col sm:flex-row sm:items-center justify-between gap-5">
                <div class="space-y-2.5 max-w-xl">
                    <span class="inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-widest text-teal-200">
                        Uniqare Wellness Club
                    </span>
                    <h1 class="text-2xl sm:text-4xl font-extrabold tracking-tight">Wellness Rewards</h1>
                    <p class="text-xs sm:text-sm text-teal-50/85 leading-relaxed">
                        Build healthy habits, play mini-games, and turn points into gifts and avatar outfits.
                    </p>
                    <div class="flex flex-wrap items-center gap-2.5 pt-1">
                        <span id="uq-rewards-balance-pill" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-lime-200 text-slate-950 text-xs font-extrabold">
                            &#9733; <span id="uq-rewards-balance">{{ number_format($points) }}</span> points available
                        </span>
                        <a href="{{ route('avatar.studio') }}"
                            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-white/15 hover:bg-white/25 border border-white/20 text-white text-xs font-bold transition">
                            Open Avatar Studio &rarr;
                        </a>
                    </div>
                </div>

                {{-- Patient mini avatar preview inside hero --}}
                <a href="{{ route('avatar.studio') }}" class="hidden sm:flex flex-col items-center shrink-0 rounded-2xl bg-white/10 border border-white/15 px-3 py-2 hover:bg-white/15 transition">
                    <x-avatar-character :layers="$layers" mode="full" class="w-20 h-24" />
                    <span class="text-[10px] font-semibold text-teal-100">Customize &rarr;</span>
                </a>
            </div>
        </div>

        {{-- Segmented 3-Tab Nav: Missions | Games | Gifts --}}
        <div class="grid grid-cols-3 gap-1.5 p-1.5 bg-slate-200/70 rounded-2xl">
            <a href="{{ route('rewards.index', ['tab' => 'missions', 'period' => $missionPeriod]) }}"
                class="text-center py-2.5 rounded-xl text-xs font-bold transition {{ $tab === 'missions' ? 'bg-teal-900 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                Missions
            </a>
            <a href="{{ route('rewards.index', ['tab' => 'games']) }}"
                class="text-center py-2.5 rounded-xl text-xs font-bold transition {{ $tab === 'games' ? 'bg-teal-900 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                Games
            </a>
            <a href="{{ route('rewards.index', ['tab' => 'gifts']) }}"
                class="text-center py-2.5 rounded-xl text-xs font-bold transition {{ $tab === 'gifts' ? 'bg-teal-900 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                Gifts
            </a>
        </div>

        {{-- ======================= TAB 1: MISSIONS ======================= --}}
        @if ($tab === 'missions')
            <div class="space-y-4">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">Your missions</h2>
                        <p class="text-xs text-slate-500">Complete daily and weekly habits to earn bonus Wellness Points.</p>
                    </div>

                    <div class="inline-flex rounded-xl bg-slate-100 border border-slate-200 p-1">
                        <a href="{{ route('rewards.index', ['tab' => 'missions', 'period' => 'daily']) }}"
                            class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition {{ $missionPeriod === 'daily' ? 'bg-white text-teal-900 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
                            Daily
                        </a>
                        <a href="{{ route('rewards.index', ['tab' => 'missions', 'period' => 'weekly']) }}"
                            class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition {{ $missionPeriod === 'weekly' ? 'bg-white text-teal-900 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
                            Weekly
                        </a>
                    </div>
                </div>

                @php $activeList = $missionPeriod === 'weekly' ? $weeklyMissions : $dailyMissions; @endphp

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach ($activeList as $m)
                        @php
                            $pct = $m['target'] > 0 ? min(100, (int) round(($m['progress'] / $m['target']) * 100)) : 0;
                        @endphp
                        <div class="rounded-3xl bg-white border border-slate-200 shadow-sm p-5 flex flex-col justify-between gap-4">
                            <div class="space-y-2.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wide bg-slate-100 text-slate-600">
                                        {{ ucfirst($m['period']) }} mission
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">
                                        +{{ $m['points'] }} points
                                    </span>
                                </div>
                                <div>
                                    <h3 class="text-base font-bold text-slate-900">{{ $m['title'] }}</h3>
                                    <p class="text-xs text-slate-500 mt-0.5">{{ $m['description'] }}</p>
                                </div>

                                <div class="space-y-1">
                                    <div class="h-2 rounded-full bg-slate-100 overflow-hidden">
                                        <div class="h-full rounded-full {{ $m['claimed'] ? 'bg-emerald-500' : 'bg-teal-600' }} transition-all" style="width: {{ $pct }}%"></div>
                                    </div>
                                    <p class="text-[11px] font-semibold text-slate-500">{{ $m['progress'] }}/{{ $m['target'] }} complete</p>
                                </div>
                            </div>

                            @if ($m['claimed'])
                                <span class="w-full text-center px-4 py-2.5 rounded-xl text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    &#10003; Claimed
                                </span>
                            @elseif ($m['action_type'] === 'checkin')
                                <button type="button" onclick="openCheckinModal()"
                                    class="w-full px-4 py-2.5 rounded-xl text-xs font-bold bg-teal-700 hover:bg-teal-800 text-white transition">
                                    Check in
                                </button>
                            @elseif (! empty($m['can_claim']))
                                <form method="POST" action="{{ route('rewards.missions.claim', $m['slug']) }}">
                                    @csrf
                                    <button type="submit"
                                        class="w-full px-4 py-2.5 rounded-xl text-xs font-bold bg-lime-300 hover:bg-lime-200 text-slate-950 transition">
                                        Claim +{{ $m['points'] }} pts
                                    </button>
                                </form>
                            @else
                                <a href="{{ route('rewards.index', ['tab' => 'games']) }}"
                                    class="w-full text-center px-4 py-2.5 rounded-xl text-xs font-bold bg-slate-100 hover:bg-slate-200 text-slate-800 transition">
                                    Find a game
                                </a>
                            @endif
                        </div>
                    @endforeach
                </div>

                <p class="text-[11px] text-slate-400">
                    @if ($missionPeriod === 'weekly')
                        Each weekly mission bonus can be claimed once per week. Weeks start on Monday (MYT).
                    @else
                        Each daily mission bonus can be claimed once per day (MYT). Points are saved to your Uniqare account.
                    @endif
                </p>
            </div>

        {{-- ======================= TAB 2: MINI-GAMES ======================= --}}
        @elseif ($tab === 'games')
            <div class="space-y-4">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Mini-games</h2>
                    <p class="text-xs text-slate-500">Earn points the first time you finish each game every day.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    @foreach ($games as $g)
                        @php
                            $doneToday = in_array($g['slug'], $gamesPlayedToday, true);
                            $tagClass = match ($g['tag_tone']) {
                                'sky' => 'bg-sky-100 text-sky-800',
                                'amber' => 'bg-amber-100 text-amber-800',
                                default => 'bg-teal-100 text-teal-800',
                            };
                        @endphp
                        <div class="rounded-3xl bg-white border border-slate-200 shadow-sm p-5 flex flex-col justify-between gap-4">
                            <div class="space-y-2.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $tagClass }}">
                                        {{ $g['tag'] }}
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $doneToday ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                        {{ $doneToday ? 'Claimed today' : '+' . $g['points'] . ' points' }}
                                    </span>
                                </div>
                                <h3 class="text-base font-bold text-slate-900">{{ $g['title'] }}</h3>
                                <p class="text-xs text-slate-500 leading-relaxed">{{ $g['description'] }}</p>
                            </div>

                            <button type="button" onclick="openGameModal('{{ $g['slug'] }}')"
                                class="w-full px-4 py-2.5 rounded-xl text-xs font-bold bg-teal-700 hover:bg-teal-800 text-white transition">
                                {{ $doneToday ? 'Play again (practice)' : 'Play game' }}
                            </button>
                        </div>
                    @endforeach
                </div>
            </div>

        {{-- ======================= TAB 3: GIFTS & AVATAR SHOP ======================= --}}
        @else
            <div class="space-y-5">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Gift shop</h2>
                    <p class="text-xs text-slate-500">Spend your points on avatar gear or demo gifts. No real vouchers are issued.</p>
                </div>

                {{-- Featured Dark Avatar Shop Banner (matching Figma) --}}
                <div class="rounded-3xl bg-gradient-to-br from-[#0e3438] to-slate-900 text-white p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm">
                    <div class="space-y-1.5">
                        <span class="text-[10px] font-bold uppercase tracking-widest text-lime-200">Featured</span>
                        <h3 class="text-xl font-extrabold">Avatar Shop</h3>
                        <p class="text-xs text-teal-100/85 max-w-md">
                            Spend points on blocky outfits, headwear, eyewear, and back items for your patient avatar.
                        </p>
                    </div>
                    <div class="flex items-center gap-4">
                        <x-avatar-character :layers="$layers" mode="full" class="hidden sm:block w-16 h-20" />
                        <a href="{{ route('avatar.shop') }}"
                            class="px-5 py-2.5 rounded-xl bg-lime-300 hover:bg-lime-200 text-slate-950 text-xs font-extrabold transition whitespace-nowrap">
                            Browse Avatar Items
                        </a>
                    </div>
                </div>

                {{-- Demo Gift Vouchers --}}
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    @foreach ($gifts as $gift)
                        @php
                            $cost = (int) $gift['points'];
                            $missing = max(0, $cost - $points);
                        @endphp
                        <div class="rounded-3xl bg-white border border-slate-200 shadow-sm p-5 flex flex-col justify-between gap-4">
                            <div class="space-y-1.5">
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">
                                    {{ $cost }} points
                                </span>
                                <h3 class="text-base font-bold text-slate-900">{{ $gift['title'] }}</h3>
                                <p class="text-xs text-slate-500">{{ $gift['description'] }}</p>
                            </div>

                            @if ($points >= $cost)
                                <button type="button"
                                    onclick='openGiftConfirmModal(@json($gift['slug']), @json($gift['title']), {{ $cost }}, {{ $points - $cost }})'
                                    class="w-full px-4 py-2.5 rounded-xl text-xs font-bold bg-teal-700 hover:bg-teal-800 text-white transition">
                                    Redeem gift
                                </button>
                            @else
                                <button type="button" disabled
                                    class="w-full px-4 py-2.5 rounded-xl text-xs font-semibold bg-slate-100 text-slate-400 cursor-not-allowed">
                                    Need {{ $missing }} more points
                                </button>
                            @endif
                        </div>
                    @endforeach
                </div>

                {{-- Redemption History --}}
                <div class="rounded-3xl bg-white border border-slate-200 shadow-sm p-6 space-y-3">
                    <h3 class="text-base font-bold text-slate-900">Redemption history</h3>
                    @if ($redemptions->isEmpty())
                        <p class="text-xs text-slate-500">No gifts redeemed yet. Your redeemed items will appear here.</p>
                    @else
                        <div class="divide-y divide-slate-100">
                            @foreach ($redemptions as $r)
                                <div class="py-3 flex flex-wrap items-center justify-between gap-2 text-xs">
                                    <div>
                                        <p class="font-bold text-slate-900">{{ $r->gift_title }}</p>
                                        <p class="text-[11px] text-slate-500">
                                            Code: <span class="font-mono font-semibold text-teal-700">{{ $r->demo_code }}</span>
                                            &bull; {{ $r->redeemed_at->format('d M Y, g:i A') }}
                                        </p>
                                    </div>
                                    <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 font-bold">
                                        -{{ $r->points_spent }} pts
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        @endif
    </div>

    {{-- ======================== MORNING CHECK-IN MODAL ======================== --}}
    <div id="uq-checkin-modal" class="hidden fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl space-y-4">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <h3 class="text-lg font-extrabold text-slate-900">Morning check-in</h3>
                    <p class="text-xs text-slate-500 mt-0.5">How's your energy right now? Choose one to earn today's check-in bonus.</p>
                </div>
                <button type="button" onclick="closeModal('uq-checkin-modal')" class="text-slate-400 hover:text-slate-700 text-xl leading-none">&times;</button>
            </div>

            <form method="POST" action="{{ route('rewards.checkin') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="mood" id="uq-checkin-mood" value="Energised">
                <div class="space-y-2">
                    @foreach (['Energised', 'Low-energy', 'Ready to reset'] as $idx => $mood)
                        <button type="button" data-mood-btn="{{ $mood }}" onclick="selectMood('{{ $mood }}')"
                            class="w-full text-left px-4 py-3 rounded-xl border text-sm font-semibold transition {{ $idx === 0 ? 'border-teal-600 bg-teal-50 text-teal-900' : 'border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100' }}">
                            {{ $mood }}
                        </button>
                    @endforeach
                </div>

                <button type="submit" class="w-full px-4 py-3 rounded-xl text-sm font-bold bg-teal-700 hover:bg-teal-800 text-white transition">
                    Complete check-in
                </button>
            </form>
        </div>
    </div>

    {{-- ======================== GIFT CONFIRM MODAL ======================== --}}
    <div id="uq-gift-confirm-modal" class="hidden fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl space-y-4">
            <div class="flex items-start justify-between gap-2">
                <h3 id="uq-gift-confirm-title" class="text-lg font-extrabold text-slate-900">Redeem gift?</h3>
                <button type="button" onclick="closeModal('uq-gift-confirm-modal')" class="text-slate-400 hover:text-slate-700 text-xl leading-none">&times;</button>
            </div>
            <p id="uq-gift-confirm-body" class="text-xs text-slate-600 leading-relaxed"></p>
            <form id="uq-gift-confirm-form" method="POST" action="" class="space-y-2">
                @csrf
                <button type="submit" class="w-full px-4 py-3 rounded-xl text-sm font-bold bg-teal-700 hover:bg-teal-800 text-white transition">
                    Confirm redemption
                </button>
                <button type="button" onclick="closeModal('uq-gift-confirm-modal')" class="w-full px-4 py-2.5 rounded-xl text-xs font-bold bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 transition">
                    Cancel
                </button>
            </form>
        </div>
    </div>

    {{-- ======================== DEMO GIFT REDEEMED MODAL ======================== --}}
    @if (session('gift_redeemed'))
        @php $gr = session('gift_redeemed'); @endphp
        <div id="uq-gift-done-modal" class="fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl space-y-4">
                <div class="flex items-start justify-between gap-2">
                    <h3 class="text-lg font-extrabold text-slate-900">Demo gift redeemed</h3>
                    <button type="button" onclick="closeModal('uq-gift-done-modal')" class="text-slate-400 hover:text-slate-700 text-xl leading-none">&times;</button>
                </div>
                <p class="text-xs text-slate-600 leading-relaxed">
                    You spent <strong>{{ $gr['spent'] }} points</strong> on <strong>{{ $gr['title'] }}</strong>.
                    It's in your redemption history (demo code: <span class="font-mono font-bold text-teal-700">{{ $gr['code'] }}</span>).
                    You have <strong>{{ $gr['remaining'] }} points</strong> remaining. No real voucher was issued.
                </p>
                <button type="button" onclick="closeModal('uq-gift-done-modal')" class="w-full px-4 py-3 rounded-xl text-sm font-bold bg-teal-700 hover:bg-teal-800 text-white transition">
                    Done
                </button>
            </div>
        </div>
    @endif

    {{-- ======================== MINI-GAME MODAL ======================== --}}
    <div id="uq-game-modal" class="hidden fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl space-y-4">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <h3 id="uq-game-title" class="text-lg font-extrabold text-slate-900">Mini-game</h3>
                    <p id="uq-game-sub" class="text-xs text-slate-500 mt-0.5"></p>
                </div>
                <button type="button" onclick="closeModal('uq-game-modal')" class="text-slate-400 hover:text-slate-700 text-xl leading-none">&times;</button>
            </div>
            <div id="uq-game-stage" class="space-y-4"></div>
        </div>
    </div>

    <script>
        const uqCsrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
        const uqQuizQuestions = @json($quizQuestions);
        const uqGiftRedeemUrlBase = @json(url('/rewards/gifts'));
        const uqGameCompleteUrlBase = @json(url('/rewards/games'));

        function openModal(id) { document.getElementById(id)?.classList.remove('hidden'); }
        function closeModal(id) { document.getElementById(id)?.classList.add('hidden'); }

        function openCheckinModal() { openModal('uq-checkin-modal'); }
        function selectMood(mood) {
            document.getElementById('uq-checkin-mood').value = mood;
            document.querySelectorAll('[data-mood-btn]').forEach(btn => {
                const active = btn.dataset.moodBtn === mood;
                btn.className = active
                    ? 'w-full text-left px-4 py-3 rounded-xl border text-sm font-semibold transition border-teal-600 bg-teal-50 text-teal-900'
                    : 'w-full text-left px-4 py-3 rounded-xl border text-sm font-semibold transition border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100';
            });
        }

        function openGiftConfirmModal(slug, title, cost, afterBalance) {
            document.getElementById('uq-gift-confirm-title').textContent = `Redeem ${title}?`;
            document.getElementById('uq-gift-confirm-body').textContent =
                `Spend ${cost} points. You'll have ${afterBalance} points left. This is a demo redemption.`;
            document.getElementById('uq-gift-confirm-form').action = `${uqGiftRedeemUrlBase}/${encodeURIComponent(slug)}/redeem`;
            openModal('uq-gift-confirm-modal');
        }

        async function uqFinishGame(slug) {
            const stage = document.getElementById('uq-game-stage');
            stage.innerHTML = `<div class="py-6 text-center text-xs text-slate-500">Recording your result...</div>`;

            try {
                const res = await fetch(`${uqGameCompleteUrlBase}/${encodeURIComponent(slug)}/complete`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': uqCsrf,
                    },
                    body: JSON.stringify({}),
                });
                const data = await res.json();
                const balEl = document.getElementById('uq-rewards-balance');
                if (balEl && typeof data.balance === 'number') {
                    balEl.textContent = data.balance.toLocaleString();
                }

                stage.innerHTML = `
                    <div class="rounded-2xl bg-emerald-50 border border-emerald-200 p-5 text-center space-y-2">
                        <p class="text-base font-extrabold text-emerald-900">${data.awarded ? 'Points Earned!' : 'Nice Practice!'}</p>
                        <p class="text-xs text-emerald-800">${data.message}</p>
                    </div>
                    <button type="button" onclick="window.location.reload()"
                        class="w-full px-4 py-3 rounded-xl text-sm font-bold bg-teal-700 hover:bg-teal-800 text-white transition">
                        Done
                    </button>
                `;
            } catch (e) {
                stage.innerHTML = `<p class="text-xs text-rose-600 text-center">Could not save game completion. Please try again.</p>`;
            }
        }

        function openGameModal(slug) {
            openModal('uq-game-modal');
            if (slug === 'garden-match') startGardenMatch();
            else if (slug === 'trail-sequence') startTrailSequence();
            else if (slug === 'wellness-quiz') startWellnessQuiz();
        }

        // ---- Game 1: Garden Match (3 pairs, 6 cards) ----
        function startGardenMatch() {
            document.getElementById('uq-game-title').textContent = 'Garden Match';
            document.getElementById('uq-game-sub').textContent = 'Choose two tiles to find a pair.';
            const stage = document.getElementById('uq-game-stage');

            const symbols = ['🌿', '🌿', '🌼', '🌼', '💧', '💧'].sort(() => Math.random() - 0.5);
            let flipped = [];
            let matched = 0;
            let locked = false;

            stage.innerHTML = `<div id="gm-grid" class="grid grid-cols-3 gap-3"></div>`;
            const grid = document.getElementById('gm-grid');

            symbols.forEach((sym, idx) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'h-20 rounded-2xl border border-slate-200 bg-slate-50 hover:bg-teal-50 text-2xl font-extrabold text-slate-400 transition';
                btn.textContent = '?';
                btn.onclick = () => {
                    if (locked || btn.dataset.done || flipped.some(f => f.idx === idx)) return;
                    btn.textContent = sym;
                    btn.className = 'h-20 rounded-2xl border border-teal-400 bg-teal-50 text-2xl transition';
                    flipped.push({ idx, sym, btn });

                    if (flipped.length === 2) {
                        locked = true;
                        const [a, b] = flipped;
                        if (a.sym === b.sym) {
                            a.btn.dataset.done = '1';
                            b.btn.dataset.done = '1';
                            a.btn.className = 'h-20 rounded-2xl border border-emerald-300 bg-emerald-50 text-2xl';
                            b.btn.className = 'h-20 rounded-2xl border border-emerald-300 bg-emerald-50 text-2xl';
                            matched += 1;
                            flipped = [];
                            locked = false;
                            if (matched === 3) setTimeout(() => uqFinishGame('garden-match'), 400);
                        } else {
                            setTimeout(() => {
                                a.btn.textContent = '?';
                                b.btn.textContent = '?';
                                a.btn.className = 'h-20 rounded-2xl border border-slate-200 bg-slate-50 hover:bg-teal-50 text-2xl font-extrabold text-slate-400 transition';
                                b.btn.className = 'h-20 rounded-2xl border border-slate-200 bg-slate-50 hover:bg-teal-50 text-2xl font-extrabold text-slate-400 transition';
                                flipped = [];
                                locked = false;
                            }, 650);
                        }
                    }
                };
                grid.appendChild(btn);
            });
        }

        // ---- Game 2: Trail Sequence (remember 3 markers in order) ----
        function startTrailSequence() {
            document.getElementById('uq-game-title').textContent = 'Trail Sequence';
            document.getElementById('uq-game-sub').textContent = 'Remember these three markers in order.';
            const stage = document.getElementById('uq-game-stage');

            const pool = [1, 2, 3, 4].sort(() => Math.random() - 0.5);
            const target = pool.slice(0, 3);
            let input = [];
            let tsLocked = false;

            stage.innerHTML = `
                <div class="flex justify-center gap-3 py-3">
                    ${target.map(n => `<span class="w-12 h-12 rounded-2xl bg-sky-100 border border-sky-300 text-sky-900 font-extrabold text-lg flex items-center justify-center">${n}</span>`).join('')}
                </div>
                <button type="button" id="ts-ready-btn" class="w-full px-4 py-3 rounded-xl text-sm font-bold bg-teal-700 hover:bg-teal-800 text-white transition">
                    I'm Ready
                </button>
            `;

            document.getElementById('ts-ready-btn').onclick = () => {
                document.getElementById('uq-game-sub').textContent = 'Tap the markers in the exact order shown.';
                stage.innerHTML = `
                    <div id="ts-feedback" class="text-center text-xs font-semibold text-slate-500 min-h-[1rem]"></div>
                    <div class="grid grid-cols-4 gap-3 py-2">
                        ${[1, 2, 3, 4].map(n => `<button type="button" data-num="${n}" class="h-14 rounded-2xl border border-slate-200 bg-slate-50 hover:bg-sky-50 text-lg font-extrabold text-slate-800 transition">${n}</button>`).join('')}
                    </div>
                `;
                stage.querySelectorAll('[data-num]').forEach(btn => {
                    btn.onclick = () => {
                        if (tsLocked || btn.disabled) return;
                        const num = Number(btn.dataset.num);
                        input.push(num);
                        const idx = input.length - 1;
                        if (target[idx] !== num) {
                            tsLocked = true;
                            document.getElementById('ts-feedback').textContent = 'Not quite—try the sequence again!';
                            setTimeout(startTrailSequence, 850);
                            return;
                        }
                        btn.className = 'h-14 rounded-2xl border border-emerald-400 bg-emerald-50 text-lg font-extrabold text-emerald-800';
                        btn.disabled = true;
                        document.getElementById('ts-feedback').textContent = `${input.length} / 3 matched`;
                        if (input.length === 3) {
                            tsLocked = true;
                            setTimeout(() => uqFinishGame('trail-sequence'), 350);
                        }
                    };
                });
            };
        }

        // ---- Game 3: Wellness Quiz (3 quick questions) ----
        function startWellnessQuiz() {
            document.getElementById('uq-game-title').textContent = 'Wellness Quiz';
            let current = 0;

            function renderQuestion() {
                const q = uqQuizQuestions[current];
                document.getElementById('uq-game-sub').textContent = `Question ${current + 1} of ${uqQuizQuestions.length}`;
                const stage = document.getElementById('uq-game-stage');
                stage.dataset.advancing = '0';
                stage.innerHTML = `
                    <p class="text-sm font-bold text-slate-900 leading-relaxed">${q.question}</p>
                    <div class="space-y-2">
                        ${q.options.map((opt, idx) => `
                            <button type="button" data-opt="${idx}"
                                class="w-full text-left px-4 py-3 rounded-xl border border-slate-200 bg-slate-50 hover:bg-teal-50 hover:border-teal-300 text-xs font-semibold text-slate-800 transition">
                                ${opt}
                            </button>
                        `).join('')}
                    </div>
                `;
                stage.querySelectorAll('[data-opt]').forEach(btn => {
                    btn.onclick = () => {
                        if (stage.dataset.advancing === '1') return;
                        const chosen = Number(btn.dataset.opt);
                        if (chosen === Number(q.answer_index)) {
                            stage.dataset.advancing = '1';
                            btn.className = 'w-full text-left px-4 py-3 rounded-xl border border-emerald-400 bg-emerald-50 text-xs font-bold text-emerald-900';
                            current += 1;
                            if (current >= uqQuizQuestions.length) {
                                setTimeout(() => uqFinishGame('wellness-quiz'), 350);
                            } else {
                                setTimeout(renderQuestion, 400);
                            }
                        } else {
                            btn.className = 'w-full text-left px-4 py-3 rounded-xl border border-rose-300 bg-rose-50 text-xs font-semibold text-rose-800';
                        }
                    };
                });
            }

            renderQuestion();
        }
    </script>
@endsection
