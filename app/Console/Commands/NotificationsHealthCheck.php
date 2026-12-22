<?php

namespace App\Console\Commands;

use App\Models\UserDeviceToken;
use App\Services\FcmService;
use Illuminate\Console\Command;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Schema;

class NotificationsHealthCheck extends Command
{
    protected $signature = 'notifications:health-check';

    protected $description = 'فحص جاهزية نظام الإشعارات الموحد (FCM HTTP v1، التوكنات النشطة، المجدول، وقنوات Android) بدون إرسال إشعارات';

    public function __construct(
        private readonly FcmService $fcmService
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $this->info('=== Wartil Unified Notification System Health Check ===');
        $this->newLine();

        // 1. FCM Configuration & Service Account Credentials Readability
        $enabledFlag = config('fcm.enabled');
        $effectiveEnabled = $this->fcmService->isEnabled();
        $credentialsPath = (string) config('fcm.credentials_path', 'storage/app/firebase/firebase-credentials.json');
        $resolvedPath = str_starts_with($credentialsPath, DIRECTORY_SEPARATOR) || preg_match('/^[A-Za-z]:[\/\\\\]/', $credentialsPath) === 1
            ? $credentialsPath
            : base_path($credentialsPath);
        $credentialsReadable = is_file($resolvedPath) && is_readable($resolvedPath);
        $hasInlineCredentials = is_array(config('fcm.credentials'));

        $this->table(['Check', 'Status', 'Details'], [
            [
                'FCM_ENABLED (raw config)',
                $enabledFlag === null ? 'AUTO' : ($enabledFlag ? 'TRUE' : 'FALSE'),
                $effectiveEnabled ? 'Effective: ENABLED' : 'Effective: DISABLED (safe no-op)',
            ],
            [
                'Firebase Credentials JSON',
                ($credentialsReadable || $hasInlineCredentials) ? 'OK' : 'MISSING',
                $hasInlineCredentials ? 'Inline config credentials present' : $resolvedPath,
            ],
            [
                'user_device_tokens Table',
                Schema::hasTable('user_device_tokens') ? 'OK' : 'MISSING',
                Schema::hasTable('user_device_tokens') ? 'Ready' : 'Run php artisan migrate --force',
            ],
            [
                'notification_reminder_logs Table',
                Schema::hasTable('notification_reminder_logs') ? 'OK' : 'MISSING',
                Schema::hasTable('notification_reminder_logs') ? 'Ready (deduplication active)' : 'Run php artisan migrate --force',
            ],
        ]);

        // 2. Active Device Token Counts by Platform & App Type
        if (Schema::hasTable('user_device_tokens')) {
            $tokenCounts = [];
            foreach (['student', 'teacher'] as $appType) {
                foreach (['android', 'ios'] as $platform) {
                    $active = UserDeviceToken::query()
                        ->where('app_type', $appType)
                        ->where('platform', $platform)
                        ->where('is_active', true)
                        ->count();
                    $inactive = UserDeviceToken::query()
                        ->where('app_type', $appType)
                        ->where('platform', $platform)
                        ->where('is_active', false)
                        ->count();

                    $tokenCounts[] = [$appType, $platform, (string) $active, (string) $inactive];
                }
            }

            $this->info('Device Token Breakdown:');
            $this->table(['App Type', 'Platform', 'Active Tokens', 'Inactive Tokens'], $tokenCounts);
        }

        // 3. Scheduled Reminder Commands Registration
        $scheduledEvents = collect(app(Schedule::class)->events());
        $expectedCommands = [
            'notifications:send-booking-reminders',
            'notifications:send-maqraa-reminders',
            'notifications:send-low-balance-alerts',
        ];
        $scheduleRows = [];
        foreach ($expectedCommands as $cmd) {
            $event = $scheduledEvents->first(fn ($e) => str_contains((string) $e->command, $cmd));
            $scheduleRows[] = [
                $cmd,
                $event ? 'REGISTERED' : 'MISSING',
                $event ? ($event->expression.($event->withoutOverlapping ? ' (withoutOverlapping)' : '')) : '-',
            ];
        }

        $this->info('Scheduled Reminder Commands:');
        $this->table(['Command', 'Status', 'Schedule'], $scheduleRows);

        // 4. Configured Android Channels
        $channels = (array) config('fcm.channels', []);
        $channelRows = [];
        foreach ($channels as $id => $meta) {
            $channelRows[] = [
                (string) $id,
                (string) ($meta['label'] ?? $id),
                (string) ($meta['sound'] ?? 'default'),
            ];
        }

        $this->info('Configured Android Notification Channels ('.count($channelRows).'):');
        $this->table(['Channel ID', 'Label', 'Sound'], $channelRows);

        $this->info('Health check completed (read-only — zero notifications sent).');

        return self::SUCCESS;
    }
}

