<?php

namespace Tests\Feature;

use App\Models\CallSession;
use App\Models\Country;
use App\Models\Department;
use App\Models\Rating;
use App\Models\RecitationSession;
use App\Models\Role;
use App\Models\RolePermission;
use App\Models\Session_student;
use App\Models\SlotBooking;
use App\Models\Student;
use App\Models\Supervisor;
use App\Models\Teacher;
use App\Models\Teacher_application;
use App\Models\TeacherCategory;
use App\Models\TeacherOnlineLog;
use App\Models\TeacherSlot;
use App\Models\Track;
use App\Models\User;
use App\Models\WithdrawalRequest;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminTeacherManagementTest extends TestCase
{
    private static ?string $cachedPasswordHash = null;

    private User $admin;

    private Country $countryEg;

    private Country $countrySa;

    private Country $countryUs;

    private Track $trackHifz;

    private TeacherCategory $categoryOne;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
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

        foreach ([
            '2026_03_04_210531_create_notifications_table.php',
            '2026_12_20_000002_create_departments_table.php',
            '2026_12_20_000003_create_roles_table.php',
            '2026_12_20_000004_create_role_permissions_table.php',
            '2026_12_20_000005_create_supervisors_table.php',
            '2026_12_20_000006_create_supervisor_roles_table.php',
            '2026_12_20_000007_create_supervisor_permission_overrides_table.php',
        ] as $migrationFile) {
            $migration = require database_path('migrations/'.$migrationFile);
            $migration->up();
        }

        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 5);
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
            $table->string('gender')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('tracks', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->text('description')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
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
            $table->string('origin_country')->nullable();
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
            $table->decimal('salary', 8, 2)->default(0);
            $table->decimal('balance', 10, 2)->default(0);
            $table->string('profile_photo_path')->default('');
            $table->integer('minutes')->default(0);
            $table->boolean('is_online')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        // Run the new TeacherOnlineLog migration directly to verify it works end-to-end
        $onlineLogMigration = require database_path('migrations/2026_12_30_220000_create_teacher_online_logs_table.php');
        $onlineLogMigration->up();

        Schema::create('call_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id');
            $table->foreignId('teacher_id');
            $table->string('channel_name')->unique();
            $table->string('status', 30)->default('ended');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->integer('duration_minutes')->default(0);
            $table->decimal('teacher_earnings', 10, 2)->default(0);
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
            $table->decimal('teacher_earnings', 10, 2)->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->text('recording_url')->nullable();
            $table->timestamps();
        });

        Schema::create('recitation_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->foreignId('teacher_id');
            $table->timestamp('start_at')->nullable();
            $table->timestamp('end_at')->nullable();
            $table->integer('duration_minutes')->default(45);
            $table->string('status')->default('ended');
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

        Schema::create('withdrawal_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id');
            $table->decimal('amount', 10, 2);
            $table->integer('minutes_deducted')->nullable();
            $table->string('account_number')->nullable();
            $table->string('status')->default('pending');
            $table->timestamps();
        });

        $this->admin = User::create([
            'name' => 'المدير العام',
            'email' => 'owner@wartil.test',
            'role' => 'admin',
            'password' => $this->passwordHash(),
        ]);

        $this->countryEg = Country::create(['name' => 'مصر', 'code' => 'EG', 'currency_code' => 'EGP', 'region' => 'egypt']);
        $this->countrySa = Country::create(['name' => 'السعودية', 'code' => 'SA', 'currency_code' => 'SAR', 'region' => 'arab']);
        $this->countryUs = Country::create(['name' => 'الولايات المتحدة', 'code' => 'US', 'currency_code' => 'USD', 'region' => 'foreign']);

        $this->trackHifz = Track::create(['name' => 'مسار الحفظ والمراجعة', 'status' => 'active']);
        $this->categoryOne = TeacherCategory::create([
            'name' => 'الفئة الأولى',
            'egypt_rate' => 100,
            'arab_rate' => 125,
            'foreign_rate' => 150,
        ]);
    }

    private function passwordHash(): string
    {
        return self::$cachedPasswordHash ??= bcrypt('password');
    }

    private function createStudent(string $name, Country $country): User
    {
        $user = User::create([
            'name' => $name,
            'email' => uniqid('stu_', true).'@wartil.test',
            'role' => 'student',
            'password' => $this->passwordHash(),
        ]);

        Student::create([
            'user_id' => $user->id,
            'country_id' => $country->id,
            'gender' => 'male',
        ]);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createTeacher(string $name, array $overrides = []): Teacher
    {
        $user = User::create([
            'name' => $name,
            'email' => uniqid('tch_', true).'@wartil.test',
            'role' => 'teacher',
            'password' => $this->passwordHash(),
        ]);

        $app = Teacher_application::create([
            'full_name' => $name,
            'gender' => $overrides['gender'] ?? 'male',
            'email' => $user->email,
            'phone' => $overrides['phone'] ?? '01012345678',
            'origin_country' => $overrides['country'] ?? 'EG',
            'profile_photo_path' => $overrides['app_photo'] ?? null,
            'status' => 'approved',
        ]);

        DB::table('teacher_application_tracks')->insert([
            'teacher_application_id' => $app->id,
            'track_id' => $this->trackHifz->id,
        ]);

        return Teacher::create([
            'user_id' => $user->id,
            'teacher_application_id' => $app->id,
            'category_id' => $this->categoryOne->id,
            'balance' => $overrides['balance'] ?? 0,
            'profile_photo_path' => $overrides['teacher_photo'] ?? 'teachers/photos/default.jpg',
            'is_online' => (bool) ($overrides['is_online'] ?? false),
        ]);
    }

    public function test_auth_and_admin_access_control_on_page_and_all_five_drilldown_endpoints(): void
    {
        $teacher = $this->createTeacher('الشيخ ياسين');
        $student = $this->createStudent('طالب', $this->countryEg);

        $endpoints = [
            route('admin.teachers.management'),
            route('admin.teachers.management.ratings', $teacher),
            route('admin.teachers.management.activities', $teacher),
            route('admin.teachers.management.online_logs', $teacher),
            route('admin.teachers.management.students', $teacher),
            route('admin.teachers.management.financials', $teacher),
        ];

        // 1. Guests redirected to admin.login
        foreach ($endpoints as $url) {
            $this->get($url)->assertRedirect(route('admin.login'));
        }

        // 2. Student & Teacher roles receive 403
        foreach ([$student, $teacher->user] as $nonAdmin) {
            foreach ($endpoints as $url) {
                $this->actingAs($nonAdmin)->get($url)->assertForbidden();
            }
        }

        // 3. Supervisor WITHOUT teachers.view receives 403
        $suffix = Str::random(5);
        $dept = Department::create(['name' => 'قسم '.$suffix, 'slug' => 'd-'.$suffix, 'is_active' => true]);
        $role = Role::create(['name' => 'دور '.$suffix, 'slug' => 'r-'.$suffix, 'department_id' => $dept->id, 'is_active' => true]);
        RolePermission::create(['role_id' => $role->id, 'module' => 'dashboard', 'action' => 'view']);
        $supUser = User::create([
            'name' => 'مشرف',
            'email' => "sup.{$suffix}@wartil.test",
            'role' => 'supervisor',
            'password' => $this->passwordHash(),
        ]);
        $sup = Supervisor::create([
            'user_id' => $supUser->id,
            'department_id' => $dept->id,
            'status' => Supervisor::STATUS_ACTIVE,
            'scope_config' => ['mode' => 'all'],
        ]);
        $sup->roles()->attach($role->id);

        foreach ($endpoints as $url) {
            $this->actingAs($supUser)->get($url)->assertForbidden();
        }

        // 4. Platform Admin gets 200 across main page + all 5 JSON endpoints & sees collapsible Teachers sidebar dropdown
        $mainPage = $this->actingAs($this->admin)->get(route('admin.teachers.management'));
        $mainPage->assertOk();
        $mainPage->assertSee('id="sidebarTeachersDropdownBtn"', false);
        $mainPage->assertSee('id="sidebarTeachersManagementLink"', false);
        $mainPage->assertSee('أداء المعلمين');

        foreach (array_slice($endpoints, 1) as $jsonUrl) {
            $this->actingAs($this->admin)->getJson($jsonUrl)->assertOk()->assertJsonPath('status', true);
        }
    }

    public function test_teacher_observer_tracks_online_toggles_and_date_periods_calculate_exact_online_hours(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-30 14:00:00'));

        // 1. Verify TeacherObserver opens and closes TeacherOnlineLog automatically
        $toggleTeacher = $this->createTeacher('الشيخ مراقب', ['is_online' => false]);
        $this->assertDatabaseCount('teacher_online_logs', 0);

        $toggleTeacher->update(['is_online' => true]);
        $this->assertDatabaseCount('teacher_online_logs', 1);
        $openLog = TeacherOnlineLog::where('teacher_id', $toggleTeacher->id)->first();
        $this->assertNull($openLog->ended_at);

        Carbon::setTestNow(Carbon::parse('2026-12-30 14:45:00'));
        $toggleTeacher->update(['is_online' => false]);
        $openLog->refresh();
        $this->assertNotNull($openLog->ended_at);
        $this->assertSame(2700, $openLog->duration_seconds); // exact 45 min

        // 2. Seed TeacherOnlineLog rows across today (open 2h), 5d ago (3h), 20d ago (4h), 60d ago (5h)
        Carbon::setTestNow(Carbon::parse('2026-12-30 16:00:00'));
        $teacher = $this->createTeacher('الشيخ أحمد أونلاين', ['is_online' => false]);

        // Today: open session started 2 hours ago (14:00 -> now 16:00 = 2.0h)
        TeacherOnlineLog::create([
            'teacher_id' => $teacher->id,
            'started_at' => '2026-12-30 14:00:00',
            'ended_at' => null,
            'duration_seconds' => 0,
        ]);
        // 5 days ago: 3.0h
        TeacherOnlineLog::create([
            'teacher_id' => $teacher->id,
            'started_at' => '2026-12-25 10:00:00',
            'ended_at' => '2026-12-25 13:00:00',
            'duration_seconds' => 10800,
        ]);
        // 20 days ago: 4.0h
        TeacherOnlineLog::create([
            'teacher_id' => $teacher->id,
            'started_at' => '2026-12-10 08:00:00',
            'ended_at' => '2026-12-10 12:00:00',
            'duration_seconds' => 14400,
        ]);
        // 60 days ago: 5.0h
        TeacherOnlineLog::create([
            'teacher_id' => $teacher->id,
            'started_at' => '2026-10-31 09:00:00',
            'ended_at' => '2026-10-31 14:00:00',
            'duration_seconds' => 18000,
        ]);

        // Check online-logs endpoint & main page across all 5 period modes!
        $cases = [
            ['period=today', 2.0, 7200],
            ['period=week', 5.0, 18000],
            ['period=month', 9.0, 32400],
            ['period=all', 14.0, 50400],
            ['period=custom&date_from=2026-12-01&date_to=2026-12-26', 7.0, 25200], // 3h + 4h
        ];

        foreach ($cases as [$queryString, $expectedHours, $expectedSeconds]) {
            $logsRes = $this->actingAs($this->admin)
                ->getJson(route('admin.teachers.management.online_logs', $teacher).'?'.$queryString)
                ->assertOk();

            $this->assertSame($expectedSeconds, $logsRes->json('data.total_seconds'), "Failed seconds on {$queryString}");
            $this->assertEquals($expectedHours, $logsRes->json('data.total_hours'), "Failed hours on {$queryString}");

            $pageRes = $this->actingAs($this->admin)
                ->get(route('admin.teachers.management').'?'.$queryString)
                ->assertOk();

            $row = $pageRes->viewData('teachers')->getCollection()->firstWhere('id', $teacher->id);
            $this->assertSame($expectedSeconds, $row->online_seconds, "Row seconds mismatch on {$queryString}");
        }

        Carbon::setTestNow();
    }

    public function test_full_activity_breakdown_calls_bookings_maqra_and_recordings_endpoint(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-30 16:00:00'));

        $teacher = $this->createTeacher('الشيخ طارق');
        $student = $this->createStudent('طالب التلاوة', $this->countryEg);

        // 2 Private calls (45 min total)
        CallSession::create([
            'student_id' => $student->id,
            'teacher_id' => $teacher->id,
            'channel_name' => 'tm_c1',
            'status' => 'ended',
            'started_at' => '2026-12-29 10:00:00',
            'ended_at' => '2026-12-29 10:30:00',
            'duration_minutes' => 30,
            'teacher_earnings' => 50,
            'recording_url' => 'https://media.wartil.com/call_1.mp3',
        ]);
        CallSession::create([
            'student_id' => $student->id,
            'teacher_id' => $teacher->id,
            'channel_name' => 'tm_c2',
            'status' => 'ended',
            'started_at' => '2026-12-28 11:00:00',
            'ended_at' => '2026-12-28 11:15:00',
            'duration_minutes' => 15,
            'teacher_earnings' => 25,
            'recording_url' => null,
        ]);

        // 1 Booked slot (30 min)
        $slot = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => '2026-12-27',
            'start_time' => '15:00:00',
            'end_time' => '15:30:00',
            'is_booked' => true,
        ]);
        SlotBooking::create([
            'user_id' => $student->id,
            'teacher_slot_id' => $slot->id,
            'actual_duration' => 30,
            'status' => 'completed',
            'teacher_earnings' => 50,
            'started_at' => '2026-12-27 15:00:00',
            'recording_url' => 'https://media.wartil.com/booking_1.m3u8',
        ]);

        // 1 Maqra session (45 min)
        $maqra = RecitationSession::create([
            'title' => 'مقرأة سورة آل عمران',
            'teacher_id' => $teacher->id,
            'start_at' => '2026-12-26 18:00:00',
            'end_at' => '2026-12-26 18:45:00',
            'duration_minutes' => 45,
            'status' => 'ended',
            'recording_url' => 'https://media.wartil.com/maqra_1.m3u8',
        ]);
        Session_student::create([
            'recitation_session_id' => $maqra->id,
            'user_id' => $student->id,
            'joined_at' => '2026-12-26 18:00:00',
            'left_at' => '2026-12-26 18:45:00',
        ]);

        // Main page counts & teaching hours (30 + 15 + 30 + 45 = 120 min = 2.0h)
        $page = $this->actingAs($this->admin)->get(route('admin.teachers.management', ['period' => 'month']))->assertOk();
        $row = $page->viewData('teachers')->getCollection()->firstWhere('id', $teacher->id);
        $this->assertSame(2, $row->calls_count);
        $this->assertSame(1, $row->bookings_count);
        $this->assertSame(1, $row->maqra_count);
        $this->assertSame(4, $row->total_sessions);
        $this->assertSame(120, $row->teaching_minutes);
        $this->assertSame(2.0, $row->teaching_hours);

        // Activities drill-down JSON
        $act = $this->actingAs($this->admin)
            ->getJson(route('admin.teachers.management.activities', $teacher).'?period=month')
            ->assertOk()
            ->assertJsonPath('data.counts.calls', 2)
            ->assertJsonPath('data.counts.bookings', 1)
            ->assertJsonPath('data.counts.maqra', 1)
            ->assertJsonPath('data.counts.total', 4);

        $this->assertSame('https://media.wartil.com/call_1.mp3', $act->json('data.calls.0.recording_url'));
        $this->assertSame('https://media.wartil.com/booking_1.m3u8', $act->json('data.bookings.0.recording_url'));
        $this->assertSame('https://media.wartil.com/maqra_1.m3u8', $act->json('data.maqra.0.recording_url'));
        $this->assertSame(1, $act->json('data.maqra.0.attendees_count'));

        Carbon::setTestNow();
    }

    public function test_default_and_flexible_sorting_across_all_supported_metrics(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-30 16:00:00'));
        $student = $this->createStudent('طالب', $this->countryEg);

        // Teacher A: highest online hours (10h), lowest rating (3.0), balance 100
        $tA = $this->createTeacher('المعلم أ', ['balance' => 100]);
        TeacherOnlineLog::create([
            'teacher_id' => $tA->id,
            'started_at' => '2026-12-28 08:00:00',
            'ended_at' => '2026-12-28 18:00:00',
            'duration_seconds' => 36000,
        ]);
        Rating::create([
            'user_id' => $student->id,
            'teacher_id' => $tA->id,
            'rating' => 3,
            'rateable_type' => Teacher::class,
            'rateable_id' => $tA->id,
        ]);

        // Teacher B: medium online hours (5h), highest rating (5.0), balance 500, most calls (2) & teaching (90m)
        $tB = $this->createTeacher('المعلم ب', ['balance' => 500]);
        TeacherOnlineLog::create([
            'teacher_id' => $tB->id,
            'started_at' => '2026-12-28 08:00:00',
            'ended_at' => '2026-12-28 13:00:00',
            'duration_seconds' => 18000,
        ]);
        Rating::create([
            'user_id' => $student->id,
            'teacher_id' => $tB->id,
            'rating' => 5,
            'rateable_type' => Teacher::class,
            'rateable_id' => $tB->id,
        ]);
        for ($i = 1; $i <= 2; $i++) {
            CallSession::create([
                'student_id' => $student->id,
                'teacher_id' => $tB->id,
                'channel_name' => "sort_b_{$i}",
                'status' => 'ended',
                'started_at' => '2026-12-29 10:00:00',
                'duration_minutes' => 45,
            ]);
        }

        // Teacher C: lowest online hours (1h), rating 4.0, balance 900, most bookings (2) & maqra (2)
        $tC = $this->createTeacher('المعلم ج', ['balance' => 900]);
        TeacherOnlineLog::create([
            'teacher_id' => $tC->id,
            'started_at' => '2026-12-28 08:00:00',
            'ended_at' => '2026-12-28 09:00:00',
            'duration_seconds' => 3600,
        ]);
        Rating::create([
            'user_id' => $student->id,
            'teacher_id' => $tC->id,
            'rating' => 4,
            'rateable_type' => Teacher::class,
            'rateable_id' => $tC->id,
        ]);
        for ($i = 1; $i <= 2; $i++) {
            $slot = TeacherSlot::create([
                'teacher_id' => $tC->id,
                'date' => '2026-12-29',
                'start_time' => "1{$i}:00:00",
                'end_time' => "1{$i}:30:00",
                'is_booked' => true,
            ]);
            SlotBooking::create([
                'user_id' => $student->id,
                'teacher_slot_id' => $slot->id,
                'actual_duration' => 15,
                'status' => 'completed',
                'started_at' => "2026-12-29 1{$i}:00:00",
            ]);
            RecitationSession::create([
                'title' => "مقرأة ج {$i}",
                'teacher_id' => $tC->id,
                'start_at' => '2026-12-29 16:00:00',
                'duration_minutes' => 15,
                'status' => 'ended',
            ]);
        }

        // Teacher D: TIED with Teacher C on teaching_hours (60m), HIGHER avg_rating (5.0 vs 4.0) -> must rank ABOVE C!
        $tD = $this->createTeacher('المعلم د', ['balance' => 300]);
        TeacherOnlineLog::create([
            'teacher_id' => $tD->id,
            'started_at' => '2026-12-28 08:00:00',
            'ended_at' => '2026-12-28 10:00:00',
            'duration_seconds' => 7200,
        ]);
        Rating::create([
            'user_id' => $student->id,
            'teacher_id' => $tD->id,
            'rating' => 5,
            'rateable_type' => Teacher::class,
            'rateable_id' => $tD->id,
        ]);
        CallSession::create([
            'student_id' => $student->id,
            'teacher_id' => $tD->id,
            'channel_name' => 'sort_d_1',
            'status' => 'ended',
            'started_at' => '2026-12-29 14:00:00',
            'duration_minutes' => 60,
        ]);

        $getIds = function (array $params = []): array {
            $res = $this->actingAs($this->admin)->get(route('admin.teachers.management', $params))->assertOk();

            return $res->viewData('teachers')->getCollection()->pluck('id')->all();
        };

        // 1. Default sort (NO sort_by): teaching_hours DESC -> avg_rating DESC -> total_sessions DESC -> online_hours DESC -> id ASC
        // Expected: B (90m, 5.0★) -> D (60m, 5.0★) -> C (60m, 4.0★) -> A (0m, 3.0★)
        $this->assertSame([$tB->id, $tD->id, $tC->id, $tA->id], $getIds(['period' => 'month']));

        // 2. Default Excel & PDF exports (NO sort_by) follow the exact same teaching_hours DESC -> avg_rating DESC order
        $defaultExcelXml = $this->actingAs($this->admin)
            ->get(route('admin.teachers.management.export.excel', ['period' => 'month']))
            ->assertOk()
            ->getContent();
        $posB = strpos($defaultExcelXml, 'المعلم ب');
        $posD = strpos($defaultExcelXml, 'المعلم د');
        $posC = strpos($defaultExcelXml, 'المعلم ج');
        $posA = strpos($defaultExcelXml, 'المعلم أ');
        $this->assertTrue($posB !== false && $posD !== false && $posC !== false && $posA !== false);
        $this->assertLessThan($posD, $posB);
        $this->assertLessThan($posC, $posD);
        $this->assertLessThan($posA, $posC);

        $capturedDefaultPdf = null;
        View::composer('dashboard.exports.teachers_performance_pdf', function ($view) use (&$capturedDefaultPdf) {
            $capturedDefaultPdf = $view->getData()['teachers'];
        });
        $this->actingAs($this->admin)
            ->get(route('admin.teachers.management.export.pdf', ['period' => 'month']))
            ->assertOk();
        $this->assertSame([$tB->id, $tD->id, $tC->id, $tA->id], $capturedDefaultPdf->pluck('id')->all());

        // 3. Explicit sort_by=online_hours still sorts by online_hours DESC -> A (10h), B (5h), D (2h), C (1h)
        $this->assertSame([$tA->id, $tB->id, $tD->id, $tC->id], $getIds(['period' => 'month', 'sort_by' => 'online_hours']));

        // 4. Other flexible sort options remain 100% accurate
        // sort_by=rating -> B (5.0, 90m) > D (5.0, 60m) > C (4.0) > A (3.0)
        $this->assertSame([$tB->id, $tD->id, $tC->id, $tA->id], $getIds(['period' => 'month', 'sort_by' => 'rating']));

        // sort_by=balance -> C (900), B (500), D (300), A (100)
        $this->assertSame([$tC->id, $tB->id, $tD->id, $tA->id], $getIds(['period' => 'month', 'sort_by' => 'balance']));

        // sort_by=calls_count -> B (2) first
        $this->assertSame($tB->id, $getIds(['period' => 'month', 'sort_by' => 'calls_count'])[0]);

        // sort_by=bookings_count -> C (2) first
        $this->assertSame($tC->id, $getIds(['period' => 'month', 'sort_by' => 'bookings_count'])[0]);

        // sort_by=maqra_count -> C (2) first
        $this->assertSame($tC->id, $getIds(['period' => 'month', 'sort_by' => 'maqra_count'])[0]);

        // sort_by=teaching_hours -> B (90m) > D (60m, 5★) > C (60m, 4★) > A (0m)
        $this->assertSame([$tB->id, $tD->id, $tC->id, $tA->id], $getIds(['period' => 'month', 'sort_by' => 'teaching_hours']));

        // sort_by=total_sessions -> C (4) > B (2) > D (1) > A (0)
        $this->assertSame([$tC->id, $tB->id, $tD->id, $tA->id], $getIds(['period' => 'month', 'sort_by' => 'total_sessions']));

        Carbon::setTestNow();
    }

    public function test_gender_filter_and_student_demographics_egyptian_arab_other_classification(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-30 16:00:00'));

        $maleTeacher = $this->createTeacher('الشيخ علي', ['gender' => 'male']);
        $femaleTeacher = $this->createTeacher('الأستاذة هدى', ['gender' => 'female']);

        $egStudent = $this->createStudent('أحمد المصري', $this->countryEg);
        $saStudent = $this->createStudent('خالد السعودي', $this->countrySa);
        $usStudent = $this->createStudent('يوسف الأمريكي', $this->countryUs);

        // Eg student has 2 sessions (call + booking -> MUST count as 1 distinct Egyptian student with 2 total sessions!)
        CallSession::create([
            'student_id' => $egStudent->id,
            'teacher_id' => $maleTeacher->id,
            'channel_name' => 'demo_eg_1',
            'status' => 'ended',
            'started_at' => '2026-12-29 10:00:00',
            'duration_minutes' => 20,
        ]);
        $slot = TeacherSlot::create([
            'teacher_id' => $maleTeacher->id,
            'date' => '2026-12-28',
            'start_time' => '14:00:00',
            'end_time' => '14:30:00',
            'is_booked' => true,
        ]);
        SlotBooking::create([
            'user_id' => $egStudent->id,
            'teacher_slot_id' => $slot->id,
            'status' => 'completed',
            'started_at' => '2026-12-28 14:00:00',
        ]);

        // Saudi student (Arab)
        CallSession::create([
            'student_id' => $saStudent->id,
            'teacher_id' => $maleTeacher->id,
            'channel_name' => 'demo_sa_1',
            'status' => 'ended',
            'started_at' => '2026-12-29 12:00:00',
            'duration_minutes' => 15,
        ]);

        // US student (Other) via Maqra
        $maqra = RecitationSession::create([
            'title' => 'مقرأة دولية',
            'teacher_id' => $maleTeacher->id,
            'start_at' => '2026-12-29 18:00:00',
            'status' => 'ended',
        ]);
        Session_student::create([
            'recitation_session_id' => $maqra->id,
            'user_id' => $usStudent->id,
        ]);

        // Gender filter & counts
        $allRes = $this->actingAs($this->admin)->get(route('admin.teachers.management', ['gender' => 'all']))->assertOk();
        $this->assertSame(['all' => 2, 'male' => 1, 'female' => 1], $allRes->viewData('genderCounts'));

        $maleRes = $this->actingAs($this->admin)->get(route('admin.teachers.management', ['gender' => 'male']))->assertOk();
        $this->assertSame([$maleTeacher->id], $maleRes->viewData('teachers')->getCollection()->pluck('id')->all());

        $femaleRes = $this->actingAs($this->admin)->get(route('admin.teachers.management', ['gender' => 'female']))->assertOk();
        $this->assertSame([$femaleTeacher->id], $femaleRes->viewData('teachers')->getCollection()->pluck('id')->all());

        // Verify row demographics & /students drill-down JSON
        $maleRow = $maleRes->viewData('teachers')->getCollection()->first();
        $this->assertSame(1, $maleRow->egyptian_students_count);
        $this->assertSame(1, $maleRow->arab_students_count);
        $this->assertSame(1, $maleRow->other_students_count);
        $this->assertSame(3, $maleRow->total_students_count);

        $studentsJson = $this->actingAs($this->admin)
            ->getJson(route('admin.teachers.management.students', $maleTeacher).'?period=month')
            ->assertOk()
            ->assertJsonPath('data.counts.total', 3)
            ->assertJsonPath('data.counts.egyptian', 1)
            ->assertJsonPath('data.counts.arab', 1)
            ->assertJsonPath('data.counts.other', 1);

        $egEntry = collect($studentsJson->json('data.students'))->firstWhere('user_id', $egStudent->id);
        $this->assertSame('egyptian', $egEntry['region']);
        $this->assertSame(2, $egEntry['total_sessions']);

        Carbon::setTestNow();
    }

    public function test_ratings_and_financials_drilldown_endpoints_respect_active_date_range(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-30 16:00:00'));

        $teacher = $this->createTeacher('الشيخ كريم', ['balance' => 350.50]);
        $student = $this->createStudent('طالب', $this->countryEg);

        // Recent rating (within today/week/month): 5 stars
        $rRecent = Rating::create([
            'user_id' => $student->id,
            'teacher_id' => $teacher->id,
            'rating' => 5,
            'comment' => 'ممتاز جداً',
            'rateable_type' => CallSession::class,
            'rateable_id' => 1,
        ]);
        DB::table('ratings')->where('id', $rRecent->id)->update(['created_at' => '2026-12-30 10:00:00']);

        // Old rating (45 days ago -> excluded from month, included in all): 3 stars
        $rOld = Rating::create([
            'user_id' => $student->id,
            'teacher_id' => $teacher->id,
            'rating' => 3,
            'comment' => 'جيد',
            'rateable_type' => CallSession::class,
            'rateable_id' => 2,
        ]);
        DB::table('ratings')->where('id', $rOld->id)->update(['created_at' => '2026-11-10 10:00:00']);

        // Recent call earning (120 EGP) + old call earning (200 EGP)
        CallSession::create([
            'student_id' => $student->id,
            'teacher_id' => $teacher->id,
            'channel_name' => 'fin_recent',
            'status' => 'ended',
            'started_at' => '2026-12-29 10:00:00',
            'ended_at' => '2026-12-29 10:30:00',
            'duration_minutes' => 30,
            'teacher_earnings' => 120,
        ]);
        CallSession::create([
            'student_id' => $student->id,
            'teacher_id' => $teacher->id,
            'channel_name' => 'fin_old',
            'status' => 'ended',
            'started_at' => '2026-11-01 10:00:00',
            'ended_at' => '2026-11-01 10:30:00',
            'duration_minutes' => 30,
            'teacher_earnings' => 200,
        ]);

        // Withdrawals in period: 1 approved (100), 1 pending (50)
        WithdrawalRequest::create([
            'teacher_id' => $teacher->id,
            'amount' => 100,
            'status' => 'approved',
            'account_number' => '01000000001',
        ]);
        WithdrawalRequest::create([
            'teacher_id' => $teacher->id,
            'amount' => 50,
            'status' => 'pending',
            'account_number' => '01000000002',
        ]);

        // Ratings in 'month' (only 5★) vs 'all' (5★ + 3★ -> avg 4.0)
        $this->actingAs($this->admin)
            ->getJson(route('admin.teachers.management.ratings', $teacher).'?period=month')
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.average', 5);

        $this->actingAs($this->admin)
            ->getJson(route('admin.teachers.management.ratings', $teacher).'?period=all')
            ->assertOk()
            ->assertJsonPath('data.total', 2)
            ->assertJsonPath('data.average', 4);

        // Financials in 'month' (period_earnings = 120) vs 'all' (period_earnings = 320)
        $this->actingAs($this->admin)
            ->getJson(route('admin.teachers.management.financials', $teacher).'?period=month')
            ->assertOk()
            ->assertJsonPath('data.summary.current_balance', 350.5)
            ->assertJsonPath('data.summary.period_earnings', 120)
            ->assertJsonPath('data.summary.approved_withdrawals', 100)
            ->assertJsonPath('data.summary.pending_withdrawals', 50);

        $this->actingAs($this->admin)
            ->getJson(route('admin.teachers.management.financials', $teacher).'?period=all')
            ->assertOk()
            ->assertJsonPath('data.summary.period_earnings', 320);

        Carbon::setTestNow();
    }

    public function test_main_page_executes_in_constant_o1_sql_queries_without_n_plus_1(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-30 16:00:00'));

        $student = $this->createStudent('طالب أداء', $this->countryEg);

        $seedFullTeacher = function (int $i) use ($student): void {
            $t = $this->createTeacher("معلم أداء {$i}", [
                'gender' => $i % 2 === 0 ? 'female' : 'male',
                'balance' => $i * 50,
                'is_online' => $i % 2 === 0,
            ]);
            TeacherOnlineLog::create([
                'teacher_id' => $t->id,
                'started_at' => '2026-12-29 10:00:00',
                'ended_at' => '2026-12-29 11:00:00',
                'duration_seconds' => 3600,
            ]);
            CallSession::create([
                'student_id' => $student->id,
                'teacher_id' => $t->id,
                'channel_name' => "perf_call_{$i}",
                'status' => 'ended',
                'started_at' => '2026-12-29 12:00:00',
                'duration_minutes' => 20,
            ]);
            Rating::create([
                'user_id' => $student->id,
                'teacher_id' => $t->id,
                'rating' => 5,
                'rateable_type' => Teacher::class,
                'rateable_id' => $t->id,
            ]);
        };

        $seedFullTeacher(1);
        $seedFullTeacher(2);

        // Warm up
        $this->actingAs($this->admin)->get(route('admin.teachers.management', ['per_page' => 30]))->assertOk();

        // Measure query count with 2 teachers
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($this->admin)->get(route('admin.teachers.management', ['per_page' => 30]))->assertOk();
        $queriesSmall = count(DB::getQueryLog());
        DB::disableQueryLog();

        // Scale up to 15 teachers
        for ($i = 3; $i <= 15; $i++) {
            $seedFullTeacher($i);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();
        $resLarge = $this->actingAs($this->admin)->get(route('admin.teachers.management', ['per_page' => 30]))->assertOk();
        $queriesLarge = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertSame(15, $resLarge->viewData('teachers')->total());
        $this->assertSame($queriesSmall, $queriesLarge, 'GET /admin/teachers-management must execute in strictly O(1) SQL queries (zero N+1)');

        Carbon::setTestNow();
    }

    public function test_column_swap_auth_rbac_and_full_unpaginated_excel_and_pdf_exports(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-30 16:00:00'));

        $student = $this->createStudent('طالب التصدير', $this->countryEg);

        // 1. Seed 18 teachers (6 female, 12 male) with distinct teaching & online durations
        $seededNames = [];
        for ($i = 1; $i <= 18; $i++) {
            $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $name = "معلم تصدير {$num}";
            $seededNames[] = $name;

            $t = $this->createTeacher($name, [
                'gender' => $i <= 6 ? 'female' : 'male',
                'phone' => '0109900'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'balance' => $i * 100,
                'is_online' => $i % 2 === 0,
            ]);

            // Give female teachers ascending teaching durations (i*15 mins) so DESC sort is strictly 06 -> 01
            if ($i <= 6) {
                CallSession::create([
                    'student_id' => $student->id,
                    'teacher_id' => $t->id,
                    'channel_name' => "exp_tch_call_{$i}",
                    'status' => 'ended',
                    'started_at' => '2026-12-29 10:00:00',
                    'duration_minutes' => $i * 15,
                ]);
            }

            TeacherOnlineLog::create([
                'teacher_id' => $t->id,
                'started_at' => '2026-12-29 08:00:00',
                'ended_at' => '2026-12-29 09:00:00',
                'duration_seconds' => 3600,
            ]);
        }

        // 2. Verify Column Swap & Export Buttons on Main Page
        $page = $this->actingAs($this->admin)
            ->get(route('admin.teachers.management', ['period' => 'month', 'gender' => 'all', 'page' => 1, 'per_page' => 15]))
            ->assertOk();

        $html = $page->getContent();
        $page->assertSee('<th>التدريس الفعلي</th>', false);
        $page->assertDontSee('<th>التواجد أونلاين</th>', false);
        $page->assertSee('data-drill="activities"', false);
        $page->assertSee('data-drill="online-logs"', false);
        $page->assertSee('id="tmExportExcelBtn"', false);
        $page->assertSee('id="tmExportPdfBtn"', false);

        $teachingThPos = strpos($html, '<th>التدريس الفعلي</th>');
        $sessionsThPos = strpos($html, '<th>الجلسات والتسجيلات</th>');
        $this->assertNotFalse($teachingThPos);
        $this->assertNotFalse($sessionsThPos);
        $this->assertLessThan($sessionsThPos, $teachingThPos);

        // 3. Auth & RBAC on both export endpoints
        $excelUrl = route('admin.teachers.management.export.excel');
        $pdfUrl = route('admin.teachers.management.export.pdf');

        auth()->logout();
        $this->get($excelUrl)->assertRedirect(route('admin.login'));
        $this->get($pdfUrl)->assertRedirect(route('admin.login'));
        $this->actingAs($student)->get($excelUrl)->assertForbidden();
        $this->actingAs($student)->get($pdfUrl)->assertForbidden();

        $suffix = Str::random(5);
        $dept = Department::create(['name' => 'قسم '.$suffix, 'slug' => 'dx-'.$suffix, 'is_active' => true]);
        $roleNoPerm = Role::create(['name' => 'بلا معلمين '.$suffix, 'slug' => 'rx-'.$suffix, 'department_id' => $dept->id, 'is_active' => true]);
        RolePermission::create(['role_id' => $roleNoPerm->id, 'module' => 'dashboard', 'action' => 'view']);
        $supNoPermUser = User::create([
            'name' => 'مشرف محجوب',
            'email' => "sup.exp.{$suffix}@wartil.test",
            'role' => 'supervisor',
            'password' => $this->passwordHash(),
        ]);
        $supNoPerm = Supervisor::create([
            'user_id' => $supNoPermUser->id,
            'department_id' => $dept->id,
            'status' => Supervisor::STATUS_ACTIVE,
            'scope_config' => ['mode' => 'all'],
        ]);
        $supNoPerm->roles()->attach($roleNoPerm->id);

        $this->actingAs($supNoPermUser)->get($excelUrl)->assertForbidden();
        $this->actingAs($supNoPermUser)->get($pdfUrl)->assertForbidden();

        // 4. Pagination-Independent Full Export Proof: ?per_page=5&page=1 MUST export ALL 18 teachers!
        $excelAll = $this->actingAs($this->admin)
            ->get(route('admin.teachers.management.export.excel', ['period' => 'month', 'per_page' => 5, 'page' => 1]))
            ->assertOk()
            ->assertHeader('X-Export-Total-Records', '18');

        $this->assertStringContainsString('attachment;', (string) $excelAll->headers->get('Content-Disposition'));
        $excelBody = $excelAll->getContent();
        $this->assertStringContainsString('<DisplayRightToLeft/>', $excelBody);
        $this->assertStringContainsString('ساعات التدريس الفعلي', $excelBody);
        $this->assertStringContainsString('ساعات التواجد أونلاين', $excelBody);
        foreach ($seededNames as $expectedName) {
            $this->assertStringContainsString($expectedName, $excelBody, "Excel export missed teacher: {$expectedName}");
        }

        $capturedPdfTeachers = null;
        View::composer('dashboard.exports.teachers_performance_pdf', function ($view) use (&$capturedPdfTeachers) {
            $capturedPdfTeachers = $view->getData()['teachers'];
        });

        $pdfAll = $this->actingAs($this->admin)
            ->get(route('admin.teachers.management.export.pdf', ['period' => 'month', 'per_page' => 5, 'page' => 1]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Export-Total-Records', '18');

        $this->assertStringContainsString('attachment;', (string) $pdfAll->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', $pdfAll->getContent());
        $this->assertNotNull($capturedPdfTeachers);
        $this->assertCount(18, $capturedPdfTeachers);

        // 5. Filter & Sort Parity (female + teaching_hours DESC -> exact 06, 05, 04, 03, 02, 01)
        $filteredExcel = $this->actingAs($this->admin)
            ->get(route('admin.teachers.management.export.excel', [
                'period' => 'month',
                'gender' => 'female',
                'sort_by' => 'teaching_hours',
                'sort_dir' => 'desc',
                'per_page' => 2,
                'page' => 1,
            ]))
            ->assertOk()
            ->assertHeader('X-Export-Total-Records', '6');

        $filteredXml = $filteredExcel->getContent();
        $this->assertStringNotContainsString('معلم تصدير 07', $filteredXml);
        $pos06 = strpos($filteredXml, 'معلم تصدير 06');
        $pos01 = strpos($filteredXml, 'معلم تصدير 01');
        $this->assertNotFalse($pos06);
        $this->assertNotFalse($pos01);
        $this->assertLessThan($pos01, $pos06);

        $capturedFilteredPdf = null;
        View::composer('dashboard.exports.teachers_performance_pdf', function ($view) use (&$capturedFilteredPdf) {
            $capturedFilteredPdf = $view->getData()['teachers'];
        });

        $this->actingAs($this->admin)
            ->get(route('admin.teachers.management.export.pdf', [
                'period' => 'month',
                'gender' => 'female',
                'sort_by' => 'teaching_hours',
                'sort_dir' => 'desc',
                'per_page' => 2,
                'page' => 1,
            ]))
            ->assertOk()
            ->assertHeader('X-Export-Total-Records', '6');

        $this->assertSame(
            ['معلم تصدير 06', 'معلم تصدير 05', 'معلم تصدير 04', 'معلم تصدير 03', 'معلم تصدير 02', 'معلم تصدير 01'],
            $capturedFilteredPdf->pluck('name')->all()
        );

        // 6. SensitiveDataService masking: supervisor with hidden contact_info & balances never sees phones
        $roleMasked = Role::create([
            'name' => 'مشرف محدود '.$suffix,
            'slug' => 'rm-'.$suffix,
            'department_id' => $dept->id,
            'is_active' => true,
            'hidden_fields' => ['contact_info', 'balances'],
        ]);
        RolePermission::create(['role_id' => $roleMasked->id, 'module' => 'teachers', 'action' => 'view']);
        $supMaskedUser = User::create([
            'name' => 'مشرف معلمين مقيد',
            'email' => "sup.mask.{$suffix}@wartil.test",
            'role' => 'supervisor',
            'password' => $this->passwordHash(),
        ]);
        $supMasked = Supervisor::create([
            'user_id' => $supMaskedUser->id,
            'department_id' => $dept->id,
            'status' => Supervisor::STATUS_ACTIVE,
            'scope_config' => ['mode' => 'all'],
        ]);
        $supMasked->roles()->attach($roleMasked->id);

        $maskedExcel = $this->actingAs($supMaskedUser)
            ->get(route('admin.teachers.management.export.excel', ['period' => 'month']))
            ->assertOk();
        $this->assertStringNotContainsString('01099000001', $maskedExcel->getContent());
        $this->assertStringNotContainsString('رقم التواصل', $maskedExcel->getContent());

        Carbon::setTestNow();
    }
}
