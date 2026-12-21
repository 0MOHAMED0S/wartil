<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Country;
use App\Models\Coupon;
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
use App\Models\WithdrawalRequest;
use App\Services\AuditLogService;
use App\Services\SensitiveDataService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminAuditLogTest extends TestCase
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

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('teacher_application_status')->default('open');
            $table->boolean('free_minutes_enabled')->default(false);
            $table->integer('free_minutes_amount')->default(0);
            $table->integer('free_minutes_validity_days')->default(0);
            $table->timestamps();
        });

        Schema::create('contact_settings', function (Blueprint $table) {
            $table->id();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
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
            $table->decimal('remaining_minutes', 10, 2)->default(0);
            $table->timestamp('expires_at')->nullable();
            $table->string('status')->default('active');
            $table->boolean('is_gift')->default(false);
            $table->timestamps();
        });

        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->decimal('percent', 5, 2)->default(10);
            $table->integer('limit')->default(100);
            $table->integer('used')->default(0);
            $table->date('expiry_date')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('teacher_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->decimal('egypt_rate', 10, 2)->default(100);
            $table->decimal('arab_rate', 10, 2)->default(150);
            $table->decimal('foreign_rate', 10, 2)->default(200);
            $table->timestamps();
        });

        Schema::create('teacher_applications', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->string('gender')->default('male');
            $table->string('origin_country')->nullable();
            $table->string('residence_location')->nullable();
            $table->string('qualification')->nullable();
            $table->json('languages')->nullable();
            $table->integer('experience_years')->default(3);
            $table->integer('work_hours')->default(4);
            $table->string('online_experience')->nullable();
            $table->string('internet_quality')->nullable();
            $table->string('tech_skills')->nullable();
            $table->text('ijazas_text')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->string('cv_pdf_path')->nullable();
            $table->string('status')->default('pending');
            $table->timestamps();
        });

        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('teacher_application_id')->nullable();
            $table->foreignId('category_id')->nullable();
            $table->decimal('salary', 10, 2)->default(0);
            $table->decimal('balance', 10, 2)->default(0);
            $table->integer('minutes')->default(0);
            $table->boolean('is_online')->default(false);
            $table->string('profile_photo_path')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('tracks', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('target_group')->nullable();
            $table->string('marketing_value')->nullable();
            $table->string('icon')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('teacher_track', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('teacher_id')->nullable();
            $table->unsignedBigInteger('teacher_application_id')->nullable();
            $table->unsignedBigInteger('track_id');
            $table->timestamps();
        });

        Schema::create('teacher_application_tracks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('teacher_application_id');
            $table->unsignedBigInteger('track_id');
            $table->timestamps();
        });

        Schema::create('withdrawal_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id');
            $table->decimal('amount', 10, 2);
            $table->integer('minutes_deducted')->nullable();
            $table->string('account_number')->nullable();
            $table->text('notes')->nullable();
            $table->string('status')->default('pending');
            $table->timestamps();
        });

        // Execute real Phase 1 + Audit Log migrations
        foreach ([
            '2026_12_20_000002_create_departments_table.php',
            '2026_12_20_000003_create_roles_table.php',
            '2026_12_20_000004_create_role_permissions_table.php',
            '2026_12_20_000005_create_supervisors_table.php',
            '2026_12_20_000006_create_supervisor_roles_table.php',
            '2026_12_20_000007_create_supervisor_permission_overrides_table.php',
            '2026_12_20_000008_create_supervisor_invitations_table.php',
            '2026_12_20_000009_create_audit_logs_table.php',
        ] as $migrationFile) {
            $migration = require database_path('migrations/'.$migrationFile);
            $migration->up();
        }
    }

    private function createOwner(string $name = 'مالك المنصة', string $email = 'owner@wartil.test'): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('OwnerPass123!'),
            'role' => 'admin',
            'privacy_agree' => true,
        ]);
    }

    /**
     * @param  list<array{0: string, 1: string}>  $permissions
     * @param  list<string>  $hiddenFields
     */
    private function createSupervisorWithPermissions(
        string $name,
        string $email,
        array $permissions,
        array $hiddenFields = [],
        string $status = Supervisor::STATUS_ACTIVE
    ): User {
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('SupPass123!'),
            'role' => 'supervisor',
            'privacy_agree' => true,
        ]);

        $role = Role::create([
            'name' => 'دور '.Str::random(6),
            'slug' => 'role-'.Str::lower(Str::random(8)),
            'default_scope' => 'all',
            'hidden_fields' => $hiddenFields,
            'status' => 'active',
        ]);

        foreach ($permissions as [$mod, $act]) {
            RolePermission::create([
                'role_id' => $role->id,
                'module' => $mod,
                'action' => $act,
                'scope' => 'all',
            ]);
        }

        $supervisor = Supervisor::create([
            'user_id' => $user->id,
            'status' => $status,
            'scope_config' => ['default_scope' => 'all'],
            'hidden_fields' => $hiddenFields,
        ]);

        $supervisor->roles()->sync([$role->id]);

        return $user;
    }

    public function test_access_control_owner_and_permitted_supervisor_vs_unauthorized_supervisor(): void
    {
        $owner = $this->createOwner();
        $auditor = $this->createSupervisorWithPermissions(
            'مراجع التدقيق',
            'auditor@wartil.test',
            [['supervisors', 'view_audit'], ['supervisors', 'view']]
        );
        $viewerWithoutAudit = $this->createSupervisorWithPermissions(
            'مشرف بدون تدقيق',
            'noaudit@wartil.test',
            [['supervisors', 'view']]
        );

        // Owner accesses index & CSV export
        $this->actingAs($owner)
            ->get(route('admin.audit-logs.index'))
            ->assertOk()
            ->assertSee('سجل التدقيق والنشاط')
            ->assertSee('سجل للقراءة فقط (Append-Only)')
            ->assertSee(route('admin.audit-logs.export'));

        $this->actingAs($owner)
            ->get(route('admin.audit-logs.export'))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        // Supervisor WITH supervisors.view_audit accesses index & CSV export and sees quick button
        $this->actingAs($auditor)
            ->get(route('admin.audit-logs.index'))
            ->assertOk()
            ->assertSee('سجل التدقيق والنشاط');

        $this->actingAs($auditor)
            ->get(route('admin.supervisors.index'))
            ->assertOk()
            ->assertSee(route('admin.audit-logs.index'));

        $this->actingAs($auditor)
            ->get(route('admin.audit-logs.export'))
            ->assertOk();

        // Supervisor WITHOUT supervisors.view_audit gets 403 on both routes and does not see sidebar link
        $this->actingAs($viewerWithoutAudit)
            ->get(route('admin.audit-logs.index'))
            ->assertStatus(403);

        $this->actingAs($viewerWithoutAudit)
            ->get(route('admin.audit-logs.export'))
            ->assertStatus(403);

        $this->actingAs($viewerWithoutAudit)
            ->get(route('admin.supervisors.index'))
            ->assertOk()
            ->assertDontSee(route('admin.audit-logs.index'));
    }

    public function test_authentication_login_and_logout_recording_for_admin_and_supervisor(): void
    {
        $owner = $this->createOwner('مدير النظام', 'owner-auth@wartil.test');
        $supervisorUser = $this->createSupervisorWithPermissions(
            'مشرف الدخول',
            'sup-auth@wartil.test',
            [['supervisors', 'view_audit']]
        );

        RateLimiter::clear('owner-auth@wartil.test|127.0.0.1');
        RateLimiter::clear('sup-auth@wartil.test|127.0.0.1');

        // 1. Admin login
        $this->post(route('admin.login.post'), [
            'email' => 'owner-auth@wartil.test',
            'password' => 'OwnerPass123!',
        ])->assertRedirect(route('admin.dashboard'));

        $adminLoginLog = AuditLog::where('module', 'auth')
            ->where('action', 'login')
            ->where('actor_id', $owner->id)
            ->first();

        $this->assertNotNull($adminLoginLog);
        $this->assertSame('مدير النظام', $adminLoginLog->actor_name);
        $this->assertSame('admin', $adminLoginLog->actor_role);
        $this->assertNotEmpty($adminLoginLog->ip_address);
        $this->assertStringNotContainsString('OwnerPass123!', json_encode($adminLoginLog->toArray()));

        // 2. Admin logout
        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));

        $this->assertDatabaseHas('audit_logs', [
            'module' => 'auth',
            'action' => 'logout',
            'actor_id' => $owner->id,
            'actor_role' => 'admin',
        ]);

        // 3. Supervisor login (lands on audit-logs via smart landing fallback)
        $this->post(route('admin.login.post'), [
            'email' => 'sup-auth@wartil.test',
            'password' => 'SupPass123!',
        ])->assertRedirect(route('admin.audit-logs.index'));

        $supLoginLog = AuditLog::where('module', 'auth')
            ->where('action', 'login')
            ->where('actor_id', $supervisorUser->id)
            ->first();

        $this->assertNotNull($supLoginLog);
        $this->assertSame('supervisor', $supLoginLog->actor_role);
        $this->assertStringNotContainsString('SupPass123!', json_encode($supLoginLog->toArray()));
    }

    public function test_supervisor_department_and_role_lifecycle_recording(): void
    {
        $owner = $this->createOwner();

        // 1. Department: create -> update -> archive -> restore -> delete
        $this->actingAs($owner)
            ->postJson(route('admin.departments.store'), [
                'name' => 'قسم الجودة التدقيقية',
                'description' => 'متابعة الجودة',
            ])
            ->assertCreated();

        $dept = Department::where('name', 'قسم الجودة التدقيقية')->firstOrFail();

        $this->actingAs($owner)
            ->putJson(route('admin.departments.update', $dept), [
                'name' => 'قسم الجودة المطوّر',
                'description' => 'وصف محدّث',
            ])
            ->assertOk();

        $this->actingAs($owner)
            ->patchJson(route('admin.departments.status', $dept))
            ->assertOk();

        $this->actingAs($owner)
            ->patchJson(route('admin.departments.status', $dept))
            ->assertOk();

        $this->actingAs($owner)
            ->deleteJson(route('admin.departments.destroy', $dept))
            ->assertOk();

        foreach (['create', 'update', 'archive', 'restore', 'delete'] as $action) {
            $this->assertDatabaseHas('audit_logs', [
                'module' => 'departments',
                'action' => $action,
                'subject_id' => $dept->id,
            ]);
        }

        // 2. Role: create -> update -> duplicate -> archive -> restore -> delete
        $this->actingAs($owner)
            ->postJson(route('admin.roles.store'), [
                'name' => 'دور المراجعة',
                'default_scope' => 'all',
                'permissions' => ['students.view'],
            ])
            ->assertCreated();

        $role = Role::where('name', 'دور المراجعة')->firstOrFail();

        $this->actingAs($owner)
            ->putJson(route('admin.roles.update', $role), [
                'name' => 'دور المراجعة الشاملة',
                'default_scope' => 'custom',
                'permissions' => ['students.view', 'students.edit'],
            ])
            ->assertOk();

        $dupResp = $this->actingAs($owner)
            ->postJson(route('admin.roles.duplicate', $role))
            ->assertCreated();
        $dupRoleId = (int) $dupResp->json('role.id');

        $this->actingAs($owner)
            ->patchJson(route('admin.roles.status', $role))
            ->assertOk();

        $this->actingAs($owner)
            ->patchJson(route('admin.roles.status', $role))
            ->assertOk();

        $this->actingAs($owner)
            ->deleteJson(route('admin.roles.destroy', $dupRoleId))
            ->assertOk();

        foreach (['create', 'update', 'archive', 'restore'] as $action) {
            $this->assertDatabaseHas('audit_logs', [
                'module' => 'roles',
                'action' => $action,
                'subject_id' => $role->id,
            ]);
        }
        $this->assertDatabaseHas('audit_logs', [
            'module' => 'roles',
            'action' => 'duplicate',
            'subject_id' => $dupRoleId,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'module' => 'roles',
            'action' => 'delete',
            'subject_id' => $dupRoleId,
        ]);

        // 3. Supervisor: invite create -> resend -> accept -> update (with password) -> suspend -> activate -> archive
        $createResp = $this->actingAs($owner)
            ->postJson(route('admin.supervisors.store'), [
                'name' => 'طارق المشرف',
                'email' => 'tarek-audit@wartil.test',
                'phone' => '01011223344',
                'role_ids' => [$role->id],
                'default_scope' => 'all',
                'onboarding_mode' => 'invite',
            ])
            ->assertCreated();

        $supId = (int) $createResp->json('supervisor_id');
        $supervisor = Supervisor::findOrFail($supId);

        $resendResp = $this->actingAs($owner)
            ->postJson(route('admin.supervisors.resend_invite', $supervisor))
            ->assertOk();

        $activationUrl = (string) $resendResp->json('activation_url');
        $token = basename((string) parse_url($activationUrl, PHP_URL_PATH));

        // Accept invitation (public route)
        auth()->logout();
        $this->post(route('admin.supervisors.invite.activate', ['token' => $token]), [
            'password' => 'MyNewSupPass99!',
            'password_confirmation' => 'MyNewSupPass99!',
        ])->assertRedirect(route('admin.login'));

        // Update supervisor with new password
        $this->actingAs($owner)
            ->putJson(route('admin.supervisors.update', $supervisor), [
                'name' => 'طارق المحدث',
                'email' => 'tarek-audit@wartil.test',
                'phone' => '01055667788',
                'role_ids' => [$role->id],
                'default_scope' => 'custom',
                'password' => 'UpdatedSupPass88!',
                'password_confirmation' => 'UpdatedSupPass88!',
            ])
            ->assertOk();

        // Suspend -> Activate -> Archive
        $this->actingAs($owner)
            ->patchJson(route('admin.supervisors.status', $supervisor), ['status' => 'suspended'])
            ->assertOk();

        $this->actingAs($owner)
            ->patchJson(route('admin.supervisors.status', $supervisor), ['status' => 'active'])
            ->assertOk();

        $this->actingAs($owner)
            ->patchJson(route('admin.supervisors.status', $supervisor), ['status' => 'archived'])
            ->assertOk();

        foreach (['create', 'invite_sent', 'invite_resent', 'invite_accepted', 'update', 'suspend', 'activate', 'archive'] as $action) {
            $this->assertDatabaseHas('audit_logs', [
                'module' => 'supervisors',
                'action' => $action,
                'subject_id' => $supervisor->id,
            ]);
        }

        // Verify NO passwords or invitation tokens leaked in any supervisor audit log
        $allLogsJson = json_encode(AuditLog::where('module', 'supervisors')->get()->toArray());
        $this->assertStringNotContainsString('MyNewSupPass99!', (string) $allLogsJson);
        $this->assertStringNotContainsString('UpdatedSupPass88!', (string) $allLogsJson);
        $this->assertStringNotContainsString($token, (string) $allLogsJson);
    }

    public function test_withdrawal_student_teacher_and_operational_actions_recording(): void
    {
        $owner = $this->createOwner();

        $country = Country::create([
            'name' => 'مصر',
            'code' => 'EG',
            'currency_code' => 'EGP',
            'currency_name' => 'جنيه',
            'rate_to_usd' => 50,
            'region' => 'egypt',
        ]);

        // Student update + export
        $studentUser = User::create([
            'name' => 'أحمد الطالب',
            'email' => 'student-audit@wartil.test',
            'password' => Hash::make('StudentPass123!'),
            'role' => 'student',
            'privacy_agree' => true,
        ]);
        Student::create([
            'user_id' => $studentUser->id,
            'country_id' => $country->id,
            'phone' => '01000001111',
            'gender' => 'male',
        ]);

        $this->actingAs($owner)
            ->put(route('admin.students.update', $studentUser->id), [
                'name' => 'أحمد محمود',
                'phone' => '01099998888',
                'gender' => 'male',
                'country_id' => $country->id,
            ])
            ->assertRedirect(route('admin.students'));

        $studentUpdateLog = AuditLog::where('module', 'students')->where('action', 'update')->first();
        $this->assertNotNull($studentUpdateLog);
        $this->assertSame('أحمد الطالب', $studentUpdateLog->old_values['name']);
        $this->assertSame('أحمد محمود', $studentUpdateLog->new_values['name']);
        $this->assertSame('01000001111', $studentUpdateLog->old_values['phone']);
        $this->assertSame('01099998888', $studentUpdateLog->new_values['phone']);

        $this->actingAs($owner)
            ->get(route('admin.students.export'))
            ->assertOk();

        $this->assertDatabaseHas('audit_logs', [
            'module' => 'students',
            'action' => 'export',
        ]);

        // Withdrawals: approve & reject
        $category = TeacherCategory::create([
            'name' => 'الفئة الأولى',
            'egypt_rate' => 100,
            'arab_rate' => 150,
            'foreign_rate' => 200,
        ]);
        $teacherUser = User::create([
            'name' => 'الشيخ كريم',
            'email' => 'teacher-w@wartil.test',
            'password' => Hash::make('TeacherPass123!'),
            'role' => 'teacher',
            'privacy_agree' => true,
        ]);
        $teacher = Teacher::create([
            'user_id' => $teacherUser->id,
            'category_id' => $category->id,
            'balance' => 1000,
            'minutes' => 600,
        ]);

        $w1 = WithdrawalRequest::create([
            'teacher_id' => $teacher->id,
            'amount' => 300,
            'minutes_deducted' => 180,
            'account_number' => '01012345678',
            'status' => 'pending',
        ]);
        $w2 = WithdrawalRequest::create([
            'teacher_id' => $teacher->id,
            'amount' => 150,
            'minutes_deducted' => 90,
            'account_number' => '01087654321',
            'status' => 'pending',
        ]);

        $this->actingAs($owner)
            ->put(route('admin.withdrawals.update_status', $w1->id), ['status' => 'approved'])
            ->assertRedirect();

        $this->actingAs($owner)
            ->put(route('admin.withdrawals.update_status', $w2->id), ['status' => 'rejected'])
            ->assertRedirect();

        $approveLog = AuditLog::where('module', 'withdrawals')->where('action', 'approve')->where('subject_id', $w1->id)->first();
        $this->assertNotNull($approveLog);
        $this->assertSame('pending', $approveLog->old_values['status']);
        $this->assertSame('approved', $approveLog->new_values['status']);
        $this->assertEquals(300.0, $approveLog->new_values['amount']);

        $rejectLog = AuditLog::where('module', 'withdrawals')->where('action', 'reject')->where('subject_id', $w2->id)->first();
        $this->assertNotNull($rejectLog);
        $this->assertSame('pending', $rejectLog->old_values['status']);
        $this->assertSame('rejected', $rejectLog->new_values['status']);
        $this->assertEquals(150.0, $rejectLog->new_values['amount']);

        // Teacher application approve + reject + export
        $appApprove = Teacher_application::create([
            'full_name' => 'الشيخ يوسف',
            'email' => 'youssef-app@wartil.test',
            'phone' => '01044445555',
            'status' => 'pending',
        ]);
        $appReject = Teacher_application::create([
            'full_name' => 'المتقدم خالد',
            'email' => 'khaled-app@wartil.test',
            'phone' => '01066667777',
            'status' => 'pending',
        ]);

        $this->actingAs($owner)
            ->post(route('teacher.approve', $appApprove->id), [
                'email' => 'youssef-approved@wartil.test',
                'password' => 'TeacherSecret99!',
                'category_id' => $category->id,
            ])
            ->assertRedirect();

        $this->actingAs($owner)
            ->post(route('teacher.reject', $appReject->id))
            ->assertRedirect();

        $this->actingAs($owner)
            ->get(route('admin.teachers.export'))
            ->assertOk();

        $teacherApproveLog = AuditLog::where('module', 'teachers')->where('action', 'approve')->where('subject_id', $appApprove->id)->first();
        $this->assertNotNull($teacherApproveLog);
        $this->assertStringNotContainsString('TeacherSecret99!', json_encode($teacherApproveLog->toArray()));

        $this->assertDatabaseHas('audit_logs', ['module' => 'teachers', 'action' => 'reject', 'subject_id' => $appReject->id]);
        $this->assertDatabaseHas('audit_logs', ['module' => 'teachers', 'action' => 'export']);

        // Packages, Coupons, Tracks, Settings
        $this->actingAs($owner)->post(route('packages.store'), [
            'name' => 'باقة التدقيق',
            'description' => 'باقة اختبار لتدقيق إنشاء وحذف الباقات',
            'egypt_price' => 250,
            'arab_price' => 500,
            'foreign_price' => 750,
            'discount' => 0,
            'base_minutes' => 120,
            'bonus_minutes' => 10,
            'validity_days' => 30,
            'show_in_egypt' => 1,
        ])->assertRedirect(route('packages.index'));
        $pkg = Package::where('name', 'باقة التدقيق')->firstOrFail();

        $this->actingAs($owner)->delete(route('packages.destroy', $pkg))->assertRedirect(route('packages.index'));
        $this->assertDatabaseHas('audit_logs', ['module' => 'packages', 'action' => 'create', 'subject_id' => $pkg->id]);
        $this->assertDatabaseHas('audit_logs', ['module' => 'packages', 'action' => 'delete', 'subject_id' => $pkg->id]);

        $this->actingAs($owner)->post(route('coupons.store'), [
            'code' => 'AUDIT20',
            'percent' => 20,
            'limit' => 50,
            'expiry_date' => now()->addMonth()->format('Y-m-d'),
            'is_active' => 1,
        ])->assertRedirect();
        $coupon = Coupon::where('code', 'AUDIT20')->firstOrFail();
        $this->actingAs($owner)->delete(route('coupons.destroy', $coupon->id))->assertRedirect();
        $this->assertDatabaseHas('audit_logs', ['module' => 'coupons', 'action' => 'create', 'subject_id' => $coupon->id]);
        $this->assertDatabaseHas('audit_logs', ['module' => 'coupons', 'action' => 'delete', 'subject_id' => $coupon->id]);

        $this->actingAs($owner)->post(route('tracks.store'), [
            'name' => 'مسار التلاوة',
            'description' => 'مسار تجريبي متكامل لاختبار سجل التدقيق',
            'status' => 'active',
        ])->assertRedirect();
        $track = Track::where('name', 'مسار التلاوة')->firstOrFail();
        $this->actingAs($owner)->delete(route('tracks.destroy', $track))->assertRedirect();
        $this->assertDatabaseHas('audit_logs', ['module' => 'tracks', 'action' => 'create', 'subject_id' => $track->id]);
        $this->assertDatabaseHas('audit_logs', ['module' => 'tracks', 'action' => 'delete', 'subject_id' => $track->id]);

        Setting::create(['teacher_application_status' => 'open']);
        $this->actingAs($owner)->post(route('settings.updateFreeMinutes'), [
            'free_minutes_enabled' => 1,
            'free_minutes_amount' => 15,
            'free_minutes_validity_days' => 7,
        ])->assertRedirect();

        $settingsLog = AuditLog::where('module', 'settings')->where('action', 'update')->latest('id')->first();
        $this->assertNotNull($settingsLog);
        $this->assertSame(15, $settingsLog->new_values['free_minutes_amount']);
    }

    public function test_secret_redaction_and_sensitive_data_masking_for_restricted_supervisors(): void
    {
        $owner = $this->createOwner();
        $restrictedAuditor = $this->createSupervisorWithPermissions(
            'مراجع مقيّد الحقول',
            'masked-auditor@wartil.test',
            [['supervisors', 'view_audit']],
            ['contact_info', 'payouts']
        );

        /** @var AuditLogService $service */
        $service = app(AuditLogService::class);

        // 1. Secret redaction before persistence
        $secretLog = $service->log(
            'settings',
            'update',
            'اختبار تنقية الأسرار',
            null,
            'اختبار أمني',
            [
                'password' => 'PlainSecret123!',
                'current_password' => 'OldSecret456!',
                '_token' => 'csrf_tok_999',
                'remember_token' => 'rem_tok_888',
                'nested' => [
                    'webhook_secret' => 'whsec_live_secret_value',
                    'api_token' => 'tok_live_abc',
                    'safe_flag' => true,
                ],
                'raw_pem' => "-----BEGIN PRIVATE KEY-----\nABCDEF\n-----END PRIVATE KEY-----",
            ],
            [
                'password_confirmation' => 'NewSecret789!',
                'stripe_key' => 'sk_live_never_store_this',
                'visible_setting' => 'enabled',
            ],
            $owner
        );

        $this->assertNotNull($secretLog);
        $persistedJson = json_encode($secretLog->fresh()->toArray());
        foreach ([
            'PlainSecret123!',
            'OldSecret456!',
            'NewSecret789!',
            'csrf_tok_999',
            'rem_tok_888',
            'whsec_live_secret_value',
            'tok_live_abc',
            'BEGIN PRIVATE KEY',
            'sk_live_never_store_this',
        ] as $forbiddenSecret) {
            $this->assertStringNotContainsString($forbiddenSecret, (string) $persistedJson);
        }
        $this->assertTrue($secretLog->old_values['nested']['safe_flag']);
        $this->assertSame('enabled', $secretLog->new_values['visible_setting']);

        // 2. SensitiveDataService masking for non-owner supervisors
        $service->log(
            'students',
            'update',
            'تحديث بيانات الطالب علي وتواصل على secret-student@wartil.test',
            null,
            'الطالب: علي حسن',
            [
                'email' => 'old-student@wartil.test',
                'phone' => '01099887766',
                'amount' => 750.50,
                'account_number' => 'EG990011223344',
                'name' => 'علي حسن',
            ],
            [
                'email' => 'secret-student@wartil.test',
                'phone' => '01233445566',
                'amount' => 920.00,
                'account_number' => 'EG887766554433',
                'name' => 'علي حسن المحدث',
            ],
            $owner
        );

        // Owner sees raw unmasked values in page & CSV
        $ownerHtml = $this->actingAs($owner)
            ->get(route('admin.audit-logs.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('secret-student@wartil.test', (string) $ownerHtml);
        $this->assertStringContainsString('01233445566', (string) $ownerHtml);
        $this->assertStringContainsString('EG887766554433', (string) $ownerHtml);

        // Restricted auditor MUST NOT see raw email, phone, payout amount, or bank account in HTML or CSV
        $restrictedHtml = $this->actingAs($restrictedAuditor)
            ->get(route('admin.audit-logs.index'))
            ->assertOk()
            ->getContent();

        foreach ([
            'old-student@wartil.test',
            'secret-student@wartil.test',
            '01099887766',
            '01233445566',
            '750.5',
            '920',
            'EG990011223344',
            'EG887766554433',
        ] as $leakedValue) {
            $this->assertStringNotContainsString($leakedValue, (string) $restrictedHtml);
        }
        $this->assertStringContainsString(SensitiveDataService::DEFAULT_PLACEHOLDER, (string) $restrictedHtml);

        $csvResponse = $this->actingAs($restrictedAuditor)
            ->get(route('admin.audit-logs.export'))
            ->assertOk();
        $csvContent = $csvResponse->streamedContent();

        foreach ([
            'old-student@wartil.test',
            'secret-student@wartil.test',
            '01099887766',
            '01233445566',
            'EG990011223344',
            'EG887766554433',
        ] as $leakedValue) {
            $this->assertStringNotContainsString($leakedValue, $csvContent);
        }
        $this->assertStringContainsString(SensitiveDataService::DEFAULT_PLACEHOLDER, $csvContent);
    }

    public function test_server_side_filtering_pagination_kpis_and_utf8_csv_export(): void
    {
        $owner = $this->createOwner('الأدمن الأول', 'owner1@wartil.test');
        $otherActor = $this->createSupervisorWithPermissions(
            'المشرف الثاني',
            'sup2@wartil.test',
            [['supervisors', 'view_audit']]
        );

        $yesterday = now()->subDay();
        $today = now();

        AuditLog::create([
            'actor_id' => $owner->id,
            'actor_name' => $owner->name,
            'actor_role' => 'admin',
            'module' => 'withdrawals',
            'action' => 'approve',
            'subject_label' => 'طلب سحب #101',
            'description' => 'اعتماد سحب مالي فريد-101',
            'ip_address' => '10.10.10.1',
            'created_at' => $today,
        ]);

        AuditLog::create([
            'actor_id' => $otherActor->id,
            'actor_name' => $otherActor->name,
            'actor_role' => 'supervisor',
            'module' => 'students',
            'action' => 'update',
            'subject_label' => '=FORMULA_INJECTION()',
            'description' => 'تعديل بيانات طالب فريد-202',
            'ip_address' => '10.10.10.2',
            'created_at' => $yesterday,
        ]);

        // 1. Filter by module + action
        $this->actingAs($owner)
            ->get(route('admin.audit-logs.index', ['module' => 'withdrawals', 'action' => 'approve']))
            ->assertOk()
            ->assertSee('اعتماد سحب مالي فريد-101')
            ->assertDontSee('تعديل بيانات طالب فريد-202');

        // 2. Filter by actor_id
        $this->actingAs($owner)
            ->get(route('admin.audit-logs.index', ['actor_id' => $otherActor->id]))
            ->assertOk()
            ->assertSee('تعديل بيانات طالب فريد-202')
            ->assertDontSee('اعتماد سحب مالي فريد-101');

        // 3. Filter by date range (today only)
        $this->actingAs($owner)
            ->get(route('admin.audit-logs.index', [
                'date_from' => $today->format('Y-m-d'),
                'date_to' => $today->format('Y-m-d'),
            ]))
            ->assertOk()
            ->assertSee('اعتماد سحب مالي فريد-101')
            ->assertDontSee('تعديل بيانات طالب فريد-202');

        // 4. Filter by search (IP or description)
        $this->actingAs($owner)
            ->get(route('admin.audit-logs.index', ['search' => '10.10.10.2']))
            ->assertOk()
            ->assertSee('تعديل بيانات طالب فريد-202')
            ->assertDontSee('اعتماد سحب مالي فريد-101');

        // 5. Filtered CSV export (UTF-8 BOM + exact filtered row + formula neutralization)
        $csvResponse = $this->actingAs($owner)
            ->get(route('admin.audit-logs.export', ['module' => 'students']))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $csv = $csvResponse->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('تعديل بيانات طالب فريد-202', $csv);
        $this->assertStringNotContainsString('اعتماد سحب مالي فريد-101', $csv);
        $this->assertStringContainsString("'=FORMULA_INJECTION()", $csv);
    }

    public function test_fault_isolation_never_crashes_business_action_if_audit_table_is_missing(): void
    {
        $owner = $this->createOwner();
        Schema::dropIfExists('audit_logs');

        // Legitimate department creation MUST still succeed cleanly even if audit_logs table is absent
        $this->actingAs($owner)
            ->postJson(route('admin.departments.store'), [
                'name' => 'قسم معزول عن الأخطاء',
                'description' => 'يجب أن ينجح حتى لو تعطل سجل التدقيق',
            ])
            ->assertCreated();

        $this->assertDatabaseHas('departments', ['name' => 'قسم معزول عن الأخطاء']);
    }
}
