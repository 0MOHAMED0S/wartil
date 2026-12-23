<?php

namespace Tests\Feature;

use App\Models\CallSession;
use App\Models\Country;
use App\Models\OtpCode;
use App\Models\Package;
use App\Models\Setting;
use App\Models\Student;
use App\Models\User;
use App\Models\UserDeviceToken;
use App\Models\UserPackage;
use App\Services\DailyFreeMinutesService;
use App\Services\FcmService;
use App\Services\NotificationCenterService;
use App\Services\PrivateCallLifecycleService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

class DailyFreeMinutesTest extends TestCase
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

        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 2);
            $table->string('currency_code')->default('EGP');
            $table->string('currency_name')->default('Egyptian Pound');
            $table->string('currency_symbol')->nullable()->default('ج.م');
            $table->decimal('rate_to_usd', 15, 6)->default(1);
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
            $table->string('gender')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->string('profile_photo_path')->nullable();
            $table->boolean('is_online')->default(true);
            $table->decimal('balance', 10, 2)->default(0);
            $table->unsignedInteger('minutes')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('teacher_application_status')->default('close');
            $table->boolean('free_minutes_enabled')->default(false);
            $table->decimal('free_minutes_amount', 8, 2)->default(0);
            $table->integer('free_minutes_validity_days')->default(0);
            $table->boolean('daily_free_minutes_enabled')->default(false);
            $table->unsignedInteger('daily_free_minutes_amount')->default(10);
            $table->string('daily_free_minutes_target', 32)->default('all_students');
            $table->string('daily_free_minutes_renewal_time', 5)->default('00:00');
            $table->boolean('daily_free_minutes_notify_enabled')->default(true);
            $table->string('daily_free_minutes_last_renewed_for_date', 10)->nullable();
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
            $table->decimal('remaining_minutes', 8, 2)->default(0);
            $table->timestamp('expires_at')->nullable();
            $table->string('status')->default('active');
            $table->boolean('is_gift')->default(false);
            $table->boolean('is_daily_gift')->default(false);
            $table->timestamps();
            $table->index(['user_id', 'is_daily_gift', 'status'], 'user_packages_user_daily_status_idx');
        });

        Schema::create('call_sessions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('teacher_id')->nullable();
            $table->string('channel_name')->nullable();
            $table->integer('duration_minutes')->default(0);
            $table->string('student_region')->nullable();
            $table->decimal('teacher_earnings', 10, 2)->default(0);
            $table->text('recording_url')->nullable();
            $table->string('status', 30)->default('ended');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();
        });

        Schema::create('slot_bookings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('teacher_slot_id')->nullable();
            $table->integer('deducted_minutes')->default(0);
            $table->integer('actual_duration')->default(0);
            $table->string('status', 30)->default('scheduled');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();
        });

        Schema::create('gift_cards', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sender_id')->nullable();
            $table->unsignedBigInteger('package_id')->nullable();
            $table->integer('minutes')->default(0);
            $table->decimal('price', 8, 2)->default(0);
            $table->string('recipient_name')->nullable();
            $table->string('occasion')->nullable();
            $table->string('payment_status', 30)->default('paid');
            $table->string('status', 30)->default('active');
            $table->unsignedBigInteger('claimed_by_user_id')->nullable();
            $table->timestamp('claimed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('session_students', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('recitation_session_id');
            $table->unsignedBigInteger('user_id');
            $table->timestamp('joined_at')->nullable();
            $table->timestamp('left_at')->nullable();
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('notification_reminder_logs', function (Blueprint $table) {
            $table->id();
            $table->string('reminder_key', 191)->unique();
            $table->string('type', 64);
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamp('sent_at')->nullable();
        });

        Schema::create('user_device_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->string('token', 255)->unique();
            $table->string('platform', 20)->default('android');
            $table->string('app_type', 20)->default('student');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->morphs('tokenable');
            $table->string('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('otp_codes', function (Blueprint $table) {
            $table->id();
            $table->string('email');
            $table->string('purpose', 32)->default('registration');
            $table->string('otp')->nullable();
            $table->string('otp_hash')->nullable();
            $table->timestamp('last_sent_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_verified')->default(false);
            $table->unsignedInteger('verification_attempts')->default(0);
            $table->timestamp('verified_at')->nullable();
            $table->string('registration_token_hash', 64)->nullable();
            $table->timestamp('registration_expires_at')->nullable();
            $table->timestamp('registration_completed_at')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        Mockery::close();
        parent::tearDown();
    }

    private function createCountry(): Country
    {
        return Country::firstOrCreate(
            ['code' => 'EG'],
            ['name' => 'Egypt', 'currency_code' => 'EGP', 'currency_name' => 'Egyptian Pound', 'rate_to_usd' => 50]
        );
    }

    private function createStudent(string $email = 'student@wartil.com', string $name = 'أحمد الطالب', bool $withProfile = true): User
    {
        $country = $this->createCountry();

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('Password123!'),
            'role' => 'student',
            'privacy_agree' => true,
        ]);

        if ($withProfile) {
            Student::create([
                'user_id' => $user->id,
                'country_id' => $country->id,
                'phone' => '01012345678',
                'gender' => 'male',
                'birth_date' => '2000-01-01',
            ]);
        }

        return $user;
    }

    private function createAdmin(): User
    {
        return User::create([
            'name' => 'Admin Owner',
            'email' => 'admin@wartil.com',
            'password' => Hash::make('AdminPass123!'),
            'role' => 'admin',
            'privacy_agree' => true,
        ]);
    }

    public function test_1_admin_free_minutes_page_renders_both_sections_and_persists_validated_settings(): void
    {
        $admin = $this->createAdmin();
        $student = $this->createStudent('s1@wartil.com');

        // Access control check
        $this->post(route('settings.updateDailyFreeMinutes'), [])->assertRedirect(route('admin.login'));
        $this->actingAs($student)->post(route('settings.updateDailyFreeMinutes'), [])->assertForbidden();

        // Render existing Free Minutes page (NO new separate page)
        $pageRes = $this->actingAs($admin)->get(route('settings.freeMinutes'));
        $pageRes->assertOk()->assertViewIs('dashboard.settings.free_minutes');
        $html = $pageRes->getContent();

        $this->assertStringContainsString('تكوين الهدية الترحيبية للطلاب الجدد', $html);
        $this->assertStringContainsString('الدقائق المجانية اليومية', $html);
        $this->assertStringContainsString('معاينة الدقائق المجانية اليومية', $html);
        $this->assertStringContainsString('غير مسموح', $html);
        $this->assertStringContainsString('جميع الطلاب (الحاليون والجدد)', $html);
        $this->assertStringContainsString('100 دقيقة', $html);

        // Save valid custom settings (03:30 renewal time, 30 min, notifications ON)
        $this->actingAs($admin)
            ->post(route('settings.updateDailyFreeMinutes'), [
                'daily_free_minutes_enabled' => '1',
                'daily_free_minutes_amount' => '30',
                'daily_free_minutes_target' => 'all_students',
                'daily_free_minutes_renewal_time' => '03:30',
                'daily_free_minutes_notify_enabled' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $setting = Setting::firstOrFail();
        $this->assertTrue($setting->daily_free_minutes_enabled);
        $this->assertSame(30, $setting->daily_free_minutes_amount);
        $this->assertSame('all_students', $setting->daily_free_minutes_target);
        $this->assertSame('03:30', $setting->daily_free_minutes_renewal_time);
        $this->assertTrue($setting->daily_free_minutes_notify_enabled);

        // Validation rejects 0 minutes, negative minutes, invalid time format, invalid target
        $this->actingAs($admin)
            ->post(route('settings.updateDailyFreeMinutes'), [
                'daily_free_minutes_enabled' => '1',
                'daily_free_minutes_amount' => '0',
                'daily_free_minutes_target' => 'invalid_target',
                'daily_free_minutes_renewal_time' => '25:99',
            ])
            ->assertSessionHasErrors([
                'daily_free_minutes_amount',
                'daily_free_minutes_target',
                'daily_free_minutes_renewal_time',
            ]);

        $this->actingAs($admin)
            ->post(route('settings.updateDailyFreeMinutes'), [
                'daily_free_minutes_enabled' => '1',
                'daily_free_minutes_amount' => '-5',
                'daily_free_minutes_target' => 'all_students',
                'daily_free_minutes_renewal_time' => '00:00',
            ])
            ->assertSessionHasErrors(['daily_free_minutes_amount']);
    }

    public function test_2_automatic_renewal_respects_default_midnight_and_custom_renewal_times(): void
    {
        $student = $this->createStudent('renew@wartil.com');

        Setting::create([
            'daily_free_minutes_enabled' => true,
            'daily_free_minutes_amount' => 15,
            'daily_free_minutes_target' => 'all_students',
            'daily_free_minutes_renewal_time' => '06:00',
            'daily_free_minutes_notify_enabled' => false,
        ]);

        // 1. At 05:59 AM -> NOT due yet
        Carbon::setTestNow(Carbon::create(2026, 12, 23, 5, 59, 0));
        Artisan::call('daily-free-minutes:renew');
        $this->assertSame(0, UserPackage::where('user_id', $student->id)->where('is_daily_gift', true)->count());

        // 2. At 06:00 AM -> DUE! Grants exact 15 minutes expiring tomorrow 06:00 AM
        Carbon::setTestNow(Carbon::create(2026, 12, 23, 6, 0, 0));
        Artisan::call('daily-free-minutes:renew');

        $grant = UserPackage::where('user_id', $student->id)->where('is_daily_gift', true)->first();
        $this->assertNotNull($grant);
        $this->assertSame(15, (int) $grant->remaining_minutes);
        $this->assertSame('active', $grant->status);
        $this->assertSame('2026-12-24 06:00:00', Carbon::parse($grant->expires_at)->toDateTimeString());
        $this->assertSame('2026-12-23', Setting::firstOrFail()->daily_free_minutes_last_renewed_for_date);

        // 3. Test midnight (00:00) renewal on next day after switching renewal_time back to 00:00
        Setting::firstOrFail()->update([
            'daily_free_minutes_renewal_time' => '00:00',
            'daily_free_minutes_amount' => 10,
        ]);

        Carbon::setTestNow(Carbon::create(2026, 12, 24, 0, 0, 0));
        Artisan::call('daily-free-minutes:renew');

        $newGrant = UserPackage::where('user_id', $student->id)->where('is_daily_gift', true)->where('status', 'active')->firstOrFail();
        $this->assertSame(10, (int) $newGrant->remaining_minutes);
        $this->assertSame('2026-12-25 00:00:00', Carbon::parse($newGrant->expires_at)->toDateTimeString());
    }

    public function test_3_strict_no_rollover_resets_unused_daily_minutes_without_inflating_wallet_expired_minutes(): void
    {
        $student = $this->createStudent('noroll@wartil.com');

        Setting::create([
            'daily_free_minutes_enabled' => true,
            'daily_free_minutes_amount' => 10,
            'daily_free_minutes_target' => 'all_students',
            'daily_free_minutes_renewal_time' => '00:00',
            'daily_free_minutes_notify_enabled' => false,
        ]);

        // Day 1 at 00:00: Student gets 10 daily minutes, uses 3 (7 remaining)
        Carbon::setTestNow(Carbon::create(2026, 12, 23, 0, 0, 0));
        Artisan::call('daily-free-minutes:renew');

        $day1Grant = UserPackage::where('user_id', $student->id)->where('is_daily_gift', true)->firstOrFail();
        $day1Grant->update(['remaining_minutes' => 7]);

        // Day 2 at 00:00: Renewal expires the remaining 7m and grants fresh 10m (NOT 17m!)
        Carbon::setTestNow(Carbon::create(2026, 12, 24, 0, 0, 0));
        Artisan::call('daily-free-minutes:renew');

        $this->assertSame('expired', $day1Grant->fresh()->status);
        $activeDailySum = (int) UserPackage::where('user_id', $student->id)
            ->where('is_daily_gift', true)
            ->currentlyActive(now())
            ->sum('remaining_minutes');
        $this->assertSame(10, $activeDailySum);

        // Wallet summary shows available = 10 and expired_minutes = 0 (daily resets do NOT pollute expired paid minutes!)
        Sanctum::actingAs($student);
        $this->getJson('/api/student/wallet')
            ->assertOk()
            ->assertJsonPath('data.summary.available_minutes', 10)
            ->assertJsonPath('data.summary.expired_minutes', 0);
    }

    public function test_4_strict_idempotency_prevents_double_grants_and_duplicate_notifications_on_double_run(): void
    {
        $student = $this->createStudent('idempotent@wartil.com');

        Setting::create([
            'daily_free_minutes_enabled' => true,
            'daily_free_minutes_amount' => 10,
            'daily_free_minutes_target' => 'all_students',
            'daily_free_minutes_renewal_time' => '00:00',
            'daily_free_minutes_notify_enabled' => true,
        ]);

        Carbon::setTestNow(Carbon::create(2026, 12, 23, 0, 5, 0));

        // Run command 3 times in the same cycle
        Artisan::call('daily-free-minutes:renew');
        Artisan::call('daily-free-minutes:renew');
        Artisan::call('daily-free-minutes:renew');

        $this->assertSame(1, UserPackage::where('user_id', $student->id)->where('is_daily_gift', true)->count());
        $this->assertSame(1, DB::table('notifications')->where('notifiable_id', $student->id)->count());
    }

    public function test_5_complete_independence_from_paid_subscriptions_and_welcome_trial_gift(): void
    {
        $admin = $this->createAdmin();
        $student = $this->createStudent('indep@wartil.com');
        $pkg = Package::create(['name' => 'باقة 120', 'base_minutes' => 100, 'bonus_minutes' => 20, 'validity_days' => 30]);

        Setting::create([
            'free_minutes_enabled' => true,
            'free_minutes_amount' => 10,
            'free_minutes_validity_days' => 0,
            'daily_free_minutes_enabled' => true,
            'daily_free_minutes_amount' => 10,
            'daily_free_minutes_target' => 'all_students',
            'daily_free_minutes_renewal_time' => '00:00',
            'daily_free_minutes_notify_enabled' => false,
        ]);

        $paid = UserPackage::create([
            'user_id' => $student->id,
            'package_id' => $pkg->id,
            'remaining_minutes' => 120,
            'expires_at' => now()->addDays(30),
            'status' => 'active',
            'is_gift' => false,
            'is_daily_gift' => false,
        ]);

        $welcome = UserPackage::create([
            'user_id' => $student->id,
            'package_id' => null,
            'remaining_minutes' => 10,
            'expires_at' => null,
            'status' => 'active',
            'is_gift' => true,
            'is_daily_gift' => false,
        ]);

        Carbon::setTestNow(Carbon::create(2026, 12, 23, 0, 0, 0));
        Artisan::call('daily-free-minutes:renew');

        // Wallet & Profile BOTH report 120 + 10 + 10 = 140 minutes
        Sanctum::actingAs($student);
        $this->getJson('/api/student/wallet')
            ->assertOk()
            ->assertJsonPath('data.summary.available_minutes', 140)
            ->assertJsonPath('data.summary.total_original_minutes', 140);

        $this->getJson('/api/student/profile')
            ->assertOk()
            ->assertJsonPath('data.statistics.available_minutes', 140);

        // Admin Welcome KPIs MUST exclude daily gift grants!
        auth()->forgetGuards();
        $adminPage = $this->actingAs($admin, 'web')->get(route('settings.freeMinutes'))->assertOk();
        $this->assertSame(1, $adminPage->viewData('stats')['total_grants_count']);
        $this->assertSame(10, $adminPage->viewData('stats')['total_remaining_minutes']);
        $this->assertSame(1, $adminPage->viewData('dailyStats')['active_grants_count']);
        $this->assertSame(10, $adminPage->viewData('dailyStats')['total_remaining_minutes']);

        // Disabling daily feature expires daily grant ONLY — paid & welcome remain 100% untouched!
        $this->actingAs($admin, 'web')
            ->post(route('settings.updateDailyFreeMinutes'), [
                'daily_free_minutes_amount' => '10',
                'daily_free_minutes_target' => 'all_students',
                'daily_free_minutes_renewal_time' => '00:00',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('active', $paid->fresh()->status);
        $this->assertSame(120, (int) $paid->fresh()->remaining_minutes);
        $this->assertSame('active', $welcome->fresh()->status);
        $this->assertSame(10, (int) $welcome->fresh()->remaining_minutes);
        $this->assertSame(0, UserPackage::where('user_id', $student->id)->where('is_daily_gift', true)->where('status', 'active')->count());

        auth()->forgetGuards();
        Sanctum::actingAs($student);
        $this->getJson('/api/student/wallet')
            ->assertOk()
            ->assertJsonPath('data.summary.available_minutes', 130);
    }

    public function test_6_earliest_expiring_first_deducts_from_daily_gift_before_paid_and_welcome_packages(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 23, 10, 0, 0));

        $student = $this->createStudent('deduct@wartil.com');
        $teacherUser = User::create([
            'name' => 'معلم التلاوة',
            'email' => 'teacher.ded@wartil.com',
            'password' => Hash::make('Pass12345!'),
            'role' => 'teacher',
        ]);
        $teacherId = DB::table('teachers')->insertGetId([
            'user_id' => $teacherUser->id,
            'is_online' => true,
            'balance' => 0,
            'minutes' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $pkg = Package::create(['name' => 'باقة شهرية', 'base_minutes' => 120, 'bonus_minutes' => 0, 'validity_days' => 30]);

        $paid = UserPackage::create([
            'user_id' => $student->id,
            'package_id' => $pkg->id,
            'remaining_minutes' => 120,
            'expires_at' => now()->addDays(30),
            'status' => 'active',
            'is_gift' => false,
            'is_daily_gift' => false,
        ]);

        $welcome = UserPackage::create([
            'user_id' => $student->id,
            'package_id' => null,
            'remaining_minutes' => 10,
            'expires_at' => null,
            'status' => 'active',
            'is_gift' => true,
            'is_daily_gift' => false,
        ]);

        $daily = UserPackage::create([
            'user_id' => $student->id,
            'package_id' => null,
            'remaining_minutes' => 10,
            'expires_at' => Carbon::create(2026, 12, 24, 0, 0, 0),
            'status' => 'active',
            'is_gift' => true,
            'is_daily_gift' => true,
        ]);

        // Verify deduction priority order returned by PrivateCallLifecycleService
        $lifecycle = app(PrivateCallLifecycleService::class);
        $orderedIds = $lifecycle->getActivePackages($student->id)->pluck('id')->all();
        $this->assertSame([$daily->id, $paid->id, $welcome->id], $orderedIds);

        // Terminate a 6-minute call -> MUST deduct strictly from the daily gift (4m left)!
        Event::fake();
        $call = CallSession::create([
            'student_id' => $student->id,
            'teacher_id' => $teacherId,
            'channel_name' => 'daily_priority_call',
            'status' => 'ongoing',
            'started_at' => now()->subMinutes(6),
            'duration_minutes' => 0,
        ]);

        $lifecycle->terminateCall($call, $student->id);

        $this->assertSame(4, (int) $daily->fresh()->remaining_minutes);
        $this->assertSame(120, (int) $paid->fresh()->remaining_minutes);
        $this->assertSame(10, (int) $welcome->fresh()->remaining_minutes);
    }

    public function test_7_new_student_registration_grants_both_welcome_and_daily_when_both_enabled(): void
    {
        Notification::fake();
        Http::fake();
        Carbon::setTestNow(Carbon::create(2026, 12, 23, 12, 0, 0));

        $this->createCountry();

        Setting::create([
            'free_minutes_enabled' => true,
            'free_minutes_amount' => 10,
            'free_minutes_validity_days' => 30,
            'daily_free_minutes_enabled' => true,
            'daily_free_minutes_amount' => 10,
            'daily_free_minutes_target' => 'all_students',
            'daily_free_minutes_renewal_time' => '00:00',
            'daily_free_minutes_notify_enabled' => false,
        ]);

        $regTokenA = str_repeat('a', 64);
        OtpCode::create([
            'email' => 'new.both@wartil.com',
            'purpose' => OtpCode::PURPOSE_REGISTRATION,
            'is_verified' => true,
            'verified_at' => now(),
            'registration_token_hash' => hash('sha256', $regTokenA),
            'registration_expires_at' => now()->addMinutes(30),
        ]);

        $this->postJson('/api/student/register/complete', [
            'email' => 'new.both@wartil.com',
            'registration_token' => $regTokenA,
            'name' => 'طالب جديد شامل',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'phone' => '01099887766',
            'address' => 'Cairo',
            'qualification' => 'BA',
            'professional_status' => 'student',
            'gender' => 'male',
            'birth_date' => '2001-05-10',
            'privacy_agree' => true,
        ])->assertCreated();

        $userBoth = User::where('email', 'new.both@wartil.com')->firstOrFail();
        $this->assertSame(1, UserPackage::where('user_id', $userBoth->id)->where('is_daily_gift', false)->count());
        $this->assertSame(1, UserPackage::where('user_id', $userBoth->id)->where('is_daily_gift', true)->count());

        Sanctum::actingAs($userBoth);
        $this->getJson('/api/student/wallet')
            ->assertOk()
            ->assertJsonPath('data.summary.available_minutes', 20);

        // Now disable Daily Free Minutes -> next new student receives ONLY Welcome Gift (10m)
        Setting::firstOrFail()->update(['daily_free_minutes_enabled' => false]);

        $regTokenB = str_repeat('b', 64);
        OtpCode::create([
            'email' => 'new.welcome@wartil.com',
            'purpose' => OtpCode::PURPOSE_REGISTRATION,
            'is_verified' => true,
            'verified_at' => now(),
            'registration_token_hash' => hash('sha256', $regTokenB),
            'registration_expires_at' => now()->addMinutes(30),
        ]);

        $this->postJson('/api/student/register/complete', [
            'email' => 'new.welcome@wartil.com',
            'registration_token' => $regTokenB,
            'name' => 'طالب ترحيب فقط',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'phone' => '01099887755',
            'address' => 'Cairo',
            'qualification' => 'BA',
            'professional_status' => 'student',
            'gender' => 'male',
            'birth_date' => '2001-05-10',
            'privacy_agree' => true,
        ])->assertCreated();

        $userWelcomeOnly = User::where('email', 'new.welcome@wartil.com')->firstOrFail();
        $this->assertSame(1, UserPackage::where('user_id', $userWelcomeOnly->id)->where('is_daily_gift', false)->count());
        $this->assertSame(0, UserPackage::where('user_id', $userWelcomeOnly->id)->where('is_daily_gift', true)->count());

        Sanctum::actingAs($userWelcomeOnly);
        $this->getJson('/api/student/wallet')
            ->assertOk()
            ->assertJsonPath('data.summary.available_minutes', 10);
    }

    public function test_8_disable_stops_renewals_and_excludes_soft_deleted_students_and_non_student_roles(): void
    {
        $activeStudent = $this->createStudent('active.stu@wartil.com');
        $trashedUserStudent = $this->createStudent('trashed.u@wartil.com');
        $trashedUserStudent->delete();

        $trashedProfileStudent = $this->createStudent('trashed.p@wartil.com');
        $trashedProfileStudent->student->delete();

        $teacher = User::create([
            'name' => 'معلم',
            'email' => 'teacher.role@wartil.com',
            'password' => Hash::make('Pass12345!'),
            'role' => 'teacher',
        ]);
        $admin = $this->createAdmin();

        Setting::create([
            'daily_free_minutes_enabled' => true,
            'daily_free_minutes_amount' => 10,
            'daily_free_minutes_target' => 'all_students',
            'daily_free_minutes_renewal_time' => '00:00',
            'daily_free_minutes_notify_enabled' => false,
        ]);

        Carbon::setTestNow(Carbon::create(2026, 12, 23, 0, 0, 0));
        Artisan::call('daily-free-minutes:renew');

        $this->assertSame(1, UserPackage::where('user_id', $activeStudent->id)->where('is_daily_gift', true)->count());
        $this->assertSame(0, UserPackage::where('user_id', $trashedUserStudent->id)->count());
        $this->assertSame(0, UserPackage::where('user_id', $trashedProfileStudent->id)->count());
        $this->assertSame(0, UserPackage::where('user_id', $teacher->id)->count());
        $this->assertSame(0, UserPackage::where('user_id', $admin->id)->count());

        // Turn OFF -> deactivates active grant & stops future renewals
        $this->actingAs($admin)
            ->post(route('settings.updateDailyFreeMinutes'), [
                'daily_free_minutes_amount' => '10',
                'daily_free_minutes_target' => 'all_students',
                'daily_free_minutes_renewal_time' => '00:00',
            ])
            ->assertRedirect();

        $this->assertSame(0, UserPackage::where('user_id', $activeStudent->id)->where('is_daily_gift', true)->where('status', 'active')->count());

        Carbon::setTestNow(Carbon::create(2026, 12, 24, 0, 0, 0));
        Artisan::call('daily-free-minutes:renew');
        $this->assertSame(0, UserPackage::where('user_id', $activeStudent->id)->where('is_daily_gift', true)->where('status', 'active')->count());

        // Re-enable -> immediately grants fresh daily cycle cleanly
        $this->actingAs($admin)
            ->post(route('settings.updateDailyFreeMinutes'), [
                'daily_free_minutes_enabled' => '1',
                'daily_free_minutes_amount' => '12',
                'daily_free_minutes_target' => 'all_students',
                'daily_free_minutes_renewal_time' => '00:00',
            ])
            ->assertRedirect();

        $activeGrant = UserPackage::where('user_id', $activeStudent->id)->where('is_daily_gift', true)->where('status', 'active')->firstOrFail();
        $this->assertSame(12, (int) $activeGrant->remaining_minutes);
    }

    public function test_9_renewal_notification_delivery_is_accurate_deduplicated_and_fault_isolated(): void
    {
        $studentA = $this->createStudent('notify.a@wartil.com', 'طالب أ');
        $studentB = $this->createStudent('notify.b@wartil.com', 'طالب ب');

        UserDeviceToken::create([
            'user_id' => $studentA->id,
            'token' => 'fcm_token_student_a',
            'platform' => 'android',
            'app_type' => UserDeviceToken::APP_STUDENT,
            'is_active' => true,
        ]);
        UserDeviceToken::create([
            'user_id' => $studentB->id,
            'token' => 'fcm_token_student_b',
            'platform' => 'android',
            'app_type' => UserDeviceToken::APP_STUDENT,
            'is_active' => true,
        ]);

        // Mock FcmService: throw exception for studentA's token, succeed for studentB's token!
        $mockFcm = Mockery::mock(FcmService::class);
        $mockFcm->shouldReceive('sendToTokens')
            ->once()
            ->with(['fcm_token_student_a'], Mockery::on(function (array $payload) {
                return $payload['title'] === 'تم تجديد دقائقك المجانية اليومية 🎁'
                    && str_contains($payload['body'], '10')
                    && $payload['channel_id'] === 'wartil_finance';
            }))
            ->andThrow(new \RuntimeException('Simulated FCM token error'));

        $mockFcm->shouldReceive('sendToTokens')
            ->once()
            ->with(['fcm_token_student_b'], Mockery::on(function (array $payload) {
                return $payload['title'] === 'تم تجديد دقائقك المجانية اليومية 🎁'
                    && str_contains($payload['body'], 'أُضيفت 10 دقائق مجانية جديدة إلى رصيدك اليوم')
                    && $payload['channel_id'] === 'wartil_finance';
            }))
            ->andReturn(['sent' => 1, 'failed' => 0, 'invalid_tokens' => []]);

        $this->app->instance(FcmService::class, $mockFcm);
        $this->app->instance(NotificationCenterService::class, new NotificationCenterService($mockFcm));

        Setting::create([
            'daily_free_minutes_enabled' => true,
            'daily_free_minutes_amount' => 10,
            'daily_free_minutes_target' => 'all_students',
            'daily_free_minutes_renewal_time' => '00:00',
            'daily_free_minutes_notify_enabled' => true,
        ]);

        Carbon::setTestNow(Carbon::create(2026, 12, 23, 0, 0, 0));
        $result = app(DailyFreeMinutesService::class)->renewIfDue();

        $this->assertSame('renewed', $result['status']);
        $this->assertSame(2, $result['granted_count']);
        $this->assertSame(2, $result['notified_count']);

        // Re-running in same cycle sends ZERO duplicate notifications
        $secondResult = app(DailyFreeMinutesService::class)->renewIfDue();
        $this->assertSame('already_renewed', $secondResult['status']);
        $this->assertSame(0, $secondResult['notified_count']);

        // Disabling notifications on next day grants minutes with 0 notifications
        Setting::firstOrFail()->update(['daily_free_minutes_notify_enabled' => false]);
        Carbon::setTestNow(Carbon::create(2026, 12, 24, 0, 0, 0));
        $day2Result = app(DailyFreeMinutesService::class)->renewIfDue();
        $this->assertSame('renewed', $day2Result['status']);
        $this->assertSame(2, $day2Result['granted_count']);
        $this->assertSame(0, $day2Result['notified_count']);
    }

    public function test_10_zero_api_contract_regression_across_wallet_profile_and_transactions(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 23, 9, 0, 0));

        $student = $this->createStudent('contract.daily@wartil.com');

        Setting::create([
            'free_minutes_enabled' => true,
            'free_minutes_amount' => 10,
            'free_minutes_validity_days' => 30,
            'daily_free_minutes_enabled' => true,
            'daily_free_minutes_amount' => 10,
            'daily_free_minutes_target' => 'all_students',
            'daily_free_minutes_renewal_time' => '00:00',
            'daily_free_minutes_notify_enabled' => false,
        ]);

        // Grant welcome (10m) + daily (10m)
        UserPackage::create([
            'user_id' => $student->id,
            'package_id' => null,
            'remaining_minutes' => 10,
            'expires_at' => now()->addDays(30),
            'status' => 'active',
            'is_gift' => true,
            'is_daily_gift' => false,
        ]);

        app(DailyFreeMinutesService::class)->grantToNewStudent($student);

        Sanctum::actingAs($student);

        // 1. Wallet contract & parity
        $walletRes = $this->getJson('/api/student/wallet')->assertOk();
        $this->assertSame(['status', 'message', 'data'], array_keys($walletRes->json()));
        $this->assertSame(['summary', 'learning_stats', 'packages_details'], array_keys($walletRes->json('data')));
        $this->assertSame(20, $walletRes->json('data.summary.available_minutes'));
        $this->assertSame(20, $walletRes->json('data.summary.total_original_minutes'));
        $this->assertSame(0, $walletRes->json('data.summary.used_minutes'));
        $this->assertSame(0, $walletRes->json('data.summary.expired_minutes'));

        // 2. Profile contract & exact parity
        $profileRes = $this->getJson('/api/student/profile')->assertOk();
        $this->assertSame(20, $profileRes->json('data.statistics.available_minutes'));
        $this->assertSame(
            $walletRes->json('data.summary.used_minutes'),
            $profileRes->json('data.statistics.learning_stats.total_minutes')
        );

        // 3. Transactions contract & distinct daily label
        $txRes = $this->getJson('/api/student/wallet/transactions')->assertOk();
        $this->assertSame(['status', 'message', 'data'], array_keys($txRes->json()));
        $items = collect($txRes->json('data'));
        $this->assertCount(2, $items);

        $expectedKeys = ['id', 'title', 'subtitle', 'minutes', 'type', 'datetime', 'icon_type'];
        foreach ($items as $item) {
            $this->assertSame($expectedKeys, array_keys($item));
        }

        $dailyItem = $items->firstWhere('title', 'دقائق مجانية يومية');
        $this->assertNotNull($dailyItem);
        $this->assertSame('تتجدد يوميًا تلقائيًا', $dailyItem['subtitle']);
        $this->assertSame('+10 دقيقة', $dailyItem['minutes']);
        $this->assertSame('in', $dailyItem['type']);
        $this->assertSame('gift_received', $dailyItem['icon_type']);

        $welcomeItem = $items->firstWhere('title', 'دقائق مجانية');
        $this->assertNotNull($welcomeItem);
        $this->assertSame('رصيد ترحيبي مجاني', $welcomeItem['subtitle']);
        $this->assertSame('+10 دقيقة', $welcomeItem['minutes']);
        $this->assertSame('gift_received', $welcomeItem['icon_type']);
    }
}
