@extends('layouts.app')

@section('title', auth()->user()->role === 'admin' ? 'New Booking' : 'Book Specialist')

@section('content')
    @php
        $isAdmin = auth()->user()->role === 'admin';
        $primaryBtn = $isAdmin
            ? 'bg-slate-900 hover:bg-slate-800 text-white'
            : 'bg-teal-700 hover:bg-teal-800 text-white';
        $currentSpecialist = old('specialist_id', $selectedSpecialistId);
        $currentType = old('consultation_type', 'in_person');
        $todayMyt = \Carbon\Carbon::today(\App\Models\Appointment::TIMEZONE)->format('Y-m-d');
    @endphp

    <div class="max-w-2xl mx-auto space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">{{ $isAdmin ? 'Create Patient Booking' : 'Book Specialist' }}</h1>
                <p class="text-sm text-slate-500 mt-1">Select a specialist, consultation mode, date, and one of their open 2-hour slots.</p>
            </div>
            <a href="{{ route('appointments.index') }}" class="text-sm font-semibold text-slate-600 hover:text-slate-900">
                ← Back
            </a>
        </div>

        <form method="POST" action="{{ route('appointments.store') }}"
            class="bg-white rounded-3xl border border-slate-100 shadow-sm p-6 space-y-5">
            @csrf

            @if ($isAdmin)
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Patient</label>
                    <select name="patient_id" required
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-slate-900">
                        <option value="">Select a patient...</option>
                        @foreach ($patients as $patient)
                            <option value="{{ $patient->id }}" @selected(old('patient_id') == $patient->id)>
                                {{ $patient->full_name }} ({{ $patient->email }})
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-2">Step 1 — Choose Specialist</label>
                <div class="space-y-2.5">
                    @foreach ($specialists as $specialist)
                        <label class="flex items-start gap-3 p-3.5 rounded-2xl border border-slate-200 hover:border-teal-500 cursor-pointer transition has-[:checked]:border-teal-600 has-[:checked]:bg-teal-50/50">
                            <input type="radio" name="specialist_id" value="{{ $specialist->id }}"
                                @checked($currentSpecialist == $specialist->id) required
                                class="mt-1 accent-teal-700">
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="font-semibold text-slate-900">{{ $specialist->name }}</p>
                                    <span class="text-xs font-semibold text-amber-700 bg-amber-50 px-2 py-0.5 rounded-full">
                                        ★ {{ $specialist->rating }}
                                    </span>
                                </div>
                                <p class="text-xs text-slate-600 mt-0.5">
                                    {{ $specialist->specialty }} • {{ $specialist->hospital_name }}
                                    @if ($specialist->wing_location)
                                        ({{ $specialist->wing_location }})
                                    @endif
                                </p>
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-2">Step 2 — Consultation Mode</label>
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
                <label class="block text-sm font-semibold text-slate-700 mb-1">Step 3 — Appointment Date</label>
                <input type="date" name="appointment_date" min="{{ $todayMyt }}"
                    value="{{ $defaultDate }}" required
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-600">
            </div>

            @include('appointments._slot_picker', [
                'initialSlots' => $initialSlots,
                'selectedSlot' => old('appointment_time', ''),
                'ignoreAppointmentId' => null,
                'isAdmin' => $isAdmin,
                'stepLabel' => 'Step 4 — Pick an Available 2-Hour Slot',
            ])

            <div id="meet-link-group" class="{{ $currentType === 'online_consult' ? '' : 'hidden' }}">
                @if ($isAdmin)
                    <label class="block text-sm font-semibold text-slate-700 mb-1">
                        Google Meet Link <span class="font-normal text-slate-400">(optional — can be added later)</span>
                    </label>
                    <input type="url" name="meet_link" value="{{ old('meet_link') }}"
                        placeholder="https://meet.google.com/abc-defg-hij"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-600">
                @else
                    <div class="rounded-2xl border border-indigo-200 bg-indigo-50 px-4 py-3 text-xs text-indigo-800">
                        Your Google Meet video link will be assigned by the Uniqare clinic admin after booking and will appear on your visit card.
                    </div>
                @endif
            </div>

            <div class="pt-2 flex items-center justify-end gap-3">
                <a href="{{ route('appointments.index') }}"
                    class="px-4 py-2.5 rounded-xl text-sm font-semibold text-slate-600 hover:bg-slate-100 transition">
                    Cancel
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl text-sm font-semibold shadow-sm transition {{ $primaryBtn }}">
                    Confirm Appointment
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