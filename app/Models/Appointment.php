<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Appointment extends Model
{
    protected $table = 'appointments';
    public $timestamps = false;

    public const TIMEZONE = 'Asia/Kuala_Lumpur';

    public const TIME_SLOTS = [
        '09:00:00' => '09:00 AM – 11:00 AM',
        '11:00:00' => '11:00 AM – 01:00 PM',
        '14:00:00' => '02:00 PM – 04:00 PM',
        '16:00:00' => '04:00 PM – 06:00 PM',
        '18:00:00' => '06:00 PM – 08:00 PM',
    ];

    protected $fillable = [
        'patient_id',
        'dependent_id',
        'specialist_id',
        'consultation_type',
        'appointment_date',
        'appointment_time',
        'meet_link',
        'status',
    ];

    protected $casts = [
        'dependent_id' => 'integer',
    ];

    public function patient()
    {
        return $this->belongsTo(User::class, 'patient_id');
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

    public static function normalizeSlotTime(?string $time): ?string
    {
        if ($time === null || trim($time) === '') {
            return null;
        }

        $trimmed = trim($time);

        if (preg_match('/^\d{2}:\d{2}$/', $trimmed)) {
            return $trimmed . ':00';
        }

        if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $trimmed)) {
            return $trimmed;
        }

        return Carbon::parse($trimmed)->format('H:i:s');
    }

    public static function slotLabel(?string $time): string
    {
        $normalized = static::normalizeSlotTime($time);

        if ($normalized !== null && isset(self::TIME_SLOTS[$normalized])) {
            return self::TIME_SLOTS[$normalized];
        }

        return $time ? Carbon::parse($time)->format('h:i A') : '—';
    }

    public static function isSlotPast(string $date, string $slotStart): bool
    {
        $normalized = static::normalizeSlotTime($slotStart);
        if ($normalized === null) {
            return true;
        }

        $slotDateTime = Carbon::createFromFormat('Y-m-d H:i:s', "{$date} {$normalized}", self::TIMEZONE);

        return $slotDateTime->lte(Carbon::now(self::TIMEZONE));
    }

    public static function getSlotAvailability(
        int $specialistId,
        string $date,
        ?int $ignoreAppointmentId = null,
        bool $isAdmin = false
    ): array {
        $currentAppointment = $ignoreAppointmentId
            ? static::find($ignoreAppointmentId)
            : null;

        $bookedQuery = static::query()
            ->where('specialist_id', $specialistId)
            ->whereDate('appointment_date', $date)
            ->whereIn('status', ['confirmed', 'completed']);

        if ($isAdmin) {
            $bookedQuery->with('patient:id,full_name');
        }

        if ($ignoreAppointmentId !== null) {
            $bookedQuery->where('id', '!=', $ignoreAppointmentId);
        }

        $bookedByTime = $bookedQuery->get()->keyBy(function (self $apt) {
            return static::normalizeSlotTime($apt->appointment_time);
        });

        $slots = [];

        foreach (self::TIME_SLOTS as $timeKey => $label) {
            $isCurrent = $currentAppointment !== null
                && (int) $currentAppointment->specialist_id === $specialistId
                && Carbon::parse($currentAppointment->appointment_date)->format('Y-m-d') === $date
                && static::normalizeSlotTime($currentAppointment->appointment_time) === $timeKey;

            $booked = $bookedByTime->get($timeKey);
            $isPast = static::isSlotPast($date, $timeKey);

            if ($isCurrent) {
                $status = 'current';
                $available = true;
            } elseif ($booked !== null) {
                $status = 'booked';
                $available = false;
            } elseif ($isPast) {
                $status = 'passed';
                $available = false;
            } else {
                $status = 'available';
                $available = true;
            }

            $slots[] = [
                'time' => $timeKey,
                'label' => $label,
                'status' => $status,
                'available' => $available,
                'is_current' => $isCurrent,
                'booked_by' => ($isAdmin && $booked && $booked->patient)
                    ? $booked->patient->full_name
                    : null,
                'booked_mode' => ($isAdmin && $booked)
                    ? ($booked->consultation_type === 'online_consult' ? 'Online' : 'In-Clinic')
                    : null,
            ];
        }

        return $slots;
    }
}