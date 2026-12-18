<?php

namespace Tests\Feature;

use App\Models\Teacher;
use App\Models\Teacher_application;
use App\Models\TeacherCategory;
use App\Models\Track;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminTracksAndTeachersTest extends TestCase
{
    private const TINY_PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';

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

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('teacher_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->decimal('egypt_rate', 8, 2)->default(100);
            $table->decimal('arab_rate', 8, 2)->default(125);
            $table->decimal('foreign_rate', 8, 2)->default(150);
            $table->timestamps();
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
            $table->string('email')->unique();
            $table->string('phone')->nullable();
            $table->string('origin_country')->nullable();
            $table->string('residence_location')->nullable();
            $table->string('qualification')->nullable();
            $table->text('languages')->nullable();
            $table->integer('experience_years')->default(5);
            $table->integer('work_hours')->default(20);
            $table->string('online_experience')->nullable();
            $table->string('tech_skills')->nullable();
            $table->string('internet_quality')->nullable();
            $table->text('ijazas_text')->nullable();
            $table->string('cv_pdf_path')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->string('status')->default('approved');
            $table->timestamps();
        });

        Schema::create('teacher_application_tracks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_application_id')->constrained('teacher_applications')->cascadeOnDelete();
            $table->foreignId('track_id')->constrained('tracks')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('teacher_application_id')->nullable();
            $table->foreignId('category_id')->nullable();
            $table->decimal('salary', 8, 2)->default(999.00);
            $table->decimal('balance', 10, 2)->default(0);
            $table->string('profile_photo_path')->nullable();
            $table->integer('minutes')->default(0);
            $table->boolean('is_online')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    private function createUser(string $role, string $email, string $name): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('Password123!'),
            'role' => $role,
            'privacy_agree' => true,
        ]);
    }

    private function createTeacher(
        string $name,
        string $email,
        array $overrides = []
    ): Teacher {
        $user = $this->createUser('teacher', $email, $name);
        $app = Teacher_application::create([
            'full_name' => $name,
            'email' => $email,
            'phone' => $overrides['phone'] ?? '02011223344',
            'profile_photo_path' => $overrides['app_photo'] ?? ($overrides['photo'] ?? null),
            'cv_pdf_path' => $overrides['cv'] ?? null,
            'status' => 'approved',
        ]);

        return Teacher::create([
            'user_id' => $user->id,
            'teacher_application_id' => $app->id,
            'category_id' => $overrides['category_id'] ?? null,
            'salary' => 999.00, // Intentionally set to prove legacy USD salary is NEVER shown
            'balance' => $overrides['balance'] ?? 0,
            'minutes' => $overrides['minutes'] ?? 0,
            'is_online' => $overrides['is_online'] ?? false,
            'profile_photo_path' => $overrides['photo'] ?? null,
        ]);
    }

    private function fakePng(string $name = 'icon.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(self::TINY_PNG_BASE64));
    }

    public function test_access_control_protects_admin_tracks_and_teacher_tracks_routes(): void
    {
        $track = Track::create([
            'name' => 'مسار التجويد',
            'description' => 'وصف تفصيلي لمسار التجويد العملي والنظري.',
            'status' => 'active',
        ]);
        $teacher = $this->createTeacher('الشيخ زيد', 'zaid@wartil.com');

        $this->get(route('tracks.index'))->assertRedirect(route('admin.login'));
        $this->post(route('tracks.store'), [])->assertRedirect(route('admin.login'));
        $this->put(route('tracks.update', $track), [])->assertRedirect(route('admin.login'));
        $this->delete(route('tracks.destroy', $track))->assertRedirect(route('admin.login'));
        $this->put(route('teachers.tracks.update', $teacher), [])->assertRedirect(route('admin.login'));

        $student = $this->createUser('student', 'student@wartil.com', 'طالب');
        $this->actingAs($student)->get(route('tracks.index'))->assertForbidden();
        $this->actingAs($student)->post(route('tracks.store'), [])->assertForbidden();
        $this->actingAs($student)->put(route('tracks.update', $track), [])->assertForbidden();
        $this->actingAs($student)->delete(route('tracks.destroy', $track))->assertForbidden();
        $this->actingAs($student)->put(route('teachers.tracks.update', $teacher), [])->assertForbidden();
    }

    public function test_kpis_zero_dollar_salary_category_rates_real_photos_and_pagination(): void
    {
        $admin = $this->createUser('admin', 'admin@wartil.com', 'Admin');

        $cat1 = TeacherCategory::create([
            'name' => 'الفئة الأولى',
            'egypt_rate' => 100.00,
            'arab_rate' => 125.00,
            'foreign_rate' => 150.00,
        ]);
        $cat2 = TeacherCategory::create([
            'name' => 'الفئة الثانية',
            'egypt_rate' => 120.00,
            'arab_rate' => 150.00,
            'foreign_rate' => 180.00,
        ]);

        $track1 = Track::create([
            'name' => 'مسار الحفظ',
            'description' => 'منهج متكامل لحفظ القرآن الكريم بالتجويد.',
            'target_group' => 'جميع الأعمار',
            'marketing_value' => 'الأكثر طلباً',
            'status' => 'active',
            'icon' => 'tracks/hifz.png',
        ]);
        $track2 = Track::create([
            'name' => 'مسار الإجازة',
            'description' => 'مسار الحصول على الإجازة بالسند المتصل.',
            'status' => 'active',
        ]);
        Track::create([
            'name' => 'مسار موقوف',
            'description' => 'مسار تجريبي متوقف حالياً عن التسجيل.',
            'status' => 'stopped',
        ]);

        // Seed 18 teachers:
        // 1..10: categorized (cat1), 6 online, balance 100 each (1,000), minutes 60 each (600)
        // 11..15: categorized (cat2), 2 online, balance 200 each (1,000), minutes 120 each (600)
        // 16..18: unassigned category, 1 online, balance 50 each (150), minutes 30 each (90)
        $latestRelTeacher = null;
        $latestCdnTeacher = null;

        for ($i = 1; $i <= 18; $i++) {
            $categoryId = $i <= 10 ? $cat1->id : ($i <= 15 ? $cat2->id : null);
            $isOnline = ($i <= 6) || ($i >= 11 && $i <= 12) || ($i === 16);
            $balance = $i <= 10 ? 100.00 : ($i <= 15 ? 200.00 : 50.00);
            $minutes = $i <= 10 ? 60 : ($i <= 15 ? 120 : 30);

            $photo = match ($i) {
                17 => 'teachers/rel_17.jpg',
                18 => 'https://cdn.wartil.com/teachers/cdn_18.png',
                default => null,
            };

            $teacher = $this->createTeacher("الشيخ {$i}", "t{$i}@wartil.com", [
                'category_id' => $categoryId,
                'is_online' => $isOnline,
                'balance' => $balance,
                'minutes' => $minutes,
                'photo' => $photo,
                'cv' => $i === 17 ? 'teacher-applications/cvs/cv_17.pdf' : null,
                'phone' => "020000000{$i}",
            ]);

            if ($i % 2 === 0) {
                $teacher->tracks()->sync([$track1->id]);
            } else {
                $teacher->tracks()->sync([$track1->id, $track2->id]);
            }

            if ($i === 17) {
                $latestRelTeacher = $teacher;
            }
            if ($i === 18) {
                $latestCdnTeacher = $teacher;
            }
        }

        // Request Page 1 (per_page=10)
        $page1 = $this->actingAs($admin)->get(route('tracks.index', ['per_page' => 10]));
        $page1->assertOk()->assertViewIs('dashboard.tracks');

        // Exact KPI verification
        $stats = $page1->viewData('stats');
        $this->assertSame(3, $stats['total_tracks']);
        $this->assertSame(2, $stats['active_tracks']);
        $this->assertSame(1, $stats['stopped_tracks']);
        $this->assertSame(18, $stats['total_teachers']);
        $this->assertSame(9, $stats['online_teachers']);
        $this->assertSame(3, $stats['unassigned_category_teachers']);
        $this->assertSame(15, $stats['categorized_teachers']);
        $this->assertSame(2150.0, $stats['total_teachers_balance']);
        $this->assertSame(1290, $stats['total_teachers_minutes']);

        // Pagination verification
        $paginator = $page1->viewData('teachers');
        $this->assertSame(18, $paginator->total());
        $this->assertCount(10, $paginator->items());
        $this->assertSame(2, $paginator->lastPage());
        $this->assertStringContainsString('per_page=10', (string) $paginator->nextPageUrl());

        $page2 = $this->actingAs($admin)->get(route('tracks.index', ['per_page' => 10, 'page' => 2]));
        $page2->assertOk();
        $this->assertCount(8, $page2->viewData('teachers')->items());

        // Real photos, clean CV URL (no double storage/), category rates + 30-min, and ZERO legacy salary key
        $payload1 = $page1->viewData('teachersPayload');
        $this->assertSame(asset('storage/teachers/rel_17.jpg'), $payload1[$latestRelTeacher->id]['photo_url']);
        $this->assertStringNotContainsString('storage/storage/', (string) $payload1[$latestRelTeacher->id]['photo_url']);
        $this->assertSame(asset('storage/teacher-applications/cvs/cv_17.pdf'), $payload1[$latestRelTeacher->id]['application']['cv_url']);
        $this->assertSame('https://cdn.wartil.com/teachers/cdn_18.png', $payload1[$latestCdnTeacher->id]['photo_url']);
        $this->assertArrayNotHasKey('salary', $payload1[$latestRelTeacher->id]);

        // Categorized teacher on page 1 (teacher #15 -> cat2: 120/150/180 -> 30m: 60/75/90)
        $catTeacher = collect($payload1)->first(fn ($t) => $t['category'] !== null);
        $this->assertSame('الفئة الثانية', $catTeacher['category']['name']);
        $this->assertSame(120.0, $catTeacher['category']['egypt_rate']);
        $this->assertSame(60.0, $catTeacher['category']['egypt_30m']);
        $this->assertSame(150.0, $catTeacher['category']['arab_rate']);
        $this->assertSame(75.0, $catTeacher['category']['arab_30m']);
        $this->assertSame(180.0, $catTeacher['category']['foreign_rate']);
        $this->assertSame(90.0, $catTeacher['category']['foreign_30m']);

        // Rendered HTML: EGP shown, ZERO USD $ salary, ZERO loop-duplicated modals, ZERO inline json_encode
        $html = $page1->getContent();
        $this->assertStringContainsString('ج.م', $html);
        $this->assertStringNotContainsString('الراتب المتفق عليه', $html);
        $this->assertSame(0, preg_match('/\$\s*[0-9]/', $html), 'Found legacy $ USD salary symbol in HTML!');
        $this->assertStringNotContainsString('showTeacherDetails(', $html);
        $this->assertStringNotContainsString('editTeacherTracksModal'.$latestRelTeacher->id, $html);
        $this->assertStringNotContainsString('editTrack'.$track1->id, $html);
    }

    public function test_server_side_filters_for_track_category_online_and_search(): void
    {
        $admin = $this->createUser('admin', 'admin@wartil.com', 'Admin');

        $cat1 = TeacherCategory::create(['name' => 'الفئة الأولى', 'egypt_rate' => 100, 'arab_rate' => 125, 'foreign_rate' => 150]);
        $tHifz = Track::create(['name' => 'الحفظ', 'description' => 'مسار الحفظ الكامل للقرآن الكريم.', 'status' => 'active']);
        $tTajweed = Track::create(['name' => 'التجويد', 'description' => 'مسار التجويد النظري والعملي.', 'status' => 'active']);

        $teacherA = $this->createTeacher('الشيخ طارق', 'tariq@wartil.com', [
            'category_id' => $cat1->id,
            'is_online' => true,
            'phone' => '02099887766',
        ]);
        $teacherA->tracks()->sync([$tHifz->id]);

        $teacherB = $this->createTeacher('الشيخ خالد', 'khaled@wartil.com', [
            'category_id' => null,
            'is_online' => false,
            'phone' => '05544332299',
        ]);
        $teacherB->tracks()->sync([$tTajweed->id]);

        $fetchIds = function (array $params) use ($admin): array {
            $res = $this->actingAs($admin)->get(route('tracks.index', $params))->assertOk();

            return $res->viewData('teachers')->getCollection()->pluck('id')->all();
        };

        $this->assertSame([$teacherA->id], $fetchIds(['track_id' => $tHifz->id]));
        $this->assertSame([$teacherB->id], $fetchIds(['track_id' => $tTajweed->id]));
        $this->assertSame([$teacherA->id], $fetchIds(['category_id' => $cat1->id]));
        $this->assertSame([$teacherB->id], $fetchIds(['category_id' => 'unassigned']));
        $this->assertSame([$teacherA->id], $fetchIds(['online' => 'online']));
        $this->assertSame([$teacherB->id], $fetchIds(['online' => 'offline']));

        // Search by name, email (no OR leakage!), phone, numeric ID, and #ID
        $this->assertSame([$teacherB->id], $fetchIds(['search' => 'الشيخ خالد']));
        $this->assertSame([$teacherB->id], $fetchIds(['search' => 'khaled@wartil.com']));
        $this->assertSame([$teacherB->id], $fetchIds(['search' => '05544332299']));
        $this->assertSame([$teacherA->id], $fetchIds(['search' => (string) $teacherA->id]));
        $this->assertSame([$teacherA->id], $fetchIds(['search' => '#'.$teacherA->id]));
    }

    public function test_tracks_crud_safe_icon_lifecycle_and_soft_delete_fk_safe_destroy(): void
    {
        Storage::fake('public');

        $admin = $this->createUser('admin', 'admin@wartil.com', 'Admin');

        // 1. Store track with icon
        $this->actingAs($admin)
            ->post(route('tracks.store'), [
                'name' => 'مسار القراءات العشر',
                'target_group' => 'الحفاظ المتقنون',
                'marketing_value' => 'مسار نخبوي',
                'description' => 'دراسة وتطبيق القراءات العشر الصغرى والكبرى.',
                'status' => 'active',
                'icon' => $this->fakePng('first.png'),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $track = Track::where('name', 'مسار القراءات العشر')->firstOrFail();
        $firstIconPath = $track->getRawOriginal('icon');
        $this->assertNotNull($firstIconPath);
        Storage::disk('public')->assertExists($firstIconPath);

        // 2. Update track & replace icon -> new icon saved, old icon deleted
        $this->actingAs($admin)
            ->put(route('tracks.update', $track), [
                'name' => 'مسار القراءات العشر المحدث',
                'target_group' => 'الحفاظ المتقنون',
                'marketing_value' => 'مسار نخبوي',
                'description' => 'دراسة وتطبيق القراءات العشر الصغرى والكبرى بالسند.',
                'status' => 'active',
                'icon' => $this->fakePng('second.png'),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $track->refresh();
        $secondIconPath = $track->getRawOriginal('icon');
        $this->assertNotSame($firstIconPath, $secondIconPath);
        Storage::disk('public')->assertMissing($firstIconPath);
        Storage::disk('public')->assertExists($secondIconPath);

        // 3. Quick status toggle omitting target_group & marketing_value -> preserves them cleanly!
        $this->actingAs($admin)
            ->put(route('tracks.update', $track), [
                'name' => $track->name,
                'description' => $track->description,
                'status' => 'stopped',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $track->refresh();
        $this->assertSame('stopped', $track->status);
        $this->assertSame('الحفاظ المتقنون', $track->target_group);
        $this->assertSame('مسار نخبوي', $track->marketing_value);

        // 4. Destroy blocked when an active teacher is assigned
        $activeTeacher = $this->createTeacher('معلم نشط', 'active_t@wartil.com');
        $activeTeacher->tracks()->sync([$track->id]);

        $this->actingAs($admin)
            ->delete(route('tracks.destroy', $track))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('tracks', ['id' => $track->id]);
        Storage::disk('public')->assertExists($secondIconPath);

        // 5. Soft-delete teacher -> track referenced ONLY by soft-deleted teacher deletes cleanly without 500 FK error!
        $activeTeacher->delete();

        $this->actingAs($admin)
            ->delete(route('tracks.destroy', $track))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('tracks', ['id' => $track->id]);
        $this->assertSame(0, DB::table('teacher_application_tracks')->where('track_id', $track->id)->count());
        Storage::disk('public')->assertMissing($secondIconPath);
    }

    public function test_update_teacher_tracks_syncs_and_validates_non_empty_selection(): void
    {
        $admin = $this->createUser('admin', 'admin@wartil.com', 'Admin');
        $t1 = Track::create(['name' => 'مسار 1', 'description' => 'وصف تفصيلي للمسار الأول في المنصة.', 'status' => 'active']);
        $t2 = Track::create(['name' => 'مسار 2', 'description' => 'وصف تفصيلي للمسار الثاني في المنصة.', 'status' => 'active']);
        $t3 = Track::create(['name' => 'مسار 3', 'description' => 'وصف تفصيلي للمسار الثالث في المنصة.', 'status' => 'active']);

        $teacher = $this->createTeacher('الشيخ محمود', 'mahmoud@wartil.com');
        $teacher->tracks()->sync([$t1->id]);

        // Rejects empty tracks array with Arabic validation error
        $this->actingAs($admin)
            ->put(route('teachers.tracks.update', $teacher), ['tracks' => []])
            ->assertSessionHasErrors(['tracks']);

        // Syncs new track set cleanly
        $this->actingAs($admin)
            ->put(route('teachers.tracks.update', $teacher), ['tracks' => [$t2->id, $t3->id]])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertEqualsCanonicalizing(
            [$t2->id, $t3->id],
            $teacher->fresh()->tracks->pluck('id')->all()
        );
    }
}

