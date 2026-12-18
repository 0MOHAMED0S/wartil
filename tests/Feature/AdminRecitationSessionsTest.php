<?php

namespace Tests\Feature;

use App\Models\RecitationSession;
use App\Models\Session_student;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Teacher_application;
use App\Models\Track;
use App\Models\User;
use App\Services\AgoraService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminRecitationSessionsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow();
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

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('tracks', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('status')->default('active');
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

        Schema::create('teacher_application_tracks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_application_id');
            $table->foreignId('track_id');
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

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('country_id')->nullable();
            $table->string('phone')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->string('gender')->default('male');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('recitation_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->foreignId('teacher_id');
            $table->foreignId('created_by')->nullable();
            $table->string('channel_name')->unique();
            $table->dateTime('start_at');
            $table->dateTime('end_at');
            $table->integer('duration_minutes')->default(60);
            $table->integer('max_participants')->default(20);
            $table->string('status')->default('scheduled');
            $table->timestamp('actual_started_at')->nullable();
            $table->boolean('is_teacher_joined')->default(false);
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
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function createUser(string $role, string $email, string $name): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('Password123!'),
            'role' => $role,
            'privacy_agree' => true,
        ]);
    }

    private function createStudent(string $name, string $email, ?string $photoPath = null): User
    {
        $user = $this->createUser('student', $email, $name);
        Student::create([
            'user_id' => $user->id,
            'profile_photo_path' => $photoPath,
            'gender' => 'male',
        ]);

        return $user;
    }

    private function createTeacher(string $name, string $email, ?string $photoPath = null): Teacher
    {
        $user = $this->createUser('teacher', $email, $name);
        $app = Teacher_application::create([
            'full_name' => $name,
            'email' => $email,
            'profile_photo_path' => $photoPath,
            'status' => 'approved',
        ]);

        return Teacher::create([
            'user_id' => $user->id,
            'teacher_application_id' => $app->id,
            'profile_photo_path' => $photoPath,
        ]);
    }

    public function test_access_control_protects_recitation_admin_routes(): void
    {
        $this->get(route('admin.recitations.create'))->assertRedirect(route('admin.login'));

        $student = $this->createStudent('Normal Student', 'student@example.com');
        $this->actingAs($student)->get(route('admin.recitations.create'))->assertForbidden();
        $this->actingAs($student)->post(route('admin.recitations.store'), [])->assertForbidden();
        $this->actingAs($student)->put(route('admin.recitations.update', ['id' => 1]), [])->assertForbidden();
        $this->actingAs($student)->delete(route('admin.recitations.destroy', ['id' => 1]))->assertForbidden();
    }

    public function test_accurate_kpi_stats_status_classification_pagination_real_photos_and_soft_deleted_safety(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 18, 16, 0, 0));

        $admin = $this->createUser('admin', 'admin@wartil.com', 'Admin');
        Track::create(['name' => 'مسار التجويد']);

        $teacherRelative = $this->createTeacher('الشيخ أحمد', 't1@wartil.com', 'teachers/t1.jpg');
        $teacherCdn = $this->createTeacher('الشيخ يوسف', 't2@wartil.com', 'https://cdn.wartil.com/t2.png');
        $deletedTeacher = $this->createTeacher('معلم سابق محذوف', 'del_t@wartil.com', 'teachers/del.jpg');

        $studentRel = $this->createStudent('طالب أول', 's1@wartil.com', 'students/s1.png');
        $studentCdn = $this->createStudent('طالب ثاني', 's2@wartil.com', 'https://cdn.wartil.com/s2.png');
        $deletedStudent = $this->createStudent('طالب محذوف سابقاً', 'del_s@wartil.com');

        // 1. 6 DB-ended sessions (3 with recordings: hls, mp4, mp3)
        for ($i = 1; $i <= 6; $i++) {
            $recUrl = match ($i) {
                1 => 'https://media.wartil.com/maq_1.m3u8',
                2 => 'https://media.wartil.com/maq_2.mp4',
                3 => 'https://media.wartil.com/maq_3.mp3',
                default => null,
            };

            RecitationSession::create([
                'title' => "جلسة مكتملة {$i}",
                'teacher_id' => $i === 6 ? $deletedTeacher->id : $teacherRelative->id,
                'created_by' => $admin->id,
                'channel_name' => "recitation_ended_{$i}",
                'start_at' => now()->subDays($i)->subHour(),
                'end_at' => now()->subDays($i),
                'duration_minutes' => 60,
                'max_participants' => 25,
                'status' => 'ended',
                'is_recorded' => $i <= 4 ? 1 : 0,
                'recording_url' => $recUrl,
            ]);
        }

        // 2. 3 Time-derived ended sessions (DB status still 'scheduled' but end_at < now; 2 with recordings)
        for ($i = 1; $i <= 3; $i++) {
            RecitationSession::create([
                'title' => "جلسة منتهية بالوقت {$i}",
                'teacher_id' => $teacherCdn->id,
                'created_by' => $admin->id,
                'channel_name' => "recitation_past_{$i}",
                'start_at' => now()->subHours($i + 2),
                'end_at' => now()->subHours($i + 1),
                'duration_minutes' => 60,
                'max_participants' => 20,
                'status' => 'scheduled',
                'is_recorded' => 1,
                'recording_url' => $i <= 2 ? "https://media.wartil.com/past_{$i}.m3u8" : null,
            ]);
        }

        // 3. 8 Upcoming sessions (start_at > now)
        for ($i = 1; $i <= 8; $i++) {
            RecitationSession::create([
                'title' => "جلسة قادمة {$i}",
                'teacher_id' => $i % 2 === 0 ? $teacherCdn->id : $teacherRelative->id,
                'created_by' => $admin->id,
                'channel_name' => "recitation_upcoming_{$i}",
                'start_at' => now()->addDays($i),
                'end_at' => now()->addDays($i)->addHour(),
                'duration_minutes' => 60,
                'max_participants' => 30,
                'status' => 'scheduled',
                'is_recorded' => $i % 2 === 0 ? 1 : 0,
            ]);
        }

        // 4. 3 Live sessions (2 DB status = 'live' + 1 time-derived live) — newest IDs so they appear on page 1!
        $liveSession1 = RecitationSession::create([
            'title' => 'مقرأة جارية 1',
            'teacher_id' => $teacherRelative->id,
            'created_by' => $admin->id,
            'channel_name' => 'recitation_live_1',
            'start_at' => now()->subMinutes(10),
            'end_at' => now()->addMinutes(50),
            'duration_minutes' => 60,
            'max_participants' => 20,
            'status' => 'live',
            'is_recorded' => 1,
            'recording_url' => null,
        ]);
        $liveSession2 = RecitationSession::create([
            'title' => 'مقرأة جارية 2',
            'teacher_id' => $teacherCdn->id,
            'created_by' => $admin->id,
            'channel_name' => 'recitation_live_2',
            'start_at' => now()->subMinutes(15),
            'end_at' => now()->addMinutes(45),
            'duration_minutes' => 60,
            'max_participants' => 20,
            'status' => 'live',
            'is_recorded' => 1,
        ]);
        RecitationSession::create([
            'title' => 'مقرأة جارية بالوقت',
            'teacher_id' => $deletedTeacher->id,
            'created_by' => $admin->id,
            'channel_name' => 'recitation_live_time',
            'start_at' => now()->subMinutes(5),
            'end_at' => now()->addMinutes(55),
            'duration_minutes' => 60,
            'max_participants' => 20,
            'status' => 'scheduled',
            'is_recorded' => 0,
        ]);

        // Attendees on liveSession1 (including real relative photo, CDN photo, and soft-deleted student)
        Session_student::create([
            'recitation_session_id' => $liveSession1->id,
            'user_id' => $studentRel->id,
            'joined_at' => now()->subMinutes(8),
        ]);
        Session_student::create([
            'recitation_session_id' => $liveSession1->id,
            'user_id' => $studentCdn->id,
            'joined_at' => now()->subMinutes(7),
            'left_at' => now()->subMinutes(2),
        ]);
        Session_student::create([
            'recitation_session_id' => $liveSession1->id,
            'user_id' => $deletedStudent->id,
            'joined_at' => now()->subMinutes(6),
        ]);

        // Soft-delete teacher & student AFTER seeding historical sessions
        $deletedTeacher->user->delete();
        $deletedTeacher->delete();
        $deletedStudent->delete();

        // Request Page 1 with per_page=10
        $page1 = $this->actingAs($admin)->get(route('admin.recitations.create', ['per_page' => 10]));
        $page1->assertOk()->assertViewIs('dashboard.sessions');

        // Exact KPI verification (20 total = 3 live + 8 upcoming + 9 ended; 5 recorded; 3 attendances)
        $stats = $page1->viewData('stats');
        $this->assertSame(20, $stats['total_sessions']);
        $this->assertSame(3, $stats['live_sessions']);
        $this->assertSame(8, $stats['upcoming_sessions']);
        $this->assertSame(9, $stats['ended_sessions']);
        $this->assertSame(5, $stats['recorded_sessions']);
        $this->assertSame(3, $stats['total_attendances']);
        $this->assertSame($stats['total_sessions'], $stats['live_sessions'] + $stats['upcoming_sessions'] + $stats['ended_sessions']);

        // Pagination check
        $paginator = $page1->viewData('sessions');
        $this->assertSame(20, $paginator->total());
        $this->assertCount(10, $paginator->items());
        $this->assertSame(2, $paginator->lastPage());
        $this->assertStringContainsString('per_page=10', (string) $paginator->nextPageUrl());

        $page2 = $this->actingAs($admin)->get(route('admin.recitations.create', ['per_page' => 10, 'page' => 2]));
        $page2->assertOk();
        $this->assertCount(10, $page2->viewData('sessions')->items());

        // Real teacher & attendee photos (no double storage/ prefix!) + soft-deleted safety
        $payload1 = $page1->viewData('sessionsPayload');
        $this->assertSame(asset('storage/teachers/t1.jpg'), $payload1[$liveSession1->id]['teacher']['photo_url']);
        $this->assertSame('https://cdn.wartil.com/t2.png', $payload1[$liveSession2->id]['teacher']['photo_url']);

        $attendees = $payload1[$liveSession1->id]['attendees'];
        $this->assertCount(3, $attendees);
        $this->assertSame(asset('storage/students/s1.png'), $attendees[0]['photo_url']);
        $this->assertTrue($attendees[0]['is_present']);
        $this->assertSame('https://cdn.wartil.com/s2.png', $attendees[1]['photo_url']);
        $this->assertFalse($attendees[1]['is_present']);
        $this->assertTrue($attendees[2]['is_deleted']);

        // Verify page 2 recording types (hls, video, audio)
        $payload2 = collect($page2->viewData('sessionsPayload'));
        $this->assertTrue($payload2->contains(fn ($s) => $s['recording_type'] === 'hls'));
        $this->assertTrue($payload2->contains(fn ($s) => $s['recording_type'] === 'video'));
        $this->assertTrue($payload2->contains(fn ($s) => $s['recording_type'] === 'audio'));

        // Verify clean reusable modals (zero per-row duplicated modals!)
        $html = $page1->getContent();
        $this->assertStringNotContainsString('editSessionModal_', $html);
        $this->assertStringNotContainsString('deleteSessionModal_', $html);
        $this->assertStringNotContainsString('attendeesModal_', $html);
    }

    public function test_server_side_filters_for_status_recording_teacher_dates_and_search(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 18, 16, 0, 0));

        $admin = $this->createUser('admin', 'admin@wartil.com', 'Admin');
        $teacher1 = $this->createTeacher('الشيخ طارق', 'tariq@wartil.com');
        $teacher2 = $this->createTeacher('الشيخ خالد', 'khaled@wartil.com');

        $live = RecitationSession::create([
            'title' => 'مقرأة سورة الكهف',
            'teacher_id' => $teacher1->id,
            'created_by' => $admin->id,
            'channel_name' => 'recitation_kahf_01',
            'start_at' => Carbon::create(2026, 12, 18, 15, 30, 0),
            'end_at' => Carbon::create(2026, 12, 18, 16, 30, 0),
            'duration_minutes' => 60,
            'max_participants' => 20,
            'status' => 'live',
            'is_recorded' => 1,
            'recording_url' => null,
        ]);

        $upcomingUnrecorded = RecitationSession::create([
            'title' => 'مقرأة سورة يس',
            'teacher_id' => $teacher2->id,
            'created_by' => $admin->id,
            'channel_name' => 'recitation_yasin_02',
            'start_at' => Carbon::create(2026, 12, 22, 18, 0, 0),
            'end_at' => Carbon::create(2026, 12, 22, 19, 0, 0),
            'duration_minutes' => 60,
            'max_participants' => 25,
            'status' => 'scheduled',
            'is_recorded' => 0,
            'recording_url' => null,
        ]);

        $endedRecorded = RecitationSession::create([
            'title' => 'مقرأة سورة الملك',
            'teacher_id' => $teacher1->id,
            'created_by' => $admin->id,
            'channel_name' => 'recitation_mulk_03',
            'start_at' => Carbon::create(2026, 12, 10, 14, 0, 0),
            'end_at' => Carbon::create(2026, 12, 10, 15, 0, 0),
            'duration_minutes' => 60,
            'max_participants' => 20,
            'status' => 'ended',
            'is_recorded' => 1,
            'recording_url' => 'https://media.wartil.com/mulk.m3u8',
        ]);

        $fetchIds = function (array $params) use ($admin): array {
            $res = $this->actingAs($admin)->get(route('admin.recitations.create', $params))->assertOk();

            return $res->viewData('sessions')->getCollection()->pluck('id')->all();
        };

        // Status filters
        $this->assertSame([$live->id], $fetchIds(['status' => 'live']));
        $this->assertSame([$upcomingUnrecorded->id], $fetchIds(['status' => 'upcoming']));
        $this->assertSame([$endedRecorded->id], $fetchIds(['status' => 'ended']));

        // Recording filters
        $this->assertSame([$endedRecorded->id], $fetchIds(['recording' => 'has_recording']));
        $this->assertSame([$live->id], $fetchIds(['recording' => 'recording_enabled_no_file']));
        $this->assertSame([$upcomingUnrecorded->id], $fetchIds(['recording' => 'not_recorded']));

        // Teacher filter
        $this->assertSame([$upcomingUnrecorded->id], $fetchIds(['teacher_id' => $teacher2->id]));

        // Date range filter
        $this->assertSame([$endedRecorded->id], $fetchIds(['from_date' => '2026-12-09', 'to_date' => '2026-12-12']));

        // Search by title, channel, teacher name, teacher email, ID, and #ID
        $this->assertSame([$upcomingUnrecorded->id], $fetchIds(['search' => 'سورة يس']));
        $this->assertSame([$live->id], $fetchIds(['search' => 'recitation_kahf_01']));
        $this->assertSame([$upcomingUnrecorded->id], $fetchIds(['search' => 'الشيخ خالد']));
        $this->assertSame([$upcomingUnrecorded->id], $fetchIds(['search' => 'khaled@wartil.com']));
        $this->assertSame([$endedRecorded->id], $fetchIds(['search' => (string) $endedRecorded->id]));
        $this->assertSame([$endedRecorded->id], $fetchIds(['search' => '#'.$endedRecorded->id]));
    }

    public function test_crud_validation_soft_deleted_teacher_rejection_and_live_session_guards(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 18, 16, 0, 0));

        $admin = $this->createUser('admin', 'admin@wartil.com', 'Admin');
        $teacher1 = $this->createTeacher('الشيخ الأول', 't1@wartil.com');
        $teacher2 = $this->createTeacher('الشيخ الثاني', 't2@wartil.com');
        $deletedTeacher = $this->createTeacher('معلم محذوف', 'deleted@wartil.com');
        $deletedTeacher->delete();

        // 1. Validation rejects end_at <= start_at, max_participants > 500, and soft-deleted teacher_id
        $this->actingAs($admin)
            ->post(route('admin.recitations.store'), [
                'title' => 'جلسة غير صالحة',
                'teacher_id' => $deletedTeacher->id,
                'start_at' => '2026-12-20 15:00:00',
                'end_at' => '2026-12-20 14:00:00',
                'max_participants' => 501,
            ])
            ->assertSessionHasErrors(['teacher_id', 'end_at', 'max_participants']);

        // 2. Store valid session
        $this->actingAs($admin)
            ->post(route('admin.recitations.store'), [
                'title' => '  مقرأة سورة الفاتحة  ',
                'teacher_id' => $teacher1->id,
                'start_at' => '2026-12-20 14:00:00',
                'end_at' => '2026-12-20 15:30:00',
                'max_participants' => 30,
                'is_recorded' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $session = RecitationSession::where('title', 'مقرأة سورة الفاتحة')->firstOrFail();
        $this->assertSame(90, $session->duration_minutes);
        $this->assertSame(1, $session->is_recorded);
        $this->assertStringStartsWith('recitation_', $session->channel_name);
        $this->assertTrue(AgoraService::isValidChannelName($session->channel_name));

        // 3. Update scheduled session cleanly
        $this->actingAs($admin)
            ->put(route('admin.recitations.update', ['id' => $session->id]), [
                'title' => 'مقرأة سورة الفاتحة المحدثة',
                'teacher_id' => $teacher2->id,
                'start_at' => '2026-12-20 14:00:00',
                'end_at' => '2026-12-20 16:00:00',
                'max_participants' => 40,
                'is_recorded' => '0',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $session->refresh();
        $this->assertSame('مقرأة سورة الفاتحة المحدثة', $session->title);
        $this->assertSame($teacher2->id, (int) $session->teacher_id);
        $this->assertSame(120, $session->duration_minutes);
        $this->assertSame(0, $session->is_recorded);

        // 4. Live session guards: blocks teacher change, preserves is_recorded, blocks destroy
        $session->update(['status' => RecitationSession::STATUS_LIVE, 'is_recorded' => 1]);

        $this->actingAs($admin)
            ->put(route('admin.recitations.update', ['id' => $session->id]), [
                'title' => 'محاولة تغيير معلم أثناء اللايف',
                'teacher_id' => $teacher1->id,
                'start_at' => '2026-12-20 14:00:00',
                'end_at' => '2026-12-20 16:00:00',
                'max_participants' => 40,
                'is_recorded' => '0',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame($teacher2->id, (int) $session->fresh()->teacher_id);

        // Updating title while keeping same teacher succeeds and preserves is_recorded = 1
        $this->actingAs($admin)
            ->put(route('admin.recitations.update', ['id' => $session->id]), [
                'title' => 'عنوان محدث أثناء البث',
                'teacher_id' => $teacher2->id,
                'start_at' => '2026-12-20 14:00:00',
                'end_at' => '2026-12-20 16:30:00',
                'max_participants' => 40,
                'is_recorded' => '0',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $session->refresh();
        $this->assertSame('عنوان محدث أثناء البث', $session->title);
        $this->assertSame(1, $session->is_recorded); // Preserved while live!

        // Cannot delete while live
        $this->actingAs($admin)
            ->delete(route('admin.recitations.destroy', ['id' => $session->id]))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('recitation_sessions', ['id' => $session->id]);

        // Deleting non-live session succeeds
        $session->update(['status' => RecitationSession::STATUS_ENDED]);

        $this->actingAs($admin)
            ->delete(route('admin.recitations.destroy', ['id' => $session->id]))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('recitation_sessions', ['id' => $session->id]);
    }
}
