<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Models\Teacher;
use App\Models\Teacher_application;
use App\Support\TeacherPhotoResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class FavoriteController extends Controller
{
    private const MAX_PER_PAGE = 50;

    /**
     * Resolve an incoming teacher identifier to the canonical `teacher_applications.id`
     * stored in `favorites.teacher_id`.
     *
     * Priority:
     * 1. `teachers.id` -> `teachers.teacher_application_id` (exact `id` returned by
     *    `/teachers`, `/featured`, `/teachers/{id}`, and `/favorites`).
     * 2. Fallback to direct `teacher_applications.id` for backward compatibility.
     */
    private function resolveFavoriteApplicationId(int $incomingId): ?int
    {
        if ($incomingId <= 0) {
            return null;
        }

        $teacher = Teacher::withTrashed()->find($incomingId);
        if ($teacher && $teacher->teacher_application_id) {
            $applicationId = (int) $teacher->teacher_application_id;
            if (Teacher_application::whereKey($applicationId)->exists()) {
                return $applicationId;
            }
        }

        if (Teacher_application::whereKey($incomingId)->exists()) {
            return $incomingId;
        }

        return null;
    }

    /**
     * Batch-load student/call/slot/session stats for a page of favorited teachers in O(1) SQL queries.
     *
     * @param  list<int>  $teacherIds
     * @return array<int, array{students_count: int, calls_count: int, slots_count: int, sessions_count: int}>
     */
    private function getTeacherStatsBatch(array $teacherIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $teacherIds), fn ($id) => $id > 0)));
        if ($ids === []) {
            return [];
        }

        $stats = [];
        $uniqueStudents = [];
        foreach ($ids as $id) {
            $stats[$id] = [
                'students_count' => 0,
                'calls_count' => 0,
                'slots_count' => 0,
                'sessions_count' => 0,
            ];
            $uniqueStudents[$id] = [];
        }

        try {
            if (Schema::hasTable('call_sessions')) {
                $callRows = DB::table('call_sessions')
                    ->whereIn('teacher_id', $ids)
                    ->where('status', 'ended')
                    ->get(['teacher_id', 'student_id']);

                foreach ($callRows as $row) {
                    $tid = (int) $row->teacher_id;
                    $stats[$tid]['calls_count']++;
                    if ($row->student_id !== null) {
                        $uniqueStudents[$tid][$row->student_id] = true;
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::error('Favorites Batch Call Stats Error: '.$e->getMessage());
        }

        try {
            if (Schema::hasTable('slot_bookings') && Schema::hasTable('teacher_slots')) {
                $slotRows = DB::table('slot_bookings')
                    ->join('teacher_slots', 'slot_bookings.teacher_slot_id', '=', 'teacher_slots.id')
                    ->whereIn('teacher_slots.teacher_id', $ids)
                    ->where('slot_bookings.status', '!=', 'cancelled')
                    ->get(['teacher_slots.teacher_id as teacher_id', 'slot_bookings.user_id as user_id']);

                foreach ($slotRows as $row) {
                    $tid = (int) $row->teacher_id;
                    $stats[$tid]['slots_count']++;
                    if ($row->user_id !== null) {
                        $uniqueStudents[$tid][$row->user_id] = true;
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::error('Favorites Batch Slot Stats Error: '.$e->getMessage());
        }

        try {
            if (Schema::hasTable('session_students') && Schema::hasTable('recitation_sessions')) {
                $sessionRows = DB::table('session_students')
                    ->join('recitation_sessions', 'session_students.recitation_session_id', '=', 'recitation_sessions.id')
                    ->whereIn('recitation_sessions.teacher_id', $ids)
                    ->get(['recitation_sessions.teacher_id as teacher_id', 'session_students.user_id as user_id']);

                foreach ($sessionRows as $row) {
                    $tid = (int) $row->teacher_id;
                    $stats[$tid]['sessions_count']++;
                    if ($row->user_id !== null) {
                        $uniqueStudents[$tid][$row->user_id] = true;
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::error('Favorites Batch Session Stats Error: '.$e->getMessage());
        }

        foreach ($ids as $id) {
            $stats[$id]['students_count'] = count($uniqueStudents[$id]);
        }

        return $stats;
    }

    public function toggle(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'teacher_id' => ['required', 'integer', 'min:1'],
            ], [
                'teacher_id.required' => 'رقم المعلم مطلوب.',
                'teacher_id.integer' => 'رقم المعلم غير صالح.',
                'teacher_id.min' => 'رقم المعلم غير صالح.',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => false,
                    'message' => 'بيانات غير صحيحة.',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $user = $request->user();
            $student = $user ? ($user->student ?? $user->studentProfile) : null;

            if (! $student) {
                return response()->json([
                    'status' => false,
                    'message' => 'ملف الطالب غير موجود.',
                ], 404);
            }

            $applicationId = $this->resolveFavoriteApplicationId((int) $request->input('teacher_id'));

            if ($applicationId === null) {
                return response()->json([
                    'status' => false,
                    'message' => 'بيانات غير صحيحة.',
                    'errors' => [
                        'teacher_id' => ['المعلم غير موجود.'],
                    ],
                ], 422);
            }

            $status = DB::transaction(function () use ($student, $applicationId): string {
                $existingQuery = DB::table('favorites')
                    ->where('student_id', $student->id)
                    ->where('teacher_id', $applicationId);

                if ($existingQuery->exists()) {
                    $existingQuery->delete();

                    return 'removed';
                }

                $now = now();
                DB::table('favorites')->insert([
                    'student_id' => $student->id,
                    'teacher_id' => $applicationId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                return 'added';
            });

            $message = $status === 'added'
                ? 'تمت الإضافة إلى المفضلة.'
                : 'تمت الإزالة من المفضلة.';

            return response()->json([
                'status' => true,
                'message' => $message,
                'favorite_status' => $status,
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Toggle Favorite Error', [
                'user_id' => optional($request->user())->id,
                'teacher_id' => $request->teacher_id ?? null,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ أثناء تنفيذ العملية.',
            ], 500);
        }
    }

    public function index(Request $request)
    {
        try {
            $user = $request->user();
            $student = $user ? ($user->student ?? $user->studentProfile) : null;

            if (! $student) {
                return response()->json([
                    'status' => false,
                    'message' => 'ملف الطالب غير موجود.',
                ], 404);
            }

            $rawPerPage = $request->query('per_page');
            $perPage = (is_numeric($rawPerPage) && (int) $rawPerPage >= 1)
                ? min(self::MAX_PER_PAGE, (int) $rawPerPage)
                : 10;

            $favorites = $student->favorites()
                ->where('teacher_applications.status', 'approved')
                ->whereHas('profile', function ($profileQuery) {
                    $profileQuery->whereHas('user');
                })
                ->with([
                    'profile' => function ($query) {
                        $query->withAvg('ratings', 'rating')
                            ->withCount('ratings');
                    },
                    'profile.user',
                    'tracks',
                ])
                ->orderByDesc('favorites.created_at')
                ->orderByDesc('favorites.id')
                ->paginate($perPage);

            $teacherIds = $favorites->getCollection()
                ->pluck('profile.id')
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->values()
                ->all();

            $statsByTeacher = $this->getTeacherStatsBatch($teacherIds);

            $favorites->getCollection()->transform(function ($application) use ($statsByTeacher) {
                $profile = $application->profile;
                $user = optional($profile)->user;
                $teacherId = optional($profile)->id;

                $name = optional($user)->name ?? $application->full_name;
                $photoUrl = TeacherPhotoResolver::resolve($profile, $name, true, $application);

                $stats = $teacherId !== null && isset($statsByTeacher[(int) $teacherId])
                    ? $statsByTeacher[(int) $teacherId]
                    : [
                        'students_count' => 0,
                        'calls_count' => 0,
                        'slots_count' => 0,
                        'sessions_count' => 0,
                    ];

                $rating = optional($profile)->ratings_avg_rating !== null
                    ? (float) number_format((float) $profile->ratings_avg_rating, 1, '.', '')
                    : 0.0;

                return [
                    'id' => $teacherId,
                    'application_id' => $application->id,
                    'name' => $name,
                    'photo_url' => $photoUrl,
                    'is_online' => (bool) optional($profile)->is_online,
                    'is_favorite' => true,

                    'rating' => $rating,
                    'reviews_count' => (int) (optional($profile)->ratings_count ?? 0),

                    'students_count' => $stats['students_count'],
                    'calls_count' => $stats['calls_count'],
                    'slots_count' => $stats['slots_count'],
                    'sessions_count' => $stats['sessions_count'],

                    'qualification' => $application->qualification,
                    'country' => $application->origin_country,
                    'experience_years' => (int) $application->experience_years,
                    'specialties' => $application->tracks->unique('id')->map(function ($track) {
                        return [
                            'id' => $track->id,
                            'name' => $track->name,
                        ];
                    })->values(),
                ];
            });

            return response()->json([
                'status' => true,
                'message' => 'تم جلب المفضلة بنجاح.',
                'data' => $favorites,
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Get Favorites Error', [
                'user_id' => optional($request->user())->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'status' => false,
                'message' => 'فشل في جلب المفضلة.',
            ], 500);
        }
    }
}
