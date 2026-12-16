<?php

namespace Tests\Feature;

use App\Events\CallStatusUpdated;
use App\Events\IncomingPrivateCall;
use App\Events\NewRatingReceived;
use App\Events\TeacherCallEnded;
use App\Models\CallSession;
use App\Models\Country;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Teacher_application;
use App\Models\TeacherCategory;
use App\Models\User;
use App\Models\UserPackage;
use App\Services\AgoraService;
use App\Services\ApnsVoipService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

class PrivateCallPricingAndFullFlowTest extends TestCase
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
            $table->string('password');
            $table->string('role')->default('student');
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 2);
            $table->string('currency_code')->default('USD');
            $table->string('currency_name')->default('Dollar');
            $table->string('currency_symbol')->nullable()->default('$');
            $table->decimal('rate_to_usd', 15, 6)->default(1);
            $table->string('region')->nullable();
            $table->boolean('status')->default(true);
            $table->timestamps();
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('country_id')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('user_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->unsignedBigInteger('package_id')->nullable();
            $table->decimal('remaining_minutes', 8, 2)->default(0);
            $table->string('status')->default('active');
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_gift')->default(false);
            $table->timestamps();
        });

        Schema::create('teacher_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->decimal('egypt_rate', 8, 2)->default(0);
            $table->decimal('arab_rate', 8, 2)->default(0);
            $table->decimal('foreign_rate', 8, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('teacher_applications', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');
            $table->string('gender')->default('male');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->string('residence_location')->default('Cairo');
            $table->string('profile_photo_path')->default('teachers/sample.jpg');
            $table->string('qualification')->default('Al-Azhar');
            $table->json('languages')->nullable();
            $table->string('status')->default('approved');
            $table->timestamps();
        });

        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('teacher_application_id');
            $table->unsignedBigInteger('category_id')->nullable();
            $table->decimal('salary', 8, 2)->default(0);
            $table->decimal('balance', 10, 2)->default(0);
            $table->string('profile_photo_path')->default('teachers/sample.jpg');
            $table->unsignedInteger('minutes')->default(0);
            $table->boolean('is_online')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('recitation_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id');
            $table->string('status')->default('scheduled');
            $table->timestamp('start_at')->nullable();
            $table->timestamp('end_at')->nullable();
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
            $table->string('agora_resource_id')->nullable();
            $table->string('agora_sid')->nullable();
            $table->text('recording_url')->nullable();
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
            $table->integer('actual_duration')->default(0);
            $table->string('student_region')->nullable();
            $table->decimal('teacher_earnings', 10, 2)->default(0);
            $table->string('status')->default('scheduled');
            $table->timestamps();
        });

        Schema::create('ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('teacher_id');
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->morphs('rateable');
            $table->timestamps();
        });

        Schema::create('teacher_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id');
            $table->foreignId('student_id');
            $table->morphs('reportable');
            $table->string('attendance_status')->default('present');
            $table->string('reception_level')->nullable();
            $table->text('notes')->nullable();
            $table->text('session_content')->nullable();
            $table->text('report')->nullable();
            $table->timestamps();
        });

        Schema::create('withdrawal_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id');
            $table->decimal('amount', 10, 2);
            $table->string('account_number');
            $table->text('notes')->nullable();
            $table->string('status')->default('pending');
            $table->timestamps();
        });

        $this->mockExternalCallServices();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        Mockery::close();
        parent::tearDown();
    }

    private function mockExternalCallServices(): void
    {
        Event::fake([
            IncomingPrivateCall::class,
            CallStatusUpdated::class,
            TeacherCallEnded::class,
            NewRatingReceived::class,
        ]);
        Notification::fake();

        $agora = Mockery::mock(AgoraService::class);
        $agora->shouldReceive('generateToken')->andReturn('mock-agora-token');
        $agora->shouldReceive('acquire')->andReturn('mock-res-id');
        $agora->shouldReceive('start')->andReturn('mock-sid');
        $agora->shouldReceive('stop')->andReturn('');
        $this->app->instance(AgoraService::class, $agora);

        $voip = Mockery::mock(ApnsVoipService::class)->makePartial();
        $voip->shouldReceive('sendIncomingCallPush')->andReturn(['sent' => 0, 'failed' => 0]);
        $voip->shouldReceive('sendCallEndedPush')->andReturn(['sent' => 0, 'failed' => 0]);
        $this->app->instance(ApnsVoipService::class, $voip);
    }

    private function createCountry(string $name, string $code, string $currencyCode, ?string $region): Country
    {
        return Country::create([
            'name' => $name,
            'code' => $code,
            'currency_code' => $currencyCode,
            'region' => $region,
            'status' => true,
        ]);
    }

    private function createStudent(Country $country, int $minutes = 60, ?string $photoPath = 'students/photos/avatar.jpg'): User
    {
        $user = User::create([
            'name' => 'Student '.$country->code,
            'email' => uniqid('student_'.strtolower($country->code).'_', true).'@example.com',
            'password' => Hash::make('Secret1234'),
            'role' => 'student',
        ]);
        $user->markEmailAsVerified();

        Student::create([
            'user_id' => $user->id,
            'country_id' => $country->id,
            'profile_photo_path' => $photoPath,
        ]);

        UserPackage::create([
            'user_id' => $user->id,
            'remaining_minutes' => $minutes,
            'status' => 'active',
        ]);

        return $user;
    }

    private function createTeacher(?TeacherCategory $category, float $salary = 0.0): array
    {
        $user = User::create([
            'name' => 'Sheikh '.($category?->name ?? 'Fallback'),
            'email' => uniqid('teacher_', true).'@example.com',
            'password' => Hash::make('Secret1234'),
            'role' => 'teacher',
        ]);
        $user->markEmailAsVerified();

        $app = Teacher_application::create([
            'full_name' => $user->name,
            'email' => $user->email,
            'status' => 'approved',
        ]);

        $teacher = Teacher::create([
            'user_id' => $user->id,
            'teacher_application_id' => $app->id,
            'category_id' => $category?->id,
            'salary' => $salary,
            'balance' => 0,
            'minutes' => 0,
            'is_online' => true,
        ]);

        return [$user, $teacher];
    }

    /**
     * Execute full start -> join -> travel($durationMinutes) -> end lifecycle.
     */
    private function runCompletedCall(User $studentUser, User $teacherUser, Teacher $teacher, int $durationMinutes): array
    {
        Sanctum::actingAs($studentUser);
        $startRes = $this->postJson('/api/student/call/start', [
            'teacher_id' => $teacher->id,
        ])->assertOk()->assertJsonPath('status', true);

        $callId = (int) $startRes->json('data.call_id');

        Sanctum::actingAs($teacherUser);
        $this->postJson("/api/teacher/call/{$callId}/join")
            ->assertOk()
            ->assertJsonPath('status', true);

        Carbon::setTestNow(Carbon::now()->addMinutes($durationMinutes));

        Sanctum::actingAs($studentUser);
        $endRes = $this->postJson("/api/student/call/{$callId}/end")
            ->assertOk()
            ->assertJsonPath('status', true);

        return [$callId, $endRes];
    }

    public function test_tier1_pricing_egyptian_arab_and_foreign_calls_and_combined_wallet_and_earnings_report(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 17, 10, 0, 0));

        $tier1 = TeacherCategory::create([
            'name' => 'الفئة الأولى',
            'egypt_rate' => 100.00,
            'arab_rate' => 125.00,
            'foreign_rate' => 150.00,
        ]);

        [$teacherUser, $teacher] = $this->createTeacher($tier1);

        $egypt = $this->createCountry('Egypt', 'EG', 'EGP', 'egypt');
        $saudi = $this->createCountry('Saudi Arabia', 'SA', 'SAR', 'arab');
        $lebanonUsd = $this->createCountry('Lebanon', 'LB', 'USD', null); // verifies ISO-code arab classification even with USD
        $usa = $this->createCountry('United States', 'US', 'USD', 'foreign');

        $egyptStudent = $this->createStudent($egypt, 60);
        $saudiStudent = $this->createStudent($saudi, 60);
        $lebanonStudent = $this->createStudent($lebanonUsd, 60);
        $usStudent = $this->createStudent($usa, 60);

        // 1. Egyptian student: 30 min @ 100 EGP/hr = 50.00 EGP
        [$egCallId, $egEndRes] = $this->runCompletedCall($egyptStudent, $teacherUser, $teacher, 30);
        $egEndRes->assertJsonPath('data.status', 'ended')
            ->assertJsonPath('data.call_duration_minutes', 30)
            ->assertJsonPath('data.student_remaining_minutes', 30);

        $egCall = CallSession::findOrFail($egCallId);
        $this->assertSame('egypt', $egCall->student_region);
        $this->assertEquals(50.00, (float) $egCall->teacher_earnings);
        $this->assertEquals(50.00, (float) $teacher->fresh()->balance);
        $this->assertSame(30, (int) $teacher->fresh()->minutes);

        // 2. Arab non-Egyptian student (SA): 30 min @ 125 EGP/hr = 62.50 EGP
        Carbon::setTestNow(Carbon::now()->addMinutes(5));
        [$saCallId, $saEndRes] = $this->runCompletedCall($saudiStudent, $teacherUser, $teacher, 30);
        $saEndRes->assertJsonPath('data.call_duration_minutes', 30)
            ->assertJsonPath('data.student_remaining_minutes', 30);

        $saCall = CallSession::findOrFail($saCallId);
        $this->assertSame('arab', $saCall->student_region);
        $this->assertEquals(62.50, (float) $saCall->teacher_earnings);
        $this->assertEquals(112.50, (float) $teacher->fresh()->balance);

        // 3. Arab country using USD currency (LB): 12 min @ 125 EGP/hr = 25.00 EGP
        Carbon::setTestNow(Carbon::now()->addMinutes(5));
        [$lbCallId] = $this->runCompletedCall($lebanonStudent, $teacherUser, $teacher, 12);
        $lbCall = CallSession::findOrFail($lbCallId);
        $this->assertSame('arab', $lbCall->student_region);
        $this->assertEquals(25.00, (float) $lbCall->teacher_earnings);
        $this->assertEquals(137.50, (float) $teacher->fresh()->balance);

        // 4. Non-Arab / Foreign student (US): 30 min @ 150 EGP/hr = 75.00 EGP
        Carbon::setTestNow(Carbon::now()->addMinutes(5));
        [$usCallId, $usEndRes] = $this->runCompletedCall($usStudent, $teacherUser, $teacher, 30);
        $usEndRes->assertJsonPath('data.call_duration_minutes', 30)
            ->assertJsonPath('data.student_remaining_minutes', 30);

        $usCall = CallSession::findOrFail($usCallId);
        $this->assertSame('foreign', $usCall->student_region);
        $this->assertEquals(75.00, (float) $usCall->teacher_earnings);

        // Combined totals: 30 + 30 + 12 + 30 = 102 min; 50.00 + 62.50 + 25.00 + 75.00 = 212.50 EGP
        $this->assertSame(102, (int) $teacher->fresh()->minutes);
        $this->assertEquals(212.50, (float) $teacher->fresh()->balance);

        // Verify GET /api/teacher/wallet exact contract & totals
        Sanctum::actingAs($teacherUser);
        $this->getJson('/api/teacher/wallet')
            ->assertOk()
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'wallet' => ['total_minutes', 'hourly_rate', 'current_balance', 'currency'],
                    'recent_withdrawals',
                ],
            ])
            ->assertJsonPath('data.wallet.total_minutes', 102)
            ->assertJsonPath('data.wallet.hourly_rate', 100)
            ->assertJsonPath('data.wallet.current_balance', 212.5)
            ->assertJsonPath('data.wallet.currency', 'EGP');

        // Verify GET /api/teacher/wallet/earnings-report exact breakdown & grand totals
        $this->getJson('/api/teacher/wallet/earnings-report')
            ->assertOk()
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'report' => [
                        'egypt' => ['total_minutes', 'total_earnings'],
                        'arab' => ['total_minutes', 'total_earnings'],
                        'foreign' => ['total_minutes', 'total_earnings'],
                    ],
                    'grand_total_minutes',
                    'grand_total_earnings',
                ],
            ])
            ->assertJsonPath('data.report.egypt.total_minutes', 30)
            ->assertJsonPath('data.report.egypt.total_earnings', 50)
            ->assertJsonPath('data.report.arab.total_minutes', 42)
            ->assertJsonPath('data.report.arab.total_earnings', 87.5)
            ->assertJsonPath('data.report.foreign.total_minutes', 30)
            ->assertJsonPath('data.report.foreign.total_earnings', 75)
            ->assertJsonPath('data.grand_total_minutes', 102)
            ->assertJsonPath('data.grand_total_earnings', 212.5);
    }

    public function test_other_teacher_tiers_and_uncategorized_salary_fallback_and_decimal_rounding(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 17, 12, 0, 0));

        $egypt = $this->createCountry('Egypt', 'EG', 'EGP', 'egypt');
        $saudi = $this->createCountry('Saudi Arabia', 'SA', 'SAR', 'arab');
        $uk = $this->createCountry('United Kingdom', 'GB', 'GBP', 'foreign');

        // Tier 2 (80 / 100 / 120)
        $tier2 = TeacherCategory::create([
            'name' => 'الفئة الثانية',
            'egypt_rate' => 80.00,
            'arab_rate' => 100.00,
            'foreign_rate' => 120.00,
        ]);
        [$t2User, $t2] = $this->createTeacher($tier2);

        $this->runCompletedCall($this->createStudent($egypt, 60), $t2User, $t2, 30); // 40.00
        Carbon::setTestNow(Carbon::now()->addMinutes(5));
        $this->runCompletedCall($this->createStudent($saudi, 60), $t2User, $t2, 30); // 50.00
        Carbon::setTestNow(Carbon::now()->addMinutes(5));
        $this->runCompletedCall($this->createStudent($uk, 60), $t2User, $t2, 30); // 60.00

        $this->assertEquals(150.00, (float) $t2->fresh()->balance);
        $this->assertSame(90, (int) $t2->fresh()->minutes);

        // Tier 5 (40 / 50 / 60) + non-divisible duration rounding check (10 min @ 40/hr = 6.67 EGP)
        $tier5 = TeacherCategory::create([
            'name' => 'الفئة الخامسة',
            'egypt_rate' => 40.00,
            'arab_rate' => 50.00,
            'foreign_rate' => 60.00,
        ]);
        [$t5User, $t5] = $this->createTeacher($tier5);

        [$t5EgCallId] = $this->runCompletedCall($this->createStudent($egypt, 60), $t5User, $t5, 10); // 6.67
        Carbon::setTestNow(Carbon::now()->addMinutes(5));
        [$t5SaCallId] = $this->runCompletedCall($this->createStudent($saudi, 60), $t5User, $t5, 30); // 25.00
        Carbon::setTestNow(Carbon::now()->addMinutes(5));
        [$t5UkCallId] = $this->runCompletedCall($this->createStudent($uk, 60), $t5User, $t5, 30); // 30.00

        $this->assertEquals(6.67, (float) CallSession::findOrFail($t5EgCallId)->teacher_earnings);
        $this->assertEquals(25.00, (float) CallSession::findOrFail($t5SaCallId)->teacher_earnings);
        $this->assertEquals(30.00, (float) CallSession::findOrFail($t5UkCallId)->teacher_earnings);
        $this->assertEquals(61.67, (float) $t5->fresh()->balance);

        // Uncategorized teacher falls back to legacy `salary` column (90 EGP/hr * 20 min = 30.00 EGP)
        [$noCatUser, $noCatTeacher] = $this->createTeacher(null, 90.00);
        Carbon::setTestNow(Carbon::now()->addMinutes(5));
        [$fallbackCallId] = $this->runCompletedCall($this->createStudent($egypt, 60), $noCatUser, $noCatTeacher, 20);

        $this->assertEquals(30.00, (float) CallSession::findOrFail($fallbackCallId)->teacher_earnings);
        $this->assertEquals(30.00, (float) $noCatTeacher->fresh()->balance);
    }

    public function test_call_lifecycle_idempotency_unanswered_zero_earnings_and_authorization(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 17, 14, 0, 0));

        $tier1 = TeacherCategory::create([
            'name' => 'الفئة الأولى',
            'egypt_rate' => 100.00,
            'arab_rate' => 125.00,
            'foreign_rate' => 150.00,
        ]);

        [$teacherUser, $teacher] = $this->createTeacher($tier1);
        [$otherTeacherUser] = $this->createTeacher($tier1);

        $egypt = $this->createCountry('Egypt', 'EG', 'EGP', 'egypt');
        $studentUser = $this->createStudent($egypt, 60);
        $outsiderStudent = $this->createStudent($egypt, 60);

        // 1. Unanswered call cancelled before join -> 0 minutes, 0 deduction, 0 earnings
        Sanctum::actingAs($studentUser);
        $unansweredId = (int) $this->postJson('/api/student/call/start', [
            'teacher_id' => $teacher->id,
        ])->assertOk()->json('data.call_id');

        // Wrong teacher cannot join
        Sanctum::actingAs($otherTeacherUser);
        $this->postJson("/api/teacher/call/{$unansweredId}/join")->assertStatus(403);

        // Unrelated student cannot end
        Sanctum::actingAs($outsiderStudent);
        $this->postJson("/api/student/call/{$unansweredId}/end")->assertStatus(403);

        // Caller cancels while still initiated
        Sanctum::actingAs($studentUser);
        $this->postJson("/api/student/call/{$unansweredId}/end")
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.call_duration_minutes', 0)
            ->assertJsonPath('data.student_remaining_minutes', 60);

        $this->assertEquals(0.00, (float) CallSession::findOrFail($unansweredId)->teacher_earnings);
        $this->assertEquals(0.00, (float) $teacher->fresh()->balance);
        $this->assertSame(0, (int) $teacher->fresh()->minutes);

        // 2. Ongoing call ended twice (idempotent: no double deduction or double payment)
        Carbon::setTestNow(Carbon::now()->addMinutes(2));
        [$completedCallId] = $this->runCompletedCall($studentUser, $teacherUser, $teacher, 30);

        // Second endCall by teacher must be idempotent
        Sanctum::actingAs($teacherUser);
        $this->postJson("/api/teacher/call/{$completedCallId}/end")
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'المكالمة منتهية مسبقاً.')
            ->assertJsonPath('data.call_duration_minutes', 30)
            ->assertJsonPath('data.student_remaining_minutes', 30);

        $this->assertEquals(50.00, (float) $teacher->fresh()->balance);
        $this->assertSame(30, (int) $teacher->fresh()->minutes);
        $this->assertEquals(30, (int) UserPackage::where('user_id', $studentUser->id)->sum('remaining_minutes'));
    }

    public function test_post_call_rating_validation_duplicate_prevention_report_and_teacher_history(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 17, 16, 0, 0));

        $tier1 = TeacherCategory::create([
            'name' => 'الفئة الأولى',
            'egypt_rate' => 100.00,
            'arab_rate' => 125.00,
            'foreign_rate' => 150.00,
        ]);

        [$teacherUser, $teacher] = $this->createTeacher($tier1);
        [, $otherTeacher] = $this->createTeacher($tier1);

        $egypt = $this->createCountry('Egypt', 'EG', 'EGP', 'egypt');
        $studentUser = $this->createStudent($egypt, 60, 'students/photos/ahmed.jpg');

        // 1. Zero-ratings edge case on TeacherRatingController::index (no PHP 8.2 round(null) error)
        Sanctum::actingAs($teacherUser);
        $this->getJson('/api/teacher/ratings')
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.summary.average_rating', 0)
            ->assertJsonPath('data.summary.total_reviews', 0)
            ->assertJsonPath('data.summary.breakdown.calls', 0);

        // 2. Complete a 30-minute call
        [$callId] = $this->runCompletedCall($studentUser, $teacherUser, $teacher, 30);

        // 3. Rating a DIFFERENT teacher for this call must be rejected with 403
        Sanctum::actingAs($studentUser);
        $this->postJson('/api/student/rate-teacher', [
            'teacher_id' => $otherTeacher->id,
            'rating' => 1,
            'comment' => 'Wrong teacher attempt',
            'target_id' => $callId,
            'target_type' => 'call',
        ])->assertStatus(403);

        // 4. Student submits valid 5-star rating
        $this->postJson('/api/student/rate-teacher', [
            'teacher_id' => $teacher->id,
            'rating' => 5,
            'comment' => 'معلم ممتاز جداً',
            'target_id' => $callId,
            'target_type' => 'call',
        ])
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.rating', 5)
            ->assertJsonPath('data.teacher_id', $teacher->id);

        // 5. Duplicate rating attempt is rejected with 400
        $this->postJson('/api/student/rate-teacher', [
            'teacher_id' => $teacher->id,
            'rating' => 4,
            'comment' => 'Duplicate attempt',
            'target_id' => $callId,
            'target_type' => 'call',
        ])->assertStatus(400);

        // 6. Teacher submits post-call report
        Sanctum::actingAs($teacherUser);
        $this->postJson('/api/teacher/reports', [
            'student_id' => $studentUser->id,
            'reportable_id' => $callId,
            'reportable_type' => 'call',
            'attendance_status' => 'present',
            'reception_level' => 'excellent',
            'notes' => 'تلاوة متقنة',
            'session_content' => 'سورة الملك',
        ])->assertStatus(201)->assertJsonPath('status', true);

        // 7. Teacher fetches call history index & show
        $this->getJson('/api/teacher/calls')
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.data.0.id', $callId)
            ->assertJsonPath('data.data.0.status', 'ended')
            ->assertJsonPath('data.data.0.duration_minutes', 30)
            ->assertJsonPath('data.data.0.rating', 5)
            ->assertJsonPath('data.data.0.is_reported', true)
            ->assertJsonPath('data.data.0.student_image_url', asset('storage/students/photos/ahmed.jpg'));

        $this->getJson("/api/teacher/calls/{$callId}")
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.call_id', $callId)
            ->assertJsonPath('data.status', 'ended')
            ->assertJsonPath('data.session_info.duration_minutes', 30)
            ->assertJsonPath('data.session_info.minutes_added_to_wallet', 30)
            ->assertJsonPath('data.feedback.stars', 5)
            ->assertJsonPath('data.feedback.comment', 'معلم ممتاز جداً');

        // 8. Teacher fetches ratings (all and ?type=call)
        foreach (['/api/teacher/ratings', '/api/teacher/ratings?type=call'] as $url) {
            $expectedFilter = str_contains($url, 'type=call') ? 'call' : 'all';
            $this->getJson($url)
                ->assertOk()
                ->assertJsonPath('status', true)
                ->assertJsonPath('data.summary.average_rating', 5)
                ->assertJsonPath('data.summary.total_reviews', 1)
                ->assertJsonPath('data.summary.breakdown.calls', 1)
                ->assertJsonPath('data.filter_applied', $expectedFilter)
                ->assertJsonCount(1, 'data.reviews.data')
                ->assertJsonPath('data.reviews.data.0.rating', 5)
                ->assertJsonPath('data.reviews.data.0.source_id', $callId);
        }
    }
}

