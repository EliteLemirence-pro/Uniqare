<?php

namespace App\Http\Controllers;

use App\Models\Medication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public const BLOOD_TYPES = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

    public const ALLERGY_PRESETS = [
        'Penicillin',
        'NSAIDs',
        'Aspirin',
        'Ibuprofen',
        'Shellfish',
        'Seafood',
        'Paracetamol',
        'Sulfa',
        'None',
    ];

    public function edit()
    {
        $user = Auth::user();
        $isPatient = $user->role === 'patient';

        $flaggedMeds = collect();
        if ($isPatient) {
            $flaggedMeds = Medication::orderBy('category')
                ->orderBy('name')
                ->get()
                ->filter(fn (Medication $med) => $med->allergyWarningFor($user->allergies) !== null)
                ->values();
        }

        return view('profile.edit', [
            'user' => $user,
            'isPatient' => $isPatient,
            'bloodTypes' => self::BLOOD_TYPES,
            'allergyPresets' => self::ALLERGY_PRESETS,
            'flaggedMeds' => $flaggedMeds,
        ]);
    }

    public function update(Request $request)
    {
        $user = Auth::user();
        $isPatient = $user->role === 'patient';

        $rules = [
            'full_name' => ['required', 'string', 'max:120'],
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
        ];

        $messages = [
            'emergency_contact_phone.regex' => 'Enter a valid phone number (e.g. 012-3456789 or +60 12-345 6789).',
        ];

        if ($isPatient) {
            $rules['blood_type'] = ['nullable', Rule::in(self::BLOOD_TYPES)];
            $rules['allergies'] = ['nullable', 'string', 'max:255'];
            $rules['emergency_contact_phone'] = ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{7,20}$/'];
        }

        $validated = $request->validate($rules, $messages);

        $user->full_name = trim($validated['full_name']);
        $user->email = trim(strtolower($validated['email']));

        if ($isPatient) {
            $user->blood_type = ($validated['blood_type'] ?? '') !== '' ? $validated['blood_type'] : null;
            $cleanAllergy = trim((string) ($validated['allergies'] ?? ''));
            $user->allergies = $cleanAllergy !== '' ? $cleanAllergy : 'None';
            $cleanPhone = trim((string) ($validated['emergency_contact_phone'] ?? ''));
            $user->emergency_contact_phone = $cleanPhone !== '' ? $cleanPhone : null;
        }

        $user->save();

        return redirect()
            ->route('profile.edit')
            ->with('success', $isPatient
                ? 'Profile & Medical ID updated. E-Pharmacy allergy checks and dashboard card are now synced.'
                : 'Account profile updated successfully.');
    }

    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'current_password.current_password' => 'Your current password does not match our records.',
        ]);

        $user = Auth::user();
        $user->password = Hash::make($validated['password']);
        $user->save();

        return redirect()
            ->route('profile.edit')
            ->with('success', 'Password changed successfully.');
    }
}