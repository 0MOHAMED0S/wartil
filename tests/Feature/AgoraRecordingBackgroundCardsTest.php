<?php

namespace Tests\Feature;

use App\Models\CallSession;
use App\Models\RecitationSession;
use App\Models\SlotBooking;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Teacher_application;
use App\Models\TeacherSlot;
use App\Models\User;
use App\Services\Agora\RecordingCardGenerator;
use App\Services\AgoraService;
use App\Services\ApnsVoipService;
use App\Services\PrivateCallLifecycleService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class AgoraRecordingBackgroundCardsTest extends TestCase
{
    private const TEST_APP_ID = '0123456789abcdef0123456789abcdef';

    private const TEST_APP_CERT = 'fedcba9876543210fedcba9876543210';

    private const RECORDING_BASE = 'https://api.agora.io/v1/apps/0123456789abcdef0123456789abcdef/cloud_recording';

    private static ?string $cachedPasswordHash = null;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        Carbon::setTestNow();
        Storage::fake('public');

        config([
            'app.url' => 'https://wartil.com',
            'services.agora.app_id' => self::TEST_APP_ID,
            'services.agora.app_certificate' => self::TEST_APP_CERT,
            'services.agora.customer_id' => 'cust_bg_id',
            'services.agora.customer_certificate' => 'cust_bg_secret',
            'services.agora.storage_vendor' => 11,
            'services.agora.storage_region' => 0,
            'services.agora.storage_bucket' => 'wartil-recordings',
            'services.agora.storage_access_key' => 'r2_key',
            'services.agora.storage_secret_key' => 'r2_secret',
            'services.agora.storage_endpoint' => 'https://r2.example.com',
            'services.agora.public_url' => 'https://media.wartil.com',
        ]);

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

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('country_id')->nullable();
            $table->string('gender')->nullable();
            $table->string('phone')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('teacher_applications', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');
            $table->string('gender')->default('male');
            $table->string('email')->unique();
            $table->string('phone')->nullable();
            $table->string('origin_country')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->string('status')->default('approved');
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
            $table->integer('minutes')->default(0);
            $table->boolean('is_online')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('call_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id');
            $table->foreignId('teacher_id');
            $table->string('channel_name')->unique();
            $table->string('status', 30)->default('initiated');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->integer('duration_minutes')->default(0);
            $table->decimal('teacher_earnings', 10, 2)->default(0);
            $table->string('student_region')->nullable();
            $table->text('agora_resource_id')->nullable();
            $table->string('agora_sid')->nullable();
            $table->text('recording_url')->nullable();
            $table->timestamps();
        });

        Schema::create('teacher_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id');
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');
            $table->boolean('is_booked')->default(true);
            $table->timestamps();
        });

        Schema::create('slot_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('teacher_slot_id');
            $table->string('channel_name')->nullable();
            $table->integer('deducted_minutes')->default(30);
            $table->integer('actual_duration')->nullable();
            $table->string('status')->default('scheduled');
            $table->decimal('teacher_earnings', 10, 2)->default(0);
            $table->timestamp('teacher_joined_at')->nullable();
            $table->timestamp('student_joined_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->text('agora_resource_id')->nullable();
            $table->string('agora_sid')->nullable();
            $table->text('recording_url')->nullable();
            $table->timestamps();
        });

        Schema::create('recitation_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->foreignId('teacher_id');
            $table->string('channel_name')->nullable();
            $table->timestamp('start_at')->nullable();
            $table->timestamp('end_at')->nullable();
            $table->timestamp('actual_started_at')->nullable();
            $table->integer('duration_minutes')->default(45);
            $table->integer('max_participants')->default(20);
            $table->string('status')->default('scheduled');
            $table->boolean('is_recorded')->default(true);
            $table->boolean('is_teacher_joined')->default(false);
            $table->text('agora_resource_id')->nullable();
            $table->string('agora_sid')->nullable();
            $table->text('recording_url')->nullable();
            $table->timestamps();
        });

        Schema::create('session_students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recitation_session_id');
            $table->foreignId('user_id');
            $table->timestamp('joined_at')->nullable();
            $table->timestamp('left_at')->nullable();
            $table->timestamps();
        });
    }

    private function passwordHash(): string
    {
        return self::$cachedPasswordHash ??= bcrypt('password');
    }

    /**
     * Create a solid-colored test image on the faked public disk (jpg, png, or webp).
     */
    private function createTestImageOnPublicDisk(
        string $relativePath,
        int $r,
        int $g,
        int $b,
        string $format = 'jpg',
        int $width = 320,
        int $height = 240
    ): void {
        $img = imagecreatetruecolor($width, $height);
        $color = imagecolorallocate($img, $r, $g, $b);
        imagefilledrectangle($img, 0, 0, $width - 1, $height - 1, $color);

        ob_start();
        match ($format) {
            'png' => imagepng($img),
            'webp' => imagewebp($img, null, 90),
            default => imagejpeg($img, null, 95),
        };
        $binary = ob_get_clean();
        unset($img);

        Storage::disk('public')->put($relativePath, (string) $binary);
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    private function sampleRgb(string $pngFilePath, int $x, int $y): array
    {
        $img = imagecreatefrompng($pngFilePath);
        $this->assertNotFalse($img, "Unable to decode PNG file: {$pngFilePath}");
        $rgb = imagecolorat($img, $x, $y);
        unset($img);

        return [
            ($rgb >> 16) & 0xFF,
            ($rgb >> 8) & 0xFF,
            $rgb & 0xFF,
        ];
    }

    private function urlToPublicRelativePath(string $url): string
    {
        $path = (string) parse_url($url, PHP_URL_PATH);
        $this->assertStringStartsWith('/storage/', $path);

        return ltrim(substr($path, strlen('/storage/')), '/');
    }

    public function test_png_card_generation_visual_integrity_distinct_palettes_and_caching(): void
    {
        Http::fake();
        $generator = new RecordingCardGenerator;

        // 1. Seed a real JPG photo for the teacher (distinct solid terracotta #E07A2F = 224,122,47)
        $this->createTestImageOnPublicDisk('teachers/photos/sheikh_1.jpg', 224, 122, 47, 'jpg', 400, 300);

        $teacherUrl = $generator->generateForTeacher(42, 'teachers/photos/sheikh_1.jpg');
        $studentUrl = $generator->generateForStudent(99, null); // no photo -> fallback silhouette
        $defaultUrl = $generator->generateDefaultCard();

        // All URLs must be public HTTPS .png URLs
        foreach ([$teacherUrl, $studentUrl, $defaultUrl] as $url) {
            $this->assertStringStartsWith('https://wartil.com/storage/recording-cards/', $url);
            $this->assertStringEndsWith('.png', $url);
        }

        // Verify zero external HTTP calls were made
        Http::assertNothingSent();

        // 2. Verify physical PNG files, IMAGETYPE_PNG, and exact 640x720 dimensions
        $teacherRel = $this->urlToPublicRelativePath($teacherUrl);
        $studentRel = $this->urlToPublicRelativePath($studentUrl);
        $defaultRel = $this->urlToPublicRelativePath($defaultUrl);

        Storage::disk('public')->assertExists($teacherRel);
        Storage::disk('public')->assertExists($studentRel);
        Storage::disk('public')->assertExists($defaultRel);

        $teacherPath = Storage::disk('public')->path($teacherRel);
        $studentPath = Storage::disk('public')->path($studentRel);
        $defaultPath = Storage::disk('public')->path($defaultRel);

        foreach ([$teacherPath, $studentPath, $defaultPath] as $filePath) {
            $info = getimagesize($filePath);
            $this->assertIsArray($info);
            $this->assertSame(640, $info[0]);
            $this->assertSame(720, $info[1]);
            $this->assertSame(IMAGETYPE_PNG, $info[2]);
        }

        // 3. Prove Teacher card has Wartil emerald background (#0F2E28 = 15, 46, 40) at all 4 corners
        foreach ([[10, 10], [630, 10], [10, 710], [630, 710]] as [$cx, $cy]) {
            $this->assertSame([15, 46, 40], $this->sampleRgb($teacherPath, $cx, $cy));
        }

        // 4. Prove Student card has distinct deep slate-navy background (#152238 = 21, 34, 56) at all 4 corners
        foreach ([[10, 10], [630, 10], [10, 710], [630, 710]] as [$cx, $cy]) {
            $this->assertSame([21, 34, 56], $this->sampleRgb($studentPath, $cx, $cy));
        }

        // 5. Prove Default card has deep calm slate (#0B121E = 11, 18, 30) at corners
        $this->assertSame([11, 18, 30], $this->sampleRgb($defaultPath, 10, 10));

        // 6. Prove Teacher center pixel matches the uploaded photo (#E07A2F within JPEG tolerance) + ring border (#3FA88C)
        [$tCenterR, $tCenterG, $tCenterB] = $this->sampleRgb($teacherPath, 320, 360);
        $this->assertEqualsWithDelta(224, $tCenterR, 8);
        $this->assertEqualsWithDelta(122, $tCenterG, 8);
        $this->assertEqualsWithDelta(47, $tCenterB, 8);
        $this->assertSame([63, 168, 140], $this->sampleRgb($teacherPath, 320, 238)); // 121.5px from center = inside 4px ring

        // 7. Prove Student fallback card renders centered badge/silhouette (different from outer bg) + student ring (#5C82BA)
        $studentCenter = $this->sampleRgb($studentPath, 320, 330); // head silhouette area
        $this->assertNotSame([21, 34, 56], $studentCenter);
        $this->assertSame([180, 200, 232], $studentCenter); // exact silhouette color #B4C8E8
        $this->assertSame([92, 130, 186], $this->sampleRgb($studentPath, 320, 238)); // inside 4px luminous student ring

        // 8. Prove caching reuses existing PNG without regenerating
        $originalBinary = Storage::disk('public')->get($teacherRel);
        $sentinelTimestamp = time() - 3600;
        touch($teacherPath, $sentinelTimestamp);
        clearstatcache(true, $teacherPath);

        $teacherUrlCached = $generator->generateForTeacher(42, 'teachers/photos/sheikh_1.jpg');
        clearstatcache(true, $teacherPath);

        $this->assertSame($teacherUrl, $teacherUrlCached);
        $this->assertSame($sentinelTimestamp, filemtime($teacherPath));
        $this->assertSame($originalBinary, Storage::disk('public')->get($teacherRel));

        // 9. Prove cache invalidation when teacher updates profile photo (also tests PNG/WebP decoding)
        $this->createTestImageOnPublicDisk('teachers/photos/sheikh_2.webp', 40, 180, 90, 'webp');
        $teacherUrlUpdated = $generator->generateForTeacher(42, 'teachers/photos/sheikh_2.webp');

        $this->assertNotSame($teacherUrl, $teacherUrlUpdated);
        $updatedPath = Storage::disk('public')->path($this->urlToPublicRelativePath($teacherUrlUpdated));
        [$uR, $uG, $uB] = $this->sampleRgb($updatedPath, 320, 360);
        $this->assertEqualsWithDelta(40, $uR, 8);
        $this->assertEqualsWithDelta(180, $uG, 8);
        $this->assertEqualsWithDelta(90, $uB, 8);
    }

    public function test_private_one_to_one_call_sends_50_50_custom_layout_and_background_cards_to_agora(): void
    {
        Event::fake();
        Notification::fake();

        $voipMock = Mockery::mock(ApnsVoipService::class);
        $voipMock->shouldReceive('sendIncomingCallPush')->andReturnNull();
        $voipMock->shouldReceive('generateCallUuid')->andReturn('11111111-2222-5333-8444-555555555555');
        $this->app->instance(ApnsVoipService::class, $voipMock);

        $this->createTestImageOnPublicDisk('teachers/photos/t_call.png', 200, 100, 50, 'png');
        $this->createTestImageOnPublicDisk('students/photos/s_call.jpg', 50, 140, 220, 'jpg');

        $studentUser = User::create([
            'name' => 'طالب مكالمة',
            'email' => 'stu.call@wartil.test',
            'role' => 'student',
            'password' => $this->passwordHash(),
        ]);
        Student::create([
            'user_id' => $studentUser->id,
            'profile_photo_path' => 'students/photos/s_call.jpg',
        ]);

        $teacherUser = User::create([
            'name' => 'معلم مكالمة',
            'email' => 'tch.call@wartil.test',
            'role' => 'teacher',
            'password' => $this->passwordHash(),
        ]);
        $app = Teacher_application::create([
            'full_name' => 'معلم مكالمة',
            'email' => $teacherUser->email,
            'profile_photo_path' => 'teachers/photos/old_app.jpg',
            'status' => 'approved',
        ]);
        $teacher = Teacher::create([
            'user_id' => $teacherUser->id,
            'teacher_application_id' => $app->id,
            'profile_photo_path' => 'teachers/photos/t_call.png',
            'is_online' => true,
        ]);

        $call = CallSession::create([
            'student_id' => $studentUser->id,
            'teacher_id' => $teacher->id,
            'channel_name' => 'private_call_bg_1',
            'status' => 'initiated',
        ]);

        $capturedStartPayload = null;
        Http::fake([
            self::RECORDING_BASE.'/acquire' => Http::response(['resourceId' => 'res_call_bg_1'], 200),
            self::RECORDING_BASE.'/resourceid/res_call_bg_1/mode/mix/start' => function ($request) use (&$capturedStartPayload) {
                $capturedStartPayload = $request->data();

                return Http::response(['sid' => 'sid_call_bg_1'], 200);
            },
        ]);

        /** @var PrivateCallLifecycleService $lifecycle */
        $lifecycle = app(PrivateCallLifecycleService::class);
        $lifecycle->notifyAndStartRecording(
            $call->id,
            $teacher->id,
            $teacherUser,
            $studentUser->name,
            ['call_id' => $call->id, 'student_id' => $studentUser->id],
            $call->channel_name
        );

        $this->assertNotNull($capturedStartPayload, 'Agora /mode/mix/start was not called.');
        $this->assertSame('sid_call_bg_1', $call->fresh()->agora_sid);

        $tc = $capturedStartPayload['clientRequest']['recordingConfig']['transcodingConfig'];

        $this->assertSame(1280, $tc['width']);
        $this->assertSame(720, $tc['height']);
        $this->assertSame(15, $tc['fps']);
        $this->assertSame(800, $tc['bitrate']);
        $this->assertSame(3, $tc['mixedVideoLayout']);
        $this->assertSame('#0B121E', $tc['backgroundColor']);
        $this->assertStringStartsWith('https://wartil.com/storage/recording-cards/default_card.png', $tc['defaultUserBackgroundImage']);

        // Verify exact 50/50 side-by-side layoutConfig with exact string UIDs
        $this->assertCount(2, $tc['layoutConfig']);
        $this->assertSame([
            'uid' => (string) $teacherUser->id,
            'x_axis' => 0.0,
            'y_axis' => 0.0,
            'width' => 0.5,
            'height' => 1.0,
            'alpha' => 1.0,
            'render_mode' => 0,
        ], $tc['layoutConfig'][0]);
        $this->assertSame([
            'uid' => (string) $studentUser->id,
            'x_axis' => 0.5,
            'y_axis' => 0.0,
            'width' => 0.5,
            'height' => 1.0,
            'alpha' => 1.0,
            'render_mode' => 0,
        ], $tc['layoutConfig'][1]);

        // Verify exact per-UID backgroundConfig with PNG HTTPS URLs and render_mode: 0
        $this->assertCount(2, $tc['backgroundConfig']);
        $this->assertSame((string) $teacherUser->id, $tc['backgroundConfig'][0]['uid']);
        $this->assertSame(0, $tc['backgroundConfig'][0]['render_mode']);
        $this->assertStringContainsString("/recording-cards/teacher_{$teacherUser->id}_", $tc['backgroundConfig'][0]['image_url']);
        $this->assertStringEndsWith('.png', $tc['backgroundConfig'][0]['image_url']);

        $this->assertSame((string) $studentUser->id, $tc['backgroundConfig'][1]['uid']);
        $this->assertSame(0, $tc['backgroundConfig'][1]['render_mode']);
        $this->assertStringContainsString("/recording-cards/student_{$studentUser->id}_", $tc['backgroundConfig'][1]['image_url']);
        $this->assertStringEndsWith('.png', $tc['backgroundConfig'][1]['image_url']);
    }

    public function test_booked_slot_and_group_maqra_sessions_send_correct_agora_layouts(): void
    {
        Event::fake();
        Notification::fake();
        Carbon::setTestNow(Carbon::parse('2026-12-30 14:00:00'));

        $studentUser = User::create([
            'name' => 'طالب حجز',
            'email' => 'stu.book@wartil.test',
            'role' => 'student',
            'password' => $this->passwordHash(),
        ]);
        Student::create(['user_id' => $studentUser->id]);

        $teacherUser = User::create([
            'name' => 'معلم حجز',
            'email' => 'tch.book@wartil.test',
            'role' => 'teacher',
            'password' => $this->passwordHash(),
        ]);
        $teacher = Teacher::create([
            'user_id' => $teacherUser->id,
            'is_online' => true,
        ]);

        // 1. 1-on-1 Booked Slot -> mixedVideoLayout: 3 + 50/50 split + 2 backgroundConfig items
        $slot = TeacherSlot::create([
            'teacher_id' => $teacher->id,
            'date' => '2026-12-30',
            'start_time' => '14:00:00',
            'end_time' => '14:30:00',
            'is_booked' => true,
        ]);
        $booking = SlotBooking::create([
            'user_id' => $studentUser->id,
            'teacher_slot_id' => $slot->id,
            'channel_name' => 'booked_bg_channel_1',
            'status' => 'scheduled',
        ]);

        // 2. Group Maqra Session -> mixedVideoLayout: 1 (Best Fit) + teacher backgroundConfig + defaultUserBackgroundImage
        $maqra = RecitationSession::create([
            'title' => 'مقرأة سورة الكهف',
            'teacher_id' => $teacher->id,
            'channel_name' => 'maqra_bg_channel_1',
            'start_at' => Carbon::now()->subMinutes(2),
            'end_at' => Carbon::now()->addMinutes(40),
            'status' => 'scheduled',
            'is_recorded' => true,
        ]);

        $capturedBookingTc = null;
        $capturedMaqraTc = null;

        Http::fake([
            self::RECORDING_BASE.'/acquire' => function ($request) {
                $cname = $request->data()['cname'] ?? '';

                return Http::response([
                    'resourceId' => $cname === 'booked_bg_channel_1' ? 'res_book_bg' : 'res_maqra_bg',
                ], 200);
            },
            self::RECORDING_BASE.'/resourceid/res_book_bg/mode/mix/start' => function ($request) use (&$capturedBookingTc) {
                $capturedBookingTc = $request->data()['clientRequest']['recordingConfig']['transcodingConfig'];

                return Http::response(['sid' => 'sid_book_bg'], 200);
            },
            self::RECORDING_BASE.'/resourceid/res_maqra_bg/mode/mix/start' => function ($request) use (&$capturedMaqraTc) {
                $capturedMaqraTc = $request->data()['clientRequest']['recordingConfig']['transcodingConfig'];

                return Http::response(['sid' => 'sid_maqra_bg'], 200);
            },
        ]);

        Sanctum::actingAs($teacherUser);

        // Start Booked Slot
        $this->postJson('/api/teacher/bookings/start', ['call_session_id' => $booking->id])
            ->assertOk()
            ->assertJsonPath('status', true);

        $this->assertNotNull($capturedBookingTc);
        $this->assertSame(3, $capturedBookingTc['mixedVideoLayout']);
        $this->assertCount(2, $capturedBookingTc['layoutConfig']);
        $this->assertSame((string) $teacherUser->id, $capturedBookingTc['layoutConfig'][0]['uid']);
        $this->assertSame((string) $studentUser->id, $capturedBookingTc['layoutConfig'][1]['uid']);
        $this->assertCount(2, $capturedBookingTc['backgroundConfig']);
        $this->assertStringEndsWith('.png', $capturedBookingTc['defaultUserBackgroundImage']);

        // Start Maqra Group Session
        $this->postJson("/api/teacher/sessions/{$maqra->id}/start")
            ->assertOk()
            ->assertJsonPath('status', true);

        $this->assertNotNull($capturedMaqraTc);
        $this->assertSame(1, $capturedMaqraTc['mixedVideoLayout']);
        $this->assertArrayNotHasKey('layoutConfig', $capturedMaqraTc);
        $this->assertStringEndsWith('.png', $capturedMaqraTc['defaultUserBackgroundImage']);
        $this->assertCount(1, $capturedMaqraTc['backgroundConfig']);
        $this->assertSame((string) $teacherUser->id, $capturedMaqraTc['backgroundConfig'][0]['uid']);
        $this->assertSame(0, $capturedMaqraTc['backgroundConfig'][0]['render_mode']);
        $this->assertStringEndsWith('.png', $capturedMaqraTc['backgroundConfig'][0]['image_url']);

        Carbon::setTestNow();
    }

    public function test_graceful_degradation_for_missing_corrupt_untrusted_photos_and_generator_failure(): void
    {
        // 1. Corrupt photo bytes + missing photo path + untrusted external URL + path traversal
        Storage::disk('public')->put('teachers/photos/corrupt.jpg', 'NOT_A_VALID_JPEG_BINARY_DATA');

        $generator = new RecordingCardGenerator;

        $corruptUrl = $generator->generateForTeacher(7, 'teachers/photos/corrupt.jpg');
        $missingUrl = $generator->generateForStudent(8, 'students/photos/missing_404.png');
        $externalUrl = $generator->generateForStudent(9, 'https://untrusted.example.com/evil.jpg');
        $traversalUrl = $generator->generateForStudent(10, '../../.env');

        foreach ([$corruptUrl, $missingUrl, $externalUrl, $traversalUrl] as $url) {
            $rel = $this->urlToPublicRelativePath($url);
            Storage::disk('public')->assertExists($rel);
            $info = getimagesize(Storage::disk('public')->path($rel));
            $this->assertSame(640, $info[0]);
            $this->assertSame(720, $info[1]);
            $this->assertSame(IMAGETYPE_PNG, $info[2]);
        }

        // 2. Production HTTPS safeguard: never emit http://localhost when APP_ENV=production
        config(['app.url' => 'http://localhost', 'app.env' => 'production']);
        $this->app->detectEnvironment(fn () => 'production');
        $prodUrl = $generator->toPublicHttpsUrl('recording-cards/default_card.png');
        $this->assertStringStartsWith('https://wartil.com/storage/recording-cards/default_card.png', $prodUrl);
        $this->assertStringNotContainsString('http://localhost', $prodUrl);

        // 3. Catastrophic RecordingCardGenerator exception MUST NOT block Agora recording start()
        $failingGenerator = Mockery::mock(RecordingCardGenerator::class);
        $failingGenerator->shouldReceive('generateDefaultCard')
            ->once()
            ->andThrow(new RuntimeException('Simulated GD / disk permission error'));

        Log::shouldReceive('warning')
            ->once()
            ->withArgs(fn (string $msg) => str_contains($msg, 'Agora recording background card generation failed'));

        $capturedFallbackTc = null;
        Http::fake([
            self::RECORDING_BASE.'/resourceid/res_fault_1/mode/mix/start' => function ($request) use (&$capturedFallbackTc) {
                $capturedFallbackTc = $request->data()['clientRequest']['recordingConfig']['transcodingConfig'];

                return Http::response(['sid' => 'sid_fault_1'], 200);
            },
        ]);

        $agora = new AgoraService($failingGenerator);
        $sid = $agora->start('res_fault_1', 'fault_resilient_channel', 'valid_token', AgoraService::recorderUid(), [
            'mode' => 'one_to_one',
            'teacher_uid' => 101,
            'student_uid' => 202,
        ]);

        $this->assertSame('sid_fault_1', $sid);
        $this->assertNotNull($capturedFallbackTc);
        $this->assertSame(1280, $capturedFallbackTc['width']);
        $this->assertSame(720, $capturedFallbackTc['height']);
        $this->assertSame(3, $capturedFallbackTc['mixedVideoLayout']);
        $this->assertArrayNotHasKey('backgroundConfig', $capturedFallbackTc);
    }
}

