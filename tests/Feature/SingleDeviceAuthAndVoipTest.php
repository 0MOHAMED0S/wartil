<?php

namespace Tests\Feature;

use App\Events\IncomingPrivateCall;
use App\Events\TeacherSessionTerminated;
use App\Models\Country;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Teacher_application;
use App\Models\TeacherVoipToken;
use App\Models\User;
use App\Models\UserPackage;
use App\Services\AgoraService;
use App\Services\ApnsVoipService;
use Illuminate\Broadcasting\Broadcasters\Broadcaster;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class SingleDeviceAuthAndVoipTest extends TestCase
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
            $table->enum('role', ['admin', 'teacher', 'student'])->default('student');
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
            $table->enum('gender', ['male', 'female'])->default('male');
            $table->string('profile_photo_path')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('teacher_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->decimal('egypt_rate', 8, 2)->default(50);
            $table->decimal('arab_rate', 8, 2)->default(80);
            $table->decimal('foreign_rate', 8, 2)->default(100);
            $table->timestamps();
        });

        Schema::create('teacher_applications', function (Blueprint $table) {
            $table->id();
            $table->string('full_name')->default('Sheikh Test');
            $table->enum('gender', ['male', 'female'])->default('male');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->string('residence_location')->default('Cairo');
            $table->string('profile_photo_path')->default('teachers/sample.jpg');
            $table->string('qualification')->default('BA');
            $table->text('languages')->default('["arabic"]');
            $table->string('status')->default('approved');
            $table->timestamps();
        });

        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('teacher_application_id');
            $table->unsignedBigInteger('category_id')->nullable();
            $table->decimal('salary', 8, 2)->default(0);
            $table->string('profile_photo_path')->default('teachers/sample.jpg');
            $table->unsignedInteger('minutes')->default(0);
            $table->boolean('is_online')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('tracks', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('teacher_application_tracks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_application_id');
            $table->foreignId('track_id');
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

        Schema::create('recitation_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id');
            $table->string('status')->default('scheduled');
            $table->timestamp('start_at')->nullable();
            $table->timestamp('end_at')->nullable();
            $table->timestamps();
        });

        Schema::create('session_students', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('recitation_session_id');
            $table->unsignedBigInteger('user_id');
            $table->timestamp('joined_at')->nullable();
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
            $table->string('status')->default('scheduled');
            $table->integer('actual_duration')->default(0);
            $table->string('student_region')->nullable();
            $table->decimal('teacher_earnings', 10, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('teacher_id');
            $table->unsignedTinyInteger('rating')->default(5);
            $table->morphs('rateable');
            $table->timestamps();
        });

        Schema::create('user_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->unsignedBigInteger('package_id')->nullable();
            $table->decimal('remaining_minutes', 8, 2)->default(30);
            $table->timestamp('expires_at')->nullable();
            $table->string('status')->default('active');
            $table->boolean('is_gift')->default(false);
            $table->timestamps();
        });
    }

    private function createStudent(string $email = 'student.single@example.com'): User
    {
        $country = Country::firstOrCreate(
            ['code' => 'EG'],
            ['name' => 'Egypt', 'status' => true]
        );

        $user = User::create([
            'name' => 'Single Student',
            'email' => $email,
            'password' => Hash::make('Secret1234'),
            'role' => 'student',
        ]);
        $user->markEmailAsVerified();

        Student::create([
            'user_id' => $user->id,
            'country_id' => $country->id,
            'phone' => '01012345678',
            'gender' => 'male',
        ]);

        UserPackage::create([
            'user_id' => $user->id,
            'remaining_minutes' => 30,
            'status' => 'active',
        ]);

        return $user;
    }

    private function createTeacher(string $email = 'teacher.single@example.com'): array
    {
        $user = User::create([
            'name' => 'Sheikh Single',
            'email' => $email,
            'password' => Hash::make('Secret1234'),
            'role' => 'teacher',
        ]);
        $user->markEmailAsVerified();

        $app = Teacher_application::create([
            'full_name' => 'Sheikh Single',
            'gender' => 'male',
            'email' => $email,
            'phone' => '01111111111',
            'status' => 'approved',
        ]);

        $teacher = Teacher::create([
            'user_id' => $user->id,
            'teacher_application_id' => $app->id,
            'salary' => 0,
            'profile_photo_path' => 'teachers/sample.jpg',
            'minutes' => 0,
            'is_online' => true,
        ]);

        return [$user, $teacher];
    }

    private function configureTestApnsKey(): void
    {
        $config = [
            'curve_name' => 'prime256v1',
            'private_key_type' => OPENSSL_KEYTYPE_EC,
        ];
        $keyResource = @openssl_pkey_new($config);
        if ($keyResource === false) {
            $config['config'] = dirname(PHP_BINARY).'/extras/ssl/openssl.cnf';
            $keyResource = openssl_pkey_new($config);
        }
        $this->assertNotFalse($keyResource);
        openssl_pkey_export($keyResource, $privatePem, null, $config);

        config()->set('services.apns_voip.enabled', true);
        config()->set('services.apns_voip.team_id', 'TEAM123456');
        config()->set('services.apns_voip.key_id', 'KEYID78901');
        config()->set('services.apns_voip.bundle_id', 'com.wartilteacher.app');
        config()->set('services.apns_voip.private_key', $privatePem);
        config()->set('services.apns_voip.production', true);
    }

    public function test_single_device_login_enforced_for_student_preserving_exact_response_contract(): void
    {
        $email = 'student.device@example.com';
        $student = $this->createStudent($email);

        // Device A logs in
        $loginA = $this->postJson('/api/student/login', [
            'email' => $email,
            'password' => 'Secret1234',
        ]);

        $loginA->assertOk()
            ->assertJsonStructure([
                'status',
                'message',
                'data' => ['user', 'profile', 'token', 'is_dependent', 'parent_id'],
            ])
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'تم تسجيل الدخول بنجاح.')
            ->assertJsonMissingPath('data.user.teacher_profile');

        $tokenA = $loginA->json('data.token');
        $this->assertNotEmpty($tokenA);

        $this->withHeader('Authorization', 'Bearer '.$tokenA)
            ->getJson('/api/student/profile')
            ->assertOk();

        // Device B logs in -> immediately revokes Token A
        app('auth')->forgetGuards();
        $loginB = $this->postJson('/api/student/login', [
            'email' => $email,
            'password' => 'Secret1234',
        ]);

        $loginB->assertOk()
            ->assertJsonStructure([
                'status',
                'message',
                'data' => ['user', 'profile', 'token', 'is_dependent', 'parent_id'],
            ])
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'تم تسجيل الدخول بنجاح.')
            ->assertJsonMissingPath('data.user.teacher_profile');

        $tokenB = $loginB->json('data.token');
        $this->assertNotEmpty($tokenB);
        $this->assertNotSame($tokenA, $tokenB);
        $this->assertSame(1, $student->tokens()->count());

        // Token B works
        app('auth')->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$tokenB)
            ->getJson('/api/student/profile')
            ->assertOk();

        // Token A is rejected with 401 Unauthenticated
        app('auth')->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$tokenA)
            ->getJson('/api/student/profile')
            ->assertStatus(401);
    }

    public function test_single_device_login_enforced_for_teacher_preserving_exact_response_contract(): void
    {
        $email = 'teacher.device@example.com';
        [$teacherUser] = $this->createTeacher($email);

        // Device A logs in
        $loginA = $this->postJson('/api/teacher/login', [
            'email' => $email,
            'password' => 'Secret1234',
        ]);

        $loginA->assertOk()
            ->assertJsonStructure(['status', 'message', 'user', 'profile', 'token'])
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'تم تسجيل الدخول بنجاح');

        $tokenA = $loginA->json('token');
        $this->assertNotEmpty($tokenA);

        $this->withHeader('Authorization', 'Bearer '.$tokenA)
            ->getJson('/api/teacher/profile')
            ->assertOk();

        // Device B logs in -> immediately revokes Token A
        app('auth')->forgetGuards();
        $loginB = $this->postJson('/api/teacher/login', [
            'email' => $email,
            'password' => 'Secret1234',
        ]);

        $loginB->assertOk()
            ->assertJsonStructure(['status', 'message', 'user', 'profile', 'token'])
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'تم تسجيل الدخول بنجاح');

        $tokenB = $loginB->json('token');
        $this->assertNotSame($tokenA, $tokenB);
        $this->assertSame(1, $teacherUser->tokens()->count());

        // Token B accesses protected endpoint
        app('auth')->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$tokenB)
            ->getJson('/api/teacher/profile')
            ->assertOk();

        // Token A is rejected with 401
        app('auth')->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$tokenA)
            ->getJson('/api/teacher/profile')
            ->assertStatus(401);
    }

    public function test_single_device_voip_token_and_incoming_call_rings_only_on_latest_device(): void
    {
        Event::fake([IncomingPrivateCall::class]);
        Notification::fake();
        $this->configureTestApnsKey();

        $capturedUrls = [];
        $fakeApns = new class($capturedUrls) extends ApnsVoipService
        {
            public function __construct(private array &$urls) {}

            protected function dispatchHttp2Request(string $url, array $headers, string $jsonBody, int $timeout): array
            {
                $this->urls[] = $url;

                return ['status' => 200, 'body' => '', 'error' => null];
            }
        };
        $this->app->instance(ApnsVoipService::class, $fakeApns);

        $agora = Mockery::mock(AgoraService::class);
        $agora->shouldReceive('generateToken')->andReturn('agora-fake-token');
        $agora->shouldReceive('acquire')->andReturn('res-1');
        $agora->shouldReceive('start')->andReturn('sid-1');
        $this->app->instance(AgoraService::class, $agora);

        $teacherEmail = 'teacher.voip.single@example.com';
        [$teacherUser, $teacher] = $this->createTeacher($teacherEmail);
        $studentUser = $this->createStudent('caller.single@example.com');

        $voipTokenA = str_repeat('aa', 32);
        $voipTokenB = str_repeat('bb', 32);

        // 1. Device A logs in & registers VoIP Token A
        $tokenA = $this->postJson('/api/teacher/login', [
            'email' => $teacherEmail,
            'password' => 'Secret1234',
        ])->assertOk()->json('token');

        $this->withHeader('Authorization', 'Bearer '.$tokenA)
            ->postJson('/api/teacher/voip-token', [
                'voip_token' => $voipTokenA,
                'device_id' => 'iphone-device-a',
            ])
            ->assertOk()
            ->assertJsonStructure([
                'status',
                'message',
                'data' => ['id', 'teacher_id', 'platform', 'environment', 'apns_configured'],
            ])
            ->assertJsonPath('status', true);

        $this->assertSame(1, TeacherVoipToken::where('teacher_id', $teacher->id)->count());
        $this->assertDatabaseHas('teacher_voip_tokens', ['teacher_id' => $teacher->id, 'token' => $voipTokenA]);

        // 2. Device B logs in -> immediately clears Device A's VoIP token AND API token
        app('auth')->forgetGuards();
        $tokenB = $this->postJson('/api/teacher/login', [
            'email' => $teacherEmail,
            'password' => 'Secret1234',
        ])->assertOk()->json('token');

        $this->assertSame(0, TeacherVoipToken::where('teacher_id', $teacher->id)->count());
        $this->assertDatabaseMissing('teacher_voip_tokens', ['token' => $voipTokenA]);

        app('auth')->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$tokenA)
            ->getJson('/api/teacher/profile')
            ->assertStatus(401);

        // 3. Device B registers VoIP Token B
        app('auth')->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$tokenB)
            ->postJson('/api/teacher/voip-token', [
                'voip_token' => $voipTokenB,
                'device_id' => 'iphone-device-b',
            ])
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.teacher_id', $teacher->id);

        $this->assertSame(1, TeacherVoipToken::where('teacher_id', $teacher->id)->count());
        $this->assertDatabaseHas('teacher_voip_tokens', ['teacher_id' => $teacher->id, 'token' => $voipTokenB]);
        $this->assertDatabaseMissing('teacher_voip_tokens', ['token' => $voipTokenA]);

        // 4. Student starts an Agora private call -> APNs VoIP push sent ONLY to Device B
        app('auth')->forgetGuards();
        $studentToken = $this->postJson('/api/student/login', [
            'email' => 'caller.single@example.com',
            'password' => 'Secret1234',
        ])->assertOk()->json('data.token');

        app('auth')->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$studentToken)
            ->postJson('/api/student/call/start', [
                'teacher_id' => $teacher->id,
            ])
            ->assertOk()
            ->assertJsonPath('status', true);

        $this->assertCount(1, $capturedUrls);
        $this->assertStringEndsWith('/3/device/'.$voipTokenB, $capturedUrls[0]);
        $this->assertStringNotContainsString($voipTokenA, $capturedUrls[0]);
    }

    public function test_registering_new_voip_token_replaces_previous_token_for_same_teacher(): void
    {
        [$teacherUser, $teacher] = $this->createTeacher('teacher.replace@example.com');

        $token = $this->postJson('/api/teacher/login', [
            'email' => 'teacher.replace@example.com',
            'password' => 'Secret1234',
        ])->assertOk()->json('token');

        $voipToken1 = str_repeat('11', 32);
        $voipToken2 = str_repeat('22', 32);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/teacher/voip-token', ['voip_token' => $voipToken1])
            ->assertOk();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/teacher/voip-token', ['voip_token' => $voipToken2])
            ->assertOk();

        $this->assertSame(1, TeacherVoipToken::where('teacher_id', $teacher->id)->count());
        $this->assertDatabaseHas('teacher_voip_tokens', ['teacher_id' => $teacher->id, 'token' => $voipToken2]);
        $this->assertDatabaseMissing('teacher_voip_tokens', ['token' => $voipToken1]);
    }

    public function test_logout_revokes_tokens_and_clears_voip_tokens_even_without_voip_payload(): void
    {
        $this->configureTestApnsKey();

        $capturedUrls = [];
        $fakeApns = new class($capturedUrls) extends ApnsVoipService
        {
            public function __construct(private array &$urls) {}

            protected function dispatchHttp2Request(string $url, array $headers, string $jsonBody, int $timeout): array
            {
                $this->urls[] = $url;

                return ['status' => 200, 'body' => '', 'error' => null];
            }
        };

        // 1. Teacher logout without passing voip_token in body still clears VoIP token & API token
        $teacherEmail = 'teacher.logout.clean@example.com';
        [$teacherUser, $teacher] = $this->createTeacher($teacherEmail);

        $teacherToken = $this->postJson('/api/teacher/login', [
            'email' => $teacherEmail,
            'password' => 'Secret1234',
        ])->assertOk()->json('token');

        $this->withHeader('Authorization', 'Bearer '.$teacherToken)
            ->postJson('/api/teacher/voip-token', ['voip_token' => str_repeat('cc', 32)])
            ->assertOk();

        $this->assertSame(1, TeacherVoipToken::where('teacher_id', $teacher->id)->count());

        $this->withHeader('Authorization', 'Bearer '.$teacherToken)
            ->postJson('/api/teacher/logout')
            ->assertOk()
            ->assertExactJson([
                'status' => true,
                'message' => 'تم تسجيل الخروج بنجاح',
            ]);

        $this->assertSame(0, $teacherUser->tokens()->count());
        $this->assertSame(0, TeacherVoipToken::where('teacher_id', $teacher->id)->count());

        app('auth')->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$teacherToken)
            ->getJson('/api/teacher/profile')
            ->assertStatus(401);

        // No incoming call VoIP push is sent to logged-out teacher
        $pushResult = $fakeApns->sendIncomingCallPush($teacher->id, [
            'call_id' => 999,
            'channel_name' => 'private_call_test',
            'student_id' => 1,
            'student_name' => 'Student',
        ]);
        $this->assertSame('no_tokens', $pushResult['skipped'] ?? null);
        $this->assertCount(0, $capturedUrls);

        // 2. Student logout revokes API token cleanly with exact response contract
        $studentEmail = 'student.logout.clean@example.com';
        $studentUser = $this->createStudent($studentEmail);

        app('auth')->forgetGuards();
        $studentToken = $this->postJson('/api/student/login', [
            'email' => $studentEmail,
            'password' => 'Secret1234',
        ])->assertOk()->json('data.token');

        app('auth')->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$studentToken)
            ->postJson('/api/student/logout')
            ->assertOk()
            ->assertExactJson([
                'status' => true,
                'message' => 'تم تسجيل الخروج بنجاح.',
            ]);

        $this->assertSame(0, $studentUser->tokens()->count());

        app('auth')->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$studentToken)
            ->getJson('/api/student/profile')
            ->assertStatus(401);
    }

    public function test_teacher_login_dispatches_instant_session_terminated_broadcast_event(): void
    {
        Event::fake([TeacherSessionTerminated::class]);

        $email = 'teacher.broadcast.ok@example.com';
        [$teacherUser, $teacher] = $this->createTeacher($email);

        $response = $this->postJson('/api/teacher/login', [
            'email' => $email,
            'password' => 'Secret1234',
        ]);

        $response->assertOk()
            ->assertJsonStructure(['status', 'message', 'user', 'profile', 'token'])
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'تم تسجيل الدخول بنجاح')
            ->assertJsonPath('profile.id', $teacher->id);

        Event::assertDispatchedTimes(TeacherSessionTerminated::class, 1);
        Event::assertDispatched(TeacherSessionTerminated::class, function (TeacherSessionTerminated $event) use ($teacher): bool {
            $channels = $event->broadcastOn();
            $payload = $event->broadcastWith();

            return $event instanceof ShouldBroadcastNow
                && $event->teacherId === (int) $teacher->id
                && count($channels) === 1
                && $channels[0] instanceof PrivateChannel
                && $channels[0]->name === 'private-teacher.'.$teacher->id
                && $event->broadcastAs() === 'session.terminated'
                && ($payload['teacher_id'] ?? null) === (int) $teacher->id
                && ($payload['reason'] ?? null) === 'new_device_login'
                && ! empty($payload['terminated_at']);
        });
    }

    public function test_failed_teacher_login_does_not_dispatch_session_terminated_event(): void
    {
        Event::fake([TeacherSessionTerminated::class]);

        $email = 'teacher.broadcast.fail@example.com';
        $this->createTeacher($email);

        $this->postJson('/api/teacher/login', [
            'email' => $email,
            'password' => 'WrongPassword!',
        ])
            ->assertStatus(401)
            ->assertJsonPath('status', false)
            ->assertJsonPath('message', 'البريد الإلكتروني أو كلمة المرور غير صحيحة.');

        Event::assertNotDispatched(TeacherSessionTerminated::class);
    }

    public function test_teacher_login_still_succeeds_and_logs_warning_when_broadcast_fails(): void
    {
        $email = 'teacher.broadcast.outage@example.com';
        [$teacherUser, $teacher] = $this->createTeacher($email);

        $captured = [];

        Broadcast::extend('failing_test_pusher', function () use (&$captured) {
            return new class($captured) extends Broadcaster
            {
                public function __construct(private array &$captured) {}

                public function auth($request)
                {
                    return true;
                }

                public function validAuthenticationResponse($request, $result)
                {
                    return $result;
                }

                public function broadcast(array $channels, $event, array $payload = []): void
                {
                    $this->captured[] = [
                        'channels' => array_map(fn ($ch) => (string) $ch, $channels),
                        'event' => $event,
                        'payload' => $payload,
                    ];

                    throw new \RuntimeException('Simulated Pusher timeout');
                }
            };
        });

        config()->set('broadcasting.connections.failing_test_pusher', ['driver' => 'failing_test_pusher']);
        config()->set('broadcasting.default', 'failing_test_pusher');
        Broadcast::forgetDrivers();

        Log::spy();

        $response = $this->postJson('/api/teacher/login', [
            'email' => $email,
            'password' => 'Secret1234',
        ]);

        $response->assertOk()
            ->assertJsonStructure(['status', 'message', 'user', 'profile', 'token'])
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'تم تسجيل الدخول بنجاح')
            ->assertJsonPath('profile.id', $teacher->id);

        $this->assertNotEmpty($response->json('token'));
        $this->assertCount(1, $captured);
        $this->assertSame(['private-teacher.'.$teacher->id], $captured[0]['channels']);
        $this->assertSame('session.terminated', $captured[0]['event']);
        $this->assertSame((int) $teacher->id, $captured[0]['payload']['teacher_id'] ?? null);

        Log::shouldHaveReceived('warning')
            ->once()
            ->withArgs(fn (string $message): bool => str_contains($message, 'Teacher session.terminated broadcast failed: Simulated Pusher timeout'));
    }
}
