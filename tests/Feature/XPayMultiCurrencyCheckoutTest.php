<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\Coupon;
use App\Models\GiftCard;
use App\Models\Order;
use App\Models\Package;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class XPayMultiCurrencyCheckoutTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'xpay.base_url' => 'https://api.xpay.app/',
            'xpay.secret_key' => 'sk_test_secret_multicurrency',
            'xpay.publishable_key' => 'pk_test_pub_multicurrency',
            'xpay.webhook_secret' => 'whsec_test_multicurrency',
            'xpay.default_currency' => 'EGP',
            'xpay.allowed_currencies' => null,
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
            $table->string('currency_code')->nullable();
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
    }

    /**
     * Simulate real XPay API server validation: if top-level session currency
     * is missing (defaults to EGP) or differs from lineItems[0].priceData.currency,
     * reject with the exact production error payload.
     */
    private function fakeStrictXPayCheckout(): void
    {
        Http::fake([
            'https://api.xpay.app/checkout/sessions' => function (HttpClientRequest $request) {
                $body = $request->data();
                $sessionCurrency = $body['currency'] ?? 'EGP';
                $priceCurrency = $body['lineItems'][0]['priceData']['currency'] ?? null;

                if ($sessionCurrency !== $priceCurrency) {
                    return Http::response([
                        'error' => [
                            'type' => 'invalid_request_error',
                            'code' => 'invalid_request',
                            'message' => "Price price_test_123 currency ({$priceCurrency}) does not match the session currency ({$sessionCurrency}).",
                            'param' => 'lineItems[0][price]',
                        ],
                    ], 400);
                }

                return Http::response([
                    'id' => 'cs_strict_'.strtolower($sessionCurrency),
                    'currency' => $sessionCurrency,
                    'url' => 'https://checkout.xpay.app/session/cs_strict_'.strtolower($sessionCurrency),
                ], 200);
            },
        ]);
    }

    private function createCountry(
        string $name,
        string $code,
        ?string $currencyCode,
        string $currencySymbol,
        float $rateToUsd,
        string $region
    ): Country {
        $country = Country::create([
            'name' => $name,
            'code' => $code,
            'currency_code' => $currencyCode,
            'currency_name' => $currencyCode ?? 'Default',
            'currency_symbol' => $currencySymbol,
            'rate_to_usd' => $rateToUsd,
            'status' => true,
        ]);

        DB::table('countries')->where('id', $country->id)->update(['region' => $region]);

        return $country->fresh();
    }

    private function createStudentForCountry(Country $country, string $email, string $phone = '+201012345678'): User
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

    private function createStandardPackage(): Package
    {
        return Package::create([
            'name' => 'باقة بشائر',
            'egypt_price' => 400.00,   // 10% off => 360.00
            'arab_price' => 800.00,    // 10% off => 720.00
            'foreign_price' => 1150.00, // 10% off => 1035.00
            'show_in_egypt' => true,
            'show_in_arab' => true,
            'show_in_foreign' => true,
            'discount' => 10,
            'base_minutes' => 120,
            'bonus_minutes' => 20,
            'validity_days' => 30,
            'description' => 'باقة شاملة لجميع الدول',
            'status' => 'active',
        ]);
    }

    public function test_egypt_student_checkout_sends_matching_egp_session_and_price_currency(): void
    {
        $this->fakeStrictXPayCheckout();

        $egypt = $this->createCountry('Egypt', 'EG', 'EGP', 'ج.م', 1.0, 'egypt');
        $student = $this->createStudentForCountry($egypt, 'eg.student@wartil.test');
        $package = $this->createStandardPackage();

        Sanctum::actingAs($student);

        $response = $this->postJson('/api/student/package/buy/xpay', [
            'package_id' => $package->id,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('payment_url', 'https://checkout.xpay.app/session/cs_strict_egp');

        $order = Order::findOrFail($response->json('order_id'));
        $this->assertSame('EGP', $order->currency);
        $this->assertEquals(360.00, (float) $order->amount);

        Http::assertSent(function (HttpClientRequest $request) use ($order) {
            $body = $request->data();

            return $request->url() === 'https://api.xpay.app/checkout/sessions'
                && ($body['currency'] ?? null) === 'EGP'
                && ($body['lineItems'][0]['priceData']['currency'] ?? null) === 'EGP'
                && ($body['lineItems'][0]['priceData']['unitAmount'] ?? null) === 36000
                && ($body['metadata']['orderId'] ?? null) === (string) $order->id;
        });
    }

    public function test_spain_student_checkout_sends_matching_eur_session_and_price_currency(): void
    {
        $this->fakeStrictXPayCheckout();

        // Lowercase 'eur' in DB verifies uppercase normalization across Order, Price, and Session
        $spain = $this->createCountry('Spain', 'ES', 'eur', '€', 0.02, 'foreign');
        $student = $this->createStudentForCountry($spain, 'es.student@wartil.test', '+34600112233');
        $package = $this->createStandardPackage();

        Sanctum::actingAs($student);

        $response = $this->postJson('/api/student/package/buy/xpay', [
            'package_id' => $package->id,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('payment_url', 'https://checkout.xpay.app/session/cs_strict_eur');

        $order = Order::findOrFail($response->json('order_id'));
        $this->assertSame('EUR', $order->currency);
        $this->assertEquals(20.70, (float) $order->amount); // 1150 * 0.90 = 1035 * 0.02 = 20.70 EUR

        Http::assertSent(function (HttpClientRequest $request) use ($order) {
            $body = $request->data();

            return $request->url() === 'https://api.xpay.app/checkout/sessions'
                && ($body['currency'] ?? null) === 'EUR'
                && ($body['lineItems'][0]['priceData']['currency'] ?? null) === 'EUR'
                && ($body['lineItems'][0]['priceData']['unitAmount'] ?? null) === 2070
                && ($body['metadata']['orderId'] ?? null) === (string) $order->id;
        });
    }

    public function test_qatar_student_checkout_sends_matching_qar_session_and_price_currency(): void
    {
        $this->fakeStrictXPayCheckout();

        $qatar = $this->createCountry('Qatar', 'QA', 'QAR', 'ر.ق', 0.075, 'arab');
        $student = $this->createStudentForCountry($qatar, 'qa.student@wartil.test', '+97450112233');
        $package = $this->createStandardPackage();

        Sanctum::actingAs($student);

        $response = $this->postJson('/api/student/package/buy/xpay', [
            'package_id' => $package->id,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('payment_url', 'https://checkout.xpay.app/session/cs_strict_qar');

        $order = Order::findOrFail($response->json('order_id'));
        $this->assertSame('QAR', $order->currency);
        $this->assertEquals(54.00, (float) $order->amount); // 800 * 0.90 = 720 * 0.075 = 54.00 QAR

        Http::assertSent(function (HttpClientRequest $request) use ($order) {
            $body = $request->data();

            return $request->url() === 'https://api.xpay.app/checkout/sessions'
                && ($body['currency'] ?? null) === 'QAR'
                && ($body['lineItems'][0]['priceData']['currency'] ?? null) === 'QAR'
                && ($body['lineItems'][0]['priceData']['unitAmount'] ?? null) === 5400
                && ($body['metadata']['orderId'] ?? null) === (string) $order->id;
        });
    }

    public function test_coupon_with_non_egp_currency_sends_discounted_amount_and_matching_currency(): void
    {
        $this->fakeStrictXPayCheckout();

        $spain = $this->createCountry('Spain', 'ES', 'EUR', '€', 0.02, 'foreign');
        $saudi = $this->createCountry('Saudi Arabia', 'SA', 'SAR', 'ر.س', 0.075, 'arab');
        $package = $this->createStandardPackage();

        $coupon = Coupon::create([
            'code' => 'RAMADAN25',
            'percent' => 25,
            'limit' => 20,
            'used' => 0,
            'status' => 'active',
            'expiry_date' => now()->addDays(15)->toDateString(),
        ]);

        // Spain EUR with 25% coupon: 20.70 * 0.75 = 15.525 => 15.53 EUR (1553 cents)
        $esStudent = $this->createStudentForCountry($spain, 'es.coupon@wartil.test');
        Sanctum::actingAs($esStudent);

        $esRes = $this->postJson('/api/student/package/buy/xpay', [
            'package_id' => $package->id,
            'coupon' => 'ramadan25',
        ])->assertStatus(200);

        $esOrder = Order::findOrFail($esRes->json('order_id'));
        $this->assertSame('EUR', $esOrder->currency);
        $this->assertEquals(15.53, (float) $esOrder->amount);
        $this->assertSame($coupon->id, $esOrder->coupon_id);

        // Saudi SAR with 25% coupon: 54.00 * 0.75 = 40.50 SAR (4050 halalas)
        $saStudent = $this->createStudentForCountry($saudi, 'sa.coupon@wartil.test');
        Sanctum::actingAs($saStudent);

        $saRes = $this->postJson('/api/student/package/buy/xpay', [
            'package_id' => $package->id,
            'coupon' => 'RAMADAN25',
        ])->assertStatus(200);

        $saOrder = Order::findOrFail($saRes->json('order_id'));
        $this->assertSame('SAR', $saOrder->currency);
        $this->assertEquals(40.50, (float) $saOrder->amount);
        $this->assertSame($coupon->id, $saOrder->coupon_id);

        Http::assertSent(function (HttpClientRequest $request) use ($esOrder) {
            $body = $request->data();

            return ($body['metadata']['orderId'] ?? null) === (string) $esOrder->id
                && ($body['currency'] ?? null) === 'EUR'
                && ($body['lineItems'][0]['priceData']['currency'] ?? null) === 'EUR'
                && ($body['lineItems'][0]['priceData']['unitAmount'] ?? null) === 1553;
        });

        Http::assertSent(function (HttpClientRequest $request) use ($saOrder) {
            $body = $request->data();

            return ($body['metadata']['orderId'] ?? null) === (string) $saOrder->id
                && ($body['currency'] ?? null) === 'SAR'
                && ($body['lineItems'][0]['priceData']['currency'] ?? null) === 'SAR'
                && ($body['lineItems'][0]['priceData']['unitAmount'] ?? null) === 4050;
        });
    }

    public function test_gift_card_xpay_checkout_sends_matching_currency_for_non_egp_countries(): void
    {
        $this->fakeStrictXPayCheckout();

        $spain = $this->createCountry('Spain', 'ES', 'EUR', '€', 0.02, 'foreign');
        $qatar = $this->createCountry('Qatar', 'QA', 'QAR', 'ر.ق', 0.075, 'arab');
        $package = $this->createStandardPackage();

        // 1. Spain EUR Gift Card
        $esStudent = $this->createStudentForCountry($spain, 'es.gift@wartil.test');
        Sanctum::actingAs($esStudent);

        $esGiftRes = $this->postJson('/api/gifts/buy', [
            'package_id' => $package->id,
            'recipient_name' => 'أحمد يوسف',
            'occasion' => 'رمضان مبارك',
            'message' => 'هدية مباركة لحفظ القرآن',
        ]);

        $esGiftRes->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('payment_url', 'https://checkout.xpay.app/session/cs_strict_eur');

        $esOrder = Order::findOrFail($esGiftRes->json('order_id'));
        $esGiftCard = GiftCard::findOrFail($esOrder->gift_card_id);
        $this->assertTrue((bool) $esOrder->is_gift);
        $this->assertSame('EUR', $esOrder->currency);
        $this->assertEquals(20.70, (float) $esOrder->amount);
        $this->assertEquals(20.70, (float) $esGiftCard->price);

        // 2. Qatar QAR Gift Card
        $qaStudent = $this->createStudentForCountry($qatar, 'qa.gift@wartil.test');
        Sanctum::actingAs($qaStudent);

        $qaGiftRes = $this->postJson('/api/gifts/buy', [
            'package_id' => $package->id,
            'recipient_name' => 'خالد محمود',
            'occasion' => 'عيد مبارك',
            'message' => 'تقبل الله منا ومنكم',
        ]);

        $qaGiftRes->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('payment_url', 'https://checkout.xpay.app/session/cs_strict_qar');

        $qaOrder = Order::findOrFail($qaGiftRes->json('order_id'));
        $this->assertSame('QAR', $qaOrder->currency);
        $this->assertEquals(54.00, (float) $qaOrder->amount);

        Http::assertSent(function (HttpClientRequest $request) use ($esOrder) {
            $body = $request->data();

            return ($body['metadata']['orderId'] ?? null) === (string) $esOrder->id
                && ($body['currency'] ?? null) === 'EUR'
                && ($body['lineItems'][0]['priceData']['currency'] ?? null) === 'EUR'
                && ($body['lineItems'][0]['priceData']['unitAmount'] ?? null) === 2070;
        });

        Http::assertSent(function (HttpClientRequest $request) use ($qaOrder) {
            $body = $request->data();

            return ($body['metadata']['orderId'] ?? null) === (string) $qaOrder->id
                && ($body['currency'] ?? null) === 'QAR'
                && ($body['lineItems'][0]['priceData']['currency'] ?? null) === 'QAR'
                && ($body['lineItems'][0]['priceData']['unitAmount'] ?? null) === 5400;
        });
    }

    public function test_restricted_allowed_currencies_or_missing_currency_falls_back_consistently_across_order_price_and_session(): void
    {
        $this->fakeStrictXPayCheckout();

        $this->createCountry('Egypt', 'EG', 'EGP', 'ج.م', 1.0, 'egypt');
        $spain = $this->createCountry('Spain', 'ES', 'EUR', '€', 0.02, 'foreign');
        $noCurrencyCountry = $this->createCountry('Unknown', 'XX', null, '', 1.0, 'foreign');
        $package = $this->createStandardPackage();

        // Restrict merchant allowed currencies to EGP only -> EUR cleanly falls back to EGP across Order + Price + Session
        config(['xpay.allowed_currencies' => 'EGP']);

        $esStudent = $this->createStudentForCountry($spain, 'es.restricted@wartil.test');
        Sanctum::actingAs($esStudent);

        $resA = $this->postJson('/api/student/package/buy/xpay', [
            'package_id' => $package->id,
        ])->assertStatus(200);

        $orderA = Order::findOrFail($resA->json('order_id'));
        $this->assertSame('EGP', $orderA->currency);
        $this->assertEquals(1035.00, (float) $orderA->amount);

        // Missing currency_code on country -> defaults to EGP across Order + Price + Session
        config(['xpay.allowed_currencies' => null]);

        $noCurrStudent = $this->createStudentForCountry($noCurrencyCountry, 'nocurr@wartil.test');
        Sanctum::actingAs($noCurrStudent);

        $resB = $this->postJson('/api/student/package/buy/xpay', [
            'package_id' => $package->id,
        ])->assertStatus(200);

        $orderB = Order::findOrFail($resB->json('order_id'));
        $this->assertSame('EGP', $orderB->currency);
        $this->assertEquals(1035.00, (float) $orderB->amount);

        Http::assertSent(function (HttpClientRequest $request) use ($orderA) {
            $body = $request->data();

            return ($body['metadata']['orderId'] ?? null) === (string) $orderA->id
                && ($body['currency'] ?? null) === 'EGP'
                && ($body['lineItems'][0]['priceData']['currency'] ?? null) === 'EGP'
                && ($body['lineItems'][0]['priceData']['unitAmount'] ?? null) === 103500;
        });

        Http::assertSent(function (HttpClientRequest $request) use ($orderB) {
            $body = $request->data();

            return ($body['metadata']['orderId'] ?? null) === (string) $orderB->id
                && ($body['currency'] ?? null) === 'EGP'
                && ($body['lineItems'][0]['priceData']['currency'] ?? null) === 'EGP'
                && ($body['lineItems'][0]['priceData']['unitAmount'] ?? null) === 103500;
        });
    }
}

