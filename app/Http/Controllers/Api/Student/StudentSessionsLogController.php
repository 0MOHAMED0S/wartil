<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Services\PrivateCallLifecycleService;
use App\Services\StudentSessionsLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class StudentSessionsLogController extends Controller
{
    public function __construct(
        private readonly StudentSessionsLogService $sessionsLogService,
        private readonly PrivateCallLifecycleService $callLifecycleService
    ) {}

    /**
     * Unified, SQL-paginated student sessions log across private calls, booked slots, and maqra'a sessions.
     */
    public function index(Request $request): JsonResponse
    {
        $rawType = $request->query('type');
        $type = ($rawType === null || trim((string) $rawType) === '')
            ? 'all'
            : strtolower(trim((string) $rawType));

        $validator = Validator::make(
            ['type' => $type],
            ['type' => ['required', 'in:'.implode(',', StudentSessionsLogService::VALID_TYPES)]],
            ['type.in' => 'قيمة نوع الجلسة غير صالحة. القيم المسموحة هي: all, booked, private, maqra.']
        );

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $rawPage = $request->query('page');
        $page = (is_numeric($rawPage) && (int) $rawPage >= 1) ? (int) $rawPage : 1;

        $rawPerPage = $request->query('per_page');
        $perPage = (is_numeric($rawPerPage) && (int) $rawPerPage >= 1)
            ? min(StudentSessionsLogService::MAX_PER_PAGE, (int) $rawPerPage)
            : StudentSessionsLogService::DEFAULT_PER_PAGE;

        try {
            if (in_array($type, ['all', 'private'], true)) {
                $this->callLifecycleService->expireStaleInitiatedCalls();
            }

            $data = $this->sessionsLogService->getUnifiedLog(
                (int) auth()->id(),
                $type,
                $page,
                $perPage,
                $request->url(),
                $request->query()
            );

            return response()->json([
                'status' => true,
                'message' => 'تم استرجاع سجل الجلسات بنجاح.',
                'data' => $data,
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Student Sessions Log Error: '.$e->getMessage(), [
                'student_id' => auth()->id(),
                'type' => $type,
                'page' => $page,
                'per_page' => $perPage,
            ]);

            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ أثناء استرجاع سجل الجلسات، يرجى المحاولة لاحقاً.',
            ], 500);
        }
    }
}

