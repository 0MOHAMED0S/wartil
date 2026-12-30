<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Http\Controllers\Controller;
use App\Models\RecitationSession;
use App\Models\Session_student;
use App\Models\TeacherReport;
use App\Models\User;
use App\Models\UserDeviceToken;
use App\Services\AgoraService;
use App\Services\NotificationCenterService;
use App\Support\TeacherPhotoResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class TeacherSessionController extends Controller
{
    protected $agoraService;

    public function __construct(AgoraService $agoraService)
    {
        $this->agoraService = $agoraService;
    }

    public function startSession(Request $request, $sessionId)
    {
        try {
            $userId = auth()->id();
            $now = now();

            $preflight = DB::transaction(function () use ($sessionId, $userId) {
                $session = RecitationSession::with('teacher')
                    ->whereKey($sessionId)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (! $session->teacher || (int) $userId !== (int) $session->teacher->user_id) {
                    return ['outcome' => 'forbidden'];
                }

                if ($session->status === 'ended') {
                    return ['outcome' => 'ended'];
                }

                if (! AgoraService::isValidChannelName($session->channel_name)) {
                    $session->update([
                        'channel_name' => $this->generateValidChannelName((int) $session->id),
                    ]);
                }

                return [
                    'outcome' => 'ok',
                    'session' => $session,
                ];
            });

            if ($preflight['outcome'] === 'forbidden') {
                return response()->json([
                    'status' => false,
                    'message' => 'غير مصرح لك ببدء هذه الحصة.',
                ], 403);
            }

            if ($preflight['outcome'] === 'ended') {
                return response()->json([
                    'status' => false,
                    'message' => 'هذه الحصة منتهية بالفعل.',
                ], 400);
            }

            /** @var RecitationSession $session */
            $session = $preflight['session'];

            $expireSeconds = ($session->end_at && $session->end_at->greaterThan($now))
                ? min(AgoraService::MAX_TOKEN_EXPIRE_SECONDS, max(300, (int) $now->diffInSeconds($session->end_at) + 900))
                : AgoraService::DEFAULT_TOKEN_EXPIRE_SECONDS;

            // 1. توليد توكن للمعلم لكي يدخل الغرفة
            $token = $this->agoraService->generateToken(
                $session->channel_name,
                (int) $userId,
                'host',
                $expireSeconds
            );

            if (! $token) {
                return response()->json([
                    'status' => false,
                    'message' => 'فشل بدء الحصة.',
                    'error' => config('app.debug') ? 'Agora token generation failed.' : null,
                ], 500);
            }

            $hasActualStartedAt = Schema::hasColumn('recitation_sessions', 'actual_started_at');
            $hasIsTeacherJoined = Schema::hasColumn('recitation_sessions', 'is_teacher_joined');

            $transition = DB::transaction(function () use ($session, $now, $hasActualStartedAt, $hasIsTeacherJoined) {
                $locked = RecitationSession::whereKey($session->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($locked->status === 'ended') {
                    return ['outcome' => 'ended'];
                }

                $wasScheduled = $locked->status !== 'live';

                $updateData = [
                    'status' => 'live',
                ];

                if ($hasIsTeacherJoined) {
                    $updateData['is_teacher_joined'] = true;
                }

                if ($hasActualStartedAt) {
                    $updateData['actual_started_at'] = $locked->actual_started_at ?? $now;
                }

                $locked->update($updateData);

                return [
                    'outcome' => 'live',
                    'session' => $locked,
                    'was_scheduled' => $wasScheduled,
                    'should_start_recording' => (bool) $locked->is_recorded && empty($locked->agora_sid),
                ];
            });

            if ($transition['outcome'] === 'ended') {
                return response()->json([
                    'status' => false,
                    'message' => 'هذه الحصة منتهية بالفعل.',
                ], 400);
            }

            $session = $transition['session'];

            if ($transition['should_start_recording']) {
                $lock = Cache::lock("recitation_recording_start:{$session->id}", 20);

                if ($lock->get()) {
                    try {
                        $freshSession = RecitationSession::with('teacher.application')->find($session->id);

                        if ($freshSession && $freshSession->status === 'live' && $freshSession->is_recorded && empty($freshSession->agora_sid)) {
                            $recorderUid = AgoraService::recorderUid();
                            $recorderToken = $this->agoraService->generateToken(
                                $freshSession->channel_name,
                                $recorderUid,
                                'publisher',
                                $expireSeconds
                            );

                            if ($recorderToken) {
                                $resourceId = $this->agoraService->acquire($freshSession->channel_name, $recorderUid);

                                if ($resourceId) {
                                    $sid = $this->agoraService->start(
                                        $resourceId,
                                        $freshSession->channel_name,
                                        $recorderToken,
                                        $recorderUid,
                                        [
                                            'mode' => 'group',
                                            'teacher_uid' => (int) $userId,
                                            'teacher' => $freshSession->teacher,
                                        ]
                                    );

                                    if ($sid) {
                                        $freshSession->update([
                                            'agora_resource_id' => $resourceId,
                                            'agora_sid' => $sid,
                                        ]);
                                    } else {
                                        Log::error("Agora Recording Start Failed for Session ID: {$sessionId}");
                                    }
                                } else {
                                    Log::error("Agora Recording Acquire Failed for Session ID: {$sessionId}");
                                }
                            }
                        }
                    } catch (\Throwable $e) {
                        Log::warning("Agora Recording Exception for Session ID {$sessionId}: ".$e->getMessage());
                    } finally {
                        $lock->release();
                    }
                }
            }

            $session->refresh();
            $activeAttendees = $this->loadSessionAttendees((int) $session->id, true);

            if (! empty($transition['was_scheduled'])) {
                $this->notifyStudentsMaqraaStartedSafely($session);
            }

            return response()->json([
                'status' => true,
                'message' => 'تم بدء الحصة بنجاح.',
                'data' => [
                    'agora_token' => $token,
                    'channel_name' => $session->channel_name,
                    'app_id' => config('services.agora.app_id'),
                    'uid' => (int) $userId,
                    'role' => 'host',
                    'is_recording' => ! empty($session->agora_sid),
                    'attendees' => $activeAttendees,
                ],
            ]);
        } catch (\Throwable $e) {
            Log::error('Start Session Error: '.$e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'فشل بدء الحصة.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    public function joinSession(Request $request, $sessionId)
    {
        try {
            $userId = auth()->id();
            $now = now();

            $result = DB::transaction(function () use ($sessionId, $userId, $now) {
                $session = RecitationSession::with(['teacher.user'])
                    ->whereKey($sessionId)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($session->end_at && $now->gt($session->end_at)) {
                    $session->update(['status' => 'ended']);

                    return ['outcome' => 'expired'];
                }

                if ($session->status !== 'live') {
                    return ['outcome' => 'not_live'];
                }

                $maxParticipants = (int) ($session->max_participants ?? 0);
                if ($maxParticipants > 0) {
                    $otherActiveCount = Session_student::where('recitation_session_id', $session->id)
                        ->whereNull('left_at')
                        ->where('user_id', '!=', $userId)
                        ->distinct('user_id')
                        ->count('user_id');

                    if ($otherActiveCount >= $maxParticipants) {
                        return ['outcome' => 'full'];
                    }
                }

                if (! AgoraService::isValidChannelName($session->channel_name)) {
                    $session->update([
                        'channel_name' => $this->generateValidChannelName((int) $session->id),
                    ]);
                }

                $expireSeconds = ($session->end_at && $session->end_at->greaterThan($now))
                    ? min(AgoraService::MAX_TOKEN_EXPIRE_SECONDS, max(300, (int) $now->diffInSeconds($session->end_at) + 300))
                    : AgoraService::DEFAULT_TOKEN_EXPIRE_SECONDS;

                $token = $this->agoraService->generateToken(
                    $session->channel_name,
                    (int) $userId,
                    'subscriber',
                    $expireSeconds
                );

                if (! $token) {
                    return ['outcome' => 'token_failed'];
                }

                $existingAttendance = Session_student::where('recitation_session_id', $session->id)
                    ->where('user_id', $userId)
                    ->lockForUpdate()
                    ->first();

                if ($existingAttendance) {
                    if ($existingAttendance->left_at !== null) {
                        $existingAttendance->update([
                            'joined_at' => $now,
                            'left_at' => null,
                        ]);
                    }
                } else {
                    Session_student::create([
                        'recitation_session_id' => $session->id,
                        'user_id' => $userId,
                        'joined_at' => $now,
                        'left_at' => null,
                    ]);
                }

                return [
                    'outcome' => 'joined',
                    'session' => $session,
                    'token' => $token,
                ];
            });

            if ($result['outcome'] === 'expired') {
                return response()->json([
                    'status' => false,
                    'message' => 'هذه الحصة انتهت زمنياً.',
                ], 400);
            }

            if ($result['outcome'] === 'not_live') {
                return response()->json([
                    'status' => false,
                    'message' => 'الحصة لم تبدأ بعد.',
                ], 403);
            }

            if ($result['outcome'] === 'full') {
                return response()->json([
                    'status' => false,
                    'message' => 'عذراً، الحصة ممتلئة وقد وصلت للحد الأقصى للمشاركين.',
                ], 400);
            }

            if ($result['outcome'] === 'token_failed') {
                return response()->json([
                    'status' => false,
                    'message' => 'فشل الانضمام للحصة.',
                    'error' => config('app.debug') ? 'Agora token generation failed.' : null,
                ], 500);
            }

            /** @var RecitationSession $session */
            $session = $result['session'];
            $teacher = $session->teacher;
            $teacherUser = optional($teacher)->user;

            return response()->json([
                'status' => true,
                'message' => 'تم الانضمام للحصة بنجاح.',
                'data' => [
                    'agora_token' => $result['token'],
                    'channel_name' => $session->channel_name,
                    'app_id' => config('services.agora.app_id'),
                    'uid' => (int) $userId,
                    'teacher_name' => $teacherUser->name ?? 'غير متوفر',
                    'teacher_image' => TeacherPhotoResolver::resolve($teacher?->loadMissing('application'), $teacherUser->name ?? null)
                        ?? url('assets/images/default-avatar.png'),
                    'max_minutes_allowed' => (int) $session->duration_minutes,
                    'is_recording' => (bool) $session->is_recorded,
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => false,
                'message' => 'فشل الانضمام للحصة.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    public function leaveSession(Request $request, $sessionId)
    {
        try {
            $userId = auth()->id();
            $now = now();

            $attendance = Session_student::where('recitation_session_id', $sessionId)
                ->where('user_id', $userId)
                ->whereNull('left_at')
                ->latest()
                ->first();

            if (! $attendance) {
                return response()->json([
                    'status' => false,
                    'message' => 'لا يوجد سجل حضور نشط.',
                ], 404);
            }

            $attendance->update([
                'left_at' => $now,
            ]);

            $duration = $attendance->joined_at
                ? round(max(0, $attendance->joined_at->diffInSeconds($now, false)) / 60, 2)
                : 0;

            return response()->json([
                'status' => true,
                'message' => 'تم تسجيل المغادرة بنجاح.',
                'data' => [
                    'duration_minutes' => $duration,
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => false,
                'message' => 'فشل تسجيل المغادرة.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    public function endSession(Request $request, $sessionId)
    {
        try {
            $userId = auth()->id();
            $now = now();

            $result = DB::transaction(function () use ($sessionId, $userId, $now) {
                $session = RecitationSession::with('teacher')
                    ->whereKey($sessionId)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (! $session->teacher || (int) $userId !== (int) $session->teacher->user_id) {
                    return ['outcome' => 'forbidden'];
                }

                if ($session->status === 'ended') {
                    return ['outcome' => 'already_ended'];
                }

                $shouldStopRecording = (bool) $session->is_recorded
                    && ! empty($session->agora_sid)
                    && ! empty($session->agora_resource_id);

                $snapshot = [
                    'session_id' => $session->id,
                    'agora_resource_id' => $session->agora_resource_id,
                    'agora_sid' => $session->agora_sid,
                    'channel_name' => $session->channel_name,
                    'recording_url' => $session->recording_url,
                ];

                $session->update([
                    'status' => 'ended',
                ]);

                $affected = Session_student::where('recitation_session_id', $session->id)
                    ->whereNull('left_at')
                    ->update(['left_at' => $now]);

                return [
                    'outcome' => 'ended',
                    'affected' => $affected,
                    'ended_at' => $now,
                    'should_stop_recording' => $shouldStopRecording,
                    'snapshot' => $snapshot,
                ];
            });

            if ($result['outcome'] === 'forbidden') {
                return response()->json([
                    'status' => false,
                    'message' => 'غير مصرح لك بإنهاء هذه الحصة.',
                ], 403);
            }

            if ($result['outcome'] === 'already_ended') {
                return response()->json([
                    'status' => false,
                    'message' => 'الحصة مغلقة مسبقاً.',
                ], 400);
            }

            $snapshot = $result['snapshot'];
            $recordingUrl = $snapshot['recording_url'];

            if ($result['should_stop_recording']) {
                try {
                    $recorderUid = AgoraService::recorderUid();
                    $fileName = $this->agoraService->stop(
                        $snapshot['agora_resource_id'],
                        $snapshot['agora_sid'],
                        $snapshot['channel_name'],
                        $recorderUid
                    );

                    if ($fileName) {
                        $recordingUrl = AgoraService::buildRecordingUrl(
                            $snapshot['agora_sid'],
                            $snapshot['channel_name'],
                            is_string($fileName) ? $fileName : null
                        ) ?? $recordingUrl;
                    } else {
                        Log::warning("Agora recording stop returned no file for session: {$sessionId}");
                        $recordingUrl = AgoraService::buildRecordingUrl(
                            $snapshot['agora_sid'],
                            $snapshot['channel_name']
                        ) ?? $recordingUrl;
                    }
                } catch (\Throwable $e) {
                    Log::warning("Agora stop recording exception for session {$sessionId}: ".$e->getMessage());
                    $recordingUrl = AgoraService::buildRecordingUrl(
                        $snapshot['agora_sid'],
                        $snapshot['channel_name']
                    ) ?? $recordingUrl;
                }

                if ($recordingUrl !== $snapshot['recording_url']) {
                    RecitationSession::whereKey($snapshot['session_id'])
                        ->update(['recording_url' => $recordingUrl]);
                }
            }

            return response()->json([
                'status' => true,
                'message' => 'تم إنهاء الحصة بنجاح.',
                'summary' => [
                    'force_logged_out' => $result['affected'],
                    'ended_at' => $result['ended_at']->format('H:i:s'),
                    'recording_url' => $recordingUrl,
                ],
            ]);
        } catch (\Throwable $e) {
            Log::error('End Session Error: '.$e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'فشل إنهاء الحصة.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    public function getAttendance($sessionId)
    {
        try {
            $userId = auth()->id();

            $session = RecitationSession::with('teacher')
                ->findOrFail($sessionId);

            if (! $session->teacher || (int) $userId !== (int) $session->teacher->user_id) {
                return response()->json([
                    'status' => false,
                    'message' => 'غير مصرح لك بعرض كشف الحضور.',
                ], 403);
            }

            $attendees = $this->loadSessionAttendees((int) $session->id, false);

            return response()->json([
                'status' => true,
                'message' => 'تم جلب كشف الحضور بنجاح.',
                'session_title' => $session->title,
                'summary' => [
                    'total_students' => $attendees->count(),
                    'active_now' => $attendees->where('is_present', true)->count(),
                ],
                'data' => $attendees,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => false,
                'message' => 'فشل جلب كشف الحضور.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    public function getAllSessionsForStudent(Request $request)
    {
        try {
            $perPage = $request->query('per_page', 10);

            // 1️⃣ جلب الجلسات المباشرة والقادمة (المجدولة) التي لم ينتهِ وقتها بعد
            $sessions = RecitationSession::with(['teacher.user', 'teacher.application'])
                ->whereIn('status', ['live', 'upcoming', 'scheduled'])
                ->where('end_at', '>', now()) // استبعاد الجلسات التي انتهى وقتها الزمني
                ->orderBy('start_at', 'asc') // الترتيب تصاعدياً (الأقرب أولاً)
                ->paginate($perPage);

            // 2️⃣ تعديل شكل البيانات لتكون جاهزة لتطبيق الموبايل
            $sessions->getCollection()->transform(function ($session) {
                $startAt = $session->start_at;
                $endAt = $session->end_at;

                // الطالب يقدر ينضم إذا كانت الحصة "لايف"
                // أو إذا اقترب وقتها (قبل 10 دقائق من البداية وحتى النهاية)
                $isJoinable = $session->status === 'live' ||
                    ($startAt && $endAt && now()->between(
                        $startAt->copy()->subMinutes(10),
                        $endAt
                    ));

                $teacherName = optional(optional($session->teacher)->user)->name ?? 'معلم';

                return [
                    'id' => $session->id,
                    'title' => $session->title,
                    'teacher_name' => $teacherName,
                    'teacher_avatar' => TeacherPhotoResolver::resolve($session->teacher, $teacherName, true),
                    'status' => $session->status,
                    'start_at' => $startAt ? $startAt->format('Y-m-d H:i:s') : null,
                    'end_at' => $endAt ? $endAt->format('Y-m-d H:i:s') : null,
                    'duration_minutes' => $session->duration_minutes ?? (($startAt && $endAt) ? (int) max(0, $startAt->diffInMinutes($endAt)) : 0),
                    'is_joinable' => $isJoinable,
                ];
            });

            return response()->json([
                'status' => true,
                'message' => 'تم جلب الحصص المباشرة والقادمة بنجاح.',
                'data' => $sessions,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => false,
                'message' => 'فشل جلب الحصص.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    public function getTeacherSessions(Request $request)
    {
        try {
            $user = auth()->user();

            if (! $user->teacherProfile) {
                return response()->json([
                    'status' => false,
                    'message' => 'الحساب غير مرتبط بملف معلم.',
                ], 404);
            }

            $perPage = $request->query('per_page', 10);

            $sessions = RecitationSession::where(
                'teacher_id',
                $user->teacherProfile->id
            )
                ->with('teacher.user')
                ->orderBy('start_at', 'desc')
                ->paginate($perPage);

            return response()->json([
                'status' => true,
                'message' => 'تم جلب حصص المعلم بنجاح.',
                'data' => $sessions,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => false,
                'message' => 'فشل جلب الحصص.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    public function getStudentSessionHistory(Request $request)
    {
        try {
            $userId = auth()->id();
            $perPage = $request->query('per_page', 10);

            $history = RecitationSession::where('status', 'ended')
                ->whereHas('attendees', function ($query) use ($userId) {
                    $query->where('user_id', $userId);
                })
                ->with([
                    'teacher' => fn ($query) => $query->withTrashed()->with([
                        'user' => fn ($userQuery) => $userQuery->withTrashed(),
                        'application',
                    ]),
                    'attendees' => function ($query) use ($userId) {
                        $query->where('user_id', $userId);
                    },
                ])
                ->orderBy('start_at', 'desc')
                ->paginate($perPage);

            // 1. جلب صورة الطالب المسجل دخوله مرة واحدة فقط خارج الحلقة
            $studentPhotoPath = \App\Models\Student::withTrashed()
                ->where('user_id', $userId)
                ->value('profile_photo_path');
            $studentImageUrl = $studentPhotoPath
                ? (filter_var($studentPhotoPath, FILTER_VALIDATE_URL) ? $studentPhotoPath : asset('storage/'.ltrim($studentPhotoPath, '/')))
                : null;

            // 2. جلب معرفات الجلسات المُبلغ عنها بدقة لكل نوع polymorphic بدون تداخل المعرفات
            $sessionIds = $history->getCollection()->pluck('id')->map(fn ($id) => (int) $id)->all();
            $attendanceIds = $history->getCollection()
                ->flatMap(fn ($session) => $session->attendees->pluck('id'))
                ->map(fn ($id) => (int) $id)
                ->all();

            $reportedRecitationSessionIds = ! empty($sessionIds)
                ? TeacherReport::where('student_id', $userId)
                    ->whereIn('reportable_id', $sessionIds)
                    ->whereIn('reportable_type', [RecitationSession::class, 'App\\Models\\RecitationSession', 'RecitationSession'])
                    ->pluck('reportable_id')
                    ->map(fn ($id) => (int) $id)
                    ->all()
                : [];

            $reportedAttendanceIds = ! empty($attendanceIds)
                ? TeacherReport::where('student_id', $userId)
                    ->whereIn('reportable_id', $attendanceIds)
                    ->whereIn('reportable_type', [Session_student::class, 'App\\Models\\Session_student', 'Session_student'])
                    ->pluck('reportable_id')
                    ->map(fn ($id) => (int) $id)
                    ->all()
                : [];

            $history->getCollection()->transform(function ($session) use ($studentImageUrl, $reportedRecitationSessionIds, $reportedAttendanceIds) {
                $attendance = $session->attendees->first();
                $teacher = $session->teacher;
                $teacherUser = optional($teacher)->user;
                $teacherName = $teacherUser->name ?? 'معلم ورتل';

                $teacherAvatar = TeacherPhotoResolver::resolve($teacher, $teacherName, true);

                $attendanceId = $attendance ? (int) $attendance->id : null;
                $isReported = in_array((int) $session->id, $reportedRecitationSessionIds, true)
                    || ($attendanceId !== null && in_array($attendanceId, $reportedAttendanceIds, true));

                return [
                    'id' => $session->id,
                    'title' => $session->title,
                    'teacher_name' => $teacherName,
                    'teacher_avatar' => $teacherAvatar,
                    'student_image_url' => $studentImageUrl,
                    'start_at' => $session->start_at ? $session->start_at->format('Y-m-d H:i:s') : null,
                    'end_at' => $session->end_at ? $session->end_at->format('Y-m-d H:i:s') : null,
                    'recording_url' => $session->recording_url,
                    'is_reported' => $isReported,
                    'my_attendance' => [
                        'joined_at' => optional($attendance)->joined_at ? $attendance->joined_at->format('H:i:s') : null,
                        'left_at' => optional($attendance)->left_at ? $attendance->left_at->format('H:i:s') : null,
                        'duration_minutes' => (optional($attendance)->joined_at && optional($attendance)->left_at)
                            ? round(max(0, $attendance->joined_at->diffInSeconds($attendance->left_at, false)) / 60, 2)
                            : 0,
                    ],
                ];
            });

            return response()->json([
                'status' => true,
                'message' => 'تم استرجاع سجل الحصص بنجاح.',
                'data' => $history,
            ]);
        } catch (\Throwable $e) {
            Log::error('Get Student History Error: '.$e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'فشل جلب سجل الحصص.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    private function loadSessionAttendees(int $sessionId, bool $onlyActive = false)
    {
        return Session_student::with([
            'student' => fn ($query) => $query
                ->withTrashed()
                ->select('id', 'name', 'email')
                ->with([
                    'studentProfile' => fn ($profileQuery) => $profileQuery
                        ->withTrashed()
                        ->with('country:id,name,code'),
                ]),
        ])
            ->where('recitation_session_id', $sessionId)
            ->when($onlyActive, fn ($query) => $query->whereNull('left_at'))
            ->get()
            ->map(fn (Session_student $record) => $this->formatAttendee($record))
            ->values();
    }

    private function formatAttendee(Session_student $record): array
    {
        $joined = $record->joined_at;
        $left = $record->left_at ?? now();

        $duration = $joined
            ? max(0, $joined->diffInSeconds($left, false))
            : 0;

        $studentUser = $record->student;
        $studentProfile = $studentUser?->studentProfile;
        $country = $studentProfile?->country;
        $studentPhoto = $this->formatStudentPhotoUrl($studentProfile?->profile_photo_path);

        return [
            'id' => $record->id,
            'user_id' => (int) $record->user_id,
            'uid' => (int) $record->user_id,
            'student_name' => $studentUser?->name ?? 'N/A',
            'student_email' => $studentUser?->email ?? null,
            'student_photo' => $studentPhoto,
            'student_info' => [
                'user_id' => (int) $record->user_id,
                'student_id' => $studentProfile ? (int) $studentProfile->id : null,
                'name' => $studentUser?->name ?? 'N/A',
                'email' => $studentUser?->email ?? null,
                'phone' => $studentProfile?->phone ?? null,
                'photo' => $studentPhoto,
                'gender' => $studentProfile?->gender ?? null,
                'age' => $studentProfile?->age ?? null,
                'country' => $country?->name ?? null,
                'country_code' => $country?->code ?? null,
                'qualification' => $studentProfile?->qualification ?? null,
                'professional_status' => $studentProfile?->professional_status ?? null,
                'reading_level' => $studentProfile?->reading_level ?? null,
                'reading_track' => $studentProfile?->reading_track ?? null,
                'memorized_amount' => $studentProfile?->memorized_amount ?? null,
                'preferred_teacher_language' => $studentProfile?->preferred_teacher_language ?? null,
                'plan_name' => $studentProfile?->plan_name ?? null,
                'reading_type' => $studentProfile?->reading_type ?? null,
            ],
            'joined_at' => $joined?->format('H:i:s'),
            'left_at' => $record->left_at
                ? $record->left_at->format('H:i:s')
                : 'متصل حالياً',
            'duration_minutes' => round($duration / 60, 2),
            'is_present' => is_null($record->left_at),
        ];
    }

    private function formatStudentPhotoUrl(?string $photoPath): ?string
    {
        if (! $photoPath) {
            return null;
        }

        return filter_var($photoPath, FILTER_VALIDATE_URL)
            ? $photoPath
            : asset('storage/'.ltrim($photoPath, '/'));
    }

    private function generateValidChannelName(int $sessionId): string
    {
        return 'recitation_'.$sessionId.'_'.bin2hex(random_bytes(4));
    }

    /**
     * Notify enrolled/active students immediately when a Maqra'a session transitions to live,
     * deduplicated with the scheduled reminder command via notification_reminder_logs.
     */
    private function notifyStudentsMaqraaStartedSafely(RecitationSession $session): void
    {
        try {
            $notificationCenter = app(NotificationCenterService::class);
            $sessionTitle = (string) ($session->title ?: 'حلقة المقرأة');
            $title = 'حلقة المقرأة بدأت الآن 📖';
            $body = "حلقة المقرأة بدأت الآن — انضم فوراً! ({$sessionTitle})";
            $payload = [
                'target_id' => (string) $session->id,
                'session_id' => (int) $session->id,
                'session_title' => $sessionTitle,
                'channel_name' => (string) ($session->channel_name ?? ''),
                'start_at' => $session->start_at?->toIso8601String() ?? now()->toIso8601String(),
                'reminder_window' => 'start',
                'action_url' => "wartil://maqraa/{$session->id}",
            ];

            $enrolledIds = Schema::hasTable('session_students')
                ? Session_student::query()
                    ->where('recitation_session_id', $session->id)
                    ->pluck('user_id')
                    ->filter()
                    ->unique()
                    ->values()
                    ->all()
                : [];

            $dispatchChunk = function (array $candidateIds) use ($notificationCenter, $session, $title, $body, $payload): void {
                $claimed = [];
                foreach ($candidateIds as $rawId) {
                    $uid = (int) $rawId;
                    if ($uid > 0 && $notificationCenter->claimReminderKey("maqraa:{$session->id}:start:user:{$uid}", 'maqraa_started', $uid)) {
                        $claimed[] = $uid;
                    }
                }

                if ($claimed !== []) {
                    $notificationCenter->notifyUsers(
                        $claimed,
                        'maqraa_started',
                        $title,
                        $body,
                        $payload,
                        [
                            'channel_id' => 'wartil_maqraa',
                            'app_type' => UserDeviceToken::APP_STUDENT,
                        ]
                    );
                }
            };

            if ($enrolledIds !== []) {
                foreach (array_chunk($enrolledIds, 200) as $chunk) {
                    $dispatchChunk($chunk);
                }
            } else {
                User::query()
                    ->where('role', 'student')
                    ->select('id')
                    ->chunkById(200, function ($students) use ($dispatchChunk) {
                        $dispatchChunk($students->pluck('id')->all());
                    });
            }
        } catch (\Throwable $e) {
            Log::warning("Maqraa live-start notification error for session {$session->id}: ".$e->getMessage());
        }
    }
}
