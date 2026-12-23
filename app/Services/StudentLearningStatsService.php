<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserPackage;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class StudentLearningStatsService
{
    /**
     * Single canonical calculation for a student's total actual learning minutes.
     *
     * Sums strictly completed, non-overlapping learning activity across all 3 Wartil session types:
     *  1. Ended 1-on-1 instant calls (`call_sessions`, status = 'ended', duration_minutes > 0)
     *  2. Completed 1-on-1 booked slots (`slot_bookings`, status = 'completed', preferring positive actual_duration then deducted_minutes)
     *  3. Completed group Maqra'a attendances (`session_students`, non-null joined_at & left_at with left_at > joined_at)
     *
     * Excludes cancelled, rejected, missed, ongoing/ringing, and 0-minute records.
     * Completely isolated from package purchases, gifts, refunds, and expirations.
     */
    public function getLearningMinutes(User|int $student): int
    {
        return $this->getStats($student)['learning_minutes'];
    }

    /**
     * Compute all canonical learning & balance statistics for a student in minimal indexed queries.
     *
     * @return array{
     *     learning_minutes: int,
     *     used_minutes: int,
     *     call_minutes: int,
     *     booking_minutes: int,
     *     maqraa_minutes: int,
     *     hours: int,
     *     minutes: int,
     *     formatted: string,
     *     calls_count: int,
     *     slots_count: int,
     *     sessions_count: int,
     *     remaining_minutes: int
     * }
     */
    public function getStats(User|int $student): array
    {
        $user = $student instanceof User ? $student : User::find($student);
        $userId = $student instanceof User ? (int) $student->id : (int) $student;

        // 1. Ended instant private calls (exclude cancelled, rejected, missed, initiated, ongoing, 0-minute)
        $callsCount = 0;
        $callMinutes = 0;
        if (Schema::hasTable('call_sessions')) {
            $callsData = DB::table('call_sessions')
                ->where('student_id', $userId)
                ->where('status', 'ended')
                ->where('duration_minutes', '>', 0)
                ->selectRaw('COUNT(id) as calls_count, COALESCE(SUM(duration_minutes), 0) as total_minutes')
                ->first();

            $callsCount = (int) ($callsData->calls_count ?? 0);
            $callMinutes = max(0, (int) ($callsData->total_minutes ?? 0));
        }

        // 2. Booked 1-on-1 slots (only status = 'completed' counts toward learning minutes)
        $slotsCount = 0;
        $bookingMinutes = 0;
        if (Schema::hasTable('slot_bookings')) {
            $slotsCount = (int) DB::table('slot_bookings')
                ->where('user_id', $userId)
                ->whereNotIn('status', ['cancelled', 'missed'])
                ->count();

            $hasActualDuration = Schema::hasColumn('slot_bookings', 'actual_duration');
            $durationExpr = $hasActualDuration
                ? 'COALESCE(SUM(CASE WHEN COALESCE(actual_duration, 0) > 0 THEN actual_duration WHEN COALESCE(deducted_minutes, 0) > 0 THEN deducted_minutes ELSE 0 END), 0)'
                : 'COALESCE(SUM(CASE WHEN COALESCE(deducted_minutes, 0) > 0 THEN deducted_minutes ELSE 0 END), 0)';

            $bookingMinutes = max(0, (int) DB::table('slot_bookings')
                ->where('user_id', $userId)
                ->where('status', 'completed')
                ->selectRaw("{$durationExpr} as total_minutes")
                ->value('total_minutes'));
        }

        // 3. Group Maqra'a / Recitation sessions (distinct attended sessions count + completed attendance minutes)
        $sessionsCount = 0;
        $maqraaMinutes = 0;
        if (Schema::hasTable('session_students')) {
            try {
                $sessionsCount = (int) DB::table('session_students')
                    ->where('user_id', $userId)
                    ->distinct()
                    ->count('recitation_session_id');

                $completedAttendances = DB::table('session_students')
                    ->where('user_id', $userId)
                    ->whereNotNull('joined_at')
                    ->whereNotNull('left_at')
                    ->get(['joined_at', 'left_at']);

                $totalAttendanceSeconds = 0;
                foreach ($completedAttendances as $row) {
                    $joined = Carbon::parse($row->joined_at);
                    $left = Carbon::parse($row->left_at);
                    $diff = $joined->diffInSeconds($left, false);
                    if ($diff > 0) {
                        $totalAttendanceSeconds += $diff;
                    }
                }

                $maqraaMinutes = (int) floor($totalAttendanceSeconds / 60);
            } catch (\Throwable $e) {
                Log::warning('StudentLearningStatsService - Maqraa stats error', [
                    'user_id' => $userId,
                    'error' => $e->getMessage(),
                ]);
                $sessionsCount = 0;
                $maqraaMinutes = 0;
            }
        }

        $usedMinutes = $callMinutes + $bookingMinutes;
        $learningMinutes = $callMinutes + $bookingMinutes + $maqraaMinutes;
        $hours = (int) floor($learningMinutes / 60);
        $minutes = $learningMinutes % 60;
        $remainingMinutes = $this->getRemainingMinutes($user, $userId);

        return [
            'learning_minutes' => $learningMinutes,
            'used_minutes' => $usedMinutes,
            'call_minutes' => $callMinutes,
            'booking_minutes' => $bookingMinutes,
            'maqraa_minutes' => $maqraaMinutes,
            'hours' => $hours,
            'minutes' => $minutes,
            'formatted' => "{$hours} ساعة و {$minutes} دقيقة",
            'calls_count' => $callsCount,
            'slots_count' => $slotsCount,
            'sessions_count' => $sessionsCount,
            'remaining_minutes' => $remainingMinutes,
        ];
    }

    /**
     * Canonical available remaining minutes across active, unexpired, valid-or-free packages
     * for the student and their account owner (if dependent).
     */
    public function getRemainingMinutes(?User $user, ?int $fallbackUserId = null): int
    {
        if (! Schema::hasTable('user_packages')) {
            return 0;
        }

        $userId = $user ? (int) $user->id : (int) ($fallbackUserId ?? 0);
        if ($userId <= 0) {
            return 0;
        }

        $ownerId = $user && $user->accountOwner() ? (int) $user->accountOwner()->id : $userId;
        $userIds = array_values(array_unique([$userId, $ownerId]));
        $now = Carbon::now();

        $query = UserPackage::query()
            ->whereIn('user_id', $userIds)
            ->currentlyActive($now)
            ->where('remaining_minutes', '>', 0);

        if (Schema::hasTable('packages')) {
            $query->validOrFree();
        }

        return (int) UserPackage::normalizeNumber($query->sum('remaining_minutes'));
    }
}

