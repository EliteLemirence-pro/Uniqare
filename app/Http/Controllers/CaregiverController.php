<?php

namespace App\Http\Controllers;

use App\Models\Dependent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CaregiverController extends Controller
{
    private const TWIN_COLORS = ['#2563eb', '#0d9488', '#d97706', '#7c3aed'];

    public function index(Request $request)
    {
        $user = $request->user();
        $dependents = $user->dependents()
            ->with(['careLogs' => fn ($q) => $q->latest('recorded_at')->limit(6)])
            ->get();

        $activeId = (int) $request->session()->get('active_dependent_id', 0);
        $activeDependent = $activeId ? $dependents->firstWhere('id', $activeId) : null;

        return view('caregiver.index', compact('dependents', 'activeDependent'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'is_multiple_birth' => ['boolean'],
            'date_of_birth' => ['required', 'date', 'before_or_equal:today'],
            'gestational_age_weeks' => ['nullable', 'integer', 'between:22,43'],
            'relationship' => ['required', Rule::in(['parent', 'mother', 'father', 'guardian', 'caregiver'])],
            'children' => ['required', 'array', 'min:1', 'max:4'],
            'children.*.full_name' => ['nullable', 'string', 'max:255'],
            'children.*.temporary_label' => ['required_without:children.*.full_name', 'nullable', 'string', 'max:64'],
            'children.*.nickname' => ['nullable', 'string', 'max:64'],
            'children.*.sex' => ['required', Rule::in(['female', 'male', 'unknown'])],
            'children.*.birth_time' => ['nullable', 'date_format:H:i'],
            'children.*.birth_weight_grams' => ['nullable', 'integer', 'between:300,7000'],
            'children.*.national_id' => ['nullable', 'string', 'max:64', 'distinct', 'unique:dependents,national_id'],
            'children.*.allergies' => ['nullable', 'string', 'max:1000'],
        ]);

        $childrenInput = $validated['children'];
        $isMultiple = ($validated['is_multiple_birth'] ?? false) || count($childrenInput) > 1;
        $groupId = $isMultiple ? (string) Str::uuid() : null;

        $created = DB::transaction(function () use ($request, $validated, $childrenInput, $groupId) {
            $models = [];
            foreach (array_values($childrenInput) as $idx => $child) {
                $dep = Dependent::create([
                    'multiple_birth_group' => $groupId,
                    'full_name' => $child['full_name'] ?? null,
                    'temporary_label' => $child['temporary_label'] ?? ($groupId ? 'Baby ' . chr(65 + $idx) : null),
                    'nickname' => $child['nickname'] ?? null,
                    'sex' => $child['sex'],
                    'date_of_birth' => $validated['date_of_birth'],
                    'birth_time' => $child['birth_time'] ?? null,
                    'birth_order' => $groupId ? ($idx + 1) : null,
                    'gestational_age_weeks' => $validated['gestational_age_weeks'] ?? null,
                    'birth_weight_grams' => $child['birth_weight_grams'] ?? null,
                    'national_id' => $child['national_id'] ?? null,
                    'badge_color' => self::TWIN_COLORS[$idx % count(self::TWIN_COLORS)],
                    'allergies' => $child['allergies'] ?? null,
                ]);

                $request->user()->dependents()->attach($dep->id, [
                    'relationship' => $validated['relationship'],
                    'access_level' => 'owner',
                    'is_primary' => true,
                ]);

                $models[] = $dep;
            }
            return $models;
        });

        $request->session()->put('active_dependent_id', $created[0]->id);

        return back()->with('status', count($created) > 1
            ? count($created) . ' newborn profiles added under your account.'
            : 'Child profile added under your account.');
    }

    public function switchProfile(Request $request)
    {
        $dependentId = $request->input('dependent_id');

        if ($dependentId === null || $dependentId === '' || $dependentId === 'self') {
            $request->session()->forget('active_dependent_id');
            return back()->with('status', 'Switched to your own profile.');
        }

        $exists = $request->user()->dependents()->whereKey((int) $dependentId)->exists();
        abort_unless($exists, 403);

        $request->session()->put('active_dependent_id', (int) $dependentId);
        return back()->with('status', 'Switched child profile.');
    }

    public function storeLog(Request $request, Dependent $dependent)
    {
        $link = $request->user()->dependents()->whereKey($dependent->id)->first();
        abort_unless($link && in_array($link->pivot->access_level, ['owner', 'caregiver'], true), 403);

        $validated = $request->validate([
            'type' => ['required', Rule::in(['feeding', 'diaper', 'sleep', 'medication', 'temperature', 'weight'])],
            'recorded_at' => ['nullable', 'date', 'before_or_equal:now'],
            'value_numeric' => ['nullable', 'numeric', 'min:0', 'max:20000'],
            'unit' => ['nullable', Rule::in(['ml', 'min', 'mg', 'c', 'g', 'kg'])],
            'payload' => ['nullable', 'array'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $dependent->careLogs()->create([
            'recorded_by_user_id' => $request->user()->id,
            'type' => $validated['type'],
            'recorded_at' => $validated['recorded_at'] ?? now(),
            'value_numeric' => $validated['value_numeric'] ?? null,
            'unit' => $validated['unit'] ?? null,
            'payload' => $validated['payload'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        return back()->with('status', "Saved {$validated['type']} log for {$dependent->display_name}.");
    }
}