<?php

namespace Tests\Feature;

use App\Mail\OtpMail;
use App\Models\CallSession;
use App\Models\Country;
use App\Models\OtpCode;
use App\Models\Package;
use App\Models\Setting;
use App\Models\SlotBooking;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Teacher_application;
use App\Models\TeacherCategory;
use App\Models\TeacherReport;
use App\Models\TeacherSlot;
use App\Models\User;
use App\Models\UserPackage;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\TestCase;

class DependentLifecycleAndPackageDeductionTest extends TestCase
{
    private const TEST_APP_ID = '0123456789abcdef0123456789abcdef';

    private const TEST_APP_CERT = 'fedcba9876543210fedcba9876543210';

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow();
        Cache::flush();
        RateLimiter::clear('test');

        config([
            'services.agora.app_id' => self::TEST_APP_ID,
            'services.agora.app_certificate' => self::TEST_APP_CERT,
            'services.agora.customer_id' => '',
            'services.agora.customer_certificate' => '',
            'services.apns_voip.enabled' => false,
            'queue.default' => 'sync',
            'app.debug' => false,
        ]);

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
            $table->string('role')->default('student');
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
            $table->string('gender')->default('male');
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

        Schema::create('teacher_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->decimal('egypt_rate', 8, 2)->default(100);
            $table->decimal('arab_rate', 8, 2)->default(125);
            $table->decimal('foreign_rate', 8, 2)->default(150);
            $table->timestamps();
        });

        Schema::create('teacher_applications', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');
            $table->string('gender')->default('male');
            $table->string('email')->unique();
            $table->string('phone')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->string('status')->default('approved');
            $table->timestamps();
        });

        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('teacher_application_id')->nullable();
            $table->foreignId('category_id')->nullable();
            $table->decimal('salary', 8, 2)->default(100);
            $table->decimal('balance', 10, 2)->default(0);
            $table->string('profile_photo_path')->nullable();
            $table->integer('minutes')->default(0);
            $table->boolean('is_online')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->decimal('egypt_price', 8, 2)->default(10);
            $table->decimal('arab_price', 8, 2)->default(15);
            $table->decimal('foreign_price', 8, 2)->default(20);
            $table->boolean('show_in_egypt')->default(true);
            $table->boolean('show_in_arab')->default(true);
            $table->boolean('show_in_foreign')->default(true);
            $table->unsignedInteger('discount')->nullable()->default(0);
            $table->unsignedInteger('base_minutes')->default(60);
            $table->unsignedInteger('bonus_minutes')->default(0);
            $table->unsignedInteger('validity_days')->default(30);
            $table->text('description')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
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
            $table->unsignedBigInteger('package_id')->nullable();
            $table->decimal('remaining_minutes', 8, 2)->default(0);
            $table->timestamp('expires_at')->nullable();
            $table->string('status')->default('active');
            $table->boolean('is_gift')->default(false);
            $table->timestamps();
        });

        Schema::create('call_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id');
            $table->foreignId('teacher_id');
            $table->string('channel_name')->unique();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->integer('duration_minutes')->default(0);
            $table->string('student_region')->nullable();
            $table->decimal('teacher_earnings', 10, 2)->default(0);
            $table->string('status')->default('initiated');
            $table->text('agora_resource_id')->nullable();
            $table->string('agora_sid')->nullable();
            $table->text('recording_url')->nullable();
            $table->timestamps();
        });

        Schema::create('recitation_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id');
            $table->string('title')->default('Session');
            $table->string('channel_name')->nullable();
            $table->timestamp('start_at')->nullable();
            $table->timestamp('end_at')->nullable();
            $table->string('status')->default('scheduled');
            $table->timestamps();
        });

        Schema::create('session_students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recitation_session_id');
            $table->foreignId('user_id');
            $table->timestamps();
        });

        Schema::create('teacher_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id');
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');
            $table->boolean('is_booked')->default(false);
            $table->timestamps();
        });

        Schema::create('slot_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('teacher_slot_id');
            $table->integer('deducted_minutes')->default(30);
            $table->string('status')->default('scheduled');
            $table->string('channel_name')->nullable();
            $table->text('agora_resource_id')->nullable();
            $table->string('agora_sid')->nullable();
            $table->text('recording_url')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->integer('actual_duration')->default(0);
            $table->string('student_region')->nullable();
            $table->decimal('teacher_earnings', 10, 2)->default(0);
            $table->timestamp('student_joined_at')->nullable();
            $table->timestamp('teacher_joined_at')->nullable();
            $table->timestamps();
        });

        Schema::create('teacher_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id');
            $table->foreignId('student_id')->nullable();
            $table->nullableMorphs('reportable');
            $table->string('attendance_status')->nullable();
            $table->string('reception_level')->nullable();
            $table->text('notes')->nullable();
            $table->text('session_content')->nullable();
            $table->text('report')->nullable();
            $table->timestamps();
        });

        Schema::create('gift_cards', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sender_id')->nullable();
            $table->unsignedBigInteger('claimed_by_user_id')->nullable();
            $table->unsignedBigInteger('package_id')->nullable();
            $table->unsignedInteger('minutes')->default(0);
            $table->string('occasion')->nullable();
            $table->string('status')->default('pending');
            $table->timestamp('claimed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('teacher_voip_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id');
            $table->string('voip_token');
            $table->timestamps();
        });

        Setting::create([
            'teacher_application_status' => 'open',
            'free_minutes_enabled' => true,
            'free_minutes_amount' => 10,
            'free_minutes_validity_days' => 30,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function createEgyptCountry(): Country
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

    private function createParentWithStudent(
        Country $country,
        string $email = 'parent@example.com',
        string $name = 'Parent Account'
    ): User {
        $parent = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('Password123!'),
            'role' => 'student',
            'privacy_agree' => true,
        ]);
        $parent->markEmailAsVerified();

        Student::create([
            'user_id' => $parent->id,
            'country_id' => $country->id,
            'phone' => '01012345678',
            'address' => 'Cairo, Egypt',
            'gender' => 'male',
            'birth_date' => '1988-05-10',
        ]);

        return $parent;
    }

    private function createDependentUser(
        User $parent,
        Country $country,
        string $email = 'child@example.com',
        string $name = 'Child Student',
        ?string $photoPath = null
    ): User {
        $dependent = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('ChildPass123!'),
            'role' => 'student',
            'parent_id' => $parent->id,
            'privacy_agree' => true,
        ]);
        $dependent->markEmailAsVerified();

        Student::create([
            'user_id' => $dependent->id,
            'country_id' => $country->id,
            'phone' => '01099887766',
            'address' => 'Cairo, Egypt',
            'gender' => 'male',
            'birth_date' => '2014-03-15',
            'reading_track' => 'مسار الحفظ',
            'profile_photo_path' => $photoPath,
        ]);

        return $dependent;
    }

    /**
     * @return array{user: User, teacher: Teacher}
     */
    private function createTeacherWithTier(string $email = 'teacher@example.com'): array
    {
        $category = TeacherCategory::create([
            'name' => 'الفئة الأولى',
            'egypt_rate' => 100,
            'arab_rate' => 125,
            'foreign_rate' => 150,
        ]);

        $app = Teacher_application::create([
            'full_name' => 'Sheikh Ahmad',
            'gender' => 'male',
            'email' => $email,
            'phone' => '01122334455',
            'status' => 'approved',
        ]);

        $teacherUser = User::create([
            'name' => 'Sheikh Ahmad',
            'email' => $email,
            'password' => Hash::make('TeacherPass123!'),
            'role' => 'teacher',
            'privacy_agree' => true,
        ]);
        $teacherUser->markEmailAsVerified();

        $teacher = Teacher::create([
            'user_id' => $teacherUser->id,
            'teacher_application_id' => $app->id,
            'category_id' => $category->id,
            'salary' => 100,
            'balance' => 0,
            'minutes' => 0,
            'is_online' => true,
        ]);

        return ['user' => $teacherUser, 'teacher' => $teacher];
    }

    private function createPackage(string $name, int $minutes): Package
    {
        return Package::create([
            'name' => $name,
            'base_minutes' => $minutes,
            'bonus_minutes' => 0,
            'validity_days' => 30,
            'status' => 'active',
        ]);
    }

    public function test_scenario_1_dependent_registration_otp_verify_store_and_token_reuse_protection(): void
    {
        Mail::fake();
        Storage::fake('public');
        Carbon::setTestNow(Carbon::create(2026, 12, 18, 10, 0, 0));

        $country = $this->createEgyptCountry();
        $parent = $this->createParentWithStudent($country);

        Sanctum::actingAs($parent);

        // 1. Reject already-used email with 422
        $this->postJson('/api/student/dependents/send-otp', [
            'email' => $parent->email,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);

        // 2. Send OTP normalizes whitespace + case and sends email
        $rawChildEmail = '  Child.One@Example.COM  ';
        $normalizedEmail = 'child.one@example.com';

        $capturedOtp = null;
        Mail::assertNothingSent();

        $sendResponse = $this->postJson('/api/student/dependents/send-otp', [
            'email' => $rawChildEmail,
        ]);

        $sendResponse
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'تم إرسال رمز التحقق إلى بريدك الإلكتروني بنجاح.')
            ->assertJsonStructure([
                'status',
                'message',
                'data' => ['expires_at', 'cooldown_seconds'],
            ]);

        Mail::assertSent(OtpMail::class, function (OtpMail $mail) use ($normalizedEmail, &$capturedOtp) {
            $capturedOtp = (string) $mail->otp;

            return $mail->hasTo($normalizedEmail);
        });
        $this->assertNotNull($capturedOtp);
        $this->assertSame(4, strlen($capturedOtp));

        // 3. Cooldown enforcement (429 with remaining_seconds)
        Carbon::setTestNow(Carbon::now()->addSeconds(20));
        $this->postJson('/api/student/dependents/send-otp', [
            'email' => $normalizedEmail,
        ])
            ->assertStatus(429)
            ->assertJsonPath('status', false)
            ->assertJsonPath('remaining_seconds', 40);

        // 4. Wrong OTP rejected
        $wrongOtp = $capturedOtp === '0000' ? '9999' : '0000';
        $this->postJson('/api/student/dependents/check-otp', [
            'email' => $rawChildEmail,
            'otp' => $wrongOtp,
        ])
            ->assertStatus(400)
            ->assertJsonPath('status', false);

        // 5. Valid OTP verified and returns registration_token
        $verifyResponse = $this->postJson('/api/student/dependents/check-otp', [
            'email' => $rawChildEmail,
            'otp' => $capturedOtp,
        ]);

        $verifyResponse
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => ['registration_token', 'registration_expires_at'],
            ]);

        $registrationToken = $verifyResponse->json('data.registration_token');
        $this->assertIsString($registrationToken);
        $this->assertSame(64, strlen($registrationToken));

        // 6. Invalid validation inputs return 422
        $this->postJson('/api/student/dependents', [
            'name' => 'A',
            'email' => $normalizedEmail,
            'registration_token' => $registrationToken,
            'password' => 'short',
            'password_confirmation' => 'mismatch',
            'privacy_agree' => false,
            'phone' => '123',
            'address' => 'no',
            'gender' => 'invalid',
            'birth_date' => now()->addDay()->toDateString(),
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors([
                'name',
                'password',
                'privacy_agree',
                'phone',
                'address',
                'gender',
                'birth_date',
            ]);

        // 7. Store dependent with photo upload succeeds (201) and inherits parent's country_id
        $photo = UploadedFile::fake()->image('dependent-avatar.jpg', 200, 200);

        $storeResponse = $this->post('/api/student/dependents', [
            'name' => 'Yusuf Child',
            'email' => $rawChildEmail,
            'registration_token' => $registrationToken,
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'privacy_agree' => '1',
            'phone' => '01055556666',
            'address' => 'Nasr City, Cairo',
            'qualification' => 'Primary School',
            'professional_status' => 'Student',
            'gender' => 'male',
            'birth_date' => '2015-06-20',
            'profile_photo_path' => $photo,
        ], ['Accept' => 'application/json']);

        $storeResponse
            ->assertStatus(201)
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'تم إضافة التابع بنجاح')
            ->assertJsonPath('data.user.email', $normalizedEmail)
            ->assertJsonPath('data.user.role', 'student')
            ->assertJsonPath('data.user.parent_id', $parent->id)
            ->assertJsonPath('data.student_profile.country_id', $country->id);

        $dependent = User::where('email', $normalizedEmail)->firstOrFail();
        $this->assertNotNull($dependent->email_verified_at);
        $this->assertSame($parent->id, (int) $dependent->parent_id);

        $storedPhotoPath = $dependent->student->getRawOriginal('profile_photo_path');
        $this->assertNotNull($storedPhotoPath);
        Storage::disk('public')->assertExists($storedPhotoPath);

        // 8. Reusing consumed registration_token fails cleanly (422 for already-taken email, 403 for unverified email)
        $otpRecord = OtpCode::where('email', $normalizedEmail)
            ->where('purpose', OtpCode::PURPOSE_DEPENDENT_REGISTRATION)
            ->firstOrFail();
        $this->assertNotNull($otpRecord->registration_completed_at);
        $this->assertNull($otpRecord->registration_token_hash);

        $this->postJson('/api/student/dependents', [
            'name' => 'Duplicate Same Email',
            'email' => $normalizedEmail,
            'registration_token' => $registrationToken,
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'privacy_agree' => true,
            'phone' => '01055556667',
            'address' => 'Nasr City, Cairo',
            'gender' => 'male',
            'birth_date' => '2016-01-01',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);

        $this->postJson('/api/student/dependents', [
            'name' => 'Duplicate Attempt',
            'email' => 'another.child@example.com',
            'registration_token' => $registrationToken,
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'privacy_agree' => true,
            'phone' => '01055556667',
            'address' => 'Nasr City, Cairo',
            'gender' => 'male',
            'birth_date' => '2016-01-01',
        ])
            ->assertStatus(403)
            ->assertJsonPath('status', false);

        $this->assertDatabaseMissing('users', ['email' => 'another.child@example.com']);

        // 9. Sub-dependent prevention: a dependent account cannot add sub-dependents
        Sanctum::actingAs($dependent);

        $this->postJson('/api/student/dependents/send-otp', [
            'email' => 'grandchild@example.com',
        ])
            ->assertStatus(403)
            ->assertJsonPath('status', false);

        $this->postJson('/api/student/dependents', [
            'name' => 'Grand Child',
            'email' => 'grandchild@example.com',
            'registration_token' => $registrationToken,
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'privacy_agree' => true,
            'phone' => '01055556668',
            'address' => 'Nasr City, Cairo',
            'gender' => 'male',
            'birth_date' => '2018-01-01',
        ])
            ->assertStatus(403)
            ->assertJsonPath('status', false);
    }

    public function test_scenario_1b_store_null_safe_country_fallback_and_photo_cleanup_on_db_failure(): void
    {
        Mail::fake();
        Storage::fake('public');
        Carbon::setTestNow(Carbon::create(2026, 12, 18, 11, 0, 0));

        // Parent WITHOUT Student profile and EMPTY countries table
        $parent = User::create([
            'name' => 'Parent Without Profile',
            'email' => 'noprofile@example.com',
            'password' => Hash::make('Password123!'),
            'role' => 'student',
            'privacy_agree' => true,
        ]);
        $parent->markEmailAsVerified();

        Sanctum::actingAs($parent);

        // Helper to issue + verify OTP
        $issueAndVerify = function (string $email): string {
            $capturedOtp = null;
            $this->postJson('/api/student/dependents/send-otp', ['email' => $email])->assertOk();
            Mail::assertSent(OtpMail::class, function (OtpMail $mail) use ($email, &$capturedOtp) {
                if ($mail->hasTo($email)) {
                    $capturedOtp = (string) $mail->otp;

                    return true;
                }

                return false;
            });

            return (string) $this->postJson('/api/student/dependents/check-otp', [
                'email' => $email,
                'otp' => $capturedOtp,
            ])->assertOk()->json('data.registration_token');
        };

        // 1. Null-safe fallback when parent has no student row and countries table is empty
        $token1 = $issueAndVerify('fallback.child@example.com');

        $this->postJson('/api/student/dependents', [
            'name' => 'Fallback Child',
            'email' => 'fallback.child@example.com',
            'registration_token' => $token1,
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'privacy_agree' => true,
            'phone' => '01011112222',
            'address' => 'Giza, Egypt',
            'gender' => 'female',
            'birth_date' => '2016-04-12',
        ])
            ->assertStatus(201)
            ->assertJsonPath('data.student_profile.country_id', 1);

        // 2. Simulated DB failure inside Student::creating cleans up uploaded photo & rolls back user
        $token2 = $issueAndVerify('rollback.child@example.com');
        $shouldFail = true;

        Student::creating(function () use (&$shouldFail) {
            if ($shouldFail) {
                throw new RuntimeException('Simulated student table failure');
            }
        });

        try {
            $response = $this->post('/api/student/dependents', [
                'name' => 'Rollback Child',
                'email' => 'rollback.child@example.com',
                'registration_token' => $token2,
                'password' => 'StrongPass123!',
                'password_confirmation' => 'StrongPass123!',
                'privacy_agree' => '1',
                'phone' => '01033334444',
                'address' => 'Alexandria, Egypt',
                'gender' => 'male',
                'birth_date' => '2015-08-08',
                'profile_photo_path' => UploadedFile::fake()->image('orphan-check.jpg', 150, 150),
            ], ['Accept' => 'application/json']);

            $response->assertStatus(500);
        } finally {
            $shouldFail = false;
        }

        // User creation rolled back AND zero orphaned files remain on disk
        $this->assertDatabaseMissing('users', ['email' => 'rollback.child@example.com']);
        $this->assertSame([], Storage::disk('public')->allFiles('profile-photos'));
    }

    public function test_scenario_2_parent_dashboard_index_show_update_detach_and_authorization_isolation(): void
    {
        Storage::fake('public');
        Carbon::setTestNow(Carbon::create(2026, 12, 18, 10, 0, 0));

        $country = $this->createEgyptCountry();
        $parent = $this->createParentWithStudent($country, 'parent2@example.com', 'Parent Two');
        $otherParent = $this->createParentWithStudent($country, 'stranger@example.com', 'Stranger User');
        $teacherData = $this->createTeacherWithTier('teacher2@example.com');
        $teacher = $teacherData['teacher'];

        // Seed an initial stored photo for dependent 1
        $initialPhotoPath = UploadedFile::fake()->image('initial.jpg')->store('profile-photos', 'public');
        Storage::disk('public')->assertExists($initialPhotoPath);

        $dependent1 = $this->createDependentUser(
            $parent,
            $country,
            'dep1@example.com',
            'Omar Dependent',
            $initialPhotoPath
        );

        // Dependent 2 with an external URL photo to verify no double asset('storage/...') prefixing
        $dependent2 = $this->createDependentUser(
            $parent,
            $country,
            'dep2@example.com',
            'Salma Dependent',
            'https://cdn.wartil.com/avatars/salma.png'
        );

        // Parent packages: 100 active + 50 expired + 30 inactive => parent_available_minutes MUST be 100
        UserPackage::create([
            'user_id' => $parent->id,
            'remaining_minutes' => 100,
            'expires_at' => now()->addDays(20),
            'status' => 'active',
        ]);
        UserPackage::create([
            'user_id' => $parent->id,
            'remaining_minutes' => 50,
            'expires_at' => now()->subDay(),
            'status' => 'active',
        ]);
        UserPackage::create([
            'user_id' => $parent->id,
            'remaining_minutes' => 30,
            'expires_at' => now()->addDays(20),
            'status' => 'inactive',
        ]);

        // Dependent 1 packages: 25 active + 40 expired => dependent_available_minutes MUST be 25
        UserPackage::create([
            'user_id' => $dependent1->id,
            'remaining_minutes' => 25,
            'expires_at' => now()->addDays(15),
            'status' => 'active',
        ]);
        UserPackage::create([
            'user_id' => $dependent1->id,
            'remaining_minutes' => 40,
            'expires_at' => now()->subHour(),
            'status' => 'active',
        ]);

        // Sessions for Dependent 1:
        // (a) 1 ended CallSession this month => INCLUDED
        CallSession::create([
            'student_id' => $dependent1->id,
            'teacher_id' => $teacher->id,
            'channel_name' => 'call_dep1_this_month',
            'started_at' => Carbon::create(2026, 12, 10, 14, 0, 0),
            'ended_at' => Carbon::create(2026, 12, 10, 14, 20, 0),
            'duration_minutes' => 20,
            'status' => 'ended',
        ]);
        // (b) 1 ended CallSession LAST month => EXCLUDED
        CallSession::create([
            'student_id' => $dependent1->id,
            'teacher_id' => $teacher->id,
            'channel_name' => 'call_dep1_last_month',
            'started_at' => Carbon::create(2026, 11, 25, 14, 0, 0),
            'ended_at' => Carbon::create(2026, 11, 25, 14, 20, 0),
            'duration_minutes' => 20,
            'status' => 'ended',
        ]);
        // (c) 1 completed SlotBooking this month => INCLUDED
        $pastSlot = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => '2026-12-12',
            'start_time' => '15:00:00',
            'end_time' => '15:30:00',
            'is_booked' => true,
        ]);
        SlotBooking::create([
            'user_id' => $dependent1->id,
            'teacher_slot_id' => $pastSlot->id,
            'deducted_minutes' => 30,
            'status' => 'completed',
            'started_at' => Carbon::create(2026, 12, 12, 15, 0, 0),
            'ended_at' => Carbon::create(2026, 12, 12, 15, 30, 0),
        ]);

        // (d) Upcoming scheduled SlotBooking TOMORROW with started_at = NULL (tests teacher_slots join fix!)
        $tomorrowSlot = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => '2026-12-19',
            'start_time' => '14:30:00',
            'end_time' => '15:00:00',
            'is_booked' => true,
        ]);
        $laterSlot = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => '2026-12-22',
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'is_booked' => true,
        ]);
        SlotBooking::create([
            'user_id' => $dependent1->id,
            'teacher_slot_id' => $laterSlot->id,
            'deducted_minutes' => 30,
            'status' => 'scheduled',
            'started_at' => null,
        ]);
        SlotBooking::create([
            'user_id' => $dependent1->id,
            'teacher_slot_id' => $tomorrowSlot->id,
            'deducted_minutes' => 30,
            'status' => 'scheduled',
            'started_at' => null,
        ]);

        // Teacher report for Dependent 1
        TeacherReport::create([
            'teacher_id' => $teacher->id,
            'student_id' => $dependent1->id,
            'report' => 'ممتاز في التلاوة',
        ]);

        // 1. Parent fetches GET /api/student/dependents
        Sanctum::actingAs($parent);

        $indexResponse = $this->getJson('/api/student/dependents');
        $indexResponse
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'تم جلب التابعين بنجاح')
            ->assertJsonPath('data.stats.total_dependents', 2)
            ->assertJsonPath('data.stats.total_sessions_this_month', 2)
            ->assertJsonPath('data.stats.overall_progress', 0)
            ->assertJsonPath('data.stats.parent_available_minutes', 100);

        $dependentsPayload = collect($indexResponse->json('data.dependents'))->keyBy('id');

        $dep1Data = $dependentsPayload->get($dependent1->id);
        $this->assertNotNull($dep1Data);
        $this->assertSame(2, $dep1Data['sessions_this_month']);
        $this->assertSame('الجلسة: الغد، 02:30 PM', $dep1Data['next_session']);
        $this->assertSame(25, $dep1Data['dependent_available_minutes']);
        $this->assertTrue($dep1Data['has_reports']);
        $this->assertSame(asset('storage/'.$initialPhotoPath), $dep1Data['profile_photo_path']);
        $this->assertStringNotContainsString('storage/http', (string) $dep1Data['profile_photo_path']);

        $dep2Data = $dependentsPayload->get($dependent2->id);
        $this->assertNotNull($dep2Data);
        $this->assertSame(0, $dep2Data['sessions_this_month']);
        $this->assertNull($dep2Data['next_session']);
        $this->assertSame(0, $dep2Data['dependent_available_minutes']);
        $this->assertFalse($dep2Data['has_reports']);
        $this->assertSame('https://cdn.wartil.com/avatars/salma.png', $dep2Data['profile_photo_path']);

        // 2. Owner parent can view show & reports
        $this->getJson("/api/student/dependents/{$dependent1->id}")
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.id', $dependent1->id);

        $this->getJson("/api/student/reports/dependents/{$dependent1->id}")
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('student.id', $dependent1->id);

        // 3. Owner parent updates dependent profile + replaces photo (old photo deleted, new saved)
        $replacementPhoto = UploadedFile::fake()->image('updated-avatar.png', 200, 200);
        $updateResponse = $this->post("/api/student/dependents/{$dependent1->id}", [
            'name' => 'Omar Updated',
            'phone' => '01077778888',
            'address' => 'Maadi, Cairo',
            'reading_track' => 'مسار التجويد',
            'memorized_amount' => '5 أجزاء',
            'profile_photo_path' => $replacementPhoto,
        ], ['Accept' => 'application/json']);

        $updateResponse
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'تم تحديث الملف الشخصي للتابع بنجاح.')
            ->assertJsonPath('data.user.name', 'Omar Updated')
            ->assertJsonPath('data.profile.reading_track', 'مسار التجويد')
            ->assertJsonPath('data.profile.memorized_amount', '5 أجزاء');

        $newStoredPath = $dependent1->student->fresh()->getRawOriginal('profile_photo_path');
        $this->assertNotNull($newStoredPath);
        $this->assertNotSame($initialPhotoPath, $newStoredPath);
        Storage::disk('public')->assertMissing($initialPhotoPath);
        Storage::disk('public')->assertExists($newStoredPath);
        $this->assertSame(asset('storage/'.$newStoredPath), $updateResponse->json('data.photo_url'));

        // 4. Unrelated user CANNOT show, update, detach, or view reports of someone else's dependent (404)
        Sanctum::actingAs($otherParent);

        $this->getJson("/api/student/dependents/{$dependent1->id}")->assertStatus(404);
        $this->postJson("/api/student/dependents/{$dependent1->id}", ['name' => 'Hacked Name'])->assertStatus(404);
        $this->deleteJson("/api/student/dependents/{$dependent1->id}")->assertStatus(404);
        $this->getJson("/api/student/reports/dependents/{$dependent1->id}")->assertStatus(404);

        $this->assertSame('Omar Updated', $dependent1->fresh()->name);
        $this->assertSame($parent->id, (int) $dependent1->fresh()->parent_id);

        // 5. Owner parent detaches dependent => parent_id = null; subsequent actions return 404
        Sanctum::actingAs($parent);

        $this->deleteJson("/api/student/dependents/{$dependent1->id}")
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'تم فصل التابع بنجاح، وأصبح حساباً مستقلاً');

        $this->assertNull($dependent1->fresh()->parent_id);

        $this->getJson("/api/student/dependents/{$dependent1->id}")->assertStatus(404);
        $this->postJson("/api/student/dependents/{$dependent1->id}", ['name' => 'After Detach'])->assertStatus(404);
        $this->deleteJson("/api/student/dependents/{$dependent1->id}")->assertStatus(404);
        $this->getJson("/api/student/reports/dependents/{$dependent1->id}")->assertStatus(404);
    }

    public function test_scenario_3a_dependent_slot_booking_single_package_multi_package_fifo_and_expired_skip(): void
    {
        Event::fake();
        Notification::fake();
        Http::fake();
        Carbon::setTestNow(Carbon::create(2026, 12, 18, 10, 0, 0));

        $country = $this->createEgyptCountry();
        $parent = $this->createParentWithStudent($country, 'parent3a@example.com');
        $dependent = $this->createDependentUser($parent, $country, 'dep3a@example.com');
        $teacher = $this->createTeacherWithTier('teacher3a@example.com')['teacher'];
        $pkgTemplate = $this->createPackage('باقة بشائر', 60);

        // --- Part 1: Single active parent package (60 -> 30) ---
        $singlePkg = UserPackage::create([
            'user_id' => $parent->id,
            'package_id' => $pkgTemplate->id,
            'remaining_minutes' => 60,
            'expires_at' => now()->addDays(30),
            'status' => 'active',
        ]);

        $slot1 = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => '2026-12-19',
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'is_booked' => false,
        ]);

        Sanctum::actingAs($dependent);

        $this->postJson('/api/student/book-slot', ['slot_id' => $slot1->id])
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.booking.user_id', $dependent->id)
            ->assertJsonPath('data.booking.deducted_minutes', 30);

        $singlePkg->refresh();
        $this->assertEquals(30, (int) $singlePkg->remaining_minutes);
        $this->assertSame('active', $singlePkg->status);

        // Clear single package to test exact FIFO multi-package scenario
        $singlePkg->delete();

        // --- Part 2: Multi-package FIFO (Package A=10 expiring soon, Package B=40 later) + Expired/Inactive Skip ---
        $expiredPkg = UserPackage::create([
            'user_id' => $parent->id,
            'package_id' => $pkgTemplate->id,
            'remaining_minutes' => 50,
            'expires_at' => now()->subDay(),
            'status' => 'active',
        ]);
        $inactivePkg = UserPackage::create([
            'user_id' => $parent->id,
            'package_id' => $pkgTemplate->id,
            'remaining_minutes' => 40,
            'expires_at' => now()->addDays(30),
            'status' => 'inactive',
        ]);
        $pkgB = UserPackage::create([
            'user_id' => $parent->id,
            'package_id' => $pkgTemplate->id,
            'remaining_minutes' => 40,
            'expires_at' => now()->addDays(25),
            'status' => 'active',
        ]);
        $pkgA = UserPackage::create([
            'user_id' => $parent->id,
            'package_id' => $pkgTemplate->id,
            'remaining_minutes' => 10,
            'expires_at' => now()->addDays(5),
            'status' => 'active',
        ]);

        $slot2 = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => '2026-12-19',
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
            'is_booked' => false,
        ]);

        $this->postJson('/api/student/book-slot', ['slot_id' => $slot2->id])
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.booking.deducted_minutes', 30);

        // Verify exact FIFO balances: A=0 (exhausted), B=20 (active), Expired=50 (untouched), Inactive=40 (untouched)
        $this->assertEquals(0, (int) $pkgA->fresh()->remaining_minutes);
        $this->assertSame('exhausted', $pkgA->fresh()->status);

        $this->assertEquals(20, (int) $pkgB->fresh()->remaining_minutes);
        $this->assertSame('active', $pkgB->fresh()->status);

        $this->assertEquals(50, (int) $expiredPkg->fresh()->remaining_minutes);
        $this->assertSame('active', $expiredPkg->fresh()->status);

        $this->assertEquals(40, (int) $inactivePkg->fresh()->remaining_minutes);
        $this->assertSame('inactive', $inactivePkg->fresh()->status);

        // --- Part 3: Dependent's own package prioritized before parent's package ---
        $depOwnPkg = UserPackage::create([
            'user_id' => $dependent->id,
            'package_id' => null,
            'remaining_minutes' => 10,
            'expires_at' => now()->addDays(29),
            'status' => 'active',
            'is_gift' => true,
        ]);

        $slot3 = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => '2026-12-19',
            'start_time' => '12:00:00',
            'end_time' => '12:30:00',
            'is_booked' => false,
        ]);

        $this->postJson('/api/student/book-slot', ['slot_id' => $slot3->id])
            ->assertOk()
            ->assertJsonPath('status', true);

        // Dependent's 10 min exhausted + Parent's remaining 20 min exhausted (10 + 20 = 30)
        $this->assertEquals(0, (int) $depOwnPkg->fresh()->remaining_minutes);
        $this->assertSame('exhausted', $depOwnPkg->fresh()->status);
        $this->assertEquals(0, (int) $pkgB->fresh()->remaining_minutes);
        $this->assertSame('exhausted', $pkgB->fresh()->status);
    }

    public function test_scenario_3b_insufficient_balance_zero_mutation_and_cancel_plus_missed_refunds(): void
    {
        Event::fake();
        Notification::fake();
        Http::fake();
        Carbon::setTestNow(Carbon::create(2026, 12, 18, 10, 0, 0));

        $country = $this->createEgyptCountry();
        $parent = $this->createParentWithStudent($country, 'parent3b@example.com');
        $dependent = $this->createDependentUser($parent, $country, 'dep3b@example.com');
        $teacher = $this->createTeacherWithTier('teacher3b@example.com')['teacher'];

        // 1. Insufficient balance (Parent 20 active + 100 expired, Dependent 5 active => total usable 25 < 30)
        $parentShortPkg = UserPackage::create([
            'user_id' => $parent->id,
            'remaining_minutes' => 20,
            'expires_at' => now()->addDays(15),
            'status' => 'active',
        ]);
        $parentExpiredPkg = UserPackage::create([
            'user_id' => $parent->id,
            'remaining_minutes' => 100,
            'expires_at' => now()->subDays(2),
            'status' => 'expired',
        ]);
        $depShortPkg = UserPackage::create([
            'user_id' => $dependent->id,
            'remaining_minutes' => 5,
            'expires_at' => now()->addDays(15),
            'status' => 'active',
        ]);

        $slot = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => '2026-12-19',
            'start_time' => '14:00:00',
            'end_time' => '14:30:00',
            'is_booked' => false,
        ]);

        Sanctum::actingAs($dependent);

        $this->postJson('/api/student/book-slot', ['slot_id' => $slot->id])
            ->assertStatus(400)
            ->assertJsonPath('status', false)
            ->assertJsonPath('message', 'رصيد دقائقك غير كافٍ لحجز هذا الموعد.');

        // Strict zero mutation verification
        $this->assertEquals(20, (int) $parentShortPkg->fresh()->remaining_minutes);
        $this->assertEquals(100, (int) $parentExpiredPkg->fresh()->remaining_minutes);
        $this->assertEquals(5, (int) $depShortPkg->fresh()->remaining_minutes);
        $this->assertFalse((bool) $slot->fresh()->is_booked);
        $this->assertSame(0, SlotBooking::count());

        // 2. Cancellation refund reactivates parent's UNEXPIRED exhausted package (NOT newer expired package!)
        $depShortPkg->delete();
        $parentShortPkg->update(['remaining_minutes' => 30]);
        // Newer expired package with higher ID to prove fallback skips expired packages!
        $newerExpiredPkg = UserPackage::create([
            'user_id' => $parent->id,
            'remaining_minutes' => 0,
            'expires_at' => now()->subDay(),
            'status' => 'expired',
        ]);

        $this->postJson('/api/student/book-slot', ['slot_id' => $slot->id])
            ->assertOk();

        $this->assertEquals(0, (int) $parentShortPkg->fresh()->remaining_minutes);
        $this->assertSame('exhausted', $parentShortPkg->fresh()->status);

        $this->postJson('/api/student/cancel-booking', ['slot_id' => $slot->id])
            ->assertOk()
            ->assertJsonPath('status', true);

        // Refund went to unexpired exhausted parentShortPkg, NOT newerExpiredPkg!
        $this->assertEquals(30, (int) $parentShortPkg->fresh()->remaining_minutes);
        $this->assertSame('active', $parentShortPkg->fresh()->status);
        $this->assertEquals(0, (int) $newerExpiredPkg->fresh()->remaining_minutes);
        $this->assertSame('expired', $newerExpiredPkg->fresh()->status);
        $this->assertFalse((bool) $slot->fresh()->is_booked);

        // 3. Missed session cron (`bookings:check-missed`) refunds dependent booking back to parent's package (idempotently!)
        $missedSlot = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => '2026-12-18',
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
            'is_booked' => false,
        ]);

        $bookRes = $this->postJson('/api/student/book-slot', ['slot_id' => $missedSlot->id])
            ->assertOk();
        $missedBookingId = $bookRes->json('data.booking.id');

        $this->assertEquals(0, (int) $parentShortPkg->fresh()->remaining_minutes);
        $this->assertSame('exhausted', $parentShortPkg->fresh()->status);

        // Advance time past end_time (11:30) + 15 min grace => 11:46
        Carbon::setTestNow(Carbon::create(2026, 12, 18, 11, 46, 0));

        Artisan::call('bookings:check-missed');

        $this->assertSame('missed', SlotBooking::findOrFail($missedBookingId)->status);
        $this->assertFalse((bool) $missedSlot->fresh()->is_booked);
        $this->assertEquals(30, (int) $parentShortPkg->fresh()->remaining_minutes);
        $this->assertSame('active', $parentShortPkg->fresh()->status);

        // Running cron a second time must NOT over-refund!
        Artisan::call('bookings:check-missed');
        $this->assertEquals(30, (int) $parentShortPkg->fresh()->remaining_minutes);
    }

    public function test_scenario_3c_dependent_private_call_fifo_post_detach_isolation_and_soft_deleted_parent(): void
    {
        Event::fake();
        Notification::fake();
        Http::fake();
        Carbon::setTestNow(Carbon::create(2026, 12, 18, 12, 0, 0));

        $country = $this->createEgyptCountry();
        $parent = $this->createParentWithStudent($country, 'parent3c@example.com');
        $dependent = $this->createDependentUser($parent, $country, 'dep3c@example.com');
        $teacherData = $this->createTeacherWithTier('teacher3c@example.com');
        $teacher = $teacherData['teacher'];
        $teacherUser = $teacherData['user'];

        // Parent packages: Expired 50 + PkgA 10 (expires in 3 days) + PkgB 40 (expires in 20 days)
        $expiredPkg = UserPackage::create([
            'user_id' => $parent->id,
            'remaining_minutes' => 50,
            'expires_at' => now()->subDay(),
            'status' => 'active',
        ]);
        $pkgB = UserPackage::create([
            'user_id' => $parent->id,
            'remaining_minutes' => 40,
            'expires_at' => now()->addDays(20),
            'status' => 'active',
        ]);
        $pkgA = UserPackage::create([
            'user_id' => $parent->id,
            'remaining_minutes' => 10,
            'expires_at' => now()->addDays(3),
            'status' => 'active',
        ]);

        // 1. Dependent starts private call using parent's active packages (max_minutes_allowed = 50, ignoring expired 50)
        Sanctum::actingAs($dependent);

        $startResponse = $this->postJson('/api/student/call/start', [
            'teacher_id' => $teacher->id,
        ]);

        $startResponse
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.max_minutes_allowed', 50);

        $callId = $startResponse->json('data.call_id');

        // 2. Teacher joins call
        Sanctum::actingAs($teacherUser);
        $this->postJson("/api/teacher/call/{$callId}/join")
            ->assertOk()
            ->assertJsonPath('status', true);

        // 3. Call lasts 15 minutes, then dependent ends it
        Carbon::setTestNow(Carbon::create(2026, 12, 18, 12, 15, 0));
        Sanctum::actingAs($dependent);

        $this->postJson("/api/student/call/end/{$callId}")
            ->assertOk()
            ->assertJsonPath('status', true);

        // Exact FIFO deduction: PkgA 10->0 (exhausted), PkgB 40->35 (active), Expired 50->50 (untouched)
        $this->assertEquals(0, (int) $pkgA->fresh()->remaining_minutes);
        $this->assertSame('exhausted', $pkgA->fresh()->status);
        $this->assertEquals(35, (int) $pkgB->fresh()->remaining_minutes);
        $this->assertSame('active', $pkgB->fresh()->status);
        $this->assertEquals(50, (int) $expiredPkg->fresh()->remaining_minutes);

        // Teacher credited 15 minutes and 25.00 EGP (Egyptian Tier 1: 100 EGP/hr * 15/60)
        $this->assertSame(15, (int) $teacher->fresh()->minutes);
        $this->assertEquals(25.0, (float) $teacher->fresh()->balance);

        // 4. Parent detaches dependent => former parent's 35 min are completely isolated!
        Sanctum::actingAs($parent);
        $this->deleteJson("/api/student/dependents/{$dependent->id}")
            ->assertOk()
            ->assertJsonPath('status', true);

        Sanctum::actingAs($dependent->fresh());

        $this->getJson('/api/student/profile')
            ->assertOk()
            ->assertJsonPath('data.is_dependent', false)
            ->assertJsonPath('data.statistics.available_minutes', 0);

        $postDetachSlot = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => '2026-12-20',
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'is_booked' => false,
        ]);

        $this->postJson('/api/student/book-slot', ['slot_id' => $postDetachSlot->id])
            ->assertStatus(400)
            ->assertJsonPath('status', false);

        $this->postJson('/api/student/call/start', ['teacher_id' => $teacher->id])
            ->assertStatus(400)
            ->assertJsonPath('status', false);

        // Former parent's 35 minutes remain 100% untouched
        $this->assertEquals(35, (int) $pkgB->fresh()->remaining_minutes);

        // 5. Soft-deleted parent null-safety (User::accountOwner() never throws 500 and isolates deleted parent's packages)
        $softDeletedParent = $this->createParentWithStudent($country, 'deleted.parent@example.com', 'Deleted Parent');
        $orphanDependent = $this->createDependentUser($softDeletedParent, $country, 'orphan.dep@example.com', 'Orphan Dep');

        UserPackage::create([
            'user_id' => $softDeletedParent->id,
            'remaining_minutes' => 90,
            'expires_at' => now()->addDays(30),
            'status' => 'active',
        ]);

        $softDeletedParent->delete();

        Sanctum::actingAs($orphanDependent->fresh());

        $this->getJson('/api/student/profile')
            ->assertOk()
            ->assertJsonPath('data.statistics.available_minutes', 0);

        $this->getJson('/api/student/wallet')
            ->assertOk()
            ->assertJsonPath('data.summary.available_minutes', 0);

        $this->postJson('/api/student/book-slot', ['slot_id' => $postDetachSlot->id])
            ->assertStatus(400)
            ->assertJsonPath('status', false);

        $this->postJson('/api/student/call/start', ['teacher_id' => $teacher->id])
            ->assertStatus(400)
            ->assertJsonPath('status', false);
    }
}
