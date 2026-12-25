<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Dependent extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'multiple_birth_group', 'full_name', 'temporary_label', 'nickname',
        'sex', 'date_of_birth', 'birth_time', 'birth_order',
        'gestational_age_weeks', 'birth_weight_grams', 'national_id',
        'hospital_mrn', 'badge_color', 'allergies', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
        ];
    }

    public function caregivers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'caregiver_dependent')
            ->withPivot(['relationship', 'access_level', 'is_primary'])
            ->withTimestamps();
    }

    public function careLogs(): HasMany
    {
        return $this->hasMany(CareLog::class);
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->nickname
            ?: ($this->full_name ?: ($this->temporary_label ?: "Child #{$this->id}"));
    }

    public function getTwinTagAttribute(): ?string
    {
        if (!$this->multiple_birth_group || !$this->birth_order) {
            return null;
        }
        $letter = chr(64 + min(26, max(1, (int) $this->birth_order)));
        return "Twin {$letter}";
    }

    public function getAgeLabelAttribute(): string
    {
        $dob = $this->date_of_birth->copy()->startOfDay();
        $today = now()->startOfDay();
        $days = max(0, (int) $dob->diffInDays($today, false));

        if ($days < 14) {
            return $days === 1 ? '1 day old' : "{$days} days old";
        }
        if ($days < 84) {
            $weeks = intdiv($days, 7);
            return "{$weeks} wk" . ($days % 7 ? ' ' . ($days % 7) . 'd' : '');
        }
        $months = max(0, (int) $dob->diffInMonths($today, false));
        if ($months < 24) {
            return $months === 1 ? '1 month old' : "{$months} months old";
        }
        return (int) $dob->diffInYears($today, false) . ' yrs';
    }

    public function getCorrectedAgeLabelAttribute(): ?string
    {
        if (!$this->gestational_age_weeks || $this->gestational_age_weeks >= 37) {
            return null;
        }
        $dob = $this->date_of_birth->copy()->startOfDay();
        $today = now()->startOfDay();
        if ((int) $dob->diffInMonths($today, false) >= 24) {
            return null;
        }
        $correctedDob = $dob->copy()->addWeeks(40 - (int) $this->gestational_age_weeks);
        if ($today->lt($correctedDob)) {
            $weeksToDue = max(1, (int) ceil($today->diffInDays($correctedDob, false) / 7));
            return "Preterm ({$weeksToDue}w before due date)";
        }
        $corrDays = (int) $correctedDob->diffInDays($today, false);
        return intdiv($corrDays, 7) . ' wk corrected';
    }
}