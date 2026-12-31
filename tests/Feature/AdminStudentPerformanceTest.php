<?php

namespace Tests\Feature;

use App\Models\CallSession;
use App\Models\Country;
use App\Models\Department;
use App\Models\Order;
use App\Models\Package;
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
use App\Models\TeacherSlot;
use App\Models\Track;
use App\Models\User;
use App\Models\UserPackage;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminStudentPerformanceTest extends TestCase
{
    private static ?string $cachedPasswordHash = null;

    private User $admin;

    private Country $countryEg;

    private Country $countrySa;

    private Country $countryUs;

    private Track $trackHifz;

    private TeacherCategory $categoryOne;

    private Package $pkgGold;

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
            $table->string('phone')->nullable();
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

        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->integer('base_minutes')->default(60);
            $table->integer('bonus_minutes')->default(10);
            $table->decimal('price', 10, 2)->default(200);
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('user_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('package_id')->nullable();
            $table->integer('remaining_minutes')->default(0);
            $table->timestamp('expires_at')->nullable();
            $table->string('status')->default('active');
            $table->boolean('is_gift')->default(false);
            $table->boolean('is_daily_gift')->default(false);
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('package_id')->nullable();
            $table->foreignId('country_id')->nullable();
            $table->decimal('amount', 10, 2)->default(0);
            $table->string('currency')->default('EGP');
            $table->string('status')->default('paid');
            $table->boolean('is_gift')->default(false);
            $table->timestamps();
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
        $this->pkgGold = Package::create([
            'name' => 'الباقة الذهبية',
            'base_minutes' => 120,
            'bonus_minutes' => 30,
            'price' => 350,
            'status' => 'active',
        ]);
    }

    private function passwordHash(): string
    {
        return self::$cachedPasswordHash ??= bcrypt('password');
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createStudent(string $name, Country $country, array $overrides = []): User
    {
        $user = User::create([
            'name' => $name,
            'email' => $overrides['email'] ?? uniqid('stu_', true).'@wartil.test',
            'role' => 'student',
            'password' => $this->passwordHash(),
        ]);

        Student::create([
            'user_id' => $user->id,
            'country_id' => $country->id,
            'gender' => $overrides['gender'] ?? 'male',
            'phone' => $overrides['phone'] ?? '01012345678',
            'profile_photo_path' => $overrides['photo'] ?? null,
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
            'phone' => $overrides['phone'] ?? '01099887766',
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
            'profile_photo_path' => $overrides['teacher_photo'] ?? 'teachers/photos/fresh.jpg',
            'is_online' => (bool) ($overrides['is_online'] ?? false),
        ]);
    }

    public function test_auth_rbac_and_data_scope_protection_on_page_and_all_four_drilldown_endpoints(): void
    {
        $egStudent = $this->createStudent('أحمد المصري', $this->countryEg);
        $saStudent = $this->createStudent('خالد السعودي', $this->countrySa);
        $teacher = $this->createTeacher('الشيخ علي');

        $endpoints = [
            route('admin.students.performance'),
            route('admin.students.performance.activities', $egStudent->id),
            route('admin.students.performance.ratings', $egStudent->id),
            route('admin.students.performance.teachers', $egStudent->id),
            route('admin.students.performance.subscriptions', $egStudent->id),
        ];

        // 1. Guests redirected to admin.login
        foreach ($endpoints as $url) {
            $this->get($url)->assertRedirect(route('admin.login'));
        }

        // 2. Student & Teacher roles receive 403
        foreach ([$egStudent, $teacher->user] as $nonAdmin) {
            foreach ($endpoints as $url) {
                $this->actingAs($nonAdmin)->get($url)->assertForbidden();
            }
        }

        // 3. Supervisor WITHOUT students.view receives 403
        $suffix = Str::random(5);
        $dept = Department::create(['name' => 'قسم '.$suffix, 'slug' => 'd-'.$suffix, 'is_active' => true]);
        $roleNoPerm = Role::create(['name' => 'بدون طلاب '.$suffix, 'slug' => 'rnp-'.$suffix, 'department_id' => $dept->id, 'is_active' => true]);
        RolePermission::create(['role_id' => $roleNoPerm->id, 'module' => 'dashboard', 'action' => 'view']);

        $supNoPermUser = User::create([
            'name' => 'مشرف غير مصرح',
            'email' => "sup.np.{$suffix}@wartil.test",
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

        foreach ($endpoints as $url) {
            $this->actingAs($supNoPermUser)->get($url)->assertForbidden();
        }

        // 4. Supervisor WITH students.view scoped ONLY to Egypt sees EG student and gets 403 on SA student drill-downs
        $roleWithPerm = Role::create(['name' => 'مشرف طلاب '.$suffix, 'slug' => 'rwp-'.$suffix, 'department_id' => $dept->id, 'is_active' => true]);
        RolePermission::create(['role_id' => $roleWithPerm->id, 'module' => 'students', 'action' => 'view', 'scope' => 'custom']);

        $supScopedUser = User::create([
            'name' => 'مشرف مصر',
            'email' => "sup.eg.{$suffix}@wartil.test",
            'role' => 'supervisor',
            'password' => $this->passwordHash(),
        ]);
        $supScoped = Supervisor::create([
            'user_id' => $supScopedUser->id,
            'department_id' => $dept->id,
            'status' => Supervisor::STATUS_ACTIVE,
            'scope_config' => [
                'mode' => 'custom',
                'country_ids' => [$this->countryEg->id],
            ],
        ]);
        $supScoped->roles()->attach($roleWithPerm->id);

        $scopedPage = $this->actingAs($supScopedUser)->get(route('admin.students.performance'))->assertOk();
        $this->assertSame([$egStudent->id], $scopedPage->viewData('students')->getCollection()->pluck('id')->all());

        // Allowed for in-scope EG student
        $this->actingAs($supScopedUser)
            ->getJson(route('admin.students.performance.activities', $egStudent->id))
            ->assertOk()
            ->assertJsonPath('status', true);

        // Forbidden for out-of-scope SA student
        $this->actingAs($supScopedUser)
            ->getJson(route('admin.students.performance.activities', $saStudent->id))
            ->assertForbidden();
        $this->actingAs($supScopedUser)
            ->getJson(route('admin.students.performance.subscriptions', $saStudent->id))
            ->assertForbidden();

        // 5. Platform Admin gets 200 across main page + all 4 JSON drill-down endpoints
        $this->actingAs($this->admin)->get(route('admin.students.performance'))->assertOk();
        foreach (array_slice($endpoints, 1) as $jsonUrl) {
            $this->actingAs($this->admin)->getJson($jsonUrl)->assertOk()->assertJsonPath('status', true);
        }
    }

    public function test_dynamic_date_filtering_and_exact_learning_hours_across_all_five_periods(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-30 16:00:00'));

        $student = $this->createStudent('طالب التلاوة', $this->countryEg);
        $teacher = $this->createTeacher('الشيخ محمود');

        // 1. TODAY (2026-12-30): 30m call + 30m booking = 60m
        CallSession::create([
            'student_id' => $student->id,
            'teacher_id' => $teacher->id,
            'channel_name' => 'sp_today_call',
            'status' => 'ended',
            'started_at' => '2026-12-30 10:00:00',
            'ended_at' => '2026-12-30 10:30:00',
            'duration_minutes' => 30,
        ]);
        $slotToday = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => '2026-12-30',
            'start_time' => '12:00:00',
            'end_time' => '12:30:00',
            'is_booked' => true,
        ]);
        SlotBooking::create([
            'user_id' => $student->id,
            'teacher_slot_id' => $slotToday->id,
            'actual_duration' => 30,
            'status' => 'completed',
            'started_at' => '2026-12-30 12:00:00',
        ]);

        // 2. 5 DAYS AGO (2026-12-25): 45m Maqra attendance (within week & month)
        $maqra5d = RecitationSession::create([
            'title' => 'مقرأة سورة البقرة',
            'teacher_id' => $teacher->id,
            'start_at' => '2026-12-25 18:00:00',
            'end_at' => '2026-12-25 18:45:00',
            'duration_minutes' => 45,
            'status' => 'ended',
        ]);
        Session_student::create([
            'recitation_session_id' => $maqra5d->id,
            'user_id' => $student->id,
            'joined_at' => '2026-12-25 18:00:00',
            'left_at' => '2026-12-25 18:45:00',
        ]);

        // 3. 20 DAYS AGO (2026-12-10): 15m call (within month, outside week)
        CallSession::create([
            'student_id' => $student->id,
            'teacher_id' => $teacher->id,
            'channel_name' => 'sp_20d_call',
            'status' => 'ended',
            'started_at' => '2026-12-10 09:00:00',
            'ended_at' => '2026-12-10 09:15:00',
            'duration_minutes' => 15,
        ]);

        // 4. 60 DAYS AGO (2026-10-31): 60m call (only in 'all')
        CallSession::create([
            'student_id' => $student->id,
            'teacher_id' => $teacher->id,
            'channel_name' => 'sp_60d_call',
            'status' => 'ended',
            'started_at' => '2026-10-31 09:00:00',
            'ended_at' => '2026-10-31 10:00:00',
            'duration_minutes' => 60,
        ]);

        // [query, expectedMinutes, expectedCalls, expectedBookings, expectedMaqra]
        $cases = [
            ['period=today', 60, 1, 1, 0],
            ['period=week', 105, 1, 1, 1],
            ['period=month', 120, 2, 1, 1],
            ['period=all', 180, 3, 1, 1],
            ['period=custom&date_from=2026-12-01&date_to=2026-12-26', 60, 1, 0, 1], // 15m call + 45m maqra
        ];

        foreach ($cases as [$qs, $expectedMins, $expCalls, $expBookings, $expMaqra]) {
            $res = $this->actingAs($this->admin)
                ->get(route('admin.students.performance').'?'.$qs)
                ->assertOk();

            $row = $res->viewData('students')->getCollection()->firstWhere('id', $student->id);
            $this->assertNotNull($row, "Student row missing for {$qs}");
            $this->assertSame($expectedMins, $row->learning_minutes, "Learning minutes mismatch for {$qs}");
            $this->assertSame($expCalls, $row->calls_count, "Calls count mismatch for {$qs}");
            $this->assertSame($expBookings, $row->bookings_count, "Bookings count mismatch for {$qs}");
            $this->assertSame($expMaqra, $row->maqra_count, "Maqra count mismatch for {$qs}");
            $this->assertSame($expCalls + $expBookings + $expMaqra, $row->total_sessions, "Total sessions mismatch for {$qs}");

            $kpis = $res->viewData('kpis');
            $this->assertSame($expectedMins, $kpis['total_learning_minutes'], "KPI total learning minutes mismatch for {$qs}");
        }

        Carbon::setTestNow();
    }

    public function test_all_four_drilldown_json_endpoints_return_accurate_data_and_fresh_teacher_photos(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-30 16:00:00'));

        $student = $this->createStudent('يوسف المجتهد', $this->countryEg, ['phone' => '01055556666']);

        // Teacher 1 has an updated teacher_photo (MUST win over stale app_photo!)
        $teacher1 = $this->createTeacher('الشيخ طارق', [
            'app_photo' => 'teachers/photos/stale_old.jpg',
            'teacher_photo' => 'teachers/photos/fresh_updated.jpg',
            'is_online' => true,
        ]);
        $teacher2 = $this->createTeacher('الشيخ إبراهيم', [
            'teacher_photo' => 'teachers/photos/ibrahim.jpg',
            'is_online' => false,
        ]);

        // Activities: 1 call (teacher1) + 1 booking (teacher1) + 1 maqra (teacher2)
        CallSession::create([
            'student_id' => $student->id,
            'teacher_id' => $teacher1->id,
            'channel_name' => 'dd_c1',
            'status' => 'ended',
            'started_at' => '2026-12-29 10:00:00',
            'ended_at' => '2026-12-29 10:25:00',
            'duration_minutes' => 25,
            'recording_url' => 'https://media.wartil.com/sp_call_1.mp3',
        ]);
        $slot = TeacherSlot::create([
            'teacher_id' => $teacher1->id,
            'date' => '2026-12-28',
            'start_time' => '14:00:00',
            'end_time' => '14:30:00',
            'is_booked' => true,
        ]);
        SlotBooking::create([
            'user_id' => $student->id,
            'teacher_slot_id' => $slot->id,
            'actual_duration' => 30,
            'status' => 'completed',
            'started_at' => '2026-12-28 14:00:00',
            'recording_url' => 'https://media.wartil.com/sp_booking_1.m3u8',
        ]);
        $maqra = RecitationSession::create([
            'title' => 'مقرأة جزء عم',
            'teacher_id' => $teacher2->id,
            'start_at' => '2026-12-27 19:00:00',
            'end_at' => '2026-12-27 19:40:00',
            'duration_minutes' => 40,
            'status' => 'ended',
            'recording_url' => 'https://media.wartil.com/sp_maqra_1.m3u8',
        ]);
        Session_student::create([
            'recitation_session_id' => $maqra->id,
            'user_id' => $student->id,
            'joined_at' => '2026-12-27 19:00:00',
            'left_at' => '2026-12-27 19:40:00',
        ]);

        // Ratings given by this student: 5★ recent + 3★ old (45d ago)
        $rRecent = Rating::create([
            'user_id' => $student->id,
            'teacher_id' => $teacher1->id,
            'rating' => 5,
            'comment' => 'شرح واضح وممتاز',
            'rateable_type' => CallSession::class,
            'rateable_id' => 1,
        ]);
        DB::table('ratings')->where('id', $rRecent->id)->update(['created_at' => '2026-12-29 11:00:00']);

        $rOld = Rating::create([
            'user_id' => $student->id,
            'teacher_id' => $teacher2->id,
            'rating' => 3,
            'comment' => 'جيد',
            'rateable_type' => RecitationSession::class,
            'rateable_id' => $maqra->id,
        ]);
        DB::table('ratings')->where('id', $rOld->id)->update(['created_at' => '2026-11-10 11:00:00']);

        // Subscriptions & orders: 1 active package (90 remaining) + 1 expired package + 1 recent order (350) + 1 old order (200)
        UserPackage::create([
            'user_id' => $student->id,
            'package_id' => $this->pkgGold->id,
            'remaining_minutes' => 90,
            'expires_at' => Carbon::now()->addDays(20),
            'status' => 'active',
        ]);
        UserPackage::create([
            'user_id' => $student->id,
            'package_id' => null,
            'remaining_minutes' => 0,
            'expires_at' => Carbon::now()->subDays(5),
            'status' => 'expired',
            'is_gift' => true,
        ]);

        $ordRecent = Order::create([
            'user_id' => $student->id,
            'package_id' => $this->pkgGold->id,
            'country_id' => $this->countryEg->id,
            'amount' => 350,
            'currency' => 'EGP',
            'status' => 'paid',
        ]);
        DB::table('orders')->where('id', $ordRecent->id)->update(['created_at' => '2026-12-25 10:00:00']);

        $ordOld = Order::create([
            'user_id' => $student->id,
            'package_id' => $this->pkgGold->id,
            'country_id' => $this->countryEg->id,
            'amount' => 200,
            'currency' => 'EGP',
            'status' => 'paid',
        ]);
        DB::table('orders')->where('id', $ordOld->id)->update(['created_at' => '2026-11-01 10:00:00']);

        // 1. /activities JSON
        $act = $this->actingAs($this->admin)
            ->getJson(route('admin.students.performance.activities', $student->id).'?period=month')
            ->assertOk()
            ->assertJsonPath('data.counts.calls', 1)
            ->assertJsonPath('data.counts.bookings', 1)
            ->assertJsonPath('data.counts.maqra', 1)
            ->assertJsonPath('data.counts.total', 3);

        $this->assertSame('https://media.wartil.com/sp_call_1.mp3', $act->json('data.calls.0.recording_url'));
        $this->assertSame('https://media.wartil.com/sp_booking_1.m3u8', $act->json('data.bookings.0.recording_url'));
        $this->assertSame('https://media.wartil.com/sp_maqra_1.m3u8', $act->json('data.maqra.0.recording_url'));

        // 2. /ratings JSON (month vs all)
        $this->actingAs($this->admin)
            ->getJson(route('admin.students.performance.ratings', $student->id).'?period=month')
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.average', 5)
            ->assertJsonPath('data.reviews.0.teacher_name', 'الشيخ طارق');

        $this->actingAs($this->admin)
            ->getJson(route('admin.students.performance.ratings', $student->id).'?period=all')
            ->assertOk()
            ->assertJsonPath('data.total', 2)
            ->assertJsonPath('data.average', 4);

        // 3. /teachers JSON (fresh photo_url + exact session aggregation)
        $teachersRes = $this->actingAs($this->admin)
            ->getJson(route('admin.students.performance.teachers', $student->id).'?period=month')
            ->assertOk()
            ->assertJsonPath('data.total_teachers', 2);

        $teachersList = collect($teachersRes->json('data.teachers'));
        $t1Entry = $teachersList->firstWhere('teacher_id', $teacher1->id);
        $this->assertSame(1, $t1Entry['calls_count']);
        $this->assertSame(1, $t1Entry['bookings_count']);
        $this->assertSame(0, $t1Entry['maqra_count']);
        $this->assertSame(2, $t1Entry['total_sessions']);
        $this->assertSame(55, $t1Entry['total_minutes']);
        $this->assertStringContainsString('fresh_updated.jpg', $t1Entry['photo_url']);
        $this->assertStringNotContainsString('stale_old.jpg', $t1Entry['photo_url']);

        $t2Entry = $teachersList->firstWhere('teacher_id', $teacher2->id);
        $this->assertSame(1, $t2Entry['maqra_count']);
        $this->assertSame(40, $t2Entry['total_minutes']);

        // 4. /subscriptions JSON (month vs all)
        $this->actingAs($this->admin)
            ->getJson(route('admin.students.performance.subscriptions', $student->id).'?period=month')
            ->assertOk()
            ->assertJsonPath('data.summary.remaining_minutes', 90)
            ->assertJsonPath('data.summary.active_packages_count', 1)
            ->assertJsonPath('data.summary.primary_package_name', 'الباقة الذهبية')
            ->assertJsonPath('data.summary.period_paid_amount', 350)
            ->assertJsonPath('data.summary.total_orders_in_period', 1);

        $this->actingAs($this->admin)
            ->getJson(route('admin.students.performance.subscriptions', $student->id).'?period=all')
            ->assertOk()
            ->assertJsonPath('data.summary.period_paid_amount', 550)
            ->assertJsonPath('data.summary.total_orders_in_period', 2);

        Carbon::setTestNow();
    }

    public function test_filters_and_flexible_sorting_across_all_supported_metrics(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-30 16:00:00'));

        $teacher = $this->createTeacher('الشيخ كريم');

        // Student A (Egyptian, male, active 300m): highest learning hours (120m via 2 calls), 1 rating
        $stuA = $this->createStudent('أحمد المصري', $this->countryEg, ['gender' => 'male', 'phone' => '01011112222']);
        UserPackage::create([
            'user_id' => $stuA->id,
            'package_id' => $this->pkgGold->id,
            'remaining_minutes' => 300,
            'expires_at' => Carbon::now()->addDays(30),
            'status' => 'active',
        ]);
        for ($i = 1; $i <= 2; $i++) {
            CallSession::create([
                'student_id' => $stuA->id,
                'teacher_id' => $teacher->id,
                'channel_name' => "sp_sort_a_{$i}",
                'status' => 'ended',
                'started_at' => '2026-12-29 10:00:00',
                'duration_minutes' => 60,
            ]);
        }
        Rating::create([
            'user_id' => $stuA->id,
            'teacher_id' => $teacher->id,
            'rating' => 5,
            'rateable_type' => Teacher::class,
            'rateable_id' => $teacher->id,
        ]);

        // Student B (Saudi/Arab, female, active 600m): medium learning hours (90m via 3 bookings), 3 ratings
        $stuB = $this->createStudent('فاطمة السعودية', $this->countrySa, ['gender' => 'female', 'phone' => '0551112233']);
        UserPackage::create([
            'user_id' => $stuB->id,
            'package_id' => $this->pkgGold->id,
            'remaining_minutes' => 600,
            'expires_at' => Carbon::now()->addDays(30),
            'status' => 'active',
        ]);
        for ($i = 1; $i <= 3; $i++) {
            $slot = TeacherSlot::create([
                'teacher_id' => $teacher->id,
                'date' => '2026-12-29',
                'start_time' => "1{$i}:00:00",
                'end_time' => "1{$i}:30:00",
                'is_booked' => true,
            ]);
            SlotBooking::create([
                'user_id' => $stuB->id,
                'teacher_slot_id' => $slot->id,
                'actual_duration' => 30,
                'status' => 'completed',
                'started_at' => "2026-12-29 1{$i}:00:00",
            ]);
            Rating::create([
                'user_id' => $stuB->id,
                'teacher_id' => $teacher->id,
                'rating' => 4,
                'rateable_type' => Teacher::class,
                'rateable_id' => $teacher->id,
            ]);
        }

        // Student C (US/Other, male, inactive 0m): lowest learning hours (40m via 4 maqra sessions = most total_sessions)
        $stuC = $this->createStudent('آدم الأمريكي', $this->countryUs, ['gender' => 'male', 'phone' => '15551234567']);
        for ($i = 1; $i <= 4; $i++) {
            $m = RecitationSession::create([
                'title' => "مقرأة {$i}",
                'teacher_id' => $teacher->id,
                'start_at' => '2026-12-29 17:00:00',
                'duration_minutes' => 10,
                'status' => 'ended',
            ]);
            Session_student::create([
                'recitation_session_id' => $m->id,
                'user_id' => $stuC->id,
            ]);
        }

        $getIds = function (array $params = []): array {
            $res = $this->actingAs($this->admin)->get(route('admin.students.performance', $params))->assertOk();

            return $res->viewData('students')->getCollection()->pluck('id')->all();
        };

        // 1. Default sort: learning_hours DESC -> A (120m), B (90m), C (40m)
        $this->assertSame([$stuA->id, $stuB->id, $stuC->id], $getIds(['period' => 'month']));

        // 2. Flexible sorting
        $this->assertSame($stuA->id, $getIds(['period' => 'month', 'sort_by' => 'calls_count'])[0]);
        $this->assertSame($stuB->id, $getIds(['period' => 'month', 'sort_by' => 'bookings_count'])[0]);
        $this->assertSame($stuC->id, $getIds(['period' => 'month', 'sort_by' => 'maqra_count'])[0]);
        $this->assertSame([$stuC->id, $stuB->id, $stuA->id], $getIds(['period' => 'month', 'sort_by' => 'total_sessions'])); // 4 > 3 > 2
        $this->assertSame([$stuB->id, $stuA->id, $stuC->id], $getIds(['period' => 'month', 'sort_by' => 'ratings_given_count'])); // 3 > 1 > 0
        $this->assertSame([$stuB->id, $stuA->id, $stuC->id], $getIds(['period' => 'month', 'sort_by' => 'remaining_minutes'])); // 600 > 300 > 0

        // 3. Gender filter & genderCounts
        $allRes = $this->actingAs($this->admin)->get(route('admin.students.performance', ['gender' => 'all']))->assertOk();
        $this->assertSame(['all' => 3, 'male' => 2, 'female' => 1], $allRes->viewData('genderCounts'));
        $this->assertSame([$stuB->id], $getIds(['gender' => 'female']));
        $this->assertEqualsCanonicalizing([$stuA->id, $stuC->id], $getIds(['gender' => 'male']));

        // 4. Region filter
        $this->assertSame([$stuA->id], $getIds(['region' => 'egyptian']));
        $this->assertSame([$stuB->id], $getIds(['region' => 'arab']));
        $this->assertSame([$stuC->id], $getIds(['region' => 'other']));

        // 5. Subscription status filter
        $this->assertEqualsCanonicalizing([$stuA->id, $stuB->id], $getIds(['subscription_status' => 'active']));
        $this->assertSame([$stuC->id], $getIds(['subscription_status' => 'inactive']));

        // 6. Search filter
        $this->assertSame([$stuB->id], $getIds(['search' => 'فاطمة']));
        $this->assertSame([$stuA->id], $getIds(['search' => '01011112222']));

        Carbon::setTestNow();
    }

    public function test_main_page_executes_in_constant_o1_sql_queries_without_n_plus_1(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-30 16:00:00'));

        $teacher = $this->createTeacher('الشيخ أداء');

        $seedFullStudent = function (int $i) use ($teacher): void {
            $country = match ($i % 3) {
                0 => $this->countryEg,
                1 => $this->countrySa,
                default => $this->countryUs,
            };

            $s = $this->createStudent("طالب أداء {$i}", $country, [
                'gender' => $i % 2 === 0 ? 'female' : 'male',
                'phone' => '0100000'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
            ]);

            UserPackage::create([
                'user_id' => $s->id,
                'package_id' => $this->pkgGold->id,
                'remaining_minutes' => $i * 15,
                'expires_at' => Carbon::now()->addDays(20),
                'status' => 'active',
            ]);

            CallSession::create([
                'student_id' => $s->id,
                'teacher_id' => $teacher->id,
                'channel_name' => "sp_o1_call_{$i}",
                'status' => 'ended',
                'started_at' => '2026-12-29 12:00:00',
                'duration_minutes' => 20,
            ]);

            Rating::create([
                'user_id' => $s->id,
                'teacher_id' => $teacher->id,
                'rating' => 5,
                'rateable_type' => Teacher::class,
                'rateable_id' => $teacher->id,
            ]);
        };

        $seedFullStudent(1);
        $seedFullStudent(2);

        // Warm up
        $this->actingAs($this->admin)->get(route('admin.students.performance', ['per_page' => 30]))->assertOk();

        // Measure query count with 2 students
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($this->admin)->get(route('admin.students.performance', ['per_page' => 30]))->assertOk();
        $queriesSmall = count(DB::getQueryLog());
        DB::disableQueryLog();

        // Scale up to 15 students
        for ($i = 3; $i <= 15; $i++) {
            $seedFullStudent($i);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();
        $resLarge = $this->actingAs($this->admin)->get(route('admin.students.performance', ['per_page' => 30]))->assertOk();
        $queriesLarge = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertSame(15, $resLarge->viewData('students')->total());
        $this->assertSame(
            $queriesSmall,
            $queriesLarge,
            'GET /admin/students-performance must execute in strictly O(1) SQL queries (zero N+1)'
        );

        Carbon::setTestNow();
    }

    public function test_teacher_hub_rename_and_priority_ordered_sidebar_integrity(): void
    {
        // 1. Teacher hub renders "أداء المعلمين" (and NOT stale "إدارة المعلمين والأداء")
        $teacherPage = $this->actingAs($this->admin)->get(route('admin.teachers.management'))->assertOk();
        $teacherPage->assertSee('أداء المعلمين');
        $teacherPage->assertDontSee('إدارة المعلمين والأداء');
        $teacherPage->assertSee('id="sidebarTeachersCollapse"', false);

        // 2. Student hub renders "أداء الطلاب" and ALL 6 collapsible sidebar groups in exact priority order
        $studentPage = $this->actingAs($this->admin)->get(route('admin.students.performance'))->assertOk();
        $studentPage->assertSee('أداء الطلاب');
        $studentPage->assertSee('id="sidebarStudentsPerformanceLink"', false);
        $studentPage->assertSee('id="sidebarNotificationsLink"', false);

        $html = $studentPage->getContent();
        $orderedGroupIds = [
            'id="sidebarTeachersGroup"',
            'id="sidebarStudentsGroup"',
            'id="sidebarSessionsGroup"',
            'id="sidebarFinanceGroup"',
            'id="sidebarContentGroup"',
            'id="sidebarSystemGroup"',
        ];

        $lastPos = -1;
        foreach ($orderedGroupIds as $groupId) {
            $pos = strpos($html, $groupId);
            $this->assertNotFalse($pos, "Sidebar group {$groupId} is missing.");
            $this->assertGreaterThan($lastPos, $pos, "Sidebar group {$groupId} is out of operational priority order.");
            $lastPos = $pos;
        }

        // Verify key preserved routes exist in sidebar HTML
        foreach ([
            route('admin.dashboard'),
            route('admin.teachers.management'),
            route('teachers.index'),
            route('teacher-categories.index'),
            route('tracks.index'),
            route('admin.withdrawals.index'),
            route('admin.students.performance'),
            route('admin.students'),
            route('admin.subscriptions'),
            route('calls.index'),
            route('admin.bookings.index'),
            route('admin.recitations.create'),
            route('packages.index'),
            route('coupons.index'),
            route('settings.freeMinutes'),
            route('admin.notifications.index'),
            route('ads.index'),
            route('countries.index'),
            route('dashboard.app-versions.index'),
            route('admin.supervisors.index'),
            route('admin.audit-logs.index'),
            route('profile'),
        ] as $preservedUrl) {
            $this->assertStringContainsString($preservedUrl, $html, "Sidebar dropped route URL: {$preservedUrl}");
        }
    }

    public function test_auth_rbac_sensitive_masking_and_full_unpaginated_excel_and_pdf_exports(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-30 16:00:00'));

        $teacher = $this->createTeacher('الشيخ تصدير');

        // 1. Seed 18 students (6 Arab females + 12 Egyptian males) with distinct learning durations
        $seededNames = [];
        for ($i = 1; $i <= 18; $i++) {
            $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $name = "طالب تصدير {$num}";
            $seededNames[] = $name;

            $isArabFemale = $i <= 6;
            $s = $this->createStudent($name, $isArabFemale ? $this->countrySa : $this->countryEg, [
                'gender' => $isArabFemale ? 'female' : 'male',
                'phone' => '0558800'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
            ]);

            UserPackage::create([
                'user_id' => $s->id,
                'package_id' => $this->pkgGold->id,
                'remaining_minutes' => $i * 10,
                'expires_at' => Carbon::now()->addDays(20),
                'status' => 'active',
            ]);

            if ($isArabFemale) {
                CallSession::create([
                    'student_id' => $s->id,
                    'teacher_id' => $teacher->id,
                    'channel_name' => "exp_stu_call_{$i}",
                    'status' => 'ended',
                    'started_at' => '2026-12-29 10:00:00',
                    'duration_minutes' => $i * 20,
                ]);
            }
        }

        // 2. Verify Export Buttons on Main Page
        $page = $this->actingAs($this->admin)
            ->get(route('admin.students.performance', ['period' => 'month', 'page' => 1, 'per_page' => 15]))
            ->assertOk();
        $page->assertSee('id="spExportExcelBtn"', false);
        $page->assertSee('id="spExportPdfBtn"', false);

        // 3. Auth & RBAC on both export endpoints
        $excelUrl = route('admin.students.performance.export.excel');
        $pdfUrl = route('admin.students.performance.export.pdf');

        auth()->logout();
        $this->get($excelUrl)->assertRedirect(route('admin.login'));
        $this->get($pdfUrl)->assertRedirect(route('admin.login'));
        $this->actingAs($teacher->user)->get($excelUrl)->assertForbidden();
        $this->actingAs($teacher->user)->get($pdfUrl)->assertForbidden();

        $suffix = Str::random(5);
        $dept = Department::create(['name' => 'قسم '.$suffix, 'slug' => 'sd-'.$suffix, 'is_active' => true]);
        $roleNoPerm = Role::create(['name' => 'بلا طلاب '.$suffix, 'slug' => 'sr-'.$suffix, 'department_id' => $dept->id, 'is_active' => true]);
        RolePermission::create(['role_id' => $roleNoPerm->id, 'module' => 'dashboard', 'action' => 'view']);
        $supNoPermUser = User::create([
            'name' => 'مشرف غير مصرح',
            'email' => "sup.stu.exp.{$suffix}@wartil.test",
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

        // 4. Pagination-Independent Full Export Proof: ?per_page=5&page=1 MUST export ALL 18 students!
        $excelAll = $this->actingAs($this->admin)
            ->get(route('admin.students.performance.export.excel', ['period' => 'month', 'per_page' => 5, 'page' => 1]))
            ->assertOk()
            ->assertHeader('X-Export-Total-Records', '18');

        $this->assertStringContainsString('attachment;', (string) $excelAll->headers->get('Content-Disposition'));
        $excelBody = $excelAll->getContent();
        $this->assertStringContainsString('<DisplayRightToLeft/>', $excelBody);
        $this->assertStringContainsString('اسم الطالب', $excelBody);
        $this->assertStringContainsString('ساعات التعلم', $excelBody);
        foreach ($seededNames as $expectedName) {
            $this->assertStringContainsString($expectedName, $excelBody, "Excel export missed student: {$expectedName}");
        }

        $capturedPdfStudents = null;
        View::composer('dashboard.exports.students_performance_pdf', function ($view) use (&$capturedPdfStudents) {
            $capturedPdfStudents = $view->getData()['students'];
        });

        $pdfAll = $this->actingAs($this->admin)
            ->get(route('admin.students.performance.export.pdf', ['period' => 'month', 'per_page' => 5, 'page' => 1]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Export-Total-Records', '18');

        $this->assertStringContainsString('attachment;', (string) $pdfAll->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', $pdfAll->getContent());
        $this->assertNotNull($capturedPdfStudents);
        $this->assertCount(18, $capturedPdfStudents);

        // 5. Filter & Sort Parity (female + arab + learning_hours DESC -> exact 06, 05, 04, 03, 02, 01)
        $filteredExcel = $this->actingAs($this->admin)
            ->get(route('admin.students.performance.export.excel', [
                'period' => 'month',
                'gender' => 'female',
                'region' => 'arab',
                'sort_by' => 'learning_hours',
                'sort_dir' => 'desc',
                'per_page' => 2,
                'page' => 1,
            ]))
            ->assertOk()
            ->assertHeader('X-Export-Total-Records', '6');

        $filteredXml = $filteredExcel->getContent();
        $this->assertStringNotContainsString('طالب تصدير 07', $filteredXml);
        $pos06 = strpos($filteredXml, 'طالب تصدير 06');
        $pos01 = strpos($filteredXml, 'طالب تصدير 01');
        $this->assertNotFalse($pos06);
        $this->assertNotFalse($pos01);
        $this->assertLessThan($pos01, $pos06);

        $capturedFilteredPdf = null;
        View::composer('dashboard.exports.students_performance_pdf', function ($view) use (&$capturedFilteredPdf) {
            $capturedFilteredPdf = $view->getData()['students'];
        });

        $this->actingAs($this->admin)
            ->get(route('admin.students.performance.export.pdf', [
                'period' => 'month',
                'gender' => 'female',
                'region' => 'arab',
                'sort_by' => 'learning_hours',
                'sort_dir' => 'desc',
                'per_page' => 2,
                'page' => 1,
            ]))
            ->assertOk()
            ->assertHeader('X-Export-Total-Records', '6');

        $this->assertSame(
            ['طالب تصدير 06', 'طالب تصدير 05', 'طالب تصدير 04', 'طالب تصدير 03', 'طالب تصدير 02', 'طالب تصدير 01'],
            $capturedFilteredPdf->pluck('name')->all()
        );

        // 6. SensitiveDataService masking: supervisor with hidden contact_info & balances never sees phones
        $roleMasked = Role::create([
            'name' => 'مشرف طلاب مقيد '.$suffix,
            'slug' => 'srm-'.$suffix,
            'department_id' => $dept->id,
            'is_active' => true,
            'hidden_fields' => ['contact_info', 'balances'],
        ]);
        RolePermission::create(['role_id' => $roleMasked->id, 'module' => 'students', 'action' => 'view']);
        $supMaskedUser = User::create([
            'name' => 'مشرف مقيد',
            'email' => "sup.stu.mask.{$suffix}@wartil.test",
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
            ->get(route('admin.students.performance.export.excel', ['period' => 'month']))
            ->assertOk();
        $this->assertStringNotContainsString('05588000001', $maskedExcel->getContent());
        $this->assertStringNotContainsString('رقم التواصل', $maskedExcel->getContent());

        Carbon::setTestNow();
    }
}
