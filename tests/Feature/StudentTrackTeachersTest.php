<?php

namespace Tests\Feature;

use App\Models\Rating;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Track;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StudentTrackTeachersTest extends TestCase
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
            $table->boolean('privacy_agree')->default(true);
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->rememberToken();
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

        Schema::create('tracks', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('icon')->nullable();
            $table->string('target_group')->nullable();
            $table->string('marketing_value')->nullable();
            $table->text('description');
            $table->string('status')->default('active');
            $table->timestamps();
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
            $table->unsignedInteger('experience_years')->default(5);
            $table->unsignedInteger('work_hours')->default(20);
            $table->string('online_experience')->nullable();
            $table->string('internet_quality')->nullable();
            $table->string('tech_skills')->nullable();
            $table->text('ijazas_text')->nullable();
            $table->string('cv_pdf_path')->nullable();
            $table->string('status')->default('approved');
            $table->timestamps();
        });

        Schema::create('teacher_application_tracks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_application_id');
            $table->foreignId('track_id');
            $table->timestamps();
        });

        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('teacher_application_id')->nullable();
            $table->foreignId('category_id')->nullable();
            $table->decimal('salary', 8, 2)->default(0);
            $table->decimal('balance', 10, 2)->default(0);
            $table->string('profile_photo_path')->default('');
            $table->unsignedInteger('minutes')->default(0);
            $table->boolean('is_online')->default(false);
            $table->timestamps();
            $table->softDeletes();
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
            $table->string('start_time', 10);
            $table->string('end_time', 10);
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

        Schema::create('recitation_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id');
            $table->string('title')->default('حلقة');
            $table->timestamps();
        });

        Schema::create('session_students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recitation_session_id');
            $table->foreignId('user_id');
            $table->timestamps();
        });

        Schema::create('favorites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id');
            $table->foreignId('teacher_id');
            $table->timestamps();
            $table->unique(['student_id', 'teacher_id']);
        });

        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 5);
            $table->timestamps();
        });
    }

    /**
     * Seed tracks with exact IDs 1..5 to match production repro scenario.
     *
     * @return array<int, Track>
     */
    private function seedFiveTracks(): array
    {
        $names = [
            1 => 'مسار الحفظ والتلقين',
            2 => 'مسار تصحيح التلاوة',
            3 => 'مسار الإجازة بالسند',
            4 => 'مسار تأسيس القراءة والكتابة',
            5 => 'مسار المراجعة والتثبيت',
        ];

        $tracks = [];
        foreach ($names as $id => $name) {
            DB::table('tracks')->insert([
                'id' => $id,
                'name' => $name,
                'icon' => "tracks/track_{$id}.png",
                'target_group' => 'جميع الفئات',
                'marketing_value' => 'مسار معتمد',
                'description' => "وصف {$name}",
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $tracks[$id] = Track::findOrFail($id);
        }

        return $tracks;
    }

    private function createStudent(string $gender = 'male', int $ageYears = 25): User
    {
        $user = User::create([
            'name' => "طالب {$gender}",
            'email' => uniqid('stu_', true).'@wartil.com',
            'password' => Hash::make('Pass12345!'),
            'role' => 'student',
        ]);

        Student::create([
            'user_id' => $user->id,
            'gender' => $gender,
            'birth_date' => now()->subYears($ageYears)->toDateString(),
        ]);

        return $user->fresh(['student', 'studentProfile']);
    }

    /**
     * @param  array<int, int>  $trackIds
     */
    private function createTeacherWithTracks(
        string $name,
        array $trackIds,
        array $options = []
    ): Teacher {
        $user = User::create([
            'name' => $name,
            'email' => $options['email'] ?? uniqid('tch_', true).'@wartil.com',
            'password' => Hash::make('Pass12345!'),
            'role' => 'teacher',
        ]);

        $appData = [
            'full_name' => $name,
            'gender' => $options['gender'] ?? 'male',
            'email' => $user->email,
            'phone' => '01012345678',
            'origin_country' => $options['country'] ?? 'EG',
            'residence_location' => 'Cairo',
            'profile_photo_path' => $options['app_photo'] ?? null,
            'qualification' => $options['qualification'] ?? 'ليسانس علوم قرآن',
            'languages' => array_key_exists('languages', $options)
                ? ($options['languages'] === null ? null : json_encode($options['languages']))
                : json_encode(['arabic']),
            'ijazas_text' => $options['ijazas_text'] ?? 'إجازة في رواية حفص عن عاصم',
            'experience_years' => $options['experience_years'] ?? 8,
            'status' => $options['status'] ?? 'approved',
            'created_at' => now(),
            'updated_at' => now(),
        ];

        if (isset($options['application_id'])) {
            $appData['id'] = (int) $options['application_id'];
            DB::table('teacher_applications')->insert($appData);
            $appId = (int) $options['application_id'];
        } else {
            $appId = (int) DB::table('teacher_applications')->insertGetId($appData);
        }

        foreach ($trackIds as $trackId) {
            DB::table('teacher_application_tracks')->insert([
                'teacher_application_id' => $appId,
                'track_id' => (int) $trackId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $teacherData = [
            'user_id' => $user->id,
            'teacher_application_id' => $appId,
            'salary' => 0,
            'balance' => 0,
            'profile_photo_path' => $options['photo'] ?? 'teachers/photos/default.jpg',
            'minutes' => 0,
            'is_online' => (bool) ($options['is_online'] ?? true),
            'created_at' => now(),
            'updated_at' => now(),
        ];

        if (isset($options['teacher_id'])) {
            $teacherData['id'] = (int) $options['teacher_id'];
            DB::table('teachers')->insert($teacherData);
            $teacher = Teacher::findOrFail((int) $options['teacher_id']);
        } else {
            $teacherId = (int) DB::table('teachers')->insertGetId($teacherData);
            $teacher = Teacher::findOrFail($teacherId);
        }

        if (! empty($options['soft_delete_teacher'])) {
            $teacher->delete();
        }
        if (! empty($options['soft_delete_user'])) {
            $user->delete();
        }

        return $teacher;
    }

    public function test_1_exact_repro_multi_track_teacher_appears_in_all_four_assigned_tracks_and_not_track_four(): void
    {
        $this->seedFiveTracks();

        // Exact production repro: teacher_id = 22, teacher_application_id = 197, tracks = [1, 2, 3, 5]
        $multiTrackTeacher = $this->createTeacherWithTracks('الشيخ عبد الله المتعدد', [1, 2, 3, 5], [
            'teacher_id' => 22,
            'application_id' => 197,
            'gender' => 'male',
            'experience_years' => 12,
        ]);

        $student = $this->createStudent('male', 26);
        Sanctum::actingAs($student);

        // MUST appear in EVERY assigned track (1, 2, 3, 5)
        foreach ([1, 2, 3, 5] as $assignedTrackId) {
            $response = $this->getJson("/api/student/tracks/{$assignedTrackId}/teachers?per_page=100");
            $response->assertOk()
                ->assertJsonPath('status', true)
                ->assertJsonPath('data.pagination.total', 1);

            $teachers = $response->json('data.teachers');
            $this->assertCount(1, $teachers);
            $this->assertSame(22, $teachers[0]['id']);
            $this->assertEqualsCanonicalizing(
                [1, 2, 3, 5],
                array_column($teachers[0]['specialties'], 'id'),
                "Teacher #22 specialties mismatch on track {$assignedTrackId}"
            );
        }

        // MUST NOT appear in unassigned track 4
        $track4Res = $this->getJson('/api/student/tracks/4/teachers?per_page=100');
        $track4Res->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.pagination.total', 0)
            ->assertJsonCount(0, 'data.teachers');

        // Also verify GET /api/student/teachers and GET /api/student/teachers/22 list all 4 tracks
        $allRes = $this->getJson('/api/student/teachers?per_page=100')->assertOk();
        $this->assertSame(22, $allRes->json('data.teachers.0.id'));
        $this->assertEqualsCanonicalizing([1, 2, 3, 5], array_column($allRes->json('data.teachers.0.specialties'), 'id'));

        $showRes = $this->getJson("/api/student/teachers/{$multiTrackTeacher->id}")->assertOk();
        $this->assertSame(22, $showRes->json('data.id'));
        $this->assertEqualsCanonicalizing([1, 2, 3, 5], array_column($showRes->json('data.specialties'), 'id'));

        // O(1) Zero N+1 query invariance check on GET /api/student/tracks/1/teachers
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson('/api/student/tracks/1/teachers?per_page=100')->assertOk();
        $queriesWithOneTeacher = count(DB::getQueryLog());
        DB::disableQueryLog();

        for ($i = 1; $i <= 8; $i++) {
            $this->createTeacherWithTracks("معلم إضافي {$i}", [1, 2], ['gender' => 'male']);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson('/api/student/tracks/1/teachers?per_page=100')->assertOk()->assertJsonPath('data.pagination.total', 9);
        $queriesWithNineTeachers = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertSame($queriesWithOneTeacher, $queriesWithNineTeachers, 'getTeachersByTrack must stay O(1) with zero N+1 queries.');
    }

    public function test_2_single_track_and_zero_track_teachers_behave_accurately(): void
    {
        $this->seedFiveTracks();

        $singleTrackTeacher = $this->createTeacherWithTracks('معلم مسار واحد', [4], ['gender' => 'male']);
        $zeroTrackTeacher = $this->createTeacherWithTracks('معلم بدون مسارات', [], ['gender' => 'male']);

        $student = $this->createStudent('male', 24);
        Sanctum::actingAs($student);

        // Single-track teacher appears ONLY in track 4
        $track4 = $this->getJson('/api/student/tracks/4/teachers?per_page=100')->assertOk();
        $this->assertSame([$singleTrackTeacher->id], array_column($track4->json('data.teachers'), 'id'));

        // Neither appears in tracks 1, 2, 3, 5 (and zero-track teacher appears in NO track)
        foreach ([1, 2, 3, 5] as $trackId) {
            $res = $this->getJson("/api/student/tracks/{$trackId}/teachers?per_page=100")->assertOk();
            $this->assertSame([], array_column($res->json('data.teachers'), 'id'));
        }

        // General /api/student/teachers includes both approved teachers; zero-track teacher has specialties: []
        $allTeachers = collect($this->getJson('/api/student/teachers?per_page=100')->assertOk()->json('data.teachers'));
        $zeroItem = $allTeachers->firstWhere('id', $zeroTrackTeacher->id);
        $this->assertNotNull($zeroItem);
        $this->assertSame([], $zeroItem['specialties']);
    }

    public function test_3_no_duplicate_teacher_rows_or_duplicate_specialties_even_with_duplicate_pivot_entries(): void
    {
        $this->seedFiveTracks();

        $teacher = $this->createTeacherWithTracks('معلم بلا تكرار', [1, 2, 3, 5], [
            'teacher_id' => 30,
            'application_id' => 210,
            'gender' => 'male',
        ]);

        // Simulate duplicate pivot rows (e.g. from legacy manual DB edits)
        DB::table('teacher_application_tracks')->insert([
            ['teacher_application_id' => 210, 'track_id' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['teacher_application_id' => 210, 'track_id' => 2, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $student = $this->createStudent('male', 28);
        Sanctum::actingAs($student);

        foreach ([1, 2, 3, 5] as $trackId) {
            $res = $this->getJson("/api/student/tracks/{$trackId}/teachers?per_page=100")->assertOk();
            $ids = array_column($res->json('data.teachers'), 'id');

            $this->assertSame([$teacher->id], $ids, "Duplicate row detected for teacher on track {$trackId}");
            $this->assertSame(1, $res->json('data.pagination.total'));

            $specialtyIds = array_column($res->json('data.teachers.0.specialties'), 'id');
            $this->assertCount(4, $specialtyIds, 'Duplicate specialty detected in teacher response');
            $this->assertEqualsCanonicalizing([1, 2, 3, 5], $specialtyIds);
        }
    }

    public function test_4_eligibility_and_exclusion_rules_for_soft_deleted_unapproved_and_gender_filtered_teachers(): void
    {
        $this->seedFiveTracks();

        $eligibleMale = $this->createTeacherWithTracks('معلم مؤهل', [1, 2], ['gender' => 'male', 'status' => 'approved']);
        $eligibleFemale = $this->createTeacherWithTracks('معلمة مؤهلة', [1, 2], ['gender' => 'female', 'status' => 'approved']);

        // Ineligible teachers assigned to tracks [1, 2]
        $this->createTeacherWithTracks('معلم محذوف ناعماً', [1, 2], ['gender' => 'male', 'status' => 'approved', 'soft_delete_teacher' => true]);
        $this->createTeacherWithTracks('معلم حسابه محذوف', [1, 2], ['gender' => 'male', 'status' => 'approved', 'soft_delete_user' => true]);
        $this->createTeacherWithTracks('معلم قيد المراجعة', [1, 2], ['gender' => 'male', 'status' => 'pending']);
        $this->createTeacherWithTracks('معلم مرفوض', [1, 2], ['gender' => 'male', 'status' => 'rejected']);
        $this->createTeacherWithTracks('معلم غير مفعل', [1, 2], ['gender' => 'male', 'status' => 'not_active']);

        // Approved application WITHOUT a Teacher profile row
        $orphanAppId = DB::table('teacher_applications')->insertGetId([
            'full_name' => 'طلب بدون بروفايل',
            'gender' => 'male',
            'email' => 'orphan@wartil.com',
            'status' => 'approved',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('teacher_application_tracks')->insert([
            'teacher_application_id' => $orphanAppId,
            'track_id' => 1,
        ]);

        // 1. Adult male student -> sees ONLY eligibleMale on both track 1 and track 2
        Sanctum::actingAs($this->createStudent('male', 25));
        foreach ([1, 2] as $trackId) {
            $res = $this->getJson("/api/student/tracks/{$trackId}/teachers?per_page=100")->assertOk();
            $this->assertSame([$eligibleMale->id], array_column($res->json('data.teachers'), 'id'));
        }

        // 2. Adult female student -> sees ONLY eligibleFemale on both track 1 and track 2
        Sanctum::actingAs($this->createStudent('female', 25));
        foreach ([1, 2] as $trackId) {
            $res = $this->getJson("/api/student/tracks/{$trackId}/teachers?per_page=100")->assertOk();
            $this->assertSame([$eligibleFemale->id], array_column($res->json('data.teachers'), 'id'));
        }

        // 3. Child student (age <= 10) -> sees BOTH eligibleMale and eligibleFemale, still excluding all 6 ineligible rows
        Sanctum::actingAs($this->createStudent('female', 8));
        foreach ([1, 2] as $trackId) {
            $res = $this->getJson("/api/student/tracks/{$trackId}/teachers?per_page=100")->assertOk();
            $this->assertEqualsCanonicalizing(
                [$eligibleMale->id, $eligibleFemale->id],
                array_column($res->json('data.teachers'), 'id')
            );
        }
    }

    public function test_5_track_counts_and_active_tracks_listing_parity(): void
    {
        $this->seedFiveTracks();

        // Stopped track MUST NOT appear in GET /api/student/tracks
        Track::create([
            'name' => 'مسار متوقف',
            'description' => 'مسار غير مفعل حالياً',
            'status' => 'stopped',
        ]);

        // Seed multi-track teachers across tracks 1..5
        $this->createTeacherWithTracks('معلم أ', [1, 2, 3, 5], ['gender' => 'male', 'status' => 'approved']);
        $this->createTeacherWithTracks('معلمة ب', [1, 3, 4], ['gender' => 'female', 'status' => 'approved']);
        $this->createTeacherWithTracks('معلم ج محذوف', [1, 2, 4], ['gender' => 'male', 'status' => 'approved', 'soft_delete_teacher' => true]);
        $this->createTeacherWithTracks('معلم د معطل', [1, 5], ['gender' => 'male', 'status' => 'not_active']);

        // Child student sees all eligible approved teachers regardless of gender
        $childStudent = $this->createStudent('male', 9);
        Sanctum::actingAs($childStudent);

        $tracksRes = $this->getJson('/api/student/tracks?per_page=20')->assertOk();
        $returnedTrackIds = array_column($tracksRes->json('data.data'), 'id');
        $this->assertEqualsCanonicalizing([1, 2, 3, 4, 5], $returnedTrackIds);

        // Verify canonical Track::withCount('approvedTeachers') matches GET /api/student/tracks/{id}/teachers totals 100%
        $tracksWithCounts = Track::where('status', 'active')
            ->withCount('approvedTeachers')
            ->get()
            ->keyBy('id');

        $expectedTotals = [1 => 2, 2 => 1, 3 => 2, 4 => 1, 5 => 1];

        foreach ($expectedTotals as $trackId => $expectedCount) {
            $apiTotal = $this->getJson("/api/student/tracks/{$trackId}/teachers?per_page=100")
                ->assertOk()
                ->json('data.pagination.total');

            $this->assertSame($expectedCount, $apiTotal, "API total mismatch on track {$trackId}");
            $this->assertSame($expectedCount, (int) $tracksWithCounts[$trackId]->approved_teachers_count, "Track::approvedTeachers count mismatch on track {$trackId}");
        }
    }

    public function test_6_admin_track_sync_immediately_reflects_in_student_track_teachers_api(): void
    {
        $this->seedFiveTracks();

        $admin = User::create([
            'name' => 'Platform Owner',
            'email' => 'owner@wartil.com',
            'password' => Hash::make('AdminPass123!'),
            'role' => 'admin',
        ]);

        $teacher = $this->createTeacherWithTracks('معلم قابل للتحديث', [1, 2, 3, 5], [
            'teacher_id' => 22,
            'application_id' => 197,
            'gender' => 'male',
        ]);

        // Admin updates teacher #22 tracks via PUT /admin/teachers/{teacher}/tracks (including duplicate track ID 4)
        $this->actingAs($admin)
            ->put(route('teachers.tracks.update', $teacher), [
                'tracks' => [2, 4, 4],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        // Verify clean pivot state with zero stale or duplicate entries
        $pivotTrackIds = DB::table('teacher_application_tracks')
            ->where('teacher_application_id', 197)
            ->pluck('track_id')
            ->map(fn ($id) => (int) $id)
            ->all();
        $this->assertEqualsCanonicalizing([2, 4], $pivotTrackIds);
        $this->assertCount(2, $pivotTrackIds);

        // Immediately query Student API
        $student = $this->createStudent('male', 27);
        Sanctum::actingAs($student);

        // Now present ONLY in tracks 2 and 4
        foreach ([2, 4] as $presentTrackId) {
            $res = $this->getJson("/api/student/tracks/{$presentTrackId}/teachers?per_page=100")->assertOk();
            $this->assertSame([22], array_column($res->json('data.teachers'), 'id'));
            $this->assertEqualsCanonicalizing([2, 4], array_column($res->json('data.teachers.0.specialties'), 'id'));
        }

        // Immediately removed from tracks 1, 3, 5
        foreach ([1, 3, 5] as $removedTrackId) {
            $res = $this->getJson("/api/student/tracks/{$removedTrackId}/teachers?per_page=100")->assertOk();
            $this->assertSame([], array_column($res->json('data.teachers'), 'id'));
            $this->assertSame(0, $res->json('data.pagination.total'));
        }
    }

    public function test_7_strict_zero_regression_json_contract_on_track_teachers_and_tracks_endpoints(): void
    {
        $this->seedFiveTracks();

        $teacher = $this->createTeacherWithTracks('الشيخ ياسين محمد', [1, 2, 3, 5], [
            'teacher_id' => 22,
            'application_id' => 197,
            'gender' => 'male',
            'country' => 'EG',
            'experience_years' => 10,
            'photo' => 'teachers/photos/yassin.jpg',
        ]);

        $student = $this->createStudent('male', 25);

        Rating::create([
            'user_id' => $student->id,
            'teacher_id' => $teacher->id,
            'rating' => 5,
            'comment' => 'ممتاز جداً',
            'rateable_id' => $teacher->id,
            'rateable_type' => Teacher::class,
        ]);

        Sanctum::actingAs($student);

        // 1. Strict JSON contract on GET /api/student/tracks/{trackId}/teachers
        $trackTeachersRes = $this->getJson('/api/student/tracks/1/teachers?per_page=10')->assertOk();
        $payload = $trackTeachersRes->json();

        $this->assertSame(['status', 'message', 'data'], array_keys($payload));
        $this->assertTrue($payload['status']);
        $this->assertSame('تم جلب المعلمين في هذا المسار بنجاح.', $payload['message']);
        $this->assertSame(['teachers', 'pagination'], array_keys($payload['data']));
        $this->assertSame(
            ['total', 'per_page', 'current_page', 'total_pages'],
            array_keys($payload['data']['pagination'])
        );
        $this->assertIsInt($payload['data']['pagination']['total']);
        $this->assertIsInt($payload['data']['pagination']['per_page']);
        $this->assertIsInt($payload['data']['pagination']['current_page']);
        $this->assertIsInt($payload['data']['pagination']['total_pages']);

        $teacherItem = $payload['data']['teachers'][0];
        $this->assertSame(
            ['id', 'name', 'photo_url', 'is_online', 'is_favorite', 'rating', 'reviews_count', 'country', 'languages', 'experience_years', 'specialties'],
            array_keys($teacherItem)
        );
        $this->assertIsInt($teacherItem['id']);
        $this->assertIsString($teacherItem['name']);
        $this->assertIsString($teacherItem['photo_url']);
        $this->assertIsBool($teacherItem['is_online']);
        $this->assertIsBool($teacherItem['is_favorite']);
        $this->assertTrue(is_int($teacherItem['rating']) || is_float($teacherItem['rating']));
        $this->assertIsInt($teacherItem['reviews_count']);
        $this->assertIsString($teacherItem['country']);
        $this->assertIsArray($teacherItem['languages']);
        $this->assertIsInt($teacherItem['experience_years']);
        $this->assertIsArray($teacherItem['specialties']);
        $this->assertCount(4, $teacherItem['specialties']);

        foreach ($teacherItem['specialties'] as $specialty) {
            $this->assertSame(['id', 'name'], array_keys($specialty));
            $this->assertIsInt($specialty['id']);
            $this->assertIsString($specialty['name']);
        }

        // 2. Strict JSON contract on GET /api/student/tracks (ZERO keys added/removed/renamed)
        $tracksRes = $this->getJson('/api/student/tracks?per_page=10')->assertOk();
        $tracksPayload = $tracksRes->json();

        $this->assertSame(['status', 'message', 'data'], array_keys($tracksPayload));
        $this->assertTrue($tracksPayload['status']);
        $this->assertSame('تم جلب المسارات بنجاح.', $tracksPayload['message']);
        $this->assertIsArray($tracksPayload['data']['data']);
        $this->assertCount(5, $tracksPayload['data']['data']);

        foreach ($tracksPayload['data']['data'] as $trackItem) {
            $this->assertSame(
                ['id', 'name', 'target_group', 'marketing_value', 'description', 'icon_url', 'created_at'],
                array_keys($trackItem)
            );
            $this->assertIsInt($trackItem['id']);
            $this->assertIsString($trackItem['name']);
            $this->assertIsString($trackItem['description']);
            $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', $trackItem['created_at']);
        }
    }

    public function test_8_track_endpoint_supports_all_server_side_filters_and_never_leaks_other_tracks(): void
    {
        $this->seedFiveTracks();
        $rater = $this->createStudent('male', 26);

        $tEgOnline = $this->createTeacherWithTracks('الشيخ أحمد المصري', [1], [
            'country' => 'EG',
            'languages' => ['arabic', 'english'],
            'ijazas_text' => 'إجازة بالسند المتصل برواية حفص عن عاصم',
            'is_online' => true,
        ]);
        Rating::create([
            'user_id' => $rater->id,
            'teacher_id' => $tEgOnline->id,
            'rating' => 5,
            'rateable_id' => $tEgOnline->id,
            'rateable_type' => Teacher::class,
        ]);

        $tSaOffline = $this->createTeacherWithTracks('الشيخ فهد السعودي', [1], [
            'country' => 'SA',
            'languages' => ['arabic'],
            'ijazas_text' => 'مجاز برواية قالون عن نافع',
            'is_online' => false,
        ]);
        Rating::create([
            'user_id' => $rater->id,
            'teacher_id' => $tSaOffline->id,
            'rating' => 4,
            'rateable_id' => $tSaOffline->id,
            'rateable_type' => Teacher::class,
        ]);

        // Matching ALL filters EXCEPT belongs ONLY to Track 2 -> MUST NEVER leak into Track 1!
        $tOtherTrack = $this->createTeacherWithTracks('الشيخ أحمد المسار الثاني', [2], [
            'country' => 'EG',
            'languages' => ['arabic', 'english'],
            'ijazas_text' => 'إجازة في رواية حفص عن عاصم',
            'is_online' => true,
        ]);
        Rating::create([
            'user_id' => $rater->id,
            'teacher_id' => $tOtherTrack->id,
            'rating' => 5,
            'rateable_id' => $tOtherTrack->id,
            'rateable_type' => Teacher::class,
        ]);

        Sanctum::actingAs($this->createStudent('male', 25));

        // search (Arabic-normalized)
        $this->getJson('/api/student/tracks/1/teachers?search='.urlencode('احمد'))
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.teachers.0.id', $tEgOnline->id);

        // status=online & status=offline
        $this->getJson('/api/student/tracks/1/teachers?status=online')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.teachers.0.id', $tEgOnline->id);

        $this->getJson('/api/student/tracks/1/teachers?status=offline')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.teachers.0.id', $tSaOffline->id);

        // nationality=EG, language=english, riwaya=حفص, rating=4.5
        foreach ([
            'nationality=EG',
            'language=english',
            'riwaya='.urlencode('حفص'),
            'rating=4.5',
            'status=online&nationality=EG&language=english&riwaya='.urlencode('حفص').'&rating=4.5',
        ] as $query) {
            $res = $this->getJson("/api/student/tracks/1/teachers?{$query}")->assertOk();
            $this->assertSame([$tEgOnline->id], array_column($res->json('data.teachers'), 'id'), "Failed filter: {$query}");
        }

        // Query params specialty_id=2 or track=all MUST NOT escape path {trackId} = 1
        foreach (['specialty_id=2', 'track=all'] as $escapeAttempt) {
            $ids = array_column($this->getJson("/api/student/tracks/1/teachers?{$escapeAttempt}")->assertOk()->json('data.teachers'), 'id');
            $this->assertNotContains($tOtherTrack->id, $ids);
            $this->assertEqualsCanonicalizing([$tEgOnline->id, $tSaOffline->id], $ids);
        }
    }

    public function test_9_track_endpoint_pagination_filters_before_paginate_defaults_to_15_and_clamps_to_50(): void
    {
        $this->seedFiveTracks();

        // Seed 15 non-matching teachers first in Track 1
        for ($i = 1; $i <= 15; $i++) {
            $this->createTeacherWithTracks("معلم غير مطابق {$i}", [1], [
                'country' => 'EG',
                'ijazas_text' => 'رواية حفص عن عاصم',
                'is_online' => true,
            ]);
        }

        // Seed 3 matching teachers at the very end (positions 16, 17, 18)
        $matchingIds = [];
        for ($i = 16; $i <= 18; $i++) {
            $matchingIds[] = $this->createTeacherWithTracks("معلم سوري ورش {$i}", [1], [
                'country' => 'SY',
                'ijazas_text' => 'إجازة في رواية ورش عن نافع',
                'is_online' => false,
            ])->id;
        }

        Sanctum::actingAs($this->createStudent('male', 25));

        // Filtered Page 1 with per_page=5 MUST return all 3 matching teachers (applied BEFORE paginate!)
        $filtered = $this->getJson('/api/student/tracks/1/teachers?nationality=SY&riwaya='.urlencode('ورش').'&per_page=5&page=1')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 3)
            ->assertJsonPath('data.pagination.per_page', 5)
            ->assertJsonPath('data.pagination.total_pages', 1);
        $this->assertEqualsCanonicalizing($matchingIds, array_column($filtered->json('data.teachers'), 'id'));

        // Default per_page = 15
        $this->getJson('/api/student/tracks/1/teachers')
            ->assertOk()
            ->assertJsonPath('data.pagination.per_page', 15)
            ->assertJsonPath('data.pagination.total', 18)
            ->assertJsonPath('data.pagination.total_pages', 2)
            ->assertJsonCount(15, 'data.teachers');

        // Custom per_page = 20
        $this->getJson('/api/student/tracks/1/teachers?per_page=20')
            ->assertOk()
            ->assertJsonPath('data.pagination.per_page', 20)
            ->assertJsonCount(18, 'data.teachers');

        // Clamped per_page = 500 -> 50
        $this->getJson('/api/student/tracks/1/teachers?per_page=500')
            ->assertOk()
            ->assertJsonPath('data.pagination.per_page', 50);
    }

    public function test_10_track_endpoint_orders_online_teachers_first_across_pages_with_quality_tie_breakers(): void
    {
        $this->seedFiveTracks();
        $rater = $this->createStudent('male', 26);

        // Online teachers with lower ratings & lower IDs
        $onlineUnrated = $this->createTeacherWithTracks('أونلاين بلا تقييم', [1], [
            'is_online' => true,
            'experience_years' => 2,
        ]);
        $onlineRated4 = $this->createTeacherWithTracks('أونلاين 4 نجوم', [1], [
            'is_online' => true,
            'experience_years' => 5,
        ]);
        Rating::create([
            'user_id' => $rater->id,
            'teacher_id' => $onlineRated4->id,
            'rating' => 4,
            'rateable_id' => $onlineRated4->id,
            'rateable_type' => Teacher::class,
        ]);

        // Offline teachers with 5.0 ratings & higher experience
        $offlineFive = $this->createTeacherWithTracks('أوفلاين 5 نجوم', [1], [
            'is_online' => false,
            'experience_years' => 20,
        ]);
        Rating::create([
            'user_id' => $rater->id,
            'teacher_id' => $offlineFive->id,
            'rating' => 5,
            'rateable_id' => $offlineFive->id,
            'rateable_type' => Teacher::class,
        ]);

        $offlineFour = $this->createTeacherWithTracks('أوفلاين 4 نجوم', [1], [
            'is_online' => false,
            'experience_years' => 15,
        ]);
        Rating::create([
            'user_id' => $rater->id,
            'teacher_id' => $offlineFour->id,
            'rating' => 4,
            'rateable_id' => $offlineFour->id,
            'rateable_type' => Teacher::class,
        ]);

        Sanctum::actingAs($this->createStudent('male', 25));

        $p1 = $this->getJson('/api/student/tracks/1/teachers?per_page=3&page=1')->assertOk();
        $this->assertSame(
            [$onlineRated4->id, $onlineUnrated->id, $offlineFive->id],
            array_column($p1->json('data.teachers'), 'id')
        );

        $p2 = $this->getJson('/api/student/tracks/1/teachers?per_page=3&page=2')->assertOk();
        $this->assertSame([$offlineFour->id], array_column($p2->json('data.teachers'), 'id'));
    }

    public function test_11_track_endpoint_returns_languages_country_is_favorite_fresh_photo_and_o1_queries(): void
    {
        $this->seedFiveTracks();
        $studentA = $this->createStudent('male', 25);
        $studentB = $this->createStudent('male', 25);

        $tFav = $this->createTeacherWithTracks('معلم مفضل', [1], [
            'country' => 'MA',
            'languages' => ['arabic', 'french'],
            'photo' => 'teachers/photos/live_fresh.jpg',
            'app_photo' => 'teacher-applications/photos/stale.jpg',
            'is_online' => true,
        ]);
        $tNonFav = $this->createTeacherWithTracks('معلم بدون لغات', [1], [
            'country' => 'EG',
            'languages' => null,
            'photo' => '',
            'app_photo' => 'teacher-applications/photos/fallback_app.jpg',
            'is_online' => false,
        ]);

        DB::table('favorites')->insert([
            'student_id' => $studentA->student->id,
            'teacher_id' => $tFav->teacher_application_id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Student A checks fields & favorites parity
        Sanctum::actingAs($studentA);
        $rowsA = collect($this->getJson('/api/student/tracks/1/teachers')->assertOk()->json('data.teachers'))->keyBy('id');

        $this->assertTrue($rowsA[$tFav->id]['is_favorite']);
        $this->assertTrue($rowsA[$tFav->id]['is_online']);
        $this->assertSame('MA', $rowsA[$tFav->id]['country']);
        $this->assertSame(['arabic', 'french'], $rowsA[$tFav->id]['languages']);
        $this->assertSame(asset('storage/teachers/photos/live_fresh.jpg'), $rowsA[$tFav->id]['photo_url']);

        $this->assertFalse($rowsA[$tNonFav->id]['is_favorite']);
        $this->assertFalse($rowsA[$tNonFav->id]['is_online']);
        $this->assertSame('EG', $rowsA[$tNonFav->id]['country']);
        $this->assertSame([], $rowsA[$tNonFav->id]['languages']);
        $this->assertSame(asset('storage/teacher-applications/photos/fallback_app.jpg'), $rowsA[$tNonFav->id]['photo_url']);

        // Student B isolation: is_favorite = false for both
        Sanctum::actingAs($studentB);
        $rowsB = collect($this->getJson('/api/student/tracks/1/teachers')->assertOk()->json('data.teachers'))->keyBy('id');
        $this->assertFalse($rowsB[$tFav->id]['is_favorite']);
        $this->assertFalse($rowsB[$tNonFav->id]['is_favorite']);

        // O(1) constant query count at 2 vs. 17 teachers in Track 1
        Sanctum::actingAs($studentA);
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson('/api/student/tracks/1/teachers?per_page=25')->assertOk()->assertJsonPath('data.pagination.total', 2);
        $queriesSmall = count(DB::getQueryLog());
        DB::disableQueryLog();

        for ($i = 3; $i <= 17; $i++) {
            $this->createTeacherWithTracks("معلم أداء {$i}", [1], [
                'languages' => ['arabic'],
                'is_online' => $i % 2 === 0,
            ]);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson('/api/student/tracks/1/teachers?per_page=25')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 17)
            ->assertJsonCount(17, 'data.teachers');
        $queriesLarge = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertSame($queriesSmall, $queriesLarge, 'GET /api/student/tracks/{id}/teachers must stay O(1) with zero N+1 queries');
    }
}
