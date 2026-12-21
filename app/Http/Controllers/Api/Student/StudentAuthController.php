<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\Student\ChangePasswordRequest;
use App\Http\Requests\Student\CheckOtpRequest;
use App\Http\Requests\Student\CompleteRegistrationRequest;
use App\Http\Requests\Student\ForgotPasswordSendOtpRequest;
use App\Http\Requests\Student\LoginRequest;
use App\Http\Requests\Student\ResetPasswordRequest;
use App\Http\Requests\Student\ResumeRegistrationRequest;
use App\Http\Requests\Student\SendOtpRequest;
use App\Http\Requests\Student\UpdateProfileRequest;
use App\Mail\OtpMail;
use App\Mail\ResetOtpMail;
use App\Models\Country;
use App\Models\OtpCode;
use App\Models\Student;
use App\Models\User;
use App\Models\UserDeviceToken;
use App\Services\NotificationCenterService;
use App\Services\OtpService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class StudentAuthController extends Controller
{
    public function __construct(private readonly OtpService $otpService) {}

    public function sendOtp(SendOtpRequest $request)
    {
        try {
            $email = OtpCode::normalizeEmail($request->email);

            if (User::where('email', $email)->exists()) {
                return response()->json([
                    'status' => false,
                    'message' => 'هذا البريد الإلكتروني مسجل بالفعل. يرجى تسجيل الدخول.',
                    'already_registered' => true,
                    'action' => 'login',
                    'errors' => [
                        'email' => ['هذا البريد الإلكتروني مسجل بالفعل. يرجى تسجيل الدخول.'],
                    ],
                ], 422);
            }

            $result = $this->otpService->issueOtp(
                $email,
                OtpCode::PURPOSE_REGISTRATION,
                (string) $request->ip(),
                fn (string $otp) => new OtpMail($otp),
                [
                    'registration_token' => $request->input('registration_token'),
                    'force_resend' => $request->boolean('force_resend'),
                ]
            );

            return $this->mapOtpIssueResponse($result);
        } catch (\Throwable $e) {
            Log::error('Send OTP Error', [
                'email' => OtpCode::normalizeEmail((string) $request->email),
                'ip' => $request->ip(),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'status' => false,
                'message' => 'فشل في إرسال رمز التحقق. حاول مرة أخرى لاحقاً.',
            ], 500);
        }
    }

    public function checkOtp(CheckOtpRequest $request)
    {
        return $this->handleVerifyOtp($request, OtpCode::PURPOSE_REGISTRATION, includeSessionToken: true);
    }

    public function forgotPasswordCheckOtp(CheckOtpRequest $request)
    {
        return $this->handleVerifyOtp($request, OtpCode::PURPOSE_PASSWORD_RESET, includeSessionToken: false);
    }

    public function resumeRegistration(ResumeRegistrationRequest $request)
    {
        try {
            $result = $this->otpService->resumeRegistration(
                $request->email,
                (string) $request->registration_token,
                (string) $request->ip()
            );

            if ($result['outcome'] === 'resumable') {
                return response()->json([
                    'status' => true,
                    'message' => $result['message'],
                    'data' => [
                        'email' => $result['email'],
                        'can_resume' => true,
                        'already_verified' => true,
                        'registration_expires_at' => $result['registration_expires_at'],
                        'remaining_seconds' => $result['remaining_seconds'],
                    ],
                ], 200);
            }

            $payload = [
                'status' => false,
                'message' => $result['message'],
            ];

            foreach (['remaining_seconds', 'already_registered', 'action', 'requires_otp'] as $key) {
                if (array_key_exists($key, $result)) {
                    $payload[$key] = $result[$key];
                }
            }

            return response()->json($payload, $result['http_status']);
        } catch (\Throwable $e) {
            Log::error('Resume Registration Error', [
                'email' => OtpCode::normalizeEmail((string) $request->email),
                'ip' => $request->ip(),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ أثناء استئناف التسجيل. حاول مرة أخرى لاحقاً.',
            ], 500);
        }
    }

    public function completeRegistration(CompleteRegistrationRequest $request)
    {
        $photoPath = null;
        $email = OtpCode::normalizeEmail($request->email);
        $ip = (string) $request->ip();
        $lock = Cache::lock('otp_complete_lock:'.sha1($email), (int) config('otp.lock_seconds', 15));

        if (! $lock->get()) {
            return response()->json([
                'status' => false,
                'message' => 'طلب إنشاء الحساب قيد التنفيذ حالياً. يرجى الانتظار لحظة.',
            ], 409);
        }

        try {
            // Fast pre-check before any external geolocation HTTP call (authoritative check remains inside DB::transaction)
            if (User::where('email', $email)->exists()) {
                return response()->json([
                    'status' => false,
                    'message' => 'هذا البريد الإلكتروني مسجل بالفعل. يرجى تسجيل الدخول.',
                    'already_registered' => true,
                    'action' => 'login',
                ], 409);
            }

            // Resolve country outside any database transaction to avoid holding locks during HTTP calls
            $countryId = $request->filled('country_id')
                ? (int) $request->country_id
                : $this->resolveCountryIdFromIp($ip);

            $txOutcome = DB::transaction(function () use ($request, $email, $ip, $countryId, &$photoPath) {
                if (User::where('email', $email)->exists()) {
                    return [
                        'error_response' => response()->json([
                            'status' => false,
                            'message' => 'هذا البريد الإلكتروني مسجل بالفعل. يرجى تسجيل الدخول.',
                            'already_registered' => true,
                            'action' => 'login',
                        ], 409),
                    ];
                }

                $session = $this->otpService->consumeRegistrationSession(
                    $email,
                    (string) $request->registration_token,
                    $ip,
                    OtpCode::PURPOSE_REGISTRATION
                );

                if (! $session['ok']) {
                    $payload = [
                        'status' => false,
                        'message' => $session['message'],
                    ];
                    foreach (['requires_otp', 'remaining_seconds'] as $key) {
                        if (array_key_exists($key, $session)) {
                            $payload[$key] = $session[$key];
                        }
                    }

                    return [
                        'error_response' => response()->json($payload, $session['http_status']),
                    ];
                }

                if ($request->hasFile('profile_photo_path')) {
                    $photoPath = $request->file('profile_photo_path')->store('profiles', 'public');
                }

                $user = User::create([
                    'name' => $request->name,
                    'email' => $email,
                    'password' => Hash::make($request->password),
                    'role' => 'student',
                    'privacy_agree' => true,
                ]);

                $user->markEmailAsVerified();

                $student = Student::create([
                    'user_id' => $user->id,
                    'country_id' => $countryId,
                    'phone' => $request->phone,
                    'address' => $request->address,
                    'qualification' => $request->qualification,
                    'professional_status' => $request->professional_status,
                    'gender' => $request->gender,
                    'birth_date' => $request->birth_date,
                    'profile_photo_path' => $photoPath,
                ]);

                $student->profile_photo_url = $photoPath ? asset('storage/'.$photoPath) : null;

                // Assign free minutes if enabled
                $freeMinutesGranted = 0;
                $setting = \App\Models\Setting::first();
                if ($setting && $setting->free_minutes_enabled && $setting->free_minutes_amount > 0) {
                    $freeMinutesGranted = (int) $setting->free_minutes_amount;
                    $expiresAt = $setting->free_minutes_validity_days > 0
                        ? now()->addDays($setting->free_minutes_validity_days)
                        : null;

                    \App\Models\UserPackage::create([
                        'user_id' => $user->id,
                        'package_id' => null,
                        'remaining_minutes' => $freeMinutesGranted,
                        'expires_at' => $expiresAt,
                        'status' => 'active',
                        'is_gift' => true,
                    ]);
                }

                $token = $user->issueSingleDeviceToken('auth_token');

                return [
                    'user' => $user,
                    'student' => $student,
                    'token' => $token,
                    'free_minutes_granted' => $freeMinutesGranted,
                ];
            });

            if (isset($txOutcome['error_response'])) {
                return $txOutcome['error_response'];
            }

            $user = $txOutcome['user'];
            $student = $txOutcome['student'];
            $token = $txOutcome['token'];
            $freeMinutesGranted = (int) ($txOutcome['free_minutes_granted'] ?? 0);

            if ($freeMinutesGranted > 0) {
                try {
                    app(NotificationCenterService::class)->notifyUser(
                        $user,
                        'gift_received',
                        'هدية ترحيبية من ورتّل 🎁',
                        "مرحباً بك في ورتّل! تمت إضافة {$freeMinutesGranted} دقيقة مجانية كهدية ترحيبية إلى رصيدك.",
                        [
                            'target_id' => (string) $user->id,
                            'minutes' => $freeMinutesGranted,
                            'source' => 'welcome_free_minutes',
                        ],
                        [
                            'channel_id' => 'wartil_finance',
                            'app_type' => UserDeviceToken::APP_STUDENT,
                        ]
                    );
                } catch (\Throwable $giftNotifyError) {
                    Log::warning('Welcome Free Minutes Notification Error', [
                        'user_id' => $user->id,
                        'error' => $giftNotifyError->getMessage(),
                    ]);
                }
            }

            try {
                $admins = User::where('role', 'admin')->get();

                if ($admins->count() > 0) {
                    $notificationData = [
                        'student_id' => $user->id,
                        'student_name' => $user->name,
                        'student_email' => $user->email,
                    ];

                    \Illuminate\Support\Facades\Notification::send($admins, new \App\Notifications\DynamicNotification(
                        'طالب جديد 🎉',
                        "سجل الطالب {$user->name} للتو في التطبيق.",
                        'new_student',
                        $notificationData
                    ));

                    foreach ($admins as $admin) {
                        broadcast(new \App\Events\NewStudentRegistered($admin->id, $notificationData));
                    }
                }
            } catch (\Throwable $e) {
                Log::error('Admin Registration Notification Error', [
                    'error' => $e->getMessage(),
                ]);
            }

            return response()->json([
                'status' => true,
                'message' => 'تم إنشاء الحساب بنجاح.',
                'data' => [
                    'user' => $user,
                    'profile' => $student,
                    'token' => $token,
                ],
            ], 201);
        } catch (UniqueConstraintViolationException $e) {
            if ($photoPath) {
                Storage::disk('public')->delete($photoPath);
            }

            return response()->json([
                'status' => false,
                'message' => 'هذا البريد الإلكتروني مسجل بالفعل. يرجى تسجيل الدخول.',
                'already_registered' => true,
                'action' => 'login',
            ], 409);
        } catch (\Throwable $e) {
            if ($photoPath) {
                Storage::disk('public')->delete($photoPath);
            }

            Log::error('Complete Registration Error', [
                'email' => OtpCode::normalizeEmail((string) $request->email),
                'ip' => $request->ip(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ أثناء إنشاء الحساب. حاول مرة أخرى.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        } finally {
            $lock->release();
        }
    }

    private function handleVerifyOtp(CheckOtpRequest $request, string $purpose, bool $includeSessionToken)
    {
        try {
            $result = $this->otpService->verifyOtp(
                $request->email,
                (string) $request->otp,
                $purpose,
                (string) $request->ip()
            );

            if ($result['outcome'] === 'verified') {
                $response = [
                    'status' => true,
                    'message' => $result['message'],
                ];

                if ($includeSessionToken) {
                    $response['data'] = [
                        'email' => $result['email'],
                        'is_verified' => true,
                        'can_resume' => true,
                        'registration_token' => $result['registration_token'],
                        'registration_expires_at' => $result['registration_expires_at'],
                        'registration_expires_in_seconds' => $result['registration_expires_in_seconds'],
                    ];
                }

                return response()->json($response, 200);
            }

            $payload = [
                'status' => false,
                'message' => $result['message'],
            ];

            if (array_key_exists('remaining_seconds', $result)) {
                $payload['remaining_seconds'] = $result['remaining_seconds'];
            }

            return response()->json($payload, $result['http_status']);
        } catch (\Throwable $e) {
            Log::error('Check OTP Error', [
                'email' => OtpCode::normalizeEmail((string) $request->email),
                'purpose' => $purpose,
                'ip' => $request->ip(),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ أثناء التحقق من الرمز. حاول مرة أخرى لاحقاً.',
            ], 500);
        }
    }

    private function mapOtpIssueResponse(array $result)
    {
        if ($result['outcome'] === 'sent') {
            return response()->json([
                'status' => true,
                'message' => $result['message'],
                'data' => [
                    'otp_sent' => true,
                    'already_verified' => false,
                    'expires_at' => $result['expires_at'],
                    'cooldown_seconds' => $result['cooldown_seconds'],
                    'expiry_minutes' => $result['expiry_minutes'],
                ],
            ], 200);
        }

        if ($result['outcome'] === 'already_verified') {
            return response()->json([
                'status' => true,
                'message' => $result['message'],
                'data' => [
                    'otp_sent' => false,
                    'already_verified' => true,
                    'can_resume' => true,
                    'requires_registration_token' => $result['requires_registration_token'],
                    'registration_expires_at' => $result['registration_expires_at'],
                    'remaining_seconds' => $result['remaining_seconds'],
                ],
            ], 200);
        }

        $payload = [
            'status' => false,
            'message' => $result['message'],
        ];

        if (array_key_exists('remaining_seconds', $result)) {
            $payload['remaining_seconds'] = $result['remaining_seconds'];
            $payload['data'] = [
                'remaining_seconds' => $result['remaining_seconds'],
            ];
        }

        if (array_key_exists('requires_otp', $result)) {
            $payload['requires_otp'] = $result['requires_otp'];
        }

        return response()->json($payload, $result['http_status']);
    }

    private function resolveCountryIdFromIp(string $ip): int
    {
        $ip = trim($ip);

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return $this->fallbackCountryId();
        }

        $cacheKey = 'geoip_country_code:'.sha1($ip);
        $countryCode = Cache::get($cacheKey);

        if (! is_string($countryCode) || $countryCode === '') {
            $countryCode = $this->fetchCountryCodeFromIpApi($ip);

            if ($countryCode !== null) {
                Cache::put($cacheKey, $countryCode, now()->addHours(24));
            }
        }

        if ($countryCode !== null) {
            $countryId = Country::whereRaw('UPPER(code) = ?', [$countryCode])->value('id');

            if ($countryId !== null) {
                return (int) $countryId;
            }
        }

        return $this->fallbackCountryId();
    }

    private function fetchCountryCodeFromIpApi(string $ip): ?string
    {
        try {
            $response = Http::timeout(3)->get(
                'http://ip-api.com/json/'.rawurlencode($ip).'?fields=status,countryCode'
            );

            if ($response->successful() && $response->json('status') === 'success') {
                $countryCode = strtoupper(trim((string) $response->json('countryCode', '')));

                if (preg_match('/^[A-Z]{2}$/', $countryCode) === 1) {
                    return $countryCode;
                }
            }
        } catch (\Throwable $e) {
            Log::warning('IP Geolocation failed: '.$e->getMessage());
        }

        return null;
    }

    private function fallbackCountryId(): int
    {
        return (int) (Country::query()->orderBy('id')->value('id') ?? 1);
    }

    public function login(LoginRequest $request)
    {
        try {
            $user = User::where('email', $request->email)->first();

            if (! $user || ! Hash::check($request->password, $user->password)) {
                return response()->json([
                    'status' => false,
                    'message' => 'بيانات تسجيل الدخول غير صحيحة.',
                ], 401);
            }

            if ($user->role !== 'student') {
                return response()->json([
                    'status' => false,
                    'message' => 'غير مصرح لك بتسجيل الدخول من هنا.',
                ], 403);
            }

            // Check if the email address is verified
            if (is_null($user->email_verified_at)) {
                return response()->json([
                    'status' => false,
                    'message' => 'يرجى تأكيد البريد الإلكتروني الخاص بك أولاً.',
                ], 403);
            }

            // Enforce single-device ("Last Login Wins") by revoking prior sessions & push tokens
            $token = $user->issueSingleDeviceToken('auth_token');
            $profile = $user->studentProfile;

            if ($profile) {
                $profile->profile_photo_url = $profile->profile_photo_path
                    ? asset('storage/'.$profile->profile_photo_path)
                    : null;
            }

            return response()->json([
                'status' => true,
                'message' => 'تم تسجيل الدخول بنجاح.',
                'data' => [
                    'user' => $user,
                    'profile' => $profile,
                    'token' => $token,
                    'is_dependent' => ! is_null($user->parent_id),
                    'parent_id' => $user->parent_id,
                ],
            ], 200);
        } catch (\Throwable $e) {

            Log::error('Login Error', [
                'email' => $request->email,
                'ip' => $request->ip(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ أثناء تسجيل الدخول. حاول مرة أخرى.',
            ], 500);
        }
    }

    public function updateProfile(UpdateProfileRequest $request)
    {
        $user = $request->user();
        $student = $user->student;

        if (! $student) {
            return response()->json([
                'status' => false,
                'message' => 'لم يتم العثور على الملف الشخصي.',
            ], 404);
        }

        DB::beginTransaction();

        $oldPhotoPath = null;
        $newPhotoPath = null;

        try {
            if ($request->filled('name')) {
                $user->update(['name' => $request->name]);
            }

            $studentData = $request->only([
                'phone',
                'address',
                'qualification',
                'professional_status',
                'country_id',
                'gender',
                'birth_date',
                'reading_level',
                'preferred_teacher_language',
                'reading_track',
                'memorized_amount',

                'plan_name',
                'reading_type',
                'teacher_response_speed',
            ]);

            if ($request->hasFile('profile_photo_path')) {
                // Store the old photo path to delete it only after a successful update
                $oldPhotoPath = $student->profile_photo_path;

                // Upload the new photo
                $newPhotoPath = $request->file('profile_photo_path')->store('students/photos', 'public');
                $studentData['profile_photo_path'] = $newPhotoPath;
            }

            $student->update($studentData);

            DB::commit();

            // Delete the old photo from storage after a successful database commit
            if ($oldPhotoPath && $newPhotoPath) {
                Storage::disk('public')->delete($oldPhotoPath);
            }

            return response()->json([
                'status' => true,
                'message' => 'تم تحديث الملف الشخصي بنجاح.',
                'data' => [
                    'user' => $user->fresh(),
                    'profile' => $student->fresh(),
                    'photo_url' => $student->profile_photo_path
                        ? asset('storage/'.$student->profile_photo_path)
                        : null,
                ],
            ], 200);
        } catch (\Throwable $e) {
            DB::rollBack();

            // Delete the newly uploaded photo if the database transaction fails
            if ($newPhotoPath) {
                Storage::disk('public')->delete($newPhotoPath);
            }

            Log::error('Update Profile Error', [
                'user_id' => $user->id,
                'ip' => $request->ip(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'status' => false,
                'message' => 'فشل في تحديث الملف الشخصي. حاول مرة أخرى.',
            ], 500);
        }
    }

    public function getProfile(Request $request)
    {
        try {
            $user = $request->user()->load(['student.country']);
            $userId = $user->id;

            if ($user->student) {
                $user->student->profile_photo_url = $user->student->profile_photo_path
                    ? asset('storage/'.$user->student->profile_photo_path)
                    : null;
            }

            $callsData = DB::table('call_sessions')
                ->where('student_id', $userId)
                ->where('status', 'ended')
                ->selectRaw('COUNT(id) as total_calls, SUM(duration_minutes) as total_minutes')
                ->first();

            $callsCount = (int) ($callsData->total_calls ?? 0);
            $totalMinutes = (int) ($callsData->total_minutes ?? 0);

            $learningHours = (int) floor($totalMinutes / 60);
            $remainingMinutes = $totalMinutes % 60;

            $slotsCount = DB::table('slot_bookings')
                ->where('user_id', $userId)
                ->where('status', '!=', 'cancelled')
                ->count();

            $sessionsCount = 0;
            try {
                $sessionsCount = (int) DB::table('session_students')
                    ->where('user_id', $userId)
                    ->distinct()
                    ->count('recitation_session_id');
            } catch (\Exception $e) {
                // Log the error instead of failing silently for easier debugging
                Log::warning('Get Student Profile - Sessions Count Error', [
                    'user_id' => $userId,
                    'error' => $e->getMessage(),
                ]);
                $sessionsCount = 0;
            }

            $availableMinutes = 0;
            if ($user->accountOwner()) {
                $ownerId = $user->accountOwner()->id;
                $userIds = array_unique([$user->id, $ownerId]);
                $now = Carbon::now();
                $availableMinutes = (int) \App\Models\UserPackage::whereIn('user_id', $userIds)
                    ->whereIn('status', ['active', 'Active'])
                    ->where('remaining_minutes', '>', 0)
                    ->where(function ($q) use ($now) {
                        $q->where('expires_at', '>', $now)
                            ->orWhereNull('expires_at');
                    })
                    ->sum('remaining_minutes');
            }

            $user->statistics = [
                'calls_count' => $callsCount,
                'slots_count' => $slotsCount,
                'sessions_count' => $sessionsCount,
                'available_minutes' => $availableMinutes,
                'learning_stats' => [
                    'total_minutes' => $totalMinutes,
                    'hours' => $learningHours,
                    'minutes' => $remainingMinutes,
                    'formatted' => "{$learningHours} ساعة و {$remainingMinutes} دقيقة",
                ],
            ];

            $user->is_dependent = ! is_null($user->parent_id);

            return response()->json([
                'status' => true,
                'data' => $user,
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Get Student Profile Error', [
                'user_id' => optional($request->user())->id,
                'ip' => $request->ip(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ أثناء جلب البيانات.',
            ], 500);
        }
    }

    public function logout(Request $request)
    {
        try {
            $user = $request->user();

            if (! $user || ! $user->currentAccessToken()) {
                return response()->json([
                    'status' => false,
                    'message' => 'المستخدم غير مسجل الدخول.',
                ], 401);
            }

            $user->revokeActiveSessionsAndPushTokens();

            return response()->json([
                'status' => true,
                'message' => 'تم تسجيل الخروج بنجاح.',
            ], 200);
        } catch (\Throwable $e) {

            Log::error('Logout Error', [
                'user_id' => optional($request->user())->id,
                'ip' => $request->ip(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ أثناء تسجيل الخروج. حاول مرة أخرى.',
            ], 500);
        }
    }

    public function changePassword(ChangePasswordRequest $request)
    {
        try {
            $user = $request->user();

            if (! Hash::check($request->current_password, $user->password)) {
                // Log failed attempt to detect suspicious activity
                Log::warning('Failed Password Change Attempt', [
                    'user_id' => $user->id,
                    'ip' => $request->ip(),
                ]);

                return response()->json([
                    'status' => false,
                    'message' => 'كلمة المرور الحالية غير صحيحة.',
                ], 401);
            }

            // Ensure the new password is different from the current one
            if (Hash::check($request->new_password, $user->password)) {
                return response()->json([
                    'status' => false,
                    'message' => 'كلمة المرور الجديدة يجب أن تكون مختلفة عن كلمة المرور الحالية.',
                ], 400);
            }

            $user->update([
                'password' => Hash::make($request->new_password),
            ]);

            // Best Practice: Revoke all other active sessions after password change
            if ($user->currentAccessToken()) {
                $user->tokens()->where('id', '!=', $user->currentAccessToken()->id)->delete();
            }

            return response()->json([
                'status' => true,
                'message' => 'تم تغيير كلمة المرور بنجاح.',
            ], 200);
        } catch (\Throwable $e) {

            Log::error('Change Password Error', [
                'user_id' => optional($request->user())->id,
                'ip' => $request->ip(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ أثناء تغيير كلمة المرور. حاول مرة أخرى.',
            ], 500);
        }
    }

    public function forgotPasswordSendOtp(ForgotPasswordSendOtpRequest $request)
    {
        try {
            $email = OtpCode::normalizeEmail($request->email);
            $user = User::where('email', $email)->first();

            if ($user && $user->role !== 'student') {
                return response()->json([
                    'status' => false,
                    'message' => 'غير مصرح لك باستعادة كلمة المرور من هنا.',
                ], 403);
            }

            $result = $this->otpService->issueOtp(
                $email,
                OtpCode::PURPOSE_PASSWORD_RESET,
                (string) $request->ip(),
                fn (string $otp) => new ResetOtpMail($otp)
            );

            return $this->mapOtpIssueResponse($result);
        } catch (\Throwable $e) {
            Log::error('Forgot Password OTP Error', [
                'email' => OtpCode::normalizeEmail((string) $request->email),
                'ip' => $request->ip(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'status' => false,
                'message' => 'فشل في إرسال رمز التحقق. حاول مرة أخرى.',
            ], 500);
        }
    }

    public function resetPassword(ResetPasswordRequest $request)
    {
        try {
            $email = OtpCode::normalizeEmail($request->email);

            return DB::transaction(function () use ($request, $email) {
                $now = Carbon::now();
                $otpRecord = OtpCode::where('email', $email)
                    ->where('purpose', OtpCode::PURPOSE_PASSWORD_RESET)
                    ->lockForUpdate()
                    ->first();

                $hasValidVerification = $otpRecord
                    && $otpRecord->is_verified
                    && $otpRecord->registration_completed_at === null
                    && ($otpRecord->registration_expires_at === null || $otpRecord->registration_expires_at->greaterThan($now));

                if (! $hasValidVerification) {
                    return response()->json([
                        'status' => false,
                        'message' => 'لم يتم التحقق من البريد الإلكتروني. يرجى تأكيد رمز التحقق أولاً.',
                    ], 403);
                }

                $user = User::where('email', $email)->lockForUpdate()->first();

                if (! $user || $user->role !== 'student') {
                    return response()->json([
                        'status' => false,
                        'message' => 'غير مصرح لك بتغيير كلمة المرور لهذا الحساب من هنا.',
                    ], 403);
                }

                if (Hash::check($request->password, $user->password)) {
                    return response()->json([
                        'status' => false,
                        'message' => 'كلمة المرور الجديدة يجب أن تكون مختلفة عن الكلمة السابقة.',
                    ], 400);
                }

                $user->update([
                    'password' => Hash::make($request->password),
                ]);

                // Revoke all active sessions & push tokens for security
                $user->revokeActiveSessionsAndPushTokens();

                // Consume the reset OTP session so it cannot be reused
                $otpRecord->update([
                    'otp' => null,
                    'otp_hash' => null,
                    'registration_token_hash' => null,
                    'registration_completed_at' => $now,
                ]);

                return response()->json([
                    'status' => true,
                    'message' => 'تم إعادة تعيين كلمة المرور بنجاح. يمكنك تسجيل الدخول الآن.',
                ], 200);
            });
        } catch (\Throwable $e) {
            Log::error('Reset Password Error', [
                'email' => OtpCode::normalizeEmail((string) $request->email),
                'ip' => $request->ip(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ أثناء إعادة تعيين كلمة المرور. حاول مرة أخرى.',
            ], 500);
        }
    }
}
