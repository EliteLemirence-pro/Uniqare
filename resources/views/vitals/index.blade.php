@extends('layouts.app')

@section('title', 'Vitals & BMI')

@section('content')
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-teal-700">Personal Health Tracker</p>
            <h1 class="text-2xl font-bold text-slate-900 mt-0.5">Daily Vitals &amp; BMI</h1>
            <p class="text-sm text-slate-500 mt-1">Track your blood pressure, weight, and BMI using Malaysian Ministry of Health (MOH) cutoffs.</p>
        </div>
        <a href="{{ route('vitals.create') }}"
            class="inline-flex items-center justify-center px-5 py-2.5 rounded-2xl text-sm font-semibold bg-teal-700 hover:bg-teal-800 text-white shadow-sm transition">
            + Log Today’s Vitals
        </a>
    </div>

    <!-- Manual Daily Reward Claim Card -->
    <div class="rounded-3xl border {{ $claimedToday ? 'border-emerald-200 bg-emerald-50/60' : ($loggedToday ? 'border-amber-300 bg-amber-50' : 'border-slate-200 bg-white') }} p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <p class="text-xs font-bold uppercase tracking-wide {{ $claimedToday ? 'text-emerald-700' : ($loggedToday ? 'text-amber-800' : 'text-slate-500') }}">
                Daily Check-In Reward
            </p>
            @if ($claimedToday)
                <p class="text-sm font-semibold text-emerald-900 mt-0.5">
                    Claimed! You earned +{{ \App\Models\DailyVital::DAILY_REWARD_POINTS }} wellness points today.
                </p>
            @elseif ($loggedToday)
                <p class="text-sm font-semibold text-amber-900 mt-0.5">
                    You logged vitals today! Click the button to manually claim your +{{ \App\Models\DailyVital::DAILY_REWARD_POINTS }} pts.
                </p>
            @else
                <p class="text-sm text-slate-600 mt-0.5">
                    Log at least one reading today to unlock your manual +{{ \App\Models\DailyVital::DAILY_REWARD_POINTS }} pts reward claim.
                </p>
            @endif
        </div>

        <div class="shrink-0">
            @if ($claimedToday)
                <span class="inline-flex items-center px-4 py-2 rounded-xl text-xs font-bold bg-emerald-600 text-white">
                    ✓ Claimed Today
                </span>
            @elseif ($loggedToday)
                <form method="POST" action="{{ route('vitals.claim') }}">
                    @csrf
                    <button type="submit"
                        class="px-5 py-2.5 rounded-xl text-xs font-bold bg-amber-500 hover:bg-amber-600 text-white shadow-sm transition">
                        Claim +{{ \App\Models\DailyVital::DAILY_REWARD_POINTS }} pts
                    </button>
                </form>
            @else
                <button type="button" disabled
                    class="px-4 py-2 rounded-xl text-xs font-semibold bg-slate-100 text-slate-400 cursor-not-allowed">
                    Log Vitals to Unlock
                </button>
            @endif
        </div>
    </div>

    <!-- Live Malaysian BMI Calculator -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-5 sm:p-6 space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h2 class="text-base font-bold text-slate-900">Malaysian BMI Calculator</h2>
                <p class="text-xs text-slate-500">MOH CPG Obesity (2023): Normal 18.5–22.9 • Pre-obese 23.0–27.4 • Obese ≥ 27.5</p>
            </div>
            <span id="calc-bmi-badge" class="inline-flex items-center self-start sm:self-auto px-3 py-1 rounded-full text-xs font-semibold border bg-slate-100 text-slate-600 border-slate-200">
                Enter values
            </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Height (cm)</label>
                <input type="number" id="calc-height" step="0.1" min="50" max="250"
                    value="{{ $latest?->height_cm ?? '' }}" placeholder="e.g. 170"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-600">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Weight (kg)</label>
                <input type="number" id="calc-weight" step="0.1" min="15" max="350"
                    value="{{ $latest?->weight_kg ?? '' }}" placeholder="e.g. 68.5"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-600">
            </div>
            <div class="bg-slate-50 rounded-2xl border border-slate-200 px-4 py-2.5 flex items-center justify-between">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Calculated BMI</p>
                    <p id="calc-bmi-value" class="text-2xl font-extrabold text-slate-900 leading-tight">—</p>
                </div>
                <a id="calc-save-link" href="{{ route('vitals.create') }}"
                    class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-teal-700 hover:bg-teal-800 text-white transition">
                    Save to Log →
                </a>
            </div>
        </div>

        <!-- Proportional Malaysian BMI Gauge (15 to 40) -->
        <div class="space-y-1.5">
            <div class="relative pt-3">
                <div id="calc-marker" class="hidden absolute top-0 -translate-x-1/2 transition-all duration-200" style="left: 0%;">
                    <div class="w-0 h-0 border-l-[6px] border-r-[6px] border-t-[8px] border-l-transparent border-r-transparent border-t-slate-900"></div>
                </div>
                <div class="flex h-3 w-full rounded-full overflow-hidden">
                    <div class="bg-sky-400" style="width: 14%;" title="Underweight < 18.5"></div>
                    <div class="bg-emerald-500" style="width: 18%;" title="Normal 18.5–22.9"></div>
                    <div class="bg-amber-400" style="width: 18%;" title="Pre-obese 23.0–27.4"></div>
                    <div class="bg-orange-500" style="width: 20%;" title="Obese Class I 27.5–32.4"></div>
                    <div class="bg-rose-500" style="width: 20%;" title="Obese Class II 32.5–37.4"></div>
                    <div class="bg-rose-800" style="width: 10%;" title="Obese Class III ≥ 37.5"></div>
                </div>
            </div>
            <div class="flex justify-between text-[10px] font-semibold text-slate-400">
                <span>15</span>
                <span>18.5</span>
                <span>23.0</span>
                <span>27.5</span>
                <span>32.5</span>
                <span>37.5+</span>
            </div>
            <p id="calc-healthy-range" class="text-xs text-slate-600 pt-1">
                Enter your height and weight to see your Malaysian healthy weight range (BMI 18.5–22.9).
            </p>
        </div>
    </div>

    <!-- Shared KPIs, Charts & Reading History -->
    @include('vitals._charts_and_history')
@endsection

@push('scripts')
<script>
    (function () {
        const hInput = document.getElementById('calc-height');
        const wInput = document.getElementById('calc-weight');
        const valEl = document.getElementById('calc-bmi-value');
        const badgeEl = document.getElementById('calc-bmi-badge');
        const markerEl = document.getElementById('calc-marker');
        const rangeEl = document.getElementById('calc-healthy-range');
        const saveLink = document.getElementById('calc-save-link');
        const baseCreateUrl = "{{ route('vitals.create') }}";

        function classifyMalaysiaBmi(bmi) {
            if (bmi < 18.5) return { label: 'Underweight', cls: 'bg-sky-50 text-sky-700 border-sky-200' };
            if (bmi <= 22.9) return { label: 'Normal (Optimal)', cls: 'bg-emerald-50 text-emerald-700 border-emerald-200' };
            if (bmi <= 27.4) return { label: 'Pre-obese (Overweight)', cls: 'bg-amber-50 text-amber-800 border-amber-200' };
            if (bmi <= 32.4) return { label: 'Obese Class I', cls: 'bg-orange-50 text-orange-800 border-orange-200' };
            if (bmi <= 37.4) return { label: 'Obese Class II', cls: 'bg-rose-50 text-rose-700 border-rose-200' };
            return { label: 'Obese Class III', cls: 'bg-rose-100 text-rose-900 border-rose-300' };
        }

        function updateCalc() {
            const h = parseFloat(hInput.value);
            const w = parseFloat(wInput.value);

            const params = new URLSearchParams();
            if (!isNaN(h) && h > 0) params.set('height_cm', h.toFixed(1));
            if (!isNaN(w) && w > 0) params.set('weight_kg', w.toFixed(1));
            saveLink.href = params.toString() ? `${baseCreateUrl}?${params.toString()}` : baseCreateUrl;

            if (isNaN(h) || h < 50 || isNaN(w) || w < 15) {
                valEl.textContent = '—';
                badgeEl.textContent = 'Enter values';
                badgeEl.className = 'inline-flex items-center self-start sm:self-auto px-3 py-1 rounded-full text-xs font-semibold border bg-slate-100 text-slate-600 border-slate-200';
                markerEl.classList.add('hidden');
                rangeEl.textContent = 'Enter your height and weight to see your Malaysian healthy weight range (BMI 18.5–22.9).';
                return;
            }

            const hm = h / 100;
            const bmi = w / (hm * hm);
            const bmiFixed = Math.round(bmi * 10) / 10;
            const info = classifyMalaysiaBmi(bmiFixed);

            valEl.textContent = bmiFixed.toFixed(1);
            badgeEl.textContent = info.label;
            badgeEl.className = 'inline-flex items-center self-start sm:self-auto px-3 py-1 rounded-full text-xs font-semibold border ' + info.cls;

            const pct = Math.min(100, Math.max(0, ((bmiFixed - 15) / 25) * 100));
            markerEl.style.left = pct + '%';
            markerEl.classList.remove('hidden');

            const minW = (18.5 * hm * hm).toFixed(1);
            const maxW = (22.9 * hm * hm).toFixed(1);
            rangeEl.textContent = `Malaysian healthy weight range for ${h.toFixed(1)} cm: ${minW} kg – ${maxW} kg (BMI 18.5–22.9).`;
        }

        hInput.addEventListener('input', updateCalc);
        wInput.addEventListener('input', updateCalc);
        document.addEventListener('DOMContentLoaded', updateCalc);
        updateCalc();
    })();
</script>
@endpush