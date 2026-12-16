<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Teacher_application;
use App\Models\User;
use App\Models\UserPackage;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class StudentProfileAndAccountDeletionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropAllTables();

        // Enforce foreign keys strictly like production MySQL/MariaDB
        DB::statement('PRAGMA foreign_keys = ON');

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
            $table->string('region')->nullable()->default('egypt');
            $table->boolean('status')->default(true);
            $table->timestamps();
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('country_id')->nullable();
            $table->string('phone')->nullable();
            $table->string('address')->nullable();
            $table->string('qualification')->nullable();
            $table->string('professional_status')->nullable();
            $table->enum('gender', ['male', 'female'])->default('male');
            $table->string('profile_photo_path')->nullable();
            $table->date('birth_date')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('teacher_applications', function (Blueprint $table) {
            $table->id();
            $table->string('full_name')->default('Teacher Name');
            $table->enum('gender', ['male', 'female'])->default('male');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->string('residence_location')->default('Cairo');
            $table->string('profile_photo_path')->default('teachers/default.jpg');
            $table->string('qualification')->default('Al-Azhar');
            $table->text('languages')->default('["arabic"]');
            $table->enum('status', ['pending', 'approved', 'rejected', 'not_active'])->default('approved');
            $table->timestamps();
        });

        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('teacher_application_id')->constrained('teacher_applications')->cascadeOnDelete();
            $table->unsignedInteger('minutes')->default(0);
            $table->decimal('salary', 8, 2)->default(0);
            $table->string('profile_photo_path')->default('teachers/default.jpg');
            $table->boolean('is_online')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('tracks', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('teacher_application_tracks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_application_id')->constrained('teacher_applications')->cascadeOnDelete();
            $table->foreignId('track_id')->constrained('tracks')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('teacher_voip_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->constrained('teachers')->cascadeOnDelete();
            $table->string('token')->unique();
            $table->string('environment')->default('production');
            $table->timestamps();
        });

        Schema::create('recitation_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->foreignId('teacher_id')->constrained('teachers')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('channel_name')->unique();
            $table->dateTime('start_at');
            $table->dateTime('end_at');
            $table->integer('duration_minutes')->default(30);
            $table->string('status')->default('ended');
            $table->timestamps();
        });

        Schema::create('session_students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recitation_session_id')->constrained('recitation_sessions')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('joined_at');
            $table->timestamp('left_at')->nullable();
            $table->timestamps();
        });

        // Laravel's HTTP sessions table (has user_id, NO student_id)
        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });

        // Matches production NOT NULL foreign keys on call_sessions
        Schema::create('call_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('teacher_id')->constrained('teachers')->cascadeOnDelete();
            $table->string('channel_name')->unique();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->integer('duration_minutes')->default(0);
            $table->string('status')->default('ended');
            $table->timestamps();
        });

        Schema::create('slot_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('teacher_slot_id')->default(1);
            $table->unsignedInteger('deducted_minutes')->default(0);
            $table->string('status')->default('scheduled');
            $table->timestamps();
        });

        // Matches production NOT NULL foreign keys on ratings
        Schema::create('ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('teacher_id')->constrained('teachers')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->morphs('rateable');
            $table->timestamps();
        });

        Schema::create('favorites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('teacher_id')->constrained('teacher_applications')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('user_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('package_id')->nullable();
            $table->decimal('remaining_minutes', 8, 2)->default(0);
            $table->timestamp('expires_at')->nullable();
            $table->string('status')->default('active');
            $table->boolean('is_gift')->default(false);
            $table->timestamps();
        });
    }

    private function seedCountry(): Country
    {
        return Country::create([
            'name' => 'Egypt',
            'code' => 'EG',
        ]);
    }

    private function createStudent(Country $country, string $email = 'student@example.com'): array
    {
        $user = User::create([
            'name' => 'Student User',
            'email' => $email,
            'password' => Hash::make('Secret1234'),
            'role' => 'student',
        ]);
        $user->markEmailAsVerified();

        $student = Student::create([
            'user_id' => $user->id,
            'country_id' => $country->id,
            'phone' => '01012345678',
            'gender' => 'male',
            'profile_photo_path' => 'students/avatar.jpg',
        ]);

        return [$user, $student];
    }

    private function createTeacher(string $email = 'teacher@example.com'): array
    {
        $user = User::create([
            'name' => 'Sheikh Ahmad',
            'email' => $email,
            'password' => Hash::make('Secret1234'),
            'role' => 'teacher',
        ]);
        $user->markEmailAsVerified();

        $application = Teacher_application::create([
            'full_name' => 'Sheikh Ahmad',
            'gender' => 'male',
            'email' => $email,
            'phone' => '01122334455',
            'status' => 'approved',
        ]);

        $teacher = Teacher::create([
            'user_id' => $user->id,
            'teacher_application_id' => $application->id,
            'salary' => 50,
            'profile_photo_path' => 'teachers/sheikh.jpg',
            'is_online' => true,
        ]);

        return [$user, $teacher, $application];
    }

    public function test_get_student_profile_returns_exact_structure_and_accurate_sessions_count_without_sql_warnings(): void
    {
        Log::spy();

        $country = $this->seedCountry();
        [$studentUser] = $this->createStudent($country, 'profile.student@example.com');
        [$otherStudentUser] = $this->createStudent($country, 'other.student@example.com');
        [$teacherUser, $teacher] = $this->createTeacher('profile.teacher@example.com');

        // 1. Completed calls (1 call = 75 minutes -> 1h 15m)
        DB::table('call_sessions')->insert([
            'student_id' => $studentUser->id,
            'teacher_id' => $teacher->id,
            'channel_name' => 'call_profile_1',
            'duration_minutes' => 75,
            'status' => 'ended',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 2. Active & cancelled slot bookings (only non-cancelled counted -> 1)
        DB::table('slot_bookings')->insert([
            [
                'user_id' => $studentUser->id,
                'teacher_slot_id' => 1,
                'status' => 'scheduled',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'user_id' => $studentUser->id,
                'teacher_slot_id' => 2,
                'status' => 'cancelled',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // 3. Recitation sessions attended in session_students (2 distinct sessions, including a rejoin row)
        $session1Id = DB::table('recitation_sessions')->insertGetId([
            'title' => 'Session 1',
            'teacher_id' => $teacher->id,
            'created_by' => $teacherUser->id,
            'channel_name' => 'recit_1',
            'start_at' => now()->subDays(2),
            'end_at' => now()->subDays(2)->addHour(),
            'duration_minutes' => 60,
            'status' => 'ended',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $session2Id = DB::table('recitation_sessions')->insertGetId([
            'title' => 'Session 2',
            'teacher_id' => $teacher->id,
            'created_by' => $teacherUser->id,
            'channel_name' => 'recit_2',
            'start_at' => now()->subDay(),
            'end_at' => now()->subDay()->addHour(),
            'duration_minutes' => 60,
            'status' => 'ended',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('session_students')->insert([
            ['recitation_session_id' => $session1Id, 'user_id' => $studentUser->id, 'joined_at' => now()->subDays(2)],
            ['recitation_session_id' => $session1Id, 'user_id' => $studentUser->id, 'joined_at' => now()->subDays(2)->addMinutes(5)],
            ['recitation_session_id' => $session2Id, 'user_id' => $studentUser->id, 'joined_at' => now()->subDay()],
            ['recitation_session_id' => $session2Id, 'user_id' => $otherStudentUser->id, 'joined_at' => now()->subDay()],
        ]);

        // 4. Laravel HTTP session row should NOT affect recitation sessions_count
        DB::table('sessions')->insert([
            'id' => 'laravel_http_session_1',
            'user_id' => $studentUser->id,
            'payload' => 'serialized',
            'last_activity' => time(),
        ]);

        // 5. Available minutes package
        UserPackage::create([
            'user_id' => $studentUser->id,
            'package_id' => null,
            'remaining_minutes' => 25,
            'expires_at' => now()->addDays(10),
            'status' => 'active',
            'is_gift' => true,
        ]);

        $token = $studentUser->createToken('student_token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/student/profile');

        $response->assertOk()
            ->assertJsonStructure([
                'status',
                'data' => [
                    'id',
                    'name',
                    'email',
                    'role',
                    'parent_id',
                    'deleted_at',
                    'is_dependent',
                    'student' => [
                        'id',
                        'user_id',
                        'country_id',
                        'profile_photo_path',
                        'profile_photo_url',
                        'country',
                    ],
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
            ])
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.id', $studentUser->id)
            ->assertJsonPath('data.is_dependent', false)
            ->assertJsonPath('data.statistics.calls_count', 1)
            ->assertJsonPath('data.statistics.slots_count', 1)
            ->assertJsonPath('data.statistics.sessions_count', 2)
            ->assertJsonPath('data.statistics.available_minutes', 25)
            ->assertJsonPath('data.statistics.learning_stats.total_minutes', 75)
            ->assertJsonPath('data.statistics.learning_stats.hours', 1)
            ->assertJsonPath('data.statistics.learning_stats.minutes', 15)
            ->assertJsonPath('data.statistics.learning_stats.formatted', '1 ساعة و 15 دقيقة');

        // Guarantee zero SQL warnings or errors were logged
        Log::shouldNotHaveReceived('warning');
        Log::shouldNotHaveReceived('error');
    }

    public function test_account_deletion_succeeds_for_student_only_user_with_not_null_call_sessions(): void
    {
        Log::spy();

        $country = $this->seedCountry();
        [$studentUser, $student] = $this->createStudent($country, 'student72@example.com');
        [, $teacher, $application] = $this->createTeacher('active.teacher@example.com');

        // Student has historical call session (NOT NULL student_id), favorite, rating, slot booking
        $callId = DB::table('call_sessions')->insertGetId([
            'student_id' => $studentUser->id,
            'teacher_id' => $teacher->id,
            'channel_name' => 'student_call_1',
            'duration_minutes' => 15,
            'status' => 'ended',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('favorites')->insert([
            'student_id' => $student->id,
            'teacher_id' => $application->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('ratings')->insert([
            'user_id' => $studentUser->id,
            'teacher_id' => $teacher->id,
            'rating' => 5,
            'rateable_type' => 'App\\Models\\CallSession',
            'rateable_id' => $callId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('slot_bookings')->insert([
            'user_id' => $studentUser->id,
            'teacher_slot_id' => 1,
            'status' => 'scheduled',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $token = $studentUser->createToken('student_delete_token')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->deleteJson('/api/account')
            ->assertOk()
            ->assertExactJson([
                'status' => true,
                'message' => 'Account deleted successfully.',
            ]);

        Log::shouldNotHaveReceived('error');

        // Student & user soft-deleted and anonymized
        $this->assertNull(User::find($studentUser->id));
        $trashedUser = User::withTrashed()->findOrFail($studentUser->id);
        $this->assertNotNull($trashedUser->deleted_at);
        $this->assertStringStartsWith('deleted_'.$studentUser->id.'_', $trashedUser->email);
        $this->assertSame(0, $trashedUser->tokens()->count());

        $this->assertNull(Student::find($student->id));
        $trashedStudent = Student::withTrashed()->findOrFail($student->id);
        $this->assertNotNull($trashedStudent->deleted_at);
        $this->assertNull($trashedStudent->phone);

        // Favorites, ratings, slot bookings removed; historical call_sessions preserved intact
        $this->assertDatabaseMissing('favorites', ['student_id' => $student->id]);
        $this->assertDatabaseMissing('ratings', ['user_id' => $studentUser->id]);
        $this->assertDatabaseMissing('slot_bookings', ['user_id' => $studentUser->id]);
        $this->assertDatabaseHas('call_sessions', ['id' => $callId, 'student_id' => $studentUser->id]);

        // Unrelated teacher remains completely untouched
        $this->assertNotNull(Teacher::find($teacher->id));

        // Revoked token cannot access protected routes
        app('auth')->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/student/profile')
            ->assertStatus(401);
    }

    public function test_account_deletion_succeeds_for_teacher_user_and_soft_deletes_teacher_safely(): void
    {
        Log::spy();

        $country = $this->seedCountry();
        [$studentUser, $student] = $this->createStudent($country, 'caller.student@example.com');
        [$teacherUser, $teacher, $application] = $this->createTeacher('delete.teacher@example.com');

        // Attach track, favorite, VoIP token, historical call session, and rating to teacher
        $trackId = DB::table('tracks')->insertGetId([
            'name' => 'Tajweed',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('teacher_application_tracks')->insert([
            'teacher_application_id' => $application->id,
            'track_id' => $trackId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('favorites')->insert([
            'student_id' => $student->id,
            'teacher_id' => $application->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('teacher_voip_tokens')->insert([
            'teacher_id' => $teacher->id,
            'token' => str_repeat('a', 64),
            'environment' => 'production',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $callId = DB::table('call_sessions')->insertGetId([
            'student_id' => $studentUser->id,
            'teacher_id' => $teacher->id,
            'channel_name' => 'teacher_call_1',
            'duration_minutes' => 20,
            'status' => 'ended',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $ratingId = DB::table('ratings')->insertGetId([
            'user_id' => $studentUser->id,
            'teacher_id' => $teacher->id,
            'rating' => 5,
            'rateable_type' => 'App\\Models\\CallSession',
            'rateable_id' => $callId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $teacherToken = $teacherUser->createToken('teacher_delete_token')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$teacherToken)
            ->deleteJson('/api/account')
            ->assertOk()
            ->assertExactJson([
                'status' => true,
                'message' => 'Account deleted successfully.',
            ]);

        Log::shouldNotHaveReceived('error');

        // Teacher is soft-deleted (NOT hard-deleted), marked offline, excluded from active Teacher queries
        $this->assertNull(Teacher::find($teacher->id));
        $trashedTeacher = Teacher::withTrashed()->findOrFail($teacher->id);
        $this->assertNotNull($trashedTeacher->deleted_at);
        $this->assertFalse((bool) $trashedTeacher->is_online);

        // Related teacher application anonymized, tracks detached, favorites & VoIP tokens removed
        $updatedApp = DB::table('teacher_applications')->where('id', $application->id)->first();
        $this->assertStringStartsWith('deleted_'.$teacherUser->id.'_', $updatedApp->email);
        $this->assertNull($updatedApp->phone);
        $this->assertDatabaseMissing('teacher_application_tracks', ['teacher_application_id' => $application->id]);
        $this->assertDatabaseMissing('favorites', ['teacher_id' => $application->id]);
        $this->assertDatabaseMissing('teacher_voip_tokens', ['teacher_id' => $teacher->id]);

        // Historical call_sessions & ratings remain intact with no FK / NOT NULL violations
        $this->assertDatabaseHas('call_sessions', ['id' => $callId, 'teacher_id' => $teacher->id]);
        $this->assertDatabaseHas('ratings', ['id' => $ratingId, 'teacher_id' => $teacher->id]);

        // User soft-deleted and tokens revoked
        $this->assertNull(User::find($teacherUser->id));
        $trashedUser = User::withTrashed()->findOrFail($teacherUser->id);
        $this->assertNotNull($trashedUser->deleted_at);
        $this->assertStringStartsWith('deleted_'.$teacherUser->id.'_', $trashedUser->email);
        $this->assertSame(0, $trashedUser->tokens()->count());

        // Soft-deleted teacher no longer appears in student teachers listing
        app('auth')->forgetGuards();
        $studentToken = $studentUser->createToken('student_browse')->plainTextToken;
        $this->withHeader('Authorization', 'Bearer '.$studentToken)
            ->getJson('/api/student/teachers')
            ->assertOk()
            ->assertJsonCount(0, 'data.teachers');
    }
}
