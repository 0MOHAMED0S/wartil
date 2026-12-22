<?php

namespace Tests\Feature;

use App\Models\Ad;
use App\Models\AuditLog;
use App\Models\CallSession;
use App\Models\GiftCard;
use App\Models\Order;
use App\Models\Package;
use App\Models\RecitationSession;
use App\Models\Session_student;
use App\Models\SlotBooking;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Teacher_application;
use App\Models\TeacherCategory;
use App\Models\TeacherSlot;
use App\Models\User;
use App\Models\UserDeviceToken;
use App\Models\UserPackage;
use App\Models\WithdrawalRequest;
use App\Services\AgoraService;
use App\Services\ApnsVoipService;
use App\Services\FcmService;
use App\Services\NotificationCenterService;
use App\Services\PrivateCallLifecycleService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

class NotificationFullCoverageTest extends TestCase
{
    private const VALID_CHANNELS = [
        'wartil_general',
        'wartil_bookings',
        'wartil_maqraa',
        'wartil_finance',
        'wartil_calls',
    ];

    private const TINY_PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';

    private static ?string $ephemeralPemKey = null;

    /** @var array{project_id: string, client_email: string, private_key: string, token_uri: string} */
    private array $fakeServiceAccount = [];

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        Event::fake();
        Mail::fake();
        Notification::fake();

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
            '2026_12_20_000002_create_departments_table.php',
            '2026_12_20_000003_create_roles_table.php',
            '2026_12_20_000004_create_role_permissions_table.php',
            '2026_12_20_000005_create_supervisors_table.php',
            '2026_12_20_000006_create_supervisor_roles_table.php',
            '2026_12_20_000007_create_supervisor_permission_overrides_table.php',
            '2026_12_20_000009_create_audit_logs_table.php',
            '2026_12_21_000001_create_user_device_tokens_table.php',
            '2026_12_21_000002_create_notification_reminder_logs_table.php',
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
            $table->boolean('status')->default(true);
            $table->timestamps();
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('country_id')->nullable();
            $table->string('phone')->nullable();
            $table->string('profile_photo_path')->nullable();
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
            $table->string('origin_country')->nullable();
            $table->string('residence_location')->nullable();
            $table->string('qualification')->nullable();
            $table->text('languages')->nullable();
            $table->integer('experience_years')->default(5);
            $table->integer('work_hours')->default(20);
            $table->string('online_experience')->nullable();
            $table->string('tech_skills')->nullable();
            $table->string('internet_quality')->nullable();
            $table->text('ijazas_text')->nullable();
            $table->string('cv_pdf_path')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->string('status')->default('pending');
            $table->timestamps();
        });

        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('teacher_application_id')->nullable();
            $table->foreignId('category_id')->nullable();
            $table->decimal('salary', 8, 2)->default(0);
            $table->decimal('balance', 10, 2)->default(0);
            $table->string('profile_photo_path')->nullable();
            $table->integer('minutes')->default(0);
            $table->boolean('is_online')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('withdrawal_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id');
            $table->decimal('amount', 10, 2);
            $table->integer('minutes_deducted')->default(0);
            $table->string('payment_method')->default('vodafone_cash');
            $table->string('account_number')->default('01012345678');
            $table->string('status')->default('pending');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->integer('base_minutes')->default(60);
            $table->integer('bonus_minutes')->default(0);
            $table->integer('validity_days')->default(30);
            $table->decimal('egypt_price', 10, 2)->default(200);
            $table->decimal('arab_price', 10, 2)->default(400);
            $table->decimal('foreign_price', 10, 2)->default(600);
            $table->decimal('discount_percent', 5, 2)->default(0);
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('user_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('package_id')->nullable();
            $table->integer('remaining_minutes')->default(0);
            $table->timestamp('expires_at')->nullable();
            $table->string('status')->default('active');
            $table->boolean('is_gift')->default(false);
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('package_id');
            $table->foreignId('coupon_id')->nullable();
            $table->decimal('amount', 10, 2)->default(0);
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->string('currency')->default('EGP');
            $table->string('status')->default('pending');
            $table->string('transaction_id')->nullable();
            $table->boolean('is_gift')->default(false);
            $table->timestamps();
        });

        Schema::create('gift_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sender_id');
            $table->foreignId('package_id');
            $table->foreignId('order_id')->nullable();
            $table->string('recipient_name')->nullable();
            $table->string('occasion')->nullable();
            $table->text('message')->nullable();
            $table->integer('minutes')->default(60);
            $table->decimal('price', 10, 2)->default(200);
            $table->string('coupon_code')->unique();
            $table->string('payment_status')->default('paid');
            $table->string('status')->default('available');
            $table->foreignId('claimed_by_user_id')->nullable();
            $table->timestamp('claimed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('teacher_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id');
            $table->date('date');
            $table->string('start_time');
            $table->string('end_time');
            $table->boolean('is_booked')->default(false);
            $table->timestamps();
        });

        Schema::create('slot_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('teacher_slot_id');
            $table->string('channel_name')->nullable();
            $table->string('status')->default('scheduled');
            $table->integer('deducted_minutes')->default(30);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamp('student_joined_at')->nullable();
            $table->timestamp('teacher_joined_at')->nullable();
            $table->timestamps();
        });

        Schema::create('recitation_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('title')->default('حلقة المقرأة');
            $table->text('description')->nullable();
            $table->foreignId('teacher_id');
            $table->timestamp('start_at')->nullable();
            $table->timestamp('end_at')->nullable();
            $table->integer('duration_minutes')->default(60);
            $table->integer('max_participants')->default(20);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('channel_name')->nullable();
            $table->string('status')->default('scheduled');
            $table->timestamp('actual_started_at')->nullable();
            $table->integer('is_teacher_joined')->default(0);
            $table->integer('is_recorded')->default(0);
            $table->text('agora_resource_id')->nullable();
            $table->string('agora_sid')->nullable();
            $table->text('recording_url')->nullable();
            $table->timestamps();
        });

        Schema::create('session_students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recitation_session_id');
            $table->foreignId('user_id');
            $table->timestamp('joined_at')->nullable();
            $table->timestamp('left_at')->nullable();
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
            $table->string('status', 30)->default('initiated');
            $table->text('agora_resource_id')->nullable();
            $table->string('agora_sid')->nullable();
            $table->text('recording_url')->nullable();
            $table->string('student_region')->nullable();
            $table->decimal('teacher_earnings', 8, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('ads', function (Blueprint $table) {
            $table->id();
            $table->string('image');
            $table->string('link')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('teacher_id');
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->unsignedBigInteger('rateable_id');
            $table->string('rateable_type');
            $table->timestamps();
        });

        Schema::create('teacher_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id');
            $table->foreignId('student_id');
            $table->unsignedBigInteger('reportable_id');
            $table->string('reportable_type');
            $table->string('attendance_status');
            $table->string('reception_level')->nullable();
            $table->text('notes')->nullable();
            $table->text('session_content')->nullable();
            $table->text('report')->nullable();
            $table->timestamps();
        });

        $this->fakeServiceAccount = [
            'project_id' => 'wartil-full-qa-proj',
            'client_email' => 'firebase-adminsdk@wartil-full-qa-proj.iam.gserviceaccount.com',
            'private_key' => $this->resolveEphemeralRsaPrivateKey(),
            'token_uri' => 'https://oauth2.googleapis.com/token',
        ];
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        Mockery::close();
        parent::tearDown();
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
        $this->assertNotFalse($rsaKey, 'Failed to generate ephemeral RSA key.');

        $pemPrivateKey = '';
        $exported = openssl_pkey_export($rsaKey, $pemPrivateKey, null, $options);
        $this->assertTrue($exported, 'Failed to export ephemeral RSA key.');

        self::$ephemeralPemKey = $pemPrivateKey;

        return self::$ephemeralPemKey;
    }

    private function enableFakeFcm(): void
    {
        config([
            'fcm.enabled' => true,
            'fcm.credentials' => $this->fakeServiceAccount,
        ]);
        app(FcmService::class)->resetCredentialsCache();
    }

    private function fakeFcmSuccess(): void
    {
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'full-qa-oauth-token',
                'expires_in' => 3600,
            ], 200),
            'https://fcm.googleapis.com/v1/projects/wartil-full-qa-proj/messages:send' => Http::response([
                'name' => 'projects/wartil-full-qa-proj/messages/'.Str::random(10),
            ], 200),
        ]);
    }

    private function createUser(string $name, string $email, string $role = 'student'): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('Pass12345!'),
            'role' => $role,
            'privacy_agree' => true,
        ]);
    }

    private function registerToken(User $user, string $token, string $appType, string $platform = 'android'): UserDeviceToken
    {
        return UserDeviceToken::create([
            'user_id' => $user->id,
            'token' => $token,
            'platform' => $platform,
            'app_type' => $appType,
            'is_active' => true,
            'last_used_at' => now(),
        ]);
    }

    /**
     * Assert every recorded FCM HTTP v1 message has strictly String-cast data values
     * and uses only one of Wartil's 5 valid Android channel_ids.
     */
    private function assertAllRecordedFcmPayloadsAreStrictV1Compliant(): void
    {
        $fcmCalls = Http::recorded(fn (HttpClientRequest $req) => str_contains($req->url(), 'messages:send'))->values();
        $this->assertGreaterThan(0, $fcmCalls->count(), 'Expected at least one outbound FCM HTTP v1 call.');

        foreach ($fcmCalls as [$request]) {
            $message = $request['message'] ?? [];
            $data = $message['data'] ?? [];

            $this->assertIsArray($data);
            foreach ($data as $key => $value) {
                $this->assertIsString($key, 'FCM data key must be string.');
                $this->assertIsString($value, "FCM data value for key [{$key}] must be string (FCM HTTP v1 requirement).");
            }

            if (isset($data['channel_id']) && $data['channel_id'] !== '') {
                $this->assertContains($data['channel_id'], self::VALID_CHANNELS);
            }

            if (isset($message['android']['notification']['channel_id'])) {
                $this->assertContains($message['android']['notification']['channel_id'], self::VALID_CHANNELS);
            }
        }
    }

    public function test_1_device_token_lifecycle_dedup_unregister_and_invalid_token_auto_cleanup(): void
    {
        $this->enableFakeFcm();

        $student = $this->createUser('Device Student', 'dev.stu@wartil.com', 'student');
        $teacher = $this->createUser('Device Teacher', 'dev.tea@wartil.com', 'teacher');

        Sanctum::actingAs($student);

        // Register Android + iOS devices
        $androidTok = 'fcm_full_student_android_1234567890';
        $iosTok = 'fcm_full_student_ios_1234567890';

        $this->postJson('/api/v1/devices/register', [
            'token' => $androidTok,
            'platform' => 'android',
            'app_type' => 'student',
            'device_name' => 'Pixel 9',
        ])->assertOk()->assertJsonPath('status', true);

        // Re-registering same token deduplicates via updateOrCreate (no duplicate row)
        $this->postJson('/api/v1/devices/register', [
            'token' => $androidTok,
            'platform' => 'android',
            'app_type' => 'student',
            'device_name' => 'Pixel 9 Updated',
        ])->assertOk();

        $this->postJson('/api/v1/devices/register', [
            'token' => $iosTok,
            'platform' => 'ios',
            'app_type' => 'student',
            'device_name' => 'iPhone 16',
        ])->assertOk();

        $this->assertSame(2, UserDeviceToken::where('user_id', $student->id)->count());

        // Register teacher Android token
        Sanctum::actingAs($teacher);
        $teacherTok = 'fcm_full_teacher_android_1234567890';
        $this->postJson('/api/v1/devices/register', [
            'token' => $teacherTok,
            'platform' => 'android',
            'app_type' => 'teacher',
        ])->assertOk();

        // Unregister student's iOS device on logout -> stops delivery to that token
        Sanctum::actingAs($student);
        $this->postJson('/api/v1/devices/unregister', ['token' => $iosTok])->assertOk();
        $this->assertFalse(UserDeviceToken::where('token', $iosTok)->value('is_active'));

        // Simulate UNREGISTERED error on student's Android token -> auto-deactivates bad token
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'cleanup-token',
                'expires_in' => 3600,
            ], 200),
            'https://fcm.googleapis.com/v1/projects/wartil-full-qa-proj/messages:send' => Http::response([
                'error' => [
                    'code' => 404,
                    'message' => 'Requested entity was not found.',
                    'status' => 'NOT_FOUND',
                    'details' => [
                        ['@type' => 'type.googleapis.com/google.firebase.fcm.v1.FcmError', 'errorCode' => 'UNREGISTERED'],
                    ],
                ],
            ], 404),
        ]);

        $summary = app(NotificationCenterService::class)->notifyUser(
            $student,
            'admin_broadcast',
            'اختبار التنظيف',
            'اختبار تعطيل التوكن المنتهي'
        );

        // Only the 1 still-active Android token was attempted (unregistered iOS token was skipped)
        $this->assertSame(1, $summary['tokens_targeted']);
        $this->assertSame(0, $summary['push_sent']);
        $this->assertSame(1, $summary['push_failed']);
        $this->assertFalse((bool) UserDeviceToken::where('token', $androidTok)->value('is_active'));
    }

    public function test_2_call_ring_cancel_and_missed_call_lifecycle(): void
    {
        $this->enableFakeFcm();
        $this->fakeFcmSuccess();

        $student = $this->createUser('Caller Ali', 'caller.ali@wartil.com', 'student');
        Student::create(['user_id' => $student->id, 'profile_photo_path' => 'students/ali.jpg']);
        UserPackage::create([
            'user_id' => $student->id,
            'remaining_minutes' => 60,
            'expires_at' => now()->addDays(30),
            'status' => 'active',
        ]);

        $teacherUser = $this->createUser('Sheikh Khaled', 'sheikh.khaled@wartil.com', 'teacher');
        $app = Teacher_application::create([
            'full_name' => 'الشيخ خالد',
            'email' => 'sheikh.khaled@wartil.com',
            'status' => 'approved',
        ]);
        $teacher = Teacher::create([
            'user_id' => $teacherUser->id,
            'teacher_application_id' => $app->id,
            'is_online' => true,
        ]);

        $androidToken = 'fcm_full_call_teacher_android_1234567890';
        $iosToken = 'fcm_full_call_teacher_ios_1234567890';
        $this->registerToken($teacherUser, $androidToken, 'teacher', 'android');
        $this->registerToken($teacherUser, $iosToken, 'teacher', 'ios');

        $agoraMock = Mockery::mock(AgoraService::class);
        $agoraMock->shouldReceive('generateToken')->andReturn('fake-agora-token');
        $agoraMock->shouldReceive('acquire')->andReturn(null);
        $this->app->instance(AgoraService::class, $agoraMock);

        $expectedUuid = 'aaaaaaaa-bbbb-5ccc-8ddd-eeeeeeeeeeee';
        $apnsMock = Mockery::mock(ApnsVoipService::class);
        $apnsMock->shouldReceive('generateCallUuid')->andReturn($expectedUuid);
        $apnsMock->shouldReceive('sendIncomingCallPush')->once()->andReturn(['sent' => 1, 'failed' => 0]);
        $apnsMock->shouldReceive('sendCallEndedPush')->twice()->andReturn(['sent' => 1, 'failed' => 0]);
        $this->app->instance(ApnsVoipService::class, $apnsMock);

        // 1. Start Call -> exact JSON response intact + data-only HIGH priority Android FCM
        Sanctum::actingAs($student);
        $startRes = $this->postJson('/api/student/call/start', ['teacher_id' => $teacher->id]);
        $startRes->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => ['call_id', 'channel_name', 'agora_token', 'uid', 'max_minutes_allowed', 'is_recording'],
            ]);

        $callId = (int) $startRes->json('data.call_id');
        $channelName = (string) $startRes->json('data.channel_name');

        $fcmAfterStart = Http::recorded(fn (HttpClientRequest $req) => str_contains($req->url(), 'messages:send'))->values();
        $this->assertCount(1, $fcmAfterStart);
        $ringMsg = $fcmAfterStart[0][0]['message'];
        $this->assertSame($androidToken, $ringMsg['token']);
        $this->assertArrayNotHasKey('notification', $ringMsg);
        $this->assertSame('HIGH', $ringMsg['android']['priority']);
        $this->assertSame('30s', $ringMsg['android']['ttl']);
        $this->assertSame('incoming_call', $ringMsg['data']['type']);
        $this->assertSame('wartil_calls', $ringMsg['data']['channel_id']);
        $this->assertSame($expectedUuid, $ringMsg['data']['call_uuid']);
        $this->assertSame('Caller Ali', $ringMsg['data']['caller_name']);
        $this->assertSame($channelName, $ringMsg['data']['channel_name']);

        // 2. Cancel Call before answer -> data-only call_ended with matching call_uuid
        $this->postJson("/api/student/call/{$callId}/end")->assertOk();

        $fcmAfterCancel = Http::recorded(fn (HttpClientRequest $req) => str_contains($req->url(), 'messages:send'))->values();
        $this->assertCount(2, $fcmAfterCancel);
        $cancelMsg = $fcmAfterCancel[1][0]['message'];
        $this->assertArrayNotHasKey('notification', $cancelMsg);
        $this->assertSame('call_ended', $cancelMsg['data']['type']);
        $this->assertSame('cancel', $cancelMsg['data']['action']);
        $this->assertSame($expectedUuid, $cancelMsg['data']['call_uuid']);

        // 3. Missed Call timeout -> sends BOTH call_ended signal AND missed_call In-App + FCM Push to teacher
        $missedCall = CallSession::create([
            'student_id' => $student->id,
            'teacher_id' => $teacher->id,
            'channel_name' => 'missed_chan_'.Str::random(6),
            'status' => 'initiated',
            'created_at' => now()->subMinutes(2),
        ]);
        app(PrivateCallLifecycleService::class)->expireIfTimedOut($missedCall);

        $this->assertSame('missed', $missedCall->fresh()->status);
        $missedNotif = DB::table('notifications')
            ->where('notifiable_id', $teacherUser->id)
            ->where('type', NotificationCenterService::IN_APP_NOTIFICATION_CLASS)
            ->first();
        $this->assertNotNull($missedNotif);
        $missedPayload = json_decode((string) $missedNotif->data, true);
        $this->assertSame('missed_call', $missedPayload['type']);
        $this->assertSame('wartil_calls', $missedPayload['channel_id']);
        $this->assertStringContainsString('Caller Ali', $missedPayload['body']);

        $this->assertAllRecordedFcmPayloadsAreStrictV1Compliant();
    }

    public function test_3_booking_full_lifecycle_and_dual_party_scheduled_reminders_without_duplicates(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-22 10:00:00'));

        $this->enableFakeFcm();
        $this->fakeFcmSuccess();

        $student = $this->createUser('Booking Student', 'bk.stu@wartil.com', 'student');
        $teacherUser = $this->createUser('Booking Teacher', 'bk.tea@wartil.com', 'teacher');
        $teacher = Teacher::create(['user_id' => $teacherUser->id]);

        $stuTok = 'fcm_full_bk_student_1234567890';
        $teaTok = 'fcm_full_bk_teacher_1234567890';
        $this->registerToken($student, $stuTok, 'student', 'android');
        $this->registerToken($teacherUser, $teaTok, 'teacher', 'android');

        UserPackage::create([
            'user_id' => $student->id,
            'remaining_minutes' => 120,
            'expires_at' => now()->addDays(30),
            'status' => 'active',
        ]);

        // Slot at 14:00 (4 hours away -> allows booking & cancellation)
        $slotCancel = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => '2026-12-22',
            'start_time' => '14:00:00',
            'end_time' => '14:30:00',
            'is_booked' => false,
        ]);

        // 1. Confirm booking -> BOTH student & teacher notified on wartil_bookings
        Sanctum::actingAs($student);
        $this->postJson('/api/student/book-slot', ['slot_id' => $slotCancel->id])
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonStructure(['status', 'message', 'data' => ['booking', 'call']]);

        // 2. Cancel booking -> BOTH student & teacher notified on wartil_bookings with refund_minutes
        $this->postJson('/api/student/cancel-booking', ['slot_id' => $slotCancel->id])
            ->assertOk()
            ->assertJsonPath('status', true);

        // 3. Scheduled 30m & 5m reminders for a live confirmed booking at 10:30
        $slotRemind = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => '2026-12-22',
            'start_time' => '10:30:00',
            'end_time' => '11:00:00',
            'is_booked' => true,
        ]);
        SlotBooking::create([
            'user_id' => $student->id,
            'teacher_slot_id' => $slotRemind->id,
            'channel_name' => 'bk_remind_30_5',
            'status' => 'scheduled',
            'deducted_minutes' => 30,
        ]);

        // At 10:00 (30m before) -> BOTH receive 30m reminder
        $this->artisan('notifications:send-booking-reminders')->assertExitCode(0);
        $countAfter30m = DB::table('notifications')->count();
        $this->assertSame(6, $countAfter30m); // 2 confirm + 2 cancel + 2 (30m)

        // Immediate re-run -> ZERO duplicates
        $this->artisan('notifications:send-booking-reminders')->assertExitCode(0);
        $this->assertSame($countAfter30m, DB::table('notifications')->count());

        // Travel to 10:25 (5m before) -> BOTH receive 5m reminder
        Carbon::setTestNow(Carbon::parse('2026-12-22 10:25:00'));
        $this->artisan('notifications:send-booking-reminders')->assertExitCode(0);
        $this->assertSame(8, DB::table('notifications')->count()); // +2 (5m)

        // Immediate re-run -> ZERO duplicates
        $this->artisan('notifications:send-booking-reminders')->assertExitCode(0);
        $this->assertSame(8, DB::table('notifications')->count());

        $this->assertAllRecordedFcmPayloadsAreStrictV1Compliant();
    }

    public function test_4_maqraa_15m_reminder_and_live_start_trigger_with_zero_duplicates(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-22 15:00:00'));

        $this->enableFakeFcm();
        $this->fakeFcmSuccess();

        $student = $this->createUser('Maqraa Student', 'mq.stu@wartil.com', 'student');
        $teacherUser = $this->createUser('Maqraa Sheikh', 'mq.tea@wartil.com', 'teacher');
        $teacher = Teacher::create(['user_id' => $teacherUser->id]);

        $stuTok = 'fcm_full_mq_student_1234567890';
        $teaTok = 'fcm_full_mq_teacher_1234567890';
        $this->registerToken($student, $stuTok, 'student', 'android');
        $this->registerToken($teacherUser, $teaTok, 'teacher', 'android');

        $session = RecitationSession::create([
            'title' => 'مقرأة جزء عمّ',
            'teacher_id' => $teacher->id,
            'start_at' => Carbon::parse('2026-12-22 15:15:00'),
            'end_at' => Carbon::parse('2026-12-22 16:15:00'),
            'status' => RecitationSession::STATUS_SCHEDULED,
            'channel_name' => 'maqraa_full_qa_1',
            'is_recorded' => 0,
        ]);
        Session_student::create([
            'recitation_session_id' => $session->id,
            'user_id' => $student->id,
        ]);

        // 1. Travel 15m before start -> sends maqraa_reminder once (zero duplicates on re-run)
        $this->artisan('notifications:send-maqraa-reminders')->assertExitCode(0);
        $this->assertSame(1, DB::table('notifications')->where('notifiable_id', $student->id)->count());
        $this->artisan('notifications:send-maqraa-reminders')->assertExitCode(0);
        $this->assertSame(1, DB::table('notifications')->where('notifiable_id', $student->id)->count());

        // 2. Teacher starts Maqraa live via API -> immediate maqraa_started with channel_name & session_id
        $agoraMock = Mockery::mock(AgoraService::class);
        $agoraMock->shouldReceive('generateToken')->andReturn('fake-maqraa-agora-token');
        $this->app->instance(AgoraService::class, $agoraMock);

        Carbon::setTestNow(Carbon::parse('2026-12-22 15:15:00'));
        Sanctum::actingAs($teacherUser);
        $this->postJson("/api/teacher/sessions/{$session->id}/start")
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonStructure(['status', 'message', 'data' => ['agora_token', 'channel_name', 'uid', 'role', 'is_recording', 'attendees']]);

        // Student now has 2 notifications (15m reminder + maqraa_started)
        $this->assertSame(2, DB::table('notifications')->where('notifiable_id', $student->id)->count());

        Http::assertSent(fn (HttpClientRequest $req) => str_contains($req->url(), 'messages:send')
            && ($req['message']['token'] ?? null) === $stuTok
            && ($req['message']['data']['type'] ?? null) === 'maqraa_started'
            && ($req['message']['data']['session_id'] ?? null) === (string) $session->id
            && ($req['message']['data']['channel_name'] ?? null) === 'maqraa_full_qa_1'
            && ($req['message']['android']['notification']['channel_id'] ?? null) === 'wartil_maqraa');

        // Running scheduled maqraa reminders immediately afterwards MUST NOT duplicate maqraa_started for the student!
        $this->artisan('notifications:send-maqraa-reminders')->assertExitCode(0);
        $this->assertSame(2, DB::table('notifications')->where('notifiable_id', $student->id)->count());

        $this->assertAllRecordedFcmPayloadsAreStrictV1Compliant();
    }

    public function test_5_gifts_admin_and_user_to_user_wallet_recharge_low_balance_and_withdrawals(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-22 18:00:00'));
        config(['xpay.webhook_secret' => 'whsec_full_qa_secret', 'fcm.low_balance_threshold' => 10]);

        $this->enableFakeFcm();
        $this->fakeFcmSuccess();

        $admin = $this->createUser('Owner', 'owner.fin@wartil.com', 'admin');
        $sender = $this->createUser('Sender Ahmad', 'sender.ahmad@wartil.com', 'student');
        $recipient = $this->createUser('Recipient Bilal', 'rec.bilal@wartil.com', 'student');
        $lowStudent = $this->createUser('Low Balance Student', 'low.bal@wartil.com', 'student');
        $teacherUser = $this->createUser('Finance Sheikh', 'fin.sheikh@wartil.com', 'teacher');
        $teacher = Teacher::create(['user_id' => $teacherUser->id, 'balance' => 400, 'minutes' => 200]);

        $senderTok = 'fcm_full_fin_sender_1234567890';
        $recTok = 'fcm_full_fin_recipient_1234567890';
        $lowTok = 'fcm_full_fin_low_1234567890';
        $teaTok = 'fcm_full_fin_teacher_1234567890';
        $this->registerToken($sender, $senderTok, 'student', 'android');
        $this->registerToken($recipient, $recTok, 'student', 'android');
        $this->registerToken($lowStudent, $lowTok, 'student', 'android');
        $this->registerToken($teacherUser, $teaTok, 'teacher', 'android');

        $pkgAdmin = Package::create(['name' => 'باقة الإدارة', 'base_minutes' => 60, 'bonus_minutes' => 15, 'validity_days' => 30]);
        $pkgGift = Package::create(['name' => 'باقة الهدايا', 'base_minutes' => 90, 'bonus_minutes' => 0, 'validity_days' => 30]);

        // 1. Admin Gift -> gift_received on wartil_finance
        $this->actingAs($admin)
            ->post(route('admin.students.gift', $recipient->id), ['package_id' => $pkgAdmin->id])
            ->assertRedirect();

        // 2. User-to-User Gift Claim -> exact JSON response intact + gift_received with sender name on wartil_finance
        GiftCard::create([
            'sender_id' => $sender->id,
            'package_id' => $pkgGift->id,
            'recipient_name' => $recipient->name,
            'occasion' => 'تهنئة',
            'message' => 'بارك الله فيك',
            'minutes' => 90,
            'price' => 300,
            'coupon_code' => 'FULL-QA-GIFT',
            'payment_status' => 'paid',
            'status' => 'available',
        ]);
        Sanctum::actingAs($recipient);
        $this->postJson('/api/gifts/claim', ['coupon_code' => 'FULL-QA-GIFT'])
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.sender_name', 'Sender Ahmad');

        $recipientNotifs = DB::table('notifications')->where('notifiable_id', $recipient->id)->pluck('data')->map(fn ($j) => json_decode((string) $j, true));
        $this->assertTrue($recipientNotifs->contains(fn ($p) => $p['type'] === 'gift_received' && str_contains((string) $p['body'], 'Sender Ahmad') && $p['channel_id'] === 'wartil_finance'));

        // 3. Wallet Recharge via XPay Webhook -> wallet_recharged on wartil_finance
        $order = Order::create([
            'user_id' => $sender->id,
            'package_id' => $pkgGift->id,
            'amount' => 300,
            'currency' => 'EGP',
            'status' => 'pending',
            'is_gift' => false,
        ]);
        $rawBody = json_encode(['data' => ['object' => ['paymentStatus' => 'paid', 'paymentIntentId' => 'pi_full_1', 'metadata' => ['orderId' => (string) $order->id]]]]);
        $sig = hash_hmac('sha256', (string) $rawBody, 'whsec_full_qa_secret');
        $this->call('POST', '/api/student/xpay/callback', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_XPAY_SIGNATURE' => $sig], $rawBody)->assertOk();

        // 4. Low Balance Scheduled Alert (with dedup) -> low_balance on wartil_finance
        UserPackage::create(['user_id' => $lowStudent->id, 'remaining_minutes' => 7, 'expires_at' => now()->addDays(10), 'status' => 'active']);
        $this->artisan('notifications:send-low-balance-alerts')->assertExitCode(0);
        $this->artisan('notifications:send-low-balance-alerts')->assertExitCode(0);
        $this->assertSame(1, DB::table('notifications')->where('notifiable_id', $lowStudent->id)->count());

        // 5. Teacher Withdrawal Approve & Reject -> withdrawal_approved / withdrawal_rejected on wartil_finance
        $w1 = WithdrawalRequest::create(['teacher_id' => $teacher->id, 'amount' => 100, 'minutes_deducted' => 50, 'status' => 'pending']);
        $w2 = WithdrawalRequest::create(['teacher_id' => $teacher->id, 'amount' => 80, 'minutes_deducted' => 40, 'status' => 'pending']);
        $this->actingAs($admin)->put(route('admin.withdrawals.update_status', $w1->id), ['status' => 'approved'])->assertRedirect();
        $this->actingAs($admin)->put(route('admin.withdrawals.update_status', $w2->id), ['status' => 'rejected'])->assertRedirect();

        $teacherFinTypes = DB::table('notifications')->where('notifiable_id', $teacherUser->id)->pluck('data')->map(fn ($j) => json_decode((string) $j, true)['type'])->all();
        $this->assertEqualsCanonicalizing(['withdrawal_approved', 'withdrawal_rejected'], $teacherFinTypes);

        $this->assertAllRecordedFcmPayloadsAreStrictV1Compliant();
    }

    public function test_6_new_ad_publication_admin_broadcasts_and_teacher_onboarding_notifications(): void
    {
        Storage::fake('public');
        $this->enableFakeFcm();
        $this->fakeFcmSuccess();

        $admin = $this->createUser('Owner All', 'owner.all@wartil.com', 'admin');
        $student = $this->createUser('Ad Student', 'ad.stu@wartil.com', 'student');
        $teacherUser = $this->createUser('Ad Teacher', 'ad.tea@wartil.com', 'teacher');

        $stuTok = 'fcm_full_ad_student_1234567890';
        $teaTok = 'fcm_full_ad_teacher_1234567890';
        $this->registerToken($student, $stuTok, 'student', 'android');
        $this->registerToken($teacherUser, $teaTok, 'teacher', 'android');

        // 1. Creating a new active Ad triggers new_ad Rich Push + In-App to students with image_url
        $fakePng = UploadedFile::fake()->createWithContent('banner.png', base64_decode(self::TINY_PNG_BASE64));
        $this->actingAs($admin)
            ->post(route('ads.store'), [
                'image' => $fakePng,
                'link' => 'https://wartil.com/offers/ramadan',
                'notify_users' => '1',
                'notification_title' => 'عرض جديد في ورتّل 📢',
                'notification_body' => 'خصم خاص لفترة محدودة على الباقات.',
            ])
            ->assertRedirect();

        $this->assertSame(1, Ad::count());
        Http::assertSent(fn (HttpClientRequest $req) => str_contains($req->url(), 'messages:send')
            && ($req['message']['token'] ?? null) === $stuTok
            && ($req['message']['data']['type'] ?? null) === 'new_ad'
            && ($req['message']['android']['notification']['channel_id'] ?? null) === 'wartil_general'
            && ! empty($req['message']['notification']['image']));

        // 2. Admin Broadcast to all, students, teachers, specific_user + audit_logs
        $richImg = 'https://wartil.com/images/promo-full.jpg';
        $this->actingAs($admin)->postJson(route('admin.notifications.broadcast'), [
            'audience' => 'all',
            'title' => 'إعلان شامل',
            'body' => 'رسالة لكل المستخدمين.',
            'channel_id' => 'wartil_general',
            'image_url' => $richImg,
            'action_url' => 'wartil://home',
        ])->assertOk()->assertJsonPath('summary.users_targeted', 2);

        $this->actingAs($admin)->postJson(route('admin.notifications.broadcast'), [
            'audience' => 'students',
            'title' => 'إعلان للطلاب',
            'body' => 'للطلاب فقط.',
            'channel_id' => 'wartil_general',
        ])->assertOk()->assertJsonPath('summary.users_targeted', 1);

        $this->actingAs($admin)->postJson(route('admin.notifications.broadcast'), [
            'audience' => 'teachers',
            'title' => 'إعلان للمعلمين',
            'body' => 'للمعلمين فقط.',
            'channel_id' => 'wartil_general',
        ])->assertOk()->assertJsonPath('summary.users_targeted', 1);

        $this->actingAs($admin)->postJson(route('admin.notifications.broadcast'), [
            'audience' => 'specific_user',
            'user_id' => $student->id,
            'title' => 'رسالة فردية',
            'body' => 'خاصة بك.',
            'channel_id' => 'wartil_general',
        ])->assertOk()->assertJsonPath('summary.users_targeted', 1);

        $this->assertSame(4, AuditLog::where('module', 'notifications')->where('action', 'broadcast')->count());

        // 3. Teacher Application Approve & Reject -> teacher_approved & teacher_rejected on wartil_general
        $cat = TeacherCategory::create(['name' => 'الفئة الأولى']);
        $applicantOk = $this->createUser('App Ok', 'ok.app@wartil.com', 'student');
        $applicantNo = $this->createUser('App No', 'no.app@wartil.com', 'student');
        $this->registerToken($applicantOk, 'fcm_full_app_ok_1234567890', 'student', 'android');
        $this->registerToken($applicantNo, 'fcm_full_app_no_1234567890', 'student', 'android');

        $taApprove = Teacher_application::create(['full_name' => 'معلم مقبول', 'email' => 'ok.app@wartil.com', 'status' => 'pending']);
        $taReject = Teacher_application::create(['full_name' => 'معلم مرفوض', 'email' => 'no.app@wartil.com', 'status' => 'pending']);

        $this->actingAs($admin)->post(route('teacher.approve', $taApprove->id), [
            'email' => 'approved.teacher@wartil.com',
            'password' => 'StrongPass123!',
            'category_id' => $cat->id,
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('teacher.reject', $taReject->id), [
            'reason' => 'يرجى إرفاق الإجازة',
        ])->assertRedirect();

        Http::assertSent(fn (HttpClientRequest $req) => str_contains($req->url(), 'messages:send')
            && ($req['message']['data']['type'] ?? null) === 'teacher_approved'
            && ($req['message']['android']['notification']['channel_id'] ?? null) === 'wartil_general');

        Http::assertSent(fn (HttpClientRequest $req) => str_contains($req->url(), 'messages:send')
            && ($req['message']['data']['type'] ?? null) === 'teacher_rejected'
            && ($req['message']['android']['notification']['channel_id'] ?? null) === 'wartil_general');

        $this->assertAllRecordedFcmPayloadsAreStrictV1Compliant();
    }

    public function test_7_proactive_gaps_new_rating_new_report_in_app_apis_and_health_check(): void
    {
        $this->enableFakeFcm();
        $this->fakeFcmSuccess();

        $student = $this->createUser('Rated Student', 'rate.stu@wartil.com', 'student');
        $teacherUser = $this->createUser('Rated Sheikh', 'rate.tea@wartil.com', 'teacher');
        $teacher = Teacher::create(['user_id' => $teacherUser->id]);

        $stuTok = 'fcm_full_proactive_stu_1234567890';
        $teaTok = 'fcm_full_proactive_tea_1234567890';
        $this->registerToken($student, $stuTok, 'student', 'android');
        $this->registerToken($teacherUser, $teaTok, 'teacher', 'android');

        $call = CallSession::create([
            'student_id' => $student->id,
            'teacher_id' => $teacher->id,
            'channel_name' => 'proactive_call_1',
            'status' => 'ended',
            'duration_minutes' => 15,
        ]);

        // 1. Student rates Teacher -> Teacher receives new_rating via FCM + In-App (API response untouched)
        Sanctum::actingAs($student);
        $this->postJson('/api/student/rate-teacher', [
            'teacher_id' => $teacher->id,
            'rating' => 5,
            'comment' => 'معلم ممتاز جزاكم الله خيراً',
            'target_id' => $call->id,
            'target_type' => 'call',
        ])->assertOk()->assertJsonPath('status', true);

        Http::assertSent(fn (HttpClientRequest $req) => str_contains($req->url(), 'messages:send')
            && ($req['message']['token'] ?? null) === $teaTok
            && ($req['message']['data']['type'] ?? null) === 'new_rating'
            && ($req['message']['android']['notification']['channel_id'] ?? null) === 'wartil_general');

        // 2. Teacher submits post-session Report -> Student receives new_report via FCM + In-App (API response untouched)
        Sanctum::actingAs($teacherUser);
        $this->postJson('/api/teacher/reports', [
            'student_id' => $student->id,
            'reportable_id' => $call->id,
            'reportable_type' => 'call',
            'attendance_status' => 'present',
            'reception_level' => 'excellent',
            'notes' => 'أداء ممتاز في أحكام المد',
        ])->assertStatus(201)->assertJsonPath('status', true);

        Http::assertSent(fn (HttpClientRequest $req) => str_contains($req->url(), 'messages:send')
            && ($req['message']['token'] ?? null) === $stuTok
            && ($req['message']['data']['type'] ?? null) === 'new_report'
            && ($req['message']['android']['notification']['channel_id'] ?? null) === 'wartil_general');

        // 3. In-App Notification v1 APIs (index, unread_count, pagination, mark single read, mark all read)
        $center = app(NotificationCenterService::class);
        $extra = $center->notifyUser($student, 'admin_broadcast', 'إشعار ثاني', 'تفاصيل إضافية');

        Sanctum::actingAs($student);
        $listRes = $this->getJson('/api/v1/notifications?per_page=1');
        $listRes->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.unread_count', 2)
            ->assertJsonPath('data.pagination.per_page', 1)
            ->assertJsonPath('data.pagination.total', 2)
            ->assertJsonPath('data.pagination.has_more', true);

        $this->postJson("/api/v1/notifications/{$extra['in_app_id']}/read")
            ->assertOk()
            ->assertJsonPath('data.is_read', true)
            ->assertJsonPath('data.unread_count', 1);

        $this->postJson('/api/v1/notifications/read-all')
            ->assertOk()
            ->assertJsonPath('data.unread_count', 0);

        $this->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonPath('data.unread_count', 0);

        // 4. Safe read-only diagnostic command notifications:health-check succeeds cleanly without sending notifications
        $fcmCountBeforeHealth = Http::recorded(fn (HttpClientRequest $req) => str_contains($req->url(), 'messages:send'))->count();
        $this->artisan('notifications:health-check')
            ->expectsOutputToContain('Wartil Unified Notification System Health Check')
            ->assertExitCode(0);
        $this->assertSame(
            $fcmCountBeforeHealth,
            Http::recorded(fn (HttpClientRequest $req) => str_contains($req->url(), 'messages:send'))->count()
        );

        $this->assertAllRecordedFcmPayloadsAreStrictV1Compliant();
    }
}

