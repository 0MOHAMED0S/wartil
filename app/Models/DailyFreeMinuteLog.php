<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyFreeMinuteLog extends Model
{
    public const TRIGGER_SCHEDULED = 'scheduled';

    public const TRIGGER_ADMIN_TOGGLE_ON = 'admin_toggle_on';

    public const TRIGGER_NEW_STUDENT = 'new_student';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_SKIPPED = 'skipped';

    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'cycle_date',
        'trigger_type',
        'target_audience',
        'minutes_per_student',
        'rollover_enabled',
        'max_cap',
        'students_granted_count',
        'total_minutes_granted',
        'notifications_sent_count',
        'status',
        'notes',
        'executed_by',
    ];

    protected $casts = [
        'minutes_per_student' => 'integer',
        'rollover_enabled' => 'boolean',
        'max_cap' => 'integer',
        'students_granted_count' => 'integer',
        'total_minutes_granted' => 'integer',
        'notifications_sent_count' => 'integer',
    ];

    public function executedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'executed_by');
    }
}

