<?php

namespace Tests\Feature;

use App\Events\NewSlotBooked;
use App\Events\StudentJoinedSession;
use App\Events\TeacherEndedSession;
use App\Events\TeacherStartedSession;
use App\Models\Country;
use App\Models\SlotBooking;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Teacher_application;
use App\Models\TeacherCategory;
use App\Models\TeacherSlot;
use App\Models\User;
use App\Models\UserPackage;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TeacherMidnightSlotTest extends TestCase
{
    private const TEST_APP_ID = '0123456789abcdef0123456789abcdef';

    private const TEST_APP_CERT = 'fedcba9876543210fedcba9876543210';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.agora.app_id' => self::TEST_APP_ID,
            'services.agora.app_certificate' => self::TEST_APP_CERT,
            'services.agora.customer_id' => 'agora_mid_cust',
            'services.agora.customer_certificate' => 'agora_mid_secret',
            'services.agora.recorder_uid' => 2000000999,
            'services.agora.timeout' => 10,
            'services.agora.storage_vendor' => 11,
            'services.agora.storage_region' => 0,
            'services.agora.storage_bucket' => 'wartil-r2-mid',
            'services.agora.storage_access_key' => 'r2_mid_access',
            'services.agora.storage_secret_key' => 'r2_mid_secret',
            'services.agora.storage_endpoint' => 'https://acc123.r2.cloudflarestorage.com',
            'services.agora.public_url' => 'https://media.wartil.com',
            'app.debug' => false,
        ]);

        Cache::flush();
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
            $table->string('currency_name')->default('EGP');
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
            $table->string('profile_photo_path')->nullable();
            $table->string('status')->default('approved');
            $table->timestamps();
        });

        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('teacher_application_id')->nullable();
            $table->foreignId('category_id')->nullable();
            $table->decimal('salary', 8, 2)->default(100);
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

        Schema::create('teacher_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id');
            $table->foreignId('student_id')->nullable();
            $table->nullableMorphs('reportable');
            $table->text('report')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * @return array{0: User, 1: Teacher}
     */
    private function createTeacher(string $email = 'midnight.teacher@wartil.test'): array
    {
        $category = TeacherCategory::create([
            'name' => 'الفئة الأولى',
            'egypt_rate' => 100,
            'arab_rate' => 125,
            'foreign_rate' => 150,
        ]);

        $user = User::create([
            'name' => 'الشيخ محمود',
            'email' => $email,
            'password' => bcrypt('Secret1234!'),
            'role' => 'teacher',
        ]);

        $app = Teacher_application::create([
            'full_name' => 'الشيخ محمود',
            'email' => $email,
            'status' => 'approved',
        ]);

        $teacher = Teacher::create([
            'user_id' => $user->id,
            'teacher_application_id' => $app->id,
            'category_id' => $category->id,
            'salary' => 100,
            'balance' => 0,
            'minutes' => 0,
            'is_online' => true,
        ]);

        return [$user, $teacher];
    }

    private function createStudent(int $minutes = 60, string $email = 'midnight.student@wartil.test'): User
    {
        $country = Country::firstOrCreate(
            ['code' => 'EG'],
            [
                'name' => 'Egypt',
                'currency_code' => 'EGP',
                'currency_name' => 'EGP',
                'currency_symbol' => 'ج.م',
                'rate_to_usd' => 1,
                'region' => 'egypt',
                'status' => true,
            ]
        );

        $user = User::create([
            'name' => 'طالب منتصف الليل',
            'email' => $email,
            'password' => bcrypt('Secret1234!'),
            'role' => 'student',
        ]);

        Student::create([
            'user_id' => $user->id,
            'country_id' => $country->id,
        ]);

        UserPackage::create([
            'user_id' => $user->id,
            'remaining_minutes' => $minutes,
            'expires_at' => now()->addDays(30),
            'status' => 'active',
        ]);

        return $user;
    }

    public function test_teacher_can_create_midnight_ending_slots_with_exact_response_contract(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-21 10:00:00'));

        [$teacherUser, $teacher] = $this->createTeacher();
        Sanctum::actingAs($teacherUser);

        $day1 = '2026-12-22';
        $day2 = '2026-12-23';
        $day3 = '2026-12-24';

        // 1. 23:00 -> 00:00 auto-splits into 23:00:00-23:30:00 and 23:30:00-00:00:00
        $this->postJson('/api/teacher/slots', [
            'date' => $day1,
            'start_time' => '23:00',
            'end_time' => '00:00',
        ])->assertStatus(201)
            ->assertExactJson([
                'status' => true,
                'message' => 'تم إضافة 2 حصة بنجاح.',
                'data' => [
                    'added_count' => 2,
                    'date' => $day1,
                ],
            ]);

        $day1Slots = TeacherSlot::where('teacher_id', $teacher->id)
            ->where('date', $day1)
            ->orderBy('start_time')
            ->get();

        $this->assertCount(2, $day1Slots);
        $this->assertSame('23:00:00', $day1Slots[0]->start_time);
        $this->assertSame('23:30:00', $day1Slots[0]->end_time);
        $this->assertSame('23:30:00', $day1Slots[1]->start_time);
        $this->assertSame('00:00:00', $day1Slots[1]->end_time);

        // 2. Single 30-min slot 23:30 -> 00:00 succeeds
        $this->postJson('/api/teacher/slots', [
            'date' => $day2,
            'start_time' => '23:30',
            'end_time' => '00:00',
        ])->assertStatus(201)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.added_count', 1)
            ->assertJsonPath('data.date', $day2);

        $this->assertDatabaseHas('teacher_slots', [
            'teacher_id' => $teacher->id,
            'date' => $day2,
            'start_time' => '23:30:00',
            'end_time' => '00:00:00',
        ]);

        // 3. Multi-hour range ending at midnight (22:00 -> 00:00 = 4 slots)
        $this->postJson('/api/teacher/slots', [
            'date' => $day3,
            'start_time' => '22:00',
            'end_time' => '00:00',
        ])->assertStatus(201)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.added_count', 4);

        // 4. getMySlots preserves exact start_time / end_time format
        $this->getJson('/api/teacher/my-slots')
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath("data.calendar.{$day1}.0.start_time", '23:00:00')
            ->assertJsonPath("data.calendar.{$day1}.0.end_time", '23:30:00')
            ->assertJsonPath("data.calendar.{$day1}.1.start_time", '23:30:00')
            ->assertJsonPath("data.calendar.{$day1}.1.end_time", '00:00:00');
    }

    public function test_invalid_time_ranges_including_zero_length_midnight_are_rejected(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-21 10:00:00'));

        [$teacherUser] = $this->createTeacher();
        Sanctum::actingAs($teacherUser);

        $tomorrow = '2026-12-22';

        $invalidRanges = [
            ['14:00', '13:00'],
            ['11:00', '11:00'],
            ['23:30', '23:30'],
            ['00:00', '00:00'],
            ['23:30', '00:30'],
        ];

        foreach ($invalidRanges as [$start, $end]) {
            $this->postJson('/api/teacher/slots', [
                'date' => $tomorrow,
                'start_time' => $start,
                'end_time' => $end,
            ])->assertStatus(422)
                ->assertJsonPath('status', false)
                ->assertJsonPath('message', 'خطأ في البيانات المدخلة')
                ->assertJsonPath('errors.end_time.0', 'يجب أن يكون وقت النهاية بعد وقت البداية.');
        }

        $this->assertDatabaseCount('teacher_slots', 0);
    }

    public function test_midnight_slot_overlap_protection_and_non_collision_with_early_morning_slot(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-21 10:00:00'));

        [$teacherUser, $teacher] = $this->createTeacher();
        Sanctum::actingAs($teacherUser);

        $day = '2026-12-22';

        // 1. Add 23:30 -> 00:00
        $this->postJson('/api/teacher/slots', [
            'date' => $day,
            'start_time' => '23:30',
            'end_time' => '00:00',
        ])->assertStatus(201)->assertJsonPath('data.added_count', 1);

        // 2. Duplicate 23:30 -> 00:00 adds 0 slots
        $this->postJson('/api/teacher/slots', [
            'date' => $day,
            'start_time' => '23:30',
            'end_time' => '00:00',
        ])->assertStatus(201)
            ->assertJsonPath('data.added_count', 0)
            ->assertJsonPath('message', 'المواعيد المختارة موجودة بالفعل مسبقاً.');

        // 3. Partially overlapping 23:15 -> 23:45 is blocked (0 added)
        $this->postJson('/api/teacher/slots', [
            'date' => $day,
            'start_time' => '23:15',
            'end_time' => '23:45',
        ])->assertStatus(201)
            ->assertJsonPath('data.added_count', 0);

        // 4. Range 23:00 -> 00:00 adds ONLY 23:00-23:30 and skips existing 23:30-00:00
        $this->postJson('/api/teacher/slots', [
            'date' => $day,
            'start_time' => '23:00',
            'end_time' => '00:00',
        ])->assertStatus(201)
            ->assertJsonPath('data.added_count', 1);

        // 5. Non-overlapping early morning 00:00 -> 00:30 on the SAME day is allowed cleanly
        $this->postJson('/api/teacher/slots', [
            'date' => $day,
            'start_time' => '00:00',
            'end_time' => '00:30',
        ])->assertStatus(201)
            ->assertJsonPath('data.added_count', 1);

        // 6. Reverse order on another day: 00:00 -> 00:30 first does NOT collide with 23:30 -> 00:00
        $day2 = '2026-12-23';
        $this->postJson('/api/teacher/slots', [
            'date' => $day2,
            'start_time' => '00:00',
            'end_time' => '00:30',
        ])->assertStatus(201)->assertJsonPath('data.added_count', 1);

        $this->postJson('/api/teacher/slots', [
            'date' => $day2,
            'start_time' => '23:30',
            'end_time' => '00:00',
        ])->assertStatus(201)->assertJsonPath('data.added_count', 1);

        $this->assertSame(3, TeacherSlot::where('teacher_id', $teacher->id)->where('date', $day)->count());
        $this->assertSame(2, TeacherSlot::where('teacher_id', $teacher->id)->where('date', $day2)->count());
    }

    public function test_full_midnight_slot_booking_duration_session_window_and_scheduler_lifecycle(): void
    {
        Notification::fake();
        Event::fake([
            NewSlotBooked::class,
            TeacherStartedSession::class,
            StudentJoinedSession::class,
            TeacherEndedSession::class,
        ]);
        Http::fake([
            '*' => Http::response(['resourceId' => 'res_mid_123', 'sid' => 'sid_mid_456', 'serverResponse' => ['fileList' => 'sid_mid_456_ch.mp4']], 200),
        ]);

        // Start on 2026-12-21 at 10:00:00
        Carbon::setTestNow(Carbon::parse('2026-12-21 10:00:00'));

        [$teacherUser, $teacher] = $this->createTeacher();
        $student = $this->createStudent(60);

        // 1. Teacher creates 23:30 -> 00:00 for today
        Sanctum::actingAs($teacherUser);
        $this->postJson('/api/teacher/slots', [
            'date' => '2026-12-21',
            'start_time' => '23:30',
            'end_time' => '00:00',
        ])->assertStatus(201)->assertJsonPath('data.added_count', 1);

        $midnightSlot = TeacherSlot::where('teacher_id', $teacher->id)->firstOrFail();

        // Verify resolved end timestamp & durations (30-min and 60-min)
        $this->assertSame('2026-12-22 00:00:00', $midnightSlot->endDateTime()->toDateTimeString());
        $this->assertSame(30, (int) $midnightSlot->startDateTime()->diffInMinutes($midnightSlot->endDateTime()));
        $this->assertSame(
            60,
            (int) Carbon::parse('2026-12-21 23:00:00')->diffInMinutes(
                TeacherSlot::resolveEndDateTime('2026-12-21', '23:00:00', '00:00:00')
            )
        );

        // 2. Student lists available slots and sees 23:30:00 - 00:00:00
        Sanctum::actingAs($student);
        $this->getJson("/api/student/{$teacher->id}/available-slots")
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.calendar.2026-12-21.0.id', $midnightSlot->id)
            ->assertJsonPath('data.calendar.2026-12-21.0.start_time', '23:30:00')
            ->assertJsonPath('data.calendar.2026-12-21.0.end_time', '00:00:00');

        // 3. Student books the midnight slot -> deducts EXACTLY 30 minutes (NOT 1 or 1410!)
        $bookRes = $this->postJson('/api/student/book-slot', [
            'slot_id' => $midnightSlot->id,
        ])->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.booking.deducted_minutes', 30);

        $bookingId = (int) $bookRes->json('data.booking.id');
        $this->assertEquals(30, (float) UserPackage::where('user_id', $student->id)->value('remaining_minutes'));

        // 4. At 10:05 AM same day: bookings:check-missed MUST NOT mark it missed!
        Carbon::setTestNow(Carbon::parse('2026-12-21 10:05:00'));
        Artisan::call('bookings:check-missed');
        $this->assertSame('scheduled', SlotBooking::findOrFail($bookingId)->status);

        // 5. Upcoming & Soonest endpoints include today's midnight slot (not hidden by end_time = 00:00:00)
        Sanctum::actingAs($student);
        $this->getJson('/api/student/my-bookings/upcoming')
            ->assertOk()
            ->assertJsonPath('data.data.0.booking_id', $bookingId)
            ->assertJsonPath('data.data.0.end_time', '00:00:00');

        $this->getJson('/api/student/my-bookings')
            ->assertOk()
            ->assertJsonCount(1, 'data.upcoming')
            ->assertJsonCount(0, 'data.history')
            ->assertJsonPath('data.upcoming.0.is_past', false);

        Sanctum::actingAs($teacherUser);
        $this->getJson('/api/teacher/soon')
            ->assertOk()
            ->assertJsonPath('data.booking_id', $bookingId)
            ->assertJsonPath('data.end_time', '00:00:00')
            ->assertJsonPath('data.is_past', false);

        $this->getJson('/api/teacher/bookings')
            ->assertOk()
            ->assertJsonCount(1, 'data.upcoming')
            ->assertJsonCount(0, 'data.history')
            ->assertJsonPath('data.upcoming.0.is_past', false);

        // 6. At 23:35:00 (inside the 23:30-00:00 window): both teacher and student can enter cleanly
        Carbon::setTestNow(Carbon::parse('2026-12-21 23:35:00'));

        Sanctum::actingAs($teacherUser);
        $this->getJson('/api/teacher/soon')
            ->assertOk()
            ->assertJsonPath('data.call_details.can_start', true)
            ->assertJsonPath('data.is_past', false);

        $this->postJson('/api/teacher/bookings/start', ['call_session_id' => $bookingId])
            ->assertOk()
            ->assertJsonPath('status', true);

        Sanctum::actingAs($student);
        $this->getJson('/api/student/my-bookings/upcoming')
            ->assertOk()
            ->assertJsonPath('data.data.0.can_join', true);

        $this->postJson('/api/student/bookings/join', ['call_session_id' => $bookingId])
            ->assertOk()
            ->assertJsonPath('status', true);

        // 7. At 23:45:00 (still before midnight): auto-complete MUST NOT close it prematurely
        Carbon::setTestNow(Carbon::parse('2026-12-21 23:45:00'));
        Artisan::call('bookings:complete-expired');
        $this->assertSame('ongoing', SlotBooking::findOrFail($bookingId)->status);

        // 8. At 2026-12-22 00:01:00 (past midnight): auto-complete closes cleanly with next-day ended_at and credits teacher
        Carbon::setTestNow(Carbon::parse('2026-12-22 00:01:00'));
        Artisan::call('bookings:complete-expired');

        $completedBooking = SlotBooking::findOrFail($bookingId);
        $this->assertSame('completed', $completedBooking->status);
        $this->assertSame('2026-12-22 00:00:00', $completedBooking->ended_at->toDateTimeString());
        $this->assertSame(30, (int) $teacher->fresh()->minutes);
        $this->assertEquals(50.0, (float) $teacher->fresh()->balance);

        // 9. Past midnight: joining is strictly rejected
        Sanctum::actingAs($student);
        $this->postJson('/api/student/bookings/join', ['call_session_id' => $bookingId])
            ->assertStatus(400);
    }
}

