<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserAvatarItem extends Model
{
    protected $fillable = [
        'user_id',
        'item_slug',
        'points_spent',
        'unlocked_at',
    ];

    protected $casts = [
        'unlocked_at' => 'datetime',
        'points_spent' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
