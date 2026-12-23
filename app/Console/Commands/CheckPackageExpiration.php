<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Models\UserPackage;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class CheckPackageExpiration extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'packages:check-expired';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Change the status of expired packages to "expired" and update exhausted minutes';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $now = Carbon::now();

        // 1. Update packages that have passed their expiration date.
        //    When daily free minutes rollover is enabled, let daily-free-minutes:renew
        //    atomically close & carry over active daily gifts so no race condition loses minutes.
        $expireQuery = UserPackage::where('status', 'active')
            ->where('expires_at', '<', $now);

        if (Schema::hasColumn('user_packages', 'is_daily_gift')
            && Schema::hasTable('settings')
            && Schema::hasColumn('settings', 'daily_free_minutes_rollover_enabled')
            && (bool) Setting::query()->value('daily_free_minutes_rollover_enabled')) {
            $expireQuery->excludeDailyGifts();
        }

        $expired = $expireQuery->update(['status' => 'expired']);

        // 2. Update packages that have consumed all their minutes
        $exhausted = UserPackage::where('status', 'active')
            ->where('remaining_minutes', '<=', 0)
            ->update(['status' => 'exhausted']);

        $this->info("Successfully processed: $expired expired packages and $exhausted exhausted packages.");
    }
}
// php artisan packages:check-expired
