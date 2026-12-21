<?php

namespace App\Console\Commands;

use App\Models\SlotBooking;
use App\Models\UserDeviceToken;
use App\Services\NotificationCenterService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendUnifiedBookingReminders extends Command
{
    protected $signature = 'notifications:send-booking-reminders';

    protected $description = 'إرسال تذكيرات الحجوزات الموحدة (In-App + FCM Push) قبل الموعد بـ 30 دقيقة و 5 دقائق دون تكرار';

    public function __construct(
        private readonly NotificationCenterService $notificationCenter
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $now = Carbon::now();
        $dates = [
            $now->copy()->subDay()->toDateString(),
            $now->toDateString(),
            $now->copy()->addDay()->toDateString(),
        ];

        $sent30m = 0;
        $sent5m = 0;

        SlotBooking::query()
            ->with(['slot.teacher.user', 'user'])
            ->whereIn('status', ['scheduled', 'ongoing'])
            ->whereHas('slot', function ($query) use ($dates) {
                $query->whereIn('date', $dates);
            })
            ->chunkById(100, function ($bookings) use ($now, &$sent30m, &$sent5m) {
                foreach ($bookings as $booking) {
                    $slot = $booking->slot;
                    if (! $slot || ! $slot->date || ! $slot->start_time) {
                        continue;
                    }

                    $slotStart = $slot->startDateTime();
                    $secondsUntilStart = $now->diffInSeconds($slotStart, false);

                    $is30mWindow = $booking->status === 'scheduled'
                        && $secondsUntilStart >= 25 * 60
                        && $secondsUntilStart <= 35 * 60;

                    $is5mWindow = $secondsUntilStart >= 60
                        && $secondsUntilStart <= 6 * 60;

                    if (! $is30mWindow && ! $is5mWindow) {
                        continue;
                    }

                    $studentUser = $booking->user;
                    $teacherUser = optional($slot->teacher)->user;
                    $teacherName = (string) (optional($teacherUser)->name ?? 'معلم ورتّل');
                    $studentName = (string) (optional($studentUser)->name ?? 'طالب');
                    $timeFormatted = $slotStart->format('h:i A');

                    $baseData = [
                        'target_id' => (string) $booking->id,
                        'booking_id' => (int) $booking->id,
                        'slot_id' => (int) $slot->id,
                        'channel_name' => (string) ($booking->channel_name ?? ''),
                        'date' => (string) $slot->date,
                        'start_time' => (string) $slot->start_time,
                        'end_time' => (string) ($slot->end_time ?? ''),
                        'action_url' => "wartil://bookings/{$booking->id}",
                    ];

                    if ($is30mWindow) {
                        if ($studentUser && $this->notificationCenter->claimReminderKey(
                            "booking:{$booking->id}:30m:student:{$studentUser->id}",
                            'booking_reminder',
                            $studentUser->id
                        )) {
                            $this->notificationCenter->notifyUser(
                                $studentUser,
                                'booking_reminder',
                                'تذكير بموعد جلستك بعد 30 دقيقة ⏰',
                                "تبقّى 30 دقيقة على بدء جلستك مع المعلم {$teacherName} الساعة {$timeFormatted}.",
                                array_merge($baseData, [
                                    'reminder_window' => '30m',
                                    'teacher_name' => $teacherName,
                                ]),
                                [
                                    'channel_id' => 'wartil_bookings',
                                    'app_type' => UserDeviceToken::APP_STUDENT,
                                ]
                            );
                            $sent30m++;
                        }

                        if ($teacherUser && $this->notificationCenter->claimReminderKey(
                            "booking:{$booking->id}:30m:teacher:{$teacherUser->id}",
                            'booking_reminder',
                            $teacherUser->id
                        )) {
                            $this->notificationCenter->notifyUser(
                                $teacherUser,
                                'booking_reminder',
                                'تذكير بموعد الحصة بعد 30 دقيقة ⏰',
                                "تبقّى 30 دقيقة على بدء حصتك مع الطالب {$studentName} الساعة {$timeFormatted}.",
                                array_merge($baseData, [
                                    'reminder_window' => '30m',
                                    'student_name' => $studentName,
                                ]),
                                [
                                    'channel_id' => 'wartil_bookings',
                                    'app_type' => UserDeviceToken::APP_TEACHER,
                                ]
                            );
                            $sent30m++;
                        }
                    }

                    if ($is5mWindow) {
                        if ($studentUser && $this->notificationCenter->claimReminderKey(
                            "booking:{$booking->id}:5m:student:{$studentUser->id}",
                            'booking_reminder',
                            $studentUser->id
                        )) {
                            $this->notificationCenter->notifyUser(
                                $studentUser,
                                'booking_reminder',
                                'جلستك تبدأ خلال دقائق! ⏰',
                                "جلستك تبدأ خلال دقائق! استعد للانضمام الآن مع المعلم {$teacherName} الساعة {$timeFormatted}.",
                                array_merge($baseData, [
                                    'reminder_window' => '5m',
                                    'teacher_name' => $teacherName,
                                ]),
                                [
                                    'channel_id' => 'wartil_bookings',
                                    'app_type' => UserDeviceToken::APP_STUDENT,
                                ]
                            );
                            $sent5m++;
                        }

                        if ($teacherUser && $this->notificationCenter->claimReminderKey(
                            "booking:{$booking->id}:5m:teacher:{$teacherUser->id}",
                            'booking_reminder',
                            $teacherUser->id
                        )) {
                            $this->notificationCenter->notifyUser(
                                $teacherUser,
                                'booking_reminder',
                                'حصتك تبدأ خلال دقائق! ⏰',
                                "جلستك تبدأ خلال دقائق! استعد للانضمام الآن مع الطالب {$studentName} الساعة {$timeFormatted}.",
                                array_merge($baseData, [
                                    'reminder_window' => '5m',
                                    'student_name' => $studentName,
                                ]),
                                [
                                    'channel_id' => 'wartil_bookings',
                                    'app_type' => UserDeviceToken::APP_TEACHER,
                                ]
                            );
                            $sent5m++;
                        }
                    }
                }
            });

        $this->info("Unified booking reminders dispatched. 30m: {$sent30m}, 5m: {$sent5m}.");

        return self::SUCCESS;
    }
}

