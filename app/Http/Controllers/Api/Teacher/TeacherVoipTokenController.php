<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Http\Controllers\Controller;
use App\Models\TeacherVoipToken;
use App\Services\ApnsVoipService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TeacherVoipTokenController extends Controller
{
    public function __construct(private readonly ApnsVoipService $apnsVoipService)
    {
    }

    /**
     * Register or refresh the authenticated teacher's iOS PushKit VoIP token.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'voip_token'   => 'nullable|string|max:512',
            'token'        => 'nullable|string|max:512',
            'device_token' => 'nullable|string|max:512',
            'platform'     => 'nullable|string|in:ios',
            'environment'  => 'nullable|string|in:production,sandbox',
            'bundle_id'    => 'nullable|string|max:191',
            'device_id'    => 'nullable|string|max:191',
        ]);

        $rawToken = $this->extractRawToken($request);
        $normalizedToken = $rawToken ? $this->apnsVoipService->normalizeToken($rawToken) : '';

        if (strlen($normalizedToken) < 16) {
            return response()->json([
                'status'  => false,
                'message' => 'رمز VoIP مطلوب ويجب أن يكون صالحاً.',
            ], 422);
        }

        $user = $request->user();
        $teacher = $user->teacherProfile ?? $user->teacher;
        if (!$teacher) {
            return response()->json([
                'status'  => false,
                'message' => 'ملف المعلم غير موجود.',
            ], 404);
        }

        $environment = $request->input('environment');
        $defaultProd = filter_var(config('services.apns_voip.production', true), FILTER_VALIDATE_BOOLEAN);

        $voipToken = TeacherVoipToken::updateOrCreate(
            ['token' => $normalizedToken],
            [
                'teacher_id'  => $teacher->id,
                'user_id'     => $user->id,
                'platform'    => $request->input('platform', 'ios'),
                'environment' => $environment,
                'bundle_id'   => $request->input('bundle_id'),
                'device_id'   => $request->input('device_id'),
            ]
        );

        return response()->json([
            'status'  => true,
            'message' => 'تم حفظ رمز VoIP بنجاح.',
            'data'    => [
                'id'              => $voipToken->id,
                'teacher_id'      => $teacher->id,
                'platform'        => $voipToken->platform,
                'environment'     => $voipToken->environment ?? ($defaultProd ? 'production' : 'sandbox'),
                'apns_configured' => $this->apnsVoipService->isConfigured(),
            ],
        ]);
    }

    /**
     * Unregister a teacher's iOS VoIP token (or all tokens if none specified), e.g. on logout.
     */
    public function destroy(Request $request): JsonResponse
    {
        $request->validate([
            'voip_token'   => 'nullable|string|max:512',
            'token'        => 'nullable|string|max:512',
            'device_token' => 'nullable|string|max:512',
        ]);

        $user = $request->user();
        $teacher = $user->teacherProfile ?? $user->teacher;
        if (!$teacher) {
            return response()->json([
                'status'  => false,
                'message' => 'ملف المعلم غير موجود.',
            ], 404);
        }

        $query = TeacherVoipToken::where('teacher_id', $teacher->id);
        $rawToken = $this->extractRawToken($request);

        if ($rawToken !== null && trim($rawToken) !== '') {
            $query->where('token', $this->apnsVoipService->normalizeToken($rawToken));
        }

        $deleted = $query->delete();

        return response()->json([
            'status'  => true,
            'message' => 'تم حذف رمز VoIP بنجاح.',
            'data'    => [
                'deleted_count' => $deleted,
            ],
        ]);
    }

    private function extractRawToken(Request $request): ?string
    {
        foreach (['voip_token', 'token', 'device_token'] as $key) {
            $val = $request->input($key);
            if (is_string($val) && trim($val) !== '') {
                return $val;
            }
        }

        return null;
    }
}

