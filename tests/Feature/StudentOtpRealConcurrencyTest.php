<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use PDO;
use Tests\TestCase;

class StudentOtpRealConcurrencyTest extends TestCase
{
    private const TEST_DB = 'wrtl_otp_test';

    private bool $mysqlAvailable = false;

    protected function setUp(): void
    {
        parent::setUp();

        try {
            $pdo = new PDO('mysql:host=127.0.0.1;port=3306', 'root', '');
            $pdo->exec('CREATE DATABASE IF NOT EXISTS `'.self::TEST_DB.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
            $this->mysqlAvailable = true;
        } catch (\Throwable $e) {
            $this->markTestSkipped('Local MariaDB/MySQL server not available: '.$e->getMessage());
        }

        // Point this test's DB and Cache to the isolated MariaDB database
        Config::set('database.default', 'mysql');
        Config::set('database.connections.mysql.database', self::TEST_DB);
        Config::set('database.connections.mysql.host', '127.0.0.1');
        Config::set('database.connections.mysql.port', '3306');
        Config::set('database.connections.mysql.username', 'root');
        Config::set('database.connections.mysql.password', '');
        Config::set('cache.default', 'database');
        Config::set('cache.stores.database.connection', 'mysql');
        Config::set('cache.stores.database.lock_connection', 'mysql');
        Config::set('mail.default', 'array');
        Config::set('queue.default', 'sync');

        DB::purge('mysql');
        DB::reconnect('mysql');

        Schema::connection('mysql')->dropAllTables();

        Schema::connection('mysql')->create('cache', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->mediumText('value');
            $table->integer('expiration')->index();
        });

        Schema::connection('mysql')->create('cache_locks', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->string('owner');
            $table->integer('expiration')->index();
        });

        Schema::connection('mysql')->create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->enum('role', ['admin', 'teacher', 'student'])->default('student');
            $table->string('password');
            $table->boolean('privacy_agree')->default(true);
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::connection('mysql')->create('personal_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->morphs('tokenable');
            $table->text('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::connection('mysql')->create('countries', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 2);
            $table->string('currency_code')->default('EGP');
            $table->string('currency_name')->default('Egyptian Pound');
            $table->string('currency_symbol')->nullable()->default('ج.م');
            $table->decimal('rate_to_usd', 15, 6)->default(1);
            $table->string('region')->nullable()->default('egypt');
            $table->boolean('status')->default(true);
            $table->timestamps();
        });

        Schema::connection('mysql')->create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('country_id')->nullable();
            $table->string('phone')->nullable();
            $table->string('address')->nullable();
            $table->string('qualification')->nullable();
            $table->string('professional_status')->nullable();
            $table->enum('gender', ['male', 'female']);
            $table->string('profile_photo_path')->nullable();
            $table->date('birth_date')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::connection('mysql')->create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('teacher_application_status')->default('open');
            $table->boolean('free_minutes_enabled')->default(true);
            $table->decimal('free_minutes_amount', 8, 2)->default(10);
            $table->integer('free_minutes_validity_days')->default(30);
            $table->timestamps();
        });

        Schema::connection('mysql')->create('user_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('package_id')->nullable();
            $table->decimal('remaining_minutes', 8, 2)->default(0);
            $table->timestamp('expires_at')->nullable();
            $table->string('status')->default('active');
            $table->boolean('is_gift')->default(false);
            $table->timestamps();
        });

        // Execute the exact original otp_codes migration followed by our security migration on MariaDB
        $baseMigration = require base_path('database/migrations/2026_02_07_044500_create_otp_codes_table.php');
        $baseMigration->up();

        $upgradeMigration = require base_path('database/migrations/2026_12_14_000001_update_otp_codes_for_security_and_resume.php');
        $upgradeMigration->up();
    }

    protected function tearDown(): void
    {
        if ($this->mysqlAvailable) {
            try {
                Schema::connection('mysql')->dropAllTables();
            } catch (\Throwable $e) {
                // ignore teardown noise
            }
        }

        parent::tearDown();
    }

    /**
     * Spawn multiple OS PHP child processes simultaneously so every worker enters Laravel at the exact same moment.
     *
     * @return array<int, array{status: int, mailsSent: int, body: array|null}>
     */
    private function runConcurrentWorkers(int $workerCount, string $method, string $uri, array $payload): array
    {
        $workerScript = base_path('tests/Support/otp_concurrency_worker.php');
        $encodedPayload = base64_encode(json_encode($payload));
        $targetStart = number_format(microtime(true) + 1.0, 6, '.', '');

        $processes = [];
        $pipes = [];

        for ($i = 0; $i < $workerCount; $i++) {
            $cmd = sprintf(
                '%s %s %s %s %s %s %s',
                escapeshellarg(PHP_BINARY),
                escapeshellarg($workerScript),
                escapeshellarg(self::TEST_DB),
                escapeshellarg($targetStart),
                escapeshellarg($method),
                escapeshellarg($uri),
                escapeshellarg($encodedPayload)
            );

            $descriptors = [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ];

            $proc = proc_open($cmd, $descriptors, $procPipes, base_path());
            $this->assertIsResource($proc);
            fclose($procPipes[0]);
            $processes[] = $proc;
            $pipes[] = $procPipes;
        }

        $results = [];
        foreach ($processes as $i => $proc) {
            $stdout = stream_get_contents($pipes[$i][1]);
            $stderr = stream_get_contents($pipes[$i][2]);
            fclose($pipes[$i][1]);
            fclose($pipes[$i][2]);
            $exitCode = proc_close($proc);

            $this->assertSame(0, $exitCode, "Worker {$i} failed: {$stderr} | {$stdout}");
            $decoded = json_decode(trim($stdout), true);
            $this->assertIsArray($decoded, "Invalid JSON from worker {$i}: {$stdout}");
            $results[] = $decoded;
        }

        return $results;
    }

    public function test_mariadb_multi_process_concurrency_on_otp_send_and_complete_registration(): void
    {
        $countryId = DB::connection('mysql')->table('countries')->insertGetId([
            'name' => 'Egypt',
            'code' => 'EG',
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::connection('mysql')->table('settings')->insert([
            'teacher_application_status' => 'open',
            'free_minutes_enabled' => 1,
            'free_minutes_amount' => 10,
            'free_minutes_validity_days' => 30,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $email = 'concurrent.mariadb@example.com';

        // 1. Fire 8 simultaneous OS processes requesting OTP for the SAME new email on real MariaDB
        $sendResults = $this->runConcurrentWorkers(8, 'POST', '/api/student/register/send-otp', [
            'email' => $email,
        ]);

        $sendStatuses = array_column($sendResults, 'status');
        $totalMails = array_sum(array_column($sendResults, 'mailsSent'));

        $statusCounts = array_count_values($sendStatuses);
        $this->assertSame(1, $statusCounts[200] ?? 0, 'Expected strictly 1 HTTP 200 across 8 parallel requests: '.json_encode($sendStatuses));
        $this->assertSame(7, $statusCounts[429] ?? 0, 'Expected strictly 7 HTTP 429 across 8 parallel requests: '.json_encode($sendStatuses));
        $this->assertSame(1, $totalMails, 'Expected strictly 1 OTP email dispatched across all 8 parallel processes.');
        $this->assertSame(1, DB::connection('mysql')->table('otp_codes')->where('email', $email)->count());

        // 2. Verify OTP cleanly once (capturing real OTP via Mail event) and obtain real registration_token
        $capturedOtp = null;
        Event::listen(\Illuminate\Mail\Events\MessageSending::class, function ($event) use (&$capturedOtp) {
            if (preg_match('/<div class="otp-code">\s*(\d{4})\s*<\/div>/', $event->message->getHtmlBody() ?? '', $m)) {
                $capturedOtp = $m[1];
            }
        });

        // Age last_sent_at by 61s in MariaDB to test resend -> verify -> concurrent complete
        DB::connection('mysql')->table('otp_codes')->where('email', $email)->update([
            'last_sent_at' => now()->subSeconds(61),
        ]);

        $this->postJson('/api/student/register/send-otp', ['email' => $email])->assertOk();
        $this->assertNotNull($capturedOtp);

        $registrationToken = $this->postJson('/api/student/register/check-otp', [
            'email' => $email,
            'otp' => $capturedOtp,
        ])->assertOk()->json('data.registration_token');

        $this->assertSame(64, strlen((string) $registrationToken));

        // 3. Fire 5 simultaneous OS processes trying to complete registration with the SAME valid token
        $completeResults = $this->runConcurrentWorkers(5, 'POST', '/api/student/register/complete', [
            'name' => 'Concurrent Student',
            'email' => $email,
            'registration_token' => $registrationToken,
            'password' => 'Secret1234',
            'password_confirmation' => 'Secret1234',
            'privacy_agree' => true,
            'phone' => '01012345678',
            'country_id' => $countryId,
            'address' => '10th of Ramadan City',
            'gender' => 'male',
            'birth_date' => '2000-01-01',
        ]);

        $completeStatuses = array_column($completeResults, 'status');
        $completeCounts = array_count_values($completeStatuses);

        $this->assertSame(1, $completeCounts[201] ?? 0, 'Expected strictly 1 HTTP 201 on concurrent complete: '.json_encode($completeStatuses));
        $this->assertSame(0, $completeCounts[500] ?? 0, 'No HTTP 500 allowed on concurrent complete: '.json_encode($completeStatuses));
        $this->assertSame(1, DB::connection('mysql')->table('users')->where('email', $email)->count());
    }
}
