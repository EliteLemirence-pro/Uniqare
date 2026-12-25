@php
    $accentTab = $isAdmin
        ? 'bg-slate-900 text-white border-slate-900'
        : 'bg-teal-700 text-white border-teal-700';
    $inactiveTab = 'bg-white text-slate-600 border-slate-200 hover:border-slate-400';
    $rangeUrl = function ($r) use ($isAdmin, $patient) {
        return $isAdmin
            ? route('vitals.patient', ['patient' => $patient->id, 'range' => $r])
            : route('vitals.index', ['range' => $r]);
    };
@endphp

<!-- KPI Strip -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
        <p class="text-xs font-semibold text-slate-500">Latest Blood Pressure</p>
        <p class="text-2xl font-bold text-slate-900 mt-1">
            @if ($latest && $latest->systolic_bp !== null)
                {{ $latest->systolic_bp }}/{{ $latest->diastolic_bp }}
                <span class="text-xs font-medium text-slate-500">mmHg</span>
            @else
                <span class="text-slate-400">—</span>
            @endif
        </p>
        <span class="inline-flex items-center mt-2 px-2 py-0.5 rounded-full text-[11px] font-semibold border {{ $bpStatus['badge_class'] }}">
            {{ $bpStatus['label'] }}
        </span>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
        <p class="text-xs font-semibold text-slate-500">Latest BMI (MY CPG)</p>
        <p class="text-2xl font-bold text-slate-900 mt-1">
            @if ($latest && $latest->bmi_value !== null)
                {{ number_format($latest->bmi_value, 1) }}
                <span class="text-xs font-medium text-slate-500">kg/m²</span>
            @else
                <span class="text-slate-400">—</span>
            @endif
        </p>
        <span class="inline-flex items-center mt-2 px-2 py-0.5 rounded-full text-[11px] font-semibold border {{ $bmiStatus['badge_class'] }}">
            {{ $bmiStatus['label'] }}
        </span>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
        <p class="text-xs font-semibold text-slate-500">Latest Weight</p>
        <p class="text-2xl font-bold text-slate-900 mt-1">
            @if ($latest && $latest->weight_kg !== null)
                {{ number_format($latest->weight_kg, 1) }}
                <span class="text-xs font-medium text-slate-500">kg</span>
            @else
                <span class="text-slate-400">—</span>
            @endif
        </p>
        @if ($weightDelta !== null)
            <p class="text-xs font-semibold mt-2 {{ $weightDelta < 0 ? 'text-emerald-600' : ($weightDelta > 0 ? 'text-amber-600' : 'text-slate-500') }}">
                {{ $weightDelta > 0 ? '+' : '' }}{{ number_format($weightDelta, 1) }} kg vs prev log
            </p>
        @else
            <p class="text-xs text-slate-400 mt-2">
                @if ($healthyRange)
                    Healthy: {{ $healthyRange['min'] }}–{{ $healthyRange['max'] }} kg
                @else
                    Add height for range
                @endif
            </p>
        @endif
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
        <p class="text-xs font-semibold text-slate-500">Total Readings Logged</p>
        <p class="text-2xl font-bold text-slate-900 mt-1">{{ $totalLogs }}</p>
        <p class="text-xs text-slate-500 mt-2 truncate">
            @if ($latest)
                Last: {{ $latest->recorded_at->format('d M Y') }}
            @else
                No readings yet
            @endif
        </p>
    </div>
</div>

<!-- Chart Range Controls -->
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <div>
        <h2 class="text-base font-bold text-slate-900">Health Trends</h2>
        <p class="text-xs text-slate-500">Dashed lines mark Malaysian CPG thresholds (BP 140/90 mmHg; BMI 23.0 &amp; 27.5).</p>
    </div>
    <div class="inline-flex flex-wrap gap-1.5">
        @foreach (['7' => '7D', '14' => '14D', '30' => '30D', 'all' => 'All'] as $key => $label)
            <a href="{{ $rangeUrl($key) }}"
                class="px-3 py-1.5 rounded-full text-xs font-semibold border transition {{ $range === $key ? $accentTab : $inactiveTab }}">
                {{ $label }}
            </a>
        @endforeach
    </div>
</div>

<!-- Charts Grid -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
    <!-- Blood Pressure Dual-Line Chart -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-5 space-y-3">
        <div class="flex items-center justify-between gap-2">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Blood Pressure Trend</h3>
                <p class="text-xs text-slate-500">Systolic &amp; Diastolic (mmHg)</p>
            </div>
            <span class="text-[11px] font-semibold text-rose-700 bg-rose-50 px-2.5 py-1 rounded-full">HPT ≥ 140/90</span>
        </div>

        @if ($chartData['hasBpData'])
            <div class="relative h-64 w-full">
                <canvas id="bpChart"></canvas>
            </div>
        @else
            <div class="h-64 rounded-2xl border border-dashed border-slate-200 bg-slate-50 flex items-center justify-center text-sm text-slate-400">
                No blood pressure readings in this date range.
            </div>
        @endif
    </div>

    <!-- Weight & BMI Chart with Mode Toggle -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-5 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Weight &amp; BMI Trend</h3>
                <p class="text-xs text-slate-500" id="body-chart-subtitle">Weight progression (kg)</p>
            </div>
            <div class="inline-flex bg-slate-100 p-0.5 rounded-full text-[11px] font-semibold">
                <button type="button" id="btn-mode-weight" onclick="setBodyChartMode('weight')"
                    class="px-2.5 py-1 rounded-full bg-white text-slate-900 shadow-sm transition">
                    Weight
                </button>
                <button type="button" id="btn-mode-bmi" onclick="setBodyChartMode('bmi')"
                    class="px-2.5 py-1 rounded-full text-slate-500 hover:text-slate-900 transition">
                    BMI
                </button>
            </div>
        </div>

        @if ($chartData['hasBodyData'])
            <div class="relative h-64 w-full">
                <canvas id="bodyChart"></canvas>
            </div>
        @else
            <div class="h-64 rounded-2xl border border-dashed border-slate-200 bg-slate-50 flex items-center justify-center text-sm text-slate-400">
                No weight or BMI readings in this date range.
            </div>
        @endif
    </div>
</div>

<!-- Reading History Table -->
<div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
        <div>
            <h2 class="text-base font-bold text-slate-900">Reading History</h2>
            <p class="text-xs text-slate-500">All recorded blood pressure, body metrics, and symptoms.</p>
        </div>
        <a href="{{ route('vitals.create', $isAdmin ? ['user_id' => $patient->id] : []) }}"
            class="px-3.5 py-2 rounded-xl text-xs font-semibold text-white transition {{ $isAdmin ? 'bg-slate-900 hover:bg-slate-800' : 'bg-teal-700 hover:bg-teal-800' }}">
            + Log Vitals
        </a>
    </div>

    @if ($vitals->isEmpty())
        <div class="p-10 text-center text-sm text-slate-500">
            No vital readings logged yet. Click <strong>+ Log Vitals</strong> to record the first entry.
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Date &amp; Time</th>
                        <th class="px-4 py-3">Blood Pressure</th>
                        <th class="px-4 py-3">Height / Weight</th>
                        <th class="px-4 py-3">BMI (MY CPG)</th>
                        <th class="px-4 py-3">Symptoms / Notes</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @foreach ($vitals as $row)
                        @php
                            $rowBp = \App\Models\DailyVital::classifyBp($row->systolic_bp, $row->diastolic_bp);
                            $rowBmi = \App\Models\DailyVital::classifyBmi($row->bmi_value);
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <p class="font-semibold text-slate-800">{{ $row->recorded_at->format('d M Y') }}</p>
                                <p class="text-xs text-slate-500">{{ $row->recorded_at->format('h:i A') }}</p>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                @if ($row->systolic_bp !== null)
                                    <p class="font-semibold text-slate-900">{{ $row->systolic_bp }}/{{ $row->diastolic_bp }} mmHg</p>
                                    <span class="inline-flex items-center px-2 py-0.5 mt-0.5 rounded-full text-[10px] font-semibold border {{ $rowBp['badge_class'] }}">
                                        {{ $rowBp['label'] }}
                                    </span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap text-xs text-slate-700">
                                <p>Weight: <strong>{{ $row->weight_kg !== null ? number_format($row->weight_kg, 1) . ' kg' : '—' }}</strong></p>
                                <p class="text-slate-500">Height: {{ $row->height_cm !== null ? number_format($row->height_cm, 1) . ' cm' : '—' }}</p>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                @if ($row->bmi_value !== null)
                                    <p class="font-semibold text-slate-900">{{ number_format($row->bmi_value, 1) }}</p>
                                    <span class="inline-flex items-center px-2 py-0.5 mt-0.5 rounded-full text-[10px] font-semibold border {{ $rowBmi['badge_class'] }}">
                                        {{ $rowBmi['label'] }}
                                    </span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 max-w-[200px]">
                                <p class="text-xs text-slate-600 truncate" title="{{ $row->symptoms_feeling }}">
                                    {{ $row->symptoms_feeling ?? 'No symptoms' }}
                                </p>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('vitals.edit', $row) }}"
                                        class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-amber-50 text-amber-700 hover:bg-amber-100 transition">
                                        Edit
                                    </a>
                                    <form method="POST" action="{{ route('vitals.destroy', $row) }}"
                                        onsubmit="return confirm('Delete this vital reading?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-rose-50 text-rose-700 hover:bg-rose-100 transition">
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($vitals->hasPages())
            <div class="px-5 py-4 border-t border-slate-100">
                {{ $vitals->links() }}
            </div>
        @endif
    @endif
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.6.3/dist/chart.umd.min.js"></script>
<script>
    (function () {
        const chartData = @json($chartData);

        const bpCanvas = document.getElementById('bpChart');
        if (bpCanvas && chartData.hasBpData) {
            const sbpThreshold = chartData.labels.map(() => 140);
            const dbpThreshold = chartData.labels.map(() => 90);

            new Chart(bpCanvas, {
                type: 'line',
                data: {
                    labels: chartData.labels,
                    datasets: [
                        {
                            label: 'Systolic (mmHg)',
                            data: chartData.systolic,
                            borderColor: '#e11d48',
                            backgroundColor: 'rgba(225, 29, 72, 0.1)',
                            borderWidth: 2.5,
                            pointRadius: 4,
                            pointHoverRadius: 6,
                            spanGaps: true,
                            tension: 0.35,
                            fill: false,
                        },
                        {
                            label: 'Diastolic (mmHg)',
                            data: chartData.diastolic,
                            borderColor: '#4f46e5',
                            backgroundColor: 'rgba(79, 70, 229, 0.1)',
                            borderWidth: 2.5,
                            pointRadius: 4,
                            pointHoverRadius: 6,
                            spanGaps: true,
                            tension: 0.35,
                            fill: false,
                        },
                        {
                            label: 'HPT Threshold (140)',
                            data: sbpThreshold,
                            borderColor: 'rgba(225, 29, 72, 0.45)',
                            borderDash: [5, 5],
                            borderWidth: 1.5,
                            pointRadius: 0,
                            fill: false,
                        },
                        {
                            label: 'HPT Threshold (90)',
                            data: dbpThreshold,
                            borderColor: 'rgba(79, 70, 229, 0.45)',
                            borderDash: [5, 5],
                            borderWidth: 1.5,
                            pointRadius: 0,
                            fill: false,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } },
                        tooltip: {
                            callbacks: {
                                title: (items) => chartData.fullDates[items[0].dataIndex] || items[0].label,
                            },
                        },
                    },
                    scales: {
                        y: {
                            suggestedMin: 60,
                            suggestedMax: 160,
                            grid: { color: '#f1f5f9' },
                        },
                        x: {
                            grid: { display: false },
                        },
                    },
                },
            });
        }

        const bodyCanvas = document.getElementById('bodyChart');
        let bodyChartInstance = null;

        function buildBodyChart(mode) {
            if (!bodyCanvas || !chartData.hasBodyData) return;

            if (bodyChartInstance) {
                bodyChartInstance.destroy();
            }

            const subtitle = document.getElementById('body-chart-subtitle');
            const isBmi = mode === 'bmi';
            if (subtitle) {
                subtitle.textContent = isBmi
                    ? 'BMI progression (kg/m²) — MY CPG Normal ≤ 22.9'
                    : 'Weight progression (kg)';
            }

            const datasets = isBmi
                ? [
                    {
                        label: 'BMI (kg/m²)',
                        data: chartData.bmi,
                        borderColor: '#d97706',
                        backgroundColor: 'rgba(217, 119, 6, 0.14)',
                        borderWidth: 2.5,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                        spanGaps: true,
                        tension: 0.35,
                        fill: true,
                    },
                    {
                        label: 'Pre-obese (23.0)',
                        data: chartData.labels.map(() => 23.0),
                        borderColor: 'rgba(16, 185, 129, 0.65)',
                        borderDash: [5, 5],
                        borderWidth: 1.5,
                        pointRadius: 0,
                        fill: false,
                    },
                    {
                        label: 'Obese I (27.5)',
                        data: chartData.labels.map(() => 27.5),
                        borderColor: 'rgba(225, 29, 72, 0.55)',
                        borderDash: [5, 5],
                        borderWidth: 1.5,
                        pointRadius: 0,
                        fill: false,
                    },
                ]
                : [
                    {
                        label: 'Weight (kg)',
                        data: chartData.weight,
                        borderColor: '#0f766e',
                        backgroundColor: 'rgba(15, 118, 110, 0.14)',
                        borderWidth: 2.5,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                        spanGaps: true,
                        tension: 0.35,
                        fill: true,
                    },
                ];

            bodyChartInstance = new Chart(bodyCanvas, {
                type: 'line',
                data: { labels: chartData.labels, datasets },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } },
                        tooltip: {
                            callbacks: {
                                title: (items) => chartData.fullDates[items[0].dataIndex] || items[0].label,
                            },
                        },
                    },
                    scales: {
                        y: isBmi
                            ? { suggestedMin: 16, suggestedMax: 32, grid: { color: '#f1f5f9' } }
                            : { grace: '15%', grid: { color: '#f1f5f9' } },
                        x: { grid: { display: false } },
                    },
                },
            });
        }

        window.setBodyChartMode = function (mode) {
            const btnW = document.getElementById('btn-mode-weight');
            const btnB = document.getElementById('btn-mode-bmi');
            if (btnW && btnB) {
                btnW.className = mode === 'weight'
                    ? 'px-2.5 py-1 rounded-full bg-white text-slate-900 shadow-sm transition'
                    : 'px-2.5 py-1 rounded-full text-slate-500 hover:text-slate-900 transition';
                btnB.className = mode === 'bmi'
                    ? 'px-2.5 py-1 rounded-full bg-white text-slate-900 shadow-sm transition'
                    : 'px-2.5 py-1 rounded-full text-slate-500 hover:text-slate-900 transition';
            }
            buildBodyChart(mode);
        };

        if (bodyCanvas && chartData.hasBodyData) {
            buildBodyChart('weight');
        }
    })();
</script>
@endpush