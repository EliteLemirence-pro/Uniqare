@extends('layouts.app')

@section('title', 'Caregiver & Child Monitoring')

@section('content')
    @php
        $logTypeMeta = [
            'feeding'     => ['label' => 'Feed',   'unit' => 'ml',  'placeholder' => 'e.g. 90',   'detail_key' => 'method', 'detail_label' => 'Feeding type',  'options' => ['breast_left' => 'Breast (Left)', 'breast_right' => 'Breast (Right)', 'formula' => 'Formula', 'expressed' => 'Expressed Milk', 'solid' => 'Solid']],
            'diaper'      => ['label' => 'Diaper', 'unit' => '',    'placeholder' => 'Optional',  'detail_key' => 'status', 'detail_label' => 'Diaper status', 'options' => ['wet' => 'Wet', 'dirty' => 'Dirty', 'both' => 'Wet + Dirty', 'dry' => 'Dry']],
            'sleep'       => ['label' => 'Sleep',  'unit' => 'min', 'placeholder' => 'e.g. 45',   'detail_key' => 'kind',   'detail_label' => 'Sleep type',    'options' => ['nap' => 'Nap', 'night' => 'Night Sleep']],
            'medication'  => ['label' => 'Med',    'unit' => 'mg',  'placeholder' => 'e.g. 120',  'detail_key' => 'name',   'detail_label' => 'Medicine name', 'options' => []],
            'temperature' => ['label' => 'Temp',   'unit' => 'c',   'placeholder' => 'e.g. 36.8', 'detail_key' => 'site',   'detail_label' => 'Site',          'options' => ['axillary' => 'Armpit', 'ear' => 'Ear', 'forehead' => 'Forehead', 'oral' => 'Oral']],
            'weight'      => ['label' => 'Weight', 'unit' => 'g',   'placeholder' => 'e.g. 3250', 'detail_key' => 'note',   'detail_label' => 'Context',       'options' => ['clinic' => 'Clinic Scale', 'home' => 'Home Scale']],
        ];

        $unitLabels = [
            'ml'  => 'ml',
            'min' => 'min',
            'mg'  => 'mg',
            'c'   => '°C',
            'g'   => 'g',
            'kg'  => 'kg',
        ];

        $oldChildren = old('children');
        $hasAddErrors = $errors->hasAny(['date_of_birth', 'gestational_age_weeks', 'relationship', 'children'])
            || collect($errors->keys())->contains(fn ($k) => str_starts_with($k, 'children.'));
        $shouldOpenAddForm = $hasAddErrors || $dependents->isEmpty();
        $initialChildCount = is_array($oldChildren) ? max(1, min(4, count($oldChildren))) : 1;
        $initialIsMultiple = (bool) old('is_multiple_birth', $initialChildCount > 1);
        $maxDob = now()->toDateString();
        $slotColors = ['#0d9488', '#2563eb', '#d97706', '#7c3aed'];
    @endphp

    <div class="space-y-6">
        {{-- Page Header --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-extrabold tracking-tight text-slate-900">
                    Caregiver &amp; Child Monitoring
                </h1>
                <p class="mt-0.5 text-xs text-slate-500">
                    Track newborns, twins, and children under your own account—no separate login needed.
                </p>
            </div>
            <button type="button"
                    id="cg-open-add-btn"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-teal-700 hover:bg-teal-800 px-4 py-2 text-xs font-semibold text-white shadow-sm transition focus:outline-none focus:ring-2 focus:ring-teal-500/40">
                + Add Child / Twins
            </button>
        </div>

        {{-- Active Switcher Banner --}}
       {{-- Active Switcher Banner (always rendered so cards never jump vertically) --}}
        @php
            $activeColor = $activeDependent
                ? (preg_match('/^#[0-9a-fA-F]{3,8}$/', (string) $activeDependent->badge_color) ? $activeDependent->badge_color : '#0d9488')
                : '#94a3b8';
        @endphp
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-3 shadow-sm min-h-[54px]">
            <div class="flex flex-wrap items-center gap-2 text-sm">
                <span class="h-3 w-3 shrink-0 rounded-full" style="background-color: {{ $activeColor }};" aria-hidden="true"></span>
                <span class="text-slate-600">Active switcher profile:</span>
                @if ($activeDependent)
                    <strong class="text-slate-900">
                        {{ $activeDependent->twin_tag ? "[{$activeDependent->twin_tag}] " : '' }}{{ $activeDependent->display_name }}
                    </strong>
                    <span class="text-xs text-slate-500">· Every care log saves directly to the card you click.</span>
                @else
                    <strong class="text-slate-900">Myself ({{ auth()->user()->full_name }})</strong>
                    <span class="text-xs text-slate-500">· Select a child or click any card below to log directly.</span>
                @endif
            </div>
            @if ($activeDependent)
                <form method="POST" action="{{ route('caregiver.switch') }}" data-no-loading>
                    @csrf
                    <input type="hidden" name="dependent_id" value="self">
                    <button type="submit"
                            class="rounded-xl border border-slate-300 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100 transition">
                        Switch back to myself
                    </button>
                </form>
            @endif
        </div>

        {{-- Add Newborn / Twins Form --}}
        <section id="cg-add-section"
                 class="{{ $shouldOpenAddForm ? '' : 'hidden' }} rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Add Child, Newborn, or Multiples</h2>
                    <p class="mt-0.5 text-xs text-slate-500">
                        Full legal name and ID are optional—you can start with <strong>Baby A / Baby B</strong> right after birth and update later.
                    </p>
                </div>
                @if ($dependents->isNotEmpty())
                    <button type="button"
                            id="cg-close-add-btn"
                            class="rounded-xl border border-slate-300 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100 transition">
                        Hide form
                    </button>
                @endif
            </div>

            <form method="POST" action="{{ route('caregiver.dependents.store') }}" class="mt-5 space-y-5" id="cg-add-form">
                @csrf
                <input type="hidden" name="is_multiple_birth" value="0">

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label for="cg-dob" class="block text-xs font-semibold text-slate-700">
                            Date of Birth <span class="text-rose-600">*</span>
                        </label>
                        <input id="cg-dob" type="date" name="date_of_birth" max="{{ $maxDob }}"
                               value="{{ old('date_of_birth', $maxDob) }}" required
                               class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/30">
                    </div>

                    <div>
                        <label for="cg-gest-weeks" class="block text-xs font-semibold text-slate-700">
                            Gestational Age (weeks)
                        </label>
                        <input id="cg-gest-weeks" type="number" name="gestational_age_weeks" min="22" max="43"
                               value="{{ old('gestational_age_weeks') }}" placeholder="e.g. 34 for preterm"
                               class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/30">
                        <p class="mt-1 text-[11px] text-slate-500">Used to show corrected age if &lt; 37 weeks.</p>
                    </div>

                    <div>
                        <label for="cg-rel" class="block text-xs font-semibold text-slate-700">
                            Your Relationship <span class="text-rose-600">*</span>
                        </label>
                        <select id="cg-rel" name="relationship" required
                                class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/30">
                            @foreach (['parent' => 'Parent', 'mother' => 'Mother', 'father' => 'Father', 'guardian' => 'Guardian', 'caregiver' => 'Caregiver'] as $val => $lbl)
                                <option value="{{ $val }}" @selected(old('relationship', 'parent') === $val)>{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex flex-col justify-center rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5">
                        <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-slate-800">
                            <input id="cg-multiple-toggle" type="checkbox" name="is_multiple_birth" value="1"
                                   @checked($initialIsMultiple)
                                   class="h-4 w-4 rounded border-slate-300 text-teal-700 focus:ring-teal-600">
                            <span>Twins / Multiple birth</span>
                        </label>
                        <div id="cg-multiple-count-wrap" class="{{ $initialIsMultiple ? '' : 'hidden' }} mt-2 flex items-center gap-2">
                            <label for="cg-child-count" class="text-[11px] text-slate-500">Babies:</label>
                            <select id="cg-child-count"
                                    class="rounded-lg border border-slate-300 bg-white px-2 py-0.5 text-xs font-semibold text-slate-800">
                                @foreach ([2 => '2 (Twins)', 3 => '3 (Triplets)', 4 => '4 (Quadruplets)'] as $n => $lbl)
                                    <option value="{{ $n }}" @selected(max(2, $initialChildCount) === $n)>{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div id="cg-children-grid" class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                    @for ($i = 0; $i < 4; $i++)
                        @php
                            $letter = chr(65 + $i);
                            $isActiveSlot = $i < ($initialIsMultiple ? max(2, $initialChildCount) : 1);
                            $slotColor = $slotColors[$i];
                        @endphp
                        <fieldset data-child-slot="{{ $i }}"
                                  {{ $isActiveSlot ? '' : 'disabled' }}
                                  class="{{ $isActiveSlot ? '' : 'hidden' }} rounded-2xl border border-slate-200 bg-slate-50 p-4"
                                  style="border-top: 4px solid {{ $slotColor }};">
                            <legend class="sr-only">Child {{ $letter }} details</legend>
                            <div class="mb-3 flex items-center gap-2">
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-bold text-white"
                                      style="background-color: {{ $slotColor }};">
                                    <span data-slot-badge>{{ $initialIsMultiple ? "Twin {$letter}" : 'Child Profile' }}</span>
                                </span>
                                <span class="text-[11px] text-slate-500">
                                    {{ $i === 0 ? 'Required' : 'Shares birth date & group ID' }}
                                </span>
                            </div>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-700">
                                        Temporary Label <span class="text-slate-400">(if unnamed)</span>
                                    </label>
                                    <input type="text" name="children[{{ $i }}][temporary_label]" maxlength="64"
                                           value="{{ old("children.{$i}.temporary_label", "Baby {$letter}") }}"
                                           placeholder="Baby {{ $letter }}"
                                           class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-900 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/30">
                                </div>

                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-700">
                                        Full Legal Name <span class="text-slate-400">(optional)</span>
                                    </label>
                                    <input type="text" name="children[{{ $i }}][full_name]" maxlength="255"
                                           value="{{ old("children.{$i}.full_name") }}"
                                           placeholder="Can be added later"
                                           class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-900 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/30">
                                </div>

                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-700">
                                        Nickname <span class="text-slate-400">(optional)</span>
                                    </label>
                                    <input type="text" name="children[{{ $i }}][nickname]" maxlength="64"
                                           value="{{ old("children.{$i}.nickname") }}"
                                           placeholder="Shown on quick cards"
                                           class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-900 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/30">
                                </div>

                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-700">
                                        Sex <span class="text-rose-600">*</span>
                                    </label>
                                    <select name="children[{{ $i }}][sex]" required
                                            class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-900 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/30">
                                        @foreach (['unknown' => 'Not specified yet', 'female' => 'Female', 'male' => 'Male'] as $val => $lbl)
                                            <option value="{{ $val }}" @selected(old("children.{$i}.sex", 'unknown') === $val)>{{ $lbl }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-700">
                                        Birth Time <span class="text-slate-400">(helpful for twins)</span>
                                    </label>
                                    <input type="time" name="children[{{ $i }}][birth_time]"
                                           value="{{ old("children.{$i}.birth_time") }}"
                                           class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-900 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/30">
                                </div>

                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-700">
                                        Birth Weight (grams)
                                    </label>
                                    <input type="number" name="children[{{ $i }}][birth_weight_grams]" min="300" max="7000"
                                           value="{{ old("children.{$i}.birth_weight_grams") }}"
                                           placeholder="e.g. 2850"
                                           class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-900 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/30">
                                </div>

                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-700">
                                        MyKid / Birth Cert No. <span class="text-slate-400">(optional)</span>
                                    </label>
                                    <input type="text" name="children[{{ $i }}][national_id]" maxlength="64"
                                           value="{{ old("children.{$i}.national_id") }}"
                                           placeholder="Add after registration"
                                           class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-900 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/30">
                                </div>

                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-700">
                                        Allergies / Special Alerts
                                    </label>
                                    <input type="text" name="children[{{ $i }}][allergies]" maxlength="1000"
                                           value="{{ old("children.{$i}.allergies") }}"
                                           placeholder="e.g. None known, cow's milk"
                                           class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-900 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/30">
                                </div>
                            </div>
                        </fieldset>
                    @endfor
                </div>

                <div class="flex flex-wrap items-center justify-end gap-3 pt-1">
                    <span class="text-[11px] text-slate-500">
                        Twins are automatically color-coded and labeled (Twin A, Twin B) to prevent mix-ups.
                    </span>
                    <button type="submit"
                            class="inline-flex items-center rounded-xl bg-teal-700 hover:bg-teal-800 px-5 py-2 text-xs font-semibold text-white shadow-sm transition focus:outline-none focus:ring-2 focus:ring-teal-500/40">
                        Save Profile(s)
                    </button>
                </div>
            </form>
        </section>

        {{-- Side-by-Side Child & Twin Cards --}}
        @if ($dependents->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center shadow-sm">
                <h2 class="text-sm font-bold text-slate-900">No children added yet</h2>
                <p class="mt-1 text-xs text-slate-500">
                    Use the form above to add a newborn, twins, or older child under your account.
                </p>
            </div>
        @else
            <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
                @foreach ($dependents as $dep)
                    @php
                        $depColor = preg_match('/^#[0-9a-fA-F]{3,8}$/', (string) $dep->badge_color)
                            ? $dep->badge_color
                            : '#0d9488';
                        $isSelected = $activeDependent && $activeDependent->id === $dep->id;
                        $birthKg = $dep->birth_weight_grams
                            ? rtrim(rtrim(number_format($dep->birth_weight_grams / 1000, 2, '.', ''), '0'), '.') . ' kg'
                            : null;
                    @endphp
                    <article class="flex flex-col overflow-hidden rounded-2xl border bg-white shadow-sm {{ $isSelected ? 'border-teal-500 ring-2 ring-teal-500/30' : 'border-slate-200' }}"
                             style="border-top: 5px solid {{ $depColor }};"
                             data-dep-card="{{ $dep->id }}">
                        {{-- Card Header --}}
                        <div class="flex flex-wrap items-start justify-between gap-3 p-5 pb-3">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    @if ($dep->twin_tag)
                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wide text-white"
                                              style="background-color: {{ $depColor }};">
                                            {{ $dep->twin_tag }}
                                        </span>
                                    @else
                                        <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background-color: {{ $depColor }};" aria-hidden="true"></span>
                                    @endif

                                    <h3 class="truncate text-lg font-bold text-slate-900">
                                        {{ $dep->display_name }}
                                    </h3>

                                    @if ($dep->sex && $dep->sex !== 'unknown')
                                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold uppercase text-slate-600">
                                            {{ $dep->sex }}
                                        </span>
                                    @endif
                                </div>

                                <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-600">
                                    <span><strong class="text-slate-900">{{ $dep->age_label }}</strong></span>
                                    @if ($dep->corrected_age_label)
                                        <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-800">
                                            {{ $dep->corrected_age_label }}
                                        </span>
                                    @endif
                                    <span class="text-slate-500">
                                        Born {{ $dep->date_of_birth->format('d M Y') }}{{ $dep->birth_time ? ' · ' . substr((string) $dep->birth_time, 0, 5) : '' }}
                                    </span>
                                    @if ($birthKg)
                                        <span class="text-slate-500">Birth wt: {{ $birthKg }}</span>
                                    @endif
                                </div>

                                @if ($dep->allergies)
                                    <div class="mt-2 inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 text-[11px] font-semibold text-rose-700">
                                        <span>Allergy / Alert: {{ $dep->allergies }}</span>
                                    </div>
                                @endif
                            </div>

                            <form method="POST" action="{{ route('caregiver.switch') }}" data-no-loading>
                                @csrf
                                <input type="hidden" name="dependent_id" value="{{ $dep->id }}">
                                <button type="submit"
                                        class="whitespace-nowrap rounded-xl border px-3 py-1.5 text-[11px] font-semibold transition {{ $isSelected ? 'border-teal-700 bg-teal-700 text-white' : 'border-slate-300 bg-slate-50 text-slate-700 hover:bg-slate-100' }}">
                                    {{ $isSelected ? 'Active' : 'Set Active' }}
                                </button>
                            </form>
                        </div>

                        {{-- Quick-Log Pills --}}
                        <div class="px-5 pb-4">
                            <div class="text-[10.5px] font-bold uppercase tracking-wider text-slate-500">
                                Quick Log for {{ $dep->twin_tag ? "{$dep->twin_tag} · " : '' }}{{ $dep->display_name }}
                            </div>
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                @foreach ($logTypeMeta as $typeKey => $meta)
                                    <button type="button"
                                            data-log-open="{{ $dep->id }}"
                                            data-log-type="{{ $typeKey }}"
                                            class="rounded-full border border-slate-300 bg-slate-50 px-3 py-1 text-xs font-semibold text-slate-700 transition hover:bg-slate-100">
                                        + {{ $meta['label'] }}
                                    </button>
                                @endforeach
                            </div>

                            {{-- Inline Log Form (bound directly to route {dependent}, never session) --}}
                            <form method="POST"
                                  action="{{ route('caregiver.logs.store', $dep) }}"
                                  data-log-form="{{ $dep->id }}"
                                  class="mt-3 hidden rounded-xl border border-slate-200 bg-slate-50 p-3.5">
                                @csrf
                                <input type="hidden" name="type" value="feeding" data-field="type">

                                <div class="mb-2.5 flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2 text-xs font-bold text-slate-900">
                                        <span class="h-2.5 w-2.5 rounded-full" style="background-color: {{ $depColor }};" aria-hidden="true"></span>
                                        <span>
                                            Saving <span data-field="type-label">Feed</span> log for
                                            {{ $dep->twin_tag ? "[{$dep->twin_tag}] " : '' }}{{ $dep->display_name }}
                                        </span>
                                    </div>
                                    <button type="button"
                                            data-log-close="{{ $dep->id }}"
                                            class="text-[11px] font-semibold text-slate-500 hover:text-slate-700">
                                        Cancel
                                    </button>
                                </div>

                                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-3">
                                    <div>
                                        <label class="block text-[11px] font-semibold text-slate-600">Amount / Value</label>
                                        <input type="number" step="0.01" min="0" max="20000" name="value_numeric"
                                               data-field="value" placeholder="e.g. 90"
                                               class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-900 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/30">
                                    </div>

                                    <div>
                                        <label class="block text-[11px] font-semibold text-slate-600">Unit</label>
                                        <select name="unit" data-field="unit"
                                                class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-900 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/30">
                                            <option value="">None</option>
                                            @foreach ($unitLabels as $uKey => $uLabel)
                                                <option value="{{ $uKey }}">{{ $uLabel }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div>
                                        <label class="block text-[11px] font-semibold text-slate-600">
                                            When <span class="font-normal text-slate-400">(blank = now)</span>
                                        </label>
                                        <input type="datetime-local" name="recorded_at"
                                               class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-900 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/30">
                                    </div>
                                </div>

                                <div class="mt-2.5 grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                    <div data-wrap="detail-select">
                                        <label class="block text-[11px] font-semibold text-slate-600" data-field="detail-label">Detail</label>
                                        <select data-field="detail-select"
                                                class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-900 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/30"></select>
                                    </div>

                                    <div data-wrap="detail-text" class="hidden">
                                        <label class="block text-[11px] font-semibold text-slate-600">Medicine Name</label>
                                        <input type="text" data-field="detail-text" placeholder="e.g. Paracetamol syrup"
                                               class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-900 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/30">
                                    </div>

                                    <div>
                                        <label class="block text-[11px] font-semibold text-slate-600">Notes</label>
                                        <input type="text" name="notes" maxlength="500" placeholder="Optional note"
                                               class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-900 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-500/30">
                                    </div>
                                </div>

                                <div class="mt-3 flex justify-end">
                                    <button type="submit"
                                            class="inline-flex items-center rounded-xl px-4 py-1.5 text-xs font-semibold text-white shadow-sm transition hover:brightness-95"
                                            style="background-color: {{ $depColor }};">
                                        Save for {{ $dep->twin_tag ?: $dep->display_name }}
                                    </button>
                                </div>
                            </form>
                        </div>

                        {{-- Recent Activity Timeline --}}
                        <div class="mt-auto border-t border-slate-100 bg-slate-50 px-5 py-3.5">
                            <div class="text-[10.5px] font-bold uppercase tracking-wider text-slate-500">
                                Recent Logs
                            </div>
                            @if ($dep->careLogs->isEmpty())
                                <p class="mt-1.5 text-xs text-slate-500">No entries recorded yet.</p>
                            @else
                                <ul class="mt-2 divide-y divide-slate-200">
                                    @foreach ($dep->careLogs as $log)
                                        @php
                                            $tMeta = $logTypeMeta[$log->type] ?? ['label' => ucfirst($log->type)];
                                            $numStr = $log->value_numeric !== null
                                                ? rtrim(rtrim(number_format((float) $log->value_numeric, 2, '.', ''), '0'), '.')
                                                : null;
                                            $uStr = $log->unit ? ($unitLabels[$log->unit] ?? $log->unit) : '';
                                            $payloadSummary = is_array($log->payload)
                                                ? collect($log->payload)
                                                    ->filter(fn ($v) => is_scalar($v) && trim((string) $v) !== '')
                                                    ->map(fn ($v) => ucfirst(str_replace('_', ' ', (string) $v)))
                                                    ->implode(' · ')
                                                : '';
                                        @endphp
                                        <li class="flex items-start justify-between gap-3 py-1.5 text-xs">
                                            <div class="min-w-0">
                                                <span class="font-semibold text-slate-800">{{ $tMeta['label'] }}</span>
                                                @if ($numStr !== null)
                                                    <span class="text-slate-700">· {{ $numStr }}{{ $uStr ? " {$uStr}" : '' }}</span>
                                                @endif
                                                @if ($payloadSummary)
                                                    <span class="text-slate-500">· {{ $payloadSummary }}</span>
                                                @endif
                                                @if ($log->notes)
                                                    <div class="truncate text-[11px] text-slate-500">{{ $log->notes }}</div>
                                                @endif
                                            </div>
                                            <time class="shrink-0 text-[11px] text-slate-500"
                                                  datetime="{{ $log->recorded_at->toIso8601String() }}"
                                                  title="{{ $log->recorded_at->format('d M Y, H:i') }}">
                                                {{ $log->recorded_at->diffForHumans() }}
                                            </time>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
@endsection

@push('scripts')
<script>
(function () {
    const LOG_META = @json($logTypeMeta);

    const addSection = document.getElementById('cg-add-section');
    const openAddBtn = document.getElementById('cg-open-add-btn');
    const closeAddBtn = document.getElementById('cg-close-add-btn');
    const multipleToggle = document.getElementById('cg-multiple-toggle');
    const countWrap = document.getElementById('cg-multiple-count-wrap');
    const countSelect = document.getElementById('cg-child-count');
    const slots = Array.from(document.querySelectorAll('[data-child-slot]'));

    if (openAddBtn && addSection) {
        openAddBtn.addEventListener('click', () => {
            addSection.classList.remove('hidden');
            addSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    }
    if (closeAddBtn && addSection) {
        closeAddBtn.addEventListener('click', () => addSection.classList.add('hidden'));
    }

    function syncChildSlots() {
        const isMulti = Boolean(multipleToggle && multipleToggle.checked);
        const activeCount = isMulti ? Math.max(2, Math.min(4, Number(countSelect ? countSelect.value : 2) || 2)) : 1;
        if (countWrap) countWrap.classList.toggle('hidden', !isMulti);

        slots.forEach((slot) => {
            const idx = Number(slot.getAttribute('data-child-slot'));
            const show = idx < activeCount;
            slot.classList.toggle('hidden', !show);
            slot.disabled = !show;
            const badge = slot.querySelector('[data-slot-badge]');
            if (badge) {
                const letter = String.fromCharCode(65 + idx);
                if (!isMulti) badge.textContent = 'Child Profile';
                else if (activeCount === 2) badge.textContent = 'Twin ' + letter;
                else if (activeCount === 3) badge.textContent = 'Triplet ' + letter;
                else badge.textContent = 'Baby ' + letter;
            }
        });
    }

    if (multipleToggle) multipleToggle.addEventListener('change', syncChildSlots);
    if (countSelect) countSelect.addEventListener('change', syncChildSlots);
    syncChildSlots();

    function setActivePill(depId, activeType) {
        document.querySelectorAll('[data-log-open="' + depId + '"]').forEach((btn) => {
            const active = btn.getAttribute('data-log-type') === activeType;
            btn.classList.toggle('bg-teal-700', active);
            btn.classList.toggle('border-teal-700', active);
            btn.classList.toggle('text-white', active);
            btn.classList.toggle('bg-slate-50', !active);
            btn.classList.toggle('border-slate-300', !active);
            btn.classList.toggle('text-slate-700', !active);
            btn.classList.toggle('hover:bg-slate-100', !active);
        });
    }

    function openLogForm(depId, typeKey) {
        const meta = LOG_META[typeKey];
        const form = document.querySelector('[data-log-form="' + depId + '"]');
        if (!meta || !form) return;

        form.classList.remove('hidden');
        form.querySelector('[data-field="type"]').value = typeKey;
        form.querySelector('[data-field="type-label"]').textContent = meta.label;

        const valInput = form.querySelector('[data-field="value"]');
        const unitSelect = form.querySelector('[data-field="unit"]');
        const detailSelWrap = form.querySelector('[data-wrap="detail-select"]');
        const detailSel = form.querySelector('[data-field="detail-select"]');
        const detailSelLabel = form.querySelector('[data-field="detail-label"]');
        const detailTxtWrap = form.querySelector('[data-wrap="detail-text"]');
        const detailTxt = form.querySelector('[data-field="detail-text"]');

        if (valInput) {
            valInput.placeholder = meta.placeholder || '';
            valInput.value = '';
        }
        if (unitSelect) {
            unitSelect.value = meta.unit || '';
        }

        const optionEntries = Object.entries(meta.options || {});
        if (optionEntries.length > 0) {
            detailSelWrap.classList.remove('hidden');
            detailSelLabel.textContent = meta.detail_label || 'Detail';
            detailSel.name = 'payload[' + meta.detail_key + ']';
            detailSel.disabled = false;
            detailSel.innerHTML = optionEntries.map(([val, lbl]) => {
                const opt = document.createElement('option');
                opt.value = val;
                opt.textContent = lbl;
                return opt.outerHTML;
            }).join('');

            detailTxtWrap.classList.add('hidden');
            detailTxt.removeAttribute('name');
            detailTxt.disabled = true;
            detailTxt.value = '';
        } else {
            detailSelWrap.classList.add('hidden');
            detailSel.removeAttribute('name');
            detailSel.disabled = true;
            detailSel.innerHTML = '';

            detailTxtWrap.classList.remove('hidden');
            detailTxt.name = 'payload[' + meta.detail_key + ']';
            detailTxt.disabled = false;
            detailTxt.value = '';
        }

        setActivePill(depId, typeKey);
    }

    document.querySelectorAll('[data-log-open]').forEach((btn) => {
        btn.addEventListener('click', () => {
            openLogForm(btn.getAttribute('data-log-open'), btn.getAttribute('data-log-type'));
        });
    });

    document.querySelectorAll('[data-log-close]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const depId = btn.getAttribute('data-log-close');
            const form = document.querySelector('[data-log-form="' + depId + '"]');
            if (form) form.classList.add('hidden');
            setActivePill(depId, null);
        });
    });
})();
</script>
@endpush