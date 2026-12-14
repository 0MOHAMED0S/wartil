<?php

namespace Tests\Feature;

use App\Mail\OtpMail;
use App\Models\Country;
use App\Models\OtpCode;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class StudentOtpSecurityAndResumeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow();
        RateLimiter::clear('test');
        Cache::flush();

        Schema::dropAllTables();

        Schema::create('cache', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->mediumText('value');
            $table->integer('expiration')->index();
        });

        Schema::create('cache_locks', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->string('owner');
            $table->integer('expiration')->index();
        });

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
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function seedDefaults(): Country
    {
        Setting::create([
            'teacher_application_status' => 'open',
            'free_minutes_enabled' => true,
            'free_minutes_amount' => 10,
            'free_minutes_validity_days' => 30,
        ]);

        return Country::create([
            'name' => 'Egypt',
            'code' => 'EG',
            'status' => true,
        ]);
    }

    private function captureLastSentOtp(): string
    {
        $sentOtp = null;
        Mail::assertSent(OtpMail::class, function (OtpMail $mail) use (&$sentOtp) {
            $sentOtp = (string) $mail->otp;

            return true;
        });

        $this->assertNotNull($sentOtp);

        return $sentOtp;
    }

    private function registrationPayload(Country $country, string $email, ?string $token): array
    {
        $payload = [
            'name' => 'Test Student',
            'email' => $email,
            'password' => 'Secret1234',
            'password_confirmation' => 'Secret1234',
            'privacy_agree' => true,
            'phone' => '01012345678',
            'country_id' => $country->id,
            'address' => 'Cairo Governorate',
            'gender' => 'male',
            'birth_date' => '2000-01-01',
        ];

        if ($token !== null) {
            $payload['registration_token'] = $token;
        }

        return $payload;
    }

    public function test_problem1_cooldown_remaining_seconds_and_app_restart_or_case_bypass_prevention(): void
    {
        Mail::fake();
        Carbon::setTestNow(Carbon::create(2026, 12, 14, 10, 0, 0));

        $email = 'student.cooldown@example.com';

        // 1. First OTP request succeeds at 10:00:00
        $this->postJson('/api/student/register/send-otp', ['email' => '  Student.Cooldown@Example.COM  '])
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.otp_sent', true)
            ->assertJsonPath('data.cooldown_seconds', 60)
            ->assertJsonPath('data.expiry_minutes', 10);

        Mail::assertSentCount(1);
        $otpRecord = OtpCode::where('email', $email)->firstOrFail();
        $this->assertNull($otpRecord->otp);
        $this->assertNotNull($otpRecord->otp_hash);
        $this->assertTrue($otpRecord->last_sent_at->equalTo(Carbon::create(2026, 12, 14, 10, 0, 0)));
        $this->assertTrue($otpRecord->expires_at->equalTo(Carbon::create(2026, 12, 14, 10, 10, 0)));

        // Even if updated_at is mutated later, cooldown relies strictly on last_sent_at
        DB::table('otp_codes')->where('id', $otpRecord->id)->update([
            'updated_at' => Carbon::create(2026, 12, 14, 9, 0, 0),
        ]);

        // 2 & 3 & 11. Request at 10:00:30 (including simulated app restart / different email casing & whitespace)
        Carbon::setTestNow(Carbon::create(2026, 12, 14, 10, 0, 30));
        $this->postJson('/api/student/register/send-otp', ['email' => 'STUDENT.COOLDOWN@example.com'])
            ->assertStatus(429)
            ->assertJsonPath('status', false)
            ->assertJsonPath('remaining_seconds', 30)
            ->assertJsonPath('data.remaining_seconds', 30);

        // Request at 10:00:59 still blocked with 1 second remaining
        Carbon::setTestNow(Carbon::create(2026, 12, 14, 10, 0, 59));
        $this->postJson('/api/student/register/send-otp', ['email' => $email])
            ->assertStatus(429)
            ->assertJsonPath('remaining_seconds', 1);

        Mail::assertSentCount(1);

        // 4. Request at exactly 10:01:00 succeeds
        Carbon::setTestNow(Carbon::create(2026, 12, 14, 10, 1, 0));
        $this->postJson('/api/student/register/send-otp', ['email' => $email])
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.otp_sent', true);

        Mail::assertSentCount(2);
    }

    public function test_problem1_expiration_10_minutes_old_otp_invalidation_and_independent_resend_window(): void
    {
        Mail::fake();
        Carbon::setTestNow(Carbon::create(2026, 12, 14, 10, 0, 0));

        $email = 'timing@example.com';

        // 10:00:00 - Issue OTP #1 (valid until 10:10:00)
        $this->postJson('/api/student/register/send-otp', ['email' => $email])->assertOk();
        $otp1 = $this->captureLastSentOtp();

        // 10:01:00 - Resend OTP #2 (valid until 10:11:00)
        Carbon::setTestNow(Carbon::create(2026, 12, 14, 10, 1, 0));
        $otps = [];
        $this->postJson('/api/student/register/send-otp', ['email' => $email])->assertOk();
        Mail::assertSent(OtpMail::class, function (OtpMail $mail) use (&$otps) {
            $otps[] = (string) $mail->otp;

            return true;
        });
        $otp2 = end($otps);

        // 6. Old OTP #1 is invalid immediately at 10:01:05 (even if different from OTP #2)
        Carbon::setTestNow(Carbon::create(2026, 12, 14, 10, 1, 5));
        if ($otp1 !== $otp2) {
            $this->postJson('/api/student/register/check-otp', [
                'email' => $email,
                'otp' => $otp1,
            ])->assertStatus(400);
        }

        // 7. OTP #2 remains valid at 10:10:30 (after OTP #1's 10:10:00 expiry)
        Carbon::setTestNow(Carbon::create(2026, 12, 14, 10, 10, 30));
        $this->postJson('/api/student/register/check-otp', [
            'email' => $email,
            'otp' => $otp2,
        ])->assertOk()->assertJsonPath('status', true);

        // Now verify exact 10-minute boundary on a second fresh email
        $boundaryEmail = 'boundary@example.com';
        Carbon::setTestNow(Carbon::create(2026, 12, 14, 10, 0, 0));
        $this->postJson('/api/student/register/send-otp', ['email' => $boundaryEmail])->assertOk();
        $boundaryOtps = [];
        Mail::assertSent(OtpMail::class, function (OtpMail $mail) use (&$boundaryOtps, $boundaryEmail) {
            if ($mail->hasTo($boundaryEmail)) {
                $boundaryOtps[] = (string) $mail->otp;
            }

            return true;
        });
        $boundaryOtp = end($boundaryOtps);

        // At exactly 10:10:00 (10 minutes elapsed), OTP must be rejected
        Carbon::setTestNow(Carbon::create(2026, 12, 14, 10, 10, 0));
        $this->postJson('/api/student/register/check-otp', [
            'email' => $boundaryEmail,
            'otp' => $boundaryOtp,
        ])->assertStatus(400);
    }

    public function test_problem1_hourly_rate_limit_across_ips_and_forgot_password_cooldown(): void
    {
        Mail::fake();
        Carbon::setTestNow(Carbon::create(2026, 12, 14, 12, 0, 0));

        $email = 'hourly@example.com';

        // 8. 5 OTP sends (each 61 seconds apart, simulating IP rotation on 6th)
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/student/register/send-otp', ['email' => $email])
                ->assertOk();
            Carbon::setTestNow(Carbon::now()->addSeconds(61));
        }

        // 6th request even from another IP must still be blocked by per-email hourly limit (5/hr)
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.25'])
            ->postJson('/api/student/register/send-otp', ['email' => $email])
            ->assertStatus(429)
            ->assertJsonPath('status', false)
            ->assertJsonStructure(['remaining_seconds']);

        Mail::assertSentCount(5);

        // Verify forgot-password/send-otp also enforces 60s cooldown + remaining_seconds
        $student = User::create([
            'name' => 'Reset Cooldown User',
            'email' => 'reset.cooldown@example.com',
            'password' => Hash::make('Secret1234'),
            'role' => 'student',
        ]);
        $student->markEmailAsVerified();

        $this->postJson('/api/student/forgot-password/send-otp', ['email' => 'reset.cooldown@example.com'])
            ->assertOk();

        Carbon::setTestNow(Carbon::now()->addSeconds(20));
        $this->postJson('/api/student/forgot-password/send-otp', ['email' => 'RESET.COOLDOWN@example.com'])
            ->assertStatus(429)
            ->assertJsonPath('remaining_seconds', 40);

        Mail::assertSentCount(6);
    }

    public function test_problem1_failed_email_delivery_rolls_back_otp_state_cleanly(): void
    {
        $email = 'smtp.fail@example.com';

        // Throw inside Laravel's real Mail pipeline without mocking out MailManager
        $shouldFail = true;
        $deliveredCount = 0;
        Event::listen(\Illuminate\Mail\Events\MessageSending::class, function () use (&$shouldFail) {
            if ($shouldFail) {
                throw new TransportException('SMTP connection refused');
            }
        });
        Event::listen(\Illuminate\Mail\Events\MessageSent::class, function () use (&$deliveredCount) {
            $deliveredCount++;
        });

        $txBefore = DB::transactionLevel();
        $this->postJson('/api/student/register/send-otp', ['email' => $email])
            ->assertStatus(500)
            ->assertJsonPath('status', false);
        $this->assertSame($txBefore, DB::transactionLevel());

        // No inconsistent OTP record or false cooldown left in database
        $this->assertDatabaseMissing('otp_codes', ['email' => $email]);
        $this->assertSame(0, $deliveredCount);

        // Recovery succeeds immediately on retry once mail recovers
        $shouldFail = false;
        $this->postJson('/api/student/register/send-otp', ['email' => $email])
            ->assertOk()
            ->assertJsonPath('data.otp_sent', true);

        $this->assertSame(1, $deliveredCount);
    }

    public function test_problem1_concurrent_send_otp_lock_blocks_duplicate_sending(): void
    {
        Mail::fake();
        $email = 'locked@example.com';
        $lockKey = 'otp_send_lock:'.OtpCode::PURPOSE_REGISTRATION.':'.sha1($email);

        // Hold the exact lock another concurrent worker would own
        $lock = Cache::lock($lockKey, 15);
        $this->assertTrue($lock->get());

        try {
            $this->postJson('/api/student/register/send-otp', ['email' => $email])
                ->assertStatus(429)
                ->assertJsonPath('status', false)
                ->assertJsonStructure(['remaining_seconds']);

            Mail::assertNothingSent();
        } finally {
            $lock->release();
        }

        // Once lock releases, request proceeds normally
        $this->postJson('/api/student/register/send-otp', ['email' => $email])
            ->assertOk();
        Mail::assertSentCount(1);
    }

    public function test_problem2_registration_resume_and_token_security_scenarios(): void
    {
        Mail::fake();
        $country = $this->seedDefaults();
        Carbon::setTestNow(Carbon::create(2026, 12, 14, 14, 0, 0));

        $email = 'resume.student@example.com';

        // Verify email via OTP
        $this->postJson('/api/student/register/send-otp', ['email' => $email])->assertOk();
        $otp = $this->captureLastSentOtp();

        $verifyRes = $this->postJson('/api/student/register/check-otp', [
            'email' => $email,
            'otp' => $otp,
        ])->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.can_resume', true)
            ->assertJsonPath('data.is_verified', true);

        // 1. Token generated & only hashed token stored in DB
        $registrationToken = $verifyRes->json('data.registration_token');
        $this->assertSame(64, strlen($registrationToken));

        $record = OtpCode::where('email', $email)->firstOrFail();
        $this->assertNotSame($registrationToken, $record->registration_token_hash);
        $this->assertSame(hash('sha256', $registrationToken), $record->registration_token_hash);
        $this->assertNotNull($record->verified_at);
        $this->assertTrue($record->registration_expires_at->equalTo(Carbon::create(2026, 12, 14, 14, 45, 0)));

        // 2 & 8. App closes and reopens 10 minutes later -> valid session resumes WITHOUT new OTP email
        Carbon::setTestNow(Carbon::create(2026, 12, 14, 14, 10, 0));

        // 2a. Resume endpoint validates stored token & email
        $this->postJson('/api/student/register/resume', [
            'email' => $email,
            'registration_token' => $registrationToken,
        ])->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.can_resume', true)
            ->assertJsonPath('data.already_verified', true)
            ->assertJsonPath('data.remaining_seconds', 35 * 60);

        // 2b. Resubmitting email on /send-otp does NOT resend OTP & allows continuing registration
        $this->postJson('/api/student/register/send-otp', [
            'email' => $email,
            'registration_token' => $registrationToken,
        ])->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.otp_sent', false)
            ->assertJsonPath('data.already_verified', true)
            ->assertJsonPath('data.can_resume', true);

        // 2c. Even submitting ONLY email on /send-otp does not send another OTP and never leaks a token
        $emailOnlySendRes = $this->postJson('/api/student/register/send-otp', [
            'email' => $email,
        ])->assertOk()
            ->assertJsonPath('data.otp_sent', false)
            ->assertJsonPath('data.already_verified', true)
            ->assertJsonPath('data.requires_registration_token', true)
            ->assertJsonMissingPath('data.registration_token');

        Mail::assertSentCount(1);

        // 3. Invalid registration token is rejected
        $wrongToken = str_repeat('b', 64);
        $this->postJson('/api/student/register/resume', [
            'email' => $email,
            'registration_token' => $wrongToken,
        ])->assertStatus(403)->assertJsonPath('requires_otp', true);

        $this->postJson('/api/student/register/send-otp', [
            'email' => $email,
            'registration_token' => $wrongToken,
        ])->assertStatus(403);

        $this->postJson('/api/student/register/complete', $this->registrationPayload($country, $email, $wrongToken))
            ->assertStatus(403);

        // 5. Token belonging to another email is rejected
        $otherEmail = 'other.person@example.com';
        $this->postJson('/api/student/register/send-otp', ['email' => $otherEmail])->assertOk();
        $otherOtps = [];
        Mail::assertSent(OtpMail::class, function (OtpMail $mail) use (&$otherOtps, $otherEmail) {
            if ($mail->hasTo($otherEmail)) {
                $otherOtps[] = (string) $mail->otp;
            }

            return true;
        });
        $this->postJson('/api/student/register/check-otp', [
            'email' => $otherEmail,
            'otp' => end($otherOtps),
        ])->assertOk();

        $this->postJson('/api/student/register/resume', [
            'email' => $otherEmail,
            'registration_token' => $registrationToken, // Victim/other email's token
        ])->assertStatus(403);

        $this->postJson('/api/student/register/complete', $this->registrationPayload($country, $otherEmail, $registrationToken))
            ->assertStatus(403);

        // 9. Registration cannot proceed using ONLY email without registration_token
        $this->postJson('/api/student/register/complete', $this->registrationPayload($country, $email, null))
            ->assertStatus(422);

        // 2 & 6. Resumed registration completes successfully & invalidates token
        $this->postJson('/api/student/register/complete', $this->registrationPayload($country, $email, $registrationToken))
            ->assertStatus(201)
            ->assertJsonPath('status', true);

        $completedOtp = OtpCode::where('email', $email)->firstOrFail();
        $this->assertNull($completedOtp->registration_token_hash);
        $this->assertNotNull($completedOtp->registration_completed_at);

        // 6 & 7. Token reuse and duplicate account creation are prevented
        $this->postJson('/api/student/register/resume', [
            'email' => $email,
            'registration_token' => $registrationToken,
        ])->assertStatus(409)
            ->assertJsonPath('already_registered', true)
            ->assertJsonPath('action', 'login');

        $this->postJson('/api/student/register/complete', $this->registrationPayload($country, $email, $registrationToken))
            ->assertStatus(422);

        $this->postJson('/api/student/register/send-otp', ['email' => $email])
            ->assertStatus(422)
            ->assertJsonPath('already_registered', true)
            ->assertJsonPath('action', 'login');

        $this->assertSame(1, User::where('email', $email)->count());
    }

    public function test_problem2_expired_registration_token_is_rejected_and_requires_new_otp(): void
    {
        Mail::fake();
        $country = $this->seedDefaults();
        Carbon::setTestNow(Carbon::create(2026, 12, 14, 16, 0, 0));

        $email = 'expired.resume@example.com';

        $this->postJson('/api/student/register/send-otp', ['email' => $email])->assertOk();
        $otp = $this->captureLastSentOtp();

        $token = $this->postJson('/api/student/register/check-otp', [
            'email' => $email,
            'otp' => $otp,
        ])->assertOk()->json('data.registration_token');

        // Advance past default 45-minute registration session TTL
        Carbon::setTestNow(Carbon::create(2026, 12, 14, 16, 46, 0));

        // 4. Expired token rejected on resume and complete
        $this->postJson('/api/student/register/resume', [
            'email' => $email,
            'registration_token' => $token,
        ])->assertStatus(403)
            ->assertJsonPath('requires_otp', true);

        $this->postJson('/api/student/register/complete', $this->registrationPayload($country, $email, $token))
            ->assertStatus(403)
            ->assertJsonPath('requires_otp', true);

        // Requesting send-otp after expiration issues a fresh OTP (since cooldown elapsed & session expired)
        $this->postJson('/api/student/register/send-otp', ['email' => $email])
            ->assertOk()
            ->assertJsonPath('data.otp_sent', true)
            ->assertJsonPath('data.already_verified', false);

        Mail::assertSentCount(2);
    }

    public function test_dependent_otp_also_uses_hashed_otp_and_60_second_cooldown(): void
    {
        Mail::fake();
        Carbon::setTestNow(Carbon::create(2026, 12, 14, 18, 0, 0));

        $parent = User::create([
            'name' => 'Parent User',
            'email' => 'parent@example.com',
            'password' => Hash::make('Secret1234'),
            'role' => 'student',
        ]);
        $parent->markEmailAsVerified();

        Sanctum::actingAs($parent);

        $childEmail = 'child@example.com';

        $this->postJson('/api/student/dependents/send-otp', ['email' => $childEmail])
            ->assertOk()
            ->assertJsonPath('status', true);

        Carbon::setTestNow(Carbon::now()->addSeconds(25));
        $this->postJson('/api/student/dependents/send-otp', ['email' => $childEmail])
            ->assertStatus(429)
            ->assertJsonPath('remaining_seconds', 35);

        $otpRecord = OtpCode::where('email', $childEmail)
            ->where('purpose', OtpCode::PURPOSE_DEPENDENT_REGISTRATION)
            ->firstOrFail();
        $this->assertNull($otpRecord->otp);
        $this->assertNotNull($otpRecord->otp_hash);
    }
}
