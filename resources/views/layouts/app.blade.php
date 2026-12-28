<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Uniqare') — Uniqare</title>

    <!-- PWA Meta, Manifest & Favicon -->
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="icon" type="image/png" href="{{ asset('images/uniqare-mark.png') }}">
    <meta name="theme-color" content="#123968">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="Uniqare">
    <link rel="apple-touch-icon" href="{{ asset('images/icons/icon-192.png') }}">

    <!-- Prevent flash of wrong theme before paint -->
    <script>
        (function () {
            try {
                const stored = localStorage.getItem('uq-theme');
                const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                if (stored === 'dark' || (!stored && prefersDark)) {
                    document.documentElement.classList.add('dark');
                }
                const festiveTheme = localStorage.getItem('uq-festive-theme') === 'default' ? 'default' : 'festive';
                document.documentElement.dataset.festiveTheme = festiveTheme;
                if (festiveTheme === 'default') {
                    document.documentElement.classList.add('uq-festive-off');
                }
            } catch (e) {}
        })();
    </script>

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { darkMode: 'class' };
    </script>
    @vite('resources/js/app.js')

    <style>
        @keyframes uqToastIn {
            from { opacity: 0; transform: translateY(-10px) scale(0.98); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        @keyframes uqModalIn {
            from { opacity: 0; transform: scale(0.96) translateY(6px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }
        @keyframes uqSosPulse {
            0%, 100% { box-shadow: 0 0 0 0 rgba(225, 29, 72, 0.55); }
            50% { box-shadow: 0 0 0 6px rgba(225, 29, 72, 0); }
        }
        .uq-toast-in { animation: uqToastIn 0.22s ease-out both; }
        .uq-toast-out { opacity: 0; transform: translateY(-8px) scale(0.98); transition: opacity 0.2s ease, transform 0.2s ease; }
        .uq-modal-in { animation: uqModalIn 0.18s ease-out both; }
        .uq-sos-pulse { animation: uqSosPulse 2.2s ease-in-out infinite; }

        /* Hide festive controls & elements immediately when Default theme is selected */
        html.uq-festive-off [data-festive-audio-toggle],
        html.uq-festive-off [data-festive-only] { display: none !important; }

        /* App-wide Dark Mode Compatibility Layer */
        html.dark { color-scheme: dark; }
        html.dark body.bg-slate-50 { background-color: #020617; color: #f1f5f9; }

        /* Surfaces & backdrops */
        .dark .bg-white { background-color: #0f172a; }
        .dark .bg-white\/95 { background-color: rgba(15, 23, 42, 0.92); }
        .dark .bg-white\/60 { background-color: rgba(15, 23, 42, 0.72); }
        .dark .bg-slate-50 { background-color: #162033; }
        .dark .bg-slate-100 { background-color: #1e293b; }
        .dark .bg-slate-200 { background-color: #334155; }
        .dark .bg-slate-200\/70 { background-color: rgba(51, 65, 85, 0.72); }
        .dark .bg-slate-900 { background-color: #334155; }
        .dark .bg-slate-900\/50 { background-color: rgba(2, 6, 23, 0.72); }
        .dark .bg-gray-50 { background-color: #162033; }
        .dark .bg-gray-100 { background-color: #1e293b; }

        /* Borders, dividers & rings */
        .dark .border-slate-100 { border-color: #1e293b; }
        .dark .border-slate-200 { border-color: #263349; }
        .dark .border-slate-200\/80 { border-color: rgba(38, 51, 73, 0.85); }
        .dark .border-slate-300 { border-color: #334155; }
        .dark .border-gray-100 { border-color: #1e293b; }
        .dark .border-gray-200 { border-color: #263349; }
        .dark .border-t-slate-900 { border-top-color: #94a3b8; }
        .dark .divide-slate-100 > :not([hidden]) ~ :not([hidden]),
        .dark .divide-slate-200 > :not([hidden]) ~ :not([hidden]) { border-color: #1e293b; }
        .dark .ring-white { --tw-ring-color: #0f172a; }

        /* Text hierarchy */
        .dark .text-slate-900 { color: #f8fafc; }
        .dark .text-slate-800 { color: #e2e8f0; }
        .dark .text-slate-700 { color: #cbd5e1; }
        .dark .text-slate-600 { color: #94a3b8; }
        .dark .text-slate-500 { color: #94a3b8; }
        .dark .text-gray-900 { color: #f8fafc; }
        .dark .text-gray-800 { color: #e2e8f0; }
        .dark .text-gray-700 { color: #cbd5e1; }
        .dark .text-gray-600 { color: #94a3b8; }
        .dark .text-gray-500 { color: #94a3b8; }

        /* Tinted badges, alerts & callouts */
        .dark .bg-teal-50 { background-color: rgba(13, 148, 136, 0.16); }
        .dark .bg-teal-50\/40 { background-color: rgba(13, 148, 136, 0.14); }
        .dark .bg-teal-50\/50 { background-color: rgba(13, 148, 136, 0.16); }
        .dark .bg-teal-100 { background-color: rgba(13, 148, 136, 0.24); }
        .dark .border-teal-100 { border-color: rgba(45, 212, 191, 0.25); }
        .dark .border-teal-200 { border-color: rgba(45, 212, 191, 0.35); }
        .dark .text-teal-700, .dark .text-teal-800 { color: #5eead4; }
        .dark .text-teal-900 { color: #99f6e4; }
        .dark .text-teal-950 { color: #ccfbf1; }

        .dark .bg-emerald-50 { background-color: rgba(16, 185, 129, 0.15); }
        .dark .bg-emerald-100 { background-color: rgba(16, 185, 129, 0.22); }
        .dark .border-emerald-100 { border-color: rgba(52, 211, 153, 0.25); }
        .dark .border-emerald-200 { border-color: rgba(52, 211, 153, 0.35); }
        .dark .text-emerald-700, .dark .text-emerald-800 { color: #6ee7b7; }
        .dark .text-emerald-900 { color: #a7f3d0; }

        .dark .bg-rose-50 { background-color: rgba(244, 63, 94, 0.15); }
        .dark .bg-rose-50\/60 { background-color: rgba(244, 63, 94, 0.12); }
        .dark .bg-rose-100 { background-color: rgba(244, 63, 94, 0.22); }
        .dark .border-rose-200 { border-color: rgba(251, 113, 133, 0.35); }
        .dark .text-rose-600, .dark .text-rose-700, .dark .text-rose-800 { color: #fda4af; }

        .dark .bg-amber-50 { background-color: rgba(245, 158, 11, 0.15); }
        .dark .bg-amber-50\/60 { background-color: rgba(245, 158, 11, 0.12); }
        .dark .bg-amber-100 { background-color: rgba(245, 158, 11, 0.22); }
        .dark .border-amber-200, .dark .border-amber-300 { border-color: rgba(251, 191, 36, 0.35); }
        .dark .text-amber-700, .dark .text-amber-800, .dark .text-amber-900 { color: #fcd34d; }
        .dark .bg-amber-50 .text-amber-950 { color: #fef3c7; }

        .dark .bg-sky-50 { background-color: rgba(14, 165, 233, 0.15); }
        .dark .bg-sky-100 { background-color: rgba(14, 165, 233, 0.22); }
        .dark .border-sky-200 { border-color: rgba(56, 189, 248, 0.35); }
        .dark .text-sky-700, .dark .text-sky-800 { color: #7dd3fc; }
        .dark .text-sky-900 { color: #bae6fd; }

        .dark .bg-indigo-50 { background-color: rgba(99, 102, 241, 0.16); }
        .dark .bg-indigo-100 { background-color: rgba(99, 102, 241, 0.24); }
        .dark .border-indigo-200 { border-color: rgba(129, 140, 248, 0.35); }
        .dark .text-indigo-600, .dark .text-indigo-700, .dark .text-indigo-800 { color: #a5b4fc; }

        .dark .bg-purple-50 { background-color: rgba(168, 85, 247, 0.15); }
        .dark .bg-purple-100 { background-color: rgba(168, 85, 247, 0.22); }
        .dark .border-purple-200 { border-color: rgba(192, 132, 252, 0.35); }
        .dark .text-purple-700, .dark .text-purple-800 { color: #d8b4fe; }

        /* Interactive hover states */
        .dark .hover\:bg-slate-50:hover { background-color: #1a263d; }
        .dark .hover\:bg-slate-100:hover { background-color: #27354d; }
        .dark .hover\:bg-slate-200:hover { background-color: #3b4b66; }
        .dark .hover\:bg-slate-800:hover { background-color: #475569; }
        .dark .hover\:bg-teal-50:hover { background-color: rgba(13, 148, 136, 0.22); }
        .dark .hover\:bg-teal-100:hover { background-color: rgba(13, 148, 136, 0.28); }
        .dark .hover\:bg-rose-50:hover { background-color: rgba(244, 63, 94, 0.22); }
        .dark .hover\:bg-rose-100:hover { background-color: rgba(244, 63, 94, 0.28); }
        .dark .hover\:bg-amber-100:hover { background-color: rgba(245, 158, 11, 0.28); }
        .dark .hover\:bg-amber-200:hover { background-color: rgba(245, 158, 11, 0.34); }
        .dark .hover\:bg-emerald-100:hover { background-color: rgba(16, 185, 129, 0.28); }
        .dark .hover\:bg-sky-50:hover { background-color: rgba(14, 165, 233, 0.22); }
        .dark .hover\:bg-sky-100:hover { background-color: rgba(14, 165, 233, 0.28); }
        .dark .hover\:bg-indigo-100:hover { background-color: rgba(99, 102, 241, 0.28); }
        .dark .hover\:text-slate-900:hover { color: #f8fafc; }
        .dark .hover\:text-slate-700:hover { color: #e2e8f0; }
        .dark .hover\:text-teal-800:hover { color: #99f6e4; }
        .dark .hover\:text-rose-700:hover { color: #fecdd3; }
        .dark .hover\:border-teal-300:hover { border-color: rgba(45, 212, 191, 0.55); }

        /* Form controls across all views */
        .dark input:not([type="checkbox"]):not([type="radio"]):not([type="submit"]):not([type="button"]):not([type="range"]):not([type="color"]),
        .dark select,
        .dark textarea {
            background-color: #020617;
            border-color: #334155;
            color: #f1f5f9;
        }
        .dark input::placeholder,
        .dark textarea::placeholder {
            color: #64748b;
        }
    </style>
</head>
<body class="bg-slate-50 min-h-screen text-slate-900 flex flex-col transition-colors duration-200">
    @php
        $navUser = auth()->user();
        $isAdmin = $navUser->role === 'admin';
        $activeDesktop = $isAdmin
            ? 'bg-slate-900 text-white shadow-sm'
            : 'bg-teal-50 text-teal-800';
        $inactiveDesktop = 'text-slate-600 hover:text-slate-900 hover:bg-slate-100';
        $primaryBtn = $isAdmin
            ? 'bg-slate-900 hover:bg-slate-800 text-white'
            : 'bg-teal-700 hover:bg-teal-800 text-white';
        $mobileNavVisitsLabel = $isAdmin ? 'Manage Bookings' : 'My Visits';
        $mobileCtaLabel = $isAdmin ? '+ New Booking' : '+ Book Specialist';
        $navCartCount = $isAdmin ? 0 : array_sum(session('pharmacy_cart', []));
        $navInitials = strtoupper(collect(explode(' ', trim($navUser->full_name)))->filter()->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode('')) ?: 'U';

        // Patient-only Gamification Points & Live Roblox-Style Avatar Layers
        $navPointsCol = config('gamification.points_column', 'wellness_points');
        $navPoints = (int) ($navUser->{$navPointsCol} ?? 0);
        $navAvatarLayers = [];
        if (!$isAdmin) {
            try {
                $navAvatarLayers = \App\Models\UserAvatarLoadout::ensureForUser($navUser)->toLayers();
            } catch (\Throwable) {
                $navAvatarLayers = [];
            }
        }

        // Patient-only SOS Medical ID Helpers
        $sosPhoneRaw = trim((string) ($navUser->emergency_contact_phone ?? ''));
        $sosTel = preg_replace('/[^0-9+]/', '', $sosPhoneRaw);
        $sosWaDigits = preg_replace('/[^0-9]/', '', $sosPhoneRaw);
        if (str_starts_with($sosWaDigits, '0')) {
            $sosWaDigits = '60' . substr($sosWaDigits, 1);
        }
        $sosAllergiesRaw = trim((string) ($navUser->allergies ?? ''));
        $sosHasAllergies = $sosAllergiesRaw !== '' && ! in_array(strtolower($sosAllergiesRaw), ['none', 'nil', 'n/a', 'no', 'none recorded', 'no known allergies'], true);

        // Admin-only Clinic ER Desk defaults
        $adminErPatients = collect();
        $adminErPatientsById = collect();
        $adminErFlaggedBps = [];
        $adminErFlaggedRecords = collect();
        $adminErHospitals = collect();
        $adminErContactsReady = 0;

        $navAlerts = [];
        try {
            $todayMyt = \Carbon\Carbon::now(\App\Models\Appointment::TIMEZONE)->format('Y-m-d');

            if ($isAdmin) {
                $outCount = \App\Models\Medication::where('stock_qty', '<=', 0)->count();
                $lowCount = \App\Models\Medication::where('stock_qty', '>', 0)
                    ->where('stock_qty', '<=', \App\Models\Medication::LOW_STOCK_THRESHOLD)
                    ->count();

                if ($outCount > 0) {
                    $navAlerts[] = [
                        'title' => "{$outCount} medicine(s) out of stock",
                        'sub' => 'Patients cannot order until restocked.',
                        'url' => route('pharmacy.index', ['tab' => 'inventory', 'stock' => 'out']),
                        'tone' => 'rose',
                    ];
                }
                if ($lowCount > 0) {
                    $navAlerts[] = [
                        'title' => "{$lowCount} low-stock item(s)",
                        'sub' => 'At or below ' . \App\Models\Medication::LOW_STOCK_THRESHOLD . ' units remaining.',
                        'url' => route('pharmacy.index', ['tab' => 'inventory', 'stock' => 'low']),
                        'tone' => 'amber',
                    ];
                }

                $pendingOrders = \App\Models\PharmacyOrder::all()
                    ->filter(fn ($o) => in_array(\App\Models\PharmacyOrder::statusMeta($o->status)['stage'], [1, 2], true))
                    ->count();
                if ($pendingOrders > 0) {
                    $navAlerts[] = [
                        'title' => "{$pendingOrders} active pharmacy order(s)",
                        'sub' => 'Awaiting packing, dispatch, or pickup.',
                        'url' => route('pharmacy.index', ['tab' => 'orders']),
                        'tone' => 'indigo',
                    ];
                }

                $allRecordsAdmin = \App\Models\HealthRecord::orderByDesc('record_date')->get();
                $adminErFlaggedRecords = $allRecordsAdmin
                    ->filter(fn ($r) => ! empty(\App\Models\HealthRecord::classifyStatus($r->result_status)['flagged']))
                    ->values();
                $flaggedRecs = $adminErFlaggedRecords->count();

                if ($flaggedRecs > 0) {
                    $navAlerts[] = [
                        'title' => "{$flaggedRecs} flagged health record(s)",
                        'sub' => 'Review abnormal clinical or RTK results.',
                        'url' => route('records.index', ['status_group' => 'flagged']),
                        'tone' => 'rose',
                    ];
                }

                $todayApts = \App\Models\Appointment::whereDate('appointment_date', $todayMyt)
                    ->where('status', '!=', 'cancelled')
                    ->count();
                if ($todayApts > 0) {
                    $navAlerts[] = [
                        'title' => "{$todayApts} appointment(s) today",
                        'sub' => 'Check schedule & consultation modes.',
                        'url' => route('appointments.index'),
                        'tone' => 'teal',
                    ];
                }
            } else {
                $soonCutoff = \Carbon\Carbon::now(\App\Models\Appointment::TIMEZONE)->addDays(3)->format('Y-m-d');
                $soonApt = \App\Models\Appointment::with('specialist')
                    ->where('patient_id', $navUser->id)
                    ->where('status', 'confirmed')
                    ->whereDate('appointment_date', '>=', $todayMyt)
                    ->whereDate('appointment_date', '<=', $soonCutoff)
                    ->orderBy('appointment_date')
                    ->orderBy('appointment_time')
                    ->first();
                if ($soonApt) {
                    $navAlerts[] = [
                        'title' => 'Upcoming visit: ' . \Carbon\Carbon::parse($soonApt->appointment_date)->format('d M'),
                        'sub' => ($soonApt->specialist?->name ?? 'Specialist') . ' • ' . \App\Models\Appointment::slotLabel($soonApt->appointment_time),
                        'url' => route('appointments.show', $soonApt),
                        'tone' => 'teal',
                    ];
                }

                $completedStatus = \App\Models\PharmacyOrder::completedStatus();
                if ($completedStatus) {
                    $refillCutoff = \Carbon\Carbon::now(\App\Models\Appointment::TIMEZONE)
                        ->subDays(\App\Models\PharmacyOrder::REFILL_REMINDER_DAYS)
                        ->format('Y-m-d H:i:s');
                    $refillDue = \App\Models\PharmacyOrder::where('user_id', $navUser->id)
                        ->where('status', $completedStatus)
                        ->where('created_at', '<=', $refillCutoff)
                        ->orderByDesc('created_at')
                        ->first();
                    if ($refillDue) {
                        $navAlerts[] = [
                            'title' => 'Medication refill reminder',
                            'sub' => $refillDue->referenceNumber() . ' is over ' . \App\Models\PharmacyOrder::REFILL_REMINDER_DAYS . ' days old.',
                            'url' => route('pharmacy.orders.show', $refillDue),
                            'tone' => 'amber',
                        ];
                    }
                }

                $activeOrder = \App\Models\PharmacyOrder::where('user_id', $navUser->id)
                    ->orderByDesc('created_at')
                    ->orderByDesc('id')
                    ->get()
                    ->first(function ($o) {
                        $st = \App\Models\PharmacyOrder::statusMeta($o->status)['stage'];
                        return $st >= 1 && $st <= 3;
                    });
                if ($activeOrder) {
                    $navAlerts[] = [
                        'title' => 'Active order: ' . $activeOrder->referenceNumber(),
                        'sub' => 'Status: ' . \App\Models\PharmacyOrder::statusMeta($activeOrder->status)['label'],
                        'url' => route('pharmacy.orders.show', $activeOrder),
                        'tone' => 'indigo',
                    ];
                }

                $latestVital = \App\Models\DailyVital::where('user_id', $navUser->id)
                    ->orderByDesc('recorded_at')
                    ->orderByDesc('id')
                    ->first();
                if ($latestVital && $latestVital->systolic_bp !== null) {
                    $bpCheck = \App\Models\DailyVital::classifyBp($latestVital->systolic_bp, $latestVital->diastolic_bp);
                    if (! empty($bpCheck['flagged'])) {
                        $navAlerts[] = [
                            'title' => "Blood pressure flagged ({$latestVital->systolic_bp}/{$latestVital->diastolic_bp})",
                            'sub' => $bpCheck['label'] . ' — view your trend & history.',
                            'url' => route('vitals.index'),
                            'tone' => 'rose',
                        ];
                    }
                }
            }
        } catch (\Throwable) {
            $navAlerts = [];
        }

        // Load Admin ER Desk directory separately (uses user_id lookup so it never depends on relationship names)
        if ($isAdmin) {
            try {
                $patientModels = \App\Models\User::where('role', 'patient')
                    ->orderBy('full_name')
                    ->get();
                $adminErPatientsById = $patientModels->keyBy('id');

                $latestVitalsByUser = \App\Models\DailyVital::orderByDesc('recorded_at')
                    ->orderByDesc('id')
                    ->get()
                    ->groupBy('user_id')
                    ->map(fn ($group) => $group->first());

                $adminErPatients = $patientModels->map(function ($p) use ($latestVitalsByUser, &$adminErFlaggedBps, &$adminErContactsReady) {
                    $phoneRaw = trim((string) ($p->emergency_contact_phone ?? ''));
                    $tel = preg_replace('/[^0-9+]/', '', $phoneRaw);
                    $wa = preg_replace('/[^0-9]/', '', $phoneRaw);
                    if (str_starts_with($wa, '0')) {
                        $wa = '60' . substr($wa, 1);
                    }
                    if ($phoneRaw !== '') {
                        $adminErContactsReady++;
                    }

                    $allergyRaw = trim((string) ($p->allergies ?? ''));
                    $hasAllergy = $allergyRaw !== '' && ! in_array(strtolower($allergyRaw), ['none', 'nil', 'n/a', 'no', 'none recorded', 'no known allergies'], true);

                    $lv = $latestVitalsByUser->get($p->id);
                    $bpText = null;
                    $bpLabel = null;
                    $bpFlagged = false;
                    if ($lv && $lv->systolic_bp !== null) {
                        $bpText = "{$lv->systolic_bp}/" . ($lv->diastolic_bp ?? '—') . ' mmHg';
                        $bpMeta = \App\Models\DailyVital::classifyBp($lv->systolic_bp, $lv->diastolic_bp);
                        $bpLabel = $bpMeta['label'] ?? null;
                        $bpFlagged = ! empty($bpMeta['flagged']);
                        if ($bpFlagged) {
                            $adminErFlaggedBps[] = [
                                'patient' => $p,
                                'bp' => $bpText,
                                'label' => $bpLabel,
                            ];
                        }
                    }

                    return [
                        'model' => $p,
                        'id' => $p->id,
                        'name' => $p->full_name,
                        'blood_type' => $p->blood_type ?: 'Not set',
                        'allergies' => $hasAllergy ? $allergyRaw : 'None recorded',
                        'has_allergy' => $hasAllergy,
                        'phone_raw' => $phoneRaw,
                        'tel' => $tel,
                        'wa' => $wa,
                        'bp_text' => $bpText,
                        'bp_label' => $bpLabel,
                        'bp_flagged' => $bpFlagged,
                    ];
                });

                $adminErHospitals = \App\Models\Specialist::select('hospital_name')
                    ->get()
                    ->unique('hospital_name')
                    ->values();
            } catch (\Throwable) {
                $adminErPatients = collect();
                $adminErFlaggedBps = [];
                $adminErHospitals = collect();
            }
        }

        $alertDotColors = [
            'rose' => 'bg-rose-500',
            'amber' => 'bg-amber-500',
            'indigo' => 'bg-indigo-500',
            'teal' => 'bg-teal-600',
        ];
        $adminErEscalationCount = count($adminErFlaggedBps) + $adminErFlaggedRecords->count();
    @endphp
    <!-- Shared Responsive Navbar (tighter spacing on patient view so About Us never overlaps SOS) -->
    <header class="sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-slate-200 transition-colors duration-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between {{ $isAdmin ? 'gap-3' : 'gap-2' }}">
            <!-- Left: Brand + Primary Nav -->
            <div class="flex items-center {{ $isAdmin ? 'gap-3 xl:gap-5' : 'gap-2.5 xl:gap-3' }} min-w-0">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2 shrink-0">
                    <div class="w-9 h-9 rounded-xl p-1 border border-slate-200/90 shadow-sm flex items-center justify-center shrink-0"
                         style="background-color: #ffffff;">
                        <img src="{{ asset('images/uniqare-mark.png') }}" alt="Uniqare logo" class="w-full h-full object-contain">
                    </div>
                    <div class="leading-tight">
                        <p class="font-bold text-slate-900 text-sm xl:text-base">Uniqare</p>
                        <p class="text-[10px] xl:text-[11px] text-slate-500 whitespace-nowrap">{{ $isAdmin ? 'Admin Console' : 'Universal Care' }}</p>
                    </div>
                </a>

                <nav class="hidden lg:flex items-center gap-0.5">
                    <a href="{{ route('dashboard') }}"
                        class="{{ $isAdmin ? 'px-2 py-2 text-[13px]' : 'px-1.5 py-1.5 text-[12.5px]' }} rounded-xl font-semibold whitespace-nowrap transition {{ request()->routeIs('dashboard') ? $activeDesktop : $inactiveDesktop }}">
                        Home
                    </a>
                    <a href="{{ route('appointments.index') }}"
                        class="{{ $isAdmin ? 'px-2 py-2 text-[13px]' : 'px-1.5 py-1.5 text-[12.5px]' }} rounded-xl font-semibold whitespace-nowrap transition {{ request()->routeIs('appointments.*') ? $activeDesktop : $inactiveDesktop }}">
                        {{ $isAdmin ? 'Bookings' : 'Visits' }}
                    </a>
                    <a href="{{ route('vitals.index') }}"
                        class="{{ $isAdmin ? 'px-2 py-2 text-[13px]' : 'px-1.5 py-1.5 text-[12.5px]' }} rounded-xl font-semibold whitespace-nowrap transition {{ request()->routeIs('vitals.*') ? $activeDesktop : $inactiveDesktop }}">
                        {{ $isAdmin ? 'Monitoring' : 'Vitals' }}
                    </a>
                    <a href="{{ route('records.index') }}"
                        class="{{ $isAdmin ? 'px-2 py-2 text-[13px]' : 'px-1.5 py-1.5 text-[12.5px]' }} rounded-xl font-semibold whitespace-nowrap transition {{ request()->routeIs('records.*') ? $activeDesktop : $inactiveDesktop }}">
                        Records
                    </a>
                    <a href="{{ route('pharmacy.index') }}"
                        class="{{ $isAdmin ? 'px-2 py-2 text-[13px]' : 'px-1.5 py-1.5 text-[12.5px]' }} rounded-xl font-semibold whitespace-nowrap transition inline-flex items-center gap-1 {{ request()->routeIs('pharmacy.*') ? $activeDesktop : $inactiveDesktop }}">
                        <span>Pharmacy</span>
                        @if ($navCartCount > 0)
                            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-teal-700 text-white leading-none">{{ $navCartCount }}</span>
                        @endif
                    </a>
                    @if (!$isAdmin)
                        <a href="{{ route('rewards.index') }}"
                            class="px-1.5 py-1.5 rounded-xl text-[12.5px] font-semibold whitespace-nowrap transition {{ request()->routeIs('rewards.*', 'avatar.*') ? $activeDesktop : $inactiveDesktop }}">
                            Rewards
                        </a>
                        @include('partials.about_mega_menu')
                    @else
                        <a href="{{ route('about') }}"
                            class="px-2 py-2 rounded-xl text-[13px] font-semibold whitespace-nowrap transition {{ request()->routeIs('about') ? $activeDesktop : $inactiveDesktop }}">
                            About
                        </a>
                    @endif
                </nav>
            </div>

            <!-- Right Desktop Controls -->
            <div class="hidden lg:flex items-center {{ $isAdmin ? 'gap-1.5 xl:gap-2' : 'gap-1 xl:gap-1.5' }} shrink-0">
                @if ($isAdmin)
                    <!-- Admin Emergency Response Desk Button -->
                    <button type="button" data-sos-open aria-label="Open Clinic Emergency Response Desk" title="Clinic ER Desk & Patient Safety Console"
                        class="px-2.5 xl:px-3 py-2 rounded-xl text-xs font-bold bg-amber-600 hover:bg-amber-700 text-white transition whitespace-nowrap inline-flex items-center gap-1.5 shadow-sm">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 3v5c0 4.97-3.05 9.16-7 10.5C8.05 20.16 5 15.97 5 11V6l7-3z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01"/>
                        </svg>
                        <span>ER Desk</span>
                        @if ($adminErEscalationCount > 0)
                            <span class="px-1.5 py-0.5 rounded-full bg-white text-amber-800 text-[10px] font-extrabold leading-none">
                                {{ $adminErEscalationCount }}
                            </span>
                        @endif
                    </button>
                @else
                    <!-- Patient Personal Emergency SOS Button -->
                    <button type="button" data-sos-open aria-label="Open Emergency SOS" title="Emergency SOS (999 & Medical ID)"
                        class="uq-sos-pulse px-2.5 py-1.5 rounded-xl text-xs font-extrabold tracking-wide bg-rose-600 hover:bg-rose-700 text-white transition whitespace-nowrap inline-flex items-center gap-1 shadow-sm">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                        </svg>
                        <span>SOS</span>
                    </button>
                @endif

                @if ($isAdmin)
                    <a href="{{ route('appointments.create') }}"
                        class="px-3 py-2 rounded-xl text-xs font-semibold whitespace-nowrap transition shadow-sm {{ $primaryBtn }}">
                        + Book
                    </a>
                @else
                    @includeIf('partials.caregiver_switcher', [
                        'switchId' => 'cg-profile-switch-desktop',
                        'variant' => 'navbar',
                    ])
                @endif

                @if (!$isAdmin)
                    <a href="{{ route('rewards.index') }}" title="Open Wellness Rewards"
                        class="hidden xl:inline-flex bg-amber-100 hover:bg-amber-200 text-amber-800 text-[11px] font-bold px-2 py-1 rounded-full whitespace-nowrap transition">
                        {{ number_format($navPoints) }} pts
                    </a>
                @else
                    <span class="hidden xl:inline-flex bg-slate-100 text-slate-700 text-xs font-semibold px-2.5 py-1.5 rounded-full whitespace-nowrap">
                        Admin
                    </span>
                @endif

                <!-- PWA Install Button (Auto-shown only when browser supports install prompt) -->
                <button type="button" data-pwa-install-btn aria-label="Install Uniqare App" title="Install Uniqare App"
                    class="hidden {{ $isAdmin ? 'p-2' : 'p-1.5' }} rounded-xl border border-teal-200 bg-teal-50 text-teal-800 hover:bg-teal-100 transition shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V4"/>
                    </svg>
                </button>

                <!-- Dark Mode Toggle (Desktop) -->
                <button type="button" data-theme-toggle aria-label="Toggle dark mode" aria-pressed="false" title="Switch to dark mode"
                    class="{{ $isAdmin ? 'p-2' : 'p-1.5' }} rounded-xl border border-slate-200 text-slate-600 hover:text-slate-900 hover:bg-slate-100 transition shrink-0">
                    <svg class="w-4 h-4 dark:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3a7 7 0 009.79 9.79z"/>
                    </svg>
                    <svg class="w-4 h-4 hidden dark:block text-amber-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="4"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41"/>
                    </svg>
                </button>

                <!-- Festive Song Mute/Unmute (Desktop) -->
                <button type="button" data-festive-audio-toggle aria-label="Mute festive music" aria-pressed="false" title="Mute festive music"
                    class="{{ $isAdmin ? 'p-2' : 'p-1.5' }} rounded-xl border border-teal-200 bg-teal-50 text-teal-700 hover:bg-teal-100 transition shrink-0">
                    <svg data-audio-icon-on class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5L6 9H2v6h4l5 4V5z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.54 8.46a5 5 0 010 7.07"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.07 4.93a10 10 0 010 14.14"/>
                    </svg>
                    <svg data-audio-icon-off class="w-4 h-4 hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5L6 9H2v6h4l5 4V5z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M23 9l-6 6M17 9l6 6"/>
                    </svg>
                </button>

                <!-- Festive / Default Theme Switch (Desktop) -->
                <button type="button" data-festive-theme-toggle aria-label="Switch to default theme" aria-pressed="true" title="Festive theme active — click for default theme"
                    class="{{ $isAdmin ? 'p-2' : 'p-1.5' }} rounded-xl border border-amber-200 bg-amber-50 text-amber-700 hover:bg-amber-100 transition shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9L12 3z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 16l.7 1.8L21.5 18.5l-1.8.7L19 21l-.7-1.8-1.8-.7 1.8-.7L19 16z"/>
                    </svg>
                </button>

                <!-- Live Notification Bell -->
                <div class="relative shrink-0" id="notif-container">
                    <button type="button" id="notif-btn" aria-label="Notifications" aria-expanded="false"
                        class="relative {{ $isAdmin ? 'p-2' : 'p-1.5' }} rounded-xl border border-slate-200 text-slate-600 hover:text-slate-900 hover:bg-slate-100 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                        </svg>
                        @if (count($navAlerts) > 0)
                            <span class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-600 text-white text-[10px] font-bold flex items-center justify-center ring-2 ring-white">
                                {{ count($navAlerts) }}
                            </span>
                        @endif
                    </button>

                    <div id="notif-panel"
                        class="hidden absolute right-0 mt-2 w-80 bg-white rounded-2xl border border-slate-200 shadow-xl overflow-hidden z-40">
                        <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
                            <p class="text-xs font-bold text-slate-900 uppercase tracking-wider">Alerts &amp; Reminders</p>
                            <span class="text-[11px] font-semibold text-slate-400">{{ count($navAlerts) }} active</span>
                        </div>

                        @if (empty($navAlerts))
                            <div class="px-4 py-6 text-center text-xs text-slate-500">
                                All clear — no alerts right now.
                            </div>
                        @else
                            <div class="divide-y divide-slate-100 max-h-80 overflow-y-auto">
                                @foreach ($navAlerts as $alert)
                                    <a href="{{ $alert['url'] }}"
                                        class="flex items-start gap-3 px-4 py-3 hover:bg-slate-50 transition">
                                        <span class="w-2 h-2 rounded-full mt-1.5 shrink-0 {{ $alertDotColors[$alert['tone']] ?? 'bg-slate-400' }}"></span>
                                        <div class="min-w-0">
                                            <p class="text-xs font-bold text-slate-900">{{ $alert['title'] }}</p>
                                            <p class="text-[11px] text-slate-500 mt-0.5 leading-snug">{{ $alert['sub'] }}</p>
                                        </div>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <!-- User Pill -->
                <div class="flex items-center gap-1.5 {{ $isAdmin ? 'pl-2' : 'pl-1.5' }} border-l border-slate-200 shrink-0">
                    <a href="{{ route('profile.edit') }}"
                        class="w-8 h-8 rounded-full {{ $isAdmin ? 'bg-slate-200 text-slate-800 hover:ring-slate-400' : 'bg-teal-100 text-teal-800 hover:ring-teal-500 overflow-hidden' }} text-xs font-bold flex items-center justify-center shrink-0 hover:ring-2 hover:ring-offset-1 dark:hover:ring-offset-slate-900 transition"
                        title="{{ $navUser->full_name }} — {{ $isAdmin ? 'Account Settings' : 'Profile, Avatar & Medical ID' }}">
                        @if (!$isAdmin && !empty($navAvatarLayers))
                            <x-avatar-character :layers="$navAvatarLayers" mode="portrait" class="w-8 h-8" />
                        @else
                            {{ $navInitials }}
                        @endif
                    </a>
                    <form method="POST" action="{{ route('logout') }}" data-turbo="false" data-confirm="Are you sure you want to log out of Uniqare?" data-confirm-title="Log Out" data-confirm-btn="Log Out" data-confirm-tone="rose">
                        @csrf
                        <button type="submit" class="text-xs font-semibold text-rose-600 hover:text-rose-700 hover:underline {{ $isAdmin ? 'px-1' : 'px-0.5' }} whitespace-nowrap">
                            Log Out
                        </button>
                    </form>
                </div>
            </div>

            <!-- Mobile Right Controls -->
            <div class="flex lg:hidden items-center gap-1.5 shrink-0">
                @if ($isAdmin)
                    <button type="button" data-sos-open aria-label="Open Clinic Emergency Response Desk"
                        class="px-2.5 py-2 rounded-xl text-[11px] font-bold bg-amber-600 hover:bg-amber-700 text-white transition whitespace-nowrap inline-flex items-center gap-1">
                        <span>ER Desk</span>
                        @if ($adminErEscalationCount > 0)
                            <span class="px-1 rounded-full bg-white text-amber-800 text-[9px] font-extrabold leading-tight">{{ $adminErEscalationCount }}</span>
                        @endif
                    </button>
                @else
                    <button type="button" data-sos-open aria-label="Open Emergency SOS"
                        class="uq-sos-pulse px-2.5 py-2 rounded-xl text-[11px] font-extrabold tracking-wide bg-rose-600 hover:bg-rose-700 text-white transition">
                        SOS
                    </button>
                @endif

                <!-- Dark Mode Toggle (Mobile) -->
                <button type="button" data-theme-toggle aria-label="Toggle dark mode" aria-pressed="false" title="Switch to dark mode"
                    class="p-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-100 transition">
                    <svg class="w-5 h-5 dark:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3a7 7 0 009.79 9.79z"/>
                    </svg>
                    <svg class="w-5 h-5 hidden dark:block text-amber-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="4"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41"/>
                    </svg>
                </button>

                <!-- Festive Song Mute/Unmute (Mobile Top Right) -->
                <button type="button" data-festive-audio-toggle aria-label="Mute festive music" aria-pressed="false" title="Mute festive music"
                    class="p-2 rounded-xl border border-teal-200 bg-teal-50 text-teal-700 hover:bg-teal-100 transition">
                    <svg data-audio-icon-on class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5L6 9H2v6h4l5 4V5z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.54 8.46a5 5 0 010 7.07"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.07 4.93a10 10 0 010 14.14"/>
                    </svg>
                    <svg data-audio-icon-off class="w-5 h-5 hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5L6 9H2v6h4l5 4V5z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M23 9l-6 6M17 9l6 6"/>
                    </svg>
                </button>

                @if (count($navAlerts) > 0)
                    <a href="{{ $navAlerts[0]['url'] }}" aria-label="View alerts"
                        class="relative p-2 rounded-xl border border-slate-200 text-slate-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                        </svg>
                        <span class="absolute -top-1 -right-1 min-w-[16px] h-[16px] px-1 rounded-full bg-rose-600 text-white text-[9px] font-bold flex items-center justify-center">
                            {{ count($navAlerts) }}
                        </span>
                    </a>
                @endif

                <button type="button" onclick="toggleMobileMenu()" aria-label="Toggle menu"
                    class="p-2 rounded-xl border border-slate-200 text-slate-700 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
            </div>
        </div>

        <!-- Mobile Menu Drawer -->
        <div id="mobile-menu" class="hidden lg:hidden border-t border-slate-200 bg-white px-4 py-3 space-y-1.5 shadow-sm">
            <a href="{{ route('dashboard') }}"
                class="block px-3 py-2 rounded-xl text-sm font-semibold {{ request()->routeIs('dashboard') ? $activeDesktop : $inactiveDesktop }}">
                Home
            </a>
            <a href="{{ route('appointments.index') }}"
                class="block px-3 py-2 rounded-xl text-sm font-semibold {{ request()->routeIs('appointments.*') ? $activeDesktop : $inactiveDesktop }}">
                {{ $mobileNavVisitsLabel }}
            </a>
            <a href="{{ route('vitals.index') }}"
                class="block px-3 py-2 rounded-xl text-sm font-semibold {{ request()->routeIs('vitals.*') ? $activeDesktop : $inactiveDesktop }}">
                {{ $isAdmin ? 'Patient Monitoring' : 'Vitals & BMI' }}
            </a>
            <a href="{{ route('records.index') }}"
                class="block px-3 py-2 rounded-xl text-sm font-semibold {{ request()->routeIs('records.*') ? $activeDesktop : $inactiveDesktop }}">
                {{ $isAdmin ? 'Health Records' : 'My Records' }}
            </a>
            <a href="{{ route('pharmacy.index') }}"
                class="flex items-center justify-between px-3 py-2 rounded-xl text-sm font-semibold {{ request()->routeIs('pharmacy.*') ? $activeDesktop : $inactiveDesktop }}">
                <span>{{ $isAdmin ? 'Pharmacy Console' : 'E-Pharmacy' }}</span>
                @if ($navCartCount > 0)
                    <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-teal-700 text-white">{{ $navCartCount }}</span>
                @endif
            </a>
            @if (!$isAdmin)
                <a href="{{ route('rewards.index') }}"
                    class="flex items-center justify-between px-3 py-2 rounded-xl text-sm font-semibold {{ request()->routeIs('rewards.*') ? $activeDesktop : $inactiveDesktop }}">
                    <span>Wellness Rewards</span>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800">{{ number_format($navPoints) }} pts</span>
                </a>
                <a href="{{ route('avatar.studio') }}"
                    class="block px-3 py-2 rounded-xl text-sm font-semibold {{ request()->routeIs('avatar.*') ? $activeDesktop : $inactiveDesktop }}">
                    Avatar Studio
                </a>
            @endif
            <a href="{{ route('about') }}"
                class="block px-3 py-2 rounded-xl text-sm font-semibold {{ request()->routeIs('about') ? $activeDesktop : $inactiveDesktop }}">
                About Us
            </a>
            <a href="{{ route('profile.edit') }}"
                class="block px-3 py-2 rounded-xl text-sm font-semibold {{ request()->routeIs('profile.*') ? $activeDesktop : $inactiveDesktop }}">
                {{ $isAdmin ? 'Account Settings' : 'Profile & Medical ID' }}
            </a>

            <button type="button" data-festive-theme-toggle data-festive-variant="drawer" aria-pressed="true"
                class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-sm font-semibold border border-amber-200 bg-amber-50 text-amber-800 hover:bg-amber-100 transition">
                <span>Display Theme</span>
                <span data-festive-theme-label class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-white text-amber-800">Festive</span>
            </button>

            <button type="button" data-pwa-install-btn
                class="hidden w-full px-3 py-2.5 rounded-xl text-sm font-semibold text-center bg-teal-50 text-teal-800 border border-teal-200 hover:bg-teal-100 transition">
                Install Uniqare App
            </button>

            <div class="pt-1 flex items-center gap-2">
                @if ($isAdmin)
                    <a href="{{ route('appointments.create') }}"
                        class="flex-1 px-3 py-2.5 rounded-xl text-sm font-semibold text-center {{ $primaryBtn }}">
                        {{ $mobileCtaLabel }}
                    </a>
                    <button type="button" data-sos-open
                        class="px-4 py-2.5 rounded-xl text-sm font-bold bg-amber-600 hover:bg-amber-700 text-white shrink-0">
                        ER Desk
                    </button>
                @else
                    <div class="flex-1 min-w-0">
                        @includeIf('partials.caregiver_switcher', [
                            'switchId' => 'cg-profile-switch-mobile',
                            'variant' => 'mobile',
                        ])
                    </div>
                    <button type="button" data-sos-open
                        class="px-4 py-2.5 rounded-xl text-sm font-extrabold bg-rose-600 hover:bg-rose-700 text-white shrink-0">
                        SOS
                    </button>
                @endif
            </div>
            <div class="pt-2.5 mt-2 border-t border-slate-100 flex items-center justify-between">
                <span class="text-xs font-medium text-slate-600">
                    {{ $navUser->full_name }}
                    @if (!$isAdmin)
                        • <strong class="text-amber-700">{{ number_format($navPoints) }} pts</strong>
                    @else
                        • <strong class="text-slate-500">Admin</strong>
                    @endif
                </span>
                <form method="POST" action="{{ route('logout') }}" data-turbo="false" data-confirm="Are you sure you want to log out of Uniqare?" data-confirm-title="Log Out" data-confirm-btn="Log Out" data-confirm-tone="rose">
                    @csrf
                    <button type="submit" class="text-sm font-semibold text-rose-600">Log Out</button>
                </form>
            </div>
        </div>
    </header>

    <!-- Floating Toast Stack -->
    <div id="uq-toast-container" class="fixed top-20 right-4 z-50 flex flex-col gap-2.5 w-[calc(100vw-2rem)] max-w-sm pointer-events-none" aria-live="polite"></div>

    <!-- Main Content -->
    <main class="flex-1 w-full max-w-7xl mx-auto px-4 sm:px-6 py-6 space-y-6">
        @if ($errors->any())
            <div class="rounded-2xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-700 shadow-sm">
                <p class="font-semibold mb-1">Please fix the following:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <!-- Subtle App Footer -->
    <footer class="border-t border-slate-200/80 bg-white/60 mt-10 transition-colors duration-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-4 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-400">
            <p class="flex items-center gap-2">
                <span class="w-5 h-5 rounded-md p-0.5 border border-slate-200 inline-flex items-center justify-center shrink-0" style="background-color: #ffffff;">
                    <img src="{{ asset('images/uniqare-mark.png') }}" alt="" class="w-full h-full object-contain">
                </span>
                <span><strong class="text-slate-600">Uniqare</strong> Universal Care &bull; Shah Alam, Malaysia</span>
            </p>
            <div class="flex items-center gap-3">
                <a href="{{ route('about') }}" class="hover:text-teal-700 font-semibold transition">About Us</a>
                <span>&bull;</span>
                <button type="button" data-sos-open class="{{ $isAdmin ? 'text-amber-600' : 'text-rose-600' }} hover:underline font-semibold">
                    {{ $isAdmin ? 'Clinic ER Desk' : 'Emergency SOS' }}
                </button>
            </div>
        </div>
    </footer>
    @if ($isAdmin)
        <!-- ADMIN: Clinic Emergency Response Desk Modal -->
        <div id="uq-sos-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="uq-er-title">
            <div id="uq-sos-backdrop" class="fixed inset-0 bg-slate-900/60 backdrop-blur-[2px]"></div>
            <div class="uq-modal-in relative bg-white rounded-3xl border border-amber-200 shadow-2xl max-w-2xl w-full max-h-[90vh] overflow-y-auto p-6 space-y-5">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <div class="w-11 h-11 rounded-2xl bg-amber-600 text-white flex items-center justify-center shrink-0 shadow-sm">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 3v5c0 4.97-3.05 9.16-7 10.5C8.05 20.16 5 15.97 5 11V6l7-3z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01"/>
                            </svg>
                        </div>
                        <div>
                            <h3 id="uq-er-title" class="text-lg font-extrabold text-slate-900">Clinic Emergency Response Desk</h3>
                            <p class="text-xs text-slate-500 mt-0.5">Admin Operations &bull; Triage Escalations &amp; Patient Emergency Contacts</p>
                        </div>
                    </div>
                    <button type="button" id="uq-sos-close" aria-label="Close ER Desk modal"
                        class="p-2 rounded-xl text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <!-- Live Escalation KPIs -->
                <div class="grid grid-cols-3 gap-2.5">
                    <a href="{{ route('vitals.index') }}" class="rounded-2xl border {{ count($adminErFlaggedBps) > 0 ? 'border-rose-200 bg-rose-50' : 'border-slate-200 bg-slate-50' }} p-3 hover:opacity-90 transition">
                        <p class="text-[10px] font-bold uppercase tracking-wide {{ count($adminErFlaggedBps) > 0 ? 'text-rose-700' : 'text-slate-500' }}">Flagged BP</p>
                        <p class="text-xl font-extrabold {{ count($adminErFlaggedBps) > 0 ? 'text-rose-700' : 'text-slate-900' }} mt-0.5">{{ count($adminErFlaggedBps) }}</p>
                    </a>
                    <a href="{{ route('records.index', ['status_group' => 'flagged']) }}" class="rounded-2xl border {{ $adminErFlaggedRecords->count() > 0 ? 'border-amber-200 bg-amber-50' : 'border-slate-200 bg-slate-50' }} p-3 hover:opacity-90 transition">
                        <p class="text-[10px] font-bold uppercase tracking-wide {{ $adminErFlaggedRecords->count() > 0 ? 'text-amber-800' : 'text-slate-500' }}">Flagged Records</p>
                        <p class="text-xl font-extrabold {{ $adminErFlaggedRecords->count() > 0 ? 'text-amber-800' : 'text-slate-900' }} mt-0.5">{{ $adminErFlaggedRecords->count() }}</p>
                    </a>
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-3">
                        <p class="text-[10px] font-bold uppercase tracking-wide text-slate-500">Contacts Ready</p>
                        <p class="text-xl font-extrabold text-teal-700 mt-0.5">{{ $adminErContactsReady }}/{{ $adminErPatients->count() }}</p>
                    </div>
                </div>

                <!-- Priority Escalations -->
                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-bold text-slate-900 uppercase tracking-wide">Active Clinical Escalations</p>
                        @if ($adminErEscalationCount > 0)
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700">{{ $adminErEscalationCount }} open</span>
                        @else
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700">All Clear</span>
                        @endif
                    </div>

                    @if ($adminErEscalationCount === 0)
                        <p class="text-xs text-slate-500">No flagged latest blood pressure readings or abnormal health records right now.</p>
                    @else
                        <div class="space-y-2 max-h-40 overflow-y-auto pr-1">
                            @foreach ($adminErFlaggedBps as $fb)
                                <div class="flex items-center justify-between gap-3 rounded-xl bg-white border border-rose-200 px-3 py-2 text-xs">
                                    <div class="min-w-0">
                                        <p class="font-bold text-slate-900 truncate">{{ $fb['patient']->full_name }}</p>
                                        <p class="text-[11px] text-rose-700">BP {{ $fb['bp'] }} &bull; {{ $fb['label'] }}</p>
                                    </div>
                                    <a href="{{ route('vitals.patient', $fb['patient']) }}" class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100 shrink-0 transition">
                                        View Vitals
                                    </a>
                                </div>
                            @endforeach
                            @foreach ($adminErFlaggedRecords->take(5) as $fr)
                                @php
                                    $frPatientName = $adminErPatientsById->get((int) $fr->user_id)?->full_name ?? 'Patient #' . $fr->user_id;
                                    $frDateLabel = $fr->record_date ? \Carbon\Carbon::parse($fr->record_date)->format('d M Y') : '';
                                @endphp
                                <div class="flex items-center justify-between gap-3 rounded-xl bg-white border border-amber-200 px-3 py-2 text-xs">
                                    <div class="min-w-0">
                                        <p class="font-bold text-slate-900 truncate">{{ $frPatientName }} — {{ $fr->title }}</p>
                                        <p class="text-[11px] text-amber-800">Status: {{ $fr->result_status }}@if ($frDateLabel) &bull; {{ $frDateLabel }}@endif</p>
                                    </div>
                                    <a href="{{ route('records.show', $fr) }}" class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200 hover:bg-amber-100 shrink-0 transition">
                                        Review
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- Patient Emergency Contact Directory -->
                <div class="space-y-2.5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <p class="text-xs font-bold text-slate-900 uppercase tracking-wide">Patient Emergency Directory</p>
                        <input type="text" id="uq-er-search" placeholder="Search name, blood type, allergy..."
                            class="w-full sm:w-60 px-3 py-1.5 rounded-xl border border-slate-200 text-xs focus:outline-none focus:ring-2 focus:ring-amber-500">
                    </div>

                    @if ($adminErPatients->isEmpty())
                        <p class="text-xs text-slate-500 rounded-2xl border border-slate-200 bg-slate-50 p-4">No patient accounts found.</p>
                    @else
                        <div id="uq-er-patient-list" class="space-y-2 max-h-56 overflow-y-auto pr-1">
                            @foreach ($adminErPatients as $ep)
                                @php
                                    $briefText = "UNIQARE DISPATCH BRIEF\nPatient: {$ep['name']}\nBlood Type: {$ep['blood_type']}\nAllergies: {$ep['allergies']}\nEmergency Contact: " . ($ep['phone_raw'] !== '' ? $ep['phone_raw'] : 'Not set') . ($ep['bp_text'] ? "\nLatest BP: {$ep['bp_text']} ({$ep['bp_label']})" : '');
                                    $waBrief = $ep['wa'] ? "https://wa.me/{$ep['wa']}?text=" . rawurlencode($briefText) : '';
                                    $searchKey = strtolower($ep['name'] . ' ' . $ep['blood_type'] . ' ' . $ep['allergies']);
                                @endphp
                                <div data-er-patient="{{ $searchKey }}"
                                     class="rounded-2xl border {{ $ep['bp_flagged'] ? 'border-rose-200 bg-rose-50/60' : 'border-slate-200 bg-white' }} p-3 space-y-2">
                                    <div class="flex flex-wrap items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <p class="text-xs font-extrabold text-slate-900">{{ $ep['name'] }}</p>
                                                <span class="px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-700">{{ $ep['blood_type'] }}</span>
                                                @if ($ep['has_allergy'])
                                                    <span class="px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-rose-100 text-rose-700">Allergy: {{ $ep['allergies'] }}</span>
                                                @endif
                                                @if ($ep['bp_text'])
                                                    <span class="px-1.5 py-0.5 rounded-md text-[10px] font-bold {{ $ep['bp_flagged'] ? 'bg-rose-600 text-white' : 'bg-emerald-100 text-emerald-800' }}">
                                                        BP {{ $ep['bp_text'] }}
                                                    </span>
                                                @endif
                                            </div>
                                            <p class="text-[11px] text-slate-500 mt-0.5">
                                                Emergency Contact: <strong class="text-slate-700">{{ $ep['phone_raw'] !== '' ? $ep['phone_raw'] : 'Not set' }}</strong>
                                            </p>
                                        </div>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        @if ($ep['tel'] !== '')
                                            <a href="tel:{{ $ep['tel'] }}"
                                               class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-900 hover:bg-slate-800 text-white transition">
                                                Call Contact
                                            </a>
                                            <a href="{{ $waBrief }}" target="_blank" rel="noopener"
                                               class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200 hover:bg-emerald-100 transition">
                                                WhatsApp
                                            </a>
                                        @endif
                                        <button type="button" data-er-copy="{{ $briefText }}"
                                            class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-100 text-slate-700 hover:bg-slate-200 transition">
                                            Copy Brief
                                        </button>
                                        <a href="{{ route('vitals.patient', $ep['model']) }}"
                                           class="px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-sky-50 text-sky-800 border border-sky-200 hover:bg-sky-100 transition">
                                            Vitals
                                        </a>
                                        <a href="{{ route('records.patient-summary-pdf', $ep['model']) }}"
                                           class="px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-indigo-50 text-indigo-800 border border-indigo-200 hover:bg-indigo-100 transition">
                                            Summary PDF
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- Dispatch & Partner Hospital ER Links -->
                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-xs font-bold text-slate-900 uppercase tracking-wide">Dispatch &amp; Hospital Transfer</p>
                        <a href="tel:999"
                           class="px-3 py-1.5 rounded-xl text-xs font-extrabold bg-rose-600 hover:bg-rose-700 text-white shadow-sm transition">
                            Dial MERS 999
                        </a>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <a href="https://www.google.com/maps/search/?api=1&query=hospital+emergency+Shah+Alam" target="_blank" rel="noopener"
                           class="px-2.5 py-1.5 rounded-xl text-[11px] font-semibold bg-white border border-slate-200 text-sky-800 hover:bg-sky-50 transition">
                            Nearest ER (Shah Alam) →
                        </a>
                        @foreach ($adminErHospitals as $hosp)
                            <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($hosp->hospital_name . ' Shah Alam emergency') }}" target="_blank" rel="noopener"
                               class="px-2.5 py-1.5 rounded-xl text-[11px] font-semibold bg-white border border-slate-200 text-slate-700 hover:bg-slate-100 transition">
                                {{ $hosp->hospital_name }} →
                            </a>
                        @endforeach
                    </div>
                </div>

                <p class="text-[10px] text-slate-400 leading-relaxed">
                    Admin Console mode: personal Medical ID &amp; GPS sharing appear only on patient accounts. For immediate ambulance dispatch in Malaysia, dial <strong>999</strong>.
                </p>
            </div>
        </div>
    @else
        <!-- PATIENT: Personal Emergency SOS Modal -->
        <div id="uq-sos-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="uq-sos-title">
            <div id="uq-sos-backdrop" class="fixed inset-0 bg-slate-900/60 backdrop-blur-[2px]"></div>
            <div class="uq-modal-in relative bg-white rounded-3xl border border-rose-200 shadow-2xl max-w-lg w-full max-h-[90vh] overflow-y-auto p-6 space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <div class="w-11 h-11 rounded-2xl bg-rose-600 text-white flex items-center justify-center shrink-0 shadow-sm">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                            </svg>
                        </div>
                        <div>
                            <h3 id="uq-sos-title" class="text-lg font-extrabold text-slate-900">Emergency SOS</h3>
                            <p class="text-xs text-slate-500 mt-0.5">Malaysia MERS 999 &bull; Instant Medical ID &amp; GPS Alert</p>
                        </div>
                    </div>
                    <button type="button" id="uq-sos-close" aria-label="Close SOS modal"
                        class="p-2 rounded-xl text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <!-- Primary Call Actions -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <a href="tel:999"
                        class="flex items-center justify-center gap-2 px-4 py-3.5 rounded-2xl bg-rose-600 hover:bg-rose-700 text-white text-sm font-extrabold shadow-sm transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.95.68l1.5 4.49a1 1 0 01-.5 1.21l-2.26 1.13a11.04 11.04 0 005.52 5.52l1.13-2.26a1 1 0 011.21-.5l4.49 1.5a1 1 0 01.68.95V19a2 2 0 01-2 2h-1C9.72 21 3 14.28 3 6V5z"/>
                        </svg>
                        Call 999 Now
                    </a>

                    @if ($sosTel !== '')
                        <a href="tel:{{ $sosTel }}"
                            class="flex items-center justify-center gap-2 px-4 py-3.5 rounded-2xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold shadow-sm transition">
                            Call Contact: {{ $sosPhoneRaw }}
                        </a>
                    @else
                        <a href="{{ route('profile.edit') }}"
                            class="flex items-center justify-center gap-2 px-4 py-3.5 rounded-2xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                            + Add Emergency Phone
                        </a>
                    @endif
                </div>

                <!-- Live GPS Fetcher -->
                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-bold text-slate-900">Your Live Location</p>
                        <button type="button" id="uq-sos-gps-btn"
                            class="px-3 py-1.5 rounded-xl text-[11px] font-bold bg-teal-700 hover:bg-teal-800 text-white transition">
                            Get GPS Location
                        </button>
                    </div>
                    <p id="uq-sos-gps-status" class="text-xs text-slate-500">
                        Tap <strong>Get GPS Location</strong> to attach your coordinates and Google Maps pin to emergency messages.
                    </p>
                    <div id="uq-sos-gps-links" class="hidden flex flex-wrap gap-2 pt-0.5">
                        <a id="uq-sos-map-pin" href="#" target="_blank" rel="noopener"
                            class="px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-white border border-slate-200 text-teal-800 hover:bg-teal-50 transition">
                            Open Map Pin →
                        </a>
                        <a id="uq-sos-nearby-hospitals" href="https://www.google.com/maps/search/?api=1&query=hospital+emergency+Shah+Alam" target="_blank" rel="noopener"
                            class="px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-white border border-slate-200 text-sky-800 hover:bg-sky-50 transition">
                            Nearest Emergency Hospitals →
                        </a>
                    </div>
                </div>

                <!-- Share SOS Alert -->
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                    <a id="uq-sos-whatsapp" href="#" target="_blank" rel="noopener"
                        class="px-3 py-2.5 rounded-xl text-xs font-bold text-center bg-emerald-50 text-emerald-800 border border-emerald-200 hover:bg-emerald-100 transition">
                        WhatsApp Alert
                    </a>
                    <a id="uq-sos-sms" href="#"
                        class="px-3 py-2.5 rounded-xl text-xs font-bold text-center bg-sky-50 text-sky-800 border border-sky-200 hover:bg-sky-100 transition">
                        Send SMS
                    </a>
                    <button type="button" id="uq-sos-copy"
                        class="col-span-2 sm:col-span-1 px-3 py-2.5 rounded-xl text-xs font-bold bg-slate-100 text-slate-800 hover:bg-slate-200 transition">
                        Copy Message
                    </button>
                </div>

                <!-- Medical ID Snapshot -->
                <div class="rounded-2xl border border-slate-200 p-4 space-y-2 text-xs">
                    <div class="flex items-center justify-between">
                        <p class="font-bold text-slate-900 uppercase tracking-wide text-[11px]">Medical ID for Responders</p>
                        <a href="{{ route('profile.edit') }}" class="text-[11px] font-semibold text-teal-700 hover:underline">Edit →</a>
                    </div>
                    <div class="flex justify-between gap-2 py-1 border-b border-slate-100">
                        <span class="text-slate-500">Name</span>
                        <span class="font-bold text-slate-900 text-right">{{ $navUser->full_name }}</span>
                    </div>
                    <div class="flex justify-between gap-2 py-1 border-b border-slate-100">
                        <span class="text-slate-500">Blood Type</span>
                        <span class="font-extrabold text-slate-900">{{ $navUser->blood_type ?? 'Not set' }}</span>
                    </div>
                    <div class="flex justify-between gap-2 py-1 border-b border-slate-100">
                        <span class="text-slate-500">Allergies</span>
                        <span class="font-bold {{ $sosHasAllergies ? 'text-rose-700' : 'text-slate-700' }} text-right">
                            {{ $sosHasAllergies ? $sosAllergiesRaw : 'None recorded' }}
                        </span>
                    </div>
                    <div class="flex justify-between gap-2 pt-1">
                        <span class="text-slate-500">Emergency Contact</span>
                        <span class="font-semibold text-slate-900">{{ $sosPhoneRaw !== '' ? $sosPhoneRaw : 'Not set' }}</span>
                    </div>
                </div>

                <div class="flex items-center justify-between gap-2 pt-1">
                    <a href="https://www.google.com/maps/search/?api=1&query=hospital+emergency+Shah+Alam" target="_blank" rel="noopener"
                        class="text-[11px] font-semibold text-sky-700 hover:underline">
                        Find Hospital ER in Shah Alam →
                    </a>
                    <button type="button" id="uq-sos-share-native"
                        class="hidden text-[11px] font-semibold text-teal-700 hover:underline">
                        More Share Options
                    </button>
                </div>

                <p class="text-[10px] text-slate-400 leading-relaxed">
                    For life-threatening emergencies in Malaysia, dial <strong>999</strong> immediately. This tool prepares your Medical ID &amp; GPS link for rapid sharing.
                </p>
            </div>
        </div>
    @endif

    <!-- Reusable Custom Confirmation Modal -->
    <div id="uq-confirm-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="uq-confirm-title">
        <div id="uq-confirm-backdrop" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[2px]"></div>
        <div class="uq-modal-in relative bg-white rounded-3xl border border-slate-200 shadow-2xl max-w-md w-full p-6 space-y-4">
            <div class="flex items-start gap-3.5">
                <div id="uq-confirm-icon-wrap" class="w-10 h-10 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <h3 id="uq-confirm-title" class="text-base font-bold text-slate-900">Please Confirm</h3>
                    <p id="uq-confirm-message" class="text-sm text-slate-600 mt-1 leading-relaxed">Are you sure you want to continue?</p>
                </div>
            </div>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" id="uq-confirm-cancel"
                    class="px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 transition">
                    Cancel
                </button>
                <button type="button" id="uq-confirm-ok"
                    class="px-5 py-2 rounded-xl text-sm font-semibold text-white bg-rose-600 hover:bg-rose-700 shadow-sm transition">
                    Confirm
                </button>
            </div>
        </div>
    </div>

    <script>
        function toggleMobileMenu() {
            const menu = document.getElementById('mobile-menu');
            if (menu) menu.classList.toggle('hidden');
        }

        // Global Toast Helper
        window.uniqareToast = function (message, type = 'success', duration = 5000) {
            const container = document.getElementById('uq-toast-container');
            if (!container || !message) return;

            const themes = {
                success: { wrap: 'bg-white border-emerald-200 text-slate-800', bar: 'bg-emerald-500', iconBg: 'bg-emerald-100 text-emerald-700', title: 'Success' },
                error: { wrap: 'bg-white border-rose-200 text-slate-800', bar: 'bg-rose-500', iconBg: 'bg-rose-100 text-rose-700', title: 'Action Needed' },
                info: { wrap: 'bg-white border-teal-200 text-slate-800', bar: 'bg-teal-600', iconBg: 'bg-teal-100 text-teal-700', title: 'Notice' },
            };
            const t = themes[type] || themes.info;

            const toast = document.createElement('div');
            toast.className = `uq-toast-in pointer-events-auto relative overflow-hidden rounded-2xl border ${t.wrap} shadow-lg px-4 py-3.5 pr-9 flex items-start gap-3`;
            toast.setAttribute('role', 'status');

            const iconWrap = document.createElement('div');
            iconWrap.className = `w-7 h-7 rounded-xl ${t.iconBg} flex items-center justify-center shrink-0 mt-0.5`;
            iconWrap.innerHTML = type === 'error'
                ? '<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>'
                : '<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>';

            const body = document.createElement('div');
            body.className = 'min-w-0 text-xs leading-relaxed';
            const titleEl = document.createElement('p');
            titleEl.className = 'font-bold text-slate-900';
            titleEl.textContent = t.title;
            const msgEl = document.createElement('p');
            msgEl.className = 'text-slate-600 mt-0.5';
            msgEl.textContent = message;
            body.append(titleEl, msgEl);

            const closeBtn = document.createElement('button');
            closeBtn.type = 'button';
            closeBtn.className = 'absolute top-2.5 right-2.5 text-slate-400 hover:text-slate-700 p-1 rounded-lg';
            closeBtn.setAttribute('aria-label', 'Dismiss notification');
            closeBtn.innerHTML = '<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>';

            const accentBar = document.createElement('div');
            accentBar.className = `absolute left-0 top-0 bottom-0 w-1 ${t.bar}`;

            toast.append(accentBar, iconWrap, body, closeBtn);
            container.appendChild(toast);

            let timer = null;
            const dismiss = () => {
                if (timer) clearTimeout(timer);
                toast.classList.add('uq-toast-out');
                setTimeout(() => toast.remove(), 220);
            };
            const startTimer = () => {
                if (duration > 0) timer = setTimeout(dismiss, duration);
            };
            closeBtn.addEventListener('click', dismiss);
            toast.addEventListener('mouseenter', () => { if (timer) clearTimeout(timer); });
            toast.addEventListener('mouseleave', startTimer);
            startTimer();
        };

        (function () {
            function bindOnce(el, key, event, handler) {
                if (!el || el.dataset[key] === '1') return;
                el.dataset[key] = '1';
                el.addEventListener(event, handler);
            }

            async function copyText(text, okMsg) {
                try {
                    await navigator.clipboard.writeText(text);
                    window.uniqareToast(okMsg, 'success', 4000);
                } catch (e) {
                    const ta = document.createElement('textarea');
                    ta.value = text;
                    document.body.appendChild(ta);
                    ta.select();
                    document.execCommand('copy');
                    ta.remove();
                    window.uniqareToast(okMsg, 'success', 4000);
                }
            }

            function resetSubmittingForms() {
                document.querySelectorAll('form[data-submitting="true"]').forEach((form) => {
                    delete form.dataset.submitting;
                    delete form.dataset.confirmed;
                });
                document.querySelectorAll('button[data-orig-html]').forEach((btn) => {
                    btn.innerHTML = btn.dataset.origHtml;
                    delete btn.dataset.origHtml;
                    btn.disabled = false;
                    btn.classList.remove('opacity-75', 'cursor-wait');
                });
            }

            // 0. Dark Mode Toggle & Live Broadcast
            const themeButtons = document.querySelectorAll('[data-theme-toggle]');
            function syncThemeUI() {
                const isDark = document.documentElement.classList.contains('dark');
                themeButtons.forEach((btn) => {
                    btn.setAttribute('aria-pressed', String(isDark));
                    btn.setAttribute('title', isDark ? 'Switch to light mode' : 'Switch to dark mode');
                });
            }
            window.__uqSyncThemeUI = syncThemeUI;
            themeButtons.forEach((btn) => {
                bindOnce(btn, 'uqThemeBound', 'click', () => {
                    const isDark = document.documentElement.classList.toggle('dark');
                    try { localStorage.setItem('uq-theme', isDark ? 'dark' : 'light'); } catch (e) {}
                    syncThemeUI();
                    window.dispatchEvent(new CustomEvent('uq-theme-change', { detail: { dark: isDark } }));
                });
            });
            syncThemeUI();

            // 0A. Festive Theme & Audio Preferences (persisted across ALL tabs)
            const FESTIVE_THEME_KEY = 'uq-festive-theme';
            const FESTIVE_MUTE_KEY = 'uq-festive-muted';
            const festiveThemeBtns = document.querySelectorAll('[data-festive-theme-toggle]');
            const festiveAudioBtns = document.querySelectorAll('[data-festive-audio-toggle]');
            const festiveThemeLabels = document.querySelectorAll('[data-festive-theme-label]');

            function getFestiveTheme() {
                try {
                    return localStorage.getItem(FESTIVE_THEME_KEY) === 'default' ? 'default' : 'festive';
                } catch (e) {
                    return 'festive';
                }
            }

            function isFestiveMuted() {
                try {
                    return localStorage.getItem(FESTIVE_MUTE_KEY) === '1';
                } catch (e) {
                    return false;
                }
            }

            function syncFestiveUI() {
                const theme = getFestiveTheme();
                const isFestive = theme === 'festive';
                const muted = isFestiveMuted();

                document.documentElement.dataset.festiveTheme = theme;
                document.documentElement.classList.toggle('uq-festive-off', !isFestive);

                festiveThemeBtns.forEach((btn) => {
                    btn.setAttribute('aria-pressed', String(isFestive));
                    const title = isFestive
                        ? 'Festive theme active — click for default theme'
                        : 'Default theme active — click for festive theme';
                    btn.setAttribute('title', title);
                    btn.setAttribute('aria-label', isFestive ? 'Switch to default theme' : 'Switch to festive theme');

                    if (btn.dataset.festiveVariant === 'drawer') {
                        btn.classList.toggle('border-amber-200', isFestive);
                        btn.classList.toggle('bg-amber-50', isFestive);
                        btn.classList.toggle('text-amber-800', isFestive);
                        btn.classList.toggle('hover:bg-amber-100', isFestive);
                        btn.classList.toggle('border-slate-200', !isFestive);
                        btn.classList.toggle('bg-slate-50', !isFestive);
                        btn.classList.toggle('text-slate-700', !isFestive);
                        btn.classList.toggle('hover:bg-slate-100', !isFestive);
                    } else {
                        btn.classList.toggle('border-amber-200', isFestive);
                        btn.classList.toggle('bg-amber-50', isFestive);
                        btn.classList.toggle('text-amber-700', isFestive);
                        btn.classList.toggle('hover:bg-amber-100', isFestive);
                        btn.classList.toggle('border-slate-200', !isFestive);
                        btn.classList.toggle('text-slate-500', !isFestive);
                        btn.classList.toggle('hover:bg-slate-100', !isFestive);
                        btn.classList.toggle('hover:text-slate-900', !isFestive);
                    }
                });

                festiveThemeLabels.forEach((el) => {
                    el.textContent = isFestive ? 'Festive' : 'Default';
                    el.classList.toggle('text-amber-800', isFestive);
                    el.classList.toggle('text-slate-600', !isFestive);
                });

                festiveAudioBtns.forEach((btn) => {
                    btn.classList.toggle('hidden', !isFestive);
                    btn.setAttribute('aria-pressed', String(muted));
                    const label = muted ? 'Unmute festive music' : 'Mute festive music';
                    btn.setAttribute('title', label);
                    btn.setAttribute('aria-label', label);

                    btn.classList.toggle('border-teal-200', !muted);
                    btn.classList.toggle('bg-teal-50', !muted);
                    btn.classList.toggle('text-teal-700', !muted);
                    btn.classList.toggle('hover:bg-teal-100', !muted);
                    btn.classList.toggle('border-slate-200', muted);
                    btn.classList.toggle('text-slate-500', muted);
                    btn.classList.toggle('hover:bg-slate-100', muted);
                    btn.classList.toggle('hover:text-slate-900', muted);

                    const onIcon = btn.querySelector('[data-audio-icon-on]');
                    const offIcon = btn.querySelector('[data-audio-icon-off]');
                    if (onIcon) onIcon.classList.toggle('hidden', muted);
                    if (offIcon) offIcon.classList.toggle('hidden', !muted);
                });
            }
            window.__uqSyncFestiveUI = syncFestiveUI;
            window.__uqGetFestiveTheme = getFestiveTheme;
            window.__uqIsFestiveMuted = isFestiveMuted;

            window.uqFestivePrefs = {
                getTheme: getFestiveTheme,
                setTheme(theme, notify = true) {
                    const next = theme === 'default' ? 'default' : 'festive';
                    try { localStorage.setItem(FESTIVE_THEME_KEY, next); } catch (e) {}
                    syncFestiveUI();
                    window.dispatchEvent(new CustomEvent('uq-festive-theme-change', { detail: { theme: next } }));
                    if (notify && window.uniqareToast) {
                        window.uniqareToast(
                            next === 'festive' ? 'Festive theme enabled.' : 'Switched to default theme.',
                            'info',
                            3000
                        );
                    }
                },
                isMuted: isFestiveMuted,
                setMuted(muted, notify = false) {
                    const next = Boolean(muted);
                    try { localStorage.setItem(FESTIVE_MUTE_KEY, next ? '1' : '0'); } catch (e) {}
                    syncFestiveUI();
                    window.dispatchEvent(new CustomEvent('uq-festive-mute-change', { detail: { muted: next } }));
                    if (notify && window.uniqareToast) {
                        window.uniqareToast(
                            next ? 'Festive music muted.' : 'Festive music unmuted.',
                            'info',
                            2500
                        );
                    }
                },
                hasPlayed(eventKey) {
                    if (!eventKey) return false;
                    try { return localStorage.getItem('uq-festive-played:' + eventKey) === '1'; } catch (e) { return false; }
                },
                markPlayed(eventKey) {
                    if (!eventKey) return;
                    try { localStorage.setItem('uq-festive-played:' + eventKey, '1'); } catch (e) {}
                },
            };

            festiveThemeBtns.forEach((btn) => {
                bindOnce(btn, 'uqFestiveThemeBound', 'click', () => {
                    window.uqFestivePrefs.setTheme(getFestiveTheme() === 'festive' ? 'default' : 'festive', true);
                });
            });

            festiveAudioBtns.forEach((btn) => {
                bindOnce(btn, 'uqFestiveAudioBound', 'click', () => {
                    window.uqFestivePrefs.setMuted(!isFestiveMuted(), true);
                });
            });

            syncFestiveUI();

            // 0B. PWA Service Worker + Install Prompt
            if ('serviceWorker' in navigator && !window.__uqSwRegistered) {
                window.__uqSwRegistered = true;
                const registerSw = () => {
                    navigator.serviceWorker.register('{{ asset('sw.js') }}').catch(() => {});
                };
                if (document.readyState === 'complete') registerSw();
                else window.addEventListener('load', registerSw, { once: true });
            }

            const installButtons = document.querySelectorAll('[data-pwa-install-btn]');
            const statusBadges = document.querySelectorAll('[data-pwa-status]');
            const installHints = document.querySelectorAll('[data-pwa-install-hint]');

            function isStandalone() {
                return window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
            }

            function syncPwaUI() {
                if (isStandalone()) {
                    installButtons.forEach((b) => b.classList.add('hidden'));
                    statusBadges.forEach((el) => {
                        el.textContent = 'Installed';
                        el.className = 'px-2.5 py-1 rounded-full text-[10px] font-semibold bg-emerald-100 text-emerald-800 whitespace-nowrap';
                    });
                    installHints.forEach((el) => el.textContent = 'Uniqare is installed and running in app mode.');
                    return;
                }
                if (window.__uqDeferredInstallPrompt) {
                    installButtons.forEach((b) => b.classList.remove('hidden'));
                    statusBadges.forEach((el) => {
                        el.textContent = 'Ready to Install';
                        el.className = 'px-2.5 py-1 rounded-full text-[10px] font-semibold bg-teal-100 text-teal-800 whitespace-nowrap';
                    });
                }
            }
            window.__uqSyncPwaUI = syncPwaUI;

            window.uniqareTriggerInstall = async function () {
                const promptEvent = window.__uqDeferredInstallPrompt;
                if (!promptEvent) {
                    window.uniqareToast('Use your browser address-bar Install icon or menu (Add to Home Screen).', 'info', 6000);
                    return;
                }
                promptEvent.prompt();
                try {
                    const { outcome } = await promptEvent.userChoice;
                    if (outcome === 'accepted') {
                        window.__uqDeferredInstallPrompt = null;
                        document.querySelectorAll('[data-pwa-install-btn]').forEach((b) => b.classList.add('hidden'));
                    }
                } catch (err) {}
            };

            installButtons.forEach((btn) => bindOnce(btn, 'uqPwaInstallBound', 'click', window.uniqareTriggerInstall));
            syncPwaUI();

            // 0C. Shared Emergency Modal Controls (Admin ER Desk OR Patient SOS)
            const sosModal = document.getElementById('uq-sos-modal');
            const sosBackdrop = document.getElementById('uq-sos-backdrop');
            const sosClose = document.getElementById('uq-sos-close');

            function closeSosModal() {
                if (sosModal) sosModal.classList.add('hidden');
            }
            window.__uqCloseSos = closeSosModal;
            window.__uqIsSosOpen = () => Boolean(sosModal && !sosModal.classList.contains('hidden'));

            @if ($isAdmin)
                window.openSosModal = function () {
                    if (!sosModal) return;
                    sosModal.classList.remove('hidden');
                    const menu = document.getElementById('mobile-menu');
                    if (menu) menu.classList.add('hidden');
                    const searchInput = document.getElementById('uq-er-search');
                    if (searchInput) searchInput.focus();
                };

                const erSearch = document.getElementById('uq-er-search');
                bindOnce(erSearch, 'uqErSearchBound', 'input', () => {
                    const q = erSearch.value.trim().toLowerCase();
                    document.querySelectorAll('[data-er-patient]').forEach((card) => {
                        const hay = card.dataset.erPatient || '';
                        card.classList.toggle('hidden', q !== '' && !hay.includes(q));
                    });
                });

                document.querySelectorAll('[data-er-copy]').forEach((btn) => {
                    bindOnce(btn, 'uqErCopyBound', 'click', () => {
                        copyText(btn.dataset.erCopy || '', 'Patient dispatch brief copied to clipboard.');
                    });
                });
            @else
                const sosGpsBtn = document.getElementById('uq-sos-gps-btn');
                const sosGpsStatus = document.getElementById('uq-sos-gps-status');
                const sosGpsLinks = document.getElementById('uq-sos-gps-links');
                const sosMapPin = document.getElementById('uq-sos-map-pin');
                const sosNearby = document.getElementById('uq-sos-nearby-hospitals');
                const sosWhatsapp = document.getElementById('uq-sos-whatsapp');
                const sosSms = document.getElementById('uq-sos-sms');
                const sosCopy = document.getElementById('uq-sos-copy');
                const sosNativeShare = document.getElementById('uq-sos-share-native');

                const sosProfile = {
                    name: @json($navUser->full_name),
                    bloodType: @json($navUser->blood_type ?? 'Not set'),
                    allergies: @json($sosHasAllergies ? $sosAllergiesRaw : 'None recorded'),
                    tel: @json($sosTel),
                    waDigits: @json($sosWaDigits),
                    mapUrl: '',
                };

                function buildSosMessage() {
                    let msg = `EMERGENCY SOS (Uniqare)\nI need urgent assistance.\nName: ${sosProfile.name}\nBlood Type: ${sosProfile.bloodType}\nAllergies: ${sosProfile.allergies}`;
                    if (sosProfile.mapUrl) {
                        msg += `\nLive Location: ${sosProfile.mapUrl}`;
                    }
                    return msg;
                }

                function refreshSosLinks() {
                    const encoded = encodeURIComponent(buildSosMessage());
                    if (sosWhatsapp) {
                        sosWhatsapp.href = sosProfile.waDigits
                            ? `https://wa.me/${sosProfile.waDigits}?text=${encoded}`
                            : `https://wa.me/?text=${encoded}`;
                    }
                    if (sosSms) {
                        sosSms.href = sosProfile.tel
                            ? `sms:${sosProfile.tel}?body=${encoded}`
                            : `sms:?body=${encoded}`;
                    }
                }

                window.openSosModal = function () {
                    if (!sosModal) return;
                    refreshSosLinks();
                    sosModal.classList.remove('hidden');
                    const menu = document.getElementById('mobile-menu');
                    if (menu) menu.classList.add('hidden');
                };

                if (sosNativeShare && navigator.share) {
                    sosNativeShare.classList.remove('hidden');
                    bindOnce(sosNativeShare, 'uqSosShareBound', 'click', () => {
                        navigator.share({ title: 'Emergency SOS — Uniqare', text: buildSosMessage() }).catch(() => {});
                    });
                }

                bindOnce(sosGpsBtn, 'uqSosGpsBound', 'click', () => {
                    if (!navigator.geolocation) {
                        sosGpsStatus.textContent = 'Geolocation is not supported by this browser.';
                        return;
                    }
                    sosGpsBtn.disabled = true;
                    sosGpsBtn.textContent = 'Locating...';
                    sosGpsStatus.textContent = 'Requesting GPS coordinates...';

                    navigator.geolocation.getCurrentPosition(
                        (pos) => {
                            const lat = pos.coords.latitude.toFixed(6);
                            const lng = pos.coords.longitude.toFixed(6);
                            const acc = Math.round(pos.coords.accuracy);
                            sosProfile.mapUrl = `https://www.google.com/maps?q=${lat},${lng}`;
                            sosGpsStatus.innerHTML = `<strong class="text-emerald-700">Location locked:</strong> ${lat}, ${lng} (&plusmn;${acc}m). Attached to WhatsApp, SMS &amp; Copy Message.`;
                            sosMapPin.href = sosProfile.mapUrl;
                            sosNearby.href = `https://www.google.com/maps/search/hospital+emergency/@${lat},${lng},13z`;
                            sosGpsLinks.classList.remove('hidden');
                            refreshSosLinks();
                            sosGpsBtn.disabled = false;
                            sosGpsBtn.textContent = 'Refresh GPS';
                        },
                        () => {
                            sosGpsStatus.textContent = 'Location permission denied or unavailable. You can still call 999 or share your Medical ID below.';
                            sosGpsBtn.disabled = false;
                            sosGpsBtn.textContent = 'Try Again';
                        },
                        { enableHighAccuracy: true, timeout: 10000, maximumAge: 30000 }
                    );
                });

                bindOnce(sosCopy, 'uqSosCopyBound', 'click', () => {
                    copyText(buildSosMessage(), 'SOS message & Medical ID copied to clipboard.');
                });
            @endif

            document.querySelectorAll('[data-sos-open]').forEach((btn) => {
                bindOnce(btn, 'uqSosOpenBound', 'click', window.openSosModal);
            });
            bindOnce(sosClose, 'uqSosCloseBound', 'click', closeSosModal);
            bindOnce(sosBackdrop, 'uqSosBackdropBound', 'click', closeSosModal);

            // 1. Notification Bell Dropdown
            const notifBtn = document.getElementById('notif-btn');
            const notifPanel = document.getElementById('notif-panel');
            const notifContainer = document.getElementById('notif-container');

            function closeNotif() {
                if (notifPanel) notifPanel.classList.add('hidden');
                if (notifBtn) notifBtn.setAttribute('aria-expanded', 'false');
            }
            window.__uqNotifContainer = notifContainer;
            window.__uqCloseNotif = closeNotif;

            if (notifBtn && notifPanel) {
                bindOnce(notifBtn, 'uqNotifBound', 'click', (e) => {
                    e.stopPropagation();
                    const isOpen = !notifPanel.classList.contains('hidden');
                    notifPanel.classList.toggle('hidden', isOpen);
                    notifBtn.setAttribute('aria-expanded', String(!isOpen));
                });
            }

            // 2. Custom Confirmation Modal
            const modal = document.getElementById('uq-confirm-modal');
            const backdrop = document.getElementById('uq-confirm-backdrop');
            const titleEl = document.getElementById('uq-confirm-title');
            const msgEl = document.getElementById('uq-confirm-message');
            const iconWrap = document.getElementById('uq-confirm-icon-wrap');
            const cancelBtn = document.getElementById('uq-confirm-cancel');
            const okBtn = document.getElementById('uq-confirm-ok');

            let pendingForm = null;
            let pendingSubmitter = null;

            function inferMeta(msg) {
                const lower = msg.toLowerCase();
                if (lower.includes('delete')) return { title: 'Delete Item', btn: 'Delete', tone: 'rose' };
                if (lower.includes('clear')) return { title: 'Clear Cart', btn: 'Clear All', tone: 'rose' };
                if (lower.includes('cancel')) return { title: 'Cancel Action', btn: 'Yes, Cancel', tone: 'amber' };
                if (lower.includes('log out') || lower.includes('logout')) return { title: 'Log Out', btn: 'Log Out', tone: 'rose' };
                return { title: 'Please Confirm', btn: 'Confirm', tone: 'teal' };
            }

            function openModal(form, submitter) {
                if (!modal) return;
                pendingForm = form;
                pendingSubmitter = submitter || null;
                const msg = form.dataset.confirm || 'Are you sure you want to continue?';
                const inferred = inferMeta(msg);
                const title = form.dataset.confirmTitle || inferred.title;
                const btnText = form.dataset.confirmBtn || inferred.btn;
                const tone = form.dataset.confirmTone || inferred.tone;

                if (titleEl) titleEl.textContent = title;
                if (msgEl) msgEl.textContent = msg;
                if (okBtn) okBtn.textContent = btnText;

                const toneMap = {
                    rose: ['bg-rose-100 text-rose-600', 'bg-rose-600 hover:bg-rose-700'],
                    amber: ['bg-amber-100 text-amber-700', 'bg-amber-600 hover:bg-amber-700'],
                    teal: ['bg-teal-100 text-teal-700', 'bg-teal-700 hover:bg-teal-800'],
                };
                const [icCls, btnCls] = toneMap[tone] || toneMap.rose;
                if (iconWrap) iconWrap.className = `w-10 h-10 rounded-2xl flex items-center justify-center shrink-0 ${icCls}`;
                if (okBtn) okBtn.className = `px-5 py-2 rounded-xl text-sm font-semibold text-white shadow-sm transition ${btnCls}`;

                modal.classList.remove('hidden');
                if (okBtn) okBtn.focus();
            }

            function closeModal() {
                if (modal) modal.classList.add('hidden');
                pendingForm = null;
                pendingSubmitter = null;
            }

            window.__uqOpenConfirm = openModal;
            window.__uqCloseConfirm = closeModal;
            window.__uqIsConfirmOpen = () => Boolean(modal && !modal.classList.contains('hidden'));

            document.querySelectorAll('form[onsubmit]').forEach((form) => {
                const raw = form.getAttribute('onsubmit') || '';
                const match = raw.match(/return\s+confirm\(\s*(?:'((?:\\'|[^'])*)'|"((?:\\"|[^"])*)")\s*\)\s*;?/i);
                if (match) {
                    const text = (match[1] !== undefined ? match[1].replace(/\\'/g, "'") : match[2].replace(/\\"/g, '"'));
                    form.dataset.confirm = text;
                    form.removeAttribute('onsubmit');
                }
            });

            bindOnce(cancelBtn, 'uqConfirmCancelBound', 'click', closeModal);
            bindOnce(backdrop, 'uqConfirmBackdropBound', 'click', closeModal);
            bindOnce(okBtn, 'uqConfirmOkBound', 'click', () => {
                if (!pendingForm) return closeModal();
                const targetForm = pendingForm;
                const targetBtn = pendingSubmitter;
                targetForm.dataset.confirmed = 'true';
                closeModal();
                if (typeof targetForm.requestSubmit === 'function') {
                    targetForm.requestSubmit(targetBtn || undefined);
                } else {
                    targetForm.submit();
                }
            });

            // 3. Global Listeners (Bound ONCE so Turbo Drive visits never duplicate them)
            if (!window.__uqLayoutGlobalsBound) {
                window.__uqLayoutGlobalsBound = true;

                if (window.matchMedia) {
                    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (e) => {
                        try { if (localStorage.getItem('uq-theme')) return; } catch (err) {}
                        document.documentElement.classList.toggle('dark', e.matches);
                        if (typeof window.__uqSyncThemeUI === 'function') window.__uqSyncThemeUI();
                        window.dispatchEvent(new CustomEvent('uq-theme-change', { detail: { dark: e.matches } }));
                    });
                }

                window.addEventListener('storage', (e) => {
                    if (e.key === FESTIVE_THEME_KEY || e.key === null) {
                        if (typeof window.__uqSyncFestiveUI === 'function') window.__uqSyncFestiveUI();
                        window.dispatchEvent(new CustomEvent('uq-festive-theme-change', {
                            detail: { theme: window.__uqGetFestiveTheme ? window.__uqGetFestiveTheme() : 'festive' },
                        }));
                    }
                    if (e.key === FESTIVE_MUTE_KEY || e.key === null) {
                        if (typeof window.__uqSyncFestiveUI === 'function') window.__uqSyncFestiveUI();
                        window.dispatchEvent(new CustomEvent('uq-festive-mute-change', {
                            detail: { muted: window.__uqIsFestiveMuted ? window.__uqIsFestiveMuted() : false },
                        }));
                    }
                });

                window.addEventListener('beforeinstallprompt', (e) => {
                    e.preventDefault();
                    window.__uqDeferredInstallPrompt = e;
                    if (typeof window.__uqSyncPwaUI === 'function') window.__uqSyncPwaUI();
                });

                window.addEventListener('appinstalled', () => {
                    window.__uqDeferredInstallPrompt = null;
                    if (typeof window.__uqSyncPwaUI === 'function') window.__uqSyncPwaUI();
                    window.uniqareToast('Uniqare installed! Launch it anytime from your desktop or home screen.', 'success', 6000);
                });

                document.addEventListener('click', (e) => {
                    if (window.__uqNotifContainer && !window.__uqNotifContainer.contains(e.target)) {
                        if (typeof window.__uqCloseNotif === 'function') window.__uqCloseNotif();
                    }
                });

                document.addEventListener('keydown', (e) => {
                    if (e.key === 'Escape') {
                        if (window.__uqIsSosOpen && window.__uqIsSosOpen() && typeof window.__uqCloseSos === 'function') {
                            window.__uqCloseSos();
                        }
                        if (window.__uqIsConfirmOpen && window.__uqIsConfirmOpen() && typeof window.__uqCloseConfirm === 'function') {
                            window.__uqCloseConfirm();
                        }
                        if (typeof window.__uqCloseNotif === 'function') window.__uqCloseNotif();
                    }
                });

                function applyLoadingState(btn) {
                    if (!btn || btn.dataset.origHtml !== undefined) return;
                    btn.dataset.origHtml = btn.innerHTML;
                    const isCompact = btn.offsetWidth < 90;
                    btn.disabled = true;
                    btn.classList.add('opacity-75', 'cursor-wait');
                    btn.innerHTML = isCompact
                        ? '<svg class="animate-spin h-3.5 w-3.5 mx-auto" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>'
                        : '<span class="inline-flex items-center justify-center gap-1.5"><svg class="animate-spin h-3.5 w-3.5" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>Processing...</span>';
                }

                document.addEventListener('submit', (e) => {
                    const form = e.target;
                    if (!(form instanceof HTMLFormElement)) return;

                    if (form.dataset.confirm && form.dataset.confirmed !== 'true') {
                        e.preventDefault();
                        if (typeof window.__uqOpenConfirm === 'function') {
                            window.__uqOpenConfirm(form, e.submitter);
                        }
                        return;
                    }

                    const method = (form.getAttribute('method') || 'get').toLowerCase();
                    if (method === 'get' || form.dataset.noLoading !== undefined) return;

                    if (form.dataset.submitting === 'true') {
                        e.preventDefault();
                        return;
                    }

                    form.dataset.submitting = 'true';
                    const btn = e.submitter || form.querySelector('button[type="submit"], button:not([type])');
                    setTimeout(() => applyLoadingState(btn), 0);
                });

                window.addEventListener('pageshow', resetSubmittingForms);

                document.addEventListener('turbo:before-cache', () => {
                    resetSubmittingForms();
                    const toastContainer = document.getElementById('uq-toast-container');
                    if (toastContainer) toastContainer.innerHTML = '';
                    document.querySelectorAll('script[data-uq-flash-script]').forEach((s) => s.remove());
                });
            }
        })();
    </script>

    <!-- Laravel Flash Toasts (stripped from Turbo snapshot cache to prevent replay on Back) -->
    <script data-uq-flash-script>
        (function () {
            if (document.documentElement.hasAttribute('data-turbo-preview')) return;
            if (typeof window.uniqareToast !== 'function') return;
            @if (session('success'))
                window.uniqareToast(@json(session('success')), 'success', 5000);
            @endif
            @if (session('status'))
                window.uniqareToast(@json(session('status')), 'success', 5000);
            @endif
            @if (session('error'))
                window.uniqareToast(@json(session('error')), 'error', 7000);
            @endif
            @if (session('info'))
                window.uniqareToast(@json(session('info')), 'info', 5000);
            @endif
        })();
    </script>

    <x-ai-assistant-widget />
    <audio id="fo-persistent-audio" data-turbo-permanent preload="auto" loop></audio>
    @include('partials.festive_overlay')
    @stack('scripts')
</body>
</html>