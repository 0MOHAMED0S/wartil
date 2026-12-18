<?php

namespace Tests\Feature;

use App\Models\SlotBooking;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Teacher_application;
use App\Models\TeacherSlot;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminBookingsManagementTest extends TestCase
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
            $table->string('channel_name')->unique()->nullable();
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

    private function createTeacher(
        string $name,
        string $email,
        ?string $teacherPhotoPath = null,
        ?string $appPhotoPath = null
    ): Teacher {
        $user = $this->createUser('teacher', $email, $name);
        $app = Teacher_application::create([
            'full_name' => $name,
            'email' => $email,
            'profile_photo_path' => $appPhotoPath ?? $teacherPhotoPath,
            'status' => 'approved',
        ]);

        return Teacher::create([
            'user_id' => $user->id,
            'teacher_application_id' => $app->id,
            'profile_photo_path' => $teacherPhotoPath,
        ]);
    }

    private function createSlot(Teacher $teacher, string $date, string $start = '14:00:00', string $end = '14:30:00'): TeacherSlot
    {
        return TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => $date,
            'start_time' => $start,
            'end_time' => $end,
            'is_booked' => true,
        ]);
    }

    public function test_access_control_protects_admin_bookings_route(): void
    {
        $this->get(route('admin.bookings.index'))->assertRedirect(route('admin.login'));

        $student = $this->createStudent('طالب عادي', 'student@wartil.com');
        $this->actingAs($student)->get(route('admin.bookings.index'))->assertForbidden();

        $teacher = $this->createTeacher('معلم عادي', 'teacher@wartil.com');
        $this->actingAs($teacher->user)->get(route('admin.bookings.index'))->assertForbidden();
    }

    public function test_accurate_kpi_widgets_all_five_statuses_and_pagination(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 18, 16, 0, 0));

        $admin = $this->createUser('admin', 'admin@wartil.com', 'Admin');
        $student1 = $this->createStudent('أحمد محمود', 's1@wartil.com', 'students/s1.jpg');
        $student2 = $this->createStudent('سارة علي', 's2@wartil.com', 'https://cdn.wartil.com/s2.png');
        $teacher1 = $this->createTeacher('الشيخ عبد الله', 't1@wartil.com', 'teachers/t1.jpg');
        $teacher2 = $this->createTeacher('الشيخ يوسف', 't2@wartil.com', 'https://cdn.wartil.com/t2.png');

        // 1. 6 Completed bookings (total actual_duration = 170, total teacher_earnings = 350.00, 4 recorded)
        $completedFixtures = [
            ['dur' => 30, 'earn' => 50.00, 'region' => 'egypt', 'rec' => 'https://media.wartil.com/bk_1.m3u8'],
            ['dur' => 28, 'earn' => 62.50, 'region' => 'arab', 'rec' => 'https://media.wartil.com/bk_2.mp4'],
            ['dur' => 30, 'earn' => 75.00, 'region' => 'foreign', 'rec' => 'https://media.wartil.com/bk_3.mp3'],
            ['dur' => 25, 'earn' => 55.25, 'region' => 'egypt', 'rec' => 'https://media.wartil.com/bk_4.m3u8'],
            ['dur' => 30, 'earn' => 60.00, 'region' => 'arab', 'rec' => null],
            ['dur' => 27, 'earn' => 47.25, 'region' => 'foreign', 'rec' => ''],
        ];

        foreach ($completedFixtures as $idx => $fx) {
            $slot = $this->createSlot($idx % 2 === 0 ? $teacher1 : $teacher2, '2026-12-10');
            SlotBooking::create([
                'user_id' => $idx % 2 === 0 ? $student1->id : $student2->id,
                'teacher_slot_id' => $slot->id,
                'deducted_minutes' => 30,
                'status' => 'completed',
                'channel_name' => 'slot_completed_'.($idx + 1),
                'recording_url' => $fx['rec'],
                'started_at' => now()->subDays(8)->subMinutes(30),
                'ended_at' => now()->subDays(8),
                'actual_duration' => $fx['dur'],
                'student_region' => $fx['region'],
                'teacher_earnings' => $fx['earn'],
            ]);
        }

        // 2. 3 Cancelled bookings (non-completed earnings/duration MUST NOT be included in completed KPIs)
        for ($i = 1; $i <= 3; $i++) {
            $slot = $this->createSlot($teacher1, '2026-12-12');
            SlotBooking::create([
                'user_id' => $student1->id,
                'teacher_slot_id' => $slot->id,
                'deducted_minutes' => 30,
                'status' => 'cancelled',
                'channel_name' => "slot_cancelled_{$i}",
                'actual_duration' => 10,
                'student_region' => 'egypt',
                'teacher_earnings' => 99.99,
            ]);
        }

        // 3. 3 Missed bookings (1 with a recording URL to verify recorded_bookings counts across statuses = 5)
        for ($i = 1; $i <= 3; $i++) {
            $slot = $this->createSlot($teacher2, '2026-12-14');
            SlotBooking::create([
                'user_id' => $student2->id,
                'teacher_slot_id' => $slot->id,
                'deducted_minutes' => 30,
                'status' => 'missed',
                'channel_name' => "slot_missed_{$i}",
                'recording_url' => $i === 1 ? 'https://media.wartil.com/missed_1.mp4' : null,
                'actual_duration' => 0,
                'student_region' => 'arab',
                'teacher_earnings' => 0,
            ]);
        }

        // 4. 4 Scheduled bookings
        for ($i = 1; $i <= 4; $i++) {
            $slot = $this->createSlot($i % 2 === 0 ? $teacher2 : $teacher1, '2026-12-20');
            SlotBooking::create([
                'user_id' => $i % 2 === 0 ? $student2->id : $student1->id,
                'teacher_slot_id' => $slot->id,
                'deducted_minutes' => 30,
                'status' => 'scheduled',
                'channel_name' => "slot_scheduled_{$i}",
                'student_region' => $i === 4 ? 'foreign' : 'egypt',
            ]);
        }

        // 5. 2 Ongoing bookings (newest IDs -> guaranteed on page 1)
        for ($i = 1; $i <= 2; $i++) {
            $slot = $this->createSlot($i === 1 ? $teacher1 : $teacher2, '2026-12-18');
            SlotBooking::create([
                'user_id' => $i === 1 ? $student1->id : $student2->id,
                'teacher_slot_id' => $slot->id,
                'deducted_minutes' => 30,
                'status' => 'ongoing',
                'channel_name' => "slot_ongoing_{$i}",
                'started_at' => now()->subMinutes(10),
                'student_region' => $i === 1 ? 'egypt' : 'arab',
            ]);
        }

        // Page 1 (per_page=10)
        $page1 = $this->actingAs($admin)->get(route('admin.bookings.index', ['per_page' => 10]));
        $page1->assertOk()->assertViewIs('dashboard.booking');

        // Verify exact KPI aggregates
        $stats = $page1->viewData('stats');
        $this->assertSame(18, $stats['total_bookings']);
        $this->assertSame(2, $stats['ongoing_bookings']);
        $this->assertSame(4, $stats['scheduled_bookings']);
        $this->assertSame(6, $stats['completed_bookings']);
        $this->assertSame(5, $stats['recorded_bookings']);
        $this->assertSame(170, $stats['total_actual_minutes']);
        $this->assertSame(350.0, $stats['total_teacher_earnings']);
        $this->assertSame([
            'ongoing' => 2,
            'scheduled' => 4,
            'completed' => 6,
            'cancelled' => 3,
            'missed' => 3,
        ], $stats['status_counts']);

        // Verify Pagination & Query String Preservation
        $paginator = $page1->viewData('bookings');
        $this->assertSame(18, $paginator->total());
        $this->assertCount(10, $paginator->items());
        $this->assertSame(2, $paginator->lastPage());
        $this->assertStringContainsString('per_page=10', (string) $paginator->nextPageUrl());

        $page2 = $this->actingAs($admin)->get(route('admin.bookings.index', ['per_page' => 10, 'page' => 2]));
        $page2->assertOk();
        $this->assertCount(8, $page2->viewData('bookings')->items());

        // Verify recording types on Page 2 (hls, video, audio)
        $payload2 = collect($page2->viewData('bookingsPayload'));
        $this->assertTrue($payload2->contains(fn ($b) => $b['recording_type'] === 'hls'));
        $this->assertTrue($payload2->contains(fn ($b) => $b['recording_type'] === 'video'));
        $this->assertTrue($payload2->contains(fn ($b) => $b['recording_type'] === 'audio'));

        // Verify dead delete modal and student/teacher ui-avatars.com URLs were removed, and real photos render
        $html = $page1->getContent();
        $this->assertStringNotContainsString('deleteBookingModal_', $html);
        $this->assertStringNotContainsString('ui-avatars.com/api/?name='.urlencode('أحمد محمود'), $html);
        $this->assertStringNotContainsString('ui-avatars.com/api/?name='.urlencode('الشيخ عبد الله'), $html);
        $this->assertStringContainsString(asset('storage/students/s1.jpg'), $html);
        $this->assertStringContainsString('https://cdn.wartil.com/t2.png', $html);
        $this->assertStringContainsString('جارية الآن', $html);
        $this->assertStringContainsString('فائتة', $html);
    }

    public function test_server_side_filters_for_status_recording_region_dates_and_search(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 18, 16, 0, 0));

        $admin = $this->createUser('admin', 'admin@wartil.com', 'Admin');
        $studentEgypt = $this->createStudent('محمد المصري', 'mohamed@wartil.com');
        $studentArab = $this->createStudent('فهد العتيبي', 'fahad@wartil.com');
        $studentForeign = $this->createStudent('John Smith', 'john@wartil.com');

        $teacher1 = $this->createTeacher('الشيخ طارق', 'tariq@wartil.com');
        $teacher2 = $this->createTeacher('الشيخ خالد', 'khaled@wartil.com');

        $ongoing = SlotBooking::create([
            'user_id' => $studentEgypt->id,
            'teacher_slot_id' => $this->createSlot($teacher1, '2026-12-18')->id,
            'deducted_minutes' => 30,
            'status' => 'ongoing',
            'channel_name' => 'slot_live_egypt',
            'student_region' => 'egypt',
            'recording_url' => null,
        ]);

        $completedRecorded = SlotBooking::create([
            'user_id' => $studentArab->id,
            'teacher_slot_id' => $this->createSlot($teacher2, '2026-12-10')->id,
            'deducted_minutes' => 30,
            'status' => 'completed',
            'channel_name' => 'slot_done_arab',
            'student_region' => 'arab',
            'actual_duration' => 30,
            'teacher_earnings' => 62.50,
            'recording_url' => 'https://media.wartil.com/arab_done.m3u8',
        ]);

        $missedForeign = SlotBooking::create([
            'user_id' => $studentForeign->id,
            'teacher_slot_id' => $this->createSlot($teacher1, '2026-12-05')->id,
            'deducted_minutes' => 30,
            'status' => 'missed',
            'channel_name' => 'slot_miss_foreign',
            'student_region' => 'foreign',
            'recording_url' => null,
        ]);

        // Booking with missing slot (deleted slot -> date filter falls back to created_at = 2026-11-20)
        $orphanSlotBooking = SlotBooking::create([
            'user_id' => $studentEgypt->id,
            'teacher_slot_id' => 999999,
            'deducted_minutes' => 30,
            'status' => 'cancelled',
            'channel_name' => 'slot_orphan_cancelled',
            'student_region' => 'egypt',
            'created_at' => Carbon::create(2026, 11, 20, 12, 0, 0),
            'updated_at' => Carbon::create(2026, 11, 20, 12, 0, 0),
        ]);

        $fetchIds = function (array $params) use ($admin): array {
            $res = $this->actingAs($admin)->get(route('admin.bookings.index', $params))->assertOk();

            return $res->viewData('bookings')->getCollection()->pluck('id')->all();
        };

        // Status filters (including ongoing and missed)
        $this->assertSame([$ongoing->id], $fetchIds(['status' => 'ongoing']));
        $this->assertSame([$completedRecorded->id], $fetchIds(['status' => 'completed']));
        $this->assertSame([$missedForeign->id], $fetchIds(['status' => 'missed']));
        $this->assertSame([$orphanSlotBooking->id], $fetchIds(['status' => 'cancelled']));

        // Recording filters
        $this->assertSame([$completedRecorded->id], $fetchIds(['recording' => 'has_recording']));
        $this->assertEqualsCanonicalizing(
            [$ongoing->id, $missedForeign->id, $orphanSlotBooking->id],
            $fetchIds(['recording' => 'no_recording'])
        );

        // Region filters
        $this->assertEqualsCanonicalizing([$ongoing->id, $orphanSlotBooking->id], $fetchIds(['region' => 'egypt']));
        $this->assertSame([$completedRecorded->id], $fetchIds(['region' => 'arab']));
        $this->assertSame([$missedForeign->id], $fetchIds(['region' => 'foreign']));

        // Date range filter (by teacher_slots.date + fallback to created_at for missing slot)
        $this->assertSame([$completedRecorded->id], $fetchIds(['from_date' => '2026-12-09', 'to_date' => '2026-12-12']));
        $this->assertSame([$orphanSlotBooking->id], $fetchIds(['from_date' => '2026-11-19', 'to_date' => '2026-11-21']));

        // Search filter: student name/email, teacher name/email (no OR leakage), channel, ID, #ID
        $this->assertSame([$completedRecorded->id], $fetchIds(['search' => 'فهد العتيبي']));
        $this->assertSame([$completedRecorded->id], $fetchIds(['search' => 'fahad@wartil.com']));
        $this->assertSame([$completedRecorded->id], $fetchIds(['search' => 'الشيخ خالد']));
        $this->assertSame([$completedRecorded->id], $fetchIds(['search' => 'khaled@wartil.com']));
        $this->assertSame([$missedForeign->id], $fetchIds(['search' => 'slot_miss_foreign']));
        $this->assertSame([$ongoing->id], $fetchIds(['search' => (string) $ongoing->id]));
        $this->assertSame([$ongoing->id], $fetchIds(['search' => '#'.$ongoing->id]));
    }

    public function test_real_profile_photos_without_double_prefix_and_soft_deleted_safety(): void
    {
        $admin = $this->createUser('admin', 'admin@wartil.com', 'Admin');

        $studentRel = $this->createStudent('طالب محلي', 'rel_s@wartil.com', 'students/rel.jpg');
        $studentCdn = $this->createStudent('طالب سحابي', 'cdn_s@wartil.com', 'https://cdn.wartil.com/students/cdn.png');
        $deletedStudent = $this->createStudent('طالب سيتم حذفه', 'del_s@wartil.com', 'students/del.jpg');

        $teacherRel = $this->createTeacher('معلم محلي', 'rel_t@wartil.com', 'teachers/rel.jpg');
        $teacherAppFallback = $this->createTeacher('معلم من الطلب', 'app_t@wartil.com', null, 'teacher-applications/photos/app_fallback.jpg');
        $teacherCdn = $this->createTeacher('معلم سحابي', 'cdn_t@wartil.com', 'https://cdn.wartil.com/teachers/cdn.png');
        $deletedTeacher = $this->createTeacher('معلم سيتم حذفه', 'del_t@wartil.com', 'teachers/del.jpg');

        $b1 = SlotBooking::create([
            'user_id' => $studentRel->id,
            'teacher_slot_id' => $this->createSlot($teacherRel, '2026-12-18')->id,
            'deducted_minutes' => 30,
            'status' => 'completed',
            'channel_name' => 'slot_photo_1',
        ]);

        $b2 = SlotBooking::create([
            'user_id' => $studentCdn->id,
            'teacher_slot_id' => $this->createSlot($teacherAppFallback, '2026-12-18')->id,
            'deducted_minutes' => 30,
            'status' => 'scheduled',
            'channel_name' => 'slot_photo_2',
        ]);

        $b3 = SlotBooking::create([
            'user_id' => $studentRel->id,
            'teacher_slot_id' => $this->createSlot($teacherCdn, '2026-12-18')->id,
            'deducted_minutes' => 30,
            'status' => 'scheduled',
            'channel_name' => 'slot_photo_3',
        ]);

        $bDeletedParties = SlotBooking::create([
            'user_id' => $deletedStudent->id,
            'teacher_slot_id' => $this->createSlot($deletedTeacher, '2026-12-18')->id,
            'deducted_minutes' => 30,
            'status' => 'completed',
            'channel_name' => 'slot_deleted_parties',
        ]);

        $bMissingSlot = SlotBooking::create([
            'user_id' => $studentRel->id,
            'teacher_slot_id' => 888888,
            'deducted_minutes' => 30,
            'status' => 'cancelled',
            'channel_name' => 'slot_missing_record',
        ]);

        // Soft-delete student & teacher after booking creation
        $deletedStudent->student->delete();
        $deletedStudent->delete();
        $deletedTeacher->user->delete();
        $deletedTeacher->delete();

        $response = $this->actingAs($admin)->get(route('admin.bookings.index'));
        $response->assertOk();

        $payload = $response->viewData('bookingsPayload');

        // Relative paths prefixed exactly once with storage/
        $this->assertSame(asset('storage/students/rel.jpg'), $payload[$b1->id]['student_photo']);
        $this->assertSame(asset('storage/teachers/rel.jpg'), $payload[$b1->id]['teacher_photo']);
        $this->assertStringNotContainsString('storage/storage/', (string) $payload[$b1->id]['student_photo']);
        $this->assertStringNotContainsString('storage/storage/', (string) $payload[$b1->id]['teacher_photo']);

        // Full CDN URLs kept intact without storage/ prefix, and application photo fallback works
        $this->assertSame('https://cdn.wartil.com/students/cdn.png', $payload[$b2->id]['student_photo']);
        $this->assertSame(asset('storage/teacher-applications/photos/app_fallback.jpg'), $payload[$b2->id]['teacher_photo']);
        $this->assertSame('https://cdn.wartil.com/teachers/cdn.png', $payload[$b3->id]['teacher_photo']);

        // Soft-deleted parties render safely with Arabic fallback labels and null photos
        $this->assertTrue($payload[$bDeletedParties->id]['student_deleted']);
        $this->assertTrue($payload[$bDeletedParties->id]['teacher_deleted']);
        $this->assertSame('طالب محذوف', $payload[$bDeletedParties->id]['student_name']);
        $this->assertSame('معلم محذوف', $payload[$bDeletedParties->id]['teacher_name']);
        $this->assertNull($payload[$bDeletedParties->id]['student_photo']);
        $this->assertNull($payload[$bDeletedParties->id]['teacher_photo']);

        // Missing slot renders cleanly with fallback label
        $this->assertTrue($payload[$bMissingSlot->id]['slot_missing']);
        $this->assertSame('معلم محذوف', $payload[$bMissingSlot->id]['teacher_name']);
        $response->assertSee('طالب محذوف');
        $response->assertSee('معلم محذوف');
        $response->assertSee('الموعد محذوف');
    }
}
