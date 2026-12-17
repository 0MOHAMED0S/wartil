<?php

namespace Tests\Feature;

use App\Events\CallStatusUpdated;
use App\Events\IncomingPrivateCall;
use App\Events\StudentJoinedSession;
use App\Events\TeacherCallEnded;
use App\Events\TeacherEndedSession;
use App\Events\TeacherStartedSession;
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
use Peterujah\Agora\Privileges;
use Peterujah\Agora\Util;
use Tests\TestCase;

class AgoraCallAndRecordingIntegrationTest extends TestCase
{
    private const TEST_APP_ID = '0123456789abcdef0123456789abcdef';

    private const TEST_APP_CERT = 'fedcba9876543210fedcba9876543210';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.agora.app_id' => self::TEST_APP_ID,
            'services.agora.app_certificate' => self::TEST_APP_CERT,
            'services.agora.customer_id' => 'cust_live_1',
            'services.agora.customer_certificate' => 'cust_secret_1',
            'services.agora.recorder_uid' => 2000000999,
            'services.agora.timeout' => 10,
            'services.agora.storage_vendor' => 11,
            'services.agora.storage_region' => 0,
            'services.agora.storage_bucket' => 'wartil-bucket',
            'services.agora.storage_access_key' => 'r2_key',
            'services.agora.storage_secret_key' => 'r2_secret',
            'services.agora.storage_endpoint' => 'https://r2.wartil.test',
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
            $table->string('agora_resource_id')->nullable();
            $table->string('agora_sid')->nullable();
            $table->text('recording_url')->nullable();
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
            $table->string('agora_resource_id')->nullable();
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
            $table->string('agora_resource_id')->nullable();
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

    private function unpackToken(string $token): array
    {
        $this->assertStringStartsWith('007', $token);
        $raw = zlib_decode(base64_decode(substr($token, 3)));
        Util::unpackString($raw); // signature
        Util::unpackString($raw); // appId
        Util::unpackUint32($raw); // issueTs
        $expire = Util::unpackUint32($raw);
        Util::unpackUint32($raw); // salt
        Util::unpackUint16($raw); // serviceCount
        Util::unpackUint16($raw); // serviceType
        $privileges = Util::unpackMapUint32($raw);
        $channel = Util::unpackString($raw);
        $account = Util::unpackString($raw);

        return [
            'expire' => $expire,
            'privileges' => $privileges,
            'channel' => $channel,
            'account' => $account,
        ];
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
            'name' => 'Agora Student',
            'email' => 'student_'.uniqid().'@example.com',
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
            'name' => 'Tier 1',
            'egypt_rate' => 120.00,
            'arab_rate' => 150.00,
            'foreign_rate' => 180.00,
        ]);

        $teacherUser = User::create([
            'name' => 'Agora Teacher',
            'email' => 'teacher_'.uniqid().'@example.com',
            'password' => bcrypt('Secret1234'),
            'role' => 'teacher',
        ]);

        $application = Teacher_application::create([
            'full_name' => 'Agora Teacher',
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

    public function test_private_call_issues_matching_channel_tokens_supports_rejoin_and_handles_cloud_recording_safely(): void
    {
        Notification::fake();
        Event::fake([IncomingPrivateCall::class, CallStatusUpdated::class, TeacherCallEnded::class]);
        Queue::fake();
        $this->mockVoip();

        $this->travelTo(now()->startOfSecond());

        $base = 'https://api.agora.io/v1/apps/'.self::TEST_APP_ID.'/cloud_recording';
        Http::fake([
            "{$base}/acquire" => Http::response(['resourceId' => 'res_call_1'], 200),
            "{$base}/resourceid/res_call_1/mode/mix/start" => Http::response(['sid' => 'sid_call_1'], 200),
            "{$base}/resourceid/res_call_1/sid/sid_call_1/mode/mix/stop" => function () {
                throw new ConnectionException('Simulated Agora stop timeout');
            },
        ]);

        [$studentUser, $teacherUser, $teacher] = $this->createStudentAndTeacher(10);

        // 1. Student starts call -> gets real 007 publisher token with capped TTL = 665s
        Sanctum::actingAs($studentUser);
        $startRes = $this->postJson('/api/student/call/start', [
            'teacher_id' => $teacher->id,
        ])->assertStatus(200);

        $callId = (int) $startRes->json('data.call_id');
        $channelName = $startRes->json('data.channel_name');
        $studentToken = $this->unpackToken($startRes->json('data.agora_token'));

        $this->assertTrue(AgoraService::isValidChannelName($channelName));
        $this->assertSame($channelName, $studentToken['channel']);
        $this->assertSame((string) $studentUser->id, $studentToken['account']);
        $this->assertSame(665, $studentToken['expire']);
        $this->assertArrayHasKey(Privileges::RTC_PUBLISH_AUDIO_STREAM, $studentToken['privileges']);
        $this->assertArrayHasKey(Privileges::RTC_PUBLISH_VIDEO_STREAM, $studentToken['privileges']);

        // Simulate deferred recording start running
        app(PrivateCallLifecycleService::class)->notifyAndStartRecording(
            $callId,
            $teacher->id,
            $teacherUser,
            $studentUser->name,
            ['call_id' => $callId, 'channel_name' => $channelName, 'student_id' => $studentUser->id, 'student_name' => $studentUser->name],
            $channelName
        );

        $call = CallSession::findOrFail($callId);
        $this->assertSame('res_call_1', $call->agora_resource_id);
        $this->assertSame('sid_call_1', $call->agora_sid);

        // 2. Teacher joins call -> exact same channel, distinct UID, TTL = 630s
        Sanctum::actingAs($teacherUser);
        $joinRes = $this->postJson("/api/teacher/call/{$callId}/join")->assertStatus(200);
        $teacherToken = $this->unpackToken($joinRes->json('data.agora_token'));

        $this->assertSame($channelName, $joinRes->json('data.channel_name'));
        $this->assertSame($channelName, $teacherToken['channel']);
        $this->assertSame((string) $teacherUser->id, $teacherToken['account']);
        $this->assertNotSame($studentToken['account'], $teacherToken['account']);
        $this->assertNotSame((string) AgoraService::recorderUid(), $teacherToken['account']);
        $this->assertSame(630, $teacherToken['expire']);

        // 3. Teacher rejoins after 4 minutes while call is ongoing -> fresh valid token with remaining TTL = 390s
        $this->travel(4)->minutes();
        $rejoinRes = $this->postJson("/api/teacher/call/{$callId}/join")->assertStatus(200);
        $rejoinToken = $this->unpackToken($rejoinRes->json('data.agora_token'));

        $this->assertSame($channelName, $rejoinToken['channel']);
        $this->assertSame(390, $rejoinToken['expire']); // (600 - 240) + 30

        // 4. End call -> even though Agora stop times out, termination succeeds cleanly and saves recording_url
        $endRes = $this->postJson("/api/teacher/call/{$callId}/end")->assertStatus(200);
        $expectedUrl = "https://media.wartil.com/records/sessions/sid_call_1_{$channelName}.m3u8";

        $endRes->assertJsonPath('status', true)
            ->assertJsonPath('data.status', 'ended')
            ->assertJsonPath('data.call_duration_minutes', 4)
            ->assertJsonPath('data.recording_url', $expectedUrl);
    }

    public function test_private_call_fails_gracefully_without_orphaned_record_when_agora_credentials_missing(): void
    {
        config(['services.agora.app_id' => '', 'services.agora.app_certificate' => '']);
        [$studentUser, , $teacher] = $this->createStudentAndTeacher(10);

        Sanctum::actingAs($studentUser);
        $this->postJson('/api/student/call/start', [
            'teacher_id' => $teacher->id,
        ])
            ->assertStatus(500)
            ->assertJsonPath('status', false);

        $this->assertSame(0, CallSession::count());
    }

    public function test_booked_slot_and_group_recitation_session_issue_valid_consistent_tokens_and_recordings(): void
    {
        Notification::fake();
        Event::fake([
            TeacherStartedSession::class,
            StudentJoinedSession::class,
            TeacherEndedSession::class,
        ]);

        $base = 'https://api.agora.io/v1/apps/'.self::TEST_APP_ID.'/cloud_recording';
        Http::fake([
            "{$base}/acquire" => Http::response(['resourceId' => 'res_sess_1'], 200),
            "{$base}/resourceid/res_sess_1/mode/mix/start" => Http::response(['sid' => 'sid_sess_1'], 200),
            "{$base}/resourceid/res_sess_1/sid/sid_sess_1/mode/mix/stop" => Http::response([
                'serverResponse' => [
                    'fileList' => 'records/sessions/sid_sess_1_final.m3u8',
                ],
            ], 200),
        ]);

        [$studentUser, $teacherUser, $teacher] = $this->createStudentAndTeacher(30);

        // --- A. Booked Slot Flow ---
        $now = now();
        $slot = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => $now->toDateString(),
            'start_time' => $now->copy()->subMinutes(2)->format('H:i:s'),
            'end_time' => $now->copy()->addMinutes(28)->format('H:i:s'),
            'is_booked' => true,
        ]);

        $booking = SlotBooking::create([
            'user_id' => $studentUser->id,
            'teacher_slot_id' => $slot->id,
            'deducted_minutes' => 30,
            'status' => 'scheduled',
            'channel_name' => 'scheduled_'.$studentUser->id.'_'.$now->timestamp,
            'started_at' => $now->copy()->subMinutes(2),
        ]);

        Sanctum::actingAs($teacherUser);
        $teacherBookStart = $this->postJson('/api/teacher/bookings/start', [
            'call_session_id' => $booking->id,
        ])->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.channel', $booking->channel_name)
            ->assertJsonPath('data.uid', $teacherUser->id)
            ->assertJsonPath('data.is_recording', true);

        $teacherBookToken = $this->unpackToken($teacherBookStart->json('data.token'));
        $this->assertSame($booking->channel_name, $teacherBookToken['channel']);
        $this->assertSame((string) $teacherUser->id, $teacherBookToken['account']);

        Sanctum::actingAs($studentUser);
        $studentBookJoin = $this->postJson('/api/student/bookings/join', [
            'call_session_id' => $booking->id,
        ])->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.channel_name', $booking->channel_name)
            ->assertJsonPath('data.uid', $studentUser->id);

        $studentBookToken = $this->unpackToken($studentBookJoin->json('data.agora_token'));
        $this->assertSame($booking->channel_name, $studentBookToken['channel']);
        $this->assertSame((string) $studentUser->id, $studentBookToken['account']);

        Sanctum::actingAs($teacherUser);
        $this->postJson('/api/teacher/bookings/end', [
            'call_session_id' => $booking->id,
        ])->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.recording_url', 'https://media.wartil.com/records/sessions/sid_sess_1_final.m3u8');

        // --- B. Group Recitation Session Flow ---
        $session = RecitationSession::create([
            'title' => 'حلقة تجويد مباشرة',
            'teacher_id' => $teacher->id,
            'start_at' => $now->copy()->subMinutes(5),
            'end_at' => $now->copy()->addMinutes(40),
            'duration_minutes' => 45,
            'channel_name' => 'recitation_'.bin2hex(random_bytes(6)),
            'status' => 'scheduled',
            'is_recorded' => true,
        ]);

        Sanctum::actingAs($teacherUser);
        $teacherStart = $this->postJson("/api/teacher/sessions/{$session->id}/start")
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.channel_name', $session->channel_name)
            ->assertJsonPath('data.role', 'host')
            ->assertJsonPath('data.uid', $teacherUser->id)
            ->assertJsonPath('data.is_recording', true);

        $hostToken = $this->unpackToken($teacherStart->json('data.agora_token'));
        $this->assertSame($session->channel_name, $hostToken['channel']);
        $this->assertArrayHasKey(Privileges::RTC_PUBLISH_VIDEO_STREAM, $hostToken['privileges']);

        Sanctum::actingAs($studentUser);
        $studentJoin = $this->postJson("/api/student/sessions/{$session->id}/join")
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.channel_name', $session->channel_name)
            ->assertJsonPath('data.uid', $studentUser->id);

        $subToken = $this->unpackToken($studentJoin->json('data.agora_token'));
        $this->assertSame($session->channel_name, $subToken['channel']);
        $this->assertSame([Privileges::RTC_JOIN_CHANNEL], array_keys($subToken['privileges']));

        // Switch off public_url to verify storage_endpoint strips https:// cleanly (no https://https://)
        config(['services.agora.public_url' => '']);
        Sanctum::actingAs($teacherUser);
        $this->postJson("/api/teacher/sessions/{$session->id}/end")
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('summary.recording_url', 'https://r2.wartil.test/wartil-bucket/records/sessions/sid_sess_1_final.m3u8');
    }
}

