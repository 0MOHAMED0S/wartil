<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Teacher\LoginRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use App\Events\TeacherStatusChanged;
use App\Http\Requests\Teacher\UpdateTeacherProfileRequest;
use App\Services\GeoIPService;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class TeacherAuthController extends Controller
{
    public function login(LoginRequest $request)
    {
        try {
            $validated = $request->validated();
            $user = User::where('email', $validated['email'])->first();
            if (!$user || !Hash::check($validated['password'], $user->password)) {
                return response()->json([
                    'status' => false,
                    'message' => 'بيانات الاعتماد غير صحيحة'
                ], 401);
            }
            if ($user->role !== 'teacher') {
                return response()->json([
                    'status' => false,
                    'message' => 'غير مصرح لك بالدخول من هنا. هذا التطبيق للمعلمين فقط.'
                ], 403);
            }
            $token = $user->createToken('teacher_auth_token')->plainTextToken;
            return response()->json([
                'status' => true,
                'message' => 'تم تسجيل الدخول بنجاح',
                'user' => $user,
                'profile' => $user->teacherProfile,
                'token' => $token
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Teacher Login Error', [
                'email' => $request->email,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'status' => false,
                'message' => 'فشل تسجيل الدخول. حاول مرة أخرى.'
            ], 500);
        }
    }
    public function logout(Request $request)
    {
        try {
            $user = $request->user();
            $token = $user->currentAccessToken();

            if ($token) {
                $rawVoipToken = $request->input('voip_token') ?? $request->input('token') ?? $request->input('device_token');
                $teacher = $user->teacherProfile ?? $user->teacher;
                if ($teacher && is_string($rawVoipToken) && trim($rawVoipToken) !== '') {
                    $normalizedVoip = app(\App\Services\ApnsVoipService::class)->normalizeToken($rawVoipToken);
                    \App\Models\TeacherVoipToken::where('teacher_id', $teacher->id)
                        ->where('token', $normalizedVoip)
                        ->delete();
                }

                $token->delete();
                return response()->json([
                    'status' => true,
                    'message' => 'تم تسجيل الخروج بنجاح'
                ], 200);
            }

            return response()->json([
                'status' => false,
                'message' => 'المستخدم غير مسجل الدخول'
            ], 401);
        } catch (\Throwable $e) {
            Log::error('Teacher Logout Error', [
                'user_id' => optional($request->user())->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'status' => false,
                'message' => 'فشل تسجيل الخروج. حاول مرة أخرى.'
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

        if (!$user->isTeacher() || !$user->teacherProfile) {
            return response()->json([
                'status' => false,
                'message' => 'الملف الشخصي غير مكتمل.'
            ], 403);
        }

        // 1. جلب كود الدولة دائماً (حتى لو لم يكن هناك category)
        $ip = $request->ip();
        $ipCountryCode = \App\Services\GeoIPService::getCountryCode($ip);
        $clientCountryCode = $ipCountryCode ? trim(strtoupper($ipCountryCode)) : 'EG';

        // 2. تحديد المنطقة (Region)
        $region = 'egypt';
        if ($clientCountryCode) {
            $country = \App\Models\Country::where('code', $clientCountryCode)->first();
            if ($country && $country->region) {
                $region = strtolower(trim($country->region));
            } else {
                $arabCountries = ['SA','AE','KW','QA','BH','OM','JO','LB','SY','IQ','YE','PS','SD','LY','TN','DZ','MA','MR'];
                if ($clientCountryCode === 'EG') {
                    $region = 'egypt';
                } elseif (in_array($clientCountryCode, $arabCountries)) {
                    $region = 'arab';
                } else {
                    $region = 'foreign';
                }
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
                    'id'    => $user->id,
                    'name'  => $user->name,
                    'email' => $user->email,
                ],
                'profile' => $user->teacherProfile->makeHidden(['application', 'category']),
                'category' => $categoryData,
                'tracks' => $user->teacherProfile->application?->tracks ?? [],
                'country_code' => $clientCountryCode,
                'minutes_spent' => $hoursSpent,
            ]
        ], 200);
    } catch (\Throwable $e) {
        return response()->json([
            'status'  => false,
            'message' => 'حدث خطأ أثناء جلب البيانات.',
            'error'   => config('app.debug') ? $e->getMessage() : null
        ], 500);
    }
}
    public function toggleOnlineStatus(Request $request)
    {
        try {
            $user = $request->user();
            $profile = $user->teacherProfile;
            if (!$profile) {
                return response()->json([
                    'status' => false,
                    'message' => 'الملف الشخصي غير موجود.'
                ], 404);
            }
            $newStatus = !$profile->is_online;
            $profile->update([
                'is_online' => $newStatus
            ]);
            try {
                broadcast(new TeacherStatusChanged($profile->id, (bool) $newStatus));
            } catch (\Exception $e) {
                Log::error('Pusher Broadcast Error in Status Toggle: ' . $e->getMessage());
            }
            return response()->json([
                'status' => true,
                'message' => $newStatus ? 'أنت الآن متصل ومتاح لاستقبال الطلاب' : 'أنت الآن غير متصل',
                'data' => [
                    'is_online' => $profile->is_online
                ]
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Teacher Toggle Online Status Error', [
                'user_id' => optional($request->user())->id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ أثناء تحديث حالة الاتصال.'
            ], 500);
        }
    }
    public function updateProfile(UpdateTeacherProfileRequest $request)
    {
        $user = $request->user();
        $teacher = $user->teacher;

        if (!$teacher || !$teacher->application) {
            return response()->json([
                'status'  => false,
                'message' => 'بيانات المعلم غير موجودة.'
            ], 404);
        }

        $application = $teacher->application;

        DB::beginTransaction();

        try {
            if ($request->filled('name')) {
                $user->update(['name' => $request->name]);
            }
            $photoPath = $teacher->profile_photo_path;
            if ($request->hasFile('profile_photo_path')) {
                if ($photoPath) {
                    Storage::disk('public')->delete($photoPath);
                }
                $photoPath = $request->file('profile_photo_path')->store('teachers/photos', 'public');
                $teacher->update(['profile_photo_path' => $photoPath]);
            }

            $cvPath = $application->cv_pdf_path;
            if ($request->hasFile('cv_pdf_path')) {
                if ($cvPath) {
                    Storage::disk('public')->delete($cvPath);
                }
                $cvPath = $request->file('cv_pdf_path')->store('teachers/cvs', 'public');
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
                'ijazas_text'
            ]);
            if ($request->filled('name')) {
                $applicationData['full_name'] = $request->name;
            }
            if ($request->has('languages')) {
                $applicationData['languages'] = $request->languages;
            }
            $applicationData['profile_photo_path'] = $photoPath;
            $applicationData['cv_pdf_path'] = $cvPath;
            $application->update($applicationData);
            DB::commit();
            return response()->json([
                'status'  => true,
                'message' => 'تم تحديث الملف الشخصي بنجاح.',
                'data'    => [
                    'user'    => $user->fresh(),
                    'teacher' => $teacher->fresh()->load('application'),
                    'photo_url' => $photoPath ? asset('storage/' . $photoPath) : null,
                ]
            ], 200);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Teacher Profile Update Error: ' . $e->getMessage());
            return response()->json([
                'status'  => false,
                'message' => 'حدث خطأ أثناء تحديث البيانات.',
            ], 500);
        }
    }
    // Helper method to calculate minutes per region based on students' IP addresses
    protected function calculateRegionMinutes(User $teacher)
    {
        $minutes = ['egypt' => 0, 'arab' => 0, 'foreign' => 0];
        // Retrieve all call sessions for this teacher with associated student
        $calls = \App\Models\CallSession::where('teacher_id', $teacher->id)
            ->with('student')
            ->get();

        // List of Arab country codes (excluding Egypt)
        $arabCountries = ['SA','AE','KW','QA','BH','OM','JO','LB','SY','IQ','YE','PS','SD','LY','TN','DZ','MA','MR'];

        foreach ($calls as $call) {
            $student = $call->student;
            // Determine country code via student's country relationship or fallback to GeoIP if available
            $countryCode = null;
            if (method_exists($student, 'country') && $student->country) {
                $countryCode = $student->country->code ?? null;
            }
            if (!$countryCode && property_exists($student, 'last_ip')) {
                $countryCode = \App\Services\GeoIPService::getCountryCode($student->last_ip);
            }
            $region = 'foreign';
            if ($countryCode) {
                $code = strtoupper(trim($countryCode));
                if ($code === 'EG') {
                    $region = 'egypt';
                } elseif (in_array($code, $arabCountries)) {
                    $region = 'arab';
                }
            }
            $duration = $call->duration_minutes ?? 0;
            $minutes[$region] += $duration;
        }
        // Use total minutes from teacher profile and assign any remainder to foreign
        $totalMinutes = $teacher->teacherProfile->minutes ?? 0;
        $remaining = $totalMinutes - ($minutes['egypt'] + $minutes['arab']);
        if ($remaining > 0) {
            $minutes['foreign'] = $remaining;
        }
        return $minutes;
    }
}
