<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Role;
use App\Models\RolePermission;
use App\Models\Supervisor;
use App\Models\SupervisorInvitation;
use App\Models\SupervisorPermissionOverride;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminSupervisorsAjaxAndDeleteTest extends TestCase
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
            $table->boolean('status')->default(true);
            $table->timestamps();
        });

        Schema::create('tracks', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('teacher_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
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

    private function createOwner(): User
    {
        return User::create([
            'name' => 'مالك المنصة',
            'email' => 'owner.ajax@wartil.test',
            'password' => Hash::make('OwnerPass123!'),
            'role' => 'admin',
            'privacy_agree' => true,
        ]);
    }

    /**
     * @param  list<array{0: string, 1: string}>  $permissions
     * @return array{0: User, 1: Supervisor}
     */
    private function createSupervisorAccount(
        string $name,
        string $email,
        string $status = Supervisor::STATUS_ACTIVE,
        array $permissions = [],
        array $attributes = []
    ): array {
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('SupPass123!'),
            'role' => 'supervisor',
            'privacy_agree' => true,
        ]);

        $supervisor = Supervisor::create(array_merge([
            'user_id' => $user->id,
            'status' => $status,
            'scope_config' => ['default_scope' => 'all'],
            'hidden_fields' => [],
        ], $attributes));

        if ($permissions !== []) {
            $role = Role::create([
                'name' => 'دور '.Str::random(6),
                'slug' => 'role-'.Str::lower(Str::random(8)),
                'default_scope' => 'all',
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
            $supervisor->roles()->sync([$role->id]);
        }

        return [$user, $supervisor];
    }

    public function test_safe_permanent_delete_succeeds_for_unused_invited_and_instant_supervisors_with_audit_and_full_cleanup(): void
    {
        $owner = $this->createOwner();

        $role = Role::create([
            'name' => 'دور الدعم',
            'slug' => 'support-role',
            'default_scope' => 'all',
            'status' => 'active',
        ]);

        // 1. Fresh invited supervisor (never logged in, has invitation + override + role)
        [$invitedUser, $invitedSup] = $this->createSupervisorAccount(
            'مشرف مدعو غير مستخدم',
            'unused.invited@wartil.test',
            Supervisor::STATUS_INVITED
        );
        $invitedSup->roles()->sync([$role->id]);
        SupervisorPermissionOverride::create([
            'supervisor_id' => $invitedSup->id,
            'module' => 'students',
            'action' => 'view',
            'effect' => SupervisorPermissionOverride::EFFECT_ALLOW,
        ]);
        SupervisorInvitation::create([
            'supervisor_id' => $invitedSup->id,
            'token_hash' => hash('sha256', Str::random(40)),
            'expires_at' => now()->addHours(48),
            'created_by' => $owner->id,
        ]);

        // 2. Fresh instant-created active supervisor (never logged in yet)
        [$instantUser, $instantSup] = $this->createSupervisorAccount(
            'مشرف فوري غير مستخدم',
            'unused.instant@wartil.test',
            Supervisor::STATUS_ACTIVE
        );

        // Delete invited supervisor via AJAX JSON
        $this->actingAs($owner)
            ->deleteJson(route('admin.supervisors.destroy', $invitedSup))
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('deleted_id', $invitedSup->id)
            ->assertJsonPath('kpis.total_supervisors', 1)
            ->assertJsonPath('kpis.invited_supervisors', 0)
            ->assertJsonPath('kpis.active_supervisors', 1);

        $this->assertDatabaseMissing('supervisors', ['id' => $invitedSup->id]);
        $this->assertDatabaseMissing('users', ['id' => $invitedUser->id]);
        $this->assertDatabaseMissing('supervisor_invitations', ['supervisor_id' => $invitedSup->id]);
        $this->assertDatabaseMissing('supervisor_permission_overrides', ['supervisor_id' => $invitedSup->id]);
        $this->assertDatabaseMissing('supervisor_roles', ['supervisor_id' => $invitedSup->id]);

        $this->assertDatabaseHas('audit_logs', [
            'module' => 'supervisors',
            'action' => 'delete',
            'actor_id' => $owner->id,
            'subject_id' => $invitedSup->id,
        ]);

        // Delete instant-created unused supervisor via AJAX JSON
        $this->actingAs($owner)
            ->deleteJson(route('admin.supervisors.destroy', $instantSup))
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('deleted_id', $instantSup->id)
            ->assertJsonPath('kpis.total_supervisors', 0)
            ->assertJsonPath('kpis.active_supervisors', 0);

        $this->assertDatabaseMissing('supervisors', ['id' => $instantSup->id]);
        $this->assertDatabaseMissing('users', ['id' => $instantUser->id]);

        // 3. Safety invariant: if a supervisor row ever references a non-supervisor user (e.g. teacher), NEVER delete that User!
        $teacherUser = User::create([
            'name' => 'معلم محمي',
            'email' => 'protected.teacher@wartil.test',
            'password' => Hash::make('TeacherPass123!'),
            'role' => 'teacher',
            'privacy_agree' => true,
        ]);
        $straySup = Supervisor::create([
            'user_id' => $teacherUser->id,
            'status' => Supervisor::STATUS_INVITED,
        ]);

        $this->actingAs($owner)
            ->deleteJson(route('admin.supervisors.destroy', $straySup))
            ->assertOk();

        $this->assertDatabaseMissing('supervisors', ['id' => $straySup->id]);
        $this->assertDatabaseHas('users', ['id' => $teacherUser->id, 'role' => 'teacher']);
    }

    public function test_safe_permanent_delete_blocks_used_or_linked_supervisors_and_self_or_unauthorized_deletes(): void
    {
        $owner = $this->createOwner();

        // Case 1: Logged-in supervisor
        [$loggedInUser, $loggedInSup] = $this->createSupervisorAccount(
            'مشرف مسجل دخول',
            'logged.in@wartil.test',
            Supervisor::STATUS_ACTIVE,
            [],
            ['last_login_at' => now()->subHour()]
        );

        $this->actingAs($owner)
            ->deleteJson(route('admin.supervisors.destroy', $loggedInSup))
            ->assertStatus(422)
            ->assertJsonPath('status', false);
        $this->assertDatabaseHas('supervisors', ['id' => $loggedInSup->id]);
        $this->assertDatabaseHas('users', ['id' => $loggedInUser->id]);

        // Case 2: Supervisor with audit_logs entry as actor_id (even if last_login_at is null)
        [$auditedUser, $auditedSup] = $this->createSupervisorAccount(
            'مشرف لديه سجل تدقيق',
            'audited.sup@wartil.test',
            Supervisor::STATUS_ACTIVE
        );
        AuditLog::create([
            'actor_id' => $auditedUser->id,
            'actor_name' => $auditedUser->name,
            'actor_role' => 'supervisor',
            'module' => 'students',
            'action' => 'update',
            'description' => 'نشاط سابق مسجل',
            'created_at' => now(),
        ]);

        $this->actingAs($owner)
            ->deleteJson(route('admin.supervisors.destroy', $auditedSup))
            ->assertStatus(422)
            ->assertJsonPath('status', false);
        $this->assertDatabaseHas('supervisors', ['id' => $auditedSup->id]);

        // Case 3: Supervisor managing a Department
        [$deptMgrUser, $deptMgrSup] = $this->createSupervisorAccount(
            'مدير قسم',
            'dept.manager@wartil.test',
            Supervisor::STATUS_ACTIVE
        );
        Department::create([
            'name' => 'قسم مرتبط',
            'slug' => 'linked-dept',
            'manager_id' => $deptMgrUser->id,
            'status' => 'active',
        ]);

        $this->actingAs($owner)
            ->deleteJson(route('admin.supervisors.destroy', $deptMgrSup))
            ->assertStatus(422)
            ->assertJsonPath('status', false);
        $this->assertDatabaseHas('supervisors', ['id' => $deptMgrSup->id]);

        // Case 4: Supervisor managing another Supervisor
        [$supMgrUser, $supMgrSup] = $this->createSupervisorAccount(
            'مدير مشرفين',
            'sup.manager@wartil.test',
            Supervisor::STATUS_ACTIVE
        );
        $this->createSupervisorAccount(
            'مشرف تابع',
            'subordinate.sup@wartil.test',
            Supervisor::STATUS_INVITED,
            [],
            ['manager_id' => $supMgrUser->id]
        );

        $this->actingAs($owner)
            ->deleteJson(route('admin.supervisors.destroy', $supMgrSup))
            ->assertStatus(422)
            ->assertJsonPath('status', false);
        $this->assertDatabaseHas('supervisors', ['id' => $supMgrSup->id]);

        // Case 5: Supervisor who created another Supervisor
        [$creatorUser, $creatorSup] = $this->createSupervisorAccount(
            'منشئ مشرفين',
            'sup.creator@wartil.test',
            Supervisor::STATUS_ACTIVE
        );
        $this->createSupervisorAccount(
            'مشرف منشأ',
            'created.sup@wartil.test',
            Supervisor::STATUS_INVITED,
            [],
            ['created_by' => $creatorUser->id]
        );

        $this->actingAs($owner)
            ->deleteJson(route('admin.supervisors.destroy', $creatorSup))
            ->assertStatus(422)
            ->assertJsonPath('status', false);
        $this->assertDatabaseHas('supervisors', ['id' => $creatorSup->id]);

        // Case 6: Self-deletion blocked (403) even when supervisor holds supervisors.archive
        [$archiverUser, $archiverSup] = $this->createSupervisorAccount(
            'مشرف أرشفة',
            'archiver.self@wartil.test',
            Supervisor::STATUS_ACTIVE,
            [['supervisors', 'view'], ['supervisors', 'archive']]
        );
        $this->actingAs($archiverUser)
            ->deleteJson(route('admin.supervisors.destroy', $archiverSup))
            ->assertStatus(403);
        $this->assertDatabaseHas('supervisors', ['id' => $archiverSup->id]);

        // Case 7: Unauthorized supervisor without supervisors.archive gets 403
        [$suspendOnlyUser] = $this->createSupervisorAccount(
            'مشرف إيقاف فقط',
            'suspend.only@wartil.test',
            Supervisor::STATUS_ACTIVE,
            [['supervisors', 'view'], ['supervisors', 'suspend']]
        );
        [, $unusedTarget] = $this->createSupervisorAccount(
            'هدف غير مستخدم',
            'unused.target@wartil.test',
            Supervisor::STATUS_INVITED
        );

        $this->actingAs($suspendOnlyUser)
            ->deleteJson(route('admin.supervisors.destroy', $unusedTarget))
            ->assertStatus(403);
        $this->assertDatabaseHas('supervisors', ['id' => $unusedTarget->id]);
    }

    public function test_ajax_zero_reload_endpoints_return_updated_supervisor_and_live_kpis(): void
    {
        $owner = $this->createOwner();

        [, $activeSup] = $this->createSupervisorAccount(
            'مشرف نشط للأجاكس',
            'ajax.active@wartil.test',
            Supervisor::STATUS_ACTIVE
        );
        [, $invitedSup] = $this->createSupervisorAccount(
            'مشرف مدعو للأجاكس',
            'ajax.invited@wartil.test',
            Supervisor::STATUS_INVITED
        );

        $oldToken = Str::random(40);
        $oldInvite = SupervisorInvitation::create([
            'supervisor_id' => $invitedSup->id,
            'token_hash' => hash('sha256', $oldToken),
            'expires_at' => now()->addHours(24),
            'created_by' => $owner->id,
        ]);

        // 1. Suspend via JSON -> active decrements (1 -> 0), suspended increments (0 -> 1)
        $this->actingAs($owner)
            ->patchJson(route('admin.supervisors.status', $activeSup), ['status' => Supervisor::STATUS_SUSPENDED])
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('supervisor_status', Supervisor::STATUS_SUSPENDED)
            ->assertJsonPath('supervisor.id', $activeSup->id)
            ->assertJsonPath('supervisor.status', Supervisor::STATUS_SUSPENDED)
            ->assertJsonPath('kpis.total_supervisors', 2)
            ->assertJsonPath('kpis.active_supervisors', 0)
            ->assertJsonPath('kpis.suspended_supervisors', 1)
            ->assertJsonPath('kpis.invited_supervisors', 1);

        // 2. Activate via JSON -> active increments (0 -> 1), suspended decrements (1 -> 0)
        $this->actingAs($owner)
            ->patchJson(route('admin.supervisors.status', $activeSup), ['status' => Supervisor::STATUS_ACTIVE])
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('supervisor.status', Supervisor::STATUS_ACTIVE)
            ->assertJsonPath('kpis.active_supervisors', 1)
            ->assertJsonPath('kpis.suspended_supervisors', 0);

        // 3. Archive via JSON -> archived increments (0 -> 1), active decrements (1 -> 0)
        $this->actingAs($owner)
            ->patchJson(route('admin.supervisors.status', $activeSup), ['status' => Supervisor::STATUS_ARCHIVED])
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('supervisor.status', Supervisor::STATUS_ARCHIVED)
            ->assertJsonPath('kpis.active_supervisors', 0)
            ->assertJsonPath('kpis.archived_supervisors', 1);

        // 4. Restore from archive via JSON -> active increments (0 -> 1), archived decrements (1 -> 0)
        $this->actingAs($owner)
            ->patchJson(route('admin.supervisors.status', $activeSup), ['status' => Supervisor::STATUS_ACTIVE])
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('supervisor.status', Supervisor::STATUS_ACTIVE)
            ->assertJsonPath('kpis.active_supervisors', 1)
            ->assertJsonPath('kpis.archived_supervisors', 0);

        // 5. Resend Invite via JSON -> returns fresh invitation_url + whatsapp_url and revokes old invite
        $resendRes = $this->actingAs($owner)
            ->postJson(route('admin.supervisors.resend_invite', $invitedSup))
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('supervisor_name', 'مشرف مدعو للأجاكس')
            ->assertJsonPath('supervisor.id', $invitedSup->id)
            ->assertJsonPath('kpis.invited_supervisors', 1);

        $inviteUrl = (string) $resendRes->json('invitation_url');
        $this->assertNotEmpty($inviteUrl);
        $this->assertSame($inviteUrl, (string) $resendRes->json('activation_url'));
        $this->assertStringContainsString('https://wa.me/?text=', (string) $resendRes->json('whatsapp_url'));
        $this->assertNotNull($oldInvite->fresh()->revoked_at);

        // 6. Resend Invite on non-invited supervisor returns 422 JSON
        $this->actingAs($owner)
            ->postJson(route('admin.supervisors.resend_invite', $activeSup))
            ->assertStatus(422)
            ->assertJsonPath('status', false);
    }

    public function test_non_ajax_backward_compatibility_and_ui_delete_button_rendering(): void
    {
        $owner = $this->createOwner();

        [, $unusedSup] = $this->createSupervisorAccount(
            'مشرف قابل للحذف',
            'deletable.ui@wartil.test',
            Supervisor::STATUS_INVITED
        );
        [, $usedSup] = $this->createSupervisorAccount(
            'مشرف له نشاط سابق',
            'locked.ui@wartil.test',
            Supervisor::STATUS_ACTIVE,
            [],
            ['last_login_at' => now()->subMinutes(15)]
        );

        // 1. UI renders live KPI hooks, row/card attributes, active delete button for unused, and locked delete for used
        $indexRes = $this->actingAs($owner)
            ->get(route('admin.supervisors.index'))
            ->assertOk()
            ->assertSee('data-kpi="total_supervisors"', false)
            ->assertSee('data-kpi="active_supervisors"', false)
            ->assertSee('data-kpi="invited_supervisors"', false)
            ->assertSee('data-supervisor-row="'.$unusedSup->id.'"', false)
            ->assertSee('data-supervisor-card="'.$unusedSup->id.'"', false)
            ->assertSee('data-supervisor-row="'.$usedSup->id.'"', false)
            ->assertSee('data-supervisor-card="'.$usedSup->id.'"', false)
            ->assertSee('action-delete btn-soft-danger', false)
            ->assertSee('action-locked', false)
            ->assertSee(route('admin.supervisors.destroy', $unusedSup), false);

        $payload = $indexRes->viewData('supervisorsPayload');
        $this->assertTrue($payload[$unusedSup->id]['can_delete']);
        $this->assertNull($payload[$unusedSup->id]['delete_block_reason']);
        $this->assertFalse($payload[$usedSup->id]['can_delete']);
        $this->assertNotEmpty($payload[$usedSup->id]['delete_block_reason']);

        // 2. Non-AJAX standard form submissions still redirect cleanly with session flash
        $this->actingAs($owner)
            ->patch(route('admin.supervisors.status', $usedSup), ['status' => Supervisor::STATUS_SUSPENDED])
            ->assertRedirect(route('admin.supervisors.index', ['tab' => 'supervisors']))
            ->assertSessionHas('success');

        $this->actingAs($owner)
            ->delete(route('admin.supervisors.destroy', $usedSup))
            ->assertRedirect(route('admin.supervisors.index', ['tab' => 'supervisors']))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('supervisors', ['id' => $usedSup->id]);

        $this->actingAs($owner)
            ->delete(route('admin.supervisors.destroy', $unusedSup))
            ->assertRedirect(route('admin.supervisors.index', ['tab' => 'supervisors']))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('supervisors', ['id' => $unusedSup->id]);
    }
}

