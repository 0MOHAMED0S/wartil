<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\OtpCode;
use App\Models\SlotBooking;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Teacher_application;
use App\Models\TeacherSlot;
use App\Models\User;
use App\Models\UserDeviceToken;
use App\Services\AgoraService;
use App\Services\FcmService;
use App\Services\NotificationCenterService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

class StudentIosNotificationsAndFcmTest extends TestCase
{
    private static ?string $ephemeralPemKey = null;

    private static ?string $cachedPasswordHash = null;

    /** @var array{project_id: string, client_email: string, private_key: string, token_uri: string} */
    private array $fakeServiceAccount = [];

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        Carbon::setTestNow();
        Schema::dropAllTables();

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

        foreach ([
            '2026_01_29_010524_create_personal_access_tokens_table.php',
            '2026_03_04_210531_create_notifications_table.php',
            '2026_12_05_153000_create_teacher_voip_tokens_table.php',
            '2026_12_21_000001_create_user_device_tokens_table.php',
        ] as $migrationFile) {
            $migration = require database_path('migrations/'.$migrationFile);
            $migration->up();
        }

        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 5);
            $table->string('currency_code')->default('EGP');
            $table->string('currency_name')->default('EGP');
            $table->string('currency_symbol')->nullable()->default('ج.م');
            $table->decimal('rate_to_usd', 15, 6)->default(1);
            $table->string('region')->nullable();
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
            $table->string('gender')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('teacher_applications', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');
            $table->string('gender')->default('male');
            $table->string('email')->unique();
            $table->string('phone')->nullable();
            $table->string('origin_country')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->string('status')->default('approved');
            $table->timestamps();
        });

        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('teacher_application_id')->nullable();
            $table->foreignId('category_id')->nullable();
            $table->decimal('salary', 8, 2)->default(0);
            $table->decimal('balance', 10, 2)->default(0);
            $table->string('profile_photo_path')->default('');
            $table->integer('minutes')->default(0);
            $table->boolean('is_online')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('teacher_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id');
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');
            $table->boolean('is_booked')->default(true);
            $table->timestamps();
        });

        Schema::create('slot_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('teacher_slot_id');
            $table->string('channel_name')->nullable();
            $table->integer('deducted_minutes')->default(30);
            $table->integer('actual_duration')->nullable();
            $table->string('status')->default('scheduled');
            $table->decimal('teacher_earnings', 10, 2)->default(0);
            $table->string('student_region')->nullable();
            $table->timestamp('teacher_joined_at')->nullable();
            $table->timestamp('student_joined_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->text('agora_resource_id')->nullable();
            $table->string('agora_sid')->nullable();
            $table->text('recording_url')->nullable();
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('free_minutes_enabled')->default(false);
            $table->integer('free_minutes_amount')->default(0);
            $table->integer('free_minutes_validity_days')->default(7);
            $table->boolean('daily_free_minutes_enabled')->default(false);
            $table->timestamps();
        });

        Schema::create('otp_codes', function (Blueprint $table) {
            $table->id();
            $table->string('email')->index();
            $table->string('purpose', 40)->default('registration');
            $table->string('otp')->nullable();
            $table->string('otp_hash')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_verified')->default(false);
            $table->timestamp('verified_at')->nullable();
            $table->string('registration_token_hash')->nullable();
            $table->timestamp('registration_expires_at')->nullable();
            $table->timestamp('registration_completed_at')->nullable();
            $table->unsignedInteger('attempts')->default(0);
            $table->unsignedInteger('resend_count')->default(0);
            $table->timestamp('last_sent_at')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });

        $this->fakeServiceAccount = [
            'project_id' => 'wartil-ios-test-proj',
            'client_email' => 'firebase-adminsdk@wartil-ios-test-proj.iam.gserviceaccount.com',
            'private_key' => $this->resolveEphemeralRsaPrivateKey(),
            'token_uri' => 'https://oauth2.googleapis.com/token',
        ];
    }

    private function passwordHash(): string
    {
        return self::$cachedPasswordHash ??= Hash::make('Pass12345!');
    }

    private function resolveEphemeralRsaPrivateKey(): string
    {
        if (self::$ephemeralPemKey !== null) {
            return self::$ephemeralPemKey;
        }

        $options = [
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ];

        foreach ([
            dirname(PHP_BINARY).'/extras/ssl/openssl.cnf',
            dirname(PHP_BINARY).'/ssl/openssl.cnf',
            'C:/xampp/php/extras/ssl/openssl.cnf',
            'C:/xampp/apache/conf/openssl.cnf',
        ] as $candidate) {
            if (is_file($candidate)) {
                $options['config'] = $candidate;
                break;
            }
        }

        $rsaKey = openssl_pkey_new($options);
        $this->assertNotFalse($rsaKey);

        $pemPrivateKey = '';
        $this->assertTrue(openssl_pkey_export($rsaKey, $pemPrivateKey, null, $options));

        return self::$ephemeralPemKey = $pemPrivateKey;
    }

    private function enableFakeFcm(): void
    {
        config([
            'fcm.enabled' => true,
            'fcm.credentials' => $this->fakeServiceAccount,
        ]);
        app(FcmService::class)->resetCredentialsCache();
    }

    private function createStudent(string $name, string $email): User
    {
        $country = Country::first() ?? Country::create(['name' => 'مصر', 'code' => 'EG', 'currency_code' => 'EGP', 'region' => 'egypt']);
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'role' => 'student',
            'password' => $this->passwordHash(),
        ]);
        $user->markEmailAsVerified();

        Student::create([
            'user_id' => $user->id,
            'country_id' => $country->id,
            'gender' => 'male',
        ]);

        return $user;
    }

    /**
     * @return array{0: User, 1: Teacher}
     */
    private function createTeacher(string $name, string $email): array
    {
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'email_verified_at' => now(),
            'role' => 'teacher',
            'password' => $this->passwordHash(),
        ]);

        $app = Teacher_application::create([
            'full_name' => $name,
            'email' => $email,
            'status' => 'approved',
        ]);

        $teacher = Teacher::create([
            'user_id' => $user->id,
            'teacher_application_id' => $app->id,
            'is_online' => true,
        ]);

        return [$user, $teacher];
    }

    public function test_student_ios_token_registration_handles_case_aliases_role_alignment_and_auth_inline_registration(): void
    {
        $student = $this->createStudent('طالب آيفون', 'ios.student@wartil.test');
        Sanctum::actingAs($student);

        // 1. Platform casing variations: 'iOS', 'IOS', 'iPhone', 'ipad'
        foreach ([
            ['tok_ios_case_1', 'iOS', 'Student'],
            ['tok_ios_case_2', 'IOS', 'STUDENT'],
            ['tok_ios_case_3', 'iPhone', 'wartil_student'],
            ['tok_ios_case_4', 'ipad', null],
        ] as [$tok, $platform, $appType]) {
            $payload = [
                'token' => $tok,
                'platform' => $platform,
                'locale' => 'ar_EG@calendar=gregorian',
            ];
            if ($appType !== null) {
                $payload['app_type'] = $appType;
            }

            $this->postJson('/api/v1/devices/register', $payload)
                ->assertOk()
                ->assertJsonPath('status', true)
                ->assertJsonPath('data.platform', 'ios')
                ->assertJsonPath('data.app_type', 'student')
                ->assertJsonPath('data.is_active', true);

            $this->assertDatabaseHas('user_device_tokens', [
                'user_id' => $student->id,
                'token' => $tok,
                'platform' => 'ios',
                'app_type' => 'student',
                'is_active' => true,
            ]);
        }

        // 2. Parameter aliases: fcm_token + device_type, device_token + os, registration_token + X-Platform header
        $this->postJson('/api/v1/devices/register', [
            'fcm_token' => 'tok_ios_alias_fcm',
            'device_type' => 'iOS',
            'device_name' => 'iPhone 16 Pro Max',
        ])->assertOk()->assertJsonPath('data.platform', 'ios')->assertJsonPath('data.app_type', 'student');

        $this->postJson('/api/v1/devices/register', [
            'device_token' => 'tok_ios_alias_device',
            'os' => 'IOS',
        ])->assertOk()->assertJsonPath('data.platform', 'ios')->assertJsonPath('data.app_type', 'student');

        $this->withHeaders(['X-Platform' => 'iOS', 'X-App-Type' => 'student'])
            ->postJson('/api/v1/devices/register', [
                'registration_token' => 'tok_ios_alias_header',
            ])->assertOk()->assertJsonPath('data.platform', 'ios')->assertJsonPath('data.app_type', 'student');

        // 3. Auto-heal copy-pasted app_type='teacher' sent by a Student iOS client -> stored canonically as 'student'
        $this->postJson('/api/v1/devices/register', [
            'token' => 'tok_ios_student_wrong_app_type',
            'platform' => 'iOS',
            'app_type' => 'teacher',
        ])->assertOk()->assertJsonPath('data.app_type', 'student');

        $this->assertDatabaseHas('user_device_tokens', [
            'user_id' => $student->id,
            'token' => 'tok_ios_student_wrong_app_type',
            'platform' => 'ios',
            'app_type' => 'student',
            'is_active' => true,
        ]);

        // 4. Inline iOS FCM token registration on POST /api/student/login (zero breaking changes to login response)
        $loginRes = $this->postJson('/api/student/login', [
            'email' => $student->email,
            'password' => 'Pass12345!',
            'fcm_token' => 'tok_ios_inline_login_123',
            'platform' => 'iOS',
            'device_id' => 'iphone-login-uuid',
            'device_name' => 'iPhone 15',
        ])->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonStructure(['status', 'message', 'data' => ['user', 'profile', 'token', 'is_dependent', 'parent_id']]);

        $this->assertNotEmpty($loginRes->json('data.token'));
        $this->assertDatabaseHas('user_device_tokens', [
            'user_id' => $student->id,
            'token' => 'tok_ios_inline_login_123',
            'platform' => 'ios',
            'app_type' => 'student',
            'device_id' => 'iphone-login-uuid',
            'is_active' => true,
        ]);

        // 5. Inline iOS FCM token registration on POST /api/student/register/complete
        $country = Country::first();
        $regEmail = 'new.ios.student@wartil.test';
        $rawRegToken = str_repeat('a', 64);
        OtpCode::create([
            'email' => $regEmail,
            'purpose' => OtpCode::PURPOSE_REGISTRATION,
            'is_verified' => true,
            'verified_at' => now(),
            'registration_token_hash' => hash('sha256', $rawRegToken),
            'registration_expires_at' => now()->addMinutes(30),
        ]);

        Event::fake();
        Notification::fake();

        $regRes = $this->postJson('/api/student/register/complete', [
            'email' => $regEmail,
            'registration_token' => $rawRegToken,
            'name' => 'طالب آيفون جديد',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'privacy_agree' => true,
            'phone' => '01012345678',
            'address' => 'القاهرة، مصر',
            'birth_date' => '2000-05-15',
            'country_id' => $country->id,
            'gender' => 'male',
            'fcm_token' => 'tok_ios_inline_register_456',
            'device_type' => 'iOS',
            'device_id' => 'iphone-reg-uuid',
        ])->assertStatus(201)->assertJsonPath('status', true);

        $newUserId = (int) $regRes->json('data.user.id');
        $this->assertDatabaseHas('user_device_tokens', [
            'user_id' => $newUserId,
            'token' => 'tok_ios_inline_register_456',
            'platform' => 'ios',
            'app_type' => 'student',
            'is_active' => true,
        ]);
    }

    public function test_token_rotation_multi_device_and_cross_account_iphone_switching(): void
    {
        $this->enableFakeFcm();

        $studentA = $this->createStudent('طالب أ', 'stu.a@wartil.test');
        $studentB = $this->createStudent('طالب ب', 'stu.b@wartil.test');
        [$teacherUser] = $this->createTeacher('معلم آيفون', 'tch.switch@wartil.test');

        // 1. Student A registers BOTH an iPhone and an Android device simultaneously -> both active
        Sanctum::actingAs($studentA);
        $this->postJson('/api/v1/devices/register', [
            'token' => 'stuA_iphone_v1',
            'platform' => 'iOS',
            'device_id' => 'iphone-shared-01',
        ])->assertOk();

        $this->postJson('/api/v1/devices/register', [
            'token' => 'stuA_android_v1',
            'platform' => 'Android',
            'device_id' => 'pixel-stuA-01',
        ])->assertOk();

        $this->assertSame(2, UserDeviceToken::where('user_id', $studentA->id)->active()->count());

        // 2. Student A rotates iOS FCM token on same iPhone -> old iOS token deactivated, Android untouched!
        $this->postJson('/api/v1/devices/register', [
            'token' => 'stuA_iphone_v2',
            'platform' => 'ios',
            'device_id' => 'iphone-shared-01',
        ])->assertOk();

        $this->assertDatabaseHas('user_device_tokens', ['token' => 'stuA_iphone_v1', 'is_active' => false]);
        $this->assertDatabaseHas('user_device_tokens', ['token' => 'stuA_iphone_v2', 'is_active' => true]);
        $this->assertDatabaseHas('user_device_tokens', ['token' => 'stuA_android_v1', 'is_active' => true]);

        // Both Student A's active iPhone AND Android receive push notification
        $sentTokens = [];
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'tok-oauth'], 200),
            'https://fcm.googleapis.com/v1/projects/wartil-ios-test-proj/messages:send' => function (HttpClientRequest $req) use (&$sentTokens) {
                $sentTokens[] = $req['message']['token'] ?? null;

                return Http::response(['name' => 'msg-multi-ok'], 200);
            },
        ]);

        $multiSummary = app(NotificationCenterService::class)->notifyUser(
            $studentA,
            'gift_received',
            'هدية جديدة',
            'تم شحن 30 دقيقة مجانية',
            [],
            ['app_type' => UserDeviceToken::APP_STUDENT]
        );
        $this->assertSame(2, $multiSummary['tokens_targeted']);
        $this->assertSame(2, $multiSummary['push_sent']);
        $this->assertEqualsCanonicalizing(['stuA_iphone_v2', 'stuA_android_v1'], $sentTokens);

        // 3. Cross-account switch on SAME physical iPhone (Teacher -> Student B with exact same FCM token)
        Sanctum::actingAs($teacherUser);
        $this->postJson('/api/v1/devices/register', [
            'token' => 'shared_physical_iphone_fcm_tok',
            'platform' => 'ios',
            'device_id' => 'iphone-teacher-to-student',
        ])->assertOk()->assertJsonPath('data.app_type', 'teacher');

        Sanctum::actingAs($studentB);
        $this->postJson('/api/v1/devices/register', [
            'token' => 'shared_physical_iphone_fcm_tok',
            'platform' => 'iOS',
            'device_id' => 'iphone-teacher-to-student',
        ])->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.app_type', 'student')
            ->assertJsonPath('data.is_active', true);

        // Zero duplicate rows; token cleanly belongs to Student B, NOT Teacher
        $this->assertSame(1, UserDeviceToken::where('token', 'shared_physical_iphone_fcm_tok')->count());
        $this->assertDatabaseHas('user_device_tokens', [
            'token' => 'shared_physical_iphone_fcm_tok',
            'user_id' => $studentB->id,
            'app_type' => 'student',
            'is_active' => true,
        ]);
        $this->assertSame(0, UserDeviceToken::where('user_id', $teacherUser->id)->active()->count());

        // 4. Cross-account switch on SAME physical iPhone with ROTATED token (Student A -> Student B on iphone-shared-01)
        $this->postJson('/api/v1/devices/register', [
            'token' => 'stuB_iphone_rotated_new',
            'platform' => 'ios',
            'device_id' => 'iphone-shared-01',
        ])->assertOk();

        // Student A's old iPhone token on iphone-shared-01 is deactivated, while Student A's separate Android device stays active
        $this->assertDatabaseHas('user_device_tokens', ['token' => 'stuA_iphone_v2', 'is_active' => false]);
        $this->assertDatabaseHas('user_device_tokens', ['token' => 'stuA_android_v1', 'is_active' => true]);
        $this->assertDatabaseHas('user_device_tokens', ['token' => 'stuB_iphone_rotated_new', 'user_id' => $studentB->id, 'is_active' => true]);
    }

    public function test_student_ios_push_dispatch_apns_payload_booking_flow_legacy_recovery_and_logout_cleanup(): void
    {
        $this->enableFakeFcm();
        Event::fake();
        Notification::fake();
        Carbon::setTestNow(Carbon::parse('2026-12-30 14:00:00'));

        $student = $this->createStudent('طالب إشعارات آيفون', 'push.ios.stu@wartil.test');
        [$teacherUser, $teacher] = $this->createTeacher('الشيخ طارق', 'push.ios.tch@wartil.test');

        $capturedMessages = [];
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'ios-oauth-tok'], 200),
            'https://fcm.googleapis.com/v1/projects/wartil-ios-test-proj/messages:send' => function (HttpClientRequest $req) use (&$capturedMessages) {
                $msg = $req['message'] ?? [];
                $capturedMessages[] = $msg;

                if (($msg['token'] ?? '') === 'valid_ios_non_token_400') {
                    return Http::response([
                        'error' => [
                            'code' => 400,
                            'message' => 'Invalid APNs payload header format',
                            'status' => 'INVALID_ARGUMENT',
                        ],
                    ], 400);
                }

                return Http::response(['name' => 'projects/wartil-ios-test-proj/messages/ios-ok'], 200);
            },
        ]);

        // 1. Register Student iOS token via API
        Sanctum::actingAs($student);
        $this->postJson('/api/v1/devices/register', [
            'fcm_token' => 'student_ios_live_token_abc123456',
            'platform' => 'iOS',
            'device_id' => 'student-iphone-16',
        ])->assertOk();

        // 2. Trigger real Teacher booking start -> Student iOS receives FCM HTTP v1 push with full APNs alert/sound/mutable-content!
        $slot = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => '2026-12-30',
            'start_time' => '14:00:00',
            'end_time' => '14:30:00',
            'is_booked' => true,
        ]);
        $booking = SlotBooking::create([
            'user_id' => $student->id,
            'teacher_slot_id' => $slot->id,
            'channel_name' => 'booked_ios_push_1',
            'status' => 'scheduled',
        ]);

        $agoraMock = Mockery::mock(AgoraService::class);
        $agoraMock->shouldReceive('generateToken')->andReturn('fake-agora-tok');
        $agoraMock->shouldReceive('acquire')->andReturn('res-1');
        $agoraMock->shouldReceive('start')->andReturn('sid-1');
        $this->app->instance(AgoraService::class, $agoraMock);

        Sanctum::actingAs($teacherUser);
        $this->postJson('/api/teacher/bookings/start', ['call_session_id' => $booking->id])->assertOk();

        $this->assertCount(1, $capturedMessages, 'Student iOS did not receive FCM push when teacher started booked session.');
        $iosMsg = $capturedMessages[0];
        $this->assertSame('student_ios_live_token_abc123456', $iosMsg['token']);
        $this->assertSame('بدأت حصتك الآن 🎥', $iosMsg['notification']['title']);
        $this->assertSame('10', $iosMsg['apns']['headers']['apns-priority']);
        $this->assertSame('alert', $iosMsg['apns']['headers']['apns-push-type']);
        $this->assertSame('بدأت حصتك الآن 🎥', $iosMsg['apns']['payload']['aps']['alert']['title']);
        $this->assertNotEmpty($iosMsg['apns']['payload']['aps']['alert']['body']);
        $this->assertSame('default', $iosMsg['apns']['payload']['aps']['sound']);
        $this->assertSame(1, $iosMsg['apns']['payload']['aps']['badge']);
        $this->assertSame(1, $iosMsg['apns']['payload']['aps']['mutable-content']);
        foreach ($iosMsg['data'] as $val) {
            $this->assertIsString($val);
        }

        // 3. Non-token HTTP 400 error MUST NOT deactivate a valid iOS token
        UserDeviceToken::create([
            'user_id' => $student->id,
            'token' => 'valid_ios_non_token_400',
            'platform' => 'ios',
            'app_type' => 'student',
            'is_active' => true,
        ]);
        app(NotificationCenterService::class)->notifyUser(
            $student,
            'admin_broadcast',
            'إشعار اختباري',
            'محتوى الإشعار',
            [],
            ['app_type' => UserDeviceToken::APP_STUDENT]
        );
        $this->assertDatabaseHas('user_device_tokens', [
            'token' => 'valid_ios_non_token_400',
            'is_active' => true,
        ]);

        // 4. Legacy mislabeled DB row (pre-existing Student iOS token mistakenly saved with app_type='teacher') still gets delivered!
        $legacyStudent = $this->createStudent('طالب قديم', 'legacy.ios@wartil.test');
        DB::table('user_device_tokens')->insert([
            'user_id' => $legacyStudent->id,
            'token' => 'legacy_mislabeled_student_ios_tok',
            'platform' => 'ios',
            'app_type' => 'teacher', // simulated legacy production copy-paste bug
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $recoveredSummary = app(NotificationCenterService::class)->notifyUser(
            $legacyStudent,
            'gift_received',
            'هدية جديدة',
            'تم شحن رصيدك',
            [],
            ['app_type' => UserDeviceToken::APP_STUDENT]
        );
        $this->assertSame(1, $recoveredSummary['tokens_targeted']);
        $this->assertSame(1, $recoveredSummary['push_sent']);

        // 5. Logout (POST /api/student/logout) deactivates Student's iOS tokens so logged-out device receives 0 pushes
        $plainSanctumToken = $student->createToken('auth_token')->plainTextToken;
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$plainSanctumToken)
            ->postJson('/api/student/logout')
            ->assertOk()
            ->assertJsonPath('status', true);

        $this->assertSame(0, UserDeviceToken::where('user_id', $student->id)->active()->count());

        $afterLogout = app(NotificationCenterService::class)->notifyUser(
            $student,
            'admin_broadcast',
            'بعد الخروج',
            'يجب ألا يصل للجهاز المسجل خروجه',
            [],
            ['app_type' => UserDeviceToken::APP_STUDENT]
        );
        $this->assertSame(0, $afterLogout['tokens_targeted']);
        $this->assertSame(0, $afterLogout['push_sent']);

        // 6. Unregister endpoint also accepts fcm_token alias
        Sanctum::actingAs($legacyStudent);
        $this->postJson('/api/v1/devices/unregister', [
            'fcm_token' => 'legacy_mislabeled_student_ios_tok',
        ])->assertOk()->assertJsonPath('data.deactivated_count', 1);
        $this->assertDatabaseHas('user_device_tokens', [
            'token' => 'legacy_mislabeled_student_ios_tok',
            'is_active' => false,
        ]);

        Carbon::setTestNow();
    }

    public function test_zero_regression_across_teacher_ios_teacher_android_student_android_and_student_ios(): void
    {
        $this->enableFakeFcm();

        $student = $this->createStudent('طالب شامل', 'matrix.stu@wartil.test');
        [$teacherUser, $teacher] = $this->createTeacher('معلم شامل', 'matrix.tch@wartil.test');

        // Register all 4 device combinations + Teacher iOS VoIP token
        Sanctum::actingAs($teacherUser);
        $this->postJson('/api/v1/devices/register', [
            'token' => 'matrix_teacher_ios_tok',
            'platform' => 'ios',
            'app_type' => 'teacher',
            'device_id' => 'tch-iphone',
        ])->assertOk()->assertJsonPath('data.platform', 'ios')->assertJsonPath('data.app_type', 'teacher');

        $this->postJson('/api/v1/devices/register', [
            'token' => 'matrix_teacher_android_tok',
            'platform' => 'android',
            'app_type' => 'teacher',
            'device_id' => 'tch-android',
        ])->assertOk()->assertJsonPath('data.platform', 'android')->assertJsonPath('data.app_type', 'teacher');

        $this->postJson('/api/teacher/voip-token', [
            'voip_token' => str_repeat('ab', 32),
            'platform' => 'ios',
        ])->assertOk()->assertJsonPath('status', true);

        Sanctum::actingAs($student);
        $this->postJson('/api/v1/devices/register', [
            'token' => 'matrix_student_ios_tok',
            'platform' => 'iOS',
            'device_id' => 'stu-iphone',
        ])->assertOk()->assertJsonPath('data.platform', 'ios')->assertJsonPath('data.app_type', 'student');

        $this->postJson('/api/v1/devices/register', [
            'token' => 'matrix_student_android_tok',
            'platform' => 'android',
            'device_id' => 'stu-android',
        ])->assertOk()->assertJsonPath('data.platform', 'android')->assertJsonPath('data.app_type', 'student');

        $sentTokens = [];
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'matrix-oauth'], 200),
            'https://fcm.googleapis.com/v1/projects/wartil-ios-test-proj/messages:send' => function (HttpClientRequest $req) use (&$sentTokens) {
                $sentTokens[] = $req['message']['token'] ?? null;

                return Http::response(['name' => 'msg-matrix-ok'], 200);
            },
        ]);

        /** @var NotificationCenterService $center */
        $center = app(NotificationCenterService::class);

        // Dispatch to Teacher (both Teacher iOS + Teacher Android receive push)
        $tRes = $center->notifyUser($teacherUser, 'new_rating', 'تقييم جديد', 'حصلت على تقييم 5 نجوم', [], ['app_type' => UserDeviceToken::APP_TEACHER]);
        $this->assertSame(2, $tRes['tokens_targeted']);
        $this->assertSame(2, $tRes['push_sent']);

        // Dispatch to Student (both Student iOS + Student Android receive push)
        $sRes = $center->notifyUser($student, 'wallet_recharged', 'تم الشحن', 'تمت إضافة الباقة بنجاح', [], ['app_type' => UserDeviceToken::APP_STUDENT]);
        $this->assertSame(2, $sRes['tokens_targeted']);
        $this->assertSame(2, $sRes['push_sent']);

        $this->assertEqualsCanonicalizing([
            'matrix_teacher_ios_tok',
            'matrix_teacher_android_tok',
            'matrix_student_ios_tok',
            'matrix_student_android_tok',
        ], $sentTokens);

        // Android-only call signal still strictly targets ONLY Teacher Android (never Teacher iOS VoIP!)
        $sentTokens = [];
        $callRes = $center->sendAndroidIncomingCall($teacherUser, ['call_id' => '99'], UserDeviceToken::APP_TEACHER);
        $this->assertSame(1, $callRes['tokens_targeted']);
        $this->assertSame(['matrix_teacher_android_tok'], $sentTokens);
    }
}
