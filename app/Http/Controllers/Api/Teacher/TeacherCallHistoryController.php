<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Http\Controllers\Controller;
use App\Models\CallSession;
use App\Models\TeacherReport;
use App\Services\PrivateCallLifecycleService;

class TeacherCallHistoryController extends Controller
{
    /**
     * Get all call history for the authenticated teacher
     */
    public function index(PrivateCallLifecycleService $lifecycleService)
    {
        try {
            $teacher = auth()->user()->teacher;

            if (! $teacher) {
                return response()->json([
                    'status' => false,
                    'message' => 'عذراً، لم يتم العثور على ملف معلم لهذا الحساب.',
                ], 404);
            }

            $lifecycleService->expireStaleInitiatedCalls($teacher->id);

            $calls = CallSession::where('teacher_id', $teacher->id)
                ->with([
                    'student:id,name',
                    'ratings',
                ])
                ->orderBy('created_at', 'desc')
                ->paginate(15);

            if ($calls->isEmpty()) {
                return response()->json([
                    'status' => true,
                    'message' => 'لا يوجد سجل مكالمات حالياً.',
                    'data' => $calls,
                ]);
            }

            // 1. جمع معرفات المكالمات الظاهرة في الصفحة الحالية
            $callIds = $calls->pluck('id');

            // 2. جلب الـ IDs المُبلغ عنها دفعة واحدة
            $reportedCallIds = TeacherReport::whereIn('reportable_id', $callIds)
                ->where(function ($query) {
                    $query->where('reportable_type', CallSession::class)
                        ->orWhere('reportable_type', 'App\Models\CallSession')
                        ->orWhere('reportable_type', 'CallSession');
                })
                ->pluck('reportable_id')
                ->toArray();

            // 3. جلب صور الطلاب دفعة واحدة في مصفوفة [user_id => profile_photo_path]
            $studentUserIds = $calls->pluck('student_id')->filter()->unique();
            $studentPhotos = \App\Models\Student::withTrashed()
                ->whereIn('user_id', $studentUserIds)
                ->pluck('profile_photo_path', 'user_id');

            // Transform list for a cleaner overview
            $calls->getCollection()->transform(function ($call) use ($reportedCallIds, $studentPhotos) {
                $rating = $call->ratings->first();
                $photoPath = $studentPhotos->get($call->student_id);
                $studentImageUrl = null;
                if (! empty($photoPath)) {
                    $studentImageUrl = filter_var($photoPath, FILTER_VALIDATE_URL)
                        ? $photoPath
                        : asset('storage/'.ltrim($photoPath, '/'));
                }

                return [
                    'id' => $call->id,
                    'student_name' => optional($call->student)->name ?? 'طالب',
                    'student_image_url' => $studentImageUrl,
                    'status' => $call->status,
                    'duration_minutes' => $call->duration_minutes,
                    'date' => $call->created_at->format('Y-m-d'),
                    'time' => $call->created_at->format('H:i:s'),
                    'recording_url' => $call->recording_url,
                    'rating' => $rating ? $rating->rating : null,
                    'is_reported' => in_array($call->id, $reportedCallIds),
                ];
            });

            return response()->json([
                'status' => true,
                'data' => $calls,
            ]);

        } catch (\Throwable $e) {
            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ أثناء جلب سجل المكالمات.',
            ], 500);
        }
    }

    /**
     * Get specific details of a call session
     */
    public function show($id, PrivateCallLifecycleService $lifecycleService)
    {
        try {
            $teacher = auth()->user()->teacher;

            if (! $teacher) {
                return response()->json([
                    'status' => false,
                    'message' => 'غير مسموح لك بالوصول لهذا المورد.',
                ], 403);
            }

            // Find call ensuring it belongs to THIS teacher
            $call = CallSession::where('teacher_id', $teacher->id)
                ->with([
                    'student:id,name,email',
                    'ratings',
                ])
                ->where('id', $id)
                ->first();

            if (! $call) {
                return response()->json([
                    'status' => false,
                    'message' => 'المكالمة غير موجودة أو لا تملك صلاحية عرضها.',
                ], 404);
            }

            $call = $lifecycleService->expireIfTimedOut($call);

            $rating = $call->ratings->first();

            return response()->json([
                'status' => true,
                'data' => [
                    'call_id' => $call->id,
                    'status' => $call->status,
                    'student' => [
                        'id' => $call->student_id,
                        'name' => $call->student?->name ?? 'N/A',
                        'email' => $call->student?->email ?? 'N/A',
                    ],
                    'session_info' => [
                        'channel' => $call->channel_name,
                        'duration_minutes' => $call->duration_minutes,
                        'minutes_added_to_wallet' => $call->duration_minutes,
                        'recording_url' => $call->recording_url, // 🎥 إضافة رابط التسجيل هنا
                        'timing' => [
                            'date' => $call->created_at->format('Y-m-d'),
                            'started_at' => $call->started_at ? $call->started_at->format('H:i:s') : null,
                            'ended_at' => $call->ended_at ? $call->ended_at->format('H:i:s') : null,
                        ],
                    ],
                    'feedback' => $rating ? [
                        'stars' => $rating->rating,
                        'comment' => $rating->comment,
                        'rated_at' => $rating->created_at->format('Y-m-d H:i:s'),
                    ] : null,
                ],
            ]);

        } catch (\Throwable $e) {
            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ غير متوقع.',
            ], 500);
        }
    }
}
