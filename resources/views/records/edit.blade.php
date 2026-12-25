@extends('layouts.app')

@section('title', 'Edit Record #' . $record->id)

@section('content')
    @php
        $primaryBtn = $isAdmin
            ? 'bg-slate-900 hover:bg-slate-800 text-white'
            : 'bg-teal-700 hover:bg-teal-800 text-white';
        $statusSuggestions = $isAdmin
            ? ['Normal', 'Negative', 'Positive', 'Borderline', 'Abnormal', 'Elevated', 'Follow-Up Required', 'Pending']
            : ['Negative', 'Positive', 'Invalid / Retest', 'Pending'];
    @endphp

    <div class="max-w-2xl mx-auto space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Edit Record #{{ $record->id }}</h1>
                <p class="text-sm text-slate-500 mt-1">Updates appear immediately inside the patient’s wallet and PDF exports.</p>
            </div>
            <a href="{{ route('records.show', $record) }}" class="text-sm font-semibold text-slate-600 hover:text-slate-900">
                ← Cancel
            </a>
        </div>

        <form method="POST" action="{{ route('records.update', $record) }}"
            class="bg-white rounded-3xl border border-slate-100 shadow-sm p-6 space-y-5">
            @csrf
            @method('PUT')

            @if ($isAdmin)
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Patient</label>
                        <select name="user_id" required
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-slate-900">
                            @foreach ($patients as $patient)
                                <option value="{{ $patient->id }}" @selected(old('user_id', $record->user_id) == $patient->id)>
                                    {{ $patient->full_name }} ({{ $patient->email }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Reviewing Specialist</label>
                        <select name="specialist_id"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-slate-900">
                            <option value="">None / Self-Test</option>
                            @foreach ($specialists as $sp)
                                <option value="{{ $sp->id }}" @selected(old('specialist_id', $record->specialist_id) == $sp->id)>
                                    {{ $sp->name }} — {{ $sp->specialty }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Record Type</label>
                    <select name="record_type" required
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-600">
                        @foreach ($allowedForRole as $type)
                            <option value="{{ $type }}" @selected(old('record_type', $record->record_type) === $type)>
                                {{ \App\Models\HealthRecord::typeMeta($type)['label'] }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Record Date</label>
                    <input type="date" name="record_date"
                        value="{{ old('record_date', $record->record_date?->format('Y-m-d')) }}" required
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-600">
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Title</label>
                <input type="text" name="title" maxlength="150"
                    value="{{ old('title', $record->title) }}" required
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-600">
            </div>

            <div class="space-y-2">
                <label class="block text-sm font-semibold text-slate-700">Result Status</label>
                <input type="text" id="result-status-input" name="result_status" maxlength="50"
                    value="{{ old('result_status', $record->result_status) }}"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-600">
                <div class="flex flex-wrap gap-1.5">
                    @foreach ($statusSuggestions as $chip)
                        <button type="button" onclick="document.getElementById('result-status-input').value='{{ $chip }}'"
                            class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700 hover:bg-teal-50 hover:text-teal-800 transition">
                            {{ $chip }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Summary Notes</label>
                <textarea name="summary_notes" rows="5" maxlength="5000"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-600">{{ old('summary_notes', $record->summary_notes) }}</textarea>
            </div>

            <div class="pt-2 flex items-center justify-end gap-3">
                <a href="{{ route('records.show', $record) }}"
                    class="px-4 py-2.5 rounded-xl text-sm font-semibold text-slate-600 hover:bg-slate-100 transition">
                    Cancel
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl text-sm font-semibold shadow-sm transition {{ $primaryBtn }}">
                    Save Changes
                </button>
            </div>
        </form>
    </div>
@endsection