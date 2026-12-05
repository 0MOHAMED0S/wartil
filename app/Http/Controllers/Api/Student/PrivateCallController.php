<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Jobs\ExpireUnansweredCall;
use App\Models\CallSession;
use App\Models\Teacher;
use App\Services\AgoraService;
use App\Services\PrivateCallLifecycleService;
use App\Models\RecitationSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PrivateCallController extends Controller
{
    protected $agoraService;
    protected PrivateCallLifecycleService $lifecycleService;

    public function __construct(AgoraService $agoraService, PrivateCallLifecycleService $lifecycleService)
    {
        $this->agoraService = $agoraService;
        $this->lifecycleService = $lifecycleService;
    }

    private function calculateTotalMinutes($userId)
    {
        return $this->lifecycleService->calculateTotalMinutes((int) $userId);
    }

    public function startCall(Request $request)
    {
        $request->validate([
            'teacher_id' => 'required|exists:teachers,id'
        ]);
        $user = auth()->user();
        $totalAvailableMinutes = $this->calculateTotalMinutes($user->id);
        if ($totalAvailableMinutes <= 0) {
            return response()->json([
                'status'  => false,
                'message' => 'ليس لديك رصيد دقائق كافٍ لإجراء المكالمة.'
            ], 400);
        }
        $teacher = Teacher::with('user')->findOrFail($request->teacher_id);
        if (!$teacher->is_online) {
            return response()->json([
                'status'  => false,
                'message' => 'عذراً، المعلم غير متصل حالياً ولا يمكنه استقبال المكالمات الفورية.'
            ], 400);
        }

        $this->lifecycleService->expireStaleInitiatedCalls($teacher->id);

        $isBusyInCall = CallSession::where('teacher_id', $teacher->id)
            ->where(function ($query) {
                $query->whereIn('status', ['ongoing', 'live'])
                    ->orWhere(function ($q) {
                        $q->where('status', 'initiated')
                            ->where('created_at', '>=', now()->subSeconds(PrivateCallLifecycleService::RINGING_TIMEOUT_SECONDS));
                    });
            })
            ->exists();
        $isBusyInLiveSession = RecitationSession::where('teacher_id', $teacher->id)
            ->where('status', 'live')
            ->exists();
        $mustJoinSession = RecitationSession::where('teacher_id', $teacher->id)
            ->whereIn('status', ['scheduled', 'upcoming'])
            ->where('start_at', '<=', now()->addMinutes(15))
            ->where('end_at', '>', now())
            ->exists();
        if ($isBusyInCall || $isBusyInLiveSession || $mustJoinSession) {
            return response()->json([
                'status'  => false,
                'message' => 'عذراً، المعلم مشغول حالياً (في حصة، مكالمة، أو لديه حصة ستبدأ فوراً). يرجى المحاولة لاحقاً.'
            ], 400);
        }
        $channelName = 'private_call_' . $user->id . '_' . $teacher->id . '_' . time();
        $call = CallSession::create([
            'student_id'   => $user->id,
            'teacher_id'   => $teacher->id,
            'channel_name' => $channelName,
            'status'       => 'initiated',
            'started_at'   => null,
        ]);
        $token = $this->agoraService->generateToken($channelName, $user->id, 'publisher');
        $callUuid = $this->lifecycleService->generateCallUuid($call->id);
        $callData = [
            'call_id'      => $call->id,
            'call_uuid'    => $callUuid,
            'channel_name' => $channelName,
            'student_id'   => $user->id,
            'student_name' => $user->name,
        ];

        $teacherId = $teacher->id;
        $teacherUser = $teacher->user;
        $studentName = $user->name;
        $callId = $call->id;
        $lifecycleService = $this->lifecycleService;

        $this->lifecycleService->runAfterResponse(function () use ($lifecycleService, $callId, $teacherId, $teacherUser, $studentName, $callData, $channelName) {
            $lifecycleService->notifyAndStartRecording(
                $callId,
                $teacherId,
                $teacherUser,
                $studentName,
                $callData,
                $channelName
            );
        });

        if (config('queue.default') !== 'sync') {
            try {
                ExpireUnansweredCall::dispatch($call->id)
                    ->delay(now()->addSeconds(PrivateCallLifecycleService::RINGING_TIMEOUT_SECONDS));
            } catch (\Throwable $e) {
                Log::warning("Could not schedule ExpireUnansweredCall job for call {$call->id}: " . $e->getMessage());
            }
        }

        return response()->json([
            'status'  => true,
            'message' => 'تم بدء الاتصال، في انتظار رد المعلم.',
            'data'    => [
                'call_id'             => $call->id,
                'channel_name'        => $channelName,
                'agora_token'         => $token,
                'uid'                 => $user->id,
                'max_minutes_allowed' => (int) $totalAvailableMinutes,
                'is_recording'        => !empty(config('services.agora.app_id')),
            ]
        ]);
    }
    public function joinCall(Request $request, $callId)
    {
        $teacherUserId = auth()->id();
        $call = CallSession::with('teacher')->findOrFail($callId);

        if (optional($call->teacher)->user_id !== $teacherUserId) {
            return response()->json(['status' => false, 'message' => 'غير مصرح لك بالانضمام.'], 403);
        }

        $call = $this->lifecycleService->expireIfTimedOut($call);

        $joinOutcome = DB::transaction(function () use ($call) {
            $lockedCall = CallSession::whereKey($call->id)->lockForUpdate()->firstOrFail();

            if ($this->lifecycleService->isTerminalStatus($lockedCall->status)) {
                return ['call' => null, 'did_transition' => false];
            }

            $didTransition = false;
            if ($lockedCall->status === 'initiated') {
                $lockedCall->update([
                    'status'     => 'ongoing',
                    'started_at' => now(),
                ]);
                $didTransition = true;
            }

            return ['call' => $lockedCall, 'did_transition' => $didTransition];
        });

        $joinedCall = $joinOutcome['call'];
        if (!$joinedCall) {
            return response()->json(['status' => false, 'message' => 'المكالمة منتهية أو فائتة.'], 400);
        }

        $token = $this->agoraService->generateToken($joinedCall->channel_name, $teacherUserId, 'publisher');

        if ($joinOutcome['did_transition']) {
            $lifecycleService = $this->lifecycleService;
            $this->lifecycleService->runAfterResponse(function () use ($lifecycleService, $joinedCall) {
                $lifecycleService->broadcastCallOngoing($joinedCall);
            });
        }

        return response()->json([
            'status' => true,
            'message' => 'تم الانضمام للمكالمة بنجاح.',
            'data'   => [
                'channel_name' => $joinedCall->channel_name,
                'agora_token'  => $token,
                'uid'          => $teacherUserId,
            ]
        ]);
    }
    public function endCall(Request $request, $callId)
    {
        $request->validate([
            'reason' => 'nullable|string|max:50',
        ]);

        $call = CallSession::with('teacher')->findOrFail($callId);
        $actorUserId = auth()->id();

        $isStudent = (int) $actorUserId === (int) $call->student_id;
        $isTeacher = (int) $actorUserId === (int) optional($call->teacher)->user_id;
        if (!$isStudent && !$isTeacher) {
            return response()->json(['status' => false, 'message' => 'غير مصرح لك بإنهاء هذه المكالمة.'], 403);
        }

        try {
            $result = $this->lifecycleService->terminateCall(
                $call,
                (int) $actorUserId,
                null,
                false,
                $request->input('reason'),
                true
            );
            $updatedCall = $result['call'];
            $studentRemainingMinutes = $this->calculateTotalMinutes($updatedCall->student_id);

            return response()->json([
                'status'  => true,
                'message' => $result['already_terminated'] ? 'المكالمة منتهية مسبقاً.' : 'تم إنهاء المكالمة بنجاح.',
                'data'    => [
                    'call_id'                   => $updatedCall->id,
                    'status'                    => $updatedCall->status,
                    'call_duration_minutes'     => (int) $result['duration_minutes'],
                    'student_remaining_minutes' => (int) $studentRemainingMinutes,
                    'recording_url'             => $updatedCall->recording_url,
                ]
            ]);
        } catch (\Throwable $e) {
            Log::error('End Call Error: ' . $e->getMessage());
            return response()->json([
                'status'  => false,
                'message' => 'حدث خطأ أثناء إنهاء المكالمة ومعالجة الرصيد.'
            ], 500);
        }
    }
}
