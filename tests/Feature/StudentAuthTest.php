<?php

namespace Tests\Feature;

use App\Mail\OtpMail;
use App\Mail\ResetOtpMail;
use App\Models\Country;
use App\Models\OtpCode;
use App\Models\Setting;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudentAuthTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropAllTables();

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->enum('role', ['admin', 'teacher', 'student'])->default('student');
            $table->string('password');
            $table->boolean('privacy_agree')->default(true);
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->morphs('tokenable');
            $table->text('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('otp_codes', function (Blueprint $table) {
            $table->id();
            $table->string('email')->index();
            $table->string('purpose', 32)->default('registration');
            $table->string('otp')->nullable();
            $table->string('otp_hash')->nullable();
            $table->timestamp('last_sent_at')->nullable();
            $table->timestamp('expires_at');
            $table->boolean('is_verified')->default(false);
            $table->unsignedSmallInteger('verification_attempts')->default(0);
            $table->timestamp('verified_at')->nullable();
            $table->string('registration_token_hash', 64)->nullable()->index();
            $table->timestamp('registration_expires_at')->nullable();
            $table->timestamp('registration_completed_at')->nullable();
            $table->timestamps();
            $table->unique(['email', 'purpose'], 'otp_codes_email_purpose_unique');
        });

        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 2);
            $table->string('currency_code')->default('EGP');
            $table->string('currency_name')->default('Egyptian Pound');
            $table->string('currency_symbol')->nullable()->default('ج.م');
            $table->decimal('rate_to_usd', 15, 6)->default(1);
            $table->string('region')->nullable()->default('egypt');
            $table->boolean('status')->default(true);
            $table->timestamps();
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('country_id')->nullable();
            $table->string('phone')->nullable();
            $table->string('address')->nullable();
            $table->string('qualification')->nullable();
            $table->string('professional_status')->nullable();
            $table->enum('gender', ['male', 'female']);
            $table->string('profile_photo_path')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('reading_level')->nullable();
            $table->string('preferred_teacher_language')->nullable();
            $table->string('reading_track')->nullable();
            $table->string('memorized_amount')->nullable();
            $table->string('plan_name')->nullable();
            $table->string('reading_type')->nullable();
            $table->string('teacher_response_speed')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('teacher_application_status')->default('open');
            $table->boolean('free_minutes_enabled')->default(true);
            $table->decimal('free_minutes_amount', 8, 2)->default(10);
            $table->integer('free_minutes_validity_days')->default(30);
            $table->timestamps();
        });

        Schema::create('user_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('package_id')->nullable();
            $table->decimal('remaining_minutes', 8, 2)->default(0);
            $table->timestamp('expires_at')->nullable();
            $table->string('status')->default('active');
            $table->boolean('is_gift')->default(false);
            $table->timestamps();
        });

        Schema::create('call_sessions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('student_id')->nullable();
            $table->unsignedBigInteger('teacher_id')->nullable();
            $table->string('status')->default('ended');
            $table->unsignedInteger('duration_minutes')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamps();
        });

        Schema::create('slot_bookings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('teacher_slot_id')->default(1);
            $table->unsignedInteger('deducted_minutes')->default(0);
            $table->string('status')->default('scheduled');
            $table->timestamps();
        });

        // Matches default Laravel sessions migration (has user_id, NOT student_id)
        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });

        Schema::create('session_students', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('recitation_session_id');
            $table->unsignedBigInteger('user_id');
            $table->timestamp('joined_at')->nullable();
            $table->timestamp('left_at')->nullable();
            $table->timestamps();
        });

        Schema::create('favorites', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('teacher_id');
            $table->timestamps();
        });

        Schema::create('ratings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('teacher_id')->nullable();
            $table->unsignedTinyInteger('rating')->default(5);
            $table->timestamps();
        });

        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('teacher_application_id')->nullable();
            $table->string('phone')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('teacher_applications', function (Blueprint $table) {
            $table->id();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->timestamps();
        });
    }

    private function seedEgyptCountry(): Country
    {
        return Country::create([
            'name' => 'Egypt',
            'code' => 'EG',
            'currency_code' => 'EGP',
            'currency_name' => 'Egyptian Pound',
            'currency_symbol' => 'ج.م',
            'rate_to_usd' => 50,
            'region' => 'egypt',
            'status' => true,
        ]);
    }

    public function test_full_student_registration_flow_grants_token_and_free_minutes(): void
    {
        Mail::fake();
        Storage::fake('public');

        $country = $this->seedEgyptCountry();
        Setting::create([
            'teacher_application_status' => 'open',
            'free_minutes_enabled' => true,
            'free_minutes_amount' => 10,
            'free_minutes_validity_days' => 30,
        ]);

        $email = 'new.student@example.com';

        // 1. Send OTP
        $this->postJson('/api/student/register/send-otp', ['email' => $email])
            ->assertOk()
            ->assertJsonPath('status', true);

        $sentOtp = null;
        Mail::assertSent(OtpMail::class, function (OtpMail $mail) use ($email, &$sentOtp) {
            $sentOtp = (string) $mail->otp;
            $html = $mail->render();

            return $mail->hasTo($email) && str_contains($html, $sentOtp);
        });

        $otpRecord = OtpCode::where('email', $email)->where('purpose', OtpCode::PURPOSE_REGISTRATION)->firstOrFail();
        $this->assertFalse($otpRecord->is_verified);
        $this->assertNull($otpRecord->otp);
        $this->assertNotNull($otpRecord->otp_hash);
        $this->assertTrue(Hash::check($sentOtp, $otpRecord->otp_hash));
        $this->assertMatchesRegularExpression('/^\d{4}$/', $sentOtp);

        // Immediate resend blocked for 1 minute with remaining_seconds
        $this->postJson('/api/student/register/send-otp', ['email' => $email])
            ->assertStatus(429)
            ->assertJsonPath('status', false)
            ->assertJsonStructure(['remaining_seconds']);

        // 2. Wrong OTP fails
        $this->postJson('/api/student/register/check-otp', [
            'email' => $email,
            'otp' => $sentOtp === '0000' ? '9999' : '0000',
        ])->assertStatus(400)->assertJsonPath('status', false);

        // 3. Complete before verifying OTP fails with 422 (missing token) or 403 (bad token) without leaking transaction
        $basePayload = [
            'name' => 'Ahmed Student',
            'email' => $email,
            'password' => 'Secret1234',
            'password_confirmation' => 'Secret1234',
            'privacy_agree' => true,
            'phone' => '01012345678',
            'country_id' => $country->id,
            'address' => '10th of Ramadan City',
            'qualification' => 'Bachelor',
            'professional_status' => 'Student',
            'gender' => 'male',
            'birth_date' => '2000-01-15',
            'profile_photo_path' => UploadedFile::fake()->image('avatar.jpg'),
        ];

        $txLevelBefore = DB::transactionLevel();
        $this->post('/api/student/register/complete', array_merge($basePayload, [
            'registration_token' => str_repeat('a', 64),
        ]), ['Accept' => 'application/json'])
            ->assertStatus(403)
            ->assertJsonPath('status', false);
        $this->assertSame($txLevelBefore, DB::transactionLevel());

        // 4. Correct OTP succeeds, returns registration_token, & invalidates OTP reuse
        $checkRes = $this->postJson('/api/student/register/check-otp', [
            'email' => $email,
            'otp' => $sentOtp,
        ])->assertOk()->assertJsonPath('status', true);

        $registrationToken = $checkRes->json('data.registration_token');
        $this->assertNotEmpty($registrationToken);
        $this->assertSame(64, strlen($registrationToken));

        $this->assertDatabaseHas('otp_codes', [
            'email' => $email,
            'otp' => null,
            'otp_hash' => null,
            'is_verified' => true,
            'registration_token_hash' => hash('sha256', $registrationToken),
        ]);

        $this->postJson('/api/student/register/check-otp', [
            'email' => $email,
            'otp' => $sentOtp,
        ])->assertStatus(400);

        $validRegistrationPayload = array_merge($basePayload, [
            'registration_token' => $registrationToken,
        ]);

        // 5. Missing privacy_agree fails validation
        $withoutPrivacy = $validRegistrationPayload;
        unset($withoutPrivacy['privacy_agree']);
        $this->post('/api/student/register/complete', $withoutPrivacy, ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonPath('status', false);

        // 6. Complete registration succeeds (201) and invalidates registration token
        $completeResponse = $this->post('/api/student/register/complete', $validRegistrationPayload, ['Accept' => 'application/json']);
        $completeResponse->assertStatus(201)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.user.email', $email)
            ->assertJsonPath('data.user.role', 'student')
            ->assertJsonMissingPath('data.user.password');

        $token = $completeResponse->json('data.token');
        $this->assertNotEmpty($token);

        $user = User::where('email', $email)->firstOrFail();
        $this->assertNotNull($user->email_verified_at);

        $consumedOtp = OtpCode::where('email', $email)->where('purpose', OtpCode::PURPOSE_REGISTRATION)->firstOrFail();
        $this->assertNull($consumedOtp->registration_token_hash);
        $this->assertNotNull($consumedOtp->registration_completed_at);

        $student = Student::where('user_id', $user->id)->firstOrFail();
        Storage::disk('public')->assertExists($student->profile_photo_path);

        $this->assertDatabaseHas('user_packages', [
            'user_id' => $user->id,
            'package_id' => null,
            'remaining_minutes' => 10,
            'status' => 'active',
            'is_gift' => true,
        ]);

        // Row in Laravel `sessions` table does not affect recitation `sessions_count`
        DB::table('sessions')->insert([
            'id' => 'sess_1',
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => 'test',
            'last_activity' => time(),
        ]);

        // 7. Issued token accesses student profile immediately
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/student/profile')
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.email', $email)
            ->assertJsonPath('data.statistics.available_minutes', 10)
            ->assertJsonPath('data.statistics.sessions_count', 0)
            ->assertJsonPath('data.is_dependent', false);
    }

    public function test_complete_registration_resolves_country_by_ip_when_omitted(): void
    {
        Mail::fake();
        $country = $this->seedEgyptCountry();
        $email = 'geo.student@example.com';

        $plainToken = bin2hex(random_bytes(32));
        OtpCode::create([
            'email' => $email,
            'purpose' => OtpCode::PURPOSE_REGISTRATION,
            'otp' => null,
            'otp_hash' => null,
            'expires_at' => now()->addMinutes(10),
            'is_verified' => true,
            'verified_at' => now(),
            'registration_token_hash' => hash('sha256', $plainToken),
            'registration_expires_at' => now()->addMinutes(45),
        ]);

        Http::fake([
            'ip-api.com/*' => Http::response(['status' => 'success', 'countryCode' => 'EG'], 200),
        ]);

        $response = $this->withServerVariables(['REMOTE_ADDR' => '41.44.10.10'])
            ->postJson('/api/student/register/complete', [
                'name' => 'Geo Student',
                'email' => $email,
                'registration_token' => $plainToken,
                'password' => 'Secret1234',
                'password_confirmation' => 'Secret1234',
                'privacy_agree' => true,
                'phone' => '01099998888',
                'address' => 'Cairo Governorate',
                'gender' => 'female',
                'birth_date' => '2001-05-20',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.profile.country_id', $country->id);
    }

    private function createVerifiedStudent(string $name, string $email, string $password = 'Secret1234', array $studentAttrs = []): User
    {
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => 'student',
        ]);
        $user->markEmailAsVerified();

        if (! empty($studentAttrs)) {
            Student::create(array_merge([
                'user_id' => $user->id,
                'gender' => 'male',
            ], $studentAttrs));
        }

        return $user;
    }

    public function test_otp_rate_limiting_and_expired_otp_behavior(): void
    {
        Mail::fake();

        $this->createVerifiedStudent('Existing User', 'existing@example.com');

        // Existing user rejected at send-otp with login guidance
        $this->postJson('/api/student/register/send-otp', ['email' => 'existing@example.com'])
            ->assertStatus(422)
            ->assertJsonPath('status', false)
            ->assertJsonPath('already_registered', true)
            ->assertJsonPath('action', 'login');

        // Send OTP 5 times (aging DB last_sent_at so 60s cooldown doesn't trigger before hourly RateLimiter does)
        $targetEmail = 'ratelimit@example.com';
        RateLimiter::clear('otp_hourly_email:registration:'.sha1($targetEmail));
        RateLimiter::clear('otp_hourly_ip_email:registration:'.sha1('127.0.0.1|'.$targetEmail));
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/student/register/send-otp', ['email' => $targetEmail])
                ->assertOk();
            DB::table('otp_codes')->where('email', $targetEmail)->update([
                'last_sent_at' => now()->subMinutes(5),
            ]);
        }

        // 6th send-otp blocked by hourly RateLimiter (5 attempts)
        $this->postJson('/api/student/register/send-otp', ['email' => $targetEmail])
            ->assertStatus(429)
            ->assertJsonPath('status', false)
            ->assertJsonStructure(['remaining_seconds']);

        // Expired OTP check fails (400), and 5 wrong attempts trigger 429 on 6th
        DB::table('otp_codes')->where('email', $targetEmail)->update([
            'otp_hash' => Hash::make('1234'),
            'expires_at' => now()->subMinute(),
            'verification_attempts' => 0,
        ]);

        RateLimiter::clear('otp_check_attempts:registration:'.sha1('127.0.0.1|'.$targetEmail));
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/student/register/check-otp', [
                'email' => $targetEmail,
                'otp' => '1234',
            ])->assertStatus(400);
        }

        $this->postJson('/api/student/register/check-otp', [
            'email' => $targetEmail,
            'otp' => '1234',
        ])->assertStatus(429);
    }

    public function test_login_and_role_and_verification_checks(): void
    {
        $country = $this->seedEgyptCountry();

        $verifiedStudent = $this->createVerifiedStudent('Verified Student', 'verified@example.com', 'Secret1234', [
            'country_id' => $country->id,
            'gender' => 'male',
        ]);

        User::create([
            'name' => 'Unverified Student',
            'email' => 'unverified@example.com',
            'password' => Hash::make('Secret1234'),
            'role' => 'student',
        ]);

        $teacher = User::create([
            'name' => 'Teacher Account',
            'email' => 'teacher@example.com',
            'password' => Hash::make('Secret1234'),
            'role' => 'teacher',
        ]);
        $teacher->markEmailAsVerified();

        // Validation error (<8 chars password)
        $this->postJson('/api/student/login', [
            'email' => 'verified@example.com',
            'password' => '123',
        ])->assertStatus(422);

        // Wrong password
        $this->postJson('/api/student/login', [
            'email' => 'verified@example.com',
            'password' => 'WrongPass123',
        ])->assertStatus(401)->assertJsonPath('status', false);

        // Teacher role blocked from student login
        $this->postJson('/api/student/login', [
            'email' => 'teacher@example.com',
            'password' => 'Secret1234',
        ])->assertStatus(403)->assertJsonPath('status', false);

        // Unverified student blocked
        $this->postJson('/api/student/login', [
            'email' => 'unverified@example.com',
            'password' => 'Secret1234',
        ])->assertStatus(403)->assertJsonPath('status', false);

        // Verified student succeeds
        $loginRes = $this->postJson('/api/student/login', [
            'email' => 'verified@example.com',
            'password' => 'Secret1234',
        ])->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.user.email', 'verified@example.com')
            ->assertJsonPath('data.is_dependent', false)
            ->assertJsonPath('data.parent_id', null)
            ->assertJsonMissingPath('data.user.password');

        $this->assertNotEmpty($loginRes->json('data.token'));

        // Dependent student login returns is_dependent=true & parent_id
        $dependent = $this->createVerifiedStudent('Dependent Student', 'dependent@example.com', 'Secret1234', [
            'country_id' => $country->id,
            'gender' => 'female',
        ]);
        $dependent->update(['parent_id' => $verifiedStudent->id]);

        $this->postJson('/api/student/login', [
            'email' => 'dependent@example.com',
            'password' => 'Secret1234',
        ])->assertOk()
            ->assertJsonPath('data.is_dependent', true)
            ->assertJsonPath('data.parent_id', $verifiedStudent->id);

        // Protected student endpoint rejects unauthenticated and teacher role
        $this->getJson('/api/student/profile')->assertStatus(401);

        $teacherToken = $teacher->createToken('teacher_token')->plainTextToken;
        $this->withHeader('Authorization', 'Bearer '.$teacherToken)
            ->getJson('/api/student/profile')
            ->assertStatus(403);
    }

    public function test_update_profile_and_photo_replacement_and_missing_profile(): void
    {
        Storage::fake('public');
        $country = $this->seedEgyptCountry();

        $user = $this->createVerifiedStudent('Old Name', 'profile@example.com');

        $token = $user->createToken('test')->plainTextToken;

        // Missing student profile returns 404
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/student/profile/update', ['name' => 'New Name'])
            ->assertStatus(404)
            ->assertJsonPath('status', false);

        $oldPhoto = UploadedFile::fake()->image('old.jpg')->store('students/photos', 'public');
        Student::create([
            'user_id' => $user->id,
            'country_id' => $country->id,
            'phone' => '01000000000',
            'address' => 'Old Address',
            'gender' => 'male',
            'profile_photo_path' => $oldPhoto,
        ]);

        Storage::disk('public')->assertExists($oldPhoto);

        app('auth')->forgetGuards();
        $res = $this->withHeader('Authorization', 'Bearer '.$token)
            ->post('/api/student/profile/update', [
                'name' => 'Updated Student',
                'phone' => '01111111111',
                'address' => 'New Updated Address',
                'reading_level' => 'Intermediate',
                'memorized_amount' => '5 Juz',
                'profile_photo_path' => UploadedFile::fake()->image('new.png'),
            ], ['Accept' => 'application/json']);

        $res->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.user.name', 'Updated Student')
            ->assertJsonPath('data.profile.phone', '01111111111')
            ->assertJsonPath('data.profile.reading_level', 'Intermediate');

        $newPhoto = $res->json('data.profile.profile_photo_path');
        $this->assertNotSame($oldPhoto, $newPhoto);
        Storage::disk('public')->assertMissing($oldPhoto);
        Storage::disk('public')->assertExists($newPhoto);
    }

    public function test_change_password_and_forgot_password_flows_and_token_revocation(): void
    {
        Mail::fake();
        $country = $this->seedEgyptCountry();

        $user = $this->createVerifiedStudent('Password Student', 'pass@example.com', 'OldPass1234', [
            'country_id' => $country->id,
            'gender' => 'male',
        ]);

        $tokenCurrent = $user->createToken('current')->plainTextToken;
        $tokenOther = $user->createToken('other')->plainTextToken;

        // Wrong current password -> 401
        $this->withHeader('Authorization', 'Bearer '.$tokenCurrent)
            ->postJson('/api/student/change-password', [
                'current_password' => 'WrongPass123',
                'new_password' => 'NewPass1234',
                'new_password_confirmation' => 'NewPass1234',
            ])->assertStatus(401);

        // Reuse current password -> 400
        $this->withHeader('Authorization', 'Bearer '.$tokenCurrent)
            ->postJson('/api/student/change-password', [
                'current_password' => 'OldPass1234',
                'new_password' => 'OldPass1234',
                'new_password_confirmation' => 'OldPass1234',
            ])->assertStatus(400);

        // Valid change-password -> revokes other token, keeps current token
        $this->withHeader('Authorization', 'Bearer '.$tokenCurrent)
            ->postJson('/api/student/change-password', [
                'current_password' => 'OldPass1234',
                'new_password' => 'NewPass1234',
                'new_password_confirmation' => 'NewPass1234',
            ])->assertOk()->assertJsonPath('status', true);

        $this->assertSame(1, $user->tokens()->count());

        app('auth')->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$tokenOther)
            ->getJson('/api/student/profile')
            ->assertStatus(401);

        app('auth')->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$tokenCurrent)
            ->getJson('/api/student/profile')
            ->assertOk();

        // Forgot password - non-existent email -> 422
        $this->postJson('/api/student/forgot-password/send-otp', ['email' => 'missing@example.com'])
            ->assertStatus(422);

        // Teacher email blocked -> 403
        User::create([
            'name' => 'Teacher Two',
            'email' => 'teacher2@example.com',
            'password' => Hash::make('Secret1234'),
            'role' => 'teacher',
            'email_verified_at' => now(),
        ]);
        $this->postJson('/api/student/forgot-password/send-otp', ['email' => 'teacher2@example.com'])
            ->assertStatus(403);

        // Send forgot password OTP
        $this->postJson('/api/student/forgot-password/send-otp', ['email' => 'pass@example.com'])
            ->assertOk()
            ->assertJsonPath('status', true);

        $resetOtpCode = null;
        Mail::assertSent(ResetOtpMail::class, function (ResetOtpMail $mail) use (&$resetOtpCode) {
            $resetOtpCode = (string) $mail->otp;
            $html = $mail->render();

            return $mail->hasTo('pass@example.com') && str_contains($html, $resetOtpCode);
        });

        // Reset before check-otp -> 403
        $this->postJson('/api/student/forgot-password/reset', [
            'email' => 'pass@example.com',
            'password' => 'FinalPass1234',
            'password_confirmation' => 'FinalPass1234',
        ])->assertStatus(403);

        // Check OTP
        $this->postJson('/api/student/forgot-password/check-otp', [
            'email' => 'pass@example.com',
            'otp' => $resetOtpCode,
        ])->assertOk();

        // Same password blocked -> 400
        $this->postJson('/api/student/forgot-password/reset', [
            'email' => 'pass@example.com',
            'password' => 'NewPass1234',
            'password_confirmation' => 'NewPass1234',
        ])->assertStatus(400);

        // Valid reset succeeds and revokes ALL tokens
        $this->postJson('/api/student/forgot-password/reset', [
            'email' => 'pass@example.com',
            'password' => 'FinalPass1234',
            'password_confirmation' => 'FinalPass1234',
        ])->assertOk()->assertJsonPath('status', true);

        $this->assertSame(0, $user->tokens()->count());
        $consumedReset = OtpCode::where('email', 'pass@example.com')->where('purpose', OtpCode::PURPOSE_PASSWORD_RESET)->firstOrFail();
        $this->assertNotNull($consumedReset->registration_completed_at);

        app('auth')->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$tokenCurrent)
            ->getJson('/api/student/profile')
            ->assertStatus(401);

        $this->postJson('/api/student/login', [
            'email' => 'pass@example.com',
            'password' => 'FinalPass1234',
        ])->assertOk();
    }

    public function test_single_device_login_and_logout_revoke_tokens_and_block_reuse(): void
    {
        $country = $this->seedEgyptCountry();

        $email = 'logout.student@example.com';
        $user = $this->createVerifiedStudent('Logout Student', $email, 'Secret1234', [
            'country_id' => $country->id,
            'phone' => '01234567890',
            'gender' => 'male',
        ]);

        $tokenOne = $this->postJson('/api/student/login', [
            'email' => $email,
            'password' => 'Secret1234',
        ])->assertOk()->json('data.token');

        // Second login enforces single-device ("Last Login Wins") and revokes tokenOne
        $tokenTwo = $this->postJson('/api/student/login', [
            'email' => $email,
            'password' => 'Secret1234',
        ])->assertOk()->json('data.token');

        app('auth')->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$tokenOne)
            ->getJson('/api/student/profile')
            ->assertStatus(401);

        // Active second device token succeeds
        app('auth')->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$tokenTwo)
            ->getJson('/api/student/profile')
            ->assertOk();

        $this->assertSame(1, $user->tokens()->count());

        // Logging out revokes active token and blocks reuse
        app('auth')->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$tokenTwo)
            ->postJson('/api/student/logout')
            ->assertOk()
            ->assertJsonPath('status', true);

        app('auth')->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$tokenTwo)
            ->getJson('/api/student/profile')
            ->assertStatus(401);

        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_student_account_deletion_soft_deletes_user_and_revokes_tokens(): void
    {
        $country = $this->seedEgyptCountry();

        $email = 'delete.me@example.com';
        $user = $this->createVerifiedStudent('Delete Me', $email, 'Secret1234', [
            'country_id' => $country->id,
            'phone' => '01234567890',
            'gender' => 'male',
        ]);

        $activeToken = $this->postJson('/api/student/login', [
            'email' => $email,
            'password' => 'Secret1234',
        ])->assertOk()->json('data.token');

        $this->withHeader('Authorization', 'Bearer '.$activeToken)
            ->deleteJson('/api/account')
            ->assertOk()
            ->assertExactJson([
                'status' => true,
                'message' => 'Account deleted successfully.',
            ]);

        $this->assertNull(User::find($user->id));
        $trashedUser = User::withTrashed()->findOrFail($user->id);
        $this->assertNotNull($trashedUser->deleted_at);
        $this->assertStringStartsWith('deleted_'.$user->id.'_', $trashedUser->email);
        $this->assertSame(0, $trashedUser->tokens()->count());
    }

    public function test_observed_bug_update_profile_invalid_gender_causes_500_instead_of_422(): void
    {
        $country = $this->seedEgyptCountry();
        $user = $this->createVerifiedStudent('Gender Check', 'gender.check@example.com', 'Secret1234', [
            'country_id' => $country->id,
            'gender' => 'male',
        ]);

        $token = $user->createToken('test')->plainTextToken;

        // UpdateProfileRequest has no validation rules for `gender` or `country_id`,
        // even though StudentAuthController::updateProfile() passes both in `$request->only(...)`.
        // Invalid `gender` bypasses 422 validation and triggers a DB constraint failure (500).
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/student/profile/update', [
                'gender' => 'invalid_gender_value',
            ])
            ->assertStatus(500)
            ->assertJsonPath('status', false);
    }

    public function test_reset_password_rejects_soft_deleted_user_with_validation_422(): void
    {
        $user = User::create([
            'name' => 'Soft Deleted',
            'email' => 'softdeleted@example.com',
            'password' => Hash::make('Secret1234'),
            'role' => 'student',
        ]);
        $user->markEmailAsVerified();
        $user->delete(); // soft delete directly without renaming email

        OtpCode::create([
            'email' => 'softdeleted@example.com',
            'purpose' => OtpCode::PURPOSE_PASSWORD_RESET,
            'otp' => null,
            'expires_at' => now()->addMinutes(10),
            'is_verified' => true,
        ]);

        // ResetPasswordRequest now excludes soft-deleted users (`whereNull('deleted_at')`) -> 422 instead of 500
        $this->postJson('/api/student/forgot-password/reset', [
            'email' => 'softdeleted@example.com',
            'password' => 'AnotherPass1234',
            'password_confirmation' => 'AnotherPass1234',
        ])->assertStatus(422)
            ->assertJsonPath('status', false);
    }
}
