@extends('layouts.app')

@section('title', auth()->user()->role === 'admin' ? 'Edit Booking' : 'Reschedule Visit')

@section('content')
    @php
        $isAdmin = auth()->user()->role === 'admin';
        $primaryBtn = $isAdmin
            ? 'bg-slate-900 hover:bg-slate-800 text-white'
            : 'bg-teal-700 hover:bg-teal-800 text-white';
        $currentType = old('consultation_type', $appointment->consultation_type);
        $currentStatus = old('status', $appointment->status);
        $todayMyt = \Carbon\Carbon::today(\App\Models\Appointment::TIMEZONE)->format('Y-m-d');
    @endphp

    <div class="max-w-2xl mx-auto space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">
                    {{ $isAdmin ? 'Edit Booking #' . $appointment->id : 'Reschedule Visit #' . $appointment->id }}
                </h1>
                <p class="text-sm text-slate-500 mt-1">
                    {{ $isAdmin
                        ? 'Reassign patient, move to another free 2-hour slot, change status, or attach a Google Meet link.'
                        : 'Pick a new specialist, consultation mode, date, or open 2-hour time slot.' }}
                </p>
            </div>
            <a href="{{ route('appointments.show', $appointment) }}" class="text-sm font-semibold text-slate-600 hover:text-slate-900">
                ← Cancel
            </a>
        </div>

        <form method="POST" action="{{ route('appointments.update', $appointment) }}"
            class="bg-white rounded-3xl border border-slate-100 shadow-sm p-6 space-y-5">
            @csrf
            @method('PUT')

            @if ($isAdmin)
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Patient</label>
                    <select name="patient_id" required
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-slate-900">
                        @foreach ($patients as $patient)
                            <option value="{{ $patient->id }}" @selected(old('patient_id', $appointment->patient_id) == $patient->id)>
                                {{ $patient->full_name }} ({{ $patient->email }})
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Specialist</label>
                <select name="specialist_id" required
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-600">
                    @foreach ($specialists as $specialist)
                        <option value="{{ $specialist->id }}" @selected(old('specialist_id', $appointment->specialist_id) == $specialist->id)>
                            {{ $specialist->name }} — {{ $specialist->specialty }} ({{ $specialist->hospital_name }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-2">Consultation Mode</label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label class="flex items-center gap-3 p-3.5 rounded-2xl border border-slate-200 cursor-pointer has-[:checked]:border-teal-600 has-[:checked]:bg-teal-50/50">
                        <input type="radio" name="consultation_type" value="in_person"
                            @checked($currentType === 'in_person') class="accent-teal-700">
                        <div>
                            <p class="text-sm font-semibold text-slate-900">Face-to-Face</p>
                            <p class="text-xs text-slate-500">In-person clinic visit</p>
                        </div>
                    </label>
                    <label class="flex items-center gap-3 p-3.5 rounded-2xl border border-slate-200 cursor-pointer has-[:checked]:border-indigo-600 has-[:checked]:bg-indigo-50/50">
                        <input type="radio" name="consultation_type" value="online_consult"
                            @checked($currentType === 'online_consult') class="accent-indigo-600">
                        <div>
                            <p class="text-sm font-semibold text-slate-900">Online Consult</p>
                            <p class="text-xs text-slate-500">Google Meet video call</p>
                        </div>
                    </label>
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Appointment Date</label>
                <input type="date" name="appointment_date"
                    @if (!$isAdmin) min="{{ $todayMyt }}" @endif
                    value="{{ $selectedDate }}" required
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-600">
            </div>

            @include('appointments._slot_picker', [
                'initialSlots' => $initialSlots,
                'selectedSlot' => old('appointment_time', $currentNormalizedTime),
                'ignoreAppointmentId' => $appointment->id,
                'isAdmin' => $isAdmin,
                'stepLabel' => 'Select a 2-Hour Time Slot',
            ])

            <div id="meet-link-group" class="{{ $currentType === 'online_consult' ? '' : 'hidden' }}">
                @if ($isAdmin)
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Google Meet Link</label>
                    <input type="url" name="meet_link" value="{{ old('meet_link', $appointment->meet_link) }}"
                        placeholder="https://meet.google.com/abc-defg-hij"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-600">
                @else
                    <div class="rounded-2xl border border-indigo-200 bg-indigo-50 px-4 py-3 text-xs text-indigo-800">
                        Google Meet links and visit completion status are managed by the clinic admin.
                    </div>
                @endif
            </div>

            @if ($isAdmin)
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Status</label>
                    <select name="status" required
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-slate-900">
                        <option value="confirmed" @selected($currentStatus === 'confirmed')>Confirmed</option>
                        <option value="completed" @selected($currentStatus === 'completed')>Completed</option>
                        <option value="cancelled" @selected($currentStatus === 'cancelled')>Cancelled</option>
                    </select>
                </div>
            @endif

            <div class="pt-2 flex items-center justify-end gap-3">
                <a href="{{ route('appointments.show', $appointment) }}"
                    class="px-4 py-2.5 rounded-xl text-sm font-semibold text-slate-600 hover:bg-slate-100 transition">
                    Cancel
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl text-sm font-semibold shadow-sm transition {{ $primaryBtn }}">
                    {{ $isAdmin ? 'Save Changes' : 'Save New Slot' }}
                </button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
<script>
    function toggleMeetField() {
        const selected = document.querySelector('input[name="consultation_type"]:checked');
        const group = document.getElementById('meet-link-group');
        group.classList.toggle('hidden', !selected || selected.value !== 'online_consult');
    }

    document.querySelectorAll('input[name="consultation_type"]').forEach((radio) => {
        radio.addEventListener('change', toggleMeetField);
    });
    document.addEventListener('DOMContentLoaded', toggleMeetField);
</script>
@endpush