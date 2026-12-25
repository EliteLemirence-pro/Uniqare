@extends('layouts.app')

@section('title', $isPatient ? 'Profile & Medical ID' : 'Account Settings')

@section('content')
    @php
        $initials = strtoupper(collect(explode(' ', trim($user->full_name)))->filter()->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode('')) ?: 'U';
        $allergiesRaw = trim((string) ($user->allergies ?? ''));
        $hasAllergies = $allergiesRaw !== '' && ! in_array(strtolower($allergiesRaw), ['none', 'nil', 'n/a', 'no', 'none recorded', 'no known allergies'], true);
        $accentBtn = $isPatient ? 'bg-teal-700 hover:bg-teal-800' : 'bg-slate-900 hover:bg-slate-800';
        $accentRing = $isPatient ? 'focus:ring-teal-600' : 'focus:ring-slate-900';

        $profilePointsCol = config('gamification.points_column', 'wellness_points');
        $profilePoints = (int) ($user->{$profilePointsCol} ?? 0);
        $profileLayers = [];
        if ($isPatient) {
            try {
                $profileLayers = \App\Models\UserAvatarLoadout::ensureForUser($user)->toLayers();
            } catch (\Throwable) {
                $profileLayers = [];
            }
        }
    @endphp

    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider {{ $isPatient ? 'text-teal-700' : 'text-slate-500' }}">
                {{ $isPatient ? 'Connected Medical Profile' : 'Administrator Account' }}
            </p>
            <h1 class="text-2xl font-bold text-slate-900 mt-0.5">
                {{ $isPatient ? 'Profile & Medical ID' : 'Account Settings' }}
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                {{ $isPatient
                    ? 'Changes here automatically update your Dashboard Medical ID card and E-Pharmacy allergy alerts.'
                    : 'Manage your administrator display name, login email, and account password.' }}
            </p>
        </div>
        <a href="{{ route('dashboard') }}" class="text-sm font-semibold text-slate-600 hover:text-slate-900 self-start sm:self-center">
            ← Back to Dashboard
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left Sidebar: Account Summary + Live Allergy Preview -->
        <div class="space-y-5">
            <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 text-center space-y-4">
                @if ($isPatient && !empty($profileLayers))
                    <div class="w-24 h-24 mx-auto rounded-2xl bg-gradient-to-b from-slate-800 to-teal-950 border border-slate-700 flex items-center justify-center shadow-sm overflow-hidden">
                        <x-avatar-character :layers="$profileLayers" mode="portrait" class="w-20 h-20" />
                    </div>
                @else
                    <div class="w-16 h-16 mx-auto rounded-2xl {{ $isPatient ? 'bg-teal-700' : 'bg-slate-900' }} text-white text-xl font-bold flex items-center justify-center shadow-sm">
                        {{ $initials }}
                    </div>
                @endif

                <div>
                    <h2 class="text-lg font-bold text-slate-900">{{ $user->full_name }}</h2>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $user->email }}</p>
                    <span class="inline-flex mt-2.5 px-3 py-1 rounded-full text-[11px] font-semibold {{ $isPatient ? 'bg-teal-50 text-teal-800 border border-teal-200' : 'bg-slate-100 text-slate-700 border border-slate-200' }}">
                        {{ $isPatient ? 'Patient Account' : 'Administrator' }}
                    </span>
                </div>

                @if ($isPatient)
                    <div class="grid grid-cols-2 gap-2">
                        <a href="{{ route('avatar.studio') }}"
                            class="px-3 py-2 rounded-xl bg-teal-700 hover:bg-teal-800 text-white text-xs font-bold transition">
                            Customize Avatar
                        </a>
                        <a href="{{ route('rewards.index') }}"
                            class="px-3 py-2 rounded-xl bg-amber-100 hover:bg-amber-200 text-amber-800 text-xs font-bold transition">
                            Rewards
                        </a>
                    </div>

                    <div class="pt-4 border-t border-slate-100 space-y-2.5 text-xs text-left">
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500">Wellness Points</span>
                            <a href="{{ route('rewards.index') }}" class="font-bold text-amber-700 hover:underline">
                                {{ number_format($profilePoints) }} pts
                            </a>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500">Blood Type</span>
                            <span class="font-bold text-slate-900">{{ $user->blood_type ?? 'Not set' }}</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500">Emergency Contact</span>
                            <span class="font-semibold text-slate-900">{{ $user->emergency_contact_phone ?? 'Not set' }}</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500">Allergies</span>
                            <span class="font-semibold text-right {{ $hasAllergies ? 'text-rose-700' : 'text-slate-700' }}">
                                {{ $hasAllergies ? $allergiesRaw : 'None recorded' }}
                            </span>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Live Cross-Module Allergy Check Preview (Patients Only) -->
            @if ($isPatient)
                <div class="bg-white rounded-3xl border {{ $flaggedMeds->isNotEmpty() ? 'border-rose-200' : 'border-slate-200' }} shadow-sm p-5 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-sm font-bold text-slate-900">E-Pharmacy Allergy Check</h3>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $flaggedMeds->isNotEmpty() ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700' }}">
                            {{ $flaggedMeds->count() }} flagged
                        </span>
                    </div>

                    @if ($flaggedMeds->isEmpty())
                        <div class="rounded-2xl bg-emerald-50 border border-emerald-200 px-3.5 py-3 text-xs text-emerald-800 leading-relaxed">
                            No current medicines in the Uniqare E-Pharmacy catalog conflict with your saved allergy profile.
                        </div>
                    @else
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Based on <strong>"{{ $allergiesRaw }}"</strong>, the following item(s) currently show a warning banner in E-Pharmacy:
                        </p>
                        <div class="space-y-2 max-h-60 overflow-y-auto pr-1">
                            @foreach ($flaggedMeds as $med)
                                <a href="{{ route('pharmacy.index', ['search' => $med->name]) }}"
                                    class="flex items-center justify-between gap-2 rounded-xl border border-rose-200 bg-rose-50/70 px-3 py-2 text-xs hover:bg-rose-100/70 transition">
                                    <div class="min-w-0">
                                        <p class="font-bold text-rose-900 truncate">{{ $med->name }}</p>
                                        <p class="text-[11px] text-rose-700">{{ $med->category }}</p>
                                    </div>
                                    <span class="text-[11px] font-semibold text-rose-700 shrink-0">View →</span>
                                </a>
                            @endforeach
                        </div>
                    @endif
                    <p class="text-[10px] text-slate-400">
                        Automated keyword check only — always verify with a licensed pharmacist before taking medication.
                    </p>
                </div>
            @endif
        </div>

        <!-- Right Forms Column -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Form 1: Profile & Medical ID -->
            <form method="POST" action="{{ route('profile.update') }}"
                class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-7 space-y-5">
                @csrf
                @method('PUT')

                <div class="border-b border-slate-100 pb-4">
                    <h2 class="text-base font-bold text-slate-900">
                        {{ $isPatient ? 'Personal & Medical Information' : 'Account Details' }}
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">Keep your contact details accurate for bookings, receipts, and safety alerts.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="full_name" class="block text-xs font-semibold text-slate-700 mb-1.5">Full Name</label>
                        <input type="text" id="full_name" name="full_name" value="{{ old('full_name', $user->full_name) }}"
                            required maxlength="120"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 {{ $accentRing }}">
                        @error('full_name')
                            <p class="text-xs text-rose-600 font-medium mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="email" class="block text-xs font-semibold text-slate-700 mb-1.5">Email Address</label>
                        <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}"
                            required maxlength="150"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 {{ $accentRing }}">
                        @error('email')
                            <p class="text-xs text-rose-600 font-medium mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                @if ($isPatient)
                    <div class="pt-2 border-t border-slate-100 space-y-4">
                        <p class="text-xs font-bold uppercase tracking-wider text-teal-800">Medical ID Details</p>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="blood_type" class="block text-xs font-semibold text-slate-700 mb-1.5">Blood Type</label>
                                <select id="blood_type" name="blood_type"
                                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-600">
                                    <option value="">Not specified</option>
                                    @foreach ($bloodTypes as $bt)
                                        <option value="{{ $bt }}" @selected(old('blood_type', $user->blood_type) === $bt)>{{ $bt }}</option>
                                    @endforeach
                                </select>
                                @error('blood_type')
                                    <p class="text-xs text-rose-600 font-medium mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="emergency_contact_phone" class="block text-xs font-semibold text-slate-700 mb-1.5">
                                    Emergency Contact Phone
                                </label>
                                <input type="text" id="emergency_contact_phone" name="emergency_contact_phone"
                                    value="{{ old('emergency_contact_phone', $user->emergency_contact_phone) }}"
                                    maxlength="30" placeholder="e.g. 012-3456789"
                                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-600">
                                @error('emergency_contact_phone')
                                    <p class="text-xs text-rose-600 font-medium mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="space-y-2">
                            <label for="allergies" class="block text-xs font-semibold text-slate-700">
                                Known Drug / Food Allergies
                                <span class="font-normal text-slate-400">(powers E-Pharmacy conflict warnings)</span>
                            </label>
                            <input type="text" id="allergies" name="allergies"
                                value="{{ old('allergies', $user->allergies) }}"
                                maxlength="255" placeholder="e.g. Penicillin, Shellfish (or type None)"
                                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-600">
                            @error('allergies')
                                <p class="text-xs text-rose-600 font-medium mt-1">{{ $message }}</p>
                            @enderror

                            <div class="flex flex-wrap items-center gap-1.5 pt-1">
                                <span class="text-[11px] font-semibold text-slate-400 mr-1">Quick add:</span>
                                @foreach ($allergyPresets as $preset)
                                    <button type="button" data-allergy-chip="{{ $preset }}"
                                        class="px-2.5 py-1 rounded-full text-[11px] font-semibold border border-slate-200 bg-white text-slate-600 hover:border-teal-500 hover:text-teal-800 transition">
                                        {{ $preset }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif

                <div class="pt-2 flex justify-end">
                    <button type="submit"
                        class="px-6 py-2.5 rounded-2xl text-sm font-semibold text-white shadow-sm transition {{ $accentBtn }}">
                        Save Profile Changes
                    </button>
                </div>
            </form>

            <!-- Form 2: Security / Change Password -->
            <form method="POST" action="{{ route('profile.password') }}"
                class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-7 space-y-5">
                @csrf
                @method('PUT')

                <div class="border-b border-slate-100 pb-4">
                    <h2 class="text-base font-bold text-slate-900">Change Password</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Use at least 8 characters. You will need your current password to confirm.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label for="current_password" class="block text-xs font-semibold text-slate-700 mb-1.5">Current Password</label>
                        <input type="password" id="current_password" name="current_password" required autocomplete="current-password"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 {{ $accentRing }}">
                        @error('current_password')
                            <p class="text-xs text-rose-600 font-medium mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-semibold text-slate-700 mb-1.5">New Password</label>
                        <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 {{ $accentRing }}">
                        @error('password')
                            <p class="text-xs text-rose-600 font-medium mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-xs font-semibold text-slate-700 mb-1.5">Confirm New Password</label>
                        <input type="password" id="password_confirmation" name="password_confirmation" required minlength="8" autocomplete="new-password"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 {{ $accentRing }}">
                    </div>
                </div>

                <div class="pt-2 flex justify-end">
                    <button type="submit"
                        class="px-6 py-2.5 rounded-2xl text-sm font-semibold text-white bg-slate-900 hover:bg-slate-800 shadow-sm transition">
                        Update Password
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const input = document.getElementById('allergies');
        const chips = document.querySelectorAll('[data-allergy-chip]');
        if (!input || !chips.length) return;

        const noneTokens = new Set(['none', 'nil', 'n/a', 'no', 'none recorded', 'no known allergies']);

        function parseList() {
            return input.value
                .split(',')
                .map(s => s.trim())
                .filter(s => s.length > 0 && !noneTokens.has(s.toLowerCase()));
        }

        function syncChipStates() {
            const rawLower = input.value.trim().toLowerCase();
            const isNone = rawLower === '' || noneTokens.has(rawLower);
            const activeLower = new Set(parseList().map(s => s.toLowerCase()));

            chips.forEach((chip) => {
                const val = chip.dataset.allergyChip;
                const valLower = val.toLowerCase();
                const active = valLower === 'none' ? isNone : activeLower.has(valLower);

                if (active) {
                    chip.classList.remove('bg-white', 'text-slate-600', 'border-slate-200');
                    if (valLower === 'none') {
                        chip.classList.add('bg-emerald-50', 'text-emerald-800', 'border-emerald-300');
                        chip.classList.remove('bg-rose-50', 'text-rose-700', 'border-rose-300');
                    } else {
                        chip.classList.add('bg-rose-50', 'text-rose-700', 'border-rose-300');
                        chip.classList.remove('bg-emerald-50', 'text-emerald-800', 'border-emerald-300');
                    }
                } else {
                    chip.classList.remove('bg-rose-50', 'text-rose-700', 'border-rose-300', 'bg-emerald-50', 'text-emerald-800', 'border-emerald-300');
                    chip.classList.add('bg-white', 'text-slate-600', 'border-slate-200');
                }
            });
        }

        chips.forEach((chip) => {
            chip.addEventListener('click', () => {
                const val = chip.dataset.allergyChip;
                if (val.toLowerCase() === 'none') {
                    input.value = 'None';
                    syncChipStates();
                    return;
                }

                let list = parseList();
                const idx = list.findIndex(item => item.toLowerCase() === val.toLowerCase());
                if (idx >= 0) {
                    list.splice(idx, 1);
                } else {
                    list.push(val);
                }

                input.value = list.length ? list.join(', ') : 'None';
                syncChipStates();
            });
        });

        input.addEventListener('input', syncChipStates);
        syncChipStates();
    })();
</script>
@endpush