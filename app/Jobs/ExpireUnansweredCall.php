<?php

namespace App\Jobs;

use App\Models\CallSession;
use App\Services\PrivateCallLifecycleService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ExpireUnansweredCall implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $callId;

    /**
     * Create a new job instance.
     */
    public function __construct(int $callId)
    {
        $this->callId = $callId;
    }

    /**
     * Mark the call as missed if it is still awaiting teacher answer.
     */
    public function handle(PrivateCallLifecycleService $lifecycleService): void
    {
        $call = CallSession::find($this->callId);
        if (!$call || $call->status !== 'initiated') {
            return;
        }

        $lifecycleService->terminateCall($call, null, 'missed', true);
    }
}

