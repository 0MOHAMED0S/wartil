<?php

namespace Tests\Feature;

use App\Events\StudentJoinedSession;
use App\Events\StudentLeftSession;
use App\Events\TeacherEndedSession;
use App\Events\TeacherStartedSession;
use App\Models\Country;
use App\Models\SlotBooking;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Teacher_application;
use App\Models\TeacherCategory;
use App\Models\TeacherSlot;
use App\Models\User;
use App\Models\UserPackage;
use App\Notifications\DynamicNotification;
use Carbon\Carbon;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SlotBookingAutoCloseAndFullWindowTest extends TestCase
{
    private const TEST_APP_ID = '0123456789abcdef0123456789abcdef';

    private const TEST_APP_CERT = 'fedcba9876543210fedcba9876543210';

    private const R2_PUBLIC_URL = 'https://media.wartil.com';

    protected function setUp(): void
    {
        parent::setUp();

        $this->configureInMemorySqlite();
        $this->createSchema();
        $this->configureAgora();

        Cache::flush();
        Event::fake([
            TeacherStartedSession::class,
            StudentJoinedSession::class,
            StudentLeftSession::class,
            TeacherEndedSession::class,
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

    private function configureAgora(): void
    {
        Config::set('services.agora', [
            'app_id' => self::TEST_APP_ID,
            'app_certificate' => self::TEST_APP_CERT,
            'customer_id' => 'agora_auto_cid',
            'customer_certificate' => 'agora_auto_csec',
            'recorder_uid' => 2000000999,
            'timeout' => 10,
            'storage_vendor' => 11,
            'storage_region' => 0,
            'storage_bucket' => 'wartil-r2-prod',
            'storage_access_key' => 'r2_access',
            'storage_secret_key' => 'r2_secret',
            'storage_endpoint' => 'https://acct.r2.cloudflarestorage.com',
            'public_url' => self::R2_PUBLIC_URL,
        ]);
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

        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 2);
            $table->string('currency_code')->default('EGP');
            $table->string('currency_name')->default('EGP');
            $table->string('currency_symbol')->default('EGP');
            $table->decimal('rate_to_usd', 10, 4)->default(1);
            $table->string('region')->nullable();
            $table->boolean('status')->default(true);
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

        Schema::create('teacher_applications', function (Blueprint $table) {
            $table->id();
            $table->string('full_name')->nullable();
            $table->string('email')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->string('status')->default('approved');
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

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('country_id')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('user_packages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->integer('remaining_minutes')->default(30);
            $table->timestamp('expires_at')->nullable();
            $table->string('status')->default('active');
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
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('teacher_id');
            $table->unsignedTinyInteger('rating')->default(5);
            $table->morphs('rateable');
            $table->timestamps();
        });
    }

    private function createCountry(string $name, string $code, string $currencyCode, string $region): Country
    {
        return Country::create([
            'name' => $name,
            'code' => $code,
            'currency_code' => $currencyCode,
            'currency_name' => $currencyCode,
            'currency_symbol' => $currencyCode,
            'region' => $region,
            'status' => true,
        ]);
    }

    private function createTier1Teacher(string $name = 'الشيخ محمد'): array
    {
        $category = TeacherCategory::create([
            'name' => 'الفئة الأولى '.uniqid(),
            'egypt_rate' => 100.00,
            'arab_rate' => 125.00,
            'foreign_rate' => 150.00,
        ]);

        $user = User::create([
            'name' => $name,
            'email' => 'teacher_'.uniqid().'@wartil.test',
            'password' => Hash::make('Secret1234'),
            'role' => 'teacher',
        ]);

        $app = Teacher_application::create([
            'full_name' => $name,
            'email' => $user->email,
            'status' => 'approved',
        ]);

        $teacher = Teacher::create([
            'user_id' => $user->id,
            'teacher_application_id' => $app->id,
            'category_id' => $category->id,
            'balance' => 0,
            'minutes' => 0,
            'is_online' => true,
        ]);

        return [$user, $teacher];
    }

    private function createStudent(Country $country, string $name = 'طالب', int $minutes = 30): User
    {
        $user = User::create([
            'name' => $name,
            'email' => 'student_'.uniqid().'@wartil.test',
            'password' => Hash::make('Secret1234'),
            'role' => 'student',
        ]);

        Student::create([
            'user_id' => $user->id,
            'country_id' => $country->id,
        ]);

        UserPackage::create([
            'user_id' => $user->id,
            'remaining_minutes' => $minutes,
            'expires_at' => now()->addDays(30),
            'status' => 'active',
        ]);

        return $user;
    }

    public function test_scenario_1_and_2_free_entry_reentry_within_30_min_and_hard_cutoff_after_end_time(): void
    {
        $egypt = $this->createCountry('Egypt', 'EG', 'EGP', 'egypt');
        [$teacherUser, $teacher] = $this->createTier1Teacher('الشيخ طارق');
        $student = $this->createStudent($egypt, 'الطالب عمر');

        $date = '2026-12-20';
        $slot = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => $date,
            'start_time' => '14:00:00',
            'end_time' => '14:30:00',
            'is_booked' => true,
        ]);

        $booking = SlotBooking::create([
            'user_id' => $student->id,
            'teacher_slot_id' => $slot->id,
            'deducted_minutes' => 30,
            'status' => 'scheduled',
            'channel_name' => 'scheduled_30m_cutoff_01',
        ]);

        $acquireCount = 0;
        $startCount = 0;
        Http::fake(function ($req) use (&$acquireCount, &$startCount) {
            if (str_contains($req->url(), '/acquire')) {
                $acquireCount++;

                return Http::response(['resourceId' => 'res_win_001'], 200);
            }
            if (str_contains($req->url(), '/mode/mix/start')) {
                $startCount++;

                return Http::response(['sid' => 'sid_win_001'], 200);
            }

            return Http::response([], 200);
        });

        // 14:03 (start + 3 min): Student enters first
        Carbon::setTestNow(Carbon::parse("{$date} 14:03:00"));
        Sanctum::actingAs($student);
        $s1 = $this->postJson('/api/student/bookings/join', ['call_session_id' => $booking->id])
            ->assertStatus(200)
            ->assertJsonPath('data.channel_name', 'scheduled_30m_cutoff_01');
        $this->assertStringStartsWith('007', (string) $s1->json('data.agora_token'));

        // 14:08 (start + 8 min): Teacher enters late
        Carbon::setTestNow(Carbon::parse("{$date} 14:08:00"));
        Sanctum::actingAs($teacherUser);
        $t1 = $this->postJson('/api/teacher/bookings/start', ['call_session_id' => $booking->id])
            ->assertStatus(200)
            ->assertJsonPath('data.channel', 'scheduled_30m_cutoff_01')
            ->assertJsonPath('data.is_recording', true);
        $this->assertStringStartsWith('007', (string) $t1->json('data.token'));

        // 14:14: Student leaves -> 14:20 & 14:29: Both re-enter freely with matching v007 tokens
        Carbon::setTestNow(Carbon::parse("{$date} 14:14:00"));
        Sanctum::actingAs($student);
        $this->postJson('/api/student/bookings/leave', ['call_session_id' => $booking->id])->assertStatus(200);

        foreach (["{$date} 14:20:00", "{$date} 14:29:00"] as $reentryTime) {
            Carbon::setTestNow(Carbon::parse($reentryTime));

            Sanctum::actingAs($student);
            $sr = $this->postJson('/api/student/bookings/join', ['call_session_id' => $booking->id])
                ->assertStatus(200)
                ->assertJsonPath('data.channel_name', 'scheduled_30m_cutoff_01');
            $this->assertStringStartsWith('007', (string) $sr->json('data.agora_token'));

            Sanctum::actingAs($teacherUser);
            $tr = $this->postJson('/api/teacher/bookings/start', ['call_session_id' => $booking->id])
                ->assertStatus(200)
                ->assertJsonPath('data.channel', 'scheduled_30m_cutoff_01');
            $this->assertStringStartsWith('007', (string) $tr->json('data.token'));
        }

        $this->assertSame(1, $acquireCount);
        $this->assertSame(1, $startCount);

        // 14:31 (end_time + 1 min, BEFORE cron runs, status is STILL 'ongoing'):
        // HARD CUTOFF rejects both student and teacher with exact 400 contract!
        Carbon::setTestNow(Carbon::parse("{$date} 14:31:00"));
        $this->assertSame('ongoing', $booking->fresh()->status);

        Sanctum::actingAs($student);
        $this->postJson('/api/student/bookings/join', ['call_session_id' => $booking->id])
            ->assertStatus(400)
            ->assertJsonPath('message', 'انتهت هذه الجلسة بالفعل ولا يمكن الانضمام إليها.');

        Sanctum::actingAs($teacherUser);
        $this->postJson('/api/teacher/bookings/start', ['call_session_id' => $booking->id])
            ->assertStatus(400)
            ->assertJsonPath('message', 'هذه المكالمة انتهت بالفعل.');

        // Also confirm a still-'scheduled' booking past end_time is strictly rejected with 400
        $untouchedBooking = SlotBooking::create([
            'user_id' => $student->id,
            'teacher_slot_id' => $slot->id,
            'deducted_minutes' => 30,
            'status' => 'scheduled',
            'channel_name' => 'scheduled_30m_cutoff_02',
        ]);
        $this->postJson('/api/teacher/bookings/start', ['call_session_id' => $untouchedBooking->id])->assertStatus(400);
        Sanctum::actingAs($student);
        $this->postJson('/api/student/bookings/join', ['call_session_id' => $untouchedBooking->id])->assertStatus(400);
    }

    public function test_scenario_3_auto_close_command_stops_agora_credits_tiered_earnings_and_is_idempotent(): void
    {
        $egypt = $this->createCountry('Egypt', 'EG', 'EGP', 'egypt');
        $saudi = $this->createCountry('Saudi Arabia', 'SA', 'SAR', 'arab');
        $usa = $this->createCountry('United States', 'US', 'USD', 'foreign');

        [$teacherUser, $teacher] = $this->createTier1Teacher('الشيخ عبدالرحمن');
        $egStudent = $this->createStudent($egypt, 'طالب مصري');
        $saStudent = $this->createStudent($saudi, 'طالب سعودي');
        $usStudent = $this->createStudent($usa, 'طالب أجنبي');

        $date = '2026-12-20';
        Carbon::setTestNow(Carbon::parse("{$date} 15:00:00"));

        $slots = [];
        $bookings = [];
        foreach ([$egStudent, $saStudent, $usStudent] as $idx => $st) {
            $slot = TeacherSlot::create([
                'teacher_id' => $teacher->id,
                'date' => $date,
                'start_time' => '15:00:00',
                'end_time' => '15:30:00',
                'is_booked' => true,
            ]);
            $slots[$idx] = $slot;
            $bookings[$idx] = SlotBooking::create([
                'user_id' => $st->id,
                'teacher_slot_id' => $slot->id,
                'deducted_minutes' => 30,
                'status' => 'ongoing',
                'channel_name' => "scheduled_autoclose_{$idx}",
                'agora_resource_id' => "res_auto_{$idx}_".str_repeat('X', 280),
                'agora_sid' => "sid_auto_{$idx}",
                'teacher_joined_at' => Carbon::parse("{$date} 15:00:00"),
                'student_joined_at' => Carbon::parse("{$date} 15:01:00"),
            ]);
        }

        $stopCount = 0;
        Http::fake(function ($req) use (&$stopCount) {
            if (str_contains($req->url(), '/sid/sid_auto_0/mode/mix/stop')) {
                $stopCount++;

                return Http::response([
                    'serverResponse' => ['fileList' => 'records/sessions/sid_auto_0_eg.m3u8'],
                ], 200);
            }
            if (str_contains($req->url(), '/sid/sid_auto_1/mode/mix/stop')) {
                $stopCount++;

                return Http::response([
                    'serverResponse' => [
                        'fileList' => [
                            ['fileName' => 'records/sessions/sid_auto_1_sa.m3u8'],
                        ],
                    ],
                ], 200);
            }
            if (str_contains($req->url(), '/sid/sid_auto_2/mode/mix/stop')) {
                $stopCount++;

                throw new ConnectionException('Agora stop timeout');
            }

            return Http::response([], 200);
        });

        // 15:29 (1 min before end_time): command MUST NOT close active sessions early
        Carbon::setTestNow(Carbon::parse("{$date} 15:29:00"));
        Artisan::call('bookings:complete-expired');
        $this->assertSame(0, $stopCount);
        $this->assertSame('ongoing', $bookings[0]->fresh()->status);
        $this->assertEquals(0.0, (float) $teacher->fresh()->balance);

        // 15:30 (exact end_time): command auto-completes all 3, stops Agora, credits tiered earnings
        Carbon::setTestNow(Carbon::parse("{$date} 15:30:00"));
        Artisan::call('bookings:complete-expired');

        $this->assertSame(3, $stopCount);

        // Egyptian (Tier 1 = 100 EGP/hr -> 50.00 EGP for 30 min, string fileList)
        $b0 = $bookings[0]->fresh();
        $this->assertSame('completed', $b0->status);
        $this->assertSame('egypt', $b0->student_region);
        $this->assertEquals(50.00, (float) $b0->teacher_earnings);
        $this->assertSame(30, (int) $b0->actual_duration);
        $this->assertSame(self::R2_PUBLIC_URL.'/records/sessions/sid_auto_0_eg.m3u8', $b0->recording_url);

        // Arab (Tier 1 = 125 EGP/hr -> 62.50 EGP for 30 min, array fileList)
        $b1 = $bookings[1]->fresh();
        $this->assertSame('completed', $b1->status);
        $this->assertSame('arab', $b1->student_region);
        $this->assertEquals(62.50, (float) $b1->teacher_earnings);
        $this->assertSame(self::R2_PUBLIC_URL.'/records/sessions/sid_auto_1_sa.m3u8', $b1->recording_url);

        // Foreign (Tier 1 = 150 EGP/hr -> 75.00 EGP for 30 min, Agora stop timeout falls back cleanly)
        $b2 = $bookings[2]->fresh();
        $this->assertSame('completed', $b2->status);
        $this->assertSame('foreign', $b2->student_region);
        $this->assertEquals(75.00, (float) $b2->teacher_earnings);
        $this->assertSame(self::R2_PUBLIC_URL.'/records/sessions/sid_auto_2_scheduled_autoclose_2.m3u8', $b2->recording_url);

        // Teacher cumulative totals: 90 minutes, 187.50 EGP
        $teacher->refresh();
        $this->assertSame(90, (int) $teacher->minutes);
        $this->assertEquals(187.50, (float) $teacher->balance);

        // Student broadcasts & notifications fired cleanly
        Event::assertDispatchedTimes(TeacherEndedSession::class, 3);
        Notification::assertSentToTimes($egStudent, DynamicNotification::class, 1);
        Notification::assertSentToTimes($saStudent, DynamicNotification::class, 1);
        Notification::assertSentToTimes($usStudent, DynamicNotification::class, 1);

        // Re-running bookings:complete-expired is strictly idempotent: 0 extra Agora calls & 0 extra payouts
        Carbon::setTestNow(Carbon::parse("{$date} 15:31:00"));
        Artisan::call('bookings:complete-expired');

        $this->assertSame(3, $stopCount);
        $this->assertSame(90, (int) $teacher->fresh()->minutes);
        $this->assertEquals(187.50, (float) $teacher->fresh()->balance);
    }

    public function test_scenario_4_early_manual_end_then_reentry_then_auto_close_causes_zero_double_payout(): void
    {
        $egypt = $this->createCountry('Egypt', 'EG', 'EGP', 'egypt');
        [$teacherUser, $teacher] = $this->createTier1Teacher('الشيخ كريم');
        $student = $this->createStudent($egypt, 'الطالب يوسف');

        $date = '2026-12-20';
        $slot = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => $date,
            'start_time' => '16:00:00',
            'end_time' => '16:30:00',
            'is_booked' => true,
        ]);

        $booking = SlotBooking::create([
            'user_id' => $student->id,
            'teacher_slot_id' => $slot->id,
            'deducted_minutes' => 30,
            'status' => 'scheduled',
            'channel_name' => 'scheduled_manual_then_auto',
        ]);

        $stopCount = 0;
        Http::fake(function ($req) use (&$stopCount) {
            if (str_contains($req->url(), '/acquire')) {
                return Http::response(['resourceId' => 'res_mta_1'], 200);
            }
            if (str_contains($req->url(), '/mode/mix/start')) {
                return Http::response(['sid' => 'sid_mta_1'], 200);
            }
            if (str_contains($req->url(), '/mode/mix/stop')) {
                $stopCount++;

                return Http::response([
                    'serverResponse' => ['fileList' => 'records/sessions/sid_mta_1_exact.m3u8'],
                ], 200);
            }

            return Http::response([], 200);
        });

        // 16:00 start -> 16:01 student join -> 16:10 teacher manually ends early (credited ONCE: 50 EGP, 30 min)
        Carbon::setTestNow(Carbon::parse("{$date} 16:00:00"));
        Sanctum::actingAs($teacherUser);
        $this->postJson('/api/teacher/bookings/start', ['call_session_id' => $booking->id])->assertStatus(200);

        Carbon::setTestNow(Carbon::parse("{$date} 16:01:00"));
        Sanctum::actingAs($student);
        $this->postJson('/api/student/bookings/join', ['call_session_id' => $booking->id])->assertStatus(200);

        Carbon::setTestNow(Carbon::parse("{$date} 16:10:00"));
        Sanctum::actingAs($teacherUser);
        $this->postJson('/api/teacher/bookings/end', ['call_session_id' => $booking->id])->assertStatus(200);

        $this->assertEquals(50.00, (float) $teacher->fresh()->balance);
        $this->assertSame(30, (int) $teacher->fresh()->minutes);
        $this->assertSame(1, $stopCount);

        // 16:15: Both re-enter mid-window (status flips back to 'ongoing') and forget to tap End
        Carbon::setTestNow(Carbon::parse("{$date} 16:15:00"));
        $this->postJson('/api/teacher/bookings/start', ['call_session_id' => $booking->id])->assertStatus(200);
        Sanctum::actingAs($student);
        $this->postJson('/api/student/bookings/join', ['call_session_id' => $booking->id])->assertStatus(200);
        $this->assertSame('ongoing', $booking->fresh()->status);

        // 16:30: Auto-close runs at end_time -> marks completed, preserves recording_url, ZERO double payout!
        Carbon::setTestNow(Carbon::parse("{$date} 16:30:00"));
        Artisan::call('bookings:complete-expired');

        $booking->refresh();
        $teacher->refresh();
        $this->assertSame('completed', $booking->status);
        $this->assertSame(self::R2_PUBLIC_URL.'/records/sessions/sid_mta_1_exact.m3u8', $booking->recording_url);
        $this->assertSame(1, $stopCount);
        $this->assertEquals(50.00, (float) $teacher->balance);
        $this->assertSame(30, (int) $teacher->minutes);
        $this->assertEquals(50.00, (float) $booking->teacher_earnings);
    }

    public function test_scenario_5_and_6_no_show_teacher_handled_by_check_missed_and_scheduler_registered(): void
    {
        $egypt = $this->createCountry('Egypt', 'EG', 'EGP', 'egypt');
        [$teacherUser, $teacher] = $this->createTier1Teacher('الشيخ الغائب');
        $student = $this->createStudent($egypt, 'طالب منتظر', 30);

        $date = '2026-12-20';
        $slot = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => $date,
            'start_time' => '17:00:00',
            'end_time' => '17:30:00',
            'is_booked' => true,
        ]);

        // Student joined alone at 17:02, teacher NEVER joined (teacher_joined_at = null)
        $booking = SlotBooking::create([
            'user_id' => $student->id,
            'teacher_slot_id' => $slot->id,
            'deducted_minutes' => 30,
            'status' => 'ongoing',
            'channel_name' => 'scheduled_noshow_teacher',
            'student_joined_at' => Carbon::parse("{$date} 17:02:00"),
            'teacher_joined_at' => null,
        ]);

        // At 17:30 (end_time): bookings:complete-expired MUST NOT complete or pay the no-show teacher!
        Carbon::setTestNow(Carbon::parse("{$date} 17:30:00"));
        Artisan::call('bookings:complete-expired');

        $this->assertSame('ongoing', $booking->fresh()->status);
        $this->assertEquals(0.0, (float) $teacher->fresh()->balance);
        $this->assertSame(0, (int) $teacher->fresh()->minutes);

        // At 17:46 (end_time + 16 min): bookings:check-missed marks it missed & refunds the student!
        Carbon::setTestNow(Carbon::parse("{$date} 17:46:00"));
        Artisan::call('bookings:check-missed');

        $this->assertSame('missed', $booking->fresh()->status);
        $this->assertFalse((bool) $slot->fresh()->is_booked);
        $this->assertSame(60, (int) UserPackage::where('user_id', $student->id)->value('remaining_minutes'));
        $this->assertEquals(0.0, (float) $teacher->fresh()->balance);
        $this->assertSame(0, (int) $teacher->fresh()->minutes);

        // Verify bookings:complete-expired is scheduled every minute with withoutOverlapping in routes/console.php
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($e) => str_contains((string) ($e->command ?? ''), 'bookings:complete-expired'));

        $this->assertNotNull($event);
        $this->assertSame('* * * * *', $event->expression);
        $this->assertTrue($event->withoutOverlapping);
    }
}
