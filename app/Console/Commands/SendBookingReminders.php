<?php

namespace App\Console\Commands;

use App\Models\SlotBooking;
use App\Notifications\DynamicNotification;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class SendBookingReminders extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'bookings:send-reminders';

    /**
     * The console command description.
     */
    protected $description = 'إرسال تذكيرات تلقائية قبل موعد الحصة المجدولة بـ 10 دقائق وعند بدء الموعد';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $now = Carbon::now();
        $dates = [
            $now->copy()->subDay()->toDateString(),
            $now->toDateString(),
            $now->copy()->addDay()->toDateString(),
        ];

        $bookings = SlotBooking::with([
            'slot.teacher.user',
            'user.studentProfile',
        ])
            ->whereIn('status', ['scheduled', 'ongoing'])
            ->whereHas('slot', function ($query) use ($dates) {
                $query->whereIn('date', $dates);
            })
            ->get();

        $soonSentCount = 0;
        $startedSentCount = 0;

        foreach ($bookings as $booking) {
            $slot = $booking->slot;
            if (! $slot || ! $slot->date || ! $slot->start_time) {
                continue;
            }

            $slotStart = Carbon::parse($slot->date.' '.$slot->start_time);
            $studentUser = $booking->user;
            $teacherUser = optional($slot->teacher)->user;
            $teacherName = optional($teacherUser)->name ?? 'معلم ورتل';
            $studentName = optional($studentUser)->name ?? 'طالب';

            $basePayload = [
                'booking_id' => (int) $booking->id,
                'call_session_id' => (int) $booking->id,
                'slot_id' => (int) $slot->id,
                'channel_name' => $booking->channel_name,
                'date' => $slot->date,
                'start_time' => $slot->start_time,
                'end_time' => $slot->end_time,
            ];

            // 1. Reminder 1 — Starting Soon (10 minutes before start_time, 5-minute safe catch window)
            if (
                $booking->status === 'scheduled'
                && $now->between($slotStart->copy()->subMinutes(10), $slotStart->copy()->subMinutes(5))
            ) {
                if (Cache::add("booking_reminder:soon:{$booking->id}", true, now()->addHours(24))) {
                    $formattedStartTime = $slotStart->format('h:i A');

                    if ($studentUser) {
                        $this->sendNotificationSafely(
                            $studentUser,
                            new DynamicNotification(
                                'اقترب موعد حصتك ⏰',
                                "تبقّى 10 دقائق على بدء حصتك مع المعلم {$teacherName} الساعة {$formattedStartTime}. استعد للانضمام!",
                                'booking_starting_soon',
                                array_merge($basePayload, [
                                    'teacher_id' => (int) $slot->teacher_id,
                                    'teacher_name' => $teacherName,
                                    'action' => 'open_booking',
                                ])
                            ),
                            'starting_soon_student',
                            $booking->id
                        );
                    }

                    if ($teacherUser) {
                        $this->sendNotificationSafely(
                            $teacherUser,
                            new DynamicNotification(
                                'اقترب موعد حصتك القادمة ⏰',
                                "تبقّى 10 دقائق على بدء حصتك مع الطالب {$studentName} الساعة {$formattedStartTime}.",
                                'booking_starting_soon',
                                array_merge($basePayload, [
                                    'student_id' => (int) $booking->user_id,
                                    'student_name' => $studentName,
                                    'action' => 'open_booking',
                                ])
                            ),
                            'starting_soon_teacher',
                            $booking->id
                        );
                    }

                    $soonSentCount++;
                }
            }

            // 2. Reminder 2 — Session Time Started (start_time to start_time + 5 minutes)
            if ($now->between($slotStart, $slotStart->copy()->addMinutes(5))) {
                $shouldNotifyStudent = $studentUser && is_null($booking->student_joined_at);
                $shouldNotifyTeacher = $teacherUser && is_null($booking->teacher_joined_at);

                if (($shouldNotifyStudent || $shouldNotifyTeacher) && Cache::add("booking_reminder:started:{$booking->id}", true, now()->addHours(24))) {
                    if ($shouldNotifyStudent) {
                        $this->sendNotificationSafely(
                            $studentUser,
                            new DynamicNotification(
                                'بدأ موعد حصتك الآن 🎥',
                                "حان الآن موعد حصتك مع المعلم {$teacherName}، يمكنك الدخول إلى الغرفة الآن.",
                                'booking_started_now',
                                array_merge($basePayload, [
                                    'teacher_id' => (int) $slot->teacher_id,
                                    'teacher_name' => $teacherName,
                                    'action' => 'join_booked_session',
                                ])
                            ),
                            'started_now_student',
                            $booking->id
                        );
                    }

                    if ($shouldNotifyTeacher) {
                        $this->sendNotificationSafely(
                            $teacherUser,
                            new DynamicNotification(
                                'بدأ موعد حصتك الآن 🎥',
                                "حان الآن موعد حصتك مع الطالب {$studentName}، يمكنك بدء الجلسة الآن.",
                                'booking_started_now',
                                array_merge($basePayload, [
                                    'student_id' => (int) $booking->user_id,
                                    'student_name' => $studentName,
                                    'action' => 'start_booked_session',
                                ])
                            ),
                            'started_now_teacher',
                            $booking->id
                        );
                    }

                    $startedSentCount++;
                }
            }
        }

        $this->info("Booking reminders processed. Starting soon: {$soonSentCount}, Started now: {$startedSentCount}.");

        return self::SUCCESS;
    }

    private function sendNotificationSafely($user, DynamicNotification $notification, string $context, int $bookingId): void
    {
        try {
            $user->notify($notification);
        } catch (\Throwable $e) {
            Log::warning("Booking reminder notification failed ({$context}): ".$e->getMessage(), [
                'booking_id' => $bookingId,
                'user_id' => $user->id ?? null,
            ]);
        }
    }
}

