@extends('layouts.app')

@section('title', $record->title)

@section('content')
    @php
        $typeMeta = \App\Models\HealthRecord::typeMeta($record->record_type);
        $statusMeta = \App\Models\HealthRecord::classifyStatus($record->result_status);
        $isSelfTest = \App\Models\HealthRecord::isPatientEditable($record->record_type);
    @endphp

    <div class="max-w-3xl mx-auto space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('records.index') }}" class="text-sm font-semibold text-slate-600 hover:text-slate-900">
                ← Back to {{ $isAdmin ? 'Health Records' : 'My Records' }}
            </a>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('records.pdf', ['record' => $record->id, 'preview' => 1]) }}" target="_blank" rel="noopener noreferrer"
                    class="px-3.5 py-2 rounded-xl text-xs font-semibold border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 transition">
                    Preview PDF ↗
                </a>
                <a href="{{ route('records.pdf', $record) }}"
                    class="px-4 py-2 rounded-xl text-xs font-semibold bg-rose-600 hover:bg-rose-700 text-white shadow-sm transition">
                    ↓ Download PDF Slip
                </a>
            </div>
        </div>

        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-8 space-y-6">
            <!-- Header -->
            <div class="border-b border-slate-100 pb-5 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2 mb-2">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $typeMeta['badge_class'] }}">
                            {{ $typeMeta['label'] }}
                        </span>
                        @if ($isSelfTest)
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600">
                                Self-Logged
                            </span>
                        @else
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-teal-50 text-teal-800">
                                ✓ Clinic Verified
                            </span>
                        @endif
                    </div>
                    <h1 class="text-2xl font-bold text-slate-900">{{ $record->title }}</h1>
                    <p class="text-xs font-mono text-slate-400 mt-1">Reference: {{ $record->referenceNumber() }}</p>
                </div>

                <span class="self-start inline-flex items-center px-3.5 py-1.5 rounded-full text-xs font-bold border {{ $statusMeta['badge_class'] }}">
                    {{ $statusMeta['label'] }}
                </span>
            </div>

            <!-- Metadata Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div class="bg-slate-50 rounded-2xl p-4">
                    <p class="text-xs font-semibold text-slate-500">Patient</p>
                    <p class="font-semibold text-slate-900 mt-1">{{ $record->patient->full_name }}</p>
                    <p class="text-xs text-slate-500">{{ $record->patient->email }}</p>
                </div>

                <div class="bg-slate-50 rounded-2xl p-4">
                    <p class="text-xs font-semibold text-slate-500">Issuing Specialist</p>
                    @if ($record->specialist)
                        <p class="font-semibold text-slate-900 mt-1">{{ $record->specialist->name }}</p>
                        <p class="text-xs text-slate-500">{{ $record->specialist->specialty }} • {{ $record->specialist->hospital_name }}</p>
                    @else
                        <p class="font-semibold text-slate-700 mt-1">Self-Reported / Clinic Admin</p>
                        <p class="text-xs text-slate-500">No specialist attached</p>
                    @endif
                </div>

                <div class="bg-slate-50 rounded-2xl p-4">
                    <p class="text-xs font-semibold text-slate-500">Record Date</p>
                    <p class="font-semibold text-slate-900 mt-1">{{ $record->record_date?->format('l, d F Y') }}</p>
                </div>

                <div class="bg-slate-50 rounded-2xl p-4">
                    <p class="text-xs font-semibold text-slate-500">Logged Timestamp</p>
                    <p class="font-semibold text-slate-900 mt-1">
                        {{ $record->created_at ? $record->created_at->format('d M Y, h:i A') : '—' }}
                    </p>
                </div>
            </div>

            <!-- Clinical Summary Notes -->
            <div class="rounded-2xl border border-slate-200 bg-slate-50/60 p-5">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Summary Notes &amp; Findings</p>
                @if ($record->summary_notes)
                    <div class="text-sm text-slate-800 leading-relaxed whitespace-pre-line">{{ $record->summary_notes }}</div>
                @else
                    <p class="text-sm text-slate-400 italic">No summary notes recorded.</p>
                @endif
            </div>

            <!-- Full Summary Export Callout -->
            <div class="rounded-2xl border border-teal-200 bg-teal-50/70 p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wide text-teal-800">Need the Full Health Report?</p>
                    <p class="text-xs text-teal-900/80 mt-0.5">Export patient profile, latest vitals &amp; Malaysian BMI, upcoming visits, and all records in one A4 PDF.</p>
                </div>
                <a href="{{ $isAdmin ? route('records.patient-summary-pdf', $record->patient) : route('records.summary-pdf') }}"
                    class="shrink-0 px-4 py-2 rounded-xl text-xs font-semibold bg-teal-800 hover:bg-teal-900 text-white transition">
                    ↓ Full Summary PDF
                </a>
            </div>

            <!-- Role-Aware Actions -->
            <div class="pt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                @if ($canManage)
                    <form method="POST" action="{{ route('records.destroy', $record) }}"
                        onsubmit="return confirm('Delete this health record permanently?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                            class="px-4 py-2.5 rounded-xl text-sm font-semibold bg-rose-50 text-rose-700 hover:bg-rose-100 transition">
                            Delete Record
                        </button>
                    </form>
                    <a href="{{ route('records.edit', $record) }}"
                        class="px-5 py-2.5 rounded-xl text-sm font-semibold text-white transition {{ $isAdmin ? 'bg-slate-900 hover:bg-slate-800' : 'bg-teal-700 hover:bg-teal-800' }}">
                        Edit Record
                    </a>
                @else
                    <p class="text-xs text-slate-500">
                        This is a clinic-verified record and cannot be modified by patients. Contact Uniqare Admin for corrections.
                    </p>
                @endif
            </div>
        </div>
    </div>
@endsection