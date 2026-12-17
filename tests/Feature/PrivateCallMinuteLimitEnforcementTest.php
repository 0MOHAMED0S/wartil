<?php

namespace Tests\Feature;

use App\Events\CallStatusUpdated;
use App\Events\IncomingPrivateCall;
use App\Events\TeacherCallEnded;
use App\Jobs\AutoEndCallOnMinuteLimit;
use App\Jobs\ExpireUnansweredCall;
use App\Models\CallSession;
use App\Models\Country;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Teacher_application;
use App\Models\TeacherCategory;
use App\Models\User;
use App\Models\UserPackage;
use App\Services\AgoraService;
use App\Services\ApnsVoipService;
use App\Services\PrivateCallLifecycleService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Peterujah\Agora\Privileges;
use Peterujah\Agora\Util;
use Tests\TestCase;

class PrivateCallMinuteLimitEnforcementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropAllTables();

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('role')->default('student');
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 2);
            $table->string('currency_code')->default('EGP');
            $table->string('currency_name')->default('Egyptian Pound');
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
            $table->string('profile_photo_path')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('teacher_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->decimal('egypt_rate', 8, 2)->default(120);
            $table->decimal('arab_rate', 8, 2)->default(150);
            $table->decimal('foreign_rate', 8, 2)->default(180);
            $table->timestamps();
        });

        Schema::create('teacher_applications', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');
            $table->string('gender')->default('male');
            $table->string('email')->unique();
            $table->string('phone')->nullable();
            $table->string('residence_location')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->string('qualification')->nullable();
            $table->json('languages')->nullable();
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
            $table->string('profile_photo_path')->nullable();
            $table->integer('minutes')->default(0);
            $table->boolean('is_online')->default(true);
            $table->timestamps();
            $table->softDeletes();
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

        Schema::create('recitation_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id');
            $table->string('status')->default('scheduled');
            $table->timestamp('start_at')->nullable();
            $table->timestamp('end_at')->nullable();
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
            $table->string('agora_resource_id')->nullable();
            $table->string('agora_sid')->nullable();
            $table->text('recording_url')->nullable();
            $table->timestamps();
        });

        Schema::create('teacher_voip_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id');
            $table->foreignId('user_id');
            $table->string('token', 512)->unique();
            $table->string('platform', 20)->default('ios');
            $table->string('environment', 20)->nullable();
            $table->string('bundle_id', 191)->nullable();
            $table->string('device_id', 191)->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /**
     * @return array{0: User, 1: User, 2: Teacher}
     */
    private function createStudentAndTeacher(int $minutes = 10): array
    {
        $country = Country::create([
            'name' => 'Egypt',
            'code' => 'EG',
            'currency_code' => 'EGP',
            'currency_name' => 'Egyptian Pound',
            'currency_symbol' => 'ج.م',
            'rate_to_usd' => 1.0,
            'status' => true,
        ]);
        DB::table('countries')->where('id', $country->id)->update(['region' => 'egypt']);

        $studentUser = User::create([
            'name' => 'Student Limit Test',
            'email' => 'student_'.uniqid().'@example.com',
            'password' => bcrypt('Secret1234'),
            'role' => 'student',
        ]);

        Student::create([
            'user_id' => $studentUser->id,
            'country_id' => $country->id,
            'profile_photo_path' => '',
        ]);

        if ($minutes > 0) {
            UserPackage::create([
                'user_id' => $studentUser->id,
                'remaining_minutes' => $minutes,
                'expires_at' => now()->addDays(30),
                'status' => 'active',
            ]);
        }

        $category = TeacherCategory::create([
            'name' => 'الفئة الأولى',
            'egypt_rate' => 120.00, // 2.00 EGP/min => 10 min = 20.00 EGP
            'arab_rate' => 150.00,
            'foreign_rate' => 180.00,
        ]);

        $teacherUser = User::create([
            'name' => 'Teacher Limit Test',
            'email' => 'teacher_'.uniqid().'@example.com',
            'password' => bcrypt('Secret1234'),
            'role' => 'teacher',
        ]);

        $application = Teacher_application::create([
            'full_name' => 'Teacher Limit Test',
            'email' => $teacherUser->email,
            'status' => 'approved',
        ]);

        $teacher = Teacher::create([
            'user_id' => $teacherUser->id,
            'teacher_application_id' => $application->id,
            'category_id' => $category->id,
            'salary' => 120,
            'balance' => 0,
            'minutes' => 0,
            'is_online' => true,
        ]);

        return [$studentUser, $teacherUser, $teacher];
    }

    private function mockVoipService(): void
    {
        $voip = Mockery::mock(ApnsVoipService::class);
        $voip->shouldReceive('generateCallUuid')->andReturn('00000000-0000-5000-8000-000000000001');
        $voip->shouldReceive('sendIncomingCallPush')->andReturnNull();
        $voip->shouldReceive('sendCallEndedPush')->andReturnNull();
        $this->app->instance(ApnsVoipService::class, $voip);
    }

    private function mockAgoraDefault(): void
    {
        $agora = Mockery::mock(AgoraService::class);
        $agora->shouldReceive('generateToken')->andReturn('mock-agora-token');
        $agora->shouldReceive('acquire')->andReturn('res_1');
        $agora->shouldReceive('start')->andReturn('sid_1');
        $agora->shouldReceive('stop')->andReturn('records/sessions/test.m3u8');
        $this->app->instance(AgoraService::class, $agora);
    }

    public function test_agora_service_packs_relative_expire_seconds_and_caps_at_24_hours(): void
    {
        config()->set('services.agora.app_id', '0123456789abcdef0123456789abcdef');
        config()->set('services.agora.app_certificate', 'fedcba9876543210fedcba9876543210');

        $agora = new AgoraService;

        $unpackToken = static function (string $token): array {
            $raw = zlib_decode(base64_decode(substr($token, 3)));
            Util::unpackString($raw); // signature
            Util::unpackString($raw); // appId
            $issueTs = Util::unpackUint32($raw);
            $expire = Util::unpackUint32($raw);
            Util::unpackUint32($raw); // salt
            Util::unpackUint16($raw); // serviceCount
            Util::unpackUint16($raw); // serviceType
            $privileges = Util::unpackMapUint32($raw);

            return [
                'issueTs' => $issueTs,
                'expire' => $expire,
                'privileges' => $privileges,
            ];
        };

        $defaultData = $unpackToken($agora->generateToken('chan_default', 10, 'publisher'));
        $this->assertSame(3600, $defaultData['expire']);
        $this->assertSame(3600, $defaultData['privileges'][Privileges::RTC_JOIN_CHANNEL]);
        $this->assertSame(3600, $defaultData['privileges'][Privileges::RTC_PUBLISH_AUDIO_STREAM]);

        $cappedData = $unpackToken($agora->generateToken('chan_capped', 10, 'publisher', 630));
        $this->assertSame(630, $cappedData['expire']);
        $this->assertSame(630, $cappedData['privileges'][Privileges::RTC_JOIN_CHANNEL]);
        $this->assertSame(630, $cappedData['privileges'][Privileges::RTC_PUBLISH_VIDEO_STREAM]);

        $maxData = $unpackToken($agora->generateToken('chan_max', 10, 'publisher', 200000));
        $this->assertSame(86400, $maxData['expire']);
        $this->assertSame(86400, $maxData['privileges'][Privileges::RTC_JOIN_CHANNEL]);
    }

    public function test_start_call_and_join_call_pass_exact_minute_capped_ttl_to_agora_service(): void
    {
        Notification::fake();
        Event::fake([IncomingPrivateCall::class, CallStatusUpdated::class]);
        Queue::fake();
        config()->set('queue.default', 'database');

        $this->mockVoipService();

        [$studentUser, $teacherUser, $teacher] = $this->createStudentAndTeacher(10);

        $agora = Mockery::mock(AgoraService::class);
        // startCall: (10 * 60) + 35 (ringing timeout) + 30 (buffer) = 665 seconds
        $agora->shouldReceive('generateToken')
            ->once()
            ->withArgs(function (string $channel, $uid, string $role, ?int $expireSeconds = null) use ($studentUser) {
                return str_starts_with($channel, 'private_call_')
                    && (int) $uid === (int) $studentUser->id
                    && $role === 'publisher'
                    && $expireSeconds === 665;
            })
            ->andReturn('student-capped-token');

        // Background cloud recorder token (uses default TTL)
        $agora->shouldReceive('generateToken')
            ->withArgs(fn ($channel, $uid) => (int) $uid === AgoraService::recorderUid())
            ->andReturn('recorder-token');
        $agora->shouldReceive('acquire')->andReturn('res_ttl');
        $agora->shouldReceive('start')->andReturn('sid_ttl');

        // joinCall: (10 * 60) + 30 (buffer) = 630 seconds
        $agora->shouldReceive('generateToken')
            ->once()
            ->withArgs(function (string $channel, $uid, string $role, ?int $expireSeconds = null) use ($teacherUser) {
                return str_starts_with($channel, 'private_call_')
                    && (int) $uid === (int) $teacherUser->id
                    && $role === 'publisher'
                    && $expireSeconds === 630;
            })
            ->andReturn('teacher-capped-token');

        $this->app->instance(AgoraService::class, $agora);

        Sanctum::actingAs($studentUser);
        $startResponse = $this->postJson('/api/student/call/start', [
            'teacher_id' => $teacher->id,
        ]);

        $startResponse->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'call_id',
                    'channel_name',
                    'agora_token',
                    'uid',
                    'max_minutes_allowed',
                    'is_recording',
                ],
            ])
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.agora_token', 'student-capped-token')
            ->assertJsonPath('data.max_minutes_allowed', 10);

        $callId = (int) $startResponse->json('data.call_id');

        Sanctum::actingAs($teacherUser);
        $joinResponse = $this->postJson("/api/teacher/call/{$callId}/join");

        $joinResponse->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'channel_name',
                    'agora_token',
                    'uid',
                ],
            ])
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.agora_token', 'teacher-capped-token')
            ->assertJsonPath('data.uid', $teacherUser->id);
    }

    public function test_join_call_dispatches_delayed_auto_end_job_on_non_sync_queue_and_skips_on_sync(): void
    {
        Notification::fake();
        Event::fake([IncomingPrivateCall::class, CallStatusUpdated::class]);
        $this->mockVoipService();
        $this->mockAgoraDefault();

        $this->travelTo(now()->startOfSecond());

        // 1. Non-sync queue ('database') => job dispatched with exact 10-minute delay
        config()->set('queue.default', 'database');
        Queue::fake();

        [$studentUser, $teacherUser, $teacher] = $this->createStudentAndTeacher(10);
        $call = CallSession::create([
            'student_id' => $studentUser->id,
            'teacher_id' => $teacher->id,
            'channel_name' => 'private_call_q_'.uniqid(),
            'status' => 'initiated',
        ]);

        Sanctum::actingAs($teacherUser);
        $this->postJson("/api/teacher/call/{$call->id}/join")->assertStatus(200);

        Queue::assertPushed(AutoEndCallOnMinuteLimit::class, 1);
        Queue::assertPushed(AutoEndCallOnMinuteLimit::class, function (AutoEndCallOnMinuteLimit $job) use ($call) {
            return $job->callId === $call->id
                && $job->delay !== null
                && (int) round(now()->diffInSeconds($job->delay)) === 600;
        });

        // 2. Sync queue ('sync') => job NOT dispatched (never blocks HTTP requests)
        config()->set('queue.default', 'sync');
        Queue::fake();

        [$student2, $teacherUser2, $teacher2] = $this->createStudentAndTeacher(10);
        $call2 = CallSession::create([
            'student_id' => $student2->id,
            'teacher_id' => $teacher2->id,
            'channel_name' => 'private_call_sync_'.uniqid(),
            'status' => 'initiated',
        ]);

        Sanctum::actingAs($teacherUser2);
        $this->postJson("/api/teacher/call/{$call2->id}/join")->assertStatus(200);

        Queue::assertNotPushed(AutoEndCallOnMinuteLimit::class);
    }

    public function test_join_call_terminates_cleanly_when_student_balance_becomes_zero_before_join(): void
    {
        Notification::fake();
        Event::fake([CallStatusUpdated::class, TeacherCallEnded::class]);
        Queue::fake();
        config()->set('queue.default', 'database');

        $this->mockVoipService();
        $this->mockAgoraDefault();

        [$studentUser, $teacherUser, $teacher] = $this->createStudentAndTeacher(0);
        $call = CallSession::create([
            'student_id' => $studentUser->id,
            'teacher_id' => $teacher->id,
            'channel_name' => 'private_call_zero_'.uniqid(),
            'status' => 'initiated',
        ]);

        Sanctum::actingAs($teacherUser);
        $this->postJson("/api/teacher/call/{$call->id}/join")
            ->assertStatus(400)
            ->assertExactJson([
                'status' => false,
                'message' => 'المكالمة منتهية أو فائتة.',
            ]);

        $this->assertSame('cancelled', $call->fresh()->status);
        $this->assertSame(0, $teacher->fresh()->minutes);
        Queue::assertNotPushed(AutoEndCallOnMinuteLimit::class);
    }

    public function test_auto_end_job_terminates_call_deducts_minutes_and_credits_teacher_when_balance_runs_out(): void
    {
        Notification::fake();
        Event::fake([IncomingPrivateCall::class, CallStatusUpdated::class, TeacherCallEnded::class]);
        Queue::fake();
        config()->set('queue.default', 'database');

        $this->mockVoipService();
        $this->mockAgoraDefault();

        $this->travelTo(now()->startOfSecond());

        [$studentUser, $teacherUser, $teacher] = $this->createStudentAndTeacher(10);

        Sanctum::actingAs($studentUser);
        $start = $this->postJson('/api/student/call/start', [
            'teacher_id' => $teacher->id,
        ])->assertStatus(200);

        $callId = (int) $start->json('data.call_id');
        Queue::assertPushed(ExpireUnansweredCall::class);

        Sanctum::actingAs($teacherUser);
        $this->postJson("/api/teacher/call/{$callId}/join")->assertStatus(200);
        Queue::assertPushed(AutoEndCallOnMinuteLimit::class, fn ($j) => $j->callId === $callId);

        // Travel forward 10 minutes (student's full balance) and execute the auto-end job
        $this->travel(10)->minutes();

        (new AutoEndCallOnMinuteLimit($callId))->handle(app(PrivateCallLifecycleService::class));

        $call = CallSession::findOrFail($callId);
        $this->assertSame('ended', $call->status);
        $this->assertSame(10, (int) $call->duration_minutes);
        $this->assertSame('egypt', $call->student_region);
        $this->assertEquals(20.00, (float) $call->teacher_earnings);

        $package = UserPackage::where('user_id', $studentUser->id)->firstOrFail();
        $this->assertEquals(0, (float) $package->remaining_minutes);
        $this->assertSame('exhausted', $package->status);

        $teacher->refresh();
        $this->assertSame(10, (int) $teacher->minutes);
        $this->assertEquals(20.00, (float) $teacher->balance);

        Event::assertDispatched(CallStatusUpdated::class, function (CallStatusUpdated $event) use ($studentUser, $callId) {
            return (int) $event->studentUserId === (int) $studentUser->id
                && $event->broadcastWith()['call_id'] === $callId
                && $event->broadcastWith()['status'] === 'ended'
                && $event->broadcastWith()['duration_minutes'] === 10;
        });

        Event::assertDispatched(TeacherCallEnded::class, function (TeacherCallEnded $event) use ($teacher, $callId) {
            return (int) $event->teacherId === (int) $teacher->id
                && $event->broadcastWith()['call_id'] === $callId
                && $event->broadcastWith()['status'] === 'ended';
        });
    }

    public function test_auto_end_job_reschedules_when_student_purchases_more_minutes_mid_call(): void
    {
        Notification::fake();
        Event::fake([IncomingPrivateCall::class, CallStatusUpdated::class, TeacherCallEnded::class]);
        config()->set('queue.default', 'database');

        $this->mockVoipService();
        $this->mockAgoraDefault();

        $this->travelTo(now()->startOfSecond());

        [$studentUser, $teacherUser, $teacher] = $this->createStudentAndTeacher(5);

        Queue::fake();
        Sanctum::actingAs($studentUser);
        $callId = (int) $this->postJson('/api/student/call/start', [
            'teacher_id' => $teacher->id,
        ])->assertStatus(200)->json('data.call_id');

        Sanctum::actingAs($teacherUser);
        $this->postJson("/api/teacher/call/{$callId}/join")->assertStatus(200);

        // Mid-call top-up: student buys an additional 10 minutes (total now 15 minutes)
        UserPackage::create([
            'user_id' => $studentUser->id,
            'remaining_minutes' => 10,
            'expires_at' => now()->addDays(30),
            'status' => 'active',
        ]);

        // Travel forward 5 minutes -> original scheduled job runs
        $this->travel(5)->minutes();
        Queue::fake();

        (new AutoEndCallOnMinuteLimit($callId))->handle(app(PrivateCallLifecycleService::class));

        // Call must stay ongoing and reschedule for the remaining 10 minutes (600 seconds)
        $call = CallSession::findOrFail($callId);
        $this->assertSame('ongoing', $call->status);
        $this->assertSame(0, (int) $call->duration_minutes);
        $this->assertEquals(0.00, (float) $teacher->fresh()->balance);

        Queue::assertPushed(AutoEndCallOnMinuteLimit::class, 1);
        Queue::assertPushed(AutoEndCallOnMinuteLimit::class, function (AutoEndCallOnMinuteLimit $job) use ($callId) {
            return $job->callId === $callId
                && $job->delay !== null
                && (int) round(now()->diffInSeconds($job->delay)) === 600;
        });

        // Travel forward the remaining 10 minutes (15 minutes total elapsed) -> job terminates call
        $this->travel(10)->minutes();

        (new AutoEndCallOnMinuteLimit($callId))->handle(app(PrivateCallLifecycleService::class));

        $call->refresh();
        $this->assertSame('ended', $call->status);
        $this->assertSame(15, (int) $call->duration_minutes);
        $this->assertEquals(30.00, (float) $call->teacher_earnings); // 15 min @ 120 EGP/hr
        $this->assertSame(0, app(PrivateCallLifecycleService::class)->calculateTotalMinutes($studentUser->id));
        $this->assertEquals(30.00, (float) $teacher->fresh()->balance);
    }

    public function test_auto_end_job_is_idempotent_if_call_was_already_ended_manually(): void
    {
        Notification::fake();
        Event::fake([IncomingPrivateCall::class, CallStatusUpdated::class, TeacherCallEnded::class]);
        Queue::fake();
        config()->set('queue.default', 'database');

        $this->mockVoipService();
        $this->mockAgoraDefault();

        $this->travelTo(now()->startOfSecond());

        [$studentUser, $teacherUser, $teacher] = $this->createStudentAndTeacher(10);

        Sanctum::actingAs($studentUser);
        $callId = (int) $this->postJson('/api/student/call/start', [
            'teacher_id' => $teacher->id,
        ])->assertStatus(200)->json('data.call_id');

        Sanctum::actingAs($teacherUser);
        $this->postJson("/api/teacher/call/{$callId}/join")->assertStatus(200);

        // Student ends the call manually after 4 minutes
        $this->travel(4)->minutes();
        Sanctum::actingAs($studentUser);
        $this->postJson("/api/student/call/end/{$callId}")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'ended')
            ->assertJsonPath('data.call_duration_minutes', 4)
            ->assertJsonPath('data.student_remaining_minutes', 6);

        // Later, the delayed job wakes up at minute 10 -> must be a clean no-op
        $this->travel(6)->minutes();
        (new AutoEndCallOnMinuteLimit($callId))->handle(app(PrivateCallLifecycleService::class));

        $call = CallSession::findOrFail($callId);
        $this->assertSame('ended', $call->status);
        $this->assertSame(4, (int) $call->duration_minutes);
        $this->assertSame(6, app(PrivateCallLifecycleService::class)->calculateTotalMinutes($studentUser->id));
        $this->assertSame(4, (int) $teacher->fresh()->minutes);
        $this->assertEquals(8.00, (float) $teacher->fresh()->balance); // 4 min @ 120 EGP/hr
    }
}
