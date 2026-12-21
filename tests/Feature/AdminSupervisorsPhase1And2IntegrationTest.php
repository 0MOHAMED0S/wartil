<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\Department;
use App\Models\Package;
use App\Models\Role;
use App\Models\RolePermission;
use App\Models\Setting;
use App\Models\Student;
use App\Models\Supervisor;
use App\Models\Teacher;
use App\Models\Teacher_application;
use App\Models\TeacherCategory;
use App\Models\Track;
use App\Models\User;
use App\Models\UserPackage;
use App\Models\WithdrawalRequest;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminSupervisorsPhase1And2IntegrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Notification::fake();
        Event::fake();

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

        Schema::create('contact_settings', function (Blueprint $table) {
            $table->id();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('teacher_application_status')->default('open');
            $table->boolean('free_minutes_enabled')->default(false);
            $table->integer('free_minutes_amount')->default(0);
            $table->integer('free_minutes_validity_days')->default(0);
            $table->timestamps();
        });

        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 5);
            $table->string('currency_code')->default('EGP');
            $table->string('currency_name')->default('EGP');
            $table->string('currency_symbol')->nullable()->default('ج.م');
            $table->decimal('rate_to_usd', 15, 6)->default(1);
            $table->string('region')->nullable()->default('egypt');
            $table->boolean('status')->default(true);
            $table->timestamps();
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('country_id')->nullable();
            $table->string('phone')->nullable();
            $table->string('address')->nullable();
            $table->string('qualification')->nullable();
            $table->string('professional_status')->nullable();
            $table->string('gender')->nullable()->default('male');
            $table->string('profile_photo_path')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->integer('base_minutes')->default(60);
            $table->integer('bonus_minutes')->default(0);
            $table->integer('validity_days')->default(30);
            $table->decimal('egypt_price', 10, 2)->default(200);
            $table->decimal('arab_price', 10, 2)->default(400);
            $table->decimal('foreign_price', 10, 2)->default(600);
            $table->decimal('discount', 5, 2)->default(0);
            $table->boolean('show_in_egypt')->default(true);
            $table->boolean('show_in_arab')->default(true);
            $table->boolean('show_in_foreign')->default(true);
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('user_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('package_id')->nullable();
            $table->decimal('remaining_minutes', 8, 2)->default(0);
            $table->timestamp('expires_at')->nullable();
            $table->string('status')->default('active');
            $table->boolean('is_gift')->default(false);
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
            $table->string('origin_country')->nullable();
            $table->string('residence_location')->nullable();
            $table->string('qualification')->nullable();
            $table->json('languages')->nullable();
            $table->integer('experience_years')->nullable();
            $table->integer('work_hours')->nullable();
            $table->string('internet_quality')->nullable();
            $table->string('tech_skills')->nullable();
            $table->text('ijazas_text')->nullable();
            $table->string('cv_pdf_path')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->string('teacher_category')->nullable();
            $table->string('status')->default('pending');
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
            $table->string('profile_photo_path')->nullable();
            $table->integer('minutes')->default(0);
            $table->boolean('is_online')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('withdrawal_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id');
            $table->decimal('amount', 10, 2)->default(0);
            $table->integer('minutes_deducted')->nullable();
            $table->string('account_number')->nullable();
            $table->text('notes')->nullable();
            $table->string('status')->default('pending');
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
            $table->string('status')->default('ended');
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
            $table->string('status')->default('scheduled');
            $table->string('channel_name')->nullable();
            $table->text('recording_url')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->integer('actual_duration')->default(0);
            $table->string('student_region')->nullable();
            $table->decimal('teacher_earnings', 10, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();
            $table->string('slug', 160)->unique();
            $table->text('description')->nullable();
            $table->foreignId('manager_id')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();
            $table->string('slug', 160)->unique();
            $table->text('description')->nullable();
            $table->foreignId('department_id')->nullable();
            $table->string('default_scope', 30)->default('all');
            $table->json('hidden_fields')->nullable();
            $table->string('status', 20)->default('active');
            $table->boolean('is_system')->default(false);
            $table->timestamps();
        });

        Schema::create('role_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id');
            $table->string('module', 60);
            $table->string('action', 60);
            $table->string('scope', 30)->default('all');
            $table->timestamps();
            $table->unique(['role_id', 'module', 'action']);
        });

        Schema::create('supervisors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique();
            $table->foreignId('department_id')->nullable();
            $table->foreignId('manager_id')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('status', 20)->default('invited');
            $table->json('scope_config')->nullable();
            $table->json('hidden_fields')->nullable();
            $table->boolean('two_factor_enabled')->default(false);
            $table->timestamp('last_login_at')->nullable();
            $table->timestamp('last_action_at')->nullable();
            $table->foreignId('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('supervisor_roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supervisor_id');
            $table->foreignId('role_id');
            $table->timestamps();
            $table->unique(['supervisor_id', 'role_id']);
        });

        Schema::create('supervisor_permission_overrides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supervisor_id');
            $table->string('module', 60);
            $table->string('action', 60);
            $table->string('effect', 10);
            $table->string('scope', 30)->nullable();
            $table->timestamps();
            $table->unique(['supervisor_id', 'module', 'action']);
        });

        Schema::create('supervisor_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supervisor_id');
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('created_by')->nullable();
            $table->timestamps();
        });

        Setting::create(['teacher_application_status' => 'open']);
        RateLimiter::clear('e2e.sup@wartil.test|127.0.0.1');
        RateLimiter::clear('revoked.sup@wartil.test|127.0.0.1');
        RateLimiter::clear('profile.sup@wartil.test|127.0.0.1');
    }

    private function createOwner(): User
    {
        return User::create([
            'name' => 'مالك منصة ورتل',
            'email' => 'owner.e2e@wartil.test',
            'password' => Hash::make('OwnerPass123!'),
            'role' => 'admin',
            'privacy_agree' => true,
        ]);
    }

    /**
     * @param  list<array{0: string, 1: string}>  $perms
     * @param  list<string>  $hiddenFields
     */
    private function createRole(string $name, array $perms, string $scope = 'all', array $hiddenFields = [], ?int $deptId = null): Role
    {
        $role = Role::create([
            'name' => $name,
            'slug' => Str::slug($name) ?: 'role-'.Str::lower(Str::random(8)),
            'department_id' => $deptId,
            'default_scope' => $scope,
            'hidden_fields' => $hiddenFields,
            'status' => 'active',
        ]);

        foreach ($perms as [$mod, $act]) {
            RolePermission::create([
                'role_id' => $role->id,
                'module' => $mod,
                'action' => $act,
                'scope' => $scope,
            ]);
        }

        return $role;
    }

    /**
     * @param  list<Role>  $roles
     * @param  array<string, mixed>  $scopeConfig
     * @param  list<string>  $hiddenFields
     * @return array{0: User, 1: Supervisor}
     */
    private function createSupervisor(
        string $name,
        string $email,
        array $roles,
        array $scopeConfig = ['default_scope' => 'all'],
        array $hiddenFields = [],
        ?int $deptId = null,
        ?int $managerId = null
    ): array {
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('SupPass123!'),
            'role' => 'supervisor',
            'privacy_agree' => true,
        ]);

        $supervisor = Supervisor::create([
            'user_id' => $user->id,
            'department_id' => $deptId,
            'manager_id' => $managerId,
            'phone' => '+201000000001',
            'status' => Supervisor::STATUS_ACTIVE,
            'scope_config' => $scopeConfig,
            'hidden_fields' => $hiddenFields,
        ]);

        if ($roles !== []) {
            $supervisor->roles()->attach(collect($roles)->pluck('id')->all());
        }

        return [$user, $supervisor];
    }

    private function createStudent(string $name, string $email, string $phone, Country $country, int $minutes = 100): User
    {
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('Student123!'),
            'role' => 'student',
            'privacy_agree' => true,
        ]);

        Student::create([
            'user_id' => $user->id,
            'country_id' => $country->id,
            'phone' => $phone,
            'gender' => 'male',
        ]);

        $pkg = Package::first() ?? Package::create([
            'name' => 'باقة التميز',
            'base_minutes' => 100,
            'validity_days' => 30,
            'egypt_price' => 250,
            'status' => 'active',
        ]);

        UserPackage::create([
            'user_id' => $user->id,
            'package_id' => $pkg->id,
            'remaining_minutes' => $minutes,
            'expires_at' => now()->addDays(20),
            'status' => 'active',
        ]);

        return $user;
    }

    /**
     * @return array{0: Teacher_application, 1: Teacher, 2: User}
     */
    private function createTeacher(string $name, string $email, string $phone, TeacherCategory $cat, float $balance = 450.0, string $status = 'approved'): array
    {
        $app = Teacher_application::create([
            'full_name' => $name,
            'gender' => 'male',
            'email' => $email,
            'phone' => $phone,
            'origin_country' => 'EG',
            'residence_location' => 'القاهرة',
            'qualification' => 'أزهر',
            'languages' => ['arabic'],
            'experience_years' => 6,
            'work_hours' => 5,
            'cv_pdf_path' => 'cvs/cv-'.Str::lower(Str::random(5)).'.pdf',
            'status' => $status,
        ]);

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('Teacher123!'),
            'role' => 'teacher',
            'privacy_agree' => true,
        ]);

        $teacher = Teacher::create([
            'user_id' => $user->id,
            'teacher_application_id' => $app->id,
            'category_id' => $cat->id,
            'balance' => $balance,
            'minutes' => 120,
            'is_online' => true,
        ]);

        return [$app, $teacher, $user];
    }

    public function test_scenario_1_full_e2e_invite_activate_smart_login_dynamic_sidebar_and_profile_showcase(): void
    {
        $owner = $this->createOwner();
        $egypt = Country::create(['name' => 'مصر', 'code' => 'EG', 'region' => 'egypt']);
        $this->createStudent('طالب E2E', 'st.e2e@wartil.test', '+201012345678', $egypt);

        // 1. Owner creates Department
        $deptRes = $this->actingAs($owner)->postJson(route('admin.departments.store'), [
            'name' => 'إشراف الطلاب والتشغيل',
            'description' => 'متابعة الطلاب',
            'manager_id' => $owner->id,
        ])->assertStatus(201);
        $deptId = (int) $deptRes->json('department.id');

        // 2. Owner creates Role Template (students.view + students.edit + hidden contact_info; NO dashboard.view)
        $roleRes = $this->actingAs($owner)->postJson(route('admin.roles.store'), [
            'name' => 'مراجع الطلاب المعتمد',
            'department_id' => $deptId,
            'default_scope' => 'all',
            'hidden_fields' => ['contact_info'],
            'permissions' => ['students.view', 'students.edit'],
        ])->assertStatus(201);
        $roleId = (int) $roleRes->json('role.id');

        // 3. Owner invites Supervisor
        $invRes = $this->actingAs($owner)->postJson(route('admin.supervisors.store'), [
            'name' => 'سالم الإشرافي',
            'email' => 'e2e.sup@wartil.test',
            'phone' => '+201055667788',
            'department_id' => $deptId,
            'manager_id' => $owner->id,
            'role_ids' => [$roleId],
            'default_scope' => 'all',
            'onboarding_mode' => 'invite',
        ])->assertStatus(201);

        $activationUrl = (string) $invRes->json('activation_url');
        $this->assertNotEmpty($activationUrl);

        // 4. Supervisor opens invite link & activates account
        auth()->logout();
        $this->get($activationUrl)->assertOk()->assertSee('سالم الإشرافي');
        $this->post($activationUrl, [
            'password' => 'StrongE2EPass123!',
            'password_confirmation' => 'StrongE2EPass123!',
        ])->assertRedirect(route('admin.login'));

        // 5. Supervisor logs in -> smart-redirected directly to Students (no dashboard.view)
        $this->post(route('admin.login.post'), [
            'email' => 'e2e.sup@wartil.test',
            'password' => 'StrongE2EPass123!',
        ])->assertRedirect(route('admin.students'));

        // 6. Students page: dynamic sidebar shows Students & Profile, hides Withdrawals/Settings/Packages/Supervisors
        $this->get(route('admin.students'))
            ->assertOk()
            ->assertSee('طالب E2E')
            ->assertDontSee('st.e2e@wartil.test')
            ->assertSee(route('admin.students'), false)
            ->assertSee(route('profile'), false)
            ->assertDontSee(route('admin.withdrawals.index'), false)
            ->assertDontSee(route('settings.freeMinutes'), false)
            ->assertDontSee(route('packages.index'), false)
            ->assertDontSee(route('admin.supervisors.index'), false);

        // 7. Profile page shows department, manager, role, granted permissions, masked contact_info notice, and read-only disclaimer
        $this->get(route('profile'))
            ->assertOk()
            ->assertSee('سالم الإشرافي')
            ->assertSee('إشراف الطلاب والتشغيل')
            ->assertSee('مالك منصة ورتل')
            ->assertSee('مراجع الطلاب المعتمد')
            ->assertSee('الهاتف والبريد الإلكتروني محجوبة')
            ->assertSee('تُدار الصلاحيات ونطاق البيانات من قِبل الإدارة العليا فقط.')
            ->assertDontSee('قنوات الدعم الفني');
    }

    public function test_scenario_2_real_time_permission_mutation_and_explicit_deny_without_relogin(): void
    {
        $owner = $this->createOwner();
        $studentsRole = $this->createRole('دور طلاب', [['students', 'view']]);
        $withdrawalsRole = $this->createRole('دور سحوبات', [['withdrawals', 'view']]);

        [$supUser, $sup] = $this->createSupervisor('مشرف فوري', 'live.mut@wartil.test', [$studentsRole]);

        // Initially 403 on Withdrawals
        $this->actingAs($supUser)->get(route('admin.withdrawals.index'))->assertStatus(403);

        // Owner assigns second role -> very next request succeeds (200) without re-login
        $this->actingAs($owner)->putJson(route('admin.supervisors.update', $sup), [
            'name' => $supUser->name,
            'email' => $supUser->email,
            'role_ids' => [$studentsRole->id, $withdrawalsRole->id],
        ])->assertOk();

        $this->actingAs($supUser)->get(route('admin.withdrawals.index'))->assertOk();

        // Owner adds explicit DENY override on withdrawals.view -> very next request immediately returns 403
        $this->actingAs($owner)->putJson(route('admin.supervisors.update', $sup), [
            'name' => $supUser->name,
            'email' => $supUser->email,
            'role_ids' => [$studentsRole->id, $withdrawalsRole->id],
            'overrides' => [
                ['module' => 'withdrawals', 'action' => 'view', 'effect' => 'deny'],
            ],
        ])->assertOk();

        $this->actingAs($supUser)->get(route('admin.withdrawals.index'))->assertStatus(403);
    }

    public function test_scenario_3_immediate_session_revocation_on_suspend_archive_and_reactivation(): void
    {
        $owner = $this->createOwner();
        $role = $this->createRole('دور متابعة', [['students', 'view']]);
        [$supUser, $sup] = $this->createSupervisor('مشرف موقوف', 'revoked.sup@wartil.test', [$role]);

        // Active supervisor accesses Students
        $this->actingAs($supUser)->get(route('admin.students'))->assertOk();

        // Owner suspends -> very next web request logs out & redirects to admin.login
        $this->actingAs($owner)->patchJson(route('admin.supervisors.status', $sup), [
            'status' => Supervisor::STATUS_SUSPENDED,
        ])->assertOk();

        $this->actingAs($supUser)->get(route('admin.students'))->assertRedirect(route('admin.login'));
        $this->assertGuest('web');

        // AJAX request while suspended returns 403 JSON
        $this->actingAs($supUser)->getJson(route('admin.students'))->assertStatus(403);

        // Owner re-activates -> supervisor logs in again and accesses Students
        $this->actingAs($owner)->patchJson(route('admin.supervisors.status', $sup), [
            'status' => Supervisor::STATUS_ACTIVE,
        ])->assertOk();

        auth()->logout();
        $this->post(route('admin.login.post'), [
            'email' => 'revoked.sup@wartil.test',
            'password' => 'SupPass123!',
        ])->assertRedirect(route('admin.students'));
        $this->get(route('admin.students'))->assertOk();

        // Owner archives -> immediate revocation + login rejected
        $this->actingAs($owner)->patchJson(route('admin.supervisors.status', $sup), [
            'status' => Supervisor::STATUS_ARCHIVED,
        ])->assertOk();

        $this->actingAs($supUser)->get(route('admin.students'))->assertRedirect(route('admin.login'));
        $this->assertGuest('web');

        $this->post(route('admin.login.post'), [
            'email' => 'revoked.sup@wartil.test',
            'password' => 'SupPass123!',
        ])->assertSessionHasErrors('email');
    }

    public function test_scenario_4_custom_country_scope_id_tampering_and_dynamic_scope_expansion(): void
    {
        $owner = $this->createOwner();
        $countryA = Country::create(['name' => 'مصر', 'code' => 'EG', 'region' => 'egypt']);
        $countryB = Country::create(['name' => 'قطر', 'code' => 'QA', 'region' => 'arab']);

        $studentA = $this->createStudent('طالب مصر', 'eg.st@wartil.test', '+201011111111', $countryA);
        $studentB = $this->createStudent('طالب قطر', 'qa.st@wartil.test', '+97450111111', $countryB);

        $role = $this->createRole('مشرف دول', [
            ['students', 'view'],
            ['students', 'edit'],
            ['students', 'export'],
        ], 'custom');

        [$supUser, $sup] = $this->createSupervisor(
            'مشرف مصر فقط',
            'eg.only@wartil.test',
            [$role],
            ['default_scope' => 'custom', 'country_ids' => [$countryA->id]]
        );

        // Sees ONLY Country A student in list, search & PDF/CSV
        $this->actingAs($supUser)
            ->get(route('admin.students'))
            ->assertOk()
            ->assertSee('طالب مصر')
            ->assertDontSee('طالب قطر');

        $searchB = $this->actingAs($supUser)->get(route('admin.students', ['search' => 'طالب قطر']))->assertOk();
        $this->assertSame(0, $searchB->viewData('students')->total());

        $this->actingAs($supUser)->get(route('admin.students.export.pdf'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        // ID tampering on Country B student returns 403
        $this->actingAs($supUser)->put(route('admin.students.update', $studentB->id), [
            'name' => 'محاولة تعديل',
            'gender' => 'male',
        ])->assertStatus(403);

        // Owner expands scope via SupervisorController::update to include Country B
        $this->actingAs($owner)->putJson(route('admin.supervisors.update', $sup), [
            'name' => $supUser->name,
            'email' => $supUser->email,
            'role_ids' => [$role->id],
            'default_scope' => 'custom',
            'scope_config' => [
                'country_ids' => [$countryA->id, $countryB->id],
            ],
        ])->assertOk();

        // Country B student is now immediately visible and editable
        $this->actingAs($supUser)
            ->get(route('admin.students'))
            ->assertOk()
            ->assertSee('طالب مصر')
            ->assertSee('طالب قطر');

        $this->actingAs($supUser)->put(route('admin.students.update', $studentB->id), [
            'name' => 'طالب قطر المحدث',
            'gender' => 'male',
        ])->assertRedirect(route('admin.students'));
        $this->assertSame('طالب قطر المحدث', $studentB->fresh()->name);
    }

    public function test_scenario_5_assigned_teacher_scope_id_tampering_and_fail_closed_empty_assignment(): void
    {
        $egypt = Country::create(['name' => 'مصر', 'code' => 'EG', 'region' => 'egypt']);
        $this->createStudent('طالب عام', 'any.st@wartil.test', '+201000001111', $egypt);

        $cat = TeacherCategory::create(['name' => 'الفئة الأولى']);
        [$app1, $teacher1] = $this->createTeacher('معلم مسند', 'assigned.t1@wartil.test', '+201022220001', $cat);
        [$app2, $teacher2] = $this->createTeacher('معلم غير مسند', 'unassigned.t2@wartil.test', '+201022220002', $cat, 450.0, 'pending');

        $role = $this->createRole('مشرف معلمين مسندين', [
            ['teachers', 'view'],
            ['teachers', 'edit'],
            ['teachers', 'approve'],
            ['teachers', 'reject'],
            ['students', 'view'],
        ], 'assigned');

        // Assigned to Teacher 1 ONLY
        [$supUser] = $this->createSupervisor(
            'مشرف معلم 1',
            'assigned.t@wartil.test',
            [$role],
            ['default_scope' => 'assigned', 'assigned_teacher_ids' => [$teacher1->id]]
        );

        $this->actingAs($supUser)
            ->get(route('teachers.index'))
            ->assertOk()
            ->assertSee('معلم مسند')
            ->assertDontSee('معلم غير مسند');

        // Tampering with unassigned Teacher 2 returns 403 on reject & updateDetails
        $this->actingAs($supUser)->post(route('teacher.reject', $app2->id))->assertStatus(403);
        $this->actingAs($supUser)->post(route('teacher.updateDetails', $app2->id), [
            'name' => 'اختراق',
            'email' => 'unassigned.t2@wartil.test',
            'status' => 'approved',
            'category_id' => $cat->id,
        ])->assertStatus(403);

        // Empty assigned list -> Fail-Closed (0 students & 0 teachers)
        [$emptyAssignedSup] = $this->createSupervisor(
            'مشرف بدون إسناد',
            'empty.assigned@wartil.test',
            [$role],
            ['default_scope' => 'assigned']
        );

        $emptyStudentsRes = $this->actingAs($emptyAssignedSup)->get(route('admin.students'))->assertOk();
        $this->assertSame(0, $emptyStudentsRes->viewData('students')->total());

        $emptyTeachersRes = $this->actingAs($emptyAssignedSup)->get(route('teachers.index'))->assertOk();
        $this->assertSame(0, $emptyTeachersRes->viewData('teachers')->total());
    }

    public function test_scenario_6_sensitive_data_masking_across_html_payloads_search_and_pdf_plus_owner_bypass(): void
    {
        $owner = $this->createOwner();
        $egypt = Country::create(['name' => 'مصر', 'code' => 'EG', 'region' => 'egypt']);
        $cat = TeacherCategory::create(['name' => 'الفئة الأولى']);

        $this->createStudent('طالب محمي', 'hidden.st@wartil.test', '+201088776655', $egypt, 315);
        [, $teacher] = $this->createTeacher('معلم محمي', 'hidden.tc@wartil.test', '+201099112233', $cat, 765.25);

        WithdrawalRequest::create([
            'teacher_id' => $teacher->id,
            'amount' => 321.50,
            'account_number' => '01077778888',
            'notes' => 'ملاحظة مالية خاصة جداً',
            'status' => 'pending',
        ]);

        $role = $this->createRole('مشرف مقيد البيانات', [
            ['students', 'view'],
            ['students', 'export'],
            ['teachers', 'view'],
            ['withdrawals', 'view'],
        ]);

        [$maskedUser] = $this->createSupervisor(
            'مشرف محجوب عنه',
            'masked.e2e@wartil.test',
            [$role],
            ['default_scope' => 'all'],
            ['contact_info', 'balances', 'payouts', 'private_notes']
        );

        // Searching by hidden phone or email returns 0 rows (no side-channel leakage)
        $byPhone = $this->actingAs($maskedUser)->get(route('admin.students', ['search' => '+201088776655']))->assertOk();
        $this->assertSame(0, $byPhone->viewData('students')->total());

        $byEmail = $this->actingAs($maskedUser)->get(route('admin.students', ['search' => 'hidden.st@wartil.test']))->assertOk();
        $this->assertSame(0, $byEmail->viewData('students')->total());

        // HTML, CSV & PDF mask sensitive values
        $this->actingAs($maskedUser)->get(route('admin.students'))
            ->assertOk()
            ->assertSee('محجوب')
            ->assertDontSee('hidden.st@wartil.test')
            ->assertDontSee('+201088776655')
            ->assertDontSee('315');

        $csv = $this->actingAs($maskedUser)->get(route('admin.students.export'))->assertOk()->streamedContent();
        $this->assertStringNotContainsString('hidden.st@wartil.test', $csv);
        $this->assertStringNotContainsString('+201088776655', $csv);

        $wdRes = $this->actingAs($maskedUser)->get(route('admin.withdrawals.index'))->assertOk();
        $wdPayload = array_values($wdRes->viewData('requestsPayload'));
        $this->assertSame('محجوب', $wdPayload[0]['amount_formatted']);
        $this->assertSame('محجوب', $wdPayload[0]['account_number']);
        $this->assertSame('محجوب', $wdPayload[0]['notes']);
        $this->assertSame('محجوب', $wdPayload[0]['teacher']['balance_formatted']);

        // Owner sees every unmasked value
        $this->actingAs($owner)->get(route('admin.students'))
            ->assertOk()
            ->assertSee('hidden.st@wartil.test')
            ->assertSee('+201088776655')
            ->assertSee('315');

        $ownerWdPayload = array_values($this->actingAs($owner)->get(route('admin.withdrawals.index'))->assertOk()->viewData('requestsPayload'));
        $this->assertSame('321.50', $ownerWdPayload[0]['amount_formatted']);
        $this->assertSame('01077778888', $ownerWdPayload[0]['account_number']);
        $this->assertSame('ملاحظة مالية خاصة جداً', $ownerWdPayload[0]['notes']);
    }

    public function test_scenario_7_multi_role_union_and_restrictive_hidden_fields_merge(): void
    {
        $egypt = Country::create(['name' => 'مصر', 'code' => 'EG', 'region' => 'egypt']);
        $cat = TeacherCategory::create(['name' => 'الفئة الأولى']);
        $this->createStudent('طالب دمج', 'merge.st@wartil.test', '+201066661111', $egypt);
        $this->createTeacher('معلم دمج', 'merge.tc@wartil.test', '+201066662222', $cat);

        // Role A: students.view, NO hidden fields; Role B: teachers.view, hidden contact_info
        $roleA = $this->createRole('دور أ طلاب', [['students', 'view']], 'all', []);
        $roleB = $this->createRole('دور ب معلمين', [['teachers', 'view']], 'all', ['contact_info']);

        [$supUser] = $this->createSupervisor('مشرف دمج أدوار', 'merged.roles@wartil.test', [$roleA, $roleB]);

        // Gets BOTH modules, AND contact_info is masked on BOTH (most-restrictive union wins)
        $this->actingAs($supUser)
            ->get(route('admin.students'))
            ->assertOk()
            ->assertSee('طالب دمج')
            ->assertSee('محجوب')
            ->assertDontSee('merge.st@wartil.test')
            ->assertDontSee('+201066661111');

        $this->actingAs($supUser)
            ->get(route('teachers.index'))
            ->assertOk()
            ->assertSee('معلم دمج')
            ->assertSee('محجوب')
            ->assertDontSee('merge.tc@wartil.test')
            ->assertDontSee('+201066662222');
    }

    public function test_scenario_8_profile_security_payload_tampering_and_owner_profile_showcase(): void
    {
        $owner = $this->createOwner();
        $role = $this->createRole('مشرف محدود البروفايل', [['students', 'view']]);
        $highRole = $this->createRole('دور عالي', [['settings', 'edit']]);

        [$supUser, $sup] = $this->createSupervisor('مشرف أصلي', 'profile.sup@wartil.test', [$role]);

        // 1. Supervisor updates name/email/phone cleanly, while tampered privilege fields are completely ignored
        $this->actingAs($supUser)
            ->put(route('profile.update'), [
                'name' => 'مشرف محدث',
                'email' => 'profile.sup@wartil.test',
                'phone' => '+201099001122',
                'role' => 'admin',
                'status' => 'suspended',
                'role_ids' => [$highRole->id],
                'scope_config' => ['default_scope' => 'all'],
                'department_id' => 999,
            ])
            ->assertRedirect();

        $supUser->refresh();
        $sup->refresh()->load('roles');

        $this->assertSame('مشرف محدث', $supUser->name);
        $this->assertSame('supervisor', $supUser->role);
        $this->assertSame(Supervisor::STATUS_ACTIVE, $sup->status);
        $this->assertSame('+201099001122', $sup->phone);
        $this->assertSame([$role->id], $sup->roles->pluck('id')->all());
        $this->assertNull($sup->department_id);

        // Still blocked from settings.edit after tampering attempt
        $this->actingAs($supUser)->get(route('settings.freeMinutes'))->assertStatus(403);

        // 2. Supervisor updates password cleanly and can log in with the new password
        $this->actingAs($supUser)
            ->put(route('password.update'), [
                'current_password' => 'SupPass123!',
                'new_password' => 'NewSupPass99!',
                'new_password_confirmation' => 'NewSupPass99!',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        auth()->logout();
        $this->post(route('admin.login.post'), [
            'email' => 'profile.sup@wartil.test',
            'password' => 'NewSupPass99!',
        ])->assertRedirect(route('admin.students'));

        // 3. Owner views Profile -> sees Owner badge, full-access authority card, and Support Channels card
        $this->actingAs($owner)
            ->get(route('profile'))
            ->assertOk()
            ->assertSee('مالك المنصة (Super Admin) — صلاحيات كاملة غير مقيدة على جميع الوحدات والسجلات')
            ->assertSee('قنوات الدعم الفني');
    }

    public function test_scenario_9_anti_self_escalation_and_privilege_escalation_defense(): void
    {
        $mgrRole = $this->createRole('مدير فريق', [
            ['supervisors', 'view'],
            ['supervisors', 'create'],
            ['supervisors', 'edit'],
            ['students', 'view'],
        ]);
        $settingsRole = $this->createRole('دور إعدادات', [['settings', 'edit']]);
        $subRole = $this->createRole('دور طلاب فرعي', [['students', 'view']]);

        [$mgrUser, $mgrSup] = $this->createSupervisor('مدير فريق محدود', 'mgr.limited@wartil.test', [$mgrRole]);

        // Cannot edit own supervisor record (403)
        $this->actingAs($mgrUser)->putJson(route('admin.supervisors.update', $mgrSup), [
            'name' => 'ترقية ذاتية',
            'email' => $mgrUser->email,
            'role_ids' => [$mgrRole->id, $settingsRole->id],
        ])->assertStatus(403);

        // Cannot grant unheld settings.edit to another supervisor (403)
        $this->actingAs($mgrUser)->postJson(route('admin.supervisors.store'), [
            'name' => 'مشرف مصعد',
            'email' => 'escalated.e2e@wartil.test',
            'role_ids' => [$settingsRole->id],
            'onboarding_mode' => 'instant',
            'password' => 'EscalatePass123!',
            'password_confirmation' => 'EscalatePass123!',
        ])->assertStatus(403);

        // CAN create subordinate with held students.view (201)
        $this->actingAs($mgrUser)->postJson(route('admin.supervisors.store'), [
            'name' => 'مشرف فرعي مصرح',
            'email' => 'sub.allowed@wartil.test',
            'role_ids' => [$subRole->id],
            'onboarding_mode' => 'instant',
            'password' => 'SubPass123!',
            'password_confirmation' => 'SubPass123!',
        ])->assertStatus(201);
    }

    public function test_scenario_10_department_and_role_safe_delete_vs_archive_lifecycle(): void
    {
        $owner = $this->createOwner();

        $dept = Department::create(['name' => 'قسم مؤقت مرتبط', 'slug' => 'temp-linked-dept', 'status' => 'active']);
        $role = $this->createRole('قالب مؤقت مرتبط', [['students', 'view']], 'all', [], $dept->id);
        [$supUser, $sup] = $this->createSupervisor('مشرف مرتبط', 'linked.sup@wartil.test', [$role], ['default_scope' => 'all'], [], $dept->id);

        // Linked Department & Role cannot be permanently deleted (422), CAN be archived & restored
        $this->actingAs($owner)->deleteJson(route('admin.departments.destroy', $dept))->assertStatus(422);
        $this->actingAs($owner)->deleteJson(route('admin.roles.destroy', $role))->assertStatus(422);

        $this->actingAs($owner)->patchJson(route('admin.departments.status', $dept))->assertOk()->assertJsonPath('department_status', 'archived');
        $this->actingAs($owner)->patchJson(route('admin.departments.status', $dept))->assertOk()->assertJsonPath('department_status', 'active');

        $this->actingAs($owner)->patchJson(route('admin.roles.status', $role))->assertOk()->assertJsonPath('role_status', 'archived');
        $this->actingAs($owner)->patchJson(route('admin.roles.status', $role))->assertOk()->assertJsonPath('role_status', 'active');

        // Unassign supervisor from department & role -> now permanent delete succeeds cleanly
        $this->actingAs($owner)->putJson(route('admin.supervisors.update', $sup), [
            'name' => $supUser->name,
            'email' => $supUser->email,
            'department_id' => null,
            'role_ids' => [],
        ])->assertOk();

        $this->actingAs($owner)->deleteJson(route('admin.roles.destroy', $role))->assertOk();
        $this->assertDatabaseMissing('roles', ['id' => $role->id]);

        $this->actingAs($owner)->deleteJson(route('admin.departments.destroy', $dept))->assertOk();
        $this->assertDatabaseMissing('departments', ['id' => $dept->id]);
    }

    public function test_scenario_11_view_only_vs_action_level_granularity_across_withdrawals_and_packages(): void
    {
        $cat = TeacherCategory::create(['name' => 'الفئة الأولى']);
        [, $teacher] = $this->createTeacher('معلم سحب', 'wd.tc@wartil.test', '+201055551111', $cat);
        $wd = WithdrawalRequest::create([
            'teacher_id' => $teacher->id,
            'amount' => 150,
            'account_number' => '01012341234',
            'status' => 'pending',
        ]);

        $pkg = Package::create([
            'name' => 'باقة اختبار الصلاحية',
            'base_minutes' => 60,
            'validity_days' => 30,
            'egypt_price' => 200,
            'status' => 'active',
        ]);

        $role = $this->createRole('مشرف سحوبات وباقات مقيد', [
            ['withdrawals', 'view'],
            ['withdrawals', 'approve'],
            ['packages', 'view'],
        ]);

        [$supUser] = $this->createSupervisor('مشرف دقة الإجراءات', 'granular@wartil.test', [$role]);

        // Withdrawals: view OK, reject 403, approve OK
        $this->actingAs($supUser)->get(route('admin.withdrawals.index'))->assertOk();
        $this->actingAs($supUser)->put(route('admin.withdrawals.update_status', $wd->id), ['status' => 'rejected'])->assertStatus(403);
        $this->actingAs($supUser)->put(route('admin.withdrawals.update_status', $wd->id), ['status' => 'approved'])->assertRedirect();
        $this->assertSame('approved', $wd->fresh()->status);

        // Packages: view OK (create/edit/delete buttons hidden), mutations 403
        $this->actingAs($supUser)->get(route('packages.index'))
            ->assertOk()
            ->assertSee('باقة اختبار الصلاحية')
            ->assertDontSee('إضافة باقة جديدة')
            ->assertDontSee('حذف الباقة');

        $this->actingAs($supUser)->post(route('packages.store'), ['name' => 'باقة غير مصرحة'])->assertStatus(403);
        $this->actingAs($supUser)->put(route('packages.update', $pkg->id), ['name' => 'معدل'])->assertStatus(403);
        $this->actingAs($supUser)->delete(route('packages.destroy', $pkg->id))->assertStatus(403);
    }

    public function test_scenario_12_pdf_guide_access_control_and_profile_custom_scope_chips(): void
    {
        $country = Country::create(['name' => 'المملكة العربية السعودية', 'code' => 'SA', 'region' => 'arab']);
        $track = Track::create(['name' => 'مسار الإجازة بالسند', 'status' => 'active']);
        $category = TeacherCategory::create(['name' => 'الفئة الذهبية']);

        $supViewRole = $this->createRole('عارض المشرفين', [['supervisors', 'view']], 'custom');
        $studentsOnlyRole = $this->createRole('عارض الطلاب', [['students', 'view']], 'custom');

        [$allowedSup] = $this->createSupervisor(
            'مشرف دليل PDF',
            'pdf.allowed@wartil.test',
            [$supViewRole],
            [
                'default_scope' => 'custom',
                'country_ids' => [$country->id],
                'track_ids' => [$track->id],
                'teacher_category_ids' => [$category->id],
            ]
        );

        [$deniedSup] = $this->createSupervisor('مشرف بدون دليل', 'pdf.denied@wartil.test', [$studentsOnlyRole]);

        // Authorized supervisor downloads valid %PDF- guide
        $pdfRes = $this->actingAs($allowedSup)->get(route('admin.supervisors.guide-pdf'))->assertOk();
        $pdfRes->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', (string) $pdfRes->getContent());

        // Unauthorized supervisor gets 403
        $this->actingAs($deniedSup)->get(route('admin.supervisors.guide-pdf'))->assertStatus(403);

        // Profile page renders exact resolved custom scope chips (Country, Track, Teacher Category)
        $this->actingAs($allowedSup)
            ->get(route('profile'))
            ->assertOk()
            ->assertSee('المملكة العربية السعودية')
            ->assertSee('مسار الإجازة بالسند')
            ->assertSee('الفئة الذهبية')
            ->assertSee('لا توجد حقول محجوبة');
    }
}
