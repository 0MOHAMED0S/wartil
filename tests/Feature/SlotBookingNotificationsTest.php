<?php

namespace Tests\Feature;

use App\Events\StudentJoinedSession;
use App\Events\TeacherStartedSession;
use App\Models\SlotBooking;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Teacher_application;
use App\Models\TeacherSlot;
use App\Models\User;
use App\Notifications\DynamicNotification;
use Carbon\Carbon;
use Illuminate\Broadcasting\Broadcasters\Broadcaster;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Notifications\Dispatcher as NotificationDispatcher;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

class SlotBookingNotificationsTest extends TestCase
{
    private const TEST_APP_ID = '0123456789abcdef0123456789abcdef';

    private const TEST_APP_CERT = 'fedcba9876543210fedcba9876543210';

    protected function setUp(): void
    {
        parent::setUp();

        $this->configureInMemorySqlite();
        $this->createSchema();
        $this->configureAgora();

        Cache::flush();
        Http::fake([
            'https://api.agora.io/v1/apps/*/cloud_recording/acquire' => Http::response(['resourceId' => 'res_notif_test_1'], 200),
            'https://api.agora.io/v1/apps/*/cloud_recording/resourceid/*/mode/mix/start' => Http::response(['sid' => 'sid_notif_test_1'], 200),
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function configureInMemorySqlite(): void
    {
        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => false,
        ]);

        DB::purge('sqlite');
        DB::reconnect('sqlite');
    }

    private function configureAgora(): void
    {
        Config::set('services.agora', [
            'app_id' => self::TEST_APP_ID,
            'app_certificate' => self::TEST_APP_CERT,
            'customer_id' => 'agora_notif_cid',
            'customer_certificate' => 'agora_notif_csec',
            'recorder_uid' => 2000000999,
            'timeout' => 10,
            'storage_vendor' => 11,
            'storage_region' => 0,
            'storage_bucket' => 'wartil-r2-test',
            'storage_access_key' => 'r2_key',
            'storage_secret_key' => 'r2_secret',
            'storage_endpoint' => 'https://acct.r2.cloudflarestorage.com',
            'public_url' => 'https://pub-r2.wartil.com',
        ]);
    }

    private function createSchema(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('role')->default('student');
            $table->boolean('privacy_agree')->default(true);
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('teacher_applications', function (Blueprint $table) {
            $table->id();
            $table->string('full_name')->nullable();
            $table->string('email')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->string('status')->default('approved');
            $table->timestamps();
        });

        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('teacher_application_id')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->decimal('salary', 10, 2)->default(0);
            $table->decimal('balance', 10, 2)->default(0);
            $table->integer('minutes')->default(0);
            $table->boolean('is_online')->default(true);
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('country_id')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('teacher_slots', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('teacher_id');
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');
            $table->boolean('is_booked')->default(true);
            $table->timestamps();
        });

        Schema::create('slot_bookings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('teacher_slot_id');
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

        Schema::create('ratings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('teacher_id');
            $table->unsignedTinyInteger('rating')->default(5);
            $table->morphs('rateable');
            $table->timestamps();
        });
    }

    private function createTeacherPair(string $name = 'الشيخ إبراهيم', string $photo = 'teachers/ibrahim.jpg'): array
    {
        $user = User::create([
            'name' => $name,
            'email' => 'teacher_'.uniqid().'@wartil.test',
            'password' => Hash::make('Secret1234'),
            'role' => 'teacher',
        ]);

        $app = Teacher_application::create([
            'full_name' => $name,
            'email' => $user->email,
            'profile_photo_path' => $photo,
            'status' => 'approved',
        ]);

        $teacher = Teacher::create([
            'user_id' => $user->id,
            'teacher_application_id' => $app->id,
            'profile_photo_path' => $photo,
            'is_online' => true,
        ]);

        return [$user, $teacher];
    }

    private function createStudentUser(string $name = 'الطالب أنس', ?string $photo = 'students/anas.jpg'): User
    {
        $user = User::create([
            'name' => $name,
            'email' => 'student_'.uniqid().'@wartil.test',
            'password' => Hash::make('Secret1234'),
            'role' => 'student',
        ]);

        Student::create([
            'user_id' => $user->id,
            'profile_photo_path' => $photo,
        ]);

        return $user->fresh('studentProfile');
    }

    private function createBookedSlot(
        Teacher $teacher,
        User $student,
        string $date,
        string $startTime,
        string $endTime,
        string $status = 'scheduled',
        array $bookingOverrides = []
    ): array {
        $slot = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => $date,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'is_booked' => true,
        ]);

        $booking = SlotBooking::create(array_merge([
            'user_id' => $student->id,
            'teacher_slot_id' => $slot->id,
            'deducted_minutes' => 30,
            'status' => $status,
            'channel_name' => 'scheduled_notif_'.uniqid(),
        ], $bookingOverrides));

        return [$slot, $booking];
    }

    public function test_1_teacher_start_broadcasts_instant_pusher_and_sends_rich_dynamic_notification_to_student(): void
    {
        Event::fake([TeacherStartedSession::class]);
        Notification::fake();

        Carbon::setTestNow(Carbon::parse('2026-12-20 14:00:00'));

        [$teacherUser, $teacher] = $this->createTeacherPair('الشيخ إبراهيم', 'teachers/ibrahim.jpg');
        $student = $this->createStudentUser('الطالب أنس');
        [$slot, $booking] = $this->createBookedSlot($teacher, $student, '2026-12-20', '14:00:00', '14:30:00');

        Sanctum::actingAs($teacherUser);
        $this->postJson('/api/teacher/bookings/start', ['call_session_id' => $booking->id])
            ->assertStatus(200)
            ->assertJsonStructure(['status', 'data' => ['token', 'channel', 'uid', 'is_recording']])
            ->assertJsonPath('status', true);

        Event::assertDispatchedTimes(TeacherStartedSession::class, 1);
        Event::assertDispatched(TeacherStartedSession::class, function (TeacherStartedSession $event) use ($student, $booking, $slot, $teacher): bool {
            $channels = $event->broadcastOn();
            $details = $event->broadcastWith()['call_details'] ?? [];

            return $event instanceof ShouldBroadcastNow
                && count($channels) === 1
                && $channels[0] instanceof PrivateChannel
                && $channels[0]->name === 'private-student.'.$student->id
                && $event->broadcastAs() === 'TeacherStartedSession'
                && ($details['call_session_id'] ?? null) === (int) $booking->id
                && ($details['booking_id'] ?? null) === (int) $booking->id
                && ($details['slot_id'] ?? null) === (int) $slot->id
                && ($details['teacher_id'] ?? null) === (int) $teacher->id
                && ($details['teacher_name'] ?? null) === 'الشيخ إبراهيم'
                && str_contains((string) ($details['teacher_photo'] ?? ''), '/storage/teachers/ibrahim.jpg')
                && ($details['channel_name'] ?? null) === $booking->channel_name
                && ($details['date'] ?? null) === '2026-12-20'
                && ($details['start_time'] ?? null) === '14:00:00'
                && ($details['end_time'] ?? null) === '14:30:00'
                && ($details['action'] ?? null) === 'join_booked_session';
        });

        Notification::assertSentToTimes($student, DynamicNotification::class, 1);
        Notification::assertSentTo($student, DynamicNotification::class, function (DynamicNotification $n) use ($booking): bool {
            return $n->title === 'بدأت حصتك الآن 🎥'
                && $n->body === 'المعلم الشيخ إبراهيم دخل غرفة الحصة المجدولة الآن وهو بانتظارك للبدء.'
                && $n->type === 'teacher_started_session'
                && ($n->extraData['booking_id'] ?? null) === (int) $booking->id
                && ($n->extraData['action'] ?? null) === 'join_booked_session';
        });

        // Tailored body when student was ALREADY inside the room
        [$slot2, $booking2] = $this->createBookedSlot(
            $teacher,
            $student,
            '2026-12-20',
            '14:00:00',
            '14:30:00',
            'ongoing',
            ['student_joined_at' => now()->subMinute()]
        );

        $this->postJson('/api/teacher/bookings/start', ['call_session_id' => $booking2->id])->assertStatus(200);

        Notification::assertSentTo($student, DynamicNotification::class, function (DynamicNotification $n) use ($booking2): bool {
            return ($n->extraData['booking_id'] ?? null) === (int) $booking2->id
                && $n->body === 'المعلم الشيخ إبراهيم دخل غرفة الحصة الآن.';
        });
    }

    public function test_2_student_join_broadcasts_instant_pusher_and_sends_rich_dynamic_notification_to_teacher(): void
    {
        Event::fake([StudentJoinedSession::class]);
        Notification::fake();

        Carbon::setTestNow(Carbon::parse('2026-12-20 14:02:00'));

        [$teacherUser, $teacher] = $this->createTeacherPair('الشيخ طارق');
        $student = $this->createStudentUser('الطالب معاذ', 'students/moaz.jpg');
        [$slot, $booking] = $this->createBookedSlot($teacher, $student, '2026-12-20', '14:00:00', '14:30:00');

        Sanctum::actingAs($student);
        $this->postJson('/api/student/bookings/join', ['call_session_id' => $booking->id])
            ->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => ['call_session_id', 'channel_name', 'agora_token', 'uid', 'teacher_name'],
            ])
            ->assertJsonPath('status', true);

        Event::assertDispatchedTimes(StudentJoinedSession::class, 1);
        Event::assertDispatched(StudentJoinedSession::class, function (StudentJoinedSession $event) use ($teacher, $student, $booking, $slot): bool {
            $channels = $event->broadcastOn();
            $details = $event->broadcastWith()['call_details'] ?? [];

            return $event instanceof ShouldBroadcastNow
                && count($channels) === 1
                && $channels[0] instanceof PrivateChannel
                && $channels[0]->name === 'private-teacher.'.$teacher->id
                && $event->broadcastAs() === 'StudentJoined'
                && ($details['call_session_id'] ?? null) === (int) $booking->id
                && ($details['booking_id'] ?? null) === (int) $booking->id
                && ($details['slot_id'] ?? null) === (int) $slot->id
                && ($details['student_id'] ?? null) === (int) $student->id
                && ($details['student_name'] ?? null) === 'الطالب معاذ'
                && str_contains((string) ($details['student_photo'] ?? ''), '/storage/students/moaz.jpg')
                && ($details['channel_name'] ?? null) === $booking->channel_name
                && ($details['date'] ?? null) === '2026-12-20'
                && ($details['start_time'] ?? null) === '14:00:00'
                && ($details['end_time'] ?? null) === '14:30:00'
                && ($details['action'] ?? null) === 'start_booked_session';
        });

        Notification::assertSentToTimes($teacherUser, DynamicNotification::class, 1);
        Notification::assertSentTo($teacherUser, DynamicNotification::class, function (DynamicNotification $n) use ($booking): bool {
            return $n->title === 'الطالب في غرفة الحصة ⏳'
                && $n->body === 'انضم الطالب الطالب معاذ إلى الحصة المجدولة الآن، يمكنك الدخول والبدء.'
                && $n->type === 'student_joined'
                && ($n->extraData['booking_id'] ?? null) === (int) $booking->id
                && ($n->extraData['action'] ?? null) === 'start_booked_session';
        });

        // Tailored body when teacher was ALREADY inside the room
        [$slot2, $booking2] = $this->createBookedSlot(
            $teacher,
            $student,
            '2026-12-20',
            '14:00:00',
            '14:30:00',
            'ongoing',
            ['teacher_joined_at' => now()->subMinute()]
        );

        $this->postJson('/api/student/bookings/join', ['call_session_id' => $booking2->id])->assertStatus(200);

        Notification::assertSentTo($teacherUser, DynamicNotification::class, function (DynamicNotification $n) use ($booking2): bool {
            return ($n->extraData['booking_id'] ?? null) === (int) $booking2->id
                && $n->body === 'انضم الطالب الطالب معاذ إلى غرفة الحصة الآن.';
        });
    }

    public function test_3_anti_spam_rejoin_cooldown_suppresses_duplicate_pushes_for_120s_then_allows_fresh_push(): void
    {
        Event::fake([TeacherStartedSession::class, StudentJoinedSession::class]);
        Notification::fake();

        Carbon::setTestNow(Carbon::parse('2026-12-20 14:00:00'));

        [$teacherUser, $teacher] = $this->createTeacherPair('الشيخ علي');
        $student = $this->createStudentUser('الطالب زيد');
        [$slot, $booking] = $this->createBookedSlot($teacher, $student, '2026-12-20', '14:00:00', '14:30:00');

        // Teacher starts twice within 30s -> 2 Pusher broadcasts, ONLY 1 DynamicNotification
        Sanctum::actingAs($teacherUser);
        $this->postJson('/api/teacher/bookings/start', ['call_session_id' => $booking->id])->assertStatus(200);

        Carbon::setTestNow(Carbon::parse('2026-12-20 14:00:30'));
        $this->postJson('/api/teacher/bookings/start', ['call_session_id' => $booking->id])->assertStatus(200);

        Event::assertDispatchedTimes(TeacherStartedSession::class, 2);
        Notification::assertSentToTimes($student, DynamicNotification::class, 1);

        // After 3 minutes (> 120s cooldown) -> fresh DynamicNotification allowed (total = 2)
        Carbon::setTestNow(Carbon::parse('2026-12-20 14:03:30'));
        $this->postJson('/api/teacher/bookings/start', ['call_session_id' => $booking->id])->assertStatus(200);

        Event::assertDispatchedTimes(TeacherStartedSession::class, 3);
        Notification::assertSentToTimes($student, DynamicNotification::class, 2);

        // Student joins twice within 30s -> 2 Pusher broadcasts, ONLY 1 DynamicNotification
        Sanctum::actingAs($student);
        $this->postJson('/api/student/bookings/join', ['call_session_id' => $booking->id])->assertStatus(200);

        Carbon::setTestNow(Carbon::parse('2026-12-20 14:04:00'));
        $this->postJson('/api/student/bookings/join', ['call_session_id' => $booking->id])->assertStatus(200);

        Event::assertDispatchedTimes(StudentJoinedSession::class, 2);
        Notification::assertSentToTimes($teacherUser, DynamicNotification::class, 1);

        // After 3 minutes -> fresh DynamicNotification allowed (total = 2)
        Carbon::setTestNow(Carbon::parse('2026-12-20 14:07:00'));
        $this->postJson('/api/student/bookings/join', ['call_session_id' => $booking->id])->assertStatus(200);

        Event::assertDispatchedTimes(StudentJoinedSession::class, 3);
        Notification::assertSentToTimes($teacherUser, DynamicNotification::class, 2);
    }

    public function test_4_fault_isolation_keeps_start_and_join_200_when_broadcast_or_notification_throws(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-20 14:05:00'));

        [$teacherUser, $teacher] = $this->createTeacherPair('الشيخ ياسين');
        $student = $this->createStudentUser('الطالب حمزة');
        [$slot, $booking] = $this->createBookedSlot($teacher, $student, '2026-12-20', '14:00:00', '14:30:00');

        // A. Pusher throws -> DynamicNotification STILL fires & startBookedSession still returns 200
        Broadcast::extend('failing_booking_pusher', function () {
            return new class extends Broadcaster
            {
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
                    throw new \RuntimeException('Pusher connection refused');
                }
            };
        });
        config()->set('broadcasting.connections.failing_booking_pusher', ['driver' => 'failing_booking_pusher']);
        config()->set('broadcasting.default', 'failing_booking_pusher');
        Broadcast::forgetDrivers();

        Notification::fake();
        Log::spy();

        Sanctum::actingAs($teacherUser);
        $this->postJson('/api/teacher/bookings/start', ['call_session_id' => $booking->id])
            ->assertStatus(200)
            ->assertJsonStructure(['status', 'data' => ['token', 'channel', 'uid', 'is_recording']])
            ->assertJsonPath('status', true);

        Notification::assertSentToTimes($student, DynamicNotification::class, 1);
        Log::shouldHaveReceived('warning')
            ->atLeast()->once()
            ->withArgs(fn (string $msg): bool => str_contains($msg, 'TeacherStartedSession broadcast failed: Pusher connection refused'));

        // B. Notification dispatcher throws -> Pusher STILL fires & both startBookedSession and joinBookedSession return 200
        config()->set('broadcasting.default', 'null');
        Broadcast::forgetDrivers();
        Cache::flush();

        Event::fake([TeacherStartedSession::class, StudentJoinedSession::class]);

        $failingDispatcher = Mockery::mock(NotificationDispatcher::class);
        $failingDispatcher->shouldReceive('send')->andThrow(new \RuntimeException('OneSignal 503 outage'));
        $failingDispatcher->shouldReceive('sendNow')->andThrow(new \RuntimeException('OneSignal 503 outage'));
        $this->app->instance(NotificationDispatcher::class, $failingDispatcher);

        Sanctum::actingAs($teacherUser);
        $this->postJson('/api/teacher/bookings/start', ['call_session_id' => $booking->id])
            ->assertStatus(200)
            ->assertJsonPath('status', true);
        Event::assertDispatchedTimes(TeacherStartedSession::class, 1);

        Sanctum::actingAs($student);
        $this->postJson('/api/student/bookings/join', ['call_session_id' => $booking->id])
            ->assertStatus(200)
            ->assertJsonStructure(['status', 'message', 'data' => ['call_session_id', 'channel_name', 'agora_token', 'uid', 'teacher_name']])
            ->assertJsonPath('status', true);
        Event::assertDispatchedTimes(StudentJoinedSession::class, 1);
    }

    public function test_5_scheduled_starting_soon_reminder_fires_once_for_both_student_and_teacher(): void
    {
        Notification::fake();

        [$teacherUser, $teacher] = $this->createTeacherPair('الشيخ عبدالكريم');
        $student = $this->createStudentUser('الطالب بلال');
        [$slot, $booking] = $this->createBookedSlot($teacher, $student, '2026-12-20', '15:00:00', '15:30:00');

        // 10 minutes before start_time (14:50:00)
        Carbon::setTestNow(Carbon::parse('2026-12-20 14:50:00'));
        Artisan::call('bookings:send-reminders');

        Notification::assertSentToTimes($student, DynamicNotification::class, 1);
        Notification::assertSentTo($student, DynamicNotification::class, function (DynamicNotification $n) use ($booking, $slot, $teacher): bool {
            return $n->title === 'اقترب موعد حصتك ⏰'
                && str_contains($n->body, 'الشيخ عبدالكريم')
                && str_contains($n->body, '03:00 PM')
                && $n->type === 'booking_starting_soon'
                && ($n->extraData['booking_id'] ?? null) === (int) $booking->id
                && ($n->extraData['call_session_id'] ?? null) === (int) $booking->id
                && ($n->extraData['slot_id'] ?? null) === (int) $slot->id
                && ($n->extraData['teacher_id'] ?? null) === (int) $teacher->id
                && ($n->extraData['action'] ?? null) === 'open_booking';
        });

        Notification::assertSentToTimes($teacherUser, DynamicNotification::class, 1);
        Notification::assertSentTo($teacherUser, DynamicNotification::class, function (DynamicNotification $n) use ($booking, $student): bool {
            return $n->title === 'اقترب موعد حصتك القادمة ⏰'
                && str_contains($n->body, 'الطالب بلال')
                && str_contains($n->body, '03:00 PM')
                && $n->type === 'booking_starting_soon'
                && ($n->extraData['booking_id'] ?? null) === (int) $booking->id
                && ($n->extraData['student_id'] ?? null) === (int) $student->id
                && ($n->extraData['action'] ?? null) === 'open_booking';
        });

        // Re-running 1 minute later (14:51:00) sends ZERO duplicates
        Carbon::setTestNow(Carbon::parse('2026-12-20 14:51:00'));
        Artisan::call('bookings:send-reminders');

        Notification::assertSentToTimes($student, DynamicNotification::class, 1);
        Notification::assertSentToTimes($teacherUser, DynamicNotification::class, 1);
    }

    public function test_6_scheduled_started_now_reminder_fires_once_and_respects_smart_skip(): void
    {
        Notification::fake();

        Carbon::setTestNow(Carbon::parse('2026-12-20 16:00:00'));

        // Case A: Neither joined yet -> BOTH student and teacher receive booking_started_now once
        [$teacherUserA, $teacherA] = $this->createTeacherPair('الشيخ أ');
        $studentA = $this->createStudentUser('الطالب أ');
        [, $bookingA] = $this->createBookedSlot($teacherA, $studentA, '2026-12-20', '16:00:00', '16:30:00');

        // Case B: Teacher already joined -> ONLY student receives booking_started_now
        [$teacherUserB, $teacherB] = $this->createTeacherPair('الشيخ ب');
        $studentB = $this->createStudentUser('الطالب ب');
        [, $bookingB] = $this->createBookedSlot(
            $teacherB,
            $studentB,
            '2026-12-20',
            '16:00:00',
            '16:30:00',
            'ongoing',
            ['teacher_joined_at' => now()->subMinutes(2)]
        );

        // Case C: Student already joined -> ONLY teacher receives booking_started_now
        [$teacherUserC, $teacherC] = $this->createTeacherPair('الشيخ ج');
        $studentC = $this->createStudentUser('الطالب ج');
        [, $bookingC] = $this->createBookedSlot(
            $teacherC,
            $studentC,
            '2026-12-20',
            '16:00:00',
            '16:30:00',
            'ongoing',
            ['student_joined_at' => now()->subMinutes(2)]
        );

        // Case D: Both already joined -> NEITHER receives booking_started_now
        [$teacherUserD, $teacherD] = $this->createTeacherPair('الشيخ د');
        $studentD = $this->createStudentUser('الطالب د');
        $this->createBookedSlot(
            $teacherD,
            $studentD,
            '2026-12-20',
            '16:00:00',
            '16:30:00',
            'ongoing',
            [
                'teacher_joined_at' => now()->subMinutes(2),
                'student_joined_at' => now()->subMinute(),
            ]
        );

        Artisan::call('bookings:send-reminders');

        // Case A assertions
        Notification::assertSentToTimes($studentA, DynamicNotification::class, 1);
        Notification::assertSentTo($studentA, DynamicNotification::class, function (DynamicNotification $n) use ($bookingA): bool {
            return $n->title === 'بدأ موعد حصتك الآن 🎥'
                && $n->type === 'booking_started_now'
                && ($n->extraData['booking_id'] ?? null) === (int) $bookingA->id
                && ($n->extraData['action'] ?? null) === 'join_booked_session';
        });
        Notification::assertSentToTimes($teacherUserA, DynamicNotification::class, 1);
        Notification::assertSentTo($teacherUserA, DynamicNotification::class, function (DynamicNotification $n) use ($bookingA): bool {
            return $n->title === 'بدأ موعد حصتك الآن 🎥'
                && $n->type === 'booking_started_now'
                && ($n->extraData['booking_id'] ?? null) === (int) $bookingA->id
                && ($n->extraData['action'] ?? null) === 'start_booked_session';
        });

        // Case B: teacher skipped, student notified
        Notification::assertSentToTimes($studentB, DynamicNotification::class, 1);
        Notification::assertNothingSentTo($teacherUserB);

        // Case C: student skipped, teacher notified
        Notification::assertNothingSentTo($studentC);
        Notification::assertSentToTimes($teacherUserC, DynamicNotification::class, 1);

        // Case D: both skipped
        Notification::assertNothingSentTo($studentD);
        Notification::assertNothingSentTo($teacherUserD);

        // Re-running 1 minute later (16:01:00) sends ZERO duplicates
        Carbon::setTestNow(Carbon::parse('2026-12-20 16:01:00'));
        Artisan::call('bookings:send-reminders');

        Notification::assertSentToTimes($studentA, DynamicNotification::class, 1);
        Notification::assertSentToTimes($teacherUserA, DynamicNotification::class, 1);
        Notification::assertSentToTimes($studentB, DynamicNotification::class, 1);
        Notification::assertSentToTimes($teacherUserC, DynamicNotification::class, 1);
    }

    public function test_7_excluded_statuses_outside_windows_and_scheduler_registration(): void
    {
        Notification::fake();

        Carbon::setTestNow(Carbon::parse('2026-12-20 18:00:00'));

        [$teacherUser, $teacher] = $this->createTeacherPair('الشيخ مستثنى');
        $student = $this->createStudentUser('الطالب مستثنى');

        // Excluded statuses inside active window (18:10 and 18:00)
        $this->createBookedSlot($teacher, $student, '2026-12-20', '18:10:00', '18:40:00', 'cancelled');
        $this->createBookedSlot($teacher, $student, '2026-12-20', '18:00:00', '18:30:00', 'completed');
        $this->createBookedSlot($teacher, $student, '2026-12-20', '18:00:00', '18:30:00', 'missed');

        // Scheduled bookings OUTSIDE both windows (30 min away & already ended)
        $this->createBookedSlot($teacher, $student, '2026-12-20', '18:30:00', '19:00:00', 'scheduled');
        $this->createBookedSlot($teacher, $student, '2026-12-20', '17:00:00', '17:30:00', 'scheduled');

        Artisan::call('bookings:send-reminders');

        Notification::assertNothingSent();

        // Confirm bookings:send-reminders is registered every minute in Laravel Schedule
        $scheduledCommands = collect(app(Schedule::class)->events())
            ->map(fn ($event) => $event->command ?? '')
            ->implode("\n");

        $this->assertStringContainsString('bookings:send-reminders', $scheduledCommands);
    }

    public function test_8_dynamic_notification_attaches_public_mainlogo_to_onesignal_database_array_and_broadcast_payloads(): void
    {
        // 1. Confirm mainlogo.png exists at public/images/mainlogo.png
        $logoRelativePath = DynamicNotification::DEFAULT_LOGO_PATH;
        $this->assertSame('images/mainlogo.png', $logoRelativePath);
        $this->assertFileExists(public_path($logoRelativePath));

        $expectedLogoUrl = asset('images/mainlogo.png');
        $this->assertStringEndsWith('/images/mainlogo.png', $expectedLogoUrl);
        $this->assertDoesNotMatchRegularExpression('#(?<!:)/{2,}#', $expectedLogoUrl);

        $student = $this->createStudentUser('الطالب لوجو');

        $notification = new DynamicNotification(
            'بدأت حصتك الآن 🎥',
            'المعلم دخل غرفة الحصة الآن.',
            'teacher_started_session',
            [
                'booking_id' => 42,
                'action' => 'join_booked_session',
            ]
        );

        // 2. Verify OneSignal payload includes large_icon, chrome_web_icon, and data.logo_url while keeping existing fields intact
        $oneSignalPayload = $notification->toOneSignal($student)->toArray();
        $this->assertSame(['en' => 'بدأت حصتك الآن 🎥'], $oneSignalPayload['headings'] ?? null);
        $this->assertSame(['en' => 'المعلم دخل غرفة الحصة الآن.'], $oneSignalPayload['contents'] ?? null);
        $this->assertSame($expectedLogoUrl, $oneSignalPayload['large_icon'] ?? null);
        $this->assertSame($expectedLogoUrl, $oneSignalPayload['chrome_web_icon'] ?? null);
        $this->assertArrayNotHasKey('small_icon', $oneSignalPayload);
        $this->assertSame('teacher_started_session', $oneSignalPayload['data']['type'] ?? null);
        $this->assertSame($expectedLogoUrl, $oneSignalPayload['data']['logo_url'] ?? null);
        $this->assertSame(42, $oneSignalPayload['data']['booking_id'] ?? null);
        $this->assertSame('join_booked_session', $oneSignalPayload['data']['action'] ?? null);

        // 3. Verify toDatabase, toArray, and toBroadcast include additive logo_url & icon with all existing keys intact
        foreach ([
            $notification->toDatabase($student),
            $notification->toArray($student),
            $notification->toBroadcast($student)->data,
        ] as $payload) {
            $this->assertSame('بدأت حصتك الآن 🎥', $payload['title'] ?? null);
            $this->assertSame('المعلم دخل غرفة الحصة الآن.', $payload['body'] ?? null);
            $this->assertSame('teacher_started_session', $payload['type'] ?? null);
            $this->assertSame(42, $payload['booking_id'] ?? null);
            $this->assertSame('join_booked_session', $payload['action'] ?? null);
            $this->assertSame($expectedLogoUrl, $payload['logo_url'] ?? null);
            $this->assertSame($expectedLogoUrl, $payload['icon'] ?? null);
        }

        // 4. Explicit custom override is respected without breaking default behavior
        $customUrl = 'https://cdn.wartil.test/custom-icon.png';
        $overrideNotification = new DynamicNotification(
            'عنوان مخصص',
            'نص مخصص',
            'custom_event',
            [
                'large_icon' => $customUrl,
                'icon' => $customUrl,
            ]
        );
        $overrideOneSignal = $overrideNotification->toOneSignal($student)->toArray();
        $overrideDb = $overrideNotification->toDatabase($student);

        $this->assertSame($customUrl, $overrideOneSignal['large_icon'] ?? null);
        $this->assertSame($expectedLogoUrl, $overrideOneSignal['chrome_web_icon'] ?? null);
        $this->assertSame($customUrl, $overrideDb['icon'] ?? null);
        $this->assertSame($expectedLogoUrl, $overrideDb['logo_url'] ?? null);
    }
}
