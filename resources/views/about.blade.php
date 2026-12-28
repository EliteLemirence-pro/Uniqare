@extends('layouts.app')

@section('title', auth()->user()?->role === 'admin' ? 'Platform & Ops Guide' : 'About Us')

@section('content')
    @php
        $currentUser = auth()->user();
        $isAdmin = $currentUser && $currentUser->role === 'admin';

        // Defaults in case any live metric lookup fails
        $opsTimezone = 'Asia/Kuala_Lumpur';
        $lowStockThreshold = 10;
        $refillReminderDays = 14;
        $ops = [
            'patients' => 0,
            'active_appointments' => 0,
            'today_appointments' => 0,
            'medications' => 0,
            'rx_count' => 0,
            'otc_count' => 0,
            'low_stock' => 0,
            'out_of_stock' => 0,
            'orders' => 0,
            'active_orders' => 0,
            'records' => 0,
            'flagged_records' => 0,
            'vitals' => 0,
        ];

        if ($isAdmin) {
            try {
                $opsTimezone = \App\Models\Appointment::TIMEZONE;
                $lowStockThreshold = \App\Models\Medication::LOW_STOCK_THRESHOLD;
                $refillReminderDays = \App\Models\PharmacyOrder::REFILL_REMINDER_DAYS;

                $todayMyt = \Carbon\Carbon::now($opsTimezone)->format('Y-m-d');

                $ops['patients'] = \App\Models\User::where('role', '!=', 'admin')->count();
                $ops['active_appointments'] = \App\Models\Appointment::where('status', '!=', 'cancelled')->count();
                $ops['today_appointments'] = \App\Models\Appointment::whereDate('appointment_date', $todayMyt)
                    ->where('status', '!=', 'cancelled')
                    ->count();

                $ops['medications'] = \App\Models\Medication::count();
                $ops['rx_count'] = \App\Models\Medication::where('requires_prescription', true)->count();
                $ops['otc_count'] = \App\Models\Medication::where('requires_prescription', false)->count();
                $ops['out_of_stock'] = \App\Models\Medication::where('stock_qty', '<=', 0)->count();
                $ops['low_stock'] = \App\Models\Medication::where('stock_qty', '>', 0)
                    ->where('stock_qty', '<=', $lowStockThreshold)
                    ->count();

                $allOrders = \App\Models\PharmacyOrder::all();
                $ops['orders'] = $allOrders->count();
                $ops['active_orders'] = $allOrders
                    ->filter(fn ($o) => in_array(\App\Models\PharmacyOrder::statusMeta($o->status)['stage'] ?? 0, [1, 2], true))
                    ->count();

                $allRecords = \App\Models\HealthRecord::all();
                $ops['records'] = $allRecords->count();
                $ops['flagged_records'] = $allRecords
                    ->filter(fn ($r) => ! empty(\App\Models\HealthRecord::classifyStatus($r->result_status)['flagged']))
                    ->count();

                $ops['vitals'] = \App\Models\DailyVital::count();
            } catch (\Throwable $e) {
                // Keep safe fallback zeros if any query fails
            }
        }

        // Auto-detect organizational chart image extension in public/images/org-chart.*
        $orgChartUrl = null;
        if (! $isAdmin) {
            $orgChartFile = collect(glob(public_path('images/org-chart.*')) ?: [])
                ->map(fn ($path) => basename($path))
                ->first(fn ($name) => in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), ['png', 'jpg', 'jpeg', 'webp', 'gif', 'svg'], true));
            $orgChartUrl = $orgChartFile ? asset('images/' . $orgChartFile) : null;
        }
    @endphp

    @if ($isAdmin)
        {{-- ================================================================ --}}
        {{-- ADMIN VIEW: PLATFORM & OPERATIONS GUIDE                          --}}
        {{-- ================================================================ --}}

        <!-- Admin Hero Card -->
        <div class="rounded-3xl bg-gradient-to-br from-slate-900 via-slate-800 to-slate-950 border border-slate-700/60 text-white p-6 sm:p-8 shadow-sm space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="max-w-3xl space-y-3">
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 text-[11px] font-semibold uppercase tracking-wider text-slate-200">
                        Admin Console &bull; Internal Operations Reference &bull; {{ $opsTimezone }}
                    </span>
                    <h1 class="text-2xl sm:text-4xl font-extrabold tracking-tight">Platform &amp; Operations Guide</h1>
                    <p class="text-sm sm:text-base text-slate-300 leading-relaxed">
                        Live system snapshot, clinical and inventory alert thresholds, role boundaries, and partner facility
                        escalation links for managing Uniqare clinic operations in Shah Alam.
                    </p>
                </div>

                <div class="shrink-0 hidden sm:flex items-center justify-center rounded-2xl bg-white/95 px-4 py-3 shadow-sm">
                    <img src="{{ asset('images/uniqare-logo.png') }}" alt="Uniqare"
                        class="h-10 w-auto object-contain"
                        onerror="this.parentElement.classList.add('hidden')">
                </div>
            </div>

            <div class="flex flex-wrap gap-2.5 pt-1">
                <button type="button" onclick="window.openSosModal && window.openSosModal()"
                    class="px-4 py-2.5 rounded-2xl text-xs font-bold bg-rose-600 hover:bg-rose-500 text-white shadow-sm transition inline-flex items-center gap-1.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                    </svg>
                    Open Clinic ER Desk
                </button>

                <a href="{{ route('pharmacy.index') }}"
                    class="px-4 py-2.5 rounded-2xl text-xs font-bold bg-white text-slate-900 hover:bg-slate-100 transition">
                    Pharmacy Console
                </a>

                <a href="{{ route('appointments.index') }}"
                    class="px-4 py-2.5 rounded-2xl text-xs font-semibold bg-white/10 border border-white/20 text-white hover:bg-white/20 transition">
                    Manage Bookings
                </a>

                <button type="button" data-pwa-install-btn
                    class="hidden px-4 py-2.5 rounded-2xl text-xs font-bold bg-teal-600 hover:bg-teal-500 text-white transition inline-flex items-center gap-1.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V4"/>
                    </svg>
                    Install Console App
                </button>
            </div>
        </div>

        <!-- Live System Snapshot -->
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Patients</p>
                <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $ops['patients'] }}</p>
                <p class="text-xs text-slate-500 mt-0.5">{{ $specialists->count() }} panel specialist(s)</p>
            </div>

            <a href="{{ route('appointments.index') }}"
                class="bg-white rounded-2xl border border-slate-200 hover:border-slate-400 p-4 shadow-sm transition">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Active Bookings</p>
                <p class="text-2xl font-extrabold text-teal-700 mt-1">{{ $ops['active_appointments'] }}</p>
                <p class="text-xs text-slate-500 mt-0.5">{{ $ops['today_appointments'] }} scheduled today</p>
            </a>

            <a href="{{ route('pharmacy.index', ['tab' => 'inventory']) }}"
                class="bg-white rounded-2xl border border-slate-200 hover:border-slate-400 p-4 shadow-sm transition">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Catalog Items</p>
                <p class="text-2xl font-extrabold text-sky-700 mt-1">{{ $ops['medications'] }}</p>
                <p class="text-xs {{ ($ops['out_of_stock'] + $ops['low_stock']) > 0 ? 'text-amber-700 font-semibold' : 'text-slate-500' }} mt-0.5">
                    {{ $ops['out_of_stock'] }} out &bull; {{ $ops['low_stock'] }} low (&le;{{ $lowStockThreshold }})
                </p>
            </a>

            <a href="{{ route('pharmacy.index', ['tab' => 'orders']) }}"
                class="bg-white rounded-2xl border border-slate-200 hover:border-slate-400 p-4 shadow-sm transition">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Pharmacy Orders</p>
                <p class="text-2xl font-extrabold text-indigo-700 mt-1">{{ $ops['orders'] }}</p>
                <p class="text-xs {{ $ops['active_orders'] > 0 ? 'text-indigo-700 font-semibold' : 'text-slate-500' }} mt-0.5">
                    {{ $ops['active_orders'] }} active in queue
                </p>
            </a>

            <a href="{{ route('records.index', ['status_group' => 'flagged']) }}"
                class="bg-white rounded-2xl border border-slate-200 hover:border-slate-400 p-4 shadow-sm transition col-span-2 md:col-span-1">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Health Records</p>
                <p class="text-2xl font-extrabold {{ $ops['flagged_records'] > 0 ? 'text-rose-600' : 'text-slate-900' }} mt-1">{{ $ops['records'] }}</p>
                <p class="text-xs {{ $ops['flagged_records'] > 0 ? 'text-rose-600 font-semibold' : 'text-slate-500' }} mt-0.5">
                    {{ $ops['flagged_records'] }} flagged &bull; {{ $ops['vitals'] }} vital log(s)
                </p>
            </a>
        </div>

        <!-- Operational Rules & Thresholds Cheat Sheet -->
        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Built-In Rules &amp; Alert Thresholds</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Live configuration parameters driving navbar alerts, clinical flags, and Pharmacy Console actions.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('pharmacy.index', ['tab' => 'inventory', 'stock' => 'low']) }}"
                        class="px-3 py-1.5 rounded-xl text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 hover:bg-amber-100 transition">
                        Low Stock ({{ $ops['low_stock'] }})
                    </a>
                    <a href="{{ route('pharmacy.index', ['tab' => 'inventory', 'stock' => 'out']) }}"
                        class="px-3 py-1.5 rounded-xl text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100 transition">
                        Out of Stock ({{ $ops['out_of_stock'] }})
                    </a>
                    <a href="{{ route('pharmacy.admin.medications.create') }}"
                        class="px-3 py-1.5 rounded-xl text-[11px] font-semibold bg-slate-900 text-white hover:bg-slate-800 transition">
                        + Add Medicine
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="rounded-2xl bg-slate-50 border border-slate-200 p-4 space-y-2">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-bold text-slate-900">Pharmacy Stock &amp; Fulfillment</h3>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-100 text-amber-800">Live Config</span>
                    </div>
                    <ul class="text-xs text-slate-600 space-y-1.5 leading-relaxed list-disc pl-4">
                        <li>Low-stock warning triggers at <strong>&le; {{ $lowStockThreshold }} units</strong> (`stock_qty = 0` blocks ordering).</li>
                        <li>Catalog split: <strong>{{ $ops['rx_count'] }} Rx</strong> (prescription) &bull; <strong>{{ $ops['otc_count'] }} OTC</strong> items.</li>
                        <li>Orders in stage 1&ndash;2 surface in the top bell for packing, dispatch, or pickup.</li>
                        <li>Use the <strong>Automation Center</strong> tab in Pharmacy Console to run batch stock &amp; reminder actions.</li>
                    </ul>
                </div>

                <div class="rounded-2xl bg-slate-50 border border-slate-200 p-4 space-y-2">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-bold text-slate-900">Clinical Flagging Rules</h3>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-rose-100 text-rose-700">MY CPG</span>
                    </div>
                    <ul class="text-xs text-slate-600 space-y-1.5 leading-relaxed list-disc pl-4">
                        <li><strong>BMI Cutoffs:</strong> Malaysian MOH CPG Asian thresholds at <strong>23.0</strong> (overweight) and <strong>27.5</strong> (obese).</li>
                        <li><strong>Blood Pressure:</strong> Elevated alert line displayed at <strong>140 mmHg</strong> systolic on trend charts.</li>
                        <li><strong>Health Records:</strong> Abnormal clinical or RTK statuses are automatically grouped under <em>Flagged</em> for review.</li>
                    </ul>
                </div>

                <div class="rounded-2xl bg-slate-50 border border-slate-200 p-4 space-y-2">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-bold text-slate-900">Scheduling &amp; Reminders</h3>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-sky-100 text-sky-800">MYT</span>
                    </div>
                    <ul class="text-xs text-slate-600 space-y-1.5 leading-relaxed list-disc pl-4">
                        <li><strong>Timezone:</strong> All slot lookups and today-counts run in <strong>{{ $opsTimezone }}</strong>.</li>
                        <li><strong>Appointments:</strong> 2-hour face-to-face or online slots with collision protection per specialist.</li>
                        <li><strong>Refill Window:</strong> Completed pharmacy orders trigger refill prompts after <strong>{{ $refillReminderDays }} days</strong>.</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Role Boundary Overview -->
        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 space-y-4">
            <div>
                <h2 class="text-lg font-bold text-slate-900">Role Access Boundaries</h2>
                <p class="text-xs text-slate-500 mt-0.5">Summary of how permissions and navigation separate clinic operations from patient self-service.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 space-y-2">
                    <div class="flex items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-900 text-white">ADMIN CONSOLE</span>
                        <h3 class="text-sm font-bold text-slate-900">What You Manage</h3>
                    </div>
                    <ul class="text-xs text-slate-600 space-y-1.5 leading-relaxed list-disc pl-4">
                        <li><strong>Manage Bookings:</strong> Create, monitor, and update appointment statuses across all patients.</li>
                        <li><strong>Patient Monitoring:</strong> Inspect per-patient vitals, BP readings, and BMI trend histories.</li>
                        <li><strong>Health Records:</strong> Manage screenings, vaccinations, RTK tests, and export patient summary PDFs.</li>
                        <li><strong>Pharmacy Console:</strong> Inventory CRUD, restocking, customer order fulfillment, and batch automation.</li>
                        <li><strong>Clinic ER Desk:</strong> Transfer coordination, partner ER directions, and escalation reference.</li>
                    </ul>
                </div>

                <div class="rounded-2xl border border-teal-200 bg-teal-50/40 p-4 space-y-2">
                    <div class="flex items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-teal-700 text-white">PATIENT PORTAL</span>
                        <h3 class="text-sm font-bold text-slate-900">Patient-Only Features</h3>
                    </div>
                    <ul class="text-xs text-slate-600 space-y-1.5 leading-relaxed list-disc pl-4">
                        <li><strong>Wellness Points:</strong> Daily check-in claims earned from logging vitals and redeemable at checkout.</li>
                        <li><strong>Shopping Cart &amp; Checkout:</strong> Allergy cross-checking against saved profile, FPX/COD checkout, and receipts.</li>
                        <li><strong>Self-Service Bookings:</strong> Viewing personal visits, joining online consult links, and cancelling slots.</li>
                        <li><strong>Personal Emergency SOS:</strong> On-demand live GPS pin, personal emergency contact dial/SMS/WhatsApp, and Medical ID card.</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Partner Facilities & ER Transfer Directory -->
        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Partner Facilities &amp; Escalation Directory</h2>
                    <p class="text-xs text-slate-500">Live specialist facility locations with quick Google Maps lookup for referral or ER transfers.</p>
                </div>
                <a href="{{ route('appointments.create') }}" class="text-xs font-semibold text-slate-900 hover:underline">
                    + New Booking &rarr;
                </a>
            </div>

            @if ($specialists->isEmpty())
                <p class="text-xs text-slate-500">No specialists currently listed.</p>
            @else
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    @foreach ($specialists as $sp)
                        @php
                            $mapsQuery = urlencode(trim($sp->hospital_name . ' Shah Alam Selangor Malaysia'));
                        @endphp
                        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 flex flex-col justify-between gap-3">
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-slate-200 text-slate-800">
                                        {{ $sp->specialty }}
                                    </span>
                                    @if ($sp->rating !== null)
                                        <span class="text-xs font-bold text-amber-700">&#9733; {{ number_format((float) $sp->rating, 1) }}</span>
                                    @endif
                                </div>
                                <h3 class="text-sm font-bold text-slate-900">{{ $sp->hospital_name }}</h3>
                                <p class="text-xs text-slate-600">
                                    Lead: <strong>{{ $sp->name }}</strong>
                                </p>
                                <p class="text-[11px] text-slate-500">
                                    Location: {{ $sp->wing_location ?: 'Main Reception' }}
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-200">
                                <a href="https://www.google.com/maps/search/?api=1&query={{ $mapsQuery }}" target="_blank" rel="noopener noreferrer"
                                    class="text-xs font-semibold text-sky-700 hover:underline">
                                    Open in Maps &rarr;
                                </a>
                                <a href="{{ route('appointments.index') }}"
                                    class="text-xs font-semibold text-slate-700 hover:underline">
                                    Schedule
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Bottom 2-Column: System / App Status & Dispatch Safety Notice -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <!-- System & App Status -->
            <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">System &amp; App Status</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Install the Admin Console as a standalone window or manage your credentials.</p>
                    </div>
                    <span data-pwa-status class="px-2.5 py-1 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-600 whitespace-nowrap">
                        Web Mode
                    </span>
                </div>

                <div class="grid grid-cols-2 gap-3 text-xs">
                    <div class="rounded-2xl bg-slate-50 border border-slate-100 p-3.5">
                        <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">Active Timezone</p>
                        <p class="font-bold text-slate-900 mt-1">{{ $opsTimezone }}</p>
                    </div>
                    <div class="rounded-2xl bg-slate-50 border border-slate-100 p-3.5">
                        <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">Environment Mode</p>
                        <p class="font-bold text-slate-900 mt-1">{{ strtoupper(app()->environment()) }}</p>
                    </div>
                </div>

                <p data-pwa-install-hint class="text-[11px] text-slate-500 leading-relaxed">
                    Use Chrome/Edge's address-bar install icon or the button below when running on <strong>localhost</strong> or <strong>HTTPS</strong>.
                </p>

                <div class="flex flex-wrap items-center gap-2.5">
                    <button type="button" data-pwa-install-btn
                        class="hidden px-4 py-2 rounded-xl text-xs font-bold bg-slate-900 hover:bg-slate-800 text-white transition">
                        Install Admin Console
                    </button>
                    <a href="{{ route('profile.edit') }}"
                        class="px-4 py-2 rounded-xl text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-800 transition">
                        Account Settings &rarr;
                    </a>
                </div>
            </div>

            <!-- Escalation & Operational Disclaimer -->
            <div class="bg-white rounded-3xl border border-rose-200 shadow-sm p-6 space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Emergency Escalation Protocol</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Internal reminder for urgent triage or hospital transfer coordination.</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700 whitespace-nowrap">
                        MERS 999
                    </span>
                </div>

                <p class="text-xs text-slate-600 leading-relaxed">
                    Flagged vitals and abnormal RTK/clinical records in Uniqare are monitoring indicators only and do not automatically alert
                    emergency responders. For acute patient distress, instruct direct <strong>999</strong> dispatch immediately and coordinate
                    using the partner hospital directory above.
                </p>

                <div class="flex flex-wrap gap-2.5">
                    <a href="tel:999"
                        class="px-4 py-2.5 rounded-xl text-xs font-bold bg-rose-600 hover:bg-rose-700 text-white transition">
                        Dial 999 (Malaysia)
                    </a>
                    <button type="button" onclick="window.openSosModal && window.openSosModal()"
                        class="px-4 py-2.5 rounded-xl text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100 transition">
                        Open Clinic ER Desk &rarr;
                    </button>
                </div>

                <p class="text-[10px] text-slate-400 pt-1 border-t border-slate-100">
                    Internal Reference: Uniqare operates as a digital health management portal for demonstration use in Shah Alam, Selangor, Malaysia.
                </p>
            </div>
        </div>

    @else
        {{-- ================================================================ --}}
        {{-- PATIENT VIEW: ABOUT UNIQARE + ORGANIZATIONAL CHART & SECTIONS    --}}
        {{-- ================================================================ --}}

        <!-- Patient Hero Card -->
        <div class="rounded-3xl bg-gradient-to-br from-teal-700 via-teal-700 to-teal-900 dark:from-teal-800 dark:via-teal-900 dark:to-slate-900 dark:border dark:border-teal-700/40 text-white p-6 sm:p-8 shadow-sm space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="max-w-3xl space-y-3">
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/15 text-[11px] font-semibold uppercase tracking-wider text-teal-100">
                        Digital Health Portal &bull; Shah Alam, Malaysia
                    </span>
                    <h1 class="text-2xl sm:text-4xl font-extrabold tracking-tight">About Uniqare</h1>
                    <p class="text-sm sm:text-base text-teal-50/90 leading-relaxed">
                        Your connected home for specialist visits, daily vitals calibrated to Malaysian MOH CPG guidelines,
                        digital health records, allergy-checked e-pharmacy ordering, and instant emergency SOS support.
                    </p>
                </div>

                <div class="shrink-0 hidden sm:flex items-center justify-center rounded-2xl bg-white/95 px-4 py-3 shadow-sm">
                    <img src="{{ asset('images/uniqare-logo.png') }}" alt="Uniqare"
                        class="h-10 w-auto object-contain"
                        onerror="this.parentElement.classList.add('hidden')">
                </div>
            </div>

            <div class="flex flex-wrap gap-2.5 pt-1">
                <a href="{{ route('appointments.create') }}"
                    class="px-4 py-2.5 rounded-2xl text-xs font-bold bg-white text-teal-900 hover:bg-teal-50 shadow-sm transition">
                    + Book a Specialist
                </a>

                <a href="#organizational-chart"
                    class="px-4 py-2.5 rounded-2xl text-xs font-bold bg-white/15 border border-white/25 text-white hover:bg-white/25 transition">
                    View Organizational Chart
                </a>

                <button type="button" onclick="window.openSosModal && window.openSosModal()"
                    class="px-4 py-2.5 rounded-2xl text-xs font-bold bg-rose-600 hover:bg-rose-500 text-white shadow-sm transition inline-flex items-center gap-1.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                    </svg>
                    Open Emergency SOS
                </button>

                <button type="button" data-pwa-install-btn
                    class="hidden px-4 py-2.5 rounded-2xl text-xs font-semibold bg-white/15 border border-white/25 text-white hover:bg-white/25 transition inline-flex items-center gap-1.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V4"/>
                    </svg>
                    Install Uniqare App
                </button>
            </div>
        </div>

        <!-- Sticky Section Jump Tabs (matches Patient About mega-menu anchors) -->
        <nav aria-label="About page sections" class="sticky top-[68px] z-20 bg-white/95 backdrop-blur rounded-2xl border border-slate-200 shadow-sm p-2 flex flex-wrap items-center gap-1.5">
            <a href="#about-company" class="px-3 py-1.5 rounded-xl text-xs font-semibold text-slate-600 hover:text-teal-800 hover:bg-teal-50 transition">About the Company</a>
            <a href="#organizational-chart" class="px-3 py-1.5 rounded-xl text-xs font-bold bg-teal-50 text-teal-800 hover:bg-teal-100 transition">Organizational Chart</a>
            <a href="#mission-vision" class="px-3 py-1.5 rounded-xl text-xs font-semibold text-slate-600 hover:text-teal-800 hover:bg-teal-50 transition">Mission &amp; Vision</a>
            <a href="#leadership" class="px-3 py-1.5 rounded-xl text-xs font-semibold text-slate-600 hover:text-teal-800 hover:bg-teal-50 transition">Leadership</a>
            <a href="#our-story" class="px-3 py-1.5 rounded-xl text-xs font-semibold text-slate-600 hover:text-teal-800 hover:bg-teal-50 transition">Our Story</a>
            <a href="#quality-standards" class="px-3 py-1.5 rounded-xl text-xs font-semibold text-slate-600 hover:text-teal-800 hover:bg-teal-50 transition">Quality &amp; Standards</a>
            <a href="#careers" class="px-3 py-1.5 rounded-xl text-xs font-semibold text-slate-600 hover:text-teal-800 hover:bg-teal-50 transition">Careers</a>
            <a href="#contact" class="px-3 py-1.5 rounded-xl text-xs font-semibold text-slate-600 hover:text-teal-800 hover:bg-teal-50 transition">Contact</a>
        </nav>

        <!-- Patient Snapshot Strip -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">All-in-One Care</p>
                <p class="text-2xl font-extrabold text-teal-700 mt-1">5 Tools</p>
                <p class="text-xs text-slate-500 mt-0.5">Visits, Vitals, Records, Pharmacy &amp; SOS</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Care Network</p>
                <p class="text-2xl font-extrabold text-sky-700 mt-1">{{ $specialists->count() }}</p>
                <p class="text-xs text-slate-500 mt-0.5">Partner specialists in Shah Alam</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">BMI Standard</p>
                <p class="text-xl font-extrabold text-indigo-700 mt-1">MY CPG</p>
                <p class="text-xs text-slate-500 mt-0.5">Asian cutoff (23.0 / 27.5)</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Emergency Ready</p>
                <p class="text-2xl font-extrabold text-rose-600 mt-1">999 + GPS</p>
                <p class="text-xs text-slate-500 mt-0.5">One-tap SOS &amp; Medical ID</p>
            </div>
        </div>

        <!-- About the Company -->
        <section id="about-company" class="scroll-mt-36 bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-8 space-y-3">
            <div class="w-10 h-1 rounded-full bg-teal-600"></div>
            <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900">About the Company</h2>
            <p class="text-sm text-slate-600 leading-relaxed max-w-3xl">
                Uniqare Universal Care connects patients and families in Shah Alam, Malaysia with specialist bookings, daily vitals monitoring aligned to Malaysian MOH CPG guidelines, digital health records, allergy-checked e-pharmacy ordering, and instant emergency SOS support — all brought together inside one calm, easy-to-use portal.
            </p>
        </section>

        <!-- What You Can Do (5 Patient Feature Cards) -->
        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 space-y-5">
            <div>
                <h2 class="text-lg font-bold text-slate-900">How Uniqare Supports Your Care</h2>
                <p class="text-xs text-slate-500 mt-0.5">Everything you need to manage appointments, track daily health, and stay prepared.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                <a href="{{ route('appointments.index') }}" class="rounded-2xl bg-slate-50 border border-slate-100 hover:border-teal-300 p-4 space-y-2 transition">
                    <div class="w-9 h-9 rounded-xl bg-teal-100 text-teal-800 flex items-center justify-center font-bold text-sm">1</div>
                    <h3 class="text-sm font-bold text-slate-900">Specialist Visits</h3>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Book in-person consultations or online video appointments with partner specialists—no double-booking clashes.
                    </p>
                </a>

                <a href="{{ route('vitals.index') }}" class="rounded-2xl bg-slate-50 border border-slate-100 hover:border-sky-300 p-4 space-y-2 transition">
                    <div class="w-9 h-9 rounded-xl bg-sky-100 text-sky-800 flex items-center justify-center font-bold text-sm">2</div>
                    <h3 class="text-sm font-bold text-slate-900">Vitals &amp; BMI Trends</h3>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Log blood pressure and weight over time with Malaysian MOH CPG BMI benchmarks, and claim daily Wellness Points.
                    </p>
                </a>

                <a href="{{ route('records.index') }}" class="rounded-2xl bg-slate-50 border border-slate-100 hover:border-purple-300 p-4 space-y-2 transition">
                    <div class="w-9 h-9 rounded-xl bg-purple-100 text-purple-800 flex items-center justify-center font-bold text-sm">3</div>
                    <h3 class="text-sm font-bold text-slate-900">Digital Records</h3>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Keep screenings, RTK self-tests, and vaccinations in one wallet and download shareable PDF summaries anytime.
                    </p>
                </a>

                <a href="{{ route('pharmacy.index') }}" class="rounded-2xl bg-slate-50 border border-slate-100 hover:border-amber-300 p-4 space-y-2 transition">
                    <div class="w-9 h-9 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center font-bold text-sm">4</div>
                    <h3 class="text-sm font-bold text-slate-900">E-Pharmacy</h3>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Order OTC and prescription medicines with automatic allergy checks at checkout, FPX/COD, refill reminders, and receipts.
                    </p>
                </a>

                <button type="button" onclick="window.openSosModal && window.openSosModal()"
                    class="text-left rounded-2xl bg-rose-50/70 border border-rose-100 hover:border-rose-300 p-4 space-y-2 transition">
                    <div class="w-9 h-9 rounded-xl bg-rose-100 text-rose-700 flex items-center justify-center font-bold text-sm">5</div>
                    <h3 class="text-sm font-bold text-slate-900">Emergency SOS</h3>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Instant <strong>999</strong> dialing, live GPS pin sharing, emergency contact alerts, and your Medical ID card in one tap.
                    </p>
                </button>
            </div>
        </div>

        <!-- Organizational Chart (OC Image from public/images/org-chart.*) -->
        <section id="organizational-chart" class="scroll-mt-36 bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-8 space-y-5">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div class="space-y-1.5">
                    <div class="w-10 h-1 rounded-full bg-teal-600"></div>
                    <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900">Organizational Chart</h2>
                    <p class="text-sm text-slate-500">Click the chart to open it full size for a closer look at our team structure.</p>
                </div>

                @if ($orgChartUrl)
                    <a href="{{ $orgChartUrl }}" target="_blank" rel="noopener noreferrer"
                        class="px-3.5 py-2 rounded-xl text-xs font-bold bg-teal-50 text-teal-800 border border-teal-200 hover:bg-teal-100 transition whitespace-nowrap">
                        Open Full Size &rarr;
                    </a>
                @endif
            </div>

            @if ($orgChartUrl)
                <a href="{{ $orgChartUrl }}" target="_blank" rel="noopener noreferrer"
                    class="block w-full rounded-2xl border border-slate-200 overflow-hidden bg-slate-50 hover:border-teal-300 transition">
                    <img src="{{ $orgChartUrl }}"
                        alt="Uniqare Management Organization Chart"
                        loading="lazy"
                        class="w-full h-auto object-contain block">
                </a>
            @else
                <div class="rounded-2xl border border-amber-200 bg-amber-50 p-6 text-center text-xs text-amber-800">
                    Could not find an image matching <strong>public/images/org-chart.(png/jpg/jpeg/webp)</strong>. Check the filename and extension inside <strong>public/images</strong>.
                </div>
            @endif
        </section>

        <!-- Care Network (Live Specialists from DB) -->
        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Our Care Network</h2>
                    <p class="text-xs text-slate-500">Meet the specialists and partner hospitals available for booking inside Uniqare.</p>
                </div>
                <a href="{{ route('appointments.create') }}" class="text-xs font-semibold text-teal-700 hover:underline">
                    Book a Slot &rarr;
                </a>
            </div>

            @if ($specialists->isEmpty())
                <p class="text-xs text-slate-500">No specialists currently listed.</p>
            @else
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    @foreach ($specialists as $sp)
                        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 flex flex-col justify-between gap-3">
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-teal-100 text-teal-800">
                                        {{ $sp->specialty }}
                                    </span>
                                    @if ($sp->rating !== null)
                                        <span class="text-xs font-bold text-amber-700">&#9733; {{ number_format((float) $sp->rating, 1) }}</span>
                                    @endif
                                </div>
                                <h3 class="text-sm font-bold text-slate-900">{{ $sp->name }}</h3>
                                <p class="text-xs text-slate-600">
                                    {{ $sp->hospital_name }}
                                    @if ($sp->wing_location)
                                        &bull; {{ $sp->wing_location }}
                                    @endif
                                </p>
                            </div>
                            <a href="{{ route('appointments.create') }}"
                                class="text-xs font-semibold text-teal-700 hover:underline">
                                Schedule consultation &rarr;
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Mission & Vision -->
        <section id="mission-vision" class="scroll-mt-36 grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-7 space-y-2.5">
                <div class="w-10 h-1 rounded-full bg-teal-600"></div>
                <h2 class="text-lg font-extrabold text-slate-900">Our Mission</h2>
                <p class="text-sm text-slate-600 leading-relaxed">
                    To make everyday healthcare clearer, kinder, and more accessible for every Malaysian household — uniting specialist consultations, daily vital tracking, safe e-pharmacy care, and emergency readiness into one trusted digital home.
                </p>
            </div>
            <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-7 space-y-2.5">
                <div class="w-10 h-1 rounded-full bg-sky-600"></div>
                <h2 class="text-lg font-extrabold text-slate-900">Our Vision</h2>
                <p class="text-sm text-slate-600 leading-relaxed">
                    To build a connected community where no patient feels alone when reading a lab report, caring for a parent, or facing an urgent moment — empowering families across Shah Alam and beyond to live healthier, calmer, and more prepared lives.
                </p>
            </div>
        </section>

        <!-- Leadership -->
        <section id="leadership" class="scroll-mt-36 bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-8 space-y-5">
            <div class="space-y-1.5">
                <div class="w-10 h-1 rounded-full bg-indigo-600"></div>
                <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900">Leadership</h2>
                <p class="text-sm text-slate-500">The people guiding Uniqare's care standards, daily operations, and patient experience.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5 space-y-3">
                    <div class="w-11 h-11 rounded-2xl bg-teal-700 text-white font-extrabold text-sm flex items-center justify-center shadow-sm">
                        AA
                    </div>
                    <div class="space-y-1">
                        <p class="text-[11px] font-bold uppercase tracking-wide text-teal-700">Director</p>
                        <h3 class="text-sm font-extrabold text-slate-900">Aliy Aiman bin Alimun</h3>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Sets Uniqare's vision and strategic direction, championing accessible digital healthcare built around real patient and family needs.
                        </p>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5 space-y-3">
                    <div class="w-11 h-11 rounded-2xl bg-sky-700 text-white font-extrabold text-sm flex items-center justify-center shadow-sm">
                        AA
                    </div>
                    <div class="space-y-1">
                        <p class="text-[11px] font-bold uppercase tracking-wide text-sky-700">Clinical Head</p>
                        <h3 class="text-sm font-extrabold text-slate-900">Azreel Asyraff</h3>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Leads clinical alignment with Malaysian MOH CPG benchmarks, vital monitoring protocols, and coordination across partner specialists.
                        </p>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5 space-y-3">
                    <div class="w-11 h-11 rounded-2xl bg-indigo-700 text-white font-extrabold text-sm flex items-center justify-center shadow-sm">
                        ZA
                    </div>
                    <div class="space-y-1">
                        <p class="text-[11px] font-bold uppercase tracking-wide text-indigo-700">Operations Lead</p>
                        <h3 class="text-sm font-extrabold text-slate-900">Zakwan Akmal</h3>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Oversees appointment scheduling, service reliability, and day-to-day workflows so patients experience seamless care without delays.
                        </p>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5 space-y-3">
                    <div class="w-11 h-11 rounded-2xl bg-amber-600 text-white font-extrabold text-sm flex items-center justify-center shadow-sm">
                        MI
                    </div>
                    <div class="space-y-1">
                        <p class="text-[11px] font-bold uppercase tracking-wide text-amber-700">Pharmacy &amp; Digital Lead</p>
                        <h3 class="text-sm font-extrabold text-slate-900">Muhammad Ilham</h3>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Drives e-pharmacy safety checks, digital health record accessibility, and patient-first platform improvements across Uniqare.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Our Story -->
        <section id="our-story" class="scroll-mt-36 bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-8 space-y-4">
            <div class="w-10 h-1 rounded-full bg-amber-500"></div>
            <div class="space-y-1">
                <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900">Our Story</h2>
                <p class="text-xs font-semibold uppercase tracking-wider text-amber-700">Born from a simple promise: nobody should navigate health alone</p>
            </div>
            <div class="space-y-3 text-sm text-slate-600 leading-relaxed max-w-3xl">
                <p>
                    Uniqare began with a moment most families quietly recognize: sitting beside someone you love at a kitchen table in Shah Alam, searching through drawers for an old lab slip, squinting at faded prescription labels, and wishing every doctor visit didn't feel like starting from zero.
                </p>
                <p>
                    We realized healthcare rarely breaks down because people don't care — it breaks down in the small, exhausting gaps between appointments. A blood pressure reading scribbled on a receipt. A refill remembered a day too late. An allergy overlooked when tired and in a hurry.
                </p>
                <p>
                    So four friends came together with one heartfelt goal: build a quiet, dependable companion that holds the details that matter most. Whether it is booking a specialist without a clash, keeping a child's or parent's health records safe in one pocket, or putting your blood type, allergies, and live location one tap away when seconds count — Uniqare exists so you can spend less time worrying about paperwork and more time being present for the people you love.
                </p>
            </div>
            <blockquote class="border-l-4 border-teal-600 bg-teal-50/50 rounded-r-2xl px-4 py-3 text-sm italic text-slate-700 max-w-3xl">
                &ldquo;Good care is more than medicine. It is peace of mind in your pocket, reassurance for your family, and knowing help is always close when you need it most.&rdquo;
            </blockquote>
        </section>

        <!-- Quality & Standards -->
        <section id="quality-standards" class="scroll-mt-36 bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-8 space-y-5">
            <div class="space-y-1.5">
                <div class="w-10 h-1 rounded-full bg-emerald-600"></div>
                <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900">Quality &amp; Standards</h2>
                <p class="text-sm text-slate-500 max-w-2xl">Every tool inside Uniqare is built around local clinical benchmarks, medication safety, and respect for your privacy.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="rounded-2xl bg-slate-50 border border-slate-200 p-5 space-y-1.5">
                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 uppercase tracking-wide">MY CPG Aligned</span>
                    <h3 class="text-sm font-bold text-slate-900 pt-1">Localized Clinical Benchmarks</h3>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Daily BMI and blood pressure tracking follows Malaysian Ministry of Health CPG thresholds (Asian BMI cutoffs of 23.0 and 27.5, with elevated BP alerts) so guidance reflects the community we serve.
                    </p>
                </div>

                <div class="rounded-2xl bg-slate-50 border border-slate-200 p-5 space-y-1.5">
                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 uppercase tracking-wide">Safety First</span>
                    <h3 class="text-sm font-bold text-slate-900 pt-1">Allergy-Checked E-Pharmacy</h3>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Every cart and checkout step cross-checks items against allergies saved in your Medical ID, separates OTC from prescription medications, and surfaces timely refill reminders.
                    </p>
                </div>

                <div class="rounded-2xl bg-slate-50 border border-slate-200 p-5 space-y-1.5">
                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-sky-100 text-sky-800 uppercase tracking-wide">Privacy By Design</span>
                    <h3 class="text-sm font-bold text-slate-900 pt-1">On-Demand Location &amp; Controlled Records</h3>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Your health records stay strictly tied to your account, and GPS coordinates are never tracked in the background — a live map pin is only generated when you choose to press <strong>Get GPS Location</strong> inside SOS.
                    </p>
                </div>

                <div class="rounded-2xl bg-slate-50 border border-slate-200 p-5 space-y-1.5">
                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700 uppercase tracking-wide">Always Prepared</span>
                    <h3 class="text-sm font-bold text-slate-900 pt-1">Emergency Readiness &amp; Reliable Scheduling</h3>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Specialist bookings enforce collision protection to prevent double-booking clashes, while emergency workflows connect directly to Malaysia's MERS <strong>999</strong> and instant responder Medical ID sharing.
                    </p>
                </div>
            </div>
        </section>

        <!-- Careers -->
        <section id="careers" class="scroll-mt-36 bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-8 space-y-5">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div class="space-y-1.5">
                    <div class="w-10 h-1 rounded-full bg-purple-600"></div>
                    <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900">Careers</h2>
                    <p class="text-sm text-slate-500 max-w-2xl">We're always glad to meet empathetic people who care deeply about patients, thoughtful design, and practical healthcare.</p>
                </div>
                <a href="mailto:AliyAimanMegabintang@gmail.com?subject=Uniqare%20Careers%20Application"
                    class="px-4 py-2 rounded-xl text-xs font-bold bg-purple-700 hover:bg-purple-800 text-white shadow-sm transition whitespace-nowrap">
                    Send Your Resume &rarr;
                </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5 flex flex-col justify-between gap-3">
                    <div class="space-y-1.5">
                        <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-teal-100 text-teal-800">Full-Time &bull; Shah Alam</span>
                        <h3 class="text-sm font-bold text-slate-900">Clinical Support &amp; Nursing Associate</h3>
                        <p class="text-xs text-slate-600 leading-relaxed">Help coordinate patient triage follow-ups, assist specialist clinics, and guide patients who need extra support with their care plans.</p>
                    </div>
                    <a href="mailto:AliyAimanMegabintang@gmail.com?subject=Application:%20Clinical%20Support%20%26%20Nursing%20Associate" class="text-xs font-semibold text-purple-700 hover:underline">
                        Apply via Email &rarr;
                    </a>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5 flex flex-col justify-between gap-3">
                    <div class="space-y-1.5">
                        <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">Internship &bull; Hybrid</span>
                        <h3 class="text-sm font-bold text-slate-900">Pharmacy Operations Intern</h3>
                        <p class="text-xs text-slate-600 leading-relaxed">Support inventory accuracy, prescription verification workflows, and clear patient medication guidance inside our E-Pharmacy team.</p>
                    </div>
                    <a href="mailto:AliyAimanMegabintang@gmail.com?subject=Application:%20Pharmacy%20Operations%20Intern" class="text-xs font-semibold text-purple-700 hover:underline">
                        Apply via Email &rarr;
                    </a>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5 flex flex-col justify-between gap-3">
                    <div class="space-y-1.5">
                        <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-sky-100 text-sky-800">Full-Time / Intern &bull; Hybrid</span>
                        <h3 class="text-sm font-bold text-slate-900">Digital Health Software Developer</h3>
                        <p class="text-xs text-slate-600 leading-relaxed">Build fast, accessible, human-friendly features with Laravel, Tailwind CSS, and modern web standards for patients and clinics.</p>
                    </div>
                    <a href="mailto:AliyAimanMegabintang@gmail.com?subject=Application:%20Digital%20Health%20Software%20Developer" class="text-xs font-semibold text-purple-700 hover:underline">
                        Apply via Email &rarr;
                    </a>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5 flex flex-col justify-between gap-3">
                    <div class="space-y-1.5">
                        <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-indigo-100 text-indigo-800">Part-Time / Full-Time</span>
                        <h3 class="text-sm font-bold text-slate-900">Patient Care &amp; Community Coordinator</h3>
                        <p class="text-xs text-slate-600 leading-relaxed">Be a warm, reassuring voice for families using Uniqare — answering inquiries, gathering feedback, and organizing local wellness outreach.</p>
                    </div>
                    <a href="mailto:AliyAimanMegabintang@gmail.com?subject=Application:%20Patient%20Care%20%26%20Community%20Coordinator" class="text-xs font-semibold text-purple-700 hover:underline">
                        Apply via Email &rarr;
                    </a>
                </div>
            </div>

            <p class="text-xs text-slate-500">
                Don't see your exact role? Write to us at
                <a href="mailto:AliyAimanMegabintang@gmail.com" class="font-semibold text-teal-700 hover:underline break-all">AliyAimanMegabintang@gmail.com</a>
                and tell us how you'd like to help make care kinder.
            </p>
        </section>

        <!-- Contact -->
        <section id="contact" class="scroll-mt-36 bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-8 space-y-4">
            <div class="space-y-1">
                <div class="w-10 h-1 rounded-full bg-rose-600"></div>
                <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900">Contact</h2>
                <p class="text-sm text-slate-500">Reach out for general questions, partnership inquiries, feedback, or support.</p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm text-slate-600 pt-1">
                <div class="rounded-2xl bg-slate-50 border border-slate-200 p-4">
                    <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Location</p>
                    <p class="font-semibold text-slate-900 mt-1">Shah Alam, Selangor, Malaysia</p>
                </div>
                <div class="rounded-2xl bg-slate-50 border border-slate-200 p-4">
                    <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Email</p>
                    <a href="mailto:AliyAimanMegabintang@gmail.com"
                        class="block font-semibold text-teal-700 hover:underline mt-1 break-all">
                        AliyAimanMegabintang@gmail.com
                    </a>
                </div>
                <div class="rounded-2xl bg-rose-50/70 border border-rose-200 p-4">
                    <p class="text-xs font-bold uppercase tracking-wide text-rose-700">Emergency</p>
                    <p class="font-semibold text-rose-700 mt-1">Dial MERS 999 or open SOS</p>
                </div>
            </div>
        </section>

        <!-- Bottom 2-Column: Install App (PWA) & Privacy / Safety -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <!-- Install as App Card -->
            <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Install Uniqare App</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Add Uniqare to your home screen or desktop for faster access.</p>
                    </div>
                    <span data-pwa-status class="px-2.5 py-1 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-600 whitespace-nowrap">
                        Web Mode
                    </span>
                </div>

                <div class="space-y-2.5 text-xs text-slate-600">
                    <div class="rounded-2xl bg-slate-50 border border-slate-100 p-3.5">
                        <p class="font-bold text-slate-900">Chrome / Edge (Desktop)</p>
                        <p class="mt-0.5">Click the <strong>Install Uniqare</strong> icon on the right side of your address bar, or press the button below when available.</p>
                    </div>
                    <div class="rounded-2xl bg-slate-50 border border-slate-100 p-3.5">
                        <p class="font-bold text-slate-900">Android / iPhone / iPad</p>
                        <p class="mt-0.5">On Android Chrome, tap <strong>&#8942; &rarr; Add to Home screen / Install app</strong>. On Safari iOS, tap <strong>Share &rarr; Add to Home Screen</strong>.</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" data-pwa-install-btn
                        class="hidden px-4 py-2 rounded-xl text-xs font-bold bg-teal-700 hover:bg-teal-800 text-white transition">
                        Install Uniqare Now
                    </button>
                    <p data-pwa-install-hint class="text-[11px] text-slate-400">
                        If the button is hidden, use your browser's address-bar install icon or check that you are on <strong>localhost</strong> or <strong>HTTPS</strong>.
                    </p>
                </div>
            </div>

            <!-- Privacy, Safety & SOS Card -->
            <div class="bg-white rounded-3xl border border-rose-200 shadow-sm p-6 space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Your Privacy &amp; Emergency Safety</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Access your Medical ID and SOS tools anytime via the red <strong>SOS</strong> button.</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700 whitespace-nowrap">
                        24/7 Ready
                    </span>
                </div>

                <div class="rounded-2xl bg-slate-50 border border-slate-100 p-3.5 text-xs text-slate-600 leading-relaxed space-y-1.5">
                    <p><strong class="text-slate-900">Why we store Medical ID details:</strong> Your blood type, allergies, and emergency contact power both e-pharmacy allergy warnings and rapid first-responder sharing during emergencies.</p>
                    <p><strong class="text-slate-900">GPS stays on-demand:</strong> Your location link is only generated when you tap to fetch it inside the SOS modal.</p>
                </div>

                <div class="flex flex-wrap gap-2.5">
                    <a href="tel:999"
                        class="px-4 py-2.5 rounded-xl text-xs font-bold bg-rose-600 hover:bg-rose-700 text-white transition">
                        Dial 999 (Malaysia)
                    </a>
                    <button type="button" onclick="window.openSosModal && window.openSosModal()"
                        class="px-4 py-2.5 rounded-xl text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100 transition">
                        Preview SOS Modal &rarr;
                    </button>
                    <a href="{{ route('profile.edit') }}"
                        class="px-4 py-2.5 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200 transition">
                        Update Medical ID
                    </a>
                </div>

                <p class="text-[10px] text-slate-400 pt-1 border-t border-slate-100">
                    Disclaimer: Uniqare is a digital health management portal for demonstration use in Shah Alam, Selangor, Malaysia. Readings and reminders do not replace a doctor's diagnosis—for emergencies, always dial <strong>999</strong> directly.
                </p>
            </div>
        </div>
    @endif
@endsection