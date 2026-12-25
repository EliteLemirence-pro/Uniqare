<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $table = 'users';
    public $timestamps = false;

    protected $fillable = [
        'full_name',
        'email',
        'password',
        'role',
        'emergency_contact_phone',
        'blood_type',
        'allergies',
        'language_pref',
        'wellness_points',
    ];

    protected $hidden = [
        'password',
    ];

    public function dailyVitals()
    {
        return $this->hasMany(DailyVital::class, 'user_id');
    }

    public function healthRecords()
    {
        return $this->hasMany(HealthRecord::class, 'user_id');
    }

    public function pharmacyOrders()
    {
        return $this->hasMany(PharmacyOrder::class, 'user_id');
    }

    public function dependents(): BelongsToMany
    {
        return $this->belongsToMany(Dependent::class, 'caregiver_dependent')
            ->withPivot(['relationship', 'access_level', 'is_primary'])
            ->withTimestamps()
            ->orderBy('date_of_birth', 'desc')
            ->orderBy('birth_order', 'asc');
    }

    public function activeDependent(): ?Dependent
    {
        if ($this->role === 'admin') {
            return null;
        }

        $depId = (int) session('active_dependent_id', 0);
        if ($depId <= 0) {
            return null;
        }

        $dependent = $this->dependents()->where('dependents.id', $depId)->first();
        if (! $dependent) {
            session()->forget('active_dependent_id');
            return null;
        }

        return $dependent;
    }

    public function activeDependentId(): ?int
    {
        return $this->activeDependent()?->id;
    }
}