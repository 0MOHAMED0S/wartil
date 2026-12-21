<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserDeviceToken;
use App\Services\FcmService;
use App\Services\NotificationCenterService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NotificationSystemPhase1Test extends TestCase
{
    private static ?string $ephemeralPemKey = null;

    /** @var array{project_id: string, client_email: string, private_key: string, token_uri: string} */
    private array $fakeServiceAccount = [];

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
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

        // Execute real migrations for Sanctum, notifications, and user_device_tokens
        foreach ([
            '2026_01_29_010524_create_personal_access_tokens_table.php',
            '2026_03_04_210531_create_notifications_table.php',
            '2026_12_21_000001_create_user_device_tokens_table.php',
        ] as $migrationFile) {
            $migration = require database_path('migrations/'.$migrationFile);
            $migration->up();
        }

        $this->fakeServiceAccount = [
            'project_id' => 'wartil-test-proj',
            'client_email' => 'firebase-adminsdk@wartil-test-proj.iam.gserviceaccount.com',
            'private_key' => $this->resolveEphemeralRsaPrivateKey(),
            'token_uri' => 'https://oauth2.googleapis.com/token',
        ];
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
        $this->assertNotFalse($rsaKey, 'Failed to generate ephemeral RSA key for FCM OAuth2 test.');

        $pemPrivateKey = '';
        $exported = openssl_pkey_export($rsaKey, $pemPrivateKey, null, $options);
        $this->assertTrue($exported, 'Failed to export ephemeral RSA key to PEM.');

        self::$ephemeralPemKey = $pemPrivateKey;

        return self::$ephemeralPemKey;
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

    private function enableFakeFcm(): void
    {
        config([
            'fcm.enabled' => true,
            'fcm.credentials' => $this->fakeServiceAccount,
        ]);
        app(FcmService::class)->resetCredentialsCache();
    }

    public function test_device_token_register_rotate_reassign_and_unregister_lifecycle(): void
    {
        // 1. Unauthenticated request rejected with 401
        $this->postJson('/api/v1/devices/register', [
            'token' => 'unauth-tok',
            'platform' => 'android',
        ])->assertStatus(401);

        $studentA = $this->createUser('طالب أ', 'student.a@wartil.test', 'student');
        $studentB = $this->createUser('طالب ب', 'student.b@wartil.test', 'student');
        $teacher = $this->createUser('معلم أ', 'teacher.a@wartil.test', 'teacher');

        // 2. Register Android & iOS tokens for Student A
        Sanctum::actingAs($studentA);

        $this->postJson('/api/v1/devices/register', [
            'token' => 'fcm-android-tok-1',
            'platform' => 'android',
            'app_type' => 'student',
            'device_id' => 'dev-samsung-01',
            'device_name' => 'Samsung S24',
            'locale' => 'ar',
        ])
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.platform', 'android')
            ->assertJsonPath('data.app_type', 'student')
            ->assertJsonPath('data.device_id', 'dev-samsung-01')
            ->assertJsonPath('data.is_active', true);

        $this->postJson('/api/v1/devices/register', [
            'token' => 'fcm-ios-tok-1',
            'platform' => 'ios',
            'device_id' => 'dev-iphone-01',
            'device_name' => 'iPhone 15',
            'locale' => 'en',
        ])
            ->assertOk()
            ->assertJsonPath('data.platform', 'ios')
            ->assertJsonPath('data.app_type', 'student');

        // 3. Token rotation on same physical device_id deactivates old token
        $this->postJson('/api/v1/devices/register', [
            'token' => 'fcm-android-tok-2-rotated',
            'platform' => 'android',
            'device_id' => 'dev-samsung-01',
            'device_name' => 'Samsung S24',
        ])->assertOk();

        $this->assertDatabaseHas('user_device_tokens', [
            'user_id' => $studentA->id,
            'token' => 'fcm-android-tok-1',
            'is_active' => false,
        ]);
        $this->assertDatabaseHas('user_device_tokens', [
            'user_id' => $studentA->id,
            'token' => 'fcm-android-tok-2-rotated',
            'is_active' => true,
        ]);

        // 4. Shared phone: Student B logs in and registers the same FCM token -> cleanly reassigned to Student B
        Sanctum::actingAs($studentB);
        $this->postJson('/api/v1/devices/register', [
            'token' => 'fcm-android-tok-2-rotated',
            'platform' => 'android',
            'device_id' => 'dev-samsung-01',
        ])->assertOk();

        $this->assertDatabaseHas('user_device_tokens', [
            'token' => 'fcm-android-tok-2-rotated',
            'user_id' => $studentB->id,
            'is_active' => true,
        ]);
        $this->assertSame(1, UserDeviceToken::where('token', 'fcm-android-tok-2-rotated')->count());

        // 5. Teacher defaults app_type to 'teacher' automatically when omitted
        Sanctum::actingAs($teacher);
        $this->postJson('/api/v1/devices/register', [
            'token' => 'fcm-teacher-tok-1',
            'platform' => 'android',
        ])
            ->assertOk()
            ->assertJsonPath('data.app_type', 'teacher');

        // 6. Unregister on logout deactivates only current user's matching token
        Sanctum::actingAs($studentB);
        $this->postJson('/api/v1/devices/unregister', [
            'token' => 'fcm-android-tok-2-rotated',
        ])
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.deactivated_count', 1);

        $this->assertDatabaseHas('user_device_tokens', [
            'token' => 'fcm-android-tok-2-rotated',
            'is_active' => false,
        ]);
        // Student A's iOS token & Teacher's token remain untouched and active
        $this->assertDatabaseHas('user_device_tokens', [
            'token' => 'fcm-ios-tok-1',
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('user_device_tokens', [
            'token' => 'fcm-teacher-tok-1',
            'is_active' => true,
        ]);
    }

    public function test_unified_notification_center_persists_in_app_and_sends_fcm_v1_payload_with_stringified_data(): void
    {
        $this->enableFakeFcm();

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'fake-google-oauth-bearer-token',
                'expires_in' => 3600,
                'token_type' => 'Bearer',
            ], 200),
            'https://fcm.googleapis.com/v1/projects/wartil-test-proj/messages:send' => Http::response([
                'name' => 'projects/wartil-test-proj/messages/msg-12345',
            ], 200),
        ]);

        $student = $this->createUser('سالم الطالب', 'salem@wartil.test', 'student');
        UserDeviceToken::create([
            'user_id' => $student->id,
            'token' => 'student-active-token-1',
            'platform' => 'android',
            'app_type' => 'student',
            'is_active' => true,
        ]);
        UserDeviceToken::create([
            'user_id' => $student->id,
            'token' => 'student-inactive-token-old',
            'platform' => 'ios',
            'app_type' => 'student',
            'is_active' => false,
        ]);

        /** @var NotificationCenterService $center */
        $center = app(NotificationCenterService::class);
        $summary = $center->notifyUser(
            $student,
            'gift_received',
            'هدية جديدة من ورتّل',
            'تمت إضافة 120 دقيقة مجانية إلى رصيدك!',
            [
                'target_id' => 42,
                'action_url' => '/wallet/gifts/42',
                'minutes' => 120,
                'is_gift' => true,
            ],
            [
                'image_url' => 'https://wartil.com/images/gift-banner.png',
            ]
        );

        $this->assertNotNull($summary['in_app_id']);
        $this->assertSame(1, $summary['tokens_targeted']);
        $this->assertSame(1, $summary['push_sent']);
        $this->assertSame(0, $summary['push_failed']);

        // In-App record persisted accurately in Laravel notifications table
        $inAppRow = DB::table('notifications')->where('id', $summary['in_app_id'])->first();
        $this->assertNotNull($inAppRow);
        $decodedInApp = json_decode((string) $inAppRow->data, true);
        $this->assertSame('gift_received', $decodedInApp['type']);
        $this->assertSame('هدية جديدة من ورتّل', $decodedInApp['title']);
        $this->assertSame('تمت إضافة 120 دقيقة مجانية إلى رصيدك!', $decodedInApp['body']);
        $this->assertSame('تمت إضافة 120 دقيقة مجانية إلى رصيدك!', $decodedInApp['message']);
        $this->assertSame('wartil_finance', $decodedInApp['channel_id']);
        $this->assertSame('https://wartil.com/images/gift-banner.png', $decodedInApp['image_url']);

        // Assert exact FCM HTTP v1 request structure & strict stringified data map
        Http::assertSent(function (HttpClientRequest $req) use ($summary) {
            if ($req->url() !== 'https://fcm.googleapis.com/v1/projects/wartil-test-proj/messages:send') {
                return false;
            }

            $msg = $req['message'] ?? [];
            $data = $msg['data'] ?? [];

            // Every single value in FCM data MUST be a string
            foreach ($data as $val) {
                if (! is_string($val)) {
                    return false;
                }
            }

            return $req->hasHeader('Authorization', 'Bearer fake-google-oauth-bearer-token')
                && ($msg['token'] ?? null) === 'student-active-token-1'
                && ($msg['notification']['title'] ?? null) === 'هدية جديدة من ورتّل'
                && ($msg['notification']['body'] ?? null) === 'تمت إضافة 120 دقيقة مجانية إلى رصيدك!'
                && ($msg['notification']['image'] ?? null) === 'https://wartil.com/images/gift-banner.png'
                && ($data['type'] ?? null) === 'gift_received'
                && ($data['target_id'] ?? null) === '42'
                && ($data['minutes'] ?? null) === '120'
                && ($data['is_gift'] ?? null) === 'true'
                && ($data['notification_id'] ?? null) === $summary['in_app_id']
                && ($data['click_action'] ?? null) === 'FLUTTER_NOTIFICATION_CLICK'
                && ($msg['android']['priority'] ?? null) === 'HIGH'
                && ($msg['android']['notification']['channel_id'] ?? null) === 'wartil_finance'
                && ($msg['android']['notification']['color'] ?? null) === '#1a4d2e'
                && ($msg['apns']['headers']['apns-priority'] ?? null) === '10'
                && ($msg['apns']['headers']['apns-push-type'] ?? null) === 'alert'
                && ($msg['apns']['payload']['aps']['mutable-content'] ?? null) === 1
                && ($msg['apns']['fcm_options']['image'] ?? null) === 'https://wartil.com/images/gift-banner.png';
        });

        // Second notification reuses cached OAuth2 token (no redundant Google OAuth roundtrip)
        $center->notifyUser($student, 'booking_reminder', 'تذكير', 'جلستك بعد 10 دقائق');
        Http::assertSentCount(3); // 1 OAuth + 2 FCM sends
    }

    public function test_android_incoming_call_signal_sends_data_only_high_priority_payload_and_skips_ios(): void
    {
        $this->enableFakeFcm();

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'fake-oauth-tok'], 200),
            'https://fcm.googleapis.com/v1/projects/wartil-test-proj/messages:send' => Http::response(['name' => 'msg-call-1'], 200),
        ]);

        $teacher = $this->createUser('الشيخ عبد الله', 'sheikh@wartil.test', 'teacher');
        UserDeviceToken::create([
            'user_id' => $teacher->id,
            'token' => 'teacher-android-call-tok',
            'platform' => 'android',
            'app_type' => 'teacher',
            'is_active' => true,
        ]);
        UserDeviceToken::create([
            'user_id' => $teacher->id,
            'token' => 'teacher-ios-tok-should-skip',
            'platform' => 'ios',
            'app_type' => 'teacher',
            'is_active' => true,
        ]);

        $res = app(NotificationCenterService::class)->sendAndroidIncomingCall($teacher, [
            'call_id' => 399,
            'student_name' => 'أحمد الطالب',
            'channel_name' => 'wartil_call_399',
        ]);

        $this->assertSame(1, $res['tokens_targeted']);
        $this->assertSame(1, $res['push_sent']);

        Http::assertSent(function (HttpClientRequest $req) {
            if ($req->url() !== 'https://fcm.googleapis.com/v1/projects/wartil-test-proj/messages:send') {
                return false;
            }
            $msg = $req['message'] ?? [];

            return ($msg['token'] ?? null) === 'teacher-android-call-tok'
                && ! array_key_exists('notification', $msg)
                && ($msg['android']['priority'] ?? null) === 'HIGH'
                && ($msg['android']['ttl'] ?? null) === '30s'
                && ($msg['data']['type'] ?? null) === 'incoming_call'
                && ($msg['data']['call_id'] ?? null) === '399'
                && ($msg['data']['student_name'] ?? null) === 'أحمد الطالب';
        });

        Http::assertNotSent(function (HttpClientRequest $req) {
            return ($req['message']['token'] ?? null) === 'teacher-ios-tok-should-skip';
        });
    }

    public function test_fcm_unregistered_and_invalid_argument_errors_automatically_deactivate_stale_tokens(): void
    {
        $this->enableFakeFcm();

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'fake-oauth-tok'], 200),
            'https://fcm.googleapis.com/v1/projects/wartil-test-proj/messages:send' => function (HttpClientRequest $req) {
                $tok = $req['message']['token'] ?? '';
                if ($tok === 'stale-unregistered-tok') {
                    return Http::response([
                        'error' => [
                            'code' => 404,
                            'message' => 'Requested entity was not found.',
                            'status' => 'NOT_FOUND',
                            'details' => [
                                ['@type' => 'type.googleapis.com/google.firebase.fcm.v1.FcmError', 'errorCode' => 'UNREGISTERED'],
                            ],
                        ],
                    ], 404);
                }
                if ($tok === 'malformed-invalid-tok') {
                    return Http::response([
                        'error' => [
                            'code' => 400,
                            'message' => 'The registration token is not a valid FCM registration token',
                            'status' => 'INVALID_ARGUMENT',
                        ],
                    ], 400);
                }

                return Http::response(['name' => 'projects/wartil-test-proj/messages/ok-1'], 200);
            },
        ]);

        $user = $this->createUser('طالب تنظيف الرموز', 'cleanup@wartil.test');
        UserDeviceToken::create(['user_id' => $user->id, 'token' => 'valid-live-tok', 'platform' => 'android', 'app_type' => 'student', 'is_active' => true]);
        UserDeviceToken::create(['user_id' => $user->id, 'token' => 'stale-unregistered-tok', 'platform' => 'android', 'app_type' => 'student', 'is_active' => true]);
        UserDeviceToken::create(['user_id' => $user->id, 'token' => 'malformed-invalid-tok', 'platform' => 'ios', 'app_type' => 'student', 'is_active' => true]);

        $summary = app(NotificationCenterService::class)->notifyUser($user, 'admin_broadcast', 'إعلان هام', 'تحديث جديد');

        $this->assertSame(3, $summary['tokens_targeted']);
        $this->assertSame(1, $summary['push_sent']);
        $this->assertSame(2, $summary['push_failed']);

        $this->assertDatabaseHas('user_device_tokens', ['token' => 'valid-live-tok', 'is_active' => true]);
        $this->assertDatabaseHas('user_device_tokens', ['token' => 'stale-unregistered-tok', 'is_active' => false]);
        $this->assertDatabaseHas('user_device_tokens', ['token' => 'malformed-invalid-tok', 'is_active' => false]);
    }

    public function test_fault_isolation_when_fcm_disabled_missing_credentials_or_server_500_plus_batch_notify(): void
    {
        $user1 = $this->createUser('طالب 1', 'fi1@wartil.test');
        $user2 = $this->createUser('طالب 2', 'fi2@wartil.test');
        UserDeviceToken::create(['user_id' => $user1->id, 'token' => 'fi-tok-1', 'platform' => 'android', 'app_type' => 'student', 'is_active' => true]);
        UserDeviceToken::create(['user_id' => $user2->id, 'token' => 'fi-tok-2', 'platform' => 'ios', 'app_type' => 'student', 'is_active' => true]);

        // Case A: FCM_ENABLED = false -> In-App still persists, zero HTTP calls
        Http::fake();
        config(['fcm.enabled' => false, 'fcm.credentials' => $this->fakeServiceAccount]);
        app(FcmService::class)->resetCredentialsCache();

        $resA = app(NotificationCenterService::class)->notifyUser($user1, 'wallet_recharged', 'تم الشحن', 'تمت إضافة الرصيد بنجاح');
        $this->assertNotNull($resA['in_app_id']);
        $this->assertSame(0, $resA['push_sent']);
        $this->assertSame(0, $resA['push_failed']);
        Http::assertNothingSent();

        // Case B: Missing credentials file with FCM_ENABLED = null -> gracefully auto-disabled
        config(['fcm.enabled' => null, 'fcm.credentials' => null, 'fcm.credentials_path' => 'storage/app/firebase/does-not-exist.json']);
        app(FcmService::class)->resetCredentialsCache();
        $this->assertFalse(app(FcmService::class)->isEnabled());

        $resB = app(NotificationCenterService::class)->notifyUser($user1, 'low_balance', 'تنبيه الرصيد', 'رصيدك أوشك على النفاد');
        $this->assertNotNull($resB['in_app_id']);
        Http::assertNothingSent();

        // Case C: FCM returns HTTP 500 -> In-App still persists, never throws unhandled exception
        $this->enableFakeFcm();
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'fake-oauth-tok'], 200),
            'https://fcm.googleapis.com/v1/projects/wartil-test-proj/messages:send' => Http::response(['error' => ['message' => 'Internal error']], 500),
        ]);

        $resC = app(NotificationCenterService::class)->notifyUser($user1, 'booking_confirmed', 'تم الحجز', 'تم تأكيد حجز جلستك');
        $this->assertNotNull($resC['in_app_id']);
        $this->assertSame(0, $resC['push_sent']);
        $this->assertSame(1, $resC['push_failed']);

        // Case D: Batch notifyUsers persists for all users cleanly
        $batchRes = app(NotificationCenterService::class)->notifyUsers(
            [$user1, $user2],
            'maqraa_started',
            'بدأت المقرأة',
            'انضم الآن إلى جلسة المقرأة الجماعية'
        );
        $this->assertSame(2, $batchRes['users_targeted']);
        $this->assertSame(2, $batchRes['in_app_created']);
        $this->assertSame(2, $batchRes['tokens_targeted']);
    }

    public function test_v1_in_app_notifications_api_pagination_read_all_ownership_and_legacy_compatibility(): void
    {
        config(['fcm.enabled' => false]);
        app(FcmService::class)->resetCredentialsCache();

        $userA = $this->createUser('طالب أ للإشعارات', 'notif.a@wartil.test');
        $userB = $this->createUser('طالب ب للإشعارات', 'notif.b@wartil.test');

        /** @var NotificationCenterService $center */
        $center = app(NotificationCenterService::class);
        $n1 = $center->notifyUser($userA, 'booking_confirmed', 'إشعار 1', 'تفاصيل الإشعار الأول', ['target_id' => 11]);
        $center->notifyUser($userA, 'wallet_recharged', 'إشعار 2', 'تفاصيل الإشعار الثاني', ['target_id' => 22]);
        $center->notifyUser($userA, 'gift_received', 'إشعار 3', 'تفاصيل الإشعار الثالث', ['target_id' => 33]);
        $nOther = $center->notifyUser($userB, 'admin_broadcast', 'إشعار ب', 'تفاصيل خاصة بالمستخدم ب');

        // 1. Paginated GET /api/v1/notifications + accurate unread_count
        Sanctum::actingAs($userA);
        $this->getJson('/api/v1/notifications?per_page=2')
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.unread_count', 3)
            ->assertJsonCount(2, 'data.notifications')
            ->assertJsonPath('data.pagination.total', 3)
            ->assertJsonPath('data.pagination.has_more', true);

        // 2. Legacy GET /api/notifications remains 100% compatible and reads the same records
        $this->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.unread_count', 3);

        // 3. Mark single notification as read -> unread_count decrements to 2
        $this->postJson('/api/v1/notifications/'.$n1['in_app_id'].'/read')
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.notification_id', $n1['in_app_id'])
            ->assertJsonPath('data.is_read', true)
            ->assertJsonPath('data.unread_count', 2);

        // 4. Ownership protection: User A CANNOT mark User B's notification as read (404)
        $this->postJson('/api/v1/notifications/'.$nOther['in_app_id'].'/read')
            ->assertStatus(404)
            ->assertJsonPath('status', false);
        $this->assertNull(DB::table('notifications')->where('id', $nOther['in_app_id'])->value('read_at'));

        // 5. Mark all as read for User A -> unread_count becomes 0 while User B stays unread
        $this->postJson('/api/v1/notifications/read-all')
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.marked_count', 2)
            ->assertJsonPath('data.unread_count', 0);

        $this->assertSame(0, $userA->unreadNotifications()->count());
        $this->assertSame(1, $userB->unreadNotifications()->count());
    }
}
