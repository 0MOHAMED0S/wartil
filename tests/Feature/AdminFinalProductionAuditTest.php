<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Country;
use App\Models\Department;
use App\Models\Role;
use App\Models\RolePermission;
use App\Models\Student;
use App\Models\Supervisor;
use App\Models\SupervisorInvitation;
use App\Models\Teacher;
use App\Models\Teacher_application;
use App\Models\TeacherCategory;
use App\Models\Track;
use App\Models\User;
use App\Models\WithdrawalRequest;
use App\Services\DataScopeService;
use App\Services\PermissionService;
use App\Services\SensitiveDataService;
use Database\Seeders\SupervisorDefaultsSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminFinalProductionAuditTest extends TestCase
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

        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 5)->nullable();
            $table->string('currency_code')->default('EGP');
            $table->string('currency_name')->default('جنيه');
            $table->decimal('rate_to_usd', 15, 6)->default(1);
            $table->string('region')->default('egypt');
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

        Schema::create('teacher_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->decimal('egypt_rate', 10, 2)->default(100);
            $table->decimal('arab_rate', 10, 2)->default(125);
            $table->decimal('foreign_rate', 10, 2)->default(150);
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
            $table->string('email');
            $table->string('phone')->nullable();
            $table->string('gender')->default('male');
            $table->string('origin_country')->nullable();
            $table->string('status')->default('pending');
            $table->string('profile_photo_path')->nullable();
            $table->string('cv_pdf_path')->nullable();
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
            $table->decimal('salary', 10, 2)->default(0);
            $table->decimal('balance', 10, 2)->default(0);
            $table->integer('minutes')->default(0);
            $table->boolean('is_online')->default(false);
            $table->string('profile_photo_path')->nullable();
            $table->timestamps();
            $table->softDeletes();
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

    private function createOwner(string $name = 'مالك المنصة', string $email = 'owner.final@wartil.test'): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('OwnerPass123!'),
            'role' => 'admin',
            'privacy_agree' => true,
        ]);
    }

    public function test_1_production_seeders_idempotency_validity_and_live_permission_enforcement(): void
    {
        // First run seeds all 6 production departments and 9 role templates
        (new SupervisorDefaultsSeeder)->run();

        $expectedDeptSlugs = [
            'general-supervision',
            'teachers-academic',
            'students-operations',
            'finance-accounting',
            'support-quality',
            'marketing-growth',
        ];
        $expectedRoleSlugs = [
            'operations-director',
            'teachers-manager',
            'teachers-reviewer',
            'students-coordinator',
            'students-viewer',
            'financial-accountant',
            'financial-auditor',
            'quality-support-agent',
            'marketing-specialist',
        ];

        $this->assertDatabaseCount('departments', 6);
        $this->assertDatabaseCount('roles', 9);
        foreach ($expectedDeptSlugs as $slug) {
            $this->assertDatabaseHas('departments', ['slug' => $slug, 'status' => 'active']);
        }
        foreach ($expectedRoleSlugs as $slug) {
            $this->assertDatabaseHas('roles', ['slug' => $slug, 'status' => 'active', 'is_system' => false]);
        }

        $firstPermsCount = RolePermission::count();
        $this->assertGreaterThan(30, $firstPermsCount);

        // Second run MUST be 100% idempotent with ZERO duplicates
        (new SupervisorDefaultsSeeder)->run();
        $this->assertDatabaseCount('departments', 6);
        $this->assertDatabaseCount('roles', 9);
        $this->assertSame($firstPermsCount, RolePermission::count());

        // Validate every single seeded permission strictly exists in config('permissions.modules')
        /** @var PermissionService $permService */
        $permService = app(PermissionService::class);
        foreach (RolePermission::all() as $rp) {
            $this->assertTrue(
                $permService->isValidPermission($rp->module, $rp->action),
                "Invalid seeded permission: {$rp->module}.{$rp->action}"
            );
        }

        // Live enforcement check on seeded 'teachers-reviewer' role
        $reviewerRole = Role::where('slug', 'teachers-reviewer')->firstOrFail();
        $reviewerUser = User::create([
            'name' => 'مراجع المعلمين',
            'email' => 'reviewer.seed@wartil.test',
            'password' => Hash::make('SupPass123!'),
            'role' => 'supervisor',
            'privacy_agree' => true,
        ]);
        $reviewerSup = Supervisor::create([
            'user_id' => $reviewerUser->id,
            'department_id' => $reviewerRole->department_id,
            'status' => Supervisor::STATUS_ACTIVE,
            'scope_config' => ['default_scope' => 'all'],
        ]);
        $reviewerSup->roles()->sync([$reviewerRole->id]);

        /** @var SensitiveDataService $sensitiveService */
        $sensitiveService = app(SensitiveDataService::class);
        $this->assertTrue($permService->can($reviewerUser, 'teachers', 'approve'));
        $this->assertTrue($permService->can($reviewerUser, 'teachers', 'reject'));
        $this->assertTrue($permService->can($reviewerUser, 'tracks', 'view'));
        $this->assertFalse($permService->can($reviewerUser, 'withdrawals', 'approve'));
        $this->assertFalse($permService->can($reviewerUser, 'students', 'view'));
        $this->assertTrue($sensitiveService->isHidden($reviewerUser, 'balances'));
        $this->assertTrue($sensitiveService->isHidden($reviewerUser, 'payouts'));
        $this->assertFalse($sensitiveService->isHidden($reviewerUser, 'documents'));

        // Live enforcement check on seeded 'financial-accountant' role
        $acctRole = Role::where('slug', 'financial-accountant')->firstOrFail();
        $acctUser = User::create([
            'name' => 'المحاسب المالي',
            'email' => 'accountant.seed@wartil.test',
            'password' => Hash::make('SupPass123!'),
            'role' => 'supervisor',
            'privacy_agree' => true,
        ]);
        $acctSup = Supervisor::create([
            'user_id' => $acctUser->id,
            'department_id' => $acctRole->department_id,
            'status' => Supervisor::STATUS_ACTIVE,
            'scope_config' => ['default_scope' => 'all'],
        ]);
        $acctSup->roles()->sync([$acctRole->id]);

        $this->assertTrue($permService->can($acctUser, 'withdrawals', 'approve'));
        $this->assertTrue($permService->can($acctUser, 'withdrawals', 'reject'));
        $this->assertTrue($permService->can($acctUser, 'packages', 'edit'));
        $this->assertFalse($permService->can($acctUser, 'supervisors', 'view'));
        $this->assertTrue($sensitiveService->isHidden($acctUser, 'documents'));
        $this->assertTrue($sensitiveService->isHidden($acctUser, 'recordings'));
    }

    public function test_2_supervisor_create_invite_and_instant_modes_with_enriched_arabic_audit_snapshot(): void
    {
        (new SupervisorDefaultsSeeder)->run();
        $owner = $this->createOwner();

        $dept = Department::where('slug', 'students-operations')->firstOrFail();
        $role = Role::where('slug', 'students-coordinator')->firstOrFail();
        $eg = Country::create(['name' => 'مصر', 'code' => 'EG']);
        $track = Track::create(['name' => 'مسار الحفظ', 'status' => 'active']);
        $cat = TeacherCategory::create(['name' => 'الفئة الأولى']);

        // 1. Invite mode
        $inviteRes = $this->actingAs($owner)->postJson(route('admin.supervisors.store'), [
            'name' => 'خالد مشرف الدعوة',
            'email' => 'khaled.invite@wartil.test',
            'phone' => '01012340001',
            'department_id' => $dept->id,
            'manager_id' => $owner->id,
            'role_ids' => [$role->id],
            'default_scope' => 'custom',
            'scope_config' => [
                'country_ids' => [$eg->id],
                'track_ids' => [$track->id],
                'teacher_category_ids' => [$cat->id],
            ],
            'hidden_fields' => ['contact_info'],
            'overrides' => [
                ['module' => 'students', 'action' => 'delete', 'effect' => 'deny'],
                ['module' => 'packages', 'action' => 'view', 'effect' => 'allow'],
            ],
            'onboarding_mode' => 'invite',
        ])->assertCreated();

        $inviteSupId = (int) $inviteRes->json('supervisor_id');
        $inviteToken = basename((string) parse_url((string) $inviteRes->json('activation_url'), PHP_URL_PATH));

        $createLog = AuditLog::where('module', 'supervisors')
            ->where('action', 'create')
            ->where('subject_id', $inviteSupId)
            ->firstOrFail();

        $this->assertSame($dept->name, $createLog->new_values['department']);
        $this->assertSame($owner->name, $createLog->new_values['manager']);
        $this->assertSame([$role->name], $createLog->new_values['roles']);
        $this->assertSame(['مصر'], $createLog->new_values['scope_countries']);
        $this->assertSame(['مسار الحفظ'], $createLog->new_values['scope_tracks']);
        $this->assertSame(['الفئة الأولى'], $createLog->new_values['scope_categories']);
        $this->assertSame('دعوة آمنة بالبريد', $createLog->new_values['onboarding_mode']);
        $this->assertNotEmpty($createLog->new_values['allow_overrides']);
        $this->assertNotEmpty($createLog->new_values['deny_overrides']);
        $this->assertStringNotContainsString($inviteToken, json_encode($createLog->toArray()));

        // 2. Instant mode
        $instantRes = $this->actingAs($owner)->postJson(route('admin.supervisors.store'), [
            'name' => 'عمر مشرف فوري',
            'email' => 'omar.instant@wartil.test',
            'department_id' => $dept->id,
            'role_ids' => [$role->id],
            'default_scope' => 'all',
            'onboarding_mode' => 'instant',
            'password' => 'UltraSecretPass99!',
            'password_confirmation' => 'UltraSecretPass99!',
        ])->assertCreated();

        $instantLog = AuditLog::where('module', 'supervisors')
            ->where('action', 'create')
            ->where('subject_id', (int) $instantRes->json('supervisor_id'))
            ->firstOrFail();

        $this->assertSame('تفعيل فوري بكلمة مرور', $instantLog->new_values['onboarding_mode']);
        $this->assertStringNotContainsString('UltraSecretPass99!', json_encode($instantLog->toArray()));
    }

    public function test_3_supervisor_complex_update_smart_diff_audit_and_permission_enforcement(): void
    {
        (new SupervisorDefaultsSeeder)->run();
        $owner = $this->createOwner();

        $deptA = Department::where('slug', 'students-operations')->firstOrFail();
        $deptB = Department::where('slug', 'finance-accounting')->firstOrFail();
        $roleA = Role::where('slug', 'students-coordinator')->firstOrFail();
        $roleB = Role::where('slug', 'financial-accountant')->firstOrFail();
        $eg = Country::create(['name' => 'مصر', 'code' => 'EG']);
        $sa = Country::create(['name' => 'السعودية', 'code' => 'SA']);

        $createRes = $this->actingAs($owner)->postJson(route('admin.supervisors.store'), [
            'name' => 'سامي المشرف',
            'email' => 'sami.diff@wartil.test',
            'department_id' => $deptA->id,
            'role_ids' => [$roleA->id],
            'default_scope' => 'custom',
            'scope_config' => ['country_ids' => [$eg->id]],
            'onboarding_mode' => 'instant',
            'password' => 'InitPass123!',
            'password_confirmation' => 'InitPass123!',
        ])->assertCreated();

        $sup = Supervisor::with('user')->findOrFail((int) $createRes->json('supervisor_id'));

        // Update department, roles, scope country, and add explicit DENY on withdrawals.approve (which roleB allows)
        $this->actingAs($owner)->putJson(route('admin.supervisors.update', $sup), [
            'name' => 'سامي المشرف', // unchanged
            'email' => 'sami.diff@wartil.test', // unchanged
            'department_id' => $deptB->id,
            'role_ids' => [$roleB->id],
            'default_scope' => 'custom',
            'scope_config_submitted' => 1,
            'scope_config' => ['country_ids' => [$sa->id]],
            'hidden_fields' => ['payouts'],
            'overrides' => [
                ['module' => 'withdrawals', 'action' => 'approve', 'effect' => 'deny'],
                ['module' => 'calls', 'action' => 'view', 'effect' => 'allow'],
            ],
        ])->assertOk();

        // Explicit DENY beats roleB's allow on withdrawals.approve; explicit ALLOW grants calls.view
        /** @var PermissionService $permService */
        $permService = app(PermissionService::class);
        $supUser = $sup->user->fresh();
        $this->assertFalse($permService->can($supUser, 'withdrawals', 'approve'));
        $this->assertTrue($permService->can($supUser, 'withdrawals', 'reject'));
        $this->assertTrue($permService->can($supUser, 'calls', 'view'));

        // Smart Diff Audit Log: contains ONLY changed keys (no unchanged email/name noise!)
        $updateLog = AuditLog::where('module', 'supervisors')
            ->where('action', 'update')
            ->where('subject_id', $sup->id)
            ->latest('id')
            ->firstOrFail();

        $this->assertArrayNotHasKey('name', $updateLog->new_values);
        $this->assertArrayNotHasKey('email', $updateLog->new_values);
        $this->assertSame($deptA->name, $updateLog->old_values['department']);
        $this->assertSame($deptB->name, $updateLog->new_values['department']);
        $this->assertSame([$roleA->name], $updateLog->old_values['roles']);
        $this->assertSame([$roleB->name], $updateLog->new_values['roles']);
        $this->assertSame(['مصر'], $updateLog->old_values['scope_countries']);
        $this->assertSame(['السعودية'], $updateLog->new_values['scope_countries']);
        $this->assertNotEmpty($updateLog->new_values['deny_overrides']);
        $this->assertNotEmpty($updateLog->new_values['allow_overrides']);
    }

    public function test_4_clearing_custom_scope_criteria_in_edit_mode_and_logging_diff(): void
    {
        (new SupervisorDefaultsSeeder)->run();
        $owner = $this->createOwner();

        $role = Role::where('slug', 'students-coordinator')->firstOrFail();
        $eg = Country::create(['name' => 'مصر', 'code' => 'EG']);
        $track = Track::create(['name' => 'مسار التجويد', 'status' => 'active']);
        $cat = TeacherCategory::create(['name' => 'الفئة الأولى']);

        $studentUser = User::create([
            'name' => 'طالب مصري',
            'email' => 'eg.student@wartil.test',
            'password' => Hash::make('StudentPass123!'),
            'role' => 'student',
            'privacy_agree' => true,
        ]);
        Student::create(['user_id' => $studentUser->id, 'country_id' => $eg->id, 'gender' => 'male']);

        $createRes = $this->actingAs($owner)->postJson(route('admin.supervisors.store'), [
            'name' => 'مشرف مسح النطاق',
            'email' => 'clear.scope@wartil.test',
            'role_ids' => [$role->id],
            'default_scope' => 'custom',
            'scope_config_submitted' => 1,
            'scope_config' => [
                'country_ids' => [$eg->id],
                'track_ids' => [$track->id],
                'teacher_category_ids' => [$cat->id],
            ],
            'onboarding_mode' => 'instant',
            'password' => 'ClearPass123!',
            'password_confirmation' => 'ClearPass123!',
        ])->assertCreated();

        $sup = Supervisor::with('user')->findOrFail((int) $createRes->json('supervisor_id'));

        // Clear ALL custom criteria via Edit form marker
        $this->actingAs($owner)->putJson(route('admin.supervisors.update', $sup), [
            'name' => 'مشرف مسح النطاق',
            'email' => 'clear.scope@wartil.test',
            'role_ids' => [$role->id],
            'default_scope' => 'custom',
            'scope_config_submitted' => 1,
        ])->assertOk();

        $sup->refresh();
        $this->assertArrayNotHasKey('country_ids', $sup->scope_config);
        $this->assertArrayNotHasKey('track_ids', $sup->scope_config);
        $this->assertArrayNotHasKey('teacher_category_ids', $sup->scope_config);

        // Fail-closed DataScopeService returns 0 students
        $visible = app(DataScopeService::class)
            ->scopeStudents(User::where('role', 'student'), $sup->user->fresh(), 'view')
            ->count();
        $this->assertSame(0, $visible);

        // Audit diff logged cleared criteria
        $clearLog = AuditLog::where('module', 'supervisors')
            ->where('action', 'update')
            ->where('subject_id', $sup->id)
            ->latest('id')
            ->firstOrFail();
        $this->assertSame(['مصر'], $clearLog->old_values['scope_countries']);
        $this->assertSame([], $clearLog->new_values['scope_countries']);
    }

    public function test_5_full_ajax_lifecycle_suspend_activate_archive_restore_resend_invite_and_audit_trail(): void
    {
        $owner = $this->createOwner();

        $activeUser = User::create([
            'name' => 'مشرف دورة الحياة',
            'email' => 'lifecycle.ajax@wartil.test',
            'password' => Hash::make('SupPass123!'),
            'role' => 'supervisor',
            'privacy_agree' => true,
        ]);
        $activeSup = Supervisor::create([
            'user_id' => $activeUser->id,
            'status' => Supervisor::STATUS_ACTIVE,
            'scope_config' => ['default_scope' => 'all'],
        ]);

        $invitedUser = User::create([
            'name' => 'مشرف مدعو للتجديد',
            'email' => 'invited.ajax@wartil.test',
            'password' => Hash::make('SupPass123!'),
            'role' => 'supervisor',
            'privacy_agree' => true,
        ]);
        $invitedSup = Supervisor::create([
            'user_id' => $invitedUser->id,
            'status' => Supervisor::STATUS_INVITED,
            'scope_config' => ['default_scope' => 'all'],
        ]);
        SupervisorInvitation::create([
            'supervisor_id' => $invitedSup->id,
            'token_hash' => hash('sha256', Str::random(40)),
            'expires_at' => now()->addHours(24),
            'created_by' => $owner->id,
        ]);

        // Suspend -> Activate -> Archive -> Restore
        $this->actingAs($owner)
            ->patchJson(route('admin.supervisors.status', $activeSup), ['status' => Supervisor::STATUS_SUSPENDED])
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('supervisor.status', Supervisor::STATUS_SUSPENDED)
            ->assertJsonPath('kpis.active_supervisors', 0);

        $this->actingAs($owner)
            ->patchJson(route('admin.supervisors.status', $activeSup), ['status' => Supervisor::STATUS_ACTIVE])
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('supervisor.status', Supervisor::STATUS_ACTIVE)
            ->assertJsonPath('kpis.active_supervisors', 1);

        $this->actingAs($owner)
            ->patchJson(route('admin.supervisors.status', $activeSup), ['status' => Supervisor::STATUS_ARCHIVED])
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('supervisor.status', Supervisor::STATUS_ARCHIVED)
            ->assertJsonPath('kpis.archived_supervisors', 1);

        $this->actingAs($owner)
            ->patchJson(route('admin.supervisors.status', $activeSup), ['status' => Supervisor::STATUS_ACTIVE])
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('supervisor.status', Supervisor::STATUS_ACTIVE)
            ->assertJsonPath('kpis.archived_supervisors', 0);

        // Resend invite
        $this->actingAs($owner)
            ->postJson(route('admin.supervisors.resend_invite', $invitedSup))
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonStructure(['invitation_url', 'whatsapp_url', 'supervisor', 'kpis']);

        foreach (['suspend', 'activate', 'archive', 'restore'] as $action) {
            $this->assertDatabaseHas('audit_logs', [
                'module' => 'supervisors',
                'action' => $action,
                'subject_id' => $activeSup->id,
            ]);
        }
        $this->assertDatabaseHas('audit_logs', [
            'module' => 'supervisors',
            'action' => 'invite_resent',
            'subject_id' => $invitedSup->id,
        ]);
    }

    public function test_6_safe_permanent_delete_vs_all_5_block_conditions(): void
    {
        $owner = $this->createOwner();

        // Eligible unused supervisor -> deletes cleanly
        $unusedUser = User::create([
            'name' => 'مشرف نظيف للحذف',
            'email' => 'clean.del@wartil.test',
            'password' => Hash::make('SupPass123!'),
            'role' => 'supervisor',
            'privacy_agree' => true,
        ]);
        $unusedSup = Supervisor::create(['user_id' => $unusedUser->id, 'status' => Supervisor::STATUS_INVITED]);

        $this->actingAs($owner)
            ->deleteJson(route('admin.supervisors.destroy', $unusedSup))
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('deleted_id', $unusedSup->id);

        $this->assertDatabaseMissing('supervisors', ['id' => $unusedSup->id]);
        $this->assertDatabaseMissing('users', ['id' => $unusedUser->id]);
        $this->assertDatabaseHas('audit_logs', ['module' => 'supervisors', 'action' => 'delete', 'subject_id' => $unusedSup->id]);

        // Block 1: Logged in
        $u1 = User::create(['name' => 'ب1', 'email' => 'b1@wartil.test', 'password' => Hash::make('P1234567!'), 'role' => 'supervisor', 'privacy_agree' => true]);
        $s1 = Supervisor::create(['user_id' => $u1->id, 'status' => Supervisor::STATUS_ACTIVE, 'last_login_at' => now()]);
        $this->actingAs($owner)->deleteJson(route('admin.supervisors.destroy', $s1))->assertStatus(422);

        // Block 2: Audited actor
        $u2 = User::create(['name' => 'ب2', 'email' => 'b2@wartil.test', 'password' => Hash::make('P1234567!'), 'role' => 'supervisor', 'privacy_agree' => true]);
        $s2 = Supervisor::create(['user_id' => $u2->id, 'status' => Supervisor::STATUS_ACTIVE]);
        AuditLog::create(['actor_id' => $u2->id, 'actor_name' => 'ب2', 'actor_role' => 'supervisor', 'module' => 'auth', 'action' => 'login', 'description' => 'دخول', 'created_at' => now()]);
        $this->actingAs($owner)->deleteJson(route('admin.supervisors.destroy', $s2))->assertStatus(422);

        // Block 3: Department manager
        $u3 = User::create(['name' => 'ب3', 'email' => 'b3@wartil.test', 'password' => Hash::make('P1234567!'), 'role' => 'supervisor', 'privacy_agree' => true]);
        $s3 = Supervisor::create(['user_id' => $u3->id, 'status' => Supervisor::STATUS_ACTIVE]);
        Department::create(['name' => 'قسم محمي', 'slug' => 'protected-dept', 'manager_id' => $u3->id, 'status' => 'active']);
        $this->actingAs($owner)->deleteJson(route('admin.supervisors.destroy', $s3))->assertStatus(422);

        // Block 4: Supervisor manager
        $u4 = User::create(['name' => 'ب4', 'email' => 'b4@wartil.test', 'password' => Hash::make('P1234567!'), 'role' => 'supervisor', 'privacy_agree' => true]);
        $s4 = Supervisor::create(['user_id' => $u4->id, 'status' => Supervisor::STATUS_ACTIVE]);
        $uSub = User::create(['name' => 'تابع', 'email' => 'sub4@wartil.test', 'password' => Hash::make('P1234567!'), 'role' => 'supervisor', 'privacy_agree' => true]);
        Supervisor::create(['user_id' => $uSub->id, 'manager_id' => $u4->id, 'status' => Supervisor::STATUS_INVITED]);
        $this->actingAs($owner)->deleteJson(route('admin.supervisors.destroy', $s4))->assertStatus(422);

        // Block 5: Self-delete (403)
        $u5 = User::create(['name' => 'ب5', 'email' => 'b5@wartil.test', 'password' => Hash::make('P1234567!'), 'role' => 'supervisor', 'privacy_agree' => true]);
        $s5 = Supervisor::create(['user_id' => $u5->id, 'status' => Supervisor::STATUS_ACTIVE]);
        $rArch = Role::create(['name' => 'أرشفة', 'slug' => 'arch-self', 'default_scope' => 'all', 'status' => 'active']);
        RolePermission::create(['role_id' => $rArch->id, 'module' => 'supervisors', 'action' => 'archive', 'scope' => 'all']);
        $s5->roles()->sync([$rArch->id]);
        $this->actingAs($u5)->deleteJson(route('admin.supervisors.destroy', $s5))->assertStatus(403);

        foreach ([$s1, $s2, $s3, $s4, $s5] as $kept) {
            $this->assertDatabaseHas('supervisors', ['id' => $kept->id]);
        }
    }

    public function test_7_departments_and_roles_full_lifecycle_duplicate_and_enriched_audit_trail(): void
    {
        $owner = $this->createOwner();

        // Department lifecycle
        $dRes = $this->actingAs($owner)->postJson(route('admin.departments.store'), [
            'name' => 'قسم التطوير',
            'description' => 'وصف أولي',
            'manager_id' => $owner->id,
        ])->assertCreated();
        $dept = Department::findOrFail((int) $dRes->json('department.id'));

        $this->actingAs($owner)->putJson(route('admin.departments.update', $dept), [
            'name' => 'قسم التطوير والجودة',
            'description' => 'وصف أولي',
            'manager_id' => $owner->id,
        ])->assertOk();

        $deptUpdateLog = AuditLog::where('module', 'departments')->where('action', 'update')->where('subject_id', $dept->id)->firstOrFail();
        $this->assertSame('قسم التطوير', $deptUpdateLog->old_values['name']);
        $this->assertSame('قسم التطوير والجودة', $deptUpdateLog->new_values['name']);
        $this->assertArrayNotHasKey('description', $deptUpdateLog->new_values);

        // Role linked to dept blocks dept permanent delete (422)
        $rRes = $this->actingAs($owner)->postJson(route('admin.roles.store'), [
            'name' => 'قالب تجريبي',
            'department_id' => $dept->id,
            'default_scope' => 'all',
            'permissions' => ['students.view'],
        ])->assertCreated();
        $role = Role::findOrFail((int) $rRes->json('role.id'));

        $this->actingAs($owner)->deleteJson(route('admin.departments.destroy', $dept))->assertStatus(422);

        // Update Role -> check exact added_permissions & removed_permissions in audit log
        $this->actingAs($owner)->putJson(route('admin.roles.update', $role), [
            'name' => 'قالب تجريبي',
            'department_id' => $dept->id,
            'default_scope' => 'all',
            'permissions' => ['teachers.view', 'teachers.approve'],
        ])->assertOk();

        $roleUpdateLog = AuditLog::where('module', 'roles')->where('action', 'update')->where('subject_id', $role->id)->firstOrFail();
        $this->assertNotEmpty($roleUpdateLog->new_values['added_permissions']);
        $this->assertNotEmpty($roleUpdateLog->old_values['removed_permissions']);

        // Duplicate, Archive, Restore, Delete roles -> then Delete unlinked department
        $dupRes = $this->actingAs($owner)->postJson(route('admin.roles.duplicate', $role))->assertCreated();
        $dupRole = Role::findOrFail((int) $dupRes->json('role.id'));

        $this->actingAs($owner)->patchJson(route('admin.roles.status', $role))->assertOk();
        $this->actingAs($owner)->patchJson(route('admin.roles.status', $role))->assertOk();
        $this->actingAs($owner)->deleteJson(route('admin.roles.destroy', $dupRole))->assertOk();
        $this->actingAs($owner)->deleteJson(route('admin.roles.destroy', $role))->assertOk();

        $this->actingAs($owner)->patchJson(route('admin.departments.status', $dept))->assertOk();
        $this->actingAs($owner)->patchJson(route('admin.departments.status', $dept))->assertOk();
        $this->actingAs($owner)->deleteJson(route('admin.departments.destroy', $dept))->assertOk();

        foreach (['create', 'update', 'archive', 'restore', 'delete'] as $act) {
            $this->assertDatabaseHas('audit_logs', ['module' => 'departments', 'action' => $act, 'subject_id' => $dept->id]);
            $this->assertDatabaseHas('audit_logs', ['module' => 'roles', 'action' => $act, 'subject_id' => $role->id]);
        }
        $this->assertDatabaseHas('audit_logs', ['module' => 'roles', 'action' => 'duplicate', 'subject_id' => $dupRole->id]);
    }

    public function test_8_audit_log_access_control_sensitive_masking_multi_filter_and_csv_export_parity(): void
    {
        (new SupervisorDefaultsSeeder)->run();
        $owner = $this->createOwner();

        // Seeded financial-auditor has supervisors.view_audit + contact_info hidden; add payouts hidden too
        $auditorRole = Role::where('slug', 'financial-auditor')->firstOrFail();
        $auditorUser = User::create([
            'name' => 'مراجع مالي مقيد',
            'email' => 'fin.auditor@wartil.test',
            'password' => Hash::make('SupPass123!'),
            'role' => 'supervisor',
            'privacy_agree' => true,
        ]);
        $auditorSup = Supervisor::create([
            'user_id' => $auditorUser->id,
            'status' => Supervisor::STATUS_ACTIVE,
            'scope_config' => ['default_scope' => 'all'],
            'hidden_fields' => ['contact_info', 'payouts'],
        ]);
        $auditorSup->roles()->sync([$auditorRole->id]);

        // Unauthorized supervisor (students-viewer, no view_audit)
        $viewerRole = Role::where('slug', 'students-viewer')->firstOrFail();
        $noAuditUser = User::create([
            'name' => 'مشرف عرض بدون تدقيق',
            'email' => 'no.audit.viewer@wartil.test',
            'password' => Hash::make('SupPass123!'),
            'role' => 'supervisor',
            'privacy_agree' => true,
        ]);
        $noAuditSup = Supervisor::create(['user_id' => $noAuditUser->id, 'status' => Supervisor::STATUS_ACTIVE]);
        $noAuditSup->roles()->sync([$viewerRole->id]);

        $today = now();
        $lastWeek = now()->subDays(5);

        $withdrawAudit = AuditLog::create([
            'actor_id' => $owner->id,
            'actor_name' => $owner->name,
            'actor_role' => 'admin',
            'module' => 'withdrawals',
            'action' => 'approve',
            'subject_label' => 'طلب سحب #88',
            'description' => 'اعتماد سحب سري للشيخ أحمد',
            'old_values' => ['status' => 'pending', 'amount' => 845.50],
            'new_values' => ['status' => 'approved', 'amount' => 845.50, 'account_number' => 'EG5544332211', 'email' => 'masked.email@wartil.test', 'phone' => '01088776655'],
            'ip_address' => '192.168.10.50',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/126.0.0.0 Safari/537.36',
            'created_at' => $today,
        ]);

        AuditLog::create([
            'actor_id' => $auditorUser->id,
            'actor_name' => $auditorUser->name,
            'actor_role' => 'supervisor',
            'module' => 'students',
            'action' => 'update',
            'subject_label' => 'الطالب: محمود',
            'description' => 'تحديث قديم لا يطابق فلتر اليوم',
            'ip_address' => '10.0.0.9',
            'created_at' => $lastWeek,
        ]);

        // Unauthorized -> 403 on both index & CSV
        $this->actingAs($noAuditUser)->get(route('admin.audit-logs.index'))->assertStatus(403);
        $this->actingAs($noAuditUser)->get(route('admin.audit-logs.export'))->assertStatus(403);

        // Owner sees unmasked values + Arabic labels + parsed UA summary
        $ownerRes = $this->actingAs($owner)
            ->get(route('admin.audit-logs.index'))
            ->assertOk()
            ->assertSee('masked.email@wartil.test')
            ->assertSee('01088776655')
            ->assertSee('EG5544332211')
            ->assertSee('Chrome • Windows');

        $withdrawPayload = $ownerRes->viewData('logsPayload')[$withdrawAudit->id];
        $this->assertTrue($withdrawPayload['is_update_diff']);
        $this->assertNotEmpty($withdrawPayload['diff_rows']);
        $this->assertSame('Chrome • Windows', $withdrawPayload['user_agent_summary']);

        // Restricted auditor sees 200 on index & CSV with ALL sensitive fields strictly masked
        $auditorRes = $this->actingAs($auditorUser)
            ->get(route('admin.audit-logs.index'))
            ->assertOk();
        $auditorHtml = (string) $auditorRes->getContent();
        $auditorWithdrawPayload = $auditorRes->viewData('logsPayload')[$withdrawAudit->id];

        $this->assertSame(SensitiveDataService::DEFAULT_PLACEHOLDER, $auditorWithdrawPayload['new_values']['email']);
        $this->assertSame(SensitiveDataService::DEFAULT_PLACEHOLDER, $auditorWithdrawPayload['new_values']['phone']);
        $this->assertSame(SensitiveDataService::DEFAULT_PLACEHOLDER, $auditorWithdrawPayload['new_values']['amount']);
        $this->assertSame(SensitiveDataService::DEFAULT_PLACEHOLDER, $auditorWithdrawPayload['new_values']['account_number']);

        $auditorCsv = $this->actingAs($auditorUser)
            ->get(route('admin.audit-logs.export'))
            ->assertOk()
            ->streamedContent();

        foreach (['masked.email@wartil.test', '01088776655', 'EG5544332211', '845.5'] as $secret) {
            $this->assertStringNotContainsString($secret, $auditorHtml);
            $this->assertStringNotContainsString($secret, $auditorCsv);
        }
        $this->assertStringContainsString(SensitiveDataService::DEFAULT_PLACEHOLDER, $auditorHtml);
        $this->assertStringContainsString(SensitiveDataService::DEFAULT_PLACEHOLDER, $auditorCsv);

        // Multi-filter parity between HTML and CSV
        $multiFilter = [
            'module' => 'withdrawals',
            'action' => 'approve',
            'actor_id' => $owner->id,
            'date_from' => $today->format('Y-m-d'),
            'date_to' => $today->format('Y-m-d'),
            'search' => '192.168.10.50',
            'per_page' => 15,
        ];

        $this->actingAs($owner)
            ->get(route('admin.audit-logs.index', $multiFilter))
            ->assertOk()
            ->assertSee('اعتماد سحب سري للشيخ أحمد')
            ->assertDontSee('تحديث قديم لا يطابق فلتر اليوم');

        $filteredCsv = $this->actingAs($owner)
            ->get(route('admin.audit-logs.export', $multiFilter))
            ->assertOk()
            ->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $filteredCsv);
        $this->assertStringContainsString('اعتماد سحب سري للشيخ أحمد', $filteredCsv);
        $this->assertStringContainsString('المبلغ (ج.م): 845.5', $filteredCsv);
        $this->assertStringNotContainsString('تحديث قديم لا يطابق فلتر اليوم', $filteredCsv);
    }

    public function test_9_operational_and_financial_audit_coverage_and_secret_safety(): void
    {
        $owner = $this->createOwner('الأدمن المالي', 'ops.owner@wartil.test');
        RateLimiter::clear('ops.owner@wartil.test|127.0.0.1');

        // 1. Auth login & logout
        $this->post(route('admin.login.post'), [
            'email' => 'ops.owner@wartil.test',
            'password' => 'OwnerPass123!',
        ])->assertRedirect(route('admin.dashboard'));

        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));

        $this->assertDatabaseHas('audit_logs', ['module' => 'auth', 'action' => 'login', 'actor_id' => $owner->id]);
        $this->assertDatabaseHas('audit_logs', ['module' => 'auth', 'action' => 'logout', 'actor_id' => $owner->id]);

        // 2. Withdrawal approve & reject
        $cat = TeacherCategory::create(['name' => 'الفئة الأولى']);
        $tUser = User::create(['name' => 'الشيخ ياسين', 'email' => 'yassin@wartil.test', 'password' => Hash::make('TP123456!'), 'role' => 'teacher', 'privacy_agree' => true]);
        $teacher = Teacher::create(['user_id' => $tUser->id, 'category_id' => $cat->id, 'balance' => 500, 'minutes' => 300]);

        $wApprove = WithdrawalRequest::create(['teacher_id' => $teacher->id, 'amount' => 200, 'minutes_deducted' => 120, 'account_number' => '01020020020', 'status' => 'pending']);
        $wReject = WithdrawalRequest::create(['teacher_id' => $teacher->id, 'amount' => 100, 'minutes_deducted' => 60, 'account_number' => '01010010010', 'status' => 'pending']);

        $this->actingAs($owner)->put(route('admin.withdrawals.update_status', $wApprove->id), ['status' => 'approved'])->assertRedirect();
        $this->actingAs($owner)->put(route('admin.withdrawals.update_status', $wReject->id), ['status' => 'rejected'])->assertRedirect();

        $approveLog = AuditLog::where('module', 'withdrawals')->where('action', 'approve')->where('subject_id', $wApprove->id)->firstOrFail();
        $this->assertSame('الشيخ ياسين', $approveLog->new_values['teacher_name']);
        $this->assertEquals(200.0, $approveLog->new_values['amount']);
        $this->assertDatabaseHas('audit_logs', ['module' => 'withdrawals', 'action' => 'reject', 'subject_id' => $wReject->id]);

        // 3. Teacher approve & reject (password never logged)
        $appOk = Teacher_application::create(['full_name' => 'الشيخ مصطفى', 'email' => 'mustafa@wartil.test', 'status' => 'pending']);
        $appNo = Teacher_application::create(['full_name' => 'المتقدم حسن', 'email' => 'hassan@wartil.test', 'status' => 'pending']);

        $this->actingAs($owner)->post(route('teacher.approve', $appOk->id), [
            'email' => 'mustafa.active@wartil.test',
            'password' => 'NeverLogThisTeacherPwd!',
            'category_id' => $cat->id,
        ])->assertRedirect();
        $this->actingAs($owner)->post(route('teacher.reject', $appNo->id))->assertRedirect();

        $tApproveLog = AuditLog::where('module', 'teachers')->where('action', 'approve')->where('subject_id', $appOk->id)->firstOrFail();
        $this->assertStringNotContainsString('NeverLogThisTeacherPwd!', json_encode($tApproveLog->toArray()));
        $this->assertDatabaseHas('audit_logs', ['module' => 'teachers', 'action' => 'reject', 'subject_id' => $appNo->id]);

        // 4. Student update smart diff with resolved Country name
        $eg = Country::create(['name' => 'مصر', 'code' => 'EG']);
        $sa = Country::create(['name' => 'السعودية', 'code' => 'SA']);
        $stUser = User::create(['name' => 'بلال الطالب', 'email' => 'bilal@wartil.test', 'password' => Hash::make('SP123456!'), 'role' => 'student', 'privacy_agree' => true]);
        Student::create(['user_id' => $stUser->id, 'country_id' => $eg->id, 'phone' => '01011112222', 'gender' => 'male']);

        $this->actingAs($owner)->put(route('admin.students.update', $stUser->id), [
            'name' => 'بلال الطالب', // unchanged
            'phone' => '01099990000', // changed
            'gender' => 'male', // unchanged
            'country_id' => $sa->id, // changed
        ])->assertRedirect(route('admin.students'));

        $stLog = AuditLog::where('module', 'students')->where('action', 'update')->where('subject_id', $stUser->id)->firstOrFail();
        $this->assertArrayNotHasKey('name', $stLog->new_values);
        $this->assertArrayNotHasKey('gender', $stLog->new_values);
        $this->assertSame('01011112222', $stLog->old_values['phone']);
        $this->assertSame('01099990000', $stLog->new_values['phone']);
        $this->assertSame('مصر', $stLog->old_values['country']);
        $this->assertSame('السعودية', $stLog->new_values['country']);
    }
}
