<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserDeviceToken;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class NotificationCenterService
{
    public const IN_APP_NOTIFICATION_CLASS = 'App\\Notifications\\WartilNotification';

    public function __construct(
        private readonly FcmService $fcmService
    ) {}

    /**
     * Unified notification dispatch for a single user (In-App persistence + FCM HTTP v1 Push).
     * 100% fault-isolated: never throws an unhandled exception that could break business flows.
     *
     * @param  array<string, mixed>  $data
     * @param  array{
     *     channel_id?: ?string,
     *     sound?: ?string,
     *     image_url?: ?string,
     *     app_type?: ?string,
     *     platform?: ?string,
     *     persist_in_app?: bool,
     *     send_push?: bool,
     *     badge?: int
     * }  $options
     * @return array{in_app_id: ?string, tokens_targeted: int, push_sent: int, push_failed: int}
     */
    public function notifyUser(
        User $user,
        string $type,
        string $title,
        string $body,
        array $data = [],
        array $options = []
    ): array {
        $typeDef = $this->resolveTypeConfig($type);
        $channelId = (string) ($options['channel_id'] ?? $typeDef['channel_id']);
        $sound = (string) ($options['sound'] ?? $typeDef['sound']);
        $imageUrl = isset($options['image_url']) && is_string($options['image_url']) && trim($options['image_url']) !== ''
            ? trim($options['image_url'])
            : null;
        $persistInApp = (bool) ($options['persist_in_app'] ?? true);
        $sendPush = (bool) ($options['send_push'] ?? true);

        $inAppId = null;

        // Step A: Persist In-App Notification
        if ($persistInApp) {
            $inAppId = $this->persistInAppNotification(
                $user->id,
                $type,
                $title,
                $body,
                $channelId,
                $imageUrl,
                $data
            );
        }

        // Step B: Dispatch FCM Push to all active tokens for this user
        $tokensTargeted = 0;
        $pushSent = 0;
        $pushFailed = 0;

        if ($sendPush) {
            try {
                $requestedAppType = ! empty($options['app_type'])
                    ? strtolower(trim((string) $options['app_type']))
                    : null;
                $requestedPlatform = ! empty($options['platform'])
                    ? strtolower(trim((string) $options['platform']))
                    : null;

                $tokenQuery = UserDeviceToken::query()
                    ->where('user_id', $user->id)
                    ->active();

                if ($requestedAppType !== null && $requestedAppType !== '') {
                    $tokenQuery->forAppType($requestedAppType);
                }
                if ($requestedPlatform !== null && $requestedPlatform !== '') {
                    $tokenQuery->forPlatform($requestedPlatform);
                }

                $tokens = $tokenQuery->pluck('token')->all();

                // Self-heal legacy mislabeled tokens (e.g. a Student iOS device previously saved with wrong app_type)
                if (
                    $tokens === []
                    && $requestedAppType !== null
                    && $this->matchesRoleAppType($user, $requestedAppType)
                ) {
                    $fallbackQuery = UserDeviceToken::query()
                        ->where('user_id', $user->id)
                        ->active();

                    if ($requestedPlatform !== null && $requestedPlatform !== '') {
                        $fallbackQuery->forPlatform($requestedPlatform);
                    }

                    $fallbackTokens = $fallbackQuery->pluck('token')->all();
                    if ($fallbackTokens !== []) {
                        Log::warning('NotificationCenterService recovered active device tokens with mismatched app_type', [
                            'user_id' => $user->id,
                            'user_role' => $user->role,
                            'expected_app_type' => $requestedAppType,
                            'recovered_count' => count($fallbackTokens),
                        ]);
                        $tokens = $fallbackTokens;
                    }
                }

                $tokensTargeted = count($tokens);

                if ($tokensTargeted > 0) {
                    $pushData = array_merge($data, [
                        'type' => $type,
                        'channel_id' => $channelId,
                        'sound' => $sound,
                        'notification_id' => $inAppId ?? '',
                    ]);

                    $result = $this->fcmService->sendToTokens($tokens, [
                        'title' => $title,
                        'body' => $body,
                        'image_url' => $imageUrl,
                        'channel_id' => $channelId,
                        'sound' => $sound,
                        'badge' => $options['badge'] ?? 1,
                        'data' => $pushData,
                    ]);

                    $pushSent = $result['sent'];
                    $pushFailed = $result['failed'];
                }
            } catch (\Throwable $e) {
                Log::warning('NotificationCenterService push dispatch failed (non-blocking)', [
                    'user_id' => $user->id,
                    'type' => $type,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return [
            'in_app_id' => $inAppId,
            'tokens_targeted' => $tokensTargeted,
            'push_sent' => $pushSent,
            'push_failed' => $pushFailed,
        ];
    }

    /**
     * Batch-notify multiple users efficiently (chunked In-App INSERT + chunked FCM Push).
     *
     * @param  Collection<int, User|int>|array<int, User|int>  $users
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $options
     * @return array{users_targeted: int, in_app_created: int, tokens_targeted: int, push_sent: int, push_failed: int}
     */
    public function notifyUsers(
        Collection|array $users,
        string $type,
        string $title,
        string $body,
        array $data = [],
        array $options = []
    ): array {
        $userIds = collect($users)
            ->map(fn ($item) => $item instanceof User ? (int) $item->id : (int) $item)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        if ($userIds === []) {
            return [
                'users_targeted' => 0,
                'in_app_created' => 0,
                'tokens_targeted' => 0,
                'push_sent' => 0,
                'push_failed' => 0,
            ];
        }

        $typeDef = $this->resolveTypeConfig($type);
        $channelId = (string) ($options['channel_id'] ?? $typeDef['channel_id']);
        $sound = (string) ($options['sound'] ?? $typeDef['sound']);
        $imageUrl = isset($options['image_url']) && is_string($options['image_url']) && trim($options['image_url']) !== ''
            ? trim($options['image_url'])
            : null;
        $persistInApp = (bool) ($options['persist_in_app'] ?? true);
        $sendPush = (bool) ($options['send_push'] ?? true);

        $inAppCreated = 0;

        // Step A: Batch-insert In-App notifications in chunks of 200
        if ($persistInApp) {
            try {
                $now = now();
                $encodedPayload = json_encode(
                    $this->buildInAppDataPayload($type, $title, $body, $channelId, $imageUrl, $data),
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );

                foreach (array_chunk($userIds, 200) as $idChunk) {
                    $rows = [];
                    foreach ($idChunk as $uid) {
                        $rows[] = [
                            'id' => (string) Str::uuid(),
                            'type' => self::IN_APP_NOTIFICATION_CLASS,
                            'notifiable_type' => User::class,
                            'notifiable_id' => $uid,
                            'data' => $encodedPayload,
                            'read_at' => null,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }

                    DB::table('notifications')->insert($rows);
                    $inAppCreated += count($rows);
                }
            } catch (\Throwable $e) {
                Log::warning('NotificationCenterService batch In-App persistence failed (non-blocking)', [
                    'type' => $type,
                    'users_count' => count($userIds),
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // Step B: Fetch active tokens and send chunked FCM Push
        $tokensTargeted = 0;
        $pushSent = 0;
        $pushFailed = 0;

        if ($sendPush) {
            try {
                $requestedAppType = ! empty($options['app_type'])
                    ? strtolower(trim((string) $options['app_type']))
                    : null;
                $requestedPlatform = ! empty($options['platform'])
                    ? strtolower(trim((string) $options['platform']))
                    : null;

                $tokenQuery = UserDeviceToken::query()
                    ->whereIn('user_id', $userIds)
                    ->active();

                if ($requestedAppType !== null && $requestedAppType !== '') {
                    $tokenQuery->forAppType($requestedAppType);
                }
                if ($requestedPlatform !== null && $requestedPlatform !== '') {
                    $tokenQuery->forPlatform($requestedPlatform);
                }

                $matchedRows = $tokenQuery->get(['user_id', 'token']);
                $tokens = $matchedRows->pluck('token')->all();

                // Self-heal legacy mislabeled tokens for users whose role matches the requested app_type
                if (
                    $requestedAppType !== null
                    && in_array($requestedAppType, [UserDeviceToken::APP_STUDENT, UserDeviceToken::APP_TEACHER], true)
                ) {
                    $matchedUserIds = $matchedRows->pluck('user_id')->map(fn ($id) => (int) $id)->unique()->all();
                    $unmatchedIds = array_values(array_diff($userIds, $matchedUserIds));

                    if ($unmatchedIds !== []) {
                        $roleAlignedIds = User::query()
                            ->whereIn('id', $unmatchedIds)
                            ->where('role', $requestedAppType)
                            ->pluck('id')
                            ->map(fn ($id) => (int) $id)
                            ->all();

                        if ($roleAlignedIds !== []) {
                            $fallbackQuery = UserDeviceToken::query()
                                ->whereIn('user_id', $roleAlignedIds)
                                ->active();

                            if ($requestedPlatform !== null && $requestedPlatform !== '') {
                                $fallbackQuery->forPlatform($requestedPlatform);
                            }

                            $recoveredTokens = $fallbackQuery->pluck('token')->all();
                            if ($recoveredTokens !== []) {
                                Log::warning('NotificationCenterService batch recovered active tokens with mismatched app_type', [
                                    'expected_app_type' => $requestedAppType,
                                    'recovered_count' => count($recoveredTokens),
                                ]);
                                $tokens = array_values(array_unique(array_merge($tokens, $recoveredTokens)));
                            }
                        }
                    }
                }

                $tokensTargeted = count($tokens);

                if ($tokensTargeted > 0) {
                    $result = $this->fcmService->sendToTokens($tokens, [
                        'title' => $title,
                        'body' => $body,
                        'image_url' => $imageUrl,
                        'channel_id' => $channelId,
                        'sound' => $sound,
                        'badge' => $options['badge'] ?? 1,
                        'data' => array_merge($data, [
                            'type' => $type,
                            'channel_id' => $channelId,
                            'sound' => $sound,
                        ]),
                    ]);

                    $pushSent = $result['sent'];
                    $pushFailed = $result['failed'];
                }
            } catch (\Throwable $e) {
                Log::warning('NotificationCenterService batch push dispatch failed (non-blocking)', [
                    'type' => $type,
                    'users_count' => count($userIds),
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return [
            'users_targeted' => count($userIds),
            'in_app_created' => $inAppCreated,
            'tokens_targeted' => $tokensTargeted,
            'push_sent' => $pushSent,
            'push_failed' => $pushFailed,
        ];
    }

    /**
     * Send a high-priority data-only incoming call signal to a user's active Android devices.
     *
     * @param  array<string, mixed>  $callData
     * @return array{tokens_targeted: int, push_sent: int, push_failed: int}
     */
    public function sendAndroidIncomingCall(User $user, array $callData, ?string $appType = UserDeviceToken::APP_TEACHER): array
    {
        try {
            $query = UserDeviceToken::query()
                ->where('user_id', $user->id)
                ->active()
                ->forPlatform(UserDeviceToken::PLATFORM_ANDROID);

            if ($appType !== null && $appType !== '') {
                $query->forAppType($appType);
            }

            $tokens = $query->pluck('token')->all();
            if ($tokens === []) {
                return ['tokens_targeted' => 0, 'push_sent' => 0, 'push_failed' => 0];
            }

            $res = $this->fcmService->sendAndroidCallSignal($tokens, $callData);

            return [
                'tokens_targeted' => count($tokens),
                'push_sent' => $res['sent'],
                'push_failed' => $res['failed'],
            ];
        } catch (\Throwable $e) {
            Log::warning('Android incoming call FCM signal failed (non-blocking)', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            return ['tokens_targeted' => 0, 'push_sent' => 0, 'push_failed' => 0];
        }
    }

    /**
     * Atomically claim a deterministic reminder key to guarantee exactly-once delivery.
     * Returns true ONLY if this call inserted the unique key; false if already sent or on error.
     */
    public function claimReminderKey(string $key, string $type, ?int $userId = null): bool
    {
        $normalizedKey = mb_substr(trim($key), 0, 191);
        if ($normalizedKey === '') {
            return false;
        }

        try {
            $inserted = DB::table('notification_reminder_logs')->insertOrIgnore([
                'reminder_key' => $normalizedKey,
                'type' => mb_substr(trim($type), 0, 64),
                'user_id' => $userId,
                'sent_at' => now(),
            ]);

            return (int) $inserted === 1;
        } catch (\Throwable $e) {
            Log::warning('NotificationCenterService::claimReminderKey failed (non-blocking)', [
                'reminder_key' => $normalizedKey,
                'type' => $type,
                'user_id' => $userId,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function persistInAppNotification(
        int $userId,
        string $type,
        string $title,
        string $body,
        string $channelId,
        ?string $imageUrl,
        array $data
    ): ?string {
        try {
            $id = (string) Str::uuid();
            $now = now();
            $payload = $this->buildInAppDataPayload($type, $title, $body, $channelId, $imageUrl, $data);

            DB::table('notifications')->insert([
                'id' => $id,
                'type' => self::IN_APP_NOTIFICATION_CLASS,
                'notifiable_type' => User::class,
                'notifiable_id' => $userId,
                'data' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'read_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            return $id;
        } catch (\Throwable $e) {
            Log::warning('NotificationCenterService In-App persistence failed (non-blocking)', [
                'user_id' => $userId,
                'type' => $type,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Build a structured In-App payload that is 100% compatible with both v1 and legacy endpoints.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function buildInAppDataPayload(
        string $type,
        string $title,
        string $body,
        string $channelId,
        ?string $imageUrl,
        array $data
    ): array {
        $logoUrl = asset(ltrim((string) config('fcm.default_logo_path', 'images/mainlogo.png'), '/'));

        return [
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'message' => $body,
            'channel_id' => $channelId,
            'image_url' => $imageUrl,
            'logo_url' => $logoUrl,
            'icon' => $logoUrl,
            'target_id' => isset($data['target_id']) ? (string) $data['target_id'] : null,
            'action_url' => isset($data['action_url']) ? (string) $data['action_url'] : null,
            'data' => $data,
            'payload' => $data,
        ];
    }

    private function matchesRoleAppType(User $user, string $appType): bool
    {
        return match ($appType) {
            UserDeviceToken::APP_STUDENT => $user->role === 'student',
            UserDeviceToken::APP_TEACHER => $user->role === 'teacher',
            UserDeviceToken::APP_ADMIN => in_array($user->role, ['admin', 'supervisor'], true),
            default => false,
        };
    }

    /**
     * @return array{label: string, channel_id: string, sound: string}
     */
    private function resolveTypeConfig(string $type): array
    {
        $registry = (array) config('fcm.types', []);
        $entry = $registry[$type] ?? null;

        return [
            'label' => is_array($entry) ? (string) ($entry['label'] ?? $type) : $type,
            'channel_id' => is_array($entry)
                ? (string) ($entry['channel_id'] ?? config('fcm.default_channel_id', 'wartil_general'))
                : (string) config('fcm.default_channel_id', 'wartil_general'),
            'sound' => is_array($entry)
                ? (string) ($entry['sound'] ?? config('fcm.default_sound', 'default'))
                : (string) config('fcm.default_sound', 'default'),
        ];
    }
}
