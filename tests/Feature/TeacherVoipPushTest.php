<?php

namespace Tests\Feature;

use App\Events\IncomingPrivateCall;
use App\Models\CallSession;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Teacher_application;
use App\Models\TeacherVoipToken;
use App\Models\User;
use App\Models\UserPackage;
use App\Services\AgoraService;
use App\Services\ApnsVoipService;
use App\Services\PrivateCallLifecycleService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

class TeacherVoipPushTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropAllTables();

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('role')->default('student');
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->string('profile_photo_path')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('user_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->unsignedInteger('remaining_minutes')->default(0);
            $table->string('status')->default('active');
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('teacher_applications', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');
            $table->string('gender')->default('male');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->string('residence_location')->default('Cairo');
            $table->string('profile_photo_path');
            $table->string('qualification')->default('BA');
            $table->json('languages')->nullable();
            $table->string('status')->default('approved');
            $table->timestamps();
        });

        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('teacher_application_id');
            $table->decimal('salary', 8, 2)->default(0);
            $table->string('profile_photo_path');
            $table->unsignedInteger('minutes')->default(0);
            $table->boolean('is_online')->default(false);
            $table->timestamps();
            $table->softDeletes();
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
            $table->string('status', 30)->default('initiated');
            $table->string('agora_resource_id')->nullable();
            $table->string('agora_sid')->nullable();
            $table->text('recording_url')->nullable();
            $table->string('student_region')->nullable();
            $table->decimal('teacher_earnings', 8, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->morphs('tokenable');
            $table->string('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        $voipMigration = require base_path('database/migrations/2026_12_05_153000_create_teacher_voip_tokens_table.php');
        $voipMigration->up();
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    private function createTeacher(bool $isOnline = true): array
    {
        $teacherUser = User::create([
            'name'     => 'معلم اختبار',
            'email'    => 'teacher_' . uniqid() . '@example.com',
            'password' => bcrypt('password123'),
            'role'     => 'teacher',
        ]);
        $app = Teacher_application::create([
            'full_name'          => 'معلم اختبار',
            'gender'             => 'male',
            'email'              => $teacherUser->email,
            'phone'              => '01000000000',
            'residence_location' => 'Cairo',
            'profile_photo_path' => 'teacher-applications/photos/sample.jpg',
            'qualification'      => 'BA',
            'languages'          => ['arabic'],
            'status'             => 'approved',
        ]);
        $teacher = Teacher::create([
            'user_id'                => $teacherUser->id,
            'teacher_application_id' => $app->id,
            'salary'                 => 0,
            'profile_photo_path'     => 'teachers/photos/sample.jpg',
            'minutes'                => 0,
            'is_online'              => $isOnline,
        ]);

        return [$teacherUser, $teacher];
    }

    private function createStudent(int $minutes = 30): User
    {
        $studentUser = User::create([
            'name'     => 'طالب اختبار',
            'email'    => 'student_' . uniqid() . '@example.com',
            'password' => bcrypt('password123'),
            'role'     => 'student',
        ]);
        Student::create([
            'user_id'            => $studentUser->id,
            'profile_photo_path' => '',
        ]);
        UserPackage::create([
            'user_id'           => $studentUser->id,
            'remaining_minutes' => $minutes,
            'status'            => 'active',
        ]);

        return $studentUser;
    }

    private function joseToDer(string $jose): string
    {
        $partLen = (int) (strlen($jose) / 2);
        $encodeInt = static function (string $bytes): string {
            $trimmed = ltrim($bytes, "\x00");
            if ($trimmed === '') {
                $trimmed = "\x00";
            }
            if ((ord($trimmed[0]) & 0x80) !== 0) {
                $trimmed = "\x00" . $trimmed;
            }

            return "\x02" . chr(strlen($trimmed)) . $trimmed;
        };

        $rDer = $encodeInt(substr($jose, 0, $partLen));
        $sDer = $encodeInt(substr($jose, $partLen));
        $seq = $rDer . $sDer;

        return "\x30" . chr(strlen($seq)) . $seq;
    }

    public function test_teacher_can_register_reassign_and_delete_voip_token(): void
    {
        [$teacherUserA, $teacherA] = $this->createTeacher();
        [$teacherUserB, $teacherB] = $this->createTeacher();

        $rawToken = '<A1B2C3D4 E5F60718 293A4B5C 6D7E8F90 A1B2C3D4 E5F60718 293A4B5C 6D7E8F90>';
        $expectedToken = 'a1b2c3d4e5f60718293a4b5c6d7e8f90a1b2c3d4e5f60718293a4b5c6d7e8f90';

        Sanctum::actingAs($teacherUserA);
        $resA = $this->postJson('/api/teacher/voip-token', [
            'voip_token'  => $rawToken,
            'environment' => 'sandbox',
            'bundle_id'   => 'com.wartil.teacher',
            'device_id'   => 'iphone-15-pro',
        ]);

        $resA->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.teacher_id', $teacherA->id)
            ->assertJsonPath('data.environment', 'sandbox');

        $this->assertDatabaseHas('teacher_voip_tokens', [
            'teacher_id' => $teacherA->id,
            'token'      => $expectedToken,
        ]);

        // Reassign same device token when Teacher B logs into the same iPhone
        Sanctum::actingAs($teacherUserB);
        $this->postJson('/api/teacher/voip-token', [
            'voip_token' => $expectedToken,
        ])->assertOk();

        $this->assertSame(1, TeacherVoipToken::where('token', $expectedToken)->count());
        $this->assertDatabaseHas('teacher_voip_tokens', [
            'teacher_id' => $teacherB->id,
            'token'      => $expectedToken,
        ]);

        $this->deleteJson('/api/teacher/voip-token', [
            'voip_token' => $expectedToken,
        ])->assertOk()->assertJsonPath('data.deleted_count', 1);

        $this->assertSame(0, TeacherVoipToken::count());
    }

    public function test_student_cannot_register_teacher_voip_token(): void
    {
        $student = $this->createStudent();
        Sanctum::actingAs($student);

        $this->postJson('/api/teacher/voip-token', [
            'voip_token' => str_repeat('ab', 32),
        ])->assertStatus(403);
    }

    public function test_apns_voip_service_signs_valid_es256_jwt_and_sends_http2_headers_and_prunes_410_tokens(): void
    {
        $config = [
            'curve_name'       => 'prime256v1',
            'private_key_type' => OPENSSL_KEYTYPE_EC,
        ];
        $keyResource = @openssl_pkey_new($config);
        if ($keyResource === false) {
            $fallbackConf = dirname(PHP_BINARY) . '/extras/ssl/openssl.cnf';
            $config['config'] = $fallbackConf;
            $keyResource = openssl_pkey_new($config);
        }
        $this->assertNotFalse($keyResource);

        openssl_pkey_export($keyResource, $privatePem, null, $config);
        $keyDetails = openssl_pkey_get_details($keyResource);
        $publicPem = $keyDetails['key'];

        config()->set('services.apns_voip.enabled', true);
        config()->set('services.apns_voip.team_id', 'TEAM123456');
        config()->set('services.apns_voip.key_id', 'KEYID78901');
        config()->set('services.apns_voip.bundle_id', 'com.wartil.teacher');
        config()->set('services.apns_voip.private_key', $privatePem);
        config()->set('services.apns_voip.production', true);

        [, $teacher] = $this->createTeacher();
        $activeToken = TeacherVoipToken::create([
            'teacher_id'  => $teacher->id,
            'user_id'     => $teacher->user_id,
            'token'       => str_repeat('1a', 32),
            'platform'    => 'ios',
            'environment' => 'sandbox',
        ]);
        $deadToken = TeacherVoipToken::create([
            'teacher_id' => $teacher->id,
            'user_id'    => $teacher->user_id,
            'token'      => str_repeat('2b', 32),
            'platform'   => 'ios',
        ]);

        $capturedRequests = [];
        $service = new class($capturedRequests) extends ApnsVoipService {
            public function __construct(private array &$requests)
            {
            }

            protected function dispatchHttp2Request(string $url, array $headers, string $jsonBody, int $timeout): array
            {
                $this->requests[] = [
                    'url'     => $url,
                    'headers' => $headers,
                    'body'    => json_decode($jsonBody, true),
                ];

                if (str_contains($url, str_repeat('2b', 32))) {
                    return ['status' => 410, 'body' => '{"reason":"Unregistered"}', 'error' => null];
                }

                return ['status' => 200, 'body' => '', 'error' => null];
            }
        };

        $jwt = $service->createJwtToken();
        $parts = explode('.', $jwt);
        $this->assertCount(3, $parts);

        $headerJson = json_decode(base64_decode(strtr($parts[0], '-_', '+/')), true);
        $claimsJson = json_decode(base64_decode(strtr($parts[1], '-_', '+/')), true);
        $rawSig = base64_decode(strtr($parts[2], '-_', '+/'));

        $this->assertSame('ES256', $headerJson['alg']);
        $this->assertSame('KEYID78901', $headerJson['kid']);
        $this->assertSame('TEAM123456', $claimsJson['iss']);
        $this->assertSame(64, strlen($rawSig));

        $derSig = $this->joseToDer($rawSig);
        $this->assertSame(1, openssl_verify($parts[0] . '.' . $parts[1], $derSig, $publicPem, OPENSSL_ALGO_SHA256));

        $result = $service->sendIncomingCallPush($teacher->id, [
            'call_id'      => 161,
            'channel_name' => 'private_call_5_1_12345',
            'student_id'   => 5,
            'student_name' => 'أحمد الطالب',
        ]);

        $this->assertSame(['sent' => 1, 'failed' => 1], $result);
        $this->assertCount(2, $capturedRequests);

        // First token uses sandbox host override; second uses production host default
        $this->assertStringStartsWith('https://api.sandbox.push.apple.com/3/device/', $capturedRequests[0]['url']);
        $this->assertStringStartsWith('https://api.push.apple.com/3/device/', $capturedRequests[1]['url']);
        $this->assertContains('apns-push-type: voip', $capturedRequests[0]['headers']);
        $this->assertContains('apns-topic: com.wartil.teacher.voip', $capturedRequests[0]['headers']);
        $this->assertContains('apns-priority: 10', $capturedRequests[0]['headers']);

        $expectedUuid = $service->generateCallUuid(161);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-5[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $expectedUuid);
        $this->assertSame($expectedUuid, $capturedRequests[0]['body']['call_uuid']);
        $this->assertSame(161, $capturedRequests[0]['body']['extra']['call_id']);

        // 410 Unregistered token was pruned, while active token remains with last_used_at set
        $this->assertNull(TeacherVoipToken::find($deadToken->id));
        $this->assertNotNull($activeToken->fresh()->last_used_at);
    }

    public function test_start_call_and_cancel_send_matching_voip_pushes_while_reject_does_not(): void
    {
        Event::fake([IncomingPrivateCall::class]);

        $agora = Mockery::mock(AgoraService::class);
        $agora->shouldReceive('generateToken')->andReturn('fake-token');
        $agora->shouldReceive('acquire')->andReturn('res-1');
        $agora->shouldReceive('start')->andReturn('sid-1');
        $agora->shouldReceive('stop')->andReturn('');
        $this->app->instance(AgoraService::class, $agora);

        $voipMock = Mockery::mock(ApnsVoipService::class)->makePartial();
        $voipMock->shouldReceive('sendIncomingCallPush')
            ->once()
            ->withArgs(function (int $teacherId, array $callData) use (&$incomingCallData) {
                $incomingCallData = $callData;
                return isset($callData['call_id'], $callData['call_uuid'], $callData['channel_name'], $callData['student_name']);
            })
            ->andReturn(['sent' => 1, 'failed' => 0]);

        $voipMock->shouldReceive('sendCallEndedPush')
            ->once()
            ->withArgs(fn (CallSession $call) => $call->status === 'cancelled')
            ->andReturn(['sent' => 1, 'failed' => 0]);

        $this->app->instance(ApnsVoipService::class, $voipMock);

        $student = $this->createStudent();
        [$teacherUser, $teacher] = $this->createTeacher(true);
        Sanctum::actingAs($student);

        $startRes = $this->postJson('/api/student/call/start', [
            'teacher_id' => $teacher->id,
        ]);
        $startRes->assertOk();
        $callId = $startRes->json('data.call_id');

        // Student cancels while ringing -> triggers sendCallEndedPush once
        $this->postJson("/api/student/call/{$callId}/end")
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        Event::assertDispatched(IncomingPrivateCall::class, function (IncomingPrivateCall $event) use (&$incomingCallData) {
            return $event->callData['call_uuid'] === $incomingCallData['call_uuid'];
        });

        // Teacher rejecting an initiated call must NOT dispatch a duplicate VoIP call_ended push
        $rejectedCall = CallSession::create([
            'student_id'   => $student->id,
            'teacher_id'   => $teacher->id,
            'channel_name' => 'private_call_reject_' . uniqid(),
            'status'       => 'initiated',
        ]);
        Sanctum::actingAs($teacherUser);
        $this->postJson("/api/teacher/call/{$rejectedCall->id}/end")
            ->assertOk()
            ->assertJsonPath('data.status', 'rejected');
    }

    public function test_agora_service_grants_publisher_role_for_both_host_and_publisher(): void
    {
        $this->travelTo(now());

        config()->set('services.agora.app_id', '0123456789abcdef0123456789abcdef');
        config()->set('services.agora.app_certificate', 'fedcba9876543210fedcba9876543210');

        $agora = new AgoraService();
        $hostToken = $agora->generateToken('test_channel', 42, 'host');
        $publisherToken = $agora->generateToken('test_channel', 42, 'publisher');
        $subscriberToken = $agora->generateToken('test_channel', 42, 'subscriber');

        $extractPrivileges = static function (string $token): array {
            $raw = zlib_decode(base64_decode(substr($token, 3)));
            \Peterujah\Agora\Util::unpackString($raw); // signature
            \Peterujah\Agora\Util::unpackString($raw); // appId
            \Peterujah\Agora\Util::unpackUint32($raw); // issueTs
            \Peterujah\Agora\Util::unpackUint32($raw); // expire
            \Peterujah\Agora\Util::unpackUint32($raw); // salt
            \Peterujah\Agora\Util::unpackUint16($raw); // serviceCount
            \Peterujah\Agora\Util::unpackUint16($raw); // serviceType
            return \Peterujah\Agora\Util::unpackMapUint32($raw);
        };

        $hostPrivs = array_keys($extractPrivileges($hostToken));
        $pubPrivs = array_keys($extractPrivileges($publisherToken));
        $subPrivs = array_keys($extractPrivileges($subscriberToken));

        $this->assertSame([\Peterujah\Agora\Privileges::RTC_JOIN_CHANNEL, \Peterujah\Agora\Privileges::RTC_PUBLISH_AUDIO_STREAM, \Peterujah\Agora\Privileges::RTC_PUBLISH_VIDEO_STREAM, \Peterujah\Agora\Privileges::RTC_PUBLISH_DATA_STREAM], $hostPrivs);
        $this->assertSame($hostPrivs, $pubPrivs);
        $this->assertSame([\Peterujah\Agora\Privileges::RTC_JOIN_CHANNEL], $subPrivs);
    }
}

