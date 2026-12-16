<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\Student\StudentAuthController;
use App\Http\Requests\Student\CompleteRegistrationRequest;
use App\Models\Country;
use App\Models\OtpCode;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class StudentIpCountryResolutionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        Schema::dropAllTables();

        Schema::create('users', function (Blueprint $table) {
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

        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->morphs('tokenable');
            $table->text('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('otp_codes', function (Blueprint $table) {
            $table->id();
            $table->string('email')->index();
            $table->string('purpose', 32)->default('registration');
            $table->string('otp')->nullable();
            $table->string('otp_hash')->nullable();
            $table->timestamp('last_sent_at')->nullable();
            $table->timestamp('expires_at');
            $table->boolean('is_verified')->default(false);
            $table->unsignedSmallInteger('verification_attempts')->default(0);
            $table->timestamp('verified_at')->nullable();
            $table->string('registration_token_hash', 64)->nullable()->index();
            $table->timestamp('registration_expires_at')->nullable();
            $table->timestamp('registration_completed_at')->nullable();
            $table->timestamps();
            $table->unique(['email', 'purpose'], 'otp_codes_email_purpose_unique');
        });

        Schema::create('countries', function (Blueprint $table) {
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

        Schema::create('students', function (Blueprint $table) {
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

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('teacher_application_status')->default('open');
            $table->boolean('free_minutes_enabled')->default(true);
            $table->decimal('free_minutes_amount', 8, 2)->default(10);
            $table->integer('free_minutes_validity_days')->default(30);
            $table->timestamps();
        });

        Schema::create('user_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('package_id')->nullable();
            $table->decimal('remaining_minutes', 8, 2)->default(0);
            $table->timestamp('expires_at')->nullable();
            $table->string('status')->default('active');
            $table->boolean('is_gift')->default(false);
            $table->timestamps();
        });

        Setting::create([
            'teacher_application_status' => 'open',
            'free_minutes_enabled' => true,
            'free_minutes_amount' => 10,
            'free_minutes_validity_days' => 30,
        ]);
    }

    /**
     * Seed Saudi Arabia as the first/fallback country and Egypt as the second country
     * so tests can prove Egypt came from IP resolution rather than fallback.
     *
     * @return array{0: Country, 1: Country}
     */
    private function seedCountries(string $egyptCode = 'EG'): array
    {
        $saudi = Country::create([
            'name' => 'Saudi Arabia',
            'code' => 'SA',
            'currency_code' => 'SAR',
            'currency_name' => 'Saudi Riyal',
            'currency_symbol' => 'ر.س',
            'rate_to_usd' => 3.75,
            'region' => 'arab',
            'status' => true,
        ]);

        $egypt = Country::create([
            'name' => 'Egypt',
            'code' => $egyptCode,
            'currency_code' => 'EGP',
            'currency_name' => 'Egyptian Pound',
            'currency_symbol' => 'ج.م',
            'rate_to_usd' => 50,
            'region' => 'egypt',
            'status' => true,
        ]);

        return [$saudi, $egypt];
    }

    private function createVerifiedRegistrationToken(string $email): string
    {
        $plainToken = bin2hex(random_bytes(32));

        OtpCode::create([
            'email' => $email,
            'purpose' => OtpCode::PURPOSE_REGISTRATION,
            'otp' => null,
            'otp_hash' => null,
            'expires_at' => now()->addMinutes(10),
            'is_verified' => true,
            'verified_at' => now(),
            'registration_token_hash' => hash('sha256', $plainToken),
            'registration_expires_at' => now()->addMinutes(45),
        ]);

        return $plainToken;
    }

    private function registrationPayload(string $email, string $token, ?int $countryId = null): array
    {
        $payload = [
            'name' => 'Geo Test Student',
            'email' => $email,
            'registration_token' => $token,
            'password' => 'Secret1234',
            'password_confirmation' => 'Secret1234',
            'privacy_agree' => true,
            'phone' => '01099998888',
            'address' => 'Cairo Governorate',
            'gender' => 'male',
            'birth_date' => '2000-05-15',
        ];

        if ($countryId !== null) {
            $payload['country_id'] = $countryId;
        }

        return $payload;
    }

    public function test_public_ip_resolves_country_automatically_with_case_insensitive_matching(): void
    {
        // Store country code in lowercase ('eg') to verify case-insensitive matching
        [, $egypt] = $this->seedCountries('eg');
        $email = 'public.ip@example.com';
        $token = $this->createVerifiedRegistrationToken($email);

        Http::fake([
            'http://ip-api.com/json/41.44.10.10?fields=status,countryCode' => Http::response([
                'status' => 'success',
                'countryCode' => 'EG',
            ], 200),
        ]);

        $response = $this->withServerVariables(['REMOTE_ADDR' => '41.44.10.10'])
            ->postJson('/api/student/register/complete', $this->registrationPayload($email, $token));

        $response->assertStatus(201)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => ['user', 'profile', 'token'],
            ])
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'تم إنشاء الحساب بنجاح.')
            ->assertJsonPath('data.profile.country_id', $egypt->id);

        Http::assertSentCount(1);
    }

    public function test_explicit_country_id_is_respected_and_does_not_call_ip_api(): void
    {
        [, $egypt] = $this->seedCountries();
        $email = 'explicit.country@example.com';
        $token = $this->createVerifiedRegistrationToken($email);

        Http::fake();

        $response = $this->withServerVariables(['REMOTE_ADDR' => '41.44.10.10'])
            ->postJson('/api/student/register/complete', $this->registrationPayload($email, $token, $egypt->id));

        $response->assertStatus(201)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.profile.country_id', $egypt->id);

        Http::assertNothingSent();
    }

    public function test_private_and_loopback_ips_skip_ip_api_and_use_fallback_country(): void
    {
        [$fallbackCountry] = $this->seedCountries();

        Http::fake();

        foreach (['127.0.0.1', '192.168.1.50', '10.0.0.5'] as $index => $privateIp) {
            $email = "private{$index}@example.com";
            $token = $this->createVerifiedRegistrationToken($email);

            $this->withServerVariables(['REMOTE_ADDR' => $privateIp])
                ->postJson('/api/student/register/complete', $this->registrationPayload($email, $token))
                ->assertStatus(201)
                ->assertJsonPath('status', true)
                ->assertJsonPath('data.profile.country_id', $fallbackCountry->id);
        }

        Http::assertNothingSent();
    }

    public function test_external_api_timeout_failure_and_unknown_code_fallback_cleanly_without_caching_failures(): void
    {
        Log::spy();
        [$fallbackCountry, $egypt] = $this->seedCountries();

        // 1. Timeout / connection failure falls back cleanly AND is NOT cached
        $attempts = 0;
        Http::fake([
            'http://ip-api.com/json/41.44.20.20?fields=status,countryCode' => function () use (&$attempts) {
                $attempts++;
                if ($attempts === 1) {
                    throw new ConnectionException('Connection timed out');
                }

                return Http::response(['status' => 'success', 'countryCode' => 'EG'], 200);
            },
            'http://ip-api.com/json/41.44.20.21?fields=status,countryCode' => Http::response([], 500),
            'http://ip-api.com/json/41.44.20.22?fields=status,countryCode' => Http::response([
                'status' => 'success',
                'countryCode' => 'ZZ',
            ], 200),
        ]);

        $email1 = 'timeout.first@example.com';
        $token1 = $this->createVerifiedRegistrationToken($email1);
        $this->withServerVariables(['REMOTE_ADDR' => '41.44.20.20'])
            ->postJson('/api/student/register/complete', $this->registrationPayload($email1, $token1))
            ->assertStatus(201)
            ->assertJsonStructure(['status', 'message', 'data' => ['user', 'profile', 'token']])
            ->assertJsonPath('data.profile.country_id', $fallbackCountry->id);

        // Retry with same IP after recovery succeeds because timeout was not cached
        $email2 = 'timeout.retry@example.com';
        $token2 = $this->createVerifiedRegistrationToken($email2);
        $this->withServerVariables(['REMOTE_ADDR' => '41.44.20.20'])
            ->postJson('/api/student/register/complete', $this->registrationPayload($email2, $token2))
            ->assertStatus(201)
            ->assertJsonPath('data.profile.country_id', $egypt->id);

        $this->assertSame(2, $attempts);

        // 2. HTTP 500 error falls back cleanly
        $email3 = 'http500@example.com';
        $token3 = $this->createVerifiedRegistrationToken($email3);
        $this->withServerVariables(['REMOTE_ADDR' => '41.44.20.21'])
            ->postJson('/api/student/register/complete', $this->registrationPayload($email3, $token3))
            ->assertStatus(201)
            ->assertJsonPath('data.profile.country_id', $fallbackCountry->id);

        // 3. Unknown country code falls back cleanly
        $email4 = 'unknown.code@example.com';
        $token4 = $this->createVerifiedRegistrationToken($email4);
        $this->withServerVariables(['REMOTE_ADDR' => '41.44.20.22'])
            ->postJson('/api/student/register/complete', $this->registrationPayload($email4, $token4))
            ->assertStatus(201)
            ->assertJsonPath('data.profile.country_id', $fallbackCountry->id);
    }

    public function test_empty_countries_table_uses_null_safe_fallback_id_without_error(): void
    {
        Http::fake();

        $email = 'empty.countries@example.com';
        $token = $this->createVerifiedRegistrationToken($email);

        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->postJson('/api/student/register/complete', $this->registrationPayload($email, $token))
            ->assertStatus(201)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.profile.country_id', 1);

        Http::assertNothingSent();
    }

    public function test_ip_lookup_is_cached_across_repeated_registrations_from_same_public_ip(): void
    {
        [, $egypt] = $this->seedCountries();

        Http::fake([
            'http://ip-api.com/json/41.44.30.30?fields=status,countryCode' => Http::response([
                'status' => 'success',
                'countryCode' => 'EG',
            ], 200),
        ]);

        $email1 = 'cached.one@example.com';
        $token1 = $this->createVerifiedRegistrationToken($email1);
        $this->withServerVariables(['REMOTE_ADDR' => '41.44.30.30'])
            ->postJson('/api/student/register/complete', $this->registrationPayload($email1, $token1))
            ->assertStatus(201)
            ->assertJsonPath('data.profile.country_id', $egypt->id);

        $email2 = 'cached.two@example.com';
        $token2 = $this->createVerifiedRegistrationToken($email2);
        $this->withServerVariables(['REMOTE_ADDR' => '41.44.30.30'])
            ->postJson('/api/student/register/complete', $this->registrationPayload($email2, $token2))
            ->assertStatus(201)
            ->assertJsonPath('data.profile.country_id', $egypt->id);

        Http::assertSentCount(1);
    }

    public function test_already_registered_email_precheck_returns_409_and_does_not_call_ip_api(): void
    {
        $this->seedCountries();
        Http::fake();

        $email = 'already.registered@example.com';
        $existingUser = User::create([
            'name' => 'Existing Student',
            'email' => $email,
            'password' => Hash::make('Secret1234'),
            'role' => 'student',
        ]);
        $existingUser->markEmailAsVerified();

        $token = $this->createVerifiedRegistrationToken($email);

        // 1. Standard HTTP request is rejected by CompleteRegistrationRequest validation (422) without calling ip-api
        $this->withServerVariables(['REMOTE_ADDR' => '41.44.40.40'])
            ->postJson('/api/student/register/complete', $this->registrationPayload($email, $token))
            ->assertStatus(422)
            ->assertJsonPath('status', false);

        Http::assertNothingSent();

        // 2. Post-validation race reaching completeRegistration() directly returns 409 without calling ip-api
        $raceRequest = CompleteRegistrationRequest::create(
            '/api/student/register/complete',
            'POST',
            $this->registrationPayload($email, $token),
            [],
            [],
            ['REMOTE_ADDR' => '41.44.40.40']
        );

        /** @var StudentAuthController $controller */
        $controller = app(StudentAuthController::class);
        $raceResponse = $controller->completeRegistration($raceRequest);

        $this->assertSame(409, $raceResponse->getStatusCode());
        $this->assertSame([
            'status' => false,
            'message' => 'هذا البريد الإلكتروني مسجل بالفعل. يرجى تسجيل الدخول.',
            'already_registered' => true,
            'action' => 'login',
        ], $raceResponse->getData(true));

        Http::assertNothingSent();
    }
}

