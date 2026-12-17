<?php

namespace Tests\Feature;

use App\Events\CallStatusUpdated;
use App\Events\IncomingPrivateCall;
use App\Events\TeacherCallEnded;
use App\Events\TeacherEndedSession;
use App\Events\TeacherStartedSession;
use App\Jobs\AutoEndCallOnMinuteLimit;
use App\Models\CallSession;
use App\Models\Country;
use App\Models\RecitationSession;
use App\Models\SlotBooking;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Teacher_application;
use App\Models\TeacherCategory;
use App\Models\TeacherSlot;
use App\Models\User;
use App\Models\UserPackage;
use App\Services\AgoraService;
use App\Services\ApnsVoipService;
use App\Services\PrivateCallLifecycleService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

class AgoraCloudRecordingAndR2ScenariosTest extends TestCase
{
    private const TEST_APP_ID = '0123456789abcdef0123456789abcdef';

    private const TEST_APP_CERT = 'fedcba9876543210fedcba9876543210';

    private const RECORDING_BASE = 'https://api.agora.io/v1/apps/0123456789abcdef0123456789abcdef/cloud_recording';

    private function longResourceId(string $tag = 'happy'): string
    {
        // Realistic 320+ character Agora Cloud Recording resourceId (exceeds VARCHAR(255))
        return 'res_'.$tag.'_'.str_repeat('A1b2C3d4E5f6G7h8I9j0K1l2M3n4O5p6', 10);
    }

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.agora.app_id' => self::TEST_APP_ID,
            'services.agora.app_certificate' => self::TEST_APP_CERT,
            'services.agora.customer_id' => 'agora_cust_id',
            'services.agora.customer_certificate' => 'agora_cust_secret',
            'services.agora.recorder_uid' => 2000000999,
            'services.agora.timeout' => 10,
            'services.agora.storage_vendor' => 11,
            'services.agora.storage_region' => 0,
            'services.agora.storage_bucket' => 'wartil-r2-bucket',
            'services.agora.storage_access_key' => 'r2_access_key_123',
            'services.agora.storage_secret_key' => 'r2_secret_key_456',
            'services.agora.storage_endpoint' => 'https://acc123.r2.cloudflarestorage.com',
            'services.agora.public_url' => 'https://media.wartil.com',
            'queue.default' => 'database',
        ]);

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
            $table->string('profile_photo_path')->nullable();
            $table->string('status')->default('approved');
            $table->timestamps();
        });

        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('teacher_application_id')->nullable();
            $table->foreignId('category_id')->nullable();
            $table->decimal('salary', 8, 2)->default(120);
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

        Schema::create('ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('teacher_id');
            $table->unsignedTinyInteger('rating')->default(5);
            $table->text('comment')->nullable();
            $table->morphs('rateable');
            $table->timestamps();
        });

        Schema::create('teacher_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id');
            $table->morphs('reportable');
            $table->text('report')->nullable();
            $table->timestamps();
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

        Schema::create('recitation_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('title')->default('حلقة التلاوة');
            $table->text('description')->nullable();
            $table->foreignId('teacher_id');
            $table->timestamp('start_at')->nullable();
            $table->timestamp('end_at')->nullable();
            $table->timestamp('actual_started_at')->nullable();
            $table->integer('duration_minutes')->default(45);
            $table->integer('max_participants')->default(20);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('channel_name')->unique();
            $table->string('status')->default('scheduled');
            $table->boolean('is_recorded')->default(true);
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
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /**
     * @return array{0: User, 1: User, 2: Teacher}
     */
    private function createStudentAndTeacher(int $minutes = 30): array
    {
        $country = Country::firstOrCreate(
            ['code' => 'EG'],
            [
                'name' => 'Egypt',
                'currency_code' => 'EGP',
                'currency_name' => 'Egyptian Pound',
                'currency_symbol' => 'ج.م',
                'rate_to_usd' => 1.0,
                'status' => true,
            ]
        );
        DB::table('countries')->where('id', $country->id)->update(['region' => 'egypt']);

        $studentUser = User::create([
            'name' => 'R2 Test Student',
            'email' => 'student_r2_'.uniqid().'@example.com',
            'password' => bcrypt('Secret1234'),
            'role' => 'student',
        ]);

        Student::create([
            'user_id' => $studentUser->id,
            'country_id' => $country->id,
        ]);

        UserPackage::create([
            'user_id' => $studentUser->id,
            'remaining_minutes' => $minutes,
            'expires_at' => now()->addDays(30),
            'status' => 'active',
        ]);

        $category = TeacherCategory::create([
            'name' => 'الفئة الأولى',
            'egypt_rate' => 120.00, // 2.00 EGP/min
            'arab_rate' => 150.00,
            'foreign_rate' => 180.00,
        ]);

        $teacherUser = User::create([
            'name' => 'R2 Test Teacher',
            'email' => 'teacher_r2_'.uniqid().'@example.com',
            'password' => bcrypt('Secret1234'),
            'role' => 'teacher',
        ]);

        $application = Teacher_application::create([
            'full_name' => 'R2 Test Teacher',
            'email' => $teacherUser->email,
            'status' => 'approved',
        ]);

        $teacher = Teacher::create([
            'user_id' => $teacherUser->id,
            'teacher_application_id' => $application->id,
            'category_id' => $category->id,
            'salary' => 120,
            'is_online' => true,
        ]);

        return [$studentUser, $teacherUser, $teacher];
    }

    private function mockVoip(): void
    {
        $voip = Mockery::mock(ApnsVoipService::class);
        $voip->shouldReceive('generateCallUuid')->andReturn('00000000-0000-5000-8000-000000000001');
        $voip->shouldReceive('sendIncomingCallPush')->andReturnNull();
        $voip->shouldReceive('sendCallEndedPush')->andReturnNull();
        $this->app->instance(ApnsVoipService::class, $voip);
    }

    private function startRecordingForCall(CallSession $call, User $studentUser, User $teacherUser): void
    {
        app(PrivateCallLifecycleService::class)->notifyAndStartRecording(
            $call->id,
            $call->teacher_id,
            $teacherUser,
            $studentUser->name,
            [
                'call_id' => $call->id,
                'channel_name' => $call->channel_name,
                'student_id' => $studentUser->id,
                'student_name' => $studentUser->name,
            ],
            $call->channel_name
        );
    }

    public function test_scenario_1_happy_path_private_call_records_to_cloudflare_r2_and_appears_in_call_history(): void
    {
        Notification::fake();
        Event::fake([IncomingPrivateCall::class, CallStatusUpdated::class, TeacherCallEnded::class]);
        Queue::fake();
        $this->mockVoip();
        $this->travelTo(now()->startOfSecond());

        $expectedBasicAuth = 'Basic '.base64_encode('agora_cust_id:agora_cust_secret');
        $longResourceId = $this->longResourceId('happy');
        $this->assertGreaterThan(300, strlen($longResourceId));

        Http::fake([
            self::RECORDING_BASE.'/acquire' => Http::response(['resourceId' => $longResourceId], 200),
            self::RECORDING_BASE.'/resourceid/'.rawurlencode($longResourceId).'/mode/mix/start' => Http::response(['sid' => 'sid_happy_1'], 200),
            self::RECORDING_BASE.'/resourceid/'.rawurlencode($longResourceId).'/sid/sid_happy_1/mode/mix/stop' => function ($request) {
                $channel = $request->data()['cname'];

                return Http::response([
                    'serverResponse' => [
                        'fileList' => "records/sessions/sid_happy_1_{$channel}.m3u8",
                    ],
                ], 200);
            },
        ]);

        [$studentUser, $teacherUser, $teacher] = $this->createStudentAndTeacher(30);

        Sanctum::actingAs($studentUser);
        $startRes = $this->postJson('/api/student/call/start', [
            'teacher_id' => $teacher->id,
        ])->assertStatus(200);

        $callId = (int) $startRes->json('data.call_id');
        $channelName = $startRes->json('data.channel_name');
        $call = CallSession::findOrFail($callId);

        // Run deferred recording start
        $this->startRecordingForCall($call, $studentUser, $teacherUser);
        $call->refresh();

        $this->assertSame($longResourceId, $call->agora_resource_id);
        $this->assertGreaterThan(300, strlen($call->agora_resource_id));
        $this->assertSame('sid_happy_1', $call->agora_sid);

        // Verify exact Cloudflare R2 storageConfig & Basic Auth & non-colliding recorder UID
        Http::assertSent(function ($req) use ($expectedBasicAuth, $channelName, $studentUser, $teacherUser) {
            if ($req->url() !== self::RECORDING_BASE.'/acquire') {
                return false;
            }
            $uid = (int) $req->data()['uid'];

            return $req->hasHeader('Authorization', $expectedBasicAuth)
                && $req->data()['cname'] === $channelName
                && $uid === AgoraService::recorderUid()
                && $uid !== $studentUser->id
                && $uid !== $teacherUser->id;
        });

        Http::assertSent(function ($req) use ($expectedBasicAuth, $channelName, $longResourceId) {
            if ($req->url() !== self::RECORDING_BASE.'/resourceid/'.rawurlencode($longResourceId).'/mode/mix/start') {
                return false;
            }
            $storage = $req->data()['clientRequest']['storageConfig'];
            $prefixes = $storage['fileNamePrefix'] ?? [];
            $allAlphanumeric = count($prefixes) > 0
                && collect($prefixes)->every(fn ($p) => is_string($p) && ctype_alnum($p));

            return $req->hasHeader('Authorization', $expectedBasicAuth)
                && $req->data()['cname'] === $channelName
                && $storage['vendor'] === 11
                && $storage['region'] === 0
                && $storage['bucket'] === 'wartil-r2-bucket'
                && $storage['accessKey'] === 'r2_access_key_123'
                && $storage['secretKey'] === 'r2_secret_key_456'
                && $storage['extensionParams']['endpoint'] === 'https://acc123.r2.cloudflarestorage.com'
                && $allAlphanumeric;
        });

        // Teacher joins, 15 minutes pass, call ends
        Sanctum::actingAs($teacherUser);
        $this->postJson("/api/teacher/call/{$callId}/join")->assertStatus(200);
        $this->travel(15)->minutes();

        $expectedUrl = "https://media.wartil.com/records/sessions/sid_happy_1_{$channelName}.m3u8";

        $endRes = $this->postJson("/api/teacher/call/{$callId}/end")
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.status', 'ended')
            ->assertJsonPath('data.call_duration_minutes', 15)
            ->assertJsonPath('data.recording_url', $expectedUrl);

        $this->assertSame($expectedUrl, $call->fresh()->recording_url);
        $this->assertEquals(30.00, (float) $teacher->fresh()->balance);

        // Verify TeacherCallHistoryController::index and show expose exact R2 recording_url
        $this->getJson('/api/teacher/calls')
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.data.0.id', $callId)
            ->assertJsonPath('data.data.0.recording_url', $expectedUrl);

        $this->getJson("/api/teacher/calls/{$callId}")
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.call_id', $callId)
            ->assertJsonPath('data.session_info.recording_url', $expectedUrl);
    }

    public function test_scenario_2_agora_stop_handles_string_and_array_of_objects_file_list(): void
    {
        Notification::fake();
        Event::fake([CallStatusUpdated::class, TeacherCallEnded::class]);
        $this->mockVoip();
        $this->travelTo(now()->startOfSecond());

        [$studentUser, $teacherUser, $teacher] = $this->createStudentAndTeacher(30);

        // Sub-scenario A: plain string fileList ("sid_str_channel.m3u8")
        Http::fake([
            self::RECORDING_BASE.'/resourceid/res_str/sid/sid_str/mode/mix/stop' => Http::response([
                'serverResponse' => [
                    'fileList' => 'sid_str_channel.m3u8',
                ],
            ], 200),
            self::RECORDING_BASE.'/resourceid/res_arr/sid/sid_arr/mode/mix/stop' => Http::response([
                'serverResponse' => [
                    'fileList' => [
                        ['fileName' => 'calls/1/sid_arr_channel.mp4', 'trackType' => 'audio'],
                        ['fileName' => 'calls/1/sid_arr_channel.m3u8', 'trackType' => 'audio_and_video'],
                    ],
                ],
            ], 200),
        ]);

        $callA = CallSession::create([
            'student_id' => $studentUser->id,
            'teacher_id' => $teacher->id,
            'channel_name' => 'chan_str_1',
            'status' => 'ongoing',
            'started_at' => now()->subMinutes(5),
            'agora_resource_id' => 'res_str',
            'agora_sid' => 'sid_str',
        ]);

        app(PrivateCallLifecycleService::class)->terminateCall($callA, $studentUser->id, null, false, null, false);
        $this->assertSame('https://media.wartil.com/sid_str_channel.m3u8', $callA->fresh()->recording_url);

        // Sub-scenario B: array-of-objects fileList -> prefers playable .m3u8 with zero TypeError
        $callB = CallSession::create([
            'student_id' => $studentUser->id,
            'teacher_id' => $teacher->id,
            'channel_name' => 'chan_arr_1',
            'status' => 'ongoing',
            'started_at' => now()->subMinutes(5),
            'agora_resource_id' => 'res_arr',
            'agora_sid' => 'sid_arr',
        ]);

        app(PrivateCallLifecycleService::class)->terminateCall($callB, $studentUser->id, null, false, null, false);
        $this->assertSame('https://media.wartil.com/calls/1/sid_arr_channel.m3u8', $callB->fresh()->recording_url);
    }

    public function test_scenario_3_cloudflare_r2_url_building_edge_cases(): void
    {
        // 1. CLOUDFLARE_R2_PUBLIC_URL without trailing slash
        config(['services.agora.public_url' => 'https://media.wartil.com']);
        $this->assertSame(
            'https://media.wartil.com/records/sessions/sid1_ch1.m3u8',
            AgoraService::buildRecordingUrl('sid1', 'ch1')
        );

        // 2. CLOUDFLARE_R2_PUBLIC_URL with trailing slash + duplicate slashes in fileName -> no double slashes
        config(['services.agora.public_url' => 'https://media.wartil.com/']);
        $this->assertSame(
            'https://media.wartil.com/calls/1/sid1_ch1.m3u8',
            AgoraService::buildRecordingUrl('sid1', 'ch1', '//calls//1/sid1_ch1.m3u8')
        );

        // 3. Without CLOUDFLARE_R2_PUBLIC_URL -> clean fallback to AGORA_STORAGE_ENDPOINT without https://https://
        config([
            'services.agora.public_url' => '',
            'services.agora.storage_endpoint' => 'https://acc123.r2.cloudflarestorage.com/',
            'services.agora.storage_bucket' => '/wartil-r2-bucket/',
        ]);
        $url = AgoraService::buildRecordingUrl('sid1', 'ch1');
        $this->assertSame('https://acc123.r2.cloudflarestorage.com/wartil-r2-bucket/records/sessions/sid1_ch1.m3u8', $url);
        $this->assertStringNotContainsString('https://https://', $url);
        $this->assertStringNotContainsString('//records', $url);
    }

    public function test_scenario_4_unanswered_cancelled_call_stops_recording_cleanly_with_zero_billing(): void
    {
        Notification::fake();
        Event::fake([IncomingPrivateCall::class, CallStatusUpdated::class, TeacherCallEnded::class]);
        Queue::fake();
        $this->mockVoip();

        $stopCalled = 0;
        Http::fake([
            self::RECORDING_BASE.'/acquire' => Http::response(['resourceId' => 'res_cancel'], 200),
            self::RECORDING_BASE.'/resourceid/res_cancel/mode/mix/start' => Http::response(['sid' => 'sid_cancel'], 200),
            self::RECORDING_BASE.'/resourceid/res_cancel/sid/sid_cancel/mode/mix/stop' => function () use (&$stopCalled) {
                $stopCalled++;

                return Http::response(['serverResponse' => ['fileList' => 'records/sessions/sid_cancel.m3u8']], 200);
            },
        ]);

        [$studentUser, $teacherUser, $teacher] = $this->createStudentAndTeacher(20);

        Sanctum::actingAs($studentUser);
        $callId = (int) $this->postJson('/api/student/call/start', [
            'teacher_id' => $teacher->id,
        ])->assertStatus(200)->json('data.call_id');

        $call = CallSession::findOrFail($callId);
        $this->startRecordingForCall($call, $studentUser, $teacherUser);

        // Student cancels before teacher ever joins
        $this->postJson("/api/student/call/end/{$callId}")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.call_duration_minutes', 0)
            ->assertJsonPath('data.student_remaining_minutes', 20);

        $call->refresh();
        $this->assertSame(1, $stopCalled);
        $this->assertSame('cancelled', $call->status);
        $this->assertSame(0, (int) $call->duration_minutes);
        $this->assertEquals(0.00, (float) $call->teacher_earnings);
        $this->assertNull($call->recording_url);
        $this->assertEquals(0.00, (float) $teacher->fresh()->balance);
    }

    public function test_scenario_5_acquire_500_or_start_timeout_never_blocks_call_or_billing(): void
    {
        Notification::fake();
        Event::fake([IncomingPrivateCall::class, CallStatusUpdated::class, TeacherCallEnded::class]);
        Queue::fake();
        $this->mockVoip();
        $this->travelTo(now()->startOfSecond());

        // Sub-scenario A: acquire returns 500
        Http::fake([
            self::RECORDING_BASE.'/acquire' => Http::response(['message' => 'Agora outage'], 500),
        ]);

        [$studentUser, $teacherUser, $teacher] = $this->createStudentAndTeacher(20);

        Sanctum::actingAs($studentUser);
        $callIdA = (int) $this->postJson('/api/student/call/start', ['teacher_id' => $teacher->id])
            ->assertStatus(200)
            ->json('data.call_id');

        $this->startRecordingForCall(CallSession::findOrFail($callIdA), $studentUser, $teacherUser);

        Sanctum::actingAs($teacherUser);
        $this->postJson("/api/teacher/call/{$callIdA}/join")->assertStatus(200);
        $this->travel(10)->minutes();

        $this->postJson("/api/teacher/call/{$callIdA}/end")
            ->assertStatus(200)
            ->assertJsonPath('data.call_duration_minutes', 10)
            ->assertJsonPath('data.student_remaining_minutes', 10)
            ->assertJsonPath('data.recording_url', null);

        $this->assertEquals(20.00, (float) $teacher->fresh()->balance);

        // Sub-scenario B: acquire succeeds, start throws ConnectionException timeout
        Http::fake([
            self::RECORDING_BASE.'/acquire' => Http::response(['resourceId' => 'res_start_to'], 200),
            self::RECORDING_BASE.'/resourceid/res_start_to/mode/mix/start' => function () {
                throw new ConnectionException('Agora start timed out');
            },
        ]);

        Sanctum::actingAs($studentUser);
        $callIdB = (int) $this->postJson('/api/student/call/start', ['teacher_id' => $teacher->id])
            ->assertStatus(200)
            ->json('data.call_id');

        $this->startRecordingForCall(CallSession::findOrFail($callIdB), $studentUser, $teacherUser);

        Sanctum::actingAs($teacherUser);
        $this->postJson("/api/teacher/call/{$callIdB}/join")->assertStatus(200);
        $this->travel(5)->minutes();

        $this->postJson("/api/teacher/call/{$callIdB}/end")
            ->assertStatus(200)
            ->assertJsonPath('data.call_duration_minutes', 5)
            ->assertJsonPath('data.student_remaining_minutes', 5)
            ->assertJsonPath('data.recording_url', null);

        $this->assertEquals(30.00, (float) $teacher->fresh()->balance);
    }

    public function test_scenario_6_agora_stop_404_already_auto_stopped_succeeds_cleanly(): void
    {
        Notification::fake();
        Event::fake([CallStatusUpdated::class, TeacherCallEnded::class]);
        Queue::fake();
        $this->mockVoip();
        $this->travelTo(now()->startOfSecond());

        Http::fake([
            self::RECORDING_BASE.'/resourceid/res_404/sid/sid_404/mode/mix/stop' => Http::response([
                'code' => 404,
                'reason' => 'failed to find worker',
            ], 404),
        ]);

        [$studentUser, $teacherUser, $teacher] = $this->createStudentAndTeacher(20);

        $call = CallSession::create([
            'student_id' => $studentUser->id,
            'teacher_id' => $teacher->id,
            'channel_name' => 'chan_stop_404',
            'status' => 'ongoing',
            'started_at' => now()->subMinutes(10),
            'agora_resource_id' => 'res_404',
            'agora_sid' => 'sid_404',
        ]);

        Sanctum::actingAs($teacherUser);
        $this->postJson("/api/teacher/call/{$call->id}/end")
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.status', 'ended')
            ->assertJsonPath('data.call_duration_minutes', 10)
            ->assertJsonPath('data.student_remaining_minutes', 10);

        $this->assertEquals(20.00, (float) $teacher->fresh()->balance);
    }

    public function test_scenario_7_agora_stop_timeout_and_500_never_break_billing_or_end_call(): void
    {
        Notification::fake();
        Event::fake([CallStatusUpdated::class, TeacherCallEnded::class]);
        $this->mockVoip();
        $this->travelTo(now()->startOfSecond());

        Http::fake([
            self::RECORDING_BASE.'/resourceid/res_to/sid/sid_to/mode/mix/stop' => function () {
                throw new ConnectionException('Agora stop timed out');
            },
            self::RECORDING_BASE.'/resourceid/res_500/sid/sid_500/mode/mix/stop' => Http::response('Server Error', 500),
        ]);

        [$studentUser, $teacherUser, $teacher] = $this->createStudentAndTeacher(30);

        // Timeout
        $callTimeout = CallSession::create([
            'student_id' => $studentUser->id,
            'teacher_id' => $teacher->id,
            'channel_name' => 'chan_stop_timeout',
            'status' => 'ongoing',
            'started_at' => now()->subMinutes(6),
            'agora_resource_id' => 'res_to',
            'agora_sid' => 'sid_to',
        ]);

        Sanctum::actingAs($teacherUser);
        $this->postJson("/api/teacher/call/{$callTimeout->id}/end")
            ->assertStatus(200)
            ->assertJsonPath('data.call_duration_minutes', 6)
            ->assertJsonPath('data.student_remaining_minutes', 24);

        // HTTP 500
        $call500 = CallSession::create([
            'student_id' => $studentUser->id,
            'teacher_id' => $teacher->id,
            'channel_name' => 'chan_stop_500',
            'status' => 'ongoing',
            'started_at' => now()->subMinutes(4),
            'agora_resource_id' => 'res_500',
            'agora_sid' => 'sid_500',
        ]);

        $this->postJson("/api/teacher/call/{$call500->id}/end")
            ->assertStatus(200)
            ->assertJsonPath('data.call_duration_minutes', 4)
            ->assertJsonPath('data.student_remaining_minutes', 20);

        $this->assertEquals(20.00, (float) $teacher->fresh()->balance);
    }

    public function test_scenario_8_double_end_call_is_idempotent_and_only_calls_agora_stop_once(): void
    {
        Notification::fake();
        Event::fake([CallStatusUpdated::class, TeacherCallEnded::class]);
        $this->mockVoip();
        $this->travelTo(now()->startOfSecond());

        $stopCount = 0;
        Http::fake([
            self::RECORDING_BASE.'/resourceid/res_dup/sid/sid_dup/mode/mix/stop' => function () use (&$stopCount) {
                $stopCount++;

                return Http::response([
                    'serverResponse' => ['fileList' => 'records/sessions/sid_dup_chan_dup.m3u8'],
                ], 200);
            },
        ]);

        [$studentUser, $teacherUser, $teacher] = $this->createStudentAndTeacher(20);

        $call = CallSession::create([
            'student_id' => $studentUser->id,
            'teacher_id' => $teacher->id,
            'channel_name' => 'chan_dup',
            'status' => 'ongoing',
            'started_at' => now()->subMinutes(8),
            'agora_resource_id' => 'res_dup',
            'agora_sid' => 'sid_dup',
        ]);

        $expectedUrl = 'https://media.wartil.com/records/sessions/sid_dup_chan_dup.m3u8';

        // First endCall (teacher)
        Sanctum::actingAs($teacherUser);
        $this->postJson("/api/teacher/call/{$call->id}/end")
            ->assertStatus(200)
            ->assertJsonPath('message', 'تم إنهاء المكالمة بنجاح.')
            ->assertJsonPath('data.call_duration_minutes', 8)
            ->assertJsonPath('data.recording_url', $expectedUrl);

        // Second duplicate endCall (student) -> must NOT invoke Agora stop again or double-bill
        Sanctum::actingAs($studentUser);
        $this->postJson("/api/student/call/end/{$call->id}")
            ->assertStatus(200)
            ->assertJsonPath('message', 'المكالمة منتهية مسبقاً.')
            ->assertJsonPath('data.call_duration_minutes', 8)
            ->assertJsonPath('data.student_remaining_minutes', 12)
            ->assertJsonPath('data.recording_url', $expectedUrl);

        $this->assertSame(1, $stopCount);
        $this->assertSame($expectedUrl, $call->fresh()->recording_url);
        $this->assertSame(8, (int) $teacher->fresh()->minutes);
        $this->assertEquals(16.00, (float) $teacher->fresh()->balance);
    }

    public function test_scenario_9_auto_end_call_on_minute_limit_stops_agora_and_saves_r2_recording_url(): void
    {
        Notification::fake();
        Event::fake([IncomingPrivateCall::class, CallStatusUpdated::class, TeacherCallEnded::class]);
        Queue::fake();
        $this->mockVoip();
        $this->travelTo(now()->startOfSecond());

        $stopCount = 0;
        Http::fake([
            self::RECORDING_BASE.'/acquire' => Http::response(['resourceId' => 'res_auto'], 200),
            self::RECORDING_BASE.'/resourceid/res_auto/mode/mix/start' => Http::response(['sid' => 'sid_auto'], 200),
            self::RECORDING_BASE.'/resourceid/res_auto/sid/sid_auto/mode/mix/stop' => function ($req) use (&$stopCount) {
                $stopCount++;

                return Http::response([
                    'serverResponse' => [
                        'fileList' => [
                            ['fileName' => 'records/sessions/sid_auto_'.$req->data()['cname'].'.m3u8'],
                        ],
                    ],
                ], 200);
            },
        ]);

        [$studentUser, $teacherUser, $teacher] = $this->createStudentAndTeacher(5);

        Sanctum::actingAs($studentUser);
        $callId = (int) $this->postJson('/api/student/call/start', ['teacher_id' => $teacher->id])
            ->assertStatus(200)
            ->json('data.call_id');

        $call = CallSession::findOrFail($callId);
        $this->startRecordingForCall($call, $studentUser, $teacherUser);

        Sanctum::actingAs($teacherUser);
        $this->postJson("/api/teacher/call/{$callId}/join")->assertStatus(200);

        // 5 minutes elapse -> auto-end job runs
        $this->travel(5)->minutes();
        (new AutoEndCallOnMinuteLimit($callId))->handle(app(PrivateCallLifecycleService::class));

        $call->refresh();
        $expectedUrl = "https://media.wartil.com/records/sessions/sid_auto_{$call->channel_name}.m3u8";

        $this->assertSame(1, $stopCount);
        $this->assertSame('ended', $call->status);
        $this->assertSame(5, (int) $call->duration_minutes);
        $this->assertSame($expectedUrl, $call->recording_url);
        $this->assertSame(0, app(PrivateCallLifecycleService::class)->calculateTotalMinutes($studentUser->id));
        $this->assertEquals(10.00, (float) $teacher->fresh()->balance);
    }

    public function test_scenario_10_missing_storage_bucket_or_customer_id_skips_recording_with_zero_http_calls(): void
    {
        Notification::fake();
        Event::fake([IncomingPrivateCall::class, CallStatusUpdated::class, TeacherCallEnded::class]);
        Queue::fake();
        $this->mockVoip();
        $this->travelTo(now()->startOfSecond());

        [$studentUser, $teacherUser, $teacher] = $this->createStudentAndTeacher(20);

        // Sub-scenario A: empty AGORA_STORAGE_BUCKET -> zero HTTP calls, call works normally
        Http::fake();
        config(['services.agora.storage_bucket' => '']);

        Sanctum::actingAs($studentUser);
        $callIdA = (int) $this->postJson('/api/student/call/start', ['teacher_id' => $teacher->id])
            ->assertStatus(200)
            ->json('data.call_id');

        $this->startRecordingForCall(CallSession::findOrFail($callIdA), $studentUser, $teacherUser);
        Sanctum::actingAs($teacherUser);
        $this->postJson("/api/teacher/call/{$callIdA}/join")->assertStatus(200);
        $this->travel(3)->minutes();
        $this->postJson("/api/teacher/call/{$callIdA}/end")
            ->assertStatus(200)
            ->assertJsonPath('data.call_duration_minutes', 3)
            ->assertJsonPath('data.recording_url', null);

        Http::assertNothingSent();

        // Sub-scenario B: empty AGORA_CUSTOMER_ID -> zero HTTP calls, call works normally
        Http::fake();
        config([
            'services.agora.storage_bucket' => 'wartil-r2-bucket',
            'services.agora.customer_id' => '',
        ]);

        Sanctum::actingAs($studentUser);
        $callIdB = (int) $this->postJson('/api/student/call/start', ['teacher_id' => $teacher->id])
            ->assertStatus(200)
            ->json('data.call_id');

        $this->startRecordingForCall(CallSession::findOrFail($callIdB), $studentUser, $teacherUser);
        Sanctum::actingAs($teacherUser);
        $this->postJson("/api/teacher/call/{$callIdB}/join")->assertStatus(200);
        $this->travel(2)->minutes();
        $this->postJson("/api/teacher/call/{$callIdB}/end")
            ->assertStatus(200)
            ->assertJsonPath('data.call_duration_minutes', 2)
            ->assertJsonPath('data.recording_url', null);

        Http::assertNothingSent();
        $this->assertEquals(10.00, (float) $teacher->fresh()->balance);
    }

    public function test_scenario_11_booked_slots_and_recitation_sessions_record_cleanly_to_cloudflare_r2(): void
    {
        Notification::fake();
        Event::fake([TeacherStartedSession::class, TeacherEndedSession::class]);

        $slotResourceId = $this->longResourceId('slot');
        $groupResourceId = $this->longResourceId('group');

        Http::fake([
            self::RECORDING_BASE.'/acquire' => Http::sequence()
                ->push(['resourceId' => $slotResourceId], 200)
                ->push(['resourceId' => $groupResourceId], 200),
            self::RECORDING_BASE.'/resourceid/'.rawurlencode($slotResourceId).'/mode/mix/start' => Http::response(['sid' => 'sid_slot_r2'], 200),
            self::RECORDING_BASE.'/resourceid/'.rawurlencode($slotResourceId).'/sid/sid_slot_r2/mode/mix/stop' => Http::response([
                'serverResponse' => [
                    'fileList' => [
                        ['fileName' => 'records/sessions/sid_slot_r2_booked.m3u8', 'trackType' => 'audio_and_video'],
                    ],
                ],
            ], 200),
            self::RECORDING_BASE.'/resourceid/'.rawurlencode($groupResourceId).'/mode/mix/start' => Http::response(['sid' => 'sid_group_r2'], 200),
            self::RECORDING_BASE.'/resourceid/'.rawurlencode($groupResourceId).'/sid/sid_group_r2/mode/mix/stop' => Http::response([
                'serverResponse' => [
                    'fileList' => 'records/sessions/sid_group_r2_group.m3u8',
                ],
            ], 200),
        ]);

        [$studentUser, $teacherUser, $teacher] = $this->createStudentAndTeacher(30);
        $now = now();

        // 1. Booked Slot (array-of-objects fileList)
        $slot = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => $now->toDateString(),
            'start_time' => $now->copy()->subMinutes(5)->format('H:i:s'),
            'end_time' => $now->copy()->addMinutes(25)->format('H:i:s'),
            'is_booked' => true,
        ]);

        $booking = SlotBooking::create([
            'user_id' => $studentUser->id,
            'teacher_slot_id' => $slot->id,
            'deducted_minutes' => 30,
            'status' => 'scheduled',
            'channel_name' => 'scheduled_r2_'.$now->timestamp,
            'started_at' => $now->copy()->subMinutes(5),
        ]);

        Sanctum::actingAs($teacherUser);
        $this->postJson('/api/teacher/bookings/start', ['call_session_id' => $booking->id])
            ->assertStatus(200)
            ->assertJsonPath('data.is_recording', true);

        $this->postJson('/api/teacher/bookings/end', ['call_session_id' => $booking->id])
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.recording_url', 'https://media.wartil.com/records/sessions/sid_slot_r2_booked.m3u8');

        $this->assertSame(
            'https://media.wartil.com/records/sessions/sid_slot_r2_booked.m3u8',
            $booking->fresh()->recording_url
        );
        $this->assertSame($slotResourceId, $booking->fresh()->agora_resource_id);

        // 2. Group Recitation Session (string fileList)
        $session = RecitationSession::create([
            'title' => 'حلقة R2 المباشرة',
            'teacher_id' => $teacher->id,
            'start_at' => $now->copy()->subMinutes(5),
            'end_at' => $now->copy()->addMinutes(40),
            'duration_minutes' => 45,
            'channel_name' => 'recitation_r2_'.bin2hex(random_bytes(4)),
            'status' => 'scheduled',
            'is_recorded' => true,
        ]);

        $this->postJson("/api/teacher/sessions/{$session->id}/start")
            ->assertStatus(200)
            ->assertJsonPath('data.is_recording', true);

        $this->postJson("/api/teacher/sessions/{$session->id}/end")
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('summary.recording_url', 'https://media.wartil.com/records/sessions/sid_group_r2_group.m3u8');

        $this->assertSame(
            'https://media.wartil.com/records/sessions/sid_group_r2_group.m3u8',
            $session->fresh()->recording_url
        );
        $this->assertSame($groupResourceId, $session->fresh()->agora_resource_id);
    }

    public function test_expand_agora_recording_columns_migration_alters_columns_non_destructively(): void
    {
        // Recreate columns as VARCHAR(255) to verify the migration alters them safely while preserving rows
        Schema::table('call_sessions', function (Blueprint $table) {
            $table->string('agora_resource_id', 255)->nullable()->change();
            $table->string('recording_url', 255)->nullable()->change();
        });

        [$studentUser, , $teacher] = $this->createStudentAndTeacher(10);

        $existingCall = CallSession::create([
            'student_id' => $studentUser->id,
            'teacher_id' => $teacher->id,
            'channel_name' => 'pre_migration_channel',
            'status' => 'ended',
            'agora_resource_id' => 'existing_short_res',
            'recording_url' => 'https://media.wartil.com/existing.m3u8',
        ]);

        $migration = require database_path('migrations/2026_12_17_000001_expand_agora_recording_columns_to_text.php');
        $migration->up();

        // Existing row preserved intact
        $this->assertSame('existing_short_res', $existingCall->fresh()->agora_resource_id);
        $this->assertSame('https://media.wartil.com/existing.m3u8', $existingCall->fresh()->recording_url);

        // Column types are now TEXT across all 3 recording tables
        foreach (['call_sessions', 'slot_bookings', 'recitation_sessions'] as $tableName) {
            $this->assertSame('text', Schema::getColumnType($tableName, 'agora_resource_id'));
            $this->assertSame('text', Schema::getColumnType($tableName, 'recording_url'));
        }

        // Storing a 330+ character resourceId succeeds with zero truncation
        $veryLongResourceId = $this->longResourceId('migrated');
        $existingCall->update(['agora_resource_id' => $veryLongResourceId]);
        $this->assertSame($veryLongResourceId, $existingCall->fresh()->agora_resource_id);
    }
}
