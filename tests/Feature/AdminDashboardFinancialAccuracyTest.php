<?php

namespace Tests\Feature;

use App\Models\CallSession;
use App\Models\GiftCard;
use App\Models\Order;
use App\Models\Package;
use App\Models\SlotBooking;
use App\Models\Teacher;
use App\Models\Teacher_application;
use App\Models\TeacherSlot;
use App\Models\User;
use App\Models\WithdrawalRequest;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminDashboardFinancialAccuracyTest extends TestCase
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

        Schema::create('teacher_applications', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');
            $table->string('gender')->default('male');
            $table->string('email')->unique();
            $table->string('phone')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->string('status')->default('pending');
            $table->timestamps();
        });

        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('teacher_application_id')->nullable();
            $table->foreignId('category_id')->nullable();
            $table->decimal('salary', 8, 2)->default(100);
            $table->decimal('balance', 10, 2)->default(0);
            $table->string('profile_photo_path')->nullable();
            $table->integer('minutes')->default(0);
            $table->boolean('is_online')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->decimal('egypt_price', 8, 2)->default(100);
            $table->decimal('arab_price', 8, 2)->default(150);
            $table->decimal('foreign_price', 8, 2)->default(200);
            $table->unsignedInteger('base_minutes')->default(60);
            $table->unsignedInteger('bonus_minutes')->default(0);
            $table->unsignedInteger('validity_days')->default(30);
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('gift_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sender_id');
            $table->foreignId('package_id')->nullable();
            $table->integer('minutes')->default(60);
            $table->decimal('price', 8, 2)->default(0);
            $table->string('recipient_name')->default('Recipient');
            $table->string('occasion')->default('Gift');
            $table->text('message')->nullable();
            $table->string('coupon_code')->nullable();
            $table->string('transaction_id')->nullable();
            $table->string('payment_status')->default('pending');
            $table->string('status')->default('active');
            $table->foreignId('claimed_by_user_id')->nullable();
            $table->timestamp('claimed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('package_id');
            $table->foreignId('country_id')->nullable();
            $table->decimal('amount', 15, 2);
            $table->string('currency', 10)->default('EGP');
            $table->string('paymob_order_id')->nullable();
            $table->string('transaction_id')->nullable();
            $table->foreignId('coupon_id')->nullable();
            $table->string('status')->default('pending');
            $table->boolean('is_gift')->default(false);
            $table->foreignId('gift_card_id')->nullable();
            $table->timestamps();
        });

        Schema::create('withdrawal_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id');
            $table->decimal('amount', 10, 2);
            $table->unsignedInteger('minutes_deducted')->nullable();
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
            $table->string('status')->default('initiated');
            $table->timestamps();
        });

        Schema::create('teacher_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id');
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');
            $table->boolean('is_booked')->default(false);
            $table->timestamps();
        });

        Schema::create('slot_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('teacher_slot_id');
            $table->integer('deducted_minutes')->default(30);
            $table->string('status')->default('scheduled');
            $table->string('channel_name')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->integer('actual_duration')->default(0);
            $table->string('student_region')->nullable();
            $table->decimal('teacher_earnings', 10, 2)->default(0);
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

    public function test_admin_dashboard_access_control_and_empty_state_rendering(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 18, 14, 0, 0));

        // 1. Guest redirected to admin login
        $this->get('/admin/dashboard')->assertRedirect(route('admin.login'));

        // 2. Non-admin forbidden
        $student = $this->createUser('student', 'student@example.com', 'Normal Student');
        $this->actingAs($student)->get('/admin/dashboard')->assertForbidden();

        // 3. Admin gets 200 with clean empty states & zeroed metrics
        $admin = $this->createUser('admin', 'admin@example.com', 'Main Admin');
        $response = $this->actingAs($admin)->get('/admin/dashboard');

        $response
            ->assertOk()
            ->assertViewIs('dashboard.index')
            ->assertViewHasAll([
                'stats',
                'chartData',
                'recent_pending_withdrawals',
                'recent_pending_applications',
                'recent_paid_orders',
            ])
            ->assertSee('لا توجد طلبات سحب معلقة حالياً')
            ->assertSee('لا توجد طلبات توظيف معلقة حالياً')
            ->assertSee('لا توجد عمليات شراء مدفوعة حتى الآن');

        $stats = $response->viewData('stats');
        $this->assertSame(0.0, $stats['total_revenue']);
        $this->assertSame(0.0, $stats['net_platform_revenue']);
        $this->assertSame(0.0, $stats['net_cash_balance']);
        $this->assertSame(0.0, $stats['total_teacher_liabilities']);
        $this->assertSame(0.0, $stats['total_teacher_earnings']);
        $this->assertSame(0, $stats['live_calls']);
        $this->assertSame(0, $stats['scheduled_bookings']);

        $chartData = $response->viewData('chartData');
        $this->assertCount(7, $chartData['dates']);
        $this->assertCount(7, $chartData['labels']);
        $this->assertSame([0.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0], $chartData['revenue']);
        $this->assertSame([0, 0, 0, 0, 0, 0, 0], $chartData['sessions']);
    }

    public function test_admin_dashboard_financial_reconciliation_zero_double_counting_and_operational_accuracy(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 18, 14, 0, 0));

        $admin = $this->createUser('admin', 'admin@wartil.com', 'Executive Admin');
        $student1 = $this->createUser('student', 's1@wartil.com', 'Student One');
        $student2 = $this->createUser('student', 's2@wartil.com', 'Student Two');

        $teacherUser1 = $this->createUser('teacher', 't1@wartil.com', 'Sheikh One');
        $teacherUser2 = $this->createUser('teacher', 't2@wartil.com', 'Sheikh Two');

        $teacher1 = Teacher::create([
            'user_id' => $teacherUser1->id,
            'salary' => 100,
            'balance' => 320.50,
            'minutes' => 120,
            'is_online' => true,
        ]);

        $teacher2 = Teacher::create([
            'user_id' => $teacherUser2->id,
            'salary' => 100,
            'balance' => 179.50,
            'minutes' => 60,
            'is_online' => false,
        ]);

        // Applications: 2 pending + 1 approved + 1 rejected
        Teacher_application::create([
            'full_name' => 'Applicant Pending A',
            'email' => 'appa@wartil.com',
            'phone' => '01011111111',
            'status' => 'pending',
        ]);
        Teacher_application::create([
            'full_name' => 'Applicant Pending B',
            'email' => 'appb@wartil.com',
            'phone' => '01022222222',
            'status' => 'pending',
        ]);
        Teacher_application::create([
            'full_name' => 'Applicant Approved',
            'email' => 'appc@wartil.com',
            'phone' => '01033333333',
            'status' => 'approved',
        ]);

        $activePkg = Package::create(['name' => 'باقة بشائر', 'status' => 'active']);
        Package::create(['name' => 'باقة معطلة', 'status' => 'inactive']);

        // --- Orders & Gift Cards ---
        // Paid Order 1 (Today): 400.50
        $order1 = Order::create([
            'user_id' => $student1->id,
            'package_id' => $activePkg->id,
            'amount' => 400.50,
            'currency' => 'EGP',
            'status' => 'paid',
        ]);
        $order1->forceFill(['created_at' => Carbon::create(2026, 12, 18, 9, 0, 0)])->save();

        // Paid Order 2 (This Month, 3 days ago: 2026-12-15): 600.25
        $order2 = Order::create([
            'user_id' => $student2->id,
            'package_id' => $activePkg->id,
            'amount' => 600.25,
            'currency' => 'EGP',
            'status' => 'paid',
        ]);
        $order2->forceFill(['created_at' => Carbon::create(2026, 12, 15, 11, 0, 0)])->save();

        // Paid Order 3 (Previous Month: 2026-11-20): 1000.00
        $order3 = Order::create([
            'user_id' => $student1->id,
            'package_id' => $activePkg->id,
            'amount' => 1000.00,
            'currency' => 'EGP',
            'status' => 'paid',
        ]);
        $order3->forceFill(['created_at' => Carbon::create(2026, 11, 20, 12, 0, 0)])->save();

        // Unpaid / Failed Orders (MUST BE EXCLUDED)
        Order::create([
            'user_id' => $student1->id,
            'package_id' => $activePkg->id,
            'amount' => 999.00,
            'currency' => 'EGP',
            'status' => 'pending',
        ]);
        Order::create([
            'user_id' => $student2->id,
            'package_id' => $activePkg->id,
            'amount' => 888.00,
            'currency' => 'EGP',
            'status' => 'failed',
        ]);

        // Paid GiftCard 1 WITH linked Paid Order (exact GiftController::buyGift flow => ZERO DOUBLE COUNTING!)
        $linkedGift = GiftCard::create([
            'sender_id' => $student1->id,
            'package_id' => $activePkg->id,
            'minutes' => 60,
            'price' => 250.00,
            'payment_status' => 'paid',
            'status' => 'active',
        ]);
        $linkedGift->forceFill(['created_at' => Carbon::create(2026, 12, 18, 10, 0, 0)])->save();

        $linkedGiftOrder = Order::create([
            'user_id' => $student1->id,
            'package_id' => $activePkg->id,
            'amount' => 250.00,
            'currency' => 'EGP',
            'status' => 'paid',
            'is_gift' => true,
            'gift_card_id' => $linkedGift->id,
        ]);
        $linkedGiftOrder->forceFill(['created_at' => Carbon::create(2026, 12, 18, 10, 0, 0)])->save();

        // Paid GiftCard 2 WITHOUT linked Order (standalone legacy gift => counted once in total/monthly/chart)
        $standaloneGift = GiftCard::create([
            'sender_id' => $student2->id,
            'package_id' => $activePkg->id,
            'minutes' => 60,
            'price' => 150.00,
            'payment_status' => 'paid',
            'status' => 'active',
        ]);
        $standaloneGift->forceFill(['created_at' => Carbon::create(2026, 12, 16, 13, 0, 0)])->save();

        // Unpaid GiftCard (MUST BE EXCLUDED)
        GiftCard::create([
            'sender_id' => $student1->id,
            'package_id' => $activePkg->id,
            'minutes' => 60,
            'price' => 500.00,
            'payment_status' => 'pending',
            'status' => 'active',
        ]);

        // --- Withdrawals (Approved, Pending, Rejected) ---
        WithdrawalRequest::create([
            'teacher_id' => $teacher1->id,
            'amount' => 450.25,
            'account_number' => '01099990001',
            'status' => 'approved',
        ]);
        WithdrawalRequest::create([
            'teacher_id' => $teacher2->id,
            'amount' => 149.75,
            'account_number' => '01099990002',
            'status' => 'approved',
        ]);
        WithdrawalRequest::create([
            'teacher_id' => $teacher1->id,
            'amount' => 200.50,
            'account_number' => '01012345678',
            'status' => 'pending',
        ]);
        // Rejected withdrawal MUST BE STRICTLY EXCLUDED
        WithdrawalRequest::create([
            'teacher_id' => $teacher2->id,
            'amount' => 350.00,
            'account_number' => '01099990003',
            'status' => 'rejected',
        ]);

        // --- Calls & Booked Slots ---
        // Live instant call
        CallSession::create([
            'student_id' => $student1->id,
            'teacher_id' => $teacher1->id,
            'channel_name' => 'live_instant_1',
            'started_at' => Carbon::create(2026, 12, 18, 13, 55, 0),
            'status' => 'ongoing',
        ]);
        // Ended instant call today (teacher_earnings = 800.50)
        CallSession::create([
            'student_id' => $student1->id,
            'teacher_id' => $teacher1->id,
            'channel_name' => 'ended_instant_today',
            'started_at' => Carbon::create(2026, 12, 18, 10, 30, 0),
            'ended_at' => Carbon::create(2026, 12, 18, 11, 0, 0),
            'duration_minutes' => 30,
            'teacher_earnings' => 800.50,
            'status' => 'ended',
        ]);
        // Ended instant call 20 days ago (teacher_earnings = 100.00; outside 7-day chart)
        CallSession::create([
            'student_id' => $student2->id,
            'teacher_id' => $teacher2->id,
            'channel_name' => 'ended_instant_old',
            'started_at' => Carbon::create(2026, 11, 28, 10, 0, 0),
            'ended_at' => Carbon::create(2026, 11, 28, 10, 30, 0),
            'duration_minutes' => 30,
            'teacher_earnings' => 100.00,
            'status' => 'ended',
        ]);

        // Ongoing active slot booking (Today 13:45 - 14:15 => LIVE)
        $liveSlot = TeacherSlot::create([
            'teacher_id' => $teacher1->id,
            'date' => '2026-12-18',
            'start_time' => '13:45:00',
            'end_time' => '14:15:00',
            'is_booked' => true,
        ]);
        SlotBooking::create([
            'user_id' => $student2->id,
            'teacher_slot_id' => $liveSlot->id,
            'status' => 'ongoing',
        ]);

        // Stale ongoing booking from yesterday (EXCLUDED from live_calls!)
        $staleOngoingSlot = TeacherSlot::create([
            'teacher_id' => $teacher2->id,
            'date' => '2026-12-17',
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'is_booked' => true,
        ]);
        SlotBooking::create([
            'user_id' => $student1->id,
            'teacher_slot_id' => $staleOngoingSlot->id,
            'status' => 'ongoing',
        ]);

        // Upcoming scheduled slot tomorrow (COUNTED)
        $futureSlot1 = TeacherSlot::create([
            'teacher_id' => $teacher1->id,
            'date' => '2026-12-19',
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'is_booked' => true,
        ]);
        SlotBooking::create([
            'user_id' => $student1->id,
            'teacher_slot_id' => $futureSlot1->id,
            'status' => 'scheduled',
        ]);

        // Upcoming scheduled slot later today 15:00 - 15:30 (COUNTED)
        $futureSlot2 = TeacherSlot::create([
            'teacher_id' => $teacher2->id,
            'date' => '2026-12-18',
            'start_time' => '15:00:00',
            'end_time' => '15:30:00',
            'is_booked' => true,
        ]);
        SlotBooking::create([
            'user_id' => $student2->id,
            'teacher_slot_id' => $futureSlot2->id,
            'status' => 'scheduled',
        ]);

        // Stale past scheduled slot earlier today 12:00 - 12:30 (EXCLUDED from scheduled_bookings!)
        $staleScheduledSlot = TeacherSlot::create([
            'teacher_id' => $teacher1->id,
            'date' => '2026-12-18',
            'start_time' => '12:00:00',
            'end_time' => '12:30:00',
            'is_booked' => true,
        ]);
        SlotBooking::create([
            'user_id' => $student1->id,
            'teacher_slot_id' => $staleScheduledSlot->id,
            'status' => 'scheduled',
        ]);

        // Completed slot booking today (teacher_earnings = 400.00)
        $completedSlot = TeacherSlot::create([
            'teacher_id' => $teacher2->id,
            'date' => '2026-12-18',
            'start_time' => '12:00:00',
            'end_time' => '12:30:00',
            'is_booked' => true,
        ]);
        SlotBooking::create([
            'user_id' => $student2->id,
            'teacher_slot_id' => $completedSlot->id,
            'status' => 'completed',
            'started_at' => Carbon::create(2026, 12, 18, 12, 0, 0),
            'ended_at' => Carbon::create(2026, 12, 18, 12, 30, 0),
            'teacher_earnings' => 400.00,
        ]);

        // --- Request Executive Dashboard ---
        $response = $this->actingAs($admin)->get('/admin/dashboard');
        $response->assertOk();

        $stats = $response->viewData('stats');
        $chartData = $response->viewData('chartData');

        // 1. Exact Revenue & Zero Double-Counting Assertions
        $this->assertSame(2250.75, $stats['orders_revenue']);
        $this->assertSame(400.00, $stats['gifts_revenue']);
        $this->assertSame(2400.75, $stats['total_revenue']); // 2250.75 + 150.00 standalone (250.00 NOT doubled!)
        $this->assertSame(1400.75, $stats['monthly_revenue']); // 400.50 + 600.25 + 250.00 + 150.00
        $this->assertSame(650.50, $stats['today_revenue']); // 400.50 + 250.00
        $this->assertSame(4, $stats['total_orders']);
        $this->assertSame(2, $stats['total_gifts']);

        // 2. Exact Withdrawals, Teacher Liabilities, Earnings, Net Profit & Cash Balance Assertions
        $this->assertSame(600.00, $stats['approved_withdrawals_amount']);
        $this->assertSame(2, $stats['approved_withdrawals_count']);
        $this->assertSame(200.50, $stats['pending_withdrawals_amount']);
        $this->assertSame(1, $stats['pending_withdrawals']);
        $this->assertSame(500.00, $stats['teachers_current_balance']);
        $this->assertSame(700.50, $stats['total_teacher_liabilities']); // 500.00 + 200.50
        $this->assertSame(1300.50, $stats['total_teacher_earnings']); // 600.00 + 200.50 + 500.00
        $this->assertSame(1300.50, $stats['session_recorded_teacher_earnings']); // 800.50 + 100.00 + 400.00
        $this->assertSame(1100.25, $stats['net_platform_revenue']); // 2400.75 - 1300.50
        $this->assertSame(1800.75, $stats['net_cash_balance']); // 2400.75 - 600.00

        // Accounting Reconciliation Identity: Net Cash - Teacher Liabilities == Net Platform Profit
        $this->assertSame(
            $stats['net_platform_revenue'],
            round($stats['net_cash_balance'] - $stats['total_teacher_liabilities'], 2)
        );

        // 3. Live Operations, Bookings & Users Assertions
        $this->assertSame(1, $stats['live_instant_calls']);
        $this->assertSame(1, $stats['live_booked_sessions']);
        $this->assertSame(2, $stats['live_calls']);
        $this->assertSame(3, $stats['total_calls']);
        $this->assertSame(1, $stats['completed_bookings']);
        $this->assertSame(2, $stats['scheduled_bookings']);
        $this->assertSame(1, $stats['online_teachers']);
        $this->assertSame(2, $stats['total_teachers']);
        $this->assertSame(2, $stats['total_students']);
        $this->assertSame(2, $stats['pending_applications']);
        $this->assertSame(1, $stats['active_packages']);

        // 4. Last 7 Days Chart Data Assertions (2026-12-12 -> 2026-12-18)
        $this->assertSame([
            '2026-12-12',
            '2026-12-13',
            '2026-12-14',
            '2026-12-15',
            '2026-12-16',
            '2026-12-17',
            '2026-12-18',
        ], $chartData['dates']);
        $this->assertSame([0.0, 0.0, 0.0, 600.25, 150.0, 0.0, 650.5], $chartData['revenue']);
        $this->assertSame([0, 0, 0, 0, 0, 0, 1], $chartData['instant_calls']);
        $this->assertSame([0, 0, 0, 0, 0, 0, 1], $chartData['booked_sessions']);
        $this->assertSame([0, 0, 0, 0, 0, 0, 2], $chartData['sessions']);

        // 5. Actionable Feeds Assertions (eager-loaded, filtered, capped)
        $this->assertCount(1, $response->viewData('recent_pending_withdrawals'));
        $this->assertCount(2, $response->viewData('recent_pending_applications'));
        $this->assertCount(4, $response->viewData('recent_paid_orders'));

        // 6. Rendered Executive View contains verified figures & feeds
        $response
            ->assertSee('2,400.75')
            ->assertSee('1,100.25')
            ->assertSee('1,800.75')
            ->assertSee('700.50')
            ->assertSee('600.00')
            ->assertSee('200.50')
            ->assertSee('01012345678')
            ->assertSee('Applicant Pending A')
            ->assertSee('Student One');
    }
}

