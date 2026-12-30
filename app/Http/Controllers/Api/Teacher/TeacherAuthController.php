<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Events\TeacherSessionTerminated;
use App\Events\TeacherStatusChanged;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Teacher\LoginRequest;
use App\Http\Requests\Teacher\UpdateTeacherProfileRequest;
use App\Models\CallSession;
use App\Models\Country;
use App\Models\Student;
use App\Models\User;
use App\Services\DeviceTokenService;
use App\Services\GeoIPService;
use App\Services\PricingEngineService;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class TeacherAuthController extends Controller
{
    public function login(LoginRequest $request)
    {
        try {
            $validated = $request->validated();
            $user = User::where('email', $validated['email'])->first();
            if (! $user || ! Hash::check($validated['password'], $user->password)) {
                return response()->json([
                    'status' => false,
                    'message' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة.',
                ], 401);
            }
            if ($user->role !== 'teacher') {
                return response()->json([
                    'status' => false,
                    'message' => 'غير مصرح لك بالدخول من هنا. هذا التطبيق للمعلمين فقط.',
                ], 403);
            }
            $token = $user->issueSingleDeviceToken('teacher_auth_token');
            app(DeviceTokenService::class)->registerFromAuthRequestIfPresent($user, $request);
            $teacher = $user->teacherProfile;

            if ($teacher) {
                try {
                    broadcast(new TeacherSessionTerminated((int) $teacher->id));
                } catch (\Throwable $e) {
                    Log::warning('Teacher session.terminated broadcast failed: '.$e->getMessage(), [
                        'teacher_id' => $teacher->id,
                        'user_id' => $user->id,
                    ]);
                }
            }

            return response()->json([
                'status' => true,
                'message' => 'تم تسجيل الدخول بنجاح',
                'user' => $user,
                'profile' => $teacher,
                'token' => $token,
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Teacher Login Error', [
                'email' => $request->email,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'status' => false,
                'message' => 'فشل تسجيل الدخول. حاول مرة أخرى.',
            ], 500);
        }
    }

    public function logout(Request $request)
    {
        try {
            $user = $request->user();
            if (! $user) {
                return response()->json([
                    'status' => false,
                    'message' => 'المستخدم غير مسجل الدخول',
                ], 401);
            }

            $token = $user->currentAccessToken();

            if ($token) {
                $user->revokeActiveSessionsAndPushTokens();

                $teacherProfile = $user->teacherProfile ?? $user->teacher;
                if ($teacherProfile && $teacherProfile->is_online) {
                    $teacherProfile->update(['is_online' => false]);

                    try {
                        broadcast(new TeacherStatusChanged($teacherProfile->id, false));
                    } catch (\Throwable $e) {
                        Log::warning('Pusher Broadcast Error in Teacher Logout: '.$e->getMessage(), [
                            'teacher_id' => $teacherProfile->id,
                            'user_id' => $user->id,
                        ]);
                    }
                }

                return response()->json([
                    'status' => true,
                    'message' => 'تم تسجيل الخروج بنجاح',
                ], 200);
            }

            return response()->json([
                'status' => false,
                'message' => 'المستخدم غير مسجل الدخول',
            ], 401);
        } catch (\Throwable $e) {
            Log::error('Teacher Logout Error', [
                'user_id' => optional($request->user())->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'status' => false,
                'message' => 'فشل تسجيل الخروج. حاول مرة أخرى.',
            ], 500);
        }
    }

    public function profile(Request $request)
    {
        try {
            $user = $request->user();
            $user->load([
                'teacherProfile.application.tracks',
                'teacherProfile.category',
            ]);

            if (! $user->isTeacher() || ! $user->teacherProfile) {
                return response()->json([
                    'status' => false,
                    'message' => 'الملف الشخصي غير مكتمل.',
                ], 403);
            }

            // 1. جلب كود الدولة دائماً (حتى لو لم يكن هناك category)
            $ip = $request->ip();
            try {
                $ipCountryCode = GeoIPService::getCountryCode($ip);
            } catch (\Throwable $geoException) {
                Log::warning('Teacher Profile GeoIP Error: '.$geoException->getMessage());
                $ipCountryCode = null;
            }
            $clientCountryCode = $ipCountryCode ? trim(strtoupper($ipCountryCode)) : 'EG';

            // 2. تحديد المنطقة (Region)
            $region = 'egypt';
            if ($clientCountryCode) {
                $country = Country::whereRaw('UPPER(code) = ?', [$clientCountryCode])->first();
                $countryRegion = $country ? strtolower(trim((string) $country->region)) : '';

                if (in_array($countryRegion, ['egypt', 'arab', 'foreign'], true)) {
                    $region = $countryRegion;
                } else {
                    $region = app(PricingEngineService::class)->getRegionFromCountryCode($clientCountryCode);
                }
            }

            // 3. تجهيز بيانات الـ Category وسعر المعلم حسب المنطقة
            $category = $user->teacherProfile->category;
            $categoryData = $category ? $category->toArray() : null;

            if ($categoryData) {
                $teacherRate = $category->egypt_rate; // Default fallback

                if ($region === 'egypt') {
                    $teacherRate = $category->egypt_rate;
                } elseif ($region === 'arab') {
                    $teacherRate = $category->arab_rate;
                } elseif ($region === 'foreign') {
                    $teacherRate = $category->foreign_rate ?? $category->arab_rate;
                }

                $categoryData['teacher_rate'] = $teacherRate;
            } // 4. Calculate hours spent per region
            $regionMinutes = $this->calculateRegionMinutes($user);
            $hoursSpent = [
                'egyptian_minutes' => $regionMinutes['egypt'],
                'arab_minutes' => $regionMinutes['arab'],
                'foreign_minutes' => $regionMinutes['foreign'],
            ];

            return response()->json([
                'status' => true,
                'message' => 'تم جلب البيانات بنجاح',
                'data' => [
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                    ],
                    'profile' => $user->teacherProfile->makeHidden(['application', 'category']),
                    'category' => $categoryData,
                    'tracks' => $user->teacherProfile->application?->tracks ?? [],
                    'country_code' => $clientCountryCode,
                    'minutes_spent' => $hoursSpent,
                ],
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Teacher Profile Error: '.$e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ أثناء جلب البيانات.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    public function toggleOnlineStatus(Request $request)
    {
        try {
            $user = $request->user();
            $profile = $user->teacherProfile;
            if (! $profile) {
                return response()->json([
                    'status' => false,
                    'message' => 'الملف الشخصي غير موجود.',
                ], 404);
            }
            $newStatus = ! $profile->is_online;
            $profile->update([
                'is_online' => $newStatus,
            ]);
            try {
                broadcast(new TeacherStatusChanged($profile->id, (bool) $newStatus));
            } catch (\Throwable $e) {
                Log::error('Pusher Broadcast Error in Status Toggle: '.$e->getMessage());
            }

            return response()->json([
                'status' => true,
                'message' => $newStatus ? 'أنت الآن متصل ومتاح لاستقبال الطلاب' : 'أنت الآن غير متصل',
                'data' => [
                    'is_online' => $profile->is_online,
                ],
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Teacher Toggle Online Status Error', [
                'user_id' => optional($request->user())->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ أثناء تحديث حالة الاتصال.',
            ], 500);
        }
    }

    public function updateProfile(UpdateTeacherProfileRequest $request)
    {
        $user = $request->user();
        $teacher = $user ? ($user->teacherProfile ?? $user->teacher) : null;

        if (! $teacher || ! $teacher->application) {
            return response()->json([
                'status' => false,
                'message' => 'بيانات المعلم غير موجودة.',
            ], 404);
        }

        $teacher->refresh();
        $application = $teacher->application()->first();

        if (! $application) {
            return response()->json([
                'status' => false,
                'message' => 'بيانات المعلم غير موجودة.',
            ], 404);
        }

        $oldPhotoPath = $teacher->getRawOriginal('profile_photo_path');
        $oldCvPath = $application->getRawOriginal('cv_pdf_path');
        $newPhotoPath = null;
        $newCvPath = null;

        DB::beginTransaction();

        try {
            if ($request->filled('name')) {
                $user->update(['name' => $request->name]);
            }

            $photoPath = $oldPhotoPath;
            if ($request->hasFile('profile_photo_path')) {
                $newPhotoPath = $request->file('profile_photo_path')->store('teachers/photos', 'public');
                $photoPath = $newPhotoPath;
                $teacher->update(['profile_photo_path' => $photoPath]);
            }

            $cvPath = $oldCvPath;
            if ($request->hasFile('cv_pdf_path')) {
                $newCvPath = $request->file('cv_pdf_path')->store('teachers/cvs', 'public');
                $cvPath = $newCvPath;
            }

            $applicationData = $request->only([
                'phone',
                'residence_location',
                'qualification',
                'experience_years',
                'work_hours',
                'online_experience',
                'internet_quality',
                'tech_skills',
                'ijazas_text',
            ]);
            if ($request->filled('name')) {
                $applicationData['full_name'] = $request->name;
            }
            if ($request->has('languages')) {
                $applicationData['languages'] = $request->languages;
            }
            if ($newPhotoPath !== null) {
                $applicationData['profile_photo_path'] = $photoPath;
            }
            if ($newCvPath !== null) {
                $applicationData['cv_pdf_path'] = $cvPath;
            }

            if ($applicationData !== []) {
                $application->update($applicationData);
            }

            DB::commit();

            // Delete old files ONLY after DB commit succeeds
            if ($newPhotoPath !== null && $oldPhotoPath && ! filter_var($oldPhotoPath, FILTER_VALIDATE_URL)) {
                try {
                    Storage::disk('public')->delete($oldPhotoPath);
                } catch (\Throwable $cleanupException) {
                    Log::warning('Failed to delete old teacher photo: '.$cleanupException->getMessage());
                }
            }

            if ($newCvPath !== null && $oldCvPath && ! filter_var($oldCvPath, FILTER_VALIDATE_URL)) {
                try {
                    Storage::disk('public')->delete($oldCvPath);
                } catch (\Throwable $cleanupException) {
                    Log::warning('Failed to delete old teacher CV: '.$cleanupException->getMessage());
                }
            }

            return response()->json([
                'status' => true,
                'message' => 'تم تحديث الملف الشخصي بنجاح.',
                'data' => [
                    'user' => $user->fresh(),
                    'teacher' => $teacher->fresh()->load('application'),
                    'photo_url' => $photoPath
                        ? (filter_var($photoPath, FILTER_VALIDATE_URL) ? $photoPath : asset('storage/'.$photoPath))
                        : null,
                ],
            ], 200);
        } catch (\Throwable $e) {
            DB::rollBack();

            // Remove newly uploaded files on failure so no orphaned files remain and old files stay intact
            if ($newPhotoPath !== null) {
                try {
                    Storage::disk('public')->delete($newPhotoPath);
                } catch (\Throwable $cleanupException) {
                    Log::warning('Failed to clean up uploaded teacher photo after rollback: '.$cleanupException->getMessage());
                }
            }

            if ($newCvPath !== null) {
                try {
                    Storage::disk('public')->delete($newCvPath);
                } catch (\Throwable $cleanupException) {
                    Log::warning('Failed to clean up uploaded teacher CV after rollback: '.$cleanupException->getMessage());
                }
            }

            Log::error('Teacher Profile Update Error: '.$e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ أثناء تحديث البيانات.',
            ], 500);
        }
    }

    /**
     * Aggregate completed/ended session minutes per student region (egypt, arab, foreign)
     * across private call sessions and completed slot bookings.
     */
    protected function calculateRegionMinutes(User $teacher): array
    {
        $minutes = ['egypt' => 0, 'arab' => 0, 'foreign' => 0];
        $teacherProfile = $teacher->teacherProfile ?? $teacher->teacher;

        if (! $teacherProfile) {
            return $minutes;
        }

        $teacherId = $teacherProfile->id;
        $validRegions = ['egypt', 'arab', 'foreign'];

        // 1. Aggregate ended private calls with a valid stored student_region
        $callKnown = CallSession::where('teacher_id', $teacherId)
            ->where('status', 'ended')
            ->where('duration_minutes', '>', 0)
            ->whereNotNull('student_region')
            ->whereRaw('LOWER(TRIM(student_region)) IN (?, ?, ?)', $validRegions)
            ->selectRaw('LOWER(TRIM(student_region)) as normalized_region, SUM(duration_minutes) as total_minutes')
            ->groupBy(DB::raw('LOWER(TRIM(student_region))'))
            ->get();

        foreach ($callKnown as $row) {
            $region = strtolower(trim((string) $row->normalized_region));
            if (isset($minutes[$region])) {
                $minutes[$region] += (int) $row->total_minutes;
            }
        }

        // 2. Aggregate completed slot bookings with a valid stored student_region
        $slotKnown = DB::table('slot_bookings')
            ->join('teacher_slots', 'slot_bookings.teacher_slot_id', '=', 'teacher_slots.id')
            ->where('teacher_slots.teacher_id', $teacherId)
            ->where('slot_bookings.status', 'completed')
            ->where('slot_bookings.actual_duration', '>', 0)
            ->whereNotNull('slot_bookings.student_region')
            ->whereRaw('LOWER(TRIM(slot_bookings.student_region)) IN (?, ?, ?)', $validRegions)
            ->selectRaw('LOWER(TRIM(slot_bookings.student_region)) as normalized_region, SUM(slot_bookings.actual_duration) as total_minutes')
            ->groupBy(DB::raw('LOWER(TRIM(slot_bookings.student_region))'))
            ->get();

        foreach ($slotKnown as $row) {
            $region = strtolower(trim((string) $row->normalized_region));
            if (isset($minutes[$region])) {
                $minutes[$region] += (int) $row->total_minutes;
            }
        }

        // 3. Fallback for legacy rows where student_region is null or unrecognized
        $legacyCalls = CallSession::where('teacher_id', $teacherId)
            ->where('status', 'ended')
            ->where('duration_minutes', '>', 0)
            ->where(function ($query) use ($validRegions) {
                $query->whereNull('student_region')
                    ->orWhereRaw('LOWER(TRIM(student_region)) NOT IN (?, ?, ?)', $validRegions);
            })
            ->select('student_id', DB::raw('SUM(duration_minutes) as total_minutes'))
            ->groupBy('student_id')
            ->get();

        $legacySlots = DB::table('slot_bookings')
            ->join('teacher_slots', 'slot_bookings.teacher_slot_id', '=', 'teacher_slots.id')
            ->where('teacher_slots.teacher_id', $teacherId)
            ->where('slot_bookings.status', 'completed')
            ->where('slot_bookings.actual_duration', '>', 0)
            ->where(function ($query) use ($validRegions) {
                $query->whereNull('slot_bookings.student_region')
                    ->orWhereRaw('LOWER(TRIM(slot_bookings.student_region)) NOT IN (?, ?, ?)', $validRegions);
            })
            ->select('slot_bookings.user_id as student_id', DB::raw('SUM(slot_bookings.actual_duration) as total_minutes'))
            ->groupBy('slot_bookings.user_id')
            ->get();

        $legacyMinutesByUserId = [];

        foreach ($legacyCalls as $row) {
            $uid = (int) $row->student_id;
            $legacyMinutesByUserId[$uid] = ($legacyMinutesByUserId[$uid] ?? 0) + (int) $row->total_minutes;
        }

        foreach ($legacySlots as $row) {
            $uid = (int) $row->student_id;
            $legacyMinutesByUserId[$uid] = ($legacyMinutesByUserId[$uid] ?? 0) + (int) $row->total_minutes;
        }

        if ($legacyMinutesByUserId !== []) {
            $pricingEngine = app(PricingEngineService::class);
            $studentQuery = in_array(SoftDeletes::class, class_uses_recursive(Student::class), true)
                ? Student::withTrashed()
                : Student::query();
            $students = $studentQuery
                ->with('country')
                ->whereIn('user_id', array_keys($legacyMinutesByUserId))
                ->get()
                ->keyBy('user_id');

            foreach ($legacyMinutesByUserId as $studentUserId => $duration) {
                $student = $students->get($studentUserId) ?? new Student;
                $region = $pricingEngine->getStudentRegion($student);

                if (! isset($minutes[$region])) {
                    $region = 'foreign';
                }

                $minutes[$region] += $duration;
            }
        }

        return $minutes;
    }
}
