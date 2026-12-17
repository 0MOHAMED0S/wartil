<?php

namespace Tests\Feature;

use App\Events\WithdrawalCancelled;
use App\Events\WithdrawalRequested;
use App\Models\CallSession;
use App\Models\SlotBooking;
use App\Models\Teacher;
use App\Models\TeacherCategory;
use App\Models\TeacherSlot;
use App\Models\User;
use App\Models\WithdrawalRequest;
use App\Notifications\DynamicNotification;
use Carbon\Carbon;
use Illuminate\Broadcasting\Broadcasters\Broadcaster;
use Illuminate\Contracts\Notifications\Dispatcher as NotificationDispatcher;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

class TeacherWalletAndWithdrawalLifecycleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->configureInMemorySqlite();
        $this->createSchema();

        Event::fake([
            WithdrawalRequested::class,
            WithdrawalCancelled::class,
        ]);
        Notification::fake();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function configureInMemorySqlite(): void
    {
        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => false,
        ]);

        DB::purge('sqlite');
        DB::reconnect('sqlite');
    }

    private function createSchema(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('role')->default('student');
            $table->boolean('privacy_agree')->default(true);
            $table->softDeletes();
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

        Schema::create('teacher_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->decimal('egypt_rate', 10, 2)->default(100);
            $table->decimal('arab_rate', 10, 2)->default(125);
            $table->decimal('foreign_rate', 10, 2)->default(150);
            $table->timestamps();
        });

        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('teacher_application_id')->nullable();
            $table->unsignedBigInteger('category_id')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->decimal('salary', 10, 2)->default(0);
            $table->decimal('balance', 10, 2)->default(0);
            $table->integer('minutes')->default(0);
            $table->boolean('is_online')->default(true);
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('withdrawal_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('teacher_id');
            $table->decimal('amount', 10, 2);
            $table->unsignedInteger('minutes_deducted')->nullable();
            $table->string('account_number');
            $table->text('notes')->nullable();
            $table->string('status')->default('pending');
            $table->timestamps();
        });

        Schema::create('call_sessions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('teacher_id');
            $table->string('channel_name')->nullable();
            $table->string('status')->default('ended');
            $table->integer('duration_minutes')->default(0);
            $table->string('student_region')->nullable();
            $table->decimal('teacher_earnings', 10, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('teacher_slots', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('teacher_id');
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');
            $table->boolean('is_booked')->default(true);
            $table->timestamps();
        });

        Schema::create('slot_bookings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('teacher_slot_id');
            $table->integer('deducted_minutes')->default(30);
            $table->string('status')->default('completed');
            $table->integer('actual_duration')->default(0);
            $table->string('student_region')->nullable();
            $table->decimal('teacher_earnings', 10, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('ratings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('teacher_id');
            $table->unsignedTinyInteger('rating')->default(5);
            $table->morphs('rateable');
            $table->timestamps();
        });
    }

    private function createAdmin(string $name = 'المدير العام'): User
    {
        return User::create([
            'name' => $name,
            'email' => 'admin_'.uniqid().'@wartil.test',
            'password' => Hash::make('Secret1234'),
            'role' => 'admin',
        ]);
    }

    private function createTeacherPair(
        float $balance = 187.50,
        int $minutes = 90,
        float $egyptRate = 100.00,
        float $arabRate = 125.00,
        float $foreignRate = 150.00,
        string $name = 'الشيخ أحمد'
    ): array {
        $category = TeacherCategory::create([
            'name' => 'الفئة الأولى '.uniqid(),
            'egypt_rate' => $egyptRate,
            'arab_rate' => $arabRate,
            'foreign_rate' => $foreignRate,
        ]);

        $user = User::create([
            'name' => $name,
            'email' => 'teacher_'.uniqid().'@wartil.test',
            'password' => Hash::make('Secret1234'),
            'role' => 'teacher',
        ]);

        $teacher = Teacher::create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'balance' => $balance,
            'minutes' => $minutes,
            'is_online' => true,
        ]);

        return [$user, $teacher];
    }

    public function test_scenario_1_wallet_summary_and_tiered_earnings_report(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-20 12:00:00'));

        [$teacherUser, $teacher] = $this->createTeacherPair(375.00, 180);

        // Private calls across all 3 regions (plus 1 cancelled call that must be ignored)
        CallSession::create([
            'student_id' => 101,
            'teacher_id' => $teacher->id,
            'channel_name' => 'call_eg_1',
            'status' => 'ended',
            'duration_minutes' => 30,
            'student_region' => 'egypt',
            'teacher_earnings' => 50.00,
        ]);
        CallSession::create([
            'student_id' => 102,
            'teacher_id' => $teacher->id,
            'channel_name' => 'call_sa_1',
            'status' => 'ended',
            'duration_minutes' => 30,
            'student_region' => 'arab',
            'teacher_earnings' => 62.50,
        ]);
        CallSession::create([
            'student_id' => 103,
            'teacher_id' => $teacher->id,
            'channel_name' => 'call_us_1',
            'status' => 'ended',
            'duration_minutes' => 30,
            'student_region' => 'foreign',
            'teacher_earnings' => 75.00,
        ]);
        CallSession::create([
            'student_id' => 104,
            'teacher_id' => $teacher->id,
            'channel_name' => 'call_cancelled',
            'status' => 'cancelled',
            'duration_minutes' => 99,
            'student_region' => 'egypt',
            'teacher_earnings' => 999.00,
        ]);

        // Completed slot bookings across all 3 regions (plus 1 cancelled booking ignored)
        $slot = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => '2026-12-20',
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'is_booked' => true,
        ]);
        foreach ([
            ['egypt', 50.00],
            ['arab', 62.50],
            ['foreign', 75.00],
        ] as [$region, $earnings]) {
            SlotBooking::create([
                'user_id' => 201,
                'teacher_slot_id' => $slot->id,
                'status' => 'completed',
                'actual_duration' => 30,
                'student_region' => $region,
                'teacher_earnings' => $earnings,
            ]);
        }
        SlotBooking::create([
            'user_id' => 202,
            'teacher_slot_id' => $slot->id,
            'status' => 'cancelled',
            'actual_duration' => 30,
            'student_region' => 'egypt',
            'teacher_earnings' => 500.00,
        ]);

        // 6 historical withdrawals -> getWallet must return ONLY newest 5
        for ($i = 1; $i <= 6; $i++) {
            Carbon::setTestNow(Carbon::parse('2026-12-20 12:00:00')->addMinutes($i));
            WithdrawalRequest::create([
                'teacher_id' => $teacher->id,
                'amount' => $i * 10,
                'account_number' => "0100000000{$i}",
                'status' => 'approved',
            ]);
        }

        Sanctum::actingAs($teacherUser);

        $walletRes = $this->getJson('/api/teacher/wallet');
        $walletRes->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'wallet' => ['total_minutes', 'hourly_rate', 'current_balance', 'currency'],
                    'recent_withdrawals',
                ],
            ])
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.wallet.total_minutes', 180)
            ->assertJsonPath('data.wallet.hourly_rate', 100)
            ->assertJsonPath('data.wallet.current_balance', 375)
            ->assertJsonPath('data.wallet.currency', 'EGP')
            ->assertJsonCount(5, 'data.recent_withdrawals')
            ->assertJsonPath('data.recent_withdrawals.0.amount', 60)
            ->assertJsonPath('data.recent_withdrawals.4.amount', 20);

        $reportRes = $this->getJson('/api/teacher/wallet/earnings-report');
        $reportRes->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.report.egypt.total_minutes', 60)
            ->assertJsonPath('data.report.egypt.total_earnings', 100)
            ->assertJsonPath('data.report.arab.total_minutes', 60)
            ->assertJsonPath('data.report.arab.total_earnings', 125)
            ->assertJsonPath('data.report.foreign.total_minutes', 60)
            ->assertJsonPath('data.report.foreign.total_earnings', 150)
            ->assertJsonPath('data.grand_total_minutes', 180)
            ->assertJsonPath('data.grand_total_earnings', 375);
    }

    public function test_scenario_2_request_withdrawal_validation_insufficient_decimal_and_full_balance(): void
    {
        $admin = $this->createAdmin();
        [$teacherUser, $teacher] = $this->createTeacherPair(187.50, 90, 100.00);

        Sanctum::actingAs($teacherUser);

        // 1. Validation failures -> 422
        $this->postJson('/api/teacher/wallet/withdraw', [
            'amount' => 0,
            'account_number' => '123',
        ])->assertStatus(422)->assertJsonValidationErrors(['amount', 'account_number']);

        $this->postJson('/api/teacher/wallet/withdraw', [
            'amount' => -10,
            'account_number' => '01012345678',
        ])->assertStatus(422)->assertJsonValidationErrors(['amount']);

        // 2. Insufficient balance -> 400 with exact current_balance, DB untouched
        $this->postJson('/api/teacher/wallet/withdraw', [
            'amount' => 200,
            'account_number' => '01012345678',
        ])
            ->assertStatus(400)
            ->assertJsonPath('status', false)
            ->assertJsonPath('current_balance', 187.5);

        $this->assertEquals(187.50, (float) $teacher->fresh()->balance);
        $this->assertSame(90, (int) $teacher->fresh()->minutes);
        $this->assertSame(0, WithdrawalRequest::count());

        // 3. Valid decimal partial withdrawal (62.50 EGP -> 38 mins @ 100 EGP/hr)
        $res1 = $this->postJson('/api/teacher/wallet/withdraw', [
            'amount' => 62.50,
            'account_number' => '01012345678',
            'notes' => 'فودافون كاش',
        ]);
        $res1->assertStatus(201)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => ['request_id', 'withdrawn_amount', 'remaining_balance', 'currency'],
            ])
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.withdrawn_amount', '62.50')
            ->assertJsonPath('data.remaining_balance', 125)
            ->assertJsonPath('data.currency', 'EGP');
        $this->assertIsString($res1->json('data.withdrawn_amount'));

        $teacher->refresh();
        $this->assertEquals(125.00, (float) $teacher->balance);
        $this->assertSame(52, (int) $teacher->minutes); // 90 - 38

        $req1 = WithdrawalRequest::findOrFail($res1->json('data.request_id'));
        $this->assertSame('pending', $req1->status);
        $this->assertSame(38, (int) $req1->minutes_deducted);

        Notification::assertSentToTimes($admin, DynamicNotification::class, 1);
        Event::assertDispatchedTimes(WithdrawalRequested::class, 1);

        // 4. Full remaining balance withdrawal (125.00 EGP -> 75 min theoretical, capped at available 52 -> 0)
        $res2 = $this->postJson('/api/teacher/wallet/withdraw', [
            'amount' => 125,
            'account_number' => '01012345678',
        ]);
        $res2->assertStatus(201)
            ->assertJsonPath('data.withdrawn_amount', '125.00')
            ->assertJsonPath('data.remaining_balance', 0);
        $this->assertIsString($res2->json('data.withdrawn_amount'));

        $teacher->refresh();
        $this->assertEquals(0.00, (float) $teacher->balance);
        $this->assertSame(0, (int) $teacher->minutes); // Never goes negative

        $req2 = WithdrawalRequest::findOrFail($res2->json('data.request_id'));
        $this->assertSame(52, (int) $req2->minutes_deducted);

        // 5. Any further withdrawal now fails with 400
        $this->postJson('/api/teacher/wallet/withdraw', [
            'amount' => 1,
            'account_number' => '01012345678',
        ])->assertStatus(400)->assertJsonPath('current_balance', 0);
    }

    public function test_scenario_3_teacher_cancel_restores_both_balance_and_minutes_and_blocks_invalid_cancels(): void
    {
        $admin = $this->createAdmin();
        [$teacherUser, $teacher] = $this->createTeacherPair(187.50, 90, 100.00);
        [$otherTeacherUser, $otherTeacher] = $this->createTeacherPair(100.00, 60, 100.00, 125.00, 150.00, 'معلم آخر');

        Sanctum::actingAs($teacherUser);

        // Withdraw 62.50 EGP (deducts 38 minutes -> balance 125.00, minutes 52)
        $withdrawId = $this->postJson('/api/teacher/wallet/withdraw', [
            'amount' => 62.50,
            'account_number' => '01099887766',
        ])->assertStatus(201)->json('data.request_id');

        $this->assertEquals(125.00, (float) $teacher->fresh()->balance);
        $this->assertSame(52, (int) $teacher->fresh()->minutes);

        // Another teacher cannot cancel this request -> 404
        Sanctum::actingAs($otherTeacherUser);
        $this->deleteJson("/api/teacher/wallet/requests/{$withdrawId}/cancel")
            ->assertStatus(404);

        // Owner cancels pending request -> BOTH balance (187.50) AND minutes (90) restored!
        Sanctum::actingAs($teacherUser);
        $this->deleteJson("/api/teacher/wallet/requests/{$withdrawId}/cancel")
            ->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => ['current_balance', 'currency'],
            ])
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.current_balance', 187.5)
            ->assertJsonPath('data.currency', 'EGP');

        $this->assertDatabaseMissing('withdrawal_requests', ['id' => $withdrawId]);
        $this->assertEquals(187.50, (float) $teacher->fresh()->balance);
        $this->assertSame(90, (int) $teacher->fresh()->minutes);

        Notification::assertSentTo($admin, DynamicNotification::class, fn (DynamicNotification $n) => $n->type === 'withdrawal_cancelled');
        Event::assertDispatchedTimes(WithdrawalCancelled::class, 1);

        // Legacy row (minutes_deducted = null) also restores both balance and fallback minutes accurately
        $teacher->update(['balance' => 137.50, 'minutes' => 60]);
        $legacyReq = WithdrawalRequest::create([
            'teacher_id' => $teacher->id,
            'amount' => 50.00,
            'minutes_deducted' => null,
            'account_number' => '01011223344',
            'status' => 'pending',
        ]);

        $this->deleteJson("/api/teacher/wallet/requests/{$legacyReq->id}/cancel")->assertStatus(200);
        $this->assertEquals(187.50, (float) $teacher->fresh()->balance);
        $this->assertSame(90, (int) $teacher->fresh()->minutes); // 60 + round((50/100)*60)=30

        // Cannot cancel approved or rejected requests -> 400 with zero mutation
        foreach (['approved', 'rejected'] as $terminalStatus) {
            $req = WithdrawalRequest::create([
                'teacher_id' => $teacher->id,
                'amount' => 50.00,
                'minutes_deducted' => 30,
                'account_number' => '01011223344',
                'status' => $terminalStatus,
            ]);

            $this->deleteJson("/api/teacher/wallet/requests/{$req->id}/cancel")
                ->assertStatus(400)
                ->assertJsonPath('status', false);
        }

        $this->assertEquals(187.50, (float) $teacher->fresh()->balance);
        $this->assertSame(90, (int) $teacher->fresh()->minutes);
    }

    public function test_scenario_4_admin_approve_does_not_double_deduct_and_blocks_reprocessing(): void
    {
        $admin = $this->createAdmin();
        [$teacherUser, $teacher] = $this->createTeacherPair(187.50, 90, 100.00);

        // Non-admin blocked from dashboard withdrawals
        $this->actingAs($teacherUser)->get('/admin/withdrawals')->assertStatus(403);

        // Teacher requests 62.50 EGP -> balance 125.00, minutes 52
        Sanctum::actingAs($teacherUser);
        $withdrawId = $this->postJson('/api/teacher/wallet/withdraw', [
            'amount' => 62.50,
            'account_number' => '01055443322',
        ])->assertStatus(201)->json('data.request_id');

        // Admin views withdrawals dashboard cleanly (200)
        $this->actingAs($admin)
            ->get('/admin/withdrawals')
            ->assertStatus(200)
            ->assertViewIs('dashboard.withdrawals');

        // Admin approves pending request
        $this->actingAs($admin)
            ->put("/admin/withdrawals/{$withdrawId}/status", ['status' => 'approved'])
            ->assertRedirect()
            ->assertSessionHas('success', 'تمت الموافقة على الطلب بنجاح.');

        $this->assertSame('approved', WithdrawalRequest::findOrFail($withdrawId)->status);
        $this->assertEquals(125.00, (float) $teacher->fresh()->balance); // NOT double-deducted!
        $this->assertSame(52, (int) $teacher->fresh()->minutes);        // NOT double-deducted!

        Notification::assertSentTo($teacherUser, DynamicNotification::class, fn (DynamicNotification $n) => $n->type === 'withdrawal_approved');

        // Admin retries approve AND reject on already-approved request -> blocked, zero mutation
        $this->actingAs($admin)
            ->put("/admin/withdrawals/{$withdrawId}/status", ['status' => 'approved'])
            ->assertRedirect()
            ->assertSessionHas('error', 'تمت معالجة هذا الطلب مسبقاً.');

        $this->actingAs($admin)
            ->put("/admin/withdrawals/{$withdrawId}/status", ['status' => 'rejected'])
            ->assertRedirect()
            ->assertSessionHas('error', 'تمت معالجة هذا الطلب مسبقاً.');

        $this->assertSame('approved', WithdrawalRequest::findOrFail($withdrawId)->status);
        $this->assertEquals(125.00, (float) $teacher->fresh()->balance);
        $this->assertSame(52, (int) $teacher->fresh()->minutes);

        // Teacher cannot cancel approved request -> 400, zero refund
        Sanctum::actingAs($teacherUser);
        $this->deleteJson("/api/teacher/wallet/requests/{$withdrawId}/cancel")->assertStatus(400);
        $this->assertEquals(125.00, (float) $teacher->fresh()->balance);
        $this->assertSame(52, (int) $teacher->fresh()->minutes);
    }

    public function test_scenario_5_admin_reject_refunds_balance_and_minutes_once_with_zero_double_refund(): void
    {
        $admin = $this->createAdmin();
        [$teacherUser, $teacher] = $this->createTeacherPair(187.50, 90, 100.00);

        // Teacher withdraws full balance 187.50 EGP (113 theoretical min capped at 90 -> balance 0.00, minutes 0, minutes_deducted = 90)
        Sanctum::actingAs($teacherUser);
        $withdrawId = $this->postJson('/api/teacher/wallet/withdraw', [
            'amount' => 187.50,
            'account_number' => '01077665544',
        ])->assertStatus(201)->json('data.request_id');

        $this->assertEquals(0.00, (float) $teacher->fresh()->balance);
        $this->assertSame(0, (int) $teacher->fresh()->minutes);

        // Admin rejects -> restores BOTH exact balance (187.50) AND exact minutes (90)
        $this->actingAs($admin)
            ->put("/admin/withdrawals/{$withdrawId}/status", ['status' => 'rejected'])
            ->assertRedirect()
            ->assertSessionHas('success', 'تم رفض الطلب وإرجاع الرصيد لمحفظة المعلم.');

        $this->assertSame('rejected', WithdrawalRequest::findOrFail($withdrawId)->status);
        $this->assertEquals(187.50, (float) $teacher->fresh()->balance);
        $this->assertSame(90, (int) $teacher->fresh()->minutes);

        Notification::assertSentTo($teacherUser, DynamicNotification::class, fn (DynamicNotification $n) => $n->type === 'withdrawal_rejected');

        // Repeated reject & approve clicks MUST NOT double-refund or mutate status!
        $this->actingAs($admin)
            ->put("/admin/withdrawals/{$withdrawId}/status", ['status' => 'rejected'])
            ->assertRedirect()
            ->assertSessionHas('error', 'تمت معالجة هذا الطلب مسبقاً.');

        $this->actingAs($admin)
            ->put("/admin/withdrawals/{$withdrawId}/status", ['status' => 'approved'])
            ->assertRedirect()
            ->assertSessionHas('error', 'تمت معالجة هذا الطلب مسبقاً.');

        $this->assertSame('rejected', WithdrawalRequest::findOrFail($withdrawId)->status);
        $this->assertEquals(187.50, (float) $teacher->fresh()->balance);
        $this->assertSame(90, (int) $teacher->fresh()->minutes);
    }

    public function test_scenario_6_pagination_and_fault_isolation_on_broadcast_and_notification_failures(): void
    {
        $this->createAdmin();
        [$teacherUser, $teacher] = $this->createTeacherPair(300.00, 180, 100.00);

        for ($i = 1; $i <= 4; $i++) {
            Carbon::setTestNow(Carbon::parse('2026-12-20 10:00:00')->addMinutes($i));
            WithdrawalRequest::create([
                'teacher_id' => $teacher->id,
                'amount' => $i * 25,
                'minutes_deducted' => $i * 15,
                'account_number' => "0102222222{$i}",
                'notes' => "طلب رقم {$i}",
                'status' => 'approved',
            ]);
        }

        Sanctum::actingAs($teacherUser);

        // Pagination with per_page=2 (newest first) + safe clamping for malformed per_page=0 / 999
        $page1 = $this->getJson('/api/teacher/wallet/requests?per_page=2');
        $page1->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.total', 4)
            ->assertJsonPath('data.per_page', 2)
            ->assertJsonCount(2, 'data.data')
            ->assertJsonPath('data.data.0.amount', 100)
            ->assertJsonPath('data.data.1.amount', 75);

        $this->getJson('/api/teacher/wallet/requests?per_page=0')
            ->assertStatus(200)
            ->assertJsonPath('data.per_page', 15);

        $this->getJson('/api/teacher/wallet/requests?per_page=999')
            ->assertStatus(200)
            ->assertJsonPath('data.per_page', 100);

        // Fault isolation: BOTH Pusher AND Notification dispatcher throw -> withdraw (201) & cancel (200) STILL succeed!
        Event::swap(new \Illuminate\Events\Dispatcher($this->app));

        Broadcast::extend('failing_wallet_pusher', function () {
            return new class extends Broadcaster
            {
                public function auth($request)
                {
                    return true;
                }

                public function validAuthenticationResponse($request, $result)
                {
                    return $result;
                }

                public function broadcast(array $channels, $event, array $payload = []): void
                {
                    throw new \RuntimeException('Pusher down');
                }
            };
        });
        config()->set('broadcasting.connections.failing_wallet_pusher', ['driver' => 'failing_wallet_pusher']);
        config()->set('broadcasting.default', 'failing_wallet_pusher');
        Broadcast::forgetDrivers();

        $failingDispatcher = Mockery::mock(NotificationDispatcher::class);
        $failingDispatcher->shouldReceive('send')->andThrow(new \RuntimeException('OneSignal down'));
        $failingDispatcher->shouldReceive('sendNow')->andThrow(new \RuntimeException('OneSignal down'));
        Notification::swap($failingDispatcher);

        Log::spy();

        $withdrawRes = $this->postJson('/api/teacher/wallet/withdraw', [
            'amount' => 50.00,
            'account_number' => '01033445566',
        ]);
        $withdrawRes->assertStatus(201)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.remaining_balance', 250);

        $createdId = $withdrawRes->json('data.request_id');
        $this->assertEquals(250.00, (float) $teacher->fresh()->balance);
        $this->assertSame(150, (int) $teacher->fresh()->minutes);

        $cancelRes = $this->deleteJson("/api/teacher/wallet/requests/{$createdId}/cancel");
        $cancelRes->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.current_balance', 300);

        $this->assertEquals(300.00, (float) $teacher->fresh()->balance);
        $this->assertSame(180, (int) $teacher->fresh()->minutes);

        Log::shouldHaveReceived('warning')
            ->withArgs(fn (string $msg): bool => str_contains($msg, 'Admin Withdrawal Notification Error: OneSignal down'))
            ->once();
        Log::shouldHaveReceived('warning')
            ->withArgs(fn (string $msg): bool => str_contains($msg, 'Admin Withdrawal Broadcast Error: Pusher down'))
            ->once();
        Log::shouldHaveReceived('warning')
            ->withArgs(fn (string $msg): bool => str_contains($msg, 'Admin Withdrawal Cancel Notification Error: OneSignal down'))
            ->once();
        Log::shouldHaveReceived('warning')
            ->withArgs(fn (string $msg): bool => str_contains($msg, 'Admin Withdrawal Cancel Broadcast Error: Pusher down'))
            ->once();
    }
}
