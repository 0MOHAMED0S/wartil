<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserDeviceToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DeviceTokenController extends Controller
{
    /**
     * Register or refresh a device's FCM registration token for the authenticated user.
     * Reassigns token cleanly if it previously belonged to another user on the same device.
     */
    public function register(Request $request): JsonResponse
    {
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
            'device_id' => ['nullable', 'string', 'max:191'],
            'device_name' => ['nullable', 'string', 'max:191'],
            'locale' => ['nullable', 'string', 'max:10'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $cleanToken = trim($validated['token']);
        $platform = strtolower(trim($validated['platform']));
        $appType = ! empty($validated['app_type'])
            ? strtolower(trim($validated['app_type']))
            : $this->resolveDefaultAppType($user);
        $deviceId = isset($validated['device_id']) && trim((string) $validated['device_id']) !== ''
            ? trim((string) $validated['device_id'])
            : null;
        $deviceName = isset($validated['device_name']) && trim((string) $validated['device_name']) !== ''
            ? trim((string) $validated['device_name'])
            : null;
        $locale = isset($validated['locale']) && trim((string) $validated['locale']) !== ''
            ? strtolower(trim((string) $validated['locale']))
            : 'ar';

        $deviceToken = DB::transaction(function () use ($user, $cleanToken, $platform, $appType, $deviceId, $deviceName, $locale) {
            // If this physical device rotated its FCM token, deactivate any older token on the same device
            if ($deviceId !== null) {
                UserDeviceToken::query()
                    ->where('user_id', $user->id)
                    ->where('device_id', $deviceId)
                    ->where('token', '!=', $cleanToken)
                    ->where('is_active', true)
                    ->update(['is_active' => false]);
            }

            return UserDeviceToken::query()->updateOrCreate(
                ['token' => $cleanToken],
                [
                    'user_id' => $user->id,
                    'platform' => $platform,
                    'app_type' => $appType,
                    'device_id' => $deviceId,
                    'device_name' => $deviceName,
                    'locale' => $locale,
                    'is_active' => true,
                    'last_used_at' => now(),
                ]
            );
        });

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
        $validated = $request->validate([
            'token' => ['nullable', 'string', 'max:512'],
            'device_id' => ['nullable', 'string', 'max:191'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $cleanToken = isset($validated['token']) ? trim((string) $validated['token']) : '';
        $cleanDeviceId = isset($validated['device_id']) ? trim((string) $validated['device_id']) : '';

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

        $deactivated = $query->update(['is_active' => false]);

        return response()->json([
            'status' => true,
            'message' => 'تم إلغاء تسجيل جهاز الإشعارات بنجاح.',
            'data' => [
                'deactivated_count' => (int) $deactivated,
            ],
        ], 200);
    }

    private function resolveDefaultAppType(User $user): string
    {
        return match ($user->role) {
            'teacher' => UserDeviceToken::APP_TEACHER,
            'admin', 'supervisor' => UserDeviceToken::APP_ADMIN,
            default => UserDeviceToken::APP_STUDENT,
        };
    }
}
