<?php

namespace App\Http\Controllers;

use App\Models\DailyVital;
use App\Models\Dependent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DailyVitalController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $range = $this->resolveRange($request->query('range', '14'));

        if ($user->role === 'admin') {
            return $this->adminOverview($request);
        }

        $activeDependent = $user->activeDependent();
        $data = $this->buildPatientDashboardData($user, $range, $request, $activeDependent);
        $todayMyt = Carbon::today(DailyVital::TIMEZONE)->toDateString();

        // Account-wide check so the daily +10 pts reward button stays aligned with claimPoints()
        $loggedToday = DailyVital::where('user_id', $user->id)
            ->whereDate('recorded_at', $todayMyt)
            ->exists();

        $profileLoggedToday = DailyVital::where('user_id', $user->id)
            ->forProfile($activeDependent?->id)
            ->whereDate('recorded_at', $todayMyt)
            ->exists();

        $claimKey = $this->claimCacheKey($user->id, $todayMyt);
        $claimedToday = Cache::store('file')->has($claimKey);

        return view('vitals.index', array_merge($data, [
            'patient' => $user,
            'activeDependent' => $activeDependent,
            'range' => $range,
            'loggedToday' => $loggedToday,
            'profileLoggedToday' => $profileLoggedToday,
            'claimedToday' => $claimedToday,
            'isAdmin' => false,
        ]));
    }

    public function showPatient(Request $request, User $patient)
    {
        abort_unless(
            Auth::user()->role === 'admin',
            403,
            'Only administrators can inspect other patients’ vital trends.'
        );
        abort_unless($patient->role === 'patient', 404);

        $dependents = $patient->dependents()->get();
        $activeDependent = null;
        $depParam = $request->query('dependent_id');
        if ($depParam !== null && ctype_digit((string) $depParam)) {
            $activeDependent = $dependents->firstWhere('id', (int) $depParam);
        }

        $range = $this->resolveRange($request->query('range', '30'));
        $data = $this->buildPatientDashboardData($patient, $range, $request, $activeDependent);

        return view('vitals.admin_patient', array_merge($data, [
            'patient' => $patient,
            'dependents' => $dependents,
            'activeDependent' => $activeDependent,
            'range' => $range,
            'isAdmin' => true,
        ]));
    }

    public function create(Request $request)
    {
        $user = Auth::user();
        $isAdmin = $user->role === 'admin';
        $patients = $isAdmin
            ? User::where('role', 'patient')->with('dependents')->orderBy('full_name')->get()
            : collect();

        $selectedUserId = $isAdmin ? $request->query('user_id') : $user->id;
        $activeDependent = null;

        if ($isAdmin) {
            $depParam = $request->query('dependent_id');
            if ($selectedUserId && ctype_digit((string) $selectedUserId) && $depParam && ctype_digit((string) $depParam)) {
                $activeDependent = $this->resolveOwnedDependent((int) $selectedUserId, (int) $depParam);
            }
        } else {
            $activeDependent = $user->activeDependent();
        }

        $latest = ($selectedUserId && ctype_digit((string) $selectedUserId))
            ? DailyVital::where('user_id', (int) $selectedUserId)
                ->forProfile($activeDependent?->id)
                ->orderByDesc('recorded_at')
                ->orderByDesc('id')
                ->first()
            : null;

        $defaultWeight = $latest?->weight_kg
            ?? ($activeDependent?->birth_weight_grams ? round($activeDependent->birth_weight_grams / 1000, 2) : null);

        $prefillHeight = old('height_cm', $request->query('height_cm', $latest?->height_cm));
        $prefillWeight = old('weight_kg', $request->query('weight_kg', $defaultWeight));
        $defaultRecordedAt = old('recorded_at', Carbon::now(DailyVital::TIMEZONE)->format('Y-m-d\TH:i'));
        $isPediatric = $this->isPediatric($activeDependent);

        return view('vitals.create', compact(
            'isAdmin',
            'patients',
            'selectedUserId',
            'activeDependent',
            'isPediatric',
            'prefillHeight',
            'prefillWeight',
            'defaultRecordedAt'
        ));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $isAdmin = $user->role === 'admin';
        $targetUserId = (int) $user->id;
        $targetDependent = null;

        if ($isAdmin) {
            $ownerValidated = $request->validate([
                'user_id' => ['required', 'exists:users,id'],
                'dependent_id' => ['nullable', 'integer', 'exists:dependents,id'],
            ]);
            $targetUserId = (int) $ownerValidated['user_id'];

            if (! empty($ownerValidated['dependent_id'])) {
                $targetDependent = $this->resolveOwnedDependent($targetUserId, (int) $ownerValidated['dependent_id']);
                if (! $targetDependent) {
                    throw ValidationException::withMessages([
                        'dependent_id' => 'Selected child does not belong to this patient account.',
                    ]);
                }
            }
        } else {
            $targetDependent = $user->activeDependent();
        }

        $isPediatric = $this->isPediatric($targetDependent);

        $rules = [
            'systolic_bp' => ['nullable', 'integer', 'min:' . ($isPediatric ? 40 : 60), 'max:' . ($isPediatric ? 220 : 260), 'required_with:diastolic_bp'],
            'diastolic_bp' => ['nullable', 'integer', 'min:' . ($isPediatric ? 20 : 40), 'max:' . ($isPediatric ? 140 : 160), 'required_with:systolic_bp', 'lt:systolic_bp'],
            'height_cm' => ['nullable', 'numeric', 'min:' . ($isPediatric ? 25 : 50), 'max:250'],
            'weight_kg' => ['nullable', 'numeric', 'min:' . ($isPediatric ? 0.3 : 15), 'max:350'],
            'symptoms_feeling' => ['nullable', 'string', 'max:255'],
            'recorded_at' => ['nullable', 'date'],
        ];

        $validated = $request->validate($rules, [
            'diastolic_bp.lt' => 'Diastolic BP (bottom number) must be lower than Systolic BP.',
            'systolic_bp.required_with' => 'Please enter both systolic and diastolic BP values.',
            'diastolic_bp.required_with' => 'Please enter both systolic and diastolic BP values.',
        ]);

        if (
            empty($validated['systolic_bp'])
            && empty($validated['weight_kg'])
            && empty($validated['height_cm'])
        ) {
            throw ValidationException::withMessages([
                'systolic_bp' => 'Please enter at least blood pressure or weight/height measurements.',
            ]);
        }

        $height = isset($validated['height_cm']) ? (float) $validated['height_cm'] : null;
        $weight = isset($validated['weight_kg']) ? (float) $validated['weight_kg'] : null;
        $bmi = $this->isInfant($targetDependent) ? null : DailyVital::calculateBmi($weight, $height);

        $recordedAt = ! empty($validated['recorded_at'])
            ? Carbon::parse($validated['recorded_at'], DailyVital::TIMEZONE)->format('Y-m-d H:i:s')
            : Carbon::now(DailyVital::TIMEZONE)->format('Y-m-d H:i:s');

        DailyVital::create([
            'user_id' => $targetUserId,
            'dependent_id' => $targetDependent?->id,
            'systolic_bp' => $validated['systolic_bp'] ?? null,
            'diastolic_bp' => $validated['diastolic_bp'] ?? null,
            'height_cm' => $height,
            'weight_kg' => $weight,
            'bmi_value' => $bmi,
            'symptoms_feeling' => trim((string) ($validated['symptoms_feeling'] ?? '')) ?: 'No symptoms',
            'recorded_at' => $recordedAt,
        ]);

        if ($isAdmin) {
            return redirect()
                ->route('vitals.patient', array_filter([
                    'patient' => $targetUserId,
                    'dependent_id' => $targetDependent?->id,
                ]))
                ->with('success', 'Vital reading logged successfully.');
        }

        return redirect()
            ->route('vitals.index')
            ->with(
                'success',
                $targetDependent
                    ? "Vital reading saved for {$targetDependent->display_name}! You can claim your daily +10 pts reward below."
                    : 'Vital reading saved! You can manually claim your daily +10 pts reward below.'
            );
    }

    public function edit(DailyVital $vital)
    {
        $this->authorizeAccess($vital);
        $vital->loadMissing('dependent');
        $isAdmin = Auth::user()->role === 'admin';
        $isPediatric = $this->isPediatric($vital->dependent);

        return view('vitals.edit', compact('vital', 'isAdmin', 'isPediatric'));
    }

    public function update(Request $request, DailyVital $vital)
    {
        $this->authorizeAccess($vital);
        $vital->loadMissing('dependent');
        $isAdmin = Auth::user()->role === 'admin';
        $targetDependent = $vital->dependent;
        $isPediatric = $this->isPediatric($targetDependent);

        $validated = $request->validate([
            'systolic_bp' => ['nullable', 'integer', 'min:' . ($isPediatric ? 40 : 60), 'max:' . ($isPediatric ? 220 : 260), 'required_with:diastolic_bp'],
            'diastolic_bp' => ['nullable', 'integer', 'min:' . ($isPediatric ? 20 : 40), 'max:' . ($isPediatric ? 140 : 160), 'required_with:systolic_bp', 'lt:systolic_bp'],
            'height_cm' => ['nullable', 'numeric', 'min:' . ($isPediatric ? 25 : 50), 'max:250'],
            'weight_kg' => ['nullable', 'numeric', 'min:' . ($isPediatric ? 0.3 : 15), 'max:350'],
            'symptoms_feeling' => ['nullable', 'string', 'max:255'],
            'recorded_at' => ['required', 'date'],
        ], [
            'diastolic_bp.lt' => 'Diastolic BP (bottom number) must be lower than Systolic BP.',
        ]);

        if (
            empty($validated['systolic_bp'])
            && empty($validated['weight_kg'])
            && empty($validated['height_cm'])
        ) {
            throw ValidationException::withMessages([
                'systolic_bp' => 'Please enter at least blood pressure or weight/height measurements.',
            ]);
        }

        $height = isset($validated['height_cm']) ? (float) $validated['height_cm'] : null;
        $weight = isset($validated['weight_kg']) ? (float) $validated['weight_kg'] : null;
        $bmi = $this->isInfant($targetDependent) ? null : DailyVital::calculateBmi($weight, $height);

        $vital->update([
            'systolic_bp' => $validated['systolic_bp'] ?? null,
            'diastolic_bp' => $validated['diastolic_bp'] ?? null,
            'height_cm' => $height,
            'weight_kg' => $weight,
            'bmi_value' => $bmi,
            'symptoms_feeling' => trim((string) ($validated['symptoms_feeling'] ?? '')) ?: 'No symptoms',
            'recorded_at' => Carbon::parse($validated['recorded_at'], DailyVital::TIMEZONE)->format('Y-m-d H:i:s'),
        ]);

        if ($isAdmin) {
            return redirect()
                ->route('vitals.patient', array_filter([
                    'patient' => $vital->user_id,
                    'dependent_id' => $vital->dependent_id,
                ]))
                ->with('success', 'Patient vital reading updated.');
        }

        return redirect()
            ->route('vitals.index')
            ->with('success', 'Vital reading updated.');
    }

    public function destroy(DailyVital $vital)
    {
        $this->authorizeAccess($vital);
        $isAdmin = Auth::user()->role === 'admin';
        $ownerId = $vital->user_id;
        $dependentId = $vital->dependent_id;

        $vital->delete();

        if ($isAdmin) {
            return redirect()
                ->route('vitals.patient', array_filter([
                    'patient' => $ownerId,
                    'dependent_id' => $dependentId,
                ]))
                ->with('success', 'Vital reading deleted.');
        }

        return redirect()
            ->route('vitals.index')
            ->with('success', 'Vital reading deleted.');
    }

    public function claimPoints(Request $request)
    {
        $user = Auth::user();
        abort_unless($user->role === 'patient', 403, 'Only patients can claim daily wellness points.');

        $todayMyt = Carbon::today(DailyVital::TIMEZONE)->toDateString();

        $loggedToday = DailyVital::where('user_id', $user->id)
            ->whereDate('recorded_at', $todayMyt)
            ->exists();

        if (! $loggedToday) {
            return back()->with('error', 'Log at least one vital reading today before claiming your reward.');
        }

        $claimKey = $this->claimCacheKey($user->id, $todayMyt);
        $expiresAt = Carbon::tomorrow(DailyVital::TIMEZONE)->addDay();

        $acquired = Cache::store('file')->add($claimKey, true, $expiresAt);

        if (! $acquired) {
            return back()->with('error', 'You have already claimed today’s +10 pts reward.');
        }

        try {
            DB::transaction(function () use ($user) {
                User::whereKey($user->id)->increment('wellness_points', DailyVital::DAILY_REWARD_POINTS);
            });
        } catch (\Throwable $e) {
            Cache::store('file')->forget($claimKey);
            throw $e;
        }

        return back()->with('success', 'Claimed +' . DailyVital::DAILY_REWARD_POINTS . ' wellness points for today’s check-in!');
    }

    private function adminOverview(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $filter = (string) $request->input('filter', '');
        $todayMyt = Carbon::today(DailyVital::TIMEZONE)->toDateString();

        $allowedSorts = ['name', 'latest', 'bp', 'bmi', 'logs', 'status'];
        $sort = (string) $request->input('sort', 'name');
        if (! in_array($sort, $allowedSorts, true)) {
            $sort = 'name';
        }
        $defaultDir = $sort === 'name' ? 'asc' : 'desc';
        $dirParam = strtolower((string) $request->input('dir', $defaultDir));
        $dir = in_array($dirParam, ['asc', 'desc'], true) ? $dirParam : $defaultDir;

        $patientsQuery = User::where('role', 'patient')->orderBy('full_name');
        if ($search !== '') {
            $patientsQuery->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $allPatients = User::where('role', 'patient')->get();
        $totalLogs = DailyVital::whereNull('dependent_id')->count();
        $loggedTodayCount = DailyVital::whereNull('dependent_id')
            ->whereDate('recorded_at', $todayMyt)
            ->distinct('user_id')
            ->count('user_id');

        $allLatestMap = DailyVital::whereNull('dependent_id')
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->get()
            ->groupBy('user_id')
            ->map(fn ($group) => $group->first());

        $logCountsByUser = DailyVital::whereNull('dependent_id')
            ->select('user_id', DB::raw('COUNT(*) as total'))
            ->groupBy('user_id')
            ->pluck('total', 'user_id');

        $flaggedBpCount = 0;
        $flaggedBmiCount = 0;
        foreach ($allPatients as $p) {
            $latest = $allLatestMap->get($p->id);
            if ($latest) {
                if (DailyVital::classifyBp($latest->systolic_bp, $latest->diastolic_bp)['flagged']) {
                    $flaggedBpCount++;
                }
                if (DailyVital::classifyBmi($latest->bmi_value)['flagged']) {
                    $flaggedBmiCount++;
                }
            }
        }

        $patientRows = $patientsQuery->get()->map(function (User $patient) use ($allLatestMap, $logCountsByUser) {
            $latest = $allLatestMap->get($patient->id);
            $logCount = (int) ($logCountsByUser[$patient->id] ?? 0);
            $bpStatus = DailyVital::classifyBp($latest?->systolic_bp, $latest?->diastolic_bp);
            $bmiStatus = DailyVital::classifyBmi($latest?->bmi_value);

            return [
                'patient' => $patient,
                'latest' => $latest,
                'log_count' => $logCount,
                'bp_status' => $bpStatus,
                'bmi_status' => $bmiStatus,
                'is_flagged' => $bpStatus['flagged'] || $bmiStatus['flagged'],
            ];
        });

        if ($filter === 'flagged') {
            $patientRows = $patientRows->where('is_flagged', true)->values();
        } elseif ($filter === 'high_bp') {
            $patientRows = $patientRows->filter(fn ($row) => $row['bp_status']['flagged'])->values();
        } elseif ($filter === 'obese') {
            $patientRows = $patientRows->filter(fn ($row) => $row['bmi_status']['flagged'])->values();
        } elseif ($filter === 'no_logs') {
            $patientRows = $patientRows->filter(fn ($row) => $row['latest'] === null)->values();
        }

        $patientRows = $patientRows->sort(function (array $a, array $b) use ($sort, $dir) {
            $valA = match ($sort) {
                'latest' => $a['latest']?->recorded_at?->timestamp,
                'bp' => $a['latest']?->systolic_bp,
                'bmi' => $a['latest']?->bmi_value,
                'logs' => $a['log_count'],
                'status' => (int) $a['is_flagged'],
                default => strtolower($a['patient']->full_name ?? ''),
            };
            $valB = match ($sort) {
                'latest' => $b['latest']?->recorded_at?->timestamp,
                'bp' => $b['latest']?->systolic_bp,
                'bmi' => $b['latest']?->bmi_value,
                'logs' => $b['log_count'],
                'status' => (int) $b['is_flagged'],
                default => strtolower($b['patient']->full_name ?? ''),
            };

            if ($valA === null && $valB === null) {
                return strcasecmp($a['patient']->full_name ?? '', $b['patient']->full_name ?? '');
            }
            if ($valA === null) {
                return 1;
            }
            if ($valB === null) {
                return -1;
            }

            $cmp = is_string($valA) ? strcmp($valA, $valB) : ($valA <=> $valB);
            if ($cmp === 0) {
                return strcasecmp($a['patient']->full_name ?? '', $b['patient']->full_name ?? '');
            }

            return $dir === 'asc' ? $cmp : -$cmp;
        })->values();

        $kpis = [
            'patients' => $allPatients->count(),
            'logged_today' => $loggedTodayCount,
            'flagged_bp' => $flaggedBpCount,
            'flagged_bmi' => $flaggedBmiCount,
            'total_logs' => $totalLogs,
        ];

        return view('vitals.admin_index', compact('patientRows', 'kpis', 'search', 'filter', 'sort', 'dir'));
    }

    private function buildPatientDashboardData(
        User $patient,
        string $range,
        Request $request,
        ?Dependent $activeDependent = null
    ): array {
        $dependentId = $activeDependent?->id;

        $allowedSorts = ['id', 'recorded_at', 'bp', 'height', 'weight', 'bmi', 'symptoms'];
        $sort = (string) $request->input('sort', 'recorded_at');
        if (! in_array($sort, $allowedSorts, true)) {
            $sort = 'recorded_at';
        }
        $defaultDir = $sort === 'symptoms' ? 'asc' : 'desc';
        $dirParam = strtolower((string) $request->input('dir', $defaultDir));
        $dir = in_array($dirParam, ['asc', 'desc'], true) ? $dirParam : $defaultDir;

        $chartQuery = DailyVital::where('user_id', $patient->id)
            ->forProfile($dependentId)
            ->orderBy('recorded_at')
            ->orderBy('id');

        if ($range !== 'all') {
            $days = (int) $range;
            $since = Carbon::now(DailyVital::TIMEZONE)->subDays($days - 1)->startOfDay();
            $chartQuery->where('recorded_at', '>=', $since->format('Y-m-d H:i:s'));
        }

        $chartReadings = $chartQuery->get();

        $latestTwo = DailyVital::where('user_id', $patient->id)
            ->forProfile($dependentId)
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->take(2)
            ->get();

        $latest = $latestTwo->first();
        $previous = $latestTwo->count() > 1 ? $latestTwo->get(1) : null;

        $weightDelta = ($latest && $previous && $latest->weight_kg !== null && $previous->weight_kg !== null)
            ? round($latest->weight_kg - $previous->weight_kg, 2)
            : null;

        if ($this->isPediatric($activeDependent)) {
            $bpStatus = [
                'key' => $latest?->systolic_bp ? 'pediatric' : 'unknown',
                'label' => $latest?->systolic_bp ? 'Pediatric (Review by Age)' : 'Not Recorded',
                'badge_class' => $latest?->systolic_bp ? 'bg-sky-50 text-sky-700 border-sky-200' : 'bg-slate-100 text-slate-600 border-slate-200',
                'flagged' => false,
            ];
            $bmiStatus = [
                'key' => 'pediatric',
                'label' => $this->isInfant($activeDependent) ? 'Use Growth Chart (< 2 yrs)' : 'Pediatric Percentile',
                'risk' => 'Pediatric',
                'badge_class' => 'bg-sky-50 text-sky-700 border-sky-200',
                'flagged' => false,
            ];
            $healthyRange = null;
        } else {
            $bpStatus = DailyVital::classifyBp($latest?->systolic_bp, $latest?->diastolic_bp);
            $bmiStatus = DailyVital::classifyBmi($latest?->bmi_value);
            $healthyRange = DailyVital::healthyWeightRange($latest?->height_cm);
        }

        $chartData = [
            'labels' => $chartReadings->map(fn (DailyVital $r) => $r->recorded_at->format('d M'))->values(),
            'fullDates' => $chartReadings->map(fn (DailyVital $r) => $r->recorded_at->format('d M Y, h:i A'))->values(),
            'systolic' => $chartReadings->pluck('systolic_bp')->values(),
            'diastolic' => $chartReadings->pluck('diastolic_bp')->values(),
            'weight' => $chartReadings->pluck('weight_kg')->values(),
            'bmi' => $chartReadings->pluck('bmi_value')->values(),
            'hasBpData' => $chartReadings->contains(fn (DailyVital $r) => $r->systolic_bp !== null),
            'hasBodyData' => $chartReadings->contains(fn (DailyVital $r) => $r->weight_kg !== null || $r->bmi_value !== null),
        ];

        $vitalsQuery = DailyVital::where('user_id', $patient->id)
            ->forProfile($dependentId);

        switch ($sort) {
            case 'id':
                $vitalsQuery->orderBy('id', $dir);
                break;

            case 'bp':
                $vitalsQuery->orderByRaw('CASE WHEN systolic_bp IS NULL THEN 1 ELSE 0 END ASC')
                    ->orderBy('systolic_bp', $dir)
                    ->orderBy('diastolic_bp', $dir)
                    ->orderByDesc('recorded_at')
                    ->orderByDesc('id');
                break;

            case 'height':
                $vitalsQuery->orderByRaw('CASE WHEN height_cm IS NULL THEN 1 ELSE 0 END ASC')
                    ->orderBy('height_cm', $dir)
                    ->orderByDesc('recorded_at')
                    ->orderByDesc('id');
                break;

            case 'weight':
                $vitalsQuery->orderByRaw('CASE WHEN weight_kg IS NULL THEN 1 ELSE 0 END ASC')
                    ->orderBy('weight_kg', $dir)
                    ->orderByDesc('recorded_at')
                    ->orderByDesc('id');
                break;

            case 'bmi':
                $vitalsQuery->orderByRaw('CASE WHEN bmi_value IS NULL THEN 1 ELSE 0 END ASC')
                    ->orderBy('bmi_value', $dir)
                    ->orderByDesc('recorded_at')
                    ->orderByDesc('id');
                break;

            case 'symptoms':
                $vitalsQuery->orderBy('symptoms_feeling', $dir)
                    ->orderByDesc('recorded_at')
                    ->orderByDesc('id');
                break;

            case 'recorded_at':
            default:
                $vitalsQuery->orderBy('recorded_at', $dir)
                    ->orderBy('id', $dir);
                break;
        }

        $vitals = $vitalsQuery
            ->paginate(10)
            ->withQueryString();

        $totalLogs = DailyVital::where('user_id', $patient->id)
            ->forProfile($dependentId)
            ->count();

        return compact(
            'latest',
            'previous',
            'weightDelta',
            'bpStatus',
            'bmiStatus',
            'healthyRange',
            'chartData',
            'vitals',
            'totalLogs',
            'sort',
            'dir'
        );
    }

    private function resolveRange(mixed $value): string
    {
        $val = (string) $value;

        return in_array($val, ['7', '14', '30', 'all'], true) ? $val : '14';
    }

    private function claimCacheKey(int $userId, string $date): string
    {
        return "daily_vitals_claim_{$userId}_{$date}";
    }

    private function authorizeAccess(DailyVital $vital): void
    {
        $user = Auth::user();

        abort_unless(
            $user->role === 'admin' || (int) $vital->user_id === (int) $user->id,
            403,
            'You do not have permission to access this vital record.'
        );
    }

    private function resolveOwnedDependent(int $userId, int $dependentId): ?Dependent
    {
        return Dependent::whereKey($dependentId)
            ->whereExists(function ($q) use ($userId) {
                $q->select(DB::raw(1))
                    ->from('caregiver_dependent')
                    ->whereColumn('caregiver_dependent.dependent_id', 'dependents.id')
                    ->where('caregiver_dependent.user_id', $userId);
            })
            ->first();
    }

    private function isPediatric(?Dependent $dependent): bool
    {
        if (! $dependent || ! $dependent->date_of_birth) {
            return false;
        }

        return Carbon::parse($dependent->date_of_birth)->age < 18;
    }

    private function isInfant(?Dependent $dependent): bool
    {
        if (! $dependent || ! $dependent->date_of_birth) {
            return false;
        }

        return Carbon::parse($dependent->date_of_birth)->age < 2;
    }
}