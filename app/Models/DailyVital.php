<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyVital extends Model
{
    protected $table = 'daily_vitals';
    public $timestamps = false;

    public const TIMEZONE = 'Asia/Kuala_Lumpur';
    public const DAILY_REWARD_POINTS = 10;

    protected $fillable = [
        'user_id',
        'dependent_id',
        'systolic_bp',
        'diastolic_bp',
        'height_cm',
        'weight_kg',
        'bmi_value',
        'symptoms_feeling',
        'recorded_at',
    ];

    protected $casts = [
        'dependent_id' => 'integer',
        'systolic_bp' => 'integer',
        'diastolic_bp' => 'integer',
        'height_cm' => 'float',
        'weight_kg' => 'float',
        'bmi_value' => 'float',
        'recorded_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function dependent()
    {
        return $this->belongsTo(Dependent::class, 'dependent_id');
    }

    public function scopeForProfile($query, ?int $dependentId)
    {
        $column = $this->qualifyColumn('dependent_id');

        return $dependentId === null
            ? $query->whereNull($column)
            : $query->where($column, $dependentId);
    }

    public static function calculateBmi(?float $weightKg, ?float $heightCm): ?float
    {
        if (! $weightKg || ! $heightCm || $heightCm <= 0) {
            return null;
        }

        $heightM = $heightCm / 100;

        return round($weightKg / ($heightM * $heightM), 1);
    }

    public static function healthyWeightRange(?float $heightCm): ?array
    {
        if (! $heightCm || $heightCm <= 0) {
            return null;
        }

        $heightM = $heightCm / 100;
        $squared = $heightM * $heightM;

        return [
            'min' => round(18.5 * $squared, 1),
            'max' => round(22.9 * $squared, 1),
        ];
    }

    public static function classifyBmi(?float $bmi): array
    {
        if ($bmi === null) {
            return [
                'key' => 'unknown',
                'label' => 'Not Recorded',
                'risk' => '—',
                'badge_class' => 'bg-slate-100 text-slate-600 border-slate-200',
                'flagged' => false,
            ];
        }

        if ($bmi < 18.5) {
            return [
                'key' => 'underweight',
                'label' => 'Underweight',
                'risk' => 'Low (other risks)',
                'badge_class' => 'bg-sky-50 text-sky-700 border-sky-200',
                'flagged' => false,
            ];
        }

        if ($bmi <= 22.9) {
            return [
                'key' => 'normal',
                'label' => 'Normal',
                'risk' => 'Optimal',
                'badge_class' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                'flagged' => false,
            ];
        }

        if ($bmi <= 27.4) {
            return [
                'key' => 'overweight',
                'label' => 'Pre-obese (Overweight)',
                'risk' => 'Increased',
                'badge_class' => 'bg-amber-50 text-amber-800 border-amber-200',
                'flagged' => false,
            ];
        }

        if ($bmi <= 32.4) {
            return [
                'key' => 'obese_1',
                'label' => 'Obese Class I',
                'risk' => 'High',
                'badge_class' => 'bg-orange-50 text-orange-800 border-orange-200',
                'flagged' => true,
            ];
        }

        if ($bmi <= 37.4) {
            return [
                'key' => 'obese_2',
                'label' => 'Obese Class II',
                'risk' => 'Very High',
                'badge_class' => 'bg-rose-50 text-rose-700 border-rose-200',
                'flagged' => true,
            ];
        }

        return [
            'key' => 'obese_3',
            'label' => 'Obese Class III',
            'risk' => 'Extremely High',
            'badge_class' => 'bg-rose-100 text-rose-900 border-rose-300',
            'flagged' => true,
        ];
    }

    public static function classifyBp(?int $sbp, ?int $dbp): array
    {
        if ($sbp === null || $dbp === null) {
            return [
                'key' => 'unknown',
                'label' => 'Not Recorded',
                'badge_class' => 'bg-slate-100 text-slate-600 border-slate-200',
                'flagged' => false,
            ];
        }

        if ($sbp >= 180 || $dbp >= 110) {
            return [
                'key' => 'stage_3',
                'label' => 'Stage 3 HPT (Severe)',
                'badge_class' => 'bg-rose-100 text-rose-900 border-rose-300',
                'flagged' => true,
            ];
        }

        if ($sbp >= 160 || $dbp >= 100) {
            return [
                'key' => 'stage_2',
                'label' => 'Stage 2 HPT',
                'badge_class' => 'bg-rose-50 text-rose-700 border-rose-200',
                'flagged' => true,
            ];
        }

        if ($sbp >= 140 || $dbp >= 90) {
            return [
                'key' => 'stage_1',
                'label' => 'Stage 1 HPT',
                'badge_class' => 'bg-orange-50 text-orange-800 border-orange-200',
                'flagged' => true,
            ];
        }

        if ($sbp >= 130 || $dbp >= 85) {
            return [
                'key' => 'high_normal',
                'label' => 'High Normal (At Risk)',
                'badge_class' => 'bg-amber-50 text-amber-800 border-amber-200',
                'flagged' => false,
            ];
        }

        if ($sbp >= 120 || $dbp >= 80) {
            return [
                'key' => 'normal',
                'label' => 'Normal',
                'badge_class' => 'bg-teal-50 text-teal-800 border-teal-200',
                'flagged' => false,
            ];
        }

        return [
            'key' => 'optimal',
            'label' => 'Optimal',
            'badge_class' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'flagged' => false,
        ];
    }
}