<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\DailyVital;
use App\Models\Dependent;
use App\Models\HealthRecord;
use App\Models\Specialist;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class HealthRecordController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $isAdmin = $user->role === 'admin';
        $activeDependent = $isAdmin ? null : $user->activeDependent();
        $activeDependentId = $activeDependent?->id;

        $search = trim((string) $request->input('search', ''));
        $recordType = (string) $request->input('record_type', '');
        $statusGroup = (string) $request->input('status_group', '');
        $year = (string) $request->input('year', '');
        $patientId = $isAdmin ? (string) $request->input('patient_id', '') : '';
        $dependentId = $isAdmin ? (string) $request->input('dependent_id', '') : '';

        $allowedSorts = $isAdmin
            ? ['id', 'title', 'patient', 'type', 'result', 'date']
            : ['id', 'title', 'type', 'result', 'date'];

        $sort = (string) $request->input('sort', 'date');
        if (! in_array($sort, $allowedSorts, true)) {
            $sort = 'date';
        }

        $defaultDir = in_array($sort, ['title', 'patient', 'type', 'result'], true) ? 'asc' : 'desc';
        $dir = strtolower((string) $request->input('dir', $defaultDir));
        if (! in_array($dir, ['asc', 'desc'], true)) {
            $dir = $defaultDir;
        }

        $allowedTypes = HealthRecord::allowedTypes();
        $patientEditableTypes = HealthRecord::patientEditableTypes();

        $query = HealthRecord::with(['patient', 'specialist', 'dependent']);
        $yearsQuery = HealthRecord::query();
        $statsQuery = HealthRecord::query();

        if (! $isAdmin) {
            $query->where('user_id', $user->id)->forProfile($activeDependentId);
            $yearsQuery->where('user_id', $user->id)->forProfile($activeDependentId);
            $statsQuery->where('user_id', $user->id)->forProfile($activeDependentId);
        } elseif ($patientId !== '' && ctype_digit($patientId)) {
            $query->where('user_id', (int) $patientId);
            $yearsQuery->where('user_id', (int) $patientId);
            $statsQuery->where('user_id', (int) $patientId);

            if ($dependentId === 'self') {
                $query->whereNull('dependent_id');
                $yearsQuery->whereNull('dependent_id');
                $statsQuery->whereNull('dependent_id');
            } elseif ($dependentId !== '' && ctype_digit($dependentId)) {
                $query->where('dependent_id', (int) $dependentId);
                $yearsQuery->where('dependent_id', (int) $dependentId);
                $statsQuery->where('dependent_id', (int) $dependentId);
            }
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search, $isAdmin) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('result_status', 'like', "%{$search}%")
                    ->orWhere('summary_notes', 'like', "%{$search}%")
                    ->orWhereHas('specialist', function ($sq) use ($search) {
                        $sq->where('name', 'like', "%{$search}%")
                            ->orWhere('specialty', 'like', "%{$search}%")
                            ->orWhere('hospital_name', 'like', "%{$search}%");
                    });

                if ($isAdmin) {
                    $q->orWhereHas('patient', function ($pq) use ($search) {
                        $pq->where('full_name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    })->orWhereHas('dependent', function ($dq) use ($search) {
                        $dq->where('full_name', 'like', "%{$search}%")
                            ->orWhere('nickname', 'like', "%{$search}%")
                            ->orWhere('temporary_label', 'like', "%{$search}%");
                    });
                }
            });
        }

        if ($recordType !== '' && in_array($recordType, $allowedTypes, true)) {
            $query->where('record_type', $recordType);
        }

        if ($year !== '' && preg_match('/^\d{4}$/', $year)) {
            $query->whereYear('record_date', (int) $year);
        }

        if (in_array($statusGroup, ['normal', 'pending', 'flagged'], true)) {
            $matchingIds = (clone $query)->get(['id', 'result_status'])
                ->filter(fn (HealthRecord $r) => HealthRecord::classifyStatus($r->result_status)['group'] === $statusGroup)
                ->pluck('id')
                ->all();

            $query->whereIn('id', $matchingIds ?: [0]);
        }

        switch ($sort) {
            case 'id':
                $query->orderBy('id', $dir);
                break;
            case 'title':
                $query->orderBy('title', $dir)->orderByDesc('id');
                break;
            case 'patient':
                $recordTable = $query->getModel()->getTable();
                $query->orderBy(
                    User::select('full_name')
                        ->whereColumn('users.id', "{$recordTable}.user_id")
                        ->limit(1),
                    $dir
                )->orderByDesc('id');
                break;
            case 'type':
                $query->orderBy('record_type', $dir)->orderByDesc('record_date')->orderByDesc('id');
                break;
            case 'result':
                $query->orderByRaw("CASE WHEN result_status IS NULL OR result_status = '' THEN 1 ELSE 0 END ASC")
                    ->orderBy('result_status', $dir)
                    ->orderByDesc('record_date')
                    ->orderByDesc('id');
                break;
            case 'date':
            default:
                $query->orderBy('record_date', $dir)->orderByDesc('id');
                break;
        }

        $records = $query
            ->paginate(10)
            ->withQueryString();

        $availableYears = $yearsQuery->get(['record_date'])
            ->map(fn (HealthRecord $r) => $r->record_date?->format('Y'))
            ->filter()
            ->unique()
            ->sortDesc()
            ->values();

        $allForStats = $statsQuery->get(['record_type', 'result_status']);

        $stats = [
            'total' => $allForStats->count(),
            'self_tests' => $allForStats->filter(fn (HealthRecord $r) => HealthRecord::isPatientEditable($r->record_type))->count(),
            'clinical' => $allForStats->reject(fn (HealthRecord $r) => HealthRecord::isPatientEditable($r->record_type))->count(),
            'flagged' => $allForStats->filter(fn (HealthRecord $r) => HealthRecord::classifyStatus($r->result_status)['flagged'])->count(),
        ];

        $patients = $isAdmin
            ? User::where('role', 'patient')->with('dependents')->orderBy('full_name')->get()
            : collect();

        $selectedPatient = ($isAdmin && $patientId !== '' && ctype_digit($patientId))
            ? $patients->firstWhere('id', (int) $patientId)
            : null;

        return view('records.index', compact(
            'records',
            'isAdmin',
            'allowedTypes',
            'patientEditableTypes',
            'search',
            'recordType',
            'statusGroup',
            'year',
            'patientId',
            'dependentId',
            'selectedPatient',
            'patients',
            'availableYears',
            'stats',
            'sort',
            'dir',
            'activeDependent'
        ));
    }

    public function create(Request $request)
    {
        $user = Auth::user();
        $isAdmin = $user->role === 'admin';
        $activeDependent = $isAdmin ? null : $user->activeDependent();

        $allowedForRole = $isAdmin
            ? HealthRecord::allowedTypes()
            : HealthRecord::patientEditableTypes();

        abort_if(
            empty($allowedForRole),
            403,
            'Self-logged health records are currently disabled. Only administrators can add records.'
        );

        $patients = $isAdmin
            ? User::where('role', 'patient')->with('dependents')->orderBy('full_name')->get()
            : collect();
        $specialists = $isAdmin
            ? Specialist::orderBy('specialty')->orderBy('name')->get()
            : collect();

        $selectedPatientId = old('user_id', $request->query('user_id'));
        $defaultType = old('record_type', $allowedForRole[0]);
        $defaultDate = old('record_date', Carbon::today(HealthRecord::TIMEZONE)->format('Y-m-d'));

        return view('records.create', compact(
            'isAdmin',
            'allowedForRole',
            'patients',
            'specialists',
            'selectedPatientId',
            'defaultType',
            'defaultDate',
            'activeDependent'
        ));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $isAdmin = $user->role === 'admin';
        $activeDependent = $isAdmin ? null : $user->activeDependent();

        $allowedForRole = $isAdmin
            ? HealthRecord::allowedTypes()
            : HealthRecord::patientEditableTypes();

        abort_if(empty($allowedForRole), 403, 'You are not allowed to create health records.');

        $rules = [
            'record_type' => ['required', Rule::in($allowedForRole)],
            'title' => ['required', 'string', 'max:150'],
            'result_status' => ['nullable', 'string', 'max:50'],
            'summary_notes' => ['nullable', 'string', 'max:5000'],
            'record_date' => ['required', 'date_format:Y-m-d'],
        ];

        if ($isAdmin) {
            $rules['user_id'] = ['required', Rule::exists('users', 'id')->where('role', 'patient')];
            $rules['dependent_id'] = ['nullable', 'integer', 'exists:dependents,id'];
            $rules['specialist_id'] = ['nullable', 'exists:specialists,id'];
        }

        $validated = $request->validate($rules, [
            'record_type.in' => $isAdmin
                ? 'Please choose a valid record type.'
                : 'Patients can only log self-test records. Clinical records are issued by Uniqare admins.',
        ]);

        $targetDependentId = $activeDependent?->id;
        if ($isAdmin) {
            $targetDependentId = ! empty($validated['dependent_id'])
                ? (int) $validated['dependent_id']
                : null;

            if ($targetDependentId !== null && ! $this->resolveOwnedDependent((int) $validated['user_id'], $targetDependentId)) {
                throw ValidationException::withMessages([
                    'dependent_id' => 'Selected child does not belong to this patient account.',
                ]);
            }
        }

        $record = HealthRecord::create([
            'user_id' => $isAdmin ? (int) $validated['user_id'] : (int) $user->id,
            'dependent_id' => $targetDependentId,
            'specialist_id' => $isAdmin ? ($validated['specialist_id'] ?: null) : null,
            'record_type' => $validated['record_type'],
            'title' => trim($validated['title']),
            'result_status' => trim((string) ($validated['result_status'] ?? '')) ?: null,
            'summary_notes' => trim((string) ($validated['summary_notes'] ?? '')) ?: null,
            'record_date' => $validated['record_date'],
            'created_at' => Carbon::now(HealthRecord::TIMEZONE)->format('Y-m-d H:i:s'),
        ]);

        return redirect()
            ->route('records.show', $record)
            ->with(
                'success',
                $isAdmin
                    ? 'Health record created successfully.'
                    : ($activeDependent
                        ? "Self-test result saved to {$activeDependent->display_name}’s health wallet."
                        : 'Self-test result saved to your health wallet.')
            );
    }

    public function show(HealthRecord $record)
    {
        $this->authorizeView($record);
        $record->load(['patient', 'specialist', 'dependent']);

        $isAdmin = Auth::user()->role === 'admin';
        $canManage = $isAdmin || HealthRecord::isPatientEditable($record->record_type);

        return view('records.show', compact('record', 'isAdmin', 'canManage'));
    }

    public function edit(HealthRecord $record)
    {
        $this->authorizeManage($record);
        $record->loadMissing('dependent');
        $isAdmin = Auth::user()->role === 'admin';

        $allowedForRole = $isAdmin
            ? HealthRecord::allowedTypes()
            : HealthRecord::patientEditableTypes();

        $patients = $isAdmin
            ? User::where('role', 'patient')->with('dependents')->orderBy('full_name')->get()
            : collect();
        $specialists = $isAdmin
            ? Specialist::orderBy('specialty')->orderBy('name')->get()
            : collect();

        return view('records.edit', compact(
            'record',
            'isAdmin',
            'allowedForRole',
            'patients',
            'specialists'
        ));
    }

    public function update(Request $request, HealthRecord $record)
    {
        $this->authorizeManage($record);
        $isAdmin = Auth::user()->role === 'admin';

        $allowedForRole = $isAdmin
            ? HealthRecord::allowedTypes()
            : HealthRecord::patientEditableTypes();

        $rules = [
            'record_type' => ['required', Rule::in($allowedForRole)],
            'title' => ['required', 'string', 'max:150'],
            'result_status' => ['nullable', 'string', 'max:50'],
            'summary_notes' => ['nullable', 'string', 'max:5000'],
            'record_date' => ['required', 'date_format:Y-m-d'],
        ];

        if ($isAdmin) {
            $rules['user_id'] = ['required', Rule::exists('users', 'id')->where('role', 'patient')];
            $rules['dependent_id'] = ['nullable', 'integer', 'exists:dependents,id'];
            $rules['specialist_id'] = ['nullable', 'exists:specialists,id'];
        }

        $validated = $request->validate($rules);

        $newDependentId = $record->dependent_id;
        if ($isAdmin && $request->has('dependent_id')) {
            $newDependentId = ! empty($validated['dependent_id'])
                ? (int) $validated['dependent_id']
                : null;

            if ($newDependentId !== null && ! $this->resolveOwnedDependent((int) $validated['user_id'], $newDependentId)) {
                throw ValidationException::withMessages([
                    'dependent_id' => 'Selected child does not belong to this patient account.',
                ]);
            }
        }

        $record->update([
            'user_id' => $isAdmin ? (int) $validated['user_id'] : $record->user_id,
            'dependent_id' => $newDependentId,
            'specialist_id' => $isAdmin ? ($validated['specialist_id'] ?: null) : null,
            'record_type' => $validated['record_type'],
            'title' => trim($validated['title']),
            'result_status' => trim((string) ($validated['result_status'] ?? '')) ?: null,
            'summary_notes' => trim((string) ($validated['summary_notes'] ?? '')) ?: null,
            'record_date' => $validated['record_date'],
        ]);

        return redirect()
            ->route('records.show', $record)
            ->with('success', 'Health record updated successfully.');
    }

    public function destroy(HealthRecord $record)
    {
        $this->authorizeManage($record);
        $record->delete();

        return redirect()
            ->route('records.index')
            ->with('success', 'Health record deleted.');
    }

    public function exportRecordPdf(Request $request, HealthRecord $record)
    {
        $this->authorizeView($record);
        $record->load(['patient', 'specialist', 'dependent']);

        $typeMeta = HealthRecord::typeMeta($record->record_type);
        $statusMeta = HealthRecord::classifyStatus($record->result_status);
        $generatedAt = Carbon::now(HealthRecord::TIMEZONE)->format('d M Y, h:i A') . ' MYT';

        $pdf = Pdf::loadView('records.pdf_record', compact(
            'record',
            'typeMeta',
            'statusMeta',
            'generatedAt'
        ))->setPaper('a4', 'portrait');

        $slug = Str::slug($record->title) ?: 'record';
        $ownerSlug = $record->dependent ? Str::slug($record->dependent->display_name) . '-' : '';
        $filename = "uniqare-record-{$ownerSlug}{$record->id}-{$slug}.pdf";

        return $request->boolean('preview')
            ? $pdf->stream($filename)
            : $pdf->download($filename);
    }

    public function exportSummaryPdf(Request $request)
    {
        $user = Auth::user();
        abort_unless($user->role === 'patient', 403, 'Administrators should export summary PDFs for a selected patient.');

        return $this->buildSummaryPdfResponse($user, $request->boolean('preview'), $user->activeDependent());
    }

    public function exportPatientSummaryPdf(Request $request, User $patient)
    {
        abort_unless(Auth::user()->role === 'admin', 403, 'Only administrators can export another patient’s health summary.');
        abort_unless($patient->role === 'patient', 404);

        $dependent = null;
        if ($request->filled('dependent_id') && ctype_digit((string) $request->query('dependent_id'))) {
            $dependent = $this->resolveOwnedDependent($patient->id, (int) $request->query('dependent_id'));
        }

        return $this->buildSummaryPdfResponse($patient, $request->boolean('preview'), $dependent);
    }

    private function buildSummaryPdfResponse(User $patient, bool $preview, ?Dependent $dependent = null)
    {
        $dependentId = $dependent?->id;

        $records = HealthRecord::with('specialist')
            ->where('user_id', $patient->id)
            ->forProfile($dependentId)
            ->orderByDesc('record_date')
            ->orderByDesc('id')
            ->get();

        $recentVitals = DailyVital::where('user_id', $patient->id)
            ->forProfile($dependentId)
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->take(5)
            ->get();

        $latestVital = $recentVitals->first();
        $isPediatric = $dependent && $dependent->date_of_birth && Carbon::parse($dependent->date_of_birth)->age < 18;

        if ($isPediatric) {
            $bpStatus = [
                'key' => $latestVital?->systolic_bp ? 'pediatric' : 'unknown',
                'label' => $latestVital?->systolic_bp ? 'Pediatric (Review by Age)' : 'Not Recorded',
                'badge_class' => 'bg-sky-50 text-sky-700 border-sky-200',
                'flagged' => false,
            ];
            $bmiStatus = [
                'key' => 'pediatric',
                'label' => 'Pediatric Growth Chart',
                'risk' => 'Pediatric',
                'badge_class' => 'bg-sky-50 text-sky-700 border-sky-200',
                'flagged' => false,
            ];
            $healthyRange = null;
        } else {
            $bpStatus = DailyVital::classifyBp($latestVital?->systolic_bp, $latestVital?->diastolic_bp);
            $bmiStatus = DailyVital::classifyBmi($latestVital?->bmi_value);
            $healthyRange = DailyVital::healthyWeightRange($latestVital?->height_cm);
        }

        $upcomingAppointments = Appointment::with('specialist')
            ->where('patient_id', $patient->id)
            ->forProfile($dependentId)
            ->where('status', 'confirmed')
            ->whereDate('appointment_date', '>=', today(Appointment::TIMEZONE))
            ->orderBy('appointment_date')
            ->orderBy('appointment_time')
            ->take(3)
            ->get();

        $generatedAt = Carbon::now(HealthRecord::TIMEZONE)->format('d M Y, h:i A') . ' MYT';
        $depSuffix = $dependent ? "-D{$dependent->id}" : '';
        $reportId = "UQ-SUM-{$patient->id}{$depSuffix}-" . Carbon::now(HealthRecord::TIMEZONE)->format('Ymd');

        $pdf = Pdf::loadView('records.pdf_summary', compact(
            'patient',
            'dependent',
            'records',
            'recentVitals',
            'latestVital',
            'bpStatus',
            'bmiStatus',
            'healthyRange',
            'upcomingAppointments',
            'generatedAt',
            'reportId'
        ))->setPaper('a4', 'portrait');

        $subjectName = $dependent?->full_name ?: $patient->full_name;
        $slug = Str::slug($subjectName) ?: 'patient';
        $dateStamp = Carbon::now(HealthRecord::TIMEZONE)->format('Y-m-d');
        $filename = "uniqare-health-summary-{$slug}-{$dateStamp}.pdf";

        return $preview
            ? $pdf->stream($filename)
            : $pdf->download($filename);
    }

    private function authorizeView(HealthRecord $record): void
    {
        $user = Auth::user();

        abort_unless(
            $user->role === 'admin' || (int) $record->user_id === (int) $user->id,
            403,
            'You do not have permission to view this health record.'
        );
    }

    private function authorizeManage(HealthRecord $record): void
    {
        $user = Auth::user();

        if ($user->role === 'admin') {
            return;
        }

        abort_unless(
            (int) $record->user_id === (int) $user->id && HealthRecord::isPatientEditable($record->record_type),
            403,
            'Clinic-verified records are read-only for patients. You can only modify your own self-test records.'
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
}