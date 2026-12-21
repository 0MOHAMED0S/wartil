<?php

namespace Tests\Feature;

use App\Models\CallSession;
use App\Models\RecitationSession;
use App\Models\Session_student;
use App\Models\SlotBooking;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Teacher_application;
use App\Models\TeacherSlot;
use App\Models\User;
use App\Models\UserDeviceToken;
use App\Models\UserPackage;
use App\Services\AgoraService;
use App\Services\ApnsVoipService;
use App\Services\FcmService;
use Carbon\Carbon;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

class NotificationSystemPhase3Test extends TestCase
{
    private static ?string $ephemeralPemKey = null;

    /** @var array{project_id: string, client_email: string, private_key: string, token_uri: string} */
    private array $fakeServiceAccount = [];

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        Event::fake();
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
            '2026_12_21_000001_create_user_device_tokens_table.php',
            '2026_12_21_000002_create_notification_reminder_logs_table.php',
        ] as $migrationFile) {
            $migration = require database_path('migrations/'.$migrationFile);
            $migration->up();
        }

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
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
            $table->string('residence_location')->default('Cairo');
            $table->string('profile_photo_path')->nullable();
            $table->string('qualification')->default('BA');
            $table->json('languages')->nullable();
            $table->string('status')->default('approved');
            $table->timestamps();
        });

        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('teacher_application_id')->nullable();
            $table->decimal('salary', 8, 2)->default(0);
            $table->decimal('balance', 10, 2)->default(0);
            $table->string('profile_photo_path')->nullable();
            $table->unsignedInteger('minutes')->default(0);
            $table->boolean('is_online')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('user_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('package_id')->nullable();
            $table->unsignedInteger('remaining_minutes')->default(0);
            $table->timestamp('expires_at')->nullable();
            $table->string('status')->default('active');
            $table->boolean('is_gift')->default(false);
            $table->timestamps();
        });

        Schema::create('teacher_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id');
            $table->date('date');
            $table->string('start_time');
            $table->string('end_time');
            $table->boolean('is_booked')->default(true);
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

        $this->fakeServiceAccount = [
            'project_id' => 'wartil-phase3-proj',
            'client_email' => 'firebase-adminsdk@wartil-phase3-proj.iam.gserviceaccount.com',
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
                'access_token' => 'phase3-oauth-token',
                'expires_in' => 3600,
            ], 200),
            'https://fcm.googleapis.com/v1/projects/wartil-phase3-proj/messages:send' => Http::response([
                'name' => 'projects/wartil-phase3-proj/messages/'.Str::random(10),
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

    public function test_booking_reminders_30m_and_5m_deduplicate_and_skip_cancelled_or_past(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-21 12:00:00'));

        $this->enableFakeFcm();
        $this->fakeFcmSuccess();

        $student = $this->createUser('Student Ali', 'ali@wartil.com', 'student');
        $teacherUser = $this->createUser('Sheikh Omar', 'omar@wartil.com', 'teacher');
        $teacher = Teacher::create(['user_id' => $teacherUser->id]);

        $studentToken = 'fcm_phase3_book_student_1234567890';
        $teacherToken = 'fcm_phase3_book_teacher_1234567890';
        $this->registerToken($student, $studentToken, 'student', 'android');
        $this->registerToken($teacherUser, $teacherToken, 'teacher', 'ios');

        // 1. Confirmed booking starting in 30 minutes
        $slot30 = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => '2026-12-21',
            'start_time' => '12:30:00',
            'end_time' => '13:00:00',
            'is_booked' => true,
        ]);
        $booking30 = SlotBooking::create([
            'user_id' => $student->id,
            'teacher_slot_id' => $slot30->id,
            'channel_name' => 'slot_30m',
            'status' => 'scheduled',
        ]);

        // 2. Confirmed booking starting in 5 minutes
        $slot5 = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => '2026-12-21',
            'start_time' => '12:05:00',
            'end_time' => '12:35:00',
            'is_booked' => true,
        ]);
        $booking5 = SlotBooking::create([
            'user_id' => $student->id,
            'teacher_slot_id' => $slot5->id,
            'channel_name' => 'slot_5m',
            'status' => 'scheduled',
        ]);

        // 3. Cancelled booking starting in 30 minutes -> MUST BE SKIPPED
        $slotCancelled = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => '2026-12-21',
            'start_time' => '12:30:00',
            'end_time' => '13:00:00',
            'is_booked' => false,
        ]);
        $bookingCancelled = SlotBooking::create([
            'user_id' => $student->id,
            'teacher_slot_id' => $slotCancelled->id,
            'channel_name' => 'slot_cancelled',
            'status' => 'cancelled',
        ]);

        // 4. Past booking -> MUST BE SKIPPED
        $slotPast = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => '2026-12-21',
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
            'is_booked' => true,
        ]);
        $bookingPast = SlotBooking::create([
            'user_id' => $student->id,
            'teacher_slot_id' => $slotPast->id,
            'channel_name' => 'slot_past',
            'status' => 'scheduled',
        ]);

        // First run: dispatches 30m (student + teacher) and 5m (student + teacher) = 4 notifications
        $this->artisan('notifications:send-booking-reminders')->assertExitCode(0);

        $this->assertSame(4, DB::table('notification_reminder_logs')->count());
        $this->assertSame(2, DB::table('notifications')->where('notifiable_id', $student->id)->count());
        $this->assertSame(2, DB::table('notifications')->where('notifiable_id', $teacherUser->id)->count());

        $fcmCallsFirstRun = Http::recorded(fn (HttpClientRequest $req) => str_contains($req->url(), 'messages:send'));
        $this->assertCount(4, $fcmCallsFirstRun);

        foreach ($fcmCallsFirstRun as [$req]) {
            $this->assertSame('booking_reminder', $req['message']['data']['type']);
            $this->assertSame('wartil_bookings', $req['message']['android']['notification']['channel_id']);
            $this->assertNotEquals((string) $bookingCancelled->id, $req['message']['data']['booking_id']);
            $this->assertNotEquals((string) $bookingPast->id, $req['message']['data']['booking_id']);
        }

        // Verify urgent 5-minute copy is present
        $studentPayloads = DB::table('notifications')
            ->where('notifiable_id', $student->id)
            ->pluck('data')
            ->map(fn ($json) => json_decode((string) $json, true));
        $this->assertTrue($studentPayloads->contains(fn ($p) => str_contains((string) $p['body'], 'جلستك تبدأ خلال دقائق!')));
        $this->assertTrue($studentPayloads->contains(fn ($p) => ($p['data']['reminder_window'] ?? null) === '30m' && (int) ($p['data']['booking_id'] ?? 0) === $booking30->id));
        $this->assertTrue($studentPayloads->contains(fn ($p) => ($p['data']['reminder_window'] ?? null) === '5m' && (int) ($p['data']['booking_id'] ?? 0) === $booking5->id));

        // Second immediate run: MUST send ZERO duplicates!
        $this->artisan('notifications:send-booking-reminders')->assertExitCode(0);

        $this->assertSame(4, DB::table('notification_reminder_logs')->count());
        $this->assertSame(4, DB::table('notifications')->count());
        $fcmCallsAfterSecondRun = Http::recorded(fn (HttpClientRequest $req) => str_contains($req->url(), 'messages:send'));
        $this->assertCount(4, $fcmCallsAfterSecondRun);
    }

    public function test_maqraa_reminders_15m_and_start_deduplicate_and_skip_ended(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-21 14:00:00'));

        $this->enableFakeFcm();
        $this->fakeFcmSuccess();

        $student = $this->createUser('Maqraa Student', 'maqraa.stu@wartil.com', 'student');
        $teacherUser = $this->createUser('Maqraa Sheikh', 'maqraa.sheikh@wartil.com', 'teacher');
        $teacher = Teacher::create(['user_id' => $teacherUser->id]);

        $studentToken = 'fcm_phase3_maqraa_student_1234567890';
        $teacherToken = 'fcm_phase3_maqraa_teacher_1234567890';
        $this->registerToken($student, $studentToken, 'student', 'android');
        $this->registerToken($teacherUser, $teacherToken, 'teacher', 'android');

        // 1. Session starting in 15 minutes (enrolled student + teacher)
        $session15m = RecitationSession::create([
            'title' => 'مقرأة الفجر المباركة',
            'teacher_id' => $teacher->id,
            'start_at' => Carbon::parse('2026-12-21 14:15:00'),
            'end_at' => Carbon::parse('2026-12-21 15:15:00'),
            'status' => RecitationSession::STATUS_SCHEDULED,
            'channel_name' => 'maqraa_15m',
        ]);
        Session_student::create([
            'recitation_session_id' => $session15m->id,
            'user_id' => $student->id,
        ]);

        // 2. Session starting now (1 minute into start window, open roster -> targets active student + teacher)
        $sessionStarted = RecitationSession::create([
            'title' => 'مقرأة سورة البقرة',
            'teacher_id' => $teacher->id,
            'start_at' => Carbon::parse('2026-12-21 13:59:00'),
            'end_at' => Carbon::parse('2026-12-21 14:59:00'),
            'status' => RecitationSession::STATUS_LIVE,
            'channel_name' => 'maqraa_live',
        ]);

        // 3. Ended session -> MUST BE SKIPPED
        RecitationSession::create([
            'title' => 'مقرأة منتهية',
            'teacher_id' => $teacher->id,
            'start_at' => Carbon::parse('2026-12-21 14:00:00'),
            'end_at' => Carbon::parse('2026-12-21 15:00:00'),
            'status' => RecitationSession::STATUS_ENDED,
            'channel_name' => 'maqraa_ended',
        ]);

        // First run: 2 recipients for 15m + 2 recipients for start = 4 total
        $this->artisan('notifications:send-maqraa-reminders')->assertExitCode(0);

        $this->assertSame(4, DB::table('notification_reminder_logs')->count());
        $this->assertSame(2, DB::table('notifications')->where('notifiable_id', $student->id)->count());
        $this->assertSame(2, DB::table('notifications')->where('notifiable_id', $teacherUser->id)->count());

        $fcmCalls = Http::recorded(fn (HttpClientRequest $req) => str_contains($req->url(), 'messages:send'));
        $this->assertCount(4, $fcmCalls);

        $sentTypes = collect($fcmCalls)->map(fn ($pair) => $pair[0]['message']['data']['type'])->all();
        $this->assertSame(2, count(array_filter($sentTypes, fn ($t) => $t === 'maqraa_reminder')));
        $this->assertSame(2, count(array_filter($sentTypes, fn ($t) => $t === 'maqraa_started')));

        foreach ($fcmCalls as [$req]) {
            $this->assertSame('wartil_maqraa', $req['message']['android']['notification']['channel_id']);
        }

        // Verify start copy
        $startedNotif = DB::table('notifications')
            ->where('notifiable_id', $student->id)
            ->pluck('data')
            ->map(fn ($json) => json_decode((string) $json, true))
            ->first(fn ($p) => $p['type'] === 'maqraa_started');
        $this->assertNotNull($startedNotif);
        $this->assertStringContainsString('حلقة المقرأة بدأت الآن — انضم فوراً!', $startedNotif['body']);
        $this->assertSame((string) $sessionStarted->id, $startedNotif['target_id']);

        // Second immediate run -> ZERO duplicates!
        $this->artisan('notifications:send-maqraa-reminders')->assertExitCode(0);

        $this->assertSame(4, DB::table('notification_reminder_logs')->count());
        $this->assertSame(4, DB::table('notifications')->count());
        $this->assertCount(4, Http::recorded(fn (HttpClientRequest $req) => str_contains($req->url(), 'messages:send')));
    }

    public function test_low_balance_alerts_respect_threshold_and_weekly_cooldown(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-21 18:00:00'));

        config(['fcm.low_balance_threshold' => 10]);
        $this->enableFakeFcm();
        $this->fakeFcmSuccess();

        $lowStudent = $this->createUser('Low Student', 'low@wartil.com', 'student');
        $highStudent = $this->createUser('High Student', 'high@wartil.com', 'student');
        $zeroStudent = $this->createUser('Zero Student', 'zero@wartil.com', 'student');

        $lowToken = 'fcm_phase3_low_student_1234567890';
        $highToken = 'fcm_phase3_high_student_1234567890';
        $zeroToken = 'fcm_phase3_zero_student_1234567890';
        $this->registerToken($lowStudent, $lowToken, 'student', 'android');
        $this->registerToken($highStudent, $highToken, 'student', 'android');
        $this->registerToken($zeroStudent, $zeroToken, 'student', 'android');

        UserPackage::create([
            'user_id' => $lowStudent->id,
            'remaining_minutes' => 8,
            'expires_at' => now()->addDays(15),
            'status' => 'active',
        ]);
        UserPackage::create([
            'user_id' => $highStudent->id,
            'remaining_minutes' => 60,
            'expires_at' => now()->addDays(15),
            'status' => 'active',
        ]);
        UserPackage::create([
            'user_id' => $zeroStudent->id,
            'remaining_minutes' => 0,
            'expires_at' => now()->addDays(15),
            'status' => 'exhausted',
        ]);

        // Run 1: Only lowStudent (8 min) receives alert
        $this->artisan('notifications:send-low-balance-alerts')->assertExitCode(0);

        $this->assertSame(1, DB::table('notifications')->where('notifiable_id', $lowStudent->id)->count());
        $this->assertSame(0, DB::table('notifications')->where('notifiable_id', $highStudent->id)->count());
        $this->assertSame(0, DB::table('notifications')->where('notifiable_id', $zeroStudent->id)->count());

        $lowRow = DB::table('notifications')->where('notifiable_id', $lowStudent->id)->first();
        $lowPayload = json_decode((string) $lowRow->data, true);
        $this->assertSame('low_balance', $lowPayload['type']);
        $this->assertSame('wartil_finance', $lowPayload['channel_id']);
        $this->assertStringContainsString('8 دقيقة', $lowPayload['body']);

        $fcmCalls = Http::recorded(fn (HttpClientRequest $req) => str_contains($req->url(), 'messages:send'))->values();
        $this->assertCount(1, $fcmCalls);
        $this->assertSame($lowToken, $fcmCalls[0][0]['message']['token']);
        $this->assertSame('low_balance', $fcmCalls[0][0]['message']['data']['type']);
        $this->assertSame('wartil_finance', $fcmCalls[0][0]['message']['android']['notification']['channel_id']);

        // Run 2 (same day) & Run 3 (2 days later, same ISO week): ZERO duplicate alerts
        $this->artisan('notifications:send-low-balance-alerts')->assertExitCode(0);
        Carbon::setTestNow(Carbon::parse('2026-12-23 18:00:00'));
        $this->artisan('notifications:send-low-balance-alerts')->assertExitCode(0);

        $this->assertSame(1, DB::table('notifications')->where('notifiable_id', $lowStudent->id)->count());
        $this->assertCount(1, Http::recorded(fn (HttpClientRequest $req) => str_contains($req->url(), 'messages:send')));

        // Run 4 (next ISO week): allowed again cleanly!
        Carbon::setTestNow(Carbon::parse('2026-12-28 18:00:00'));
        $this->artisan('notifications:send-low-balance-alerts')->assertExitCode(0);

        $this->assertSame(2, DB::table('notifications')->where('notifiable_id', $lowStudent->id)->count());
        $this->assertCount(2, Http::recorded(fn (HttpClientRequest $req) => str_contains($req->url(), 'messages:send')));
    }

    public function test_android_incoming_call_ringing_coexists_with_ios_apns_voip(): void
    {
        $this->enableFakeFcm();
        $this->fakeFcmSuccess();

        $student = $this->createUser('Caller Student', 'caller@wartil.com', 'student');
        Student::create([
            'user_id' => $student->id,
            'profile_photo_path' => 'students/photos/caller.jpg',
        ]);
        UserPackage::create([
            'user_id' => $student->id,
            'remaining_minutes' => 45,
            'expires_at' => now()->addDays(30),
            'status' => 'active',
        ]);

        $teacherUser = $this->createUser('Callee Teacher', 'callee@wartil.com', 'teacher');
        $app = Teacher_application::create([
            'full_name' => 'الشيخ يوسف',
            'email' => 'callee@wartil.com',
            'status' => 'approved',
        ]);
        $teacher = Teacher::create([
            'user_id' => $teacherUser->id,
            'teacher_application_id' => $app->id,
            'is_online' => true,
        ]);

        // Register BOTH Android & iOS FCM tokens for the teacher
        $androidToken = 'fcm_phase3_teacher_android_call_1234567890';
        $iosToken = 'fcm_phase3_teacher_ios_token_should_skip_99';
        $this->registerToken($teacherUser, $androidToken, 'teacher', 'android');
        $this->registerToken($teacherUser, $iosToken, 'teacher', 'ios');

        // Mock AgoraService so startCall needs zero external Agora calls
        $agoraMock = Mockery::mock(AgoraService::class);
        $agoraMock->shouldReceive('generateToken')->andReturn('fake-agora-rtc-token');
        $agoraMock->shouldReceive('acquire')->andReturn(null);
        $this->app->instance(AgoraService::class, $agoraMock);

        // Mock ApnsVoipService to PROVE iOS VoIP push still fires untouched alongside Android FCM!
        $apnsMock = Mockery::mock(ApnsVoipService::class);
        $apnsMock->shouldReceive('generateCallUuid')
            ->andReturn('11111111-2222-5333-8444-555555555555');
        $apnsMock->shouldReceive('sendIncomingCallPush')
            ->once()
            ->with($teacher->id, Mockery::on(fn ($data) => isset($data['call_id'], $data['channel_name'], $data['student_id'])))
            ->andReturn(['sent' => 1, 'failed' => 0]);
        $this->app->instance(ApnsVoipService::class, $apnsMock);

        Sanctum::actingAs($student);
        $response = $this->postJson('/api/student/call/start', [
            'teacher_id' => $teacher->id,
        ]);

        $response->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => ['call_id', 'channel_name', 'agora_token', 'uid', 'max_minutes_allowed', 'is_recording'],
            ]);

        $callId = (int) $response->json('data.call_id');
        $this->assertNotNull(CallSession::find($callId));

        // Verify STRICTLY 1 Android data-only HIGH priority FCM request (iOS token skipped!)
        $fcmCalls = Http::recorded(fn (HttpClientRequest $req) => str_contains($req->url(), 'messages:send'))->values();
        $this->assertCount(1, $fcmCalls);

        $sentMessage = $fcmCalls[0][0]['message'];
        $this->assertSame($androidToken, $sentMessage['token']);
        $this->assertArrayNotHasKey('notification', $sentMessage);
        $this->assertSame('HIGH', $sentMessage['android']['priority']);
        $this->assertSame('30s', $sentMessage['android']['ttl']);

        $data = $sentMessage['data'];
        $this->assertSame('incoming_call', $data['type']);
        $this->assertSame((string) $callId, $data['call_id']);
        $this->assertSame('11111111-2222-5333-8444-555555555555', $data['call_uuid']);
        $this->assertSame((string) $student->id, $data['caller_id']);
        $this->assertSame('Caller Student', $data['caller_name']);
        $this->assertStringContainsString('students/photos/caller.jpg', $data['caller_avatar']);
        $this->assertSame((string) $response->json('data.channel_name'), $data['channel_name']);
    }

    public function test_schedule_registers_all_three_phase3_commands_with_without_overlapping(): void
    {
        $events = collect(app(Schedule::class)->events());

        foreach ([
            'notifications:send-booking-reminders',
            'notifications:send-maqraa-reminders',
            'notifications:send-low-balance-alerts',
        ] as $commandName) {
            $event = $events->first(fn ($e) => str_contains((string) $e->command, $commandName));
            $this->assertNotNull($event, "Scheduled command [{$commandName}] is not registered in routes/console.php.");
            $this->assertTrue((bool) $event->withoutOverlapping, "Scheduled command [{$commandName}] must use withoutOverlapping().");
        }
    }
}
