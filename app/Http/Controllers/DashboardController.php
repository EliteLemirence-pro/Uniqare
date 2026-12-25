<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\DailyVital;
use App\Models\HealthRecord;
use App\Models\Medication;
use App\Models\PharmacyOrder;
use App\Models\Specialist;
use App\Models\User;
use App\Services\PharmacyAutomationService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $isAdmin = $user->role === 'admin';
        $nowMyt = Carbon::now(Appointment::TIMEZONE);

        $hour = (int) $nowMyt->format('H');
        $greeting = match (true) {
            $hour < 12 => 'Good morning',
            $hour < 17 => 'Good afternoon',
            default => 'Good evening',
        };

        if ($isAdmin) {
            return $this->adminDashboard($user, $greeting, $nowMyt);
        }

        return $this->patientDashboard($user, $greeting, $nowMyt);
    }

    private function adminDashboard(User $user, string $greeting, Carbon $nowMyt)
    {
        $todayStr = $nowMyt->format('Y-m-d');
        $patientsById = User::where('role', 'patient')->orderBy('full_name')->get()->keyBy('id');

        $allOrders = PharmacyOrder::with(['user', 'items.medication'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $nonCancelledOrders = $allOrders
            ->reject(fn (PharmacyOrder $o) => PharmacyOrder::statusMeta($o->status)['stage'] === -1);

        $activeRevenue = $nonCancelledOrders->sum('total_amount');

        $pendingOrdersCount = $allOrders
            ->filter(fn (PharmacyOrder $o) => in_array(PharmacyOrder::statusMeta($o->status)['stage'], [1, 2], true))
            ->count();

        $allRecords = HealthRecord::with(['patient', 'specialist'])
            ->orderByDesc('record_date')
            ->orderByDesc('id')
            ->get();

        $flaggedRecordsAll = $allRecords
            ->filter(fn (HealthRecord $r) => ! empty(HealthRecord::classifyStatus($r->result_status)['flagged']));

        $lowStockMedsAll = Medication::where('stock_qty', '<=', Medication::LOW_STOCK_THRESHOLD)
            ->orderBy('stock_qty')
            ->orderBy('name')
            ->get();

        $healthyStockCount = Medication::where('stock_qty', '>', Medication::LOW_STOCK_THRESHOLD)->count();
        $lowOnlyStockCount = $lowStockMedsAll->where('stock_qty', '>', 0)->count();
        $outStockCount = $lowStockMedsAll->where('stock_qty', '<=', 0)->count();

        $todayAppointmentsCount = Appointment::whereDate('appointment_date', $todayStr)
            ->where('status', '!=', 'cancelled')
            ->count();

        $upcomingAppointments = Appointment::with('specialist')
            ->whereDate('appointment_date', '>=', $todayStr)
            ->whereIn('status', ['confirmed', 'pending'])
            ->orderBy('appointment_date')
            ->orderBy('appointment_time')
            ->take(5)
            ->get();

        $latestVitalsByPatient = DailyVital::orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->get()
            ->unique('user_id');

        $flaggedVitals = collect();
        foreach ($latestVitalsByPatient as $vital) {
            $patient = $patientsById->get((int) $vital->user_id);
            if (! $patient) {
                continue;
            }

            $bp = DailyVital::classifyBp($vital->systolic_bp, $vital->diastolic_bp);
            $bmi = DailyVital::classifyBmi($vital->bmi_value);

            if (! empty($bp['flagged']) || ! empty($bmi['flagged'])) {
                $flaggedVitals->push([
                    'patient' => $patient,
                    'vital' => $vital,
                    'bp' => $bp,
                    'bmi' => $bmi,
                ]);
            }
        }

        // Chart 1: 6-Month Pharmacy Revenue & Order Volume
        $revLabels = [];
        $revTotals = [];
        $revOrderCounts = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = $nowMyt->copy()->startOfMonth()->subMonths($i);
            $key = $month->format('Y-m');
            $monthOrders = $nonCancelledOrders->filter(
                fn (PharmacyOrder $o) => $o->created_at
                    && $o->created_at->copy()->setTimezone(Appointment::TIMEZONE)->format('Y-m') === $key
            );
            $revLabels[] = $month->format('M Y');
            $revTotals[] = round((float) $monthOrders->sum('total_amount'), 2);
            $revOrderCounts[] = $monthOrders->count();
        }

        $revenueChart = [
            'labels' => $revLabels,
            'revenue' => $revTotals,
            'orders' => $revOrderCounts,
        ];

        // Chart 2: Interactive Doughnut Switcher (Stock / Orders / Appointments)
        $orderStatusGroups = $allOrders
            ->groupBy(fn (PharmacyOrder $o) => PharmacyOrder::statusMeta($o->status)['label'])
            ->map->count();

        $orderLabels = [];
        $orderValues = [];
        $orderColors = [];
        foreach ($orderStatusGroups as $label => $cnt) {
            $orderLabels[] = $label;
            $orderValues[] = (int) $cnt;
            $lower = strtolower($label);
            $orderColors[] = match (true) {
                str_contains($lower, 'cancel') || str_contains($lower, 'reject') => '#e11d48',
                str_contains($lower, 'complet') || str_contains($lower, 'deliver') || str_contains($lower, 'picked') => '#059669',
                str_contains($lower, 'ship') || str_contains($lower, 'dispatch') || str_contains($lower, 'ready') || str_contains($lower, 'out for') => '#0284c7',
                str_contains($lower, 'pack') || str_contains($lower, 'prepar') || str_contains($lower, 'process') => '#4f46e5',
                default => '#d97706',
            };
        }

        $aptCounts = Appointment::selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $aptLabels = [];
        $aptValues = [];
        $aptColors = [];
        foreach ($aptCounts as $status => $cnt) {
            $aptLabels[] = Str::headline((string) $status);
            $aptValues[] = (int) $cnt;
            $aptColors[] = match (strtolower((string) $status)) {
                'confirmed' => '#0f766e',
                'completed' => '#059669',
                'pending' => '#d97706',
                'cancelled' => '#e11d48',
                default => '#64748b',
            };
        }

        $breakdownChart = [
            'stock' => [
                'title' => 'Inventory Stock Health',
                'subtitle' => 'Medication availability across catalog',
                'labels' => ['Healthy (> ' . Medication::LOW_STOCK_THRESHOLD . ')', 'Low Stock', 'Out of Stock'],
                'values' => [$healthyStockCount, $lowOnlyStockCount, $outStockCount],
                'colors' => ['#059669', '#f59e0b', '#e11d48'],
            ],
            'orders' => [
                'title' => 'Orders by Status',
                'subtitle' => 'Distribution of all pharmacy orders',
                'labels' => $orderLabels,
                'values' => $orderValues,
                'colors' => $orderColors,
            ],
            'appointments' => [
                'title' => 'Consultations by Status',
                'subtitle' => 'All recorded patient bookings',
                'labels' => $aptLabels,
                'values' => $aptValues,
                'colors' => $aptColors,
            ],
        ];

        $adminStats = [
            'patients' => $patientsById->count(),
            'specialists' => Specialist::count(),
            'appointments' => Appointment::count(),
            'today_appointments' => $todayAppointmentsCount,
            'health_records' => $allRecords->count(),
            'flagged_records' => $flaggedRecordsAll->count(),
            'revenue' => (float) $activeRevenue,
            'pending_orders' => $pendingOrdersCount,
            'low_stock' => $lowOnlyStockCount,
            'out_of_stock' => $outStockCount,
        ];

        $recentOrders = $allOrders->take(5)->values();
        $flaggedRecords = $flaggedRecordsAll->take(4)->values();
        $flaggedVitals = $flaggedVitals->take(5)->values();
        $lowStockMeds = $lowStockMedsAll->take(5)->values();
        $recentLogs = PharmacyAutomationService::recentLogs();
        $latestAutomationLog = $recentLogs[0] ?? null;

        return view('dashboard', [
            'user' => $user,
            'isAdmin' => true,
            'greeting' => $greeting,
            'nowMyt' => $nowMyt,
            'adminStats' => $adminStats,
            'revenueChart' => $revenueChart,
            'breakdownChart' => $breakdownChart,
            'upcomingAppointments' => $upcomingAppointments,
            'patientsById' => $patientsById,
            'recentOrders' => $recentOrders,
            'flaggedVitals' => $flaggedVitals,
            'flaggedRecords' => $flaggedRecords,
            'lowStockMeds' => $lowStockMeds,
            'latestAutomationLog' => $latestAutomationLog,
        ]);
    }

    private function patientDashboard(User $user, string $greeting, Carbon $nowMyt)
    {
        $todayStr = $nowMyt->format('Y-m-d');

        $upcomingAppointments = Appointment::with('specialist')
            ->where('patient_id', $user->id)
            ->where('status', 'confirmed')
            ->whereDate('appointment_date', '>=', $todayStr)
            ->orderBy('appointment_date')
            ->orderBy('appointment_time')
            ->take(3)
            ->get();

        $nextAppointment = $upcomingAppointments->first();

        $totalAppointmentsCount = Appointment::where('patient_id', $user->id)
            ->where('status', 'confirmed')
            ->whereDate('appointment_date', '>=', $todayStr)
            ->count();

        $latestVital = DailyVital::where('user_id', $user->id)
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->first();

        $bpMeta = $latestVital && $latestVital->systolic_bp !== null
            ? DailyVital::classifyBp($latestVital->systolic_bp, $latestVital->diastolic_bp)
            : null;
        $bmiMeta = $latestVital && $latestVital->bmi_value !== null
            ? DailyVital::classifyBmi($latestVital->bmi_value)
            : null;
        $healthyRange = DailyVital::healthyWeightRange($latestVital?->height_cm);

        $bpSeries = DailyVital::where('user_id', $user->id)
            ->whereNotNull('systolic_bp')
            ->whereNotNull('diastolic_bp')
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->take(10)
            ->get()
            ->reverse()
            ->values();

        $bpChart = [
            'labels' => $bpSeries->map(fn (DailyVital $v) => $v->recorded_at?->format('d M') ?? '—')->all(),
            'dates' => $bpSeries->map(fn (DailyVital $v) => $v->recorded_at?->format('d M Y, h:i A') ?? '—')->all(),
            'systolic' => $bpSeries->pluck('systolic_bp')->map(fn ($v) => (int) $v)->all(),
            'diastolic' => $bpSeries->pluck('diastolic_bp')->map(fn ($v) => (int) $v)->all(),
        ];

        $bmiSeries = DailyVital::where('user_id', $user->id)
            ->whereNotNull('bmi_value')
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->take(10)
            ->get()
            ->reverse()
            ->values();

        $bmiChart = [
            'labels' => $bmiSeries->map(fn (DailyVital $v) => $v->recorded_at?->format('d M') ?? '—')->all(),
            'dates' => $bmiSeries->map(fn (DailyVital $v) => $v->recorded_at?->format('d M Y, h:i A') ?? '—')->all(),
            'bmi' => $bmiSeries->pluck('bmi_value')->map(fn ($v) => round((float) $v, 1))->all(),
            'weight' => $bmiSeries->pluck('weight_kg')->map(fn ($v) => $v !== null ? round((float) $v, 1) : null)->all(),
        ];

        $recentRecords = HealthRecord::with('specialist')
            ->where('user_id', $user->id)
            ->orderByDesc('record_date')
            ->orderByDesc('id')
            ->take(4)
            ->get();

        $totalRecordsCount = HealthRecord::where('user_id', $user->id)->count();
        $canLogSelfTest = ! empty(HealthRecord::patientEditableTypes());

        $patientOrders = PharmacyOrder::with('items.medication')
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $latestOrder = $patientOrders->first();
        $activeOrdersCount = $patientOrders
            ->filter(function (PharmacyOrder $o) {
                $stage = PharmacyOrder::statusMeta($o->status)['stage'];

                return $stage >= 1 && $stage <= 3;
            })
            ->count();

        $completedStatus = PharmacyOrder::completedStatus();
        $refillOrder = null;
        if ($completedStatus) {
            $refillCutoff = $nowMyt->copy()->subDays(PharmacyOrder::REFILL_REMINDER_DAYS);
            $refillOrder = $patientOrders->first(
                fn (PharmacyOrder $o) => $o->status === $completedStatus && $o->created_at && $o->created_at->lte($refillCutoff)
            );
        }

        $cartCount = array_sum(session('pharmacy_cart', []));
        $smartSuggestions = $this->buildSmartSuggestions($user, $latestVital);

        return view('dashboard', [
            'user' => $user,
            'isAdmin' => false,
            'greeting' => $greeting,
            'nowMyt' => $nowMyt,
            'nextAppointment' => $nextAppointment,
            'upcomingAppointments' => $upcomingAppointments,
            'totalAppointmentsCount' => $totalAppointmentsCount,
            'latestVital' => $latestVital,
            'bpMeta' => $bpMeta,
            'bmiMeta' => $bmiMeta,
            'healthyRange' => $healthyRange,
            'bpSeries' => $bpSeries,
            'bpChart' => $bpChart,
            'bmiSeries' => $bmiSeries,
            'bmiChart' => $bmiChart,
            'recentRecords' => $recentRecords,
            'totalRecordsCount' => $totalRecordsCount,
            'canLogSelfTest' => $canLogSelfTest,
            'latestOrder' => $latestOrder,
            'activeOrdersCount' => $activeOrdersCount,
            'refillOrder' => $refillOrder,
            'cartCount' => $cartCount,
            'smartSuggestions' => $smartSuggestions,
        ]);
    }

    private function buildSmartSuggestions(User $user, ?DailyVital $latestVital): array
    {
        $reasons = [];
        $keywords = [];

        if ($latestVital) {
            if (! empty(DailyVital::classifyBp($latestVital->systolic_bp, $latestVital->diastolic_bp)['flagged'])) {
                $reasons[] = "BP {$latestVital->systolic_bp}/{$latestVital->diastolic_bp} mmHg";
                $keywords = array_merge($keywords, ['Blood Pressure Monitor', 'Omega-3']);
            }
            if (! empty(DailyVital::classifyBmi($latestVital->bmi_value)['flagged'])) {
                $reasons[] = 'BMI ' . number_format($latestVital->bmi_value, 1);
                $keywords = array_merge($keywords, ['Multivitamin', 'Vitamin D3']);
            }
        }

        $recentPositiveRtk = HealthRecord::where('user_id', $user->id)
            ->where('record_type', 'like', '%rtk%')
            ->where('result_status', 'like', '%positive%')
            ->orderByDesc('record_date')
            ->first();

        if ($recentPositiveRtk) {
            $reasons[] = 'Recent positive RTK';
            $keywords = array_merge($keywords, ['Paracetamol', 'ORS', 'Vitamin C']);
        }

        if (empty($keywords)) {
            return ['reasons' => [], 'medications' => collect()];
        }

        $meds = Medication::where('stock_qty', '>', 0)
            ->where(function ($q) use ($keywords) {
                foreach (array_unique($keywords) as $kw) {
                    $q->orWhere('name', 'like', "%{$kw}%");
                }
            })
            ->take(2)
            ->get();

        return [
            'reasons' => array_unique($reasons),
            'medications' => $meds,
        ];
    }
}