<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CareLog extends Model
{
    protected $fillable = [
        'dependent_id', 'recorded_by_user_id', 'type',
        'recorded_at', 'value_numeric', 'unit', 'payload', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'recorded_at' => 'datetime',
            'payload' => 'array',
        ];
    }

    public function dependent(): BelongsTo
    {
        return $this->belongsTo(Dependent::class);
    }
}