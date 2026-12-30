<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserDeviceToken;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class DeviceTokenService
{
    /**
     * Platform alias normalization map (case-insensitive).
     *
     * @var array<string, string>
     */
    private const PLATFORM_ALIASES = [
        'ios' => UserDeviceToken::PLATFORM_IOS,
        'iphone' => UserDeviceToken::PLATFORM_IOS,
        'ipad' => UserDeviceToken::PLATFORM_IOS,
        'ipados' => UserDeviceToken::PLATFORM_IOS,
        'apple' => UserDeviceToken::PLATFORM_IOS,
        'darwin' => UserDeviceToken::PLATFORM_IOS,
        'apns' => UserDeviceToken::PLATFORM_IOS,
        'android' => UserDeviceToken::PLATFORM_ANDROID,
        'google' => UserDeviceToken::PLATFORM_ANDROID,
        'fcm_android' => UserDeviceToken::PLATFORM_ANDROID,
        'web' => UserDeviceToken::PLATFORM_WEB,
        'browser' => UserDeviceToken::PLATFORM_WEB,
    ];

    /**
     * App type alias normalization map (case-insensitive).
     *
     * @var array<string, string>
     */
    private const APP_TYPE_ALIASES = [
        'student' => UserDeviceToken::APP_STUDENT,
        'students' => UserDeviceToken::APP_STUDENT,
        'wartil_student' => UserDeviceToken::APP_STUDENT,
        'user' => UserDeviceToken::APP_STUDENT,
        'client' => UserDeviceToken::APP_STUDENT,
        'learner' => UserDeviceToken::APP_STUDENT,
        'teacher' => UserDeviceToken::APP_TEACHER,
        'teachers' => UserDeviceToken::APP_TEACHER,
        'wartil_teacher' => UserDeviceToken::APP_TEACHER,
        'sheikh' => UserDeviceToken::APP_TEACHER,
        'instructor' => UserDeviceToken::APP_TEACHER,
        'admin' => UserDeviceToken::APP_ADMIN,
        'supervisor' => UserDeviceToken::APP_ADMIN,
        'dashboard' => UserDeviceToken::APP_ADMIN,
    ];

    public function normalizePlatform(?string $raw): ?string
    {
        if (! is_string($raw)) {
            return null;
        }

        $key = strtolower(trim($raw));
        if ($key === '') {
            return null;
        }

        return self::PLATFORM_ALIASES[$key] ?? null;
    }

    public function normalizeAppType(?string $raw): ?string
    {
        if (! is_string($raw)) {
            return null;
        }

        $key = strtolower(trim($raw));
        if ($key === '') {
            return null;
        }

        return self::APP_TYPE_ALIASES[$key] ?? null;
    }

    public function extractToken(Request $request): ?string
    {
        foreach (['token', 'fcm_token', 'device_token', 'registration_token'] as $key) {
            $value = $request->input($key);
            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }
        }

        return null;
    }

    public function extractRawPlatform(Request $request): ?string
    {
        foreach (['platform', 'device_type', 'os', 'device_os'] as $key) {
            $value = $request->input($key);
            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }
        }

        $header = $request->header('X-Platform');
        if (is_string($header) && trim($header) !== '') {
            return trim($header);
        }

        return null;
    }

    public function extractRawAppType(Request $request): ?string
    {
        foreach (['app_type', 'app'] as $key) {
            $value = $request->input($key);
            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }
        }

        $header = $request->header('X-App-Type');
        if (is_string($header) && trim($header) !== '') {
            return trim($header);
        }

        return null;
    }

    public function resolveDefaultAppType(User $user): string
    {
        return match ($user->role) {
            'teacher' => UserDeviceToken::APP_TEACHER,
            'admin', 'supervisor' => UserDeviceToken::APP_ADMIN,
            default => UserDeviceToken::APP_STUDENT,
        };
    }

    /**
     * Resolve canonical app_type aligned to the authenticated user's true role.
     * Prevents copy-pasted mobile clients (e.g. Student iOS sending app_type='teacher')
     * from silently black-holing push notifications.
     */
    public function resolveCanonicalAppType(User $user, ?string $normalizedRequestedAppType): string
    {
        $roleDefault = $this->resolveDefaultAppType($user);

        if ($normalizedRequestedAppType === null) {
            return $roleDefault;
        }

        if (in_array($user->role, ['student', 'teacher'], true) && $normalizedRequestedAppType !== $roleDefault) {
            Log::warning('Device token app_type mismatched authenticated user role; normalized to canonical role app_type', [
                'user_id' => $user->id,
                'user_role' => $user->role,
                'requested_app_type' => $normalizedRequestedAppType,
                'resolved_app_type' => $roleDefault,
            ]);

            return $roleDefault;
        }

        return $normalizedRequestedAppType;
    }

    public function normalizeLocale(?string $raw): string
    {
        if (! is_string($raw) || trim($raw) === '') {
            return 'ar';
        }

        $clean = strtolower(str_replace('_', '-', trim($raw)));
        $clean = (string) preg_replace('/[^a-z0-9\-]/', '', $clean);
        if ($clean === '') {
            return 'ar';
        }

        return substr($clean, 0, 10);
    }

    /**
     * Register or refresh a device's FCM token atomically, handling token rotation,
     * cross-account physical device switching, and concurrent registration races cleanly.
     *
     * @param  array{
     *     token: string,
     *     platform: string,
     *     app_type?: ?string,
     *     device_id?: ?string,
     *     device_name?: ?string,
     *     locale?: ?string
     * }  $attributes
     */
    public function registerForUser(User $user, array $attributes): UserDeviceToken
    {
        $cleanToken = trim((string) $attributes['token']);
        $platform = $this->normalizePlatform((string) $attributes['platform']) ?? strtolower(trim((string) $attributes['platform']));
        $normalizedRequestedApp = isset($attributes['app_type']) && is_string($attributes['app_type'])
            ? $this->normalizeAppType($attributes['app_type'])
            : null;
        $appType = $this->resolveCanonicalAppType($user, $normalizedRequestedApp);

        $deviceId = isset($attributes['device_id']) && trim((string) $attributes['device_id']) !== ''
            ? mb_substr(trim((string) $attributes['device_id']), 0, 191)
            : null;
        $deviceName = isset($attributes['device_name']) && trim((string) $attributes['device_name']) !== ''
            ? mb_substr(trim((string) $attributes['device_name']), 0, 191)
            : null;
        $locale = $this->normalizeLocale($attributes['locale'] ?? null);

        $payload = [
            'user_id' => $user->id,
            'platform' => $platform,
            'app_type' => $appType,
            'device_id' => $deviceId,
            'device_name' => $deviceName,
            'locale' => $locale,
            'is_active' => true,
            'last_used_at' => now(),
        ];

        $writeToken = function () use ($user, $cleanToken, $appType, $deviceId, $payload): UserDeviceToken {
            return DB::transaction(function () use ($user, $cleanToken, $appType, $deviceId, $payload) {
                if ($deviceId !== null) {
                    // 1. Deactivate older rotated tokens for the same user on this physical device
                    UserDeviceToken::query()
                        ->where('user_id', $user->id)
                        ->where('device_id', $deviceId)
                        ->where('token', '!=', $cleanToken)
                        ->where('is_active', true)
                        ->update(['is_active' => false]);

                    // 2. Deactivate stale tokens belonging to a previous account on the same physical device + app install
                    UserDeviceToken::query()
                        ->where('user_id', '!=', $user->id)
                        ->where('device_id', $deviceId)
                        ->where('app_type', $appType)
                        ->where('token', '!=', $cleanToken)
                        ->where('is_active', true)
                        ->update(['is_active' => false]);
                }

                return UserDeviceToken::query()->updateOrCreate(
                    ['token' => $cleanToken],
                    $payload
                );
            });
        };

        try {
            return $writeToken();
        } catch (UniqueConstraintViolationException $e) {
            // Concurrent registration race on UNIQUE(token): retry as deterministic update
            Log::warning('Concurrent device token registration race handled gracefully', [
                'user_id' => $user->id,
                'platform' => $platform,
                'app_type' => $appType,
                'token_masked' => self::maskToken($cleanToken),
            ]);

            UserDeviceToken::query()
                ->where('token', $cleanToken)
                ->update($payload);

            return UserDeviceToken::query()
                ->where('token', $cleanToken)
                ->firstOrFail();
        }
    }

    /**
     * Optionally persist a device FCM token sent inline during login or registration.
     * Strictly fault-isolated: never throws or alters the auth endpoint response.
     */
    public function registerFromAuthRequestIfPresent(User $user, Request $request): ?UserDeviceToken
    {
        if (! Schema::hasTable('user_device_tokens')) {
            return null;
        }

        // Only look at explicit device token keys during auth so Sanctum/registration tokens are never confused
        $rawToken = null;
        foreach (['fcm_token', 'device_token', 'registration_token'] as $key) {
            $value = $request->input($key);
            if (is_string($value) && trim($value) !== '') {
                $rawToken = trim($value);
                break;
            }
        }

        if ($rawToken === null || strlen($rawToken) > 512) {
            return null;
        }

        $platform = $this->normalizePlatform($this->extractRawPlatform($request));
        if ($platform === null) {
            Log::warning('Inline auth FCM token skipped: missing or unrecognized platform', [
                'user_id' => $user->id,
                'role' => $user->role,
                'raw_platform' => $this->extractRawPlatform($request),
                'token_masked' => self::maskToken($rawToken),
            ]);

            return null;
        }

        try {
            return $this->registerForUser($user, [
                'token' => $rawToken,
                'platform' => $platform,
                'app_type' => $this->normalizeAppType($this->extractRawAppType($request)),
                'device_id' => is_string($request->input('device_id')) ? $request->input('device_id') : null,
                'device_name' => is_string($request->input('device_name')) ? $request->input('device_name') : null,
                'locale' => is_string($request->input('locale')) ? $request->input('locale') : null,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Inline auth FCM token registration failed (non-blocking)', [
                'user_id' => $user->id,
                'role' => $user->role,
                'platform' => $platform,
                'token_masked' => self::maskToken($rawToken),
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Deactivate matching active device token(s) for a user (or all active tokens when no filter is supplied).
     */
    public function unregisterForUser(User $user, ?string $token = null, ?string $deviceId = null): int
    {
        if (! Schema::hasTable('user_device_tokens')) {
            return 0;
        }

        $cleanToken = is_string($token) ? trim($token) : '';
        $cleanDeviceId = is_string($deviceId) ? trim($deviceId) : '';

        $query = UserDeviceToken::query()
            ->where('user_id', $user->id)
            ->where('is_active', true);

        if ($cleanToken !== '' && $cleanDeviceId !== '') {
            $query->where(function ($sub) use ($cleanToken, $cleanDeviceId) {
                $sub->where('token', $cleanToken)
                    ->orWhere('device_id', $cleanDeviceId);
            });
        } elseif ($cleanToken !== '') {
            $query->where('token', $cleanToken);
        } elseif ($cleanDeviceId !== '') {
            $query->where('device_id', $cleanDeviceId);
        }

        return (int) $query->update(['is_active' => false]);
    }

    /**
     * Mask a push/FCM token safely for diagnostic logs (never exposes the raw token).
     */
    public static function maskToken(string $token): string
    {
        $clean = trim($token);
        $len = strlen($clean);

        if ($len <= 12) {
            return str_repeat('*', $len);
        }

        return substr($clean, 0, 8).'...'.substr($clean, -4);
    }
}

