<?php

namespace Tests\Feature;

use App\Models\AppVersion;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Role;
use App\Models\RolePermission;
use App\Models\Supervisor;
use App\Models\User;
use App\Services\AppVersionService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AppVersionControlTest extends TestCase
{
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
            '2026_01_29_010524_create_personal_access_tokens_table.php',
            '2026_03_04_210531_create_notifications_table.php',
            '2026_12_20_000002_create_departments_table.php',
            '2026_12_20_000003_create_roles_table.php',
            '2026_12_20_000004_create_role_permissions_table.php',
            '2026_12_20_000005_create_supervisors_table.php',
            '2026_12_20_000006_create_supervisor_roles_table.php',
            '2026_12_20_000007_create_supervisor_permission_overrides_table.php',
            '2026_12_20_000009_create_audit_logs_table.php',
            '2026_12_22_000001_create_app_versions_table.php',
        ] as $migrationFile) {
            $migration = require database_path('migrations/'.$migrationFile);
            $migration->up();
        }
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

    private function createSupervisorWithPermissions(array $permissions): User
    {
        $dept = Department::create([
            'name' => 'Settings Dept '.Str::random(4),
            'slug' => 'settings-dept-'.Str::random(6),
            'is_active' => true,
        ]);

        $role = Role::create([
            'name' => 'Role '.Str::random(4),
            'slug' => 'role-'.Str::random(6),
            'department_id' => $dept->id,
            'is_active' => true,
            'default_scope' => 'all',
        ]);

        foreach ($permissions as [$module, $action]) {
            RolePermission::create([
                'role_id' => $role->id,
                'module' => $module,
                'action' => $action,
            ]);
        }

        $supUser = $this->createUser('Supervisor User', 'sup.'.Str::random(5).'@wartil.com', 'supervisor');
        $supervisor = Supervisor::create([
            'user_id' => $supUser->id,
            'department_id' => $dept->id,
            'status' => 'active',
            'data_scope' => 'all',
        ]);
        $supervisor->roles()->attach($role->id);

        return $supUser;
    }

    public function test_migration_seeds_all_four_safe_defaults(): void
    {
        $this->assertSame(4, AppVersion::count());

        $expectedUrls = [
            'teacher:android' => 'https://play.google.com/store/apps/details?id=com.wartilteacher.app',
            'teacher:ios' => 'https://apps.apple.com/app/id6833252122',
            'student:android' => 'https://play.google.com/store/apps/details?id=com.wartil.app',
            'student:ios' => 'https://apps.apple.com/app/id6833256285',
        ];

        foreach ($expectedUrls as $pair => $url) {
            [$appType, $platform] = explode(':', $pair);
            $row = AppVersion::where('app_type', $appType)->where('platform', $platform)->first();
            $this->assertNotNull($row);
            $this->assertSame('1.0.0', $row->min_version);
            $this->assertSame(1, $row->min_build_number);
            $this->assertSame('1.0.0', $row->latest_version);
            $this->assertSame(1, $row->latest_build_number);
            $this->assertFalse($row->enforce_http_426);
            $this->assertSame($url, $row->store_url);
        }
    }

    public function test_public_endpoint_contract_and_build_comparisons(): void
    {
        $row = AppVersion::where('app_type', 'teacher')->where('platform', 'android')->firstOrFail();
        $row->update([
            'min_version' => '1.0.1',
            'min_build_number' => 33,
            'latest_version' => '1.0.2',
            'latest_build_number' => 34,
        ]);
        app(AppVersionService::class)->clearCache('teacher', 'android');

        // 1. Outdated build (< min_build_number) -> force_update: true, update_available: true
        $resOutdated = $this->getJson('/api/v1/app-version?app_type=teacher&platform=android&current_build=32&current_version=1.0.0');
        $resOutdated->assertOk()
            ->assertExactJson([
                'status' => true,
                'message' => 'ok',
                'data' => [
                    'app_type' => 'teacher',
                    'platform' => 'android',
                    'min_version' => '1.0.1',
                    'min_build_number' => 33,
                    'latest_version' => '1.0.2',
                    'latest_build_number' => 34,
                    'force_update' => true,
                    'update_available' => true,
                    'store_url' => 'https://play.google.com/store/apps/details?id=com.wartilteacher.app',
                    'title_ar' => AppVersion::DEFAULT_TITLE_AR,
                    'title_en' => AppVersion::DEFAULT_TITLE_EN,
                    'message_ar' => AppVersion::DEFAULT_MESSAGE_AR,
                    'message_en' => AppVersion::DEFAULT_MESSAGE_EN,
                ],
            ]);

        // 2. Optional update (min <= current < latest) -> force_update: false, update_available: true
        $this->getJson('/api/v1/app-version?app_type=teacher&platform=android&current_build=33')
            ->assertOk()
            ->assertJsonPath('data.force_update', false)
            ->assertJsonPath('data.update_available', true);

        // 3. Up-to-date (current >= latest) -> force_update: false, update_available: false
        $this->getJson('/api/v1/app-version?app_type=teacher&platform=android&current_build=34')
            ->assertOk()
            ->assertJsonPath('data.force_update', false)
            ->assertJsonPath('data.update_available', false);

        // 4. Omitted current_build -> force_update: false, update_available: false
        $this->getJson('/api/v1/app-version?app_type=teacher&platform=android')
            ->assertOk()
            ->assertJsonPath('data.force_update', false)
            ->assertJsonPath('data.update_available', false);

        // 5. Invalid app_type or platform -> HTTP 422
        $this->getJson('/api/v1/app-version?app_type=admin&platform=android')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['app_type']);

        $this->getJson('/api/v1/app-version?app_type=student&platform=web')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['platform']);
    }

    public function test_http_426_middleware_safety_and_enforcement(): void
    {
        $student = $this->createUser('Mobile Student', 'mobile.stu@wartil.com', 'student');
        Sanctum::actingAs($student);

        $row = AppVersion::where('app_type', 'student')->where('platform', 'ios')->firstOrFail();
        $row->update([
            'min_version' => '2.0.0',
            'min_build_number' => 50,
            'latest_version' => '2.1.0',
            'latest_build_number' => 55,
            'enforce_http_426' => false,
        ]);
        app(AppVersionService::class)->clearCache('student', 'ios');

        // 1. Outdated build with enforce_http_426 = false -> passes through (200)
        $this->withHeaders([
            'X-App-Type' => 'student',
            'X-Platform' => 'ios',
            'X-App-Build' => '40',
        ])->getJson('/api/v1/notifications')
            ->assertOk();

        // Enable HTTP 426 enforcement
        $row->update(['enforce_http_426' => true]);
        app(AppVersionService::class)->clearCache('student', 'ios');

        // 2. Legacy request WITHOUT headers -> MUST pass through untouched even when enforce_http_426 = true
        $this->flushHeaders();
        $this->getJson('/api/v1/notifications')->assertOk();

        // 3. Partial or invalid headers -> MUST pass through untouched
        $this->flushHeaders();
        $this->withHeaders([
            'X-App-Type' => 'student',
            'X-Platform' => 'ios',
            'X-App-Build' => 'not-a-number',
        ])->getJson('/api/v1/notifications')->assertOk();

        $this->flushHeaders();
        $this->withHeaders([
            'X-App-Type' => 'student',
            'X-Platform' => 'ios',
        ])->getJson('/api/v1/notifications')->assertOk();

        // 4. Outdated build WITH enforce_http_426 = true -> HTTP 426 Upgrade Required with exact data payload
        $this->flushHeaders();
        $res426 = $this->withHeaders([
            'X-App-Type' => 'student',
            'X-Platform' => 'ios',
            'X-App-Build' => '49',
        ])->getJson('/api/v1/notifications');

        $res426->assertStatus(426)
            ->assertJsonPath('status', false)
            ->assertJsonPath('message', AppVersion::DEFAULT_MESSAGE_AR)
            ->assertJsonPath('data.app_type', 'student')
            ->assertJsonPath('data.platform', 'ios')
            ->assertJsonPath('data.min_build_number', 50)
            ->assertJsonPath('data.latest_build_number', 55)
            ->assertJsonPath('data.force_update', true)
            ->assertJsonPath('data.update_available', true)
            ->assertJsonPath('data.store_url', 'https://apps.apple.com/app/id6833256285');

        // 5. GET /api/v1/app-version MUST NEVER self-block (returns 200 even with outdated headers!)
        $this->withHeaders([
            'X-App-Type' => 'student',
            'X-Platform' => 'ios',
            'X-App-Build' => '49',
        ])->getJson('/api/v1/app-version?app_type=student&platform=ios&current_build=49')
            ->assertOk()
            ->assertJsonPath('data.force_update', true);

        // 6. Up-to-date build (X-App-Build >= min_build_number) -> passes through normally (200)
        $this->withHeaders([
            'X-App-Type' => 'student',
            'X-Platform' => 'ios',
            'X-App-Build' => '50',
        ])->getJson('/api/v1/notifications')->assertOk();

        // 7. Fault isolation: if app_versions table is dropped mid-flight, middleware never blocks traffic
        Cache::flush();
        Schema::dropIfExists('app_versions');
        $this->withHeaders([
            'X-App-Type' => 'student',
            'X-Platform' => 'ios',
            'X-App-Build' => '1',
        ])->getJson('/api/v1/notifications')->assertOk();
    }

    public function test_admin_dashboard_update_invalidates_cache_logs_audit_and_validates_builds(): void
    {
        $admin = $this->createUser('Platform Owner', 'owner@wartil.com', 'admin');
        $row = AppVersion::where('app_type', 'teacher')->where('platform', 'ios')->firstOrFail();

        // Admin can view /dashboard/app-versions with safety alert & all 4 cards
        $this->actingAs($admin)
            ->get(route('dashboard.app-versions.index'))
            ->assertOk()
            ->assertSee('تطبيق المعلم — Android')
            ->assertSee('تطبيق المعلم — iOS')
            ->assertSee('تطبيق الطالب — Android')
            ->assertSee('تطبيق الطالب — iOS')
            ->assertSee('لا ترفع رقم min_build_number');

        // Prime the cache via public endpoint (currently min_build_number = 1)
        $this->getJson('/api/v1/app-version?app_type=teacher&platform=ios&current_build=20')
            ->assertOk()
            ->assertJsonPath('data.min_build_number', 1)
            ->assertJsonPath('data.force_update', false);

        // Validation rejects latest_build_number < min_build_number
        $this->actingAs($admin)
            ->from(route('dashboard.app-versions.index'))
            ->put(route('dashboard.app-versions.update', $row), [
                'min_version' => '1.2.0',
                'min_build_number' => 40,
                'latest_version' => '1.1.0',
                'latest_build_number' => 35,
                'enforce_http_426' => '1',
                'store_url' => 'https://apps.apple.com/app/id6833252122',
                'title_ar' => 'تحديث مطلوب',
                'title_en' => 'Update Required',
                'message_ar' => 'يرجى التحديث.',
                'message_en' => 'Please update.',
            ])
            ->assertRedirect(route('dashboard.app-versions.index'))
            ->assertSessionHasErrors(['latest_build_number']);

        $this->assertSame(1, $row->fresh()->min_build_number);

        // Valid admin update persists DB, invalidates cache immediately, and writes audit_logs
        $this->actingAs($admin)
            ->put(route('dashboard.app-versions.update', $row), [
                'min_version' => '1.5.0',
                'min_build_number' => 40,
                'latest_version' => '1.6.0',
                'latest_build_number' => 45,
                'enforce_http_426' => '1',
                'store_url' => 'https://apps.apple.com/app/id6833252122',
                'title_ar' => 'تحديث إلزامي',
                'title_en' => 'Mandatory Update',
                'message_ar' => 'نسخة جديدة أسرع للمكالمات.',
                'message_en' => 'A faster new version for calls is available.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $fresh = $row->fresh();
        $this->assertSame(40, $fresh->min_build_number);
        $this->assertSame(45, $fresh->latest_build_number);
        $this->assertTrue($fresh->enforce_http_426);
        $this->assertSame($admin->id, $fresh->updated_by);

        // Public API immediately reflects new values (cache invalidated!)
        $this->getJson('/api/v1/app-version?app_type=teacher&platform=ios&current_build=20')
            ->assertOk()
            ->assertJsonPath('data.min_version', '1.5.0')
            ->assertJsonPath('data.min_build_number', 40)
            ->assertJsonPath('data.latest_build_number', 45)
            ->assertJsonPath('data.force_update', true)
            ->assertJsonPath('data.title_ar', 'تحديث إلزامي');

        // Audit log recorded with old vs new diff
        $audit = AuditLog::where('module', 'app_versions')
            ->where('action', 'update')
            ->where('subject_id', $row->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($audit);
        $this->assertSame(1, $audit->old_values['min_build_number']);
        $this->assertSame(40, $audit->new_values['min_build_number']);
        $this->assertFalse($audit->old_values['enforce_http_426']);
        $this->assertTrue($audit->new_values['enforce_http_426']);
    }

    public function test_supervisor_permissions_are_enforced_for_view_and_edit(): void
    {
        $row = AppVersion::where('app_type', 'student')->where('platform', 'android')->firstOrFail();

        // Supervisor with settings.view ONLY -> can view (read-only), gets 403 on update
        $viewerSupervisor = $this->createSupervisorWithPermissions([
            ['settings', 'view'],
        ]);

        $this->actingAs($viewerSupervisor)
            ->get(route('dashboard.app-versions.index'))
            ->assertOk()
            ->assertSee('وضع القراءة فقط')
            ->assertDontSee('حفظ التعديلات وتحديث الكاش فوراً');

        $this->actingAs($viewerSupervisor)
            ->put(route('dashboard.app-versions.update', $row), [
                'min_version' => '2.0.0',
                'min_build_number' => 99,
                'latest_version' => '2.0.0',
                'latest_build_number' => 99,
                'title_ar' => 'اختبار',
                'title_en' => 'Test',
                'message_ar' => 'رسالة',
                'message_en' => 'Message',
            ])
            ->assertForbidden();

        $this->assertSame(1, $row->fresh()->min_build_number);

        // Supervisor without settings.view -> gets 403 on index
        $noAccessSupervisor = $this->createSupervisorWithPermissions([
            ['students', 'view'],
        ]);

        $this->actingAs($noAccessSupervisor)
            ->get(route('dashboard.app-versions.index'))
            ->assertForbidden();
    }
}
