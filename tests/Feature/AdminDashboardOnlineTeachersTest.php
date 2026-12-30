<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Role;
use App\Models\RolePermission;
use App\Models\Supervisor;
use App\Models\Teacher;
use App\Models\Teacher_application;
use App\Models\Track;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminDashboardOnlineTeachersTest extends TestCase
{
    private static ?string $cachedPasswordHash = null;

    private User $admin;

    private Track $trackHifz;

    private Track $trackIjaza;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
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

        Schema::create('tracks', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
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
            $table->string('name')->unique();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('gift_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sender_id')->nullable();
            $table->foreignId('package_id')->nullable();
            $table->decimal('price', 10, 2)->default(0);
            $table->string('payment_status')->default('pending');
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable();
            $table->foreignId('package_id')->nullable();
            $table->foreignId('gift_card_id')->nullable();
            $table->decimal('amount', 15, 2)->default(0);
            $table->string('currency', 10)->default('EGP');
            $table->string('status')->default('pending');
            $table->boolean('is_gift')->default(false);
            $table->timestamps();
        });

        Schema::create('withdrawal_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id');
            $table->decimal('amount', 10, 2)->default(0);
            $table->string('status')->default('pending');
            $table->string('account_number')->nullable();
            $table->timestamps();
        });

        Schema::create('call_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->nullable();
            $table->foreignId('teacher_id')->nullable();
            $table->string('status', 30)->default('ended');
            $table->decimal('teacher_earnings', 10, 2)->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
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
            $table->foreignId('user_id')->nullable();
            $table->foreignId('teacher_slot_id');
            $table->string('status')->default('completed');
            $table->decimal('teacher_earnings', 10, 2)->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();
        });

        $this->admin = User::create([
            'name' => 'المدير العام',
            'email' => 'owner@wartil.test',
            'role' => 'admin',
            'password' => $this->passwordHash(),
        ]);

        $this->trackHifz = Track::create(['name' => 'مسار الحفظ والمراجعة', 'status' => 'active']);
        $this->trackIjaza = Track::create(['name' => 'مسار الإجازة بالسند', 'status' => 'active']);
    }

    private function passwordHash(): string
    {
        return self::$cachedPasswordHash ??= bcrypt('password');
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
            'origin_country' => $overrides['country'] ?? 'EG',
            'profile_photo_path' => $overrides['app_photo'] ?? null,
            'status' => $overrides['status'] ?? 'approved',
        ]);

        foreach (($overrides['track_ids'] ?? []) as $trackId) {
            DB::table('teacher_application_tracks')->insert([
                'teacher_application_id' => $app->id,
                'track_id' => $trackId,
            ]);
        }

        $teacher = Teacher::create([
            'user_id' => $user->id,
            'teacher_application_id' => $app->id,
            'profile_photo_path' => $overrides['teacher_photo'] ?? '',
            'is_online' => (bool) ($overrides['is_online'] ?? false),
        ]);

        if (! empty($overrides['soft_delete'])) {
            $teacher->delete();
        }

        return $teacher;
    }

    /**
     * @param  list<array{0: string, 1: string}>  $permissions
     */
    private function createSupervisor(array $permissions): User
    {
        $suffix = Str::random(6);

        $department = Department::create([
            'name' => 'قسم '.$suffix,
            'slug' => 'dept-'.$suffix,
            'is_active' => true,
        ]);

        $role = Role::create([
            'name' => 'دور '.$suffix,
            'slug' => 'role-'.$suffix,
            'department_id' => $department->id,
            'is_active' => true,
        ]);

        foreach ($permissions as [$module, $action]) {
            RolePermission::create([
                'role_id' => $role->id,
                'module' => $module,
                'action' => $action,
            ]);
        }

        $user = User::create([
            'name' => 'مشرف '.$suffix,
            'email' => "sup.{$suffix}@wartil.test",
            'role' => 'supervisor',
            'password' => $this->passwordHash(),
        ]);

        $supervisor = Supervisor::create([
            'user_id' => $user->id,
            'department_id' => $department->id,
            'status' => Supervisor::STATUS_ACTIVE,
            'scope_config' => ['mode' => 'all'],
        ]);

        $supervisor->roles()->attach($role->id);

        return $user;
    }

    public function test_auth_and_role_protection_enforced_on_online_teachers_endpoint(): void
    {
        $url = route('admin.dashboard.online-teachers');

        // 1. Guest -> redirected to admin login
        $this->get($url)->assertRedirect(route('admin.login'));

        // 2. Student & Teacher roles -> 403 Forbidden
        $student = User::create([
            'name' => 'طالب',
            'email' => 'stu@wartil.test',
            'role' => 'student',
            'password' => $this->passwordHash(),
        ]);
        $teacher = $this->createTeacher('معلم', ['is_online' => true]);

        $this->actingAs($student)->getJson($url)->assertForbidden();
        $this->actingAs($teacher->user)->getJson($url)->assertForbidden();

        // 3. Supervisor WITHOUT dashboard.view -> 403 Forbidden
        $supNoDash = $this->createSupervisor([['teachers', 'view']]);
        $this->actingAs($supNoDash)->getJson($url)->assertForbidden();

        // 4. Supervisor WITH dashboard.view only -> 200 OK, profile_url = null (respects teachers.view RBAC)
        $supDashOnly = $this->createSupervisor([['dashboard', 'view']]);
        $this->actingAs($supDashOnly)
            ->getJson($url)
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.counts.total', 1)
            ->assertJsonPath('data.teachers.0.profile_url', null);

        // 5. Supervisor WITH dashboard.view + teachers.view -> 200 OK, profile_url populated
        $supFull = $this->createSupervisor([['dashboard', 'view'], ['teachers', 'view']]);
        $this->actingAs($supFull)
            ->getJson($url)
            ->assertOk()
            ->assertJsonPath('data.teachers.0.profile_url', route('teachers.index', ['status' => 'approved', 'search' => 'معلم']));
    }

    public function test_accurate_gender_counts_normalization_and_kpi_card_parity(): void
    {
        // Active online teachers (4 total: 2 male, 2 female)
        $m1 = $this->createTeacher('الشيخ عبد الله', [
            'gender' => 'male',
            'country' => 'EG',
            'is_online' => true,
            'track_ids' => [$this->trackHifz->id, $this->trackIjaza->id],
        ]);
        $m2 = $this->createTeacher('الشيخ طارق', [
            'gender' => 'ذكر',
            'country' => 'SA',
            'is_online' => true,
            'track_ids' => [$this->trackHifz->id],
        ]);
        $f1 = $this->createTeacher('الأستاذة فاطمة', [
            'gender' => 'female',
            'country' => 'SY',
            'is_online' => true,
            'track_ids' => [$this->trackIjaza->id],
        ]);
        $f2 = $this->createTeacher('الأستاذة مريم', [
            'gender' => 'أنثى',
            'country' => 'MA',
            'is_online' => true,
        ]);

        // Must be EXCLUDED: offline teachers + soft-deleted online teacher
        $this->createTeacher('معلم أوفلاين', ['gender' => 'male', 'is_online' => false]);
        $this->createTeacher('معلمة أوفلاين', ['gender' => 'female', 'is_online' => false]);
        $this->createTeacher('معلم محذوف أونلاين', ['gender' => 'male', 'is_online' => true, 'soft_delete' => true]);

        // 1. JSON endpoint breakdown
        $res = $this->actingAs($this->admin)
            ->getJson(route('admin.dashboard.online-teachers'))
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.counts.total', 4)
            ->assertJsonPath('data.counts.male', 2)
            ->assertJsonPath('data.counts.female', 2);

        $teachers = collect($res->json('data.teachers'))->keyBy('id');
        $this->assertCount(4, $teachers);
        $this->assertEqualsCanonicalizing([$m1->id, $m2->id, $f1->id, $f2->id], $teachers->keys()->all());

        $this->assertSame('male', $teachers[$m1->id]['gender']);
        $this->assertSame('ذكر', $teachers[$m1->id]['gender_label']);
        $this->assertSame('EG', $teachers[$m1->id]['country']);
        $this->assertEqualsCanonicalizing(['مسار الحفظ والمراجعة', 'مسار الإجازة بالسند'], $teachers[$m1->id]['specialties']);
        $this->assertNotNull($teachers[$m1->id]['profile_url']);

        $this->assertSame('male', $teachers[$m2->id]['gender']);
        $this->assertSame('ذكر', $teachers[$m2->id]['gender_label']);

        $this->assertSame('female', $teachers[$f1->id]['gender']);
        $this->assertSame('أنثى', $teachers[$f1->id]['gender_label']);

        $this->assertSame('female', $teachers[$f2->id]['gender']);
        $this->assertSame('أنثى', $teachers[$f2->id]['gender_label']);

        // 2. Dashboard homepage KPI card matches modal count 100%
        $dashRes = $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertOk();
        $this->assertSame(4, $dashRes->viewData('stats')['online_teachers']);
    }

    public function test_fresh_photo_resolution_via_teacher_photo_resolver(): void
    {
        $tLive = $this->createTeacher('معلم صورة حية', [
            'is_online' => true,
            'teacher_photo' => 'teachers/photos/live_fresh_2026.jpg',
            'app_photo' => 'teacher-applications/photos/old_stale_2025.jpg',
        ]);

        $tFallback = $this->createTeacher('معلم صورة الطلب', [
            'is_online' => true,
            'teacher_photo' => '',
            'app_photo' => 'teacher-applications/photos/valid_app.jpg',
        ]);

        $tNoPhoto = $this->createTeacher('معلم بلا صورة', [
            'is_online' => true,
            'teacher_photo' => '',
            'app_photo' => null,
        ]);

        $teachers = collect(
            $this->actingAs($this->admin)
                ->getJson(route('admin.dashboard.online-teachers'))
                ->assertOk()
                ->json('data.teachers')
        )->keyBy('id');

        $this->assertSame(asset('storage/teachers/photos/live_fresh_2026.jpg'), $teachers[$tLive->id]['photo_url']);
        $this->assertSame(asset('storage/teacher-applications/photos/valid_app.jpg'), $teachers[$tFallback->id]['photo_url']);
        $this->assertStringContainsString('ui-avatars.com', $teachers[$tNoPhoto->id]['photo_url']);
    }

    public function test_online_teachers_endpoint_executes_in_constant_o1_sql_queries_without_n_plus_1(): void
    {
        for ($i = 1; $i <= 2; $i++) {
            $this->createTeacher("معلم أونلاين {$i}", [
                'gender' => $i % 2 === 0 ? 'female' : 'male',
                'is_online' => true,
                'teacher_photo' => "teachers/photos/p{$i}.jpg",
                'track_ids' => [$this->trackHifz->id, $this->trackIjaza->id],
            ]);
        }

        // Warm up once
        $this->actingAs($this->admin)->getJson(route('admin.dashboard.online-teachers'))->assertOk();

        // Measure with 2 online teachers
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($this->admin)
            ->getJson(route('admin.dashboard.online-teachers'))
            ->assertOk()
            ->assertJsonPath('data.counts.total', 2);
        $queriesSmall = count(DB::getQueryLog());
        DB::disableQueryLog();

        // Scale up to 15 online teachers
        for ($i = 3; $i <= 15; $i++) {
            $this->createTeacher("معلم أونلاين {$i}", [
                'gender' => $i % 2 === 0 ? 'female' : 'male',
                'is_online' => true,
                'teacher_photo' => "teachers/photos/p{$i}.jpg",
                'track_ids' => [$this->trackHifz->id, $this->trackIjaza->id],
            ]);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($this->admin)
            ->getJson(route('admin.dashboard.online-teachers'))
            ->assertOk()
            ->assertJsonPath('data.counts.total', 15);
        $queriesLarge = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertSame($queriesSmall, $queriesLarge, 'GET /admin/dashboard/online-teachers must stay strictly O(1) without N+1 queries');
        $this->assertLessThanOrEqual(6, $queriesLarge);
    }

    public function test_admin_dashboard_homepage_renders_modal_trigger_and_endpoint_wiring(): void
    {
        $this->createTeacher('الشيخ ياسين', ['gender' => 'male', 'is_online' => true]);

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('id="onlineTeachersCardTrigger"', false);
        $response->assertSee('id="onlineTeachersModal"', false);
        $response->assertSee('المعلمون المتصلون الآن');
        $response->assertSee('data-ot-filter="all"', false);
        $response->assertSee('data-ot-filter="male"', false);
        $response->assertSee('data-ot-filter="female"', false);
        $response->assertSee('id="refreshOnlineTeachersBtn"', false);
        $response->assertSee(route('admin.dashboard.online-teachers'), false);
    }
}

