<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Http\Controllers\Controller;
use App\Models\CallSession;
use App\Models\SlotBooking;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TeacherReport;
use App\Models\TeacherSlot;
use App\Services\AgoraService;
use App\Services\PricingEngineService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TeacherBookingController extends Controller
{
    protected $agoraService;

    public function __construct(AgoraService $agoraService)
    {
        $this->agoraService = $agoraService;
    }

    public function getSoonestBooking()
    {
        try {
            $user = auth()->user();
            $teacher = $user->teacher;

            if (! $teacher) {
                return response()->json(['status' => false, 'message' => 'ملف المعلم غير موجود.'], 404);
            }

            $now = Carbon::now();

            $soonestSlot = TeacherSlot::with(['booking.user'])
                ->where('teacher_id', $teacher->id)
                ->where('is_booked', true)
                // المواعيد التي لم تنتهِ بعد (تاريخ اليوم وقته أو تاريخ مستقبلي)
                ->tap(fn ($query) => TeacherSlot::applyNotEndedConstraint($query, $now, false, 'teacher_slots'))
                ->orderBy('date', 'asc')
                ->orderBy('start_time', 'asc')
                ->first();

            if (! $soonestSlot) {
                return response()->json([
                    'status' => true,
                    'message' => 'لا توجد مواعيد محجوزة قريباً.',
                    'data' => null,
                ]);
            }

            // Build detailed response matching required format
            $booking = $soonestSlot->booking;
            $student = optional($booking)->user;

            $slotStartDateTime = $soonestSlot->startDateTime();
            $slotEndDateTime = $soonestSlot->endDateTime();

            $callSession = CallSession::where('teacher_id', $teacher->id)
                ->where('student_id', optional($student)->id)
                ->where('started_at', $slotStartDateTime->toDateTimeString())
                ->first();

            $isPast = $slotEndDateTime->isPast()
                || optional($callSession)->status === 'ended'
                || in_array(optional($booking)->status, ['cancelled', 'missed'], true);

            $displayStatus = (! $isPast && optional($booking)->status === 'completed')
                ? 'ongoing'
                : optional($booking)->status;

            $canStart = ! $isPast && $now->copy()->addMinutes(5)->greaterThanOrEqualTo($slotStartDateTime)
                && $now->lessThanOrEqualTo($slotEndDateTime);

            $responseData = [
                'booking_id' => optional($booking)->id,
                'slot_id' => $soonestSlot->id,
                'date' => $soonestSlot->date,
                'start_time' => $soonestSlot->start_time,
                'end_time' => $soonestSlot->end_time,
                'status' => $displayStatus,
                'is_past' => $isPast,
                'student' => [
                    'id' => optional($student)->id,
                    'name' => optional($student)->name,
                    'photo' => optional(optional($student)->studentProfile)->profile_photo_path ? asset('storage/'.optional(optional($student)->studentProfile)->profile_photo_path) : null,
                ],
                'call_details' => [
                    'id' => optional($callSession)->id,
                    'channel_name' => optional($booking)->channel_name ?: optional($callSession)->channel_name,
                    'status' => optional($callSession)->status ?? 'not_started',
                    'can_start' => $canStart,
                ],
            ];

            return response()->json([
                'status' => true,
                'message' => 'تم جلب أقرب موعد بنجاح.',
                'data' => $responseData,
            ]);
        } catch (\Throwable $e) {
            Log::error('Soonest Booking Error: '.$e->getMessage());

            return response()->json(['status' => false, 'message' => 'حدث خطأ في جلب أقرب موعد.'], 500);
        }
    }

    public function getTeacherBookings(Request $request)
    {
        try {
            $user = auth()->user();
            $teacher = $user->teacher;

            if (! $teacher) {
                return response()->json(['status' => false, 'message' => 'حساب المعلم غير موجود.'], 404);
            }

            $now = Carbon::now();

            // 1️⃣ جلب كافة الحجوزات (غير الملغاة) المرتبطة بهذا المعلم
            // استخدمنا get() لتمكين التقسيم اليدوي، إذا كانت البيانات ضخمة جداً يفضل استخدام الـ pagination لكل قسم على حدة
            $allSlots = TeacherSlot::with(['booking.user'])
                ->where('teacher_id', $teacher->id)
                ->where('is_booked', true)
                ->whereHas('booking', function ($query) {
                    $query->where('status', '!=', 'cancelled');
                })
                ->orderBy('date', 'desc')
                ->orderBy('start_time', 'desc')
                ->get();

            // Batch-fetch reported booking IDs for this teacher to prevent N+1 and avoid false matches
            $bookingIds = $allSlots->map(fn ($s) => optional($s->booking)->id)->filter()->values();
            $reportedBookingIds = $bookingIds->isNotEmpty()
                ? TeacherReport::whereIn('reportable_id', $bookingIds)
                    ->whereIn('reportable_type', [SlotBooking::class, 'App\\Models\\SlotBooking', 'SlotBooking'])
                    ->pluck('reportable_id')
                    ->map(fn ($id) => (int) $id)
                    ->all()
                : [];

            // 2️⃣ معالجة البيانات وتنسيقها
            $processedSlots = $allSlots->map(function ($slot) use ($teacher, $now, $reportedBookingIds) {
                $booking = $slot->booking;
                $student = optional($booking)->user;

                if (! $booking || ! $student) {
                    return null;
                }

                $slotStartDateTime = $slot->startDateTime();
                $slotEndDateTime = $slot->endDateTime();

                // جلب جلسة المكالمة المرتبطة بالمعد
                $callSession = CallSession::where('teacher_id', $teacher->id)
                    ->where('student_id', $student->id)
                    ->where('started_at', $slotStartDateTime->toDateTimeString())
                    ->first();

                // المنطق الزمني: هل الجلسة انتهت؟
                $isPast = $slotEndDateTime->isPast()
                    || optional($callSession)->status === 'ended'
                    || in_array($booking->status, ['cancelled', 'missed'], true);

                $displayStatus = (! $isPast && $booking->status === 'completed')
                    ? 'ongoing'
                    : $booking->status;

                // هل يمكن للمعلم بدء الجلسة الآن؟ (5 دقائق قبل الموعد)
                $canStart = ! $isPast && $now->copy()->addMinutes(5)->greaterThanOrEqualTo($slotStartDateTime)
                    && $now->lessThanOrEqualTo($slotEndDateTime);

                $isReported = in_array((int) $booking->id, $reportedBookingIds, true);

                return [
                    'booking_id' => $booking->id,
                    'slot_id' => $slot->id,
                    'date' => $slot->date,
                    'start_time' => $slot->start_time,
                    'end_time' => $slot->end_time,
                    'status' => $displayStatus,
                    'is_past' => $isPast,
                    'is_reported' => $isReported,
                    'student' => [
                        'id' => $student->id,
                        'name' => $student->name,
                        // جلب صورة الطالب إذا كانت مخزنة في بروفايل الطالب
                        'photo' => optional($student->studentProfile)->profile_photo_path ? asset('storage/'.$student->studentProfile->profile_photo_path) : null,
                    ],
                    'call_details' => [
                        'id' => optional($callSession)->id,
                        'channel_name' => $booking->channel_name ?: optional($callSession)->channel_name,
                        'status' => optional($callSession)->status ?? 'not_started',
                        'can_start' => $canStart,
                    ],
                ];
            })->filter()->values();

            // 3️⃣ تقسيم البيانات إلى "القادم" و "السابق"
            // Upcoming: المواعيد التي لم تنتهِ بعد
            $upcoming = $processedSlots->where('is_past', false)->values();

            // History: المواعيد التي انتهت أو اكتملت
            $history = $processedSlots->where('is_past', true)->values();

            return response()->json([
                'status' => true,
                'message' => 'تم استرجاع حجوزات المعلم بنجاح.',
                'data' => [
                    'upcoming' => $upcoming,
                    'history' => $history,
                ],
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Get Teacher Bookings Error: '.$e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ تقني: '.$e->getMessage(),
            ], 500);
        }
    }

    private function formatSlotData($slot, $teacher, $now)
    {
        $student = optional($slot->booking)->user;
        $slotStartDateTime = $slot->startDateTime();
        $slotEndDateTime = $slot->endDateTime();

        // جلب جلسة المكالمة مع التقييمات المرتبطة بها (Polymorphic Relation)
        $callSession = CallSession::where('teacher_id', $teacher->id)
            ->where('student_id', optional($student)->id)
            ->where('started_at', $slotStartDateTime)
            ->with('ratings')
            ->first();

        $rating = optional($callSession)->ratings ? $callSession->ratings->first() : null;

        // حالة السماح ببدء المكالمة
        $canStart = $now->copy()->addMinutes(5)->greaterThanOrEqualTo($slotStartDateTime)
            && $now->lessThanOrEqualTo($slotEndDateTime)
            && optional($callSession)->status !== 'ended';

        return [
            'slot_id' => $slot->id,
            'date' => $slot->date,
            'start_time' => $slot->start_time,
            'end_time' => $slot->end_time,
            'booking_status' => optional($slot->booking)->status, // scheduled, completed, cancelled
            'student' => [
                'id' => optional($student)->id,
                'name' => optional($student)->name,
                'photo' => optional($student)->profile_photo_url, // إذا وجد
            ],
            'call_session' => [
                'id' => optional($callSession)->id,
                'status' => optional($callSession)->status ?? 'not_started',
                'channel_name' => optional($slot->booking)->channel_name ?: optional($callSession)->channel_name,
                'can_start_now' => $canStart,
                'duration' => optional($slot->booking)->actual_duration ?? optional($callSession)->duration_minutes,
            ],
            // إرجاع التقييم إذا كانت الجلسة منتهية ويوجد تقييم
            'rating' => $rating ? [
                'stars' => $rating->rating,
                'comment' => $rating->comment,
                'date' => $rating->created_at->format('Y-m-d'),
            ] : null,
        ];
    }

    public function startBookedSession(Request $request)
    {
        $request->validate(['call_session_id' => 'required|exists:slot_bookings,id']);
        $user = auth()->user();

        try {
            $booking = \App\Models\SlotBooking::with('slot.teacher.application')->findOrFail($request->call_session_id);
            $slot = $booking->slot;

            if ($slot->teacher->user_id !== $user->id) {
                return response()->json(['status' => false, 'message' => 'غير مصرح لك.'], 403);
            }

            $now = Carbon::now();
            $startTime = $slot->startDateTime();
            $slotEndTime = $slot->endDateTime();

            if (in_array($booking->status, ['cancelled', 'missed'], true)) {
                return response()->json(['status' => false, 'message' => 'هذه المكالمة انتهت بالفعل.'], 400);
            }

            if ($slotEndTime && $now->greaterThan($slotEndTime)) {
                return response()->json(['status' => false, 'message' => 'هذه المكالمة انتهت بالفعل.'], 400);
            }

            if ($booking->status === 'completed' && $slotEndTime === null) {
                return response()->json(['status' => false, 'message' => 'هذه المكالمة انتهت بالفعل.'], 400);
            }

            if ($now->copy()->addMinutes(5)->lessThan($startTime)) {
                return response()->json(['status' => false, 'message' => 'لا يمكنك بدء الجلسة الآن، انتظر حتى يحين الموعد.'], 400);
            }

            if (! AgoraService::isValidChannelName($booking->channel_name)) {
                $booking = DB::transaction(function () use ($booking) {
                    $lockedBooking = SlotBooking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
                    if (! AgoraService::isValidChannelName($lockedBooking->channel_name)) {
                        $lockedBooking->update([
                            'channel_name' => 'scheduled_'.$lockedBooking->user_id.'_'.now()->timestamp.'_'.bin2hex(random_bytes(3)),
                        ]);
                    }

                    return $lockedBooking;
                });
            }

            $expireSeconds = ($slotEndTime && $slotEndTime->greaterThan($now))
                ? min(AgoraService::MAX_TOKEN_EXPIRE_SECONDS, max(300, (int) $now->diffInSeconds($slotEndTime) + 900))
                : AgoraService::DEFAULT_TOKEN_EXPIRE_SECONDS;

            $token = $this->agoraService->generateToken($booking->channel_name, (int) $user->id, 'publisher', $expireSeconds);
            if (! $token) {
                return response()->json(['status' => false, 'message' => 'خطأ في بدء الجلسة.'], 500);
            }
            $resourceId = null;
            $sid = null;

            if (empty($booking->agora_sid)) {
                $recorderUid = AgoraService::recorderUid();
                $recorderToken = $this->agoraService->generateToken(
                    $booking->channel_name,
                    $recorderUid,
                    'publisher',
                    $expireSeconds
                );
                if ($recorderToken) {
                    $resourceId = $this->agoraService->acquire($booking->channel_name, $recorderUid);
                    if ($resourceId) {
                        $studentProfile = \App\Models\Student::where('user_id', (int) $booking->user_id)->first();
                        $sid = $this->agoraService->start(
                            $resourceId,
                            $booking->channel_name,
                            $recorderToken,
                            $recorderUid,
                            [
                                'mode' => 'one_to_one',
                                'teacher_uid' => (int) $user->id,
                                'student_uid' => (int) $booking->user_id,
                                'teacher' => $slot->teacher,
                                'student' => $studentProfile,
                            ]
                        );
                        if (! $sid) {
                            \Illuminate\Support\Facades\Log::error("Agora Recording Start Failed for Scheduled Call ID: {$booking->id}");
                        }
                    } else {
                        \Illuminate\Support\Facades\Log::error("Agora Recording Acquire Failed for Scheduled Call ID: {$booking->id}");
                    }
                }
            }

            $updateData = [
                'status' => 'ongoing',
                'agora_resource_id' => $resourceId ?? $booking->agora_resource_id,
                'agora_sid' => $sid ?? $booking->agora_sid,
            ];

            // تسجيل دخول المعلم
            if (is_null($booking->teacher_joined_at)) {
                $updateData['teacher_joined_at'] = \Carbon\Carbon::now();
            }

            $studentAlreadyJoined = ! is_null($booking->student_joined_at);

            $booking->update($updateData);

            $student = \App\Models\User::find($booking->user_id);
            if ($student) {
                $teacher = $slot->teacher;
                $teacherPhotoPath = optional($teacher)->profile_photo_path;
                $teacherPhoto = $teacherPhotoPath
                    ? (filter_var($teacherPhotoPath, FILTER_VALIDATE_URL) ? $teacherPhotoPath : asset('storage/'.ltrim($teacherPhotoPath, '/')))
                    : null;

                $notificationData = [
                    'call_session_id' => (int) $booking->id,
                    'channel_name' => $booking->channel_name,
                    'teacher_name' => $user->name,
                    'booking_id' => (int) $booking->id,
                    'slot_id' => (int) $slot->id,
                    'teacher_id' => (int) $slot->teacher_id,
                    'teacher_photo' => $teacherPhoto,
                    'date' => $slot->date,
                    'start_time' => $slot->start_time,
                    'end_time' => $slot->end_time,
                    'action' => 'join_booked_session',
                ];

                try {
                    broadcast(new \App\Events\TeacherStartedSession((int) $student->id, $notificationData));
                } catch (\Throwable $e) {
                    Log::warning('TeacherStartedSession broadcast failed: '.$e->getMessage(), [
                        'booking_id' => $booking->id,
                        'student_id' => $student->id,
                    ]);
                }

                try {
                    if (Cache::add("booking_entry_notify:teacher:{$booking->id}", true, now()->addSeconds(120))) {
                        $body = $studentAlreadyJoined
                            ? "المعلم {$user->name} دخل غرفة الحصة الآن."
                            : "المعلم {$user->name} دخل غرفة الحصة المجدولة الآن وهو بانتظارك للبدء.";

                        $student->notify(new \App\Notifications\DynamicNotification(
                            'بدأت حصتك الآن 🎥',
                            $body,
                            'teacher_started_session',
                            $notificationData
                        ));

                        try {
                            app(\App\Services\NotificationCenterService::class)->notifyUser(
                                $student,
                                'booking_reminder',
                                'بدأت حصتك الآن 🎥',
                                $body,
                                array_merge($notificationData, [
                                    'target_id' => (string) $booking->id,
                                ]),
                                [
                                    'channel_id' => 'wartil_bookings',
                                    'app_type' => \App\Models\UserDeviceToken::APP_STUDENT,
                                    'persist_in_app' => false,
                                ]
                            );
                        } catch (\Throwable $fcmErr) {
                            Log::warning('Student FCM Push Error (Start Booked Session): '.$fcmErr->getMessage(), [
                                'booking_id' => $booking->id,
                                'student_id' => $student->id,
                            ]);
                        }
                    }
                } catch (\Throwable $e) {
                    Log::warning('Student Notify Error (Start Session): '.$e->getMessage(), [
                        'booking_id' => $booking->id,
                        'student_id' => $student->id,
                    ]);
                }
            }

            return response()->json([
                'status' => true,
                'data' => [
                    'token' => $token,
                    'channel' => $booking->channel_name,
                    'uid' => (int) $user->id,
                    'is_recording' => ! empty($sid ?? $booking->agora_sid),
                ],
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Start Booked Session Error: '.$e->getMessage());

            return response()->json(['status' => false, 'message' => 'خطأ في بدء الجلسة.'], 500);
        }
    }

    public function endBookedSession(Request $request)
    {
        $request->validate(['call_session_id' => 'required|exists:slot_bookings,id'], [
            'call_session_id.required' => 'معرف الجلسة مطلوب.',
            'call_session_id.exists' => 'الجلسة غير موجودة.',
        ]);

        $user = auth()->user();

        try {
            $outcome = DB::transaction(function () use ($request, $user) {
                $booking = SlotBooking::with('slot.teacher')
                    ->whereKey($request->call_session_id)
                    ->lockForUpdate()
                    ->firstOrFail();
                $slot = $booking->slot;

                if (! $slot || ! $slot->teacher || (int) $slot->teacher->user_id !== (int) $user->id) {
                    return ['outcome' => 'forbidden'];
                }

                if ($booking->status === 'completed') {
                    return ['outcome' => 'already_completed'];
                }

                if (in_array($booking->status, ['cancelled', 'missed'], true)) {
                    return ['outcome' => 'invalid_status'];
                }

                $now = Carbon::now();
                $sessionStart = $booking->teacher_joined_at
                    ?? $booking->started_at
                    ?? Carbon::parse($slot->date.' '.$slot->start_time);
                $actualDuration = max(0, (int) ceil($sessionStart->diffInSeconds($now, false) / 60));

                $alreadyCredited = ! is_null($booking->ended_at) || ((float) ($booking->teacher_earnings ?? 0)) > 0;
                $minutesToCredit = (int) ($booking->deducted_minutes > 0 ? $booking->deducted_minutes : $actualDuration);
                $studentRegion = $booking->student_region;
                $teacherEarnings = (float) ($booking->teacher_earnings ?? 0.0);

                if (! $alreadyCredited) {
                    $teacher = Teacher::lockForUpdate()->find($slot->teacher_id);
                    $student = Student::withTrashed()
                        ->with('country')
                        ->where('user_id', $booking->user_id)
                        ->first() ?? new Student;

                    if ($teacher && $minutesToCredit > 0) {
                        $teacher->increment('minutes', $minutesToCredit);
                        $earningsData = app(PricingEngineService::class)->processSessionEarnings(
                            $teacher,
                            $student,
                            $minutesToCredit
                        );
                        $studentRegion = $earningsData['region'];
                        $teacherEarnings = $earningsData['earnings'];
                    } else {
                        $studentRegion = app(PricingEngineService::class)->getStudentRegion($student);
                    }

                    Log::info("Session ended: {$minutesToCredit} minutes added to teacher {$slot->teacher_id}");
                } else {
                    Log::info("Session re-ended within slot window (payout already credited): Booking ID {$booking->id}");
                }

                $initialRecordingUrl = $booking->recording_url
                    ?: ((! empty($booking->agora_sid) && ! empty($booking->channel_name))
                        ? AgoraService::buildRecordingUrl($booking->agora_sid, $booking->channel_name)
                        : null);

                $booking->update([
                    'ended_at' => $now,
                    'actual_duration' => $actualDuration,
                    'status' => 'completed',
                    'recording_url' => $initialRecordingUrl,
                    'student_region' => $studentRegion,
                    'teacher_earnings' => $teacherEarnings,
                ]);

                return [
                    'outcome' => 'completed',
                    'booking' => $booking->fresh(),
                    'actual_duration' => $actualDuration,
                    'recording_url' => $initialRecordingUrl,
                    'should_stop_recording' => ! $alreadyCredited
                        && ! empty($booking->agora_sid)
                        && ! empty($booking->agora_resource_id),
                ];
            });

            if ($outcome['outcome'] === 'forbidden') {
                return response()->json(['status' => false, 'message' => 'غير مصرح لك بإنهاء هذه الجلسة.'], 403);
            }

            if ($outcome['outcome'] === 'already_completed') {
                return response()->json(['status' => true, 'message' => 'هذه الجلسة منتهية مسبقاً.']);
            }

            if ($outcome['outcome'] === 'invalid_status') {
                return response()->json(['status' => false, 'message' => 'لا يمكن إنهاء جلسة ملغاة أو فائتة.'], 400);
            }

            /** @var SlotBooking $completedBooking */
            $completedBooking = $outcome['booking'];
            $actualDuration = $outcome['actual_duration'];
            $recordingUrl = $outcome['recording_url'];

            // Stop Agora recording outside the DB transaction so external HTTP calls never hold row locks
            if ($outcome['should_stop_recording']) {
                try {
                    $fileName = $this->agoraService->stop(
                        $completedBooking->agora_resource_id,
                        $completedBooking->agora_sid,
                        $completedBooking->channel_name,
                        AgoraService::recorderUid()
                    );

                    $resolvedUrl = AgoraService::buildRecordingUrl(
                        $completedBooking->agora_sid,
                        $completedBooking->channel_name,
                        is_string($fileName) ? $fileName : null
                    );

                    if ($resolvedUrl !== null && $resolvedUrl !== $recordingUrl) {
                        $recordingUrl = $resolvedUrl;
                        $completedBooking->update(['recording_url' => $recordingUrl]);
                    }
                } catch (\Throwable $e) {
                    Log::error('Agora Stop Recording Error: '.$e->getMessage());
                }
            }

            $this->notifyStudentSessionEnded($completedBooking, $user->name, $actualDuration);

            return response()->json([
                'status' => true,
                'message' => 'تم إنهاء الجلسة بنجاح وتوثيق أرباحك.',
                'data' => [
                    'duration' => $actualDuration,
                    'recording_url' => $recordingUrl,
                ],
            ]);
        } catch (\Throwable $e) {
            Log::error('End Session Error: '.$e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ تقني أثناء إنهاء الجلسة.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    private function notifyStudentSessionEnded($booking, $teacherName, $duration)
    {
        try {
            $student = \App\Models\User::find($booking->user_id);
            if ($student) {
                $data = [
                    'call_session_id' => $booking->id,
                    'duration' => $duration,
                    'teacher_name' => $teacherName,
                ];
                broadcast(new \App\Events\TeacherEndedSession($student->id, $data));
                $student->notify(new \App\Notifications\DynamicNotification(
                    'انتهت الحصة القرآنية ✅',
                    "أنهى المعلم {$teacherName} الجلسة. نرجو أن تكون قد استفدت، يمكنك تقييم المعلم الآن.",
                    'session_ended',
                    $data
                ));

                try {
                    app(\App\Services\NotificationCenterService::class)->notifyUser(
                        $student,
                        'booking_reminder',
                        'انتهت الحصة القرآنية ✅',
                        "أنهى المعلم {$teacherName} الجلسة. نرجو أن تكون قد استفدت، يمكنك تقييم المعلم الآن.",
                        array_merge($data, [
                            'target_id' => (string) $booking->id,
                            'event' => 'session_ended',
                        ]),
                        [
                            'channel_id' => 'wartil_bookings',
                            'app_type' => \App\Models\UserDeviceToken::APP_STUDENT,
                            'persist_in_app' => false,
                        ]
                    );
                } catch (\Throwable $fcmErr) {
                    Log::warning('Student FCM Push Error (End Booked Session): '.$fcmErr->getMessage(), [
                        'booking_id' => $booking->id,
                        'student_id' => $student->id,
                    ]);
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Notification Error: '.$e->getMessage());
        }
    }
}
