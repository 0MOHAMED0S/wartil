<?php

namespace Tests\Feature;

use App\Events\NewOrderPaid;
use App\Models\Country;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Package;
use App\Models\Student;
use App\Models\User;
use App\Models\UserPackage;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StudentPackagesAndXPayFlowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'xpay.base_url' => 'https://api.xpay.app/',
            'xpay.secret_key' => 'sk_test_secret_123',
            'xpay.publishable_key' => 'pk_test_pub_123',
            'xpay.webhook_secret' => 'whsec_test_123',
            'app.debug' => false,
        ]);

        Schema::dropAllTables();

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('role')->default('student');
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 2);
            $table->string('currency_code');
            $table->string('currency_name')->default('Currency');
            $table->string('currency_symbol')->nullable();
            $table->decimal('rate_to_usd', 15, 6)->default(1);
            $table->string('region')->nullable();
            $table->boolean('status')->default(true);
            $table->timestamps();
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('country_id')->nullable();
            $table->string('phone')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->decimal('egypt_price', 8, 2)->default(0);
            $table->decimal('arab_price', 8, 2)->default(0);
            $table->decimal('foreign_price', 8, 2)->default(0);
            $table->boolean('show_in_egypt')->default(true);
            $table->boolean('show_in_arab')->default(true);
            $table->boolean('show_in_foreign')->default(true);
            $table->unsignedInteger('discount')->nullable()->default(0);
            $table->unsignedInteger('base_minutes');
            $table->unsignedInteger('bonus_minutes')->nullable()->default(0);
            $table->unsignedInteger('validity_days')->default(30);
            $table->text('description')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->integer('percent');
            $table->integer('limit')->default(10);
            $table->integer('used')->default(0);
            $table->string('status')->default('active');
            $table->date('expiry_date');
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

        Schema::create('gift_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sender_id')->nullable();
            $table->foreignId('package_id')->nullable();
            $table->integer('minutes')->default(0);
            $table->decimal('price', 10, 2)->default(0);
            $table->string('recipient_name')->nullable();
            $table->string('occasion')->nullable();
            $table->text('message')->nullable();
            $table->string('coupon_code')->nullable();
            $table->string('transaction_id')->nullable();
            $table->string('payment_status')->default('pending');
            $table->string('status')->default('active');
            $table->foreignId('claimed_by_user_id')->nullable();
            $table->timestamp('claimed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('package_id');
            $table->foreignId('country_id')->nullable();
            $table->decimal('amount', 15, 2);
            $table->string('currency', 10);
            $table->string('paymob_order_id')->nullable();
            $table->string('transaction_id')->nullable();
            $table->foreignId('coupon_id')->nullable();
            $table->boolean('is_gift')->default(false);
            $table->foreignId('gift_card_id')->nullable();
            $table->string('status')->default('pending');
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

    private function createCountry(
        string $name,
        string $code,
        string $currencyCode,
        string $currencySymbol,
        float $rateToUsd,
        string $region
    ): Country {
        $country = Country::create([
            'name' => $name,
            'code' => $code,
            'currency_code' => $currencyCode,
            'currency_name' => $currencyCode,
            'currency_symbol' => $currencySymbol,
            'rate_to_usd' => $rateToUsd,
            'status' => true,
        ]);

        DB::table('countries')->where('id', $country->id)->update(['region' => $region]);

        return $country->fresh();
    }

    private function createStudentForCountry(Country $country, string $email, string $phone = '01012345678'): User
    {
        $user = User::create([
            'name' => 'Student '.$country->code,
            'email' => $email,
            'password' => Hash::make('Secret1234'),
            'role' => 'student',
        ]);

        Student::create([
            'user_id' => $user->id,
            'country_id' => $country->id,
            'phone' => $phone,
        ]);

        return $user->fresh(['studentProfile.country', 'country']);
    }

    private function seedRegionalPackages(): array
    {
        $allRegions = Package::create([
            'name' => 'باقة بشائر',
            'egypt_price' => 400.00,
            'arab_price' => 800.00,
            'foreign_price' => 1150.00,
            'show_in_egypt' => true,
            'show_in_arab' => true,
            'show_in_foreign' => true,
            'discount' => 10, // 10% off => EG: 360, Arab: 720, Foreign: 1035 (in base EGP)
            'base_minutes' => 120,
            'bonus_minutes' => 20,
            'validity_days' => 30,
            'description' => 'باقة شاملة لجميع المناطق',
            'status' => 'active',
        ]);

        $egyptOnly = Package::create([
            'name' => 'باقة مصر فقط',
            'egypt_price' => 250.00,
            'arab_price' => 500.00,
            'foreign_price' => 700.00,
            'show_in_egypt' => true,
            'show_in_arab' => false,
            'show_in_foreign' => false,
            'discount' => 0,
            'base_minutes' => 60,
            'bonus_minutes' => 0,
            'validity_days' => 30,
            'status' => 'active',
        ]);

        $arabOnly = Package::create([
            'name' => 'باقة العرب فقط',
            'egypt_price' => 300.00,
            'arab_price' => 600.00,
            'foreign_price' => 900.00,
            'show_in_egypt' => false,
            'show_in_arab' => true,
            'show_in_foreign' => false,
            'discount' => 0,
            'base_minutes' => 90,
            'bonus_minutes' => 10,
            'validity_days' => 30,
            'status' => 'active',
        ]);

        $foreignOnly = Package::create([
            'name' => 'باقة الأجانب فقط',
            'egypt_price' => 300.00,
            'arab_price' => 600.00,
            'foreign_price' => 1000.00,
            'show_in_egypt' => false,
            'show_in_arab' => false,
            'show_in_foreign' => true,
            'discount' => 0,
            'base_minutes' => 100,
            'bonus_minutes' => 0,
            'validity_days' => 30,
            'status' => 'active',
        ]);

        $inactive = Package::create([
            'name' => 'باقة معطلة',
            'egypt_price' => 100.00,
            'arab_price' => 200.00,
            'foreign_price' => 300.00,
            'show_in_egypt' => true,
            'show_in_arab' => true,
            'show_in_foreign' => true,
            'discount' => 0,
            'base_minutes' => 30,
            'bonus_minutes' => 0,
            'validity_days' => 30,
            'status' => 'inactive',
        ]);

        return [$allRegions, $egyptOnly, $arabOnly, $foreignOnly, $inactive];
    }

    public function test_packages_index_filters_by_region_and_converts_multi_currency_prices(): void
    {
        [$allRegions] = $this->seedRegionalPackages();

        // Production exchange rates (FastForex from=EGP): 1 EGP = 1.0 EGP, 0.075 SAR, 0.02 USD
        $egypt = $this->createCountry('Egypt', 'EG', 'EGP', 'ج.م', 1.0, 'egypt');
        $saudi = $this->createCountry('Saudi Arabia', 'SA', 'SAR', 'ر.س', 0.075, 'arab');
        $usa = $this->createCountry('United States', 'US', 'USD', '$', 0.02, 'foreign');

        // 1. Egyptian student sees باقة بشائر + باقة مصر فقط (2 active packages)
        $egStudent = $this->createStudentForCountry($egypt, 'eg.list@example.com');
        Sanctum::actingAs($egStudent);

        $egResponse = $this->getJson('/api/student/packages');
        $egResponse->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('user_country.currency', 'EGP')
            ->assertJsonCount(2, 'packages.data');

        $egNames = collect($egResponse->json('packages.data'))->pluck('name')->all();
        $this->assertSame(['باقة بشائر', 'باقة مصر فقط'], $egNames);

        $egBashair = collect($egResponse->json('packages.data'))->firstWhere('id', $allRegions->id);
        $this->assertSame(10, (int) $egBashair['discount_percent']);
        $this->assertTrue($egBashair['has_discount']);
        $this->assertEquals(400.00, $egBashair['original_price_usd']);
        $this->assertEquals(360.00, $egBashair['final_price_usd']);
        $this->assertSame(400, $egBashair['local_original_price']);
        $this->assertSame(360, $egBashair['local_final_price']);
        $this->assertSame('EGP', $egBashair['currency_code']);

        // 2. Arab student (Saudi Arabia: 800 EGP * 0.075 = 60 SAR; 10% off => 720 * 0.075 = 54 SAR)
        $saStudent = $this->createStudentForCountry($saudi, 'sa.list@example.com');
        Sanctum::actingAs($saStudent);

        $saResponse = $this->getJson('/api/student/packages');
        $saResponse->assertStatus(200)
            ->assertJsonPath('user_country.currency', 'SAR')
            ->assertJsonCount(2, 'packages.data');

        $saNames = collect($saResponse->json('packages.data'))->pluck('name')->all();
        $this->assertSame(['باقة بشائر', 'باقة العرب فقط'], $saNames);

        $saBashair = collect($saResponse->json('packages.data'))->firstWhere('id', $allRegions->id);
        $this->assertEquals(800.00, $saBashair['original_price_usd']);
        $this->assertEquals(720.00, $saBashair['final_price_usd']);
        $this->assertSame(60, $saBashair['local_original_price']);
        $this->assertSame(54, $saBashair['local_final_price']);
        $this->assertSame('SAR', $saBashair['currency_code']);

        // 3. Foreign student (USA: 1150 EGP * 0.02 = 23 USD; 10% off => 1035 * 0.02 = 20.70 USD => rounded int 21)
        $usStudent = $this->createStudentForCountry($usa, 'us.list@example.com');
        Sanctum::actingAs($usStudent);

        $usResponse = $this->getJson('/api/student/packages');
        $usResponse->assertStatus(200)
            ->assertJsonPath('user_country.currency', 'USD')
            ->assertJsonCount(2, 'packages.data');

        $usNames = collect($usResponse->json('packages.data'))->pluck('name')->all();
        $this->assertSame(['باقة بشائر', 'باقة الأجانب فقط'], $usNames);

        $usBashair = collect($usResponse->json('packages.data'))->firstWhere('id', $allRegions->id);
        $this->assertEquals(1150.00, $usBashair['original_price_usd']);
        $this->assertEquals(1035.00, $usBashair['final_price_usd']);
        $this->assertSame(23, $usBashair['local_original_price']);
        $this->assertSame(21, $usBashair['local_final_price']);
        $this->assertSame('USD', $usBashair['currency_code']);
    }

    public function test_get_price_preview_works_without_coupon_with_valid_coupon_and_rejects_invalid_coupons(): void
    {
        [$package] = $this->seedRegionalPackages();

        $saudi = $this->createCountry('Saudi Arabia', 'SA', 'SAR', 'ر.س', 0.075, 'arab');
        $student = $this->createStudentForCountry($saudi, 'sa.preview@example.com');
        Sanctum::actingAs($student);

        // 1. Without coupon: 800 * 0.90 = 720 base; 720 * 0.075 = 54.00 SAR
        $noCoupon = $this->postJson("/api/student/package/{$package->id}/coupon", []);
        $noCoupon->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'package_id',
                    'package_name',
                    'original_price',
                    'country_currency',
                    'converted_price',
                    'discount_percent',
                    'discount_amount',
                    'final_price',
                    'coupon_used',
                ],
            ])
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.original_price', 720)
            ->assertJsonPath('data.country_currency', 'SAR')
            ->assertJsonPath('data.converted_price', 54)
            ->assertJsonPath('data.discount_percent', 0)
            ->assertJsonPath('data.discount_amount', 0)
            ->assertJsonPath('data.final_price', 54)
            ->assertJsonPath('data.coupon_used', null);

        // 2. Active coupon expiring TODAY (must remain valid through end of day): 20% off 54 => 10.80 off => 43.20 SAR
        Coupon::create([
            'code' => 'TODAY20',
            'percent' => 20,
            'limit' => 5,
            'used' => 0,
            'status' => 'active',
            'expiry_date' => now()->toDateString(),
        ]);

        $withCoupon = $this->postJson("/api/student/package/{$package->id}/coupon", [
            'coupon' => 'TODAY20',
        ]);
        $withCoupon->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.converted_price', 54)
            ->assertJsonPath('data.discount_percent', 20)
            ->assertJsonPath('data.discount_amount', 10.8)
            ->assertJsonPath('data.final_price', 43.2)
            ->assertJsonPath('data.coupon_used', 'TODAY20');

        // 3. Inactive coupon => 422
        Coupon::create([
            'code' => 'INACTIVE15',
            'percent' => 15,
            'limit' => 5,
            'used' => 0,
            'status' => 'inactive',
            'expiry_date' => now()->addDays(5)->toDateString(),
        ]);
        $this->postJson("/api/student/package/{$package->id}/coupon", ['coupon' => 'INACTIVE15'])
            ->assertStatus(422)
            ->assertJsonPath('status', false);

        // 4. Expired coupon (yesterday) => 422
        Coupon::create([
            'code' => 'EXPIRED15',
            'percent' => 15,
            'limit' => 5,
            'used' => 0,
            'status' => 'active',
            'expiry_date' => now()->subDay()->toDateString(),
        ]);
        $this->postJson("/api/student/package/{$package->id}/coupon", ['coupon' => 'EXPIRED15'])
            ->assertStatus(422)
            ->assertJsonPath('status', false);

        // 5. Usage limit reached (used >= limit) => 422
        Coupon::create([
            'code' => 'MAXED15',
            'percent' => 15,
            'limit' => 3,
            'used' => 3,
            'status' => 'active',
            'expiry_date' => now()->addDays(5)->toDateString(),
        ]);
        $this->postJson("/api/student/package/{$package->id}/coupon", ['coupon' => 'MAXED15'])
            ->assertStatus(422)
            ->assertJsonPath('status', false);

        // 6. Non-existent coupon => 422
        $this->postJson("/api/student/package/{$package->id}/coupon", ['coupon' => 'DOESNOTEXIST'])
            ->assertStatus(422)
            ->assertJsonPath('status', false);
    }

    public function test_xpay_buy_package_matches_get_price_and_sends_exact_payload_to_xpay(): void
    {
        [$package] = $this->seedRegionalPackages();

        $saudi = $this->createCountry('Saudi Arabia', 'SA', 'SAR', 'ر.س', 0.075, 'arab');
        $student = $this->createStudentForCountry($saudi, 'sa.buy@example.com', '0501234567');
        Sanctum::actingAs($student);

        $coupon = Coupon::create([
            'code' => 'SAVE20',
            'percent' => 20,
            'limit' => 10,
            'used' => 0,
            'status' => 'active',
            'expiry_date' => now()->addDays(7)->toDateString(),
        ]);

        // Preview price first: 800 * 0.90 = 720 base * 0.075 = 54.00 SAR; 20% coupon => 43.20 SAR
        $preview = $this->postJson("/api/student/package/{$package->id}/coupon", [
            'coupon' => 'SAVE20',
        ])->assertStatus(200);

        $expectedAmount = (float) $preview->json('data.final_price');
        $this->assertSame(43.2, $expectedAmount);

        Http::fake([
            'https://api.xpay.app/checkout/sessions' => Http::response([
                'id' => 'cs_test_999',
                'url' => 'https://checkout.xpay.app/session/cs_test_999',
            ], 200),
        ]);

        $buyResponse = $this->postJson('/api/student/package/buy/xpay', [
            'package_id' => $package->id,
            'coupon' => 'SAVE20',
        ]);

        $order = Order::firstOrFail();

        $buyResponse->assertStatus(200)
            ->assertJsonPath('payment_url', 'https://checkout.xpay.app/session/cs_test_999')
            ->assertJsonPath('order_id', $order->id)
            ->assertJsonPath('data.id', 'cs_test_999');

        $this->assertEquals($expectedAmount, (float) $order->amount);
        $this->assertSame('SAR', $order->currency);
        $this->assertSame($coupon->id, $order->coupon_id);
        $this->assertSame('pending', $order->status);

        Http::assertSentCount(1);
        Http::assertSent(function ($request) use ($order, $student) {
            $body = $request->data();

            return $request->url() === 'https://api.xpay.app/checkout/sessions'
                && $request->hasHeader('Authorization', 'Bearer sk_test_secret_123')
                && $body['customerDetails']['email'] === $student->email
                && $body['customerDetails']['phone'] === '0501234567'
                && $body['lineItems'][0]['priceData']['currency'] === 'SAR'
                && $body['lineItems'][0]['priceData']['unitAmount'] === 4320
                && $body['lineItems'][0]['quantity'] === 1
                && $body['metadata']['orderId'] === (string) $order->id
                && $body['afterCompletion']['type'] === 'redirect'
                && str_contains($body['afterCompletion']['redirect']['url'], '/api/student/xpay/response')
                && str_contains($body['afterCompletion']['redirect']['url'], 'order_id='.$order->id)
                && str_contains($body['afterCompletion']['redirect']['url'], 'session_id={CHECKOUT_SESSION_ID}');
        });
    }

    public function test_get_price_and_xpay_buy_package_match_across_egypt_arab_and_foreign_regions(): void
    {
        [$package] = $this->seedRegionalPackages();

        $egypt = $this->createCountry('Egypt', 'EG', 'EGP', 'ج.م', 1.0, 'egypt');
        $saudi = $this->createCountry('Saudi Arabia', 'SA', 'SAR', 'ر.س', 0.075, 'arab');
        $usa = $this->createCountry('United States', 'US', 'USD', '$', 0.02, 'foreign');

        Coupon::create([
            'code' => 'ALL20',
            'percent' => 20,
            'limit' => 20,
            'used' => 0,
            'status' => 'active',
            'expiry_date' => now()->addDays(10)->toDateString(),
        ]);

        // Matrix: [country, coupon|null, expectedConverted, expectedDiscountAmount, expectedFinal, expectedUnitAmount]
        $cases = [
            [$egypt, null, 360.00, 0.00, 360.00, 36000],
            [$egypt, 'ALL20', 360.00, 72.00, 288.00, 28800],
            [$saudi, null, 54.00, 0.00, 54.00, 5400],
            [$saudi, 'ALL20', 54.00, 10.80, 43.20, 4320],
            [$usa, null, 20.70, 0.00, 20.70, 2070],
            [$usa, 'ALL20', 20.70, 4.14, 16.56, 1656],
        ];

        Http::fake([
            'https://api.xpay.app/checkout/sessions' => Http::response([
                'id' => 'cs_matrix_ok',
                'url' => 'https://checkout.xpay.app/session/cs_matrix_ok',
            ], 200),
        ]);

        foreach ($cases as $index => [$country, $couponCode, $expectedConverted, $expectedDiscount, $expectedFinal, $expectedUnitAmount]) {
            $student = $this->createStudentForCountry($country, "matrix.{$index}@example.com");
            Sanctum::actingAs($student);

            $previewPayload = $couponCode !== null ? ['coupon' => $couponCode] : [];
            $preview = $this->postJson("/api/student/package/{$package->id}/coupon", $previewPayload)
                ->assertStatus(200);

            $this->assertEquals($expectedConverted, (float) $preview->json('data.converted_price'));
            $this->assertEquals($expectedDiscount, (float) $preview->json('data.discount_amount'));
            $this->assertEquals($expectedFinal, (float) $preview->json('data.final_price'));

            $buyPayload = ['package_id' => $package->id];
            if ($couponCode !== null) {
                $buyPayload['coupon'] = $couponCode;
            }

            $buyResponse = $this->postJson('/api/student/package/buy/xpay', $buyPayload)
                ->assertStatus(200);

            $order = Order::findOrFail($buyResponse->json('order_id'));
            $this->assertEquals($expectedFinal, (float) $order->amount);
            $this->assertSame($country->currency_code, $order->currency);

            Http::assertSent(function ($request) use ($order, $country, $expectedUnitAmount) {
                $body = $request->data();

                return ($body['metadata']['orderId'] ?? null) === (string) $order->id
                    && ($body['lineItems'][0]['priceData']['currency'] ?? null) === $country->currency_code
                    && ($body['lineItems'][0]['priceData']['unitAmount'] ?? null) === $expectedUnitAmount;
            });
        }
    }

    public function test_unsupported_currency_fallback_computes_accurate_egp_amount(): void
    {
        // Case A: Production EGP-base (Egypt rate_to_usd = 1.0), Moroccan student (MAD not in allowedCurrencies)
        $this->createCountry('Egypt', 'EG', 'EGP', 'ج.م', 1.0, 'egypt');
        $morocco = $this->createCountry('Morocco', 'MA', 'MAD', 'د.م', 0.20, 'arab');
        $studentA = $this->createStudentForCountry($morocco, 'ma.egpbase@example.com');

        $packageA = Package::create([
            'name' => 'باقة المغرب EGP Base',
            'egypt_price' => 400.00,
            'arab_price' => 800.00, // 10% off => 720.00 EGP
            'foreign_price' => 1150.00,
            'discount' => 10,
            'base_minutes' => 120,
            'bonus_minutes' => 0,
            'validity_days' => 30,
            'status' => 'active',
        ]);

        Http::fake([
            'https://api.xpay.app/checkout/sessions' => Http::response([
                'url' => 'https://checkout.xpay.app/session/egp_fallback',
            ], 200),
        ]);

        Sanctum::actingAs($studentA);

        $this->postJson('/api/student/package/buy/xpay', [
            'package_id' => $packageA->id,
        ])->assertStatus(200);

        $orderA = Order::latest('id')->firstOrFail();
        $this->assertSame('EGP', $orderA->currency);
        $this->assertEquals(720.00, (float) $orderA->amount); // 720 * 1.0 (NOT 720 * 0.20)

        // Case B: USD-base configuration (Egypt rate_to_usd = 50.0), unsupported currency converts USD -> EGP
        Country::where('code', 'EG')->update(['rate_to_usd' => 50.0]);
        $studentB = $this->createStudentForCountry($morocco, 'ma.usdbase@example.com');

        $packageB = Package::create([
            'name' => 'باقة المغرب USD Base',
            'egypt_price' => 10.00,
            'arab_price' => 20.00, // 10% off => 18.00 USD * 50.0 => 900.00 EGP
            'foreign_price' => 30.00,
            'discount' => 10,
            'base_minutes' => 60,
            'bonus_minutes' => 0,
            'validity_days' => 30,
            'status' => 'active',
        ]);

        Sanctum::actingAs($studentB);

        $this->postJson('/api/student/package/buy/xpay', [
            'package_id' => $packageB->id,
        ])->assertStatus(200);

        $orderB = Order::latest('id')->firstOrFail();
        $this->assertSame('EGP', $orderB->currency);
        $this->assertEquals(900.00, (float) $orderB->amount); // 18 * 50 = 900 EGP (NOT raw 18 EGP)
    }

    public function test_active_duplicate_package_is_rejected_and_100_percent_coupon_activates_immediately_without_xpay(): void
    {
        [$package] = $this->seedRegionalPackages();
        $egypt = $this->createCountry('Egypt', 'EG', 'EGP', 'ج.م', 1.0, 'egypt');
        $student = $this->createStudentForCountry($egypt, 'free.coupon@example.com');
        Sanctum::actingAs($student);

        $coupon = Coupon::create([
            'code' => 'FREE100',
            'percent' => 100,
            'limit' => 2,
            'used' => 0,
            'status' => 'active',
            'expiry_date' => now()->addDays(5)->toDateString(),
        ]);

        Http::fake();

        // 1. 100% coupon activates package immediately without hitting XPay
        $freeResponse = $this->postJson('/api/student/package/buy/xpay', [
            'package_id' => $package->id,
            'coupon' => 'FREE100',
        ]);

        $freeResponse->assertStatus(200)
            ->assertJsonStructure(['message', 'redirect_url'])
            ->assertJsonPath('message', 'تم تفعيل الباقة بنجاح مجاناً باستخدام الكوبون.');

        $this->assertSame(0, Order::count());
        $this->assertSame(1, $coupon->fresh()->used);

        $userPackage = UserPackage::where('user_id', $student->id)
            ->where('package_id', $package->id)
            ->firstOrFail();

        $this->assertEquals(140, (float) $userPackage->remaining_minutes); // 120 base + 20 bonus
        $this->assertSame('active', $userPackage->status);
        $this->assertTrue(Carbon::parse($userPackage->expires_at)->greaterThan(now()->addDays(29)));

        // 2. Trying to buy the same active package again returns 400
        $dupResponse = $this->postJson('/api/student/package/buy/xpay', [
            'package_id' => $package->id,
        ]);

        $dupResponse->assertStatus(400)
            ->assertExactJson(['error' => 'لديك باقة نشطة بالفعل.']);

        $this->assertSame(1, UserPackage::count());
        Http::assertNothingSent();
    }

    public function test_xpay_gateway_failure_marks_order_failed_and_hides_debug_when_app_debug_is_false(): void
    {
        [$package] = $this->seedRegionalPackages();
        $egypt = $this->createCountry('Egypt', 'EG', 'EGP', 'ج.م', 1.0, 'egypt');
        $student = $this->createStudentForCountry($egypt, 'gateway.fail@example.com');
        Sanctum::actingAs($student);

        Http::fake([
            'https://api.xpay.app/checkout/sessions' => Http::response([
                'message' => 'Internal gateway secret failure',
            ], 500),
        ]);

        $response = $this->postJson('/api/student/package/buy/xpay', [
            'package_id' => $package->id,
        ]);

        $response->assertStatus(400)
            ->assertExactJson([
                'error' => 'فشل في إنشاء طلب الدفع عبر XPay',
                'debug' => null,
            ]);

        $order = Order::firstOrFail();
        $this->assertSame('failed', $order->status);
        $this->assertSame(0, UserPackage::count());
    }

    private function postSignedWebhook(
        array $payload,
        string $secret = 'whsec_test_123',
        string $mode = 'timestamped',
        ?int $timestamp = null,
        string $headerName = 'HTTP_XPAY_SIGNATURE'
    ) {
        $rawBody = json_encode($payload, JSON_THROW_ON_ERROR);
        $ts = $timestamp ?? now()->timestamp;

        $headerValue = match ($mode) {
            'timestamped' => 't='.$ts.',v1='.hash_hmac('sha256', "{$ts}.{$rawBody}", $secret),
            'raw_prefixed' => 'sha256='.hash_hmac('sha256', $rawBody, $secret),
            'raw_hex' => hash_hmac('sha256', $rawBody, $secret),
            default => $mode,
        };

        return $this->call(
            'POST',
            '/api/student/xpay/callback',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_ACCEPT' => 'application/json',
                $headerName => $headerValue,
            ],
            $rawBody
        );
    }

    public function test_xpay_webhook_rejects_missing_invalid_expired_and_unconfigured_signatures(): void
    {
        Notification::fake();
        Event::fake([NewOrderPaid::class]);

        [$package] = $this->seedRegionalPackages();
        $egypt = $this->createCountry('Egypt', 'EG', 'EGP', 'ج.م', 1.0, 'egypt');
        $student = $this->createStudentForCountry($egypt, 'forged.hook@example.com');

        $coupon = Coupon::create([
            'code' => 'SEC10',
            'percent' => 10,
            'limit' => 5,
            'used' => 0,
            'status' => 'active',
            'expiry_date' => now()->addDays(10)->toDateString(),
        ]);

        $order = Order::create([
            'user_id' => $student->id,
            'package_id' => $package->id,
            'country_id' => $egypt->id,
            'coupon_id' => $coupon->id,
            'amount' => 324.00,
            'currency' => 'EGP',
            'status' => 'pending',
        ]);

        $paidPayload = [
            'data' => [
                'object' => [
                    'id' => 'cs_forged_1',
                    'paymentStatus' => 'paid',
                    'metadata' => ['orderId' => (string) $order->id],
                ],
            ],
        ];

        // 1. Missing signature header => rejected (401), no fulfillment
        $this->postJson('/api/student/xpay/callback', $paidPayload)
            ->assertStatus(401)
            ->assertSee('Invalid signature');

        // 2. Wrong signing secret => rejected (401), no fulfillment
        $this->postSignedWebhook($paidPayload, 'whsec_wrong_secret', 'timestamped')
            ->assertStatus(401)
            ->assertSee('Invalid signature');

        // 3. Tampered raw hex signature => rejected (401)
        $this->postSignedWebhook($paidPayload, 'whsec_test_123', 'sha256='.str_repeat('a', 64))
            ->assertStatus(401);

        // 4. Stale timestamp (> 5 minutes old) => replay rejected (401)
        $this->postSignedWebhook($paidPayload, 'whsec_test_123', 'timestamped', now()->subMinutes(10)->timestamp)
            ->assertStatus(401);

        // 5. Missing configured webhook_secret => fail-closed (401)
        config(['xpay.webhook_secret' => '']);
        $this->postSignedWebhook($paidPayload, 'whsec_test_123', 'timestamped')
            ->assertStatus(401);
        config(['xpay.webhook_secret' => 'whsec_test_123']);

        $this->assertSame('pending', $order->fresh()->status);
        $this->assertSame(0, UserPackage::count());
        $this->assertSame(0, $coupon->fresh()->used);

        // 6. Direct sha256=<hmac(rawBody)> header with valid secret fulfills order once
        $this->postSignedWebhook($paidPayload, 'whsec_test_123', 'raw_prefixed', null, 'HTTP_X_XPAY_SIGNATURE')
            ->assertStatus(200)
            ->assertSee('OK');

        $this->assertSame('paid', $order->fresh()->status);
        $this->assertSame(1, UserPackage::count());
        $this->assertSame(1, $coupon->fresh()->used);
    }

    public function test_xpay_webhook_and_redirect_fulfill_order_idempotently_and_reject_failed_payments(): void
    {
        Notification::fake();
        Event::fake([NewOrderPaid::class]);
        Http::fake();

        [$package] = $this->seedRegionalPackages();
        $egypt = $this->createCountry('Egypt', 'EG', 'EGP', 'ج.م', 1.0, 'egypt');
        $student = $this->createStudentForCountry($egypt, 'webhook.student@example.com');

        User::create([
            'name' => 'Admin User',
            'email' => 'admin.xpay@example.com',
            'password' => Hash::make('Secret1234'),
            'role' => 'admin',
        ]);

        $coupon = Coupon::create([
            'code' => 'HOOK10',
            'percent' => 10,
            'limit' => 5,
            'used' => 0,
            'status' => 'active',
            'expiry_date' => now()->addDays(10)->toDateString(),
        ]);

        $order = Order::create([
            'user_id' => $student->id,
            'package_id' => $package->id,
            'country_id' => $egypt->id,
            'coupon_id' => $coupon->id,
            'amount' => 324.00,
            'currency' => 'EGP',
            'status' => 'pending',
        ]);

        // 1. Signed failed/cancelled webhook returns 200 OK but must NOT fulfill the order
        $this->postSignedWebhook([
            'data' => [
                'object' => [
                    'id' => 'cs_failed_1',
                    'paymentStatus' => 'failed',
                    'metadata' => ['orderId' => (string) $order->id],
                ],
            ],
        ])->assertStatus(200)->assertSee('OK');

        $this->assertSame('pending', $order->fresh()->status);
        $this->assertSame(0, UserPackage::count());
        $this->assertSame(0, $coupon->fresh()->used);

        // 2. Failed/cancelled redirect WITH session_id & order_id must NOT fulfill the order or call XPay
        $this->getJson("/api/student/xpay/response?session_id=cs_cancel_1&order_id={$order->id}&status=cancelled")
            ->assertStatus(400)
            ->assertJsonPath('status', 'false')
            ->assertJsonPath('received_status', 'cancelled');

        $this->assertSame('pending', $order->fresh()->status);
        $this->assertSame(0, UserPackage::count());
        $this->assertSame(0, $coupon->fresh()->used);
        Http::assertNothingSent();

        // 3. Valid signed XPay webhook fulfills order once
        $paidPayload = [
            'data' => [
                'object' => [
                    'id' => 'cs_paid_100',
                    'paymentStatus' => 'paid',
                    'metadata' => ['orderId' => (string) $order->id],
                ],
            ],
        ];

        $this->postSignedWebhook($paidPayload)->assertStatus(200)->assertSee('OK');

        $order->refresh();
        $this->assertSame('paid', $order->status);
        $this->assertSame('cs_paid_100', $order->transaction_id);
        $this->assertSame(1, UserPackage::count());
        $this->assertSame(1, $coupon->fresh()->used);

        $userPackage = UserPackage::firstOrFail();
        $this->assertSame($student->id, $userPackage->user_id);
        $this->assertSame($package->id, $userPackage->package_id);
        $this->assertEquals(140, (float) $userPackage->remaining_minutes); // 120 + 20
        $this->assertSame('active', $userPackage->status);

        Event::assertDispatchedTimes(NewOrderPaid::class, 1);

        // 4. Duplicate signed webhook replay does NOT duplicate UserPackage or coupon usage
        $this->postSignedWebhook($paidPayload)->assertStatus(200)->assertSee('OK');

        // 5. Subsequent redirect for an already-paid order returns exact 200 contract with zero extra XPay calls
        $redirectResponse = $this->getJson("/api/student/xpay/response?session_id=cs_paid_100&order_id={$order->id}");
        $redirectResponse->assertStatus(200)
            ->assertExactJson([
                'status' => 'true',
                'message' => 'تمت عملية الدفع بنجاح',
                'data' => [
                    'order_id' => (string) $order->id,
                    'transaction_id' => null,
                ],
            ]);

        Http::assertNothingSent();
        $this->assertSame(1, UserPackage::count());
        $this->assertSame(1, $coupon->fresh()->used);
        $this->assertSame('cs_paid_100', $order->fresh()->transaction_id);
        Event::assertDispatchedTimes(NewOrderPaid::class, 1);
    }

    public function test_xpay_redirect_blocks_forged_unpaid_and_mismatched_sessions(): void
    {
        [$package] = $this->seedRegionalPackages();
        $egypt = $this->createCountry('Egypt', 'EG', 'EGP', 'ج.م', 1.0, 'egypt');
        $student = $this->createStudentForCountry($egypt, 'forged.redirect@example.com');

        $order = Order::create([
            'user_id' => $student->id,
            'package_id' => $package->id,
            'country_id' => $egypt->id,
            'amount' => 360.00,
            'currency' => 'EGP',
            'status' => 'pending',
        ]);

        Http::fake([
            'https://api.xpay.app/checkout/sessions/cs_unpaid' => Http::response([
                'id' => 'cs_unpaid',
                'status' => 'complete',
                'paymentStatus' => 'unpaid',
                'amountTotal' => 36000,
                'currency' => 'EGP',
                'metadata' => ['orderId' => (string) $order->id],
            ], 200),
            'https://api.xpay.app/checkout/sessions/cs_other_order' => Http::response([
                'id' => 'cs_other_order',
                'paymentStatus' => 'paid',
                'amountTotal' => 36000,
                'currency' => 'EGP',
                'metadata' => ['orderId' => (string) ($order->id + 999)],
            ], 200),
            'https://api.xpay.app/checkout/sessions/cs_wrong_amount' => Http::response([
                'id' => 'cs_wrong_amount',
                'paymentStatus' => 'paid',
                'amountTotal' => 100, // 1.00 EGP instead of 360.00 EGP
                'currency' => 'EGP',
                'metadata' => ['orderId' => (string) $order->id],
            ], 200),
            'https://api.xpay.app/checkout/sessions/cs_wrong_currency' => Http::response([
                'id' => 'cs_wrong_currency',
                'paymentStatus' => 'paid',
                'amountTotal' => 36000,
                'currency' => 'USD',
                'metadata' => ['orderId' => (string) $order->id],
            ], 200),
        ]);

        // 1. Forged redirect with ?status=paid&order_id=X and NO session_id => rejected (400), zero HTTP
        $this->getJson("/api/student/xpay/response?status=paid&order_id={$order->id}")
            ->assertStatus(400)
            ->assertExactJson([
                'status' => 'false',
                'message' => 'فشلت عملية الدفع أو تم إلغاؤها',
                'received_status' => 'paid',
            ]);
        Http::assertNothingSent();

        // 2. XPay returns paymentStatus: 'unpaid' => rejected (400)
        $this->getJson("/api/student/xpay/response?session_id=cs_unpaid&order_id={$order->id}")
            ->assertStatus(400)
            ->assertJsonPath('status', 'false');

        // 3. XPay returns paid session for a DIFFERENT orderId => rejected (400)
        $this->getJson("/api/student/xpay/response?session_id=cs_other_order&order_id={$order->id}")
            ->assertStatus(400)
            ->assertJsonPath('status', 'false');

        // 4. XPay returns paid session with mismatched amountTotal => rejected (400)
        $this->getJson("/api/student/xpay/response?session_id=cs_wrong_amount&order_id={$order->id}")
            ->assertStatus(400)
            ->assertJsonPath('status', 'false');

        // 5. XPay returns paid session with mismatched currency => rejected (400)
        $this->getJson("/api/student/xpay/response?session_id=cs_wrong_currency&order_id={$order->id}")
            ->assertStatus(400)
            ->assertJsonPath('status', 'false');

        $this->assertSame('pending', $order->fresh()->status);
        $this->assertSame(0, UserPackage::count());
    }

    public function test_xpay_redirect_verifies_session_server_to_server_and_fulfills_when_webhook_arrives_later(): void
    {
        Notification::fake();
        Event::fake([NewOrderPaid::class]);

        [$package] = $this->seedRegionalPackages();
        $usa = $this->createCountry('United States', 'US', 'USD', '$', 0.02, 'foreign');
        $student = $this->createStudentForCountry($usa, 'us.redirect@example.com');

        User::create([
            'name' => 'Admin Redirect',
            'email' => 'admin.redirect@example.com',
            'password' => Hash::make('Secret1234'),
            'role' => 'admin',
        ]);

        $order = Order::create([
            'user_id' => $student->id,
            'package_id' => $package->id,
            'country_id' => $usa->id,
            'amount' => 20.70,
            'currency' => 'USD',
            'status' => 'pending',
        ]);

        Http::fake([
            'https://api.xpay.app/checkout/sessions/cs_redirect_first' => Http::response([
                'id' => 'cs_redirect_first',
                'object' => 'checkout.session',
                'status' => 'complete',
                'paymentStatus' => 'paid',
                'amountTotal' => 2070,
                'currency' => 'USD',
                'paymentIntentId' => 'pi_verified_999',
                'metadata' => ['orderId' => (string) $order->id],
            ], 200),
        ]);

        // Redirect arrives first -> verified server-to-server against XPay GET /checkout/sessions/{id}
        $this->getJson("/api/student/xpay/response?session_id=cs_redirect_first&order_id={$order->id}")
            ->assertStatus(200)
            ->assertExactJson([
                'status' => 'true',
                'message' => 'تمت عملية الدفع بنجاح',
                'data' => [
                    'order_id' => (string) $order->id,
                    'transaction_id' => null,
                ],
            ]);

        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request->method() === 'GET'
            && $request->url() === 'https://api.xpay.app/checkout/sessions/cs_redirect_first'
            && $request->hasHeader('Authorization', 'Bearer sk_test_secret_123'));

        $this->assertSame('paid', $order->fresh()->status);
        $this->assertSame('pi_verified_999', $order->fresh()->transaction_id);
        $this->assertSame(1, UserPackage::count());

        // Signed webhook arrives second -> idempotent, zero duplicate UserPackage
        $this->postSignedWebhook([
            'data' => [
                'object' => [
                    'id' => 'cs_redirect_first',
                    'paymentStatus' => 'paid',
                    'metadata' => ['orderId' => (string) $order->id],
                ],
            ],
        ])->assertStatus(200)->assertSee('OK');

        $this->assertSame(1, UserPackage::count());
        Event::assertDispatchedTimes(NewOrderPaid::class, 1);
    }
}
