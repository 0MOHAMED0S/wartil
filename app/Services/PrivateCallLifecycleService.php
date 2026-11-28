<?php

namespace App\Services;

use App\Events\CallStatusUpdated;
use App\Events\TeacherCallEnded;
use App\Models\CallSession;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Models\UserPackage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PrivateCallLifecycleService
{
    public const RINGING_TIMEOUT_SECONDS = 35;

    public const TERMINAL_STATUSES = [
        'ended',
        'cancelled',
        'rejected',
        'missed',
    ];

    public const ALL_STATUSES = [
        'initiated',
        'ongoing',
        'ended',
        'cancelled',
        'rejected',
        'missed',
    ];

    protected AgoraService $agoraService;

    public function __construct(AgoraService $agoraService)
    {
        $this->agoraService = $agoraService;
    }

    /**
     * Fetch active minute packages for a student (including account owner packages).
     */
    public function getActivePackages(int $userId, bool $lockForUpdate = false)
    {
        $ownerId = User::find($userId)?->accountOwner()->id ?? $userId;
        $userIds = array_unique([$userId, $ownerId]);

        $query = UserPackage::whereIn('user_id', $userIds)
            ->where('status', 'active')
            ->where('remaining_minutes', '>', 0)
            ->where(function ($q) {
                $q->where('expires_at', '>', now())
                    ->orWhereNull('expires_at');
            })
            // Prioritize dependent's own packages, then the parent's
            ->orderByRaw("CASE WHEN user_id = {$userId} THEN 1 ELSE 2 END")
            ->orderByRaw('expires_at IS NULL ASC, expires_at ASC');

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->get();
    }

    /**
     * Calculate remaining available minutes for a student (including account owner packages).
     */
    public function calculateTotalMinutes(int $userId): int
    {
        $ownerId = User::find($userId)?->accountOwner()->id ?? $userId;
        $userIds = array_unique([$userId, $ownerId]);

        return (int) UserPackage::whereIn('user_id', $userIds)
            ->whereIn('status', ['active', 'Active'])
            ->where('remaining_minutes', '>', 0)
            ->where(function ($q) {
                $q->where('expires_at', '>', now())
                    ->orWhereNull('expires_at');
            })
            ->sum('remaining_minutes');
    }

    /**
     * Idempotently terminate a call session (ended, cancelled, rejected, or missed),
     * deduct minutes if it was ongoing, stop Agora recording, and broadcast to both parties.
     *
     * @return array{already_terminated: bool, call: CallSession, duration_minutes: int}
     */
    public function terminateCall(
        CallSession $call,
        ?int $actorUserId = null,
        ?string $forcedStatus = null,
        bool $onlyIfInitiated = false
    ): array {
        if ($this->isTerminalStatus($call->status) || ($onlyIfInitiated && $call->status !== 'initiated')) {
            return [
                'already_terminated' => true,
                'call'               => $call,
                'duration_minutes'   => (int) $call->duration_minutes,
            ];
        }

        $now = now();
        $durationMinutes = 0;
        if (in_array($call->status, ['ongoing', 'live'], true) && $call->started_at) {
            $durationSeconds = $call->started_at->diffInSeconds($now);
            $durationMinutes = (int) ceil($durationSeconds / 60);
        }

        $recordingUrl = $this->stopRecordingIfActive($call, $durationMinutes > 0);

        $outcome = DB::transaction(function () use ($call, $actorUserId, $forcedStatus, $onlyIfInitiated, $now, $recordingUrl) {
            $lockedCall = CallSession::with('teacher')->whereKey($call->id)->lockForUpdate()->firstOrFail();

            if ($this->isTerminalStatus($lockedCall->status) || ($onlyIfInitiated && $lockedCall->status !== 'initiated')) {
                return [
                    'already_terminated' => true,
                    'call'               => $lockedCall,
                    'duration_minutes'   => (int) $lockedCall->duration_minutes,
                ];
            }

            $lockedDurationMinutes = 0;
            if (in_array($lockedCall->status, ['ongoing', 'live'], true) && $lockedCall->started_at) {
                $durationSeconds = $lockedCall->started_at->diffInSeconds($now);
                $lockedDurationMinutes = (int) ceil($durationSeconds / 60);
            }

            $newStatus = $this->resolveTerminalStatus($lockedCall, $actorUserId, $forcedStatus);
            $actualDeduction = 0;
            $studentRegion = null;
            $teacherEarnings = 0;

            if ($lockedDurationMinutes > 0) {
                $activePackages = $this->getActivePackages((int) $lockedCall->student_id, true);
                $totalAvailableMinutes = $activePackages->sum('remaining_minutes');
                $actualDeduction = (int) min($lockedDurationMinutes, $totalAvailableMinutes);

                $minutesLeftToDeduct = $actualDeduction;
                foreach ($activePackages as $package) {
                    if ($minutesLeftToDeduct <= 0) {
                        break;
                    }

                    $deductFromThisPackage = min($package->remaining_minutes, $minutesLeftToDeduct);
                    $package->remaining_minutes -= $deductFromThisPackage;
                    $minutesLeftToDeduct -= $deductFromThisPackage;

                    if ($package->remaining_minutes <= 0) {
                        $package->remaining_minutes = 0;
                        $package->status = 'exhausted';
                    }
                    $package->save();
                }

                $teacher = Teacher::find($lockedCall->teacher_id);
                if ($teacher) {
                    $teacher->increment('minutes', $actualDeduction);
                    $student = Student::where('user_id', $lockedCall->student_id)->first();
                    if ($student) {
                        $earningsData = app(PricingEngineService::class)->processSessionEarnings(
                            $teacher,
                            $student,
                            $actualDeduction
                        );
                        $studentRegion = $earningsData['region'];
                        $teacherEarnings = $earningsData['earnings'];
                    }
                }
            }

            $lockedCall->update([
                'ended_at'         => $now,
                'duration_minutes' => $actualDeduction,
                'status'           => $newStatus,
                'recording_url'    => $recordingUrl ?? $lockedCall->recording_url,
                'student_region'   => $studentRegion,
                'teacher_earnings' => $teacherEarnings,
            ]);

            return [
                'already_terminated' => false,
                'call'               => $lockedCall->fresh(['teacher']),
                'duration_minutes'   => $actualDeduction,
            ];
        });

        if (!$outcome['already_terminated']) {
            $this->broadcastTerminalEvents($outcome['call'], $outcome['duration_minutes']);
        }

        return $outcome;
    }

    /**
     * Expire a single call if it is still initiated beyond the ringing timeout.
     */
    public function expireIfTimedOut(CallSession $call): CallSession
    {
        if ($call->status !== 'initiated' || !$call->created_at) {
            return $call;
        }

        if ($call->created_at->gt(now()->subSeconds(self::RINGING_TIMEOUT_SECONDS))) {
            return $call;
        }

        $result = $this->terminateCall($call, null, 'missed', true);

        return $result['call'];
    }

    /**
     * Expire all stale initiated calls (optionally scoped to one teacher) and return the count transitioned.
     */
    public function expireStaleInitiatedCalls(?int $teacherId = null): int
    {
        $cutoff = now()->subSeconds(self::RINGING_TIMEOUT_SECONDS);

        $query = CallSession::where('status', 'initiated')
            ->where('created_at', '<=', $cutoff);

        if ($teacherId !== null) {
            $query->where('teacher_id', $teacherId);
        }

        $expiredCount = 0;
        foreach ($query->get() as $call) {
            $result = $this->terminateCall($call, null, 'missed', true);
            if (!$result['already_terminated']) {
                $expiredCount++;
            }
        }

        return $expiredCount;
    }

    public function isTerminalStatus(?string $status): bool
    {
        return in_array($status, self::TERMINAL_STATUSES, true);
    }

    private function resolveTerminalStatus(CallSession $call, ?int $actorUserId, ?string $forcedStatus): string
    {
        if ($forcedStatus !== null) {
            return $forcedStatus;
        }

        if ($call->status === 'initiated') {
            $teacherUserId = optional($call->teacher)->user_id;
            if ($actorUserId !== null && $teacherUserId !== null && (int) $actorUserId === (int) $teacherUserId) {
                return 'rejected';
            }

            return 'cancelled';
        }

        return 'ended';
    }

    private function stopRecordingIfActive(CallSession $call, bool $shouldBuildRecordingUrl): ?string
    {
        if (empty($call->agora_sid) || empty($call->agora_resource_id)) {
            return $call->recording_url;
        }

        try {
            $this->agoraService->stop(
                $call->agora_resource_id,
                $call->agora_sid,
                $call->channel_name,
                999999
            );
        } catch (\Throwable $e) {
            Log::warning("Agora stop failed for call {$call->id}: " . $e->getMessage());
        }

        if (!$shouldBuildRecordingUrl) {
            return $call->recording_url;
        }

        $expectedFileName = "records/sessions/{$call->agora_sid}_{$call->channel_name}.m3u8";
        $publicUrl = env('CLOUDFLARE_R2_PUBLIC_URL');

        if (!empty($publicUrl)) {
            return rtrim($publicUrl, '/') . '/' . $expectedFileName;
        }

        $endpoint = (string) env('AGORA_STORAGE_ENDPOINT');
        $bucket = (string) env('AGORA_STORAGE_BUCKET');
        if ($endpoint === '' || $bucket === '') {
            return $call->recording_url;
        }

        $cleanEndpoint = preg_replace('#^https?://#', '', $endpoint);

        return "https://{$cleanEndpoint}/{$bucket}/{$expectedFileName}";
    }

    private function broadcastTerminalEvents(CallSession $call, int $durationMinutes): void
    {
        try {
            event(new CallStatusUpdated(
                $call->student_id,
                [
                    'call_id'          => $call->id,
                    'status'           => $call->status,
                    'duration_minutes' => $durationMinutes,
                ]
            ));
        } catch (\Throwable $e) {
            Log::error("Broadcast CallStatusUpdated failed for call {$call->id}: " . $e->getMessage());
        }

        if ($call->teacher_id) {
            try {
                event(new TeacherCallEnded(
                    $call->teacher_id,
                    [
                        'call_id' => $call->id,
                        'status'  => $call->status,
                    ]
                ));
            } catch (\Throwable $e) {
                Log::error("Broadcast TeacherCallEnded failed for call {$call->id}: " . $e->getMessage());
            }
        }
    }
}

