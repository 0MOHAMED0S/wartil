<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WithdrawalRequest extends Model
{
    protected $fillable = [
        'teacher_id',
        'amount',
        'minutes_deducted',
        'account_number',
        'notes',
        'status',
    ];

    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }

    /**
     * Resolve the exact minutes to restore when a withdrawal is cancelled or rejected.
     * Uses the stored minutes_deducted snapshot when available, with a deterministic
     * fallback calculation for legacy pre-migration rows.
     */
    public function resolveMinutesToRefund(?Teacher $teacher): int
    {
        if ($this->minutes_deducted !== null) {
            return max(0, (int) $this->minutes_deducted);
        }

        if (! $teacher) {
            return 0;
        }

        $hourlyRate = $teacher->category ? (float) $teacher->category->egypt_rate : (float) ($teacher->salary ?? 0);
        if ($hourlyRate <= 0) {
            return 0;
        }

        return max(0, (int) round(((float) $this->amount / $hourlyRate) * 60));
    }
}
