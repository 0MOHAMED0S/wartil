<?php

namespace App\Console\Commands;

use App\Services\PrivateCallLifecycleService;
use Illuminate\Console\Command;

class ExpireMissedCalls extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'calls:expire-missed';

    /**
     * The console command description.
     */
    protected $description = 'Mark unanswered initiated calls as missed after the ringing timeout';

    /**
     * Execute the console command.
     */
    public function handle(PrivateCallLifecycleService $lifecycleService): void
    {
        $expiredCount = $lifecycleService->expireStaleInitiatedCalls();
        $this->info("Expired {$expiredCount} unanswered call(s) as missed.");
    }
}

