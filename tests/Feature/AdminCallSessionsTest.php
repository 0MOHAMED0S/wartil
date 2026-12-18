<?php

namespace Tests\Feature;

use App\Models\CallSession;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Teacher_application;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminCallSessionsTest extends TestCase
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

    public function test_access_control_prevents_guests_and_non_admins(): void
    {
        $this->get(route('calls.index'))->assertRedirect(route('admin.login'));

        $student = $this->createStudent('Regular Student', 'student@example.com');
        $this->actingAs($student)->get(route('calls.index'))->assertForbidden();
    }

    public function test_accurate_kpi_stats_pagination_and_query_string_preservation(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 18, 16, 0, 0));

        $admin = $this->createUser('admin', 'admin@wartil.com', 'Admin');
        $student = $this->createStudent('Omar Student', 'omar@example.com', 'students/photos/omar.jpg');
        $teacher = $this->createTeacher('Sheikh Zaid', 'zaid@example.com', 'teachers/zaid.jpg');

        // Seed 22 sessions across all 6 statuses:
        // 12 ended (10 min each = 120 min total, 25.50 EGP each = 306.00 EGP total; 8 with recording_url)
        for ($i = 1; $i <= 12; $i++) {
            CallSession::create([
                'student_id' => $student->id,
                'teacher_id' => $teacher->id,
                'channel_name' => "chan_ended_{$i}",
                'started_at' => Carbon::create(2026, 12, 18, 10, 0, 0)->subHours($i),
                'ended_at' => Carbon::create(2026, 12, 18, 10, 10, 0)->subHours($i),
                'duration_minutes' => 10,
                'student_region' => $i % 3 === 0 ? 'foreign' : ($i % 2 === 0 ? 'arab' : 'egypt'),
                'teacher_earnings' => 25.50,
                'status' => 'ended',
                'recording_url' => $i <= 8 ? "https://media.wartil.com/rec_{$i}.m3u8" : null,
            ]);
        }

        // 2 ongoing (live)
        for ($i = 1; $i <= 2; $i++) {
            CallSession::create([
                'student_id' => $student->id,
                'teacher_id' => $teacher->id,
                'channel_name' => "chan_live_{$i}",
                'started_at' => now()->subMinutes(5),
                'status' => 'ongoing',
                'duration_minutes' => 0,
                'teacher_earnings' => 0,
            ]);
        }

        // 2 initiated, 2 cancelled, 2 rejected, 2 missed (8 more => 22 total)
        foreach (['initiated', 'cancelled', 'rejected', 'missed'] as $st) {
            for ($i = 1; $i <= 2; $i++) {
                CallSession::create([
                    'student_id' => $student->id,
                    'teacher_id' => $teacher->id,
                    'channel_name' => "chan_{$st}_{$i}",
                    'status' => $st,
                    'duration_minutes' => 5, // non-ended duration MUST NOT inflate ended KPI sum!
                    'teacher_earnings' => 99.00, // non-ended earnings MUST NOT inflate ended KPI sum!
                ]);
            }
        }

        // Page 1 with per_page=10
        $page1 = $this->actingAs($admin)->get(route('calls.index', ['per_page' => 10]));
        $page1->assertOk()->assertViewIs('dashboard.call');

        $paginator1 = $page1->viewData('sessions');
        $this->assertSame(22, $paginator1->total());
        $this->assertCount(10, $paginator1->items());
        $this->assertSame(3, $paginator1->lastPage());
        $this->assertStringContainsString('per_page=10', (string) $paginator1->nextPageUrl());

        // Page 3 has remaining 2 items
        $page3 = $this->actingAs($admin)->get(route('calls.index', ['per_page' => 10, 'page' => 3]));
        $page3->assertOk();
        $this->assertCount(2, $page3->viewData('sessions')->items());

        // Invalid per_page clamps safely to default 15
        $clamped = $this->actingAs($admin)->get(route('calls.index', ['per_page' => 999]));
        $clamped->assertOk();
        $this->assertSame(15, $clamped->viewData('perPage'));
        $this->assertCount(15, $clamped->viewData('sessions')->items());

        // Exact KPI verification
        $stats = $page1->viewData('stats');
        $this->assertSame(22, $stats['total_calls']);
        $this->assertSame(2, $stats['live_calls']);
        $this->assertSame(12, $stats['ended_calls']);
        $this->assertSame(8, $stats['recorded_calls']);
        $this->assertSame(120, $stats['total_duration_minutes']);
        $this->assertSame(306.00, $stats['total_teacher_earnings']);
        $this->assertSame([
            'ongoing' => 2,
            'initiated' => 2,
            'ended' => 12,
            'cancelled' => 2,
            'rejected' => 2,
            'missed' => 2,
        ], $stats['status_counts']);
    }

    public function test_server_side_filters_for_status_recording_region_date_range_and_search(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 18, 16, 0, 0));

        $admin = $this->createUser('admin', 'admin@wartil.com', 'Admin');
        $studentA = $this->createStudent('Yusuf Alpha', 'yusuf.alpha@example.com');
        $studentB = $this->createStudent('Kareem Beta', 'kareem.beta@example.com');
        $teacherA = $this->createTeacher('Sheikh Hamza', 'hamza@example.com');
        $teacherB = $this->createTeacher('Sheikh Bilal', 'bilal@example.com');

        $c1 = CallSession::create([
            'student_id' => $studentA->id,
            'teacher_id' => $teacherA->id,
            'channel_name' => 'unique_channel_alpha',
            'started_at' => Carbon::create(2026, 12, 18, 11, 0, 0),
            'ended_at' => Carbon::create(2026, 12, 18, 11, 30, 0),
            'duration_minutes' => 30,
            'student_region' => 'egypt',
            'teacher_earnings' => 50.00,
            'status' => 'ended',
            'recording_url' => 'https://media.wartil.com/alpha.m3u8',
        ]);

        $c2 = CallSession::create([
            'student_id' => $studentB->id,
            'teacher_id' => $teacherB->id,
            'channel_name' => 'unique_channel_beta',
            'started_at' => Carbon::create(2026, 12, 10, 14, 0, 0),
            'ended_at' => Carbon::create(2026, 12, 10, 14, 15, 0),
            'duration_minutes' => 15,
            'student_region' => 'arab',
            'teacher_earnings' => 31.25,
            'status' => 'ended',
            'recording_url' => null,
        ]);

        $c3 = CallSession::create([
            'student_id' => $studentB->id,
            'teacher_id' => $teacherA->id,
            'channel_name' => 'unique_channel_missed',
            'started_at' => null,
            'student_region' => 'foreign',
            'status' => 'missed',
        ]);
        $c3->forceFill(['created_at' => Carbon::create(2026, 12, 15, 9, 0, 0)])->save();

        $fetchIds = function (array $params) use ($admin): array {
            $res = $this->actingAs($admin)->get(route('calls.index', $params))->assertOk();

            return $res->viewData('sessions')->getCollection()->pluck('id')->all();
        };

        // Status filter
        $this->assertSame([$c3->id], $fetchIds(['status' => 'missed']));
        $this->assertSame([$c2->id, $c1->id], $fetchIds(['status' => 'ended']));

        // Recording filter
        $this->assertSame([$c1->id], $fetchIds(['recording' => 'has_recording']));
        $this->assertSame([$c3->id, $c2->id], $fetchIds(['recording' => 'no_recording']));

        // Region filter
        $this->assertSame([$c1->id], $fetchIds(['region' => 'egypt']));
        $this->assertSame([$c2->id], $fetchIds(['region' => 'arab']));
        $this->assertSame([$c3->id], $fetchIds(['region' => 'foreign']));

        // Date range filter (uses COALESCE(started_at, created_at))
        $this->assertSame([$c3->id], $fetchIds(['from_date' => '2026-12-14', 'to_date' => '2026-12-16']));
        $this->assertSame([$c1->id], $fetchIds(['from_date' => '2026-12-18']));

        // Search by student name, teacher name, channel, numeric ID, and #ID
        $this->assertSame([$c1->id], $fetchIds(['search' => 'Yusuf Alpha']));
        $this->assertSame([$c2->id], $fetchIds(['search' => 'Sheikh Bilal']));
        $this->assertSame([$c3->id], $fetchIds(['search' => 'unique_channel_missed']));
        $this->assertSame([$c1->id], $fetchIds(['search' => (string) $c1->id]));
        $this->assertSame([$c2->id], $fetchIds(['search' => '#'.$c2->id]));
    }

    public function test_real_profile_photos_recording_types_and_soft_deleted_parties_safety(): void
    {
        $admin = $this->createUser('admin', 'admin@wartil.com', 'Admin');

        $studentRelative = $this->createStudent('Student Relative', 's.rel@example.com', 'students/photos/rel.png');
        $studentFullUrl = $this->createStudent('Student CDN', 's.cdn@example.com', 'https://cdn.wartil.com/s.png');
        $teacherRelative = $this->createTeacher('Teacher Relative', 't.rel@example.com', 'teachers/t-rel.jpg');
        $teacherFullUrl = $this->createTeacher('Teacher CDN', 't.cdn@example.com', 'https://cdn.wartil.com/t.jpg');

        $deletedStudent = $this->createStudent('Deleted Student', 'del.s@example.com', 'students/del.jpg');
        $deletedTeacher = $this->createTeacher('Deleted Teacher', 'del.t@example.com', 'teachers/del.jpg');

        $hlsCall = CallSession::create([
            'student_id' => $studentRelative->id,
            'teacher_id' => $teacherRelative->id,
            'channel_name' => 'chan_hls',
            'status' => 'ended',
            'duration_minutes' => 20,
            'teacher_earnings' => 33.33,
            'student_region' => 'egypt',
            'recording_url' => 'https://media.wartil.com/recordings/call_1.m3u8',
        ]);

        $mp4Call = CallSession::create([
            'student_id' => $studentFullUrl->id,
            'teacher_id' => $teacherFullUrl->id,
            'channel_name' => 'chan_mp4',
            'status' => 'ended',
            'duration_minutes' => 15,
            'recording_url' => 'https://media.wartil.com/recordings/call_2.mp4',
        ]);

        $audioCall = CallSession::create([
            'student_id' => $deletedStudent->id,
            'teacher_id' => $deletedTeacher->id,
            'channel_name' => 'chan_deleted_parties',
            'status' => 'ended',
            'duration_minutes' => 10,
            'recording_url' => 'https://media.wartil.com/recordings/call_3.mp3',
        ]);

        // Soft-delete both student and teacher AFTER creating call session
        $deletedStudent->delete();
        $deletedTeacher->delete();

        $response = $this->actingAs($admin)->get(route('calls.index'));
        $response->assertOk();

        $payload = $response->viewData('sessionsPayload');

        // 1. Relative photos resolve cleanly with asset('storage/...')
        $this->assertSame(asset('storage/students/photos/rel.png'), $payload[$hlsCall->id]['student_photo']);
        $this->assertSame(asset('storage/teachers/t-rel.jpg'), $payload[$hlsCall->id]['teacher_photo']);
        $this->assertSame('hls', $payload[$hlsCall->id]['recording_type']);

        // 2. Full URL photos are NOT double-prefixed
        $this->assertSame('https://cdn.wartil.com/s.png', $payload[$mp4Call->id]['student_photo']);
        $this->assertSame('https://cdn.wartil.com/t.jpg', $payload[$mp4Call->id]['teacher_photo']);
        $this->assertSame('video', $payload[$mp4Call->id]['recording_type']);

        // 3. Soft-deleted student & teacher render cleanly with Arabic fallbacks and zero exceptions
        $this->assertSame('طالب محذوف', $payload[$audioCall->id]['student_name']);
        $this->assertSame('معلم محذوف', $payload[$audioCall->id]['teacher_name']);
        $this->assertNull($payload[$audioCall->id]['student_photo']);
        $this->assertNull($payload[$audioCall->id]['teacher_photo']);
        $this->assertSame('audio', $payload[$audioCall->id]['recording_type']);

        $response
            ->assertSee('طالب محذوف')
            ->assertSee('معلم محذوف')
            ->assertSee('تشغيل التسجيل');
    }
}

