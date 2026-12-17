<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Models\CallSession;
use App\Models\SlotBooking;
use App\Models\TeacherReport;
use App\Services\AgoraService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class StudentBookingController extends Controller
{
    protected $agoraService;

    public function __construct(AgoraService $agoraService)
    {
        $this->agoraService = $agoraService;
    }

    public function getStudentBookings(Request $request)
    {
        try {
            $user = auth()->user();
            $now = Carbon::now();

            $allBookings = SlotBooking::with(['slot.teacher.user'])
                ->where('user_id', $user->id)
                ->where('status', '!=', 'cancelled')
                ->get();

            $bookingIds = $allBookings->pluck('id');
            $reportedBookingIds = $bookingIds->isNotEmpty()
                ? TeacherReport::whereIn('reportable_id', $bookingIds)
                    ->whereIn('reportable_type', [SlotBooking::class, 'App\\Models\\SlotBooking', 'SlotBooking'])
                    ->pluck('reportable_id')
                    ->map(fn ($id) => (int) $id)
                    ->all()
                : [];

            $processedBookings = $allBookings->map(function ($booking) use ($user, $reportedBookingIds) {
                $slot = $booking->slot;
                if (! $slot) {
                    return null;
                }

                $teacher = $slot->teacher;
                $slotStartDateTime = Carbon::parse($slot->date.' '.$slot->start_time);
                $slotEndDateTime = Carbon::parse($slot->date.' '.$slot->end_time);

                $callSession = CallSession::where('student_id', $user->id)
                    ->where('teacher_id', $slot->teacher_id)
                    ->where('started_at', $slotStartDateTime->toDateTimeString())
                    ->first();

                $isPast = $slotEndDateTime->isPast()
                    || in_array($booking->status, ['cancelled', 'missed'], true)
                    || optional($callSession)->status === 'ended';
                $displayStatus = (! $isPast && $booking->status === 'completed')
                    ? 'ongoing'
                    : $booking->status;
                $recordingUrl = $booking->recording_url ?: optional($callSession)->recording_url;

                return [
                    'booking_id' => $booking->id,
                    'status' => $displayStatus,
                    'slot_details' => [
                        'id' => $slot->id,
                        'date' => $slot->date,
                        'start_time' => $slot->start_time,
                        'end_time' => $slot->end_time,
                    ],
                    'teacher' => [
                        'name' => optional($teacher->user)->name ?? 'معلم ورتل',
                        'photo' => $teacher->profile_photo_path ? asset('storage/'.$teacher->profile_photo_path) : null,
                    ],
                    'session_record' => [
                        'recording_url' => $recordingUrl,
                        'is_available' => ! empty($recordingUrl),
                        'is_reported' => in_array((int) $booking->id, $reportedBookingIds, true),
                    ],
                    'is_past' => $isPast,
                ];
            })->filter()->values();

            return response()->json([
                'status' => true,
                'message' => 'تم استرجاع سجل الحجوزات بنجاح.',
                'data' => [
                    'upcoming' => $processedBookings->where('is_past', false)->values(),
                    'history' => $processedBookings->where('is_past', true)->values(),
                ],
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Get Bookings Error: '.$e->getMessage());

            return response()->json(['status' => false, 'message' => 'حدث خطأ في الخادم.'], 500);
        }
    }

    public function getUpcomingBookings(Request $request)
    {
        try {
            $user = auth()->user();
            $now = Carbon::now();
            $perPage = $request->get('per_page', 10);

            $bookingsPaginator = SlotBooking::with(['slot.teacher.user'])
                ->join('teacher_slots', 'slot_bookings.teacher_slot_id', '=', 'teacher_slots.id')
                ->where('slot_bookings.user_id', $user->id)
                ->whereIn('slot_bookings.status', ['scheduled', 'ongoing', 'completed'])
                ->where(function ($query) use ($now) {
                    $query->where('teacher_slots.date', '>', $now->toDateString())
                        ->orWhere(function ($q) use ($now) {
                            $q->where('teacher_slots.date', $now->toDateString())
                                ->where('teacher_slots.end_time', '>', $now->toTimeString());
                        });
                })
                ->orderBy('teacher_slots.date', 'asc')
                ->orderBy('teacher_slots.start_time', 'asc')
                ->select('slot_bookings.*')
                ->paginate($perPage);

            $bookingsPaginator->getCollection()->transform(function ($booking) use ($user, $now) {
                $slot = $booking->slot;
                $teacher = $slot->teacher;
                $slotStart = Carbon::parse($slot->date.' '.$slot->start_time);
                $slotEnd = Carbon::parse($slot->date.' '.$slot->end_time);

                $callSession = CallSession::where('student_id', $user->id)
                    ->where('teacher_id', $teacher->id)
                    ->where('started_at', $slotStart->toDateTimeString())
                    ->first();

                $canJoin = $now->copy()->addMinutes(5)->greaterThanOrEqualTo($slotStart)
                    && $now->lessThanOrEqualTo($slotEnd);

                return [
                    'booking_id' => $booking->id,
                    'slot_id' => $slot->id,
                    'date' => $slot->date,
                    'start_time' => $slot->start_time,
                    'end_time' => $slot->end_time,
                    'teacher_name' => optional($teacher->user)->name ?? 'معلم ورتل',
                    'teacher_photo' => $teacher->profile_photo_path ? asset('storage/'.$teacher->profile_photo_path) : null,
                    'call_id' => optional($callSession)->id,
                    'channel_name' => $booking->channel_name ?: optional($callSession)->channel_name,
                    'can_join' => $canJoin,
                ];
            });

            return response()->json([
                'status' => true,
                'message' => 'تم استرجاع الحجوزات القادمة بنجاح.',
                'data' => $bookingsPaginator,
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Upcoming Bookings Error: '.$e->getMessage());

            return response()->json(['status' => false, 'message' => 'حدث خطأ أثناء جلب البيانات.'], 500);
        }
    }

    public function getBookingsHistory(Request $request)
    {
        try {
            $user = auth()->user();
            $perPage = $request->get('per_page', 10);

            $history = SlotBooking::with(['slot.teacher.user', 'slot.teacher.application'])
                ->join('teacher_slots', 'slot_bookings.teacher_slot_id', '=', 'teacher_slots.id')
                ->where('slot_bookings.user_id', $user->id)
                ->where(function ($query) {
                    $query->where('slot_bookings.status', 'completed')
                        ->orWhere('teacher_slots.date', '<', now()->toDateString());
                })
                ->orderBy('teacher_slots.date', 'desc')
                ->orderBy('teacher_slots.start_time', 'desc')
                ->select('slot_bookings.*')
                ->paginate($perPage);

            // 1. جلب صورة الطالب المسجل دخوله مرة واحدة خارج الحلقة التكرارية
            $studentPhotoPath = \App\Models\Student::where('user_id', $user->id)->value('profile_photo_path');
            $studentImageUrl = $studentPhotoPath
                ? (filter_var($studentPhotoPath, FILTER_VALIDATE_URL) ? $studentPhotoPath : asset('storage/'.ltrim($studentPhotoPath, '/')))
                : null;

            $historyBookingIds = $history->getCollection()->pluck('id');
            $reportedHistoryIds = $historyBookingIds->isNotEmpty()
                ? TeacherReport::whereIn('reportable_id', $historyBookingIds)
                    ->whereIn('reportable_type', [SlotBooking::class, 'App\\Models\\SlotBooking', 'SlotBooking'])
                    ->pluck('reportable_id')
                    ->map(fn ($id) => (int) $id)
                    ->all()
                : [];

            $history->getCollection()->transform(function ($booking) use ($user, $studentImageUrl, $reportedHistoryIds) {
                $slot = $booking->slot;
                $teacher = $slot->teacher;
                $slotStart = Carbon::parse($slot->date.' '.$slot->start_time);

                $callSession = CallSession::where('student_id', $user->id)
                    ->where('teacher_id', $teacher->id)
                    ->where('started_at', $slotStart->toDateTimeString())
                    ->first();

                // جلب صورة المعلم بأمان (في حال احتجتها أيضاً)
                $teacherPhotoPath = $teacher?->application?->profile_photo_path ?? $teacher?->profile_photo_path;
                $teacherImageUrl = $teacherPhotoPath
                    ? (filter_var($teacherPhotoPath, FILTER_VALIDATE_URL) ? $teacherPhotoPath : asset('storage/'.ltrim($teacherPhotoPath, '/')))
                    : null;

                $recordingUrl = $booking->recording_url ?: optional($callSession)->recording_url;
                $duration = ($booking->actual_duration !== null && ($booking->actual_duration > 0 || $booking->status === 'completed'))
                    ? (int) $booking->actual_duration
                    : optional($callSession)->duration_minutes;

                return [
                    'booking_id' => $booking->id,
                    'slot_id' => $slot->id,
                    'date' => $slot->date,
                    'time' => $slot->start_time.' - '.$slot->end_time,
                    'teacher_name' => optional($teacher->user)->name ?? 'معلم ورتل',
                    'teacher_image_url' => $teacherImageUrl, // 👨‍🏫 رابط صورة المعلم
                    'student_image_url' => $studentImageUrl, // 🧑‍🎓 رابط صورة الطالب
                    'status' => $booking->status,
                    'recording_url' => $recordingUrl, // 🚀 رابط التسجيل
                    'is_reported' => in_array((int) $booking->id, $reportedHistoryIds, true),
                    'duration' => $duration,
                ];
            });

            return response()->json([
                'status' => true,
                'message' => 'تم استرجاع سجل الحجوزات بنجاح.',
                'data' => $history,
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Bookings History Error: '.$e->getMessage());

            return response()->json(['status' => false, 'message' => 'حدث خطأ أثناء جلب السجل.'], 500);
        }
    }

    public function joinBookedSession(Request $request)
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'call_session_id' => 'required|exists:slot_bookings,id',
        ], [
            'call_session_id.required' => 'معرف الجلسة مطلوب.',
            'call_session_id.exists' => 'عذراً، هذه الجلسة غير موجودة في سجلاتنا.',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => false, 'message' => $validator->errors()->first()], 422);
        }

        $user = auth()->user();

        try {
            $booking = SlotBooking::with('slot.teacher.user')->findOrFail($request->call_session_id);
            $slot = $booking->slot;

            if ($booking->user_id !== $user->id) {
                return response()->json(['status' => false, 'message' => 'غير مصرح لك بالدخول إلى هذه الجلسة.'], 403);
            }

            $now = Carbon::now();
            $startTime = Carbon::parse($slot->date.' '.$slot->start_time);
            $slotEndTime = $slot->end_time ? Carbon::parse($slot->date.' '.$slot->end_time) : null;

            if (in_array($booking->status, ['cancelled', 'missed'], true)) {
                return response()->json(['status' => false, 'message' => 'انتهت هذه الجلسة بالفعل ولا يمكن الانضمام إليها.'], 400);
            }

            if ($slotEndTime && $now->greaterThan($slotEndTime)) {
                return response()->json(['status' => false, 'message' => 'انتهت هذه الجلسة بالفعل ولا يمكن الانضمام إليها.'], 400);
            }

            if ($booking->status === 'completed' && $slotEndTime === null) {
                return response()->json(['status' => false, 'message' => 'انتهت هذه الجلسة بالفعل ولا يمكن الانضمام إليها.'], 400);
            }

            if ($now->lessThan($startTime->copy()->subMinutes(5))) {
                $waitMinutes = $now->diffInMinutes($startTime);

                return response()->json([
                    'status' => false,
                    'message' => 'موعد الحصة لم يحن بعد. يرجى الانتظار، سيبدأ الرابط بالعمل خلال '.($waitMinutes - 5).' دقيقة.',
                    'data' => [
                        'start_time' => $startTime->format('h:i A'),
                        'wait_minutes' => $waitMinutes - 5,
                    ],
                ], 425);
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

            if (is_null($booking->student_joined_at)) {
                $booking->update(['student_joined_at' => $now]);
            }

            if (in_array($booking->status, ['scheduled', 'completed'], true)) {
                $booking->update(['status' => 'ongoing']);
            }
            $expireSeconds = ($slotEndTime && $slotEndTime->greaterThan($now))
                ? min(AgoraService::MAX_TOKEN_EXPIRE_SECONDS, max(300, (int) $now->diffInSeconds($slotEndTime) + 900))
                : AgoraService::DEFAULT_TOKEN_EXPIRE_SECONDS;
            $token = $this->agoraService->generateToken($booking->channel_name, (int) $user->id, 'publisher', $expireSeconds);
            if (! $token) {
                return response()->json([
                    'status' => false,
                    'message' => 'حدث خطأ تقني أثناء محاولة الانضمام، يرجى المحاولة مرة أخرى.',
                    'error' => config('app.debug') ? 'Agora token generation failed.' : null,
                ], 500);
            }
            $this->notifyTeacherOfJoin($booking, $slot, $user);

            return response()->json([
                'status' => true,
                'message' => 'تم الاتصال بالخادم، جاري دخول الغرفة..',
                'data' => [
                    'call_session_id' => $booking->id,
                    'channel_name' => $booking->channel_name,
                    'agora_token' => $token,
                    'uid' => (int) $user->id,
                    'teacher_name' => optional(optional($slot->teacher)->user)->name,
                ],
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Professional Join Session Error: '.$e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ تقني أثناء محاولة الانضمام، يرجى المحاولة مرة أخرى.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    private function notifyTeacherOfJoin(SlotBooking $booking, $slot, $studentUser): void
    {
        if (! $slot) {
            return;
        }

        $studentName = $studentUser->name ?? 'طالب';
        $studentPhotoPath = optional($studentUser->studentProfile)->profile_photo_path;
        $studentPhoto = $studentPhotoPath
            ? (filter_var($studentPhotoPath, FILTER_VALIDATE_URL) ? $studentPhotoPath : asset('storage/'.ltrim($studentPhotoPath, '/')))
            : null;

        $notificationData = [
            'call_session_id' => (int) $booking->id,
            'channel_name' => $booking->channel_name,
            'student_name' => $studentName,
            'booking_id' => (int) $booking->id,
            'slot_id' => (int) $slot->id,
            'student_id' => (int) $booking->user_id,
            'student_photo' => $studentPhoto,
            'date' => $slot->date,
            'start_time' => $slot->start_time,
            'end_time' => $slot->end_time,
            'action' => 'start_booked_session',
        ];

        try {
            broadcast(new \App\Events\StudentJoinedSession((int) $slot->teacher_id, $notificationData));
        } catch (\Throwable $e) {
            Log::warning('StudentJoinedSession broadcast failed: '.$e->getMessage(), [
                'booking_id' => $booking->id,
                'teacher_id' => $slot->teacher_id,
            ]);
        }

        $teacherUser = optional(optional($slot)->teacher)->user;
        if (! $teacherUser) {
            return;
        }

        try {
            if (Cache::add("booking_entry_notify:student:{$booking->id}", true, now()->addSeconds(120))) {
                $body = ! is_null($booking->teacher_joined_at)
                    ? "انضم الطالب {$studentName} إلى غرفة الحصة الآن."
                    : "انضم الطالب {$studentName} إلى الحصة المجدولة الآن، يمكنك الدخول والبدء.";

                $teacherUser->notify(new \App\Notifications\DynamicNotification(
                    'الطالب في غرفة الحصة ⏳',
                    $body,
                    'student_joined',
                    $notificationData
                ));
            }
        } catch (\Throwable $e) {
            Log::warning('Teacher Notify Error (Student Joined): '.$e->getMessage(), [
                'booking_id' => $booking->id,
                'teacher_id' => $slot->teacher_id,
            ]);
        }
    }

    public function leaveBookedSession(Request $request)
    {
        $request->validate([
            'call_session_id' => 'required|exists:slot_bookings,id',
        ]);

        $user = auth()->user();

        try {
            $booking = SlotBooking::with('slot.teacher.user')->findOrFail($request->call_session_id);

            if ($booking->user_id !== $user->id) {
                return response()->json(['status' => false, 'message' => 'غير مصرح لك.'], 403);
            }
            if (in_array($booking->status, ['completed', 'cancelled', 'missed'])) {
                return response()->json(['status' => true, 'message' => 'الجلسة منتهية بالفعل.']);
            }

            try {
                $teacherUser = optional($booking->slot->teacher)->user;
                if ($teacherUser) {
                    $notificationData = [
                        'call_session_id' => $booking->id,
                        'student_name' => $user->name,
                        'event' => 'student_left',
                    ];
                    broadcast(new \App\Events\StudentLeftSession($booking->slot->teacher_id, $notificationData));
                }
            } catch (\Throwable $e) {
                Log::error('Teacher Leave Notification Error: '.$e->getMessage());
            }

            return response()->json([
                'status' => true,
                'message' => 'تمت المغادرة بنجاح. يمكنك العودة للجلسة طالما أنها مستمرة.',
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Leave Booked Session Error: '.$e->getMessage());

            return response()->json(['status' => false, 'message' => 'حدث خطأ أثناء محاولة المغادرة.'], 500);
        }
    }
}
