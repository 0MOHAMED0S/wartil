<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminAuthLoginTest extends TestCase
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

        RateLimiter::clear('admin@wartil.com|127.0.0.1');
        RateLimiter::clear('brute@wartil.com|127.0.0.1');
    }

    private function createUser(string $role, string $email, string $password = 'Secret123!'): User
    {
        return User::create([
            'name' => ucfirst($role).' User',
            'email' => $email,
            'password' => Hash::make($password),
            'role' => $role,
            'privacy_agree' => true,
        ]);
    }

    public function test_guest_can_view_admin_login_form_without_blocking_loader(): void
    {
        $response = $this->get(route('admin.login'));

        $response->assertOk()
            ->assertViewIs('dashboard.login')
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="remember"', false);

        $html = $response->getContent();
        $this->assertStringNotContainsString('id="loader-screen"', $html);
        $this->assertStringContainsString('overflow-y: auto;', $html);
    }

    public function test_authenticated_admin_is_redirected_and_non_admin_sees_login_form(): void
    {
        $admin = $this->createUser('admin', 'admin@wartil.com');
        $student = $this->createUser('student', 'student@wartil.com');

        // Authenticated admin visiting GET /admin/login redirects straight to dashboard
        $this->actingAs($admin)
            ->get(route('admin.login'))
            ->assertRedirect(route('admin.dashboard'));

        // Authenticated admin posting to POST /admin/login also redirects straight to dashboard
        $this->actingAs($admin)
            ->post(route('admin.login.post'), [])
            ->assertRedirect(route('admin.dashboard'));

        // Logged-in non-admin (student) visiting GET /admin/login sees login form cleanly (no redirect loop!)
        $this->actingAs($student)
            ->get(route('admin.login'))
            ->assertOk()
            ->assertViewIs('dashboard.login');
    }

    public function test_backend_validation_returns_arabic_errors_and_never_flashes_password(): void
    {
        // 1. Missing email & password
        $resEmpty = $this->from(route('admin.login'))
            ->post(route('admin.login.post'), []);

        $resEmpty->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors([
                'email' => 'البريد الإلكتروني مطلوب',
                'password' => 'كلمة المرور مطلوبة',
            ]);
        $this->assertArrayNotHasKey('password', session()->get('_old_input', []));

        // 2. Invalid email format & password < 6 chars
        $resInvalid = $this->from(route('admin.login'))
            ->post(route('admin.login.post'), [
                'email' => '  NOT-AN-EMAIL  ',
                'password' => '12345',
            ]);

        $resInvalid->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors([
                'email' => 'صيغة البريد الإلكتروني غير صحيحة',
                'password' => 'كلمة المرور يجب ألا تقل عن 6 أحرف',
            ]);
        $this->assertArrayNotHasKey('password', session()->get('_old_input', []));

        // 3. Unknown email / wrong password returns generic error (no email enumeration) and NEVER flashes password
        $resWrong = $this->from(route('admin.login'))
            ->post(route('admin.login.post'), [
                'email' => 'nonexistent@wartil.com',
                'password' => 'WrongPassword123',
                'remember' => '1',
            ]);

        $resWrong->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors([
                'email' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة',
            ]);

        $oldInput = session()->get('_old_input', []);
        $this->assertSame('nonexistent@wartil.com', $oldInput['email'] ?? null);
        $this->assertSame('1', $oldInput['remember'] ?? null);
        $this->assertArrayNotHasKey('password', $oldInput);
    }

    public function test_successful_admin_login_regenerates_session_and_rejects_non_admin_roles(): void
    {
        $admin = $this->createUser('admin', 'admin@wartil.com', 'AdminPass123');
        $this->createUser('student', 'student@wartil.com', 'StudentPass123');
        $this->createUser('teacher', 'teacher@wartil.com', 'TeacherPass123');

        // Non-admin student credentials rejected
        $this->from(route('admin.login'))
            ->post(route('admin.login.post'), [
                'email' => 'student@wartil.com',
                'password' => 'StudentPass123',
            ])
            ->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors(['email' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة']);
        $this->assertGuest('web');

        // Non-admin teacher credentials rejected
        $this->from(route('admin.login'))
            ->post(route('admin.login.post'), [
                'email' => 'teacher@wartil.com',
                'password' => 'TeacherPass123',
            ])
            ->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors(['email' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة']);
        $this->assertGuest('web');

        // Valid admin credentials (with uppercase & spaces) succeed and regenerate session
        $this->startSession();
        $oldSessionId = session()->getId();

        $resSuccess = $this->post(route('admin.login.post'), [
            'email' => '  ADMIN@WARTIL.COM  ',
            'password' => 'AdminPass123',
            'remember' => '1',
        ]);

        $resSuccess->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('success', 'مرحباً بك في لوحة التحكم');

        $this->assertAuthenticatedAs($admin, 'web');
        $this->assertNotSame($oldSessionId, session()->getId());
    }

    public function test_rate_limiting_blocks_brute_force_after_five_failed_attempts(): void
    {
        $this->createUser('admin', 'brute@wartil.com', 'CorrectPass123');

        for ($i = 1; $i <= 5; $i++) {
            $this->from(route('admin.login'))
                ->post(route('admin.login.post'), [
                    'email' => 'brute@wartil.com',
                    'password' => 'WrongPass123',
                ])
                ->assertRedirect(route('admin.login'))
                ->assertSessionHasErrors(['email' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة']);
        }

        // 6th attempt is throttled even with correct password, and password is NOT flashed
        $throttled = $this->from(route('admin.login'))
            ->post(route('admin.login.post'), [
                'email' => 'brute@wartil.com',
                'password' => 'CorrectPass123',
            ]);

        $throttled->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors(['email']);

        $emailError = session('errors')->first('email');
        $this->assertStringContainsString('تم تجاوز عدد محاولات الدخول المسموحة', $emailError);
        $this->assertArrayNotHasKey('password', session()->get('_old_input', []));
        $this->assertGuest('web');
    }

    public function test_logout_invalidates_session_and_redirects_to_admin_login(): void
    {
        $admin = $this->createUser('admin', 'admin@wartil.com', 'AdminPass123');

        $this->actingAs($admin);
        $this->startSession();
        $beforeLogoutSessionId = session()->getId();

        $response = $this->post(route('admin.logout'));

        $response->assertRedirect(route('admin.login'))
            ->assertSessionHas('success', 'تم تسجيل الخروج بنجاح');

        $this->assertGuest('web');
        $this->assertNotSame($beforeLogoutSessionId, session()->getId());
    }
}

