<?php

namespace App\Console\Commands;

use App\Services\DailyFreeMinutesService;
use Illuminate\Console\Command;

class RenewDailyFreeMinutes extends Command
{
    protected $signature = 'daily-free-minutes:renew {--force : Execute the renewal cycle immediately regardless of scheduled time}';

    protected $description = 'تجديد الدقائق المجانية اليومية لجميع الطلاب النشطين (بدون ترحيل الدقائق غير المستخدمة)';

    public function __construct(
        private readonly DailyFreeMinutesService $dailyFreeMinutesService
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $force = (bool) $this->option('force');
        $result = $this->dailyFreeMinutesService->renewIfDue($force);

        match ($result['status']) {
            'renewed' => $this->info(
                "Daily free minutes renewed for {$result['cycle_date']}: "
                ."expired={$result['expired_count']}, granted={$result['granted_count']}, "
                ."minutes={$result['total_minutes_granted']}, notified={$result['notified_count']}."
            ),
            'already_renewed' => $this->line("Daily free minutes already renewed for cycle {$result['cycle_date']}."),
            'inactive_day' => $this->line("Daily free minutes renewal skipped — inactive day ({$result['cycle_date']})."),
            'not_due' => $this->line('Daily free minutes renewal is not due yet.'),
            'disabled' => $this->line('Daily free minutes feature is currently disabled.'),
            'locked' => $this->warn('Daily free minutes renewal is already running in another process.'),
            default => $this->warn("Daily free minutes renewal skipped (status={$result['status']})."),
        };

        return self::SUCCESS;
    }
}
