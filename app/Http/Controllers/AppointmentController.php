<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Dependent;
use App\Models\Specialist;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AppointmentController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $isAdmin = $user->role === 'admin';
        $activeDependent = $isAdmin ? null : $user->activeDependent();
        $activeDependentId = $activeDependent?->id;

        $search = trim((string) $request->input('search', ''));
        $status = (string) $request->input('status', '');
        $consultationType = (string) $request->input('consultation_type', '');
        $date = (string) $request->input('date', '');

        $allowedSorts = $isAdmin
            ? ['id', 'patient', 'specialist', 'schedule', 'mode', 'status']
            : ['id', 'specialist', 'schedule', 'mode', 'status'];

        $sort = (string) $request->input('sort', 'schedule');
        if (! in_array($sort, $allowedSorts, true)) {
            $sort = 'schedule';
        }

        $defaultDir = in_array($sort, ['patient', 'specialist', 'mode', 'status'], true) ? 'asc' : 'desc';
        $dirParam = strtolower((string) $request->input('dir', $defaultDir));
        $dir = in_array($dirParam, ['asc', 'desc'], true) ? $dirParam : $defaultDir;

        $query = Appointment::with(['specialist', 'patient', 'dependent']);

        if (! $isAdmin) {
            $query->where('patient_id', $user->id)
                ->forProfile($activeDependentId);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search, $isAdmin) {
                $q->whereHas('specialist', function ($sq) use ($search) {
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

        if (in_array($status, ['confirmed', 'completed', 'cancelled'], true)) {
            $query->where('status', $status);
        }

        if (in_array($consultationType, ['in_person', 'online_consult'], true)) {
            $query->where('consultation_type', $consultationType);
        }

        if ($date !== '') {
            $query->whereDate('appointment_date', $date);
        }

        switch ($sort) {
            case 'id':
                $query->orderBy('appointments.id', $dir);
                break;

            case 'patient':
                $query->orderBy(
                    User::select('full_name')
                        ->whereColumn('users.id', 'appointments.patient_id')
                        ->limit(1),
                    $dir
                )->orderByDesc('appointments.id');
                break;

            case 'specialist':
                $query->orderBy(
                    Specialist::select('name')
                        ->whereColumn('specialists.id', 'appointments.specialist_id')
                        ->limit(1),
                    $dir
                )->orderByDesc('appointments.id');
                break;

            case 'mode':
                $query->orderBy('appointments.consultation_type', $dir)
                    ->orderByDesc('appointments.id');
                break;

            case 'status':
                $query->orderBy('appointments.status', $dir)
                    ->orderByDesc('appointments.id');
                break;

            case 'schedule':
            default:
                $query->orderBy('appointments.appointment_date', $dir)
                    ->orderBy('appointments.appointment_time', $dir)
                    ->orderByDesc('appointments.id');
                break;
        }

        $appointments = $query
            ->paginate(10)
            ->withQueryString();

        $statusCounts = null;
        if ($isAdmin) {
            $statusCounts = [
                'total' => Appointment::count(),
                'confirmed' => Appointment::where('status', 'confirmed')->count(),
                'completed' => Appointment::where('status', 'completed')->count(),
                'cancelled' => Appointment::where('status', 'cancelled')->count(),
            ];
        }

        return view('appointments.index', compact(
            'appointments',
            'search',
            'status',
            'consultationType',
            'date',
            'sort',
            'dir',
            'statusCounts',
            'activeDependent'
        ));
    }

    public function availableSlots(Request $request)
    {
        $validated = $request->validate([
            'specialist_id' => ['required', 'integer', 'exists:specialists,id'],
            'date' => ['required', 'date_format:Y-m-d'],
            'ignore_id' => ['nullable', 'integer', 'exists:appointments,id'],
        ]);

        $user = Auth::user();
        $isAdmin = $user->role === 'admin';
        $ignoreId = null;

        if (! empty($validated['ignore_id'])) {
            $candidate = Appointment::find((int) $validated['ignore_id']);
            if ($candidate && ($isAdmin || (int) $candidate->patient_id === (int) $user->id)) {
                $ignoreId = $candidate->id;
            }
        }

        $slots = Appointment::getSlotAvailability(
            (int) $validated['specialist_id'],
            $validated['date'],
            $ignoreId,
            $isAdmin
        );

        return response()->json([
            'specialist_id' => (int) $validated['specialist_id'],
            'date' => $validated['date'],
            'is_admin' => $isAdmin,
            'slots' => $slots,
        ]);
    }

    public function create(Request $request)
    {
        $user = Auth::user();
        $isAdmin = $user->role === 'admin';
        $activeDependent = $isAdmin ? null : $user->activeDependent();

        $specialists = Specialist::orderBy('specialty')->orderBy('name')->get();
        $patients = $isAdmin
            ? User::where('role', 'patient')->with('dependents')->orderBy('full_name')->get()
            : collect();

        $selectedSpecialistId = old('specialist_id', $request->query('specialist_id'));
        $defaultDate = old('appointment_date', Carbon::tomorrow(Appointment::TIMEZONE)->format('Y-m-d'));

        $initialSlots = [];
        if (
            $selectedSpecialistId
            && Specialist::whereKey($selectedSpecialistId)->exists()
            && preg_match('/^\d{4}-\d{2}-\d{2}$/', $defaultDate)
        ) {
            $initialSlots = Appointment::getSlotAvailability(
                (int) $selectedSpecialistId,
                $defaultDate,
                null,
                $isAdmin
            );
        }

        return view('appointments.create', compact(
            'specialists',
            'patients',
            'selectedSpecialistId',
            'defaultDate',
            'initialSlots',
            'activeDependent'
        ));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $isAdmin = $user->role === 'admin';
        $activeDependent = $isAdmin ? null : $user->activeDependent();
        $todayMyt = Carbon::today(Appointment::TIMEZONE)->toDateString();

        $rules = [
            'specialist_id' => ['required', 'exists:specialists,id'],
            'consultation_type' => ['required', 'in:in_person,online_consult'],
            'appointment_date' => ['required', 'date_format:Y-m-d', "after_or_equal:{$todayMyt}"],
            'appointment_time' => ['required', Rule::in(array_keys(Appointment::TIME_SLOTS))],
        ];

        if ($isAdmin) {
            $rules['patient_id'] = ['required', 'exists:users,id'];
            $rules['dependent_id'] = ['nullable', 'integer', 'exists:dependents,id'];
            $rules['meet_link'] = ['nullable', 'url:http,https', 'max:255'];
        }

        $validated = $request->validate($rules, [
            'appointment_time.required' => 'Please select an available 2-hour time slot.',
            'appointment_time.in' => 'Please choose one of the doctor’s 5 valid 2-hour slots.',
            'meet_link.url' => 'The meeting link must start with https:// or http://.',
        ]);

        if (Appointment::isSlotPast($validated['appointment_date'], $validated['appointment_time'])) {
            throw ValidationException::withMessages([
                'appointment_time' => 'That time slot has already passed. Please pick an upcoming slot.',
            ]);
        }

        $targetDependentId = $activeDependent?->id;
        if ($isAdmin) {
            $targetDependentId = ! empty($validated['dependent_id'])
                ? (int) $validated['dependent_id']
                : null;

            if ($targetDependentId !== null && ! $this->resolveOwnedDependent((int) $validated['patient_id'], $targetDependentId)) {
                throw ValidationException::withMessages([
                    'dependent_id' => 'Selected child does not belong to this patient account.',
                ]);
            }
        }

        $meetLink = null;
        if ($isAdmin && $validated['consultation_type'] === 'online_consult') {
            $meetLink = $validated['meet_link'] ?: null;
        }

        $appointment = DB::transaction(function () use ($validated, $user, $isAdmin, $meetLink, $targetDependentId) {
            Specialist::whereKey($validated['specialist_id'])->lockForUpdate()->first();

            $conflict = Appointment::where('specialist_id', $validated['specialist_id'])
                ->whereDate('appointment_date', $validated['appointment_date'])
                ->where('appointment_time', $validated['appointment_time'])
                ->whereIn('status', ['confirmed', 'completed'])
                ->exists();

            if ($conflict) {
                throw ValidationException::withMessages([
                    'appointment_time' => 'This time slot has just been booked. Please pick another available slot.',
                ]);
            }

            return Appointment::create([
                'patient_id' => $isAdmin ? $validated['patient_id'] : $user->id,
                'dependent_id' => $targetDependentId,
                'specialist_id' => $validated['specialist_id'],
                'consultation_type' => $validated['consultation_type'],
                'appointment_date' => $validated['appointment_date'],
                'appointment_time' => $validated['appointment_time'],
                'meet_link' => $meetLink,
                'status' => 'confirmed',
            ]);
        });

        return redirect()
            ->route('appointments.show', $appointment)
            ->with(
                'success',
                $activeDependent
                    ? "Appointment booked successfully for {$activeDependent->display_name}."
                    : 'Appointment booked successfully.'
            );
    }

    public function show(Appointment $appointment)
    {
        $this->authorizeAccess($appointment);
        $appointment->load(['specialist', 'patient', 'dependent']);

        return view('appointments.show', compact('appointment'));
    }

    public function edit(Appointment $appointment)
    {
        $this->authorizeAccess($appointment);
        $appointment->loadMissing('dependent');
        $user = Auth::user();

        if ($user->role !== 'admin' && $appointment->status !== 'confirmed') {
            return redirect()
                ->route('appointments.show', $appointment)
                ->with('error', 'Only confirmed appointments can be rescheduled.');
        }

        $specialists = Specialist::orderBy('specialty')->orderBy('name')->get();
        $patients = $user->role === 'admin'
            ? User::where('role', 'patient')->with('dependents')->orderBy('full_name')->get()
            : collect();

        $selectedSpecialistId = old('specialist_id', $appointment->specialist_id);
        $selectedDate = old('appointment_date', Carbon::parse($appointment->appointment_date)->format('Y-m-d'));
        $currentNormalizedTime = Appointment::normalizeSlotTime($appointment->appointment_time);

        $initialSlots = [];
        if (
            $selectedSpecialistId
            && Specialist::whereKey($selectedSpecialistId)->exists()
            && preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedDate)
        ) {
            $initialSlots = Appointment::getSlotAvailability(
                (int) $selectedSpecialistId,
                $selectedDate,
                $appointment->id,
                $user->role === 'admin'
            );
        }

        return view('appointments.edit', compact(
            'appointment',
            'specialists',
            'patients',
            'selectedDate',
            'currentNormalizedTime',
            'initialSlots'
        ));
    }

    public function update(Request $request, Appointment $appointment)
    {
        $this->authorizeAccess($appointment);
        $user = Auth::user();
        $isAdmin = $user->role === 'admin';
        $todayMyt = Carbon::today(Appointment::TIMEZONE)->toDateString();

        if (! $isAdmin && $appointment->status !== 'confirmed') {
            return redirect()
                ->route('appointments.show', $appointment)
                ->with('error', 'Only confirmed appointments can be rescheduled.');
        }

        $rules = [
            'specialist_id' => ['required', 'exists:specialists,id'],
            'consultation_type' => ['required', 'in:in_person,online_consult'],
            'appointment_date' => ['required', 'date_format:Y-m-d'],
            'appointment_time' => ['required', Rule::in(array_keys(Appointment::TIME_SLOTS))],
        ];

        if ($isAdmin) {
            $rules['patient_id'] = ['required', 'exists:users,id'];
            $rules['dependent_id'] = ['nullable', 'integer', 'exists:dependents,id'];
            $rules['meet_link'] = ['nullable', 'url:http,https', 'max:255'];
            $rules['status'] = ['required', 'in:confirmed,completed,cancelled'];
        } else {
            $rules['appointment_date'][] = "after_or_equal:{$todayMyt}";
        }

        $validated = $request->validate($rules, [
            'appointment_time.required' => 'Please select an available 2-hour time slot.',
            'appointment_time.in' => 'Please choose one of the doctor’s 5 valid 2-hour slots.',
            'meet_link.url' => 'The meeting link must start with https:// or http://.',
        ]);

        $newDependentId = $appointment->dependent_id;
        if ($isAdmin && $request->has('dependent_id')) {
            $newDependentId = ! empty($validated['dependent_id'])
                ? (int) $validated['dependent_id']
                : null;

            if ($newDependentId !== null && ! $this->resolveOwnedDependent((int) $validated['patient_id'], $newDependentId)) {
                throw ValidationException::withMessages([
                    'dependent_id' => 'Selected child does not belong to this patient account.',
                ]);
            }
        }

        $newStatus = $isAdmin ? $validated['status'] : 'confirmed';
        $isKeepingSameSlot = (int) $appointment->specialist_id === (int) $validated['specialist_id']
            && Carbon::parse($appointment->appointment_date)->format('Y-m-d') === $validated['appointment_date']
            && Appointment::normalizeSlotTime($appointment->appointment_time) === $validated['appointment_time'];

        if (
            ! $isKeepingSameSlot
            && $newStatus !== 'cancelled'
            && Appointment::isSlotPast($validated['appointment_date'], $validated['appointment_time'])
        ) {
            throw ValidationException::withMessages([
                'appointment_time' => 'That time slot has already passed. Please pick an upcoming slot.',
            ]);
        }

        if ($validated['consultation_type'] === 'online_consult') {
            $meetLink = $isAdmin
                ? ($validated['meet_link'] ?: null)
                : $appointment->meet_link;
        } else {
            $meetLink = null;
        }

        DB::transaction(function () use ($appointment, $validated, $isAdmin, $meetLink, $newStatus, $newDependentId) {
            Specialist::whereKey($validated['specialist_id'])->lockForUpdate()->first();

            if (in_array($newStatus, ['confirmed', 'completed'], true)) {
                $conflict = Appointment::where('specialist_id', $validated['specialist_id'])
                    ->whereDate('appointment_date', $validated['appointment_date'])
                    ->where('appointment_time', $validated['appointment_time'])
                    ->where('id', '!=', $appointment->id)
                    ->whereIn('status', ['confirmed', 'completed'])
                    ->exists();

                if ($conflict) {
                    throw ValidationException::withMessages([
                        'appointment_time' => 'This time slot is already booked by another patient. Please pick another slot.',
                    ]);
                }
            }

            $appointment->update([
                'patient_id' => $isAdmin ? $validated['patient_id'] : $appointment->patient_id,
                'dependent_id' => $newDependentId,
                'specialist_id' => $validated['specialist_id'],
                'consultation_type' => $validated['consultation_type'],
                'appointment_date' => $validated['appointment_date'],
                'appointment_time' => $validated['appointment_time'],
                'meet_link' => $meetLink,
                'status' => $newStatus,
            ]);
        });

        return redirect()
            ->route('appointments.show', $appointment)
            ->with('success', $isAdmin ? 'Appointment updated successfully.' : 'Appointment rescheduled successfully.');
    }

    public function cancel(Appointment $appointment)
    {
        $this->authorizeAccess($appointment);

        if ($appointment->status !== 'confirmed') {
            return redirect()
                ->route('appointments.show', $appointment)
                ->with('error', 'Only confirmed appointments can be cancelled.');
        }

        $appointment->update(['status' => 'cancelled']);

        return redirect()
            ->route('appointments.index')
            ->with('success', 'Appointment cancelled and the time slot has been released.');
    }

    public function updateStatus(Request $request, Appointment $appointment)
    {
        abort_unless(
            Auth::user()->role === 'admin',
            403,
            'Only administrators can change appointment status directly.'
        );

        $validated = $request->validate([
            'status' => ['required', 'in:confirmed,completed,cancelled'],
        ]);

        $blocked = DB::transaction(function () use ($appointment, $validated) {
            Specialist::whereKey($appointment->specialist_id)->lockForUpdate()->first();

            if (in_array($validated['status'], ['confirmed', 'completed'], true) && $appointment->status === 'cancelled') {
                $conflict = Appointment::where('specialist_id', $appointment->specialist_id)
                    ->whereDate('appointment_date', $appointment->appointment_date)
                    ->where('appointment_time', Appointment::normalizeSlotTime($appointment->appointment_time))
                    ->where('id', '!=', $appointment->id)
                    ->whereIn('status', ['confirmed', 'completed'])
                    ->exists();

                if ($conflict) {
                    return true;
                }
            }

            $appointment->update(['status' => $validated['status']]);
            return false;
        });

        if ($blocked) {
            return back()->with('error', 'Cannot reactivate this booking because the time slot has already been taken.');
        }

        return back()->with('success', 'Appointment marked as ' . $validated['status'] . '.');
    }

    public function destroy(Appointment $appointment)
    {
        abort_unless(
            Auth::user()->role === 'admin',
            403,
            'Only administrators can permanently delete appointments. Patients may cancel confirmed visits instead.'
        );

        $appointment->delete();

        return redirect()
            ->route('appointments.index')
            ->with('success', 'Appointment deleted permanently.');
    }

    private function authorizeAccess(Appointment $appointment): void
    {
        $user = Auth::user();

        abort_unless(
            $user->role === 'admin' || (int) $appointment->patient_id === (int) $user->id,
            403,
            'You do not have permission to access this appointment.'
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