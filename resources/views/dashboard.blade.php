@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    @if ($isAdmin)
        {{-- ==================== ADMIN: OPERATIONS DASHBOARD ==================== --}}
        <div class="rounded-3xl bg-slate-900 dark:bg-gradient-to-br dark:from-slate-800 dark:to-slate-900 dark:border dark:border-slate-700/80 text-white p-6 sm:p-7 shadow-sm flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                    Uniqare Operations Center &bull; {{ $nowMyt->format('l, d M Y • h:i A') }} MYT
                </p>
                <h1 class="text-2xl sm:text-3xl font-bold mt-1">{{ $greeting }}, {{ $user->full_name }}</h1>
                <p class="text-sm text-slate-300 mt-1">
                    Live overview across patients, consultations, clinical alerts, and pharmacy inventory.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('records.create') }}"
                    class="px-4 py-2.5 rounded-xl text-xs font-semibold bg-white text-slate-900 hover:bg-slate-100 dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-white transition">
                    + Add Record
                </a>
                <a href="{{ route('pharmacy.admin.medications.create') }}"
                    class="px-4 py-2.5 rounded-xl text-xs font-semibold bg-teal-600 hover:bg-teal-500 text-white transition">
                    + Add Medicine
                </a>
                <form method="POST" action="{{ route('pharmacy.admin.automation.run') }}">
                    @csrf
                    <button type="submit"
                        class="px-4 py-2.5 rounded-xl text-xs font-semibold bg-indigo-600 hover:bg-indigo-500 text-white transition">
                        ▶ Run Automation
                    </button>
                </form>
            </div>
        </div>

        <!-- 6-Card Cross-Module KPI Strip -->
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3">
            <div class="bg-white rounded-2xl border border-slate-200 border-t-4 border-t-slate-900 p-4 shadow-sm">
                <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">Patients</p>
                <p class="text-2xl font-bold text-slate-900 mt-1">{{ $adminStats['patients'] }}</p>
                <p class="text-[11px] text-slate-400 mt-0.5">Registered</p>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 border-t-4 border-t-sky-500 p-4 shadow-sm">
                <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">Specialists</p>
                <p class="text-2xl font-bold text-sky-700 mt-1">{{ $adminStats['specialists'] }}</p>
                <p class="text-[11px] text-slate-400 mt-0.5">Active panel</p>
            </div>

            <a href="{{ route('appointments.index') }}"
                class="bg-white rounded-2xl border border-slate-200 border-t-4 border-t-teal-600 p-4 shadow-sm hover:shadow transition">
                <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">Appointments</p>
                <p class="text-2xl font-bold text-teal-700 mt-1">{{ $adminStats['appointments'] }}</p>
                <p class="text-[11px] text-slate-500 mt-0.5">{{ $adminStats['today_appointments'] }} today</p>
            </a>

            <a href="{{ route('records.index', $adminStats['flagged_records'] > 0 ? ['status_group' => 'flagged'] : []) }}"
                class="bg-white rounded-2xl border border-slate-200 border-t-4 border-t-rose-500 p-4 shadow-sm hover:shadow transition">
                <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">Health Records</p>
                <p class="text-2xl font-bold text-slate-900 mt-1">{{ $adminStats['health_records'] }}</p>
                <p class="text-[11px] font-semibold {{ $adminStats['flagged_records'] > 0 ? 'text-rose-600' : 'text-slate-400' }} mt-0.5">
                    {{ $adminStats['flagged_records'] }} flagged
                </p>
            </a>

            <a href="{{ route('pharmacy.index', ['tab' => 'orders']) }}"
                class="bg-white rounded-2xl border border-slate-200 border-t-4 border-t-emerald-500 p-4 shadow-sm hover:shadow transition">
                <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">Pharmacy Sales</p>
                <p class="text-xl font-bold text-emerald-700 mt-1">RM {{ number_format($adminStats['revenue'], 2) }}</p>
                <p class="text-[11px] text-slate-500 mt-0.5">{{ $adminStats['pending_orders'] }} active order(s)</p>
            </a>

            <a href="{{ route('pharmacy.index', ['tab' => 'inventory', 'stock' => $adminStats['out_of_stock'] > 0 ? 'out' : 'low']) }}"
                class="bg-white rounded-2xl border border-slate-200 border-t-4 border-t-amber-500 p-4 shadow-sm hover:shadow transition">
                <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">Stock Alerts</p>
                <p class="text-2xl font-bold {{ ($adminStats['low_stock'] + $adminStats['out_of_stock']) > 0 ? 'text-amber-700' : 'text-emerald-700' }} mt-1">
                    {{ $adminStats['low_stock'] + $adminStats['out_of_stock'] }}
                </p>
                <p class="text-[11px] text-slate-500 mt-0.5">
                    {{ $adminStats['out_of_stock'] }} out • {{ $adminStats['low_stock'] }} low
                </p>
            </a>
        </div>

        <!-- Admin Interactive Analytics Row (Chart.js) -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <!-- Left: 6-Month Pharmacy Revenue & Order Volume -->
            <div class="lg:col-span-2 bg-white rounded-3xl border border-slate-200 shadow-sm p-5 sm:p-6 space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Pharmacy Revenue &amp; Orders</h2>
                        <p class="text-xs text-slate-500">Last 6 months (excluding cancelled orders) • Hover bars for RM totals</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">
                        Total RM {{ number_format($adminStats['revenue'], 2) }}
                    </span>
                </div>

                <div class="relative h-64 w-full">
                    <canvas id="adminRevenueChart" aria-label="6-month pharmacy revenue and orders chart" role="img"></canvas>
                    <p id="adminRevenueFallback" class="hidden text-center text-xs text-slate-400 pt-24">
                        Charts require an active connection to load Chart.js.
                    </p>
                </div>
            </div>

            <!-- Right: Operational Breakdown Doughnut Switcher -->
            <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-5 sm:p-6 flex flex-col gap-4">
                <div class="space-y-3">
                    <div>
                        <h2 id="breakdownTitle" class="text-base font-bold text-slate-900">Inventory Stock Health</h2>
                        <p id="breakdownSubtitle" class="text-xs text-slate-500">Medication availability across catalog</p>
                    </div>

                    <div class="inline-flex rounded-xl bg-slate-100 p-1 gap-1 w-full">
                        <button type="button" data-breakdown-tab="stock"
                            class="flex-1 px-2.5 py-1.5 rounded-lg text-[11px] font-semibold transition bg-white text-slate-900 shadow-sm dark:bg-slate-700 dark:text-white">
                            Stock
                        </button>
                        <button type="button" data-breakdown-tab="orders"
                            class="flex-1 px-2.5 py-1.5 rounded-lg text-[11px] font-semibold transition text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white">
                            Orders
                        </button>
                        <button type="button" data-breakdown-tab="appointments"
                            class="flex-1 px-2.5 py-1.5 rounded-lg text-[11px] font-semibold transition text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white">
                            Visits
                        </button>
                    </div>
                </div>

                <div id="breakdownCanvasWrap" class="relative h-44 w-full flex items-center justify-center">
                    <canvas id="adminBreakdownChart" aria-label="Operational breakdown doughnut chart" role="img"></canvas>
                </div>
                <div id="breakdownEmpty" class="hidden h-44 rounded-2xl border border-dashed border-slate-200 bg-slate-50 flex items-center justify-center text-xs text-slate-400 text-center px-4">
                    No records recorded in this category yet.
                </div>

                <div id="breakdownLegend" class="space-y-1.5 text-xs pt-1 border-t border-slate-100"></div>
            </div>
        </div>

        <!-- Main Admin 2-Column Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <!-- Left: Operational Tables -->
            <div class="lg:col-span-2 space-y-5">
                <!-- Upcoming Appointments -->
                <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-2">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Upcoming Consultations</h2>
                            <p class="text-xs text-slate-500">Next confirmed &amp; pending patient bookings</p>
                        </div>
                        <a href="{{ route('appointments.index') }}" class="text-xs font-semibold text-slate-700 hover:text-slate-900">
                            Manage All →
                        </a>
                    </div>

                    @if ($upcomingAppointments->isEmpty())
                        <div class="p-8 text-center text-sm text-slate-500">
                            No upcoming consultations scheduled.
                        </div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse text-sm">
                                <thead class="bg-slate-50 text-[11px] font-semibold uppercase text-slate-500 border-b border-slate-100">
                                    <tr>
                                        <th class="px-5 py-2.5">Date / Slot</th>
                                        <th class="px-4 py-2.5">Patient</th>
                                        <th class="px-4 py-2.5">Specialist</th>
                                        <th class="px-4 py-2.5">Mode</th>
                                        <th class="px-5 py-2.5 text-right">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($upcomingAppointments as $apt)
                                        @php
                                            $aptPatient = $patientsById->get((int) $apt->patient_id);
                                        @endphp
                                        <tr class="hover:bg-slate-50 transition">
                                            <td class="px-5 py-3 whitespace-nowrap">
                                                <p class="font-semibold text-slate-900 text-xs">{{ \Carbon\Carbon::parse($apt->appointment_date)->format('d M Y') }}</p>
                                                <p class="text-[11px] text-slate-500">{{ \App\Models\Appointment::slotLabel($apt->appointment_time) }}</p>
                                            </td>
                                            <td class="px-4 py-3 text-xs font-medium text-slate-800 whitespace-nowrap">
                                                {{ $aptPatient?->full_name ?? 'Patient #' . $apt->patient_id }}
                                            </td>
                                            <td class="px-4 py-3">
                                                <p class="text-xs font-semibold text-slate-900">{{ $apt->specialist?->name ?? '—' }}</p>
                                                <p class="text-[11px] text-slate-500">{{ $apt->specialist?->specialty ?? '' }}</p>
                                            </td>
                                            <td class="px-4 py-3 text-[11px] text-slate-600 whitespace-nowrap">
                                                {{ $apt->consultation_type === 'online_consult' ? 'Online Consult' : 'Face-to-Face' }}
                                            </td>
                                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold border {{ $apt->status === 'confirmed' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-800 border-amber-200' }}">
                                                    {{ \Illuminate\Support\Str::headline($apt->status) }}
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                <!-- Recent Pharmacy Orders -->
                <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-2">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Recent Pharmacy Orders</h2>
                            <p class="text-xs text-slate-500">Latest checkout activity &amp; fulfillment status</p>
                        </div>
                        <a href="{{ route('pharmacy.index', ['tab' => 'orders']) }}" class="text-xs font-semibold text-slate-700 hover:text-slate-900">
                            Orders Console →
                        </a>
                    </div>

                    @if ($recentOrders->isEmpty())
                        <div class="p-8 text-center text-sm text-slate-500">
                            No pharmacy orders placed yet.
                        </div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse text-sm">
                                <thead class="bg-slate-50 text-[11px] font-semibold uppercase text-slate-500 border-b border-slate-100">
                                    <tr>
                                        <th class="px-5 py-2.5">Ref</th>
                                        <th class="px-4 py-2.5">Patient</th>
                                        <th class="px-4 py-2.5">Total</th>
                                        <th class="px-4 py-2.5">Status</th>
                                        <th class="px-5 py-2.5 text-right">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($recentOrders as $order)
                                        @php $sMeta = \App\Models\PharmacyOrder::statusMeta($order->status); @endphp
                                        <tr class="hover:bg-slate-50 transition">
                                            <td class="px-5 py-3 whitespace-nowrap">
                                                <p class="font-mono text-xs font-bold text-slate-900">{{ $order->referenceNumber() }}</p>
                                                <p class="text-[11px] text-slate-400">{{ $order->created_at?->format('d M, h:i A') }}</p>
                                            </td>
                                            <td class="px-4 py-3">
                                                <p class="text-xs font-semibold text-slate-800">{{ $order->user?->full_name ?? 'User #' . $order->user_id }}</p>
                                                <p class="text-[11px] text-slate-500">{{ $order->deliveryLabel() }}</p>
                                            </td>
                                            <td class="px-4 py-3 text-xs font-bold text-slate-900 whitespace-nowrap">
                                                RM {{ number_format($order->total_amount, 2) }}
                                            </td>
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold border {{ $sMeta['badge_class'] }}">
                                                    {{ $sMeta['label'] }}
                                                </span>
                                            </td>
                                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                                <a href="{{ route('pharmacy.orders.show', $order) }}"
                                                    class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700">
                                                    View
                                                </a>
                                                <a href="{{ route('pharmacy.orders.pdf', $order) }}"
                                                    class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-rose-50 hover:bg-rose-100 text-rose-700 ml-1">
                                                    PDF
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Right: Alerts & Automation -->
            <div class="space-y-5">
                <!-- Clinical Attention Needed -->
                <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-5 space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-bold text-slate-900">Clinical Alerts</h2>
                        <a href="{{ route('records.index', ['status_group' => 'flagged']) }}" class="text-[11px] font-semibold text-rose-600 hover:underline">
                            Flagged Records
                        </a>
                    </div>

                    @if ($flaggedVitals->isEmpty() && $flaggedRecords->isEmpty())
                        <div class="rounded-2xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-xs text-emerald-800">
                            All latest patient vitals and records are currently within normal thresholds.
                        </div>
                    @else
                        <div class="space-y-2.5">
                            @foreach ($flaggedVitals as $fv)
                                <div class="rounded-2xl border border-rose-200 bg-rose-50/60 p-3 text-xs space-y-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="font-bold text-slate-900 truncate">{{ $fv['patient']->full_name }}</p>
                                        <a href="{{ route('vitals.patient', $fv['patient']) }}" class="text-[11px] font-semibold text-rose-700 hover:underline shrink-0">
                                            Trend →
                                        </a>
                                    </div>
                                    <p class="text-rose-800">
                                        @if (! empty($fv['bp']['flagged']) && $fv['vital']->systolic_bp !== null)
                                            BP {{ $fv['vital']->systolic_bp }}/{{ $fv['vital']->diastolic_bp }} mmHg ({{ $fv['bp']['label'] }})
                                        @endif
                                        @if (! empty($fv['bp']['flagged']) && ! empty($fv['bmi']['flagged'])) • @endif
                                        @if (! empty($fv['bmi']['flagged']) && $fv['vital']->bmi_value !== null)
                                            BMI {{ number_format($fv['vital']->bmi_value, 1) }} ({{ $fv['bmi']['label'] }})
                                        @endif
                                    </p>
                                </div>
                            @endforeach

                            @foreach ($flaggedRecords as $fr)
                                <div class="rounded-2xl border border-amber-200 bg-amber-50/60 p-3 text-xs space-y-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="font-bold text-slate-900 truncate">{{ $fr->title }}</p>
                                        <a href="{{ route('records.show', $fr) }}" class="text-[11px] font-semibold text-amber-800 hover:underline shrink-0">
                                            Open →
                                        </a>
                                    </div>
                                    <p class="text-amber-900">
                                        {{ $fr->patient?->full_name ?? 'Patient' }} • {{ $fr->result_status }}
                                    </p>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- Inventory Low-Stock Alerts -->
                <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-bold text-slate-900">Low-Stock Watchlist</h2>
                        <a href="{{ route('pharmacy.index', ['tab' => 'inventory', 'stock' => 'low']) }}" class="text-[11px] font-semibold text-slate-600 hover:underline">
                            Inventory →
                        </a>
                    </div>

                    @if ($lowStockMeds->isEmpty())
                        <div class="rounded-2xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-xs text-emerald-800">
                            Every medication is stocked above {{ \App\Models\Medication::LOW_STOCK_THRESHOLD }} units.
                        </div>
                    @else
                        <div class="space-y-2">
                            @foreach ($lowStockMeds as $med)
                                @php $sm = $med->stockMeta(); @endphp
                                <div class="flex items-center justify-between gap-2 rounded-xl border border-slate-100 bg-slate-50 px-3 py-2">
                                    <div class="min-w-0">
                                        <p class="text-xs font-semibold text-slate-900 truncate">{{ $med->name }}</p>
                                        <span class="inline-flex mt-0.5 px-2 py-0.5 rounded-full text-[10px] font-semibold border {{ $sm['badge_class'] }}">
                                            {{ $sm['label'] }}
                                        </span>
                                    </div>
                                    <form method="POST" action="{{ route('pharmacy.admin.medications.restock', $med) }}" class="shrink-0">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                            class="px-2.5 py-1.5 rounded-lg text-[11px] font-semibold bg-emerald-600 hover:bg-emerald-700 text-white transition">
                                            +20
                                        </button>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- Latest Pharmacy Automation Run -->
                <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-bold text-slate-900">Automation Status</h2>
                        <a href="{{ route('pharmacy.index', ['tab' => 'automation']) }}" class="text-[11px] font-semibold text-indigo-600 hover:underline">
                            Full Log →
                        </a>
                    </div>

                    @if ($latestAutomationLog)
                        <div class="rounded-2xl bg-slate-50 border border-slate-100 p-3 text-xs space-y-1">
                            <div class="flex justify-between font-semibold text-slate-700">
                                <span>{{ strtoupper($latestAutomationLog['trigger']) }}</span>
                                <span class="text-slate-400">{{ $latestAutomationLog['timestamp'] }}</span>
                            </div>
                            @foreach ($latestAutomationLog['notes'] as $note)
                                <p class="text-slate-600">• {{ $note }}</p>
                            @endforeach
                        </div>
                    @else
                        <p class="text-xs text-slate-400">No automation runs logged yet. Click <strong>Run Automation</strong> above to execute.</p>
                    @endif
                </div>
            </div>
        </div>
    @else
        {{-- ==================== PATIENT: PERSONAL HEALTH DASHBOARD ==================== --}}
        @php
            $allergiesRaw = trim((string) ($user->allergies ?? ''));
            $hasAllergies = $allergiesRaw !== '' && ! in_array(strtolower($allergiesRaw), ['none', 'nil', 'n/a', 'no', 'none recorded', 'no known allergies'], true);
            $bpBadgeClass = $bpMeta
                ? ($bpMeta['badge_class'] ?? (! empty($bpMeta['flagged']) ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200'))
                : '';
            $bmiBadgeClass = $bmiMeta
                ? ($bmiMeta['badge_class'] ?? (! empty($bmiMeta['flagged']) ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200'))
                : '';
        @endphp

        <!-- Hero Banner -->
        <div class="rounded-3xl bg-gradient-to-br from-teal-700 via-teal-700 to-teal-900 dark:from-teal-800 dark:via-teal-900 dark:to-slate-900 dark:border dark:border-teal-700/40 text-white p-6 sm:p-7 shadow-sm space-y-5">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-teal-200">
                        Uniqare Personal Care Hub &bull; {{ $nowMyt->format('l, d M Y') }}
                    </p>
                    <h1 class="text-2xl sm:text-3xl font-bold mt-1">{{ $greeting }}, {{ $user->full_name }}</h1>
                    <div class="flex flex-wrap items-center gap-2 mt-2.5 text-xs">
                        <span class="px-3 py-1 rounded-full bg-white/15 text-white font-semibold">
                            Blood Type: {{ $user->blood_type ?? 'Not set' }}
                        </span>
                        <span class="px-3 py-1 rounded-full font-semibold {{ $hasAllergies ? 'bg-rose-500/90 text-white' : 'bg-white/15 text-teal-50' }}">
                            {{ $hasAllergies ? 'Allergy: ' . $allergiesRaw : 'Allergies: None recorded' }}
                        </span>
                        <a href="{{ route('pharmacy.index') }}" class="px-3 py-1 rounded-full bg-amber-400 text-amber-950 font-bold hover:bg-amber-300 transition">
                            {{ number_format($user->wellness_points ?? 0) }} Wellness Pts
                        </a>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('appointments.create') }}"
                        class="px-4 py-2.5 rounded-2xl text-xs font-bold bg-white text-teal-900 hover:bg-teal-50 dark:bg-white dark:text-teal-900 dark:hover:bg-teal-50 transition">
                        + Book Appointment
                    </a>
                    <a href="{{ route('vitals.create') }}"
                        class="px-4 py-2.5 rounded-2xl text-xs font-semibold bg-teal-600/80 border border-teal-400/50 text-white hover:bg-teal-600 transition">
                        + Log Vitals
                    </a>
                    <a href="{{ route('records.summary-pdf') }}"
                        class="px-4 py-2.5 rounded-2xl text-xs font-semibold bg-slate-900 text-white hover:bg-slate-800 dark:bg-slate-800 dark:hover:bg-slate-700 dark:border dark:border-slate-600/60 transition">
                        ↓ Summary PDF
                    </a>
                    <a href="{{ route('pharmacy.index') }}"
                        class="px-4 py-2.5 rounded-2xl text-xs font-semibold bg-white/15 border border-white/25 text-white hover:bg-white/25 transition inline-flex items-center gap-1.5">
                        E-Pharmacy
                        @if ($cartCount > 0)
                            <span class="px-1.5 py-0.5 rounded-full bg-amber-400 text-amber-950 text-[10px] font-extrabold">{{ $cartCount }}</span>
                        @endif
                    </a>
                </div>
            </div>
        </div>

        <!-- Refill Reminder Banner -->
        @if ($refillOrder)
            <div class="rounded-3xl border border-amber-300 bg-amber-50 p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-amber-800">Auto Refill Reminder</p>
                    <p class="text-sm font-semibold text-amber-950 mt-0.5">
                        Your completed order {{ $refillOrder->referenceNumber() }} ({{ $refillOrder->created_at?->format('d M Y') }}) may be due for a refill.
                    </p>
                </div>
                <form method="POST" action="{{ route('pharmacy.orders.reorder', $refillOrder) }}">
                    @csrf
                    <button type="submit"
                        class="px-4 py-2 rounded-xl text-xs font-bold bg-amber-600 hover:bg-amber-700 text-white transition">
                        Reorder All Items →
                    </button>
                </form>
            </div>
        @endif

        <!-- 4-Module KPI Snapshot Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- Next Appointment -->
            <a href="{{ route('appointments.index') }}"
                class="bg-white rounded-3xl border border-slate-200 shadow-sm p-5 hover:border-teal-300 transition flex flex-col justify-between gap-2">
                <div class="flex items-center justify-between">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-teal-700">Next Visit</p>
                    <span class="text-[11px] font-semibold text-slate-400">{{ $totalAppointmentsCount }} upcoming</span>
                </div>
                @if ($nextAppointment)
                    <div>
                        <p class="text-lg font-extrabold text-slate-900">
                            {{ \Carbon\Carbon::parse($nextAppointment->appointment_date)->format('d M Y') }}
                        </p>
                        <p class="text-xs text-slate-600 mt-0.5">
                            {{ \App\Models\Appointment::slotLabel($nextAppointment->appointment_time) }}
                        </p>
                        <p class="text-xs font-semibold text-teal-800 mt-1 truncate">
                            {{ $nextAppointment->specialist?->name ?? 'Specialist' }}
                        </p>
                    </div>
                @else
                    <div>
                        <p class="text-base font-bold text-slate-800">No upcoming visit</p>
                        <p class="text-xs text-teal-700 font-semibold mt-1">Tap to book a 2-hour slot →</p>
                    </div>
                @endif
            </a>

            <!-- Latest BP -->
            <a href="{{ route('vitals.index') }}"
                class="bg-white rounded-3xl border border-slate-200 shadow-sm p-5 hover:border-teal-300 transition flex flex-col justify-between gap-2">
                <div class="flex items-center justify-between">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-sky-700">Blood Pressure</p>
                    <span class="text-[11px] text-slate-400">{{ $latestVital?->recorded_at?->format('d M') ?? '—' }}</span>
                </div>
                @if ($latestVital && $latestVital->systolic_bp !== null)
                    <div>
                        <p class="text-2xl font-extrabold text-slate-900">
                            {{ $latestVital->systolic_bp }}/{{ $latestVital->diastolic_bp }}
                            <span class="text-xs font-medium text-slate-500">mmHg</span>
                        </p>
                        <span class="inline-flex mt-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-semibold border {{ $bpBadgeClass }}">
                            {{ $bpMeta['label'] }}
                        </span>
                    </div>
                @else
                    <div>
                        <p class="text-base font-bold text-slate-800">No BP logged</p>
                        <p class="text-xs text-teal-700 font-semibold mt-1">Log today's reading →</p>
                    </div>
                @endif
            </a>

            <!-- Latest BMI (Malaysian MOH CPG) -->
            <a href="{{ route('vitals.index') }}"
                class="bg-white rounded-3xl border border-slate-200 shadow-sm p-5 hover:border-teal-300 transition flex flex-col justify-between gap-2">
                <div class="flex items-center justify-between">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-indigo-700">BMI (MY CPG)</p>
                    <span class="text-[11px] text-slate-400">
                        {{ $latestVital?->weight_kg !== null ? number_format($latestVital->weight_kg, 1) . ' kg' : '—' }}
                    </span>
                </div>
                @if ($latestVital && $latestVital->bmi_value !== null)
                    <div>
                        <p class="text-2xl font-extrabold text-slate-900">
                            {{ number_format($latestVital->bmi_value, 1) }}
                            <span class="text-xs font-medium text-slate-500">kg/m²</span>
                        </p>
                        <div class="flex flex-wrap items-center gap-1.5 mt-1.5">
                            <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-semibold border {{ $bmiBadgeClass }}">
                                {{ $bmiMeta['label'] }}
                            </span>
                            @if ($healthyRange)
                                <span class="text-[10px] text-slate-400">Ideal {{ $healthyRange['min'] }}–{{ $healthyRange['max'] }} kg</span>
                            @endif
                        </div>
                    </div>
                @else
                    <div>
                        <p class="text-base font-bold text-slate-800">No BMI recorded</p>
                        <p class="text-xs text-teal-700 font-semibold mt-1">Enter height &amp; weight →</p>
                    </div>
                @endif
            </a>

            <!-- Records & Pharmacy Snapshot -->
            <a href="{{ route('records.index') }}"
                class="bg-white rounded-3xl border border-slate-200 shadow-sm p-5 hover:border-teal-300 transition flex flex-col justify-between gap-2">
                <div class="flex items-center justify-between">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-purple-700">Wallet &amp; Orders</p>
                    <span class="text-[11px] text-slate-400">Live sync</span>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <p class="text-2xl font-extrabold text-slate-900">{{ $totalRecordsCount }}</p>
                        <p class="text-[11px] text-slate-500">Health records</p>
                    </div>
                    <div class="border-l border-slate-100 pl-3">
                        <p class="text-2xl font-extrabold text-teal-700">{{ $activeOrdersCount }}</p>
                        <p class="text-[11px] text-slate-500">Active orders</p>
                    </div>
                </div>
            </a>
        </div>

        <!-- Main Patient 2-Column Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <!-- Left Column (Wider) -->
            <div class="lg:col-span-2 space-y-5">
                <!-- Interactive Chart.js Health Trends Card -->
                <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-5 sm:p-6 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 id="patientTrendTitle" class="text-base font-bold text-slate-900">Blood Pressure Trend</h2>
                            <p id="patientTrendSubtitle" class="text-xs text-slate-500">
                                Last {{ $bpSeries->count() }} recorded reading(s) • Hover points for exact timestamps
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <div class="inline-flex rounded-xl bg-slate-100 p-1 gap-1">
                                <button type="button" data-trend-tab="bp"
                                    class="px-3 py-1 rounded-lg text-[11px] font-semibold transition bg-white text-teal-800 shadow-sm dark:bg-slate-700 dark:text-teal-300">
                                    Blood Pressure
                                </button>
                                <button type="button" data-trend-tab="bmi"
                                    class="px-3 py-1 rounded-lg text-[11px] font-semibold transition text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white">
                                    BMI &amp; Weight
                                </button>
                            </div>
                            <a href="{{ route('vitals.create') }}"
                                class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-teal-50 text-teal-800 hover:bg-teal-100 transition">
                                + Log
                            </a>
                            <a href="{{ route('vitals.index') }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900">
                                History →
                            </a>
                        </div>
                    </div>

                    <div id="patientChartWrap" class="relative h-64 w-full">
                        <canvas id="patientTrendChart" aria-label="Interactive vital signs trend chart" role="img"></canvas>
                        <p id="patientChartFallback" class="hidden text-center text-xs text-slate-400 pt-24">
                            Charts require an active connection to load Chart.js.
                        </p>
                    </div>

                    <div id="patientChartEmpty" class="hidden rounded-2xl bg-slate-50 border border-dashed border-slate-200 p-8 text-center text-xs text-slate-500">
                        Log at least <strong id="patientEmptyRequirement">2 blood pressure readings</strong> to unlock your interactive trend chart.
                    </div>

                    @if ($latestVital?->symptoms_feeling)
                        <p class="text-xs text-slate-600 bg-slate-50 rounded-xl px-3.5 py-2 border border-slate-100">
                            <strong class="text-slate-700">Latest symptom note:</strong> {{ $latestVital->symptoms_feeling }}
                        </p>
                    @endif
                </div>

                <!-- Recent Health Records -->
                <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Recent Health Records</h2>
                            <p class="text-xs text-slate-500">Verified clinic screenings, lab reports &amp; RTK self-tests</p>
                        </div>
                        <div class="flex items-center gap-2">
                            @if ($canLogSelfTest)
                                <a href="{{ route('records.create') }}"
                                    class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-teal-50 text-teal-800 hover:bg-teal-100 transition">
                                    + Log RTK
                                </a>
                            @endif
                            <a href="{{ route('records.index') }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900">
                                View Wallet →
                            </a>
                        </div>
                    </div>

                    @if ($recentRecords->isEmpty())
                        <div class="p-8 text-center text-sm text-slate-500">
                            No health records in your wallet yet.
                        </div>
                    @else
                        <div class="divide-y divide-slate-100">
                            @foreach ($recentRecords as $rec)
                                @php
                                    $tMeta = \App\Models\HealthRecord::typeMeta($rec->record_type);
                                    $sMeta = \App\Models\HealthRecord::classifyStatus($rec->result_status);
                                @endphp
                                <div class="px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-slate-50 transition">
                                    <div class="min-w-0 space-y-1">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold border {{ $tMeta['badge_class'] }}">
                                                {{ $tMeta['label'] }}
                                            </span>
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold border {{ $sMeta['badge_class'] }}">
                                                {{ $sMeta['label'] }}
                                            </span>
                                        </div>
                                        <a href="{{ route('records.show', $rec) }}" class="block text-sm font-bold text-slate-900 hover:text-teal-800 truncate">
                                            {{ $rec->title }}
                                        </a>
                                        <p class="text-[11px] text-slate-500">
                                            {{ $rec->record_date?->format('d M Y') }} • {{ $rec->specialist?->name ?? 'Self-Logged' }}
                                        </p>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <a href="{{ route('records.pdf', $rec) }}"
                                            class="px-3 py-1.5 rounded-xl text-[11px] font-semibold bg-slate-900 text-white hover:bg-slate-800 dark:bg-slate-700 dark:hover:bg-slate-600 transition">
                                            PDF Slip ↓
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <!-- Right Column -->
            <div class="space-y-5">
                <!-- Latest Pharmacy Order Tracker -->
                <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-bold text-slate-900">Pharmacy Order</h2>
                        <a href="{{ route('pharmacy.orders') }}" class="text-[11px] font-semibold text-teal-700 hover:underline">
                            My Orders →
                        </a>
                    </div>

                    @if ($latestOrder)
                        @php
                            $os = \App\Models\PharmacyOrder::statusMeta($latestOrder->status);
                            $stage = $os['stage'];
                        @endphp
                        <div class="rounded-2xl bg-slate-50 border border-slate-100 p-4 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-xs font-bold text-slate-900">{{ $latestOrder->referenceNumber() }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold border {{ $os['badge_class'] }}">
                                    {{ $os['label'] }}
                                </span>
                            </div>

                            @if ($stage >= 1)
                                <div class="grid grid-cols-4 gap-1.5">
                                    @for ($step = 1; $step <= 4; $step++)
                                        <div class="h-1.5 rounded-full {{ $stage >= $step ? 'bg-teal-600' : 'bg-slate-200' }}"></div>
                                    @endfor
                                </div>
                            @endif

                            <div class="flex items-end justify-between">
                                <div class="text-xs text-slate-500">
                                    <p>{{ $latestOrder->items->sum('quantity') }} item(s) • {{ $latestOrder->deliveryLabel() }}</p>
                                    <p class="text-sm font-extrabold text-slate-900 mt-0.5">RM {{ number_format($latestOrder->total_amount, 2) }}</p>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <a href="{{ route('pharmacy.orders.pdf', $latestOrder) }}"
                                        class="px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-rose-50 text-rose-700 hover:bg-rose-100">
                                        PDF
                                    </a>
                                    <a href="{{ route('pharmacy.orders.show', $latestOrder) }}"
                                        class="px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-slate-900 text-white hover:bg-slate-800 dark:bg-slate-700 dark:hover:bg-slate-600">
                                        Track
                                    </a>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="rounded-2xl bg-slate-50 border border-dashed border-slate-200 p-4 text-xs text-slate-500 text-center space-y-2">
                            <p>No pharmacy orders yet.</p>
                            <a href="{{ route('pharmacy.index') }}" class="inline-block font-semibold text-teal-700 hover:underline">
                                Browse E-Pharmacy →
                            </a>
                        </div>
                    @endif

                    @if ($smartSuggestions['medications']->isNotEmpty())
                        <div class="rounded-2xl bg-teal-50 border border-teal-200 p-3 space-y-2">
                            <p class="text-[10px] font-bold uppercase tracking-wide text-teal-800">
                                Suggested ({{ implode(' • ', $smartSuggestions['reasons']) }})
                            </p>
                            @foreach ($smartSuggestions['medications'] as $sug)
                                <div class="flex items-center justify-between gap-2 text-xs">
                                    <span class="font-medium text-teal-950 truncate">{{ $sug->name }}</span>
                                    <span class="font-bold text-teal-800 shrink-0">RM {{ number_format($sug->price, 2) }}</span>
                                </div>
                            @endforeach
                            <a href="{{ route('pharmacy.index') }}" class="block text-[11px] font-semibold text-teal-800 hover:underline">
                                View in E-Pharmacy →
                            </a>
                        </div>
                    @endif
                </div>

                <!-- Upcoming Visits List -->
                <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-bold text-slate-900">Upcoming Appointments</h2>
                        <a href="{{ route('appointments.index') }}" class="text-[11px] font-semibold text-teal-700 hover:underline">
                            See All →
                        </a>
                    </div>

                    @if ($upcomingAppointments->isEmpty())
                        <p class="text-xs text-slate-500">No upcoming visits booked.</p>
                    @else
                        <div class="space-y-2.5">
                            @foreach ($upcomingAppointments as $apt)
                                <a href="{{ route('appointments.show', $apt) }}"
                                    class="block rounded-2xl border border-slate-100 bg-slate-50 hover:border-teal-300 p-3 transition">
                                    <div class="flex items-center justify-between text-xs">
                                        <span class="font-bold text-slate-900">{{ \Carbon\Carbon::parse($apt->appointment_date)->format('d M Y') }}</span>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-teal-100 text-teal-800">
                                            {{ $apt->consultation_type === 'online_consult' ? 'Online' : 'In-Person' }}
                                        </span>
                                    </div>
                                    <p class="text-xs font-medium text-slate-800 mt-1">{{ $apt->specialist?->name ?? 'Specialist' }}</p>
                                    <p class="text-[11px] text-slate-500">{{ \App\Models\Appointment::slotLabel($apt->appointment_time) }}</p>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- Emergency Medical Card -->
                <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-bold text-slate-900">Medical ID Snapshot</h2>
                        <a href="{{ route('profile.edit') }}" class="text-[11px] font-semibold text-teal-700 hover:underline">
                            Edit →
                        </a>
                    </div>
                    <div class="space-y-2 text-xs">
                        <div class="flex justify-between gap-2 py-1 border-b border-slate-100">
                            <span class="text-slate-500">Blood Type</span>
                            <span class="font-bold text-slate-900">{{ $user->blood_type ?? 'Not set' }}</span>
                        </div>
                        <div class="flex justify-between gap-2 py-1 border-b border-slate-100">
                            <span class="text-slate-500">Allergies</span>
                            <span class="font-semibold {{ $hasAllergies ? 'text-rose-700' : 'text-slate-700' }} text-right">
                                {{ $hasAllergies ? $allergiesRaw : 'None recorded' }}
                            </span>
                        </div>
                        <div class="flex justify-between gap-2 py-1">
                            <span class="text-slate-500">Emergency Contact</span>
                            <span class="font-semibold text-slate-900">{{ $user->emergency_contact_phone ?? 'Not set' }}</span>
                        </div>
                    </div>
                    <p class="text-[10px] text-slate-400">
                        Your listed allergies are automatically cross-checked during E-Pharmacy checkout.
                    </p>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
    (function () {
        function getPalette() {
            const dark = document.documentElement.classList.contains('dark');
            return {
                dark,
                grid: dark ? 'rgba(148, 163, 184, 0.14)' : '#f1f5f9',
                tick: dark ? '#94a3b8' : '#64748b',
                legend: dark ? '#cbd5e1' : '#334155',
                tooltipBg: dark ? '#1e293b' : '#0f172a',
                tooltipBorder: dark ? '#334155' : 'transparent',
                doughnutBorder: dark ? '#0f172a' : '#ffffff',
                teal: dark ? '#2dd4bf' : '#0f766e',
                tealBar: dark ? 'rgba(45, 212, 191, 0.85)' : 'rgba(15, 118, 110, 0.85)',
                tealBarHover: dark ? 'rgba(45, 212, 191, 1)' : 'rgba(15, 118, 110, 1)',
                tealFillTop: dark ? 'rgba(45, 212, 191, 0.25)' : 'rgba(15, 118, 110, 0.22)',
                tealFillBot: dark ? 'rgba(45, 212, 191, 0.01)' : 'rgba(15, 118, 110, 0.01)',
                sky: dark ? '#38bdf8' : '#0284c7',
                indigo: dark ? '#818cf8' : '#4f46e5',
                indigoFill: dark ? 'rgba(129, 140, 248, 0.18)' : 'rgba(79, 70, 229, 0.14)',
                indigoTick: dark ? '#a5b4fc' : '#6366f1',
                bpThresh: dark ? '#fb7185' : '#f43f5e',
                bpThreshText: dark ? '#fda4af' : '#be123c',
                bmiThresh: dark ? '#fbbf24' : '#f59e0b',
                bmiThreshText: dark ? '#fcd34d' : '#b45309',
                weightLine: dark ? '#2dd4bf' : '#0d9488',
            };
        }

        // Inline plugin for crisp dashed clinical threshold lines
        const thresholdLinePlugin = {
            id: 'uqThresholdLine',
            afterDatasetsDraw(chart) {
                const cfg = chart.options.plugins?.uqThresholdLine;
                if (!cfg || cfg.value === undefined) return;
                const yScale = chart.scales[cfg.scaleId || 'y'];
                if (!yScale) return;

                const yPos = yScale.getPixelForValue(cfg.value);
                if (yPos < chart.chartArea.top || yPos > chart.chartArea.bottom) return;

                const { ctx, chartArea: { left, right } } = chart;
                ctx.save();
                ctx.beginPath();
                ctx.setLineDash([5, 4]);
                ctx.strokeStyle = cfg.color || '#f43f5e';
                ctx.lineWidth = 1.5;
                ctx.moveTo(left, yPos);
                ctx.lineTo(right, yPos);
                ctx.stroke();

                if (cfg.label) {
                    ctx.setLineDash([]);
                    ctx.font = '600 10px ui-sans-serif, system-ui, sans-serif';
                    ctx.fillStyle = cfg.textColor || '#be123c';
                    ctx.textAlign = 'right';
                    ctx.fillText(cfg.label, right - 4, yPos - 5);
                }
                ctx.restore();
            }
        };

        @if ($isAdmin)
            const revenueData = @json($revenueChart);
            const breakdownData = @json($breakdownChart);

            if (typeof Chart === 'undefined') {
                const fb = document.getElementById('adminRevenueFallback');
                if (fb) fb.classList.remove('hidden');
                const rc = document.getElementById('adminRevenueChart');
                if (rc) rc.classList.add('hidden');
                return;
            }

            // 1. Admin Combo Bar + Line Chart
            const revCanvas = document.getElementById('adminRevenueChart');
            let revChart = null;

            function renderRevenueChart() {
                if (!revCanvas) return;
                const p = getPalette();
                const maxRev = Math.max(0, ...revenueData.revenue);
                const maxOrders = Math.max(0, ...revenueData.orders);

                if (revChart) {
                    revChart.destroy();
                    revChart = null;
                }

                revChart = new Chart(revCanvas, {
                    data: {
                        labels: revenueData.labels,
                        datasets: [
                            {
                                type: 'bar',
                                label: 'Revenue (RM)',
                                data: revenueData.revenue,
                                yAxisID: 'y',
                                backgroundColor: p.tealBar,
                                hoverBackgroundColor: p.tealBarHover,
                                borderRadius: 8,
                                maxBarThickness: 44,
                                order: 2,
                            },
                            {
                                type: 'line',
                                label: 'Orders',
                                data: revenueData.orders,
                                yAxisID: 'y1',
                                borderColor: p.indigo,
                                backgroundColor: p.indigo,
                                borderWidth: 2.5,
                                tension: 0.35,
                                pointRadius: 4,
                                pointHoverRadius: 6,
                                order: 1,
                            },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        plugins: {
                            legend: {
                                position: 'top',
                                align: 'end',
                                labels: { color: p.legend, boxWidth: 10, boxHeight: 10, usePointStyle: true, font: { size: 11, weight: '600' } },
                            },
                            tooltip: {
                                backgroundColor: p.tooltipBg,
                                borderColor: p.tooltipBorder,
                                borderWidth: p.dark ? 1 : 0,
                                padding: 10,
                                cornerRadius: 10,
                                callbacks: {
                                    label(ctx) {
                                        if (ctx.dataset.yAxisID === 'y') {
                                            return ` Revenue: RM ${Number(ctx.parsed.y).toFixed(2)}`;
                                        }
                                        return ` Orders: ${ctx.parsed.y}`;
                                    },
                                },
                            },
                        },
                        scales: {
                            x: { grid: { display: false }, ticks: { font: { size: 11 }, color: p.tick } },
                            y: {
                                type: 'linear',
                                position: 'left',
                                beginAtZero: true,
                                suggestedMax: maxRev === 0 ? 100 : undefined,
                                grid: { color: p.grid },
                                ticks: {
                                    font: { size: 11 },
                                    color: p.tick,
                                    callback: (val) => `RM ${val}`,
                                },
                            },
                            y1: {
                                type: 'linear',
                                position: 'right',
                                beginAtZero: true,
                                suggestedMax: maxOrders === 0 ? 5 : undefined,
                                grid: { drawOnChartArea: false },
                                ticks: {
                                    precision: 0,
                                    font: { size: 11 },
                                    color: p.indigoTick,
                                },
                            },
                        },
                    },
                });
            }

            // 2. Admin Operational Breakdown Doughnut Switcher
            const bdCanvas = document.getElementById('adminBreakdownChart');
            const bdWrap = document.getElementById('breakdownCanvasWrap');
            const bdEmpty = document.getElementById('breakdownEmpty');
            const bdLegend = document.getElementById('breakdownLegend');
            const bdTitle = document.getElementById('breakdownTitle');
            const bdSubtitle = document.getElementById('breakdownSubtitle');
            const bdTabs = document.querySelectorAll('[data-breakdown-tab]');
            let bdChart = null;
            let activeBreakdownKey = 'stock';

            function renderBreakdown(key) {
                activeBreakdownKey = key;
                const ds = breakdownData[key];
                if (!ds || !bdCanvas) return;
                const p = getPalette();

                bdTitle.textContent = ds.title;
                bdSubtitle.textContent = ds.subtitle;

                bdTabs.forEach((btn) => {
                    const active = btn.dataset.breakdownTab === key;
                    btn.className = active
                        ? 'flex-1 px-2.5 py-1.5 rounded-lg text-[11px] font-semibold transition bg-white text-slate-900 shadow-sm dark:bg-slate-700 dark:text-white'
                        : 'flex-1 px-2.5 py-1.5 rounded-lg text-[11px] font-semibold transition text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white';
                });

                const total = ds.values.reduce((acc, v) => acc + Number(v), 0);
                if (bdChart) {
                    bdChart.destroy();
                    bdChart = null;
                }

                bdLegend.innerHTML = '';

                if (total === 0) {
                    bdWrap.classList.add('hidden');
                    bdEmpty.classList.remove('hidden');
                    return;
                }

                bdEmpty.classList.add('hidden');
                bdWrap.classList.remove('hidden');

                bdChart = new Chart(bdCanvas, {
                    type: 'doughnut',
                    data: {
                        labels: ds.labels,
                        datasets: [{
                            data: ds.values,
                            backgroundColor: ds.colors,
                            borderWidth: 2,
                            borderColor: p.doughnutBorder,
                            hoverOffset: 5,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '66%',
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                backgroundColor: p.tooltipBg,
                                borderColor: p.tooltipBorder,
                                borderWidth: p.dark ? 1 : 0,
                                padding: 10,
                                cornerRadius: 10,
                                callbacks: {
                                    label(ctx) {
                                        const pct = total > 0 ? Math.round((ctx.parsed / total) * 100) : 0;
                                        return ` ${ctx.label}: ${ctx.parsed} (${pct}%)`;
                                    },
                                },
                            },
                        },
                    },
                });

                ds.labels.forEach((label, idx) => {
                    const val = Number(ds.values[idx] || 0);
                    const pct = total > 0 ? Math.round((val / total) * 100) : 0;
                    const row = document.createElement('div');
                    row.className = 'flex items-center justify-between gap-2';

                    const left = document.createElement('div');
                    left.className = 'flex items-center gap-2 min-w-0';
                    const dot = document.createElement('span');
                    dot.className = 'w-2.5 h-2.5 rounded-full shrink-0';
                    dot.style.backgroundColor = ds.colors[idx] || '#64748b';
                    const name = document.createElement('span');
                    name.className = 'text-slate-600 truncate';
                    name.textContent = label;
                    left.append(dot, name);

                    const right = document.createElement('span');
                    right.className = 'font-bold text-slate-900 shrink-0';
                    right.textContent = `${val} (${pct}%)`;

                    row.append(left, right);
                    bdLegend.appendChild(row);
                });
            }

            bdTabs.forEach((btn) => btn.addEventListener('click', () => renderBreakdown(btn.dataset.breakdownTab)));
            renderRevenueChart();
            renderBreakdown(activeBreakdownKey);

            window.addEventListener('uq-theme-change', () => {
                renderRevenueChart();
                renderBreakdown(activeBreakdownKey);
            });
        @else
            const bpData = @json($bpChart);
            const bmiData = @json($bmiChart);

            const pCanvas = document.getElementById('patientTrendChart');
            const pWrap = document.getElementById('patientChartWrap');
            const pEmpty = document.getElementById('patientChartEmpty');
            const pFallback = document.getElementById('patientChartFallback');
            const pReq = document.getElementById('patientEmptyRequirement');
            const pTitle = document.getElementById('patientTrendTitle');
            const pSub = document.getElementById('patientTrendSubtitle');
            const pTabs = document.querySelectorAll('[data-trend-tab]');

            if (typeof Chart === 'undefined') {
                if (pCanvas) pCanvas.classList.add('hidden');
                if (pFallback) pFallback.classList.remove('hidden');
                return;
            }

            function classifyBpText(sys, dia) {
                if (sys >= 140 || dia >= 90) return 'High BP';
                if (sys >= 120 || dia >= 80) return 'Elevated / At Risk';
                if (sys < 90 || dia < 60) return 'Low BP';
                return 'Normal';
            }

            function classifyBmiCpg(bmi) {
                if (bmi < 18.5) return 'Underweight (MY CPG)';
                if (bmi < 23.0) return 'Normal (MY CPG)';
                if (bmi < 27.5) return 'Overweight (MY CPG)';
                return 'Obese (MY CPG)';
            }

            let patientChart = null;
            let activeTrendMode = 'bp';

            function renderPatientTrend(mode) {
                activeTrendMode = mode;
                const p = getPalette();

                pTabs.forEach((btn) => {
                    const active = btn.dataset.trendTab === mode;
                    btn.className = active
                        ? 'px-3 py-1 rounded-lg text-[11px] font-semibold transition bg-white text-teal-800 shadow-sm dark:bg-slate-700 dark:text-teal-300'
                        : 'px-3 py-1 rounded-lg text-[11px] font-semibold transition text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white';
                });

                if (patientChart) {
                    patientChart.destroy();
                    patientChart = null;
                }

                const isBp = mode === 'bp';
                const count = isBp ? bpData.systolic.length : bmiData.bmi.length;

                pTitle.textContent = isBp ? 'Blood Pressure Trend' : 'BMI & Weight Trend';
                pSub.textContent = isBp
                    ? `Last ${count} recorded reading(s) • Dashed line marks 140 mmHg threshold`
                    : `Last ${count} recorded reading(s) • Dashed line marks 23.0 kg/m² (MY CPG overweight)`;

                if (count < 2) {
                    pWrap.classList.add('hidden');
                    pEmpty.classList.remove('hidden');
                    pReq.textContent = isBp ? '2 blood pressure readings' : '2 BMI readings';
                    return;
                }

                pEmpty.classList.add('hidden');
                pWrap.classList.remove('hidden');

                if (isBp) {
                    const ctx = pCanvas.getContext('2d');
                    const sysGrad = ctx.createLinearGradient(0, 0, 0, 240);
                    sysGrad.addColorStop(0, p.tealFillTop);
                    sysGrad.addColorStop(1, p.tealFillBot);

                    const sysMin = Math.min(55, ...bpData.diastolic) - 8;
                    const sysMax = Math.max(150, ...bpData.systolic) + 10;

                    patientChart = new Chart(pCanvas, {
                        type: 'line',
                        plugins: [thresholdLinePlugin],
                        data: {
                            labels: bpData.labels,
                            datasets: [
                                {
                                    label: 'Systolic (mmHg)',
                                    data: bpData.systolic,
                                    borderColor: p.teal,
                                    backgroundColor: sysGrad,
                                    fill: true,
                                    borderWidth: 2.5,
                                    tension: 0.35,
                                    pointRadius: 4.5,
                                    pointHoverRadius: 6.5,
                                    pointBackgroundColor: p.teal,
                                },
                                {
                                    label: 'Diastolic (mmHg)',
                                    data: bpData.diastolic,
                                    borderColor: p.sky,
                                    backgroundColor: p.sky,
                                    fill: false,
                                    borderWidth: 2,
                                    tension: 0.35,
                                    pointRadius: 3.5,
                                    pointHoverRadius: 6,
                                    pointBackgroundColor: p.sky,
                                },
                            ],
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            interaction: { mode: 'index', intersect: false },
                            plugins: {
                                legend: {
                                    position: 'bottom',
                                    labels: { color: p.legend, boxWidth: 10, boxHeight: 10, usePointStyle: true, font: { size: 11, weight: '600' } },
                                },
                                uqThresholdLine: {
                                    value: 140,
                                    scaleId: 'y',
                                    color: p.bpThresh,
                                    textColor: p.bpThreshText,
                                    label: '140 mmHg High BP',
                                },
                                tooltip: {
                                    backgroundColor: p.tooltipBg,
                                    borderColor: p.tooltipBorder,
                                    borderWidth: p.dark ? 1 : 0,
                                    padding: 10,
                                    cornerRadius: 10,
                                    callbacks: {
                                        title: (items) => bpData.dates[items[0].dataIndex] || items[0].label,
                                        label: (ctx) => ` ${ctx.dataset.label}: ${ctx.parsed.y} mmHg`,
                                        afterBody(items) {
                                            const i = items[0].dataIndex;
                                            return [`Status: ${classifyBpText(bpData.systolic[i], bpData.diastolic[i])}`];
                                        },
                                    },
                                },
                            },
                            scales: {
                                x: { grid: { display: false }, ticks: { font: { size: 11 }, color: p.tick } },
                                y: {
                                    min: sysMin,
                                    max: sysMax,
                                    grid: { color: p.grid },
                                    ticks: { font: { size: 11 }, color: p.tick },
                                },
                            },
                        },
                    });
                } else {
                    const hasWeights = bmiData.weight.some((w) => w !== null);
                    const datasets = [
                        {
                            label: 'BMI (kg/m²)',
                            data: bmiData.bmi,
                            yAxisID: 'y',
                            borderColor: p.indigo,
                            backgroundColor: p.indigoFill,
                            fill: true,
                            borderWidth: 2.5,
                            tension: 0.35,
                            pointRadius: 4.5,
                            pointHoverRadius: 6.5,
                            pointBackgroundColor: p.indigo,
                        },
                    ];

                    if (hasWeights) {
                        datasets.push({
                            label: 'Weight (kg)',
                            data: bmiData.weight,
                            yAxisID: 'y1',
                            borderColor: p.weightLine,
                            backgroundColor: p.weightLine,
                            borderDash: [4, 4],
                            fill: false,
                            borderWidth: 2,
                            tension: 0.35,
                            pointRadius: 3.5,
                            pointHoverRadius: 5.5,
                            spanGaps: true,
                        });
                    }

                    const bmiMin = Math.floor(Math.min(17, ...bmiData.bmi) - 1);
                    const bmiMax = Math.ceil(Math.max(25, ...bmiData.bmi) + 2);

                    patientChart = new Chart(pCanvas, {
                        type: 'line',
                        plugins: [thresholdLinePlugin],
                        data: { labels: bmiData.labels, datasets },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            interaction: { mode: 'index', intersect: false },
                            plugins: {
                                legend: {
                                    position: 'bottom',
                                    labels: { color: p.legend, boxWidth: 10, boxHeight: 10, usePointStyle: true, font: { size: 11, weight: '600' } },
                                },
                                uqThresholdLine: {
                                    value: 23.0,
                                    scaleId: 'y',
                                    color: p.bmiThresh,
                                    textColor: p.bmiThreshText,
                                    label: '23.0 MY CPG Overweight',
                                },
                                tooltip: {
                                    backgroundColor: p.tooltipBg,
                                    borderColor: p.tooltipBorder,
                                    borderWidth: p.dark ? 1 : 0,
                                    padding: 10,
                                    cornerRadius: 10,
                                    callbacks: {
                                        title: (items) => bmiData.dates[items[0].dataIndex] || items[0].label,
                                        label(ctx) {
                                            if (ctx.dataset.yAxisID === 'y1') {
                                                return ` Weight: ${Number(ctx.parsed.y).toFixed(1)} kg`;
                                            }
                                            return ` BMI: ${Number(ctx.parsed.y).toFixed(1)} kg/m²`;
                                        },
                                        afterBody(items) {
                                            const i = items[0].dataIndex;
                                            return [classifyBmiCpg(bmiData.bmi[i])];
                                        },
                                    },
                                },
                            },
                            scales: {
                                x: { grid: { display: false }, ticks: { font: { size: 11 }, color: p.tick } },
                                y: {
                                    type: 'linear',
                                    position: 'left',
                                    min: bmiMin,
                                    max: bmiMax,
                                    grid: { color: p.grid },
                                    ticks: { font: { size: 11 }, color: p.tick },
                                },
                                ...(hasWeights ? {
                                    y1: {
                                        type: 'linear',
                                        position: 'right',
                                        grid: { drawOnChartArea: false },
                                        ticks: { font: { size: 11 }, color: p.weightLine, callback: (v) => `${v} kg` },
                                    },
                                } : {}),
                            },
                        },
                    });
                }
            }

            pTabs.forEach((btn) => btn.addEventListener('click', () => renderPatientTrend(btn.dataset.trendTab)));
            renderPatientTrend(activeTrendMode);

            window.addEventListener('uq-theme-change', () => {
                renderPatientTrend(activeTrendMode);
            });
        @endif
    })();
</script>
@endpush