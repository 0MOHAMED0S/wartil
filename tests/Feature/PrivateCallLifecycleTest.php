<?php

namespace Tests\Feature;

use App\Events\CallStatusUpdated;
use App\Events\IncomingPrivateCall;
use App\Events\StudentLeftSession;
use App\Events\TeacherCallEnded;
use App\Events\TeacherStatusChanged;
use App\Jobs\ExpireUnansweredCall;
use App\Models\CallSession;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Teacher_application;
use App\Models\User;
use App\Models\UserPackage;
use App\Services\AgoraService;
use App\Services\PricingEngineService;
use App\Services\PrivateCallLifecycleService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

class PrivateCallLifecycleTest extends TestCase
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
            $table->string('status')->default('pending');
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
            $table->enum('status', ['initiated', 'ongoing', 'ended'])->default('initiated');
            $table->string('agora_resource_id')->nullable();
            $table->string('agora_sid')->nullable();
            $table->text('recording_url')->nullable();
            $table->string('student_region')->nullable();
            $table->decimal('teacher_earnings', 8, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable();
            $table->foreignId('teacher_id')->nullable();
            $table->unsignedInteger('rating')->default(5);
            $table->text('comment')->nullable();
            $table->morphs('rateable');
            $table->timestamps();
        });

        Schema::create('teacher_reports', function (Blueprint $table) {
            $table->id();
            $table->morphs('reportable');
            $table->string('attendance_status')->nullable();
            $table->string('reception_level')->nullable();
            $table->text('notes')->nullable();
            $table->text('session_content')->nullable();
            $table->text('report')->nullable();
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

        // Apply our new migrations directly to confirm status expansion and VoIP tokens table work on SQLite too
        $migration = require base_path('database/migrations/2026_11_28_204000_update_status_in_call_sessions_table.php');
        $migration->up();
        $voipMigration = require base_path('database/migrations/2026_12_05_153000_create_teacher_voip_tokens_table.php');
        $voipMigration->up();
    }

    private function mockExternalServices(): void
    {
        $agora = Mockery::mock(AgoraService::class);
        $agora->shouldReceive('generateToken')->andReturn('fake-agora-token');
        $agora->shouldReceive('acquire')->andReturn('res-123');
        $agora->shouldReceive('start')->andReturn('sid-123');
        $agora->shouldReceive('stop')->andReturn('records/sessions/test.m3u8');
        $this->app->instance(AgoraService::class, $agora);

        $pricing = Mockery::mock(PricingEngineService::class);
        $pricing->shouldReceive('processSessionEarnings')->andReturn([
            'region'   => 'eg',
            'earnings' => 10,
        ]);
        $this->app->instance(PricingEngineService::class, $pricing);
    }

    private function createStudentAndTeacher(int $minutes = 30): array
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

        $teacherUser = User::create([
            'name'     => 'معلم اختبار',
            'email'    => 'teacher_' . uniqid() . '@example.com',
            'password' => bcrypt('password123'),
            'role'     => 'teacher',
        ]);
        $application = Teacher_application::create([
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
            'teacher_application_id' => $application->id,
            'salary'                 => 0,
            'profile_photo_path'     => 'teachers/photos/sample.jpg',
            'minutes'                => 0,
            'is_online'              => true,
        ]);

        return [$studentUser, $teacherUser, $teacher];
    }

    public function test_start_call_includes_student_id_in_incoming_call_and_queues_timeout_job(): void
    {
        $this->mockExternalServices();
        Event::fake([IncomingPrivateCall::class]);
        Queue::fake();
        config()->set('queue.default', 'database');

        [$studentUser, , $teacher] = $this->createStudentAndTeacher();
        Sanctum::actingAs($studentUser);

        $response = $this->postJson('/api/student/call/start', [
            'teacher_id' => $teacher->id,
        ]);

        $response->assertOk()->assertJsonPath('status', true);
        $callId = $response->json('data.call_id');

        Event::assertDispatched(IncomingPrivateCall::class, function (IncomingPrivateCall $event) use ($teacher, $studentUser, $callId) {
            return (int) $event->teacherId === (int) $teacher->id
                && (int) $event->callData['call_id'] === (int) $callId
                && (int) $event->callData['student_id'] === (int) $studentUser->id
                && $event->callData['student_name'] === $studentUser->name;
        });

        Queue::assertPushed(ExpireUnansweredCall::class, function (ExpireUnansweredCall $job) use ($callId) {
            return $job->callId === $callId && $job->delay !== null;
        });
    }

    public function test_student_cancelling_ringing_call_broadcasts_cancelled_to_teacher_and_is_idempotent(): void
    {
        $this->mockExternalServices();
        Event::fake([CallStatusUpdated::class, TeacherCallEnded::class]);

        [$studentUser, , $teacher] = $this->createStudentAndTeacher();
        $call = CallSession::create([
            'student_id'   => $studentUser->id,
            'teacher_id'   => $teacher->id,
            'channel_name' => 'private_call_cancel_' . uniqid(),
            'status'       => 'initiated',
        ]);

        Sanctum::actingAs($studentUser);

        // Using the /call/end/{callId} alias as well as /call/{callId}/end
        $firstResponse = $this->postJson("/api/student/call/end/{$call->id}");
        $firstResponse->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.status', 'cancelled');

        Event::assertDispatched(TeacherCallEnded::class, function (TeacherCallEnded $event) use ($teacher, $call) {
            return (int) $event->teacherId === (int) $teacher->id
                && $event->broadcastAs() === 'call.ended'
                && $event->broadcastWith() === [
                    'call_id' => $call->id,
                    'status'  => 'cancelled',
                ];
        });

        Event::assertDispatched(CallStatusUpdated::class, function (CallStatusUpdated $event) use ($studentUser, $call) {
            return (int) $event->studentUserId === (int) $studentUser->id
                && $event->broadcastWith()['call_id'] === $call->id
                && $event->broadcastWith()['status'] === 'cancelled';
        });

        // Second call (idempotent) succeeds cleanly and does not re-broadcast
        Event::fake([CallStatusUpdated::class, TeacherCallEnded::class]);
        $secondResponse = $this->postJson("/api/student/call/{$call->id}/end");
        $secondResponse->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.status', 'cancelled');

        Event::assertNotDispatched(TeacherCallEnded::class);
        Event::assertNotDispatched(CallStatusUpdated::class);
    }

    public function test_ending_ongoing_call_broadcasts_ended_to_teacher_and_student_without_double_deduction(): void
    {
        $this->mockExternalServices();
        Event::fake([CallStatusUpdated::class, TeacherCallEnded::class]);

        [$studentUser, , $teacher] = $this->createStudentAndTeacher(20);
        $call = CallSession::create([
            'student_id'   => $studentUser->id,
            'teacher_id'   => $teacher->id,
            'channel_name' => 'private_call_end_' . uniqid(),
            'status'       => 'ongoing',
            'started_at'   => now()->subSeconds(90), // 2 minutes ceil
        ]);

        Sanctum::actingAs($studentUser);

        $firstResponse = $this->postJson("/api/student/call/{$call->id}/end");
        $firstResponse->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.status', 'ended')
            ->assertJsonPath('data.call_duration_minutes', 2)
            ->assertJsonPath('data.student_remaining_minutes', 18);

        Event::assertDispatched(TeacherCallEnded::class, function (TeacherCallEnded $event) use ($teacher, $call) {
            return (int) $event->teacherId === (int) $teacher->id
                && $event->broadcastWith() === [
                    'call_id' => $call->id,
                    'status'  => 'ended',
                ];
        });

        // Second endCall is idempotent and preserves remaining minutes
        $secondResponse = $this->postJson("/api/student/call/{$call->id}/end");
        $secondResponse->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.status', 'ended')
            ->assertJsonPath('data.student_remaining_minutes', 18);
    }

    public function test_unanswered_call_expires_as_missed_after_timeout_and_end_call_remains_idempotent(): void
    {
        $this->mockExternalServices();
        Event::fake([CallStatusUpdated::class, TeacherCallEnded::class]);

        [$studentUser, $teacherUser, $teacher] = $this->createStudentAndTeacher();
        $call = CallSession::create([
            'student_id'   => $studentUser->id,
            'teacher_id'   => $teacher->id,
            'channel_name' => 'private_call_missed_' . uniqid(),
            'status'       => 'initiated',
        ]);
        $call->forceFill([
            'created_at' => now()->subSeconds(PrivateCallLifecycleService::RINGING_TIMEOUT_SECONDS + 1),
        ])->save();

        $this->artisan('calls:expire-missed')->assertSuccessful();

        $this->assertDatabaseHas('call_sessions', [
            'id'     => $call->id,
            'status' => 'missed',
        ]);

        Event::assertDispatched(TeacherCallEnded::class, function (TeacherCallEnded $event) use ($teacher, $call) {
            return (int) $event->teacherId === (int) $teacher->id
                && $event->broadcastWith() === [
                    'call_id' => $call->id,
                    'status'  => 'missed',
                ];
        });

        Event::assertDispatched(CallStatusUpdated::class, function (CallStatusUpdated $event) use ($studentUser, $call) {
            return (int) $event->studentUserId === (int) $studentUser->id
                && $event->broadcastWith()['status'] === 'missed';
        });

        // Subsequent endCall after missed returns success cleanly
        Sanctum::actingAs($studentUser);
        $this->postJson("/api/student/call/{$call->id}/end")
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.status', 'missed');

        // getCallDetail returns missed status
        $this->getJson("/api/student/calls/{$call->id}")
            ->assertOk()
            ->assertJsonPath('data.status', 'missed');

        Sanctum::actingAs($teacherUser);
        $this->getJson("/api/teacher/calls/{$call->id}")
            ->assertOk()
            ->assertJsonPath('data.status', 'missed');
    }

    public function test_ongoing_call_is_not_marked_missed_by_timeout_job(): void
    {
        $this->mockExternalServices();
        Event::fake([CallStatusUpdated::class, TeacherCallEnded::class]);

        [$studentUser, , $teacher] = $this->createStudentAndTeacher();
        $call = CallSession::create([
            'student_id'   => $studentUser->id,
            'teacher_id'   => $teacher->id,
            'channel_name' => 'private_call_ongoing_' . uniqid(),
            'status'       => 'ongoing',
            'started_at'   => now()->subSeconds(40),
        ]);

        (new ExpireUnansweredCall($call->id))->handle($this->app->make(PrivateCallLifecycleService::class));

        $this->assertDatabaseHas('call_sessions', [
            'id'     => $call->id,
            'status' => 'ongoing',
        ]);
        Event::assertNotDispatched(TeacherCallEnded::class);
    }

    public function test_teacher_rejecting_ringing_call_marks_rejected_and_teacher_cannot_join_cancelled_call(): void
    {
        $this->mockExternalServices();
        Event::fake([CallStatusUpdated::class, TeacherCallEnded::class]);

        [$studentUser, $teacherUser, $teacher] = $this->createStudentAndTeacher();
        $call = CallSession::create([
            'student_id'   => $studentUser->id,
            'teacher_id'   => $teacher->id,
            'channel_name' => 'private_call_reject_' . uniqid(),
            'status'       => 'initiated',
        ]);

        Sanctum::actingAs($teacherUser);
        $this->postJson("/api/teacher/call/{$call->id}/end")
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.status', 'rejected');

        Event::assertDispatched(CallStatusUpdated::class, function (CallStatusUpdated $event) use ($studentUser, $call) {
            return (int) $event->studentUserId === (int) $studentUser->id
                && $event->broadcastWith()['call_id'] === $call->id
                && $event->broadcastWith()['status'] === 'rejected';
        });

        // Teacher cannot join a call that is already cancelled/rejected/missed
        $this->postJson("/api/teacher/call/{$call->id}/join")
            ->assertStatus(400)
            ->assertJsonPath('status', false);
    }

    public function test_teacher_joining_call_broadcasts_ongoing_to_student(): void
    {
        $this->mockExternalServices();
        Event::fake([CallStatusUpdated::class]);

        [$studentUser, $teacherUser, $teacher] = $this->createStudentAndTeacher();
        $call = CallSession::create([
            'student_id'   => $studentUser->id,
            'teacher_id'   => $teacher->id,
            'channel_name' => 'private_call_join_' . uniqid(),
            'status'       => 'initiated',
        ]);

        Sanctum::actingAs($teacherUser);
        $this->postJson("/api/teacher/call/{$call->id}/join")
            ->assertOk()
            ->assertJsonPath('status', true);

        $this->assertDatabaseHas('call_sessions', [
            'id'     => $call->id,
            'status' => 'ongoing',
        ]);

        Event::assertDispatched(CallStatusUpdated::class, function (CallStatusUpdated $event) use ($studentUser, $call) {
            return (int) $event->studentUserId === (int) $studentUser->id
                && $event->broadcastAs() === 'call.status.updated'
                && $event->broadcastWith() === [
                    'call_id'          => $call->id,
                    'status'           => 'ongoing',
                    'duration_minutes' => 0,
                ];
        });
    }

    public function test_end_call_with_timeout_reason_marks_missed_instead_of_rejected(): void
    {
        $this->mockExternalServices();
        Event::fake([CallStatusUpdated::class, TeacherCallEnded::class]);

        [$studentUser, $teacherUser, $teacher] = $this->createStudentAndTeacher();
        $call = CallSession::create([
            'student_id'   => $studentUser->id,
            'teacher_id'   => $teacher->id,
            'channel_name' => 'private_call_timeout_reason_' . uniqid(),
            'status'       => 'initiated',
        ]);

        Sanctum::actingAs($teacherUser);
        $this->postJson("/api/teacher/call/{$call->id}/end", ['reason' => 'timeout'])
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.status', 'missed');

        $this->assertDatabaseHas('call_sessions', [
            'id'     => $call->id,
            'status' => 'missed',
        ]);

        Event::assertDispatched(CallStatusUpdated::class, function (CallStatusUpdated $event) use ($studentUser, $call) {
            return (int) $event->studentUserId === (int) $studentUser->id
                && $event->broadcastWith()['call_id'] === $call->id
                && $event->broadcastWith()['status'] === 'missed';
        });

        Event::assertDispatched(TeacherCallEnded::class, function (TeacherCallEnded $event) use ($teacher, $call) {
            return (int) $event->teacherId === (int) $teacher->id
                && $event->broadcastWith() === [
                    'call_id' => $call->id,
                    'status'  => 'missed',
                ];
        });
    }

    public function test_student_left_and_teacher_status_changed_payloads_are_flat_top_level(): void
    {
        $leftEvent = new StudentLeftSession(7, [
            'call_session_id' => 10,
            'student_name'    => 'طالب اختبار',
            'event'           => 'student_left',
        ]);

        $this->assertSame([
            'call_session_id' => 10,
            'student_name'    => 'طالب اختبار',
            'event'           => 'student_left',
        ], $leftEvent->broadcastWith());

        $statusEvent = new TeacherStatusChanged(7, true);
        $this->assertSame([
            'teacher_id' => 7,
            'is_online'  => true,
            'teacherId'  => 7,
            'isOnline'   => true,
        ], $statusEvent->broadcastWith());
    }
}

