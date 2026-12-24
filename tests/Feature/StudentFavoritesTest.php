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

class StudentFavoritesTest extends TestCase
{
    private static ?string $cachedPasswordHash = null;

    private Track $track;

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
            $table->string('reading_track')->nullable();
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

        Schema::create('teacher_applications', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');
            $table->string('gender')->default('male');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->string('origin_country')->nullable();
            $table->string('residence_location')->default('Cairo');
            $table->string('profile_photo_path')->nullable();
            $table->string('qualification')->default('ليسانس أصول الدين');
            $table->json('languages')->nullable();
            $table->unsignedInteger('experience_years')->default(5);
            $table->text('ijazas_text')->nullable();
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
            $table->foreignId('teacher_application_id');
            $table->decimal('salary', 8, 2)->default(0);
            $table->string('profile_photo_path')->default('');
            $table->unsignedInteger('minutes')->default(0);
            $table->boolean('is_online')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('favorites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
            $table->foreignId('teacher_id')->constrained('teacher_applications')->onDelete('cascade');
            $table->timestamps();
            $table->unique(['student_id', 'teacher_id']);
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
            $table->string('status')->default('completed');
            $table->timestamps();
        });

        $this->track = Track::create([
            'name' => 'مسار الحفظ والمراجعة',
            'description' => 'حفظ القرآن الكريم',
            'status' => 'active',
        ]);
    }

    private function passwordHash(): string
    {
        return self::$cachedPasswordHash ??= bcrypt('password');
    }

    private function createStudent(string $name = 'طالب ورتل'): User
    {
        $user = User::create([
            'name' => $name,
            'email' => uniqid('stu_', true).'@wartil.test',
            'password' => $this->passwordHash(),
            'role' => 'student',
        ]);

        Student::create([
            'user_id' => $user->id,
            'gender' => 'male',
            'birth_date' => '2000-01-01',
        ]);

        return $user->fresh(['student', 'studentProfile']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createTeacher(string $name, array $overrides = []): Teacher
    {
        $user = User::create([
            'name' => $name,
            'email' => uniqid('tch_', true).'@wartil.test',
            'password' => $this->passwordHash(),
            'role' => 'teacher',
        ]);

        $app = new Teacher_application([
            'full_name' => $name,
            'gender' => $overrides['gender'] ?? 'male',
            'email' => $user->email,
            'origin_country' => $overrides['country'] ?? 'EG',
            'profile_photo_path' => $overrides['app_photo'] ?? null,
            'qualification' => $overrides['qualification'] ?? 'ليسانس أصول الدين',
            'languages' => ['arabic'],
            'experience_years' => $overrides['experience_years'] ?? 6,
            'status' => $overrides['status'] ?? 'approved',
        ]);
        if (isset($overrides['application_id'])) {
            $app->id = (int) $overrides['application_id'];
        }
        $app->save();

        DB::table('teacher_application_tracks')->insert([
            'teacher_application_id' => $app->id,
            'track_id' => $this->track->id,
        ]);

        $teacher = new Teacher([
            'user_id' => $user->id,
            'teacher_application_id' => $app->id,
            'profile_photo_path' => $overrides['teacher_photo'] ?? '',
            'is_online' => (bool) ($overrides['is_online'] ?? false),
        ]);
        if (isset($overrides['teacher_id'])) {
            $teacher->id = (int) $overrides['teacher_id'];
        }
        $teacher->save();

        if (! empty($overrides['ratings']) && is_array($overrides['ratings'])) {
            $rater = $overrides['rater'] ?? $this->createStudent('مقيّم');
            foreach ($overrides['ratings'] as $stars) {
                Rating::create([
                    'user_id' => $rater->id,
                    'teacher_id' => $teacher->id,
                    'rating' => $stars,
                    'comment' => 'ممتاز',
                    'rateable_id' => $teacher->id,
                    'rateable_type' => Teacher::class,
                ]);
            }
        }

        return $teacher;
    }

    public function test_toggle_add_and_remove_resolves_teacher_id_vs_application_id_mismatch_and_deletes_db_row(): void
    {
        $student = $this->createStudent('طالب المفضلة');

        // Reproduce EXACT production bug:
        // An old rejected application #22 exists in `teacher_applications`, while the real approved teacher
        // has `teachers.id = 22` and `teacher_applications.id = 197`!
        $rejectedApp22 = new Teacher_application([
            'full_name' => 'طلب مرفوض قديم 22',
            'gender' => 'male',
            'email' => 'rejected22@wartil.test',
            'status' => 'rejected',
        ]);
        $rejectedApp22->id = 22;
        $rejectedApp22->save();

        $teacher = $this->createTeacher('الشيخ ياسين محمد', [
            'teacher_id' => 22,
            'application_id' => 197,
            'is_online' => true,
        ]);

        Sanctum::actingAs($student);

        // 1. Get teacher `id` from GET /api/student/teachers (returns id = 22, application_id = 197)
        $listTeacher = $this->getJson('/api/student/teachers')->assertOk()->json('data.teachers.0');
        $this->assertSame(22, $listTeacher['id']);
        $this->assertSame(197, $listTeacher['application_id']);
        $this->assertFalse($listTeacher['is_favorite']);

        // 2. Toggle ON using `id` = 22 from /teachers -> must store canonical `teacher_applications.id` = 197!
        $this->postJson('/api/student/favorites/toggle', ['teacher_id' => $listTeacher['id']])
            ->assertOk()
            ->assertJson([
                'status' => true,
                'favorite_status' => 'added',
            ]);

        $this->assertDatabaseHas('favorites', [
            'student_id' => $student->student->id,
            'teacher_id' => 197,
        ]);
        $this->assertDatabaseMissing('favorites', [
            'student_id' => $student->student->id,
            'teacher_id' => 22,
        ]);

        // 3. Verify teacher appears in GET /api/student/favorites with id = 22
        $favList = $this->getJson('/api/student/favorites')->assertOk();
        $favList->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.id', 22)
            ->assertJsonPath('data.data.0.application_id', 197);

        $favTeacherId = $favList->json('data.data.0.id');

        // 4. Toggle OFF using `id` returned by GET /api/student/favorites (22) -> MUST remove completely!
        $this->postJson('/api/student/favorites/toggle', ['teacher_id' => $favTeacherId])
            ->assertOk()
            ->assertJson([
                'status' => true,
                'favorite_status' => 'removed',
            ]);

        $this->assertDatabaseCount('favorites', 0);

        $this->getJson('/api/student/favorites')
            ->assertOk()
            ->assertJsonPath('data.total', 0)
            ->assertJsonCount(0, 'data.data');

        // 5. Backward compatibility: toggling ON with `application_id` (197) and OFF with `id` (22) works seamlessly
        $this->postJson('/api/student/favorites/toggle', ['teacher_id' => 197])
            ->assertOk()
            ->assertJsonPath('favorite_status', 'added');
        $this->assertDatabaseCount('favorites', 1);

        $this->postJson('/api/student/favorites/toggle', ['teacher_id' => $teacher->id])
            ->assertOk()
            ->assertJsonPath('favorite_status', 'removed');
        $this->assertDatabaseCount('favorites', 0);

        // 6. Re-adding after removal works with zero duplicates
        $this->postJson('/api/student/favorites/toggle', ['teacher_id' => 22])
            ->assertOk()
            ->assertJsonPath('favorite_status', 'added');
        $this->assertDatabaseCount('favorites', 1);
    }

    public function test_favorites_index_returns_is_online_accurate_rating_reviews_count_and_fresh_teacher_photo(): void
    {
        $student = $this->createStudent();
        $rater = $this->createStudent('مقيّم');

        $onlineRated = $this->createTeacher('الشيخ أحمد المحدث', [
            'is_online' => true,
            'teacher_photo' => 'teachers/photos/fresh_2026.jpg',
            'app_photo' => 'teacher-applications/photos/old_2025.jpg',
            'ratings' => [5, 4], // avg 4.5, count 2
            'rater' => $rater,
        ]);

        $offlineUnrated = $this->createTeacher('الشيخ عمر بدون تقييم', [
            'is_online' => false,
            'teacher_photo' => '', // empty string -> must fallback to app_photo!
            'app_photo' => 'teacher-applications/photos/valid_app.jpg',
            'ratings' => [],
        ]);

        Sanctum::actingAs($student);

        $this->postJson('/api/student/favorites/toggle', ['teacher_id' => $onlineRated->id])->assertOk();
        $this->postJson('/api/student/favorites/toggle', ['teacher_id' => $offlineUnrated->id])->assertOk();

        $res = $this->getJson('/api/student/favorites')->assertOk();
        $items = collect($res->json('data.data'))->keyBy('id');

        $this->assertCount(2, $items);

        // Online rated teacher
        $t1 = $items[$onlineRated->id];
        $this->assertTrue($t1['is_online']);
        $this->assertTrue($t1['is_favorite']);
        $this->assertSame(4.5, (float) $t1['rating']);
        $this->assertSame(2, $t1['reviews_count']);
        $this->assertSame(asset('storage/teachers/photos/fresh_2026.jpg'), $t1['photo_url']);

        // Offline unrated teacher (real 0.0 rating, fallback application photo)
        $t2 = $items[$offlineUnrated->id];
        $this->assertFalse($t2['is_online']);
        $this->assertTrue($t2['is_favorite']);
        $this->assertSame(0.0, (float) $t2['rating']);
        $this->assertSame(0, $t2['reviews_count']);
        $this->assertSame(asset('storage/teacher-applications/photos/valid_app.jpg'), $t2['photo_url']);
    }

    public function test_is_favorite_accuracy_across_teachers_featured_and_show_endpoints(): void
    {
        $studentA = $this->createStudent('طالب أ');
        $studentB = $this->createStudent('طالب ب');

        $teacher1 = $this->createTeacher('المعلم الأول', ['teacher_id' => 10, 'application_id' => 101, 'is_online' => true]);
        $teacher2 = $this->createTeacher('المعلم الثاني', ['teacher_id' => 11, 'application_id' => 102, 'is_online' => true]);

        // Student A favorites Teacher 1 only
        Sanctum::actingAs($studentA);
        $this->postJson('/api/student/favorites/toggle', ['teacher_id' => $teacher1->id])
            ->assertOk()
            ->assertJsonPath('favorite_status', 'added');

        // Verify across /teachers, /featured, and /teachers/{id} for Student A
        foreach (['/api/student/teachers?per_page=10', '/api/student/featured?per_page=10'] as $endpoint) {
            $rows = collect($this->getJson($endpoint)->assertOk()->json('data.teachers'))->keyBy('id');
            $this->assertTrue($rows[$teacher1->id]['is_favorite'], "Teacher 1 should be favorite on {$endpoint}");
            $this->assertFalse($rows[$teacher2->id]['is_favorite'], "Teacher 2 should not be favorite on {$endpoint}");
        }

        $this->assertTrue($this->getJson("/api/student/teachers/{$teacher1->id}")->assertOk()->json('data.is_favorite'));
        $this->assertFalse($this->getJson("/api/student/teachers/{$teacher2->id}")->assertOk()->json('data.is_favorite'));

        // Cross-student isolation: Student B MUST see is_favorite = false everywhere & empty favorites
        Sanctum::actingAs($studentB);
        foreach (['/api/student/teachers?per_page=10', '/api/student/featured?per_page=10'] as $endpoint) {
            $rows = collect($this->getJson($endpoint)->assertOk()->json('data.teachers'))->keyBy('id');
            $this->assertFalse($rows[$teacher1->id]['is_favorite']);
            $this->assertFalse($rows[$teacher2->id]['is_favorite']);
        }
        $this->assertFalse($this->getJson("/api/student/teachers/{$teacher1->id}")->assertOk()->json('data.is_favorite'));
        $this->getJson('/api/student/favorites')
            ->assertOk()
            ->assertJsonPath('data.total', 0);

        // Student A toggles Teacher 1 OFF -> immediately flips to false across all 3 endpoints
        Sanctum::actingAs($studentA);
        $this->postJson('/api/student/favorites/toggle', ['teacher_id' => $teacher1->id])
            ->assertOk()
            ->assertJsonPath('favorite_status', 'removed');

        foreach (['/api/student/teachers?per_page=10', '/api/student/featured?per_page=10'] as $endpoint) {
            $rows = collect($this->getJson($endpoint)->assertOk()->json('data.teachers'))->keyBy('id');
            $this->assertFalse($rows[$teacher1->id]['is_favorite']);
        }
        $this->assertFalse($this->getJson("/api/student/teachers/{$teacher1->id}")->assertOk()->json('data.is_favorite'));
    }

    public function test_invalid_teacher_id_soft_deleted_teacher_and_zero_n_plus_1_constant_queries(): void
    {
        $student = $this->createStudent();
        $rater = $this->createStudent('مقيّم');
        Sanctum::actingAs($student);

        // 1. Invalid / non-existent teacher_id returns clean 422 (no 500)
        $this->postJson('/api/student/favorites/toggle', ['teacher_id' => 99999])
            ->assertStatus(422)
            ->assertJsonPath('status', false);

        $this->postJson('/api/student/favorites/toggle', ['teacher_id' => 'invalid'])
            ->assertStatus(422)
            ->assertJsonPath('status', false);

        // 2. Soft-deleted favorited teacher does not crash GET /api/student/favorites and is excluded
        $deletedTeacher = $this->createTeacher('معلم محذوف');
        $this->postJson('/api/student/favorites/toggle', ['teacher_id' => $deletedTeacher->id])->assertOk();
        $deletedTeacher->delete();

        $this->getJson('/api/student/favorites')
            ->assertOk()
            ->assertJsonPath('data.total', 0);

        // 3. Zero N+1 O(1) proof across /favorites, /teachers, and /featured (2 teachers vs 15 teachers)
        $seedFavoritedTeacher = function (int $idx) use ($student, $rater): void {
            $teacher = $this->createTeacher("معلم مفضل {$idx}", [
                'is_online' => $idx % 2 === 0,
                'teacher_photo' => "teachers/photos/t_{$idx}.jpg",
                'ratings' => [5, 4],
                'rater' => $rater,
            ]);

            DB::table('favorites')->insert([
                'student_id' => $student->student->id,
                'teacher_id' => $teacher->teacher_application_id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('call_sessions')->insert([
                'student_id' => $rater->id,
                'teacher_id' => $teacher->id,
                'channel_name' => "fav_call_{$idx}",
                'status' => 'ended',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        };

        $seedFavoritedTeacher(1);
        $seedFavoritedTeacher(2);

        // Warm up
        $this->getJson('/api/student/favorites?per_page=20')->assertOk();
        $this->getJson('/api/student/teachers?per_page=20')->assertOk();
        $this->getJson('/api/student/featured?per_page=20')->assertOk();

        // Measure with 2 teachers
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson('/api/student/favorites?per_page=20')->assertOk()->assertJsonPath('data.total', 2);
        $favQueriesSmall = count(DB::getQueryLog());

        DB::flushQueryLog();
        $this->getJson('/api/student/teachers?per_page=20')->assertOk()->assertJsonPath('data.pagination.total', 2);
        $teachersQueriesSmall = count(DB::getQueryLog());

        DB::flushQueryLog();
        $this->getJson('/api/student/featured?per_page=20')->assertOk()->assertJsonPath('data.pagination.total', 2);
        $featuredQueriesSmall = count(DB::getQueryLog());
        DB::disableQueryLog();

        // Scale up to 15 favorited teachers
        for ($i = 3; $i <= 15; $i++) {
            $seedFavoritedTeacher($i);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson('/api/student/favorites?per_page=20')->assertOk()->assertJsonPath('data.total', 15);
        $favQueriesLarge = count(DB::getQueryLog());

        DB::flushQueryLog();
        $this->getJson('/api/student/teachers?per_page=20')->assertOk()->assertJsonPath('data.pagination.total', 15);
        $teachersQueriesLarge = count(DB::getQueryLog());

        DB::flushQueryLog();
        $this->getJson('/api/student/featured?per_page=20')->assertOk()->assertJsonPath('data.pagination.total', 15);
        $featuredQueriesLarge = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertSame($favQueriesSmall, $favQueriesLarge, 'GET /api/student/favorites must execute in O(1) queries');
        $this->assertSame($teachersQueriesSmall, $teachersQueriesLarge, 'GET /api/student/teachers must execute in O(1) queries');
        $this->assertSame($featuredQueriesSmall, $featuredQueriesLarge, 'GET /api/student/featured must execute in O(1) queries');
    }
}

