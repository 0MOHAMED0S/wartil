<?php

namespace Tests\Feature;

use App\Events\TeacherSessionTerminated;
use App\Events\TeacherStatusChanged;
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
use Illuminate\Broadcasting\Broadcasters\Broadcaster;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Events\Dispatcher;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TeacherAuthAndProfileTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->configureInMemorySqlite();
        $this->createSchema();

        Cache::flush();
        Http::fake();
        Storage::fake('public');
        Event::fake([
            TeacherSessionTerminated::class,
            TeacherStatusChanged::class,
        ]);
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

    private function createSchema(): void
    {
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
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->morphs('tokenable');
            $table->string('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('teacher_voip_tokens', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('teacher_id');
            $table->unsignedBigInteger('user_id');
            $table->string('token', 512)->unique();
            $table->string('platform', 20)->default('ios');
            $table->string('environment', 20)->nullable();
            $table->string('bundle_id', 191)->nullable();
            $table->string('device_id', 191)->nullable();
            $table->timestamp('last_used_at')->nullable();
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

        Schema::create('tracks', function (Blueprint $table) {
            $table->id();
            $table->string('name');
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
            $table->string('gender')->default('male');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('origin_country')->nullable();
            $table->string('residence_location')->nullable();
            $table->string('qualification')->nullable();
            $table->text('languages')->nullable();
            $table->integer('experience_years')->default(5);
            $table->integer('work_hours')->default(4);
            $table->string('online_experience')->default('intermediate');
            $table->string('internet_quality')->default('good');
            $table->string('tech_skills')->default('intermediate');
            $table->text('ijazas_text')->nullable();
            $table->string('cv_pdf_path')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->string('status')->default('approved');
            $table->timestamps();
        });

        Schema::create('teacher_application_tracks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('teacher_application_id');
            $table->unsignedBigInteger('track_id');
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
            $table->boolean('is_online')->default(false);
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

        Schema::create('call_sessions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('teacher_id');
            $table->string('channel_name')->nullable();
            $table->string('status')->default('ended');
            $table->integer('duration_minutes')->default(0);
            $table->string('student_region')->nullable();
            $table->decimal('teacher_earnings', 10, 2)->default(0);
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
            $table->string('status')->default('completed');
            $table->integer('actual_duration')->default(0);
            $table->string('student_region')->nullable();
            $table->decimal('teacher_earnings', 10, 2)->default(0);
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

    private function createTeacherSetup(
        string $email = 'sheikh@wartil.test',
        string $name = 'الشيخ مصطفى',
        bool $isOnline = true,
        ?string $photoPath = 'teachers/photos/old.jpg',
        ?string $cvPath = 'teachers/cvs/old.pdf'
    ): array {
        $category = TeacherCategory::create([
            'name' => 'الفئة الأولى',
            'egypt_rate' => 100.00,
            'arab_rate' => 125.00,
            'foreign_rate' => 150.00,
        ]);

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('Secret1234'),
            'role' => 'teacher',
        ]);

        $application = Teacher_application::create([
            'full_name' => $name,
            'email' => $email,
            'phone' => '01012345678',
            'residence_location' => 'القاهرة',
            'qualification' => 'ليسانس أصول الدين',
            'languages' => ['arabic'],
            'experience_years' => 5,
            'work_hours' => 4,
            'online_experience' => 'intermediate',
            'internet_quality' => 'good',
            'tech_skills' => 'intermediate',
            'profile_photo_path' => $photoPath,
            'cv_pdf_path' => $cvPath,
            'status' => 'approved',
        ]);

        $teacher = Teacher::create([
            'user_id' => $user->id,
            'teacher_application_id' => $application->id,
            'category_id' => $category->id,
            'profile_photo_path' => $photoPath,
            'is_online' => $isOnline,
        ]);

        return [$user, $teacher, $application, $category];
    }

    public function test_1_login_valid_whitespace_trim_single_device_invalid_roles_validation_and_broadcast_resilience(): void
    {
        [$teacherUser, $teacher] = $this->createTeacherSetup('sheikh.login@wartil.test');

        $studentUser = User::create([
            'name' => 'طالب',
            'email' => 'student.login@wartil.test',
            'password' => Hash::make('Secret1234'),
            'role' => 'student',
        ]);
        $adminUser = User::create([
            'name' => 'مدير',
            'email' => 'admin.login@wartil.test',
            'password' => Hash::make('Secret1234'),
            'role' => 'admin',
        ]);

        // 1. Validation failures -> 422
        $this->postJson('/api/teacher/login', [
            'email' => 'not-an-email',
            'password' => '123',
        ])
            ->assertStatus(422)
            ->assertJsonPath('status', false)
            ->assertJsonStructure(['status', 'message', 'errors' => ['email', 'password']]);

        // 2. Wrong password & non-existent email -> exact 401 message
        $this->postJson('/api/teacher/login', [
            'email' => 'sheikh.login@wartil.test',
            'password' => 'WrongPassword1',
        ])
            ->assertStatus(401)
            ->assertJsonPath('status', false)
            ->assertJsonPath('message', 'البريد الإلكتروني أو كلمة المرور غير صحيحة.');

        $this->postJson('/api/teacher/login', [
            'email' => 'missing@wartil.test',
            'password' => 'Secret1234',
        ])
            ->assertStatus(401)
            ->assertJsonPath('message', 'البريد الإلكتروني أو كلمة المرور غير صحيحة.');

        // 3. Student & Admin rejected -> 403
        foreach ([$studentUser->email, $adminUser->email] as $nonTeacherEmail) {
            $this->postJson('/api/teacher/login', [
                'email' => $nonTeacherEmail,
                'password' => 'Secret1234',
            ])
                ->assertStatus(403)
                ->assertJsonPath('status', false);
        }

        // 4. Valid login with leading/trailing email spaces -> 200, token issued, TeacherSessionTerminated dispatched
        $login1 = $this->postJson('/api/teacher/login', [
            'email' => '  sheikh.login@wartil.test  ',
            'password' => 'Secret1234',
        ]);
        $login1->assertStatus(200)
            ->assertJsonStructure(['status', 'message', 'user', 'profile', 'token'])
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'تم تسجيل الدخول بنجاح');

        $token1 = $login1->json('token');
        $this->assertNotEmpty($token1);
        Event::assertDispatchedTimes(TeacherSessionTerminated::class, 1);

        // 5. Second login revokes first device token (single-device)
        $login2 = $this->postJson('/api/teacher/login', [
            'email' => 'sheikh.login@wartil.test',
            'password' => 'Secret1234',
        ])->assertStatus(200);
        $token2 = $login2->json('token');
        $this->assertNotSame($token1, $token2);
        $this->assertSame(1, $teacherUser->tokens()->count());

        // 6. Broadcast failure during login still returns 200 with token & logs warning
        Event::swap(new Dispatcher($this->app));
        Broadcast::extend('failing_login_pusher', function () {
            return new class extends Broadcaster
            {
                public function auth($request)
                {
                    return true;
                }

                public function validAuthenticationResponse($request, $result)
                {
                    return $result;
                }

                public function broadcast(array $channels, $event, array $payload = []): void
                {
                    throw new \RuntimeException('Pusher unreachable');
                }
            };
        });
        config()->set('broadcasting.connections.failing_login_pusher', ['driver' => 'failing_login_pusher']);
        config()->set('broadcasting.default', 'failing_login_pusher');
        Broadcast::forgetDrivers();

        Log::spy();

        $login3 = $this->postJson('/api/teacher/login', [
            'email' => 'sheikh.login@wartil.test',
            'password' => 'Secret1234',
        ]);
        $login3->assertStatus(200)
            ->assertJsonPath('status', true);
        $this->assertNotEmpty($login3->json('token'));

        Log::shouldHaveReceived('warning')
            ->once()
            ->withArgs(fn (string $msg): bool => str_contains($msg, 'Teacher session.terminated broadcast failed: Pusher unreachable'));
    }

    public function test_2_logout_revokes_token_sets_offline_broadcasts_status_and_handles_unauthenticated(): void
    {
        [$teacherUser, $teacher] = $this->createTeacherSetup('sheikh.logout@wartil.test', 'الشيخ خالد', true);

        // Unauthenticated -> 401
        $this->postJson('/api/teacher/logout')->assertStatus(401);

        // Authenticated teacher logs in and logs out -> token revoked, is_online becomes false, TeacherStatusChanged broadcast
        $token = $this->postJson('/api/teacher/login', [
            'email' => 'sheikh.logout@wartil.test',
            'password' => 'Secret1234',
        ])->assertStatus(200)->json('token');

        $this->assertTrue((bool) $teacher->fresh()->is_online);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/teacher/logout')
            ->assertStatus(200)
            ->assertExactJson([
                'status' => true,
                'message' => 'تم تسجيل الخروج بنجاح',
            ]);

        $this->assertSame(0, $teacherUser->tokens()->count());
        $this->assertFalse((bool) $teacher->fresh()->is_online);

        Event::assertDispatched(TeacherStatusChanged::class, function (TeacherStatusChanged $event) use ($teacher): bool {
            return $event instanceof ShouldBroadcastNow
                && (int) $event->teacherId === (int) $teacher->id
                && $event->isOnline === false;
        });

        // Revoked token rejected with 401
        app('auth')->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/teacher/profile')
            ->assertStatus(401);
    }

    public function test_3_profile_region_rates_accurate_region_minutes_and_access_guards(): void
    {
        $egypt = Country::create(['name' => 'Egypt', 'code' => 'EG', 'currency_code' => 'EGP', 'region' => 'egypt']);
        $saudi = Country::create(['name' => 'Saudi Arabia', 'code' => 'SA', 'currency_code' => 'SAR', 'region' => 'arab']);
        $usa = Country::create(['name' => 'United States', 'code' => 'US', 'currency_code' => 'USD', 'region' => 'foreign']);

        [$teacherUser, $teacher, $application] = $this->createTeacherSetup('sheikh.profile@wartil.test');
        $track = Track::create(['name' => 'مسار التجويد']);
        DB::table('teacher_application_tracks')->insert([
            'teacher_application_id' => $application->id,
            'track_id' => $track->id,
        ]);

        // Soft-deleted legacy student to verify Student::withTrashed() fallback works cleanly
        $legacyStudentUser = User::create([
            'name' => 'طالب قديم',
            'email' => 'legacy.student@wartil.test',
            'password' => Hash::make('Secret1234'),
            'role' => 'student',
        ]);
        $legacyStudent = Student::create([
            'user_id' => $legacyStudentUser->id,
            'country_id' => $saudi->id,
        ]);
        $legacyStudent->delete();

        // Private calls (ended): 20m egypt, 15m legacy null (resolved to arab via soft-deleted student)
        CallSession::create([
            'student_id' => 501,
            'teacher_id' => $teacher->id,
            'channel_name' => 'c1',
            'status' => 'ended',
            'duration_minutes' => 20,
            'student_region' => 'egypt',
        ]);
        CallSession::create([
            'student_id' => $legacyStudentUser->id,
            'teacher_id' => $teacher->id,
            'channel_name' => 'c2',
            'status' => 'ended',
            'duration_minutes' => 15,
            'student_region' => null,
        ]);

        // Slot bookings (completed): 30m egypt, 30m arab, 45m foreign (zero overlap with CallSession)
        $slot = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => '2026-12-20',
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'is_booked' => true,
        ]);
        SlotBooking::create([
            'user_id' => 502,
            'teacher_slot_id' => $slot->id,
            'status' => 'completed',
            'actual_duration' => 30,
            'student_region' => 'egypt',
        ]);
        SlotBooking::create([
            'user_id' => 503,
            'teacher_slot_id' => $slot->id,
            'status' => 'completed',
            'actual_duration' => 30,
            'student_region' => 'arab',
        ]);
        SlotBooking::create([
            'user_id' => 504,
            'teacher_slot_id' => $slot->id,
            'status' => 'completed',
            'actual_duration' => 45,
            'student_region' => 'foreign',
        ]);

        Sanctum::actingAs($teacherUser);

        // Egypt (EG) -> teacher_rate = 100
        $this->withHeader('CF-IPCountry', 'EG')
            ->getJson('/api/teacher/profile')
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.user.email', 'sheikh.profile@wartil.test')
            ->assertJsonPath('data.country_code', 'EG')
            ->assertJsonPath('data.category.teacher_rate', 100)
            ->assertJsonPath('data.tracks.0.name', 'مسار التجويد')
            ->assertJsonPath('data.minutes_spent.egyptian_minutes', 50) // 20 + 30
            ->assertJsonPath('data.minutes_spent.arab_minutes', 45)     // 15 + 30
            ->assertJsonPath('data.minutes_spent.foreign_minutes', 45); // 45

        // Arab (SA) -> teacher_rate = 125
        $this->withHeader('CF-IPCountry', 'SA')
            ->getJson('/api/teacher/profile')
            ->assertStatus(200)
            ->assertJsonPath('data.country_code', 'SA')
            ->assertJsonPath('data.category.teacher_rate', 125);

        // Foreign (US) -> teacher_rate = 150
        $this->withHeader('CF-IPCountry', 'US')
            ->getJson('/api/teacher/profile')
            ->assertStatus(200)
            ->assertJsonPath('data.country_code', 'US')
            ->assertJsonPath('data.category.teacher_rate', 150);

        // Teacher user with missing teacherProfile -> 403
        $orphanTeacher = User::create([
            'name' => 'بدون ملف',
            'email' => 'orphan.teacher@wartil.test',
            'password' => Hash::make('Secret1234'),
            'role' => 'teacher',
        ]);
        Sanctum::actingAs($orphanTeacher);
        $this->getJson('/api/teacher/profile')->assertStatus(403);
    }

    public function test_4_toggle_online_status_and_broadcast_exception_resilience(): void
    {
        [$teacherUser, $teacher] = $this->createTeacherSetup('sheikh.toggle@wartil.test', 'الشيخ أنس', false);

        Sanctum::actingAs($teacherUser);

        // false -> true
        $this->postJson('/api/teacher/toggle-online')
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'أنت الآن متصل ومتاح لاستقبال الطلاب')
            ->assertJsonPath('data.is_online', true);

        // true -> false
        $this->postJson('/api/teacher/toggle-online')
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'أنت الآن غير متصل')
            ->assertJsonPath('data.is_online', false);

        Event::assertDispatchedTimes(TeacherStatusChanged::class, 2);

        // Broadcast failure must NOT break 200 response
        Event::swap(new Dispatcher($this->app));
        Broadcast::extend('failing_toggle_pusher', function () {
            return new class extends Broadcaster
            {
                public function auth($request)
                {
                    return true;
                }

                public function validAuthenticationResponse($request, $result)
                {
                    return $result;
                }

                public function broadcast(array $channels, $event, array $payload = []): void
                {
                    throw new \Error('Pusher fatal error');
                }
            };
        });
        config()->set('broadcasting.connections.failing_toggle_pusher', ['driver' => 'failing_toggle_pusher']);
        config()->set('broadcasting.default', 'failing_toggle_pusher');
        Broadcast::forgetDrivers();

        $this->postJson('/api/teacher/toggle-online')
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.is_online', true);
    }

    public function test_5_update_profile_validation_safe_file_replacement_and_rollback_cleanup(): void
    {
        $oldPhoto = 'teachers/photos/old_avatar.jpg';
        $oldCv = 'teachers/cvs/old_cv.pdf';
        Storage::disk('public')->put($oldPhoto, 'old-photo-bytes');
        Storage::disk('public')->put($oldCv, '%PDF-1.4 old cv bytes');

        [$teacherUser, $teacher, $application] = $this->createTeacherSetup(
            'sheikh.update@wartil.test',
            'الشيخ القديم',
            true,
            $oldPhoto,
            $oldCv
        );

        Sanctum::actingAs($teacherUser);

        // 1. Validation rejections (422): SVG/PHP fake photo, oversized photo (> 5MB), non-PDF CV, invalid experience_years & work_hours
        $this->post('/api/teacher/profile/update', [
            'profile_photo_path' => UploadedFile::fake()->create('evil.svg', 10, 'image/svg+xml'),
            'cv_pdf_path' => UploadedFile::fake()->create('malware.exe', 10, 'application/octet-stream'),
            'experience_years' => -2,
            'work_hours' => 30,
            'online_experience' => 'invalid_value',
        ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonPath('status', false)
            ->assertJsonValidationErrors([
                'profile_photo_path',
                'cv_pdf_path',
                'experience_years',
                'work_hours',
                'online_experience',
            ]);

        $this->post('/api/teacher/profile/update', [
            'profile_photo_path' => UploadedFile::fake()->image('huge.jpg')->size(6000),
            'experience_years' => 95,
        ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['profile_photo_path', 'experience_years']);

        // 2. Text-only update MUST NOT overwrite raw DB cv_pdf_path with full URL or delete existing files
        $this->postJson('/api/teacher/profile/update', [
            'name' => 'الشيخ المحدث نصياً',
            'experience_years' => 8,
        ])
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.user.name', 'الشيخ المحدث نصياً');

        $this->assertSame($oldCv, $application->fresh()->getRawOriginal('cv_pdf_path'));
        $this->assertSame($oldPhoto, $teacher->fresh()->getRawOriginal('profile_photo_path'));
        Storage::disk('public')->assertExists($oldPhoto);
        Storage::disk('public')->assertExists($oldCv);

        // 3. Simulated DB failure during file upload -> 500, OLD files preserved, NEW uploaded files cleaned up!
        $shouldFail = true;
        Teacher_application::updating(function () use (&$shouldFail) {
            if ($shouldFail) {
                throw new \RuntimeException('Simulated DB crash during application update');
            }
        });

        $this->post('/api/teacher/profile/update', [
            'name' => 'لن يحفظ',
            'profile_photo_path' => UploadedFile::fake()->image('fail_new.jpg', 100, 100),
            'cv_pdf_path' => UploadedFile::fake()->create('fail_new.pdf', 100, 'application/pdf'),
        ], ['Accept' => 'application/json'])
            ->assertStatus(500)
            ->assertJsonPath('status', false);

        // Old files MUST still exist; zero orphaned new files left behind; DB rolled back!
        Storage::disk('public')->assertExists($oldPhoto);
        Storage::disk('public')->assertExists($oldCv);
        $this->assertSame([$oldPhoto], Storage::disk('public')->files('teachers/photos'));
        $this->assertSame([$oldCv], Storage::disk('public')->files('teachers/cvs'));
        $this->assertSame('الشيخ المحدث نصياً', $teacherUser->fresh()->name);

        // 4. Valid text + image + PDF CV update -> 200, old files deleted AFTER commit, new files stored
        $shouldFail = false;

        $updateRes = $this->post('/api/teacher/profile/update', [
            'name' => 'الشيخ الجديد',
            'phone' => '01199887766',
            'qualification' => 'دكتوراه في القراءات',
            'experience_years' => 12,
            'work_hours' => 6,
            'languages' => ['arabic', 'english'],
            'profile_photo_path' => UploadedFile::fake()->image('new_avatar.png', 200, 200),
            'cv_pdf_path' => UploadedFile::fake()->create('new_cv.pdf', 200, 'application/pdf'),
        ], ['Accept' => 'application/json']);

        $updateRes->assertStatus(200)
            ->assertJsonStructure(['status', 'message', 'data' => ['user', 'teacher', 'photo_url']])
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.user.name', 'الشيخ الجديد');

        $newPhoto = $teacher->fresh()->getRawOriginal('profile_photo_path');
        $newCv = $application->fresh()->getRawOriginal('cv_pdf_path');

        $this->assertNotSame($oldPhoto, $newPhoto);
        $this->assertNotSame($oldCv, $newCv);
        Storage::disk('public')->assertMissing($oldPhoto);
        Storage::disk('public')->assertMissing($oldCv);
        Storage::disk('public')->assertExists($newPhoto);
        Storage::disk('public')->assertExists($newCv);
        $this->assertSame('دكتوراه في القراءات', $application->fresh()->qualification);
        $this->assertSame(12, (int) $application->fresh()->experience_years);
        $this->assertSame(['arabic', 'english'], $application->fresh()->languages);
    }
}

