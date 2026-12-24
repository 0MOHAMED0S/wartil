<?php

namespace Tests\Feature;

use App\Models\CallSession;
use App\Models\Rating;
use App\Models\RecitationSession;
use App\Models\Session_student;
use App\Models\SlotBooking;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Teacher_application;
use App\Models\TeacherReport;
use App\Models\TeacherSlot;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StudentSessionsLogTest extends TestCase
{
    private static ?string $cachedPasswordHash = null;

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
            $table->string('gender')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('teacher_applications', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');
            $table->string('gender')->default('male');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->string('origin_country')->nullable();
            $table->string('residence_location')->default('Cairo');
            $table->string('profile_photo_path')->nullable();
            $table->string('qualification')->default('ليسانس أصول الدين');
            $table->json('languages')->nullable();
            $table->unsignedInteger('experience_years')->default(5);
            $table->text('ijazas_text')->nullable();
            $table->string('status')->default('approved');
            $table->timestamps();
        });

        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('teacher_application_id')->nullable();
            $table->decimal('salary', 8, 2)->default(0);
            $table->string('profile_photo_path')->default('');
            $table->unsignedInteger('minutes')->default(0);
            $table->boolean('is_online')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('call_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id');
            $table->foreignId('teacher_id');
            $table->string('channel_name')->unique();
            $table->string('status', 30)->default('ended');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->integer('duration_minutes')->default(0);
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
            $table->integer('actual_duration')->nullable();
            $table->string('status')->default('completed');
            $table->string('channel_name')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->text('recording_url')->nullable();
            $table->timestamps();
        });

        Schema::create('recitation_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->foreignId('teacher_id');
            $table->timestamp('start_at')->nullable();
            $table->timestamp('end_at')->nullable();
            $table->timestamp('actual_started_at')->nullable();
            $table->integer('duration_minutes')->default(45);
            $table->integer('max_participants')->default(20);
            $table->foreignId('created_by')->nullable();
            $table->string('channel_name')->nullable();
            $table->string('status')->default('ended');
            $table->integer('is_teacher_joined')->default(1);
            $table->integer('is_recorded')->default(1);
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

        Schema::create('ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('teacher_id');
            $table->unsignedInteger('rating');
            $table->text('comment')->nullable();
            $table->morphs('rateable');
            $table->timestamps();
        });

        Schema::create('teacher_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id');
            $table->foreignId('student_id');
            $table->morphs('reportable');
            $table->text('report')->nullable();
            $table->string('attendance_status')->nullable();
            $table->string('reception_level')->nullable();
            $table->text('notes')->nullable();
            $table->text('session_content')->nullable();
            $table->timestamps();
        });
    }

    private function passwordHash(): string
    {
        return self::$cachedPasswordHash ??= bcrypt('password');
    }

    private function createStudent(string $name = 'طالب ورتل'): User
    {
        $user = User::create([
            'name' => $name,
            'email' => uniqid('stu_', true).'@wartil.test',
            'password' => $this->passwordHash(),
            'role' => 'student',
        ]);

        Student::create([
            'user_id' => $user->id,
            'gender' => 'male',
            'birth_date' => '2000-01-01',
        ]);

        return $user->fresh(['student']);
    }

    private function createTeacher(
        string $name,
        string $teacherPhoto = 'teachers/photos/live_default.jpg',
        ?string $applicationPhoto = 'teacher-applications/photos/app_default.jpg'
    ): Teacher {
        $user = User::create([
            'name' => $name,
            'email' => uniqid('tch_', true).'@wartil.test',
            'password' => $this->passwordHash(),
            'role' => 'teacher',
        ]);

        $app = Teacher_application::create([
            'full_name' => $name,
            'gender' => 'male',
            'email' => $user->email,
            'origin_country' => 'EG',
            'profile_photo_path' => $applicationPhoto,
            'languages' => ['arabic'],
            'status' => 'approved',
        ]);

        return Teacher::create([
            'user_id' => $user->id,
            'teacher_application_id' => $app->id,
            'profile_photo_path' => $teacherPhoto,
            'is_online' => true,
        ]);
    }

    public function test_unified_sessions_log_merges_all_three_types_in_chronological_order_with_exact_contract_and_summary(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-24 18:00:00'));

        $student = $this->createStudent('أحمد الطالب');
        $otherStudent = $this->createStudent('طالب آخر');
        $teacher = $this->createTeacher(
            'الشيخ محمود الحصري',
            'teachers/photos/mahmoud_new.jpg',
            'teacher-applications/photos/mahmoud_old.jpg'
        );

        // 1. Oldest: Maqra'a session (2026-12-18 10:00:00) — student rejoined twice (must NOT duplicate!)
        $maqra = RecitationSession::create([
            'title' => 'مقرأة سورة البقرة',
            'teacher_id' => $teacher->id,
            'start_at' => '2026-12-18 10:00:00',
            'end_at' => '2026-12-18 11:00:00',
            'duration_minutes' => 60,
            'status' => 'ended',
            'recording_url' => 'https://media.wartil.com/maqra_1.m3u8',
        ]);
        $maqraAttendance1 = Session_student::create([
            'recitation_session_id' => $maqra->id,
            'user_id' => $student->id,
            'joined_at' => '2026-12-18 10:05:00',
            'left_at' => '2026-12-18 10:25:00', // 20 min
        ]);
        Session_student::create([
            'recitation_session_id' => $maqra->id,
            'user_id' => $student->id,
            'joined_at' => '2026-12-18 10:30:00',
            'left_at' => '2026-12-18 10:50:00', // +20 min = 40 min
        ]);
        // Live Maqra'a session should NOT appear in ended history log
        $liveMaqra = RecitationSession::create([
            'title' => 'مقرأة جارية الآن',
            'teacher_id' => $teacher->id,
            'start_at' => '2026-12-24 17:45:00',
            'end_at' => '2026-12-24 18:45:00',
            'status' => 'live',
        ]);
        Session_student::create([
            'recitation_session_id' => $liveMaqra->id,
            'user_id' => $student->id,
            'joined_at' => '2026-12-24 17:50:00',
        ]);

        // 2. Middle: Booked session (2026-12-20 14:30:00)
        $pastSlot = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => '2026-12-20',
            'start_time' => '14:30:00',
            'end_time' => '15:00:00',
            'is_booked' => true,
        ]);
        $booking = SlotBooking::create([
            'user_id' => $student->id,
            'teacher_slot_id' => $pastSlot->id,
            'deducted_minutes' => 30,
            'actual_duration' => 28,
            'status' => 'completed',
            'recording_url' => 'https://media.wartil.com/booked_1.m3u8',
        ]);

        // Future scheduled booking should NOT appear in sessions-log
        $futureSlot = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => '2026-12-28',
            'start_time' => '16:00:00',
            'end_time' => '16:30:00',
            'is_booked' => true,
        ]);
        SlotBooking::create([
            'user_id' => $student->id,
            'teacher_slot_id' => $futureSlot->id,
            'status' => 'scheduled',
        ]);

        // 3. Newest: Private call (2026-12-22 20:00:00)
        $call = CallSession::create([
            'student_id' => $student->id,
            'teacher_id' => $teacher->id,
            'channel_name' => 'priv_call_1',
            'status' => 'ended',
            'started_at' => '2026-12-22 20:00:00',
            'ended_at' => '2026-12-22 20:30:00',
            'duration_minutes' => 30,
            'recording_url' => 'https://media.wartil.com/private_1.m3u8',
        ]);

        // Other student's call must NEVER leak
        CallSession::create([
            'student_id' => $otherStudent->id,
            'teacher_id' => $teacher->id,
            'channel_name' => 'other_stu_call',
            'status' => 'ended',
            'started_at' => '2026-12-23 12:00:00',
            'duration_minutes' => 15,
        ]);

        // Ratings: private=5, booked=4, maqra(via Session_student)=5 -> avg = 14/3 = 4.7
        Rating::create([
            'user_id' => $student->id,
            'teacher_id' => $teacher->id,
            'rating' => 5,
            'rateable_type' => CallSession::class,
            'rateable_id' => $call->id,
        ]);
        Rating::create([
            'user_id' => $student->id,
            'teacher_id' => $teacher->id,
            'rating' => 4,
            'rateable_type' => SlotBooking::class,
            'rateable_id' => $booking->id,
        ]);
        Rating::create([
            'user_id' => $student->id,
            'teacher_id' => $teacher->id,
            'rating' => 5,
            'rateable_type' => Session_student::class,
            'rateable_id' => $maqraAttendance1->id,
        ]);

        // Reports: private reported, booked NOT reported, maqra reported via Session_student
        TeacherReport::create([
            'teacher_id' => $teacher->id,
            'student_id' => $student->id,
            'reportable_type' => CallSession::class,
            'reportable_id' => $call->id,
            'report' => 'تلاوة ممتازة',
        ]);
        TeacherReport::create([
            'teacher_id' => $teacher->id,
            'student_id' => $student->id,
            'reportable_type' => Session_student::class,
            'reportable_id' => $maqraAttendance1->id,
            'report' => 'حضور متميز بالمقرأة',
        ]);

        Sanctum::actingAs($student);

        $res = $this->getJson('/api/student/sessions-log')->assertOk();
        $payload = $res->json();

        // Exact top-level envelope & keys
        $this->assertSame(['status', 'message', 'data'], array_keys($payload));
        $this->assertTrue($payload['status']);
        $this->assertSame('تم استرجاع سجل الجلسات بنجاح.', $payload['message']);
        $this->assertSame(['summary', 'sessions', 'pagination'], array_keys($payload['data']));
        $this->assertSame(['total_sessions', 'average_rating'], array_keys($payload['data']['summary']));
        $this->assertSame(['current_page', 'per_page', 'total', 'total_pages', 'next_page_url'], array_keys($payload['data']['pagination']));

        // Exact summary & pagination
        $this->assertSame(3, $payload['data']['summary']['total_sessions']);
        $this->assertSame(4.7, (float) $payload['data']['summary']['average_rating']);
        $this->assertSame(1, $payload['data']['pagination']['current_page']);
        $this->assertSame(15, $payload['data']['pagination']['per_page']);
        $this->assertSame(3, $payload['data']['pagination']['total']);
        $this->assertSame(1, $payload['data']['pagination']['total_pages']);
        $this->assertNull($payload['data']['pagination']['next_page_url']);

        $sessions = $payload['data']['sessions'];
        $this->assertCount(3, $sessions);

        $expectedItemKeys = [
            'id', 'type', 'title', 'teacher_name', 'teacher_photo',
            'date', 'duration_minutes', 'status', 'recording_url',
            'is_rated', 'rating_stars', 'is_reported',
        ];
        foreach ($sessions as $item) {
            $this->assertSame($expectedItemKeys, array_keys($item));
        }

        // Order check: newest first (private -> booked -> maqra)
        $expectedPhoto = asset('storage/teachers/photos/mahmoud_new.jpg');

        $this->assertSame($call->id, $sessions[0]['id']);
        $this->assertSame('private', $sessions[0]['type']);
        $this->assertSame('جلسة خاصة', $sessions[0]['title']);
        $this->assertSame('الشيخ محمود الحصري', $sessions[0]['teacher_name']);
        $this->assertSame($expectedPhoto, $sessions[0]['teacher_photo']);
        $this->assertSame('2026-12-22 20:00:00', $sessions[0]['date']);
        $this->assertSame(30, $sessions[0]['duration_minutes']);
        $this->assertSame('completed', $sessions[0]['status']);
        $this->assertSame('https://media.wartil.com/private_1.m3u8', $sessions[0]['recording_url']);
        $this->assertTrue($sessions[0]['is_rated']);
        $this->assertSame(5, $sessions[0]['rating_stars']);
        $this->assertTrue($sessions[0]['is_reported']);

        $this->assertSame($booking->id, $sessions[1]['id']);
        $this->assertSame('booked', $sessions[1]['type']);
        $this->assertSame('جلسة محجوزة', $sessions[1]['title']);
        $this->assertSame($expectedPhoto, $sessions[1]['teacher_photo']);
        $this->assertSame('2026-12-20 14:30:00', $sessions[1]['date']);
        $this->assertSame(28, $sessions[1]['duration_minutes']);
        $this->assertSame('completed', $sessions[1]['status']);
        $this->assertTrue($sessions[1]['is_rated']);
        $this->assertSame(4, $sessions[1]['rating_stars']);
        $this->assertFalse($sessions[1]['is_reported']);

        $this->assertSame($maqra->id, $sessions[2]['id']);
        $this->assertSame('maqra', $sessions[2]['type']);
        $this->assertSame('مقرأة سورة البقرة', $sessions[2]['title']);
        $this->assertSame($expectedPhoto, $sessions[2]['teacher_photo']);
        $this->assertSame('2026-12-18 10:00:00', $sessions[2]['date']);
        $this->assertSame(40, $sessions[2]['duration_minutes']);
        $this->assertSame('completed', $sessions[2]['status']);
        $this->assertTrue($sessions[2]['is_rated']);
        $this->assertSame(5, $sessions[2]['rating_stars']);
        $this->assertTrue($sessions[2]['is_reported']);

        Carbon::setTestNow();
    }

    public function test_type_filtering_validation_and_scoped_summary(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-24 18:00:00'));

        $student = $this->createStudent();
        $teacher = $this->createTeacher('الشيخ طارق');

        $call = CallSession::create([
            'student_id' => $student->id,
            'teacher_id' => $teacher->id,
            'channel_name' => 'c_type_1',
            'status' => 'ended',
            'started_at' => '2026-12-21 10:00:00',
            'duration_minutes' => 15,
        ]);
        Rating::create([
            'user_id' => $student->id,
            'teacher_id' => $teacher->id,
            'rating' => 5,
            'rateable_type' => CallSession::class,
            'rateable_id' => $call->id,
        ]);

        $slot = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => '2026-12-19',
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'is_booked' => true,
        ]);
        $booking = SlotBooking::create([
            'user_id' => $student->id,
            'teacher_slot_id' => $slot->id,
            'actual_duration' => 30,
            'status' => 'completed',
        ]);
        Rating::create([
            'user_id' => $student->id,
            'teacher_id' => $teacher->id,
            'rating' => 3,
            'rateable_type' => SlotBooking::class,
            'rateable_id' => $booking->id,
        ]);

        $maqra = RecitationSession::create([
            'title' => 'مقرأة الفجر',
            'teacher_id' => $teacher->id,
            'start_at' => '2026-12-18 05:00:00',
            'end_at' => '2026-12-18 05:45:00',
            'duration_minutes' => 45,
            'status' => 'ended',
        ]);
        Session_student::create([
            'recitation_session_id' => $maqra->id,
            'user_id' => $student->id,
            'joined_at' => '2026-12-18 05:00:00',
            'left_at' => '2026-12-18 05:45:00',
        ]);

        Sanctum::actingAs($student);

        // type=private
        $this->getJson('/api/student/sessions-log?type=private')
            ->assertOk()
            ->assertJsonPath('data.summary.total_sessions', 1)
            ->assertJsonPath('data.summary.average_rating', 5)
            ->assertJsonCount(1, 'data.sessions')
            ->assertJsonPath('data.sessions.0.type', 'private');

        // type=booked
        $this->getJson('/api/student/sessions-log?type=booked')
            ->assertOk()
            ->assertJsonPath('data.summary.total_sessions', 1)
            ->assertJsonPath('data.summary.average_rating', 3)
            ->assertJsonCount(1, 'data.sessions')
            ->assertJsonPath('data.sessions.0.type', 'booked');

        // type=maqra (unrated -> average_rating 0)
        $this->getJson('/api/student/sessions-log?type=maqra')
            ->assertOk()
            ->assertJsonPath('data.summary.total_sessions', 1)
            ->assertJsonPath('data.summary.average_rating', 0)
            ->assertJsonCount(1, 'data.sessions')
            ->assertJsonPath('data.sessions.0.type', 'maqra');

        // Invalid type -> 422
        $this->getJson('/api/student/sessions-log?type=invalid_xyz')
            ->assertStatus(422)
            ->assertJsonPath('status', false);

        Carbon::setTestNow();
    }

    public function test_pagination_next_page_url_and_per_page_clamping(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-24 18:00:00'));

        $student = $this->createStudent();
        $teacher = $this->createTeacher('الشيخ سليم');

        // Seed 18 sessions (6 private, 6 booked, 6 maqra)
        for ($i = 1; $i <= 6; $i++) {
            CallSession::create([
                'student_id' => $student->id,
                'teacher_id' => $teacher->id,
                'channel_name' => "p_{$i}",
                'status' => 'ended',
                'started_at' => Carbon::parse('2026-12-01 10:00:00')->addDays($i * 3),
                'duration_minutes' => 10,
            ]);

            $slotDate = Carbon::parse('2026-12-01')->addDays($i * 3 - 1)->toDateString();
            $slot = TeacherSlot::create([
                'teacher_id' => $teacher->id,
                'date' => $slotDate,
                'start_time' => '12:00:00',
                'end_time' => '12:30:00',
                'is_booked' => true,
            ]);
            SlotBooking::create([
                'user_id' => $student->id,
                'teacher_slot_id' => $slot->id,
                'actual_duration' => 30,
                'status' => 'completed',
            ]);

            $maqra = RecitationSession::create([
                'title' => "مقرأة {$i}",
                'teacher_id' => $teacher->id,
                'start_at' => Carbon::parse('2026-12-01 15:00:00')->addDays($i * 3 - 2),
                'end_at' => Carbon::parse('2026-12-01 15:45:00')->addDays($i * 3 - 2),
                'status' => 'ended',
            ]);
            Session_student::create([
                'recitation_session_id' => $maqra->id,
                'user_id' => $student->id,
                'joined_at' => $maqra->start_at,
                'left_at' => $maqra->end_at,
            ]);
        }

        Sanctum::actingAs($student);

        // Page 1 of 4 (per_page=5)
        $p1 = $this->getJson('/api/student/sessions-log?type=all&per_page=5&page=1')
            ->assertOk()
            ->assertJsonPath('data.summary.total_sessions', 18)
            ->assertJsonPath('data.pagination.current_page', 1)
            ->assertJsonPath('data.pagination.per_page', 5)
            ->assertJsonPath('data.pagination.total', 18)
            ->assertJsonPath('data.pagination.total_pages', 4)
            ->assertJsonCount(5, 'data.sessions');

        $nextUrl = (string) $p1->json('data.pagination.next_page_url');
        $this->assertStringContainsString('page=2', $nextUrl);
        $this->assertStringContainsString('type=all', $nextUrl);
        $this->assertStringContainsString('per_page=5', $nextUrl);

        // Last page (page=4) -> 3 items, next_page_url = null
        $this->getJson('/api/student/sessions-log?type=all&per_page=5&page=4')
            ->assertOk()
            ->assertJsonPath('data.pagination.current_page', 4)
            ->assertJsonPath('data.pagination.next_page_url', null)
            ->assertJsonCount(3, 'data.sessions');

        // Clamping: per_page=500 -> clamped to 50; per_page=abc -> default 15
        $this->getJson('/api/student/sessions-log?per_page=500')
            ->assertOk()
            ->assertJsonPath('data.pagination.per_page', 50)
            ->assertJsonCount(18, 'data.sessions');

        $this->getJson('/api/student/sessions-log?per_page=abc')
            ->assertOk()
            ->assertJsonPath('data.pagination.per_page', 15)
            ->assertJsonCount(15, 'data.sessions');

        Carbon::setTestNow();
    }

    public function test_teacher_photo_fix_prioritizes_live_photo_handles_empty_string_prevents_double_prefix_and_fixes_legacy_endpoints(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-24 18:00:00'));

        $student = $this->createStudent();

        // Case 1: Live photo updated on `teachers`, stale photo left on `teacher_applications`
        $teacherUpdated = $this->createTeacher(
            'معلم صورة محدثة',
            'teachers/photos/updated_2026.jpg',
            'teacher-applications/photos/stale_2025.jpg'
        );

        // Case 2: Empty string on `teachers.profile_photo_path`, valid photo on `teacher_applications`
        $teacherFallback = $this->createTeacher(
            'معلم صورة الطلب',
            '',
            'teacher-applications/photos/valid_app_photo.jpg'
        );

        // Case 3: Storage-prefixed path & CDN URL must NEVER be double-wrapped
        $teacherPrefixed = $this->createTeacher(
            'معلم مسار ستوريج',
            '/storage/teachers/photos/prefixed.jpg',
            null
        );
        $teacherCdn = $this->createTeacher(
            'معلم رابط خارجي',
            'https://cdn.wartil.com/teachers/avatar99.webp',
            null
        );

        // Case 4: No photo at all + soft-deleted teacher
        $teacherDeletedNoPhoto = $this->createTeacher('معلم محذوف', '', null);

        // Seed sessions for all cases
        $callUpdated = CallSession::create([
            'student_id' => $student->id,
            'teacher_id' => $teacherUpdated->id,
            'channel_name' => 'ph_1',
            'status' => 'ended',
            'started_at' => '2026-12-23 10:00:00',
            'duration_minutes' => 15,
        ]);
        $callFallback = CallSession::create([
            'student_id' => $student->id,
            'teacher_id' => $teacherFallback->id,
            'channel_name' => 'ph_2',
            'status' => 'ended',
            'started_at' => '2026-12-22 10:00:00',
            'duration_minutes' => 15,
        ]);
        $callPrefixed = CallSession::create([
            'student_id' => $student->id,
            'teacher_id' => $teacherPrefixed->id,
            'channel_name' => 'ph_3',
            'status' => 'ended',
            'started_at' => '2026-12-21 10:00:00',
            'duration_minutes' => 15,
        ]);
        $callCdn = CallSession::create([
            'student_id' => $student->id,
            'teacher_id' => $teacherCdn->id,
            'channel_name' => 'ph_4',
            'status' => 'ended',
            'started_at' => '2026-12-20 10:00:00',
            'duration_minutes' => 15,
        ]);
        $callDeleted = CallSession::create([
            'student_id' => $student->id,
            'teacher_id' => $teacherDeletedNoPhoto->id,
            'channel_name' => 'ph_5',
            'status' => 'ended',
            'started_at' => '2026-12-19 10:00:00',
            'duration_minutes' => 15,
        ]);

        // Booked session with updated live photo (previously served stale application photo!)
        $slot = TeacherSlot::create([
            'teacher_id' => $teacherUpdated->id,
            'date' => '2026-12-18',
            'start_time' => '14:00:00',
            'end_time' => '14:30:00',
            'is_booked' => true,
        ]);
        SlotBooking::create([
            'user_id' => $student->id,
            'teacher_slot_id' => $slot->id,
            'actual_duration' => 30,
            'status' => 'completed',
        ]);

        // Maqra'a ended + available sessions with fallback & updated photo
        $endedMaqra = RecitationSession::create([
            'title' => 'مقرأة منتهية',
            'teacher_id' => $teacherFallback->id,
            'start_at' => '2026-12-17 10:00:00',
            'end_at' => '2026-12-17 11:00:00',
            'status' => 'ended',
        ]);
        Session_student::create([
            'recitation_session_id' => $endedMaqra->id,
            'user_id' => $student->id,
            'joined_at' => '2026-12-17 10:00:00',
            'left_at' => '2026-12-17 10:30:00',
        ]);

        RecitationSession::create([
            'title' => 'مقرأة متاحة',
            'teacher_id' => $teacherUpdated->id,
            'start_at' => '2026-12-24 19:00:00',
            'end_at' => '2026-12-24 20:00:00',
            'status' => 'scheduled',
        ]);

        // Soft-delete teacher 5
        $teacherDeletedNoPhoto->delete();

        Sanctum::actingAs($student);

        // 1. Unified sessions-log assertions
        $log = collect($this->getJson('/api/student/sessions-log?per_page=20')->assertOk()->json('data.sessions'));

        $byCall = $log->where('type', 'private')->keyBy('id');
        $this->assertSame(asset('storage/teachers/photos/updated_2026.jpg'), $byCall[$callUpdated->id]['teacher_photo']);
        $this->assertSame(asset('storage/teacher-applications/photos/valid_app_photo.jpg'), $byCall[$callFallback->id]['teacher_photo']);
        $this->assertSame(asset('storage/teachers/photos/prefixed.jpg'), $byCall[$callPrefixed->id]['teacher_photo']);
        $this->assertStringNotContainsString('/storage/storage/', $byCall[$callPrefixed->id]['teacher_photo']);
        $this->assertSame('https://cdn.wartil.com/teachers/avatar99.webp', $byCall[$callCdn->id]['teacher_photo']);
        $this->assertSame('معلم محذوف', $byCall[$callDeleted->id]['teacher_name']);
        $this->assertStringContainsString('ui-avatars.com', $byCall[$callDeleted->id]['teacher_photo']);

        // 2. Legacy endpoints ALSO serve fresh live photos (zero stale photos!)
        $callsRes = collect($this->getJson('/api/student/calls')->assertOk()->json('data.data'))->keyBy('id');
        $this->assertSame(asset('storage/teachers/photos/updated_2026.jpg'), $callsRes[$callUpdated->id]['teacher_image_url']);
        $this->assertSame(asset('storage/teacher-applications/photos/valid_app_photo.jpg'), $callsRes[$callFallback->id]['teacher_image_url']);

        $this->getJson("/api/student/calls/{$callUpdated->id}")
            ->assertOk()
            ->assertJsonPath('data.teacher.photo', asset('storage/teachers/photos/updated_2026.jpg'));

        $this->getJson('/api/student/my-bookings/history')
            ->assertOk()
            ->assertJsonPath('data.data.0.teacher_image_url', asset('storage/teachers/photos/updated_2026.jpg'));

        $this->getJson('/api/student/sessions/history')
            ->assertOk()
            ->assertJsonPath('data.data.0.teacher_avatar', asset('storage/teacher-applications/photos/valid_app_photo.jpg'));

        $this->getJson('/api/student/sessions/available-sessions')
            ->assertOk()
            ->assertJsonPath('data.data.0.teacher_avatar', asset('storage/teachers/photos/updated_2026.jpg'));

        Carbon::setTestNow();
    }

    public function test_polymorphic_ratings_and_reports_do_not_collide_across_session_types_with_same_id(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-24 18:00:00'));

        $student = $this->createStudent();
        $otherStudent = $this->createStudent();
        $teacher = $this->createTeacher('الشيخ عبد الرحمن');

        // Force identical numeric ID = 50 across all 3 tables!
        $call = new CallSession([
            'student_id' => $student->id,
            'teacher_id' => $teacher->id,
            'channel_name' => 'same_id_50',
            'status' => 'ended',
            'started_at' => '2026-12-22 10:00:00',
            'duration_minutes' => 20,
        ]);
        $call->id = 50;
        $call->save();

        $slot = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => '2026-12-21',
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'is_booked' => true,
        ]);
        $booking = new SlotBooking([
            'user_id' => $student->id,
            'teacher_slot_id' => $slot->id,
            'actual_duration' => 30,
            'status' => 'completed',
        ]);
        $booking->id = 50;
        $booking->save();

        $maqra = new RecitationSession([
            'title' => 'مقرأة رقم 50',
            'teacher_id' => $teacher->id,
            'start_at' => '2026-12-20 10:00:00',
            'end_at' => '2026-12-20 10:45:00',
            'status' => 'ended',
        ]);
        $maqra->id = 50;
        $maqra->save();
        Session_student::create([
            'recitation_session_id' => 50,
            'user_id' => $student->id,
            'joined_at' => '2026-12-20 10:00:00',
            'left_at' => '2026-12-20 10:30:00',
        ]);

        // Rate & report ONLY CallSession #50; add a report on RecitationSession #50 for OTHER student
        Rating::create([
            'user_id' => $student->id,
            'teacher_id' => $teacher->id,
            'rating' => 5,
            'rateable_type' => CallSession::class,
            'rateable_id' => 50,
        ]);
        TeacherReport::create([
            'teacher_id' => $teacher->id,
            'student_id' => $student->id,
            'reportable_type' => CallSession::class,
            'reportable_id' => 50,
            'report' => 'تقرير خاص بالمكالمة فقط',
        ]);
        TeacherReport::create([
            'teacher_id' => $teacher->id,
            'student_id' => $otherStudent->id,
            'reportable_type' => RecitationSession::class,
            'reportable_id' => 50,
            'report' => 'تقرير لطالب آخر في المقرأة',
        ]);

        Sanctum::actingAs($student);

        $sessions = collect($this->getJson('/api/student/sessions-log')->assertOk()->json('data.sessions'))
            ->keyBy('type');

        $this->assertTrue($sessions['private']['is_rated']);
        $this->assertSame(5, $sessions['private']['rating_stars']);
        $this->assertTrue($sessions['private']['is_reported']);

        $this->assertFalse($sessions['booked']['is_rated']);
        $this->assertNull($sessions['booked']['rating_stars']);
        $this->assertFalse($sessions['booked']['is_reported']);

        $this->assertFalse($sessions['maqra']['is_rated']);
        $this->assertNull($sessions['maqra']['rating_stars']);
        $this->assertFalse($sessions['maqra']['is_reported']);

        Carbon::setTestNow();
    }

    public function test_authorization_and_empty_state_behavior(): void
    {
        // Unauthenticated -> 401
        $this->getJson('/api/student/sessions-log')->assertUnauthorized();

        // Teacher role -> 403
        $teacher = $this->createTeacher('معلم');
        Sanctum::actingAs($teacher->user);
        $this->getJson('/api/student/sessions-log')->assertForbidden();

        // Fresh student with zero sessions -> clean empty payload
        $student = $this->createStudent();
        Sanctum::actingAs($student);
        $this->getJson('/api/student/sessions-log')
            ->assertOk()
            ->assertJson([
                'status' => true,
                'message' => 'تم استرجاع سجل الجلسات بنجاح.',
                'data' => [
                    'summary' => [
                        'total_sessions' => 0,
                        'average_rating' => 0,
                    ],
                    'sessions' => [],
                    'pagination' => [
                        'current_page' => 1,
                        'per_page' => 15,
                        'total' => 0,
                        'total_pages' => 1,
                        'next_page_url' => null,
                    ],
                ],
            ]);
    }

    public function test_unified_sessions_log_executes_in_constant_o1_sql_queries_without_n_plus_1(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-24 18:00:00'));

        $student = $this->createStudent();
        $teacher = $this->createTeacher('الشيخ ياسين');

        $seedBatch = function (int $batchIndex) use ($student, $teacher): void {
            $call = CallSession::create([
                'student_id' => $student->id,
                'teacher_id' => $teacher->id,
                'channel_name' => "perf_c_{$batchIndex}",
                'status' => 'ended',
                'started_at' => Carbon::parse('2026-11-01 10:00:00')->addHours($batchIndex * 3),
                'duration_minutes' => 15,
            ]);
            Rating::create([
                'user_id' => $student->id,
                'teacher_id' => $teacher->id,
                'rating' => 5,
                'rateable_type' => CallSession::class,
                'rateable_id' => $call->id,
            ]);

            $slotDate = Carbon::parse('2026-11-01')->addDays($batchIndex)->toDateString();
            $slot = TeacherSlot::create([
                'teacher_id' => $teacher->id,
                'date' => $slotDate,
                'start_time' => '11:00:00',
                'end_time' => '11:30:00',
                'is_booked' => true,
            ]);
            SlotBooking::create([
                'user_id' => $student->id,
                'teacher_slot_id' => $slot->id,
                'actual_duration' => 30,
                'status' => 'completed',
                'recording_url' => "https://media.wartil.com/b_{$batchIndex}.m3u8",
            ]);

            $maqra = RecitationSession::create([
                'title' => "مقرأة أداء {$batchIndex}",
                'teacher_id' => $teacher->id,
                'start_at' => Carbon::parse('2026-11-01 14:00:00')->addHours($batchIndex * 3),
                'end_at' => Carbon::parse('2026-11-01 14:45:00')->addHours($batchIndex * 3),
                'status' => 'ended',
            ]);
            Session_student::create([
                'recitation_session_id' => $maqra->id,
                'user_id' => $student->id,
                'joined_at' => $maqra->start_at,
                'left_at' => $maqra->end_at,
            ]);
        };

        $seedBatch(1);

        Sanctum::actingAs($student);

        // Warm up once
        $this->getJson('/api/student/sessions-log?type=all&per_page=30')->assertOk();

        // Measure query count with 3 sessions (1 of each type)
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson('/api/student/sessions-log?type=all&per_page=30')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 3);
        $queriesSmall = count(DB::getQueryLog());
        DB::disableQueryLog();

        // Scale up 9x -> 27 sessions (9 of each type) all hydrated on Page 1
        for ($i = 2; $i <= 9; $i++) {
            $seedBatch($i);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson('/api/student/sessions-log?type=all&per_page=30')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 27)
            ->assertJsonCount(27, 'data.sessions');
        $queriesLarge = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertSame($queriesSmall, $queriesLarge, 'GET /api/student/sessions-log must execute in O(1) SQL queries regardless of page size');

        Carbon::setTestNow();
    }
}

