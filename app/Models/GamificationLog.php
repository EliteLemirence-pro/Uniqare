<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GamificationLog extends Model
{
    protected $fillable = [
        'user_id',
        'event_type',
        'event_key',
        'period_key',
        'points_awarded',
        'meta',
    ];

    protected $casts = [
        'meta' => 'array',
        'points_awarded' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
