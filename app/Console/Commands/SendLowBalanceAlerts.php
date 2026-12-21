<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\UserDeviceToken;
use App\Models\UserPackage;
use App\Services\NotificationCenterService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class SendLowBalanceAlerts extends Command
{
    protected $signature = 'notifications:send-low-balance-alerts';

    protected $description = 'إرسال تنبيه انخفاض رصيد الدقائق للطلاب النشطين بحد أقصى مرة أسبوعياً';

    public function __construct(
        private readonly NotificationCenterService $notificationCenter
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $now = Carbon::now();
        $threshold = max(1, (int) config('fcm.low_balance_threshold', 10));
        $weekTag = $now->format('o-\WW');
        $recentCutoff = $now->copy()->subDays(30);
        $hasTokensTable = Schema::hasTable('user_device_tokens');

        $sentCount = 0;

        User::query()
            ->where('role', 'student')
            ->chunkById(200, function ($students) use ($now, $threshold, $weekTag, $recentCutoff, $hasTokensTable, &$sentCount) {
                $studentIds = $students->pluck('id')->all();
                if ($studentIds === []) {
                    return;
                }

                $balances = UserPackage::query()
                    ->whereIn('user_id', $studentIds)
                    ->whereIn('status', ['active', 'Active'])
                    ->where('remaining_minutes', '>', 0)
                    ->where(function ($q) use ($now) {
                        $q->where('expires_at', '>', $now)
                            ->orWhereNull('expires_at');
                    })
                    ->selectRaw('user_id, SUM(remaining_minutes) as total_minutes, MAX(updated_at) as latest_activity')
                    ->groupBy('user_id')
                    ->get()
                    ->keyBy('user_id');

                $activeTokenUserIds = $hasTokensTable
                    ? UserDeviceToken::query()
                        ->whereIn('user_id', $studentIds)
                        ->active()
                        ->pluck('user_id')
                        ->flip()
                    : collect();

                foreach ($students as $student) {
                    $row = $balances->get($student->id);
                    if (! $row) {
                        continue;
                    }

                    $remaining = (int) $row->total_minutes;
                    if ($remaining <= 0 || $remaining > $threshold) {
                        continue;
                    }

                    $hasActiveToken = $activeTokenUserIds->has($student->id);
                    $hasRecentActivity = ($student->updated_at && $student->updated_at->greaterThanOrEqualTo($recentCutoff))
                        || (! empty($row->latest_activity) && Carbon::parse($row->latest_activity)->greaterThanOrEqualTo($recentCutoff));

                    if (! $hasActiveToken && ! $hasRecentActivity) {
                        continue;
                    }

                    $reminderKey = "low_balance:student:{$student->id}:{$weekTag}";
                    if (! $this->notificationCenter->claimReminderKey($reminderKey, 'low_balance', $student->id)) {
                        continue;
                    }

                    $this->notificationCenter->notifyUser(
                        $student,
                        'low_balance',
                        'تنبيه انخفاض رصيد الدقائق ⏳',
                        "تنبيه الرصيد: تبقّى لديك {$remaining} دقيقة فقط. جدّد باقتك الآن لتواصل جلساتك بدون انقطاع.",
                        [
                            'target_id' => (string) $student->id,
                            'remaining_minutes' => $remaining,
                            'threshold' => $threshold,
                            'action_url' => 'wartil://packages',
                        ],
                        [
                            'channel_id' => 'wartil_finance',
                            'app_type' => UserDeviceToken::APP_STUDENT,
                        ]
                    );

                    $sentCount++;
                }
            });

        $this->info("Low balance alerts dispatched: {$sentCount} (threshold <= {$threshold} min, week {$weekTag}).");

        return self::SUCCESS;
    }
}

