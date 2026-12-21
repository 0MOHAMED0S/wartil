<?php

namespace App\Console\Commands;

use App\Models\RecitationSession;
use App\Models\Session_student;
use App\Models\User;
use App\Models\UserDeviceToken;
use App\Services\NotificationCenterService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class SendMaqraaReminders extends Command
{
    protected $signature = 'notifications:send-maqraa-reminders';

    protected $description = 'إرسال تذكيرات حلقات المقرأة (قبل 15 دقيقة وعند البدء) عبر In-App + FCM Push دون تكرار';

    public function __construct(
        private readonly NotificationCenterService $notificationCenter
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $now = Carbon::now();
        $windowStart = $now->copy()->subMinutes(5);
        $windowEnd = $now->copy()->addMinutes(22);

        $sent15m = 0;
        $sentStarted = 0;
        $hasEnrollmentsTable = Schema::hasTable('session_students');

        RecitationSession::query()
            ->with(['teacher.user'])
            ->whereIn('status', [RecitationSession::STATUS_SCHEDULED, RecitationSession::STATUS_LIVE])
            ->whereNotNull('start_at')
            ->whereBetween('start_at', [$windowStart, $windowEnd])
            ->chunkById(50, function ($sessions) use ($now, $hasEnrollmentsTable, &$sent15m, &$sentStarted) {
                foreach ($sessions as $session) {
                    $startAt = $session->start_at;
                    if (! $startAt) {
                        continue;
                    }

                    $secondsUntilStart = $now->diffInSeconds($startAt, false);

                    $is15mWindow = $session->status === RecitationSession::STATUS_SCHEDULED
                        && $secondsUntilStart >= 10 * 60
                        && $secondsUntilStart <= 20 * 60;

                    $isStartWindow = $secondsUntilStart <= 0
                        && $secondsUntilStart >= -3 * 60;

                    if (! $is15mWindow && ! $isStartWindow) {
                        continue;
                    }

                    $windowTag = $is15mWindow ? '15m' : 'start';
                    $type = $is15mWindow ? 'maqraa_reminder' : 'maqraa_started';
                    $sessionTitle = (string) ($session->title ?: 'حلقة المقرأة');
                    $timeFormatted = $startAt->format('h:i A');

                    $title = $is15mWindow
                        ? "تذكير بحلقة المقرأة: {$sessionTitle} 📖"
                        : 'حلقة المقرأة بدأت الآن 📖';

                    $body = $is15mWindow
                        ? "تبدأ حلقة المقرأة ({$sessionTitle}) بعد 15 دقيقة الساعة {$timeFormatted}. استعد للانضمام!"
                        : "حلقة المقرأة بدأت الآن — انضم فوراً! ({$sessionTitle})";

                    $payload = [
                        'target_id' => (string) $session->id,
                        'session_id' => (int) $session->id,
                        'session_title' => $sessionTitle,
                        'channel_name' => (string) ($session->channel_name ?? ''),
                        'start_at' => $startAt->toIso8601String(),
                        'reminder_window' => $windowTag,
                        'action_url' => "wartil://maqraa/{$session->id}",
                    ];

                    // 1. Assigned Teacher
                    $teacherUser = optional($session->teacher)->user;
                    if ($teacherUser && $this->notificationCenter->claimReminderKey(
                        "maqraa:{$session->id}:{$windowTag}:teacher:{$teacherUser->id}",
                        $type,
                        $teacherUser->id
                    )) {
                        $this->notificationCenter->notifyUser(
                            $teacherUser,
                            $type,
                            $title,
                            $body,
                            $payload,
                            [
                                'channel_id' => 'wartil_maqraa',
                                'app_type' => UserDeviceToken::APP_TEACHER,
                            ]
                        );

                        if ($is15mWindow) {
                            $sent15m++;
                        } else {
                            $sentStarted++;
                        }
                    }

                    // 2. Target Students (enrolled roster if present, else active students chunked safely)
                    $enrolledIds = $hasEnrollmentsTable
                        ? Session_student::query()
                            ->where('recitation_session_id', $session->id)
                            ->pluck('user_id')
                            ->filter()
                            ->unique()
                            ->values()
                            ->all()
                        : [];

                    if ($enrolledIds !== []) {
                        foreach (array_chunk($enrolledIds, 200) as $idChunk) {
                            $dispatched = $this->dispatchStudentChunk(
                                $idChunk,
                                (int) $session->id,
                                $windowTag,
                                $type,
                                $title,
                                $body,
                                $payload
                            );

                            if ($is15mWindow) {
                                $sent15m += $dispatched;
                            } else {
                                $sentStarted += $dispatched;
                            }
                        }
                    } else {
                        User::query()
                            ->where('role', 'student')
                            ->select('id')
                            ->chunkById(200, function ($students) use (
                                $session,
                                $windowTag,
                                $type,
                                $title,
                                $body,
                                $payload,
                                $is15mWindow,
                                &$sent15m,
                                &$sentStarted
                            ) {
                                $dispatched = $this->dispatchStudentChunk(
                                    $students->pluck('id')->all(),
                                    (int) $session->id,
                                    $windowTag,
                                    $type,
                                    $title,
                                    $body,
                                    $payload
                                );

                                if ($is15mWindow) {
                                    $sent15m += $dispatched;
                                } else {
                                    $sentStarted += $dispatched;
                                }
                            });
                    }
                }
            });

        $this->info("Maqraa reminders dispatched. 15m: {$sent15m}, started: {$sentStarted}.");

        return self::SUCCESS;
    }

    /**
     * @param  array<int, int>  $studentIds
     * @param  array<string, mixed>  $payload
     */
    private function dispatchStudentChunk(
        array $studentIds,
        int $sessionId,
        string $windowTag,
        string $type,
        string $title,
        string $body,
        array $payload
    ): int {
        $claimedIds = [];

        foreach ($studentIds as $studentId) {
            $uid = (int) $studentId;
            if ($uid <= 0) {
                continue;
            }

            if ($this->notificationCenter->claimReminderKey(
                "maqraa:{$sessionId}:{$windowTag}:user:{$uid}",
                $type,
                $uid
            )) {
                $claimedIds[] = $uid;
            }
        }

        if ($claimedIds === []) {
            return 0;
        }

        $this->notificationCenter->notifyUsers(
            $claimedIds,
            $type,
            $title,
            $body,
            $payload,
            [
                'channel_id' => 'wartil_maqraa',
                'app_type' => UserDeviceToken::APP_STUDENT,
            ]
        );

        return count($claimedIds);
    }
}

