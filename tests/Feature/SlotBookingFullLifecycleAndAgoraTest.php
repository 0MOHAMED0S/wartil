<?php

namespace Tests\Feature;

use App\Events\NewRatingReceived;
use App\Events\NewSlotBooked;
use App\Events\StudentJoinedSession;
use App\Events\StudentLeftSession;
use App\Events\TeacherCancelledSlot;
use App\Events\TeacherEndedSession;
use App\Events\TeacherStartedSession;
use App\Models\CallSession;
use App\Models\Country;
use App\Models\Rating;
use App\Models\SlotBooking;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Teacher_application;
use App\Models\TeacherCategory;
use App\Models\TeacherReport;
use App\Models\TeacherSlot;
use App\Models\User;
use App\Models\UserPackage;
use App\Services\AgoraService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Peterujah\Agora\Privileges;
use Peterujah\Agora\Util;
use Tests\TestCase;

class SlotBookingFullLifecycleAndAgoraTest extends TestCase
{
    private const TEST_APP_ID = '0123456789abcdef0123456789abcdef';

    private const TEST_APP_CERT = 'fedcba9876543210fedcba9876543210';

    private const RECORDING_BASE = 'https://api.agora.io/v1/apps/0123456789abcdef0123456789abcdef/cloud_recording';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.agora.app_id' => self::TEST_APP_ID,
            'services.agora.app_certificate' => self::TEST_APP_CERT,
            'services.agora.customer_id' => 'agora_slot_cust',
            'services.agora.customer_certificate' => 'agora_slot_secret',
            'services.agora.recorder_uid' => 2000000999,
            'services.agora.timeout' => 10,
            'services.agora.storage_vendor' => 11,
            'services.agora.storage_region' => 0,
            'services.agora.storage_bucket' => 'wartil-r2-slots',
            'services.agora.storage_access_key' => 'r2_slot_access',
            'services.agora.storage_secret_key' => 'r2_slot_secret',
            'services.agora.storage_endpoint' => 'https://acc123.r2.cloudflarestorage.com',
            'services.agora.public_url' => 'https://media.wartil.com',
            'app.debug' => false,
        ]);

        Schema::dropAllTables();

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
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
            $table->string('currency_code')->default('EGP');
            $table->string('currency_name')->default('Currency');
            $table->string('currency_symbol')->nullable()->default('ج.م');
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
            $table->decimal('salary', 8, 2)->default(100);
            $table->decimal('balance', 10, 2)->default(0);
            $table->string('profile_photo_path')->nullable();
            $table->integer('minutes')->default(0);
            $table->boolean('is_online')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('user_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->unsignedBigInteger('package_id')->nullable();
            $table->decimal('remaining_minutes', 8, 2)->default(0);
            $table->timestamp('expires_at')->nullable();
            $table->string('status')->default('active');
            $table->boolean('is_gift')->default(false);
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
            $table->text('agora_resource_id')->nullable();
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
            $table->integer('deducted_minutes')->default(30);
            $table->string('status')->default('scheduled');
            $table->string('channel_name')->nullable();
            $table->text('agora_resource_id')->nullable();
            $table->string('agora_sid')->nullable();
            $table->text('recording_url')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->integer('actual_duration')->default(0);
            $table->string('student_region')->nullable();
            $table->decimal('teacher_earnings', 10, 2)->default(0);
            $table->timestamp('student_joined_at')->nullable();
            $table->timestamp('teacher_joined_at')->nullable();
            $table->timestamps();
        });

        Schema::create('ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('teacher_id');
            $table->unsignedTinyInteger('rating')->default(5);
            $table->text('comment')->nullable();
            $table->morphs('rateable');
            $table->timestamps();
        });

        Schema::create('teacher_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id');
            $table->foreignId('student_id')->nullable();
            $table->nullableMorphs('reportable');
            $table->text('report')->nullable();
            $table->timestamps();
        });
    }

    private function longResourceId(string $tag): string
    {
        return 'res_'.$tag.'_'.str_repeat('A1b2C3d4E5f6G7h8I9j0K1l2M3n4O5p6', 10);
    }

    private function unpackToken(string $token): array
    {
        $this->assertStringStartsWith('007', $token);
        $raw = zlib_decode(base64_decode(substr($token, 3)));
        Util::unpackString($raw); // signature
        Util::unpackString($raw); // appId
        Util::unpackUint32($raw); // issueTs
        $expire = Util::unpackUint32($raw);
        Util::unpackUint32($raw); // salt
        Util::unpackUint16($raw); // serviceCount
        Util::unpackUint16($raw); // serviceType
        $privileges = Util::unpackMapUint32($raw);
        $channel = Util::unpackString($raw);
        $account = Util::unpackString($raw);

        return [
            'expire' => $expire,
            'privileges' => $privileges,
            'channel' => $channel,
            'account' => $account,
        ];
    }

    private function createCountry(string $name, string $code, string $currencyCode, string $region): Country
    {
        $country = Country::firstOrCreate(
            ['code' => $code],
            [
                'name' => $name,
                'currency_code' => $currencyCode,
                'currency_name' => $currencyCode,
                'currency_symbol' => $currencyCode,
                'rate_to_usd' => 1.0,
                'status' => true,
            ]
        );
        DB::table('countries')->where('id', $country->id)->update(['region' => $region]);

        return $country->fresh();
    }

    private function createStudent(Country $country, int $minutes = 60, string $name = 'Slot Student'): User
    {
        $user = User::create([
            'name' => $name,
            'email' => 'student_'.uniqid().'@example.com',
            'password' => bcrypt('Secret1234'),
            'role' => 'student',
        ]);

        Student::create([
            'user_id' => $user->id,
            'country_id' => $country->id,
        ]);

        if ($minutes > 0) {
            UserPackage::create([
                'user_id' => $user->id,
                'remaining_minutes' => $minutes,
                'expires_at' => now()->addDays(30),
                'status' => 'active',
            ]);
        }

        return $user->fresh(['studentProfile.country', 'country']);
    }

    /**
     * @return array{0: User, 1: Teacher}
     */
    private function createTeacher(float $egyptRate = 100, float $arabRate = 125, float $foreignRate = 150, string $name = 'Slot Teacher'): array
    {
        $category = TeacherCategory::create([
            'name' => 'Tier '.uniqid(),
            'egypt_rate' => $egyptRate,
            'arab_rate' => $arabRate,
            'foreign_rate' => $foreignRate,
        ]);

        $user = User::create([
            'name' => $name,
            'email' => 'teacher_'.uniqid().'@example.com',
            'password' => bcrypt('Secret1234'),
            'role' => 'teacher',
        ]);

        $application = Teacher_application::create([
            'full_name' => $name,
            'email' => $user->email,
            'status' => 'approved',
        ]);

        $teacher = Teacher::create([
            'user_id' => $user->id,
            'teacher_application_id' => $application->id,
            'category_id' => $category->id,
            'salary' => $egyptRate,
            'balance' => 0,
            'minutes' => 0,
            'is_online' => true,
        ]);

        return [$user, $teacher];
    }

    public function test_scenario_1_teacher_slot_crud_deduplication_and_protection(): void
    {
        [$teacherUser, $teacher] = $this->createTeacher();
        [$otherTeacherUser] = $this->createTeacher(100, 125, 150, 'Other Teacher');

        $tomorrow = now()->addDay()->toDateString();

        Sanctum::actingAs($teacherUser);

        // 1. Create 10:00 - 11:30 => 3 thirty-minute slots
        $this->postJson('/api/teacher/slots', [
            'date' => $tomorrow,
            'start_time' => '10:00',
            'end_time' => '11:30',
        ])->assertStatus(201)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.added_count', 3)
            ->assertJsonPath('data.date', $tomorrow);

        // 2. Duplicate submission adds 0 new slots
        $this->postJson('/api/teacher/slots', [
            'date' => $tomorrow,
            'start_time' => '10:00',
            'end_time' => '11:30',
        ])->assertStatus(201)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.added_count', 0);

        // 3. getMySlots returns grouped calendar + pagination
        $this->getJson('/api/teacher/my-slots')
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.pagination.total', 3)
            ->assertJsonCount(3, "data.calendar.{$tomorrow}");

        $slots = TeacherSlot::where('teacher_id', $teacher->id)->orderBy('start_time')->get();
        $slots[1]->update(['is_booked' => true]);

        // 4. Another teacher cannot delete this teacher's slot (404)
        Sanctum::actingAs($otherTeacherUser);
        $this->deleteJson("/api/teacher/slots/{$slots[0]->id}")->assertStatus(404);

        // 5. Teacher without profile fails cleanly (404, not 500)
        $orphanTeacher = User::create([
            'name' => 'Orphan Teacher',
            'email' => 'orphan_slot@example.com',
            'password' => bcrypt('Secret1234'),
            'role' => 'teacher',
        ]);
        Sanctum::actingAs($orphanTeacher);
        $this->deleteJson("/api/teacher/slots/{$slots[0]->id}")->assertStatus(404);

        // 6. Owner cannot delete a booked slot (422), CAN delete unbooked slot (200)
        Sanctum::actingAs($teacherUser);
        $this->deleteJson("/api/teacher/slots/{$slots[1]->id}")->assertStatus(422);
        $this->deleteJson("/api/teacher/slots/{$slots[0]->id}")->assertStatus(200);

        // 7. deleteDaySlots deletes only remaining unbooked slot, preserving booked slot
        $this->postJson('/api/teacher/slots-by-day', ['date' => $tomorrow])
            ->assertStatus(200)
            ->assertJsonPath('data.deleted_count', 1);

        $this->assertDatabaseHas('teacher_slots', ['id' => $slots[1]->id, 'is_booked' => true]);
        $this->assertSame(1, TeacherSlot::where('teacher_id', $teacher->id)->count());
    }

    public function test_scenario_2_student_booking_deduction_duplicate_protection_and_transaction_safety(): void
    {
        Notification::fake();
        Event::fake([NewSlotBooked::class]);

        $egypt = $this->createCountry('Egypt', 'EG', 'EGP', 'egypt');
        [$teacherUser, $teacher] = $this->createTeacher();
        $student = $this->createStudent($egypt, 30); // Exact 30 minutes
        $poorStudent = $this->createStudent($egypt, 10, 'Poor Student');

        $tomorrow = now()->addDay()->toDateString();
        $slot = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => $tomorrow,
            'start_time' => '14:00:00',
            'end_time' => '14:30:00',
            'is_booked' => false,
        ]);

        // 1. Insufficient minutes rejected (400), zero leaked DB transaction
        Sanctum::actingAs($poorStudent);
        $this->postJson('/api/student/book-slot', ['slot_id' => $slot->id])
            ->assertStatus(400)
            ->assertJsonPath('status', false);
        $this->assertSame(0, DB::transactionLevel());

        // 2. Valid booking succeeds, deducts 30 min -> exhausts package, generates valid Agora channel
        Sanctum::actingAs($student);
        $bookRes = $this->postJson('/api/student/book-slot', ['slot_id' => $slot->id])
            ->assertStatus(200)
            ->assertJsonPath('status', true);

        $channelName = $bookRes->json('data.booking.channel_name');
        $this->assertTrue(AgoraService::isValidChannelName($channelName));
        $this->assertTrue((bool) $slot->fresh()->is_booked);

        $pkg = UserPackage::where('user_id', $student->id)->firstOrFail();
        $this->assertEquals(0, (float) $pkg->remaining_minutes);
        $this->assertSame('exhausted', $pkg->status);

        // 3. Double-booking the same slot rejected (400), zero leaked DB transaction
        $anotherStudent = $this->createStudent($egypt, 60, 'Second Student');
        Sanctum::actingAs($anotherStudent);
        $this->postJson('/api/student/book-slot', ['slot_id' => $slot->id])
            ->assertStatus(400)
            ->assertJsonPath('status', false);
        $this->assertSame(0, DB::transactionLevel());
        $this->assertSame(1, SlotBooking::count());
    }

    public function test_scenario_3_teacher_cancellation_enforces_12h_rule_refunds_exhausted_package_and_allows_rebooking(): void
    {
        Notification::fake();
        Event::fake([NewSlotBooked::class, TeacherCancelledSlot::class]);

        $egypt = $this->createCountry('Egypt', 'EG', 'EGP', 'egypt');
        [$teacherUser, $teacher] = $this->createTeacher();
        $studentA = $this->createStudent($egypt, 30, 'Student A');
        $studentB = $this->createStudent($egypt, 60, 'Student B');

        // 1. Slot < 12 hours away cannot be cancelled by teacher (400)
        $soonStart = now()->addHours(6);
        $soonSlot = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => $soonStart->toDateString(),
            'start_time' => $soonStart->format('H:i:s'),
            'end_time' => $soonStart->copy()->addMinutes(30)->format('H:i:s'),
            'is_booked' => true,
        ]);
        SlotBooking::create([
            'user_id' => $studentA->id,
            'teacher_slot_id' => $soonSlot->id,
            'deducted_minutes' => 30,
            'status' => 'scheduled',
            'channel_name' => 'scheduled_soon_1',
        ]);

        Sanctum::actingAs($teacherUser);
        $this->postJson('/api/teacher/slots/cancel', ['slot_id' => $soonSlot->id])
            ->assertStatus(400)
            ->assertJsonPath('status', false);
        $this->assertSame(0, DB::transactionLevel());

        // 2. Slot >= 12 hours away booked by Student A (exhausting their 30-min package)
        $farStart = now()->addHours(24);
        $farSlot = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => $farStart->toDateString(),
            'start_time' => $farStart->format('H:i:s'),
            'end_time' => $farStart->copy()->addMinutes(30)->format('H:i:s'),
            'is_booked' => false,
        ]);

        Sanctum::actingAs($studentA);
        $this->postJson('/api/student/book-slot', ['slot_id' => $farSlot->id])->assertStatus(200);
        $pkgA = UserPackage::where('user_id', $studentA->id)->firstOrFail();
        $this->assertSame('exhausted', $pkgA->status);
        $this->assertEquals(0, (float) $pkgA->remaining_minutes);

        // Teacher cancels -> booking cancelled, slot freed, EXHAUSTED package reactivated with 30 min refunded!
        Sanctum::actingAs($teacherUser);
        $this->postJson('/api/teacher/slots/cancel', ['slot_id' => $farSlot->id])
            ->assertStatus(200)
            ->assertJsonPath('status', true);

        $pkgA->refresh();
        $this->assertSame('active', $pkgA->status);
        $this->assertEquals(30, (float) $pkgA->remaining_minutes);
        $this->assertFalse((bool) $farSlot->fresh()->is_booked);
        $this->assertSame('cancelled', SlotBooking::where('teacher_slot_id', $farSlot->id)->first()->status);

        // 3. Student B re-books the freed slot -> TeacherSlot::booking() resolves Student B's new booking!
        Sanctum::actingAs($studentB);
        $this->postJson('/api/student/book-slot', ['slot_id' => $farSlot->id])->assertStatus(200);
        $this->assertSame($studentB->id, $farSlot->fresh(['booking'])->booking->user_id);
        $this->assertSame('scheduled', $farSlot->fresh(['booking'])->booking->status);
    }

    public function test_scenario_4_full_booked_session_agora_r2_recording_tiered_earnings_and_history_visibility(): void
    {
        Notification::fake();
        Event::fake([
            TeacherStartedSession::class,
            StudentJoinedSession::class,
            StudentLeftSession::class,
            TeacherEndedSession::class,
        ]);

        $this->travelTo(now()->startOfSecond());

        $egypt = $this->createCountry('Egypt', 'EG', 'EGP', 'egypt');
        $saudi = $this->createCountry('Saudi Arabia', 'SA', 'SAR', 'arab');
        $usa = $this->createCountry('United States', 'US', 'USD', 'foreign');

        // Tier 1 teacher: 100 EGP/hr Egypt, 125 EGP/hr Arab, 150 EGP/hr Foreign
        [$teacherUser, $teacher] = $this->createTeacher(100, 125, 150);

        $egStudent = $this->createStudent($egypt, 60, 'Egyptian Student');
        $saStudent = $this->createStudent($saudi, 60, 'Saudi Student');
        $usStudent = $this->createStudent($usa, 60, 'Foreign Student');
        // Soft-delete the US student profile to verify withTrashed() still pays teacher accurately!
        Student::where('user_id', $usStudent->id)->firstOrFail()->delete();

        $resEg = $this->longResourceId('eg');
        $resSa = $this->longResourceId('sa');
        $resUs = $this->longResourceId('us');
        $this->assertGreaterThan(300, strlen($resEg));

        Http::fake([
            self::RECORDING_BASE.'/acquire' => Http::sequence()
                ->push(['resourceId' => $resEg], 200)
                ->push(['resourceId' => $resSa], 200)
                ->push(['resourceId' => $resUs], 200),
            self::RECORDING_BASE.'/resourceid/'.rawurlencode($resEg).'/mode/mix/start' => Http::response(['sid' => 'sid_eg'], 200),
            self::RECORDING_BASE.'/resourceid/'.rawurlencode($resEg).'/sid/sid_eg/mode/mix/stop' => Http::response([
                'serverResponse' => ['fileList' => 'records/sessions/sid_eg_egypt.m3u8'],
            ], 200),
            self::RECORDING_BASE.'/resourceid/'.rawurlencode($resSa).'/mode/mix/start' => Http::response(['sid' => 'sid_sa'], 200),
            self::RECORDING_BASE.'/resourceid/'.rawurlencode($resSa).'/sid/sid_sa/mode/mix/stop' => Http::response([
                'serverResponse' => [
                    'fileList' => [
                        ['fileName' => 'records/sessions/sid_sa_arab.m3u8', 'trackType' => 'audio_and_video'],
                    ],
                ],
            ], 200),
            self::RECORDING_BASE.'/resourceid/'.rawurlencode($resUs).'/mode/mix/start' => Http::response(['sid' => 'sid_us'], 200),
            self::RECORDING_BASE.'/resourceid/'.rawurlencode($resUs).'/sid/sid_us/mode/mix/stop' => Http::response([
                'serverResponse' => ['fileList' => 'records/sessions/sid_us_foreign.m3u8'],
            ], 200),
        ]);

        // --- A. Egyptian Student 30-min Booked Session (50.00 EGP) ---
        // Slot starts 4 minutes from now (verifies 5-minute early start alignment!)
        $egSlotStart = now()->addMinutes(4);
        $egSlot = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => $egSlotStart->toDateString(),
            'start_time' => $egSlotStart->format('H:i:s'),
            'end_time' => $egSlotStart->copy()->addMinutes(30)->format('H:i:s'),
            'is_booked' => true,
        ]);
        $egBooking = SlotBooking::create([
            'user_id' => $egStudent->id,
            'teacher_slot_id' => $egSlot->id,
            'deducted_minutes' => 30,
            'status' => 'scheduled',
            'channel_name' => 'scheduled_eg_'.$egSlotStart->timestamp,
            'started_at' => $egSlotStart,
        ]);

        // Teacher starts 4 minutes early -> allowed!
        Sanctum::actingAs($teacherUser);
        $startRes = $this->postJson('/api/teacher/bookings/start', ['call_session_id' => $egBooking->id])
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.channel', $egBooking->channel_name)
            ->assertJsonPath('data.uid', $teacherUser->id)
            ->assertJsonPath('data.is_recording', true);

        $teacherToken = $this->unpackToken($startRes->json('data.token'));
        $this->assertSame($egBooking->channel_name, $teacherToken['channel']);
        $this->assertSame((string) $teacherUser->id, $teacherToken['account']);
        $this->assertArrayHasKey(Privileges::RTC_PUBLISH_VIDEO_STREAM, $teacherToken['privileges']);
        $this->assertSame($resEg, $egBooking->fresh()->agora_resource_id);
        $this->assertSame('sid_eg', $egBooking->fresh()->agora_sid);

        // Student joins -> exact same channel, distinct UID
        Sanctum::actingAs($egStudent);
        $joinRes = $this->postJson('/api/student/bookings/join', ['call_session_id' => $egBooking->id])
            ->assertStatus(200)
            ->assertJsonPath('data.channel_name', $egBooking->channel_name)
            ->assertJsonPath('data.uid', $egStudent->id);

        $studentToken = $this->unpackToken($joinRes->json('data.agora_token'));
        $this->assertSame($egBooking->channel_name, $studentToken['channel']);
        $this->assertSame((string) $egStudent->id, $studentToken['account']);

        // Student leaves and rejoins cleanly while ongoing
        $this->postJson('/api/student/bookings/leave', ['call_session_id' => $egBooking->id])->assertStatus(200);
        $this->postJson('/api/student/bookings/join', ['call_session_id' => $egBooking->id])->assertStatus(200);

        // Travel 28 minutes -> Teacher ends session
        $this->travel(28)->minutes();
        Sanctum::actingAs($teacherUser);
        $endEgRes = $this->postJson('/api/teacher/bookings/end', ['call_session_id' => $egBooking->id])
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.duration', 28)
            ->assertJsonPath('data.recording_url', 'https://media.wartil.com/records/sessions/sid_eg_egypt.m3u8');

        $egBooking->refresh();
        $this->assertSame('completed', $egBooking->status);
        $this->assertSame('egypt', $egBooking->student_region);
        $this->assertEquals(50.00, (float) $egBooking->teacher_earnings); // 30 min @ 100 EGP/hr

        // Travel past end_time (started 4m early + 28m elapsed + 7m = 5m past end_time) so booking moves into history
        $this->travel(7)->minutes();

        // --- Verify History Visibility & Polymorphic is_reported ---
        // Create an UNRELATED report on a CallSession with the SAME numeric id => must NOT mark SlotBooking as reported!
        TeacherReport::create([
            'teacher_id' => $teacher->id,
            'student_id' => $egStudent->id,
            'reportable_type' => CallSession::class,
            'reportable_id' => $egBooking->id,
            'report' => 'Unrelated call report',
        ]);

        Sanctum::actingAs($egStudent);
        $this->getJson('/api/student/my-bookings/history')
            ->assertStatus(200)
            ->assertJsonPath('data.data.0.booking_id', $egBooking->id)
            ->assertJsonPath('data.data.0.recording_url', 'https://media.wartil.com/records/sessions/sid_eg_egypt.m3u8')
            ->assertJsonPath('data.data.0.duration', 28)
            ->assertJsonPath('data.data.0.is_reported', false);

        $this->getJson('/api/student/my-bookings')
            ->assertStatus(200)
            ->assertJsonPath('data.history.0.booking_id', $egBooking->id)
            ->assertJsonPath('data.history.0.session_record.recording_url', 'https://media.wartil.com/records/sessions/sid_eg_egypt.m3u8')
            ->assertJsonPath('data.history.0.session_record.is_available', true)
            ->assertJsonPath('data.history.0.session_record.is_reported', false);

        Sanctum::actingAs($teacherUser);
        $this->getJson('/api/teacher/bookings')
            ->assertStatus(200)
            ->assertJsonPath('data.history.0.booking_id', $egBooking->id)
            ->assertJsonPath('data.history.0.call_details.channel_name', $egBooking->channel_name)
            ->assertJsonPath('data.history.0.is_reported', false);

        // Now add an ACTUAL SlotBooking report -> is_reported flips to true everywhere!
        TeacherReport::create([
            'teacher_id' => $teacher->id,
            'student_id' => $egStudent->id,
            'reportable_type' => SlotBooking::class,
            'reportable_id' => $egBooking->id,
            'report' => 'Actual slot booking report',
        ]);

        $this->getJson('/api/teacher/bookings')
            ->assertStatus(200)
            ->assertJsonPath('data.history.0.is_reported', true);

        Sanctum::actingAs($egStudent);
        $this->getJson('/api/student/my-bookings/history')
            ->assertStatus(200)
            ->assertJsonPath('data.data.0.is_reported', true);

        // --- B. Arab Non-Egyptian Student 30-min Booked Session (62.50 EGP, array fileList) ---
        $saSlotStart = now();
        $saSlot = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => $saSlotStart->toDateString(),
            'start_time' => $saSlotStart->format('H:i:s'),
            'end_time' => $saSlotStart->copy()->addMinutes(30)->format('H:i:s'),
            'is_booked' => true,
        ]);
        $saBooking = SlotBooking::create([
            'user_id' => $saStudent->id,
            'teacher_slot_id' => $saSlot->id,
            'deducted_minutes' => 30,
            'status' => 'scheduled',
            'channel_name' => 'scheduled_sa_'.$saSlotStart->timestamp,
            'started_at' => $saSlotStart,
        ]);

        Sanctum::actingAs($teacherUser);
        $this->postJson('/api/teacher/bookings/start', ['call_session_id' => $saBooking->id])->assertStatus(200);
        $this->travel(30)->minutes();
        $this->postJson('/api/teacher/bookings/end', ['call_session_id' => $saBooking->id])
            ->assertStatus(200)
            ->assertJsonPath('data.recording_url', 'https://media.wartil.com/records/sessions/sid_sa_arab.m3u8');

        $saBooking->refresh();
        $this->assertSame('arab', $saBooking->student_region);
        $this->assertEquals(62.50, (float) $saBooking->teacher_earnings); // 30 min @ 125 EGP/hr

        // --- C. Non-Arab Foreign Student (soft-deleted profile!) 30-min Booked Session (75.00 EGP) ---
        $usSlotStart = now();
        $usSlot = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => $usSlotStart->toDateString(),
            'start_time' => $usSlotStart->format('H:i:s'),
            'end_time' => $usSlotStart->copy()->addMinutes(30)->format('H:i:s'),
            'is_booked' => true,
        ]);
        $usBooking = SlotBooking::create([
            'user_id' => $usStudent->id,
            'teacher_slot_id' => $usSlot->id,
            'deducted_minutes' => 30,
            'status' => 'scheduled',
            'channel_name' => 'scheduled_us_'.$usSlotStart->timestamp,
            'started_at' => $usSlotStart,
        ]);

        $this->postJson('/api/teacher/bookings/start', ['call_session_id' => $usBooking->id])->assertStatus(200);
        $this->travel(30)->minutes();
        $this->postJson('/api/teacher/bookings/end', ['call_session_id' => $usBooking->id])
            ->assertStatus(200)
            ->assertJsonPath('data.recording_url', 'https://media.wartil.com/records/sessions/sid_us_foreign.m3u8');

        $usBooking->refresh();
        $this->assertSame('foreign', $usBooking->student_region);
        $this->assertEquals(75.00, (float) $usBooking->teacher_earnings); // 30 min @ 150 EGP/hr

        // Cumulative teacher totals: 90 minutes, 187.50 EGP (50.00 + 62.50 + 75.00)
        $teacher->refresh();
        $this->assertSame(90, (int) $teacher->minutes);
        $this->assertEquals(187.50, (float) $teacher->balance);

        // Verify Wallet Earnings Report matches exact sum
        $this->getJson('/api/teacher/wallet/earnings-report')
            ->assertStatus(200)
            ->assertJsonPath('data.grand_total_earnings', 187.5);
    }

    public function test_scenario_5_resilience_early_join_auth_agora_failure_idempotency_cancelled_and_ratings(): void
    {
        Notification::fake();
        Event::fake([
            TeacherStartedSession::class,
            StudentJoinedSession::class,
            TeacherEndedSession::class,
            NewRatingReceived::class,
        ]);

        $this->travelTo(now()->startOfSecond());

        $egypt = $this->createCountry('Egypt', 'EG', 'EGP', 'egypt');
        [$teacherUser, $teacher] = $this->createTeacher(100, 125, 150);
        [$otherTeacherUser] = $this->createTeacher(100, 125, 150, 'Intruder Teacher');
        $student = $this->createStudent($egypt, 60, 'Booking Student');
        $otherStudent = $this->createStudent($egypt, 60, 'Intruder Student');

        // 1. Too early join (425) and too early start (400) when slot is 20 minutes away
        $earlyStart = now()->addMinutes(20);
        $earlySlot = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => $earlyStart->toDateString(),
            'start_time' => $earlyStart->format('H:i:s'),
            'end_time' => $earlyStart->copy()->addMinutes(30)->format('H:i:s'),
            'is_booked' => true,
        ]);
        $earlyBooking = SlotBooking::create([
            'user_id' => $student->id,
            'teacher_slot_id' => $earlySlot->id,
            'deducted_minutes' => 30,
            'status' => 'scheduled',
            'channel_name' => null, // Also test null channel_name auto-generation later!
            'started_at' => $earlyStart,
        ]);

        Sanctum::actingAs($student);
        $this->postJson('/api/student/bookings/join', ['call_session_id' => $earlyBooking->id])
            ->assertStatus(425)
            ->assertJsonPath('status', false);

        Sanctum::actingAs($teacherUser);
        $this->postJson('/api/teacher/bookings/start', ['call_session_id' => $earlyBooking->id])
            ->assertStatus(400)
            ->assertJsonPath('status', false);

        // 2. Unauthorized access (403) + zero leaked DB transaction on endBookedSession
        Sanctum::actingAs($otherStudent);
        $this->postJson('/api/student/bookings/join', ['call_session_id' => $earlyBooking->id])
            ->assertStatus(403);

        Sanctum::actingAs($otherTeacherUser);
        $this->postJson('/api/teacher/bookings/start', ['call_session_id' => $earlyBooking->id])
            ->assertStatus(403);
        $this->postJson('/api/teacher/bookings/end', ['call_session_id' => $earlyBooking->id])
            ->assertStatus(403);
        $this->assertSame(0, DB::transactionLevel());

        // 3. Move to start time: Agora acquire fails (500) -> session still starts, auto-generates channel_name, joins, ends & pays teacher!
        $this->travel(20)->minutes();
        Http::fake([
            self::RECORDING_BASE.'/acquire' => Http::response('Agora down', 500),
        ]);

        Sanctum::actingAs($teacherUser);
        $startFailRec = $this->postJson('/api/teacher/bookings/start', ['call_session_id' => $earlyBooking->id])
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.is_recording', false);

        $generatedChannel = $startFailRec->json('data.channel');
        $this->assertTrue(AgoraService::isValidChannelName($generatedChannel));
        $this->assertSame($generatedChannel, $earlyBooking->fresh()->channel_name);

        Sanctum::actingAs($student);
        $this->postJson('/api/student/bookings/join', ['call_session_id' => $earlyBooking->id])
            ->assertStatus(200)
            ->assertJsonPath('data.channel_name', $generatedChannel);

        $this->travel(15)->minutes();
        Sanctum::actingAs($teacherUser);
        $this->postJson('/api/teacher/bookings/end', ['call_session_id' => $earlyBooking->id])
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.duration', 15);

        $this->assertEquals(50.00, (float) $teacher->fresh()->balance);
        $this->assertSame(30, (int) $teacher->fresh()->minutes);

        // 4. Double endBookedSession idempotency -> 200, zero extra Agora stop, zero double pay, zero leaked transaction!
        $stopCount = 0;
        Http::fake([
            self::RECORDING_BASE.'/resourceid/res_idem/sid/sid_idem/mode/mix/stop' => function () use (&$stopCount) {
                $stopCount++;

                throw new ConnectionException('Simulated stop timeout');
            },
        ]);

        $idemSlot = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => now()->toDateString(),
            'start_time' => now()->format('H:i:s'),
            'end_time' => now()->copy()->addMinutes(30)->format('H:i:s'),
            'is_booked' => true,
        ]);
        $idemBooking = SlotBooking::create([
            'user_id' => $student->id,
            'teacher_slot_id' => $idemSlot->id,
            'deducted_minutes' => 30,
            'status' => 'ongoing',
            'channel_name' => 'scheduled_idem_1',
            'agora_resource_id' => 'res_idem',
            'agora_sid' => 'sid_idem',
            'teacher_joined_at' => now()->subMinutes(10),
        ]);

        // First endBookedSession: even with Agora stop timeout, succeeds & pays 50.00 EGP (total 100.00)
        $this->postJson('/api/teacher/bookings/end', ['call_session_id' => $idemBooking->id])
            ->assertStatus(200)
            ->assertJsonPath('status', true);

        // Second duplicate endBookedSession: idempotent, 0 extra stop calls, no double credit
        $this->postJson('/api/teacher/bookings/end', ['call_session_id' => $idemBooking->id])
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'هذه الجلسة منتهية مسبقاً.');

        $this->assertSame(0, DB::transactionLevel());
        $this->assertSame(1, $stopCount);
        $this->assertEquals(100.00, (float) $teacher->fresh()->balance);
        $this->assertSame(60, (int) $teacher->fresh()->minutes);

        // 5. Ending cancelled or missed booking is blocked (400) without paying teacher
        $cancelledBooking = SlotBooking::create([
            'user_id' => $student->id,
            'teacher_slot_id' => $idemSlot->id,
            'deducted_minutes' => 30,
            'status' => 'cancelled',
            'channel_name' => 'scheduled_cancelled_1',
        ]);
        $this->postJson('/api/teacher/bookings/end', ['call_session_id' => $cancelledBooking->id])
            ->assertStatus(400)
            ->assertJsonPath('status', false);
        $this->assertSame(0, DB::transactionLevel());
        $this->assertEquals(100.00, (float) $teacher->fresh()->balance);

        // 6. Post-session student rating (target_type = 'slot') + duplicate rejection + TeacherRatingController::index?type=slot
        Sanctum::actingAs($student);
        $this->postJson('/api/student/rate-teacher', [
            'teacher_id' => $teacher->id,
            'rating' => 5,
            'comment' => 'حصة رائعة وممتازة',
            'target_id' => $earlyBooking->id,
            'target_type' => 'slot',
        ])->assertStatus(200)
            ->assertJsonPath('status', true);

        // Duplicate rating rejected (400)
        $this->postJson('/api/student/rate-teacher', [
            'teacher_id' => $teacher->id,
            'rating' => 4,
            'target_id' => $earlyBooking->id,
            'target_type' => 'slot',
        ])->assertStatus(400);

        // Teacher views slot ratings via TeacherRatingController::index?type=slot
        Sanctum::actingAs($teacherUser);
        $this->getJson('/api/teacher/ratings?type=slot')
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.summary.average_rating', 5)
            ->assertJsonPath('data.summary.total_reviews', 1)
            ->assertJsonPath('data.summary.breakdown.slots', 1)
            ->assertJsonPath('data.reviews.data.0.source_type', 'slotbooking')
            ->assertJsonPath('data.reviews.data.0.source_id', $earlyBooking->id);
    }

    public function test_scenario_6_full_30_minute_window_entry_and_flags_for_both_teacher_and_student(): void
    {
        $egypt = $this->createCountry('Egypt', 'EG', 'EGP', 'egypt');
        [$teacherUser, $teacher] = $this->createTeacher(100, 125, 150, 'Window Sheikh');
        $student = $this->createStudent($egypt, 60, 'Window Student');

        $slotDate = '2026-12-20';
        $slot = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => $slotDate,
            'start_time' => '14:00:00',
            'end_time' => '14:30:00',
            'is_booked' => true,
        ]);

        $booking = SlotBooking::create([
            'user_id' => $student->id,
            'teacher_slot_id' => $slot->id,
            'deducted_minutes' => 30,
            'status' => 'scheduled',
            'channel_name' => 'scheduled_window_full_30m',
        ]);

        $acquireCount = 0;
        $startCount = 0;
        $resourceId = $this->longResourceId('win30');
        Http::fake(function ($request) use (&$acquireCount, &$startCount, $resourceId) {
            if (str_contains($request->url(), '/acquire')) {
                $acquireCount++;

                return Http::response(['resourceId' => $resourceId], 200);
            }
            if (str_contains($request->url(), '/mode/mix/start')) {
                $startCount++;

                return Http::response(['sid' => 'sid_win_30m'], 200);
            }

            return Http::response([], 200);
        });

        // 1. Before window (start_time - 6 min = 13:54:00): blocked cleanly, can_start/can_join = false
        $this->travelTo(\Carbon\Carbon::parse("{$slotDate} 13:54:00"));

        Sanctum::actingAs($teacherUser);
        $this->getJson('/api/teacher/soon')
            ->assertStatus(200)
            ->assertJsonPath('data.booking_id', $booking->id)
            ->assertJsonPath('data.call_details.can_start', false);
        $this->getJson('/api/teacher/bookings')
            ->assertStatus(200)
            ->assertJsonPath('data.upcoming.0.call_details.can_start', false);
        $this->postJson('/api/teacher/bookings/start', ['call_session_id' => $booking->id])
            ->assertStatus(400);

        Sanctum::actingAs($student);
        $this->getJson('/api/student/my-bookings/upcoming')
            ->assertStatus(200)
            ->assertJsonPath('data.data.0.booking_id', $booking->id)
            ->assertJsonPath('data.data.0.can_join', false);
        $this->postJson('/api/student/bookings/join', ['call_session_id' => $booking->id])
            ->assertStatus(425);

        // 2. Across the ENTIRE 30-minute window: -5m, 0m, +10m, +20m, +29m
        $timePoints = [
            "{$slotDate} 13:55:00", // start_time - 5 min
            "{$slotDate} 14:00:00", // start_time
            "{$slotDate} 14:10:00", // start_time + 10 min
            "{$slotDate} 14:20:00", // start_time + 20 min
            "{$slotDate} 14:29:00", // start_time + 29 min (1 min before end_time)
        ];

        foreach ($timePoints as $timePoint) {
            $this->travelTo(\Carbon\Carbon::parse($timePoint));

            // Teacher checks can_start = true & starts/rejoins with valid v007 token
            Sanctum::actingAs($teacherUser);
            $this->getJson('/api/teacher/soon')
                ->assertStatus(200)
                ->assertJsonPath('data.booking_id', $booking->id)
                ->assertJsonPath('data.is_past', false)
                ->assertJsonPath('data.call_details.can_start', true);

            $this->getJson('/api/teacher/bookings')
                ->assertStatus(200)
                ->assertJsonPath('data.upcoming.0.booking_id', $booking->id)
                ->assertJsonPath('data.upcoming.0.is_past', false)
                ->assertJsonPath('data.upcoming.0.call_details.can_start', true);

            $teacherStart = $this->postJson('/api/teacher/bookings/start', ['call_session_id' => $booking->id])
                ->assertStatus(200)
                ->assertJsonPath('status', true)
                ->assertJsonPath('data.channel', 'scheduled_window_full_30m')
                ->assertJsonPath('data.uid', $teacherUser->id)
                ->assertJsonPath('data.is_recording', true);
            $unpackedTeacher = $this->unpackToken($teacherStart->json('data.token'));
            $this->assertSame('scheduled_window_full_30m', $unpackedTeacher['channel']);
            $this->assertArrayHasKey(Privileges::RTC_PUBLISH_AUDIO_STREAM, $unpackedTeacher['privileges']);

            // Student checks can_join = true & joins/rejoins with valid v007 token
            Sanctum::actingAs($student);
            $this->getJson('/api/student/my-bookings/upcoming')
                ->assertStatus(200)
                ->assertJsonPath('data.data.0.booking_id', $booking->id)
                ->assertJsonPath('data.data.0.can_join', true);

            $studentJoin = $this->postJson('/api/student/bookings/join', ['call_session_id' => $booking->id])
                ->assertStatus(200)
                ->assertJsonPath('status', true)
                ->assertJsonPath('data.channel_name', 'scheduled_window_full_30m')
                ->assertJsonPath('data.uid', $student->id);
            $unpackedStudent = $this->unpackToken($studentJoin->json('data.agora_token'));
            $this->assertSame('scheduled_window_full_30m', $unpackedStudent['channel']);
            $this->assertArrayHasKey(Privileges::RTC_PUBLISH_VIDEO_STREAM, $unpackedStudent['privileges']);
        }

        // Recording started strictly once and first join timestamps preserved
        $this->assertSame(1, $acquireCount);
        $this->assertSame(1, $startCount);
        $booking->refresh();
        $this->assertSame("{$slotDate} 13:55:00", \Carbon\Carbon::parse($booking->teacher_joined_at)->toDateTimeString());
        $this->assertSame("{$slotDate} 13:55:00", \Carbon\Carbon::parse($booking->student_joined_at)->toDateTimeString());

        // 3. After end_time (14:31:00): no longer listed as upcoming/soonest
        $this->travelTo(\Carbon\Carbon::parse("{$slotDate} 14:31:00"));

        Sanctum::actingAs($teacherUser);
        $this->getJson('/api/teacher/soon')
            ->assertStatus(200)
            ->assertJsonPath('data', null);
        $this->getJson('/api/teacher/bookings')
            ->assertStatus(200)
            ->assertJsonCount(0, 'data.upcoming')
            ->assertJsonPath('data.history.0.booking_id', $booking->id)
            ->assertJsonPath('data.history.0.is_past', true)
            ->assertJsonPath('data.history.0.call_details.can_start', false);

        Sanctum::actingAs($student);
        $this->getJson('/api/student/my-bookings/upcoming')
            ->assertStatus(200)
            ->assertJsonCount(0, 'data.data');

        // 4. Once completed, both start and join are rejected with 400
        $booking->update(['status' => 'completed']);
        Sanctum::actingAs($teacherUser);
        $this->postJson('/api/teacher/bookings/start', ['call_session_id' => $booking->id])->assertStatus(400);
        Sanctum::actingAs($student);
        $this->postJson('/api/student/bookings/join', ['call_session_id' => $booking->id])->assertStatus(400);
    }

    public function test_scenario_7_student_enters_first_then_teacher_enters_late_at_minute_12(): void
    {
        $egypt = $this->createCountry('Egypt', 'EG', 'EGP', 'egypt');
        [$teacherUser, $teacher] = $this->createTeacher(100, 125, 150, 'Late Teacher');
        $student = $this->createStudent($egypt, 60, 'Early Student');

        $slotDate = '2026-12-20';
        $slot = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => $slotDate,
            'start_time' => '15:00:00',
            'end_time' => '15:30:00',
            'is_booked' => true,
        ]);

        $booking = SlotBooking::create([
            'user_id' => $student->id,
            'teacher_slot_id' => $slot->id,
            'deducted_minutes' => 30,
            'status' => 'scheduled',
            'channel_name' => 'scheduled_student_first_12m',
        ]);

        $acquireCount = 0;
        $startCount = 0;
        Http::fake(function ($request) use (&$acquireCount, &$startCount) {
            if (str_contains($request->url(), '/acquire')) {
                $acquireCount++;

                return Http::response(['resourceId' => $this->longResourceId('sfirst')], 200);
            }
            if (str_contains($request->url(), '/mode/mix/start')) {
                $startCount++;

                return Http::response(['sid' => 'sid_student_first'], 200);
            }

            return Http::response([], 200);
        });

        // Student joins FIRST at start_time + 2 min (15:02:00) -> status becomes ongoing
        $this->travelTo(\Carbon\Carbon::parse("{$slotDate} 15:02:00"));
        Sanctum::actingAs($student);

        $studentJoin = $this->postJson('/api/student/bookings/join', ['call_session_id' => $booking->id])
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.channel_name', 'scheduled_student_first_12m')
            ->assertJsonPath('data.uid', $student->id);
        $this->assertSame('scheduled_student_first_12m', $this->unpackToken($studentJoin->json('data.agora_token'))['channel']);

        $booking->refresh();
        $this->assertSame('ongoing', $booking->status);
        $this->assertSame("{$slotDate} 15:02:00", \Carbon\Carbon::parse($booking->student_joined_at)->toDateTimeString());
        $this->assertNull($booking->teacher_joined_at);
        $this->assertNull($booking->agora_sid);

        // Teacher arrives LATE at start_time + 12 min (15:12:00) -> NOT blocked by ongoing status
        $this->travelTo(\Carbon\Carbon::parse("{$slotDate} 15:12:00"));
        Sanctum::actingAs($teacherUser);

        $this->getJson('/api/teacher/soon')
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'ongoing')
            ->assertJsonPath('data.call_details.can_start', true);

        $teacherStart = $this->postJson('/api/teacher/bookings/start', ['call_session_id' => $booking->id])
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.channel', 'scheduled_student_first_12m')
            ->assertJsonPath('data.uid', $teacherUser->id)
            ->assertJsonPath('data.is_recording', true);
        $this->assertSame('scheduled_student_first_12m', $this->unpackToken($teacherStart->json('data.token'))['channel']);

        $this->assertSame(1, $acquireCount);
        $this->assertSame(1, $startCount);
        $booking->refresh();
        $this->assertSame('ongoing', $booking->status);
        $this->assertSame('sid_student_first', $booking->agora_sid);
        $this->assertSame("{$slotDate} 15:12:00", \Carbon\Carbon::parse($booking->teacher_joined_at)->toDateTimeString());
        $this->assertSame("{$slotDate} 15:02:00", \Carbon\Carbon::parse($booking->student_joined_at)->toDateTimeString());
    }

    public function test_scenario_8_teacher_enters_first_student_enters_late_and_both_rejoin_multiple_times(): void
    {
        $egypt = $this->createCountry('Egypt', 'EG', 'EGP', 'egypt');
        [$teacherUser, $teacher] = $this->createTeacher(100, 125, 150, 'Prompt Teacher');
        $student = $this->createStudent($egypt, 60, 'Rejoining Student');

        $slotDate = '2026-12-20';
        $slot = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => $slotDate,
            'start_time' => '16:00:00',
            'end_time' => '16:30:00',
            'is_booked' => true,
        ]);

        $booking = SlotBooking::create([
            'user_id' => $student->id,
            'teacher_slot_id' => $slot->id,
            'deducted_minutes' => 30,
            'status' => 'scheduled',
            'channel_name' => 'scheduled_multi_rejoin_30m',
        ]);

        $acquireCount = 0;
        $startCount = 0;
        Http::fake(function ($request) use (&$acquireCount, &$startCount) {
            if (str_contains($request->url(), '/acquire')) {
                $acquireCount++;

                return Http::response(['resourceId' => $this->longResourceId('rejoin')], 200);
            }
            if (str_contains($request->url(), '/mode/mix/start')) {
                $startCount++;

                return Http::response(['sid' => 'sid_multi_rejoin'], 200);
            }

            return Http::response([], 200);
        });

        // 16:00:00 - Teacher starts on time
        $this->travelTo(\Carbon\Carbon::parse("{$slotDate} 16:00:00"));
        Sanctum::actingAs($teacherUser);
        $this->postJson('/api/teacher/bookings/start', ['call_session_id' => $booking->id])
            ->assertStatus(200)
            ->assertJsonPath('data.is_recording', true);
        $this->assertSame(1, $acquireCount);
        $this->assertSame(1, $startCount);

        // 16:15:00 - Teacher rejoins mid-slot (zero duplicate recording calls, teacher_joined_at preserved)
        $this->travelTo(\Carbon\Carbon::parse("{$slotDate} 16:15:00"));
        $tRejoin1 = $this->postJson('/api/teacher/bookings/start', ['call_session_id' => $booking->id])
            ->assertStatus(200)
            ->assertJsonPath('data.channel', 'scheduled_multi_rejoin_30m')
            ->assertJsonPath('data.is_recording', true);
        $this->assertSame('scheduled_multi_rejoin_30m', $this->unpackToken($tRejoin1->json('data.token'))['channel']);
        $this->assertSame(1, $acquireCount);
        $this->assertSame(1, $startCount);

        // 16:18:00 - Student joins late (minute 18)
        $this->travelTo(\Carbon\Carbon::parse("{$slotDate} 16:18:00"));
        Sanctum::actingAs($student);
        $sJoin1 = $this->postJson('/api/student/bookings/join', ['call_session_id' => $booking->id])
            ->assertStatus(200)
            ->assertJsonPath('data.channel_name', 'scheduled_multi_rejoin_30m');
        $this->assertSame('scheduled_multi_rejoin_30m', $this->unpackToken($sJoin1->json('data.agora_token'))['channel']);

        // 16:22:00 - Student leaves #1
        $this->travelTo(\Carbon\Carbon::parse("{$slotDate} 16:22:00"));
        $this->postJson('/api/student/bookings/leave', ['call_session_id' => $booking->id])
            ->assertStatus(200)
            ->assertJsonPath('status', true);
        $this->assertSame('ongoing', $booking->fresh()->status);

        // 16:25:00 - Student rejoins #2 (minute 25)
        $this->travelTo(\Carbon\Carbon::parse("{$slotDate} 16:25:00"));
        $sJoin2 = $this->postJson('/api/student/bookings/join', ['call_session_id' => $booking->id])
            ->assertStatus(200)
            ->assertJsonPath('data.channel_name', 'scheduled_multi_rejoin_30m');
        $this->assertSame('scheduled_multi_rejoin_30m', $this->unpackToken($sJoin2->json('data.agora_token'))['channel']);

        // 16:26:00 - Student leaves #2
        $this->travelTo(\Carbon\Carbon::parse("{$slotDate} 16:26:00"));
        $this->postJson('/api/student/bookings/leave', ['call_session_id' => $booking->id])->assertStatus(200);

        // 16:28:00 - Both teacher (rejoin #3) and student (rejoin #3) re-enter at minute 28
        $this->travelTo(\Carbon\Carbon::parse("{$slotDate} 16:28:00"));
        Sanctum::actingAs($teacherUser);
        $tRejoin2 = $this->postJson('/api/teacher/bookings/start', ['call_session_id' => $booking->id])
            ->assertStatus(200)
            ->assertJsonPath('data.channel', 'scheduled_multi_rejoin_30m')
            ->assertJsonPath('data.is_recording', true);
        $this->assertSame('scheduled_multi_rejoin_30m', $this->unpackToken($tRejoin2->json('data.token'))['channel']);

        Sanctum::actingAs($student);
        $sJoin3 = $this->postJson('/api/student/bookings/join', ['call_session_id' => $booking->id])
            ->assertStatus(200)
            ->assertJsonPath('data.channel_name', 'scheduled_multi_rejoin_30m');
        $this->assertSame('scheduled_multi_rejoin_30m', $this->unpackToken($sJoin3->json('data.agora_token'))['channel']);

        // Verify strictly 1 recording start and preserved original join timestamps
        $this->assertSame(1, $acquireCount);
        $this->assertSame(1, $startCount);
        $booking->refresh();
        $this->assertSame("{$slotDate} 16:00:00", \Carbon\Carbon::parse($booking->teacher_joined_at)->toDateTimeString());
        $this->assertSame("{$slotDate} 16:18:00", \Carbon\Carbon::parse($booking->student_joined_at)->toDateTimeString());
    }

    public function test_scenario_9_bookings_check_missed_command_never_prematurely_expires_slot_during_30_minute_window(): void
    {
        $egypt = $this->createCountry('Egypt', 'EG', 'EGP', 'egypt');
        [$teacherUser, $teacher] = $this->createTeacher(100, 125, 150, 'Cron Safe Teacher');
        $studentScheduled = $this->createStudent($egypt, 30, 'Scheduled Cron Student');
        $studentOngoing = $this->createStudent($egypt, 30, 'Ongoing Cron Student');

        $slotDate = '2026-12-20';
        $scheduledSlot = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => $slotDate,
            'start_time' => '17:00:00',
            'end_time' => '17:30:00',
            'is_booked' => true,
        ]);
        $ongoingSlot = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => $slotDate,
            'start_time' => '17:00:00',
            'end_time' => '17:30:00',
            'is_booked' => true,
        ]);

        $scheduledBooking = SlotBooking::create([
            'user_id' => $studentScheduled->id,
            'teacher_slot_id' => $scheduledSlot->id,
            'deducted_minutes' => 30,
            'status' => 'scheduled',
            'channel_name' => 'scheduled_cron_safe_1',
        ]);
        $ongoingBooking = SlotBooking::create([
            'user_id' => $studentOngoing->id,
            'teacher_slot_id' => $ongoingSlot->id,
            'deducted_minutes' => 30,
            'status' => 'ongoing',
            'channel_name' => 'scheduled_cron_safe_2',
        ]);

        // Mid-slot (start_time + 15 min = 17:15:00): cron MUST NOT mark either booking as missed
        $this->travelTo(\Carbon\Carbon::parse("{$slotDate} 17:15:00"));
        Artisan::call('bookings:check-missed');

        $this->assertSame('scheduled', $scheduledBooking->fresh()->status);
        $this->assertSame('ongoing', $ongoingBooking->fresh()->status);
        $this->assertTrue((bool) $scheduledSlot->fresh()->is_booked);
        $this->assertTrue((bool) $ongoingSlot->fresh()->is_booked);
        $this->assertEquals(30, (float) UserPackage::where('user_id', $studentScheduled->id)->value('remaining_minutes'));

        // Student can still join cleanly after cron ran mid-slot
        Sanctum::actingAs($studentScheduled);
        $this->postJson('/api/student/bookings/join', ['call_session_id' => $scheduledBooking->id])
            ->assertStatus(200)
            ->assertJsonPath('status', true);

        // Minute 29 (17:29:00) & end_time + 14 min (17:44:00, inside 15-min grace): STILL NOT missed
        foreach (["{$slotDate} 17:29:00", "{$slotDate} 17:44:00"] as $safeTime) {
            $this->travelTo(\Carbon\Carbon::parse($safeTime));
            Artisan::call('bookings:check-missed');
            $this->assertSame('ongoing', $scheduledBooking->fresh()->status);
            $this->assertSame('ongoing', $ongoingBooking->fresh()->status);
        }

        // Past end_time + 15 min grace (17:46:00): cron marks missed, frees slot, refunds minutes
        $this->travelTo(\Carbon\Carbon::parse("{$slotDate} 17:46:00"));
        Artisan::call('bookings:check-missed');

        $this->assertSame('missed', $scheduledBooking->fresh()->status);
        $this->assertSame('missed', $ongoingBooking->fresh()->status);
        $this->assertFalse((bool) $scheduledSlot->fresh()->is_booked);
        $this->assertEquals(60, (float) UserPackage::where('user_id', $studentScheduled->id)->value('remaining_minutes'));

        // Once missed, join/start are blocked with 400
        Sanctum::actingAs($studentScheduled);
        $this->postJson('/api/student/bookings/join', ['call_session_id' => $scheduledBooking->id])->assertStatus(400);
        Sanctum::actingAs($teacherUser);
        $this->postJson('/api/teacher/bookings/start', ['call_session_id' => $scheduledBooking->id])->assertStatus(400);
    }

    public function test_scenario_10_early_end_booked_session_allows_unlimited_reentry_within_30_min_window_with_strict_single_payout(): void
    {
        $egypt = $this->createCountry('Egypt', 'EG', 'EGP', 'egypt');
        [$teacherUser, $teacher] = $this->createTeacher(100, 125, 150, 'Reentry Sheikh');
        $student = $this->createStudent($egypt, 60, 'Reentry Student');

        $slotDate = '2026-12-20';
        $slot = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => $slotDate,
            'start_time' => '19:15:00',
            'end_time' => '19:45:00',
            'is_booked' => true,
        ]);

        $booking = SlotBooking::create([
            'user_id' => $student->id,
            'teacher_slot_id' => $slot->id,
            'deducted_minutes' => 30,
            'status' => 'scheduled',
            'channel_name' => 'scheduled_early_exit_reentry',
        ]);

        $acquireCount = 0;
        $startCount = 0;
        $stopCount = 0;
        $resourceId = $this->longResourceId('earlyreentry');

        Http::fake(function ($request) use (&$acquireCount, &$startCount, &$stopCount, $resourceId) {
            if (str_contains($request->url(), '/acquire')) {
                $acquireCount++;

                return Http::response(['resourceId' => $resourceId], 200);
            }
            if (str_contains($request->url(), '/mode/mix/start')) {
                $startCount++;

                return Http::response(['sid' => 'sid_early_exit'], 200);
            }
            if (str_contains($request->url(), '/mode/mix/stop')) {
                $stopCount++;

                return Http::response([
                    'serverResponse' => [
                        'fileList' => 'records/sessions/sid_early_exit_exact.m3u8',
                    ],
                ], 200);
            }

            return Http::response([], 200);
        });

        // 19:11 - Teacher starts 4 minutes before 19:15 slot
        $this->travelTo(\Carbon\Carbon::parse("{$slotDate} 19:11:00"));
        Sanctum::actingAs($teacherUser);
        $this->postJson('/api/teacher/bookings/start', ['call_session_id' => $booking->id])
            ->assertStatus(200)
            ->assertJsonPath('data.channel', 'scheduled_early_exit_reentry')
            ->assertJsonPath('data.is_recording', true);

        // 19:12 - Student joins
        $this->travelTo(\Carbon\Carbon::parse("{$slotDate} 19:12:00"));
        Sanctum::actingAs($student);
        $this->postJson('/api/student/bookings/join', ['call_session_id' => $booking->id])
            ->assertStatus(200)
            ->assertJsonPath('data.channel_name', 'scheduled_early_exit_reentry');

        // 19:13 - Teacher exits call screen early -> calls endBookedSession -> credited ONCE (50 EGP, 30 min)
        $this->travelTo(\Carbon\Carbon::parse("{$slotDate} 19:13:00"));
        Sanctum::actingAs($teacherUser);
        $this->postJson('/api/teacher/bookings/end', ['call_session_id' => $booking->id])
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.recording_url', 'https://media.wartil.com/records/sessions/sid_early_exit_exact.m3u8');

        $booking->refresh();
        $teacher->refresh();
        $this->assertSame('completed', $booking->status);
        $this->assertEquals(50.00, (float) $teacher->balance);
        $this->assertSame(30, (int) $teacher->minutes);
        $this->assertSame(1, $acquireCount);
        $this->assertSame(1, $startCount);
        $this->assertSame(1, $stopCount);

        // 19:16 (inside 19:15-19:45 window, while DB status is STILL 'completed'):
        // Teacher & Student endpoints MUST report display status 'ongoing' (not 'completed') with is_past=false
        $this->travelTo(\Carbon\Carbon::parse("{$slotDate} 19:16:00"));
        $this->assertSame('completed', $booking->fresh()->status);

        Sanctum::actingAs($teacherUser);
        $this->getJson('/api/teacher/soon')
            ->assertStatus(200)
            ->assertJsonPath('data.booking_id', $booking->id)
            ->assertJsonPath('data.status', 'ongoing')
            ->assertJsonPath('data.is_past', false)
            ->assertJsonPath('data.call_details.can_start', true);

        $this->getJson('/api/teacher/bookings')
            ->assertStatus(200)
            ->assertJsonPath('data.upcoming.0.booking_id', $booking->id)
            ->assertJsonPath('data.upcoming.0.status', 'ongoing')
            ->assertJsonPath('data.upcoming.0.is_past', false)
            ->assertJsonPath('data.upcoming.0.call_details.can_start', true);

        Sanctum::actingAs($student);

        $this->getJson('/api/student/my-bookings/upcoming')
            ->assertStatus(200)
            ->assertJsonPath('data.data.0.booking_id', $booking->id)
            ->assertJsonPath('data.data.0.can_join', true);

        $this->getJson('/api/student/my-bookings')
            ->assertStatus(200)
            ->assertJsonPath('data.upcoming.0.booking_id', $booking->id)
            ->assertJsonPath('data.upcoming.0.status', 'ongoing')
            ->assertJsonPath('data.upcoming.0.is_past', false);

        $studentReenter = $this->postJson('/api/student/bookings/join', ['call_session_id' => $booking->id])
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.channel_name', 'scheduled_early_exit_reentry');
        $this->assertSame('scheduled_early_exit_reentry', $this->unpackToken($studentReenter->json('data.agora_token'))['channel']);
        $this->assertSame('ongoing', $booking->fresh()->status);

        // 19:18 - Teacher still sees booking as startable and CAN re-enter with 200
        $this->travelTo(\Carbon\Carbon::parse("{$slotDate} 19:18:00"));
        Sanctum::actingAs($teacherUser);

        $this->getJson('/api/teacher/soon')
            ->assertStatus(200)
            ->assertJsonPath('data.booking_id', $booking->id)
            ->assertJsonPath('data.is_past', false)
            ->assertJsonPath('data.call_details.can_start', true);

        $this->getJson('/api/teacher/bookings')
            ->assertStatus(200)
            ->assertJsonPath('data.upcoming.0.booking_id', $booking->id)
            ->assertJsonPath('data.upcoming.0.call_details.can_start', true);

        $teacherReenter = $this->postJson('/api/teacher/bookings/start', ['call_session_id' => $booking->id])
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.channel', 'scheduled_early_exit_reentry');
        $this->assertSame('scheduled_early_exit_reentry', $this->unpackToken($teacherReenter->json('data.token'))['channel']);

        // 19:30 - Teacher calls endBookedSession a SECOND time -> 200, ZERO double payout, recording_url preserved
        $this->travelTo(\Carbon\Carbon::parse("{$slotDate} 19:30:00"));
        $this->postJson('/api/teacher/bookings/end', ['call_session_id' => $booking->id])
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.recording_url', 'https://media.wartil.com/records/sessions/sid_early_exit_exact.m3u8');

        $teacher->refresh();
        $booking->refresh();
        $this->assertEquals(50.00, (float) $teacher->balance); // STRICTLY single payout!
        $this->assertSame(30, (int) $teacher->minutes);        // STRICTLY single minute credit!
        $this->assertEquals(50.00, (float) $booking->teacher_earnings);
        $this->assertSame('egypt', $booking->student_region);
        $this->assertSame('https://media.wartil.com/records/sessions/sid_early_exit_exact.m3u8', $booking->recording_url);
        $this->assertSame(1, $acquireCount);
        $this->assertSame(1, $startCount);
        $this->assertSame(1, $stopCount);

        // 19:35 - Teacher can even re-enter directly from completed status without student joining first, then end a 3rd time
        $this->travelTo(\Carbon\Carbon::parse("{$slotDate} 19:35:00"));
        $this->postJson('/api/teacher/bookings/start', ['call_session_id' => $booking->id])->assertStatus(200);
        $this->travelTo(\Carbon\Carbon::parse("{$slotDate} 19:40:00"));
        $this->postJson('/api/teacher/bookings/end', ['call_session_id' => $booking->id])->assertStatus(200);

        $this->assertEquals(50.00, (float) $teacher->fresh()->balance);
        $this->assertSame(30, (int) $teacher->fresh()->minutes);

        // 19:46 (past end_time = 19:45:00) -> completed booking is now CLOSED (400) and moves to history (is_past = true)
        $this->travelTo(\Carbon\Carbon::parse("{$slotDate} 19:46:00"));

        Sanctum::actingAs($student);
        $this->postJson('/api/student/bookings/join', ['call_session_id' => $booking->id])
            ->assertStatus(400)
            ->assertJsonPath('message', 'انتهت هذه الجلسة بالفعل ولا يمكن الانضمام إليها.');
        $this->getJson('/api/student/my-bookings/upcoming')
            ->assertStatus(200)
            ->assertJsonCount(0, 'data.data');
        $this->getJson('/api/student/my-bookings')
            ->assertStatus(200)
            ->assertJsonCount(0, 'data.upcoming')
            ->assertJsonPath('data.history.0.booking_id', $booking->id)
            ->assertJsonPath('data.history.0.status', 'completed')
            ->assertJsonPath('data.history.0.is_past', true);

        Sanctum::actingAs($teacherUser);
        $this->postJson('/api/teacher/bookings/start', ['call_session_id' => $booking->id])
            ->assertStatus(400)
            ->assertJsonPath('message', 'هذه المكالمة انتهت بالفعل.');
        $this->getJson('/api/teacher/soon')
            ->assertStatus(200)
            ->assertJsonPath('data', null);
        $this->getJson('/api/teacher/bookings')
            ->assertStatus(200)
            ->assertJsonCount(0, 'data.upcoming')
            ->assertJsonPath('data.history.0.booking_id', $booking->id)
            ->assertJsonPath('data.history.0.status', 'completed')
            ->assertJsonPath('data.history.0.is_past', true)
            ->assertJsonPath('data.history.0.call_details.can_start', false);
    }
}
