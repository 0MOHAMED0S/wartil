<?php

namespace Tests\Feature;

use App\Mail\SupervisorInvitationMail;
use App\Models\Department;
use App\Models\Role;
use App\Models\RolePermission;
use App\Models\Supervisor;
use App\Models\SupervisorInvitation;
use App\Models\SupervisorPermissionOverride;
use App\Models\User;
use App\Services\PermissionService;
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

class AdminSupervisorsPhase1Test extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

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

        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();
            $table->string('slug', 160)->unique();
            $table->text('description')->nullable();
            $table->foreignId('manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();
            $table->string('slug', 160)->unique();
            $table->text('description')->nullable();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('default_scope', 30)->default('all');
            $table->json('hidden_fields')->nullable();
            $table->string('status', 20)->default('active');
            $table->boolean('is_system')->default(false);
            $table->timestamps();
        });

        Schema::create('role_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->string('module', 60);
            $table->string('action', 60);
            $table->string('scope', 30)->default('all');
            $table->timestamps();
            $table->unique(['role_id', 'module', 'action']);
        });

        Schema::create('supervisors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('phone', 30)->nullable();
            $table->string('status', 20)->default('invited');
            $table->json('scope_config')->nullable();
            $table->json('hidden_fields')->nullable();
            $table->boolean('two_factor_enabled')->default(false);
            $table->timestamp('last_login_at')->nullable();
            $table->timestamp('last_action_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('supervisor_roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supervisor_id')->constrained('supervisors')->cascadeOnDelete();
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['supervisor_id', 'role_id']);
        });

        Schema::create('supervisor_permission_overrides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supervisor_id')->constrained('supervisors')->cascadeOnDelete();
            $table->string('module', 60);
            $table->string('action', 60);
            $table->string('effect', 10);
            $table->string('scope', 30)->nullable();
            $table->timestamps();
            $table->unique(['supervisor_id', 'module', 'action']);
        });

        Schema::create('supervisor_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supervisor_id')->constrained('supervisors')->cascadeOnDelete();
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        RateLimiter::clear('invited.sup@wartil.test|127.0.0.1');
        RateLimiter::clear('instant.sup@wartil.test|127.0.0.1');
    }

    private function createOwner(string $email = 'owner@wartil.test'): User
    {
        return User::create([
            'name' => 'Platform Owner',
            'email' => $email,
            'password' => Hash::make('OwnerPass123!'),
            'role' => 'admin',
            'privacy_agree' => true,
        ]);
    }

    private function createRoleWithPermissions(string $name, array $perms, array $hiddenFields = [], string $scope = 'all'): Role
    {
        $role = Role::create([
            'name' => $name,
            'slug' => Str::slug($name) ?: 'role-'.Str::lower(Str::random(6)),
            'default_scope' => $scope,
            'hidden_fields' => $hiddenFields,
            'status' => 'active',
        ]);

        foreach ($perms as [$module, $action]) {
            RolePermission::create([
                'role_id' => $role->id,
                'module' => $module,
                'action' => $action,
                'scope' => $scope,
            ]);
        }

        return $role;
    }

    public function test_can_create_100_supervisors_under_single_role_template_and_paginate_cleanly(): void
    {
        Mail::fake();
        Notification::fake();
        Event::fake();

        $owner = $this->createOwner();
        $department = Department::create([
            'name' => 'إشراف الطلاب / التشغيل',
            'slug' => 'students-ops',
            'status' => 'active',
        ]);
        $role = $this->createRoleWithPermissions('مشرف تشغيل الطلاب', [
            ['students', 'view'],
            ['bookings', 'view'],
        ]);

        for ($i = 1; $i <= 100; $i++) {
            $user = User::create([
                'name' => "مشرف رقم {$i}",
                'email' => "supervisor{$i}@wartil.test",
                'password' => Hash::make('StrongPass123!'),
                'role' => 'supervisor',
                'privacy_agree' => true,
            ]);

            $sup = Supervisor::create([
                'user_id' => $user->id,
                'department_id' => $department->id,
                'status' => Supervisor::STATUS_ACTIVE,
                'created_by' => $owner->id,
            ]);

            $sup->roles()->attach($role->id);
        }

        $this->assertDatabaseCount('supervisors', 100);
        $this->assertSame(100, User::where('role', 'supervisor')->count());
        $this->assertSame(100, $role->supervisors()->count());

        $this->actingAs($owner)
            ->get(route('admin.supervisors.index', ['tab' => 'supervisors', 'per_page' => 25, 'page' => 1]))
            ->assertOk()
            ->assertSee('مشرف رقم 100')
            ->assertSee('مشرف تشغيل الطلاب');

        $this->actingAs($owner)
            ->get(route('admin.supervisors.index', ['tab' => 'supervisors', 'per_page' => 25, 'page' => 4]))
            ->assertOk()
            ->assertSee('مشرف رقم 1');
    }

    public function test_departments_and_role_templates_crud_duplication_and_defaults_seeder(): void
    {
        $owner = $this->createOwner();

        // Idempotent defaults seeder seeds the 6 production departments & 9 role templates cleanly
        (new SupervisorDefaultsSeeder)->run();
        (new SupervisorDefaultsSeeder)->run();
        $this->assertDatabaseCount('departments', 6);
        $this->assertDatabaseCount('roles', 9);

        // Create Department with Manager
        $createDept = $this->actingAs($owner)->postJson(route('admin.departments.store'), [
            'name' => 'إشراف المقارئ القرآنية',
            'description' => 'متابعة الحلقات الجماعية',
            'manager_id' => $owner->id,
        ]);
        $createDept->assertStatus(201);
        $deptId = $createDept->json('department.id');

        // Update Department
        $this->actingAs($owner)->putJson(route('admin.departments.update', $deptId), [
            'name' => 'إشراف المقارئ المعتمد',
            'description' => 'وصف محدث',
            'manager_id' => $owner->id,
        ])->assertOk();
        $this->assertDatabaseHas('departments', ['id' => $deptId, 'name' => 'إشراف المقارئ المعتمد']);

        // Archive & Restore Department
        $this->actingAs($owner)->patchJson(route('admin.departments.status', $deptId))
            ->assertOk()
            ->assertJsonPath('department_status', 'archived');
        $this->actingAs($owner)->patchJson(route('admin.departments.status', $deptId))
            ->assertOk()
            ->assertJsonPath('department_status', 'active');

        // Create Role Template
        $createRole = $this->actingAs($owner)->postJson(route('admin.roles.store'), [
            'name' => 'مشرف المعلمين',
            'description' => 'مراجعة طلبات المعلمين',
            'department_id' => $deptId,
            'default_scope' => 'department',
            'hidden_fields' => ['balances', 'payouts'],
            'permissions' => ['teachers.view', 'teachers.approve', 'teachers.reject', 'calls.view'],
        ]);
        $createRole->assertStatus(201);
        $roleId = $createRole->json('role.id');
        $this->assertCount(4, Role::findOrFail($roleId)->permissions);

        // Update Role Template
        $this->actingAs($owner)->putJson(route('admin.roles.update', $roleId), [
            'name' => 'مشرف المعلمين الأول',
            'default_scope' => 'all',
            'hidden_fields' => ['payouts'],
            'permissions' => ['teachers.view', 'teachers.approve'],
        ])->assertOk();
        $this->assertCount(2, Role::findOrFail($roleId)->permissions);

        // Duplicate Role Template
        $dupRes = $this->actingAs($owner)->postJson(route('admin.roles.duplicate', $roleId));
        $dupRes->assertStatus(201);
        $dupRole = Role::with('permissions')->findOrFail($dupRes->json('role.id'));
        $this->assertStringContainsString('نسخة', $dupRole->name);
        $this->assertCount(2, $dupRole->permissions);
        $this->assertSame(['payouts'], $dupRole->hidden_fields);

        // Archive Role Template
        $this->actingAs($owner)->patchJson(route('admin.roles.status', $dupRole->id))
            ->assertOk()
            ->assertJsonPath('role_status', 'archived');
    }

    public function test_multi_role_merging_explicit_deny_precedence_and_effective_preview(): void
    {
        $owner = $this->createOwner();
        $permissionService = app(PermissionService::class);

        $roleA = $this->createRoleWithPermissions(
            'دور الطلاب',
            [['students', 'view'], ['students', 'edit'], ['students', 'delete']],
            ['contact_info'],
            'department'
        );
        $roleB = $this->createRoleWithPermissions(
            'دور المعلمين',
            [['teachers', 'view'], ['teachers', 'approve']],
            ['balances'],
            'all'
        );

        $supUser = User::create([
            'name' => 'مشرف متعدد الأدوار',
            'email' => 'multi.role@wartil.test',
            'password' => Hash::make('StrongPass123!'),
            'role' => 'supervisor',
            'privacy_agree' => true,
        ]);

        $supervisor = Supervisor::create([
            'user_id' => $supUser->id,
            'status' => Supervisor::STATUS_ACTIVE,
            'hidden_fields' => ['payouts'],
            'created_by' => $owner->id,
        ]);

        $supervisor->roles()->attach([$roleA->id, $roleB->id]);

        // Add individual ALLOW override + explicit DENY override on an action allowed by Role A
        SupervisorPermissionOverride::create([
            'supervisor_id' => $supervisor->id,
            'module' => 'calls',
            'action' => 'view',
            'effect' => SupervisorPermissionOverride::EFFECT_ALLOW,
            'scope' => 'assigned',
        ]);
        SupervisorPermissionOverride::create([
            'supervisor_id' => $supervisor->id,
            'module' => 'students',
            'action' => 'delete',
            'effect' => SupervisorPermissionOverride::EFFECT_DENY,
        ]);

        // Owner bypasses everything
        $this->assertTrue($permissionService->can($owner, 'withdrawals', 'approve'));
        $this->assertSame([], $permissionService->hiddenFieldsFor($owner));

        // Merged roles + allow override work
        $this->assertTrue($permissionService->can($supUser, 'students', 'view'));
        $this->assertTrue($permissionService->can($supUser, 'students', 'edit'));
        $this->assertTrue($permissionService->can($supUser, 'teachers', 'approve'));
        $this->assertTrue($permissionService->can($supUser, 'calls', 'view'));

        // Explicit DENY overrides Role A's ALLOW
        $this->assertFalse($permissionService->can($supUser, 'students', 'delete'));

        // Default-Deny for any unlisted/ungranted permission
        $this->assertFalse($permissionService->can($supUser, 'withdrawals', 'approve'));
        $this->assertFalse($permissionService->can($supUser, 'nonexistent_module', 'view'));

        // Hidden fields merge as restrictive union
        $hidden = $permissionService->hiddenFieldsFor($supUser);
        $this->assertContains('contact_info', $hidden);
        $this->assertContains('balances', $hidden);
        $this->assertContains('payouts', $hidden);

        // Preview endpoint returns exact effective matrix & summary
        $preview = $this->actingAs($owner)->postJson(route('admin.supervisors.preview-permissions'), [
            'supervisor_id' => $supervisor->id,
        ]);

        $preview->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('effective.permissions.students.view', true)
            ->assertJsonPath('effective.permissions.students.delete', false)
            ->assertJsonPath('effective.permissions.calls.view', true)
            ->assertJsonPath('effective.permissions.withdrawals.approve', false)
            ->assertJsonPath('effective.summary.granted_count', 5)
            ->assertJsonPath('effective.summary.denied_count', 1)
            ->assertJsonPath('effective.summary.hidden_fields_count', 3);
    }

    public function test_dual_onboarding_invite_lifecycle_and_instant_password_mode(): void
    {
        Mail::fake();
        Notification::fake();
        Event::fake();

        $owner = $this->createOwner();
        $role = $this->createRoleWithPermissions('مشرف دعم', [['dashboard', 'view'], ['students', 'view']]);

        // 1. Invite Mode
        $inviteRes = $this->actingAs($owner)->postJson(route('admin.supervisors.store'), [
            'name' => 'سالم المشرف',
            'email' => 'invited.sup@wartil.test',
            'phone' => '+201011223344',
            'role_ids' => [$role->id],
            'onboarding_mode' => 'invite',
        ]);

        $inviteRes->assertStatus(201)
            ->assertJsonPath('status', 'success');

        $activationUrl = $inviteRes->json('activation_url');
        $this->assertNotEmpty($activationUrl);
        $plainToken = basename(parse_url($activationUrl, PHP_URL_PATH));

        $invitedSup = Supervisor::with('user')->findOrFail($inviteRes->json('supervisor_id'));
        $this->assertSame(Supervisor::STATUS_INVITED, $invitedSup->status);
        $this->assertDatabaseHas('supervisor_invitations', [
            'supervisor_id' => $invitedSup->id,
            'token_hash' => hash('sha256', $plainToken),
        ]);
        Mail::assertSent(SupervisorInvitationMail::class);

        // Resend invitation revokes old token and issues fresh working token
        $resendRes = $this->actingAs($owner)->postJson(route('admin.supervisors.resend_invite', $invitedSup));
        $resendRes->assertOk();
        $newActivationUrl = $resendRes->json('activation_url');
        $newPlainToken = basename(parse_url($newActivationUrl, PHP_URL_PATH));
        $this->assertNotSame($plainToken, $newPlainToken);

        // Old revoked token is rejected on GET & POST
        $this->get($activationUrl)->assertOk()->assertSee('تم إلغاء رابط الدعوة');
        $this->postJson($activationUrl, [
            'password' => 'NewPass123!',
            'password_confirmation' => 'NewPass123!',
        ])->assertStatus(422);

        // Fresh token renders valid activation page & activates account
        $this->get($newActivationUrl)
            ->assertOk()
            ->assertSee('سالم المشرف')
            ->assertSee('invited.sup@wartil.test');

        $this->post($newActivationUrl, [
            'password' => 'ActivatedPass123!',
            'password_confirmation' => 'ActivatedPass123!',
        ])->assertRedirect(route('admin.login'));

        $invitedSup->refresh();
        $this->assertSame(Supervisor::STATUS_ACTIVE, $invitedSup->status);

        // Reusing accepted token is cleanly rejected
        $this->postJson($newActivationUrl, [
            'password' => 'AnotherPass123!',
            'password_confirmation' => 'AnotherPass123!',
        ])->assertStatus(422);

        // Expired token rejection test
        $expiredToken = Str::random(64);
        SupervisorInvitation::create([
            'supervisor_id' => $invitedSup->id,
            'token_hash' => hash('sha256', $expiredToken),
            'expires_at' => now()->subHour(),
            'created_by' => $owner->id,
        ]);
        $this->postJson(route('admin.supervisors.invite.activate', ['token' => $expiredToken]), [
            'password' => 'ExpiredPass123!',
            'password_confirmation' => 'ExpiredPass123!',
        ])->assertStatus(422);

        // Activated supervisor logs in cleanly via existing admin login route
        auth()->logout();
        $this->post(route('admin.login.post'), [
            'email' => 'invited.sup@wartil.test',
            'password' => 'ActivatedPass123!',
        ])->assertRedirect(route('admin.dashboard'));

        $invitedSup->refresh();
        $this->assertNotNull($invitedSup->last_login_at);

        // 2. Instant Password Mode
        auth()->logout();
        $instantRes = $this->actingAs($owner)->postJson(route('admin.supervisors.store'), [
            'name' => 'خالد الفوري',
            'email' => 'instant.sup@wartil.test',
            'role_ids' => [$role->id],
            'onboarding_mode' => 'instant',
            'password' => 'InstantPass123!',
            'password_confirmation' => 'InstantPass123!',
        ]);

        $instantRes->assertStatus(201)
            ->assertJsonPath('activation_url', null);

        $instantSup = Supervisor::findOrFail($instantRes->json('supervisor_id'));
        $this->assertSame(Supervisor::STATUS_ACTIVE, $instantSup->status);

        auth()->logout();
        $this->post(route('admin.login.post'), [
            'email' => 'instant.sup@wartil.test',
            'password' => 'InstantPass123!',
        ])->assertRedirect(route('admin.dashboard'));
    }

    public function test_immediate_session_revocation_on_suspend_and_anti_privilege_escalation(): void
    {
        Mail::fake();

        $owner = $this->createOwner();

        $managerRole = $this->createRoleWithPermissions('مدير مشرفين محدود', [
            ['supervisors', 'view'],
            ['supervisors', 'create'],
            ['supervisors', 'edit'],
            ['supervisors', 'suspend'],
            ['supervisors', 'manage_roles'],
            ['students', 'view'],
        ]);

        $privilegedRole = $this->createRoleWithPermissions('دور مالي عالي', [
            ['withdrawals', 'approve'],
        ]);

        $supUser = User::create([
            'name' => 'مشرف محدود',
            'email' => 'limited.mgr@wartil.test',
            'password' => Hash::make('ManagerPass123!'),
            'role' => 'supervisor',
            'privacy_agree' => true,
        ]);

        $supervisor = Supervisor::create([
            'user_id' => $supUser->id,
            'status' => Supervisor::STATUS_ACTIVE,
            'created_by' => $owner->id,
        ]);
        $supervisor->roles()->attach($managerRole->id);

        // Active supervisor accesses supervisors dashboard cleanly
        $this->actingAs($supUser)
            ->get(route('admin.supervisors.index'))
            ->assertOk();

        // Anti-Self-Escalation: cannot edit own permissions or status
        $this->actingAs($supUser)
            ->putJson(route('admin.supervisors.update', $supervisor), [
                'name' => 'محاولة ترقية ذاتية',
                'email' => 'limited.mgr@wartil.test',
                'role_ids' => [$managerRole->id, $privilegedRole->id],
            ])
            ->assertStatus(403);

        $this->actingAs($supUser)
            ->patchJson(route('admin.supervisors.status', $supervisor), [
                'status' => 'suspended',
            ])
            ->assertStatus(403);

        // Anti-Privilege-Escalation: cannot create another supervisor with unheld withdrawals.approve
        $this->actingAs($supUser)
            ->postJson(route('admin.supervisors.store'), [
                'name' => 'مشرف مصعد',
                'email' => 'escalated@wartil.test',
                'role_ids' => [$privilegedRole->id],
                'onboarding_mode' => 'instant',
                'password' => 'Escalated123!',
                'password_confirmation' => 'Escalated123!',
            ])
            ->assertStatus(403);

        // Cannot create a role granting unheld withdrawals.approve
        $this->actingAs($supUser)
            ->postJson(route('admin.roles.store'), [
                'name' => 'دور مصعد',
                'default_scope' => 'all',
                'permissions' => ['withdrawals.approve'],
            ])
            ->assertStatus(403);

        // CAN create a subordinate supervisor with permissions they DO possess (students.view)
        $subRole = $this->createRoleWithPermissions('دور طلاب فقط', [['students', 'view']]);
        $this->actingAs($supUser)
            ->postJson(route('admin.supervisors.store'), [
                'name' => 'مشرف فرعي',
                'email' => 'subordinate@wartil.test',
                'role_ids' => [$subRole->id],
                'onboarding_mode' => 'instant',
                'password' => 'Subordinate123!',
                'password_confirmation' => 'Subordinate123!',
            ])
            ->assertStatus(201);

        // Immediate Session Revocation: Owner suspends supervisor -> very next request logs out & redirects
        $this->actingAs($owner)
            ->patchJson(route('admin.supervisors.status', $supervisor), [
                'status' => Supervisor::STATUS_SUSPENDED,
            ])
            ->assertOk();

        $revokedResponse = $this->actingAs($supUser)
            ->get(route('admin.supervisors.index'));

        $revokedResponse->assertRedirect(route('admin.login'));
        $this->assertGuest('web');
    }

    public function test_department_permanent_delete_guards_and_archive_restore(): void
    {
        $owner = $this->createOwner();

        // 1. Empty department -> permanent delete succeeds (JSON + Web)
        $emptyDeptJson = Department::create([
            'name' => 'قسم فارغ مؤقت 1',
            'slug' => 'empty-dept-1',
            'status' => 'active',
        ]);

        $this->actingAs($owner)
            ->deleteJson(route('admin.departments.destroy', $emptyDeptJson))
            ->assertOk()
            ->assertJsonPath('status', 'success');

        $this->assertDatabaseMissing('departments', ['id' => $emptyDeptJson->id]);

        $emptyDeptWeb = Department::create([
            'name' => 'قسم فارغ مؤقت 2',
            'slug' => 'empty-dept-2',
            'status' => 'active',
        ]);

        $this->actingAs($owner)
            ->delete(route('admin.departments.destroy', $emptyDeptWeb))
            ->assertRedirect(route('admin.supervisors.index', ['tab' => 'departments']))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('departments', ['id' => $emptyDeptWeb->id]);

        // 2. Department with assigned supervisor -> permanent delete blocked
        $deptWithSup = Department::create([
            'name' => 'قسم به مشرف',
            'slug' => 'dept-with-sup',
            'status' => 'active',
        ]);

        $supUser = User::create([
            'name' => 'مشرف مرتبط بقسم',
            'email' => 'dept.sup@wartil.test',
            'password' => Hash::make('StrongPass123!'),
            'role' => 'supervisor',
            'privacy_agree' => true,
        ]);

        Supervisor::create([
            'user_id' => $supUser->id,
            'department_id' => $deptWithSup->id,
            'status' => Supervisor::STATUS_ACTIVE,
            'created_by' => $owner->id,
        ]);

        $this->actingAs($owner)
            ->deleteJson(route('admin.departments.destroy', $deptWithSup))
            ->assertStatus(422)
            ->assertJsonPath('status', 'error');

        $this->actingAs($owner)
            ->delete(route('admin.departments.destroy', $deptWithSup))
            ->assertRedirect(route('admin.supervisors.index', ['tab' => 'departments']))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('departments', ['id' => $deptWithSup->id]);

        // 3. Department with linked role template -> permanent delete blocked
        $deptWithRole = Department::create([
            'name' => 'قسم به قالب دور',
            'slug' => 'dept-with-role',
            'status' => 'active',
        ]);

        Role::create([
            'name' => 'قالب مرتبط بالقسم',
            'slug' => 'linked-role-dept',
            'department_id' => $deptWithRole->id,
            'default_scope' => 'department',
            'status' => 'active',
        ]);

        $this->actingAs($owner)
            ->deleteJson(route('admin.departments.destroy', $deptWithRole))
            ->assertStatus(422)
            ->assertJsonPath('status', 'error');

        $this->assertDatabaseHas('departments', ['id' => $deptWithRole->id]);

        // 4. Archiving & restoring a department with assigned supervisors succeeds cleanly
        $this->actingAs($owner)
            ->patchJson(route('admin.departments.status', $deptWithSup))
            ->assertOk()
            ->assertJsonPath('department_status', 'archived');

        $this->actingAs($owner)
            ->patchJson(route('admin.departments.status', $deptWithSup))
            ->assertOk()
            ->assertJsonPath('department_status', 'active');

        $this->assertDatabaseHas('supervisors', ['user_id' => $supUser->id, 'department_id' => $deptWithSup->id]);

        // 5. Supervisor without manage_departments cannot delete a department
        $this->actingAs($supUser)
            ->deleteJson(route('admin.departments.destroy', $deptWithSup))
            ->assertStatus(403);
    }

    public function test_role_template_permanent_delete_guards_and_archive_restore(): void
    {
        $owner = $this->createOwner();

        // 1. Unassigned non-system role -> permanent delete removes role & its role_permissions
        $deletableRole = $this->createRoleWithPermissions('قالب غير مستخدم', [
            ['students', 'view'],
            ['calls', 'view'],
        ]);

        $this->assertDatabaseCount('role_permissions', 2);

        $this->actingAs($owner)
            ->deleteJson(route('admin.roles.destroy', $deletableRole))
            ->assertOk()
            ->assertJsonPath('status', 'success');

        $this->assertDatabaseMissing('roles', ['id' => $deletableRole->id]);
        $this->assertDatabaseCount('role_permissions', 0);

        // 2. Role assigned to a supervisor -> permanent delete blocked
        $assignedRole = $this->createRoleWithPermissions('قالب مسند لمشرف', [
            ['students', 'view'],
        ]);

        $supUser = User::create([
            'name' => 'مشرف يحمل قالب',
            'email' => 'role.holder@wartil.test',
            'password' => Hash::make('StrongPass123!'),
            'role' => 'supervisor',
            'privacy_agree' => true,
        ]);

        $supervisor = Supervisor::create([
            'user_id' => $supUser->id,
            'status' => Supervisor::STATUS_ACTIVE,
            'created_by' => $owner->id,
        ]);
        $supervisor->roles()->attach($assignedRole->id);

        $this->actingAs($owner)
            ->deleteJson(route('admin.roles.destroy', $assignedRole))
            ->assertStatus(422)
            ->assertJsonPath('status', 'error');

        $this->actingAs($owner)
            ->delete(route('admin.roles.destroy', $assignedRole))
            ->assertRedirect(route('admin.supervisors.index', ['tab' => 'roles']))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('roles', ['id' => $assignedRole->id]);
        $this->assertSame(1, $assignedRole->permissions()->count());

        // 3. System role (is_system = true) -> permanent delete blocked even with 0 supervisors
        $systemRole = Role::create([
            'name' => 'قالب نظام أساسي',
            'slug' => 'system-core-role',
            'default_scope' => 'all',
            'status' => 'active',
            'is_system' => true,
        ]);

        $this->actingAs($owner)
            ->deleteJson(route('admin.roles.destroy', $systemRole))
            ->assertStatus(422)
            ->assertJsonPath('status', 'error');

        $this->assertDatabaseHas('roles', ['id' => $systemRole->id]);

        // 4. Archiving & restoring assigned role succeeds cleanly
        $this->actingAs($owner)
            ->patchJson(route('admin.roles.status', $assignedRole))
            ->assertOk()
            ->assertJsonPath('role_status', 'archived');

        $this->actingAs($owner)
            ->patchJson(route('admin.roles.status', $assignedRole))
            ->assertOk()
            ->assertJsonPath('role_status', 'active');

        // 5. Supervisor without manage_roles receives 403
        $this->actingAs($supUser)
            ->deleteJson(route('admin.roles.destroy', $assignedRole))
            ->assertStatus(403);
    }

    public function test_supervisor_full_edit_cross_department_roles_self_manager_guard_and_status_transitions(): void
    {
        Mail::fake();
        $owner = $this->createOwner();
        $permissionService = app(PermissionService::class);

        $deptA = Department::create(['name' => 'إشراف المعلمين', 'slug' => 'teachers-dept', 'status' => 'active']);
        $deptB = Department::create(['name' => 'إشراف الطلاب', 'slug' => 'students-dept', 'status' => 'active']);

        $roleA = $this->createRoleWithPermissions('مراجع طلبات المعلمين', [
            ['teachers', 'view'],
            ['teachers', 'approve'],
        ]);
        $roleA->update(['department_id' => $deptA->id]);

        $roleB = $this->createRoleWithPermissions('مشرف الطلاب', [
            ['students', 'view'],
            ['students', 'edit'],
        ]);
        $roleB->update(['department_id' => $deptB->id]);

        $globalRole = $this->createRoleWithPermissions('مشرف مكالمات عام', [
            ['calls', 'view'],
        ]);

        // Create supervisor in Dept A with Role A
        $createRes = $this->actingAs($owner)->postJson(route('admin.supervisors.store'), [
            'name' => 'أحمد محمود',
            'email' => 'ahmed.sup@wartil.test',
            'phone' => '+201099887766',
            'department_id' => $deptA->id,
            'role_ids' => [$roleA->id],
            'default_scope' => 'all',
            'onboarding_mode' => 'instant',
            'password' => 'InitialPass123!',
            'password_confirmation' => 'InitialPass123!',
        ]);
        $createRes->assertStatus(201);

        $supervisor = Supervisor::with('user')->findOrFail($createRes->json('supervisor_id'));

        // Self-manager guard: assigning manager_id = supervisor's own user_id must fail with 422
        $this->actingAs($owner)->putJson(route('admin.supervisors.update', $supervisor), [
            'name' => 'أحمد محمود',
            'email' => 'ahmed.sup@wartil.test',
            'department_id' => $deptA->id,
            'manager_id' => $supervisor->user_id,
            'role_ids' => [$roleA->id],
        ])->assertStatus(422)->assertJsonValidationErrors('manager_id');

        // Full update: switch department to Dept B, attach cross-department + global roles, scope, hidden fields, and overrides
        $this->actingAs($owner)->putJson(route('admin.supervisors.update', $supervisor), [
            'name' => 'أحمد محمود المحدث',
            'email' => 'ahmed.updated@wartil.test',
            'phone' => '+201055443322',
            'department_id' => $deptB->id,
            'manager_id' => $owner->id,
            'role_ids' => [$roleA->id, $roleB->id, $globalRole->id],
            'default_scope' => 'department',
            'hidden_fields' => ['balances', 'payouts'],
            'overrides' => [
                ['module' => 'bookings', 'action' => 'view', 'effect' => 'allow', 'scope' => 'department'],
                ['module' => 'teachers', 'action' => 'approve', 'effect' => 'deny'],
            ],
        ])->assertOk()->assertJsonPath('status', 'success');

        $supervisor->refresh()->load(['user', 'roles', 'permissionOverrides']);
        $supUser = $supervisor->user;

        $this->assertSame('أحمد محمود المحدث', $supUser->name);
        $this->assertSame('ahmed.updated@wartil.test', $supUser->email);
        $this->assertSame($deptB->id, $supervisor->department_id);
        $this->assertSame($owner->id, $supervisor->manager_id);
        $this->assertSame('department', $supervisor->scope_config['default_scope'] ?? null);
        $this->assertEqualsCanonicalizing([$roleA->id, $roleB->id, $globalRole->id], $supervisor->roles->pluck('id')->all());
        $this->assertEqualsCanonicalizing(['balances', 'payouts'], $supervisor->hidden_fields);

        // PermissionService reflects updated cross-department roles + allow/deny overrides immediately
        $this->assertTrue($permissionService->can($supUser, 'teachers', 'view'));
        $this->assertFalse($permissionService->can($supUser, 'teachers', 'approve')); // explicit deny beats Role A
        $this->assertTrue($permissionService->can($supUser, 'students', 'edit'));      // from Role B
        $this->assertTrue($permissionService->can($supUser, 'calls', 'view'));         // from Global Role
        $this->assertTrue($permissionService->can($supUser, 'bookings', 'view'));      // from allow override

        // Status transitions preserve supervisor identity and roles
        foreach ([Supervisor::STATUS_SUSPENDED, Supervisor::STATUS_ACTIVE, Supervisor::STATUS_ARCHIVED] as $nextStatus) {
            $this->actingAs($owner)
                ->patchJson(route('admin.supervisors.status', $supervisor), ['status' => $nextStatus])
                ->assertOk()
                ->assertJsonPath('supervisor_status', $nextStatus);

            $supervisor->refresh()->load(['user', 'roles']);
            $this->assertSame($nextStatus, $supervisor->status);
            $this->assertSame('أحمد محمود المحدث', $supervisor->user->name);
            $this->assertCount(3, $supervisor->roles);
        }
    }

    public function test_downloadable_arabic_pdf_guide_authorization_and_valid_pdf_binary(): void
    {
        $owner = $this->createOwner();

        $student = User::create([
            'name' => 'طالب عادي',
            'email' => 'student.pdf@wartil.test',
            'password' => Hash::make('StudentPass123!'),
            'role' => 'student',
            'privacy_agree' => true,
        ]);

        // Guest -> redirected to admin login
        $this->get(route('admin.supervisors.guide-pdf'))
            ->assertRedirect(route('admin.login'));

        // Non-admin student -> 403 Forbidden
        $this->actingAs($student)
            ->get(route('admin.supervisors.guide-pdf'))
            ->assertStatus(403);

        // Supervisor without supervisors.view -> 403 Forbidden
        $noViewRole = $this->createRoleWithPermissions('مشرف بدون صلاحية عرض المشرفين', [['students', 'view']]);
        $noViewUser = User::create([
            'name' => 'مشرف بدون عرض',
            'email' => 'noview.pdf@wartil.test',
            'password' => Hash::make('SupPass123!'),
            'role' => 'supervisor',
            'privacy_agree' => true,
        ]);
        $noViewSup = Supervisor::create([
            'user_id' => $noViewUser->id,
            'status' => Supervisor::STATUS_ACTIVE,
            'created_by' => $owner->id,
        ]);
        $noViewSup->roles()->attach($noViewRole->id);

        $this->actingAs($noViewUser)
            ->get(route('admin.supervisors.guide-pdf'))
            ->assertStatus(403);

        // Admin -> 200 OK with valid %PDF- binary and proper headers
        $pdfResponse = $this->actingAs($owner)
            ->get(route('admin.supervisors.guide-pdf'));

        $pdfResponse->assertOk();
        $pdfResponse->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString(
            'wartil-supervisors-guide.pdf',
            (string) $pdfResponse->headers->get('Content-Disposition')
        );

        $binary = (string) $pdfResponse->getContent();
        $this->assertStringStartsWith('%PDF-', $binary);
        $this->assertGreaterThan(1000, strlen($binary));
    }

    public function test_supervisors_executive_ui_renders_contextual_guides_pdf_cta_and_flexible_role_picker(): void
    {
        $owner = $this->createOwner();

        $emptyDept = Department::create([
            'name' => 'قسم قابل للحذف',
            'slug' => 'deletable-dept',
            'status' => 'active',
        ]);

        $linkedDept = Department::create([
            'name' => 'قسم مرتبط بمشرف',
            'slug' => 'linked-dept',
            'status' => 'active',
        ]);

        $deletableRole = $this->createRoleWithPermissions('قالب قابل للحذف', [['calls', 'view']]);
        $assignedRole = $this->createRoleWithPermissions('قالب مستخدم', [['students', 'view']]);
        $assignedRole->update(['department_id' => $linkedDept->id]);

        $supUser = User::create([
            'name' => 'مشرف الواجهة',
            'email' => 'ui.sup@wartil.test',
            'password' => Hash::make('SupPass123!'),
            'role' => 'supervisor',
            'privacy_agree' => true,
        ]);
        $sup = Supervisor::create([
            'user_id' => $supUser->id,
            'department_id' => $linkedDept->id,
            'status' => Supervisor::STATUS_ACTIVE,
            'created_by' => $owner->id,
        ]);
        $sup->roles()->attach($assignedRole->id);

        // Tab 1: Supervisors (PDF CTA, guidance strip, flexible role picker, live search, 3-tab modal, 3-state overrides matrix, executive buttons)
        $this->actingAs($owner)
            ->get(route('admin.supervisors.index', ['tab' => 'supervisors']))
            ->assertOk()
            ->assertSee('تحميل دليل الاستخدام (PDF)')
            ->assertSee(route('admin.supervisors.guide-pdf'), false)
            ->assertSee('كيف يعمل قسم المشرفين؟')
            ->assertSee('showOtherDeptRolesToggle', false)
            ->assertSee('supRoleSearch', false)
            ->assertSee('overridesMatrixGrid', false)
            ->assertSee('overrideMatrixSearch', false)
            ->assertSee('previewPermissionsModal', false)
            ->assertSee('btn-wartil-primary', false)
            ->assertSee('btn-wartil-gold', false)
            ->assertSee('btn-action-icon', false)
            ->assertSee('1. البيانات الأساسية والتفعيل')
            ->assertSee('2. الأدوار ونطاق البيانات')
            ->assertSee('3. الاستثناءات الفردية والحقول المخفية');

        // Tab 2: Departments (guidance strip, deletable department form + locked department tooltip)
        $this->actingAs($owner)
            ->get(route('admin.supervisors.index', ['tab' => 'departments']))
            ->assertOk()
            ->assertSee('كيف تعمل الأقسام والفرق؟')
            ->assertSee('confirm-permanent-delete', false)
            ->assertSee(route('admin.departments.destroy', $emptyDept), false)
            ->assertSee('لا يمكن الحذف لارتباط القسم بـ');

        // Tab 3: Role Templates (guidance strip, deletable role form + locked role tooltip)
        $this->actingAs($owner)
            ->get(route('admin.supervisors.index', ['tab' => 'roles']))
            ->assertOk()
            ->assertSee('كيف تعمل قوالب الأدوار والصلاحيات؟')
            ->assertSee('confirm-permanent-delete', false)
            ->assertSee(route('admin.roles.destroy', $deletableRole), false)
            ->assertSee('لا يمكن الحذف لارتباط القالب بـ');
    }

    public function test_submitting_multiple_overrides_across_multiple_modules_in_single_request(): void
    {
        Mail::fake();
        $owner = $this->createOwner();
        $permissionService = app(PermissionService::class);

        $baseRole = $this->createRoleWithPermissions('مشرف عمليات عام', [
            ['students', 'view'],
            ['students', 'edit'],
            ['teachers', 'view'],
            ['teachers', 'approve'],
            ['withdrawals', 'view'],
        ]);

        // Submit 6 simultaneous overrides (mix of allow + deny) across 4 different modules in one store request
        $createRes = $this->actingAs($owner)->postJson(route('admin.supervisors.store'), [
            'name' => 'مشرف استثناءات متعددة',
            'email' => 'multi.overrides@wartil.test',
            'role_ids' => [$baseRole->id],
            'default_scope' => 'all',
            'onboarding_mode' => 'instant',
            'password' => 'MultiOvPass123!',
            'password_confirmation' => 'MultiOvPass123!',
            'overrides' => [
                ['module' => 'students', 'action' => 'edit', 'effect' => 'deny'],
                ['module' => 'teachers', 'action' => 'approve', 'effect' => 'deny'],
                ['module' => 'withdrawals', 'action' => 'approve', 'effect' => 'allow'],
                ['module' => 'withdrawals', 'action' => 'reject', 'effect' => 'allow'],
                ['module' => 'packages', 'action' => 'view', 'effect' => 'allow'],
                ['module' => 'calls', 'action' => 'view', 'effect' => 'allow'],
            ],
        ]);

        $createRes->assertStatus(201);

        $supervisor = Supervisor::with(['user', 'permissionOverrides'])
            ->findOrFail($createRes->json('supervisor_id'));

        $this->assertCount(6, $supervisor->permissionOverrides);

        $supUser = $supervisor->user;

        // Inherited from role (unchanged)
        $this->assertTrue($permissionService->can($supUser, 'students', 'view'));
        $this->assertTrue($permissionService->can($supUser, 'teachers', 'view'));
        $this->assertTrue($permissionService->can($supUser, 'withdrawals', 'view'));

        // Explicit DENY overrides beat role grants
        $this->assertFalse($permissionService->can($supUser, 'students', 'edit'));
        $this->assertFalse($permissionService->can($supUser, 'teachers', 'approve'));

        // Explicit ALLOW overrides across withdrawals, packages, calls
        $this->assertTrue($permissionService->can($supUser, 'withdrawals', 'approve'));
        $this->assertTrue($permissionService->can($supUser, 'withdrawals', 'reject'));
        $this->assertTrue($permissionService->can($supUser, 'packages', 'view'));
        $this->assertTrue($permissionService->can($supUser, 'calls', 'view'));

        // Unlisted action remains default-denied
        $this->assertFalse($permissionService->can($supUser, 'packages', 'delete'));

        // Live preview endpoint reflects exact multi-module counts
        $this->actingAs($owner)
            ->postJson(route('admin.supervisors.preview-permissions'), [
                'supervisor_id' => $supervisor->id,
            ])
            ->assertOk()
            ->assertJsonPath('effective.summary.granted_count', 7)
            ->assertJsonPath('effective.summary.denied_count', 2);
    }
}
