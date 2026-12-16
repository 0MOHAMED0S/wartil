<?php

namespace App\Jobs;

use App\Models\CallSession;
use App\Services\PrivateCallLifecycleService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class AutoEndCallOnMinuteLimit implements ShouldQueue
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
     * Terminate an ongoing private call once the student's available minutes are exhausted,
     * or reschedule if the student purchased additional minutes mid-call.
     */
    public function handle(PrivateCallLifecycleService $lifecycleService): void
    {
        $call = CallSession::with('teacher')->find($this->callId);

        if (! $call || ! in_array($call->status, ['ongoing', 'live'], true)) {
            return;
        }

        $availableMinutes = $lifecycleService->calculateTotalMinutes((int) $call->student_id);
        $allowedSeconds = max(0, $availableMinutes * 60);
        $elapsedSeconds = $call->started_at
            ? max(0, (int) floor($call->started_at->diffInSeconds(now(), false)))
            : 0;

        $remainingSeconds = $allowedSeconds - $elapsedSeconds;

        if ($remainingSeconds > 0) {
            // Student topped up minutes mid-call; reschedule for the new remaining balance
            if (config('queue.default') !== 'sync') {
                try {
                    self::dispatch($call->id)->delay(now()->addSeconds($remainingSeconds));
                } catch (\Throwable $e) {
                    Log::warning("Could not reschedule AutoEndCallOnMinuteLimit job for call {$call->id}: ".$e->getMessage());
                }
            }

            return;
        }

        // Run side effects (broadcasts + stop Agora recording) immediately inside the queue job
        $lifecycleService->terminateCall(
            $call,
            (int) $call->student_id,
            null,
            false,
            'balance_exhausted',
            false
        );
    }
}

