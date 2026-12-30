<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserDeviceToken;
use App\Services\DeviceTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class DeviceTokenController extends Controller
{
    public function __construct(
        private readonly DeviceTokenService $deviceTokenService
    ) {}

    /**
     * Register or refresh a device's FCM registration token for the authenticated user.
     * Supports canonical keys + common iOS/Flutter aliases and case-insensitive platform/app_type values.
     * Reassigns token cleanly if it previously belonged to another user on the same device.
     */
    public function register(Request $request): JsonResponse
    {
        $rawToken = $this->deviceTokenService->extractToken($request);
        $rawPlatform = $this->deviceTokenService->extractRawPlatform($request);
        $normalizedPlatform = $this->deviceTokenService->normalizePlatform($rawPlatform);
        $rawAppType = $this->deviceTokenService->extractRawAppType($request);
        $normalizedAppType = $this->deviceTokenService->normalizeAppType($rawAppType);

        // Normalize aliases & casing BEFORE validation so iOS payloads ("iOS", "IOS", "fcm_token", "device_type", etc.) succeed cleanly
        $request->merge([
            'token' => $rawToken ?? $request->input('token'),
            'platform' => $normalizedPlatform ?? (is_string($rawPlatform) ? strtolower(trim($rawPlatform)) : $request->input('platform')),
            'app_type' => $normalizedAppType ?? (is_string($rawAppType) ? strtolower(trim($rawAppType)) : $request->input('app_type')),
        ]);

        $validated = $request->validate([
            'token' => ['required', 'string', 'max:512'],
            'platform' => ['required', 'string', Rule::in([
                UserDeviceToken::PLATFORM_ANDROID,
                UserDeviceToken::PLATFORM_IOS,
                UserDeviceToken::PLATFORM_WEB,
            ])],
            'app_type' => ['nullable', 'string', Rule::in([
                UserDeviceToken::APP_STUDENT,
                UserDeviceToken::APP_TEACHER,
                UserDeviceToken::APP_ADMIN,
            ])],
            'device_id' => ['nullable', 'string', 'max:255'],
            'device_name' => ['nullable', 'string', 'max:255'],
            'locale' => ['nullable', 'string', 'max:32'],
        ]);

        /** @var User $user */
        $user = $request->user();

        try {
            $deviceToken = $this->deviceTokenService->registerForUser($user, $validated);
        } catch (\Throwable $e) {
            Log::warning('Device token registration failed', [
                'user_id' => $user->id,
                'role' => $user->role,
                'platform' => $validated['platform'] ?? null,
                'app_type' => $validated['app_type'] ?? null,
                'token_masked' => DeviceTokenService::maskToken((string) ($validated['token'] ?? '')),
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }

        return response()->json([
            'status' => true,
            'message' => 'تم تسجيل جهاز الإشعارات بنجاح.',
            'data' => [
                'id' => (int) $deviceToken->id,
                'platform' => (string) $deviceToken->platform,
                'app_type' => (string) $deviceToken->app_type,
                'device_id' => $deviceToken->device_id,
                'device_name' => $deviceToken->device_name,
                'locale' => (string) $deviceToken->locale,
                'is_active' => (bool) $deviceToken->is_active,
                'last_used_at' => $deviceToken->last_used_at?->toIso8601String(),
            ],
        ], 200);
    }

    /**
     * Deactivate device token(s) for the authenticated user on logout.
     */
    public function unregister(Request $request): JsonResponse
    {
        $rawToken = $this->deviceTokenService->extractToken($request);
        if ($rawToken !== null && ! $request->filled('token')) {
            $request->merge(['token' => $rawToken]);
        }

        $validated = $request->validate([
            'token' => ['nullable', 'string', 'max:512'],
            'device_id' => ['nullable', 'string', 'max:255'],
        ]);

        /** @var User $user */
        $user = $request->user();

        $deactivated = $this->deviceTokenService->unregisterForUser(
            $user,
            $validated['token'] ?? null,
            $validated['device_id'] ?? null
        );

        return response()->json([
            'status' => true,
            'message' => 'تم إلغاء تسجيل جهاز الإشعارات بنجاح.',
            'data' => [
                'deactivated_count' => (int) $deactivated,
            ],
        ], 200);
    }
}
