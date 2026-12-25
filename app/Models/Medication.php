<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Medication extends Model
{
    protected $table = 'medications';
    public $timestamps = false;

    public const LOW_STOCK_THRESHOLD = 10;

    protected $fillable = [
        'name',
        'category',
        'price',
        'stock_qty',
        'requires_prescription',
        'image_path',
    ];

    protected $casts = [
        'price' => 'float',
        'stock_qty' => 'integer',
        'requires_prescription' => 'boolean',
    ];

    public function orderItems()
    {
        return $this->hasMany(PharmacyOrderItem::class, 'medication_id');
    }

    public function imageUrl(): ?string
    {
        if (! $this->image_path) {
            return null;
        }

        $normalized = str_replace('\\', '/', ltrim($this->image_path, '/'));
        if (str_contains($normalized, '..') || ! is_file(public_path($normalized))) {
            return null;
        }

        return asset($normalized);
    }

    public function placeholderMeta(): array
    {
        $cat = strtolower($this->category);

        return match (true) {
            str_contains($cat, 'fever') || str_contains($cat, 'pain') => [
                'bg' => 'bg-rose-50',
                'text' => 'text-rose-500',
                'kind' => 'pill',
            ],
            str_contains($cat, 'allergy') || str_contains($cat, 'cold') => [
                'bg' => 'bg-sky-50',
                'text' => 'text-sky-500',
                'kind' => 'drop',
            ],
            str_contains($cat, 'cholesterol') || str_contains($cat, 'heart') => [
                'bg' => 'bg-red-50',
                'text' => 'text-red-500',
                'kind' => 'heart',
            ],
            str_contains($cat, 'diabetes') || str_contains($cat, 'glucose') => [
                'bg' => 'bg-indigo-50',
                'text' => 'text-indigo-500',
                'kind' => 'device',
            ],
            str_contains($cat, 'digest') => [
                'bg' => 'bg-amber-50',
                'text' => 'text-amber-500',
                'kind' => 'bottle',
            ],
            str_contains($cat, 'antibiotic') => [
                'bg' => 'bg-purple-50',
                'text' => 'text-purple-500',
                'kind' => 'capsule',
            ],
            str_contains($cat, 'supplement') || str_contains($cat, 'vitamin') => [
                'bg' => 'bg-emerald-50',
                'text' => 'text-emerald-500',
                'kind' => 'leaf',
            ],
            default => [
                'bg' => 'bg-teal-50',
                'text' => 'text-teal-600',
                'kind' => 'cross',
            ],
        };
    }

    public function stockMeta(): array
    {
        if ($this->stock_qty <= 0) {
            return [
                'key' => 'out',
                'label' => 'Out of Stock',
                'badge_class' => 'bg-rose-50 text-rose-700 border-rose-200',
            ];
        }

        if ($this->stock_qty <= self::LOW_STOCK_THRESHOLD) {
            return [
                'key' => 'low',
                'label' => "Low Stock ({$this->stock_qty} left)",
                'badge_class' => 'bg-amber-50 text-amber-800 border-amber-200',
            ];
        }

        return [
            'key' => 'in',
            'label' => "In Stock ({$this->stock_qty})",
            'badge_class' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        ];
    }

    /**
     * Best-effort allergy keyword matching against users.allergies.
     */
    public function allergyWarningFor(?string $allergies): ?string
    {
        $raw = trim((string) $allergies);
        if ($raw === '' || in_array(strtolower($raw), ['none', 'nil', 'n/a', 'no', 'no known allergies', 'none recorded'], true)) {
            return null;
        }

        $haystack = strtolower($this->name . ' ' . $this->category);
        $allergyLower = strtolower($raw);

        $synonymGroups = [
            'penicillin' => ['amoxicillin', 'ampicillin', 'penicillin', 'augmentin'],
            'nsaid' => ['ibuprofen', 'mefenamic', 'aspirin', 'diclofenac', 'naproxen'],
            'aspirin' => ['aspirin', 'ibuprofen', 'mefenamic'],
            'ibuprofen' => ['ibuprofen', 'mefenamic', 'aspirin'],
            'sulfa' => ['sulfamethoxazole', 'cotrimoxazole', 'sulfa'],
            'shellfish' => ['glucosamine', 'chondroitin', 'shellfish', 'krill'],
            'seafood' => ['glucosamine', 'fish oil', 'omega-3', 'krill'],
            'fish' => ['fish oil', 'omega-3'],
            'paracetamol' => ['paracetamol', 'acetaminophen'],
            'macrolide' => ['azithromycin', 'clarithromycin', 'erythromycin'],
        ];

        foreach ($synonymGroups as $trigger => $medKeywords) {
            if (str_contains($allergyLower, $trigger)) {
                foreach ($medKeywords as $kw) {
                    if (str_contains($haystack, $kw)) {
                        return "Check allergy: your profile lists \"{$raw}\".";
                    }
                }
            }
        }

        $tokens = preg_split('/[,;\/\|\s]+/', $allergyLower) ?: [];
        foreach ($tokens as $token) {
            if (strlen($token) >= 4 && ! in_array($token, ['none', 'mild', 'severe', 'drug', 'food', 'allergy', 'allergies'], true)) {
                if (str_contains($haystack, $token)) {
                    return "Possible match with your recorded allergy ({$token}).";
                }
            }
        }

        return null;
    }

    public function shortCode(): string
    {
        return 'MED-' . str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    public function categorySlug(): string
    {
        return Str::slug($this->category);
    }
}