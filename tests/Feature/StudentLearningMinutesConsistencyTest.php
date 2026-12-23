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

    private function createStudent(string $email = 'student.stats@wartil.com'): User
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
        ]);

        Student::create([
            'user_id' => $user->id,
            'country_id' => $country->id,
            'phone' => '01012345678',
        ]);

        return $user;
    }

    public function test_zero_activity_student_returns_zero_learning_minutes_on_both_wallet_and_profile(): void
    {
        $student = $this->createStudent('zero@wartil.com');
        Sanctum::actingAs($student);

        $walletRes = $this->getJson('/api/student/wallet')->assertOk();
        $profileRes = $this->getJson('/api/student/profile')->assertOk();

        $this->assertSame(0, app(StudentLearningStatsService::class)->getLearningMinutes($student));

        $walletRes
            ->assertJsonPath('data.learning_stats.total_minutes', 0)
            ->assertJsonPath('data.learning_stats.total_hours', 0)
            ->assertJsonPath('data.learning_stats.formatted', '0 ساعة و 0 دقيقة')
            ->assertJsonPath('data.summary.used_minutes', 0)
            ->assertJsonPath('data.summary.available_minutes', 0);

        $profileRes
            ->assertJsonPath('data.statistics.calls_count', 0)
            ->assertJsonPath('data.statistics.slots_count', 0)
            ->assertJsonPath('data.statistics.sessions_count', 0)
            ->assertJsonPath('data.statistics.available_minutes', 0)
            ->assertJsonPath('data.statistics.learning_stats.total_minutes', 0)
            ->assertJsonPath('data.statistics.learning_stats.hours', 0)
            ->assertJsonPath('data.statistics.learning_stats.minutes', 0)
            ->assertJsonPath('data.statistics.learning_stats.formatted', '0 ساعة و 0 دقيقة');
    }

    public function test_exact_parity_between_home_wallet_and_profile_apis_across_calls_bookings_and_maqraa(): void
    {
        $student = $this->createStudent('parity@wartil.com');
        $otherStudent = $this->createStudent('other@wartil.com');

        // 1. Two completed instant calls: 15m + 23m = 38m
        DB::table('call_sessions')->insert([
            [
                'student_id' => $student->id,
                'channel_name' => 'call_1',
                'duration_minutes' => 15,
                'status' => 'ended',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'student_id' => $student->id,
                'channel_name' => 'call_2',
                'duration_minutes' => 23,
                'status' => 'ended',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            // Another student's call MUST NOT leak into $student's stats
            [
                'student_id' => $otherStudent->id,
                'channel_name' => 'call_other',
                'duration_minutes' => 99,
                'status' => 'ended',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // 2. Completed booked slots: 30m (actual_duration) + 30m (legacy fallback to deducted_minutes) = 60m
        DB::table('slot_bookings')->insert([
            [
                'user_id' => $student->id,
                'teacher_slot_id' => 10,
                'deducted_minutes' => 30,
                'actual_duration' => 30,
                'status' => 'completed',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'user_id' => $student->id,
                'teacher_slot_id' => 11,
                'deducted_minutes' => 30,
                'actual_duration' => 0,
                'status' => 'completed',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // 3. Completed Maqraa attendance: 25m
        $sessionId = DB::table('recitation_sessions')->insertGetId([
            'title' => 'مقرأة التلاوة',
            'status' => 'ended',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('session_students')->insert([
            'recitation_session_id' => $sessionId,
            'user_id' => $student->id,
            'joined_at' => now()->subMinutes(50),
            'left_at' => now()->subMinutes(25),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Total expected learning time = 38 + 60 + 25 = 123 minutes = 2 ساعة و 3 دقيقة
        // Total paid/deducted used minutes = 38 + 60 = 98 minutes
        Sanctum::actingAs($student);

        $walletRes = $this->getJson('/api/student/wallet')->assertOk();
        $profileRes = $this->getJson('/api/student/profile')->assertOk();

        $walletMinutes = $walletRes->json('data.learning_stats.total_minutes');
        $profileMinutes = $profileRes->json('data.statistics.learning_stats.total_minutes');

        $this->assertSame(123, $walletMinutes);
        $this->assertSame($walletMinutes, $profileMinutes);
        $this->assertSame(123, app(StudentLearningStatsService::class)->getLearningMinutes($student));

        $this->assertSame(2, $walletRes->json('data.learning_stats.total_hours'));
        $this->assertSame(2, $profileRes->json('data.statistics.learning_stats.hours'));
        $this->assertSame(3, $profileRes->json('data.statistics.learning_stats.minutes'));
        $this->assertSame('2 ساعة و 3 دقيقة', $walletRes->json('data.learning_stats.formatted'));
        $this->assertSame('2 ساعة و 3 دقيقة', $profileRes->json('data.statistics.learning_stats.formatted'));
        $this->assertSame(98, $walletRes->json('data.summary.used_minutes'));

        $this->assertSame(2, $profileRes->json('data.statistics.calls_count'));
        $this->assertSame(2, $profileRes->json('data.statistics.slots_count'));
        $this->assertSame(1, $profileRes->json('data.statistics.sessions_count'));
    }

    public function test_non_completed_calls_and_bookings_are_strictly_excluded_from_learning_minutes(): void
    {
        $student = $this->createStudent('exclude@wartil.com');

        // Only 1 valid ended call (18m); all non-ended & 0-minute calls MUST be ignored
        DB::table('call_sessions')->insert([
            ['student_id' => $student->id, 'channel_name' => 'valid_1', 'duration_minutes' => 18, 'status' => 'ended'],
            ['student_id' => $student->id, 'channel_name' => 'zero_ended', 'duration_minutes' => 0, 'status' => 'ended'],
            ['student_id' => $student->id, 'channel_name' => 'cancelled_1', 'duration_minutes' => 40, 'status' => 'cancelled'],
            ['student_id' => $student->id, 'channel_name' => 'rejected_1', 'duration_minutes' => 25, 'status' => 'rejected'],
            ['student_id' => $student->id, 'channel_name' => 'missed_1', 'duration_minutes' => 15, 'status' => 'missed'],
            ['student_id' => $student->id, 'channel_name' => 'initiated_1', 'duration_minutes' => 10, 'status' => 'initiated'],
            ['student_id' => $student->id, 'channel_name' => 'ongoing_1', 'duration_minutes' => 20, 'status' => 'ongoing'],
        ]);

        // Non-completed bookings MUST NOT add learning minutes
        DB::table('slot_bookings')->insert([
            ['user_id' => $student->id, 'teacher_slot_id' => 1, 'deducted_minutes' => 30, 'actual_duration' => 30, 'status' => 'scheduled'],
            ['user_id' => $student->id, 'teacher_slot_id' => 2, 'deducted_minutes' => 30, 'actual_duration' => 30, 'status' => 'ongoing'],
            ['user_id' => $student->id, 'teacher_slot_id' => 3, 'deducted_minutes' => 30, 'actual_duration' => 30, 'status' => 'cancelled'],
            ['user_id' => $student->id, 'teacher_slot_id' => 4, 'deducted_minutes' => 30, 'actual_duration' => 30, 'status' => 'missed'],
        ]);

        // Incomplete Maqraa row (left_at = null) MUST NOT add learning minutes
        DB::table('session_students')->insert([
            'recitation_session_id' => 1,
            'user_id' => $student->id,
            'joined_at' => now()->subMinutes(30),
            'left_at' => null,
        ]);

        Sanctum::actingAs($student);

        $walletRes = $this->getJson('/api/student/wallet')->assertOk();
        $profileRes = $this->getJson('/api/student/profile')->assertOk();

        $this->assertSame(18, $walletRes->json('data.learning_stats.total_minutes'));
        $this->assertSame(18, $profileRes->json('data.statistics.learning_stats.total_minutes'));
        $this->assertSame(18, $walletRes->json('data.summary.used_minutes'));
        $this->assertSame(1, $profileRes->json('data.statistics.calls_count'));
        $this->assertSame(2, $profileRes->json('data.statistics.slots_count')); // scheduled + ongoing only (cancelled & missed excluded)
    }

    public function test_packages_gifts_refunds_and_expired_balances_never_corrupt_learning_minutes(): void
    {
        Setting::create([
            'teacher_application_status' => 'open',
            'free_minutes_enabled' => true,
            'free_minutes_amount' => 10,
            'free_minutes_validity_days' => 30,
        ]);

        $student = $this->createStudent('packages@wartil.com');

        $paidPkg = Package::create(['name' => 'باقة 120', 'base_minutes' => 100, 'bonus_minutes' => 20, 'validity_days' => 30]);
        $giftPkg = Package::create(['name' => 'باقة هدية 90', 'base_minutes' => 90, 'bonus_minutes' => 0, 'validity_days' => 30]);

        // Active purchased, active admin gift, free welcome minutes, expired package, and orphaned deleted package
        UserPackage::create(['user_id' => $student->id, 'package_id' => $paidPkg->id, 'remaining_minutes' => 98, 'expires_at' => now()->addDays(20), 'status' => 'active', 'is_gift' => false]);
        UserPackage::create(['user_id' => $student->id, 'package_id' => $giftPkg->id, 'remaining_minutes' => 90, 'expires_at' => now()->addDays(20), 'status' => 'active', 'is_gift' => true]);
        UserPackage::create(['user_id' => $student->id, 'package_id' => null, 'remaining_minutes' => 10, 'expires_at' => now()->addDays(20), 'status' => 'active', 'is_gift' => true]);
        UserPackage::create(['user_id' => $student->id, 'package_id' => $paidPkg->id, 'remaining_minutes' => 50, 'expires_at' => now()->subDay(), 'status' => 'expired', 'is_gift' => false]);
        UserPackage::create(['user_id' => $student->id, 'package_id' => 99999, 'remaining_minutes' => 40, 'expires_at' => now()->addDays(10), 'status' => 'active', 'is_gift' => false]);

        // Claimed gift card + cancelled refunded booking
        DB::table('gift_cards')->insert([
            'claimed_by_user_id' => $student->id,
            'package_id' => $giftPkg->id,
            'minutes' => 90,
            'status' => 'claimed',
            'claimed_at' => now()->subDays(2),
        ]);
        DB::table('slot_bookings')->insert([
            'user_id' => $student->id,
            'teacher_slot_id' => 77,
            'deducted_minutes' => 30,
            'actual_duration' => 0,
            'status' => 'cancelled',
        ]);

        // Actual completed learning: 1 call of 22 minutes
        DB::table('call_sessions')->insert([
            'student_id' => $student->id,
            'channel_name' => 'real_22m',
            'duration_minutes' => 22,
            'status' => 'ended',
        ]);

        Sanctum::actingAs($student);

        $walletRes = $this->getJson('/api/student/wallet')->assertOk();
        $profileRes = $this->getJson('/api/student/profile')->assertOk();

        // Learning minutes strictly reflect actual completed activity (22m), NOT package/gift/refund math
        $this->assertSame(22, $walletRes->json('data.learning_stats.total_minutes'));
        $this->assertSame(22, $profileRes->json('data.statistics.learning_stats.total_minutes'));

        // Available minutes also 100% consistent across BOTH endpoints (98 + 90 + 10 = 198; expired & orphaned excluded)
        $this->assertSame(198, $walletRes->json('data.summary.available_minutes'));
        $this->assertSame(198, $profileRes->json('data.statistics.available_minutes'));
    }

    public function test_zero_regression_exact_json_contract_on_wallet_and_profile_apis(): void
    {
        $student = $this->createStudent('contract@wartil.com');
        Sanctum::actingAs($student);

        $walletRes = $this->getJson('/api/student/wallet')->assertOk();
        $walletRes->assertJsonStructure([
            'status',
            'message',
            'data' => [
                'summary' => [
                    'available_minutes',
                    'total_original_minutes',
                    'balance_text',
                    'used_minutes',
                    'expired_minutes',
                ],
                'learning_stats' => [
                    'total_hours',
                    'total_minutes',
                    'formatted',
                ],
                'packages_details',
            ],
        ]);
        $this->assertSame(
            ['available_minutes', 'total_original_minutes', 'balance_text', 'used_minutes', 'expired_minutes'],
            array_keys($walletRes->json('data.summary'))
        );
        $this->assertSame(
            ['total_hours', 'total_minutes', 'formatted'],
            array_keys($walletRes->json('data.learning_stats'))
        );

        $profileRes = $this->getJson('/api/student/profile')->assertOk();
        $profileRes->assertJsonStructure([
            'status',
            'data' => [
                'id',
                'name',
                'email',
                'role',
                'is_dependent',
                'student',
                'statistics' => [
                    'calls_count',
                    'slots_count',
                    'sessions_count',
                    'available_minutes',
                    'learning_stats' => [
                        'total_minutes',
                        'hours',
                        'minutes',
                        'formatted',
                    ],
                ],
            ],
        ]);
        $this->assertSame(
            ['calls_count', 'slots_count', 'sessions_count', 'available_minutes', 'learning_stats'],
            array_keys($profileRes->json('data.statistics'))
        );
        $this->assertSame(
            ['total_minutes', 'hours', 'minutes', 'formatted'],
            array_keys($profileRes->json('data.statistics.learning_stats'))
        );
    }
}

