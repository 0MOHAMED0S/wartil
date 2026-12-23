<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\Package;
use App\Models\Setting;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TeacherSlot;
use App\Models\User;
use App\Models\UserPackage;
use App\Services\StudentLearningStatsService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StudentTransactionsAccuracyTest extends TestCase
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
            $table->string('profile_photo_path')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->string('profile_photo_path')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('teacher_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id');
            $table->date('date');
            $table->string('start_time', 10);
            $table->string('end_time', 10);
            $table->boolean('is_booked')->default(true);
            $table->timestamps();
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
            $table->unsignedBigInteger('teacher_id')->nullable();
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
    }

    private function createStudent(string $name = 'أحمد الطالب', string $email = 'student@wartil.com'): User
    {
        $country = Country::firstOrCreate(
            ['code' => 'EG'],
            ['name' => 'Egypt', 'currency_code' => 'EGP', 'currency_name' => 'Egyptian Pound', 'rate_to_usd' => 50]
        );

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('Pass12345!'),
            'role' => 'student',
        ]);

        Student::create([
            'user_id' => $user->id,
            'country_id' => $country->id,
        ]);

        return $user;
    }

    private function createTeacher(string $name, string $email): Teacher
    {
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('Pass12345!'),
            'role' => 'teacher',
        ]);

        return Teacher::create([
            'user_id' => $user->id,
        ]);
    }

    private function parseSignedMinutes(string $formatted): int
    {
        preg_match('/^([+-])(\d+)\s+دقيقة$/u', trim($formatted), $matches);
        $this->assertCount(3, $matches, "Unexpected minutes format: {$formatted}");

        return (int) $matches[2];
    }

    public function test_1_empty_student_returns_empty_transactions_array(): void
    {
        $student = $this->createStudent('طالب جديد', 'empty@wartil.com');
        Sanctum::actingAs($student);

        $this->getJson('/api/student/wallet/transactions')
            ->assertOk()
            ->assertExactJson([
                'status' => true,
                'message' => 'تم جلب سجل العمليات بنجاح.',
                'data' => [],
            ]);
    }

    public function test_2_instant_calls_and_booked_sessions_are_clearly_distinguished_with_teacher_names_and_fallbacks(): void
    {
        $student = $this->createStudent('يوسف محمد', 'distinction@wartil.com');
        $teacher1 = $this->createTeacher('الشيخ محمود عبد الله', 'teacher1@wartil.com');
        $teacher2 = $this->createTeacher('الشيخ طارق السيد', 'teacher2@wartil.com');

        // Soft-deleted teacher whose historical session should still retain teacher name
        $archivedTeacher = $this->createTeacher('الشيخ حسن سالم', 'archived@wartil.com');
        $archivedTeacher->delete();

        $slot1 = TeacherSlot::create([
            'teacher_id' => $teacher2->id,
            'date' => '2026-12-20',
            'start_time' => '15:00:00',
            'end_time' => '15:30:00',
            'is_booked' => true,
        ]);

        $slot2 = TeacherSlot::create([
            'teacher_id' => $archivedTeacher->id,
            'date' => '2026-12-20',
            'start_time' => '16:00:00',
            'end_time' => '16:30:00',
            'is_booked' => true,
        ]);

        // Instant Call 1: with active teacher
        $callWithTeacherId = DB::table('call_sessions')->insertGetId([
            'student_id' => $student->id,
            'teacher_id' => $teacher1->id,
            'channel_name' => 'call_t1',
            'duration_minutes' => 18,
            'status' => 'ended',
            'started_at' => Carbon::parse('2026-12-20 10:00:00'),
            'created_at' => Carbon::parse('2026-12-20 10:00:00'),
            'updated_at' => Carbon::parse('2026-12-20 10:18:00'),
        ]);

        // Instant Call 2: missing teacher relation -> fallback subtitle
        $callFallbackId = DB::table('call_sessions')->insertGetId([
            'student_id' => $student->id,
            'teacher_id' => null,
            'channel_name' => 'call_missing_teacher',
            'duration_minutes' => 9,
            'status' => 'ended',
            'started_at' => Carbon::parse('2026-12-20 11:00:00'),
            'created_at' => Carbon::parse('2026-12-20 11:00:00'),
            'updated_at' => Carbon::parse('2026-12-20 11:09:00'),
        ]);

        // Booked Session 1: with active teacher, using actual_duration (28 > 0)
        $bookingWithTeacherId = DB::table('slot_bookings')->insertGetId([
            'user_id' => $student->id,
            'teacher_slot_id' => $slot1->id,
            'deducted_minutes' => 30,
            'actual_duration' => 28,
            'status' => 'completed',
            'started_at' => Carbon::parse('2026-12-20 15:00:00'),
            'created_at' => Carbon::parse('2026-12-20 14:00:00'),
            'updated_at' => Carbon::parse('2026-12-20 15:28:00'),
        ]);

        // Booked Session 2: archived teacher + actual_duration = 0 falls back to deducted_minutes (30)
        $bookingArchivedTeacherId = DB::table('slot_bookings')->insertGetId([
            'user_id' => $student->id,
            'teacher_slot_id' => $slot2->id,
            'deducted_minutes' => 30,
            'actual_duration' => 0,
            'status' => 'completed',
            'started_at' => Carbon::parse('2026-12-20 16:00:00'),
            'created_at' => Carbon::parse('2026-12-20 15:30:00'),
            'updated_at' => Carbon::parse('2026-12-20 16:30:00'),
        ]);

        // Booked Session 3: missing slot/teacher -> fallback subtitle
        $bookingFallbackId = DB::table('slot_bookings')->insertGetId([
            'user_id' => $student->id,
            'teacher_slot_id' => 999999,
            'deducted_minutes' => 25,
            'actual_duration' => 25,
            'status' => 'completed',
            'started_at' => Carbon::parse('2026-12-20 17:00:00'),
            'created_at' => Carbon::parse('2026-12-20 16:40:00'),
            'updated_at' => Carbon::parse('2026-12-20 17:25:00'),
        ]);

        Sanctum::actingAs($student);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $response = $this->getJson('/api/student/wallet/transactions');
        $dataQueriesFirstRun = collect(DB::getQueryLog())
            ->reject(fn (array $q) => preg_match('/pragma_|^pragma\b|sqlite_master|sqlite_schema/i', $q['query']) === 1)
            ->count();
        DB::disableQueryLog();

        $response->assertOk()->assertJsonCount(5, 'data');

        // Confirm bounded eager-loaded data queries (O(1), zero N+1)
        $this->assertLessThanOrEqual(15, $dataQueriesFirstRun, 'Expected bounded eager-loaded data queries without N+1.');

        $items = collect($response->json('data'));

        // Instant Call with teacher
        $callItem = $items->first(fn ($i) => $i['id'] === $callWithTeacherId && $i['title'] === 'مكالمة مباشرة');
        $this->assertNotNull($callItem);
        $this->assertSame('مكالمة مع المعلم الشيخ محمود عبد الله', $callItem['subtitle']);
        $this->assertSame('-18 دقيقة', $callItem['minutes']);
        $this->assertSame('out', $callItem['type']);
        $this->assertSame('call', $callItem['icon_type']);

        // Instant Call fallback
        $callFallbackItem = $items->first(fn ($i) => $i['id'] === $callFallbackId && $i['title'] === 'مكالمة مباشرة');
        $this->assertNotNull($callFallbackItem);
        $this->assertSame('استهلاك رصيد مكالمة مباشرة', $callFallbackItem['subtitle']);
        $this->assertSame('-9 دقيقة', $callFallbackItem['minutes']);
        $this->assertSame('out', $callFallbackItem['type']);
        $this->assertSame('call', $callFallbackItem['icon_type']);

        // Booked Session with teacher (actual_duration = 28)
        $bookingItem = $items->first(fn ($i) => $i['id'] === $bookingWithTeacherId && $i['title'] === 'جلسة محجوزة');
        $this->assertNotNull($bookingItem);
        $this->assertSame('جلسة مع المعلم الشيخ طارق السيد', $bookingItem['subtitle']);
        $this->assertSame('-28 دقيقة', $bookingItem['minutes']);
        $this->assertSame('out', $bookingItem['type']);
        $this->assertSame('call', $bookingItem['icon_type']);

        // Booked Session with soft-deleted teacher + deducted_minutes fallback (30)
        $bookingArchivedItem = $items->first(fn ($i) => $i['id'] === $bookingArchivedTeacherId && $i['title'] === 'جلسة محجوزة');
        $this->assertNotNull($bookingArchivedItem);
        $this->assertSame('جلسة مع المعلم الشيخ حسن سالم', $bookingArchivedItem['subtitle']);
        $this->assertSame('-30 دقيقة', $bookingArchivedItem['minutes']);
        $this->assertSame('out', $bookingArchivedItem['type']);
        $this->assertSame('call', $bookingArchivedItem['icon_type']);

        // Booked Session fallback when slot/teacher missing
        $bookingFallbackItem = $items->first(fn ($i) => $i['id'] === $bookingFallbackId && $i['title'] === 'جلسة محجوزة');
        $this->assertNotNull($bookingFallbackItem);
        $this->assertSame('استهلاك رصيد جلسة محجوزة', $bookingFallbackItem['subtitle']);
        $this->assertSame('-25 دقيقة', $bookingFallbackItem['minutes']);
        $this->assertSame('out', $bookingFallbackItem['type']);
        $this->assertSame('call', $bookingFallbackItem['icon_type']);

        // O(1) N+1 invariance proof: adding 6 more calls & 6 more bookings MUST execute zero extra SQL queries
        for ($i = 1; $i <= 6; $i++) {
            DB::table('call_sessions')->insert([
                'student_id' => $student->id,
                'teacher_id' => $i % 2 === 0 ? $teacher1->id : $teacher2->id,
                'channel_name' => "call_extra_{$i}",
                'duration_minutes' => 5,
                'status' => 'ended',
                'started_at' => Carbon::parse("2026-12-19 10:0{$i}:00"),
            ]);
            DB::table('slot_bookings')->insert([
                'user_id' => $student->id,
                'teacher_slot_id' => $i % 2 === 0 ? $slot1->id : $slot2->id,
                'deducted_minutes' => 30,
                'actual_duration' => 30,
                'status' => 'completed',
                'started_at' => Carbon::parse("2026-12-19 12:0{$i}:00"),
            ]);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson('/api/student/wallet/transactions')->assertOk()->assertJsonCount(17, 'data');
        $dataQueriesSecondRun = collect(DB::getQueryLog())
            ->reject(fn (array $q) => preg_match('/pragma_|^pragma\b|sqlite_master|sqlite_schema/i', $q['query']) === 1)
            ->count();
        DB::disableQueryLog();

        $this->assertSame($dataQueriesFirstRun, $dataQueriesSecondRun, 'Query count must stay O(1) as transactions grow.');
    }

    public function test_3_strictly_excludes_invalid_incomplete_zero_minute_and_unpaid_rows(): void
    {
        $student = $this->createStudent('خالد عمر', 'exclusions@wartil.com');
        $sender = $this->createStudent('مرسل الهدية', 'sender@wartil.com');
        $teacher = $this->createTeacher('الشيخ علي إبراهيم', 'teacher.ex@wartil.com');

        $slot = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => '2026-12-20',
            'start_time' => '18:00:00',
            'end_time' => '18:30:00',
            'is_booked' => true,
        ]);

        $validPkg = Package::create(['name' => 'باقة صالحة', 'base_minutes' => 60, 'bonus_minutes' => 0, 'validity_days' => 30]);
        $zeroPkg = Package::create(['name' => 'باقة صفرية', 'base_minutes' => 0, 'bonus_minutes' => 0, 'validity_days' => 30]);

        // Invalid calls: ALL MUST BE EXCLUDED
        DB::table('call_sessions')->insert([
            ['student_id' => $student->id, 'teacher_id' => $teacher->id, 'duration_minutes' => 0, 'status' => 'ended', 'started_at' => now()],
            ['student_id' => $student->id, 'teacher_id' => $teacher->id, 'duration_minutes' => 15, 'status' => 'cancelled', 'started_at' => now()],
            ['student_id' => $student->id, 'teacher_id' => $teacher->id, 'duration_minutes' => 20, 'status' => 'rejected', 'started_at' => now()],
            ['student_id' => $student->id, 'teacher_id' => $teacher->id, 'duration_minutes' => 10, 'status' => 'missed', 'started_at' => now()],
            ['student_id' => $student->id, 'teacher_id' => $teacher->id, 'duration_minutes' => 12, 'status' => 'ongoing', 'started_at' => now()],
            ['student_id' => $student->id, 'teacher_id' => $teacher->id, 'duration_minutes' => 8, 'status' => 'initiated', 'started_at' => now()],
        ]);

        // Invalid slot_bookings: ALL MUST BE EXCLUDED (including cancelled with deducted_minutes > 0!)
        DB::table('slot_bookings')->insert([
            ['user_id' => $student->id, 'teacher_slot_id' => $slot->id, 'deducted_minutes' => 30, 'actual_duration' => 30, 'status' => 'scheduled', 'started_at' => now()],
            ['user_id' => $student->id, 'teacher_slot_id' => $slot->id, 'deducted_minutes' => 30, 'actual_duration' => 15, 'status' => 'ongoing', 'started_at' => now()],
            ['user_id' => $student->id, 'teacher_slot_id' => $slot->id, 'deducted_minutes' => 30, 'actual_duration' => 0, 'status' => 'cancelled', 'started_at' => now()],
            ['user_id' => $student->id, 'teacher_slot_id' => $slot->id, 'deducted_minutes' => 30, 'actual_duration' => 0, 'status' => 'missed', 'started_at' => now()],
            ['user_id' => $student->id, 'teacher_slot_id' => $slot->id, 'deducted_minutes' => 0, 'actual_duration' => 0, 'status' => 'completed', 'started_at' => now()],
        ]);

        // Invalid user_packages: unpaid/pending/failed/cancelled, orphaned package_id, and 0-minute package
        DB::table('user_packages')->insert([
            ['user_id' => $student->id, 'package_id' => $validPkg->id, 'remaining_minutes' => 60, 'status' => 'pending', 'is_gift' => false, 'created_at' => now(), 'updated_at' => now()],
            ['user_id' => $student->id, 'package_id' => $validPkg->id, 'remaining_minutes' => 60, 'status' => 'failed', 'is_gift' => false, 'created_at' => now(), 'updated_at' => now()],
            ['user_id' => $student->id, 'package_id' => $validPkg->id, 'remaining_minutes' => 60, 'status' => 'cancelled', 'is_gift' => false, 'created_at' => now(), 'updated_at' => now()],
            ['user_id' => $student->id, 'package_id' => 999999, 'remaining_minutes' => 60, 'status' => 'active', 'is_gift' => false, 'created_at' => now(), 'updated_at' => now()],
            ['user_id' => $student->id, 'package_id' => $zeroPkg->id, 'remaining_minutes' => 0, 'status' => 'active', 'is_gift' => false, 'created_at' => now(), 'updated_at' => now()],
        ]);

        // Invalid gift_cards: unclaimed, unpaid pending, failed payment, or 0-minute gift
        DB::table('gift_cards')->insert([
            ['sender_id' => $sender->id, 'claimed_by_user_id' => $student->id, 'package_id' => $validPkg->id, 'minutes' => 60, 'payment_status' => 'paid', 'status' => 'active', 'claimed_at' => now()],
            ['sender_id' => $sender->id, 'claimed_by_user_id' => $student->id, 'package_id' => $validPkg->id, 'minutes' => 60, 'payment_status' => 'pending', 'status' => 'claimed', 'claimed_at' => now()],
            ['sender_id' => $sender->id, 'claimed_by_user_id' => $student->id, 'package_id' => $validPkg->id, 'minutes' => 60, 'payment_status' => 'failed', 'status' => 'claimed', 'claimed_at' => now()],
            ['sender_id' => $sender->id, 'claimed_by_user_id' => $student->id, 'package_id' => null, 'minutes' => 0, 'payment_status' => 'paid', 'status' => 'claimed', 'claimed_at' => now()],
        ]);

        Sanctum::actingAs($student);

        $this->getJson('/api/student/wallet/transactions')
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonCount(0, 'data');
    }

    public function test_4_mathematical_reconciliation_with_learning_stats_and_wallet_in_without_gift_double_counting(): void
    {
        Setting::create([
            'teacher_application_status' => 'open',
            'free_minutes_enabled' => true,
            'free_minutes_amount' => 10,
            'free_minutes_validity_days' => 30,
        ]);

        $student = $this->createStudent('عبد الله مصطفى', 'reconcile@wartil.com');
        $giftSender = $this->createStudent('سعد الكريم', 'gift.sender@wartil.com');
        $teacher = $this->createTeacher('الشيخ كريم نبيل', 'teacher.rec@wartil.com');

        $pkg120 = Package::create(['name' => 'باقة التميز', 'base_minutes' => 100, 'bonus_minutes' => 20, 'validity_days' => 30]);
        $pkg90 = Package::create(['name' => 'باقة الإتقان', 'base_minutes' => 60, 'bonus_minutes' => 30, 'validity_days' => 30]);

        // --- IN CREDITS (Total real active original minutes = 460) ---
        // 1. Welcome Free Minutes: +10
        $welcomeUp = UserPackage::create([
            'user_id' => $student->id,
            'package_id' => null,
            'remaining_minutes' => 10,
            'expires_at' => now()->addDays(25),
            'status' => 'active',
            'is_gift' => true,
        ]);
        $welcomeUp->forceFill(['created_at' => Carbon::parse('2026-12-01 09:00:00')])->save();

        // 2. Paid Package Purchase #1 (10 days earlier, same package_id as gift claimed later -> MUST NOT be deduplicated!): +120
        $paidUp1 = UserPackage::create([
            'user_id' => $student->id,
            'package_id' => $pkg120->id,
            'remaining_minutes' => 48,
            'expires_at' => now()->addDays(20),
            'status' => 'active',
            'is_gift' => false,
        ]);
        $paidUp1->forceFill(['created_at' => Carbon::parse('2026-12-05 10:00:00')])->save();

        // 3. Paid Package Purchase #2: +120
        $paidUp2 = UserPackage::create([
            'user_id' => $student->id,
            'package_id' => $pkg120->id,
            'remaining_minutes' => 120,
            'expires_at' => now()->addDays(28),
            'status' => 'active',
            'is_gift' => false,
        ]);
        $paidUp2->forceFill(['created_at' => Carbon::parse('2026-12-10 11:00:00')])->save();

        // 4. Admin Gift Package: +90
        $adminGiftUp = UserPackage::create([
            'user_id' => $student->id,
            'package_id' => $pkg90->id,
            'remaining_minutes' => 90,
            'expires_at' => now()->addDays(29),
            'status' => 'active',
            'is_gift' => true,
        ]);
        $adminGiftUp->forceFill(['created_at' => Carbon::parse('2026-12-12 12:00:00')])->save();

        // 5. Claimed User-to-User GiftCard (+120) + its companion UserPackage created by GiftController::claimGift()
        //    Previously this was DOUBLE-COUNTED (+240 -> 580 instead of 460)!
        $claimTime = Carbon::parse('2026-12-15 14:00:00');
        $giftClaimedUp = UserPackage::create([
            'user_id' => $student->id,
            'package_id' => $pkg120->id,
            'remaining_minutes' => 120,
            'expires_at' => now()->addDays(30),
            'status' => 'active',
            'is_gift' => false,
        ]);
        $giftClaimedUp->forceFill(['created_at' => $claimTime->copy()->addSeconds(1)])->save();

        DB::table('gift_cards')->insert([
            'sender_id' => $giftSender->id,
            'package_id' => $pkg120->id,
            'minutes' => 120,
            'price' => 100,
            'recipient_name' => $student->name,
            'occasion' => 'هدية مباركة',
            'payment_status' => 'paid',
            'status' => 'claimed',
            'claimed_by_user_id' => $student->id,
            'claimed_at' => $claimTime,
            'created_at' => $claimTime->copy()->subHour(),
            'updated_at' => $claimTime,
        ]);

        // --- OUT CONSUMPTION (38m instant calls + 34m booked sessions = 72m) ---
        $slot1 = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => '2026-12-18',
            'start_time' => '18:00:00',
            'end_time' => '18:30:00',
            'is_booked' => true,
        ]);
        $slot2 = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => '2026-12-19',
            'start_time' => '19:00:00',
            'end_time' => '19:30:00',
            'is_booked' => true,
        ]);

        DB::table('call_sessions')->insert([
            ['student_id' => $student->id, 'teacher_id' => $teacher->id, 'duration_minutes' => 15, 'status' => 'ended', 'started_at' => Carbon::parse('2026-12-16 16:00:00')],
            ['student_id' => $student->id, 'teacher_id' => $teacher->id, 'duration_minutes' => 23, 'status' => 'ended', 'started_at' => Carbon::parse('2026-12-17 17:00:00')],
        ]);

        DB::table('slot_bookings')->insert([
            ['user_id' => $student->id, 'teacher_slot_id' => $slot1->id, 'deducted_minutes' => 30, 'actual_duration' => 30, 'status' => 'completed', 'started_at' => Carbon::parse('2026-12-18 18:00:00')],
            ['user_id' => $student->id, 'teacher_slot_id' => $slot2->id, 'deducted_minutes' => 30, 'actual_duration' => 4, 'status' => 'completed', 'started_at' => Carbon::parse('2026-12-19 19:00:00')],
            // Cancelled booking MUST NOT emit phantom +30 refund inflation
            ['user_id' => $student->id, 'teacher_slot_id' => $slot2->id, 'deducted_minutes' => 30, 'actual_duration' => 0, 'status' => 'cancelled', 'started_at' => Carbon::parse('2026-12-19 20:00:00')],
        ]);

        // Group Maqra'a session (free group attendance; tracked in learning_stats, NOT wallet package minutes)
        DB::table('session_students')->insert([
            'recitation_session_id' => 1,
            'user_id' => $student->id,
            'joined_at' => Carbon::parse('2026-12-19 21:00:00'),
            'left_at' => Carbon::parse('2026-12-19 21:05:00'),
        ]);

        Sanctum::actingAs($student);

        $transactionsRes = $this->getJson('/api/student/wallet/transactions')->assertOk();
        $walletRes = $this->getJson('/api/student/wallet')->assertOk();
        $stats = app(StudentLearningStatsService::class)->getStats($student);

        $items = collect($transactionsRes->json('data'));

        // Exact 5 `in` transactions (Welcome + Paid #1 + Paid #2 + Admin Gift + Claimed GiftCard ONCE) + 4 `out` transactions (2 calls + 2 bookings) = 9 items
        $this->assertCount(9, $items);

        $outItems = $items->where('type', 'out');
        $inItems = $items->where('type', 'in');

        $this->assertCount(4, $outItems);
        $this->assertCount(5, $inItems);

        // 1. OUT reconciliation proof: sum(out) === call_minutes + booking_minutes from StudentLearningStatsService
        $sumOutMinutes = $outItems->sum(fn (array $item) => $this->parseSignedMinutes($item['minutes']));
        $expectedOutMinutes = $stats['call_minutes'] + $stats['booking_minutes'];

        $this->assertSame(38, $stats['call_minutes']);
        $this->assertSame(34, $stats['booking_minutes']);
        $this->assertSame(72, $expectedOutMinutes);
        $this->assertSame($expectedOutMinutes, $sumOutMinutes);

        // 2. IN reconciliation proof: sum(in) === 460 === wallet.summary.total_original_minutes (ZERO 580 double-count!)
        $sumInMinutes = $inItems->sum(fn (array $item) => $this->parseSignedMinutes($item['minutes']));
        $walletOriginalMinutes = $walletRes->json('data.summary.total_original_minutes');

        $this->assertSame(460, $walletOriginalMinutes);
        $this->assertSame($walletOriginalMinutes, $sumInMinutes);

        // 3. Verify claimed gift appears ONCE as 'هدية مستلمة' and companion UserPackage is NOT duplicated as 'شراء باقة'
        $receivedGiftItems = $inItems->where('title', 'هدية مستلمة');
        $purchasedItems = $inItems->where('title', 'شراء باقة: باقة التميز');
        $adminGiftItems = $inItems->where('title', 'هدية من الإدارة: باقة الإتقان');
        $welcomeItems = $inItems->where('title', 'دقائق مجانية');

        $this->assertCount(1, $receivedGiftItems);
        $this->assertSame('من: سعد الكريم', $receivedGiftItems->first()['subtitle']);
        $this->assertSame('+120 دقيقة', $receivedGiftItems->first()['minutes']);
        $this->assertSame('gift_received', $receivedGiftItems->first()['icon_type']);

        // Paid #1 and Paid #2 preserved, while gift-spawned UserPackage was cleanly suppressed
        $this->assertCount(2, $purchasedItems);
        foreach ($purchasedItems as $purchased) {
            $this->assertSame('إضافة رصيد دقائق', $purchased['subtitle']);
            $this->assertSame('purchase', $purchased['icon_type']);
        }

        $this->assertCount(1, $adminGiftItems);
        $this->assertSame('باقة هدية مضافة لحسابك', $adminGiftItems->first()['subtitle']);
        $this->assertSame('gift_received', $adminGiftItems->first()['icon_type']);

        $this->assertCount(1, $welcomeItems);
        $this->assertSame('رصيد ترحيبي مجاني', $welcomeItems->first()['subtitle']);
        $this->assertSame('gift_received', $welcomeItems->first()['icon_type']);
    }

    public function test_5_chronological_descending_sorting_handles_same_day_am_pm_boundaries_accurately(): void
    {
        $student = $this->createStudent('طارق حسام', 'sorting@wartil.com');
        $teacher = $this->createTeacher('الشيخ ناصر فؤاد', 'teacher.sort@wartil.com');

        $slot = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => '2026-12-20',
            'start_time' => '14:30:00',
            'end_time' => '15:00:00',
            'is_booked' => true,
        ]);

        // Insert intentionally out of chronological order across tricky 12-hour AM/PM boundaries on the SAME day:
        //  - 12:05 AM (00:05)
        //  - 11:50 AM (11:50)
        //  - 12:15 PM (12:15)
        //  - 02:30 PM (14:30)
        //  - 11:55 PM (23:55)
        DB::table('call_sessions')->insert([
            [
                'student_id' => $student->id,
                'teacher_id' => $teacher->id,
                'duration_minutes' => 11,
                'status' => 'ended',
                'started_at' => Carbon::parse('2026-12-20 11:50:00'),
            ],
            [
                'student_id' => $student->id,
                'teacher_id' => $teacher->id,
                'duration_minutes' => 23,
                'status' => 'ended',
                'started_at' => Carbon::parse('2026-12-20 23:55:00'),
            ],
            [
                'student_id' => $student->id,
                'teacher_id' => $teacher->id,
                'duration_minutes' => 5,
                'status' => 'ended',
                'started_at' => Carbon::parse('2026-12-20 00:05:00'),
            ],
            [
                'student_id' => $student->id,
                'teacher_id' => $teacher->id,
                'duration_minutes' => 12,
                'status' => 'ended',
                'started_at' => Carbon::parse('2026-12-20 12:15:00'),
            ],
        ]);

        DB::table('slot_bookings')->insert([
            'user_id' => $student->id,
            'teacher_slot_id' => $slot->id,
            'deducted_minutes' => 30,
            'actual_duration' => 30,
            'status' => 'completed',
            'started_at' => Carbon::parse('2026-12-20 14:30:00'),
        ]);

        Sanctum::actingAs($student);

        $response = $this->getJson('/api/student/wallet/transactions')->assertOk();
        $data = $response->json('data');

        $this->assertCount(5, $data);

        // Strict descending Unix timestamp order:
        // 11:55 PM -> 02:30 PM -> 12:15 PM -> 11:50 AM -> 12:05 AM
        $this->assertSame([
            '2026-12-20 11:55 PM',
            '2026-12-20 02:30 PM',
            '2026-12-20 12:15 PM',
            '2026-12-20 11:50 AM',
            '2026-12-20 12:05 AM',
        ], array_column($data, 'datetime'));

        $this->assertSame([
            '-23 دقيقة',
            '-30 دقيقة',
            '-12 دقيقة',
            '-11 دقيقة',
            '-5 دقيقة',
        ], array_column($data, 'minutes'));
    }

    public function test_6_zero_regression_exact_json_schema_keys_types_and_formats(): void
    {
        Setting::create([
            'teacher_application_status' => 'open',
            'free_minutes_enabled' => true,
            'free_minutes_amount' => 10,
            'free_minutes_validity_days' => 30,
        ]);

        $student = $this->createStudent('سلمان فهد', 'contract@wartil.com');
        $sender = $this->createStudent('أنس عادل', 'contract.sender@wartil.com');
        $teacher = $this->createTeacher('الشيخ إبراهيم زكي', 'contract.teacher@wartil.com');

        $pkg = Package::create(['name' => 'باقة النور', 'base_minutes' => 60, 'bonus_minutes' => 15, 'validity_days' => 30]);
        $slot = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => '2026-12-21',
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'is_booked' => true,
        ]);

        // Create 1 of every transaction type
        UserPackage::create(['user_id' => $student->id, 'package_id' => null, 'remaining_minutes' => 10, 'status' => 'active', 'is_gift' => true]);
        UserPackage::create(['user_id' => $student->id, 'package_id' => $pkg->id, 'remaining_minutes' => 75, 'status' => 'active', 'is_gift' => false]);
        UserPackage::create(['user_id' => $student->id, 'package_id' => $pkg->id, 'remaining_minutes' => 75, 'status' => 'active', 'is_gift' => true]);

        DB::table('gift_cards')->insert([
            'sender_id' => $sender->id,
            'package_id' => null,
            'minutes' => 45,
            'price' => 50,
            'recipient_name' => $student->name,
            'occasion' => 'تكريم',
            'payment_status' => 'paid',
            'status' => 'claimed',
            'claimed_by_user_id' => $student->id,
            'claimed_at' => Carbon::parse('2026-12-21 10:00:00'),
        ]);

        DB::table('call_sessions')->insert([
            'student_id' => $student->id,
            'teacher_id' => $teacher->id,
            'duration_minutes' => 14,
            'status' => 'ended',
            'started_at' => Carbon::parse('2026-12-21 11:00:00'),
        ]);

        DB::table('slot_bookings')->insert([
            'user_id' => $student->id,
            'teacher_slot_id' => $slot->id,
            'deducted_minutes' => 30,
            'actual_duration' => 30,
            'status' => 'completed',
            'started_at' => Carbon::parse('2026-12-21 09:00:00'),
        ]);

        Sanctum::actingAs($student);

        $response = $this->getJson('/api/student/wallet/transactions')->assertOk();

        // Exact top-level envelope
        $payload = $response->json();
        $this->assertSame(['status', 'message', 'data'], array_keys($payload));
        $this->assertTrue($payload['status']);
        $this->assertSame('تم جلب سجل العمليات بنجاح.', $payload['message']);
        $this->assertIsArray($payload['data']);
        $this->assertCount(6, $payload['data']);

        $expectedItemKeys = ['id', 'title', 'subtitle', 'minutes', 'type', 'datetime', 'icon_type'];
        $allowedIconTypes = ['call', 'purchase', 'gift_received'];

        foreach ($payload['data'] as $item) {
            $this->assertSame($expectedItemKeys, array_keys($item));
            $this->assertIsInt($item['id']);
            $this->assertIsString($item['title']);
            $this->assertNotSame('', trim($item['title']));
            $this->assertIsString($item['subtitle']);
            $this->assertNotSame('', trim($item['subtitle']));
            $this->assertIsString($item['minutes']);
            $this->assertContains($item['type'], ['in', 'out']);
            $this->assertMatchesRegularExpression(
                $item['type'] === 'out' ? '/^-\d+(?:\.\d+)? دقيقة$/u' : '/^\+\d+(?:\.\d+)? دقيقة$/u',
                $item['minutes']
            );
            $this->assertIsString($item['datetime']);
            $this->assertMatchesRegularExpression(
                '/^\d{4}-\d{2}-\d{2} (0[1-9]|1[0-2]):[0-5]\d (AM|PM)$/',
                $item['datetime']
            );
            $this->assertContains($item['icon_type'], $allowedIconTypes);
            $this->assertArrayNotHasKey('sort_timestamp', $item);
            $this->assertArrayNotHasKey('sort_date', $item);
        }
    }
}
