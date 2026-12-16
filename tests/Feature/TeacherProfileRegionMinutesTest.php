<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\Teacher\TeacherAuthController;
use App\Models\CallSession;
use App\Models\Country;
use App\Models\SlotBooking;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Teacher_application;
use App\Models\TeacherCategory;
use App\Models\TeacherSlot;
use App\Models\Track;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use ReflectionMethod;
use Tests\TestCase;

class TeacherProfileRegionMinutesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        Schema::dropAllTables();

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->enum('role', ['admin', 'teacher', 'student'])->default('student');
            $table->string('password');
            $table->boolean('privacy_agree')->default(true);
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->morphs('tokenable');
            $table->text('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 2);
            $table->string('currency_code')->default('EGP');
            $table->string('currency_name')->default('Egyptian Pound');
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
            $table->string('phone')->nullable();
            $table->enum('gender', ['male', 'female'])->default('male');
            $table->string('profile_photo_path')->nullable();
            $table->date('birth_date')->nullable();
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
            $table->string('email');
            $table->string('phone')->nullable();
            $table->string('gender')->default('male');
            $table->string('status')->default('approved');
            $table->string('profile_photo_path')->nullable();
            $table->string('cv_pdf_path')->nullable();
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
            $table->boolean('is_online')->default(false);
            $table->integer('minutes')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('tracks', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('teacher_application_tracks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_application_id');
            $table->foreignId('track_id');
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
            $table->string('status')->default('scheduled');
            $table->integer('actual_duration')->default(0);
            $table->string('student_region')->nullable();
            $table->decimal('teacher_earnings', 10, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('teacher_id');
            $table->unsignedTinyInteger('rating')->default(5);
            $table->morphs('rateable');
            $table->timestamps();
        });
    }

    /**
     * @return array{0: User, 1: Teacher, 2: TeacherCategory}
     */
    private function createTeacherWithDistinctIds(): array
    {
        // Create preceding users so teacherUser->id is guaranteed != teacher->id
        for ($i = 1; $i <= 4; $i++) {
            User::create([
                'name' => "Spacer User {$i}",
                'email' => "spacer{$i}@example.com",
                'password' => Hash::make('Secret1234'),
                'role' => 'student',
            ]);
        }

        $category = TeacherCategory::create([
            'name' => 'الفئة الأولى',
            'egypt_rate' => 100,
            'arab_rate' => 125,
            'foreign_rate' => 150,
        ]);

        $track = Track::create([
            'name' => 'مسار الحفظ',
            'status' => 'active',
        ]);

        $teacherUser = User::create([
            'name' => 'Sheikh Ahmad',
            'email' => 'teacher.profile@example.com',
            'password' => Hash::make('Secret1234'),
            'role' => 'teacher',
        ]);

        $application = Teacher_application::create([
            'full_name' => 'Sheikh Ahmad',
            'email' => 'teacher.profile@example.com',
            'status' => 'approved',
        ]);

        DB::table('teacher_application_tracks')->insert([
            'teacher_application_id' => $application->id,
            'track_id' => $track->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $teacher = Teacher::create([
            'user_id' => $teacherUser->id,
            'teacher_application_id' => $application->id,
            'category_id' => $category->id,
            'salary' => 100,
            'balance' => 0,
            'minutes' => 500, // Intentionally different from sum of calls to verify no foreign override
            'is_online' => true,
        ]);

        $this->assertNotSame($teacherUser->id, $teacher->id);

        return [$teacherUser, $teacher, $category];
    }

    private function createCountry(string $name, string $code, string $currencyCode, ?string $region): Country
    {
        $country = Country::create([
            'name' => $name,
            'code' => $code,
            'currency_code' => $currencyCode,
            'currency_name' => $currencyCode,
            'status' => true,
        ]);

        if ($region !== null) {
            DB::table('countries')->where('id', $country->id)->update(['region' => $region]);
            $country->refresh();
        }

        return $country;
    }

    private function createStudent(string $email, ?Country $country): User
    {
        $user = User::create([
            'name' => 'Student '.$email,
            'email' => $email,
            'password' => Hash::make('Secret1234'),
            'role' => 'student',
        ]);

        Student::create([
            'user_id' => $user->id,
            'country_id' => $country?->id,
            'gender' => 'male',
        ]);

        return $user;
    }

    public function test_teacher_profile_aggregates_region_minutes_using_teacher_id_with_legacy_fallback_and_slots(): void
    {
        [$teacherUser, $teacher] = $this->createTeacherWithDistinctIds();

        $egypt = $this->createCountry('Egypt', 'EG', 'EGP', 'egypt');
        $saudi = $this->createCountry('Saudi Arabia', 'SA', 'SAR', 'arab');
        $somalia = $this->createCountry('Somalia', 'SO', 'SOS', null);
        $usa = $this->createCountry('United States', 'US', 'USD', 'foreign');

        $egyptStudent = $this->createStudent('eg.student@example.com', $egypt);
        $arabStudent = $this->createStudent('sa.student@example.com', $saudi);
        $somaliStudent = $this->createStudent('so.student@example.com', $somalia);
        $foreignStudent = $this->createStudent('us.student@example.com', $usa);

        // Decoy call keyed by users.id instead of teachers.id (the old bug would include this!)
        CallSession::create([
            'student_id' => $egyptStudent->id,
            'teacher_id' => $teacherUser->id,
            'channel_name' => 'decoy_call_user_id',
            'duration_minutes' => 999,
            'student_region' => 'egypt',
            'status' => 'ended',
        ]);

        // Ended private calls with stored student_region
        CallSession::create([
            'student_id' => $egyptStudent->id,
            'teacher_id' => $teacher->id,
            'channel_name' => 'call_eg_1',
            'duration_minutes' => 25,
            'student_region' => 'egypt',
            'status' => 'ended',
        ]);

        CallSession::create([
            'student_id' => $arabStudent->id,
            'teacher_id' => $teacher->id,
            'channel_name' => 'call_arab_1',
            'duration_minutes' => 30,
            'student_region' => 'arab',
            'status' => 'ended',
        ]);

        CallSession::create([
            'student_id' => $foreignStudent->id,
            'teacher_id' => $teacher->id,
            'channel_name' => 'call_foreign_1',
            'duration_minutes' => 40,
            'student_region' => 'foreign',
            'status' => 'ended',
        ]);

        // Legacy ended private calls with student_region = null (must fallback via PricingEngineService)
        CallSession::create([
            'student_id' => $egyptStudent->id,
            'teacher_id' => $teacher->id,
            'channel_name' => 'call_legacy_eg',
            'duration_minutes' => 15,
            'student_region' => null,
            'status' => 'ended',
        ]);

        CallSession::create([
            'student_id' => $somaliStudent->id,
            'teacher_id' => $teacher->id,
            'channel_name' => 'call_legacy_so',
            'duration_minutes' => 10,
            'student_region' => null,
            'status' => 'ended',
        ]);

        // Non-ended calls for this teacher (must be excluded)
        CallSession::create([
            'student_id' => $egyptStudent->id,
            'teacher_id' => $teacher->id,
            'channel_name' => 'call_cancelled',
            'duration_minutes' => 50,
            'student_region' => 'egypt',
            'status' => 'cancelled',
        ]);

        CallSession::create([
            'student_id' => $foreignStudent->id,
            'teacher_id' => $teacher->id,
            'channel_name' => 'call_missed',
            'duration_minutes' => 60,
            'student_region' => 'foreign',
            'status' => 'missed',
        ]);

        // Completed slot bookings (both tagged and legacy null student_region) + excluded cancelled booking
        $slot = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => '2026-12-17',
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'is_booked' => true,
        ]);

        SlotBooking::create([
            'user_id' => $foreignStudent->id,
            'teacher_slot_id' => $slot->id,
            'status' => 'completed',
            'actual_duration' => 20,
            'student_region' => 'foreign',
        ]);

        SlotBooking::create([
            'user_id' => $egyptStudent->id,
            'teacher_slot_id' => $slot->id,
            'status' => 'completed',
            'actual_duration' => 5,
            'student_region' => null,
        ]);

        SlotBooking::create([
            'user_id' => $arabStudent->id,
            'teacher_slot_id' => $slot->id,
            'status' => 'cancelled',
            'actual_duration' => 75,
            'student_region' => 'arab',
        ]);

        Http::fake([
            'http://ip-api.com/json/41.44.10.10?fields=status,countryCode' => Http::response([
                'status' => 'success',
                'countryCode' => 'EG',
            ], 200),
        ]);

        $token = $teacherUser->createToken('teacher_auth_token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->withServerVariables(['REMOTE_ADDR' => '41.44.10.10'])
            ->getJson('/api/teacher/profile');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'user' => ['id', 'name', 'email'],
                    'profile' => ['id', 'user_id', 'teacher_application_id', 'category_id', 'minutes'],
                    'category' => ['id', 'name', 'egypt_rate', 'arab_rate', 'foreign_rate', 'teacher_rate'],
                    'tracks',
                    'country_code',
                    'minutes_spent' => [
                        'egyptian_minutes',
                        'arab_minutes',
                        'foreign_minutes',
                    ],
                ],
            ])
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'تم جلب البيانات بنجاح')
            ->assertJsonPath('data.user.id', $teacherUser->id)
            ->assertJsonPath('data.profile.id', $teacher->id)
            ->assertJsonPath('data.country_code', 'EG')
            ->assertJsonPath('data.minutes_spent.egyptian_minutes', 45)
            ->assertJsonPath('data.minutes_spent.arab_minutes', 40)
            ->assertJsonPath('data.minutes_spent.foreign_minutes', 60);

        $this->assertEquals(100, (float) $response->json('data.category.teacher_rate'));
    }

    public function test_calculate_region_minutes_returns_zeros_cleanly_when_user_has_no_teacher_profile(): void
    {
        $orphanTeacherUser = User::create([
            'name' => 'No Profile Teacher',
            'email' => 'noprofile@example.com',
            'password' => Hash::make('Secret1234'),
            'role' => 'teacher',
        ]);

        $controller = new TeacherAuthController;
        $method = new ReflectionMethod($controller, 'calculateRegionMinutes');
        $method->setAccessible(true);

        $result = $method->invoke($controller, $orphanTeacherUser);

        $this->assertSame([
            'egypt' => 0,
            'arab' => 0,
            'foreign' => 0,
        ], $result);

        $token = $orphanTeacherUser->createToken('teacher_auth_token')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/teacher/profile')
            ->assertStatus(403)
            ->assertExactJson([
                'status' => false,
                'message' => 'الملف الشخصي غير مكتمل.',
            ]);
    }

    public function test_teacher_profile_matches_country_case_insensitively_and_caches_geoip_lookup(): void
    {
        [$teacherUser] = $this->createTeacherWithDistinctIds();

        // Store code in lowercase to verify case-insensitive DB lookup
        $this->createCountry('Saudi Arabia', 'sa', 'SAR', 'arab');

        Http::fake([
            'http://ip-api.com/json/2.88.10.10?fields=status,countryCode' => Http::response([
                'status' => 'success',
                'countryCode' => 'sa',
            ], 200),
        ]);

        $token = $teacherUser->createToken('teacher_auth_token')->plainTextToken;

        $first = $this->withHeader('Authorization', 'Bearer '.$token)
            ->withServerVariables(['REMOTE_ADDR' => '2.88.10.10'])
            ->getJson('/api/teacher/profile');

        $second = $this->withHeader('Authorization', 'Bearer '.$token)
            ->withServerVariables(['REMOTE_ADDR' => '2.88.10.10'])
            ->getJson('/api/teacher/profile');

        $first->assertStatus(200)
            ->assertJsonPath('data.country_code', 'SA');
        $this->assertEquals(125, (float) $first->json('data.category.teacher_rate'));

        $second->assertStatus(200)
            ->assertJsonPath('data.country_code', 'SA');
        $this->assertEquals(125, (float) $second->json('data.category.teacher_rate'));

        Http::assertSentCount(1);
    }

    public function test_teacher_profile_region_minutes_match_wallet_earnings_report(): void
    {
        [$teacherUser, $teacher] = $this->createTeacherWithDistinctIds();

        $egypt = $this->createCountry('Egypt', 'EG', 'EGP', 'egypt');
        $saudi = $this->createCountry('Saudi Arabia', 'SA', 'SAR', 'arab');
        $usa = $this->createCountry('United States', 'US', 'USD', 'foreign');

        $egStudent = $this->createStudent('match.eg@example.com', $egypt);
        $saStudent = $this->createStudent('match.sa@example.com', $saudi);
        $usStudent = $this->createStudent('match.us@example.com', $usa);

        CallSession::create([
            'student_id' => $egStudent->id,
            'teacher_id' => $teacher->id,
            'channel_name' => 'match_eg_call',
            'duration_minutes' => 18,
            'student_region' => 'egypt',
            'teacher_earnings' => 30.00,
            'status' => 'ended',
        ]);

        CallSession::create([
            'student_id' => $saStudent->id,
            'teacher_id' => $teacher->id,
            'channel_name' => 'match_sa_call',
            'duration_minutes' => 24,
            'student_region' => 'arab',
            'teacher_earnings' => 50.00,
            'status' => 'ended',
        ]);

        $slot = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => '2026-12-17',
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
            'is_booked' => true,
        ]);

        SlotBooking::create([
            'user_id' => $usStudent->id,
            'teacher_slot_id' => $slot->id,
            'status' => 'completed',
            'actual_duration' => 30,
            'student_region' => 'foreign',
            'teacher_earnings' => 75.00,
        ]);

        Http::fake();

        $token = $teacherUser->createToken('teacher_auth_token')->plainTextToken;

        $profileResponse = $this->withHeader('Authorization', 'Bearer '.$token)
            ->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->getJson('/api/teacher/profile')
            ->assertStatus(200);

        $walletReportResponse = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/teacher/wallet/earnings-report')
            ->assertStatus(200);

        $this->assertSame(
            $walletReportResponse->json('data.report.egypt.total_minutes'),
            $profileResponse->json('data.minutes_spent.egyptian_minutes')
        );
        $this->assertSame(
            $walletReportResponse->json('data.report.arab.total_minutes'),
            $profileResponse->json('data.minutes_spent.arab_minutes')
        );
        $this->assertSame(
            $walletReportResponse->json('data.report.foreign.total_minutes'),
            $profileResponse->json('data.minutes_spent.foreign_minutes')
        );

        Http::assertNothingSent();
    }
}
