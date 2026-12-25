@extends('layouts.app')

@section('title', 'Edit Vital Reading')

@section('content')
    @php
        $primaryBtn = $isAdmin
            ? 'bg-slate-900 hover:bg-slate-800 text-white'
            : 'bg-teal-700 hover:bg-teal-800 text-white';
        $backUrl = $isAdmin ? route('vitals.patient', $vital->user_id) : route('vitals.index');
    @endphp

    <div class="max-w-2xl mx-auto space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Edit Vital Reading #{{ $vital->id }}</h1>
                <p class="text-sm text-slate-500 mt-1">BMI recalculates automatically from height and weight on save.</p>
            </div>
            <a href="{{ $backUrl }}" class="text-sm font-semibold text-slate-600 hover:text-slate-900">
                ← Cancel
            </a>
        </div>

        <form method="POST" action="{{ route('vitals.update', $vital) }}"
            class="bg-white rounded-3xl border border-slate-100 shadow-sm p-6 space-y-5">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Systolic BP (mmHg)</label>
                    <input type="number" name="systolic_bp" min="60" max="260"
                        value="{{ old('systolic_bp', $vital->systolic_bp) }}"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-600">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Diastolic BP (mmHg)</label>
                    <input type="number" name="diastolic_bp" min="40" max="160"
                        value="{{ old('diastolic_bp', $vital->diastolic_bp) }}"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-600">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Height (cm)</label>
                    <input type="number" id="form-height" name="height_cm" step="0.1" min="50" max="250"
                        value="{{ old('height_cm', $vital->height_cm) }}"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-600">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Weight (kg)</label>
                    <input type="number" id="form-weight" name="weight_kg" step="0.1" min="15" max="350"
                        value="{{ old('weight_kg', $vital->weight_kg) }}"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-600">
                </div>
                <div class="bg-slate-50 rounded-xl border border-slate-200 px-3.5 py-2.5 text-center">
                    <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">Auto BMI Preview</p>
                    <p id="form-bmi-preview" class="text-lg font-bold text-slate-900">—</p>
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Symptoms / Notes</label>
                <input type="text" name="symptoms_feeling" maxlength="255"
                    value="{{ old('symptoms_feeling', $vital->symptoms_feeling) }}"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-600">
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Recorded Date &amp; Time</label>
                <input type="datetime-local" name="recorded_at" required
                    value="{{ old('recorded_at', $vital->recorded_at->format('Y-m-d\TH:i')) }}"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-600">
            </div>

            <div class="pt-2 flex items-center justify-end gap-3">
                <a href="{{ $backUrl }}"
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

@push('scripts')
<script>
    (function () {
        const h = document.getElementById('form-height');
        const w = document.getElementById('form-weight');
        const out = document.getElementById('form-bmi-preview');

        function preview() {
            const hv = parseFloat(h.value);
            const wv = parseFloat(w.value);
            if (!isNaN(hv) && hv >= 50 && !isNaN(wv) && wv >= 15) {
                const bmi = Math.round((wv / ((hv / 100) ** 2)) * 10) / 10;
                out.textContent = bmi.toFixed(1) + ' kg/m²';
            } else {
                out.textContent = '—';
            }
        }

        h.addEventListener('input', preview);
        w.addEventListener('input', preview);
        preview();
    })();
</script>
@endpush