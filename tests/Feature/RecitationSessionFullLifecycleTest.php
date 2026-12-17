<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\RecitationSession;
use App\Models\Session_student;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TeacherReport;
use App\Models\User;
use App\Services\AgoraService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RecitationSessionFullLifecycleTest extends TestCase
{
    private const TEST_APP_ID = '970ca35de60c44645bbae8a215061b33';

    private const TEST_APP_CERT = '5cfd2fd1755d40ecb72977518be15d3b';

    private const TEST_CUSTOMER_ID = 'agora_recitation_cid';

    private const TEST_CUSTOMER_SECRET = 'agora_recitation_csec';

    private const TEST_R2_BUCKET = 'wartil-recordings-prod';

    private const TEST_R2_ACCESS_KEY = 'r2_access_key_recitation';

    private const TEST_R2_SECRET_KEY = 'r2_secret_key_recitation';

    private const TEST_R2_ENDPOINT = 'https://acct123.r2.cloudflarestorage.com';

    private const TEST_R2_PUBLIC_URL = 'https://pub-r2.wartil.com';

    protected function setUp(): void
    {
        parent::setUp();

        $this->configureInMemorySqlite();
        $this->createSchema();
        $this->configureAgoraAndR2();

        Cache::flush();
        Event::fake();
        Notification::fake();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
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

    private function configureAgoraAndR2(): void
    {
        Config::set('services.agora', [
            'app_id' => self::TEST_APP_ID,
            'app_certificate' => self::TEST_APP_CERT,
            'customer_id' => self::TEST_CUSTOMER_ID,
            'customer_certificate' => self::TEST_CUSTOMER_SECRET,
            'recorder_uid' => AgoraService::RECORDER_UID,
            'timeout' => 15,
            'storage_vendor' => 11,
            'storage_region' => 0,
            'storage_bucket' => self::TEST_R2_BUCKET,
            'storage_access_key' => self::TEST_R2_ACCESS_KEY,
            'storage_secret_key' => self::TEST_R2_SECRET_KEY,
            'storage_endpoint' => self::TEST_R2_ENDPOINT,
            'public_url' => self::TEST_R2_PUBLIC_URL,
        ]);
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

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('tracks', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('teacher_applications', function (Blueprint $table) {
            $table->id();
            $table->string('full_name')->nullable();
            $table->string('email')->nullable();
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
            $table->boolean('is_online')->default(true);
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 2);
            $table->timestamps();
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('country_id')->nullable();
            $table->string('phone')->nullable();
            $table->string('address')->nullable();
            $table->string('qualification')->nullable();
            $table->string('professional_status')->nullable();
            $table->string('gender')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('reading_level')->nullable();
            $table->string('preferred_teacher_language')->nullable();
            $table->string('reading_track')->nullable();
            $table->string('memorized_amount')->nullable();
            $table->string('plan_name')->nullable();
            $table->string('reading_type')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('recitation_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedBigInteger('teacher_id');
            $table->unsignedBigInteger('created_by');
            $table->string('channel_name')->nullable()->unique();
            $table->dateTime('start_at')->nullable();
            $table->dateTime('end_at')->nullable();
            $table->integer('duration_minutes')->default(0);
            $table->integer('max_participants')->default(100);
            $table->string('status')->default('scheduled');
            $table->timestamp('actual_started_at')->nullable();
            $table->boolean('is_teacher_joined')->default(false);
            $table->boolean('is_recorded')->default(true);
            $table->text('agora_resource_id')->nullable();
            $table->string('agora_sid')->nullable();
            $table->text('recording_url')->nullable();
            $table->timestamps();
        });

        Schema::create('session_students', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('recitation_session_id');
            $table->unsignedBigInteger('user_id');
            $table->timestamp('joined_at')->nullable();
            $table->timestamp('left_at')->nullable();
            $table->timestamps();
        });

        Schema::create('teacher_reports', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('teacher_id');
            $table->unsignedBigInteger('student_id');
            $table->text('report');
            $table->string('attendance_status')->nullable();
            $table->string('reception_level')->nullable();
            $table->text('notes')->nullable();
            $table->text('session_content')->nullable();
            $table->unsignedBigInteger('reportable_id')->nullable();
            $table->string('reportable_type')->nullable();
            $table->timestamps();
        });

        Schema::create('ratings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('teacher_id');
            $table->integer('rating');
            $table->text('comment')->nullable();
            $table->unsignedBigInteger('rateable_id');
            $table->string('rateable_type');
            $table->timestamps();
        });

        Schema::create('call_sessions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('teacher_id');
            $table->string('channel_name')->nullable();
            $table->string('status')->default('ended');
            $table->timestamps();
        });

        Schema::create('slot_bookings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('teacher_slot_id');
            $table->string('status')->default('completed');
            $table->timestamps();
        });
    }

    private function createUser(string $role, string $name, string $email): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('password123'),
            'role' => $role,
            'privacy_agree' => true,
        ]);
    }

    private function createTeacherWithUser(string $name, string $email, ?string $photo = 'teachers/sheikh.jpg'): array
    {
        $user = $this->createUser('teacher', $name, $email);
        $teacher = Teacher::create([
            'user_id' => $user->id,
            'profile_photo_path' => $photo,
            'is_online' => true,
        ]);

        return [$user, $teacher];
    }

    private function createStudentWithProfile(string $name, string $email, ?string $photo = 'students/avatar.jpg'): array
    {
        $user = $this->createUser('student', $name, $email);
        $student = Student::create([
            'user_id' => $user->id,
            'profile_photo_path' => $photo,
        ]);

        return [$user, $student];
    }

    public function test_scenario_1_admin_dashboard_crud_validation_soft_deleted_teachers_and_live_protection(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-20 10:00:00'));

        $admin = $this->createUser('admin', 'مدير النظام', 'admin@wartil.test');
        [$studentUser] = $this->createStudentWithProfile('طالب عادي', 'student1@wartil.test');
        [$teacherUser1, $teacher1] = $this->createTeacherWithUser('الشيخ أحمد', 't1@wartil.test');
        [$teacherUser2, $teacher2] = $this->createTeacherWithUser('الشيخ محمود', 't2@wartil.test');
        [$deletedTeacherUser, $deletedTeacher] = $this->createTeacherWithUser('معلم محذوف سابقاً', 'deleted_t@wartil.test');

        // Historical session belonging to a soft-deleted teacher must NOT crash dashboard.sessions
        RecitationSession::create([
            'title' => 'جلسة تاريخية لمعلم محذوف',
            'teacher_id' => $deletedTeacher->id,
            'created_by' => $admin->id,
            'channel_name' => 'recitation_hist_001',
            'start_at' => now()->subDays(2),
            'end_at' => now()->subDays(2)->addHour(),
            'duration_minutes' => 60,
            'max_participants' => 20,
            'status' => 'ended',
            'is_recorded' => true,
        ]);
        $deletedTeacher->delete();

        // Auth/Role middleware protection
        $this->get('/admin/recitations/create')->assertRedirect(route('admin.login'));
        $this->actingAs($studentUser)->get('/admin/recitations/create')->assertStatus(403);

        // Admin loads dashboard.sessions cleanly (200)
        $this->actingAs($admin)
            ->get('/admin/recitations/create')
            ->assertStatus(200)
            ->assertViewIs('dashboard.sessions')
            ->assertSee('جلسة تاريخية لمعلم محذوف')
            ->assertSee('معلم محذوف سابقاً')
            ->assertSee('name="is_recorded"', false);

        // Validation rejects end_at <= start_at and max_participants < 1
        $this->actingAs($admin)
            ->post('/admin/recitations', [
                'title' => 'جلسة غير صالحة',
                'teacher_id' => $teacher1->id,
                'start_at' => '2026-12-21 15:00:00',
                'end_at' => '2026-12-21 14:00:00',
                'max_participants' => 0,
            ])
            ->assertSessionHasErrors(['end_at', 'max_participants']);

        // Store recorded session (is_recorded = 1)
        $this->actingAs($admin)
            ->post('/admin/recitations', [
                'title' => 'مقرأة سورة البقرة',
                'teacher_id' => $teacher1->id,
                'start_at' => '2026-12-21 14:00:00',
                'end_at' => '2026-12-21 15:30:00',
                'max_participants' => 25,
                'is_recorded' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $recordedSession = RecitationSession::where('title', 'مقرأة سورة البقرة')->firstOrFail();
        $this->assertSame(90, $recordedSession->duration_minutes);
        $this->assertSame('scheduled', $recordedSession->status);
        $this->assertSame(1, $recordedSession->is_recorded);
        $this->assertSame($admin->id, (int) $recordedSession->created_by);
        $this->assertTrue(AgoraService::isValidChannelName($recordedSession->channel_name));
        $this->assertStringStartsWith('recitation_', $recordedSession->channel_name);

        // Store unrecorded session (is_recorded = 0)
        $this->actingAs($admin)
            ->post('/admin/recitations', [
                'title' => 'جلسة بدون تسجيل',
                'teacher_id' => $teacher1->id,
                'start_at' => '2026-12-21 16:00:00',
                'end_at' => '2026-12-21 16:45:00',
                'max_participants' => 15,
                'is_recorded' => '0',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $unrecordedSession = RecitationSession::where('title', 'جلسة بدون تسجيل')->firstOrFail();
        $this->assertSame(0, $unrecordedSession->is_recorded);
        $this->assertSame(45, $unrecordedSession->duration_minutes);

        // Update scheduled session recalculates duration & updates is_recorded
        $this->actingAs($admin)
            ->put("/admin/recitations/{$recordedSession->id}", [
                'title' => 'مقرأة سورة آل عمران',
                'teacher_id' => $teacher2->id,
                'start_at' => '2026-12-21 14:00:00',
                'end_at' => '2026-12-21 16:00:00',
                'max_participants' => 30,
                'is_recorded' => '0',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $recordedSession->refresh();
        $this->assertSame('مقرأة سورة آل عمران', $recordedSession->title);
        $this->assertSame($teacher2->id, (int) $recordedSession->teacher_id);
        $this->assertSame(120, $recordedSession->duration_minutes);
        $this->assertSame(30, $recordedSession->max_participants);
        $this->assertSame(0, $recordedSession->is_recorded);

        // Live session protection: cannot reassign teacher or delete while live
        $recordedSession->update(['status' => 'live']);

        $this->actingAs($admin)
            ->put("/admin/recitations/{$recordedSession->id}", [
                'title' => 'تغيير المعلم أثناء اللايف',
                'teacher_id' => $teacher1->id,
                'start_at' => '2026-12-21 14:00:00',
                'end_at' => '2026-12-21 16:00:00',
                'max_participants' => 30,
            ])
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertSame($teacher2->id, (int) $recordedSession->fresh()->teacher_id);

        $this->actingAs($admin)
            ->delete("/admin/recitations/{$recordedSession->id}")
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertDatabaseHas('recitation_sessions', ['id' => $recordedSession->id]);

        // Deleting a non-live session succeeds cleanly
        $this->actingAs($admin)
            ->delete("/admin/recitations/{$unrecordedSession->id}")
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('recitation_sessions', ['id' => $unrecordedSession->id]);
    }

    public function test_scenario_2_teacher_start_agora_v007_r2_recording_rejoin_unrecorded_and_auth(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-20 12:00:00'));

        $admin = $this->createUser('admin', 'Admin', 'admin2@wartil.test');
        [$teacherUser, $teacher] = $this->createTeacherWithUser('الشيخ عمر', 'omar@wartil.test');
        [$otherTeacherUser, $otherTeacher] = $this->createTeacherWithUser('معلم آخر', 'other@wartil.test');
        [$deletedTeacherUser, $deletedTeacher] = $this->createTeacherWithUser('معلم محذوف', 'del2@wartil.test');
        $noProfileTeacherUser = $this->createUser('teacher', 'بدون ملف', 'noprofile@wartil.test');

        $longResourceId = 'res_'.str_repeat('a9B8c7D6e5', 33); // 334 chars (>255)
        $expectedSid = 'sid_maqraa_live_001';

        $recordedSession = RecitationSession::create([
            'title' => 'مقرأة التلاوة المسجلة',
            'teacher_id' => $teacher->id,
            'created_by' => $admin->id,
            'channel_name' => 'recitation_live_001',
            'start_at' => now(),
            'end_at' => now()->addHour(),
            'duration_minutes' => 60,
            'max_participants' => 10,
            'status' => 'scheduled',
            'is_recorded' => true,
        ]);

        $unrecordedSession = RecitationSession::create([
            'title' => 'مقرأة غير مسجلة',
            'teacher_id' => $teacher->id,
            'created_by' => $admin->id,
            'channel_name' => 'recitation_unrec_002',
            'start_at' => now()->addMinutes(5),
            'end_at' => now()->addHours(2),
            'duration_minutes' => 115,
            'max_participants' => 10,
            'status' => 'scheduled',
            'is_recorded' => false,
        ]);

        $legacyBadChannelSession = RecitationSession::create([
            'title' => 'مقرأة بدون قناة صالحة',
            'teacher_id' => $teacher->id,
            'created_by' => $admin->id,
            'channel_name' => null,
            'start_at' => now(),
            'end_at' => now()->addHour(),
            'duration_minutes' => 60,
            'max_participants' => 10,
            'status' => 'scheduled',
            'is_recorded' => false,
        ]);

        $endedSession = RecitationSession::create([
            'title' => 'مقرأة منتهية',
            'teacher_id' => $teacher->id,
            'created_by' => $admin->id,
            'channel_name' => 'recitation_ended_003',
            'start_at' => now()->subHours(2),
            'end_at' => now()->subHour(),
            'duration_minutes' => 60,
            'max_participants' => 10,
            'status' => 'ended',
            'is_recorded' => true,
        ]);

        $deletedTeacherSession = RecitationSession::create([
            'title' => 'مقرأة لمعلم محذوف',
            'teacher_id' => $deletedTeacher->id,
            'created_by' => $admin->id,
            'channel_name' => 'recitation_del_004',
            'start_at' => now(),
            'end_at' => now()->addHour(),
            'duration_minutes' => 60,
            'max_participants' => 10,
            'status' => 'scheduled',
            'is_recorded' => false,
        ]);
        $deletedTeacher->delete();

        // Teacher sessions listing + 404 when no teacher profile
        Sanctum::actingAs($noProfileTeacherUser);
        $this->getJson('/api/teacher/sessions/my-sessions')->assertStatus(404);

        Sanctum::actingAs($teacherUser);
        $mySessionsRes = $this->getJson('/api/teacher/sessions/my-sessions');
        $mySessionsRes->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonCount(4, 'data.data');

        // Flutter contract check: is_recorded and is_teacher_joined MUST serialize as int (0/1), never bool
        $mySessionsById = collect($mySessionsRes->json('data.data'))->keyBy('id');
        $this->assertSame(1, $mySessionsById[$recordedSession->id]['is_recorded']);
        $this->assertSame(0, $mySessionsById[$recordedSession->id]['is_teacher_joined']);
        $this->assertSame(0, $mySessionsById[$unrecordedSession->id]['is_recorded']);
        $this->assertSame(0, $mySessionsById[$unrecordedSession->id]['is_teacher_joined']);

        // Wrong teacher gets 403; soft-deleted teacher gets 403 (never 500); ended session gets 400
        Sanctum::actingAs($otherTeacherUser);
        $this->postJson("/api/teacher/sessions/{$recordedSession->id}/start")
            ->assertStatus(403)
            ->assertJsonPath('status', false);

        Sanctum::actingAs($deletedTeacherUser);
        $this->postJson("/api/teacher/sessions/{$deletedTeacherSession->id}/start")
            ->assertStatus(403)
            ->assertJsonPath('status', false);

        Sanctum::actingAs($teacherUser);
        $this->postJson("/api/teacher/sessions/{$endedSession->id}/start")
            ->assertStatus(400)
            ->assertJsonPath('status', false);

        // Mock Agora acquire + start
        Http::fake([
            'https://api.agora.io/v1/apps/*/cloud_recording/acquire' => Http::response([
                'resourceId' => $longResourceId,
            ], 200),
            'https://api.agora.io/v1/apps/*/cloud_recording/resourceid/*/mode/mix/start' => Http::response([
                'resourceId' => $longResourceId,
                'sid' => $expectedSid,
            ], 200),
        ]);

        // Assigned teacher starts recorded session
        $startRes = $this->postJson("/api/teacher/sessions/{$recordedSession->id}/start");
        $startRes->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.channel_name', 'recitation_live_001')
            ->assertJsonPath('data.app_id', self::TEST_APP_ID)
            ->assertJsonPath('data.uid', $teacherUser->id)
            ->assertJsonPath('data.role', 'host')
            ->assertJsonPath('data.is_recording', true);

        $firstToken = $startRes->json('data.agora_token');
        $this->assertIsString($firstToken);
        $this->assertStringStartsWith('007', $firstToken);

        $recordedSession->refresh();
        $this->assertSame('live', $recordedSession->status);
        $this->assertSame(1, $recordedSession->is_teacher_joined);
        $this->assertNotNull($recordedSession->actual_started_at);

        // Verify live session still serializes is_recorded=1 & is_teacher_joined=1 as int (not bool) in /my-sessions
        $liveListById = collect($this->getJson('/api/teacher/sessions/my-sessions')->json('data.data'))->keyBy('id');
        $this->assertSame(1, $liveListById[$recordedSession->id]['is_recorded']);
        $this->assertSame(1, $liveListById[$recordedSession->id]['is_teacher_joined']);
        $originalStartedAt = $recordedSession->actual_started_at->toDateTimeString();
        $this->assertSame($longResourceId, $recordedSession->agora_resource_id);
        $this->assertSame($expectedSid, $recordedSession->agora_sid);

        // Verify exact Agora acquire & start R2 storageConfig + Basic Auth + recorder UID
        Http::assertSentCount(2);
        Http::assertSent(function (HttpRequest $req) {
            if (! str_contains($req->url(), '/cloud_recording/acquire')) {
                return false;
            }
            $data = $req->data();

            return $req->hasHeader('Authorization')
                && ($data['cname'] ?? null) === 'recitation_live_001'
                && ($data['uid'] ?? null) === (string) AgoraService::RECORDER_UID;
        });
        Http::assertSent(function (HttpRequest $req) {
            if (! str_contains($req->url(), '/mode/mix/start')) {
                return false;
            }
            $storage = $req->data()['clientRequest']['storageConfig'] ?? [];

            return ($storage['vendor'] ?? null) === 11
                && ($storage['bucket'] ?? null) === self::TEST_R2_BUCKET
                && ($storage['accessKey'] ?? null) === self::TEST_R2_ACCESS_KEY
                && ($storage['secretKey'] ?? null) === self::TEST_R2_SECRET_KEY
                && ($storage['extensionParams']['endpoint'] ?? null) === self::TEST_R2_ENDPOINT;
        });

        // Teacher rejoins 10 minutes later while live: preserves actual_started_at & ZERO duplicate recording calls
        Carbon::setTestNow(Carbon::parse('2026-12-20 12:10:00'));

        $rejoinRes = $this->postJson("/api/teacher/sessions/{$recordedSession->id}/start");
        $rejoinRes->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.is_recording', true);
        $this->assertStringStartsWith('007', (string) $rejoinRes->json('data.agora_token'));

        $recordedSession->refresh();
        $this->assertSame($originalStartedAt, $recordedSession->actual_started_at->toDateTimeString());
        Http::assertSentCount(2); // No extra acquire/start calls

        // Unrecorded session starts cleanly with ZERO Agora recording calls
        $unrecRes = $this->postJson("/api/teacher/sessions/{$unrecordedSession->id}/start");
        $unrecRes->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.is_recording', false);
        $this->assertStringStartsWith('007', (string) $unrecRes->json('data.agora_token'));
        Http::assertSentCount(2);

        // Missing channel_name auto-repairs cleanly
        $repairedRes = $this->postJson("/api/teacher/sessions/{$legacyBadChannelSession->id}/start");
        $repairedRes->assertStatus(200)
            ->assertJsonPath('status', true);
        $repairedChannel = $repairedRes->json('data.channel_name');
        $this->assertTrue(AgoraService::isValidChannelName($repairedChannel));
        $this->assertSame($repairedChannel, $legacyBadChannelSession->fresh()->channel_name);
    }

    public function test_scenario_3_student_discovery_join_max_participants_leave_and_rejoin(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-20 14:00:00'));

        $admin = $this->createUser('admin', 'Admin', 'admin3@wartil.test');
        [$teacherUser, $teacher] = $this->createTeacherWithUser('الشيخ يوسف', 'youssef@wartil.test');
        [$deletedTeacherUser, $deletedTeacher] = $this->createTeacherWithUser('معلم محذوف', 'del3@wartil.test');
        [$student1] = $this->createStudentWithProfile('الطالب الأول', 's1@wartil.test');
        [$student2] = $this->createStudentWithProfile('الطالب الثاني', 's2@wartil.test');
        [$student3] = $this->createStudentWithProfile('الطالب الثالث', 's3@wartil.test');

        $liveSession = RecitationSession::create([
            'title' => 'حلقة مباشرة محدودة السعة',
            'teacher_id' => $teacher->id,
            'created_by' => $admin->id,
            'channel_name' => 'recitation_cap_001',
            'start_at' => now()->subMinutes(5),
            'end_at' => now()->addMinutes(55),
            'duration_minutes' => 60,
            'max_participants' => 2,
            'status' => 'live',
            'is_recorded' => true,
        ]);

        $upcomingSoonSession = RecitationSession::create([
            'title' => 'حلقة تبدأ خلال 5 دقائق',
            'teacher_id' => $teacher->id,
            'created_by' => $admin->id,
            'channel_name' => 'recitation_soon_002',
            'start_at' => now()->addMinutes(5),
            'end_at' => now()->addMinutes(65),
            'duration_minutes' => 60,
            'max_participants' => 10,
            'status' => 'scheduled',
            'is_recorded' => true,
        ]);

        $farFutureSession = RecitationSession::create([
            'title' => 'حلقة بعد 3 ساعات',
            'teacher_id' => $teacher->id,
            'created_by' => $admin->id,
            'channel_name' => 'recitation_future_003',
            'start_at' => now()->addHours(3),
            'end_at' => now()->addHours(4),
            'duration_minutes' => 60,
            'max_participants' => 10,
            'status' => 'scheduled',
            'is_recorded' => true,
        ]);

        $expiredLiveSession = RecitationSession::create([
            'title' => 'حلقة منتهية زمنياً',
            'teacher_id' => $teacher->id,
            'created_by' => $admin->id,
            'channel_name' => 'recitation_exp_004',
            'start_at' => now()->subHours(2),
            'end_at' => now()->subMinutes(5),
            'duration_minutes' => 60,
            'max_participants' => 10,
            'status' => 'live',
            'is_recorded' => true,
        ]);

        $endedSession = RecitationSession::create([
            'title' => 'حلقة مغلقة',
            'teacher_id' => $teacher->id,
            'created_by' => $admin->id,
            'channel_name' => 'recitation_done_005',
            'start_at' => now()->subHour(),
            'end_at' => now()->addHour(),
            'duration_minutes' => 60,
            'max_participants' => 10,
            'status' => 'ended',
            'is_recorded' => true,
        ]);

        $softDeletedTeacherSession = RecitationSession::create([
            'title' => 'حلقة لمعلم محذوف ناعماً',
            'teacher_id' => $deletedTeacher->id,
            'created_by' => $admin->id,
            'channel_name' => 'recitation_softdel_006',
            'start_at' => now()->addMinutes(2),
            'end_at' => now()->addHour(),
            'duration_minutes' => 58,
            'max_participants' => 10,
            'status' => 'live',
            'is_recorded' => false,
        ]);
        $deletedTeacher->delete();

        // Student discovery list: accurate is_joinable, excludes expired & ended, handles soft-deleted teacher cleanly
        Sanctum::actingAs($student1);
        $listRes = $this->getJson('/api/student/sessions/available-sessions');
        $listRes->assertStatus(200)
            ->assertJsonPath('status', true);

        $items = collect($listRes->json('data.data'))->keyBy('id');
        $this->assertTrue($items->has($liveSession->id));
        $this->assertTrue($items->has($upcomingSoonSession->id));
        $this->assertTrue($items->has($farFutureSession->id));
        $this->assertTrue($items->has($softDeletedTeacherSession->id));
        $this->assertFalse($items->has($expiredLiveSession->id));
        $this->assertFalse($items->has($endedSession->id));

        $this->assertTrue($items[$liveSession->id]['is_joinable']);
        $this->assertTrue($items[$upcomingSoonSession->id]['is_joinable']);
        $this->assertFalse($items[$farFutureSession->id]['is_joinable']);
        $this->assertSame('معلم', $items[$softDeletedTeacherSession->id]['teacher_name']);

        // Cannot join scheduled (non-live) session -> 403
        $this->postJson("/api/student/sessions/{$upcomingSoonSession->id}/join")
            ->assertStatus(403)
            ->assertJsonPath('status', false);

        // Joining past end_at auto-marks ended & returns 400
        $this->postJson("/api/student/sessions/{$expiredLiveSession->id}/join")
            ->assertStatus(400)
            ->assertJsonPath('status', false);
        $this->assertSame('ended', $expiredLiveSession->fresh()->status);

        // Student #1 joins live session (1/2)
        $join1 = $this->postJson("/api/student/sessions/{$liveSession->id}/join");
        $join1->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.channel_name', 'recitation_cap_001')
            ->assertJsonPath('data.uid', $student1->id)
            ->assertJsonPath('data.teacher_name', 'الشيخ يوسف')
            ->assertJsonPath('data.max_minutes_allowed', 60)
            ->assertJsonPath('data.is_recording', true);
        $this->assertStringStartsWith('007', (string) $join1->json('data.agora_token'));

        $s1InitialJoinedAt = Session_student::where('recitation_session_id', $liveSession->id)
            ->where('user_id', $student1->id)
            ->firstOrFail()
            ->joined_at
            ->toDateTimeString();

        // Student #2 joins live session (2/2)
        Sanctum::actingAs($student2);
        $join2 = $this->postJson("/api/student/sessions/{$liveSession->id}/join");
        $join2->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.channel_name', 'recitation_cap_001')
            ->assertJsonPath('data.uid', $student2->id);
        $this->assertStringStartsWith('007', (string) $join2->json('data.agora_token'));

        // Student #3 is blocked cleanly because max_participants = 2 is full (no attendance created)
        Sanctum::actingAs($student3);
        $this->postJson("/api/student/sessions/{$liveSession->id}/join")
            ->assertStatus(400)
            ->assertJsonPath('status', false);
        $this->assertDatabaseMissing('session_students', [
            'recitation_session_id' => $liveSession->id,
            'user_id' => $student3->id,
        ]);

        // Student #1 reconnects 4 minutes later while already active -> ALLOWED & preserves original joined_at
        Carbon::setTestNow(Carbon::parse('2026-12-20 14:04:00'));
        Sanctum::actingAs($student1);
        $this->postJson("/api/student/sessions/{$liveSession->id}/join")
            ->assertStatus(200)
            ->assertJsonPath('status', true);
        $this->assertSame(
            $s1InitialJoinedAt,
            Session_student::where('recitation_session_id', $liveSession->id)
                ->where('user_id', $student1->id)
                ->firstOrFail()
                ->joined_at
                ->toDateTimeString()
        );

        // Student #1 leaves 10 minutes after initial join -> duration_minutes = 10
        Carbon::setTestNow(Carbon::parse('2026-12-20 14:10:00'));
        $this->postJson("/api/student/sessions/{$liveSession->id}/leave")
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.duration_minutes', 10);

        // Leaving again with no active attendance returns 404
        $this->postJson("/api/student/sessions/{$liveSession->id}/leave")
            ->assertStatus(404)
            ->assertJsonPath('status', false);

        // Student #1 rejoins after leaving -> succeeds (200) and clears left_at
        Carbon::setTestNow(Carbon::parse('2026-12-20 14:12:00'));
        $this->postJson("/api/student/sessions/{$liveSession->id}/join")
            ->assertStatus(200)
            ->assertJsonPath('status', true);
        $this->assertNull(
            Session_student::where('recitation_session_id', $liveSession->id)
                ->where('user_id', $student1->id)
                ->firstOrFail()
                ->left_at
        );
    }

    public function test_scenario_4_teacher_end_attendance_r2_string_and_array_filelist_idempotency_and_resilience(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-20 15:00:00'));

        $admin = $this->createUser('admin', 'Admin', 'admin4@wartil.test');
        [$teacherUser, $teacher] = $this->createTeacherWithUser('الشيخ خالد', 'khaled@wartil.test');
        [$otherTeacherUser] = $this->createTeacherWithUser('معلم غير مصرح', 'other4@wartil.test');
        [$student1] = $this->createStudentWithProfile('طالب حاضر', 's4a@wartil.test');
        [$student2] = $this->createStudentWithProfile('طالب مغادر', 's4b@wartil.test');

        $longResId = 'res_'.str_repeat('Z9y8X7w6V5', 32);

        // Session A: Agora stop returns string fileList
        $sessionA = RecitationSession::create([
            'title' => 'مقرأة نصية التسجيل',
            'teacher_id' => $teacher->id,
            'created_by' => $admin->id,
            'channel_name' => 'recitation_str_a',
            'start_at' => now()->subMinutes(20),
            'end_at' => now()->addMinutes(40),
            'duration_minutes' => 60,
            'max_participants' => 20,
            'status' => 'live',
            'is_recorded' => true,
            'agora_resource_id' => $longResId,
            'agora_sid' => 'sid_str_001',
        ]);

        Session_student::create([
            'recitation_session_id' => $sessionA->id,
            'user_id' => $student1->id,
            'joined_at' => now()->subMinutes(15),
            'left_at' => null, // still active
        ]);
        Session_student::create([
            'recitation_session_id' => $sessionA->id,
            'user_id' => $student2->id,
            'joined_at' => now()->subMinutes(18),
            'left_at' => now()->subMinutes(8), // already left (10 min)
        ]);
        // Soft-delete student2 user to confirm getAttendance stays null-safe
        $student2->delete();

        // Wrong teacher rejected from attendance & endSession (403)
        Sanctum::actingAs($otherTeacherUser);
        $this->getJson("/api/teacher/sessions/{$sessionA->id}/attendance")->assertStatus(403);
        $this->postJson("/api/teacher/sessions/{$sessionA->id}/end")->assertStatus(403);

        // Assigned teacher inspects attendance sheet
        Sanctum::actingAs($teacherUser);
        $attRes = $this->getJson("/api/teacher/sessions/{$sessionA->id}/attendance");
        $attRes->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('session_title', 'مقرأة نصية التسجيل')
            ->assertJsonPath('summary.total_students', 2)
            ->assertJsonPath('summary.active_now', 1);

        // Mock Agora stop returning plain string fileList
        Http::fake([
            'https://api.agora.io/v1/apps/*/cloud_recording/resourceid/*/sid/sid_str_001/mode/mix/stop' => Http::response([
                'serverResponse' => [
                    'fileList' => 'records/sessions/sid_str_001_recitation_str_a.m3u8',
                ],
            ], 200),
            'https://api.agora.io/v1/apps/*/cloud_recording/resourceid/*/sid/sid_arr_002/mode/mix/stop' => Http::response([
                'serverResponse' => [
                    'fileList' => [
                        ['fileName' => 'records/sessions/sid_arr_002_recitation_arr_b.m3u8', 'trackType' => 'audio_and_video'],
                    ],
                ],
            ], 200),
            'https://api.agora.io/v1/apps/*/cloud_recording/acquire' => Http::response(['message' => 'agora error'], 500),
            'https://api.agora.io/v1/apps/*/cloud_recording/resourceid/*/sid/sid_404_003/mode/mix/stop' => Http::response(['message' => 'not found'], 404),
            'https://api.agora.io/v1/apps/*/cloud_recording/resourceid/*/sid/sid_timeout_004/mode/mix/stop' => fn () => throw new ConnectionException('Agora timeout'),
        ]);

        // End Session A (string fileList)
        $endA = $this->postJson("/api/teacher/sessions/{$sessionA->id}/end");
        $endA->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('summary.force_logged_out', 1)
            ->assertJsonPath('summary.recording_url', self::TEST_R2_PUBLIC_URL.'/records/sessions/sid_str_001_recitation_str_a.m3u8');

        $sessionA->refresh();
        $this->assertSame('ended', $sessionA->status);
        $this->assertSame(self::TEST_R2_PUBLIC_URL.'/records/sessions/sid_str_001_recitation_str_a.m3u8', $sessionA->recording_url);
        $this->assertSame(0, Session_student::where('recitation_session_id', $sessionA->id)->whereNull('left_at')->count());
        $this->assertSame(0, DB::transactionLevel());

        // Double endSession is strictly idempotent (400 + ZERO extra Agora stop calls)
        $this->postJson("/api/teacher/sessions/{$sessionA->id}/end")
            ->assertStatus(400)
            ->assertJsonPath('status', false)
            ->assertJsonPath('message', 'الحصة مغلقة مسبقاً.');

        Http::assertSentCount(1);

        // Session B: Agora stop returns array-of-objects fileList
        $sessionB = RecitationSession::create([
            'title' => 'مقرأة مصفوفة التسجيل',
            'teacher_id' => $teacher->id,
            'created_by' => $admin->id,
            'channel_name' => 'recitation_arr_b',
            'start_at' => now()->subMinutes(20),
            'end_at' => now()->addMinutes(40),
            'duration_minutes' => 60,
            'max_participants' => 20,
            'status' => 'live',
            'is_recorded' => true,
            'agora_resource_id' => $longResId,
            'agora_sid' => 'sid_arr_002',
        ]);

        $this->postJson("/api/teacher/sessions/{$sessionB->id}/end")
            ->assertStatus(200)
            ->assertJsonPath('summary.recording_url', self::TEST_R2_PUBLIC_URL.'/records/sessions/sid_arr_002_recitation_arr_b.m3u8');

        // Resilience 1: Agora acquire 500 still allows startSession & endSession cleanly
        $sessionAcquireFail = RecitationSession::create([
            'title' => 'مقرأة فشل Acquire',
            'teacher_id' => $teacher->id,
            'created_by' => $admin->id,
            'channel_name' => 'recitation_fail_acq',
            'start_at' => now(),
            'end_at' => now()->addHour(),
            'duration_minutes' => 60,
            'max_participants' => 20,
            'status' => 'scheduled',
            'is_recorded' => true,
        ]);

        $this->postJson("/api/teacher/sessions/{$sessionAcquireFail->id}/start")
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.is_recording', false);
        $this->postJson("/api/teacher/sessions/{$sessionAcquireFail->id}/end")
            ->assertStatus(200)
            ->assertJsonPath('status', true);

        // Resilience 2: Agora stop 404 still ends session cleanly with fallback R2 URL
        $sessionStop404 = RecitationSession::create([
            'title' => 'مقرأة 404 عند الإيقاف',
            'teacher_id' => $teacher->id,
            'created_by' => $admin->id,
            'channel_name' => 'recitation_stop_404',
            'start_at' => now()->subMinutes(10),
            'end_at' => now()->addMinutes(50),
            'duration_minutes' => 60,
            'max_participants' => 20,
            'status' => 'live',
            'is_recorded' => true,
            'agora_resource_id' => $longResId,
            'agora_sid' => 'sid_404_003',
        ]);

        $this->postJson("/api/teacher/sessions/{$sessionStop404->id}/end")
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('summary.recording_url', self::TEST_R2_PUBLIC_URL.'/records/sessions/sid_404_003_recitation_stop_404.m3u8');

        // Resilience 3: Agora stop ConnectionException timeout still ends session cleanly
        $sessionStopTimeout = RecitationSession::create([
            'title' => 'مقرأة Timeout عند الإيقاف',
            'teacher_id' => $teacher->id,
            'created_by' => $admin->id,
            'channel_name' => 'recitation_stop_to',
            'start_at' => now()->subMinutes(10),
            'end_at' => now()->addMinutes(50),
            'duration_minutes' => 60,
            'max_participants' => 20,
            'status' => 'live',
            'is_recorded' => true,
            'agora_resource_id' => $longResId,
            'agora_sid' => 'sid_timeout_004',
        ]);

        $this->postJson("/api/teacher/sessions/{$sessionStopTimeout->id}/end")
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('summary.recording_url', self::TEST_R2_PUBLIC_URL.'/records/sessions/sid_timeout_004_recitation_stop_to.m3u8');
    }

    public function test_scenario_5_student_history_accurate_polymorphic_is_reported_and_post_session_rating(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-20 18:00:00'));

        $admin = $this->createUser('admin', 'Admin', 'admin5@wartil.test');
        [$teacherUser, $teacher] = $this->createTeacherWithUser('الشيخ طارق', 'tariq@wartil.test', 'teachers/tariq.jpg');
        [$otherTeacherUser, $otherTeacher] = $this->createTeacherWithUser('معلم ثاني', 'other5@wartil.test');
        [$student1, $studentProfile1] = $this->createStudentWithProfile('الطالب زيد', 'zaid@wartil.test', 'students/zaid.jpg');
        [$student2] = $this->createStudentWithProfile('الطالب عمرو', 'amr@wartil.test');

        $sessionA = RecitationSession::create([
            'title' => 'مقرأة الفاتحة والبقرة',
            'teacher_id' => $teacher->id,
            'created_by' => $admin->id,
            'channel_name' => 'recitation_hist_a',
            'start_at' => now()->subHours(5),
            'end_at' => now()->subHours(4),
            'duration_minutes' => 60,
            'max_participants' => 20,
            'status' => 'ended',
            'is_recorded' => true,
            'recording_url' => self::TEST_R2_PUBLIC_URL.'/records/sessions/sid_a_recitation_hist_a.m3u8',
        ]);

        $sessionB = RecitationSession::create([
            'title' => 'مقرأة سورة النساء',
            'teacher_id' => $teacher->id,
            'created_by' => $admin->id,
            'channel_name' => 'recitation_hist_b',
            'start_at' => now()->subHours(3),
            'end_at' => now()->subHours(2),
            'duration_minutes' => 60,
            'max_participants' => 20,
            'status' => 'ended',
            'is_recorded' => true,
            'recording_url' => self::TEST_R2_PUBLIC_URL.'/records/sessions/sid_b_recitation_hist_b.m3u8',
        ]);

        $sessionC = RecitationSession::create([
            'title' => 'مقرأة بدون تقرير للطالب',
            'teacher_id' => $teacher->id,
            'created_by' => $admin->id,
            'channel_name' => 'recitation_hist_c',
            'start_at' => now()->subHours(2),
            'end_at' => now()->subHour(),
            'duration_minutes' => 60,
            'max_participants' => 20,
            'status' => 'ended',
            'is_recorded' => false,
            'recording_url' => null,
        ]);

        // Deliberately insert dummy attendance rows first so session_students.id !== recitation_sessions.id
        $dummyCollisionAttendance = Session_student::create([
            'id' => $sessionC->id, // Exact ID equal to $sessionC->id (collision trap!)
            'recitation_session_id' => $sessionA->id,
            'user_id' => $student2->id,
            'joined_at' => now()->subHours(5),
            'left_at' => now()->subHours(4)->subMinutes(30),
        ]);

        $attendanceA = Session_student::create([
            'id' => 501,
            'recitation_session_id' => $sessionA->id,
            'user_id' => $student1->id,
            'joined_at' => now()->subHours(5),
            'left_at' => now()->subHours(4)->subMinutes(15), // 45 min
        ]);

        $attendanceB = Session_student::create([
            'id' => 502,
            'recitation_session_id' => $sessionB->id,
            'user_id' => $student1->id,
            'joined_at' => now()->subHours(3),
            'left_at' => now()->subHours(2)->subMinutes(30), // 30 min
        ]);

        Session_student::create([
            'id' => 503,
            'recitation_session_id' => $sessionC->id,
            'user_id' => $student1->id,
            'joined_at' => now()->subHours(2),
            'left_at' => now()->subHours(1)->subMinutes(40), // 20 min
        ]);

        // 1. Report on Session A via TeacherReportController (stored as Session_student::class with reportable_id = 501)
        Sanctum::actingAs($teacherUser);
        $this->postJson('/api/teacher/reports', [
            'student_id' => $student1->id,
            'reportable_id' => $attendanceA->id,
            'reportable_type' => 'session',
            'attendance_status' => 'present',
            'reception_level' => 'excellent',
            'notes' => 'تلاوة متقنة وممتازة',
        ])->assertStatus(201);

        // 2. Direct RecitationSession report on Session B for student1
        TeacherReport::create([
            'teacher_id' => $teacher->id,
            'student_id' => $student1->id,
            'reportable_id' => $sessionB->id,
            'reportable_type' => RecitationSession::class,
            'report' => 'تقرير مباشر للجلسة',
            'attendance_status' => 'present',
        ]);

        // 3. Collision traps for Student #2:
        //    (a) Session_student report whose reportable_id == $sessionC->id
        //    (b) RecitationSession report on $sessionC->id belonging to student2 (NOT student1)
        TeacherReport::create([
            'teacher_id' => $teacher->id,
            'student_id' => $student2->id,
            'reportable_id' => $dummyCollisionAttendance->id,
            'reportable_type' => Session_student::class,
            'report' => 'تقرير لطالب آخر معرفه يطابق sessionC',
            'attendance_status' => 'present',
        ]);
        TeacherReport::create([
            'teacher_id' => $teacher->id,
            'student_id' => $student2->id,
            'reportable_id' => $sessionC->id,
            'reportable_type' => RecitationSession::class,
            'report' => 'تقرير جلسة لطالب آخر',
            'attendance_status' => 'present',
        ]);

        // Soft-delete student1's Student profile to verify Student::withTrashed() preserves photo URL
        $studentProfile1->delete();

        Sanctum::actingAs($student1);
        $historyRes = $this->getJson('/api/student/sessions/history');
        $historyRes->assertStatus(200)
            ->assertJsonPath('status', true);

        $rows = collect($historyRes->json('data.data'))->keyBy('id');
        $this->assertCount(3, $rows);

        // Session A: reported via Session_student (id=501), R2 recording URL, 45 min attendance, student image preserved
        $this->assertTrue($rows[$sessionA->id]['is_reported']);
        $this->assertSame(self::TEST_R2_PUBLIC_URL.'/records/sessions/sid_a_recitation_hist_a.m3u8', $rows[$sessionA->id]['recording_url']);
        $this->assertEquals(45, $rows[$sessionA->id]['my_attendance']['duration_minutes']);
        $this->assertStringContainsString('students/zaid.jpg', (string) $rows[$sessionA->id]['student_image_url']);

        // Session B: reported via RecitationSession (id=$sessionB->id), 30 min attendance
        $this->assertTrue($rows[$sessionB->id]['is_reported']);
        $this->assertEquals(30, $rows[$sessionB->id]['my_attendance']['duration_minutes']);

        // Session C: NOT reported for student1 (zero ID collision & zero cross-student leakage!)
        $this->assertFalse($rows[$sessionC->id]['is_reported']);
        $this->assertEquals(20, $rows[$sessionC->id]['my_attendance']['duration_minutes']);

        // Post-session student rating (target_type = 'session')
        // Wrong teacher rejected (403)
        $this->postJson('/api/student/rate-teacher', [
            'teacher_id' => $otherTeacher->id,
            'rating' => 5,
            'comment' => 'معلم خاطئ',
            'target_id' => $attendanceA->id,
            'target_type' => 'session',
        ])->assertStatus(403);

        // Correct teacher succeeds (200)
        $this->postJson('/api/student/rate-teacher', [
            'teacher_id' => $teacher->id,
            'rating' => 5,
            'comment' => 'مقرأة مباركة وشيخ متقن',
            'target_id' => $attendanceA->id,
            'target_type' => 'session',
        ])->assertStatus(200)
            ->assertJsonPath('status', true);

        // Duplicate rating rejected (400)
        $this->postJson('/api/student/rate-teacher', [
            'teacher_id' => $teacher->id,
            'rating' => 4,
            'target_id' => $attendanceA->id,
            'target_type' => 'session',
        ])->assertStatus(400);

        // Teacher retrieves session ratings via TeacherRatingController::index?type=session
        Sanctum::actingAs($teacherUser);
        $this->getJson('/api/teacher/ratings?type=session')
            ->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.summary.average_rating', 5)
            ->assertJsonPath('data.summary.total_reviews', 1)
            ->assertJsonPath('data.summary.breakdown.sessions', 1)
            ->assertJsonPath('data.reviews.data.0.source_type', 'session_student')
            ->assertJsonPath('data.reviews.data.0.source_id', $attendanceA->id);
    }

    public function test_scenario_6_attendance_and_start_session_return_additive_student_identity_photo_and_profile_details(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-20 19:00:00'));

        $admin = $this->createUser('admin', 'Admin', 'admin6@wartil.test');
        [$teacherUser, $teacher] = $this->createTeacherWithUser('الشيخ سلمان', 'salman@wartil.test');

        $egypt = Country::create(['name' => 'مصر', 'code' => 'EG']);
        $saudi = Country::create(['name' => 'السعودية', 'code' => 'SA']);

        $activeUser = $this->createUser('student', 'عبدالله محمد', 'abdullah@wartil.test');
        $activeProfile = Student::create([
            'user_id' => $activeUser->id,
            'country_id' => $egypt->id,
            'phone' => '+201001234567',
            'qualification' => 'بكالوريوس هندسة',
            'professional_status' => 'مهندس',
            'gender' => 'male',
            'profile_photo_path' => 'students/photos/abdullah.jpg',
            'birth_date' => '2000-05-10',
            'reading_level' => 'متقدم',
            'preferred_teacher_language' => 'arabic',
            'reading_track' => 'مسار الحفظ',
            'memorized_amount' => '10 أجزاء',
            'plan_name' => 'خطة الحفظ السريع',
            'reading_type' => 'حفص عن عاصم',
        ]);

        $leftUser = $this->createUser('student', 'فاطمة علي', 'fatima@wartil.test');
        $leftProfile = Student::create([
            'user_id' => $leftUser->id,
            'country_id' => $saudi->id,
            'phone' => '+966501112233',
            'qualification' => 'جامعي',
            'gender' => 'female',
            'profile_photo_path' => 'https://cdn.wartil.test/avatars/fatima.png',
            'birth_date' => '1998-01-15',
            'reading_level' => 'متوسط',
        ]);

        $session = RecitationSession::create([
            'title' => 'مقرأة التحقق من بيانات الطلاب',
            'teacher_id' => $teacher->id,
            'created_by' => $admin->id,
            'channel_name' => 'recitation_identity_001',
            'start_at' => now()->subMinutes(15),
            'end_at' => now()->addMinutes(45),
            'duration_minutes' => 60,
            'max_participants' => 25,
            'status' => 'live',
            'is_recorded' => false,
        ]);

        $activeAttendance = Session_student::create([
            'recitation_session_id' => $session->id,
            'user_id' => $activeUser->id,
            'joined_at' => now()->subMinutes(12),
            'left_at' => null,
        ]);

        $leftAttendance = Session_student::create([
            'recitation_session_id' => $session->id,
            'user_id' => $leftUser->id,
            'joined_at' => now()->subMinutes(14),
            'left_at' => now()->subMinutes(4),
        ]);

        // Soft-delete both left student profile and user to verify soft-deleted student details still resolve cleanly
        $leftProfile->delete();
        $leftUser->delete();

        Sanctum::actingAs($teacherUser);

        // 1. GET /api/teacher/sessions/{id}/attendance: all existing keys + additive identity/photo/profile keys
        $attendanceRes = $this->getJson("/api/teacher/sessions/{$session->id}/attendance");
        $attendanceRes->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'تم جلب كشف الحضور بنجاح.')
            ->assertJsonPath('session_title', 'مقرأة التحقق من بيانات الطلاب')
            ->assertJsonPath('summary.total_students', 2)
            ->assertJsonPath('summary.active_now', 1);

        $rows = collect($attendanceRes->json('data'))->keyBy('id');

        $activeRow = $rows[$activeAttendance->id];
        // Existing contract keys preserved with exact types
        $this->assertSame($activeAttendance->id, $activeRow['id']);
        $this->assertSame('عبدالله محمد', $activeRow['student_name']);
        $this->assertSame('abdullah@wartil.test', $activeRow['student_email']);
        $this->assertSame('متصل حالياً', $activeRow['left_at']);
        $this->assertEquals(12, $activeRow['duration_minutes']);
        $this->assertTrue($activeRow['is_present']);
        // Additive keys
        $this->assertSame($activeUser->id, $activeRow['user_id']);
        $this->assertSame($activeUser->id, $activeRow['uid']);
        $this->assertStringContainsString('/storage/students/photos/abdullah.jpg', (string) $activeRow['student_photo']);
        $this->assertSame($activeUser->id, $activeRow['student_info']['user_id']);
        $this->assertSame($activeProfile->id, $activeRow['student_info']['student_id']);
        $this->assertSame('عبدالله محمد', $activeRow['student_info']['name']);
        $this->assertSame('abdullah@wartil.test', $activeRow['student_info']['email']);
        $this->assertSame('+201001234567', $activeRow['student_info']['phone']);
        $this->assertSame($activeRow['student_photo'], $activeRow['student_info']['photo']);
        $this->assertSame('male', $activeRow['student_info']['gender']);
        $this->assertSame(26, $activeRow['student_info']['age']);
        $this->assertSame('مصر', $activeRow['student_info']['country']);
        $this->assertSame('EG', $activeRow['student_info']['country_code']);
        $this->assertSame('بكالوريوس هندسة', $activeRow['student_info']['qualification']);
        $this->assertSame('مهندس', $activeRow['student_info']['professional_status']);
        $this->assertSame('متقدم', $activeRow['student_info']['reading_level']);
        $this->assertSame('مسار الحفظ', $activeRow['student_info']['reading_track']);
        $this->assertSame('10 أجزاء', $activeRow['student_info']['memorized_amount']);
        $this->assertSame('arabic', $activeRow['student_info']['preferred_teacher_language']);
        $this->assertSame('خطة الحفظ السريع', $activeRow['student_info']['plan_name']);
        $this->assertSame('حفص عن عاصم', $activeRow['student_info']['reading_type']);

        // Soft-deleted student still resolves external HTTPS photo, country & details safely
        $leftRow = $rows[$leftAttendance->id];
        $this->assertSame($leftUser->id, $leftRow['user_id']);
        $this->assertSame($leftUser->id, $leftRow['uid']);
        $this->assertSame('فاطمة علي', $leftRow['student_name']);
        $this->assertSame('https://cdn.wartil.test/avatars/fatima.png', $leftRow['student_photo']);
        $this->assertSame('السعودية', $leftRow['student_info']['country']);
        $this->assertSame('SA', $leftRow['student_info']['country_code']);
        $this->assertFalse($leftRow['is_present']);

        // Confirm zero sensitive fields leaked anywhere in attendance JSON
        $rawAttendanceJson = $attendanceRes->getContent();
        $this->assertStringNotContainsString('"password"', $rawAttendanceJson);
        $this->assertStringNotContainsString('"remember_token"', $rawAttendanceJson);

        // 2. POST /api/teacher/sessions/{id}/start (teacher rejoin): existing keys intact + additive active attendees only
        $startRes = $this->postJson("/api/teacher/sessions/{$session->id}/start");
        $startRes->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'agora_token',
                    'channel_name',
                    'app_id',
                    'uid',
                    'role',
                    'is_recording',
                    'attendees',
                ],
            ])
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.channel_name', 'recitation_identity_001')
            ->assertJsonPath('data.uid', $teacherUser->id)
            ->assertJsonPath('data.role', 'host')
            ->assertJsonPath('data.is_recording', false)
            ->assertJsonCount(1, 'data.attendees')
            ->assertJsonPath('data.attendees.0.uid', $activeUser->id)
            ->assertJsonPath('data.attendees.0.user_id', $activeUser->id)
            ->assertJsonPath('data.attendees.0.student_name', 'عبدالله محمد')
            ->assertJsonPath('data.attendees.0.student_info.country_code', 'EG');

        $rawStartJson = $startRes->getContent();
        $this->assertStringNotContainsString('"password"', $rawStartJson);
        $this->assertStringNotContainsString('"remember_token"', $rawStartJson);
    }
}
