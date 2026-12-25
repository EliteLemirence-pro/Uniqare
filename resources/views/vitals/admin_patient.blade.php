@extends('layouts.app')

@section('title', 'Monitor — ' . $patient->full_name)

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <a href="{{ route('vitals.index') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-900">
                ← Back to Patient Monitoring
            </a>
            <h1 class="text-2xl font-bold text-slate-900 mt-1">{{ $patient->full_name }}</h1>
            <p class="text-sm text-slate-500 mt-0.5">
                {{ $patient->email }}
                • Blood Type: {{ $patient->blood_type ?? 'Not set' }}
                • Allergies: {{ $patient->allergies ?? 'None recorded' }}
            </p>
        </div>
        <a href="{{ route('vitals.create', ['user_id' => $patient->id]) }}"
            class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl text-sm font-semibold bg-slate-900 hover:bg-slate-800 text-white transition">
            + Log Reading for Patient
        </a>
    </div>

    @include('vitals._charts_and_history')
@endsection