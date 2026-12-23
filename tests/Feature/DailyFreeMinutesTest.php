<?php

namespace Tests\Feature;

use App\Models\CallSession;
use App\Models\Country;
use App\Models\DailyFreeMinuteLog;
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
            $table->string('daily_free_minutes_target', 40)->default('all_students');
            $table->string('daily_free_minutes_renewal_time', 5)->default('00:00');
            $table->boolean('daily_free_minutes_notify_enabled')->default(true);
            $table->string('daily_free_minutes_last_renewed_for_date', 10)->nullable();
            $table->boolean('daily_free_minutes_rollover_enabled')->default(false);
            $table->unsignedInteger('daily_free_minutes_max_cap')->nullable();
            $table->unsignedInteger('daily_free_minutes_new_student_days')->default(7);
            $table->json('daily_free_minutes_active_days')->nullable();
            $table->string('daily_free_minutes_notify_title', 120)->nullable();
            $table->string('daily_free_minutes_notify_body', 300)->nullable();
            $table->timestamps();
        });

        Schema::create('daily_free_minute_logs', function (Blueprint $table) {
            $table->id();
            $table->string('cycle_date', 10)->index();
            $table->string('trigger_type', 32)->default('scheduled');
            $table->string('target_audience', 40)->default('all_students');
            $table->unsignedInteger('minutes_per_student')->default(0);
            $table->boolean('rollover_enabled')->default(false);
            $table->unsignedInteger('max_cap')->nullable();
            $table->unsignedInteger('students_granted_count')->default(0);
            $table->unsignedInteger('total_minutes_granted')->default(0);
            $table->unsignedInteger('notifications_sent_count')->default(0);
            $table->string('status', 20)->default('completed');
            $table->text('notes')->nullable();
            $table->foreignId('executed_by')->nullable();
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

    private function createStudent(
        string $email = 'student@wartil.com',
        string $name = 'أحمد الطالب',
        ?int $parentId = null,
        ?Carbon $createdAt = null
    ): User {
        $country = $this->createCountry();

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('Password123!'),
            'role' => 'student',
            'parent_id' => $parentId,
            'privacy_agree' => true,
        ]);

        if ($createdAt !== null) {
            $user->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->save();
        }

        Student::create([
            'user_id' => $user->id,
            'country_id' => $country->id,
            'phone' => '01012345678',
            'gender' => 'male',
            'birth_date' => '2000-01-01',
        ]);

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

    public function test_1_admin_page_renders_all_flexible_controls_kpis_logs_and_validates_inputs(): void
    {
        $admin = $this->createAdmin();
        $student = $this->createStudent('ui@wartil.com');

        // Access control
        $this->post(route('settings.updateDailyFreeMinutes'), [])->assertRedirect(route('admin.login'));
        $this->actingAs($student)->post(route('settings.updateDailyFreeMinutes'), [])->assertForbidden();

        // Render existing Free Minutes page (empty logs state)
        $pageRes = $this->actingAs($admin)->get(route('settings.freeMinutes'));
        $pageRes->assertOk()->assertViewIs('dashboard.settings.free_minutes');
        $html = $pageRes->getContent();

        $this->assertStringContainsString('تكوين الهدية الترحيبية للطلاب الجدد', $html);
        $this->assertStringContainsString('الدقائق المجانية اليومية', $html);
        $this->assertStringContainsString('ترحيل الدقائق المتبقية (Rollover)', $html);
        $this->assertStringContainsString('الطلاب الجدد فقط', $html);
        $this->assertStringContainsString('الطلاب القدامى فقط', $html);
        $this->assertStringContainsString('الحسابات التابعة فقط (Dependents)', $html);
        $this->assertStringContainsString('الحسابات الأساسية فقط (بدون التابعين)', $html);
        $this->assertStringContainsString('الطلاب بدون باقة مدفوعة نشطة', $html);
        $this->assertStringContainsString('أيام التجديد المفعّلة', $html);
        $this->assertStringContainsString('سجل دورات التجديد اليومي', $html);
        $this->assertStringContainsString('لا توجد دورات تجديد مسجلة حتى الآن', $html);
        $this->assertStringContainsString('عدد الطلاب المطابقين حاليًا:', $html);

        // Save valid flexible configuration (Rollover ON, cap 30, target new_students, 14 days, Thu/Fri, custom notify)
        $this->actingAs($admin)
            ->post(route('settings.updateDailyFreeMinutes'), [
                'daily_free_minutes_enabled' => '1',
                'daily_free_minutes_amount' => '10',
                'daily_free_minutes_target' => 'new_students',
                'daily_free_minutes_new_student_days' => '14',
                'daily_free_minutes_renewal_time' => '03:30',
                'daily_free_minutes_rollover_enabled' => '1',
                'daily_free_minutes_max_cap' => '30',
                'daily_free_minutes_active_days' => [4, 5],
                'daily_free_minutes_notify_enabled' => '1',
                'daily_free_minutes_notify_title' => 'عنوان مخصص',
                'daily_free_minutes_notify_body' => 'حصلت على {minutes} دقيقة جديدة اليوم',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $setting = Setting::firstOrFail();
        $this->assertTrue($setting->daily_free_minutes_enabled);
        $this->assertSame(10, $setting->daily_free_minutes_amount);
        $this->assertSame('new_students', $setting->daily_free_minutes_target);
        $this->assertSame(14, $setting->daily_free_minutes_new_student_days);
        $this->assertSame('03:30', $setting->daily_free_minutes_renewal_time);
        $this->assertTrue($setting->daily_free_minutes_rollover_enabled);
        $this->assertSame(30, $setting->daily_free_minutes_max_cap);
        $this->assertSame([4, 5], $setting->daily_free_minutes_active_days);
        $this->assertSame('عنوان مخصص', $setting->daily_free_minutes_notify_title);
        $this->assertSame('حصلت على {minutes} دقيقة جديدة اليوم', $setting->daily_free_minutes_notify_body);

        // Validation: reject invalid target, time, active day, new_student_days, and cap < amount
        $this->actingAs($admin)
            ->post(route('settings.updateDailyFreeMinutes'), [
                'daily_free_minutes_enabled' => '1',
                'daily_free_minutes_amount' => '0',
                'daily_free_minutes_target' => 'bad_segment',
                'daily_free_minutes_renewal_time' => '99:99',
                'daily_free_minutes_new_student_days' => '0',
                'daily_free_minutes_active_days' => [9],
            ])
            ->assertSessionHasErrors([
                'daily_free_minutes_amount',
                'daily_free_minutes_target',
                'daily_free_minutes_renewal_time',
                'daily_free_minutes_new_student_days',
                'daily_free_minutes_active_days.0',
            ]);

        $this->actingAs($admin)
            ->post(route('settings.updateDailyFreeMinutes'), [
                'daily_free_minutes_enabled' => '1',
                'daily_free_minutes_amount' => '20',
                'daily_free_minutes_target' => 'all_students',
                'daily_free_minutes_renewal_time' => '00:00',
                'daily_free_minutes_rollover_enabled' => '1',
                'daily_free_minutes_max_cap' => '15', // less than daily amount!
            ])
            ->assertSessionHasErrors(['daily_free_minutes_max_cap']);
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

        // Before 06:00 -> skipped cleanly
        Carbon::setTestNow(Carbon::create(2026, 12, 23, 5, 59, 0));
        Artisan::call('daily-free-minutes:renew');
        $this->assertSame(0, UserPackage::where('user_id', $student->id)->where('is_daily_gift', true)->count());

        // At 06:00 -> grants 15m expiring tomorrow 06:00
        Carbon::setTestNow(Carbon::create(2026, 12, 23, 6, 0, 0));
        Artisan::call('daily-free-minutes:renew');

        $grant = UserPackage::where('user_id', $student->id)->where('is_daily_gift', true)->firstOrFail();
        $this->assertSame(15, (int) $grant->remaining_minutes);
        $this->assertSame('2026-12-24 06:00:00', Carbon::parse($grant->expires_at)->toDateTimeString());

        // Switch to 00:00 midnight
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

    public function test_3_rollover_off_expires_unused_minutes_and_resets_to_exact_daily_amount(): void
    {
        $student = $this->createStudent('noroll@wartil.com');

        Setting::create([
            'daily_free_minutes_enabled' => true,
            'daily_free_minutes_amount' => 10,
            'daily_free_minutes_target' => 'all_students',
            'daily_free_minutes_renewal_time' => '00:00',
            'daily_free_minutes_rollover_enabled' => false,
            'daily_free_minutes_notify_enabled' => false,
        ]);

        Carbon::setTestNow(Carbon::create(2026, 12, 23, 0, 0, 0));
        Artisan::call('daily-free-minutes:renew');

        $day1Grant = UserPackage::where('user_id', $student->id)->where('is_daily_gift', true)->firstOrFail();
        $day1Grant->update(['remaining_minutes' => 7]); // used 3m

        Carbon::setTestNow(Carbon::create(2026, 12, 24, 0, 0, 0));
        Artisan::call('daily-free-minutes:renew');

        $this->assertSame('expired', $day1Grant->fresh()->status);
        $this->assertSame(7, (int) $day1Grant->fresh()->remaining_minutes);
        $this->assertSame(1, UserPackage::where('user_id', $student->id)->where('is_daily_gift', true)->where('status', 'active')->count());

        Sanctum::actingAs($student);
        $this->getJson('/api/student/wallet')
            ->assertOk()
            ->assertJsonPath('data.summary.available_minutes', 10)
            ->assertJsonPath('data.summary.expired_minutes', 0);
    }

    public function test_4_rollover_on_without_cap_carries_over_remaining_minutes_into_single_active_row(): void
    {
        $student = $this->createStudent('roll.nocap@wartil.com');

        Setting::create([
            'daily_free_minutes_enabled' => true,
            'daily_free_minutes_amount' => 10,
            'daily_free_minutes_target' => 'all_students',
            'daily_free_minutes_renewal_time' => '00:00',
            'daily_free_minutes_rollover_enabled' => true,
            'daily_free_minutes_max_cap' => null,
            'daily_free_minutes_notify_enabled' => false,
        ]);

        Carbon::setTestNow(Carbon::create(2026, 12, 23, 0, 0, 0));
        Artisan::call('daily-free-minutes:renew');

        $day1Grant = UserPackage::where('user_id', $student->id)->where('is_daily_gift', true)->firstOrFail();
        $day1Grant->update(['remaining_minutes' => 7]); // used 3m

        Carbon::setTestNow(Carbon::create(2026, 12, 24, 0, 0, 0));
        Artisan::call('daily-free-minutes:renew');

        // Old row exhausted cleanly; exactly ONE active row with 7 + 10 = 17m
        $this->assertSame('exhausted', $day1Grant->fresh()->status);
        $this->assertSame(0, (int) $day1Grant->fresh()->remaining_minutes);

        $activeRows = UserPackage::where('user_id', $student->id)->where('is_daily_gift', true)->where('status', 'active')->get();
        $this->assertCount(1, $activeRows);
        $this->assertSame(17, (int) $activeRows->first()->remaining_minutes);

        Sanctum::actingAs($student);
        $this->getJson('/api/student/wallet')
            ->assertOk()
            ->assertJsonPath('data.summary.available_minutes', 17);

        // Verify exact analytics math: granted=20, active=17, expired=0 -> consumed=3 (15.0%)
        $stats = app(DailyFreeMinutesService::class)->getAdminStats(Setting::firstOrFail(), now());
        $this->assertSame(20, $stats['total_minutes_granted']);
        $this->assertSame(17, $stats['total_remaining_minutes']);
        $this->assertSame(0, $stats['expired_unused_minutes']);
        $this->assertSame(3, $stats['consumed_minutes']);
        $this->assertSame(15.0, $stats['utilization_percent']);
    }

    public function test_5_rollover_on_with_max_cap_strictly_caps_rolled_over_balance(): void
    {
        $student = $this->createStudent('roll.cap@wartil.com');

        Setting::create([
            'daily_free_minutes_enabled' => true,
            'daily_free_minutes_amount' => 10,
            'daily_free_minutes_target' => 'all_students',
            'daily_free_minutes_renewal_time' => '00:00',
            'daily_free_minutes_rollover_enabled' => true,
            'daily_free_minutes_max_cap' => 15,
            'daily_free_minutes_notify_enabled' => false,
        ]);

        Carbon::setTestNow(Carbon::create(2026, 12, 23, 0, 0, 0));
        Artisan::call('daily-free-minutes:renew');

        $day1Grant = UserPackage::where('user_id', $student->id)->where('is_daily_gift', true)->firstOrFail();
        $day1Grant->update(['remaining_minutes' => 7]);

        Carbon::setTestNow(Carbon::create(2026, 12, 24, 0, 0, 0));
        Artisan::call('daily-free-minutes:renew');

        $activeRows = UserPackage::where('user_id', $student->id)->where('is_daily_gift', true)->where('status', 'active')->get();
        $this->assertCount(1, $activeRows);
        $this->assertSame(15, (int) $activeRows->first()->remaining_minutes); // min(7 + 10, 15) = 15

        // Log records exact delta granted: 15 - 7 = 8 minutes
        $day2Log = DailyFreeMinuteLog::query()->where('cycle_date', '2026-12-24')->firstOrFail();
        $this->assertTrue($day2Log->rollover_enabled);
        $this->assertSame(15, $day2Log->max_cap);
        $this->assertSame(8, $day2Log->total_minutes_granted);
    }

    public function test_6_target_segment_all_students_grants_to_main_dependent_new_and_existing(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 23, 0, 0, 0));

        $oldMain = $this->createStudent('old.main@wartil.com', 'قديم أساسي', null, now()->subDays(30));
        $newMain = $this->createStudent('new.main@wartil.com', 'جديد أساسي', null, now()->subDays(2));
        $dependent = $this->createStudent('dep@wartil.com', 'تابع', $oldMain->id, now()->subDays(1));

        Setting::create([
            'daily_free_minutes_enabled' => true,
            'daily_free_minutes_amount' => 10,
            'daily_free_minutes_target' => DailyFreeMinutesService::TARGET_ALL_STUDENTS,
            'daily_free_minutes_renewal_time' => '00:00',
            'daily_free_minutes_notify_enabled' => false,
        ]);

        Artisan::call('daily-free-minutes:renew');

        $grantedIds = UserPackage::where('is_daily_gift', true)->pluck('user_id')->all();
        $this->assertEqualsCanonicalizing([$oldMain->id, $newMain->id, $dependent->id], $grantedIds);
    }

    public function test_7_target_segment_new_students_grants_only_within_configured_days(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 23, 0, 0, 0));

        $newStu = $this->createStudent('new@wartil.com', 'طالب جديد', null, now()->subDays(5));
        $oldStu = $this->createStudent('old@wartil.com', 'طالب قديم', null, now()->subDays(10));

        Setting::create([
            'daily_free_minutes_enabled' => true,
            'daily_free_minutes_amount' => 10,
            'daily_free_minutes_target' => DailyFreeMinutesService::TARGET_NEW_STUDENTS,
            'daily_free_minutes_new_student_days' => 7,
            'daily_free_minutes_renewal_time' => '00:00',
            'daily_free_minutes_notify_enabled' => false,
        ]);

        Artisan::call('daily-free-minutes:renew');

        $grantedIds = UserPackage::where('is_daily_gift', true)->pluck('user_id')->all();
        $this->assertSame([$newStu->id], $grantedIds);
        $this->assertNotContains($oldStu->id, $grantedIds);
    }

    public function test_8_target_segment_existing_students_excludes_recent_signups(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 23, 0, 0, 0));

        $newStu = $this->createStudent('new2@wartil.com', 'طالب جديد', null, now()->subDays(3));
        $oldStu = $this->createStudent('old2@wartil.com', 'طالب قديم', null, now()->subDays(15));

        Setting::create([
            'daily_free_minutes_enabled' => true,
            'daily_free_minutes_amount' => 10,
            'daily_free_minutes_target' => DailyFreeMinutesService::TARGET_EXISTING_STUDENTS,
            'daily_free_minutes_new_student_days' => 7,
            'daily_free_minutes_renewal_time' => '00:00',
            'daily_free_minutes_notify_enabled' => false,
        ]);

        Artisan::call('daily-free-minutes:renew');

        $grantedIds = UserPackage::where('is_daily_gift', true)->pluck('user_id')->all();
        $this->assertSame([$oldStu->id], $grantedIds);
        $this->assertNotContains($newStu->id, $grantedIds);
    }

    public function test_9_target_segment_dependents_only_excludes_main_accounts(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 23, 0, 0, 0));

        $main = $this->createStudent('parent@wartil.com', 'حساب أساسي');
        $dep = $this->createStudent('child@wartil.com', 'حساب تابع', $main->id);

        Setting::create([
            'daily_free_minutes_enabled' => true,
            'daily_free_minutes_amount' => 10,
            'daily_free_minutes_target' => DailyFreeMinutesService::TARGET_DEPENDENTS_ONLY,
            'daily_free_minutes_renewal_time' => '00:00',
            'daily_free_minutes_notify_enabled' => false,
        ]);

        Artisan::call('daily-free-minutes:renew');

        $this->assertSame([$dep->id], UserPackage::where('is_daily_gift', true)->pluck('user_id')->all());
    }

    public function test_10_target_segment_main_accounts_only_excludes_dependents(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 23, 0, 0, 0));

        $main = $this->createStudent('parent2@wartil.com', 'حساب أساسي');
        $this->createStudent('child2@wartil.com', 'حساب تابع', $main->id);

        Setting::create([
            'daily_free_minutes_enabled' => true,
            'daily_free_minutes_amount' => 10,
            'daily_free_minutes_target' => DailyFreeMinutesService::TARGET_MAIN_ACCOUNTS_ONLY,
            'daily_free_minutes_renewal_time' => '00:00',
            'daily_free_minutes_notify_enabled' => false,
        ]);

        Artisan::call('daily-free-minutes:renew');

        $this->assertSame([$main->id], UserPackage::where('is_daily_gift', true)->pluck('user_id')->all());
    }

    public function test_11_target_segment_without_paid_package_excludes_active_subscribers(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 23, 0, 0, 0));

        $pkg = Package::create(['name' => 'باقة 60', 'base_minutes' => 60, 'bonus_minutes' => 0, 'validity_days' => 30]);
        $freeOnly = $this->createStudent('nopaid@wartil.com', 'بدون باقة');
        $expiredPaid = $this->createStudent('expiredpaid@wartil.com', 'باقة منتهية');
        $activePaid = $this->createStudent('activepaid@wartil.com', 'مشترك نشط');

        UserPackage::create([
            'user_id' => $expiredPaid->id,
            'package_id' => $pkg->id,
            'remaining_minutes' => 10,
            'expires_at' => now()->subDay(),
            'status' => 'expired',
            'is_gift' => false,
        ]);

        UserPackage::create([
            'user_id' => $activePaid->id,
            'package_id' => $pkg->id,
            'remaining_minutes' => 50,
            'expires_at' => now()->addDays(20),
            'status' => 'active',
            'is_gift' => false,
        ]);

        Setting::create([
            'daily_free_minutes_enabled' => true,
            'daily_free_minutes_amount' => 10,
            'daily_free_minutes_target' => DailyFreeMinutesService::TARGET_WITHOUT_PAID_PACKAGE,
            'daily_free_minutes_renewal_time' => '00:00',
            'daily_free_minutes_notify_enabled' => false,
        ]);

        Artisan::call('daily-free-minutes:renew');

        $grantedIds = UserPackage::where('is_daily_gift', true)->pluck('user_id')->all();
        $this->assertEqualsCanonicalizing([$freeOnly->id, $expiredPaid->id], $grantedIds);
        $this->assertNotContains($activePaid->id, $grantedIds);
    }

    public function test_12_active_days_of_week_skips_inactive_days_and_runs_on_active_days(): void
    {
        $student = $this->createStudent('days@wartil.com');

        // Active ONLY on Thursday (4) and Friday (5)
        Setting::create([
            'daily_free_minutes_enabled' => true,
            'daily_free_minutes_amount' => 10,
            'daily_free_minutes_target' => 'all_students',
            'daily_free_minutes_renewal_time' => '00:00',
            'daily_free_minutes_active_days' => [4, 5],
            'daily_free_minutes_notify_enabled' => false,
        ]);

        // 2026-12-23 is Wednesday (dayOfWeek = 3) -> MUST SKIP
        Carbon::setTestNow(Carbon::create(2026, 12, 23, 0, 0, 0));
        $wedResult = app(DailyFreeMinutesService::class)->renewIfDue();
        $this->assertSame('inactive_day', $wedResult['status']);
        $this->assertSame(0, UserPackage::where('user_id', $student->id)->where('is_daily_gift', true)->count());

        // 2026-12-24 is Thursday (dayOfWeek = 4) -> MUST RENEW
        Carbon::setTestNow(Carbon::create(2026, 12, 24, 0, 0, 0));
        $thuResult = app(DailyFreeMinutesService::class)->renewIfDue();
        $this->assertSame('renewed', $thuResult['status']);
        $this->assertSame(1, UserPackage::where('user_id', $student->id)->where('is_daily_gift', true)->count());
    }

    public function test_13_new_student_registration_respects_target_audience(): void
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
            'daily_free_minutes_target' => DailyFreeMinutesService::TARGET_EXISTING_STUDENTS,
            'daily_free_minutes_renewal_time' => '00:00',
            'daily_free_minutes_notify_enabled' => false,
        ]);

        // Case A: target = existing_students -> new main student MUST NOT receive daily gift (welcome 10m only)
        $tokenA = str_repeat('a', 64);
        OtpCode::create([
            'email' => 'skip.existing@wartil.com',
            'purpose' => OtpCode::PURPOSE_REGISTRATION,
            'is_verified' => true,
            'verified_at' => now(),
            'registration_token_hash' => hash('sha256', $tokenA),
            'registration_expires_at' => now()->addMinutes(30),
        ]);

        $this->postJson('/api/student/register/complete', [
            'email' => 'skip.existing@wartil.com',
            'registration_token' => $tokenA,
            'name' => 'طالب جديد غير مستهدف',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'phone' => '01099887766',
            'address' => 'Cairo, Egypt',
            'gender' => 'male',
            'birth_date' => '2001-05-10',
            'privacy_agree' => true,
        ])->assertCreated();

        $userA = User::where('email', 'skip.existing@wartil.com')->firstOrFail();
        $this->assertSame(0, UserPackage::where('user_id', $userA->id)->where('is_daily_gift', true)->count());

        // Case B: target = dependents_only -> new main student MUST NOT receive daily gift
        Setting::firstOrFail()->update(['daily_free_minutes_target' => DailyFreeMinutesService::TARGET_DEPENDENTS_ONLY]);
        $tokenB = str_repeat('b', 64);
        OtpCode::create([
            'email' => 'skip.dep@wartil.com',
            'purpose' => OtpCode::PURPOSE_REGISTRATION,
            'is_verified' => true,
            'verified_at' => now(),
            'registration_token_hash' => hash('sha256', $tokenB),
            'registration_expires_at' => now()->addMinutes(30),
        ]);

        $this->postJson('/api/student/register/complete', [
            'email' => 'skip.dep@wartil.com',
            'registration_token' => $tokenB,
            'name' => 'طالب أساسي',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'phone' => '01099887755',
            'address' => 'Cairo, Egypt',
            'gender' => 'male',
            'birth_date' => '2001-05-10',
            'privacy_agree' => true,
        ])->assertCreated();

        $userB = User::where('email', 'skip.dep@wartil.com')->firstOrFail();
        $this->assertSame(0, UserPackage::where('user_id', $userB->id)->where('is_daily_gift', true)->count());

        // Case C: target = new_students -> new student receives BOTH welcome (10m) + daily (10m) = 20m!
        Setting::firstOrFail()->update(['daily_free_minutes_target' => DailyFreeMinutesService::TARGET_NEW_STUDENTS]);
        $tokenC = str_repeat('c', 64);
        OtpCode::create([
            'email' => 'grant.new@wartil.com',
            'purpose' => OtpCode::PURPOSE_REGISTRATION,
            'is_verified' => true,
            'verified_at' => now(),
            'registration_token_hash' => hash('sha256', $tokenC),
            'registration_expires_at' => now()->addMinutes(30),
        ]);

        $this->postJson('/api/student/register/complete', [
            'email' => 'grant.new@wartil.com',
            'registration_token' => $tokenC,
            'name' => 'طالب مستهدف جديد',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'phone' => '01099887744',
            'address' => 'Cairo, Egypt',
            'gender' => 'male',
            'birth_date' => '2001-05-10',
            'privacy_agree' => true,
        ])->assertCreated();

        $userC = User::where('email', 'grant.new@wartil.com')->firstOrFail();
        $this->assertSame(1, UserPackage::where('user_id', $userC->id)->where('is_daily_gift', true)->count());
        $this->assertSame(1, UserPackage::where('user_id', $userC->id)->where('is_daily_gift', false)->count());

        Sanctum::actingAs($userC);
        $this->getJson('/api/student/wallet')
            ->assertOk()
            ->assertJsonPath('data.summary.available_minutes', 20);
    }

    public function test_14_renewal_logs_and_admin_kpis_record_accurate_metrics(): void
    {
        $admin = $this->createAdmin();
        $s1 = $this->createStudent('kpi1@wartil.com', 'طالب 1');
        $this->createStudent('kpi2@wartil.com', 'طالب 2');

        Setting::create([
            'daily_free_minutes_enabled' => true,
            'daily_free_minutes_amount' => 10,
            'daily_free_minutes_target' => 'all_students',
            'daily_free_minutes_renewal_time' => '00:00',
            'daily_free_minutes_rollover_enabled' => false,
            'daily_free_minutes_notify_enabled' => true,
        ]);

        Carbon::setTestNow(Carbon::create(2026, 12, 23, 0, 0, 0));
        Artisan::call('daily-free-minutes:renew');

        // Student 1 consumes 4 minutes (6 left); Student 2 consumes 0 (10 left)
        UserPackage::where('user_id', $s1->id)->where('is_daily_gift', true)->update(['remaining_minutes' => 6]);

        $log = DailyFreeMinuteLog::query()->firstOrFail();
        $this->assertSame('2026-12-23', $log->cycle_date);
        $this->assertSame('scheduled', $log->trigger_type);
        $this->assertSame('all_students', $log->target_audience);
        $this->assertSame(2, $log->students_granted_count);
        $this->assertSame(20, $log->total_minutes_granted);
        $this->assertSame(2, $log->notifications_sent_count);
        $this->assertFalse($log->rollover_enabled);
        $this->assertSame('completed', $log->status);

        // Verify KPI strip on Admin Blade view
        $page = $this->actingAs($admin)->get(route('settings.freeMinutes'))->assertOk();
        $dailyStats = $page->viewData('dailyStats');
        $this->assertSame(2, $dailyStats['unique_beneficiaries_count']);
        $this->assertSame(2, $dailyStats['active_grants_count']);
        $this->assertSame(16, $dailyStats['total_remaining_minutes']);
        $this->assertSame(20, $dailyStats['total_minutes_granted']);
        $this->assertSame(4, $dailyStats['consumed_minutes']);
        $this->assertSame(20.0, $dailyStats['utilization_percent']);
    }

    public function test_15_strict_idempotency_blocks_double_grant_double_rollover_double_notify_and_double_log(): void
    {
        $student = $this->createStudent('idem@wartil.com');

        Setting::create([
            'daily_free_minutes_enabled' => true,
            'daily_free_minutes_amount' => 10,
            'daily_free_minutes_target' => 'all_students',
            'daily_free_minutes_renewal_time' => '00:00',
            'daily_free_minutes_rollover_enabled' => true,
            'daily_free_minutes_notify_enabled' => true,
        ]);

        Carbon::setTestNow(Carbon::create(2026, 12, 23, 0, 5, 0));

        Artisan::call('daily-free-minutes:renew');
        Artisan::call('daily-free-minutes:renew');
        Artisan::call('daily-free-minutes:renew');

        $this->assertSame(1, UserPackage::where('user_id', $student->id)->where('is_daily_gift', true)->count());
        $this->assertSame(10, (int) UserPackage::where('user_id', $student->id)->where('is_daily_gift', true)->value('remaining_minutes'));
        $this->assertSame(1, DB::table('notifications')->where('notifiable_id', $student->id)->count());
        $this->assertSame(1, DailyFreeMinuteLog::count());
    }

    public function test_16_paid_packages_and_welcome_gift_stay_untouched_under_both_rollover_modes(): void
    {
        $student = $this->createStudent('protect@wartil.com');
        $pkg = Package::create(['name' => 'باقة 120', 'base_minutes' => 120, 'bonus_minutes' => 0, 'validity_days' => 30]);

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

        $setting = Setting::create([
            'daily_free_minutes_enabled' => true,
            'daily_free_minutes_amount' => 10,
            'daily_free_minutes_target' => 'all_students',
            'daily_free_minutes_renewal_time' => '00:00',
            'daily_free_minutes_rollover_enabled' => false,
            'daily_free_minutes_notify_enabled' => false,
        ]);

        // Day 1 (Rollover OFF)
        Carbon::setTestNow(Carbon::create(2026, 12, 23, 0, 0, 0));
        Artisan::call('daily-free-minutes:renew');

        // Day 2 (Rollover ON)
        $setting->update(['daily_free_minutes_rollover_enabled' => true]);
        Carbon::setTestNow(Carbon::create(2026, 12, 24, 0, 0, 0));
        Artisan::call('daily-free-minutes:renew');

        $this->assertSame('active', $paid->fresh()->status);
        $this->assertSame(120, (int) $paid->fresh()->remaining_minutes);
        $this->assertSame('active', $welcome->fresh()->status);
        $this->assertSame(10, (int) $welcome->fresh()->remaining_minutes);

        Sanctum::actingAs($student);
        $this->getJson('/api/student/wallet')
            ->assertOk()
            ->assertJsonPath('data.summary.available_minutes', 150); // 120 + 10 + (10 + 10)
    }

    public function test_17_earliest_expiring_first_deducts_daily_gift_before_paid_and_welcome(): void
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

        $lifecycle = app(PrivateCallLifecycleService::class);
        $this->assertSame([$daily->id, $paid->id, $welcome->id], $lifecycle->getActivePackages($student->id)->pluck('id')->all());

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

    public function test_18_disable_deactivates_active_grants_and_excludes_soft_deleted_and_non_students(): void
    {
        $activeStudent = $this->createStudent('active.stu@wartil.com');
        $trashedUserStudent = $this->createStudent('trashed.u@wartil.com');
        $trashedUserStudent->delete();
        $trashedProfileStudent = $this->createStudent('trashed.p@wartil.com');
        $trashedProfileStudent->student->delete();
        $teacher = User::create(['name' => 'معلم', 'email' => 't@wartil.com', 'password' => Hash::make('Pass12345!'), 'role' => 'teacher']);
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

        $this->assertSame([$activeStudent->id], UserPackage::where('is_daily_gift', true)->pluck('user_id')->all());
        $this->assertSame(0, UserPackage::whereIn('user_id', [$trashedUserStudent->id, $trashedProfileStudent->id, $teacher->id, $admin->id])->count());

        // Turn OFF
        $this->actingAs($admin)
            ->post(route('settings.updateDailyFreeMinutes'), [
                'daily_free_minutes_amount' => '10',
                'daily_free_minutes_target' => 'all_students',
                'daily_free_minutes_renewal_time' => '00:00',
            ])
            ->assertRedirect();

        $this->assertSame(0, UserPackage::where('user_id', $activeStudent->id)->where('is_daily_gift', true)->where('status', 'active')->count());

        // Re-enable -> logs admin_toggle_on with executed_by = admin
        $this->actingAs($admin)
            ->post(route('settings.updateDailyFreeMinutes'), [
                'daily_free_minutes_enabled' => '1',
                'daily_free_minutes_amount' => '12',
                'daily_free_minutes_target' => 'all_students',
                'daily_free_minutes_renewal_time' => '00:00',
            ])
            ->assertRedirect();

        $toggleLog = DailyFreeMinuteLog::query()->where('trigger_type', 'admin_toggle_on')->firstOrFail();
        $this->assertSame($admin->id, $toggleLog->executed_by);
        $this->assertSame(12, $toggleLog->minutes_per_student);
    }

    public function test_19_custom_notification_message_placeholder_and_fault_isolation(): void
    {
        $studentA = $this->createStudent('notify.a@wartil.com', 'طالب أ');
        $studentB = $this->createStudent('notify.b@wartil.com', 'طالب ب');

        UserDeviceToken::create(['user_id' => $studentA->id, 'token' => 'tok_a', 'platform' => 'android', 'app_type' => UserDeviceToken::APP_STUDENT, 'is_active' => true]);
        UserDeviceToken::create(['user_id' => $studentB->id, 'token' => 'tok_b', 'platform' => 'android', 'app_type' => UserDeviceToken::APP_STUDENT, 'is_active' => true]);

        $mockFcm = Mockery::mock(FcmService::class);
        $mockFcm->shouldReceive('sendToTokens')
            ->once()
            ->with(['tok_a'], Mockery::on(fn (array $p) => $p['title'] === 'هدية اليوم المباركة' && str_contains($p['body'], '15 دقيقة جديدة')))
            ->andThrow(new \RuntimeException('FCM failure simulated'));

        $mockFcm->shouldReceive('sendToTokens')
            ->once()
            ->with(['tok_b'], Mockery::on(fn (array $p) => $p['title'] === 'هدية اليوم المباركة' && $p['body'] === 'تمت إضافة 15 دقيقة جديدة لحسابك!' && $p['channel_id'] === 'wartil_finance'))
            ->andReturn(['sent' => 1, 'failed' => 0, 'invalid_tokens' => []]);

        $this->app->instance(FcmService::class, $mockFcm);
        $this->app->instance(NotificationCenterService::class, new NotificationCenterService($mockFcm));

        Setting::create([
            'daily_free_minutes_enabled' => true,
            'daily_free_minutes_amount' => 15,
            'daily_free_minutes_target' => 'all_students',
            'daily_free_minutes_renewal_time' => '00:00',
            'daily_free_minutes_notify_enabled' => true,
            'daily_free_minutes_notify_title' => 'هدية اليوم المباركة',
            'daily_free_minutes_notify_body' => 'تمت إضافة {minutes} دقيقة جديدة لحسابك!',
        ]);

        Carbon::setTestNow(Carbon::create(2026, 12, 23, 0, 0, 0));
        $result = app(DailyFreeMinutesService::class)->renewIfDue();

        $this->assertSame('renewed', $result['status']);
        $this->assertSame(2, $result['granted_count']);
        $this->assertSame(2, $result['notified_count']);
    }

    public function test_20_zero_api_contract_regression_across_wallet_profile_and_transactions(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 23, 9, 0, 0));

        $student = $this->createStudent('contract@wartil.com');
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

        $walletRes = $this->getJson('/api/student/wallet')->assertOk();
        $this->assertSame(['status', 'message', 'data'], array_keys($walletRes->json()));
        $this->assertSame(['summary', 'learning_stats', 'packages_details'], array_keys($walletRes->json('data')));
        $this->assertSame(20, $walletRes->json('data.summary.available_minutes'));
        $this->assertSame(20, $walletRes->json('data.summary.total_original_minutes'));
        $this->assertSame(0, $walletRes->json('data.summary.expired_minutes'));

        $profileRes = $this->getJson('/api/student/profile')->assertOk();
        $this->assertSame(20, $profileRes->json('data.statistics.available_minutes'));
        $this->assertSame(
            $walletRes->json('data.summary.used_minutes'),
            $profileRes->json('data.statistics.learning_stats.total_minutes')
        );

        $txRes = $this->getJson('/api/student/wallet/transactions')->assertOk();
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
    }
}
