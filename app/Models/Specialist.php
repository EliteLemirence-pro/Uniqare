<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Specialist extends Model
{
    protected $table = 'specialists';
    public $timestamps = false;

    protected $fillable = [
        'name',
        'specialty',
        'hospital_name',
        'wing_location',
        'rating',
    ];

    public function appointments()
    {
        return $this->hasMany(Appointment::class, 'specialist_id');
    }
    public function healthRecords()
    {
        return $this->hasMany(HealthRecord::class, 'specialist_id');
    }
}