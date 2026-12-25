@extends('layouts.app')

@section('title', 'Appointment Details')

@section('content')
    @php
        $isAdmin = auth()->user()->role === 'admin';
        $statusStyles = [
            'confirmed' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'completed' => 'bg-blue-50 text-blue-700 border-blue-200',
            'cancelled' => 'bg-rose-50 text-rose-700 border-rose-200',
        ];
    @endphp

    <div class="max-w-2xl mx-auto space-y-6">
        <div class="flex items-center justify-between">
            <a href="{{ route('appointments.index') }}" class="text-sm font-semibold text-slate-600 hover:text-slate-900">
                ← Back to {{ $isAdmin ? 'Manage Bookings' : 'My Visits' }}
            </a>
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold border {{ $statusStyles[$appointment->status] ?? 'bg-slate-100 text-slate-700 border-slate-200' }}">
                {{ ucfirst($appointment->status) }}
            </span>
        </div>

        <div class="bg-white rounded-3xl border border-slate-100 shadow-sm p-6 sm:p-8 space-y-6">
            <div class="border-b border-slate-100 pb-5">
                <p class="text-xs font-semibold uppercase tracking-wider {{ $isAdmin ? 'text-slate-500' : 'text-teal-700' }}">
                    Appointment #{{ $appointment->id }}
                </p>
                <h1 class="text-2xl font-bold text-slate-900 mt-1">{{ $appointment->specialist->name }}</h1>
                <p class="text-sm text-slate-500 mt-1">
                    {{ $appointment->specialist->specialty }} • {{ $appointment->specialist->hospital_name }}
                    @if ($appointment->specialist->wing_location)
                        ({{ $appointment->specialist->wing_location }})
                    @endif
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div class="bg-slate-50 rounded-2xl p-4">
                    <p class="text-xs font-semibold text-slate-500">Patient</p>
                    <p class="font-semibold text-slate-900 mt-1">{{ $appointment->patient->full_name }}</p>
                    <p class="text-xs text-slate-500">{{ $appointment->patient->email }}</p>
                </div>

                <div class="bg-slate-50 rounded-2xl p-4">
                    <p class="text-xs font-semibold text-slate-500">Consultation Mode</p>
                    <p class="font-semibold text-slate-900 mt-1">
                        {{ $appointment->consultation_type === 'online_consult' ? 'Online Consult (Video)' : 'Face-to-Face (In-Clinic)' }}
                    </p>
                </div>

                <div class="bg-slate-50 rounded-2xl p-4">
                    <p class="text-xs font-semibold text-slate-500">Date</p>
                    <p class="font-semibold text-slate-900 mt-1">
                        {{ \Carbon\Carbon::parse($appointment->appointment_date)->format('l, d F Y') }}
                    </p>
                </div>

                <div class="bg-slate-50 rounded-2xl p-4">
                    <p class="text-xs font-semibold text-slate-500">Time</p>
                    <p class="font-semibold text-slate-900 mt-1">
{{ \App\Models\Appointment::slotLabel($appointment->appointment_time) }}
                    </p>
                </div>
            </div>

            @if ($appointment->consultation_type === 'online_consult')
                <div class="rounded-2xl border border-indigo-200 bg-indigo-50/70 p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-semibold uppercase tracking-wide text-indigo-700">Google Meet Video Visit</p>
                        @if ($appointment->meet_link)
                            <p class="text-sm text-indigo-900 truncate mt-1">{{ $appointment->meet_link }}</p>
                        @else
                            <p class="text-sm text-indigo-800 mt-1">
                                {{ $isAdmin
                                    ? 'No invite link added yet. Click Edit Appointment to paste a Google Meet link.'
                                    : 'The clinic will attach your Google Meet link here before your consultation.' }}
                            </p>
                        @endif
                    </div>
                    @if ($appointment->meet_link)
                        <a href="{{ $appointment->meet_link }}" target="_blank" rel="noopener noreferrer"
                            class="shrink-0 inline-flex items-center justify-center px-4 py-2 rounded-xl text-xs font-semibold bg-indigo-700 text-white hover:bg-indigo-800 transition">
                            Join Google Meet ↗
                        </a>
                    @endif
                </div>
            @endif

            <div class="pt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                @if ($isAdmin)
                    <form method="POST" action="{{ route('appointments.destroy', $appointment) }}"
                        onsubmit="return confirm('Permanently delete this appointment record?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                            class="px-4 py-2.5 rounded-xl text-sm font-semibold bg-rose-50 text-rose-700 hover:bg-rose-100 transition">
                            Delete Permanently
                        </button>
                    </form>

                    <div class="flex flex-wrap gap-2">
                        @if ($appointment->status === 'confirmed')
                            <form method="POST" action="{{ route('appointments.status', $appointment) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="completed">
                                <button type="submit"
                                    class="px-4 py-2.5 rounded-xl text-sm font-semibold bg-blue-600 text-white hover:bg-blue-700 transition">
                                    Mark Completed
                                </button>
                            </form>
                        @endif
                        <a href="{{ route('appointments.edit', $appointment) }}"
                            class="px-5 py-2.5 rounded-xl text-sm font-semibold bg-slate-900 text-white hover:bg-slate-800 transition">
                            Edit Appointment
                        </a>
                    </div>
                @else
                    @if ($appointment->status === 'confirmed')
                        <form method="POST" action="{{ route('appointments.cancel', $appointment) }}"
                            onsubmit="return confirm('Cancel this appointment?');">
                            @csrf
                            @method('PATCH')
                            <button type="submit"
                                class="px-4 py-2.5 rounded-xl text-sm font-semibold bg-rose-50 text-rose-700 hover:bg-rose-100 transition">
                                Cancel Visit
                            </button>
                        </form>
                        <a href="{{ route('appointments.edit', $appointment) }}"
                            class="px-5 py-2.5 rounded-xl text-sm font-semibold bg-teal-700 text-white hover:bg-teal-800 transition">
                            Reschedule Visit
                        </a>
                    @else
                        <p class="text-xs text-slate-500">
                            This visit is {{ $appointment->status }}. Book a new slot if you need a follow-up.
                        </p>
                        <a href="{{ route('appointments.create') }}"
                            class="px-4 py-2.5 rounded-xl text-sm font-semibold bg-teal-700 text-white hover:bg-teal-800 transition">
                            + Book Follow-Up
                        </a>
                    @endif
                @endif
            </div>
        </div>
    </div>
@endsection