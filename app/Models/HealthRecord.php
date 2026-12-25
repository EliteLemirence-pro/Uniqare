<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class HealthRecord extends Model
{
    protected $table = 'health_records';
    public $timestamps = false;

    public const TIMEZONE = 'Asia/Kuala_Lumpur';

    private static ?array $cachedTypes = null;

    protected $fillable = [
        'user_id',
        'dependent_id',
        'specialist_id',
        'record_type',
        'title',
        'result_status',
        'summary_notes',
        'record_date',
        'created_at',
    ];

    protected $casts = [
        'dependent_id' => 'integer',
        'record_date' => 'date',
        'created_at' => 'datetime',
    ];

    public function patient()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function dependent()
    {
        return $this->belongsTo(Dependent::class, 'dependent_id');
    }

    public function specialist()
    {
        return $this->belongsTo(Specialist::class, 'specialist_id');
    }

    public function scopeForProfile($query, ?int $dependentId)
    {
        $column = $this->qualifyColumn('dependent_id');

        return $dependentId === null
            ? $query->whereNull($column)
            : $query->where($column, $dependentId);
    }

    public static function allowedTypes(): array
    {
        if (self::$cachedTypes !== null) {
            return self::$cachedTypes;
        }

        try {
            $column = DB::selectOne("SHOW COLUMNS FROM health_records WHERE Field = 'record_type'");
            $typeDef = $column->Type ?? $column->type ?? '';

            if (is_string($typeDef) && str_starts_with(strtolower($typeDef), 'enum(')) {
                preg_match_all("/'((?:[^']|'')*)'/", $typeDef, $matches);
                if (! empty($matches[1])) {
                    self::$cachedTypes = array_map(
                        fn (string $v) => str_replace("''", "'", $v),
                        $matches[1]
                    );

                    return self::$cachedTypes;
                }
            }
        } catch (\Throwable) {
            // Fall back to known types if schema inspection is unavailable
        }

        self::$cachedTypes = ['health_screening', 'lab_report', 'rtk_self_test'];

        return self::$cachedTypes;
    }

    public static function patientEditableTypes(): array
    {
        return array_values(array_filter(
            static::allowedTypes(),
            fn (string $type) => str_contains(strtolower($type), 'rtk') || str_contains(strtolower($type), 'self')
        ));
    }

    public static function isPatientEditable(?string $type): bool
    {
        return $type !== null && in_array($type, static::patientEditableTypes(), true);
    }

    public static function typeMeta(string $type): array
    {
        $lower = strtolower($type);

        return match (true) {
            $lower === 'health_screening' => [
                'label' => 'Health Screening',
                'badge_class' => 'bg-teal-50 text-teal-800 border-teal-200',
                'pdf_bg' => '#f0fdfa',
                'pdf_color' => '#115e59',
                'pdf_border' => '#99f6e4',
            ],
            $lower === 'lab_report' => [
                'label' => 'Lab Report',
                'badge_class' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                'pdf_bg' => '#eef2ff',
                'pdf_color' => '#4338ca',
                'pdf_border' => '#c7d2fe',
            ],
            str_contains($lower, 'rtk') || str_contains($lower, 'self') => [
                'label' => $lower === 'rtk_self_test' ? 'RTK Self-Test' : Str::headline($type),
                'badge_class' => 'bg-purple-50 text-purple-700 border-purple-200',
                'pdf_bg' => '#faf5ff',
                'pdf_color' => '#7e22ce',
                'pdf_border' => '#e9d5ff',
            ],
            str_contains($lower, 'vaccin') || str_contains($lower, 'immun') => [
                'label' => Str::headline($type),
                'badge_class' => 'bg-sky-50 text-sky-700 border-sky-200',
                'pdf_bg' => '#f0f9ff',
                'pdf_color' => '#0369a1',
                'pdf_border' => '#bae6fd',
            ],
            str_contains($lower, 'refer') => [
                'label' => Str::headline($type),
                'badge_class' => 'bg-amber-50 text-amber-800 border-amber-200',
                'pdf_bg' => '#fffbeb',
                'pdf_color' => '#92400e',
                'pdf_border' => '#fde68a',
            ],
            default => [
                'label' => Str::headline($type),
                'badge_class' => 'bg-slate-100 text-slate-700 border-slate-200',
                'pdf_bg' => '#f1f5f9',
                'pdf_color' => '#334155',
                'pdf_border' => '#cbd5e1',
            ],
        };
    }

    public static function classifyStatus(?string $status): array
    {
        $raw = trim((string) $status);
        if ($raw === '') {
            return [
                'group' => 'neutral',
                'label' => 'Recorded',
                'badge_class' => 'bg-slate-100 text-slate-600 border-slate-200',
                'pdf_bg' => '#f1f5f9',
                'pdf_color' => '#475569',
                'pdf_border' => '#cbd5e1',
                'flagged' => false,
            ];
        }

        $lower = strtolower($raw);

        if (Str::contains($lower, ['non-reactive', 'non reactive', 'negative', 'normal', 'optimal', 'clear', 'healthy', 'unremarkable', 'low risk', 'passed'])) {
            return [
                'group' => 'normal',
                'label' => $raw,
                'badge_class' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                'pdf_bg' => '#ecfdf5',
                'pdf_color' => '#047857',
                'pdf_border' => '#a7f3d0',
                'flagged' => false,
            ];
        }

        if (Str::contains($lower, ['positive', 'abnormal', 'high', 'critical', 'elevated', 'reactive', 'detected', 'urgent', 'severe'])) {
            return [
                'group' => 'flagged',
                'label' => $raw,
                'badge_class' => 'bg-rose-50 text-rose-700 border-rose-200',
                'pdf_bg' => '#fff1f2',
                'pdf_color' => '#be123c',
                'pdf_border' => '#fecdd3',
                'flagged' => true,
            ];
        }

        if (Str::contains($lower, ['borderline', 'pending', 'follow', 'review', 'moderate', 'inconclusive', 'progress'])) {
            return [
                'group' => 'pending',
                'label' => $raw,
                'badge_class' => 'bg-amber-50 text-amber-800 border-amber-200',
                'pdf_bg' => '#fffbeb',
                'pdf_color' => '#92400e',
                'pdf_border' => '#fde68a',
                'flagged' => false,
            ];
        }

        return [
            'group' => 'neutral',
            'label' => $raw,
            'badge_class' => 'bg-slate-100 text-slate-700 border-slate-200',
            'pdf_bg' => '#f1f5f9',
            'pdf_color' => '#334155',
            'pdf_border' => '#cbd5e1',
            'flagged' => false,
        ];
    }

    public function referenceNumber(): string
    {
        return 'UQ-REC-' . str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }
}