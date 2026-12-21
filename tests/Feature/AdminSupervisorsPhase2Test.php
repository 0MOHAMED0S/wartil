<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\Order;
use App\Models\Package;
use App\Models\Role;
use App\Models\RolePermission;
use App\Models\Setting;
use App\Models\SlotBooking;
use App\Models\Student;
use App\Models\Supervisor;
use App\Models\SupervisorPermissionOverride;
use App\Models\Teacher;
use App\Models\Teacher_application;
use App\Models\TeacherCategory;
use App\Models\TeacherSlot;
use App\Models\Track;
use App\Models\User;
use App\Models\UserPackage;
use App\Models\WithdrawalRequest;
use App\Services\DataScopeService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminSupervisorsPhase2Test extends TestCase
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
            $table->timestamps();
        });

        Schema::create('teacher_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->decimal('egypt_rate', 8, 2)->default(100);
            $table->decimal('arab_rate', 8, 2)->default(125);
            $table->decimal('foreign_rate', 8, 2)->default(150);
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
            $table->string('gender')->default('male');
            $table->string('email')->unique();
            $table->string('phone')->nullable();
            $table->string('origin_country')->nullable();
            $table->string('residence_location')->nullable();
            $table->string('qualification')->nullable();
            $table->json('languages')->nullable();
            $table->integer('experience_years')->nullable();
            $table->integer('work_hours')->nullable();
            $table->string('internet_quality')->nullable();
            $table->string('tech_skills')->nullable();
            $table->text('ijazas_text')->nullable();
            $table->string('cv_pdf_path')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->string('teacher_category')->nullable();
            $table->string('status')->default('pending');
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
            $table->decimal('salary', 8, 2)->default(0);
            $table->decimal('balance', 10, 2)->default(0);
            $table->string('profile_photo_path')->nullable();
            $table->integer('minutes')->default(0);
            $table->boolean('is_online')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->decimal('percent', 5, 2)->default(10);
            $table->integer('limit')->default(100);
            $table->integer('used')->default(0);
            $table->string('status')->default('active');
            $table->date('expiry_date')->nullable();
            $table->timestamps();
        });

        Schema::create('gift_cards', function (Blueprint $table) {
            $table->id();
            $table->decimal('price', 10, 2)->default(0);
            $table->integer('minutes')->default(0);
            $table->string('recipient_name')->nullable();
            $table->string('occasion')->nullable();
            $table->string('coupon_code')->nullable();
            $table->string('payment_status')->default('pending');
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('package_id')->nullable();
            $table->foreignId('coupon_id')->nullable();
            $table->foreignId('country_id')->nullable();
            $table->foreignId('gift_card_id')->nullable();
            $table->decimal('amount', 10, 2)->default(0);
            $table->string('currency')->default('EGP');
            $table->string('status')->default('paid');
            $table->boolean('is_gift')->default(false);
            $table->string('transaction_id')->nullable();
            $table->string('paymob_order_id')->nullable();
            $table->timestamps();
        });

        Schema::create('withdrawal_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id');
            $table->decimal('amount', 10, 2)->default(0);
            $table->integer('minutes_deducted')->nullable();
            $table->string('account_number')->nullable();
            $table->text('notes')->nullable();
            $table->string('status')->default('pending');
            $table->timestamps();
        });

        Schema::create('call_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id');
            $table->foreignId('teacher_id');
            $table->string('channel_name')->unique();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->integer('duration_minutes')->default(0);
            $table->string('student_region')->nullable();
            $table->decimal('teacher_earnings', 10, 2)->default(0);
            $table->string('status')->default('ended');
            $table->text('recording_url')->nullable();
            $table->timestamps();
        });

        Schema::create('teacher_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id');
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');
            $table->boolean('is_booked')->default(true);
            $table->timestamps();
        });

        Schema::create('slot_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('teacher_slot_id');
            $table->integer('deducted_minutes')->default(30);
            $table->string('status')->default('scheduled');
            $table->string('channel_name')->nullable();
            $table->text('recording_url')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->integer('actual_duration')->default(0);
            $table->string('student_region')->nullable();
            $table->decimal('teacher_earnings', 10, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();
            $table->string('slug', 160)->unique();
            $table->text('description')->nullable();
            $table->foreignId('manager_id')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();
            $table->string('slug', 160)->unique();
            $table->text('description')->nullable();
            $table->foreignId('department_id')->nullable();
            $table->string('default_scope', 30)->default('all');
            $table->json('hidden_fields')->nullable();
            $table->string('status', 20)->default('active');
            $table->boolean('is_system')->default(false);
            $table->timestamps();
        });

        Schema::create('role_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id');
            $table->string('module', 60);
            $table->string('action', 60);
            $table->string('scope', 30)->default('all');
            $table->timestamps();
            $table->unique(['role_id', 'module', 'action']);
        });

        Schema::create('supervisors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique();
            $table->foreignId('department_id')->nullable();
            $table->foreignId('manager_id')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('status', 20)->default('active');
            $table->json('scope_config')->nullable();
            $table->json('hidden_fields')->nullable();
            $table->boolean('two_factor_enabled')->default(false);
            $table->timestamp('last_login_at')->nullable();
            $table->timestamp('last_action_at')->nullable();
            $table->foreignId('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('supervisor_roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supervisor_id');
            $table->foreignId('role_id');
            $table->timestamps();
            $table->unique(['supervisor_id', 'role_id']);
        });

        Schema::create('supervisor_permission_overrides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supervisor_id');
            $table->string('module', 60);
            $table->string('action', 60);
            $table->string('effect', 10);
            $table->string('scope', 30)->nullable();
            $table->timestamps();
            $table->unique(['supervisor_id', 'module', 'action']);
        });

        Setting::create(['teacher_application_status' => 'open']);
        RateLimiter::clear('teachers.only@wartil.test|127.0.0.1');
    }

    private function createOwner(): User
    {
        return User::create([
            'name' => 'مالك المنصة',
            'email' => 'owner.p2@wartil.test',
            'password' => Hash::make('OwnerPass123!'),
            'role' => 'admin',
            'privacy_agree' => true,
        ]);
    }

    /**
     * @param  list<array{0: string, 1: string}>  $permissions
     * @param  array<string, mixed>  $scopeConfig
     * @param  list<string>  $hiddenFields
     * @return array{0: User, 1: Supervisor}
     */
    private function createSupervisorWithPerms(
        string $email,
        array $permissions,
        string $roleScope = 'all',
        array $scopeConfig = [],
        array $hiddenFields = []
    ): array {
        $role = Role::create([
            'name' => 'دور '.Str::random(6),
            'slug' => 'role-'.Str::lower(Str::random(8)),
            'default_scope' => $roleScope,
            'status' => 'active',
        ]);

        foreach ($permissions as [$mod, $act]) {
            RolePermission::create([
                'role_id' => $role->id,
                'module' => $mod,
                'action' => $act,
                'scope' => $roleScope,
            ]);
        }

        $user = User::create([
            'name' => 'مشرف اختبار',
            'email' => $email,
            'password' => Hash::make('SupPass123!'),
            'role' => 'supervisor',
            'privacy_agree' => true,
        ]);

        $supervisor = Supervisor::create([
            'user_id' => $user->id,
            'status' => Supervisor::STATUS_ACTIVE,
            'scope_config' => $scopeConfig ?: ['default_scope' => $roleScope],
            'hidden_fields' => $hiddenFields,
        ]);

        $supervisor->roles()->attach($role->id);

        return [$user, $supervisor];
    }

    private function createStudentRecord(string $name, string $email, string $phone, Country $country, int $minutes = 120): User
    {
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('Student123!'),
            'role' => 'student',
            'privacy_agree' => true,
        ]);

        Student::create([
            'user_id' => $user->id,
            'country_id' => $country->id,
            'phone' => $phone,
            'gender' => 'male',
        ]);

        $pkg = Package::first() ?? Package::create([
            'name' => 'باقة أساسية',
            'base_minutes' => 120,
            'validity_days' => 30,
            'egypt_price' => 300,
            'status' => 'active',
        ]);

        UserPackage::create([
            'user_id' => $user->id,
            'package_id' => $pkg->id,
            'remaining_minutes' => $minutes,
            'expires_at' => now()->addDays(25),
            'status' => 'active',
        ]);

        return $user;
    }

    /**
     * @return array{0: Teacher_application, 1: Teacher, 2: User}
     */
    private function createTeacherRecord(
        string $name,
        string $email,
        string $phone,
        TeacherCategory $category,
        string $cvPath = 'cvs/default.pdf',
        float $balance = 500.0
    ): array {
        $app = Teacher_application::create([
            'full_name' => $name,
            'gender' => 'male',
            'email' => $email,
            'phone' => $phone,
            'origin_country' => 'EG',
            'residence_location' => 'القاهرة',
            'qualification' => 'أزهر',
            'languages' => ['arabic'],
            'experience_years' => 5,
            'work_hours' => 4,
            'cv_pdf_path' => $cvPath,
            'status' => 'approved',
        ]);

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('Teacher123!'),
            'role' => 'teacher',
            'privacy_agree' => true,
        ]);

        $teacher = Teacher::create([
            'user_id' => $user->id,
            'teacher_application_id' => $app->id,
            'category_id' => $category->id,
            'balance' => $balance,
            'minutes' => 180,
            'is_online' => true,
        ]);

        return [$app, $teacher, $user];
    }

    public function test_strict_route_and_direct_url_isolation_web_and_ajax_plus_explicit_deny_override(): void
    {
        $egypt = Country::create(['name' => 'مصر', 'code' => 'EG', 'region' => 'egypt']);
        $student = $this->createStudentRecord('طالب عرض فقط', 'view.student@wartil.test', '+201011112222', $egypt);
        $package = Package::firstOrFail();

        // 1. View-only Students supervisor (NO withdrawals, NO settings, NO students.edit/export)
        [$viewSup, $viewSupModel] = $this->createSupervisorWithPerms('view.only@wartil.test', [
            ['students', 'view'],
        ]);

        // Permitted module loads 200 OK and omits edit/gift/export buttons
        $this->actingAs($viewSup)
            ->get(route('admin.students'))
            ->assertOk()
            ->assertSee('طالب عرض فقط')
            ->assertDontSee('title="تعديل البيانات"', false)
            ->assertDontSee('title="إهداء باقة"', false)
            ->assertDontSee('تصدير CSV')
            ->assertDontSee('تصدير PDF');

        // Forbidden modules return 403 branded view for web and 403 JSON for AJAX
        $this->actingAs($viewSup)
            ->get(route('admin.withdrawals.index'))
            ->assertStatus(403)
            ->assertSee('خطأ 403 — الوصول غير مصرح به')
            ->assertSee(route('admin.students'), false);

        $this->actingAs($viewSup)
            ->getJson(route('admin.withdrawals.index'))
            ->assertStatus(403)
            ->assertJson([
                'status' => false,
                'message' => 'عذراً، لا تملك صلاحية تنفيذ هذا الإجراء.',
            ]);

        $this->actingAs($viewSup)
            ->get(route('settings.freeMinutes'))
            ->assertStatus(403);

        // View permission NEVER grants edit, gift, or export
        $this->actingAs($viewSup)
            ->put(route('admin.students.update', $student->id), [
                'name' => 'اسم مخترق',
                'gender' => 'male',
            ])
            ->assertStatus(403);

        $this->actingAs($viewSup)
            ->post(route('admin.students.gift', $student->id), [
                'package_id' => $package->id,
            ])
            ->assertStatus(403);

        $this->actingAs($viewSup)
            ->get(route('admin.students.export'))
            ->assertStatus(403);

        $this->actingAs($viewSup)
            ->get(route('admin.students.export.pdf'))
            ->assertStatus(403);

        // 2. Explicit DENY override blocks students.export even though Role grants it
        [$exportDeniedUser, $exportDeniedSup] = $this->createSupervisorWithPerms('deny.export@wartil.test', [
            ['students', 'view'],
            ['students', 'export'],
        ]);

        SupervisorPermissionOverride::create([
            'supervisor_id' => $exportDeniedSup->id,
            'module' => 'students',
            'action' => 'export',
            'effect' => SupervisorPermissionOverride::EFFECT_DENY,
        ]);

        $this->actingAs($exportDeniedUser)->get(route('admin.students'))->assertOk();
        $this->actingAs($exportDeniedUser)->get(route('admin.students.export'))->assertStatus(403);
        $this->actingAs($exportDeniedUser)->get(route('admin.students.export.pdf'))->assertStatus(403);

        // 3. Withdrawals split action enforcement: approve-only cannot reject
        $cat = TeacherCategory::create(['name' => 'الفئة الأولى']);
        [, $teacher] = $this->createTeacherRecord('الشيخ كريم', 'karim@wartil.test', '+201022223333', $cat);
        $wd = WithdrawalRequest::create([
            'teacher_id' => $teacher->id,
            'amount' => 250,
            'account_number' => '01099998888',
            'status' => 'pending',
        ]);

        [$approveOnlyUser] = $this->createSupervisorWithPerms('wd.approve.only@wartil.test', [
            ['withdrawals', 'view'],
            ['withdrawals', 'approve'],
        ]);

        $this->actingAs($approveOnlyUser)
            ->put(route('admin.withdrawals.update_status', $wd->id), ['status' => 'rejected'])
            ->assertStatus(403);

        $this->actingAs($approveOnlyUser)
            ->put(route('admin.withdrawals.update_status', $wd->id), ['status' => 'approved'])
            ->assertRedirect();

        $this->assertSame('approved', $wd->fresh()->status);
    }

    public function test_dynamic_sidebar_gating_and_smart_post_login_landing_redirect(): void
    {
        $cat = TeacherCategory::create(['name' => 'الفئة الأولى']);
        $this->createTeacherRecord('الشيخ طارق', 'tarek@wartil.test', '+201033334444', $cat);

        // Teachers-only supervisor (NO dashboard.view)
        [$teachersSup] = $this->createSupervisorWithPerms('teachers.only@wartil.test', [
            ['teachers', 'view'],
        ]);

        // 1. Login redirects directly to first permitted module (teachers.index), NOT admin.dashboard
        $this->post(route('admin.login.post'), [
            'email' => 'teachers.only@wartil.test',
            'password' => 'SupPass123!',
        ])->assertRedirect(route('teachers.index'));

        // 2. Direct visit to /admin/dashboard smart-redirects to teachers.index
        $this->actingAs($teachersSup)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('teachers.index'));

        // 3. Sidebar contains ONLY authorized module (Teachers) and omits unauthorized modules & mutation buttons
        $teachersPage = $this->actingAs($teachersSup)
            ->get(route('teachers.index'))
            ->assertOk();

        $teachersPage
            ->assertSee(route('teachers.index'), false)
            ->assertDontSee(route('admin.withdrawals.index'), false)
            ->assertDontSee(route('settings.freeMinutes'), false)
            ->assertDontSee(route('packages.index'), false)
            ->assertDontSee(route('admin.students'), false)
            ->assertDontSee(route('admin.supervisors.index'), false)
            ->assertDontSee('تصدير (CSV)')
            ->assertDontSee('تصدير (PDF)');

        // 4. Supervisor with ZERO permitted modules receives branded 403 on /admin/dashboard
        [$zeroPermsSup] = $this->createSupervisorWithPerms('zero.perms@wartil.test', []);
        $this->actingAs($zeroPermsSup)
            ->get(route('admin.dashboard'))
            ->assertStatus(403)
            ->assertSee('خطأ 403 — الوصول غير مصرح به');
    }

    public function test_data_scope_isolation_and_id_tampering_protection_for_custom_country_and_assigned_teachers(): void
    {
        $countryA = Country::create(['name' => 'مصر', 'code' => 'EG', 'region' => 'egypt']);
        $countryB = Country::create(['name' => 'السعودية', 'code' => 'SA', 'region' => 'arab']);

        $studentA = $this->createStudentRecord('أحمد المصري', 'ahmed.eg@wartil.test', '+201011111111', $countryA, 90);
        $studentB = $this->createStudentRecord('فهد السعودي', 'fahad.sa@wartil.test', '+966501111111', $countryB, 90);
        $pkg = Package::firstOrFail();

        // 1. Custom Country A Scoped Supervisor
        [$countryASup] = $this->createSupervisorWithPerms(
            'scope.country.a@wartil.test',
            [
                ['students', 'view'],
                ['students', 'edit'],
                ['students', 'export'],
                ['subscriptions', 'view'],
            ],
            'custom',
            [
                'default_scope' => 'custom',
                'country_ids' => [$countryA->id],
            ]
        );

        // Listing shows ONLY Country A student
        $this->actingAs($countryASup)
            ->get(route('admin.students'))
            ->assertOk()
            ->assertSee('أحمد المصري')
            ->assertDontSee('فهد السعودي');

        // Searching specifically for Country B student returns 0 rows (empty result set)
        $searchBRes = $this->actingAs($countryASup)
            ->get(route('admin.students', ['search' => 'فهد السعودي']))
            ->assertOk()
            ->assertSee('لا توجد نتائج تطابق بحثك')
            ->assertDontSee('fahad.sa@wartil.test');
        $this->assertSame(0, $searchBRes->viewData('students')->total());

        // CSV Export includes ONLY Country A student
        $csvRes = $this->actingAs($countryASup)->get(route('admin.students.export'))->assertOk();
        $csvContent = $csvRes->streamedContent();
        $this->assertStringContainsString('أحمد المصري', $csvContent);
        $this->assertStringNotContainsString('فهد السعودي', $csvContent);

        // ID tampering targeting Country B student returns 403 on update & gift
        $this->actingAs($countryASup)
            ->put(route('admin.students.update', $studentB->id), [
                'name' => 'تعديل غير مصرح',
                'gender' => 'male',
            ])
            ->assertStatus(403);
        $this->assertSame('فهد السعودي', $studentB->fresh()->name);

        $this->actingAs($countryASup)
            ->post(route('admin.students.gift', $studentB->id), ['package_id' => $pkg->id])
            ->assertStatus(403);

        // Authorized update targeting Country A student succeeds
        $this->actingAs($countryASup)
            ->put(route('admin.students.update', $studentA->id), [
                'name' => 'أحمد المصري المحدث',
                'gender' => 'male',
            ])
            ->assertRedirect(route('admin.students'));
        $this->assertSame('أحمد المصري المحدث', $studentA->fresh()->name);

        // Subscriptions also scoped strictly to Country A
        Order::create([
            'user_id' => $studentA->id,
            'package_id' => $pkg->id,
            'country_id' => $countryA->id,
            'amount' => 300,
            'currency' => 'EGP',
            'status' => 'paid',
        ]);
        Order::create([
            'user_id' => $studentB->id,
            'package_id' => $pkg->id,
            'country_id' => $countryB->id,
            'amount' => 450,
            'currency' => 'SAR',
            'status' => 'paid',
        ]);

        $this->actingAs($countryASup)
            ->get(route('admin.subscriptions'))
            ->assertOk()
            ->assertSee('أحمد المصري المحدث')
            ->assertDontSee('فهد السعودي');

        // 2. Assigned Teacher Scoped Supervisor
        $cat = TeacherCategory::create(['name' => 'الفئة الأولى']);
        [$app1, $teacher1] = $this->createTeacherRecord('الشيخ المسند الأول', 't1@wartil.test', '+201044441111', $cat);
        [$app2, $teacher2] = $this->createTeacherRecord('الشيخ غير المسند الثاني', 't2@wartil.test', '+201044442222', $cat);

        $wd1 = WithdrawalRequest::create(['teacher_id' => $teacher1->id, 'amount' => 100, 'account_number' => '0101', 'status' => 'pending']);
        $wd2 = WithdrawalRequest::create(['teacher_id' => $teacher2->id, 'amount' => 200, 'account_number' => '0102', 'status' => 'pending']);

        [$assignedSup] = $this->createSupervisorWithPerms(
            'scope.assigned.teacher@wartil.test',
            [
                ['teachers', 'view'],
                ['teachers', 'edit'],
                ['teachers', 'reject'],
                ['withdrawals', 'view'],
                ['withdrawals', 'approve'],
            ],
            'assigned',
            [
                'default_scope' => 'assigned',
                'assigned_teacher_ids' => [$teacher1->id],
            ]
        );

        // Teachers index shows ONLY Teacher 1
        $this->actingAs($assignedSup)
            ->get(route('teachers.index'))
            ->assertOk()
            ->assertSee('الشيخ المسند الأول')
            ->assertDontSee('الشيخ غير المسند الثاني');

        // Direct ID tampering on Teacher 2 returns 403
        $this->actingAs($assignedSup)
            ->post(route('teacher.reject', $app2->id))
            ->assertStatus(403);
        $this->assertSame('approved', $app2->fresh()->status);

        $this->actingAs($assignedSup)
            ->post(route('teacher.updateDetails', $app2->id), [
                'name' => 'اختراق',
                'email' => 't2@wartil.test',
                'status' => 'approved',
                'category_id' => $cat->id,
            ])
            ->assertStatus(403);

        // Withdrawals index & update_status isolate Teacher 2's withdrawal (403 on tampering)
        $this->actingAs($assignedSup)
            ->get(route('admin.withdrawals.index'))
            ->assertOk()
            ->assertSee('الشيخ المسند الأول')
            ->assertDontSee('الشيخ غير المسند الثاني');

        $this->actingAs($assignedSup)
            ->put(route('admin.withdrawals.update_status', $wd2->id), ['status' => 'approved'])
            ->assertStatus(403);
        $this->assertSame('pending', $wd2->fresh()->status);

        $this->actingAs($assignedSup)
            ->put(route('admin.withdrawals.update_status', $wd1->id), ['status' => 'approved'])
            ->assertRedirect();
        $this->assertSame('approved', $wd1->fresh()->status);
    }

    public function test_sensitive_data_masking_across_html_csv_pdf_and_owner_unrestricted_bypass(): void
    {
        $owner = $this->createOwner();
        $egypt = Country::create(['name' => 'مصر', 'code' => 'EG', 'region' => 'egypt']);
        $cat = TeacherCategory::create(['name' => 'الفئة الأولى']);

        $student = $this->createStudentRecord('طالب بيانات حساسة', 'secret.student@wartil.test', '+201099887755', $egypt, 245);
        [, $teacher] = $this->createTeacherRecord(
            'معلم بيانات حساسة',
            'secret.teacher@wartil.test',
            '+201077665544',
            $cat,
            'cvs/secret-teacher-cv.pdf',
            987.50
        );

        WithdrawalRequest::create([
            'teacher_id' => $teacher->id,
            'amount' => 432.10,
            'account_number' => '01055554444',
            'notes' => 'ملاحظة خاصة سرية للغاية',
            'status' => 'pending',
        ]);

        $slot = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => now()->addDay()->toDateString(),
            'start_time' => '18:00:00',
            'end_time' => '18:30:00',
            'is_booked' => true,
        ]);

        SlotBooking::create([
            'user_id' => $student->id,
            'teacher_slot_id' => $slot->id,
            'deducted_minutes' => 30,
            'status' => 'completed',
            'channel_name' => 'ch_secret_001',
            'recording_url' => 'https://media.wartil.com/secret-recording-999.mp4',
            'teacher_earnings' => 50,
        ]);

        // Supervisor with ALL sensitive categories hidden
        [$maskedSup] = $this->createSupervisorWithPerms(
            'masked.sup@wartil.test',
            [
                ['students', 'view'],
                ['students', 'export'],
                ['teachers', 'view'],
                ['withdrawals', 'view'],
                ['bookings', 'view'],
            ],
            'all',
            ['default_scope' => 'all'],
            ['contact_info', 'balances', 'documents', 'payouts', 'recordings', 'private_notes']
        );

        // 1. Students HTML masks email, phone, and balance
        $this->actingAs($maskedSup)
            ->get(route('admin.students'))
            ->assertOk()
            ->assertSee('طالب بيانات حساسة')
            ->assertSee('محجوب')
            ->assertDontSee('secret.student@wartil.test')
            ->assertDontSee('+201099887755')
            ->assertDontSee('245');

        // 2. Students CSV masks email, phone, and balance
        $csvRes = $this->actingAs($maskedSup)->get(route('admin.students.export'))->assertOk();
        $csvBody = $csvRes->streamedContent();
        $this->assertStringContainsString('طالب بيانات حساسة', $csvBody);
        $this->assertStringContainsString('محجوب', $csvBody);
        $this->assertStringNotContainsString('secret.student@wartil.test', $csvBody);
        $this->assertStringNotContainsString('+201099887755', $csvBody);
        $this->assertStringNotContainsString(',245,', $csvBody);

        // 3. Students PDF download succeeds as valid %PDF- AND rendered PDF template masks sensitive fields
        $pdfRes = $this->actingAs($maskedSup)->get(route('admin.students.export.pdf'))->assertOk();
        $pdfRes->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', (string) $pdfRes->getContent());

        $this->actingAs($maskedSup);
        $pdfHtml = view('dashboard.exports.students_pdf', [
            'students' => User::where('role', 'student')->with(['student.country', 'packages'])->get(),
            'hideContact' => true,
            'hideBalances' => true,
        ])->render();
        $this->assertStringContainsString('محجوب', $pdfHtml);
        $this->assertStringNotContainsString('secret.student@wartil.test', $pdfHtml);
        $this->assertStringNotContainsString('+201099887755', $pdfHtml);
        $this->assertStringNotContainsString('245', $pdfHtml);

        // 4. Teachers HTML masks email, phone, and CV document link
        $this->actingAs($maskedSup)
            ->get(route('teachers.index'))
            ->assertOk()
            ->assertSee('معلم بيانات حساسة')
            ->assertSee('المستندات محجوبة')
            ->assertDontSee('secret.teacher@wartil.test')
            ->assertDontSee('+201077665544')
            ->assertDontSee('secret-teacher-cv.pdf');

        // 5. Withdrawals HTML + JSON payload mask email, wallet balance, payout amount, account number, and private notes
        $maskedWdRes = $this->actingAs($maskedSup)
            ->get(route('admin.withdrawals.index'))
            ->assertOk()
            ->assertSee('معلم بيانات حساسة')
            ->assertSee('محجوب')
            ->assertDontSee('secret.teacher@wartil.test')
            ->assertDontSee('987.50')
            ->assertDontSee('432.10')
            ->assertDontSee('01055554444')
            ->assertDontSee('ملاحظة خاصة سرية للغاية');

        $maskedWdPayload = array_values($maskedWdRes->viewData('requestsPayload'));
        $this->assertSame('محجوب', $maskedWdPayload[0]['amount_formatted']);
        $this->assertSame('محجوب', $maskedWdPayload[0]['account_number']);
        $this->assertSame('محجوب', $maskedWdPayload[0]['notes']);
        $this->assertSame('محجوب', $maskedWdPayload[0]['teacher']['email']);
        $this->assertSame('محجوب', $maskedWdPayload[0]['teacher']['balance_formatted']);

        // 6. Bookings HTML masks recording URL and raw emails
        $this->actingAs($maskedSup)
            ->get(route('admin.bookings.index'))
            ->assertOk()
            ->assertDontSee('secret-recording-999.mp4')
            ->assertDontSee('secret.student@wartil.test')
            ->assertDontSee('secret.teacher@wartil.test');

        // 7. Platform Owner (role === 'admin') bypasses ALL restrictions & sees every unmasked value
        $this->actingAs($owner)
            ->get(route('admin.students'))
            ->assertOk()
            ->assertSee('secret.student@wartil.test')
            ->assertSee('+201099887755')
            ->assertSee('245');

        $this->actingAs($owner)
            ->get(route('teachers.index'))
            ->assertOk()
            ->assertSee('secret.teacher@wartil.test')
            ->assertSee('+201077665544')
            ->assertSee('secret-teacher-cv.pdf');

        $ownerWdRes = $this->actingAs($owner)
            ->get(route('admin.withdrawals.index'))
            ->assertOk()
            ->assertSee('432.10')
            ->assertSee('01055554444');

        $ownerWdPayload = array_values($ownerWdRes->viewData('requestsPayload'));
        $this->assertSame('ملاحظة خاصة سرية للغاية', $ownerWdPayload[0]['notes']);
        $this->assertSame('secret.teacher@wartil.test', $ownerWdPayload[0]['teacher']['email']);
        $this->assertSame('987.50', $ownerWdPayload[0]['teacher']['balance_formatted']);

        $this->actingAs($owner)
            ->get(route('admin.bookings.index'))
            ->assertOk()
            ->assertSee('secret-recording-999.mp4');
    }

    public function test_custom_scope_selector_options_render_in_view_and_empty_state_handles_zero_records(): void
    {
        $owner = $this->createOwner();

        // 1. When tables genuinely have 0 rows, render clear Arabic empty-state guidance (not broken blank selects)
        $emptyRes = $this->actingAs($owner)
            ->get(route('admin.supervisors.index'))
            ->assertOk()
            ->assertSee('نطاق البيانات يحدّد السجلات التي تظهر للمشرف داخل الصفحات المسموحة له فقط')
            ->assertSee('لا توجد دول مضافة حالياً في النظام')
            ->assertSee('لا توجد مسارات تعليمية مضافة حالياً')
            ->assertSee('لا توجد فئات معلمين مضافة حالياً');

        $this->assertCount(0, $emptyRes->viewData('scopeCountries'));
        $this->assertCount(0, $emptyRes->viewData('scopeTracks'));
        $this->assertCount(0, $emptyRes->viewData('scopeTeacherCategories'));

        // 2. Seed Countries, Tracks, and Teacher Categories and verify real options render as checkboxes
        $eg = Country::create(['name' => 'مصر', 'code' => 'EG', 'region' => 'egypt', 'status' => true]);
        $sa = Country::create(['name' => 'السعودية', 'code' => 'SA', 'region' => 'arab', 'status' => true]);
        $t1 = Track::create(['name' => 'مسار الحفظ والمراجعة', 'description' => 'حفظ ومراجعة القرآن', 'status' => 'active']);
        $t2 = Track::create(['name' => 'مسار الإجازة بالسند', 'description' => 'إجازة بالسند المتصل', 'status' => 'active']);
        $c1 = TeacherCategory::create(['name' => 'الفئة الأولى', 'egypt_rate' => 100, 'arab_rate' => 125, 'foreign_rate' => 150]);
        $c2 = TeacherCategory::create(['name' => 'الفئة الثانية', 'egypt_rate' => 120, 'arab_rate' => 150, 'foreign_rate' => 180]);

        $populatedRes = $this->actingAs($owner)
            ->get(route('admin.supervisors.index'))
            ->assertOk()
            ->assertSee('scope_config[country_ids][]', false)
            ->assertSee('scope_config[track_ids][]', false)
            ->assertSee('scope_config[teacher_category_ids][]', false)
            ->assertSee('مصر')
            ->assertSee('السعودية')
            ->assertSee('مسار الحفظ والمراجعة')
            ->assertSee('مسار الإجازة بالسند')
            ->assertSee('الفئة الأولى')
            ->assertSee('الفئة الثانية')
            ->assertSee('يقيّد المشرف بعرض طلاب واشتراكات الدول المختارة فقط.')
            ->assertSee('يقيّد المشرف بعرض المعلمين والحجوزات المرتبطة بالمسارات المختارة فقط.')
            ->assertSee('يقيّد المشرف بعرض المعلمين وطلبات السحب التابعة للفئات المختارة فقط.')
            ->assertDontSee('لا توجد دول مضافة حالياً في النظام');

        $this->assertEqualsCanonicalizing([$eg->id, $sa->id], $populatedRes->viewData('scopeCountries')->pluck('id')->all());
        $this->assertEqualsCanonicalizing([$t1->id, $t2->id], $populatedRes->viewData('scopeTracks')->pluck('id')->all());
        $this->assertSame([$c1->id, $c2->id], $populatedRes->viewData('scopeTeacherCategories')->pluck('id')->all());

        $scopeOptionsPayload = $populatedRes->viewData('scopeOptionsPayload');
        $this->assertCount(2, $scopeOptionsPayload['countries']);
        $this->assertCount(2, $scopeOptionsPayload['tracks']);
        $this->assertCount(2, $scopeOptionsPayload['teacher_categories']);
    }

    public function test_custom_scope_create_edit_clear_persistence_and_live_data_scope_enforcement(): void
    {
        $owner = $this->createOwner();

        $eg = Country::create(['name' => 'مصر', 'code' => 'EG', 'region' => 'egypt', 'status' => true]);
        $sa = Country::create(['name' => 'السعودية', 'code' => 'SA', 'region' => 'arab', 'status' => true]);
        $ae = Country::create(['name' => 'الإمارات', 'code' => 'AE', 'region' => 'arab', 'status' => true]);

        $trackHifz = Track::create(['name' => 'مسار الحفظ', 'description' => 'الحفظ', 'status' => 'active']);
        $trackIjaza = Track::create(['name' => 'مسار الإجازة', 'description' => 'الإجازة', 'status' => 'active']);

        $cat1 = TeacherCategory::create(['name' => 'الفئة الأولى', 'egypt_rate' => 100, 'arab_rate' => 125, 'foreign_rate' => 150]);
        $cat2 = TeacherCategory::create(['name' => 'الفئة الثانية', 'egypt_rate' => 130, 'arab_rate' => 160, 'foreign_rate' => 200]);

        $role = Role::create([
            'name' => 'دور نطاق مخصص شامل',
            'slug' => 'custom-scope-role-'.Str::lower(Str::random(5)),
            'default_scope' => 'custom',
            'status' => 'active',
        ]);
        foreach ([['students', 'view'], ['teachers', 'view'], ['withdrawals', 'view']] as [$mod, $act]) {
            RolePermission::create([
                'role_id' => $role->id,
                'module' => $mod,
                'action' => $act,
                'scope' => 'custom',
            ]);
        }

        // 1. Create Supervisor via Controller with multiple Countries, Tracks, and Categories
        $createRes = $this->actingAs($owner)
            ->postJson(route('admin.supervisors.store'), [
                'name' => 'مشرف النطاق المخصص',
                'email' => 'custom.scope.ui@wartil.test',
                'role_ids' => [$role->id],
                'default_scope' => 'custom',
                'scope_config_submitted' => 1,
                'scope_config' => [
                    'country_ids' => [$eg->id, $sa->id],
                    'track_ids' => [$trackHifz->id],
                    'teacher_category_ids' => [$cat1->id],
                ],
                'onboarding_mode' => 'instant',
                'password' => 'ScopePass123!',
                'password_confirmation' => 'ScopePass123!',
            ])
            ->assertCreated();

        $supervisor = Supervisor::with('user')->findOrFail((int) $createRes->json('supervisor_id'));
        $this->assertSame('custom', $supervisor->scope_config['default_scope']);
        $this->assertEqualsCanonicalizing([$eg->id, $sa->id], $supervisor->scope_config['country_ids']);
        $this->assertSame([$trackHifz->id], $supervisor->scope_config['track_ids']);
        $this->assertSame([$cat1->id], $supervisor->scope_config['teacher_category_ids']);

        // Verify Edit Mode payload exposes exact saved IDs
        $indexRes = $this->actingAs($owner)
            ->get(route('admin.supervisors.index'))
            ->assertOk();
        $payload = $indexRes->viewData('supervisorsPayload')[$supervisor->id];
        $this->assertSame('custom', $payload['default_scope']);
        $this->assertEqualsCanonicalizing([$eg->id, $sa->id], $payload['scope_config']['country_ids']);
        $this->assertSame([$trackHifz->id], $payload['scope_config']['track_ids']);
        $this->assertSame([$cat1->id], $payload['scope_config']['teacher_category_ids']);

        // 2. Verify Live DataScopeService Enforcement (Students, Teachers, Withdrawals)
        $studentEg = $this->createStudentRecord('طالب مصر', 'st.eg@wartil.test', '+20101', $eg, 60);
        $studentAe = $this->createStudentRecord('طالب الإمارات', 'st.ae@wartil.test', '+97150', $ae, 60);

        [$appMatch, $teacherMatch] = $this->createTeacherRecord('معلم مطابق', 't.match@wartil.test', '+20102', $cat1);
        $appMatch->update(['origin_country' => 'EG']);
        $appMatch->tracks()->attach($trackHifz->id);

        [$appOther, $teacherOther] = $this->createTeacherRecord('معلم خارج النطاق', 't.other@wartil.test', '+97155', $cat2);
        $appOther->update(['origin_country' => 'AE']);
        $appOther->tracks()->attach($trackIjaza->id);

        $wdMatch = WithdrawalRequest::create(['teacher_id' => $teacherMatch->id, 'amount' => 120, 'account_number' => '0101', 'status' => 'pending']);
        $wdOther = WithdrawalRequest::create(['teacher_id' => $teacherOther->id, 'amount' => 250, 'account_number' => '0102', 'status' => 'pending']);

        /** @var DataScopeService $dataScope */
        $dataScope = app(DataScopeService::class);
        $supUser = $supervisor->user;

        $visibleStudentIds = $dataScope->scopeStudents(User::where('role', 'student'), $supUser, 'view')->pluck('users.id')->all();
        $this->assertSame([$studentEg->id], $visibleStudentIds);

        $visibleTeacherAppIds = $dataScope->scopeTeachers(Teacher_application::query(), $supUser, 'view')->pluck('teacher_applications.id')->all();
        $this->assertSame([$appMatch->id], $visibleTeacherAppIds);

        $visibleWithdrawalIds = $dataScope->scopeWithdrawals(WithdrawalRequest::query(), $supUser, 'view')->pluck('withdrawal_requests.id')->all();
        $this->assertSame([$wdMatch->id], $visibleWithdrawalIds);

        // 3. Edit Supervisor: switch selection to UAE + Track Ijaza + Category 2
        $this->actingAs($owner)
            ->putJson(route('admin.supervisors.update', $supervisor), [
                'name' => 'مشرف النطاق المحدث',
                'email' => 'custom.scope.ui@wartil.test',
                'role_ids' => [$role->id],
                'default_scope' => 'custom',
                'scope_config_submitted' => 1,
                'scope_config' => [
                    'country_ids' => [$ae->id],
                    'track_ids' => [$trackIjaza->id],
                    'teacher_category_ids' => [$cat2->id],
                ],
            ])
            ->assertOk();

        $supervisor->refresh();
        $this->assertSame([$ae->id], $supervisor->scope_config['country_ids']);
        $this->assertSame([$trackIjaza->id], $supervisor->scope_config['track_ids']);
        $this->assertSame([$cat2->id], $supervisor->scope_config['teacher_category_ids']);

        // Live enforcement reflects the new selection immediately
        $supUser->refresh();
        $this->assertSame(
            [$studentAe->id],
            $dataScope->scopeStudents(User::where('role', 'student'), $supUser, 'view')->pluck('users.id')->all()
        );
        $this->assertSame(
            [$appOther->id],
            $dataScope->scopeTeachers(Teacher_application::query(), $supUser, 'view')->pluck('teacher_applications.id')->all()
        );
        $this->assertSame(
            [$wdOther->id],
            $dataScope->scopeWithdrawals(WithdrawalRequest::query(), $supUser, 'view')->pluck('withdrawal_requests.id')->all()
        );

        // 4. Clearing all checkboxes in Edit form (scope_config_submitted=1 with no scope_config) clears saved arrays
        $this->actingAs($owner)
            ->putJson(route('admin.supervisors.update', $supervisor), [
                'name' => 'مشرف بدون معايير',
                'email' => 'custom.scope.ui@wartil.test',
                'role_ids' => [$role->id],
                'default_scope' => 'custom',
                'scope_config_submitted' => 1,
            ])
            ->assertOk();

        $supervisor->refresh();
        $this->assertArrayNotHasKey('country_ids', $supervisor->scope_config);
        $this->assertArrayNotHasKey('track_ids', $supervisor->scope_config);
        $this->assertArrayNotHasKey('teacher_category_ids', $supervisor->scope_config);
        // Fail-closed: custom scope with empty criteria sees 0 students
        $this->assertSame(
            [],
            $dataScope->scopeStudents(User::where('role', 'student'), $supUser->fresh(), 'view')->pluck('users.id')->all()
        );
    }
}
