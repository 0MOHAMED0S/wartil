<?php

namespace App\Services;

use App\Models\DailyFreeMinuteLog;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserDeviceToken;
use App\Models\UserPackage;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class DailyFreeMinutesService
{
    public const TARGET_ALL_STUDENTS = 'all_students';

    public const TARGET_NEW_STUDENTS = 'new_students';

    public const TARGET_EXISTING_STUDENTS = 'existing_students';

    public const TARGET_DEPENDENTS_ONLY = 'dependents_only';

    public const TARGET_MAIN_ACCOUNTS_ONLY = 'main_accounts_only';

    public const TARGET_WITHOUT_PAID_PACKAGE = 'without_paid_package';

    public const DEFAULT_RENEWAL_TIME = '00:00';

    public const DEFAULT_AMOUNT = 10;

    public const DEFAULT_NEW_STUDENT_DAYS = 7;

    public const DEFAULT_ACTIVE_DAYS = [0, 1, 2, 3, 4, 5, 6];

    public const DEFAULT_NOTIFY_TITLE = 'تم تجديد دقائقك المجانية اليومية 🎁';

    public const DEFAULT_NOTIFY_BODY = 'أُضيفت {minutes} دقائق مجانية جديدة إلى رصيدك اليوم. استثمرها في تلاوتك قبل انتهاء اليوم!';

    public const NOTIFICATION_TYPE = 'daily_free_minutes';

    public const RENEWAL_LOCK_KEY = 'wartil:daily_free_minutes:renew';

    /**
     * All supported target audience options with clear Arabic labels.
     *
     * @return array<string, string>
     */
    public function targetAudienceOptions(): array
    {
        return [
            self::TARGET_ALL_STUDENTS => 'جميع الطلاب (الحاليون والجدد)',
            self::TARGET_NEW_STUDENTS => 'الطلاب الجدد فقط',
            self::TARGET_EXISTING_STUDENTS => 'الطلاب القدامى فقط',
            self::TARGET_DEPENDENTS_ONLY => 'الحسابات التابعة فقط (Dependents)',
            self::TARGET_MAIN_ACCOUNTS_ONLY => 'الحسابات الأساسية فقط (بدون التابعين)',
            self::TARGET_WITHOUT_PAID_PACKAGE => 'الطلاب بدون باقة مدفوعة نشطة',
        ];
    }

    /**
     * Allowed target audience keys.
     *
     * @return list<string>
     */
    public function allowedTargetAudiences(): array
    {
        return array_keys($this->targetAudienceOptions());
    }

    /**
     * Human-readable Arabic label for a target audience key.
     */
    public function targetAudienceLabel(?string $target): string
    {
        $options = $this->targetAudienceOptions();
        $key = (string) ($target ?? self::TARGET_ALL_STUDENTS);

        return $options[$key] ?? $options[self::TARGET_ALL_STUDENTS];
    }

    /**
     * Day-of-week options matching Carbon::dayOfWeek (0 = Sunday .. 6 = Saturday),
     * ordered naturally for Arabic UI starting with Saturday.
     *
     * @return array<int, string>
     */
    public function weekDayOptions(): array
    {
        return [
            6 => 'السبت',
            0 => 'الأحد',
            1 => 'الاثنين',
            2 => 'الثلاثاء',
            3 => 'الأربعاء',
            4 => 'الخميس',
            5 => 'الجمعة',
        ];
    }

    /**
     * Normalize active days array into unique sorted ints [0..6].
     *
     * @return list<int>
     */
    public function normalizeActiveDays(mixed $raw): array
    {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : null;
        }

        if (! is_array($raw) || $raw === []) {
            return self::DEFAULT_ACTIVE_DAYS;
        }

        $normalized = [];
        foreach ($raw as $day) {
            if (is_numeric($day)) {
                $intDay = (int) $day;
                if ($intDay >= 0 && $intDay <= 6) {
                    $normalized[$intDay] = $intDay;
                }
            }
        }

        if ($normalized === []) {
            return self::DEFAULT_ACTIVE_DAYS;
        }

        sort($normalized);

        return array_values($normalized);
    }

    /**
     * Determine whether renewal is active on the given Carbon date's dayOfWeek.
     */
    public function isDayActive(Carbon $now, mixed $rawActiveDays): bool
    {
        $activeDays = $this->normalizeActiveDays($rawActiveDays);

        return in_array((int) $now->dayOfWeek, $activeDays, true);
    }

    /**
     * Normalize a target key to one of the supported target segments.
     */
    public function normalizeTargetAudience(?string $target): string
    {
        $key = trim((string) $target);

        return in_array($key, $this->allowedTargetAudiences(), true)
            ? $key
            : self::TARGET_ALL_STUDENTS;
    }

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
     * Resolve notification title with clean Arabic default.
     */
    public function resolveNotificationTitle(?Setting $setting): string
    {
        $custom = trim((string) ($setting?->daily_free_minutes_notify_title ?? ''));

        return $custom !== '' ? $custom : self::DEFAULT_NOTIFY_TITLE;
    }

    /**
     * Resolve notification body with `{minutes}` placeholder replacement & clean Arabic default.
     */
    public function resolveNotificationBody(?Setting $setting, int $minutes): string
    {
        $custom = trim((string) ($setting?->daily_free_minutes_notify_body ?? ''));
        $template = $custom !== '' ? $custom : self::DEFAULT_NOTIFY_BODY;

        return str_replace('{minutes}', (string) $minutes, $template);
    }

    /**
     * Check whether the core schema supports daily free minutes safely.
     */
    public function isSchemaReady(): bool
    {
        return Schema::hasTable('settings')
            && Schema::hasTable('user_packages')
            && Schema::hasColumn('settings', 'daily_free_minutes_enabled')
            && Schema::hasColumn('user_packages', 'is_daily_gift');
    }

    /**
     * Execute scheduled daily renewal if enabled, active day, due, and not yet executed for this cycle.
     *
     * @return array{
     *     status: string,
     *     cycle_date: ?string,
     *     expired_count: int,
     *     granted_count: int,
     *     total_minutes_granted: int,
     *     notified_count: int,
     *     next_renewal_at: ?string
     * }
     */
    public function renewIfDue(
        bool $force = false,
        ?Carbon $now = null,
        string $triggerType = DailyFreeMinuteLog::TRIGGER_SCHEDULED,
        ?int $executedBy = null
    ): array {
        $now ??= Carbon::now();

        if (! $this->isSchemaReady()) {
            return $this->emptyResult('schema_not_ready');
        }

        $lock = Cache::lock(self::RENEWAL_LOCK_KEY, 120);
        if (! $lock->get()) {
            return $this->emptyResult('locked');
        }

        try {
            $txResult = DB::transaction(function () use ($force, $now, $triggerType) {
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

                if (! $force) {
                    if ($now->lessThan($todayRenewal)) {
                        return ['status' => 'not_due'];
                    }

                    if (! $this->isDayActive($now, $setting->daily_free_minutes_active_days ?? null)) {
                        return [
                            'status' => 'inactive_day',
                            'cycle_date' => $now->toDateString(),
                        ];
                    }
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

                $target = $this->normalizeTargetAudience($setting->daily_free_minutes_target);
                $newStudentDays = max(1, (int) ($setting->daily_free_minutes_new_student_days ?? self::DEFAULT_NEW_STUDENT_DAYS));
                $rolloverEnabled = (bool) ($setting->daily_free_minutes_rollover_enabled ?? false);
                $rawMaxCap = $setting->daily_free_minutes_max_cap ?? null;
                $maxCap = ($rolloverEnabled && $rawMaxCap !== null && (int) $rawMaxCap > 0)
                    ? (int) $rawMaxCap
                    : null;

                $nextRenewalAt = $this->resolveNextRenewalAt($now, $renewalTime);

                // Claim cycle date atomically inside the transaction
                $setting->daily_free_minutes_last_renewed_for_date = $cycleDate;
                $setting->save();

                // Step 1: Collect active daily balances if rollover is enabled (BEFORE closing old rows)
                $carryOverBalances = [];
                if ($rolloverEnabled) {
                    $carryOverRows = UserPackage::query()
                        ->where('is_daily_gift', true)
                        ->whereIn('status', ['active', 'Active'])
                        ->where('remaining_minutes', '>', 0)
                        ->where(function ($q) use ($todayRenewal) {
                            $q->whereNull('expires_at')
                                ->orWhere('expires_at', '>=', $todayRenewal);
                        })
                        ->selectRaw('user_id, SUM(remaining_minutes) as carry_minutes')
                        ->groupBy('user_id')
                        ->get();

                    foreach ($carryOverRows as $row) {
                        $carryOverBalances[(int) $row->user_id] = max(0, (int) round((float) $row->carry_minutes));
                    }

                    // Mark rolled-over rows as exhausted (remaining = 0) so expired_unused_minutes stays exact
                    $expiredCount = UserPackage::query()
                        ->where('is_daily_gift', true)
                        ->whereIn('status', ['active', 'Active'])
                        ->update([
                            'remaining_minutes' => 0,
                            'status' => 'exhausted',
                            'expires_at' => $now,
                            'updated_at' => $now,
                        ]);
                } else {
                    // Strict No-Rollover Reset — preserve remaining_minutes on expired rows for analytics
                    $expiredCount = $this->expireActiveDailyGrantsInternal($now);
                }

                // Step 2: Memory-safe chunked grant for all eligible students matching target segment
                $grantedCount = 0;
                $totalMinutesGranted = 0;
                $grantedUserIds = [];

                $this->eligibleStudentsQueryForTarget($target, $newStudentDays, $now)
                    ->chunkById(200, function ($students) use (
                        $amount,
                        $rolloverEnabled,
                        $maxCap,
                        $carryOverBalances,
                        $nextRenewalAt,
                        $now,
                        &$grantedCount,
                        &$totalMinutesGranted,
                        &$grantedUserIds
                    ) {
                        $rows = [];
                        foreach ($students as $student) {
                            $uid = (int) $student->id;
                            $oldRemaining = $rolloverEnabled ? ($carryOverBalances[$uid] ?? 0) : 0;
                            $rawNewRemaining = $oldRemaining + $amount;
                            $newRemaining = ($rolloverEnabled && $maxCap !== null)
                                ? min($rawNewRemaining, $maxCap)
                                : $rawNewRemaining;

                            $deltaGranted = $rolloverEnabled
                                ? max(0, $newRemaining - $oldRemaining)
                                : $amount;

                            $rows[] = [
                                'user_id' => $uid,
                                'package_id' => null,
                                'remaining_minutes' => $newRemaining,
                                'expires_at' => $nextRenewalAt,
                                'status' => 'active',
                                'is_gift' => true,
                                'is_daily_gift' => true,
                                'created_at' => $now,
                                'updated_at' => $now,
                            ];

                            $grantedUserIds[] = $uid;
                            $totalMinutesGranted += $deltaGranted;
                        }

                        if ($rows !== []) {
                            UserPackage::query()->insert($rows);
                            $grantedCount += count($rows);
                        }
                    });

                return [
                    'status' => 'renewed',
                    'trigger_type' => $triggerType,
                    'cycle_date' => $cycleDate,
                    'target_audience' => $target,
                    'rollover_enabled' => $rolloverEnabled,
                    'max_cap' => $maxCap,
                    'expired_count' => $expiredCount,
                    'granted_count' => $grantedCount,
                    'total_minutes_granted' => $totalMinutesGranted,
                    'granted_user_ids' => $grantedUserIds,
                    'amount' => $amount,
                    'notify_enabled' => (bool) ($setting->daily_free_minutes_notify_enabled ?? true),
                    'notify_title' => $this->resolveNotificationTitle($setting),
                    'notify_body' => $this->resolveNotificationBody($setting, $amount),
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
                    (string) $txResult['next_renewal_at'],
                    (string) $txResult['notify_title'],
                    (string) $txResult['notify_body']
                );
            }

            // Step 4: Record durable cycle log
            $this->recordCycleLog([
                'cycle_date' => (string) $txResult['cycle_date'],
                'trigger_type' => (string) $txResult['trigger_type'],
                'target_audience' => (string) $txResult['target_audience'],
                'minutes_per_student' => (int) $txResult['amount'],
                'rollover_enabled' => (bool) $txResult['rollover_enabled'],
                'max_cap' => $txResult['max_cap'],
                'students_granted_count' => (int) $txResult['granted_count'],
                'total_minutes_granted' => (int) $txResult['total_minutes_granted'],
                'notifications_sent_count' => $notifiedCount,
                'status' => DailyFreeMinuteLog::STATUS_COMPLETED,
                'notes' => $txResult['rollover_enabled']
                    ? ($txResult['max_cap'] !== null
                        ? "تجديد مع الترحيل (حد أقصى {$txResult['max_cap']} دقيقة)"
                        : 'تجديد مع الترحيل بدون حد أقصى')
                    : 'تجديد بدون ترحيل (إعادة ضبط يومية)',
                'executed_by' => $executedBy,
            ]);

            return [
                'status' => 'renewed',
                'cycle_date' => (string) $txResult['cycle_date'],
                'expired_count' => (int) $txResult['expired_count'],
                'granted_count' => (int) $txResult['granted_count'],
                'total_minutes_granted' => (int) $txResult['total_minutes_granted'],
                'notified_count' => $notifiedCount,
                'next_renewal_at' => (string) $txResult['next_renewal_at'],
            ];
        } catch (\Throwable $e) {
            Log::error('DailyFreeMinutesService::renewIfDue failed', [
                'trigger_type' => $triggerType,
                'error' => $e->getMessage(),
            ]);

            $this->recordCycleLog([
                'cycle_date' => $now->toDateString(),
                'trigger_type' => $triggerType,
                'target_audience' => self::TARGET_ALL_STUDENTS,
                'minutes_per_student' => 0,
                'rollover_enabled' => false,
                'max_cap' => null,
                'students_granted_count' => 0,
                'total_minutes_granted' => 0,
                'notifications_sent_count' => 0,
                'status' => DailyFreeMinuteLog::STATUS_FAILED,
                'notes' => $e->getMessage(),
                'executed_by' => $executedBy,
            ]);

            throw $e;
        } finally {
            $lock->release();
        }
    }

    /**
     * Immediately grant the current daily cycle when admin toggles the feature from OFF to ON.
     *
     * @return array<string, mixed>
     */
    public function grantCurrentCycleOnEnable(Setting $setting, ?Carbon $now = null, ?int $executedBy = null): array
    {
        $now ??= Carbon::now();

        if (! $this->isSchemaReady() || ! $setting->daily_free_minutes_enabled) {
            return $this->emptyResult('disabled');
        }

        return $this->renewIfDue(true, $now, DailyFreeMinuteLog::TRIGGER_ADMIN_TOGGLE_ON, $executedBy);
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
     * Grant today's daily free minutes to a newly registered student (respecting target audience,
     * active days, and remaining completely independent from the one-time Welcome Trial Gift).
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

        if (! $this->isDayActive($now, $setting->daily_free_minutes_active_days ?? null)) {
            return null;
        }

        $target = $this->normalizeTargetAudience($setting->daily_free_minutes_target);
        $newStudentDays = max(1, (int) ($setting->daily_free_minutes_new_student_days ?? self::DEFAULT_NEW_STUDENT_DAYS));

        if (! $this->isUserEligibleForTarget($user, $target, $newStudentDays, $now)) {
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

        $grant = UserPackage::query()->create([
            'user_id' => $user->id,
            'package_id' => null,
            'remaining_minutes' => $amount,
            'expires_at' => $nextRenewalAt,
            'status' => 'active',
            'is_gift' => true,
            'is_daily_gift' => true,
        ]);

        $this->recordCycleLog([
            'cycle_date' => $this->resolveCurrentCycleDate($now, $setting->daily_free_minutes_renewal_time),
            'trigger_type' => DailyFreeMinuteLog::TRIGGER_NEW_STUDENT,
            'target_audience' => $target,
            'minutes_per_student' => $amount,
            'rollover_enabled' => (bool) ($setting->daily_free_minutes_rollover_enabled ?? false),
            'max_cap' => $setting->daily_free_minutes_max_cap ?? null,
            'students_granted_count' => 1,
            'total_minutes_granted' => $amount,
            'notifications_sent_count' => 0,
            'status' => DailyFreeMinuteLog::STATUS_COMPLETED,
            'notes' => "منح فوري للطالب الجديد: {$user->name}",
            'executed_by' => null,
        ]);

        return $grant;
    }

    /**
     * Check whether a specific student user matches the configured target audience segment.
     */
    public function isUserEligibleForTarget(
        User $user,
        string $target,
        int $newStudentDays = self::DEFAULT_NEW_STUDENT_DAYS,
        ?Carbon $now = null
    ): bool {
        if ($user->role !== 'student') {
            return false;
        }

        $now ??= Carbon::now();
        $cutoff = $now->copy()->subDays(max(1, $newStudentDays));
        $createdAt = $user->created_at ? Carbon::parse($user->created_at) : $now;

        return match ($this->normalizeTargetAudience($target)) {
            self::TARGET_ALL_STUDENTS => true,
            self::TARGET_NEW_STUDENTS => $createdAt->greaterThanOrEqualTo($cutoff),
            self::TARGET_EXISTING_STUDENTS => $createdAt->lessThan($cutoff),
            self::TARGET_DEPENDENTS_ONLY => $user->parent_id !== null,
            self::TARGET_MAIN_ACCOUNTS_ONLY => $user->parent_id === null,
            self::TARGET_WITHOUT_PAID_PACKAGE => ! $this->hasActivePaidPackage($user->id, $now),
        };
    }

    /**
     * Count currently eligible students matching each of the 6 target segments (for live Admin preview).
     *
     * @return array<string, int>
     */
    public function getTargetAudienceCounts(int $newStudentDays = self::DEFAULT_NEW_STUDENT_DAYS, ?Carbon $now = null): array
    {
        $now ??= Carbon::now();
        $counts = [];

        if (! Schema::hasTable('users')) {
            foreach ($this->allowedTargetAudiences() as $key) {
                $counts[$key] = 0;
            }

            return $counts;
        }

        foreach ($this->allowedTargetAudiences() as $key) {
            $counts[$key] = (int) $this->eligibleStudentsQueryForTarget($key, $newStudentDays, $now)->count();
        }

        return $counts;
    }

    /**
     * Compute rich KPI stats & recent renewal logs for the existing Free Minutes Admin page.
     *
     * @return array{
     *     unique_beneficiaries_count: int,
     *     active_grants_count: int,
     *     total_remaining_minutes: int|float,
     *     total_grants_count: int,
     *     expired_grants_count: int,
     *     total_minutes_granted: int|float,
     *     today_minutes_granted: int|float,
     *     expired_unused_minutes: int|float,
     *     consumed_minutes: int|float,
     *     utilization_percent: float,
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
                'unique_beneficiaries_count' => 0,
                'active_grants_count' => 0,
                'total_remaining_minutes' => 0,
                'total_grants_count' => 0,
                'expired_grants_count' => 0,
                'total_minutes_granted' => 0,
                'today_minutes_granted' => 0,
                'expired_unused_minutes' => 0,
                'consumed_minutes' => 0,
                'utilization_percent' => 0.0,
                'last_renewed_for_date' => null,
                'next_renewal_at' => $nextRenewalAt->format('Y-m-d h:i A'),
            ];
        }

        $baseQuery = UserPackage::query()->where('is_daily_gift', true);
        $totalCount = (clone $baseQuery)->count();
        $uniqueBeneficiaries = (int) (clone $baseQuery)->distinct()->count('user_id');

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
        $activeRemaining = round((float) ($activeAgg->total_remaining ?? 0), 2);

        $expiredUnused = round((float) (clone $baseQuery)
            ->where(function ($q) use ($now) {
                $q->whereIn('status', ['expired', 'Expired'])
                    ->orWhere(function ($sub) use ($now) {
                        $sub->whereIn('status', ['active', 'Active'])
                            ->whereNotNull('expires_at')
                            ->where('expires_at', '<=', $now);
                    });
            })
            ->where('remaining_minutes', '>', 0)
            ->sum('remaining_minutes'), 2);

        $totalMinutesGranted = 0.0;
        $todayMinutesGranted = 0.0;

        if (Schema::hasTable('daily_free_minute_logs')) {
            $todayDate = $now->toDateString();
            $totalMinutesGranted = (float) DailyFreeMinuteLog::query()
                ->where('status', DailyFreeMinuteLog::STATUS_COMPLETED)
                ->sum('total_minutes_granted');

            $todayMinutesGranted = (float) DailyFreeMinuteLog::query()
                ->where('status', DailyFreeMinuteLog::STATUS_COMPLETED)
                ->where('cycle_date', $todayDate)
                ->sum('total_minutes_granted');
        }

        // Fallback if historical grants exist without log rows yet
        $configuredAmount = max(0, (int) ($setting->daily_free_minutes_amount ?? 0));
        if ($totalMinutesGranted <= 0 && $totalCount > 0) {
            $totalMinutesGranted = max($activeRemaining + $expiredUnused, $totalCount * $configuredAmount);
        }

        $consumedMinutes = max(0.0, round($totalMinutesGranted - $activeRemaining - $expiredUnused, 2));
        $utilizationPercent = $totalMinutesGranted > 0
            ? min(100.0, round(($consumedMinutes / $totalMinutesGranted) * 100, 1))
            : 0.0;

        return [
            'unique_beneficiaries_count' => $uniqueBeneficiaries,
            'active_grants_count' => $activeCount,
            'total_remaining_minutes' => UserPackage::normalizeNumber($activeRemaining),
            'total_grants_count' => $totalCount,
            'expired_grants_count' => max(0, $totalCount - $activeCount),
            'total_minutes_granted' => UserPackage::normalizeNumber(round($totalMinutesGranted, 2)),
            'today_minutes_granted' => UserPackage::normalizeNumber(round($todayMinutesGranted, 2)),
            'expired_unused_minutes' => UserPackage::normalizeNumber($expiredUnused),
            'consumed_minutes' => UserPackage::normalizeNumber($consumedMinutes),
            'utilization_percent' => $utilizationPercent,
            'last_renewed_for_date' => $setting->daily_free_minutes_last_renewed_for_date,
            'next_renewal_at' => $nextRenewalAt->format('Y-m-d h:i A'),
        ];
    }

    /**
     * Fetch the latest renewal cycle logs for display inside the Admin page.
     *
     * @return Collection<int, DailyFreeMinuteLog>
     */
    public function getRecentLogs(int $limit = 15): Collection
    {
        if (! Schema::hasTable('daily_free_minute_logs')) {
            return collect();
        }

        return DailyFreeMinuteLog::query()
            ->with('executedBy:id,name')
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    /**
     * Eligible non-deleted student query filtered by target audience segment.
     */
    public function eligibleStudentsQueryForTarget(
        string $target,
        int $newStudentDays = self::DEFAULT_NEW_STUDENT_DAYS,
        ?Carbon $now = null
    ): Builder {
        $now ??= Carbon::now();
        $cutoff = $now->copy()->subDays(max(1, $newStudentDays));

        $query = User::query()->where('role', 'student');

        if (Schema::hasTable('students') && Schema::hasColumn('students', 'deleted_at')) {
            $query->where(function (Builder $q) {
                $q->whereHas('student')
                    ->orWhereDoesntHave('student', fn ($sq) => $sq->withTrashed());
            });
        }

        $normalizedTarget = $this->normalizeTargetAudience($target);

        if ($normalizedTarget === self::TARGET_NEW_STUDENTS) {
            $query->where('created_at', '>=', $cutoff);
        } elseif ($normalizedTarget === self::TARGET_EXISTING_STUDENTS) {
            $query->where('created_at', '<', $cutoff);
        } elseif ($normalizedTarget === self::TARGET_DEPENDENTS_ONLY) {
            $query->whereNotNull('parent_id');
        } elseif ($normalizedTarget === self::TARGET_MAIN_ACCOUNTS_ONLY) {
            $query->whereNull('parent_id');
        } elseif ($normalizedTarget === self::TARGET_WITHOUT_PAID_PACKAGE && Schema::hasTable('user_packages')) {
            $query->whereDoesntHave('packages', function (Builder $pq) use ($now) {
                $pq->whereNotNull('package_id')
                    ->where('is_gift', false)
                    ->whereIn('status', ['active', 'Active'])
                    ->where('remaining_minutes', '>', 0)
                    ->where(function (Builder $exp) use ($now) {
                        $exp->whereNull('expires_at')
                            ->orWhere('expires_at', '>', $now);
                    });
            });
        }

        return $query;
    }

    private function hasActivePaidPackage(int $userId, Carbon $now): bool
    {
        if (! Schema::hasTable('user_packages')) {
            return false;
        }

        return UserPackage::query()
            ->where('user_id', $userId)
            ->whereNotNull('package_id')
            ->where('is_gift', false)
            ->whereIn('status', ['active', 'Active'])
            ->where('remaining_minutes', '>', 0)
            ->where(function (Builder $exp) use ($now) {
                $exp->whereNull('expires_at')
                    ->orWhere('expires_at', '>', $now);
            })
            ->exists();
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
     * Persist a renewal log row safely (fault-isolated).
     *
     * @param  array<string, mixed>  $attributes
     */
    private function recordCycleLog(array $attributes): void
    {
        if (! Schema::hasTable('daily_free_minute_logs')) {
            return;
        }

        try {
            DailyFreeMinuteLog::query()->create($attributes);
        } catch (\Throwable $e) {
            Log::warning('DailyFreeMinutesService::recordCycleLog failed (non-blocking)', [
                'error' => $e->getMessage(),
                'attributes' => $attributes,
            ]);
        }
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
        string $nextRenewalAt,
        string $title,
        string $body
    ): int {
        $hasReminderLogs = Schema::hasTable('notification_reminder_logs');
        $notificationCenter = app(NotificationCenterService::class);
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
     *     total_minutes_granted: int,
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
            'total_minutes_granted' => 0,
            'notified_count' => 0,
            'next_renewal_at' => null,
        ];
    }
}
