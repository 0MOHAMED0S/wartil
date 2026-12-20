<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class TeacherSlot extends Model
{
    protected $fillable = ['teacher_id', 'date', 'start_time', 'end_time', 'is_booked'];

    public static function isMidnightTime(?string $time): bool
    {
        if ($time === null) {
            return false;
        }

        return in_array(trim($time), ['00:00', '00:00:00'], true);
    }

    public static function parseTimeToMinutes(?string $time): ?int
    {
        if ($time === null) {
            return null;
        }

        if (preg_match('/^([01]\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?$/', trim($time), $matches) !== 1) {
            return null;
        }

        return ((int) $matches[1] * 60) + (int) $matches[2];
    }

    /**
     * Resolve an end time into minutes of day [0..1440], treating 00:00 / 00:00:00
     * as end-of-day (1440 = 24:00) whenever start_time is strictly after 00:00.
     */
    public static function resolveEndMinutes(string $startTime, string $endTime): ?int
    {
        $startMinutes = self::parseTimeToMinutes($startTime);
        $endMinutes = self::parseTimeToMinutes($endTime);

        if ($startMinutes === null || $endMinutes === null) {
            return null;
        }

        if ($endMinutes === 0 && $startMinutes > 0) {
            return 1440;
        }

        return $endMinutes;
    }

    public static function isValidTimeRange(string $startTime, string $endTime): bool
    {
        $startMinutes = self::parseTimeToMinutes($startTime);
        $endMinutes = self::resolveEndMinutes($startTime, $endTime);

        if ($startMinutes === null || $endMinutes === null) {
            return false;
        }

        return $endMinutes > $startMinutes;
    }

    /**
     * Resolve a slot's end Carbon timestamp, advancing to next-day 00:00:00 when
     * end_time is midnight (00:00 / 00:00:00) and start_time is after midnight.
     */
    public static function resolveEndDateTime(string $date, string $startTime, ?string $endTime): ?Carbon
    {
        if (! $endTime) {
            return null;
        }

        $start = Carbon::parse($date.' '.$startTime);
        $end = Carbon::parse($date.' '.$endTime);

        if ($end->lessThanOrEqualTo($start) && self::isMidnightTime($endTime) && ! self::isMidnightTime($startTime)) {
            return $end->addDay();
        }

        return $end;
    }

    /**
     * Constrain a query to slots whose end timestamp is still in the future (handling midnight end_time = 00:00:00).
     */
    public static function applyNotEndedConstraint(Builder $query, Carbon $now, bool $inclusive = false, string $table = 'teacher_slots'): Builder
    {
        $dateCol = $table !== '' ? "{$table}.date" : 'date';
        $startCol = $table !== '' ? "{$table}.start_time" : 'start_time';
        $endCol = $table !== '' ? "{$table}.end_time" : 'end_time';
        $operator = $inclusive ? '>=' : '>';
        $today = $now->toDateString();
        $nowTime = $now->toTimeString();

        return $query->where(function ($outer) use ($dateCol, $startCol, $endCol, $operator, $today, $nowTime) {
            $outer->where($dateCol, '>', $today)
                ->orWhere(function ($sameDay) use ($dateCol, $startCol, $endCol, $operator, $today, $nowTime) {
                    $sameDay->where($dateCol, $today)
                        ->where(function ($timeCheck) use ($startCol, $endCol, $operator, $nowTime) {
                            $timeCheck->where($endCol, $operator, $nowTime)
                                ->orWhere(function ($midnight) use ($startCol, $endCol) {
                                    $midnight->whereIn($endCol, ['00:00:00', '00:00'])
                                        ->whereNotIn($startCol, ['00:00:00', '00:00']);
                                });
                        });
                });
        });
    }

    public function startDateTime(): Carbon
    {
        return Carbon::parse($this->date.' '.$this->start_time);
    }

    public function endDateTime(): ?Carbon
    {
        return self::resolveEndDateTime((string) $this->date, (string) $this->start_time, $this->end_time);
    }

    public function booking()
    {
        return $this->hasOne(SlotBooking::class, 'teacher_slot_id')->latestOfMany();
    }

    public function bookings()
    {
        return $this->hasMany(SlotBooking::class, 'teacher_slot_id');
    }

    public function teacher()
    {
        return $this->belongsTo(Teacher::class, 'teacher_id');
    }
}
