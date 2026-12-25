<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserAvatarLoadout extends Model
{
    protected $fillable = [
        'user_id',
        'outfit_slug',
        'headwear_slug',
        'eyewear_slug',
        'back_slug',
        'skin_tone',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Normalized slot array for Blade components.
     */
    public function toLayers(): array
    {
        return [
            'outfit' => $this->outfit_slug ?: config('gamification.default_outfit', 'classic-teal'),
            'headwear' => $this->headwear_slug ?: null,
            'eyewear' => $this->eyewear_slug ?: null,
            'back' => $this->back_slug ?: null,
            'skin_tone' => $this->skin_tone ?: config('gamification.default_skin_tone', '#e2b491'),
        ];
    }

    /**
     * Column name mapping for each avatar slot.
     */
    public static function columnForSlot(string $slot): ?string
    {
        return match ($slot) {
            'outfit' => 'outfit_slug',
            'headwear' => 'headwear_slug',
            'eyewear' => 'eyewear_slug',
            'back' => 'back_slug',
            default => null,
        };
    }

    /**
     * Ensure a patient has a default loadout row and starter items owned.
     */
    public static function ensureForUser(User $user): self
    {
        $starterSlugs = collect(config('gamification.avatar_items', []))
            ->where('starter', true)
            ->pluck('slug');

        $owned = UserAvatarItem::where('user_id', $user->id)
            ->pluck('item_slug')
            ->all();

        $now = now();
        foreach ($starterSlugs as $slug) {
            if (! in_array($slug, $owned, true)) {
                UserAvatarItem::create([
                    'user_id' => $user->id,
                    'item_slug' => $slug,
                    'points_spent' => 0,
                    'unlocked_at' => $now,
                ]);
            }
        }

        return static::firstOrCreate(
            ['user_id' => $user->id],
            [
                'outfit_slug' => config('gamification.default_outfit', 'classic-teal'),
                'headwear_slug' => null,
                'eyewear_slug' => null,
                'back_slug' => null,
                'skin_tone' => config('gamification.default_skin_tone', '#e2b491'),
            ]
        );
    }
}
