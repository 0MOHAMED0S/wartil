<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\CallSession;
use App\Models\Department;
use App\Models\Role;
use App\Models\RolePermission;
use App\Models\Supervisor;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class CallRecordingDeletionTest extends TestCase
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

        foreach ([
            '2026_03_04_210531_create_notifications_table.php',
            '2026_12_20_000002_create_departments_table.php',
            '2026_12_20_000003_create_roles_table.php',
            '2026_12_20_000004_create_role_permissions_table.php',
            '2026_12_20_000005_create_supervisors_table.php',
            '2026_12_20_000006_create_supervisor_roles_table.php',
            '2026_12_20_000007_create_supervisor_permission_overrides_table.php',
            '2026_12_20_000009_create_audit_logs_table.php',
        ] as $migrationFile) {
            $migration = require database_path('migrations/'.$migrationFile);
            $migration->up();
        }

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->string('profile_photo_path')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('teacher_applications', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');
            $table->string('email')->unique();
            $table->string('profile_photo_path')->nullable();
            $table->string('status')->default('approved');
            $table->timestamps();
        });

        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('teacher_application_id')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->decimal('balance', 10, 2)->default(0);
            $table->integer('minutes')->default(0);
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
            $table->string('status', 30)->default('ended');
            $table->text('agora_resource_id')->nullable();
            $table->string('agora_sid')->nullable();
            $table->text('recording_url')->nullable();
            $table->string('student_region')->nullable();
            $table->decimal('teacher_earnings', 8, 2)->default(0);
            $table->timestamps();
        });
    }

    private function createUser(string $name, string $email, string $role = 'student'): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('Pass12345!'),
            'role' => $role,
            'privacy_agree' => true,
        ]);
    }

    private function createCallWithRecording(?string $recordingUrl, string $channel = 'call_rec_test_1'): CallSession
    {
        $student = $this->createUser('Student '.Str::random(4), 'stu.'.Str::random(6).'@wartil.com', 'student');
        $teacherUser = $this->createUser('Teacher '.Str::random(4), 'tea.'.Str::random(6).'@wartil.com', 'teacher');
        $teacher = Teacher::create(['user_id' => $teacherUser->id, 'balance' => 300, 'minutes' => 120]);

        return CallSession::create([
            'student_id' => $student->id,
            'teacher_id' => $teacher->id,
            'channel_name' => $channel,
            'started_at' => now()->subHour(),
            'ended_at' => now()->subMinutes(15),
            'duration_minutes' => 45,
            'status' => 'ended',
            'agora_resource_id' => 'res_'.Str::random(12),
            'agora_sid' => 'sid_'.Str::random(10),
            'recording_url' => $recordingUrl,
            'student_region' => 'egypt',
            'teacher_earnings' => 112.50,
        ]);
    }

    private function createSupervisor(array $permissions, array $hiddenFields = []): User
    {
        $dept = Department::create([
            'name' => 'QA Dept '.Str::random(4),
            'slug' => 'qa-dept-'.Str::random(6),
            'is_active' => true,
        ]);

        $role = Role::create([
            'name' => 'QA Role '.Str::random(4),
            'slug' => 'qa-role-'.Str::random(6),
            'department_id' => $dept->id,
            'is_active' => true,
            'default_scope' => 'all',
            'hidden_fields' => $hiddenFields,
        ]);

        foreach ($permissions as [$module, $action]) {
            RolePermission::create([
                'role_id' => $role->id,
                'module' => $module,
                'action' => $action,
            ]);
        }

        $supUser = $this->createUser('Supervisor', 'sup.'.Str::random(6).'@wartil.com', 'supervisor');
        $supervisor = Supervisor::create([
            'user_id' => $supUser->id,
            'department_id' => $dept->id,
            'status' => 'active',
            'data_scope' => 'all',
        ]);
        $supervisor->roles()->attach($role->id);

        return $supUser;
    }

    public function test_authorized_admin_deletes_recording_file_clears_columns_preserves_call_and_earnings_and_logs_audit(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('recordings/call_101.mp4', 'fake-mp4-binary');
        Storage::disk('public')->assertExists('recordings/call_101.mp4');

        $admin = $this->createUser('Owner Admin', 'owner@wartil.com', 'admin');
        $recordingUrl = asset('storage/recordings/call_101.mp4');
        $call = $this->createCallWithRecording($recordingUrl, 'call_chan_101');

        // Dashboard renders both Play and Delete Recording buttons for Owner when recording exists
        $this->actingAs($admin)
            ->get(route('calls.index'))
            ->assertOk()
            ->assertSee('تشغيل التسجيل')
            ->assertSee('data-delete-url', false)
            ->assertSee('حذف التسجيل');

        // Execute DELETE recording via AJAX JSON
        $response = $this->actingAs($admin)
            ->deleteJson(route('calls.recording.destroy', $call));

        $response->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'تم حذف تسجيل المكالمة بنجاح مع الاحتفاظ بسجل المكالمة.')
            ->assertJsonPath('data.call_id', $call->id)
            ->assertJsonPath('data.recorded_calls_count', 0);

        // 1. Physical file removed from Storage disk
        Storage::disk('public')->assertMissing('recordings/call_101.mp4');

        // 2. Call record & financial data 100% intact; ONLY recording columns cleared
        $freshCall = $call->fresh();
        $this->assertNotNull($freshCall);
        $this->assertSame('ended', $freshCall->status);
        $this->assertSame(45, (int) $freshCall->duration_minutes);
        $this->assertEquals(112.50, (float) $freshCall->teacher_earnings);
        $this->assertSame('call_chan_101', $freshCall->channel_name);
        $this->assertNull($freshCall->recording_url);
        $this->assertNull($freshCall->agora_sid);
        $this->assertNull($freshCall->agora_resource_id);

        // 3. Audit log entry created accurately
        $audit = AuditLog::where('module', 'calls')
            ->where('action', 'delete')
            ->where('subject_id', $call->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($audit);
        $this->assertSame($recordingUrl, $audit->old_values['recording_url']);
        $this->assertNull($audit->new_values['recording_url']);
        $this->assertSame('call_chan_101', $audit->new_values['channel_name']);
        $this->assertContains('public:recordings/call_101.mp4', $audit->new_values['deleted_files']);

        // 4. Dashboard row now shows "لا يوجد تسجيل" and does NOT render delete button
        $this->actingAs($admin)
            ->get(route('calls.index'))
            ->assertOk()
            ->assertSee('لا يوجد تسجيل')
            ->assertDontSee('data-delete-url', false);
    }

    public function test_deleting_cloudflare_r2_hls_recording_issues_signed_delete_and_preserves_call(): void
    {
        Storage::fake('public');
        config([
            'services.agora.storage_bucket' => 'wartil-recordings',
            'services.agora.storage_access_key' => 'test-r2-access-key',
            'services.agora.storage_secret_key' => 'test-r2-secret-key',
            'services.agora.storage_endpoint' => 'https://r2.example.cloudflarestorage.com',
            'services.agora.public_url' => 'https://media.wartil.com',
        ]);

        Http::fake([
            'https://r2.example.cloudflarestorage.com/wartil-recordings?*' => Http::response(
                '<?xml version="1.0" encoding="UTF-8"?><ListBucketResult>'
                .'<Contents><Key>records/sessions/sid999_chan_r2.m3u8</Key></Contents>'
                .'<Contents><Key>records/sessions/sid999_chan_r2_0.ts</Key></Contents>'
                .'</ListBucketResult>',
                200
            ),
            'https://r2.example.cloudflarestorage.com/wartil-recordings/records/sessions/*' => Http::response('', 204),
        ]);

        $admin = $this->createUser('R2 Owner', 'r2.owner@wartil.com', 'admin');
        $call = $this->createCallWithRecording('https://media.wartil.com/records/sessions/sid999_chan_r2.m3u8', 'chan_r2');
        $call->update(['agora_sid' => 'sid999']);

        $this->actingAs($admin)
            ->delete(route('calls.recording.destroy', $call))
            ->assertRedirect()
            ->assertSessionHas('success', 'تم حذف تسجيل المكالمة بنجاح مع الاحتفاظ بسجل المكالمة.');

        // Verified signed DELETE calls for both playlist and TS segment
        Http::assertSent(fn (HttpClientRequest $req) => $req->method() === 'DELETE'
            && str_contains($req->url(), 'records/sessions/sid999_chan_r2.m3u8')
            && str_starts_with((string) $req->header('Authorization')[0], 'AWS4-HMAC-SHA256 '));

        Http::assertSent(fn (HttpClientRequest $req) => $req->method() === 'DELETE'
            && str_contains($req->url(), 'records/sessions/sid999_chan_r2_0.ts'));

        $fresh = $call->fresh();
        $this->assertNull($fresh->recording_url);
        $this->assertNull($fresh->agora_sid);
        $this->assertEquals(112.50, (float) $fresh->teacher_earnings);
    }

    public function test_deleting_when_physical_file_is_already_missing_succeeds_cleanly(): void
    {
        Storage::fake('public');
        // Intentionally do NOT create recordings/ghost_file.mp4 on disk

        $admin = $this->createUser('Owner Missing', 'owner.missing@wartil.com', 'admin');
        $call = $this->createCallWithRecording(asset('storage/recordings/ghost_file.mp4'), 'chan_ghost');

        $this->actingAs($admin)
            ->deleteJson(route('calls.recording.destroy', $call))
            ->assertOk()
            ->assertJsonPath('status', true);

        $this->assertNull($call->fresh()->recording_url);
        $this->assertEquals(112.50, (float) $call->fresh()->teacher_earnings);

        // Second delete attempt on already-cleared call returns clean 404 Arabic notice
        $this->actingAs($admin)
            ->deleteJson(route('calls.recording.destroy', $call))
            ->assertStatus(404)
            ->assertJsonPath('status', false)
            ->assertJsonPath('message', 'لا يوجد تسجيل محفوظ لهذه المكالمة بالفعل.');
    }

    public function test_unauthorized_supervisor_receives_403_and_cannot_delete_recording(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('recordings/protected.mp4', 'protected-audio');

        $call = $this->createCallWithRecording(asset('storage/recordings/protected.mp4'), 'chan_protected');

        // 1. Supervisor with calls.view ONLY (no calls.delete) -> cannot see button, receives 403
        $viewOnlySupervisor = $this->createSupervisor([
            ['calls', 'view'],
        ]);

        $this->actingAs($viewOnlySupervisor)
            ->get(route('calls.index'))
            ->assertOk()
            ->assertSee('تشغيل التسجيل')
            ->assertDontSee('data-delete-url', false);

        $this->actingAs($viewOnlySupervisor)
            ->deleteJson(route('calls.recording.destroy', $call))
            ->assertForbidden();

        // Recording file and DB record remain untouched
        Storage::disk('public')->assertExists('recordings/protected.mp4');
        $this->assertNotNull($call->fresh()->recording_url);

        // 2. Supervisor with calls.delete BUT recordings hidden in sensitive fields -> receives 403
        $hiddenRecSupervisor = $this->createSupervisor(
            [['calls', 'view'], ['calls', 'delete']],
            ['recordings']
        );

        $this->actingAs($hiddenRecSupervisor)
            ->deleteJson(route('calls.recording.destroy', $call))
            ->assertForbidden();

        Storage::disk('public')->assertExists('recordings/protected.mp4');
        $this->assertNotNull($call->fresh()->recording_url);

        // 3. Supervisor explicitly granted calls.delete (with recordings visible) -> succeeds (200)
        $authorizedSupervisor = $this->createSupervisor([
            ['calls', 'view'],
            ['calls', 'delete'],
        ]);

        $this->actingAs($authorizedSupervisor)
            ->deleteJson(route('calls.recording.destroy', $call))
            ->assertOk()
            ->assertJsonPath('status', true);

        Storage::disk('public')->assertMissing('recordings/protected.mp4');
        $this->assertNull($call->fresh()->recording_url);
    }

    public function test_unauthenticated_delete_recording_never_throws_route_login_not_defined_and_web_guard_admin_succeeds(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('recordings/guest_guard.mp4', 'binary-content');

        $call = $this->createCallWithRecording(asset('storage/recordings/guest_guard.mp4'), 'chan_guest_guard');

        // 1. Unauthenticated AJAX JSON DELETE -> returns 401 JSON (never RouteNotFoundException: Route [login] not defined)
        $this->deleteJson(route('calls.recording.destroy', $call))
            ->assertStatus(401)
            ->assertJsonPath('status', false);

        // 2. Unauthenticated standard web DELETE -> redirects cleanly to actual admin.login route (never Route [login] not defined)
        $this->delete(route('calls.recording.destroy', $call))
            ->assertRedirect(route('admin.login'));

        // 3. Unauthenticated Sanctum API request without JSON Accept header -> returns 401 JSON (never Route [login] not defined)
        $this->get('/api/v1/notifications')
            ->assertStatus(401);

        // File & DB still untouched after unauthenticated attempts
        Storage::disk('public')->assertExists('recordings/guest_guard.mp4');
        $this->assertNotNull($call->fresh()->recording_url);

        // 4. Authenticated admin via exact production 'web' guard -> succeeds (200) and cleans recording
        $admin = $this->createUser('Web Guard Owner', 'web.owner@wartil.com', 'admin');
        $this->actingAs($admin, 'web')
            ->deleteJson(route('calls.recording.destroy', $call))
            ->assertOk()
            ->assertJsonPath('status', true);

        Storage::disk('public')->assertMissing('recordings/guest_guard.mp4');
        $this->assertNull($call->fresh()->recording_url);
    }
}
