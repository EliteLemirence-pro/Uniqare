@extends('layouts.app')

@section('title', 'Patient Monitoring')

@section('content')
    @php
        $sortLink = function (string $column, string $defaultDir = 'desc') use ($sort, $dir): string {
            $nextDir = $sort === $column
                ? ($dir === 'asc' ? 'desc' : 'asc')
                : $defaultDir;

            return route('vitals.index', array_merge(
                request()->only(['search', 'filter']),
                ['sort' => $column, 'dir' => $nextDir]
            ));
        };

        $sortColumns = [
            ['key' => 'name', 'label' => 'Patient', 'default_dir' => 'asc'],
            ['key' => 'bp', 'label' => 'Latest BP', 'default_dir' => 'desc'],
            ['key' => 'bmi', 'label' => 'Latest BMI', 'default_dir' => 'desc'],
            ['key' => 'latest', 'label' => 'Last Logged', 'default_dir' => 'desc'],
            ['key' => 'logs', 'label' => 'Readings', 'default_dir' => 'desc'],
        ];
    @endphp

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Clinical Monitoring Console</p>
            <h1 class="text-2xl font-bold text-slate-900 mt-0.5">Patient Vitals Monitoring</h1>
            <p class="text-sm text-slate-500 mt-1">Spot high blood pressure (≥140/90) or obesity (BMI ≥27.5) across registered patients using Malaysian CPG thresholds.</p>
        </div>
        <a href="{{ route('vitals.create') }}"
            class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl text-sm font-semibold bg-slate-900 hover:bg-slate-800 text-white transition">
            + Log Patient Reading
        </a>
    </div>

    <!-- Admin KPI Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <a href="{{ route('vitals.index') }}"
            class="bg-white rounded-2xl border border-slate-200 border-t-4 border-t-slate-900 p-4 shadow-sm hover:shadow transition">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Patients</p>
            <p class="text-2xl font-bold text-slate-900 mt-1">{{ $kpis['patients'] }}</p>
            <p class="text-xs text-slate-500 mt-1">{{ $kpis['total_logs'] }} total readings</p>
        </a>
        <a href="{{ route('vitals.index') }}"
            class="bg-white rounded-2xl border border-slate-200 border-t-4 border-t-emerald-500 p-4 shadow-sm hover:shadow transition">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Logged Today</p>
            <p class="text-2xl font-bold text-emerald-700 mt-1">{{ $kpis['logged_today'] }}</p>
            <p class="text-xs text-slate-500 mt-1">Active check-ins</p>
        </a>
        <a href="{{ route('vitals.index', ['filter' => 'high_bp']) }}"
            class="bg-white rounded-2xl border border-slate-200 border-t-4 border-t-rose-500 p-4 shadow-sm hover:shadow transition">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">High BP (≥140/90)</p>
            <p class="text-2xl font-bold text-rose-700 mt-1">{{ $kpis['flagged_bp'] }}</p>
            <p class="text-xs text-slate-500 mt-1">Stage 1–3 HPT latest</p>
        </a>
        <a href="{{ route('vitals.index', ['filter' => 'obese']) }}"
            class="bg-white rounded-2xl border border-slate-200 border-t-4 border-t-orange-500 p-4 shadow-sm hover:shadow transition">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Obese (BMI ≥27.5)</p>
            <p class="text-2xl font-bold text-orange-700 mt-1">{{ $kpis['flagged_bmi'] }}</p>
            <p class="text-xs text-slate-500 mt-1">MY CPG Class I–III</p>
        </a>
    </div>

    <!-- Search & Risk Filter Bar -->
    <form method="GET" action="{{ route('vitals.index') }}"
        class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 flex flex-col sm:flex-row gap-3 items-stretch sm:items-end">
        <input type="hidden" name="sort" value="{{ $sort }}">
        <input type="hidden" name="dir" value="{{ $dir }}">

        <div class="flex-1">
            <label class="block text-xs font-semibold text-slate-500 mb-1">Search Patient</label>
            <input type="text" name="search" value="{{ $search }}" placeholder="Name or email..."
                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-900">
        </div>
        <div class="sm:w-52">
            <label class="block text-xs font-semibold text-slate-500 mb-1">Risk Filter</label>
            <select name="filter"
                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-900">
                <option value="">All Patients</option>
                <option value="flagged" @selected($filter === 'flagged')>Any Flagged Risk</option>
                <option value="high_bp" @selected($filter === 'high_bp')>High BP (≥ 140/90)</option>
                <option value="obese" @selected($filter === 'obese')>Obese (BMI ≥ 27.5)</option>
                <option value="no_logs" @selected($filter === 'no_logs')>No Vitals Logged Yet</option>
            </select>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('vitals.index') }}"
                class="px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 hover:bg-slate-100 transition">
                Reset
            </a>
            <button type="submit"
                class="px-5 py-2 rounded-xl text-sm font-semibold bg-slate-900 hover:bg-slate-800 text-white transition">
                Filter
            </button>
        </div>
    </form>

    <!-- Patient Monitoring Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        @if ($patientRows->isEmpty())
            <div class="p-10 text-center text-sm text-slate-500">
                No patients match your search or risk filter.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-slate-900 text-slate-100 text-[11px] font-semibold uppercase tracking-wider">
                        <tr>
                            @foreach ($sortColumns as $col)
                                @php
                                    $isActive = $sort === $col['key'];
                                @endphp
                                <th class="px-4 py-3"
                                    aria-sort="{{ $isActive ? ($dir === 'asc' ? 'ascending' : 'descending') : 'none' }}">
                                    <a href="{{ $sortLink($col['key'], $col['default_dir']) }}"
                                        class="group inline-flex items-center gap-1 whitespace-nowrap transition hover:text-teal-200 {{ $isActive ? 'text-teal-300' : 'text-slate-100' }}">
                                        <span>{{ $col['label'] }}</span>
                                        @if ($isActive && $dir === 'asc')
                                            <svg class="w-3.5 h-3.5 shrink-0 text-teal-300" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" />
                                            </svg>
                                        @elseif ($isActive && $dir === 'desc')
                                            <svg class="w-3.5 h-3.5 shrink-0 text-teal-300" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                            </svg>
                                        @else
                                            <svg class="w-3.5 h-3.5 shrink-0 text-slate-400/70 group-hover:text-slate-200" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 9l4-4 4 4m0 6l-4 4-4-4" />
                                            </svg>
                                        @endif
                                    </a>
                                </th>
                            @endforeach
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @foreach ($patientRows as $row)
                            @php
                                $p = $row['patient'];
                                $latest = $row['latest'];
                            @endphp
                            <tr class="hover:bg-slate-50 transition {{ $row['is_flagged'] ? 'bg-rose-50/30' : '' }}">
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center gap-2">
                                        <p class="font-semibold text-slate-900">{{ $p->full_name }}</p>
                                        @if ($row['is_flagged'])
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800">
                                                Alert
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-xs text-slate-500">{{ $p->email }}</p>
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    @if ($latest && $latest->systolic_bp !== null)
                                        <p class="font-semibold text-slate-900">{{ $latest->systolic_bp }}/{{ $latest->diastolic_bp }} mmHg</p>
                                        <span class="inline-flex items-center px-2 py-0.5 mt-0.5 rounded-full text-[10px] font-semibold border {{ $row['bp_status']['badge_class'] }}">
                                            {{ $row['bp_status']['label'] }}
                                        </span>
                                    @else
                                        <span class="text-xs text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    @if ($latest && $latest->bmi_value !== null)
                                        <p class="font-semibold text-slate-900">{{ number_format($latest->bmi_value, 1) }} kg/m²</p>
                                        <span class="inline-flex items-center px-2 py-0.5 mt-0.5 rounded-full text-[10px] font-semibold border {{ $row['bmi_status']['badge_class'] }}">
                                            {{ $row['bmi_status']['label'] }}
                                        </span>
                                    @else
                                        <span class="text-xs text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap text-xs text-slate-600">
                                    {{ $latest ? $latest->recorded_at->format('d M Y, h:i A') : 'Never' }}
                                </td>
                                <td class="px-4 py-3.5 text-xs font-semibold text-slate-700">
                                    {{ $row['log_count'] }}
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('vitals.patient', $p) }}"
                                            class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-slate-900 text-white hover:bg-slate-800 transition">
                                            Inspect Charts
                                        </a>
                                        <a href="{{ route('vitals.create', ['user_id' => $p->id]) }}"
                                            class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200 transition">
                                            + Log
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection