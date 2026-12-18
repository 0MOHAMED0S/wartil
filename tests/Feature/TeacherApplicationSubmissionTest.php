<?php

namespace Tests\Feature;

use App\Events\NewTeacherApplication;
use App\Models\Setting;
use App\Models\Teacher_application;
use App\Models\Track;
use App\Models\User;
use App\Notifications\DynamicNotification;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TeacherApplicationSubmissionTest extends TestCase
{
    private const TINY_PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';

    private const TINY_PDF_CONTENT = "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n";

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        RateLimiter::clear('teacher-application-submit:127.0.0.1');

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

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('teacher_application_status')->default('open');
            $table->boolean('free_minutes_enabled')->default(true);
            $table->integer('free_minutes_amount')->default(10);
            $table->integer('free_minutes_validity_days')->default(30);
            $table->timestamps();
        });

        Schema::create('tracks', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('icon')->nullable();
            $table->string('target_group')->nullable();
            $table->string('marketing_value')->nullable();
            $table->text('description')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('teacher_applications', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');
            $table->string('gender');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->string('origin_country')->nullable();
            $table->string('residence_location');
            $table->string('profile_photo_path');
            $table->string('qualification');
            $table->json('languages');
            $table->unsignedInteger('experience_years')->nullable();
            $table->unsignedInteger('work_hours')->nullable();
            $table->string('online_experience')->nullable();
            $table->string('internet_quality')->nullable();
            $table->string('tech_skills')->nullable();
            $table->text('ijazas_text')->nullable();
            $table->string('cv_pdf_path')->nullable();
            $table->string('status')->default('pending');
            $table->timestamps();
        });

        Schema::create('teacher_application_tracks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_application_id')->constrained('teacher_applications')->cascadeOnDelete();
            $table->foreignId('track_id')->constrained('tracks')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    private function fakePhoto(string $name = 'teacher.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(self::TINY_PNG_BASE64));
    }

    private function fakePdf(string $name = 'resume.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, self::TINY_PDF_CONTENT);
    }

    private function validPayload(array $trackIds, array $overrides = []): array
    {
        return array_merge([
            'full_name' => 'أحمد محمد عبد الله',
            'gender' => 'male',
            'email' => 'sheikh.ahmed@wartil.test',
            'phone' => '+201012345678',
            'origin_country' => 'EG',
            'residence_location' => 'مصر - القاهرة',
            'qualification' => 'ليسانس علوم القرآن الكريم',
            'tracks' => $trackIds,
            'languages' => ['arabic', 'english'],
            'experience_years' => 6,
            'work_hours' => 5,
            'online_experience' => 'expert',
            'internet_quality' => 'excellent',
            'tech_skills' => 'advanced',
            'ijazas_text' => 'إجازة برواية حفص عن عاصم',
            'profile_photo' => $this->fakePhoto(),
            'cv_pdf' => $this->fakePdf(),
            'submission_token' => 'tok-'.uniqid('', true),
        ], $overrides);
    }

    public function test_closed_registration_shows_closed_view_and_blocks_post_with_403(): void
    {
        Storage::fake('public');
        Notification::fake();
        Event::fake();

        Setting::create(['teacher_application_status' => 'close']);
        $track = Track::create(['name' => 'مسار الحفظ', 'status' => 'active']);

        $getResponse = $this->get(route('teacher.index'));
        $getResponse->assertStatus(200);
        $getResponse->assertSee('اكتمل العدد حالياً');
        $getResponse->assertDontSee('teacherApplicationForm');

        $postJsonResponse = $this->postJson(route('teacher.apply'), $this->validPayload([$track->id]));
        $postJsonResponse->assertStatus(403)
            ->assertJson([
                'status' => 'error',
            ]);

        $postFormResponse = $this->post(route('teacher.apply'), $this->validPayload([$track->id]));
        $postFormResponse->assertStatus(403);
        $postFormResponse->assertSee('اكتمل العدد حالياً');

        $this->assertDatabaseCount('teacher_applications', 0);
    }

    public function test_open_registration_page_renders_only_active_tracks_and_clean_markup(): void
    {
        Setting::create(['teacher_application_status' => 'open']);
        Track::create(['name' => 'مسار الإجازة بالسند', 'status' => 'active']);
        Track::create(['name' => 'مسار معطل مخفي', 'status' => 'inactive']);

        $response = $this->get(route('teacher.index'));
        $response->assertStatus(200);

        $html = $response->getContent();
        $response->assertSee('مسار الإجازة بالسند');
        $response->assertDontSee('مسار معطل مخفي');
        $response->assertSee('التقديم مفتوح الآن');
        $response->assertSee('submission_token');
        $response->assertSee('id="applicationSuccessModal"', false);
        $response->assertSee('data-bs-backdrop="static"', false);
        $response->assertSee('data-bs-keyboard="false"', false);
        $response->assertSee('type="image/png"', false);
        $response->assertSee(route('welcome').'#about', false);
        $response->assertSee(route('welcome').'#packages', false);
        $this->assertStringNotContainsString('loader-screen', $html);
    }

    public function test_valid_ajax_submission_creates_application_stores_files_and_notifies_admins(): void
    {
        Storage::fake('public');
        Notification::fake();
        Event::fake();

        Setting::create(['teacher_application_status' => 'open']);
        $track1 = Track::create(['name' => 'مسار الحفظ', 'status' => 'active']);
        $track2 = Track::create(['name' => 'مسار التجويد', 'status' => 'active']);

        $admin = User::create([
            'name' => 'مدير النظام',
            'email' => 'admin@wartil.test',
            'password' => Hash::make('Password123!'),
            'role' => 'admin',
            'privacy_agree' => true,
        ]);

        $payload = $this->validPayload([$track1->id, $track2->id], [
            'email' => '  SHEIKH.AHMED@WARTIL.TEST  ',
            'phone' => '  +201012345678  ',
            'ijazas_text' => '',
        ]);

        $response = $this->postJson(route('teacher.apply'), $payload);

        $response->assertStatus(201)
            ->assertJson([
                'status' => 'success',
                'redirect_url' => route('welcome'),
            ])
            ->assertJsonStructure([
                'status',
                'message',
                'application_id',
                'redirect_url',
            ]);

        $applicationId = $response->json('application_id');
        $application = Teacher_application::with('tracks')->findOrFail($applicationId);

        $this->assertSame('sheikh.ahmed@wartil.test', $application->email);
        $this->assertSame('+201012345678', $application->phone);
        $this->assertSame('pending', $application->status);
        $this->assertCount(2, $application->tracks);

        Storage::disk('public')->assertExists($application->getRawOriginal('profile_photo_path'));
        Storage::disk('public')->assertExists($application->getRawOriginal('cv_pdf_path'));

        Notification::assertSentTo($admin, DynamicNotification::class);
        Event::assertDispatched(NewTeacherApplication::class);
    }

    public function test_non_ajax_submission_uses_prg_redirect_instead_of_returning_post_view(): void
    {
        Storage::fake('public');
        Notification::fake();
        Event::fake();

        Setting::create(['teacher_application_status' => 'open']);
        $track = Track::create(['name' => 'مسار التأسيس', 'status' => 'active']);

        $response = $this->post(route('teacher.apply'), $this->validPayload([$track->id], [
            'email' => 'prg.teacher@wartil.test',
            'phone' => '+201099112233',
        ]));

        $response->assertRedirect(route('teacher.index'));
        $response->assertSessionHas('application_submitted');
        $this->assertDatabaseCount('teacher_applications', 1);
    }

    public function test_anti_duplication_guards_block_token_replay_and_duplicate_pending_email_or_phone(): void
    {
        Storage::fake('public');
        Notification::fake();
        Event::fake();

        Setting::create(['teacher_application_status' => 'open']);
        $track = Track::create(['name' => 'مسار الحفظ', 'status' => 'active']);

        $sharedToken = 'idempotency-uuid-55555';

        // 1. Initial valid submission
        $first = $this->postJson(route('teacher.apply'), $this->validPayload([$track->id], [
            'email' => 'unique.teacher@wartil.test',
            'phone' => '+201155667788',
            'submission_token' => $sharedToken,
        ]));
        $first->assertStatus(201);
        $firstId = $first->json('application_id');
        $this->assertDatabaseCount('teacher_applications', 1);

        // 2. Same submission_token replay -> clean 200 idempotent response, NO duplicate row
        $replay = $this->postJson(route('teacher.apply'), $this->validPayload([$track->id], [
            'email' => 'unique.teacher@wartil.test',
            'phone' => '+201155667788',
            'submission_token' => $sharedToken,
        ]));
        $replay->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'already_submitted' => true,
                'application_id' => $firstId,
            ]);
        $this->assertDatabaseCount('teacher_applications', 1);

        // 3. New submission_token with SAME email (uppercase) & different phone -> 422 duplicate guard
        $dupEmail = $this->postJson(route('teacher.apply'), $this->validPayload([$track->id], [
            'email' => 'UNIQUE.TEACHER@WARTIL.TEST',
            'phone' => '+201199998888',
            'submission_token' => 'new-token-email-dup',
        ]));
        $dupEmail->assertStatus(422)
            ->assertJsonPath('status', 'error')
            ->assertJsonValidationErrors(['email']);
        $this->assertDatabaseCount('teacher_applications', 1);

        // 4. New submission_token with different email & SAME phone -> 422 duplicate guard
        $dupPhone = $this->postJson(route('teacher.apply'), $this->validPayload([$track->id], [
            'email' => 'other.teacher@wartil.test',
            'phone' => '+201155667788',
            'submission_token' => 'new-token-phone-dup',
        ]));
        $dupPhone->assertStatus(422)
            ->assertJsonPath('status', 'error')
            ->assertJsonValidationErrors(['email']);
        $this->assertDatabaseCount('teacher_applications', 1);
    }

    public function test_validation_enforces_required_fields_formats_files_and_ranges(): void
    {
        Storage::fake('public');
        Notification::fake();
        Event::fake();

        Setting::create(['teacher_application_status' => 'open']);
        Track::create(['name' => 'مسار الحفظ', 'status' => 'active']);

        // Missing required fields
        $emptyResponse = $this->postJson(route('teacher.apply'), []);
        $emptyResponse->assertStatus(422)
            ->assertJsonValidationErrors([
                'full_name',
                'gender',
                'email',
                'phone',
                'origin_country',
                'residence_location',
                'qualification',
                'tracks',
                'languages',
                'experience_years',
                'work_hours',
                'online_experience',
                'internet_quality',
                'tech_skills',
                'profile_photo',
                'cv_pdf',
            ]);

        // Invalid email, empty tracks/languages, non-PDF CV, out-of-range work_hours
        $invalidResponse = $this->postJson(route('teacher.apply'), [
            'full_name' => 'أحمد',
            'gender' => 'invalid',
            'email' => 'not-an-email',
            'phone' => '123',
            'origin_country' => 'EG',
            'residence_location' => 'مصر',
            'qualification' => 'ليسانس',
            'tracks' => [],
            'languages' => [],
            'experience_years' => 99,
            'work_hours' => 24,
            'online_experience' => 'expert',
            'internet_quality' => 'excellent',
            'tech_skills' => 'advanced',
            'profile_photo' => UploadedFile::fake()->create('fake.txt', 10, 'text/plain'),
            'cv_pdf' => UploadedFile::fake()->create('cv.txt', 10, 'text/plain'),
        ]);

        $invalidResponse->assertStatus(422)
            ->assertJsonValidationErrors([
                'full_name',
                'gender',
                'email',
                'phone',
                'tracks',
                'languages',
                'experience_years',
                'work_hours',
                'profile_photo',
                'cv_pdf',
            ]);

        $this->assertDatabaseCount('teacher_applications', 0);
    }

    public function test_rate_limiter_blocks_excessive_submissions_from_same_ip(): void
    {
        Storage::fake('public');
        Notification::fake();
        Event::fake();

        Setting::create(['teacher_application_status' => 'open']);
        $track = Track::create(['name' => 'مسار الحفظ', 'status' => 'active']);

        $key = 'teacher-application-submit:127.0.0.1';
        for ($i = 0; $i < 5; $i++) {
            RateLimiter::hit($key, 600);
        }

        $response = $this->postJson(route('teacher.apply'), $this->validPayload([$track->id], [
            'email' => 'throttled@wartil.test',
            'phone' => '+201077889900',
        ]));

        $response->assertStatus(429)
            ->assertJson([
                'status' => 'error',
            ])
            ->assertJsonStructure(['status', 'message', 'retry_after']);

        $this->assertDatabaseCount('teacher_applications', 0);
    }
}

