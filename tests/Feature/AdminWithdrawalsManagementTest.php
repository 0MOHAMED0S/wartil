<?php

namespace Tests\Feature;

use App\Models\Teacher;
use App\Models\Teacher_application;
use App\Models\TeacherCategory;
use App\Models\User;
use App\Models\WithdrawalRequest;
use App\Notifications\DynamicNotification;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminWithdrawalsManagementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow();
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

        Schema::create('teacher_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->decimal('egypt_rate', 8, 2)->default(100);
            $table->decimal('arab_rate', 8, 2)->default(125);
            $table->decimal('foreign_rate', 8, 2)->default(150);
            $table->timestamps();
        });

        Schema::create('teacher_applications', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');
            $table->string('gender')->default('male');
            $table->string('email')->unique();
            $table->string('phone')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->string('status')->default('approved');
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
            $table->boolean('is_online')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('withdrawal_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id');
            $table->decimal('amount', 10, 2);
            $table->unsignedInteger('minutes_deducted')->nullable();
            $table->string('account_number');
            $table->text('notes')->nullable();
            $table->string('status')->default('pending');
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

    private function createTeacher(
        string $name,
        string $email,
        float $balance,
        int $minutes,
        ?TeacherCategory $category = null,
        ?string $photoPath = null,
        ?string $appPhotoPath = null
    ): Teacher {
        $user = $this->createUser('teacher', $email, $name);
        $app = Teacher_application::create([
            'full_name' => $name,
            'email' => $email,
            'profile_photo_path' => $appPhotoPath ?? $photoPath,
            'status' => 'approved',
        ]);

        return Teacher::create([
            'user_id' => $user->id,
            'teacher_application_id' => $app->id,
            'category_id' => $category?->id,
            'salary' => 0, // Intentionally 0 to prove UI uses actual balance, NOT (minutes/60)*salary
            'balance' => $balance,
            'minutes' => $minutes,
            'profile_photo_path' => $photoPath,
        ]);
    }

    public function test_access_control_protects_admin_withdrawal_routes(): void
    {
        $this->get(route('admin.withdrawals.index'))->assertRedirect(route('admin.login'));
        $this->put(route('admin.withdrawals.update_status', ['id' => 1]), ['status' => 'approved'])
            ->assertRedirect(route('admin.login'));

        $student = $this->createUser('student', 'student@wartil.com', 'طالب');
        $this->actingAs($student)->get(route('admin.withdrawals.index'))->assertForbidden();
        $this->actingAs($student)->put(route('admin.withdrawals.update_status', ['id' => 1]), ['status' => 'approved'])
            ->assertForbidden();

        $teacher = $this->createTeacher('معلم', 'teacher@wartil.com', 100, 60);
        $this->actingAs($teacher->user)->get(route('admin.withdrawals.index'))->assertForbidden();
        $this->actingAs($teacher->user)->put(route('admin.withdrawals.update_status', ['id' => 1]), ['status' => 'approved'])
            ->assertForbidden();
    }

    public function test_accurate_egp_kpis_zero_dollar_regression_per_teacher_history_and_pagination(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 18, 16, 0, 0));

        $admin = $this->createUser('admin', 'admin@wartil.com', 'Admin');

        $cat1 = TeacherCategory::create([
            'name' => 'الفئة الأولى',
            'egypt_rate' => 100.00,
            'arab_rate' => 125.00,
            'foreign_rate' => 150.00,
        ]);
        $cat2 = TeacherCategory::create([
            'name' => 'الفئة الثانية',
            'egypt_rate' => 120.00,
            'arab_rate' => 150.00,
            'foreign_rate' => 180.00,
        ]);

        $t1 = $this->createTeacher('الشيخ أحمد', 't1@wartil.com', 450.50, 210, $cat1, 'teachers/t1.jpg');
        $t2 = $this->createTeacher('الشيخ يوسف', 't2@wartil.com', 300.00, 150, $cat2, 'https://cdn.wartil.com/t2.png');
        $tAppFallback = $this->createTeacher('الشيخ كريم', 't3@wartil.com', 150.00, 90, $cat1, null, 'teacher-applications/photos/t3.jpg');
        $tDeleted = $this->createTeacher('معلم محذوف سابقاً', 'del@wartil.com', 500.00, 300, $cat1, 'teachers/del.jpg');

        // Seed 18 withdrawal requests across pending, approved, rejected:
        // 1. Soft-deleted teacher: 2 approved (100 + 150 = 250)
        WithdrawalRequest::create(['teacher_id' => $tDeleted->id, 'amount' => 100.00, 'account_number' => '01000000001', 'status' => 'approved']);
        WithdrawalRequest::create(['teacher_id' => $tDeleted->id, 'amount' => 150.00, 'account_number' => '01000000002', 'status' => 'approved']);

        // 2. Teacher 1: 7 requests (4 approved: 4*200=800, 2 rejected: 2*75=150, 1 pending: 300)
        for ($i = 1; $i <= 4; $i++) {
            WithdrawalRequest::create(['teacher_id' => $t1->id, 'amount' => 200.00, 'account_number' => "0101111111{$i}", 'status' => 'approved']);
        }
        for ($i = 1; $i <= 2; $i++) {
            WithdrawalRequest::create(['teacher_id' => $t1->id, 'amount' => 75.00, 'account_number' => "0102222222{$i}", 'status' => 'rejected']);
        }
        $t1Latest = WithdrawalRequest::create(['teacher_id' => $t1->id, 'amount' => 300.00, 'account_number' => '01011119999', 'notes' => 'فودافون كاش', 'status' => 'pending']);

        // 3. Teacher 2: 7 requests (3 approved: 3*100=300, 2 rejected: 2*50=100, 2 pending: 2*125=250)
        for ($i = 1; $i <= 3; $i++) {
            WithdrawalRequest::create(['teacher_id' => $t2->id, 'amount' => 100.00, 'account_number' => "0111111111{$i}", 'status' => 'approved']);
        }
        for ($i = 1; $i <= 2; $i++) {
            WithdrawalRequest::create(['teacher_id' => $t2->id, 'amount' => 50.00, 'account_number' => "0112222222{$i}", 'status' => 'rejected']);
        }
        WithdrawalRequest::create(['teacher_id' => $t2->id, 'amount' => 125.00, 'account_number' => '01133333331', 'status' => 'pending']);
        $t2Latest = WithdrawalRequest::create(['teacher_id' => $t2->id, 'amount' => 125.00, 'account_number' => '01133333332', 'status' => 'pending']);

        // 4. Teacher 3 (app photo fallback) + soft-deleted pending request (newest IDs -> on page 1)
        $t3Latest = WithdrawalRequest::create(['teacher_id' => $tAppFallback->id, 'amount' => 250.00, 'account_number' => '01244444444', 'status' => 'pending']);
        $tDeletedLatest = WithdrawalRequest::create(['teacher_id' => $tDeleted->id, 'amount' => 50.00, 'account_number' => '01099999999', 'status' => 'pending']);

        // Soft-delete tDeleted AFTER creating requests
        $tDeleted->user->delete();
        $tDeleted->delete();

        // Request Page 1 (per_page=10)
        $page1 = $this->actingAs($admin)->get(route('admin.withdrawals.index', ['per_page' => 10]));
        $page1->assertOk()->assertViewIs('dashboard.withdrawals');

        // Verify exact EGP KPIs:
        // pending: 5 requests (300 + 125 + 125 + 250 + 50 = 850.00)
        // approved: 9 requests (250 + 800 + 300 = 1350.00)
        // rejected: 4 requests (150 + 100 = 250.00)
        // active teachers_current_balance: 450.50 + 300.00 + 150.00 = 900.50
        $stats = $page1->viewData('stats');
        $this->assertSame(5, $stats['pending_count']);
        $this->assertSame(850.0, $stats['pending_amount']);
        $this->assertSame(9, $stats['approved_count']);
        $this->assertSame(1350.0, $stats['approved_amount']);
        $this->assertSame(4, $stats['rejected_count']);
        $this->assertSame(250.0, $stats['rejected_amount']);
        $this->assertSame(18, $stats['total_requests']);
        $this->assertSame(900.5, $stats['teachers_current_balance']);

        // Pagination check
        $paginator = $page1->viewData('requests');
        $this->assertSame(18, $paginator->total());
        $this->assertCount(10, $paginator->items());
        $this->assertSame(2, $paginator->lastPage());
        $this->assertStringContainsString('per_page=10', (string) $paginator->nextPageUrl());

        $page2 = $this->actingAs($admin)->get(route('admin.withdrawals.index', ['per_page' => 10, 'page' => 2]));
        $page2->assertOk();
        $this->assertCount(8, $page2->viewData('requests')->items());

        // Verify per-teacher latest-5 history bug is FIXED (BOTH t1 and t2 have exact 5 items on page 1!)
        $payload = $page1->viewData('requestsPayload');
        $this->assertCount(5, $payload[$t1Latest->id]['teacher']['history']);
        $this->assertCount(5, $payload[$t2Latest->id]['teacher']['history']);
        $this->assertSame($t1Latest->id, $payload[$t1Latest->id]['teacher']['history'][0]['id']);
        $this->assertSame($t2Latest->id, $payload[$t2Latest->id]['teacher']['history'][0]['id']);

        // Verify actual teacher wallet balance (NOT legacy salary*minutes) & real photos
        $this->assertSame(450.5, $payload[$t1Latest->id]['teacher']['balance_raw']);
        $this->assertSame(210, $payload[$t1Latest->id]['teacher']['minutes']);
        $this->assertSame('الفئة الأولى', $payload[$t1Latest->id]['teacher']['category_name']);
        $this->assertSame(asset('storage/teachers/t1.jpg'), $payload[$t1Latest->id]['teacher']['photo_url']);
        $this->assertSame('https://cdn.wartil.com/t2.png', $payload[$t2Latest->id]['teacher']['photo_url']);
        $this->assertSame(asset('storage/teacher-applications/photos/t3.jpg'), $payload[$t3Latest->id]['teacher']['photo_url']);

        // Soft-deleted teacher safety
        $this->assertTrue($payload[$tDeletedLatest->id]['teacher']['is_deleted']);
        $this->assertSame('معلم محذوف', $payload[$tDeletedLatest->id]['teacher']['name']);
        $this->assertNull($payload[$tDeletedLatest->id]['teacher']['photo_url']);

        // EGP formatting & zero dollar-sign / zero duplicated-modal / zero native confirm() regressions
        $html = $page1->getContent();
        $this->assertStringContainsString('1,350.00', $html);
        $this->assertStringContainsString('ج.م', $html);
        $this->assertSame(0, preg_match('/\$\s*[0-9]/', $html), 'Found legacy $ currency sign in rendered HTML!');
        $this->assertStringNotContainsString('teacherInfoModal', $html);
        $this->assertStringNotContainsString('processModal', $html);
        $this->assertStringNotContainsString('return confirm(', $html);
    }

    public function test_server_side_filters_for_status_dates_and_search(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 18, 16, 0, 0));

        $admin = $this->createUser('admin', 'admin@wartil.com', 'Admin');
        $t1 = $this->createTeacher('الشيخ طارق', 'tariq@wartil.com', 200, 120);
        $t2 = $this->createTeacher('الشيخ خالد', 'khaled@wartil.com', 300, 180);

        $rPending = WithdrawalRequest::create([
            'teacher_id' => $t1->id,
            'amount' => 150.00,
            'account_number' => '02099887766',
            'notes' => 'تحويل إنستاباي',
            'status' => 'pending',
        ]);
        $rPending->forceFill([
            'created_at' => Carbon::create(2026, 12, 18, 12, 0, 0),
            'updated_at' => Carbon::create(2026, 12, 18, 12, 0, 0),
        ])->save();

        $rApproved = WithdrawalRequest::create([
            'teacher_id' => $t2->id,
            'amount' => 250.00,
            'account_number' => '05544332299',
            'notes' => 'حساب بنكي',
            'status' => 'approved',
        ]);
        $rApproved->forceFill([
            'created_at' => Carbon::create(2026, 12, 10, 12, 0, 0),
            'updated_at' => Carbon::create(2026, 12, 10, 12, 0, 0),
        ])->save();

        $rRejected = WithdrawalRequest::create([
            'teacher_id' => $t1->id,
            'amount' => 90.00,
            'account_number' => '02077665544',
            'notes' => 'مرفوض لخطأ الرقم',
            'status' => 'rejected',
        ]);
        $rRejected->forceFill([
            'created_at' => Carbon::create(2026, 11, 5, 12, 0, 0),
            'updated_at' => Carbon::create(2026, 11, 5, 12, 0, 0),
        ])->save();

        $fetchIds = function (array $params) use ($admin): array {
            $res = $this->actingAs($admin)->get(route('admin.withdrawals.index', $params))->assertOk();

            return $res->viewData('requests')->getCollection()->pluck('id')->all();
        };

        // Status filter
        $this->assertSame([$rPending->id], $fetchIds(['status' => 'pending']));
        $this->assertSame([$rApproved->id], $fetchIds(['status' => 'approved']));
        $this->assertSame([$rRejected->id], $fetchIds(['status' => 'rejected']));

        // Date range filter
        $this->assertSame([$rApproved->id], $fetchIds(['from_date' => '2026-12-08', 'to_date' => '2026-12-12']));

        // Search filter: #REQ-00001, teacher name, teacher email (no OR leakage!), account number, notes
        $reqCode = '#REQ-'.str_pad((string) $rPending->id, 5, '0', STR_PAD_LEFT);
        $this->assertSame([$rPending->id], $fetchIds(['search' => $reqCode]));
        $this->assertSame([$rApproved->id], $fetchIds(['search' => 'الشيخ خالد']));
        $this->assertSame([$rApproved->id], $fetchIds(['search' => 'khaled@wartil.com']));
        $this->assertSame([$rApproved->id], $fetchIds(['search' => '05544332299']));
        $this->assertSame([$rPending->id], $fetchIds(['search' => 'إنستاباي']));
    }

    public function test_update_status_approve_reject_double_process_validation_404_and_soft_deleted_teacher(): void
    {
        $admin = $this->createUser('admin', 'admin@wartil.com', 'Admin');
        $cat = TeacherCategory::create([
            'name' => 'الفئة الأولى',
            'egypt_rate' => 100.00,
            'arab_rate' => 125.00,
            'foreign_rate' => 150.00,
        ]);

        $teacher = $this->createTeacher('الشيخ علي', 'ali@wartil.com', 200.00, 120, $cat);
        $softDeletedTeacher = $this->createTeacher('معلم مغادر', 'left@wartil.com', 50.00, 30, $cat);

        // 1. Approve pending request -> balance & minutes untouched, notification sent
        $reqApprove = WithdrawalRequest::create([
            'teacher_id' => $teacher->id,
            'amount' => 100.00,
            'minutes_deducted' => 60,
            'account_number' => '01012345678',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.withdrawals.update_status', ['id' => $reqApprove->id]), ['status' => 'approved'])
            ->assertRedirect()
            ->assertSessionHas('success', 'تمت الموافقة على الطلب بنجاح.');

        $this->assertSame('approved', $reqApprove->fresh()->status);
        $this->assertEquals(200.00, (float) $teacher->fresh()->balance);
        $this->assertSame(120, (int) $teacher->fresh()->minutes);
        Notification::assertSentTo($teacher->user, DynamicNotification::class, fn (DynamicNotification $n) => $n->type === 'withdrawal_approved');

        // Double-process guard on already approved request -> blocked, zero mutation
        $this->actingAs($admin)
            ->put(route('admin.withdrawals.update_status', ['id' => $reqApprove->id]), ['status' => 'rejected'])
            ->assertRedirect()
            ->assertSessionHas('error', 'تمت معالجة هذا الطلب مسبقاً.');

        $this->assertSame('approved', $reqApprove->fresh()->status);
        $this->assertEquals(200.00, (float) $teacher->fresh()->balance);
        $this->assertSame(120, (int) $teacher->fresh()->minutes);

        // 2. Reject pending request -> exact amount AND exact minutes refunded, notification sent
        $reqReject = WithdrawalRequest::create([
            'teacher_id' => $teacher->id,
            'amount' => 75.50,
            'minutes_deducted' => 45,
            'account_number' => '01012345678',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.withdrawals.update_status', ['id' => $reqReject->id]), ['status' => 'rejected'])
            ->assertRedirect()
            ->assertSessionHas('success', 'تم رفض الطلب وإرجاع الرصيد لمحفظة المعلم.');

        $this->assertSame('rejected', $reqReject->fresh()->status);
        $this->assertEquals(275.50, (float) $teacher->fresh()->balance);
        $this->assertSame(165, (int) $teacher->fresh()->minutes);
        Notification::assertSentTo($teacher->user, DynamicNotification::class, fn (DynamicNotification $n) => $n->type === 'withdrawal_rejected');

        // Double-reject guard -> ZERO duplicate refund!
        $this->actingAs($admin)
            ->put(route('admin.withdrawals.update_status', ['id' => $reqReject->id]), ['status' => 'rejected'])
            ->assertRedirect()
            ->assertSessionHas('error', 'تمت معالجة هذا الطلب مسبقاً.');

        $this->assertEquals(275.50, (float) $teacher->fresh()->balance);
        $this->assertSame(165, (int) $teacher->fresh()->minutes);

        // 3. Validation error on invalid status & 404 on non-existent ID
        $this->actingAs($admin)
            ->put(route('admin.withdrawals.update_status', ['id' => $reqReject->id]), ['status' => 'invalid'])
            ->assertSessionHasErrors(['status']);

        $this->actingAs($admin)
            ->put(route('admin.withdrawals.update_status', ['id' => 999999]), ['status' => 'approved'])
            ->assertNotFound();

        // 4. Rejecting a soft-deleted teacher's pending request refunds safely without crashing
        $reqSoftDeleted = WithdrawalRequest::create([
            'teacher_id' => $softDeletedTeacher->id,
            'amount' => 100.00,
            'minutes_deducted' => 60,
            'account_number' => '01088887777',
            'status' => 'pending',
        ]);

        $softDeletedUser = $softDeletedTeacher->user;
        $softDeletedUser->delete();
        $softDeletedTeacher->delete();

        $this->actingAs($admin)
            ->put(route('admin.withdrawals.update_status', ['id' => $reqSoftDeleted->id]), ['status' => 'rejected'])
            ->assertRedirect()
            ->assertSessionHas('success', 'تم رفض الطلب وإرجاع الرصيد لمحفظة المعلم.');

        $this->assertSame('rejected', $reqSoftDeleted->fresh()->status);
        $this->assertEquals(150.00, (float) Teacher::withTrashed()->findOrFail($softDeletedTeacher->id)->balance);
        $this->assertSame(90, (int) Teacher::withTrashed()->findOrFail($softDeletedTeacher->id)->minutes);
        Notification::assertNotSentTo($softDeletedUser, DynamicNotification::class);
    }
}

