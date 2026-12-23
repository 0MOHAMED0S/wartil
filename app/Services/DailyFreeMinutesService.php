<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\User;
use App\Models\UserDeviceToken;
use App\Models\UserPackage;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class DailyFreeMinutesService
{
    public const TARGET_ALL_STUDENTS = 'all_students';

    public const DEFAULT_RENEWAL_TIME = '00:00';

    public const DEFAULT_AMOUNT = 10;

    public const NOTIFICATION_TYPE = 'daily_free_minutes';

    public const RENEWAL_LOCK_KEY = 'wartil:daily_free_minutes:renew';

    /**
     * Normalize a renewal time string to strict 24-hour "HH:MM" format.
     */
    public function normalizeRenewalTime(?string $time): string
    {
        $trimmed = trim((string) $time);
        if (preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $trimmed) === 1) {
            return $trimmed;
        }

        return self::DEFAULT_RENEWAL_TIME;
    }

    /**
     * Hourly renewal dropdown options in clear Arabic.
     *
     * @return array<string, string>
     */
    public function renewalTimeOptions(): array
    {
        $options = [];
        for ($hour = 0; $hour < 24; $hour++) {
            $value = sprintf('%02d:00', $hour);
            $options[$value] = $this->formatRenewalTimeOptionLabel($value);
        }

        return $options;
    }

    /**
     * Format an HH:MM string for the Admin dropdown.
     */
    public function formatRenewalTimeOptionLabel(string $time): string
    {
        $normalized = $this->normalizeRenewalTime($time);
        [$hour, $minute] = array_map('intval', explode(':', $normalized));

        if ($hour === 0 && $minute === 0) {
            return 'يوميًا، 12:00 منتصف الليل';
        }
        if ($hour === 12 && $minute === 0) {
            return 'يوميًا، 12:00 ظهرًا';
        }

        $displayHour = $hour % 12 === 0 ? 12 : $hour % 12;
        $period = $hour < 12 ? 'صباحًا' : 'مساءً';

        return sprintf('يوميًا، %02d:%02d %s', $displayHour, $minute, $period);
    }

    /**
     * Format an HH:MM string for the short student preview subtitle.
     */
    public function formatRenewalTimePreviewLabel(string $time): string
    {
        $normalized = $this->normalizeRenewalTime($time);
        [$hour, $minute] = array_map('intval', explode(':', $normalized));

        if ($hour === 0 && $minute === 0) {
            return 'منتصف الليل';
        }
        if ($hour === 12 && $minute === 0) {
            return 'الساعة 12:00 ظهرًا';
        }

        $displayHour = $hour % 12 === 0 ? 12 : $hour % 12;
        $period = $hour < 12 ? 'صباحًا' : 'مساءً';

        return sprintf('الساعة %02d:%02d %s', $displayHour, $minute, $period);
    }

    /**
     * Format daily minutes headline with proper Arabic singular/dual/plural phrasing.
     */
    public function formatArabicMinutesHeadline(int $amount): string
    {
        if ($amount <= 0) {
            return '0 دقيقة مجانية يوميًا';
        }
        if ($amount === 1) {
            return '1 دقيقة مجانية يوميًا';
        }
        if ($amount === 2) {
            return '2 دقيقتان مجانيتان يوميًا';
        }
        if ($amount <= 10) {
            return "{$amount} دقائق مجانية يوميًا";
        }

        return "{$amount} دقيقة مجانية يوميًا";
    }

    /**
     * Compute the next scheduled renewal timestamp strictly in the future relative to $now.
     */
    public function resolveNextRenewalAt(Carbon $now, ?string $renewalTime): Carbon
    {
        $normalized = $this->normalizeRenewalTime($renewalTime);
        [$hour, $minute] = array_map('intval', explode(':', $normalized));

        $todayRenewal = $now->copy()->setTime($hour, $minute, 0);

        return $now->greaterThanOrEqualTo($todayRenewal)
            ? $todayRenewal->copy()->addDay()
            : $todayRenewal;
    }

    /**
     * Resolve the active cycle date label (YYYY-MM-DD) for idempotency tracking.
     */
    public function resolveCurrentCycleDate(Carbon $now, ?string $renewalTime): string
    {
        $normalized = $this->normalizeRenewalTime($renewalTime);
        [$hour, $minute] = array_map('intval', explode(':', $normalized));

        $todayRenewal = $now->copy()->setTime($hour, $minute, 0);

        return $now->greaterThanOrEqualTo($todayRenewal)
            ? $now->toDateString()
            : $now->copy()->subDay()->toDateString();
    }

    /**
     * Check whether the schema supports daily free minutes safely.
     */
    public function isSchemaReady(): bool
    {
        return Schema::hasTable('settings')
            && Schema::hasTable('user_packages')
            && Schema::hasColumn('settings', 'daily_free_minutes_enabled')
            && Schema::hasColumn('user_packages', 'is_daily_gift');
    }

    /**
     * Execute scheduled daily renewal if enabled, due, and not yet executed for today's cycle.
     *
     * @return array{
     *     status: string,
     *     cycle_date: ?string,
     *     expired_count: int,
     *     granted_count: int,
     *     notified_count: int,
     *     next_renewal_at: ?string
     * }
     */
    public function renewIfDue(bool $force = false, ?Carbon $now = null): array
    {
        $now ??= Carbon::now();

        if (! $this->isSchemaReady()) {
            return $this->emptyResult('schema_not_ready');
        }

        $lock = Cache::lock(self::RENEWAL_LOCK_KEY, 120);
        if (! $lock->get()) {
            return $this->emptyResult('locked');
        }

        try {
            $txResult = DB::transaction(function () use ($force, $now) {
                $setting = Setting::query()->lockForUpdate()->first();
                if (! $setting || ! $setting->daily_free_minutes_enabled) {
                    return ['status' => 'disabled'];
                }

                $amount = (int) ($setting->daily_free_minutes_amount ?? 0);
                if ($amount <= 0) {
                    return ['status' => 'invalid_amount'];
                }

                $renewalTime = $this->normalizeRenewalTime($setting->daily_free_minutes_renewal_time);
                [$hour, $minute] = array_map('intval', explode(':', $renewalTime));
                $todayRenewal = $now->copy()->setTime($hour, $minute, 0);

                if (! $force && $now->lessThan($todayRenewal)) {
                    return ['status' => 'not_due'];
                }

                $cycleDate = $now->greaterThanOrEqualTo($todayRenewal)
                    ? $now->toDateString()
                    : $now->copy()->subDay()->toDateString();

                if (! $force && $setting->daily_free_minutes_last_renewed_for_date === $cycleDate) {
                    return [
                        'status' => 'already_renewed',
                        'cycle_date' => $cycleDate,
                    ];
                }

                $nextRenewalAt = $this->resolveNextRenewalAt($now, $renewalTime);

                // Claim cycle date atomically inside the transaction
                $setting->daily_free_minutes_last_renewed_for_date = $cycleDate;
                $setting->save();

                // Step 1: Strict No-Rollover Reset — expire ALL active previous daily grants
                $expiredCount = $this->expireActiveDailyGrantsInternal($now);

                // Step 2: Memory-safe chunked grant for all eligible active students
                $grantedCount = 0;
                $grantedUserIds = [];

                $this->eligibleStudentsQuery()->chunkById(200, function ($students) use (
                    $amount,
                    $nextRenewalAt,
                    $now,
                    &$grantedCount,
                    &$grantedUserIds
                ) {
                    $rows = [];
                    foreach ($students as $student) {
                        $rows[] = [
                            'user_id' => (int) $student->id,
                            'package_id' => null,
                            'remaining_minutes' => $amount,
                            'expires_at' => $nextRenewalAt,
                            'status' => 'active',
                            'is_gift' => true,
                            'is_daily_gift' => true,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                        $grantedUserIds[] = (int) $student->id;
                    }

                    if ($rows !== []) {
                        UserPackage::query()->insert($rows);
                        $grantedCount += count($rows);
                    }
                });

                return [
                    'status' => 'renewed',
                    'cycle_date' => $cycleDate,
                    'expired_count' => $expiredCount,
                    'granted_count' => $grantedCount,
                    'granted_user_ids' => $grantedUserIds,
                    'amount' => $amount,
                    'notify_enabled' => (bool) ($setting->daily_free_minutes_notify_enabled ?? true),
                    'next_renewal_at' => $nextRenewalAt->toDateTimeString(),
                ];
            });

            if ($txResult['status'] !== 'renewed') {
                return array_merge($this->emptyResult($txResult['status']), [
                    'cycle_date' => $txResult['cycle_date'] ?? null,
                ]);
            }

            // Step 3: Dispatch notifications strictly OUTSIDE the DB transaction (fault-isolated)
            $notifiedCount = 0;
            if (! empty($txResult['notify_enabled']) && ! empty($txResult['granted_user_ids'])) {
                $notifiedCount = $this->dispatchRenewalNotifications(
                    $txResult['granted_user_ids'],
                    (int) $txResult['amount'],
                    (string) $txResult['cycle_date'],
                    (string) $txResult['next_renewal_at']
                );
            }

            return [
                'status' => 'renewed',
                'cycle_date' => (string) $txResult['cycle_date'],
                'expired_count' => (int) $txResult['expired_count'],
                'granted_count' => (int) $txResult['granted_count'],
                'notified_count' => $notifiedCount,
                'next_renewal_at' => (string) $txResult['next_renewal_at'],
            ];
        } finally {
            $lock->release();
        }
    }

    /**
     * Immediately grant the current daily cycle when admin toggles the feature from OFF to ON.
     * Uses strict idempotency (never duplicates active grants or notifications for the same cycle).
     *
     * @return array<string, mixed>
     */
    public function grantCurrentCycleOnEnable(Setting $setting, ?Carbon $now = null): array
    {
        $now ??= Carbon::now();

        if (! $this->isSchemaReady() || ! $setting->daily_free_minutes_enabled) {
            return $this->emptyResult('disabled');
        }

        // Force a clean reset of active daily rows while reminder-key dedup blocks duplicate notifications.
        return $this->renewIfDue(true, $now);
    }

    /**
     * Immediately expire all currently active daily free minute grants without touching
     * paid subscriptions or welcome trial gifts.
     */
    public function deactivateAllActiveGrants(?Carbon $now = null): int
    {
        $now ??= Carbon::now();

        if (! $this->isSchemaReady()) {
            return 0;
        }

        return DB::transaction(function () use ($now) {
            return $this->expireActiveDailyGrantsInternal($now);
        });
    }

    /**
     * Grant today's daily free minutes to a newly registered student (completely independent
     * from the one-time Welcome Trial Gift).
     */
    public function grantToNewStudent(User $user, ?Carbon $now = null): ?UserPackage
    {
        $now ??= Carbon::now();

        if ($user->role !== 'student' || ! $this->isSchemaReady()) {
            return null;
        }

        $setting = Setting::query()->first();
        if (! $setting || ! $setting->daily_free_minutes_enabled) {
            return null;
        }

        $amount = (int) ($setting->daily_free_minutes_amount ?? 0);
        if ($amount <= 0) {
            return null;
        }

        // Prevent duplicate active daily grant for the same student
        $alreadyActive = UserPackage::query()
            ->where('user_id', $user->id)
            ->where('is_daily_gift', true)
            ->whereIn('status', ['active', 'Active'])
            ->where(function ($q) use ($now) {
                $q->whereNull('expires_at')
                    ->orWhere('expires_at', '>', $now);
            })
            ->exists();

        if ($alreadyActive) {
            return null;
        }

        $nextRenewalAt = $this->resolveNextRenewalAt($now, $setting->daily_free_minutes_renewal_time);

        return UserPackage::query()->create([
            'user_id' => $user->id,
            'package_id' => null,
            'remaining_minutes' => $amount,
            'expires_at' => $nextRenewalAt,
            'status' => 'active',
            'is_gift' => true,
            'is_daily_gift' => true,
        ]);
    }

    /**
     * Compute live KPI stats for the Daily Free Minutes section on the Admin page.
     *
     * @return array{
     *     active_grants_count: int,
     *     total_remaining_minutes: int|float,
     *     total_grants_count: int,
     *     expired_grants_count: int,
     *     last_renewed_for_date: ?string,
     *     next_renewal_at: string
     * }
     */
    public function getAdminStats(Setting $setting, ?Carbon $now = null): array
    {
        $now ??= Carbon::now();
        $nextRenewalAt = $this->resolveNextRenewalAt($now, $setting->daily_free_minutes_renewal_time);

        if (! $this->isSchemaReady()) {
            return [
                'active_grants_count' => 0,
                'total_remaining_minutes' => 0,
                'total_grants_count' => 0,
                'expired_grants_count' => 0,
                'last_renewed_for_date' => null,
                'next_renewal_at' => $nextRenewalAt->format('Y-m-d h:i A'),
            ];
        }

        $baseQuery = UserPackage::query()->where('is_daily_gift', true);
        $totalCount = (clone $baseQuery)->count();

        $activeAgg = (clone $baseQuery)
            ->whereIn('status', ['active', 'Active'])
            ->where('remaining_minutes', '>', 0)
            ->where(function ($q) use ($now) {
                $q->whereNull('expires_at')
                    ->orWhere('expires_at', '>', $now);
            })
            ->selectRaw('COUNT(*) as active_count, COALESCE(SUM(remaining_minutes), 0) as total_remaining')
            ->first();

        $activeCount = (int) ($activeAgg->active_count ?? 0);
        $remaining = UserPackage::normalizeNumber(round((float) ($activeAgg->total_remaining ?? 0), 2));

        return [
            'active_grants_count' => $activeCount,
            'total_remaining_minutes' => $remaining,
            'total_grants_count' => $totalCount,
            'expired_grants_count' => max(0, $totalCount - $activeCount),
            'last_renewed_for_date' => $setting->daily_free_minutes_last_renewed_for_date,
            'next_renewal_at' => $nextRenewalAt->format('Y-m-d h:i A'),
        ];
    }

    /**
     * Expire all currently active daily gift rows (never touches paid or welcome packages).
     */
    private function expireActiveDailyGrantsInternal(Carbon $now): int
    {
        return UserPackage::query()
            ->where('is_daily_gift', true)
            ->whereIn('status', ['active', 'Active'])
            ->update([
                'status' => 'expired',
                'expires_at' => $now,
                'updated_at' => $now,
            ]);
    }

    /**
     * Eligible non-deleted student query (excludes teachers, admins, supervisors, and trashed profiles).
     */
    private function eligibleStudentsQuery()
    {
        $query = User::query()->where('role', 'student');

        if (Schema::hasTable('students') && Schema::hasColumn('students', 'deleted_at')) {
            $query->where(function ($q) {
                $q->whereHas('student')
                    ->orWhereDoesntHave('student', fn ($sq) => $sq->withTrashed());
            });
        }

        return $query;
    }

    /**
     * Dispatch renewal notifications with strict per-student idempotency & exception isolation.
     *
     * @param  array<int, int>  $userIds
     */
    private function dispatchRenewalNotifications(
        array $userIds,
        int $amount,
        string $cycleDate,
        string $nextRenewalAt
    ): int {
        $hasReminderLogs = Schema::hasTable('notification_reminder_logs');
        $notificationCenter = app(NotificationCenterService::class);
        $title = 'تم تجديد دقائقك المجانية اليومية 🎁';
        $body = "أُضيفت {$amount} دقائق مجانية جديدة إلى رصيدك اليوم. استثمرها في تلاوتك قبل انتهاء اليوم!";
        $notifiedCount = 0;

        foreach (array_chunk($userIds, 200) as $idChunk) {
            $users = User::query()->whereIn('id', $idChunk)->get();

            foreach ($users as $student) {
                try {
                    if ($hasReminderLogs) {
                        $reminderKey = "daily_free_minutes:student:{$student->id}:{$cycleDate}";
                        if (! $notificationCenter->claimReminderKey($reminderKey, self::NOTIFICATION_TYPE, $student->id)) {
                            continue;
                        }
                    }

                    $notificationCenter->notifyUser(
                        $student,
                        self::NOTIFICATION_TYPE,
                        $title,
                        $body,
                        [
                            'target_id' => (string) $student->id,
                            'minutes' => $amount,
                            'cycle_date' => $cycleDate,
                            'expires_at' => $nextRenewalAt,
                            'source' => 'daily_free_minutes',
                            'action_url' => 'wartil://wallet',
                        ],
                        [
                            'channel_id' => 'wartil_finance',
                            'app_type' => UserDeviceToken::APP_STUDENT,
                        ]
                    );

                    $notifiedCount++;
                } catch (\Throwable $e) {
                    Log::warning('DailyFreeMinutesService notification error (non-blocking)', [
                        'user_id' => $student->id,
                        'cycle_date' => $cycleDate,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        return $notifiedCount;
    }

    /**
     * @return array{
     *     status: string,
     *     cycle_date: ?string,
     *     expired_count: int,
     *     granted_count: int,
     *     notified_count: int,
     *     next_renewal_at: ?string
     * }
     */
    private function emptyResult(string $status): array
    {
        return [
            'status' => $status,
            'cycle_date' => null,
            'expired_count' => 0,
            'granted_count' => 0,
            'notified_count' => 0,
            'next_renewal_at' => null,
        ];
    }
}
