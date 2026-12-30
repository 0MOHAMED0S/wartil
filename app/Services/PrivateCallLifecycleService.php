<?php

namespace App\Services;

use App\Events\CallStatusUpdated;
use App\Events\IncomingPrivateCall;
use App\Events\TeacherCallEnded;
use App\Models\CallSession;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Models\UserDeviceToken;
use App\Models\UserPackage;
use App\Notifications\DynamicNotification;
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

    protected ApnsVoipService $apnsVoipService;

    public function __construct(AgoraService $agoraService, ?ApnsVoipService $apnsVoipService = null)
    {
        $this->agoraService = $agoraService;
        $this->apnsVoipService = $apnsVoipService ?? app(ApnsVoipService::class);
    }

    /**
     * Generate a deterministic UUID v5 for a call so Pusher and iOS PushKit match.
     */
    public function generateCallUuid(int $callId): string
    {
        return $this->apnsVoipService->generateCallUuid($callId);
    }

    /**
     * Fetch active minute packages for a student (including account owner packages).
     */
    public function getActivePackages(int $userId, bool $lockForUpdate = false)
    {
        $ownerId = User::find($userId)?->accountOwner()->id ?? $userId;
        $userIds = array_unique([$userId, $ownerId]);

        $query = UserPackage::whereIn('user_id', $userIds)
            ->whereIn('status', ['active', 'Active'])
            ->where('remaining_minutes', '>', 0)
            ->where(function ($q) {
                $q->where('expires_at', '>', now())
                    ->orWhereNull('expires_at');
            })
            // Prioritize dependent's own packages, then the parent's
            ->orderByRaw('CASE WHEN user_id = ? THEN 1 ELSE 2 END', [$userId])
            ->orderByRaw('expires_at IS NULL ASC, expires_at ASC')
            ->orderBy('id', 'asc');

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
     * Broadcast incoming call notification and start Agora cloud recording outside the HTTP critical path.
     */
    public function notifyAndStartRecording(
        int $callId,
        int $teacherId,
        ?User $teacherUser,
        string $studentName,
        array $callData,
        string $channelName
    ): void {
        try {
            broadcast(new IncomingPrivateCall($teacherId, $callData));

            if ($teacherUser) {
                $teacherUser->notify(new DynamicNotification(
                    'مكالمة واردة 📞',
                    'الطالب '.$studentName.' يتصل بك الآن.',
                    'incoming_call',
                    $callData
                ));
            }
        } catch (\Throwable $e) {
            Log::error("Incoming call notification/broadcast error for call {$callId}: ".$e->getMessage());
        }

        try {
            $this->apnsVoipService->sendIncomingCallPush($teacherId, $callData);
        } catch (\Throwable $e) {
            Log::error("Incoming call APNs VoIP push error for call {$callId}: ".$e->getMessage());
        }

        if ($teacherUser) {
            try {
                $callerAvatar = $callData['caller_avatar'] ?? $callData['student_photo'] ?? null;
                if ($callerAvatar === null && ! empty($callData['student_id'])) {
                    $rawPhoto = Student::where('user_id', (int) $callData['student_id'])->value('profile_photo_path');
                    if (is_string($rawPhoto) && trim($rawPhoto) !== '') {
                        $callerAvatar = filter_var($rawPhoto, FILTER_VALIDATE_URL)
                            ? $rawPhoto
                            : asset('storage/'.ltrim($rawPhoto, '/'));
                    }
                }

                $androidCallPayload = array_merge($callData, [
                    'type' => 'incoming_call',
                    'call_id' => (string) ($callData['call_id'] ?? $callId),
                    'call_uuid' => (string) ($callData['call_uuid'] ?? $this->generateCallUuid($callId)),
                    'channel_name' => (string) ($callData['channel_name'] ?? $channelName),
                    'caller_id' => (string) ($callData['caller_id'] ?? $callData['student_id'] ?? ''),
                    'caller_name' => (string) ($callData['caller_name'] ?? $callData['student_name'] ?? $studentName),
                    'caller_avatar' => (string) ($callerAvatar ?? ''),
                ]);

                app(NotificationCenterService::class)->sendAndroidIncomingCall(
                    $teacherUser,
                    $androidCallPayload,
                    UserDeviceToken::APP_TEACHER
                );
            } catch (\Throwable $e) {
                Log::warning("Incoming call Android FCM signal error for call {$callId}: ".$e->getMessage());
            }
        }

        $call = CallSession::find($callId);
        if (! $call || $this->isTerminalStatus($call->status)) {
            return;
        }

        try {
            $recorderUid = AgoraService::recorderUid();
            $recorderToken = $this->agoraService->generateToken($channelName, $recorderUid, 'publisher');
            if (! $recorderToken) {
                Log::error("Agora Recorder Token Generation Failed for Instant Call ID: {$callId}");

                return;
            }
            $resourceId = $this->agoraService->acquire($channelName, $recorderUid);

            if (! $resourceId) {
                Log::error("Agora Recording Acquire Failed for Instant Call ID: {$callId}");

                return;
            }

            $teacherModel = Teacher::with('application')->find($teacherId);
            $resolvedTeacherUid = (int) ($teacherUser?->id ?? $teacherModel?->user_id ?? 0);
            $resolvedStudentUid = (int) $call->student_id;
            $studentModel = $resolvedStudentUid > 0
                ? Student::where('user_id', $resolvedStudentUid)->first()
                : null;

            $recordingOptions = ($resolvedTeacherUid > 0 && $resolvedStudentUid > 0)
                ? [
                    'mode' => 'one_to_one',
                    'teacher_uid' => $resolvedTeacherUid,
                    'student_uid' => $resolvedStudentUid,
                    'teacher' => $teacherModel,
                    'student' => $studentModel,
                ]
                : [];

            $sid = $this->agoraService->start(
                $resourceId,
                $channelName,
                $recorderToken,
                $recorderUid,
                $recordingOptions
            );
            if (! $sid) {
                Log::error("Agora Recording Start Failed for Instant Call ID: {$callId}");
            }

            $latestCall = CallSession::find($callId);
            if (! $latestCall) {
                return;
            }

            $latestCall->update([
                'agora_resource_id' => $resourceId,
                'agora_sid' => $sid,
            ]);

            // If the call ended while Agora recording was acquiring/starting, stop it immediately to avoid leaks
            if ($sid && $this->isTerminalStatus($latestCall->status)) {
                $this->stopRecordingSilently($latestCall);
            }
        } catch (\Throwable $e) {
            Log::error("Async Agora recording start error for call {$callId}: ".$e->getMessage());
        }
    }

    /**
     * Broadcast to the student that the teacher answered and the call is now ongoing.
     */
    public function broadcastCallOngoing(CallSession $call): void
    {
        try {
            event(new CallStatusUpdated(
                $call->student_id,
                [
                    'call_id' => $call->id,
                    'status' => 'ongoing',
                    'duration_minutes' => 0,
                ]
            ));
        } catch (\Throwable $e) {
            Log::error("Broadcast CallStatusUpdated (ongoing) failed for call {$call->id}: ".$e->getMessage());
        }
    }

    /**
     * Idempotently terminate a call session (ended, cancelled, rejected, or missed),
     * deduct minutes if it was ongoing, and run broadcast + Agora recording stop.
     *
     * @return array{already_terminated: bool, call: CallSession, duration_minutes: int}
     */
    public function terminateCall(
        CallSession $call,
        ?int $actorUserId = null,
        ?string $forcedStatus = null,
        bool $onlyIfInitiated = false,
        ?string $reason = null,
        bool $deferSideEffects = false
    ): array {
        if ($this->isTerminalStatus($call->status) || ($onlyIfInitiated && $call->status !== 'initiated')) {
            return [
                'already_terminated' => true,
                'call' => $call,
                'duration_minutes' => (int) $call->duration_minutes,
            ];
        }

        $now = now();

        $outcome = DB::transaction(function () use ($call, $actorUserId, $forcedStatus, $onlyIfInitiated, $reason, $now) {
            $lockedCall = CallSession::with('teacher')->whereKey($call->id)->lockForUpdate()->firstOrFail();

            if ($this->isTerminalStatus($lockedCall->status) || ($onlyIfInitiated && $lockedCall->status !== 'initiated')) {
                return [
                    'already_terminated' => true,
                    'call' => $lockedCall,
                    'duration_minutes' => (int) $lockedCall->duration_minutes,
                ];
            }

            $lockedDurationMinutes = 0;
            if (in_array($lockedCall->status, ['ongoing', 'live'], true) && $lockedCall->started_at) {
                $durationSeconds = $lockedCall->started_at->diffInSeconds($now);
                $lockedDurationMinutes = (int) ceil($durationSeconds / 60);
            }

            $newStatus = $this->resolveTerminalStatus($lockedCall, $actorUserId, $forcedStatus, $reason);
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

                $teacher = Teacher::lockForUpdate()->find($lockedCall->teacher_id);
                if ($teacher && $actualDeduction > 0) {
                    $teacher->increment('minutes', $actualDeduction);
                    $student = Student::withTrashed()
                        ->where('user_id', $lockedCall->student_id)
                        ->first() ?? new Student;

                    $earningsData = app(PricingEngineService::class)->processSessionEarnings(
                        $teacher,
                        $student,
                        $actualDeduction
                    );
                    $studentRegion = $earningsData['region'];
                    $teacherEarnings = $earningsData['earnings'];
                }
            }

            $recordingUrl = $lockedDurationMinutes > 0
                ? $this->buildRecordingUrl($lockedCall)
                : $lockedCall->recording_url;

            $wasInitiated = $lockedCall->status === 'initiated';

            $lockedCall->update([
                'ended_at' => $now,
                'duration_minutes' => $actualDeduction,
                'status' => $newStatus,
                'recording_url' => $recordingUrl,
                'student_region' => $studentRegion,
                'teacher_earnings' => $teacherEarnings,
            ]);

            return [
                'already_terminated' => false,
                'was_initiated' => $wasInitiated,
                'call' => $lockedCall->fresh(['teacher', 'student']),
                'duration_minutes' => $actualDeduction,
            ];
        });

        if (! $outcome['already_terminated']) {
            $terminatedCall = $outcome['call'];
            $durationMinutes = $outcome['duration_minutes'];
            $wasInitiated = (bool) ($outcome['was_initiated'] ?? false);

            $runSideEffects = function () use ($terminatedCall, $durationMinutes, $wasInitiated) {
                $this->broadcastTerminalEvents($terminatedCall, $durationMinutes, $wasInitiated);
                $this->stopRecordingSilently($terminatedCall);
            };

            if ($deferSideEffects) {
                $this->runAfterResponse($runSideEffects);
            } else {
                $runSideEffects();
            }
        }

        return $outcome;
    }

    /**
     * Schedule a callback to run once after the HTTP response has been sent without serializing closures.
     */
    public function runAfterResponse(callable $callback): void
    {
        $executed = false;

        app()->terminating(function () use ($callback, &$executed) {
            if ($executed) {
                return;
            }
            $executed = true;

            try {
                $callback();
            } catch (\Throwable $e) {
                Log::error('Deferred call lifecycle callback failed: '.$e->getMessage());
            }
        });
    }

    /**
     * Expire a single call if it is still initiated beyond the ringing timeout.
     */
    public function expireIfTimedOut(CallSession $call): CallSession
    {
        if ($call->status !== 'initiated' || ! $call->created_at) {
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
            if (! $result['already_terminated']) {
                $expiredCount++;
            }
        }

        return $expiredCount;
    }

    public function isTerminalStatus(?string $status): bool
    {
        return in_array($status, self::TERMINAL_STATUSES, true);
    }

    private function resolveTerminalStatus(
        CallSession $call,
        ?int $actorUserId,
        ?string $forcedStatus,
        ?string $reason = null
    ): string {
        if ($forcedStatus !== null) {
            return $forcedStatus;
        }

        if ($call->status === 'initiated') {
            if ($reason === 'timeout') {
                return 'missed';
            }

            $teacherUserId = optional($call->teacher)->user_id;
            if ($actorUserId !== null && $teacherUserId !== null && (int) $actorUserId === (int) $teacherUserId) {
                return 'rejected';
            }

            return 'cancelled';
        }

        return 'ended';
    }

    private function buildRecordingUrl(CallSession $call): ?string
    {
        if (empty($call->agora_sid)) {
            return $call->recording_url;
        }

        return AgoraService::buildRecordingUrl($call->agora_sid, $call->channel_name)
            ?? $call->recording_url;
    }

    private function stopRecordingSilently(CallSession $call): void
    {
        if (empty($call->agora_sid) || empty($call->agora_resource_id)) {
            return;
        }

        try {
            $fileName = $this->agoraService->stop(
                $call->agora_resource_id,
                $call->agora_sid,
                $call->channel_name,
                AgoraService::recorderUid()
            );

            if (is_string($fileName) && trim($fileName) !== '' && (int) $call->duration_minutes > 0) {
                $resolvedUrl = AgoraService::buildRecordingUrl(
                    $call->agora_sid,
                    $call->channel_name,
                    $fileName
                );

                if ($resolvedUrl !== null && $resolvedUrl !== $call->recording_url) {
                    $call->update(['recording_url' => $resolvedUrl]);
                }
            }
        } catch (\Throwable $e) {
            Log::warning("Agora stop failed for call {$call->id}: ".$e->getMessage());
        }
    }

    private function broadcastTerminalEvents(CallSession $call, int $durationMinutes, bool $wasInitiated = false): void
    {
        try {
            event(new CallStatusUpdated(
                $call->student_id,
                [
                    'call_id' => $call->id,
                    'status' => $call->status,
                    'duration_minutes' => $durationMinutes,
                ]
            ));
        } catch (\Throwable $e) {
            Log::error("Broadcast CallStatusUpdated failed for call {$call->id}: ".$e->getMessage());
        }

        if ($call->teacher_id) {
            try {
                event(new TeacherCallEnded(
                    $call->teacher_id,
                    [
                        'call_id' => $call->id,
                        'status' => $call->status,
                    ]
                ));
            } catch (\Throwable $e) {
                Log::error("Broadcast TeacherCallEnded failed for call {$call->id}: ".$e->getMessage());
            }

            if ($wasInitiated && in_array($call->status, ['cancelled', 'missed'], true)) {
                try {
                    $this->apnsVoipService->sendCallEndedPush($call);
                } catch (\Throwable $e) {
                    Log::error("APNs call-ended VoIP push failed for call {$call->id}: ".$e->getMessage());
                }

                try {
                    $teacherUser = optional(Teacher::with('user')->find($call->teacher_id))->user;
                    if ($teacherUser) {
                        $callUuid = $this->generateCallUuid((int) $call->id);
                        $notificationCenter = app(NotificationCenterService::class);

                        $notificationCenter->sendAndroidIncomingCall(
                            $teacherUser,
                            [
                                'type' => 'call_ended',
                                'action' => 'cancel',
                                'call_id' => (string) $call->id,
                                'call_uuid' => $callUuid,
                                'channel_name' => (string) ($call->channel_name ?? ''),
                                'status' => (string) $call->status,
                            ],
                            UserDeviceToken::APP_TEACHER
                        );

                        if ($call->status === 'missed') {
                            $call->loadMissing('student');
                            $callerName = (string) (optional($call->student)->name ?? 'طالب');

                            $notificationCenter->notifyUser(
                                $teacherUser,
                                'missed_call',
                                'مكالمة فائتة 📞',
                                "فاتتك مكالمة من الطالب {$callerName}.",
                                [
                                    'target_id' => (string) $call->id,
                                    'call_id' => (int) $call->id,
                                    'call_uuid' => $callUuid,
                                    'caller_id' => (int) ($call->student_id ?? 0),
                                    'caller_name' => $callerName,
                                    'channel_name' => (string) ($call->channel_name ?? ''),
                                ],
                                [
                                    'channel_id' => 'wartil_calls',
                                    'app_type' => UserDeviceToken::APP_TEACHER,
                                ]
                            );
                        }
                    }
                } catch (\Throwable $e) {
                    Log::warning("Android FCM call-ended/missed signal failed for call {$call->id}: ".$e->getMessage());
                }
            }
        }
    }
}
