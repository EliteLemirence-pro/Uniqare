@extends('layouts.app')

@section('title', auth()->user()->role === 'admin' ? 'Health Records' : 'My Records')

@section('content')
    @php
        $sort = $sort ?? 'date';
        $dir = $dir ?? 'desc';

        $defaultDirFor = fn (string $col) => in_array($col, ['title', 'patient', 'type', 'result'], true) ? 'asc' : 'desc';

        $sortUrl = function (string $col) use ($sort, $dir, $defaultDirFor) {
            $nextDir = ($sort === $col)
                ? ($dir === 'asc' ? 'desc' : 'asc')
                : $defaultDirFor($col);

            return route('records.index', array_merge(
                \Illuminate\Support\Arr::except(request()->query(), ['page', 'sort', 'dir']),
                ['sort' => $col, 'dir' => $nextDir]
            ));
        };

        $ariaSort = fn (string $col) => $sort === $col
            ? ($dir === 'asc' ? 'ascending' : 'descending')
            : 'none';

        $sortIcon = function (string $col) use ($sort, $dir) {
            if ($sort !== $col) {
                return '<svg class="w-3 h-3 opacity-45 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 6.5L8 3.5l3 3M5 9.5l3 3 3-3"/></svg>';
            }

            if ($dir === 'asc') {
                return '<svg class="w-3 h-3 text-teal-300 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 9.5L8 6l3.5 3.5"/></svg>';
            }

            return '<svg class="w-3 h-3 text-teal-300 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 6.5L8 10l3.5-3.5"/></svg>';
        };
    @endphp

    @if ($isAdmin)
        {{-- ==================== ADMIN: HEALTH RECORDS CONSOLE ==================== --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Clinical Documentation</p>
                <h1 class="text-2xl font-bold text-slate-900 mt-0.5">Health Records Console</h1>
                <p class="text-sm text-slate-500 mt-1">Issue screenings &amp; lab reports, review patient self-tests, and export official PDF summaries.</p>
            </div>
            <a href="{{ route('records.create', $selectedPatient ? ['user_id' => $selectedPatient->id] : []) }}"
                class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl text-sm font-semibold bg-slate-900 hover:bg-slate-800 text-white transition">
                + Add Record
            </a>
        </div>

        <!-- Admin KPI Strip -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
            <a href="{{ route('records.index') }}"
                class="bg-white rounded-2xl border border-slate-200 border-t-4 border-t-slate-900 p-4 shadow-sm hover:shadow transition">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Records</p>
                <p class="text-2xl font-bold text-slate-900 mt-1">{{ $stats['total'] }}</p>
            </a>
            <div class="bg-white rounded-2xl border border-slate-200 border-t-4 border-t-indigo-500 p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Clinic / Lab</p>
                <p class="text-2xl font-bold text-indigo-700 mt-1">{{ $stats['clinical'] }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 border-t-4 border-t-purple-500 p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Self-Tests</p>
                <p class="text-2xl font-bold text-purple-700 mt-1">{{ $stats['self_tests'] }}</p>
            </div>
            <a href="{{ route('records.index', ['status_group' => 'flagged']) }}"
                class="bg-white rounded-2xl border border-slate-200 border-t-4 border-t-rose-500 p-4 shadow-sm hover:shadow transition">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Flagged Results</p>
                <p class="text-2xl font-bold text-rose-700 mt-1">{{ $stats['flagged'] }}</p>
            </a>
        </div>

        <!-- Filter & Sort Bar -->
        <form method="GET" action="{{ route('records.index') }}"
            class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            <div class="lg:col-span-2">
                <label class="block text-xs font-semibold text-slate-500 mb-1">Search</label>
                <input type="text" name="search" value="{{ $search }}"
                    placeholder="Title, notes, patient, doctor, or status..."
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-900">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Patient</label>
                <select name="patient_id"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-900">
                    <option value="">All Patients</option>
                    @foreach ($patients as $p)
                        <option value="{{ $p->id }}" @selected($patientId == $p->id)>{{ $p->full_name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Type</label>
                <select name="record_type"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-900">
                    <option value="">All Types</option>
                    @foreach ($allowedTypes as $type)
                        <option value="{{ $type }}" @selected($recordType === $type)>
                            {{ \App\Models\HealthRecord::typeMeta($type)['label'] }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Result Group</label>
                <select name="status_group"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-900">
                    <option value="">All Results</option>
                    <option value="normal" @selected($statusGroup === 'normal')>Normal / Negative</option>
                    <option value="pending" @selected($statusGroup === 'pending')>Pending / Borderline</option>
                    <option value="flagged" @selected($statusGroup === 'flagged')>Flagged / Positive</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Year</label>
                <select name="year"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-900">
                    <option value="">All Years</option>
                    @foreach ($availableYears as $yr)
                        <option value="{{ $yr }}" @selected($year == $yr)>{{ $yr }}</option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-2 lg:col-span-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-2 border-t border-slate-100">
                <div class="flex flex-wrap items-center gap-2">
                    <label for="uq-rec-sort" class="text-xs font-semibold text-slate-500">Sort by</label>
                    <select id="uq-rec-sort" name="sort"
                        onchange="const d = this.form.querySelector('#uq-rec-dir'); if (d) d.value = ['title','patient','type','result'].includes(this.value) ? 'asc' : 'desc'; this.form.submit();"
                        class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-slate-900">
                        <option value="date" @selected($sort === 'date')>Record Date</option>
                        <option value="id" @selected($sort === 'id')>Ref #</option>
                        <option value="title" @selected($sort === 'title')>Record Title</option>
                        <option value="patient" @selected($sort === 'patient')>Patient Name</option>
                        <option value="type" @selected($sort === 'type')>Record Type</option>
                        <option value="result" @selected($sort === 'result')>Result Status</option>
                    </select>

                    <select id="uq-rec-dir" name="dir" aria-label="Sort order" onchange="this.form.submit()"
                        class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-slate-900">
                        @if ($sort === 'date')
                            <option value="desc" @selected($dir === 'desc')>Newest first</option>
                            <option value="asc" @selected($dir === 'asc')>Oldest first</option>
                        @elseif ($sort === 'id')
                            <option value="desc" @selected($dir === 'desc')>Highest # first</option>
                            <option value="asc" @selected($dir === 'asc')>Lowest # first</option>
                        @else
                            <option value="asc" @selected($dir === 'asc')>A–Z</option>
                            <option value="desc" @selected($dir === 'desc')>Z–A</option>
                        @endif
                    </select>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-2">
                    @if ($selectedPatient)
                        <a href="{{ route('records.patient-summary-pdf', $selectedPatient) }}"
                            class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-rose-600 hover:bg-rose-700 text-white transition">
                            ↓ Export {{ $selectedPatient->full_name }} Summary PDF
                        </a>
                    @elseif ($patients->count() === 1)
                        <a href="{{ route('records.patient-summary-pdf', $patients->first()) }}"
                            class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-rose-600 hover:bg-rose-700 text-white transition">
                            ↓ Export {{ $patients->first()->full_name }} Summary PDF
                        </a>
                    @endif
                    <a href="{{ route('records.index') }}"
                        class="px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 hover:bg-slate-100 transition">
                        Reset
                    </a>
                    <button type="submit"
                        class="px-5 py-2 rounded-xl text-sm font-semibold bg-slate-900 hover:bg-slate-800 text-white transition">
                        Filter Table
                    </button>
                </div>
            </div>
        </form>

        <!-- Admin Records Table -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            @if ($records->isEmpty())
                <div class="p-10 text-center">
                    <p class="text-base font-semibold text-slate-800">No health records found</p>
                    <p class="text-sm text-slate-500 mt-1">Reset filters or add a new clinical screening or lab report.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-slate-900 text-slate-100 text-[11px] font-semibold uppercase tracking-wider">
                            <tr>
                                <th class="px-4 py-3" aria-sort="{{ $ariaSort('id') }}">
                                    <a href="{{ $sortUrl('id') }}"
                                        class="inline-flex items-center gap-1 whitespace-nowrap hover:text-teal-300 transition {{ $sort === 'id' ? 'text-teal-300' : '' }}">
                                        Ref {!! $sortIcon('id') !!}
                                    </a>
                                </th>
                                <th class="px-4 py-3" aria-sort="{{ $ariaSort('title') }}">
                                    <a href="{{ $sortUrl('title') }}"
                                        class="inline-flex items-center gap-1 whitespace-nowrap hover:text-teal-300 transition {{ $sort === 'title' ? 'text-teal-300' : '' }}">
                                        Record Title {!! $sortIcon('title') !!}
                                    </a>
                                </th>
                                <th class="px-4 py-3" aria-sort="{{ $ariaSort('patient') }}">
                                    <a href="{{ $sortUrl('patient') }}"
                                        class="inline-flex items-center gap-1 whitespace-nowrap hover:text-teal-300 transition {{ $sort === 'patient' ? 'text-teal-300' : '' }}">
                                        Patient {!! $sortIcon('patient') !!}
                                    </a>
                                </th>
                                <th class="px-4 py-3" aria-sort="{{ $ariaSort('type') }}">
                                    <a href="{{ $sortUrl('type') }}"
                                        class="inline-flex items-center gap-1 whitespace-nowrap hover:text-teal-300 transition {{ $sort === 'type' ? 'text-teal-300' : '' }}">
                                        Type {!! $sortIcon('type') !!}
                                    </a>
                                </th>
                                <th class="px-4 py-3" aria-sort="{{ $ariaSort('result') }}">
                                    <a href="{{ $sortUrl('result') }}"
                                        class="inline-flex items-center gap-1 whitespace-nowrap hover:text-teal-300 transition {{ $sort === 'result' ? 'text-teal-300' : '' }}">
                                        Result {!! $sortIcon('result') !!}
                                    </a>
                                </th>
                                <th class="px-4 py-3" aria-sort="{{ $ariaSort('date') }}">
                                    <a href="{{ $sortUrl('date') }}"
                                        class="inline-flex items-center gap-1 whitespace-nowrap hover:text-teal-300 transition {{ $sort === 'date' ? 'text-teal-300' : '' }}">
                                        Date {!! $sortIcon('date') !!}
                                    </a>
                                </th>
                                <th class="px-4 py-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            @foreach ($records as $rec)
                                @php
                                    $typeMeta = \App\Models\HealthRecord::typeMeta($rec->record_type);
                                    $statusMeta = \App\Models\HealthRecord::classifyStatus($rec->result_status);
                                @endphp
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="px-4 py-3.5 text-xs font-mono text-slate-400 whitespace-nowrap">
                                        #{{ $rec->id }}
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <p class="font-semibold text-slate-900">{{ $rec->title }}</p>
                                        <p class="text-xs text-slate-500">
                                            {{ $rec->specialist?->name ?? 'Self-Logged / No specialist' }}
                                        </p>
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        <p class="font-medium text-slate-800">{{ $rec->patient->full_name }}</p>
                                        <a href="{{ route('records.patient-summary-pdf', $rec->patient) }}"
                                            class="text-[11px] font-semibold text-rose-600 hover:underline">
                                            Summary PDF ↓
                                        </a>
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $typeMeta['badge_class'] }}">
                                            {{ $typeMeta['label'] }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $statusMeta['badge_class'] }}">
                                            {{ $statusMeta['label'] }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap text-xs text-slate-600">
                                        {{ $rec->record_date?->format('d M Y') }}
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap text-right">
                                        <div class="inline-flex items-center gap-1.5">
                                            <a href="{{ route('records.pdf', $rec) }}"
                                                class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-rose-50 text-rose-700 hover:bg-rose-100 transition">
                                                PDF
                                            </a>
                                            <a href="{{ route('records.show', $rec) }}"
                                                class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200 transition">
                                                View
                                            </a>
                                            <a href="{{ route('records.edit', $rec) }}"
                                                class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-amber-50 text-amber-700 hover:bg-amber-100 transition">
                                                Edit
                                            </a>
                                            <form method="POST" action="{{ route('records.destroy', $rec) }}"
                                                onsubmit="return confirm('Delete record #{{ $rec->id }} permanently?');">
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

                @if ($records->hasPages())
                    <div class="px-5 py-4 border-t border-slate-100">
                        {{ $records->links() }}
                    </div>
                @endif
            @endif
        </div>
    @else
        {{-- ==================== PATIENT: DIGITAL HEALTH WALLET ==================== --}}
        @php
            $pillBase = 'px-4 py-1.5 rounded-full text-xs font-semibold border transition';
            $baseQuery = request()->except(['page', 'record_type']);
            $patientSort = $sort === 'patient' ? 'date' : $sort;
        @endphp

        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-teal-700">Digital Health Wallet</p>
                <h1 class="text-2xl font-bold text-slate-900 mt-0.5">My Health Records</h1>
                <p class="text-sm text-slate-500 mt-1">View verified clinic screenings &amp; lab results, log RTK self-tests, and export official PDF reports.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('records.summary-pdf', ['preview' => 1]) }}" target="_blank" rel="noopener noreferrer"
                    class="inline-flex items-center justify-center px-4 py-2.5 rounded-2xl text-xs font-semibold border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 transition">
                    Preview Full PDF ↗
                </a>
                <a href="{{ route('records.summary-pdf') }}"
                    class="inline-flex items-center justify-center px-4 py-2.5 rounded-2xl text-xs font-semibold bg-slate-900 hover:bg-slate-800 text-white shadow-sm transition">
                    ↓ Full Summary PDF
                </a>
                @if (! empty($patientEditableTypes))
                    <a href="{{ route('records.create') }}"
                        class="inline-flex items-center justify-center px-4 py-2.5 rounded-2xl text-xs font-semibold bg-teal-700 hover:bg-teal-800 text-white shadow-sm transition">
                        + Log RTK Self-Test
                    </a>
                @endif
            </div>
        </div>

        <!-- Wallet Mini Summary -->
        <div class="grid grid-cols-3 gap-3">
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Total Records</p>
                <p class="text-2xl font-bold text-slate-900 mt-1">{{ $stats['total'] }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-teal-700">Clinic Verified</p>
                <p class="text-2xl font-bold text-teal-800 mt-1">{{ $stats['clinical'] }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-purple-700">Self-Logged</p>
                <p class="text-2xl font-bold text-purple-700 mt-1">{{ $stats['self_tests'] }}</p>
            </div>
        </div>

        <!-- Category Pills + Search & Sort -->
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('records.index', $baseQuery) }}"
                    class="{{ $pillBase }} {{ $recordType === '' ? 'bg-teal-700 text-white border-teal-700' : 'bg-white text-slate-600 border-slate-200 hover:border-teal-400' }}">
                    All Records
                </a>
                @foreach ($allowedTypes as $type)
                    <a href="{{ route('records.index', array_merge($baseQuery, ['record_type' => $type])) }}"
                        class="{{ $pillBase }} {{ $recordType === $type ? 'bg-teal-700 text-white border-teal-700' : 'bg-white text-slate-600 border-slate-200 hover:border-teal-400' }}">
                        {{ \App\Models\HealthRecord::typeMeta($type)['label'] }}
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('records.index') }}" class="flex flex-wrap sm:flex-nowrap items-center gap-2">
                @if ($recordType !== '')
                    <input type="hidden" name="record_type" value="{{ $recordType }}">
                @endif
                <input type="hidden" name="dir" value="{{ $dir }}">
                <input type="text" name="search" value="{{ $search }}"
                    placeholder="Search title, status, or doctor..."
                    class="w-full sm:w-48 rounded-full border border-slate-200 bg-white px-4 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-600">
                <select name="year" onchange="this.form.submit()"
                    class="rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-teal-600">
                    <option value="">All Years</option>
                    @foreach ($availableYears as $yr)
                        <option value="{{ $yr }}" @selected($year == $yr)>{{ $yr }}</option>
                    @endforeach
                </select>
                <select name="sort" aria-label="Sort records"
                    onchange="const d = this.form.querySelector('input[name=dir]'); if (d) d.value = ['title','type','result'].includes(this.value) ? 'asc' : 'desc'; this.form.submit();"
                    class="rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-teal-600">
                    <option value="date" @selected($patientSort === 'date')>Sort: Date</option>
                    <option value="title" @selected($patientSort === 'title')>Sort: Title</option>
                    <option value="type" @selected($patientSort === 'type')>Sort: Type</option>
                    <option value="result" @selected($patientSort === 'result')>Sort: Result</option>
                    <option value="id" @selected($patientSort === 'id')>Sort: Ref #</option>
                </select>
                <a href="{{ $sortUrl($patientSort) }}"
                    title="Toggle sort order"
                    aria-label="Toggle sort order (currently {{ $dir === 'asc' ? 'ascending' : 'descending' }})"
                    class="inline-flex items-center justify-center w-8 h-8 rounded-full border border-slate-200 bg-white text-xs font-bold text-slate-700 hover:border-teal-400 hover:text-teal-700 transition shrink-0">
                    {{ $dir === 'asc' ? '↑' : '↓' }}
                </a>
                <button type="submit"
                    class="px-3.5 py-1.5 rounded-full text-xs font-semibold bg-teal-50 text-teal-800 hover:bg-teal-100 transition">
                    Search
                </button>
            </form>
        </div>

        <!-- Wallet Cards -->
        @if ($records->isEmpty())
            <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-10 text-center">
                <p class="text-base font-semibold text-slate-800">No health records found</p>
                <p class="text-sm text-slate-500 mt-1">Try switching category pills or log your own RTK self-test result.</p>
                @if (! empty($patientEditableTypes))
                    <a href="{{ route('records.create') }}"
                        class="inline-block mt-4 px-5 py-2.5 rounded-2xl text-sm font-semibold bg-teal-700 text-white hover:bg-teal-800 transition">
                        + Log RTK Self-Test
                    </a>
                @endif
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach ($records as $rec)
                    @php
                        $typeMeta = \App\Models\HealthRecord::typeMeta($rec->record_type);
                        $statusMeta = \App\Models\HealthRecord::classifyStatus($rec->result_status);
                        $isSelfTest = \App\Models\HealthRecord::isPatientEditable($rec->record_type);
                    @endphp
                    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-5 flex flex-col justify-between gap-4 hover:border-teal-300 transition">
                        <div class="space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border {{ $typeMeta['badge_class'] }}">
                                        {{ $typeMeta['label'] }}
                                    </span>
                                    @if ($isSelfTest)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-600">
                                            Self-Logged
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-teal-50 text-teal-800">
                                            ✓ Clinic Verified
                                        </span>
                                    @endif
                                </div>
                                <span class="text-xs font-medium text-slate-500">
                                    {{ $rec->record_date?->format('d M Y') }}
                                </span>
                            </div>

                            <div>
                                <h2 class="text-lg font-bold text-slate-900 leading-snug">{{ $rec->title }}</h2>
                                <p class="text-xs text-slate-500 mt-1">
                                    @if ($rec->specialist)
                                        {{ $rec->specialist->name }} • {{ $rec->specialist->hospital_name }}
                                    @else
                                        Self-reported entry • {{ $rec->referenceNumber() }}
                                    @endif
                                </p>
                            </div>

                            <div>
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold border {{ $statusMeta['badge_class'] }}">
                                    Result: {{ $statusMeta['label'] }}
                                </span>
                            </div>

                            @if ($rec->summary_notes)
                                <p class="text-xs text-slate-600 line-clamp-2 leading-relaxed">
                                    {{ $rec->summary_notes }}
                                </p>
                            @endif
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <a href="{{ route('records.show', $rec) }}"
                                    class="text-xs font-semibold text-teal-800 hover:underline">
                                    Open Details →
                                </a>
                                @if ($isSelfTest)
                                    <a href="{{ route('records.edit', $rec) }}"
                                        class="px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200 transition">
                                        Edit
                                    </a>
                                @endif
                            </div>

                            <a href="{{ route('records.pdf', $rec) }}"
                                class="inline-flex items-center px-3.5 py-1.5 rounded-xl text-xs font-semibold bg-slate-900 hover:bg-slate-800 text-white transition">
                                PDF Slip ↓
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($records->hasPages())
                <div class="pt-2">
                    {{ $records->links() }}
                </div>
            @endif
        @endif
    @endif
@endsection