<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = [
        'teacher_application_status',
        'free_minutes_enabled',
        'free_minutes_amount',
        'free_minutes_validity_days',
        'daily_free_minutes_enabled',
        'daily_free_minutes_amount',
        'daily_free_minutes_target',
        'daily_free_minutes_renewal_time',
        'daily_free_minutes_notify_enabled',
        'daily_free_minutes_last_renewed_for_date',
        'daily_free_minutes_rollover_enabled',
        'daily_free_minutes_max_cap',
        'daily_free_minutes_new_student_days',
        'daily_free_minutes_active_days',
        'daily_free_minutes_notify_title',
        'daily_free_minutes_notify_body',
    ];

    protected $casts = [
        'daily_free_minutes_enabled' => 'boolean',
        'daily_free_minutes_amount' => 'integer',
        'daily_free_minutes_notify_enabled' => 'boolean',
        'daily_free_minutes_rollover_enabled' => 'boolean',
        'daily_free_minutes_max_cap' => 'integer',
        'daily_free_minutes_new_student_days' => 'integer',
        'daily_free_minutes_active_days' => 'array',
    ];
}
