<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Country;
use App\Models\Department;
use App\Models\GiftCard;
use App\Models\Order;
use App\Models\Package;
use App\Models\Role;
use App\Models\RolePermission;
use App\Models\SlotBooking;
use App\Models\Student;
use App\Models\Supervisor;
use App\Models\Teacher;
use App\Models\Teacher_application;
use App\Models\TeacherCategory;
use App\Models\TeacherSlot;
use App\Models\User;
use App\Models\UserDeviceToken;
use App\Models\UserPackage;
use App\Models\WithdrawalRequest;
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
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NotificationSystemPhase2Test extends TestCase
{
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
            $table->string('phone_code')->nullable();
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
            $table->string('gender')->nullable()->default('male');
            $table->string('profile_photo_path')->nullable();
            $table->date('birth_date')->nullable();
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
            $table->boolean('is_online')->default(false);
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
            $table->timestamps();
        });

        $this->fakeServiceAccount = [
            'project_id' => 'wartil-phase2-proj',
            'client_email' => 'firebase-adminsdk@wartil-phase2-proj.iam.gserviceaccount.com',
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
                'access_token' => 'phase2-oauth-token',
                'expires_in' => 3600,
            ], 200),
            'https://fcm.googleapis.com/v1/projects/wartil-phase2-proj/messages:send' => Http::response([
                'name' => 'projects/wartil-phase2-proj/messages/'.Str::random(10),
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

    private function registerToken(User $user, string $token, string $appType = 'student', string $platform = 'android'): UserDeviceToken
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

    private function createSupervisorWithPermissions(array $permissions): User
    {
        $dept = Department::create([
            'name' => 'Operations '.Str::random(4),
            'slug' => 'ops-'.Str::random(6),
            'is_active' => true,
        ]);

        $role = Role::create([
            'name' => 'Role '.Str::random(4),
            'slug' => 'role-'.Str::random(6),
            'department_id' => $dept->id,
            'is_active' => true,
            'default_scope' => 'all',
        ]);

        foreach ($permissions as [$module, $action]) {
            RolePermission::create([
                'role_id' => $role->id,
                'module' => $module,
                'action' => $action,
            ]);
        }

        $supUser = $this->createUser('Supervisor Tester', 'sup.'.Str::random(5).'@wartil.com', 'supervisor');
        $supervisor = Supervisor::create([
            'user_id' => $supUser->id,
            'department_id' => $dept->id,
            'status' => 'active',
            'data_scope' => 'all',
        ]);
        $supervisor->roles()->attach($role->id);

        return $supUser;
    }

    public function test_withdrawal_approve_and_reject_trigger_unified_in_app_and_fcm_push(): void
    {
        $this->enableFakeFcm();
        $this->fakeFcmSuccess();

        $admin = $this->createUser('Owner', 'owner@wartil.com', 'admin');
        $teacherUser = $this->createUser('Sheikh Tariq', 'tariq@wartil.com', 'teacher');
        $teacher = Teacher::create([
            'user_id' => $teacherUser->id,
            'balance' => 500,
            'minutes' => 300,
        ]);
        $teacherToken = 'fcm_teacher_withdraw_token_1234567890';
        $this->registerToken($teacherUser, $teacherToken, 'teacher', 'android');

        $wApprove = WithdrawalRequest::create([
            'teacher_id' => $teacher->id,
            'amount' => 250.00,
            'minutes_deducted' => 150,
            'status' => 'pending',
            'notes' => 'تم التحويل',
        ]);
        $wReject = WithdrawalRequest::create([
            'teacher_id' => $teacher->id,
            'amount' => 120.00,
            'minutes_deducted' => 60,
            'status' => 'pending',
            'notes' => 'رقم محفظة غير صحيح',
        ]);

        // 1. Approve withdrawal
        $this->actingAs($admin)
            ->put(route('admin.withdrawals.update_status', $wApprove->id), ['status' => 'approved'])
            ->assertRedirect();

        $this->assertSame('approved', $wApprove->fresh()->status);

        // 2. Reject withdrawal
        $this->actingAs($admin)
            ->put(route('admin.withdrawals.update_status', $wReject->id), ['status' => 'rejected'])
            ->assertRedirect();

        $this->assertSame('rejected', $wReject->fresh()->status);
        $this->assertEquals(620.00, (float) $teacher->fresh()->balance);

        // Verify exact In-App rows (1 per action, no duplicates)
        $rows = DB::table('notifications')
            ->where('notifiable_id', $teacherUser->id)
            ->where('type', NotificationCenterService::IN_APP_NOTIFICATION_CLASS)
            ->orderBy('created_at')
            ->get();

        $this->assertCount(2, $rows);
        $payloads = $rows->map(fn ($r) => json_decode((string) $r->data, true))->all();
        $types = array_column($payloads, 'type');
        $this->assertContains('withdrawal_approved', $types);
        $this->assertContains('withdrawal_rejected', $types);

        foreach ($payloads as $p) {
            $this->assertSame('wartil_finance', $p['channel_id']);
        }

        // Verify FCM HTTP v1 requests dispatched to teacher token
        $fcmCalls = Http::recorded(fn (HttpClientRequest $req) => str_contains($req->url(), 'messages:send'));
        $this->assertCount(2, $fcmCalls);
        $sentTypes = collect($fcmCalls)->map(fn ($pair) => $pair[0]['message']['data']['type'] ?? null)->all();
        $this->assertEqualsCanonicalizing(['withdrawal_approved', 'withdrawal_rejected'], $sentTypes);
        foreach ($fcmCalls as [$req]) {
            $this->assertSame($teacherToken, $req['message']['token']);
            $this->assertSame('wartil_finance', $req['message']['android']['notification']['channel_id']);
        }
    }

    public function test_teacher_application_approve_and_reject_trigger_in_app_and_fcm_push(): void
    {
        $this->enableFakeFcm();
        $this->fakeFcmSuccess();

        $admin = $this->createUser('Owner', 'owner2@wartil.com', 'admin');
        $category = TeacherCategory::create([
            'name' => 'الفئة الأولى',
            'egypt_rate' => 100,
            'arab_rate' => 125,
            'foreign_rate' => 150,
        ]);

        // Pre-existing applicant user (e.g., student applying to become teacher) with active device token
        $existingApplicant = $this->createUser('Applicant Approved', 'applicant.ok@wartil.com', 'student');
        $applicantToken = 'fcm_applicant_ok_token_1234567890';
        $this->registerToken($existingApplicant, $applicantToken, 'student', 'android');

        $appApprove = Teacher_application::create([
            'full_name' => 'الشيخ محمود حسن',
            'email' => 'applicant.ok@wartil.com',
            'phone' => '01099998888',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->post(route('teacher.approve', $appApprove->id), [
                'email' => 'sheikh.mahmoud@wartil.com',
                'password' => 'StrongPass123!',
                'category_id' => $category->id,
            ])
            ->assertRedirect();

        $this->assertSame('approved', $appApprove->fresh()->status);

        $newTeacherUser = User::where('email', 'sheikh.mahmoud@wartil.com')->firstOrFail();
        $newTeacherNotif = DB::table('notifications')
            ->where('notifiable_id', $newTeacherUser->id)
            ->where('type', NotificationCenterService::IN_APP_NOTIFICATION_CLASS)
            ->first();
        $this->assertNotNull($newTeacherNotif);
        $this->assertSame('teacher_approved', json_decode((string) $newTeacherNotif->data, true)['type']);

        // Pre-existing applicant also receives teacher_approved In-App + FCM Push
        Http::assertSent(function (HttpClientRequest $req) use ($applicantToken) {
            return str_contains($req->url(), 'messages:send')
                && ($req['message']['token'] ?? null) === $applicantToken
                && ($req['message']['data']['type'] ?? null) === 'teacher_approved'
                && ($req['message']['android']['notification']['channel_id'] ?? null) === 'wartil_general';
        });

        // Reject flow for an applicant with an existing user & active device token
        $rejectedUser = $this->createUser('Applicant Rejected', 'applicant.no@wartil.com', 'student');
        $rejectedToken = 'fcm_applicant_reject_token_1234567890';
        $this->registerToken($rejectedUser, $rejectedToken, 'student', 'ios');

        $appReject = Teacher_application::create([
            'full_name' => 'متقدم آخر',
            'email' => 'applicant.no@wartil.com',
            'phone' => '01088887777',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->post(route('teacher.reject', $appReject->id), ['reason' => 'نقص في الإجازات المطلوبة'])
            ->assertRedirect();

        $this->assertSame('rejected', $appReject->fresh()->status);

        $rejectedNotif = DB::table('notifications')
            ->where('notifiable_id', $rejectedUser->id)
            ->where('type', NotificationCenterService::IN_APP_NOTIFICATION_CLASS)
            ->first();
        $this->assertNotNull($rejectedNotif);
        $rejectedPayload = json_decode((string) $rejectedNotif->data, true);
        $this->assertSame('teacher_rejected', $rejectedPayload['type']);
        $this->assertStringContainsString('نقص في الإجازات المطلوبة', $rejectedPayload['body']);

        Http::assertSent(function (HttpClientRequest $req) use ($rejectedToken) {
            return str_contains($req->url(), 'messages:send')
                && ($req['message']['token'] ?? null) === $rejectedToken
                && ($req['message']['data']['type'] ?? null) === 'teacher_rejected';
        });

        // Rejecting an applicant without any User account must succeed cleanly without throwing
        $appNoUser = Teacher_application::create([
            'full_name' => 'متقدم خارجي',
            'email' => 'external.no.account@example.com',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->post(route('teacher.reject', $appNoUser->id))
            ->assertRedirect();
        $this->assertSame('rejected', $appNoUser->fresh()->status);
    }

    public function test_student_gift_minutes_and_gift_card_claim_trigger_gift_received_notifications(): void
    {
        $this->enableFakeFcm();
        $this->fakeFcmSuccess();

        $admin = $this->createUser('Owner', 'owner3@wartil.com', 'admin');
        $student = $this->createUser('Youssef Student', 'youssef@wartil.com', 'student');
        $studentToken = 'fcm_student_gift_token_1234567890';
        $this->registerToken($student, $studentToken, 'student', 'android');

        $package = Package::create([
            'name' => 'باقة البشائر',
            'base_minutes' => 90,
            'bonus_minutes' => 30,
            'validity_days' => 30,
            'egypt_price' => 300,
        ]);

        // 1. Admin gifts package to student
        $this->actingAs($admin)
            ->post(route('admin.students.gift', $student->id), ['package_id' => $package->id])
            ->assertRedirect();

        $giftNotif = DB::table('notifications')
            ->where('notifiable_id', $student->id)
            ->where('type', NotificationCenterService::IN_APP_NOTIFICATION_CLASS)
            ->first();

        $this->assertNotNull($giftNotif);
        $giftPayload = json_decode((string) $giftNotif->data, true);
        $this->assertSame('gift_received', $giftPayload['type']);
        $this->assertSame('wartil_finance', $giftPayload['channel_id']);
        $this->assertStringContainsString('120', $giftPayload['body']);

        Http::assertSent(function (HttpClientRequest $req) use ($studentToken) {
            return str_contains($req->url(), 'messages:send')
                && ($req['message']['token'] ?? null) === $studentToken
                && ($req['message']['data']['type'] ?? null) === 'gift_received'
                && ($req['message']['android']['notification']['channel_id'] ?? null) === 'wartil_finance';
        });

        // 2. Gift card claim by another student
        $recipient = $this->createUser('Recipient Student', 'recipient@wartil.com', 'student');
        $recipientToken = 'fcm_recipient_gift_card_token_1234567890';
        $this->registerToken($recipient, $recipientToken, 'student', 'android');

        $giftPackage2 = Package::create([
            'name' => 'باقة الهدية',
            'base_minutes' => 60,
            'bonus_minutes' => 0,
            'validity_days' => 30,
        ]);

        $giftCard = GiftCard::create([
            'sender_id' => $student->id,
            'package_id' => $giftPackage2->id,
            'recipient_name' => $recipient->name,
            'occasion' => 'نجاح',
            'message' => 'مبارك لك',
            'minutes' => 60,
            'price' => 200,
            'coupon_code' => 'GIFT-UNIT-2026',
            'payment_status' => 'paid',
            'status' => 'available',
        ]);

        Sanctum::actingAs($recipient);
        $this->postJson('/api/gifts/claim', ['coupon_code' => 'GIFT-UNIT-2026'])
            ->assertOk()
            ->assertJsonPath('status', true);

        Http::assertSent(function (HttpClientRequest $req) use ($recipientToken) {
            return str_contains($req->url(), 'messages:send')
                && ($req['message']['token'] ?? null) === $recipientToken
                && ($req['message']['data']['type'] ?? null) === 'gift_received';
        });
    }

    public function test_xpay_order_confirmation_triggers_wallet_recharged_in_app_and_fcm_push(): void
    {
        $this->enableFakeFcm();
        $this->fakeFcmSuccess();

        config(['xpay.webhook_secret' => 'whsec_phase2_test_secret']);

        $student = $this->createUser('Recharge Student', 'recharge@wartil.com', 'student');
        $studentToken = 'fcm_student_recharge_token_1234567890';
        $this->registerToken($student, $studentToken, 'student', 'android');

        $package = Package::create([
            'name' => 'باقة الإتقان',
            'base_minutes' => 150,
            'bonus_minutes' => 30,
            'validity_days' => 45,
        ]);

        $order = Order::create([
            'user_id' => $student->id,
            'package_id' => $package->id,
            'amount' => 450,
            'currency' => 'EGP',
            'status' => 'pending',
            'is_gift' => false,
        ]);

        $webhookPayload = [
            'data' => [
                'object' => [
                    'paymentStatus' => 'paid',
                    'paymentIntentId' => 'pi_phase2_001',
                    'metadata' => [
                        'orderId' => (string) $order->id,
                    ],
                ],
            ],
        ];
        $rawBody = json_encode($webhookPayload);
        $signature = hash_hmac('sha256', (string) $rawBody, 'whsec_phase2_test_secret');

        $this->call(
            'POST',
            '/api/student/xpay/callback',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_XPAY_SIGNATURE' => $signature,
            ],
            $rawBody
        )->assertOk();

        $this->assertSame('paid', $order->fresh()->status);

        $notif = DB::table('notifications')
            ->where('notifiable_id', $student->id)
            ->where('type', NotificationCenterService::IN_APP_NOTIFICATION_CLASS)
            ->first();

        $this->assertNotNull($notif);
        $payload = json_decode((string) $notif->data, true);
        $this->assertSame('wallet_recharged', $payload['type']);
        $this->assertSame('wartil_finance', $payload['channel_id']);
        $this->assertStringContainsString('180', $payload['body']);

        Http::assertSent(function (HttpClientRequest $req) use ($studentToken) {
            return str_contains($req->url(), 'messages:send')
                && ($req['message']['token'] ?? null) === $studentToken
                && ($req['message']['data']['type'] ?? null) === 'wallet_recharged'
                && ($req['message']['android']['notification']['channel_id'] ?? null) === 'wartil_finance';
        });
    }

    public function test_booking_confirmed_and_cancelled_notify_both_student_and_teacher_without_api_regression(): void
    {
        $this->enableFakeFcm();
        $this->fakeFcmSuccess();

        $student = $this->createUser('Booking Student', 'book.student@wartil.com', 'student');
        $teacherUser = $this->createUser('Booking Teacher', 'book.teacher@wartil.com', 'teacher');
        $teacher = Teacher::create(['user_id' => $teacherUser->id, 'balance' => 0, 'minutes' => 0]);

        $studentToken = 'fcm_booking_student_token_1234567890';
        $teacherToken = 'fcm_booking_teacher_token_1234567890';
        $this->registerToken($student, $studentToken, 'student', 'android');
        $this->registerToken($teacherUser, $teacherToken, 'teacher', 'ios');

        UserPackage::create([
            'user_id' => $student->id,
            'remaining_minutes' => 120,
            'expires_at' => now()->addDays(30),
            'status' => 'active',
        ]);

        $slotDate = Carbon::now()->addDays(2)->format('Y-m-d');
        $slot1 = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => $slotDate,
            'start_time' => '15:00:00',
            'end_time' => '15:30:00',
            'is_booked' => false,
        ]);

        // 1. Book slot -> both student & teacher receive booking_confirmed
        Sanctum::actingAs($student);
        $this->postJson('/api/student/book-slot', ['slot_id' => $slot1->id])
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonStructure(['status', 'message', 'data' => ['booking', 'call']]);

        Http::assertSent(fn (HttpClientRequest $req) => str_contains($req->url(), 'messages:send')
            && ($req['message']['token'] ?? null) === $studentToken
            && ($req['message']['data']['type'] ?? null) === 'booking_confirmed'
            && ($req['message']['android']['notification']['channel_id'] ?? null) === 'wartil_bookings');

        Http::assertSent(fn (HttpClientRequest $req) => str_contains($req->url(), 'messages:send')
            && ($req['message']['token'] ?? null) === $teacherToken
            && ($req['message']['data']['type'] ?? null) === 'booking_confirmed');

        // 2. Student cancels booking -> both student & teacher receive booking_cancelled
        $this->postJson('/api/student/cancel-booking', ['slot_id' => $slot1->id])
            ->assertOk()
            ->assertJsonPath('status', true);

        Http::assertSent(fn (HttpClientRequest $req) => str_contains($req->url(), 'messages:send')
            && ($req['message']['token'] ?? null) === $studentToken
            && ($req['message']['data']['type'] ?? null) === 'booking_cancelled');

        Http::assertSent(fn (HttpClientRequest $req) => str_contains($req->url(), 'messages:send')
            && ($req['message']['token'] ?? null) === $teacherToken
            && ($req['message']['data']['type'] ?? null) === 'booking_cancelled');

        // 3. Teacher cancels a booked slot -> both student & teacher receive booking_cancelled
        $slot2 = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => $slotDate,
            'start_time' => '17:00:00',
            'end_time' => '17:30:00',
            'is_booked' => true,
        ]);
        SlotBooking::create([
            'user_id' => $student->id,
            'teacher_slot_id' => $slot2->id,
            'channel_name' => 'slot_test_2',
            'status' => 'scheduled',
            'deducted_minutes' => 30,
        ]);

        Sanctum::actingAs($teacherUser);
        $this->postJson('/api/teacher/slots/cancel', ['slot_id' => $slot2->id])
            ->assertOk()
            ->assertJsonPath('status', true);

        // Verify In-App counts: student got 1 confirm + 2 cancel = 3; teacher got 1 confirm + 2 cancel = 3
        $this->assertSame(3, DB::table('notifications')
            ->where('notifiable_id', $student->id)
            ->where('type', NotificationCenterService::IN_APP_NOTIFICATION_CLASS)
            ->count());
        $this->assertSame(3, DB::table('notifications')
            ->where('notifiable_id', $teacherUser->id)
            ->where('type', NotificationCenterService::IN_APP_NOTIFICATION_CLASS)
            ->count());
    }

    public function test_admin_broadcast_students_with_rich_image_excludes_teachers_and_logs_audit(): void
    {
        $this->enableFakeFcm();
        $this->fakeFcmSuccess();

        $admin = $this->createUser('Owner Admin', 'owner.bc@wartil.com', 'admin');
        $studentA = $this->createUser('Student A', 'stu.a@wartil.com', 'student');
        $studentB = $this->createUser('Student B', 'stu.b@wartil.com', 'student');
        $teacher = $this->createUser('Teacher X', 'teach.x@wartil.com', 'teacher');

        $stuTokenA = 'fcm_bc_student_a_1234567890';
        $stuTokenB = 'fcm_bc_student_b_1234567890';
        $teacherToken = 'fcm_bc_teacher_x_1234567890';
        $this->registerToken($studentA, $stuTokenA, 'student', 'android');
        $this->registerToken($studentB, $stuTokenB, 'student', 'ios');
        $this->registerToken($teacher, $teacherToken, 'teacher', 'android');

        // Confirm Executive Broadcast UI renders cleanly for Owner
        $this->actingAs($admin)
            ->get(route('admin.notifications.index'))
            ->assertOk()
            ->assertSee('مركز الإشعارات والبث الجماعي')
            ->assertSee('broadcastForm');

        $richImage = 'https://wartil.com/images/ramadan-offer.jpg';

        $response = $this->actingAs($admin)
            ->postJson(route('admin.notifications.broadcast'), [
                'audience' => 'students',
                'title' => 'عرض رمضان الحصري 🌙',
                'body' => 'احصل على خصم 25% على جميع الباقات هذا الأسبوع.',
                'channel_id' => 'wartil_finance',
                'image_url' => $richImage,
                'action_url' => 'wartil://packages',
            ]);

        $response->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('summary.users_targeted', 2)
            ->assertJsonPath('summary.in_app_created', 2)
            ->assertJsonPath('summary.tokens_targeted', 2)
            ->assertJsonPath('summary.push_sent', 2)
            ->assertJsonPath('summary.push_failed', 0);

        // Students got In-App rows; teacher got 0
        $this->assertSame(1, DB::table('notifications')->where('notifiable_id', $studentA->id)->count());
        $this->assertSame(1, DB::table('notifications')->where('notifiable_id', $studentB->id)->count());
        $this->assertSame(0, DB::table('notifications')->where('notifiable_id', $teacher->id)->count());

        // FCM sent ONLY to student tokens with Rich Image & channel_id
        $fcmCalls = Http::recorded(fn (HttpClientRequest $req) => str_contains($req->url(), 'messages:send'));
        $this->assertCount(2, $fcmCalls);
        $sentTokens = collect($fcmCalls)->map(fn ($pair) => $pair[0]['message']['token'])->all();
        $this->assertEqualsCanonicalizing([$stuTokenA, $stuTokenB], $sentTokens);
        $this->assertNotContains($teacherToken, $sentTokens);

        foreach ($fcmCalls as [$req]) {
            $this->assertSame($richImage, $req['message']['notification']['image']);
            $this->assertSame('wartil_finance', $req['message']['android']['notification']['channel_id']);
            $this->assertSame('wartil://packages', $req['message']['data']['action_url']);
        }

        // Audit Log entry recorded accurately
        $audit = AuditLog::where('module', 'notifications')->where('action', 'broadcast')->latest('id')->first();
        $this->assertNotNull($audit);
        $this->assertSame('students', $audit->new_values['audience']);
        $this->assertSame(2, $audit->new_values['users_targeted']);
        $this->assertSame(2, $audit->new_values['push_sent']);
    }

    public function test_admin_broadcast_country_and_specific_user_targeting(): void
    {
        $this->enableFakeFcm();
        $this->fakeFcmSuccess();

        $admin = $this->createUser('Owner Geo', 'owner.geo@wartil.com', 'admin');
        $egypt = Country::create(['name' => 'مصر', 'code' => 'EG', 'currency_code' => 'EGP', 'currency_name' => 'جنيه']);
        $saudi = Country::create(['name' => 'السعودية', 'code' => 'SA', 'currency_code' => 'SAR', 'currency_name' => 'ريال']);

        $egStudent = $this->createUser('EG Student', 'eg.stu@wartil.com', 'student');
        Student::create(['user_id' => $egStudent->id, 'country_id' => $egypt->id]);
        $egToken = 'fcm_eg_student_token_1234567890';
        $this->registerToken($egStudent, $egToken, 'student', 'android');

        $saStudent = $this->createUser('SA Student', 'sa.stu@wartil.com', 'student');
        Student::create(['user_id' => $saStudent->id, 'country_id' => $saudi->id]);
        $saToken = 'fcm_sa_student_token_1234567890';
        $this->registerToken($saStudent, $saToken, 'student', 'android');

        // 1. Country targeting: Egypt only
        $this->actingAs($admin)
            ->postJson(route('admin.notifications.broadcast'), [
                'audience' => 'country',
                'country_id' => $egypt->id,
                'title' => 'تحية لأهل مصر',
                'body' => 'باقات جديدة متاحة بأسعار مخصصة لمصر.',
                'channel_id' => 'wartil_general',
            ])
            ->assertOk()
            ->assertJsonPath('summary.users_targeted', 1)
            ->assertJsonPath('summary.push_sent', 1);

        $this->assertSame(1, DB::table('notifications')->where('notifiable_id', $egStudent->id)->count());
        $this->assertSame(0, DB::table('notifications')->where('notifiable_id', $saStudent->id)->count());

        // 2. Specific User targeting: SA Student only
        $this->actingAs($admin)
            ->postJson(route('admin.notifications.broadcast'), [
                'audience' => 'specific_user',
                'user_id' => $saStudent->id,
                'title' => 'رسالة خاصة',
                'body' => 'نشكرك على التزامك بحلقات المراجعة.',
                'channel_id' => 'wartil_maqraa',
            ])
            ->assertOk()
            ->assertJsonPath('summary.users_targeted', 1)
            ->assertJsonPath('summary.push_sent', 1);

        $this->assertSame(1, DB::table('notifications')->where('notifiable_id', $saStudent->id)->count());
        Http::assertSent(fn (HttpClientRequest $req) => str_contains($req->url(), 'messages:send')
            && ($req['message']['token'] ?? null) === $saToken
            && ($req['message']['android']['notification']['channel_id'] ?? null) === 'wartil_maqraa');
    }

    public function test_supervisor_without_settings_edit_is_blocked_with_403_on_broadcast(): void
    {
        $supervisorUser = $this->createSupervisorWithPermissions([
            ['dashboard', 'view'],
            ['students', 'view'],
        ]);

        // Can open notifications inbox, but Composer is hidden
        $this->actingAs($supervisorUser)
            ->get(route('admin.notifications.index'))
            ->assertOk()
            ->assertDontSee('id="broadcastForm"', false);

        // Direct POST to broadcast endpoint returns 403 Forbidden
        $this->actingAs($supervisorUser)
            ->postJson(route('admin.notifications.broadcast'), [
                'audience' => 'all',
                'title' => 'Unauthorized',
                'body' => 'Should be blocked',
            ])
            ->assertForbidden();
    }

    public function test_fault_isolation_when_fcm_returns_500_for_withdrawal_and_broadcast(): void
    {
        $this->enableFakeFcm();

        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'phase2-fault-token',
                'expires_in' => 3600,
            ], 200),
            'https://fcm.googleapis.com/v1/projects/wartil-phase2-proj/messages:send' => Http::response([
                'error' => ['code' => 500, 'message' => 'Internal error encountered.', 'status' => 'INTERNAL'],
            ], 500),
        ]);

        $admin = $this->createUser('Owner Fault', 'owner.fault@wartil.com', 'admin');
        $teacherUser = $this->createUser('Teacher Fault', 'teach.fault@wartil.com', 'teacher');
        $teacher = Teacher::create(['user_id' => $teacherUser->id, 'balance' => 300, 'minutes' => 120]);
        $this->registerToken($teacherUser, 'fcm_fault_teacher_token_1234567890', 'teacher', 'android');

        $withdrawal = WithdrawalRequest::create([
            'teacher_id' => $teacher->id,
            'amount' => 150.00,
            'minutes_deducted' => 60,
            'status' => 'pending',
        ]);

        // 1. Withdrawal approval MUST succeed even when FCM returns 500
        $this->actingAs($admin)
            ->put(route('admin.withdrawals.update_status', $withdrawal->id), ['status' => 'approved'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('approved', $withdrawal->fresh()->status);
        $this->assertSame(1, DB::table('notifications')
            ->where('notifiable_id', $teacherUser->id)
            ->where('type', NotificationCenterService::IN_APP_NOTIFICATION_CLASS)
            ->count());

        // 2. Admin broadcast MUST succeed even when FCM returns 500
        $this->actingAs($admin)
            ->postJson(route('admin.notifications.broadcast'), [
                'audience' => 'teachers',
                'title' => 'إشعار صيانة',
                'body' => 'تحديث بسيط في النظام.',
                'channel_id' => 'wartil_general',
            ])
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('summary.users_targeted', 1)
            ->assertJsonPath('summary.in_app_created', 1)
            ->assertJsonPath('summary.tokens_targeted', 1)
            ->assertJsonPath('summary.push_sent', 0)
            ->assertJsonPath('summary.push_failed', 1);

        $this->assertSame(2, DB::table('notifications')
            ->where('notifiable_id', $teacherUser->id)
            ->where('type', NotificationCenterService::IN_APP_NOTIFICATION_CLASS)
            ->count());
    }
}
