<?php

namespace Tests\Feature;

use App\Models\Teacher;
use App\Models\Teacher_application;
use App\Models\TeacherCategory;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminTeacherCategoriesTest extends TestCase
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
            $table->decimal('egypt_rate', 8, 2)->default(0);
            $table->decimal('arab_rate', 8, 2)->default(0);
            $table->decimal('foreign_rate', 8, 2)->default(0);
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
            $table->foreignId('category_id')->nullable()->constrained('teacher_categories')->restrictOnDelete();
            $table->decimal('salary', 8, 2)->default(0);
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
        ?int $categoryId,
        bool $isOnline = false,
        float $balance = 0.0,
        int $minutes = 0,
        ?string $photoPath = null,
        ?string $phone = null
    ): Teacher {
        $user = $this->createUser('teacher', $email, $name);
        $application = Teacher_application::create([
            'full_name' => $name,
            'email' => $email,
            'phone' => $phone,
            'profile_photo_path' => $photoPath,
            'status' => 'approved',
        ]);

        return Teacher::create([
            'user_id' => $user->id,
            'teacher_application_id' => $application->id,
            'category_id' => $categoryId,
            'salary' => 100,
            'balance' => $balance,
            'profile_photo_path' => $photoPath,
            'minutes' => $minutes,
            'is_online' => $isOnline,
        ]);
    }

    public function test_access_control_and_index_data_accuracy_with_teachers_payload(): void
    {
        // 1. Guest redirected to admin login; non-admin forbidden
        $this->get(route('teacher-categories.index'))->assertRedirect(route('admin.login'));

        $student = $this->createUser('student', 'student@example.com', 'Student');
        $this->actingAs($student)->get(route('teacher-categories.index'))->assertForbidden();

        // 2. Seed categories + active/soft-deleted/unassigned teachers
        $admin = $this->createUser('admin', 'admin@wartil.com', 'Admin');

        $cat1 = TeacherCategory::create([
            'name' => 'الفئة الأولى',
            'egypt_rate' => 100,
            'arab_rate' => 125,
            'foreign_rate' => 150,
        ]);
        $cat2 = TeacherCategory::create([
            'name' => 'الفئة الثانية',
            'egypt_rate' => 140,
            'arab_rate' => 175,
            'foreign_rate' => 210,
        ]);

        $offlineTeacher = $this->createTeacher(
            'Sheikh Offline',
            'offline@wartil.com',
            $cat1->id,
            false,
            100.00,
            60,
            'https://cdn.wartil.com/t2.png',
            '01022223333'
        );
        $onlineTeacher = $this->createTeacher(
            'Sheikh Online',
            'online@wartil.com',
            $cat1->id,
            true,
            250.50,
            150,
            'teachers/t1.jpg',
            '01011112222'
        );
        $deletedTeacher = $this->createTeacher(
            'Sheikh Deleted',
            'deleted@wartil.com',
            $cat1->id,
            true,
            999.00,
            999
        );
        $deletedTeacher->delete();

        // Unassigned active teacher
        $this->createTeacher('Sheikh Unassigned', 'unassigned@wartil.com', null, false, 0, 0);

        $response = $this->actingAs($admin)->get(route('teacher-categories.index'));
        $response->assertOk()->assertViewIs('dashboard.teacher_categories');

        // Verify accurate KPI stats (soft-deleted teacher excluded!)
        $stats = $response->viewData('stats');
        $this->assertSame(2, $stats['total_categories']);
        $this->assertSame(2, $stats['total_assigned_teachers']);
        $this->assertSame(1, $stats['unassigned_teachers_count']);
        $this->assertSame(120.0, $stats['avg_egypt_rate']);
        $this->assertSame(150.0, $stats['avg_arab_rate']);
        $this->assertSame(180.0, $stats['avg_foreign_rate']);
        $this->assertSame('الفئة الثانية', $stats['highest_category_name']);
        $this->assertSame(210.0, $stats['highest_category_max_rate']);

        // Verify Category Teachers Modal payload (online first, clean URLs, exact balances, no deleted teacher)
        $payload = $response->viewData('categoriesPayload');

        $cat1Payload = $payload[$cat1->id];
        $this->assertSame(2, $cat1Payload['teachers_count']);
        $this->assertSame(50.0, $cat1Payload['egypt_half_rate']);
        $this->assertSame(62.5, $cat1Payload['arab_half_rate']);
        $this->assertSame(75.0, $cat1Payload['foreign_half_rate']);
        $this->assertCount(2, $cat1Payload['teachers']);

        // Online teacher appears first
        $this->assertSame($onlineTeacher->id, $cat1Payload['teachers'][0]['id']);
        $this->assertTrue($cat1Payload['teachers'][0]['is_online']);
        $this->assertSame(250.5, $cat1Payload['teachers'][0]['balance']);
        $this->assertSame(150, $cat1Payload['teachers'][0]['minutes']);
        $this->assertSame('01011112222', $cat1Payload['teachers'][0]['phone']);
        $this->assertSame(asset('storage/teachers/t1.jpg'), $cat1Payload['teachers'][0]['photo_url']);

        // External photo URL NOT double-prefixed
        $this->assertSame($offlineTeacher->id, $cat1Payload['teachers'][1]['id']);
        $this->assertSame('https://cdn.wartil.com/t2.png', $cat1Payload['teachers'][1]['photo_url']);

        // Empty category payload
        $cat2Payload = $payload[$cat2->id];
        $this->assertSame(0, $cat2Payload['teachers_count']);
        $this->assertSame([], $cat2Payload['teachers']);

        // Verify valid DOM: no modal divs inside <tbody>
        $html = $response->getContent();
        preg_match('/<tbody>(.*?)<\/tbody>/s', $html, $tbodyMatches);
        $this->assertNotEmpty($tbodyMatches);
        $this->assertStringNotContainsString('class="modal', $tbodyMatches[1]);
    }

    public function test_store_creates_rounded_category_and_enforces_validation_rules(): void
    {
        $admin = $this->createUser('admin', 'admin@wartil.com', 'Admin');

        // 1. Valid payload trims name & rounds rates to 2 decimals
        $this->actingAs($admin)
            ->post(route('teacher-categories.store'), [
                'name' => '  الفئة المميزة  ',
                'egypt_rate' => '110.556',
                'arab_rate' => '135.444',
                'foreign_rate' => '160.5',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $created = TeacherCategory::where('name', 'الفئة المميزة')->firstOrFail();
        $this->assertEquals(110.56, (float) $created->egypt_rate);
        $this->assertEquals(135.44, (float) $created->arab_rate);
        $this->assertEquals(160.50, (float) $created->foreign_rate);

        // 2. Duplicate name rejected (even with surrounding whitespace)
        $this->actingAs($admin)
            ->post(route('teacher-categories.store'), [
                'name' => ' الفئة المميزة ',
                'egypt_rate' => 100,
                'arab_rate' => 120,
                'foreign_rate' => 150,
            ])
            ->assertSessionHasErrors(['name']);

        // 3. Negative rate & out-of-range rate rejected
        $this->actingAs($admin)
            ->post(route('teacher-categories.store'), [
                'name' => 'فئة غير صالحة',
                'egypt_rate' => -10,
                'arab_rate' => 100,
                'foreign_rate' => 100001,
            ])
            ->assertSessionHasErrors(['egypt_rate', 'foreign_rate']);

        // 4. Missing required fields rejected
        $this->actingAs($admin)
            ->post(route('teacher-categories.store'), [])
            ->assertSessionHasErrors(['name', 'egypt_rate', 'arab_rate', 'foreign_rate']);
    }

    public function test_update_category_supports_self_name_and_rejects_duplicate_other_name(): void
    {
        $admin = $this->createUser('admin', 'admin@wartil.com', 'Admin');

        $cat1 = TeacherCategory::create([
            'name' => 'الفئة الأولى',
            'egypt_rate' => 100,
            'arab_rate' => 125,
            'foreign_rate' => 150,
        ]);
        $cat2 = TeacherCategory::create([
            'name' => 'الفئة الثانية',
            'egypt_rate' => 120,
            'arab_rate' => 150,
            'foreign_rate' => 180,
        ]);

        // 1. Self-update keeping the same name succeeds
        $this->actingAs($admin)
            ->put(route('teacher-categories.update', ['teacher_category' => $cat1->id]), [
                'name' => '  الفئة الأولى  ',
                'egypt_rate' => 105.755,
                'arab_rate' => 130,
                'foreign_rate' => 160,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $cat1->refresh();
        $this->assertSame('الفئة الأولى', $cat1->name);
        $this->assertEquals(105.76, (float) $cat1->egypt_rate);
        $this->assertEquals(130.00, (float) $cat1->arab_rate);

        // 2. Updating cat2 to cat1's name is rejected
        $this->actingAs($admin)
            ->put(route('teacher-categories.update', ['teacher_category' => $cat2->id]), [
                'name' => 'الفئة الأولى',
                'egypt_rate' => 120,
                'arab_rate' => 150,
                'foreign_rate' => 180,
            ])
            ->assertSessionHasErrors(['name']);

        $this->assertSame('الفئة الثانية', $cat2->fresh()->name);
    }

    public function test_destroy_blocks_active_teachers_deletes_empty_and_safely_handles_soft_deleted_teachers_fk(): void
    {
        // Enforce strict SQLite FK checks to prove zero 500 FK crashes on soft-deleted teachers
        DB::statement('PRAGMA foreign_keys = ON');

        $admin = $this->createUser('admin', 'admin@wartil.com', 'Admin');

        $catWithActive = TeacherCategory::create([
            'name' => 'فئة بها معلم نشط',
            'egypt_rate' => 100,
            'arab_rate' => 125,
            'foreign_rate' => 150,
        ]);
        $catEmpty = TeacherCategory::create([
            'name' => 'فئة فارغة',
            'egypt_rate' => 90,
            'arab_rate' => 110,
            'foreign_rate' => 130,
        ]);
        $catOnlySoftDeleted = TeacherCategory::create([
            'name' => 'فئة بها معلم محذوف ناعماً فقط',
            'egypt_rate' => 110,
            'arab_rate' => 140,
            'foreign_rate' => 170,
        ]);

        $this->createTeacher('Active Teacher', 'active.del@wartil.com', $catWithActive->id, true);

        $softDeletedTeacher = $this->createTeacher('Soft Deleted Teacher', 'soft.del@wartil.com', $catOnlySoftDeleted->id, false);
        $softDeletedTeacher->delete();

        // 1. Category with active teacher CANNOT be deleted
        $this->actingAs($admin)
            ->delete(route('teacher-categories.destroy', ['teacher_category' => $catWithActive->id]))
            ->assertRedirect()
            ->assertSessionHas('error', 'لا يمكن حذف الفئة لوجود معلمين مرتبطين بها.');

        $this->assertDatabaseHas('teacher_categories', ['id' => $catWithActive->id]);

        // 2. Empty category deletes cleanly
        $this->actingAs($admin)
            ->delete(route('teacher-categories.destroy', ['teacher_category' => $catEmpty->id]))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('teacher_categories', ['id' => $catEmpty->id]);

        // 3. Category referenced ONLY by soft-deleted teacher deletes cleanly (zero 500 FK crash!)
        $this->actingAs($admin)
            ->delete(route('teacher-categories.destroy', ['teacher_category' => $catOnlySoftDeleted->id]))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('teacher_categories', ['id' => $catOnlySoftDeleted->id]);
        $this->assertNull(Teacher::withTrashed()->findOrFail($softDeletedTeacher->id)->category_id);
    }
}

