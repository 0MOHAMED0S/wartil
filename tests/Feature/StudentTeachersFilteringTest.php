<?php

namespace Tests\Feature;

use App\Models\Country;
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

class StudentTeachersFilteringTest extends TestCase
{
    private Track $trackHifz;

    private Track $trackTilawa;

    private Track $trackIjaza;

    private static ?string $cachedPasswordHash = null;

    private function passwordHash(): string
    {
        return self::$cachedPasswordHash ??= bcrypt('password');
    }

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

        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 5);
            $table->string('currency_code')->default('EGP');
            $table->string('currency_name')->default('EGP');
            $table->string('currency_symbol')->nullable()->default('ج.م');
            $table->decimal('rate_to_usd', 15, 6)->default(1);
            $table->string('phone_code')->nullable();
            $table->boolean('status')->default(true);
            $table->timestamps();
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('country_id')->nullable();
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
            $table->string('qualification')->default('بكالوريوس دراسات إسلامية');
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

        Country::create(['name' => 'مصر', 'code' => 'EG']);
        Country::create(['name' => 'السعودية', 'code' => 'SA']);
        Country::create(['name' => 'سوريا', 'code' => 'SY']);
        Country::create(['name' => 'المغرب', 'code' => 'MA']);

        $this->trackHifz = Track::create([
            'name' => 'مسار الحفظ والمراجعة',
            'description' => 'حفظ ومراجعة القرآن الكريم',
            'status' => 'active',
        ]);

        $this->trackTilawa = Track::create([
            'name' => 'مسار تصحيح التلاوة',
            'description' => 'تصحيح التلاوة وأحكام التجويد',
            'status' => 'active',
        ]);

        $this->trackIjaza = Track::create([
            'name' => 'مسار الإجازة بالسند',
            'description' => 'الإجازة بالسند المتصل',
            'status' => 'active',
        ]);
    }

    private function createStudent(?string $readingTrack = null, string $gender = 'male', int $ageYears = 25): User
    {
        $user = User::create([
            'name' => 'Student '.uniqid(),
            'email' => uniqid('stu_', true).'@wartil.test',
            'password' => $this->passwordHash(),
            'role' => 'student',
        ]);

        Student::create([
            'user_id' => $user->id,
            'gender' => $gender,
            'birth_date' => now()->subYears($ageYears)->toDateString(),
            'reading_track' => $readingTrack,
        ]);

        return $user->fresh(['student', 'studentProfile']);
    }

    /**
     * @param  list<int>  $trackIds
     * @param  array<string, mixed>  $overrides
     */
    private function createTeacher(string $name, array $trackIds = [], array $overrides = []): Teacher
    {
        $user = User::create([
            'name' => $overrides['user_name'] ?? $name,
            'email' => uniqid('tch_', true).'@wartil.test',
            'password' => $this->passwordHash(),
            'role' => 'teacher',
        ]);

        $app = Teacher_application::create([
            'full_name' => $name,
            'gender' => $overrides['gender'] ?? 'male',
            'email' => $user->email,
            'phone' => '01000000000',
            'origin_country' => $overrides['country'] ?? 'EG',
            'residence_location' => $overrides['residence'] ?? 'Cairo',
            'profile_photo_path' => $overrides['app_photo'] ?? null,
            'qualification' => $overrides['qualification'] ?? 'ليسانس أصول الدين',
            'languages' => $overrides['languages'] ?? ['arabic'],
            'experience_years' => $overrides['experience_years'] ?? 5,
            'ijazas_text' => $overrides['ijazas_text'] ?? 'إجازة في رواية حفص عن عاصم',
            'status' => $overrides['status'] ?? 'approved',
        ]);

        foreach (array_unique($trackIds) as $trackId) {
            DB::table('teacher_application_tracks')->insert([
                'teacher_application_id' => $app->id,
                'track_id' => $trackId,
            ]);
        }

        $teacher = Teacher::create([
            'user_id' => $user->id,
            'teacher_application_id' => $app->id,
            'salary' => 0,
            'profile_photo_path' => $overrides['photo'] ?? '',
            'minutes' => 0,
            'is_online' => (bool) ($overrides['is_online'] ?? false),
        ]);

        if (! empty($overrides['ratings']) && is_array($overrides['ratings'])) {
            $rater = $overrides['rater'] ?? $this->createStudent(null, 'male', 28);
            foreach ($overrides['ratings'] as $score) {
                Rating::create([
                    'user_id' => $rater->id,
                    'teacher_id' => $teacher->id,
                    'rating' => $score,
                    'comment' => 'معلم ممتاز',
                    'rateable_id' => $teacher->id,
                    'rateable_type' => Teacher::class,
                ]);
            }
        }

        return $teacher;
    }

    public function test_automatic_reading_track_filtering_on_both_teachers_and_featured_with_safe_legacy_fallback(): void
    {
        $t1Only = $this->createTeacher('الشيخ عبد الله', [$this->trackHifz->id], ['is_online' => true]);
        $tMulti = $this->createTeacher('الشيخ ياسين متعدد المسارات', [$this->trackHifz->id, $this->trackTilawa->id, $this->trackIjaza->id], ['is_online' => false]);
        $t2Only = $this->createTeacher('الشيخ كريم تلاوة', [$this->trackTilawa->id], ['is_online' => true]);
        $t3Only = $this->createTeacher('الشيخ بلال إجازة', [$this->trackIjaza->id], ['is_online' => true]);

        // 1. Student with exact Arabic track name sees ONLY Track 1 teachers (including multi-track, zero duplicates)
        $studentByExactName = $this->createStudent('مسار الحفظ والمراجعة');
        Sanctum::actingAs($studentByExactName);

        foreach (['/api/student/teachers', '/api/student/featured'] as $endpoint) {
            $res = $this->getJson($endpoint)->assertOk();
            $ids = array_column($res->json('data.teachers'), 'id');
            $this->assertSame(2, $res->json('data.pagination.total'), "Failed total on {$endpoint}");
            $this->assertEqualsCanonicalizing([$t1Only->id, $tMulti->id], $ids);
            $this->assertNotContains($t2Only->id, $ids);
            $this->assertNotContains($t3Only->id, $ids);
        }

        // 2. Student with numeric reading_track ID string ("1") resolves cleanly on both endpoints
        $studentById = $this->createStudent((string) $this->trackHifz->id);
        Sanctum::actingAs($studentById);

        foreach (['/api/student/teachers', '/api/student/featured'] as $endpoint) {
            $res = $this->getJson($endpoint)->assertOk();
            $this->assertSame(2, $res->json('data.pagination.total'));
            $this->assertEqualsCanonicalizing([$t1Only->id, $tMulti->id], array_column($res->json('data.teachers'), 'id'));
        }

        // 3. Student with short track name without "مسار " prefix ("الحفظ والمراجعة") resolves cleanly
        $studentByShortName = $this->createStudent('الحفظ والمراجعة');
        Sanctum::actingAs($studentByShortName);
        $this->getJson('/api/student/teachers')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 2);

        // 4. Legacy accounts with null, empty, or unresolvable reading_track gracefully receive ALL 4 eligible teachers
        foreach ([null, '', '   ', 'مسار قديم غير موجود', '9999'] as $legacyTrack) {
            $legacyStudent = $this->createStudent($legacyTrack);
            Sanctum::actingAs($legacyStudent);

            foreach (['/api/student/teachers?per_page=10', '/api/student/featured?per_page=10'] as $endpoint) {
                $res = $this->getJson($endpoint)->assertOk();
                $this->assertSame(4, $res->json('data.pagination.total'), 'Legacy reading_track should never produce empty screen');
                $this->assertEqualsCanonicalizing(
                    [$t1Only->id, $tMulti->id, $t2Only->id, $t3Only->id],
                    array_column($res->json('data.teachers'), 'id')
                );
            }
        }
    }

    public function test_specialty_id_and_track_query_parameters_override_student_reading_track(): void
    {
        $t1 = $this->createTeacher('معلم حفظ', [$this->trackHifz->id]);
        $t2 = $this->createTeacher('معلم تلاوة', [$this->trackTilawa->id]);
        $t3 = $this->createTeacher('معلم إجازة', [$this->trackIjaza->id]);

        $student = $this->createStudent('مسار الحفظ والمراجعة');
        Sanctum::actingAs($student);

        // Default auto-filter returns Track 1 only
        $this->getJson('/api/student/teachers')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.teachers.0.id', $t1->id);

        // specialty_id overrides reading_track on BOTH /teachers and /featured
        foreach (['/api/student/teachers', '/api/student/featured'] as $endpoint) {
            $this->getJson("{$endpoint}?specialty_id={$this->trackTilawa->id}")
                ->assertOk()
                ->assertJsonPath('data.pagination.total', 1)
                ->assertJsonPath('data.teachers.0.id', $t2->id);
        }

        // track name override works
        $this->getJson('/api/student/teachers?track='.urlencode('مسار الإجازة بالسند'))
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.teachers.0.id', $t3->id);

        // specialty_id takes priority over track when both are sent
        $this->getJson("/api/student/teachers?specialty_id={$this->trackTilawa->id}&track={$this->trackIjaza->id}")
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.teachers.0.id', $t2->id);

        // specialty_id=all and track=all bypass track filtering completely
        foreach (['specialty_id=all', 'track=all'] as $bypassQuery) {
            $this->getJson("/api/student/teachers?{$bypassQuery}")
                ->assertOk()
                ->assertJsonPath('data.pagination.total', 3);
        }

        // Explicit non-existent specialty_id cleanly returns 0 results
        $this->getJson('/api/student/teachers?specialty_id=99999')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 0)
            ->assertJsonPath('data.pagination.total_pages', 1);
    }

    public function test_all_individual_server_side_filters_work_accurately(): void
    {
        $rater = $this->createStudent(null);

        $tEg = $this->createTeacher('الشيخ أحمد المصري', [$this->trackHifz->id], [
            'user_name' => 'أحمد محمود المصري',
            'country' => 'EG',
            'languages' => ['arabic', 'english'],
            'ijazas_text' => 'إجازة بالسند المتصل برواية حفص عن عاصم',
            'is_online' => true,
            'ratings' => [5, 5], // avg 5.0
            'rater' => $rater,
        ]);

        $tSa = $this->createTeacher('الشيخ فهد السعودي', [$this->trackHifz->id], [
            'country' => 'SA',
            'languages' => ['العربية'],
            'ijazas_text' => 'مجاز برواية قالون عن نافع',
            'is_online' => false,
            'ratings' => [5, 4], // avg 4.5
            'rater' => $rater,
        ]);

        $tSy = $this->createTeacher('الشيخ طارق الشامي', [$this->trackHifz->id], [
            'user_name' => 'Tariq Al-Shami',
            'country' => 'SY',
            'languages' => ['arabic', 'french'],
            'ijazas_text' => 'إجازة في رواية ورش عن نافع من طريق الأزرق',
            'is_online' => true,
            'ratings' => [4, 4], // avg 4.0
            'rater' => $rater,
        ]);

        $tMa = $this->createTeacher('الشيخ إدريس المغربي', [$this->trackHifz->id], [
            'country' => 'MA',
            'languages' => ['french', 'english'],
            'ijazas_text' => 'متقن لرواية ورش عن نافع',
            'is_online' => false,
            'ratings' => [], // unrated (0.0)
        ]);

        Sanctum::actingAs($this->createStudent(null));

        // 1. status=online / status=offline / status=all
        $onlineRes = $this->getJson('/api/student/teachers?status=online')->assertOk();
        $this->assertEqualsCanonicalizing([$tEg->id, $tSy->id], array_column($onlineRes->json('data.teachers'), 'id'));

        $offlineRes = $this->getJson('/api/student/teachers?status=offline')->assertOk();
        $this->assertEqualsCanonicalizing([$tSa->id, $tMa->id], array_column($offlineRes->json('data.teachers'), 'id'));

        $this->getJson('/api/student/teachers?status=all')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 4);

        // 2. search (Arabic hamza normalization + user.name + case-insensitive English)
        $this->getJson('/api/student/teachers?search='.urlencode('احمد'))
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.teachers.0.id', $tEg->id);

        $this->getJson('/api/student/teachers?search=tariq')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.teachers.0.id', $tSy->id);

        // 3. nationality (EG, SA, SY, MA + Arabic country name alias)
        foreach (['EG' => $tEg->id, 'SA' => $tSa->id, 'SY' => $tSy->id, 'MA' => $tMa->id] as $code => $expectedId) {
            $this->getJson("/api/student/teachers?nationality={$code}")
                ->assertOk()
                ->assertJsonPath('data.pagination.total', 1)
                ->assertJsonPath('data.teachers.0.id', $expectedId);
        }
        $this->getJson('/api/student/teachers?nationality='.urlencode('مصر'))
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.teachers.0.id', $tEg->id);

        // 4. language (arabic including Arabic-stored 'العربية', english, french)
        $arabicIds = array_column($this->getJson('/api/student/teachers?language=arabic')->assertOk()->json('data.teachers'), 'id');
        $this->assertEqualsCanonicalizing([$tEg->id, $tSa->id, $tSy->id], $arabicIds);

        $englishIds = array_column($this->getJson('/api/student/teachers?language=english')->assertOk()->json('data.teachers'), 'id');
        $this->assertEqualsCanonicalizing([$tEg->id, $tMa->id], $englishIds);

        $frenchIds = array_column($this->getJson('/api/student/teachers?language=french')->assertOk()->json('data.teachers'), 'id');
        $this->assertEqualsCanonicalizing([$tSy->id, $tMa->id], $frenchIds);

        // 5. riwaya (حفص, ورش, قالون + English synonym hafs)
        $this->getJson('/api/student/teachers?riwaya='.urlencode('حفص'))
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.teachers.0.id', $tEg->id);

        $warshIds = array_column($this->getJson('/api/student/teachers?riwaya='.urlencode('ورش'))->assertOk()->json('data.teachers'), 'id');
        $this->assertEqualsCanonicalizing([$tSy->id, $tMa->id], $warshIds);

        $this->getJson('/api/student/teachers?riwaya='.urlencode('قالون'))
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.teachers.0.id', $tSa->id);

        $this->getJson('/api/student/teachers?riwaya=hafs')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.teachers.0.id', $tEg->id);

        // 6. rating threshold (4.5 includes 5.0 & 4.5, excludes 4.0 & unrated 0.0)
        $ratedIds = array_column($this->getJson('/api/student/teachers?rating=4.5')->assertOk()->json('data.teachers'), 'id');
        $this->assertEqualsCanonicalizing([$tEg->id, $tSa->id], $ratedIds);
    }

    public function test_pagination_integrity_filters_before_paginate_and_clamps_per_page_safely(): void
    {
        // Seed 12 non-matching teachers first (IDs 1..12)
        for ($i = 1; $i <= 12; $i++) {
            $this->createTeacher("معلم غير مطابق {$i}", [$this->trackHifz->id], [
                'country' => 'EG',
                'ijazas_text' => 'رواية حفص عن عاصم',
                'is_online' => true,
            ]);
        }

        // Seed 3 matching teachers at the very end (IDs 13, 14, 15)
        $matchingIds = [];
        for ($i = 13; $i <= 15; $i++) {
            $matchingIds[] = $this->createTeacher("معلم سوري ورش {$i}", [$this->trackHifz->id], [
                'country' => 'SY',
                'ijazas_text' => 'إجازة في رواية ورش عن نافع',
                'is_online' => false,
            ])->id;
        }

        Sanctum::actingAs($this->createStudent(null));

        // Core bug repro: per_page=5 & page=1 MUST return all 3 matching teachers (NOT an empty page!)
        $filteredPage1 = $this->getJson('/api/student/teachers?nationality=SY&riwaya='.urlencode('ورش').'&per_page=5&page=1')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 3)
            ->assertJsonPath('data.pagination.per_page', 5)
            ->assertJsonPath('data.pagination.current_page', 1)
            ->assertJsonPath('data.pagination.total_pages', 1);

        $this->assertEqualsCanonicalizing($matchingIds, array_column($filteredPage1->json('data.teachers'), 'id'));

        // Configurable per_page: 15, 20, defaults (10 on /teachers, 5 on /featured), invalid fallback, and clamping to 50
        $this->getJson('/api/student/teachers?per_page=15')
            ->assertOk()
            ->assertJsonPath('data.pagination.per_page', 15)
            ->assertJsonCount(15, 'data.teachers');

        $this->getJson('/api/student/teachers?per_page=20')
            ->assertOk()
            ->assertJsonPath('data.pagination.per_page', 20)
            ->assertJsonPath('data.pagination.total', 15);

        $this->getJson('/api/student/teachers')
            ->assertOk()
            ->assertJsonPath('data.pagination.per_page', 10)
            ->assertJsonCount(10, 'data.teachers');

        $this->getJson('/api/student/featured')
            ->assertOk()
            ->assertJsonPath('data.pagination.per_page', 5)
            ->assertJsonCount(5, 'data.teachers');

        $this->getJson('/api/student/teachers?per_page=abc')
            ->assertOk()
            ->assertJsonPath('data.pagination.per_page', 10);

        $this->getJson('/api/student/teachers?per_page=500')
            ->assertOk()
            ->assertJsonPath('data.pagination.per_page', 50);

        $this->getJson('/api/student/featured?per_page=500')
            ->assertOk()
            ->assertJsonPath('data.pagination.per_page', 50);
    }

    public function test_default_online_first_sorting_with_quality_tie_breakers_across_pages(): void
    {
        $rater = $this->createStudent(null);

        // Seed 4 online teachers FIRST (lower IDs & lower ratings than offline teachers!)
        $onlineUnrated = $this->createTeacher('أونلاين بدون تقييم', [$this->trackHifz->id], [
            'is_online' => true,
            'experience_years' => 2,
            'ratings' => [],
        ]);
        $onlineRated3 = $this->createTeacher('أونلاين تقييم 3', [$this->trackHifz->id], [
            'is_online' => true,
            'experience_years' => 4,
            'ratings' => [3],
            'rater' => $rater,
        ]);
        $onlineRated4OneReview = $this->createTeacher('أونلاين تقييم 4 مراجعة', [$this->trackHifz->id], [
            'is_online' => true,
            'experience_years' => 10,
            'ratings' => [4],
            'rater' => $rater,
        ]);
        $onlineRated4TwoReviews = $this->createTeacher('أونلاين تقييم 4 مراجعتين', [$this->trackHifz->id], [
            'is_online' => true,
            'experience_years' => 3,
            'ratings' => [4, 4],
            'rater' => $rater,
        ]);

        // Seed 8 offline teachers AFTER (higher IDs & 5.0 ratings!)
        $offlineTop = $this->createTeacher('أوفلاين 5 نجوم خبرة عالية', [$this->trackHifz->id], [
            'is_online' => false,
            'experience_years' => 20,
            'ratings' => [5, 5],
            'rater' => $rater,
        ]);
        $offlineSecond = $this->createTeacher('أوفلاين 5 نجوم خبرة أقل', [$this->trackHifz->id], [
            'is_online' => false,
            'experience_years' => 10,
            'ratings' => [5, 5],
            'rater' => $rater,
        ]);

        for ($i = 1; $i <= 6; $i++) {
            $this->createTeacher("أوفلاين عادي {$i}", [$this->trackHifz->id], [
                'is_online' => false,
                'experience_years' => $i,
                'ratings' => [4],
                'rater' => $rater,
            ]);
        }

        Sanctum::actingAs($this->createStudent(null));

        // Page 1 (per_page=6): ALL 4 online teachers MUST come before ANY offline teacher, in exact tie-breaker order
        $page1 = $this->getJson('/api/student/teachers?per_page=6&page=1')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 12)
            ->assertJsonPath('data.pagination.total_pages', 2);

        $page1Ids = array_column($page1->json('data.teachers'), 'id');
        $this->assertSame([
            $onlineRated4TwoReviews->id,
            $onlineRated4OneReview->id,
            $onlineRated3->id,
            $onlineUnrated->id,
            $offlineTop->id,
            $offlineSecond->id,
        ], $page1Ids);

        // Page 2 has only the remaining 6 offline teachers
        $page2 = $this->getJson('/api/student/teachers?per_page=6&page=2')->assertOk();
        $this->assertCount(6, $page2->json('data.teachers'));
        foreach ($page2->json('data.teachers') as $item) {
            $this->assertFalse($item['is_online']);
        }

        // Featured endpoint also sorts online-first then rating/reviews/experience DESC
        $featuredPage1 = $this->getJson('/api/student/featured?per_page=5&page=1')->assertOk();
        $this->assertSame([
            $onlineRated4TwoReviews->id,
            $onlineRated4OneReview->id,
            $onlineRated3->id,
            $onlineUnrated->id,
            $offlineTop->id,
        ], array_column($featuredPage1->json('data.teachers'), 'id'));
    }

    public function test_combined_multi_filter_query_returns_exact_intersection(): void
    {
        $rater = $this->createStudent(null);

        // Exact match on EVERY criterion
        $exactMatch = $this->createTeacher('الشيخ مصطفى المصري', [$this->trackHifz->id], [
            'country' => 'EG',
            'languages' => ['arabic', 'english'],
            'ijazas_text' => 'إجازة في رواية حفص عن عاصم من طريق الشاطبية',
            'is_online' => true,
            'ratings' => [5, 4], // 4.5 >= 4.0
            'rater' => $rater,
        ]);

        // Fails status (offline)
        $this->createTeacher('معلم أوفلاين', [$this->trackHifz->id], [
            'country' => 'EG',
            'languages' => ['arabic'],
            'ijazas_text' => 'رواية حفص',
            'is_online' => false,
            'ratings' => [5],
            'rater' => $rater,
        ]);

        // Fails nationality (SA)
        $this->createTeacher('معلم سعودي', [$this->trackHifz->id], [
            'country' => 'SA',
            'languages' => ['arabic'],
            'ijazas_text' => 'رواية حفص',
            'is_online' => true,
            'ratings' => [5],
            'rater' => $rater,
        ]);

        // Fails riwaya (ورش)
        $this->createTeacher('معلم ورش', [$this->trackHifz->id], [
            'country' => 'EG',
            'languages' => ['arabic'],
            'ijazas_text' => 'رواية ورش',
            'is_online' => true,
            'ratings' => [5],
            'rater' => $rater,
        ]);

        // Fails rating (3.0 < 4.0)
        $this->createTeacher('معلم تقييم منخفض', [$this->trackHifz->id], [
            'country' => 'EG',
            'languages' => ['arabic'],
            'ijazas_text' => 'رواية حفص',
            'is_online' => true,
            'ratings' => [3],
            'rater' => $rater,
        ]);

        Sanctum::actingAs($this->createStudent('مسار الحفظ والمراجعة'));

        $res = $this->getJson(
            '/api/student/teachers?status=online&nationality=EG&riwaya='.urlencode('حفص').'&language=arabic&rating=4.0&per_page=15'
        )->assertOk();

        $res->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.pagination.per_page', 15)
            ->assertJsonPath('data.teachers.0.id', $exactMatch->id);
    }

    public function test_strict_zero_api_contract_regression_and_zero_n_plus_1_constant_queries(): void
    {
        $student = $this->createStudent(null);
        $rater = $this->createStudent(null);

        $seedTeacherWithActivity = function (int $idx) use ($rater): Teacher {
            $teacher = $this->createTeacher("الشيخ خالد {$idx}", [$this->trackHifz->id, $this->trackTilawa->id], [
                'country' => 'EG',
                'languages' => ['arabic', 'english'],
                'ijazas_text' => 'إجازة في رواية حفص عن عاصم',
                'is_online' => $idx % 2 === 0,
                'ratings' => [5, 4],
                'rater' => $rater,
            ]);

            DB::table('call_sessions')->insert([
                'student_id' => $rater->id,
                'teacher_id' => $teacher->id,
                'channel_name' => 'ch_'.$teacher->id.'_'.$idx,
                'status' => 'ended',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $teacher;
        };

        $seedTeacherWithActivity(1);
        $seedTeacherWithActivity(2);

        Sanctum::actingAs($student);

        // 1. Strict JSON schema check on BOTH endpoints
        $expectedItemKeys = [
            'id',
            'application_id',
            'name',
            'photo_url',
            'is_online',
            'is_favorite',
            'rating',
            'reviews_count',
            'students_count',
            'calls_count',
            'slots_count',
            'sessions_count',
            'qualification',
            'country',
            'languages',
            'experience_years',
            'specialties',
            'about',
            'reviews_details',
            'user_data',
            'profile_data',
        ];

        foreach (['/api/student/teachers?per_page=20', '/api/student/featured?per_page=20'] as $endpoint) {
            $payload = $this->getJson($endpoint)->assertOk()->json();

            $this->assertSame(['status', 'message', 'data'], array_keys($payload));
            $this->assertTrue($payload['status']);
            $this->assertSame('تم استرجاع قائمة المعلمين بنجاح.', $payload['message']);
            $this->assertSame(['teachers', 'pagination'], array_keys($payload['data']));
            $this->assertSame(
                ['total', 'per_page', 'current_page', 'total_pages'],
                array_keys($payload['data']['pagination'])
            );

            $item = $payload['data']['teachers'][0];
            $this->assertSame($expectedItemKeys, array_keys($item));
            $this->assertIsInt($item['id']);
            $this->assertIsInt($item['application_id']);
            $this->assertIsString($item['name']);
            $this->assertIsBool($item['is_online']);
            $this->assertIsBool($item['is_favorite']);
            $this->assertSame(4.5, (float) $item['rating']);
            $this->assertSame(2, $item['reviews_count']);
            $this->assertSame(1, $item['calls_count']);
            $this->assertSame(1, $item['students_count']);
            $this->assertIsArray($item['specialties']);
            $this->assertCount(2, $item['specialties']);
            $this->assertSame(['id', 'name'], array_keys($item['specialties'][0]));
            $this->assertSame(['id', 'student_name', 'rating', 'comment', 'date'], array_keys($item['reviews_details'][0]));
            $this->assertArrayHasKey('average_rating', $item['profile_data']);
        }

        // 2. Zero N+1 O(1) proof: query count with 2 teachers === query count with 17 teachers!
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson('/api/student/teachers?per_page=25')->assertOk();
        $teachersQueriesSmall = count(DB::getQueryLog());

        DB::flushQueryLog();
        $this->getJson('/api/student/featured?per_page=25')->assertOk();
        $featuredQueriesSmall = count(DB::getQueryLog());
        DB::disableQueryLog();

        for ($i = 3; $i <= 17; $i++) {
            $seedTeacherWithActivity($i);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson('/api/student/teachers?per_page=25')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 17)
            ->assertJsonCount(17, 'data.teachers');
        $teachersQueriesLarge = count(DB::getQueryLog());

        DB::flushQueryLog();
        $this->getJson('/api/student/featured?per_page=25')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 17)
            ->assertJsonCount(17, 'data.teachers');
        $featuredQueriesLarge = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertSame($teachersQueriesSmall, $teachersQueriesLarge, 'GET /api/student/teachers must execute in O(1) queries (zero N+1)');
        $this->assertSame($featuredQueriesSmall, $featuredQueriesLarge, 'GET /api/student/featured must execute in O(1) queries (zero N+1)');
    }
}
