@extends('layouts.app')

@section('title', auth()->user()->role === 'admin' ? 'Manage Bookings' : 'My Visits')

@section('content')
    @php
        $isAdmin = auth()->user()->role === 'admin';
        $sort = $sort ?? 'schedule';
        $dir = $dir ?? 'desc';

        $statusStyles = [
            'confirmed' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'completed' => 'bg-blue-50 text-blue-700 border-blue-200',
            'cancelled' => 'bg-rose-50 text-rose-700 border-rose-200',
        ];

        $defaultDirFor = fn (string $col) => in_array($col, ['patient', 'specialist', 'mode', 'status'], true) ? 'asc' : 'desc';

        $sortUrl = function (string $col) use ($sort, $dir, $defaultDirFor) {
            $nextDir = ($sort === $col)
                ? ($dir === 'asc' ? 'desc' : 'asc')
                : $defaultDirFor($col);

            return route('appointments.index', array_merge(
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
        {{-- ==================== ADMIN: OPERATIONS VIEW ==================== --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Clinic Operations</p>
                <h1 class="text-2xl font-bold text-slate-900 mt-0.5">Manage Bookings</h1>
                <p class="text-sm text-slate-500 mt-1">Monitor all patient schedules, assign Meet links, complete visits, or remove records.</p>
            </div>
            <a href="{{ route('appointments.create') }}"
                class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl text-sm font-semibold bg-slate-900 hover:bg-slate-800 text-white transition">
                + New Booking
            </a>
        </div>

        <!-- KPI Summary Cards -->
        @if ($statusCounts)
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
                <a href="{{ route('appointments.index') }}"
                    class="bg-white rounded-2xl border border-slate-200 border-t-4 border-t-slate-800 p-4 shadow-sm hover:shadow transition">
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Total Bookings</p>
                    <p class="text-2xl font-bold text-slate-900 mt-1">{{ $statusCounts['total'] }}</p>
                </a>
                <a href="{{ route('appointments.index', ['status' => 'confirmed']) }}"
                    class="bg-white rounded-2xl border border-slate-200 border-t-4 border-t-emerald-500 p-4 shadow-sm hover:shadow transition">
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Confirmed</p>
                    <p class="text-2xl font-bold text-emerald-700 mt-1">{{ $statusCounts['confirmed'] }}</p>
                </a>
                <a href="{{ route('appointments.index', ['status' => 'completed']) }}"
                    class="bg-white rounded-2xl border border-slate-200 border-t-4 border-t-blue-500 p-4 shadow-sm hover:shadow transition">
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Completed</p>
                    <p class="text-2xl font-bold text-blue-700 mt-1">{{ $statusCounts['completed'] }}</p>
                </a>
                <a href="{{ route('appointments.index', ['status' => 'cancelled']) }}"
                    class="bg-white rounded-2xl border border-slate-200 border-t-4 border-t-rose-500 p-4 shadow-sm hover:shadow transition">
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Cancelled</p>
                    <p class="text-2xl font-bold text-rose-700 mt-1">{{ $statusCounts['cancelled'] }}</p>
                </a>
            </div>
        @endif

        <!-- Operations Filter & Sort Bar -->
        <form method="GET" action="{{ route('appointments.index') }}"
            class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <div class="lg:col-span-2">
                <label class="block text-xs font-semibold text-slate-500 mb-1">Search Records</label>
                <input type="text" name="search" value="{{ $search }}"
                    placeholder="Patient, doctor, specialty, or hospital..."
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-900">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Status</label>
                <select name="status"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-900">
                    <option value="">All Statuses</option>
                    <option value="confirmed" @selected($status === 'confirmed')>Confirmed</option>
                    <option value="completed" @selected($status === 'completed')>Completed</option>
                    <option value="cancelled" @selected($status === 'cancelled')>Cancelled</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Mode</label>
                <select name="consultation_type"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-900">
                    <option value="">All Modes</option>
                    <option value="in_person" @selected($consultationType === 'in_person')>Face-to-Face</option>
                    <option value="online_consult" @selected($consultationType === 'online_consult')>Online Consult</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Date</label>
                <input type="date" name="date" value="{{ $date }}"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-slate-900">
            </div>

            <div class="sm:col-span-2 lg:col-span-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-2 border-t border-slate-100">
                <div class="flex flex-wrap items-center gap-2">
                    <label for="uq-sort" class="text-xs font-semibold text-slate-500">Sort by</label>
                    <select id="uq-sort" name="sort"
                        onchange="const d = this.form.querySelector('#uq-dir'); if (d) d.value = ['patient','specialist','mode','status'].includes(this.value) ? 'asc' : 'desc'; this.form.submit();"
                        class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-slate-900">
                        <option value="schedule" @selected($sort === 'schedule')>Schedule Date</option>
                        <option value="id" @selected($sort === 'id')>Booking #</option>
                        <option value="patient" @selected($sort === 'patient')>Patient Name</option>
                        <option value="specialist" @selected($sort === 'specialist')>Specialist Name</option>
                        <option value="mode" @selected($sort === 'mode')>Mode</option>
                        <option value="status" @selected($sort === 'status')>Status</option>
                    </select>

                    <select id="uq-dir" name="dir" aria-label="Sort order" onchange="this.form.submit()"
                        class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-slate-900">
                        @if ($sort === 'schedule')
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

                <div class="flex items-center justify-end gap-2">
                    <a href="{{ route('appointments.index') }}"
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

        <!-- Full Operations Table -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            @if ($appointments->isEmpty())
                <div class="p-10 text-center">
                    <p class="text-base font-semibold text-slate-800">No bookings match your filters</p>
                    <p class="text-sm text-slate-500 mt-1">Reset filters or create a booking on behalf of a patient.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-slate-900 text-slate-100 text-[11px] font-semibold uppercase tracking-wider">
                            <tr>
                                <th class="px-4 py-3" aria-sort="{{ $ariaSort('id') }}">
                                    <a href="{{ $sortUrl('id') }}"
                                        class="inline-flex items-center gap-1 whitespace-nowrap hover:text-teal-300 transition {{ $sort === 'id' ? 'text-teal-300' : '' }}">
                                        # {!! $sortIcon('id') !!}
                                    </a>
                                </th>
                                <th class="px-4 py-3" aria-sort="{{ $ariaSort('patient') }}">
                                    <a href="{{ $sortUrl('patient') }}"
                                        class="inline-flex items-center gap-1 whitespace-nowrap hover:text-teal-300 transition {{ $sort === 'patient' ? 'text-teal-300' : '' }}">
                                        Patient {!! $sortIcon('patient') !!}
                                    </a>
                                </th>
                                <th class="px-4 py-3" aria-sort="{{ $ariaSort('specialist') }}">
                                    <a href="{{ $sortUrl('specialist') }}"
                                        class="inline-flex items-center gap-1 whitespace-nowrap hover:text-teal-300 transition {{ $sort === 'specialist' ? 'text-teal-300' : '' }}">
                                        Specialist {!! $sortIcon('specialist') !!}
                                    </a>
                                </th>
                                <th class="px-4 py-3" aria-sort="{{ $ariaSort('schedule') }}">
                                    <a href="{{ $sortUrl('schedule') }}"
                                        class="inline-flex items-center gap-1 whitespace-nowrap hover:text-teal-300 transition {{ $sort === 'schedule' ? 'text-teal-300' : '' }}">
                                        Schedule {!! $sortIcon('schedule') !!}
                                    </a>
                                </th>
                                <th class="px-4 py-3" aria-sort="{{ $ariaSort('mode') }}">
                                    <a href="{{ $sortUrl('mode') }}"
                                        class="inline-flex items-center gap-1 whitespace-nowrap hover:text-teal-300 transition {{ $sort === 'mode' ? 'text-teal-300' : '' }}">
                                        Mode {!! $sortIcon('mode') !!}
                                    </a>
                                </th>
                                <th class="px-4 py-3" aria-sort="{{ $ariaSort('status') }}">
                                    <a href="{{ $sortUrl('status') }}"
                                        class="inline-flex items-center gap-1 whitespace-nowrap hover:text-teal-300 transition {{ $sort === 'status' ? 'text-teal-300' : '' }}">
                                        Status {!! $sortIcon('status') !!}
                                    </a>
                                </th>
                                <th class="px-4 py-3 text-right">Admin Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            @foreach ($appointments as $appointment)
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="px-4 py-3.5 text-xs font-mono text-slate-400">
                                        #{{ $appointment->id }}
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <p class="font-semibold text-slate-900">{{ $appointment->patient->full_name }}</p>
                                        <p class="text-xs text-slate-500">{{ $appointment->patient->email }}</p>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <p class="font-medium text-slate-900">{{ $appointment->specialist->name }}</p>
                                        <p class="text-xs text-slate-500">{{ $appointment->specialist->specialty }}</p>
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        <p class="font-medium text-slate-800">
                                            {{ \Carbon\Carbon::parse($appointment->appointment_date)->format('d M Y') }}
                                        </p>
                                        <p class="text-xs text-slate-500">
                                            {{ \App\Models\Appointment::slotLabel($appointment->appointment_time) }}
                                        </p>
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        @if ($appointment->consultation_type === 'online_consult')
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                                Online
                                            </span>
                                            <p class="text-[11px] mt-0.5 {{ $appointment->meet_link ? 'text-emerald-600' : 'text-amber-600' }}">
                                                {{ $appointment->meet_link ? 'Link attached' : 'No link yet' }}
                                            </p>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                                In-Clinic
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border {{ $statusStyles[$appointment->status] ?? 'bg-slate-100 text-slate-700 border-slate-200' }}">
                                            {{ ucfirst($appointment->status) }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap text-right">
                                        <div class="inline-flex items-center gap-1.5">
                                            @if ($appointment->status === 'confirmed')
                                                <form method="POST" action="{{ route('appointments.status', $appointment) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="status" value="completed">
                                                    <button type="submit"
                                                        class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-blue-50 text-blue-700 hover:bg-blue-100 transition">
                                                        Complete
                                                    </button>
                                                </form>
                                            @endif
                                            <a href="{{ route('appointments.show', $appointment) }}"
                                                class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200 transition">
                                                View
                                            </a>
                                            <a href="{{ route('appointments.edit', $appointment) }}"
                                                class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-amber-50 text-amber-700 hover:bg-amber-100 transition">
                                                Edit
                                            </a>
                                            <form method="POST" action="{{ route('appointments.destroy', $appointment) }}"
                                                onsubmit="return confirm('Permanently delete booking #{{ $appointment->id }}?');">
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

                @if ($appointments->hasPages())
                    <div class="px-5 py-4 border-t border-slate-100">
                        {{ $appointments->links() }}
                    </div>
                @endif
            @endif
        </div>
    @else
        {{-- ==================== PATIENT: CARD LAYOUT ==================== --}}
        @php
            [$upcomingVisits, $pastVisits] = $appointments->getCollection()->partition(function ($apt) {
                return $apt->status === 'confirmed'
                    && \Carbon\Carbon::parse($apt->appointment_date)->gte(today());
            });
            $pillBase = 'px-4 py-1.5 rounded-full text-xs font-semibold border transition';
            $baseQuery = request()->except(['page', 'status']);
            $patientSort = $sort === 'patient' ? 'schedule' : $sort;
        @endphp

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-teal-700">Personal Care Schedule</p>
                <h1 class="text-2xl font-bold text-slate-900 mt-0.5">My Visits</h1>
                <p class="text-sm text-slate-500 mt-1">Join video consultations, check clinic directions, or reschedule upcoming appointments.</p>
            </div>
            <a href="{{ route('appointments.create') }}"
                class="inline-flex items-center justify-center px-5 py-2.5 rounded-2xl text-sm font-semibold bg-teal-700 hover:bg-teal-800 text-white shadow-sm transition">
                + Book Specialist
            </a>
        </div>

        <!-- Quick Status Pills + Lightweight Search & Sort -->
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('appointments.index', $baseQuery) }}"
                    class="{{ $pillBase }} {{ $status === '' ? 'bg-teal-700 text-white border-teal-700' : 'bg-white text-slate-600 border-slate-200 hover:border-teal-400' }}">
                    All Visits
                </a>
                <a href="{{ route('appointments.index', array_merge($baseQuery, ['status' => 'confirmed'])) }}"
                    class="{{ $pillBase }} {{ $status === 'confirmed' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-slate-600 border-slate-200 hover:border-emerald-400' }}">
                    Confirmed
                </a>
                <a href="{{ route('appointments.index', array_merge($baseQuery, ['status' => 'completed'])) }}"
                    class="{{ $pillBase }} {{ $status === 'completed' ? 'bg-blue-600 text-white border-blue-600' : 'bg-white text-slate-600 border-slate-200 hover:border-blue-400' }}">
                    Completed
                </a>
                <a href="{{ route('appointments.index', array_merge($baseQuery, ['status' => 'cancelled'])) }}"
                    class="{{ $pillBase }} {{ $status === 'cancelled' ? 'bg-rose-600 text-white border-rose-600' : 'bg-white text-slate-600 border-slate-200 hover:border-rose-400' }}">
                    Cancelled
                </a>
            </div>

            <form method="GET" action="{{ route('appointments.index') }}" class="flex flex-wrap sm:flex-nowrap items-center gap-2">
                @if ($status !== '')
                    <input type="hidden" name="status" value="{{ $status }}">
                @endif
                <input type="hidden" name="dir" value="{{ $dir }}">
                <input type="text" name="search" value="{{ $search }}"
                    placeholder="Search doctor or hospital..."
                    class="w-full sm:w-52 rounded-full border border-slate-200 bg-white px-4 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-600">
                <select name="consultation_type" onchange="this.form.submit()"
                    class="rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-teal-600">
                    <option value="">Any Mode</option>
                    <option value="in_person" @selected($consultationType === 'in_person')>In-Clinic</option>
                    <option value="online_consult" @selected($consultationType === 'online_consult')>Online</option>
                </select>
                <select name="sort" aria-label="Sort visits"
                    onchange="const d = this.form.querySelector('input[name=dir]'); if (d) d.value = ['specialist','mode','status'].includes(this.value) ? 'asc' : 'desc'; this.form.submit();"
                    class="rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-teal-600">
                    <option value="schedule" @selected($patientSort === 'schedule')>Sort: Date</option>
                    <option value="specialist" @selected($patientSort === 'specialist')>Sort: Specialist</option>
                    <option value="status" @selected($patientSort === 'status')>Sort: Status</option>
                    <option value="mode" @selected($patientSort === 'mode')>Sort: Mode</option>
                    <option value="id" @selected($patientSort === 'id')>Sort: Booking #</option>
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

        @if ($appointments->isEmpty())
            <div class="bg-white rounded-3xl border border-slate-100 shadow-sm p-10 text-center">
                <p class="text-base font-semibold text-slate-800">No visits found</p>
                <p class="text-sm text-slate-500 mt-1">Try switching status tabs or book your next consultation.</p>
                <a href="{{ route('appointments.create') }}"
                    class="inline-block mt-4 px-5 py-2.5 rounded-2xl text-sm font-semibold bg-teal-700 text-white hover:bg-teal-800 transition">
                    + Book Specialist
                </a>
            </div>
        @else
            <!-- Upcoming Visits Section -->
            @if ($upcomingVisits->isNotEmpty())
                <section class="space-y-3">
                    <h2 class="text-sm font-bold uppercase tracking-wider text-teal-800">
                        Upcoming Visits ({{ $upcomingVisits->count() }})
                    </h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach ($upcomingVisits as $visit)
                            @php
                                $visitDate = \Carbon\Carbon::parse($visit->appointment_date);
                                $isOnline = $visit->consultation_type === 'online_consult';
                            @endphp
                            <div class="bg-white rounded-3xl border {{ $isOnline ? 'border-indigo-200' : 'border-teal-200' }} shadow-sm p-5 flex flex-col justify-between gap-4">
                                <div class="flex items-start gap-4">
                                    <!-- Calendar Date Badge -->
                                    <div class="shrink-0 w-16 rounded-2xl {{ $isOnline ? 'bg-indigo-600' : 'bg-teal-700' }} text-white text-center py-2.5">
                                        <p class="text-[10px] font-bold uppercase tracking-wider opacity-85">{{ $visitDate->format('M') }}</p>
                                        <p class="text-2xl font-extrabold leading-none my-0.5">{{ $visitDate->format('d') }}</p>
                                        <p class="text-[10px] font-medium opacity-85">{{ $visitDate->format('D') }}</p>
                                    </div>

                                    <!-- Details -->
                                    <div class="flex-1 min-w-0">
                                        <div class="flex flex-wrap items-center gap-2 mb-1">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $isOnline ? 'bg-indigo-50 text-indigo-700' : 'bg-teal-50 text-teal-800' }}">
                                                {{ $isOnline ? 'Online Consult' : 'Face-to-Face' }}
                                            </span>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700">
                                                Confirmed
                                            </span>
                                        </div>
                                        <h3 class="text-lg font-bold text-slate-900 truncate">{{ $visit->specialist->name }}</h3>
                                        <p class="text-xs font-medium text-slate-600">{{ $visit->specialist->specialty }}</p>
                                        <p class="text-xs text-slate-500 mt-2">
                                            {{ \App\Models\Appointment::slotLabel($visit->appointment_time) }}
- {{ $visit->specialist->hospital_name }}
                                            @if (!$isOnline && $visit->specialist->wing_location)
                                                ({{ $visit->specialist->wing_location }})
                                            @endif
                                        </p>
                                    </div>
                                </div>

                                @if ($isOnline)
                                    @if ($visit->meet_link)
                                        <a href="{{ $visit->meet_link }}" target="_blank" rel="noopener noreferrer"
                                            class="w-full inline-flex items-center justify-center px-4 py-2.5 rounded-2xl text-sm font-semibold bg-indigo-600 hover:bg-indigo-700 text-white transition">
                                            Join Google Meet ↗
                                        </a>
                                    @else
                                        <div class="rounded-2xl bg-indigo-50 px-3.5 py-2 text-xs text-indigo-800">
                                            Video call link will appear here once assigned by the clinic.
                                        </div>
                                    @endif
                                @endif

                                <!-- Card Actions -->
                                <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                                    <a href="{{ route('appointments.show', $visit) }}"
                                        class="text-xs font-semibold text-teal-800 hover:underline">
                                        View Details →
                                    </a>
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('appointments.edit', $visit) }}"
                                            class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200 transition">
                                            Reschedule
                                        </a>
                                        <form method="POST" action="{{ route('appointments.cancel', $visit) }}"
                                            onsubmit="return confirm('Cancel your visit with {{ addslashes($visit->specialist->name) }}?');">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-rose-50 text-rose-700 hover:bg-rose-100 transition">
                                                Cancel
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            <!-- Past & Cancelled Visits Section -->
            @if ($pastVisits->isNotEmpty())
                <section class="space-y-3 pt-2">
                    <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500">
                        Past &amp; Cancelled ({{ $pastVisits->count() }})
                    </h2>
                    <div class="space-y-2.5">
                        @foreach ($pastVisits as $visit)
                            <div class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                <div class="flex items-center gap-3.5 min-w-0">
                                    <div class="shrink-0 w-12 h-12 rounded-xl bg-slate-100 text-slate-600 flex flex-col items-center justify-center leading-tight">
                                        <span class="text-[10px] font-bold uppercase">{{ \Carbon\Carbon::parse($visit->appointment_date)->format('M') }}</span>
                                        <span class="text-base font-bold">{{ \Carbon\Carbon::parse($visit->appointment_date)->format('d') }}</span>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-semibold text-slate-800 truncate">{{ $visit->specialist->name }}</p>
                                        <p class="text-xs text-slate-500 truncate">
                                            {{ $visit->specialist->specialty }} • {{ $visit->specialist->hospital_name }}
                                            {{ \App\Models\Appointment::slotLabel($visit->appointment_time) }}
                                        </p>
                                    </div>
                                </div>

                                <div class="flex items-center justify-between sm:justify-end gap-3 shrink-0">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border {{ $statusStyles[$visit->status] ?? 'bg-slate-100 text-slate-700 border-slate-200' }}">
                                        {{ ucfirst($visit->status) }}
                                    </span>
                                    <a href="{{ route('appointments.show', $visit) }}"
                                        class="px-3 py-1.5 rounded-xl text-xs font-semibold border border-slate-200 text-slate-700 hover:bg-slate-50 transition">
                                        View Summary
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($appointments->hasPages())
                <div class="pt-2">
                    {{ $appointments->links() }}
                </div>
            @endif
        @endif
    @endif
@endsection