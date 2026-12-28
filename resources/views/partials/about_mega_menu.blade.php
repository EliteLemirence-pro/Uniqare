<div id="about-mega-wrap" class="relative shrink-0">
    <button type="button"
        id="about-mega-btn"
        aria-expanded="false"
        aria-controls="about-mega-panel"
        aria-haspopup="true"
        class="px-1.5 py-1.5 rounded-xl text-[12.5px] font-semibold whitespace-nowrap transition inline-flex items-center gap-1 {{ request()->routeIs('about') ? ($activeDesktop ?? 'bg-teal-50 text-teal-800') : ($inactiveDesktop ?? 'text-slate-600 hover:text-slate-900 hover:bg-slate-100') }}">
        <span>About</span>
        <svg id="about-mega-chevron" class="w-3.5 h-3.5 transition-transform duration-150 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
        </svg>
    </button>

    <div id="about-mega-panel"
        role="region"
        aria-label="About Uniqare menu"
        class="hidden absolute left-1/2 -translate-x-1/2 top-full mt-2 w-[480px] xl:w-[560px] max-w-[calc(100vw-2rem)] bg-white rounded-2xl border border-slate-200 shadow-2xl overflow-hidden z-50">
        <div class="grid grid-cols-1 sm:grid-cols-2 divide-y sm:divide-y-0 sm:divide-x divide-slate-100">
            <!-- Column 1: Organization -->
            <div class="p-3 space-y-1">
                <p class="px-2.5 pt-1 pb-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-400">Organization</p>

                <a href="{{ route('about') }}#about-company" data-about-mega-close
                    class="flex items-start gap-2.5 p-2.5 rounded-xl hover:bg-teal-50 transition group">
                    <span class="w-8 h-8 rounded-lg bg-teal-50 text-teal-700 border border-teal-100 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                    </span>
                    <span class="min-w-0">
                        <span class="block text-xs font-bold text-slate-900 group-hover:text-teal-800">About the Company</span>
                        <span class="block text-[11px] text-slate-500 leading-snug">Who we are &amp; what we provide</span>
                    </span>
                </a>

                <a href="{{ route('about') }}#organizational-chart" data-about-mega-close
                    class="flex items-start gap-2.5 p-2.5 rounded-xl bg-teal-50/50 hover:bg-teal-50 border border-teal-100 transition group">
                    <span class="w-8 h-8 rounded-lg bg-teal-700 text-white flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v4m0 0H6a2 2 0 00-2 2v3m8-5h6a2 2 0 012 2v3M9 3h6v4H9V3zM2 15h6v4H2v-4zm14 0h6v4h-6v-4zm-7 0h6v4H9v-4zm3-8v8"/>
                        </svg>
                    </span>
                    <span class="min-w-0">
                        <span class="block text-xs font-bold text-teal-900 group-hover:text-teal-800">Organizational Chart</span>
                        <span class="block text-[11px] text-teal-700 leading-snug">Team structure &amp; specialist network</span>
                    </span>
                </a>

                <a href="{{ route('about') }}#mission-vision" data-about-mega-close
                    class="flex items-start gap-2.5 p-2.5 rounded-xl hover:bg-slate-50 transition group">
                    <span class="w-8 h-8 rounded-lg bg-sky-50 text-sky-700 border border-sky-200 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3a9 9 0 100 18 9 9 0 000-18zm0 4a5 5 0 100 10 5 5 0 000-10zm0 3a2 2 0 100 4 2 2 0 000-4z"/>
                        </svg>
                    </span>
                    <span class="min-w-0">
                        <span class="block text-xs font-bold text-slate-900 group-hover:text-teal-800">Mission &amp; Vision</span>
                        <span class="block text-[11px] text-slate-500 leading-snug">Our purpose and care goals</span>
                    </span>
                </a>

                <a href="{{ route('about') }}#leadership" data-about-mega-close
                    class="flex items-start gap-2.5 p-2.5 rounded-xl hover:bg-slate-50 transition group">
                    <span class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-200 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m9-4a4 4 0 11-8 0 4 4 0 018 0zm6 3a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                    </span>
                    <span class="min-w-0">
                        <span class="block text-xs font-bold text-slate-900 group-hover:text-teal-800">Leadership</span>
                        <span class="block text-[11px] text-slate-500 leading-snug">Clinic leads &amp; partner doctors</span>
                    </span>
                </a>
            </div>

            <!-- Column 2: More About Us -->
            <div class="p-3 space-y-1">
                <p class="px-2.5 pt-1 pb-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-400">More About Us</p>

                <a href="{{ route('about') }}#our-story" data-about-mega-close
                    class="flex items-start gap-2.5 p-2.5 rounded-xl hover:bg-slate-50 transition group">
                    <span class="w-8 h-8 rounded-lg bg-amber-50 text-amber-700 border border-amber-200 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </span>
                    <span class="min-w-0">
                        <span class="block text-xs font-bold text-slate-900 group-hover:text-teal-800">Our Story</span>
                        <span class="block text-[11px] text-slate-500 leading-snug">Milestones &amp; Shah Alam roots</span>
                    </span>
                </a>

                <a href="{{ route('about') }}#quality-standards" data-about-mega-close
                    class="flex items-start gap-2.5 p-2.5 rounded-xl hover:bg-slate-50 transition group">
                    <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                    </span>
                    <span class="min-w-0">
                        <span class="block text-xs font-bold text-slate-900 group-hover:text-teal-800">Quality &amp; Standards</span>
                        <span class="block text-[11px] text-slate-500 leading-snug">MOH CPG alignment &amp; safety checks</span>
                    </span>
                </a>

                <a href="{{ route('about') }}#careers" data-about-mega-close
                    class="flex items-start gap-2.5 p-2.5 rounded-xl hover:bg-slate-50 transition group">
                    <span class="w-8 h-8 rounded-lg bg-purple-50 text-purple-700 border border-purple-200 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                        </svg>
                    </span>
                    <span class="min-w-0">
                        <span class="block text-xs font-bold text-slate-900 group-hover:text-teal-800">Careers</span>
                        <span class="block text-[11px] text-slate-500 leading-snug">Join our care &amp; digital health team</span>
                    </span>
                </a>

                <a href="{{ route('about') }}#contact" data-about-mega-close
                    class="flex items-start gap-2.5 p-2.5 rounded-xl hover:bg-slate-50 transition group">
                    <span class="w-8 h-8 rounded-lg bg-rose-50 text-rose-700 border border-rose-200 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                        </svg>
                    </span>
                    <span class="min-w-0">
                        <span class="block text-xs font-bold text-slate-900 group-hover:text-teal-800">Contact</span>
                        <span class="block text-[11px] text-slate-500 leading-snug">Location, hours &amp; support</span>
                    </span>
                </a>
            </div>
        </div>

        <!-- Bottom Bar -->
        <div class="px-4 py-2.5 bg-slate-50 border-t border-slate-100 flex items-center justify-between gap-3">
            <span class="text-[11px] text-slate-500">Jump straight to the team structure.</span>
            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('about') }}#organizational-chart" data-about-mega-close
                    class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-teal-700 hover:bg-teal-800 text-white transition">
                    View OC
                </a>
                <a href="{{ route('about') }}" data-about-mega-close
                    class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-white border border-slate-200 text-slate-700 hover:bg-slate-100 transition">
                    Full About Page &rarr;
                </a>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        if (window.__uqAboutMegaBound) return;
        window.__uqAboutMegaBound = true;

        function getEls() {
            return {
                wrap: document.getElementById('about-mega-wrap'),
                btn: document.getElementById('about-mega-btn'),
                panel: document.getElementById('about-mega-panel'),
                chevron: document.getElementById('about-mega-chevron'),
            };
        }

        function setOpen(open) {
            const { btn, panel, chevron } = getEls();
            if (!btn || !panel) return;
            panel.classList.toggle('hidden', !open);
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (chevron) chevron.classList.toggle('rotate-180', open);
        }

        document.addEventListener('click', function (e) {
            const { wrap, btn, panel } = getEls();
            if (!wrap || !btn || !panel) return;

            if (btn.contains(e.target)) {
                e.preventDefault();
                e.stopPropagation();
                if (typeof window.__uqCloseNotif === 'function') window.__uqCloseNotif();
                setOpen(panel.classList.contains('hidden'));
                return;
            }

            const link = e.target.closest('a[data-about-mega-close]');
            if (link && wrap.contains(link)) {
                setOpen(false);
                if (link.hash) {
                    const dest = new URL(link.href, window.location.origin);
                    if (dest.pathname === window.location.pathname) {
                        const target = document.getElementById(link.hash.slice(1));
                        if (target) {
                            e.preventDefault();
                            target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                            history.replaceState(null, '', link.hash);
                        }
                    }
                }
                return;
            }

            if (!wrap.contains(e.target)) {
                setOpen(false);
            }
        }, true);

        document.addEventListener('keydown', function (e) {
            if (e.key !== 'Escape') return;
            const { btn, panel } = getEls();
            if (panel && !panel.classList.contains('hidden')) {
                setOpen(false);
                if (btn) btn.focus();
            }
        });

        document.addEventListener('turbo:before-cache', function () {
            setOpen(false);
        });
    })();
</script>