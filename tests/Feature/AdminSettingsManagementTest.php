<?php

namespace Tests\Feature;

use App\Models\Package;
use App\Models\Setting;
use App\Models\User;
use App\Models\UserPackage;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminSettingsManagementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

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
            $table->string('teacher_application_status')->default('close');
            $table->boolean('free_minutes_enabled')->default(false);
            $table->decimal('free_minutes_amount', 8, 2)->default(0);
            $table->integer('free_minutes_validity_days')->default(0);
            $table->timestamps();
        });

        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->decimal('egypt_price', 8, 2)->default(100);
            $table->decimal('arab_price', 8, 2)->default(150);
            $table->decimal('foreign_price', 8, 2)->default(200);
            $table->unsignedInteger('base_minutes')->default(60);
            $table->unsignedInteger('bonus_minutes')->default(0);
            $table->unsignedInteger('validity_days')->default(30);
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('user_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('package_id')->nullable();
            $table->decimal('remaining_minutes', 8, 2);
            $table->timestamp('expires_at')->nullable();
            $table->string('status')->default('active');
            $table->boolean('is_gift')->default(false);
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function createUser(string $role, string $email, string $name): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('Password123!'),
            'role' => $role,
            'privacy_agree' => true,
        ]);
    }

    public function test_access_control_protects_admin_settings_routes(): void
    {
        $this->get(route('settings.freeMinutes'))->assertRedirect(route('admin.login'));
        $this->post(route('settings.updateFreeMinutes'), [])->assertRedirect(route('admin.login'));
        $this->post(route('settings.toggleRegistration'), [])->assertRedirect(route('admin.login'));

        $student = $this->createUser('student', 'student@wartil.com', 'طالب');
        $this->actingAs($student)->get(route('settings.freeMinutes'))->assertForbidden();
        $this->actingAs($student)->post(route('settings.updateFreeMinutes'), [])->assertForbidden();
        $this->actingAs($student)->post(route('settings.toggleRegistration'), [])->assertForbidden();
    }

    public function test_free_minutes_page_renders_with_accurate_welcome_grant_kpis(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 18, 16, 0, 0));

        $admin = $this->createUser('admin', 'admin@wartil.com', 'Admin');
        $student = $this->createUser('student', 's1@wartil.com', 'طالب');
        $pkg = Package::create(['name' => 'باقة النور']);

        Setting::create([
            'teacher_application_status' => 'open',
            'free_minutes_enabled' => true,
            'free_minutes_amount' => 30,
            'free_minutes_validity_days' => 7,
        ]);

        // 1. Active unexpired welcome grant (30 min) -> INCLUDED in total & active
        UserPackage::create([
            'user_id' => $student->id,
            'package_id' => null,
            'remaining_minutes' => 30,
            'expires_at' => now()->addDays(5),
            'status' => 'active',
            'is_gift' => true,
        ]);

        // 2. Active never-expiring welcome grant (45 min, capitalized 'Active') -> INCLUDED in total & active
        UserPackage::create([
            'user_id' => $student->id,
            'package_id' => null,
            'remaining_minutes' => 45,
            'expires_at' => null,
            'status' => 'Active',
            'is_gift' => true,
        ]);

        // 3. Expired welcome grant -> INCLUDED in total & expired_or_used, EXCLUDED from active/remaining
        UserPackage::create([
            'user_id' => $student->id,
            'package_id' => null,
            'remaining_minutes' => 20,
            'expires_at' => now()->subDay(),
            'status' => 'active',
            'is_gift' => true,
        ]);

        // 4. Exhausted welcome grant (0 remaining) -> INCLUDED in total & expired_or_used, EXCLUDED from active
        UserPackage::create([
            'user_id' => $student->id,
            'package_id' => null,
            'remaining_minutes' => 0,
            'expires_at' => null,
            'status' => 'exhausted',
            'is_gift' => true,
        ]);

        // 5. Admin-gifted regular package (package_id != null, is_gift = true) -> MUST NOT count as welcome minutes!
        UserPackage::create([
            'user_id' => $student->id,
            'package_id' => $pkg->id,
            'remaining_minutes' => 120,
            'expires_at' => now()->addDays(30),
            'status' => 'active',
            'is_gift' => true,
        ]);

        // 6. Purchased package -> MUST NOT count!
        UserPackage::create([
            'user_id' => $student->id,
            'package_id' => $pkg->id,
            'remaining_minutes' => 60,
            'expires_at' => now()->addDays(30),
            'status' => 'active',
            'is_gift' => false,
        ]);

        $response = $this->actingAs($admin)->get(route('settings.freeMinutes'));
        $response->assertOk()->assertViewIs('dashboard.settings.free_minutes');

        $stats = $response->viewData('stats');
        $this->assertSame(4, $stats['total_grants_count']);
        $this->assertSame(2, $stats['active_grants_count']);
        $this->assertSame(75, $stats['total_remaining_minutes']);
        $this->assertSame(2, $stats['expired_or_used_count']);

        // Verify Wartil Emerald redesign replaced legacy purple styling & intrusive toggle Swal popup
        $html = $response->getContent();
        $this->assertStringNotContainsString('#6f42c1', $html);
        $this->assertStringNotContainsString('Swal.fire(', $html);
        $this->assertStringContainsString('إعدادات الدقائق المجانية', $html);
    }

    public function test_update_free_minutes_persists_valid_values_and_enforces_strict_validation(): void
    {
        $admin = $this->createUser('admin', 'admin@wartil.com', 'Admin');

        // 1. Enable with valid amount (30) and validity (7 days)
        $this->actingAs($admin)
            ->post(route('settings.updateFreeMinutes'), [
                'free_minutes_enabled' => '1',
                'free_minutes_amount' => '30',
                'free_minutes_validity_days' => '7',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $setting = Setting::firstOrFail();
        $this->assertTrue((bool) $setting->free_minutes_enabled);
        $this->assertEquals(30, (int) $setting->free_minutes_amount);
        $this->assertSame(7, (int) $setting->free_minutes_validity_days);

        // 2. Enable with validity_days = 0 (no expiry)
        $this->actingAs($admin)
            ->post(route('settings.updateFreeMinutes'), [
                'free_minutes_enabled' => '1',
                'free_minutes_amount' => '45',
                'free_minutes_validity_days' => '0',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $setting->refresh();
        $this->assertTrue((bool) $setting->free_minutes_enabled);
        $this->assertEquals(45, (int) $setting->free_minutes_amount);
        $this->assertSame(0, (int) $setting->free_minutes_validity_days);

        // 3. Disable (checkbox omitted) -> cleanly sets free_minutes_enabled = false even when amount is 0
        $this->actingAs($admin)
            ->post(route('settings.updateFreeMinutes'), [
                'free_minutes_amount' => '0',
                'free_minutes_validity_days' => '0',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $setting->refresh();
        $this->assertFalse((bool) $setting->free_minutes_enabled);
        $this->assertEquals(0, (int) $setting->free_minutes_amount);

        // 4. Reject enabling with amount = 0
        $this->actingAs($admin)
            ->post(route('settings.updateFreeMinutes'), [
                'free_minutes_enabled' => '1',
                'free_minutes_amount' => '0',
                'free_minutes_validity_days' => '7',
            ])
            ->assertSessionHasErrors(['free_minutes_amount']);

        $this->assertFalse((bool) $setting->fresh()->free_minutes_enabled);

        // 5. Reject negative values
        $this->actingAs($admin)
            ->post(route('settings.updateFreeMinutes'), [
                'free_minutes_enabled' => '1',
                'free_minutes_amount' => '-10',
                'free_minutes_validity_days' => '-1',
            ])
            ->assertSessionHasErrors(['free_minutes_amount', 'free_minutes_validity_days']);

        // 6. Reject non-integer decimal amount
        $this->actingAs($admin)
            ->post(route('settings.updateFreeMinutes'), [
                'free_minutes_enabled' => '1',
                'free_minutes_amount' => '12.5',
                'free_minutes_validity_days' => '7',
            ])
            ->assertSessionHasErrors(['free_minutes_amount']);

        // 7. Reject out-of-range values (> 10000 minutes / > 3650 days)
        $this->actingAs($admin)
            ->post(route('settings.updateFreeMinutes'), [
                'free_minutes_enabled' => '1',
                'free_minutes_amount' => '10001',
                'free_minutes_validity_days' => '3651',
            ])
            ->assertSessionHasErrors(['free_minutes_amount', 'free_minutes_validity_days']);
    }

    public function test_toggle_teacher_registration_switches_between_open_and_close(): void
    {
        $admin = $this->createUser('admin', 'admin@wartil.com', 'Admin');

        // Toggle ON (HTML checkbox sends 'on')
        $this->actingAs($admin)
            ->post(route('settings.toggleRegistration'), [
                'teacher_application_status' => 'on',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'تم فتح باب التسجيل بنجاح');

        $this->assertSame('open', Setting::firstOrFail()->teacher_application_status);

        // Toggle OFF (unchecked checkbox omits field)
        $this->actingAs($admin)
            ->post(route('settings.toggleRegistration'), [])
            ->assertRedirect()
            ->assertSessionHas('success', 'تم إغلاق باب التسجيل بنجاح');

        $this->assertSame('close', Setting::firstOrFail()->teacher_application_status);
    }
}

