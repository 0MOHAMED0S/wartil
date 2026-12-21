<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\DeleteDaySlotsRequest;
use App\Http\Requests\Teacher\SetAvailabilityRequest;
use App\Models\SlotBooking;
use App\Models\TeacherSlot;
use App\Models\UserDeviceToken;
use App\Models\UserPackage;
use App\Services\NotificationCenterService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TeacherSlotController extends Controller
{
    public function setAvailability(SetAvailabilityRequest $request)
    {
        // التحقق يتم تلقائياً قبل دخول الدالة
        $teacher = $request->user()->teacherProfile;

        if (! $teacher) {
            return response()->json([
                'status' => false,
                'message' => 'عذراً، يجب إكمال ملف المعلم أولاً.',
            ], 403);
        }

        try {
            $date = $request->date;
            $startTime = Carbon::parse($date.' '.$request->start_time);
            $endTime = TeacherSlot::resolveEndDateTime($date, $request->start_time, $request->end_time);
            $duration = 30;

            return DB::transaction(function () use ($startTime, $endTime, $teacher, $date, $duration) {

                $existingRanges = TeacherSlot::where('teacher_id', $teacher->id)
                    ->where('date', $date)
                    ->get(['start_time', 'end_time'])
                    ->map(function (TeacherSlot $slot): ?array {
                        $rangeStart = TeacherSlot::parseTimeToMinutes($slot->start_time);
                        $rangeEnd = TeacherSlot::resolveEndMinutes((string) $slot->start_time, (string) $slot->end_time);

                        if ($rangeStart === null || $rangeEnd === null) {
                            return null;
                        }

                        return [
                            'start' => $rangeStart,
                            'end' => $rangeEnd,
                        ];
                    })
                    ->filter()
                    ->values()
                    ->all();

                $slotsToInsert = [];
                $tempStart = $startTime->copy();

                while ($tempStart->copy()->addMinutes($duration) <= $endTime) {
                    $slotStart = $tempStart->format('H:i:s');
                    $slotEnd = $tempStart->copy()->addMinutes($duration)->format('H:i:s');

                    $candStart = TeacherSlot::parseTimeToMinutes($slotStart);
                    $candEnd = TeacherSlot::resolveEndMinutes($slotStart, $slotEnd);

                    $hasOverlap = false;
                    if ($candStart !== null && $candEnd !== null) {
                        foreach ($existingRanges as $range) {
                            if ($candStart < $range['end'] && $candEnd > $range['start']) {
                                $hasOverlap = true;
                                break;
                            }
                        }
                    }

                    if (! $hasOverlap) {
                        $slotsToInsert[] = [
                            'teacher_id' => $teacher->id,
                            'date' => $date,
                            'start_time' => $slotStart,
                            'end_time' => $slotEnd,
                            'is_booked' => false,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];

                        if ($candStart !== null && $candEnd !== null) {
                            $existingRanges[] = [
                                'start' => $candStart,
                                'end' => $candEnd,
                            ];
                        }
                    }
                    $tempStart->addMinutes($duration);
                }

                if (count($slotsToInsert) > 0) {
                    TeacherSlot::insert($slotsToInsert);
                }

                return response()->json([
                    'status' => true,
                    'message' => count($slotsToInsert) > 0
                        ? 'تم إضافة '.count($slotsToInsert).' حصة بنجاح.'
                        : 'المواعيد المختارة موجودة بالفعل مسبقاً.',
                    'data' => [
                        'added_count' => count($slotsToInsert),
                        'date' => $date,
                    ],
                ], 201);
            });
        } catch (\Throwable $e) {
            Log::error('Teacher Availability Error: '.$e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ أثناء معالجة الطلب، يرجى المحاولة لاحقاً.',
            ], 500);
        }
    }

    public function getMySlots(Request $request)
    {
        try {
            $user = $request->user();
            $teacher = $user->teacherProfile;

            if (! $teacher) {
                return response()->json([
                    'status' => false,
                    'message' => 'عذراً، لم يتم العثور على ملف تعريف المعلم.',
                ], 404);
            }

            // 1️⃣ تحديد عدد العناصر في الصفحة (مثلاً 15 سجل)
            $perPage = $request->get('per_page', 20);

            // 2️⃣ جلب البيانات مع التصفح (Pagination)
            // نستخدم simplePaginate إذا كنا لا نحتاج لعدد الصفحات الكلي (أسرع) أو paginate العادي
            $slotsQuery = TeacherSlot::where('teacher_id', $teacher->id)
                ->where('date', '>=', now()->toDateString())
                ->orderBy('date', 'asc')
                ->orderBy('start_time', 'asc');

            $slotsPaginator = $slotsQuery->paginate($perPage);

            // 3️⃣ تجميع النتائج حسب التاريخ بعد الجلب (للحفاظ على شكل البيانات المريح للـ Mobile)
            $groupedSlots = $slotsPaginator->getCollection()->groupBy('date');

            // 4️⃣ بناء الاستجابة الاحترافية
            return response()->json([
                'status' => true,
                'message' => 'تم جلب جدول المواعيد بنجاح.',
                'data' => [
                    'calendar' => $groupedSlots, // المواعيد مجمعة حسب اليوم
                    'pagination' => [
                        'total' => $slotsPaginator->total(),
                        'count' => $slotsPaginator->count(),
                        'per_page' => $slotsPaginator->perPage(),
                        'current_page' => $slotsPaginator->currentPage(),
                        'total_pages' => $slotsPaginator->lastPage(),
                        'next_page_url' => $slotsPaginator->nextPageUrl(),
                        'prev_page_url' => $slotsPaginator->previousPageUrl(),
                    ],
                ],
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Teacher GetMySlots Error: '.$e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ أثناء جلب المواعيد، يرجى المحاولة لاحقاً.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    public function deleteSlot(Request $request, $id)
    {
        try {
            $teacher = $request->user()->teacherProfile;

            if (! $teacher) {
                return response()->json([
                    'status' => false,
                    'message' => 'عذراً، لم يتم العثور على ملف المعلم.',
                ], 404);
            }

            // البحث عن الموعد والتأكد أنه يخص المعلم المسجل دخوله
            $slot = TeacherSlot::where('id', $id)
                ->where('teacher_id', $teacher->id)
                ->first();

            if (! $slot) {
                return response()->json([
                    'status' => false,
                    'message' => 'الموعد غير موجود أو لا تملك صلاحية حذفه.',
                ], 404);
            }

            // منع حذف الموعد إذا كان محجوزاً من قبل طالب
            if ($slot->is_booked) {
                return response()->json([
                    'status' => false,
                    'message' => 'لا يمكن حذف موعد محجوز بالفعل.',
                ], 422);
            }

            $slot->delete();

            return response()->json([
                'status' => true,
                'message' => 'تم حذف الموعد بنجاح.',
            ], 200);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ أثناء الحذف.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    public function deleteDaySlots(DeleteDaySlotsRequest $request)
    {
        // 1️⃣ جلب بروفايل المعلم
        $teacher = $request->user()->teacherProfile;

        if (! $teacher) {
            return response()->json([
                'status' => false,
                'message' => 'عذراً، لم يتم العثور على ملف المعلم.',
            ], 404);
        }

        try {
            // 2️⃣ التأكد من وجود مواعيد قابلة للحذف قبل البدء
            $query = TeacherSlot::where('teacher_id', $teacher->id)
                ->where('date', $request->date)
                ->where('is_booked', false);

            $slotsCount = $query->count();

            if ($slotsCount === 0) {
                return response()->json([
                    'status' => false,
                    'message' => 'لا توجد مواعيد متاحة (غير محجوزة) للحذف في هذا التاريخ.',
                ], 404);
            }

            // 3️⃣ تنفيذ عملية الحذف
            $query->delete();

            return response()->json([
                'status' => true,
                'message' => "تم حذف $slotsCount موعد بنجاح.",
                'data' => [
                    'deleted_count' => $slotsCount,
                    'date' => $request->date,
                ],
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Bulk Delete Error: '.$e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ أثناء محاولة الحذف الجماعي، يرجى المحاولة لاحقاً.',
            ], 500);
        }
    }

    public function cancelSlotByTeacher(Request $request)
    {
        $request->validate([
            'slot_id' => 'required|exists:teacher_slots,id',
        ]);

        $teacherUser = auth()->user();
        $teacher = $teacherUser->teacher;

        if (! $teacher) {
            return response()->json(['status' => false, 'message' => 'غير مصرح لك.'], 403);
        }

        try {
            $result = DB::transaction(function () use ($request, $teacher) {
                $slot = TeacherSlot::where('id', $request->slot_id)
                    ->where('teacher_id', $teacher->id)
                    ->lockForUpdate()
                    ->first();

                if (! $slot) {
                    return ['outcome' => 'not_found'];
                }

                $slotStartDateTime = Carbon::parse($slot->date.' '.$slot->start_time);
                $now = Carbon::now();
                $hoursUntilSession = $now->diffInHours($slotStartDateTime, false);

                if ($hoursUntilSession < 12) {
                    return ['outcome' => 'too_late'];
                }

                if (! $slot->is_booked) {
                    return ['outcome' => 'not_booked'];
                }

                $booking = SlotBooking::where('teacher_slot_id', $slot->id)
                    ->where('status', 'scheduled')
                    ->lockForUpdate()
                    ->first();

                $studentId = null;
                $refundMinutes = 0;

                if ($booking) {
                    $studentId = $booking->user_id;
                    $refundMinutes = (int) ($booking->deducted_minutes ?? 0);

                    if ($refundMinutes > 0) {
                        $studentUser = \App\Models\User::find($studentId);
                        $ownerId = $studentUser ? $studentUser->accountOwner()->id : $studentId;
                        $userIds = array_unique([$studentId, $ownerId]);

                        // 1. Prefer an active, non-expired package
                        $userPackage = UserPackage::whereIn('user_id', $userIds)
                            ->whereIn('status', ['active', 'Active'])
                            ->where(function ($q) use ($now) {
                                $q->where('expires_at', '>', $now)->orWhereNull('expires_at');
                            })
                            ->orderByRaw("CASE WHEN user_id = {$studentId} THEN 1 ELSE 2 END")
                            ->orderBy('expires_at', 'desc')
                            ->lockForUpdate()
                            ->first();

                        if ($userPackage) {
                            $userPackage->increment('remaining_minutes', $refundMinutes);
                        } else {
                            // 2. Otherwise reactivate a non-expired exhausted package (or latest package as fallback)
                            $exhaustedPackage = UserPackage::whereIn('user_id', $userIds)
                                ->whereIn('status', ['exhausted', 'Exhausted', 'active', 'Active'])
                                ->where(function ($q) use ($now) {
                                    $q->where('expires_at', '>', $now)->orWhereNull('expires_at');
                                })
                                ->orderByRaw("CASE WHEN user_id = {$studentId} THEN 1 ELSE 2 END")
                                ->orderBy('id', 'desc')
                                ->lockForUpdate()
                                ->first();

                            if (! $exhaustedPackage) {
                                $exhaustedPackage = UserPackage::whereIn('user_id', $userIds)
                                    ->orderByRaw("CASE WHEN user_id = {$studentId} THEN 1 ELSE 2 END")
                                    ->latest('id')
                                    ->lockForUpdate()
                                    ->first();
                            }

                            if ($exhaustedPackage) {
                                $exhaustedPackage->update([
                                    'remaining_minutes' => $exhaustedPackage->remaining_minutes + $refundMinutes,
                                    'status' => 'active',
                                ]);
                            }
                        }
                    }

                    $booking->update(['status' => 'cancelled']);
                }

                $slot->update(['is_booked' => false]);

                return [
                    'outcome' => 'cancelled',
                    'slot' => $slot,
                    'student_id' => $studentId,
                    'refund_minutes' => $refundMinutes,
                ];
            });

            if ($result['outcome'] === 'not_found') {
                return response()->json(['status' => false, 'message' => 'الموعد غير موجود.'], 404);
            }

            if ($result['outcome'] === 'too_late') {
                return response()->json([
                    'status' => false,
                    'message' => 'عذراً، لا يمكن إلغاء الحجز قبل أقل من 12 ساعة من موعد الحصة. يرجى التواصل مع الإدارة في حالات الطوارئ.',
                ], 400);
            }

            if ($result['outcome'] === 'not_booked') {
                return response()->json(['status' => false, 'message' => 'هذا الموعد غير محجوز مسبقاً.'], 400);
            }

            if ($result['student_id']) {
                $this->notifyStudentCancellation(
                    $result['student_id'],
                    $teacherUser->name,
                    $result['slot'],
                    $result['refund_minutes'],
                    $teacherUser
                );
            }

            return response()->json([
                'status' => true,
                'message' => 'تم إلغاء الموعد بنجاح، وتمت إعادة الدقائق لرصيد الطالب.',
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Cancel Slot Error: '.$e->getMessage());

            return response()->json(['status' => false, 'message' => 'حدث خطأ أثناء الإلغاء.'], 500);
        }
    }

    private function notifyStudentCancellation($studentId, $teacherName, $slot, $refundMinutes, $teacherUser = null)
    {
        try {
            $student = \App\Models\User::find($studentId);
            $timeFormatted = Carbon::parse($slot->start_time)->format('h:i A');
            $notificationCenter = app(NotificationCenterService::class);
            $notificationData = [
                'target_id' => (string) $slot->id,
                'slot_id' => $slot->id,
                'teacher_name' => $teacherName,
                'date' => $slot->date,
                'start_time' => $slot->start_time,
                'refund_minutes' => (int) $refundMinutes,
                'cancelled_by' => 'teacher',
            ];

            if ($student) {
                $notificationCenter->notifyUser(
                    $student,
                    'booking_cancelled',
                    'إلغاء موعد من المعلم ❌',
                    "قام المعلم {$teacherName} بإلغاء موعدك يوم {$slot->date} الساعة {$timeFormatted}. تمت إعادة {$refundMinutes} دقيقة لرصيدك.",
                    $notificationData,
                    [
                        'channel_id' => 'wartil_bookings',
                        'app_type' => UserDeviceToken::APP_STUDENT,
                    ]
                );

                broadcast(new \App\Events\TeacherCancelledSlot($student->id, $notificationData));

                $student->notify(new \App\Notifications\DynamicNotification(
                    'إلغاء موعد ❌',
                    "قام المعلم {$teacherName} بإلغاء موعدك يوم {$slot->date}. تمت إعادة {$refundMinutes} دقيقة لرصيدك.",
                    'teacher_cancelled_slot',
                    array_merge($notificationData, ['_skip_database' => true])
                ));
            }

            if ($teacherUser) {
                $notificationCenter->notifyUser(
                    $teacherUser,
                    'booking_cancelled',
                    'تم إلغاء الموعد المحجوز',
                    "تم إلغاء موعدك يوم {$slot->date} الساعة {$timeFormatted} وإشعار الطالب وإعادة الدقائق لرصيده.",
                    $notificationData,
                    [
                        'channel_id' => 'wartil_bookings',
                        'app_type' => UserDeviceToken::APP_TEACHER,
                    ]
                );
            }
        } catch (\Throwable $e) {
            Log::error('Notification Error: '.$e->getMessage());
        }
    }
}
