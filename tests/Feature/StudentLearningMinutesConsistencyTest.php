<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\Package;
use App\Models\Setting;
use App\Models\Student;
use App\Models\User;
use App\Models\UserPackage;
use App\Services\StudentLearningStatsService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StudentLearningMinutesConsistencyTest extends TestCase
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
            $table->string('profile_photo_path')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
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
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('teacher_application_status')->default('open');
            $table->boolean('free_minutes_enabled')->default(true);
            $table->decimal('free_minutes_amount', 8, 2)->default(10);
            $table->integer('free_minutes_validity_days')->default(30);
            $table->timestamps();
        });

        Schema::create('call_sessions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('teacher_id')->default(1);
            $table->string('channel_name')->nullable();
            $table->integer('duration_minutes')->default(0);
            $table->string('status', 30)->default('ended');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();
        });

        Schema::create('slot_bookings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('teacher_slot_id')->default(1);
            $table->integer('deducted_minutes')->default(0);
            $table->integer('actual_duration')->default(0);
            $table->string('status', 30)->default('scheduled');
            $table->timestamps();
        });

        Schema::create('recitation_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('title')->default('حلقة المقرأة');
            $table->unsignedBigInteger('teacher_id')->default(1);
            $table->string('status', 30)->default('ended');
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

        Schema::create('gift_cards', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sender_id')->nullable();
            $table->unsignedBigInteger('claimed_by_user_id')->nullable();
            $table->unsignedBigInteger('package_id')->nullable();
            $table->unsignedInteger('minutes')->default(0);
            $table->string('status')->default('claimed');
            $table->timestamp('claimed_at')->nullable();
            $table->timestamps();
        });
    }

    private function createStudent(string $email = 'student.stats@wartil.com', ?int $parentId = null): User
    {
        $country = Country::firstOrCreate(
            ['code' => 'EG'],
            ['name' => 'Egypt', 'currency_code' => 'EGP', 'currency_name' => 'Egyptian Pound', 'rate_to_usd' => 50]
        );

        $user = User::create([
            'name' => 'Abdullah Student',
            'email' => $email,
            'password' => Hash::make('Pass12345!'),
            'role' => 'student',
            'privacy_agree' => true,
            'parent_id' => $parentId,
        ]);

        Student::create([
            'user_id' => $user->id,
            'country_id' => $country->id,
            'phone' => '01012345678',
        ]);

        return $user;
    }

    /**
     * Assert strict 100% parity between GET /api/student/profile, GET /api/student/wallet,
     * and StudentLearningStatsService for the authenticated student.
     */
    private function assertExactCrossEndpointParity(User $student, int $expectedMinutes, ?int $expectedAvailable = null): array
    {
        Sanctum::actingAs($student);

        $walletRes = $this->getJson('/api/student/wallet')->assertOk();
        $profileRes = $this->getJson('/api/student/profile')->assertOk();

        $expectedHours = intdiv($expectedMinutes, 60);
        $expectedRemMinutes = $expectedMinutes % 60;
        $expectedFormatted = "{$expectedHours} ساعة و {$expectedRemMinutes} دقيقة";

        $profileTotal = $profileRes->json('data.statistics.learning_stats.total_minutes');
        $walletTotal = $walletRes->json('data.learning_stats.total_minutes');
        $walletUsed = $walletRes->json('data.summary.used_minutes');

        // Exact 3-way integer parity
        $this->assertIsInt($profileTotal);
        $this->assertIsInt($walletTotal);
        $this->assertIsInt($walletUsed);
        $this->assertSame($expectedMinutes, $profileTotal);
        $this->assertSame($expectedMinutes, $walletTotal);
        $this->assertSame($expectedMinutes, $walletUsed);
        $this->assertSame($expectedMinutes, app(StudentLearningStatsService::class)->getLearningMinutes($student));

        // Hours, remainder minutes, and Arabic formatted string parity
        $this->assertSame($expectedHours, $profileRes->json('data.statistics.learning_stats.hours'));
        $this->assertSame($expectedHours, $walletRes->json('data.learning_stats.total_hours'));
        $this->assertSame($expectedRemMinutes, $profileRes->json('data.statistics.learning_stats.minutes'));
        $this->assertSame($expectedFormatted, $profileRes->json('data.statistics.learning_stats.formatted'));
        $this->assertSame($expectedFormatted, $walletRes->json('data.learning_stats.formatted'));

        // Available minutes parity
        $profileAvailable = $profileRes->json('data.statistics.available_minutes');
        $walletAvailable = $walletRes->json('data.summary.available_minutes');
        $this->assertSame($profileAvailable, $walletAvailable);

        if ($expectedAvailable !== null) {
            $this->assertSame($expectedAvailable, $profileAvailable);
        }

        return [$walletRes, $profileRes];
    }

    public function test_1_zero_activity_student_returns_zero_across_all_three_fields(): void
    {
        $student = $this->createStudent('zero@wartil.com');

        [, $profileRes] = $this->assertExactCrossEndpointParity($student, 0, 0);

        $profileRes
            ->assertJsonPath('data.statistics.calls_count', 0)
            ->assertJsonPath('data.statistics.slots_count', 0)
            ->assertJsonPath('data.statistics.sessions_count', 0);
    }

    public function test_2_instant_calls_only_excludes_non_completed_and_maintains_exact_parity(): void
    {
        $student = $this->createStudent('calls.only@wartil.com');

        // Valid ended calls: 1 + 14 + 23 = 38 minutes
        // Invalid/non-ended/0-min calls MUST be excluded
        DB::table('call_sessions')->insert([
            ['student_id' => $student->id, 'channel_name' => 'c1', 'duration_minutes' => 1, 'status' => 'ended'],
            ['student_id' => $student->id, 'channel_name' => 'c2', 'duration_minutes' => 14, 'status' => 'ended'],
            ['student_id' => $student->id, 'channel_name' => 'c3', 'duration_minutes' => 23, 'status' => 'ended'],
            ['student_id' => $student->id, 'channel_name' => 'c_zero', 'duration_minutes' => 0, 'status' => 'ended'],
            ['student_id' => $student->id, 'channel_name' => 'c_cancel', 'duration_minutes' => 45, 'status' => 'cancelled'],
            ['student_id' => $student->id, 'channel_name' => 'c_reject', 'duration_minutes' => 25, 'status' => 'rejected'],
            ['student_id' => $student->id, 'channel_name' => 'c_miss', 'duration_minutes' => 15, 'status' => 'missed'],
            ['student_id' => $student->id, 'channel_name' => 'c_ongoing', 'duration_minutes' => 20, 'status' => 'ongoing'],
            ['student_id' => $student->id, 'channel_name' => 'c_init', 'duration_minutes' => 10, 'status' => 'initiated'],
        ]);

        [, $profileRes] = $this->assertExactCrossEndpointParity($student, 38, 0);
        $this->assertSame(3, $profileRes->json('data.statistics.calls_count'));
    }

    public function test_3_booked_slots_only_handles_actual_duration_deducted_fallback_and_exclusions(): void
    {
        $student = $this->createStudent('slots.only@wartil.com');

        // Completed slots: 28 (actual_duration) + 30 (fallback to deducted_minutes when actual_duration = 0) = 58m
        // Scheduled, ongoing, cancelled, missed MUST be excluded from learning minutes
        DB::table('slot_bookings')->insert([
            ['user_id' => $student->id, 'teacher_slot_id' => 1, 'deducted_minutes' => 30, 'actual_duration' => 28, 'status' => 'completed'],
            ['user_id' => $student->id, 'teacher_slot_id' => 2, 'deducted_minutes' => 30, 'actual_duration' => 0, 'status' => 'completed'],
            ['user_id' => $student->id, 'teacher_slot_id' => 3, 'deducted_minutes' => 30, 'actual_duration' => 30, 'status' => 'scheduled'],
            ['user_id' => $student->id, 'teacher_slot_id' => 4, 'deducted_minutes' => 30, 'actual_duration' => 30, 'status' => 'ongoing'],
            ['user_id' => $student->id, 'teacher_slot_id' => 5, 'deducted_minutes' => 30, 'actual_duration' => 30, 'status' => 'cancelled'],
            ['user_id' => $student->id, 'teacher_slot_id' => 6, 'deducted_minutes' => 30, 'actual_duration' => 30, 'status' => 'missed'],
        ]);

        [, $profileRes] = $this->assertExactCrossEndpointParity($student, 58, 0);
        // slots_count excludes cancelled & missed (2 completed + 1 scheduled + 1 ongoing = 4)
        $this->assertSame(4, $profileRes->json('data.statistics.slots_count'));
    }

    public function test_4_maqraa_attendance_only_handles_partial_seconds_and_never_splits_used_vs_total_minutes(): void
    {
        $student = $this->createStudent('maqraa.only@wartil.com');
        $base = now()->subHours(2);

        // Attended seconds:
        // Session 1: 59s
        // Session 2: 60s
        // Session 3: 125s (2m 5s)
        // Session 4: left_at = null (ignored)
        // Session 5: left_at <= joined_at (invalid, ignored)
        // Total valid seconds = 59 + 60 + 125 = 244s -> intdiv(244, 60) = 4 minutes
        DB::table('session_students')->insert([
            [
                'recitation_session_id' => 1,
                'user_id' => $student->id,
                'joined_at' => $base->copy(),
                'left_at' => $base->copy()->addSeconds(59),
            ],
            [
                'recitation_session_id' => 2,
                'user_id' => $student->id,
                'joined_at' => $base->copy()->addMinutes(10),
                'left_at' => $base->copy()->addMinutes(10)->addSeconds(60),
            ],
            [
                'recitation_session_id' => 3,
                'user_id' => $student->id,
                'joined_at' => $base->copy()->addMinutes(20),
                'left_at' => $base->copy()->addMinutes(20)->addSeconds(125),
            ],
            [
                'recitation_session_id' => 4,
                'user_id' => $student->id,
                'joined_at' => $base->copy()->addMinutes(30),
                'left_at' => null,
            ],
            [
                'recitation_session_id' => 5,
                'user_id' => $student->id,
                'joined_at' => $base->copy()->addMinutes(40),
                'left_at' => $base->copy()->addMinutes(35),
            ],
        ]);

        // Explicitly proves used_minutes === total_minutes === 4 (ZERO 1-minute split!)
        $this->assertExactCrossEndpointParity($student, 4, 0);
    }

    public function test_5_combined_multi_source_stress_test_with_packages_gifts_refunds_and_dependents(): void
    {
        Setting::create([
            'teacher_application_status' => 'open',
            'free_minutes_enabled' => true,
            'free_minutes_amount' => 10,
            'free_minutes_validity_days' => 30,
        ]);

        $parent = $this->createStudent('parent.stress@wartil.com');
        $dependent = $this->createStudent('dep.stress@wartil.com', $parent->id);

        $paidPkg = Package::create(['name' => 'باقة 120', 'base_minutes' => 100, 'bonus_minutes' => 20, 'validity_days' => 30]);
        $giftPkg = Package::create(['name' => 'باقة هدية 90', 'base_minutes' => 90, 'bonus_minutes' => 0, 'validity_days' => 30]);

        // Parent packages: 98 active paid + 90 active admin gift + 10 free signup + 50 expired + 40 orphaned
        UserPackage::create(['user_id' => $parent->id, 'package_id' => $paidPkg->id, 'remaining_minutes' => 98, 'expires_at' => now()->addDays(20), 'status' => 'active', 'is_gift' => false]);
        UserPackage::create(['user_id' => $parent->id, 'package_id' => $giftPkg->id, 'remaining_minutes' => 90, 'expires_at' => now()->addDays(20), 'status' => 'active', 'is_gift' => true]);
        UserPackage::create(['user_id' => $parent->id, 'package_id' => null, 'remaining_minutes' => 10, 'expires_at' => now()->addDays(20), 'status' => 'active', 'is_gift' => true]);
        UserPackage::create(['user_id' => $parent->id, 'package_id' => $paidPkg->id, 'remaining_minutes' => 50, 'expires_at' => now()->subDay(), 'status' => 'expired', 'is_gift' => false]);
        UserPackage::create(['user_id' => $parent->id, 'package_id' => 99999, 'remaining_minutes' => 40, 'expires_at' => now()->addDays(10), 'status' => 'active', 'is_gift' => false]);

        // Dependent own package: 15 active minutes (shares parent's 198 -> total 213 available!)
        UserPackage::create(['user_id' => $dependent->id, 'package_id' => null, 'remaining_minutes' => 15, 'expires_at' => now()->addDays(15), 'status' => 'active', 'is_gift' => true]);

        // Claimed gift card & refunded cancelled booking MUST NOT inflate learning minutes
        DB::table('gift_cards')->insert([
            'claimed_by_user_id' => $parent->id,
            'package_id' => $giftPkg->id,
            'minutes' => 90,
            'status' => 'claimed',
            'claimed_at' => now()->subDays(2),
        ]);

        // Exact production repro scenario: 41m calls + 30m booked slot + 1m Maqraa = 72m total
        DB::table('call_sessions')->insert([
            ['student_id' => $parent->id, 'channel_name' => 'p_call_1', 'duration_minutes' => 19, 'status' => 'ended'],
            ['student_id' => $parent->id, 'channel_name' => 'p_call_2', 'duration_minutes' => 22, 'status' => 'ended'],
            // Dependent's call MUST NOT leak into parent's learning minutes
            ['student_id' => $dependent->id, 'channel_name' => 'd_call_1', 'duration_minutes' => 17, 'status' => 'ended'],
        ]);

        DB::table('slot_bookings')->insert([
            ['user_id' => $parent->id, 'teacher_slot_id' => 50, 'deducted_minutes' => 30, 'actual_duration' => 30, 'status' => 'completed'],
            ['user_id' => $parent->id, 'teacher_slot_id' => 51, 'deducted_minutes' => 30, 'actual_duration' => 0, 'status' => 'cancelled'],
        ]);

        $base = now()->subHour();
        DB::table('session_students')->insert([
            [
                'recitation_session_id' => 10,
                'user_id' => $parent->id,
                'joined_at' => $base->copy(),
                'left_at' => $base->copy()->addSeconds(65), // 1 full minute (proves 71 vs 72 split is eliminated!)
            ],
        ]);

        // Parent: 41 + 30 + 1 = 72 minutes across ALL 3 fields; available = 198 (98 + 90 + 10)
        $this->assertExactCrossEndpointParity($parent, 72, 198);

        // Dependent: strictly own 17 minutes across ALL 3 fields; available = 213 (15 own + 198 parent)
        $this->assertExactCrossEndpointParity($dependent, 17, 213);
    }

    public function test_6_boundary_values_hours_minutes_and_arabic_formatting_parity(): void
    {
        $boundaries = [
            59 => [0, 59, '0 ساعة و 59 دقيقة'],
            60 => [1, 0, '1 ساعة و 0 دقيقة'],
            61 => [1, 1, '1 ساعة و 1 دقيقة'],
            120 => [2, 0, '2 ساعة و 0 دقيقة'],
            1245 => [20, 45, '20 ساعة و 45 دقيقة'],
        ];

        foreach ($boundaries as $minutes => [$expectedHours, $expectedRemainder, $expectedFormatted]) {
            $student = $this->createStudent("boundary.{$minutes}@wartil.com");

            DB::table('call_sessions')->insert([
                'student_id' => $student->id,
                'channel_name' => "boundary_chan_{$minutes}",
                'duration_minutes' => $minutes,
                'status' => 'ended',
            ]);

            [$walletRes, $profileRes] = $this->assertExactCrossEndpointParity($student, $minutes, 0);

            $this->assertSame($expectedHours, $walletRes->json('data.learning_stats.total_hours'));
            $this->assertSame($expectedHours, $profileRes->json('data.statistics.learning_stats.hours'));
            $this->assertSame($expectedRemainder, $profileRes->json('data.statistics.learning_stats.minutes'));
            $this->assertSame($expectedFormatted, $walletRes->json('data.learning_stats.formatted'));
            $this->assertSame($expectedFormatted, $profileRes->json('data.statistics.learning_stats.formatted'));
        }
    }

    public function test_7_zero_regression_exact_json_contract_and_types_on_wallet_and_profile(): void
    {
        $student = $this->createStudent('contract@wartil.com');
        DB::table('call_sessions')->insert([
            'student_id' => $student->id,
            'channel_name' => 'contract_call',
            'duration_minutes' => 72,
            'status' => 'ended',
        ]);

        [$walletRes, $profileRes] = $this->assertExactCrossEndpointParity($student, 72, 0);

        $this->assertSame(['status', 'message', 'data'], array_keys($walletRes->json()));
        $this->assertSame(['summary', 'learning_stats', 'packages_details'], array_keys($walletRes->json('data')));
        $this->assertSame(
            ['available_minutes', 'total_original_minutes', 'balance_text', 'used_minutes', 'expired_minutes'],
            array_keys($walletRes->json('data.summary'))
        );
        $this->assertSame(
            ['total_hours', 'total_minutes', 'formatted'],
            array_keys($walletRes->json('data.learning_stats'))
        );
        $this->assertIsInt($walletRes->json('data.summary.available_minutes'));
        $this->assertIsInt($walletRes->json('data.summary.total_original_minutes'));
        $this->assertIsString($walletRes->json('data.summary.balance_text'));
        $this->assertIsInt($walletRes->json('data.summary.used_minutes'));
        $this->assertIsInt($walletRes->json('data.summary.expired_minutes'));
        $this->assertIsInt($walletRes->json('data.learning_stats.total_hours'));
        $this->assertIsInt($walletRes->json('data.learning_stats.total_minutes'));
        $this->assertIsString($walletRes->json('data.learning_stats.formatted'));
        $this->assertIsArray($walletRes->json('data.packages_details'));

        $this->assertSame(['status', 'data'], array_keys($profileRes->json()));
        $this->assertSame(
            ['calls_count', 'slots_count', 'sessions_count', 'available_minutes', 'learning_stats'],
            array_keys($profileRes->json('data.statistics'))
        );
        $this->assertSame(
            ['total_minutes', 'hours', 'minutes', 'formatted'],
            array_keys($profileRes->json('data.statistics.learning_stats'))
        );
        $this->assertIsInt($profileRes->json('data.statistics.calls_count'));
        $this->assertIsInt($profileRes->json('data.statistics.slots_count'));
        $this->assertIsInt($profileRes->json('data.statistics.sessions_count'));
        $this->assertIsInt($profileRes->json('data.statistics.available_minutes'));
        $this->assertIsInt($profileRes->json('data.statistics.learning_stats.total_minutes'));
        $this->assertIsInt($profileRes->json('data.statistics.learning_stats.hours'));
        $this->assertIsInt($profileRes->json('data.statistics.learning_stats.minutes'));
        $this->assertIsString($profileRes->json('data.statistics.learning_stats.formatted'));
        $this->assertIsBool($profileRes->json('data.is_dependent'));
    }
}
