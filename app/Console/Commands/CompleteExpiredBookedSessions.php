<?php

namespace App\Console\Commands;

use App\Events\TeacherEndedSession;
use App\Models\SlotBooking;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Notifications\DynamicNotification;
use App\Services\AgoraService;
use App\Services\PricingEngineService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CompleteExpiredBookedSessions extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'bookings:complete-expired';

    /**
     * The console command description.
     */
    protected $description = 'إغلاق الجلسات المجدولة النشطة تلقائياً عند انتهاء موعدها، إيقاف تسجيل أجورا، وتوثيق أرباح المعلم دون تكرار';

    /**
     * Execute the console command.
     */
    public function handle(AgoraService $agoraService, PricingEngineService $pricingEngine): int
    {
        $now = Carbon::now();

        // Only auto-complete sessions that are currently ongoing AND where the teacher actually joined.
        // Bookings where teacher_joined_at is null are left untouched for bookings:check-missed.
        $candidates = SlotBooking::with('slot.teacher.user')
            ->where('status', 'ongoing')
            ->whereNotNull('teacher_joined_at')
            ->get();

        $completedCount = 0;

        foreach ($candidates as $candidate) {
            $candidateSlot = $candidate->slot;
            if (! $candidateSlot || ! $candidateSlot->date || ! $candidateSlot->end_time) {
                continue;
            }

            $slotEndTime = $candidateSlot->endDateTime();
            if (! $slotEndTime || $now->lessThan($slotEndTime)) {
                continue;
            }

            try {
                $outcome = DB::transaction(function () use ($candidate, $slotEndTime, $pricingEngine) {
                    $booking = SlotBooking::with('slot.teacher.user')
                        ->whereKey($candidate->id)
                        ->lockForUpdate()
                        ->first();

                    if (! $booking || $booking->status !== 'ongoing' || is_null($booking->teacher_joined_at)) {
                        return null;
                    }

                    $slot = $booking->slot;
                    if (! $slot) {
                        return null;
                    }

                    $sessionStart = $booking->teacher_joined_at
                        ?? $booking->started_at
                        ?? Carbon::parse($slot->date.' '.$slot->start_time);
                    $actualDuration = max(0, (int) ceil($sessionStart->diffInSeconds($slotEndTime, false) / 60));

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
                            $earningsData = $pricingEngine->processSessionEarnings(
                                $teacher,
                                $student,
                                $minutesToCredit
                            );
                            $studentRegion = $earningsData['region'];
                            $teacherEarnings = $earningsData['earnings'];
                        } else {
                            $studentRegion = $pricingEngine->getStudentRegion($student);
                        }

                        Log::info("Auto-completed booked session: {$minutesToCredit} minutes credited to teacher {$slot->teacher_id} (Booking ID {$booking->id})");
                    } else {
                        Log::info("Auto-completed re-entered booked session (payout already credited): Booking ID {$booking->id}");
                    }

                    $initialRecordingUrl = $booking->recording_url
                        ?: ((! empty($booking->agora_sid) && ! empty($booking->channel_name))
                            ? AgoraService::buildRecordingUrl($booking->agora_sid, $booking->channel_name)
                            : null);

                    $booking->update([
                        'ended_at' => $slotEndTime,
                        'actual_duration' => $actualDuration,
                        'status' => 'completed',
                        'recording_url' => $initialRecordingUrl,
                        'student_region' => $studentRegion,
                        'teacher_earnings' => $teacherEarnings,
                    ]);

                    return [
                        'booking' => $booking->fresh(),
                        'teacher_name' => optional(optional($slot->teacher)->user)->name ?? 'معلم ورتل',
                        'actual_duration' => $actualDuration,
                        'recording_url' => $initialRecordingUrl,
                        'should_stop_recording' => ! $alreadyCredited
                            && ! empty($booking->agora_sid)
                            && ! empty($booking->agora_resource_id),
                    ];
                });

                if (! $outcome) {
                    continue;
                }

                /** @var SlotBooking $completedBooking */
                $completedBooking = $outcome['booking'];
                $recordingUrl = $outcome['recording_url'];

                // Stop Agora Cloud Recording strictly outside the DB transaction
                if ($outcome['should_stop_recording']) {
                    try {
                        $fileName = $agoraService->stop(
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
                        Log::warning("Auto-close Agora stop failed for Booking ID {$completedBooking->id}: ".$e->getMessage());
                    }
                }

                $this->notifyStudentAutoEnded($completedBooking, $outcome['teacher_name'], $outcome['actual_duration']);
                $completedCount++;
            } catch (\Throwable $e) {
                Log::error("Auto-complete booked session error (Booking ID {$candidate->id}): ".$e->getMessage());
            }
        }

        $this->info("Auto-completed expired booked sessions: {$completedCount}.");

        return self::SUCCESS;
    }

    private function notifyStudentAutoEnded(SlotBooking $booking, string $teacherName, int $duration): void
    {
        $student = User::find($booking->user_id);
        if (! $student) {
            return;
        }

        $data = [
            'call_session_id' => (int) $booking->id,
            'booking_id' => (int) $booking->id,
            'duration' => $duration,
            'teacher_name' => $teacherName,
        ];

        try {
            broadcast(new TeacherEndedSession((int) $student->id, $data));
        } catch (\Throwable $e) {
            Log::warning("Auto-close TeacherEndedSession broadcast failed (Booking ID {$booking->id}): ".$e->getMessage());
        }

        try {
            $student->notify(new DynamicNotification(
                'انتهت الحصة القرآنية ✅',
                "انتهى وقت الحصة المجدولة مع المعلم {$teacherName}. نرجو أن تكون قد استفدت، يمكنك تقييم المعلم الآن.",
                'session_ended',
                $data
            ));

            try {
                app(\App\Services\NotificationCenterService::class)->notifyUser(
                    $student,
                    'booking_reminder',
                    'انتهت الحصة القرآنية ✅',
                    "انتهى وقت الحصة المجدولة مع المعلم {$teacherName}. نرجو أن تكون قد استفدت، يمكنك تقييم المعلم الآن.",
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
                Log::warning("Auto-close student FCM push failed (Booking ID {$booking->id}): ".$fcmErr->getMessage());
            }
        } catch (\Throwable $e) {
            Log::warning("Auto-close student notification failed (Booking ID {$booking->id}): ".$e->getMessage());
        }
    }
}
