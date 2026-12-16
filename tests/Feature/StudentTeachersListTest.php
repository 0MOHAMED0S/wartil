<?php

namespace Tests\Feature;

use App\Models\Rating;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Teacher_application;
use App\Models\Track;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StudentTeachersListTest extends TestCase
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
            $table->string('password');
            $table->string('role')->default('student');
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->string('gender')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('teacher_applications', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');
            $table->string('gender')->default('male');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->string('origin_country')->nullable();
            $table->string('residence_location')->default('Cairo');
            $table->string('profile_photo_path')->nullable();
            $table->string('qualification')->default('BA');
            $table->json('languages')->nullable();
            $table->unsignedInteger('experience_years')->default(0);
            $table->text('ijazas_text')->nullable();
            $table->string('status')->default('pending');
            $table->timestamps();
        });

        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('teacher_application_id');
            $table->decimal('salary', 8, 2)->default(0);
            $table->string('profile_photo_path')->default('');
            $table->unsignedInteger('minutes')->default(0);
            $table->boolean('is_online')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('tracks', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->text('description');
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('teacher_application_tracks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_application_id');
            $table->foreignId('track_id');
            $table->timestamps();
        });

        Schema::create('ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable();
            $table->foreignId('teacher_id')->nullable();
            $table->unsignedInteger('rating')->default(5);
            $table->text('comment')->nullable();
            $table->morphs('rateable');
            $table->timestamps();
        });

        Schema::create('call_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id');
            $table->foreignId('teacher_id');
            $table->string('channel_name')->unique();
            $table->string('status', 30)->default('ended');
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
            $table->timestamps();
        });
    }

    private function createStudent(string $gender = 'male', int $ageYears = 25): User
    {
        $user = User::create([
            'name'     => 'Student ' . $gender,
            'email'    => uniqid('stu_', true) . '@example.com',
            'password' => bcrypt('password'),
            'role'     => 'student',
        ]);

        Student::create([
            'user_id'    => $user->id,
            'gender'     => $gender,
            'birth_date' => now()->subYears($ageYears)->toDateString(),
        ]);

        return $user->fresh(['student', 'studentProfile']);
    }

    private function createTeacher(
        string $name,
        string $gender = 'male',
        string $status = 'approved',
        int $experienceYears = 5,
        string $teacherPhoto = '',
        ?string $appPhoto = null,
        ?Track $track = null
    ): Teacher {
        $user = User::create([
            'name'     => $name,
            'email'    => uniqid('tch_', true) . '@example.com',
            'password' => bcrypt('password'),
            'role'     => 'teacher',
        ]);

        $app = Teacher_application::create([
            'full_name'          => $name,
            'gender'             => $gender,
            'email'              => $user->email,
            'phone'              => '01000000000',
            'origin_country'     => 'EG',
            'residence_location' => 'Cairo',
            'profile_photo_path' => $appPhoto,
            'qualification'      => 'BA',
            'languages'          => ['arabic'],
            'experience_years'   => $experienceYears,
            'status'             => $status,
        ]);

        if ($track) {
            DB::table('teacher_application_tracks')->insert([
                'teacher_application_id' => $app->id,
                'track_id'               => $track->id,
            ]);
        }

        return Teacher::create([
            'user_id'                => $user->id,
            'teacher_application_id' => $app->id,
            'salary'                 => 0,
            'profile_photo_path'     => $teacherPhoto,
            'minutes'                => 0,
            'is_online'              => false,
        ]);
    }

    public function test_newly_approved_unrated_teachers_appear_in_teachers_featured_and_track_lists(): void
    {
        $track = Track::create([
            'name'        => 'مسار الحفظ والتلقين',
            'description' => 'Track description',
            'status'      => 'active',
        ]);

        $student = $this->createStudent('male', 25);
        Sanctum::actingAs($student);

        // Two approved unrated male teachers (matching the dashboard screenshot)
        $unratedA = $this->createTeacher('دعم ورتل', 'male', 'approved', 25, '', null, $track);
        $unratedB = $this->createTeacher('عبدالرحمن رمضان', 'male', 'approved', 10, 'teachers/photos/abdo.jpg', null, $track);
        // Pending / female teachers should not appear to adult male student
        $this->createTeacher('معلم قيد المراجعة', 'male', 'pending', 8, '', null, $track);
        $this->createTeacher('معلمة مجازة', 'female', 'approved', 12, '', null, $track);

        $indexRes = $this->getJson('/api/student/teachers?per_page=100');
        $indexRes->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.pagination.total', 2);

        $returnedIds = collect($indexRes->json('data.teachers'))->pluck('id')->all();
        $this->assertContains($unratedA->id, $returnedIds);
        $this->assertContains($unratedB->id, $returnedIds);

        $featuredRes = $this->getJson('/api/student/featured?per_page=100');
        $featuredRes->assertOk()
            ->assertJsonPath('data.pagination.total', 2);

        $trackRes = $this->getJson("/api/student/tracks/{$track->id}/teachers?per_page=100");
        $trackRes->assertOk()
            ->assertJsonPath('data.pagination.total', 2);

        // Unrated teacher should report rating 0 and fallback avatar URL cleanly
        $supportTeacher = collect($indexRes->json('data.teachers'))->firstWhere('id', $unratedA->id);
        $this->assertSame(0, $supportTeacher['reviews_count']);
        $this->assertSame(0, (int) $supportTeacher['rating']);
        $this->assertStringContainsString('ui-avatars.com', $supportTeacher['photo_url']);
    }

    public function test_rated_teachers_sort_first_and_child_students_see_all_approved_genders(): void
    {
        $track = Track::create([
            'name'        => 'تأسيس القراءة',
            'description' => 'Track description',
            'status'      => 'active',
        ]);

        $childStudent = $this->createStudent('female', 8);
        $rater = $this->createStudent('male', 22);

        $unratedMale = $this->createTeacher('معلم جديد', 'male', 'approved', 20, '', null, $track);
        $ratedFemale = $this->createTeacher('معلمة بتقييم', 'female', 'approved', 5, '', 'teacher-applications/photos/f.jpg', $track);

        Rating::create([
            'user_id'       => $rater->id,
            'teacher_id'    => $ratedFemale->id,
            'rating'        => 5,
            'comment'       => 'ممتازة',
            'rateable_id'   => $ratedFemale->id,
            'rateable_type' => Teacher::class,
        ]);

        Sanctum::actingAs($childStudent);

        $featuredRes = $this->getJson('/api/student/featured?per_page=10');
        $featuredRes->assertOk()
            ->assertJsonPath('data.pagination.total', 2)
            ->assertJsonPath('data.teachers.0.id', $ratedFemale->id)
            ->assertJsonPath('data.teachers.1.id', $unratedMale->id);

        // Verify female application photo accessor isn't double-prefixed with /storage/
        $femaleItem = $featuredRes->json('data.teachers.0');
        $this->assertSame(1, substr_count($femaleItem['photo_url'], '/storage/'));

        $trackRes = $this->getJson("/api/student/tracks/{$track->id}/teachers");
        $trackRes->assertOk()
            ->assertJsonPath('data.pagination.total', 2)
            ->assertJsonPath('data.teachers.0.id', $ratedFemale->id)
            ->assertJsonPath('data.teachers.1.id', $unratedMale->id);
    }
}

