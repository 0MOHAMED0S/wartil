<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Package;
use App\Models\Student;
use App\Models\User;
use App\Models\UserPackage;
use App\Services\PayTabsService;
use App\Services\XPayService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

class StudentBuyPackageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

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
            $table->string('currency_name')->default('Egyptian Pound');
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
            $table->foreignId('package_id');
            $table->decimal('remaining_minutes', 8, 2)->default(0);
            $table->timestamp('expires_at')->nullable();
            $table->string('status')->default('active');
            $table->boolean('is_gift')->default(false);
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
            $table->string('status')->default('pending');
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    private function createStudent(string $currencyCode = 'EGP', float $rateToUsd = 1.0, string $region = 'egypt'): User
    {
        $country = Country::create([
            'name'            => 'Country ' . $currencyCode,
            'code'            => substr($currencyCode, 0, 2),
            'currency_code'   => $currencyCode,
            'currency_name'   => $currencyCode,
            'currency_symbol' => $currencyCode,
            'rate_to_usd'     => $rateToUsd,
            'region'          => $region,
            'status'          => true,
        ]);

        $user = User::create([
            'name'     => 'Student User',
            'email'    => uniqid('student_', true) . '@example.com',
            'password' => bcrypt('password'),
            'role'     => 'student',
        ]);

        Student::create([
            'user_id'    => $user->id,
            'country_id' => $country->id,
        ]);

        return $user->fresh(['studentProfile.country', 'country']);
    }

    public function test_buy_package_applies_package_discount_without_coupon(): void
    {
        $user = $this->createStudent('EGP', 50.0, 'egypt');
        Sanctum::actingAs($user);

        $package = Package::create([
            'name'          => 'Discounted Egypt Package',
            'egypt_price'   => 10.00,
            'arab_price'    => 20.00,
            'foreign_price' => 30.00,
            'discount'      => 20, // 20% off => 8.00 USD => 400.00 EGP
            'base_minutes'  => 100,
            'bonus_minutes' => 10,
            'validity_days' => 30,
            'description'   => 'Test package',
            'status'        => 'active',
        ]);

        $payTabsMock = Mockery::mock(PayTabsService::class);
        $payTabsMock->shouldReceive('createPayment')
            ->once()
            ->withArgs(function (Order $order, User $passedUser) use ($user) {
                return (float) $order->amount === 400.00
                    && $order->currency === 'EGP'
                    && $passedUser->id === $user->id;
            })
            ->andReturn(['redirect_url' => 'https://paytabs.test/checkout/1']);

        $this->app->instance(PayTabsService::class, $payTabsMock);

        $response = $this->postJson('/api/student/package/buy', [
            'package_id' => $package->id,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('payment_url', 'https://paytabs.test/checkout/1');

        $this->assertDatabaseHas('orders', [
            'user_id'    => $user->id,
            'package_id' => $package->id,
            'amount'     => 400.00,
            'currency'   => 'EGP',
            'coupon_id'  => null,
        ]);
    }

    public function test_buy_package_applies_package_discount_first_then_coupon(): void
    {
        $user = $this->createStudent('SAR', 3.75, 'arab');
        Sanctum::actingAs($user);

        $package = Package::create([
            'name'          => 'Arab Discount + Coupon',
            'egypt_price'   => 10.00,
            'arab_price'    => 100.00, // 20% package discount => 80.00 USD => 300.00 SAR; then 10% coupon => 270.00 SAR
            'foreign_price' => 120.00,
            'discount'      => 20,
            'base_minutes'  => 120,
            'bonus_minutes' => 0,
            'validity_days' => 30,
            'description'   => 'Test package',
            'status'        => 'active',
        ]);

        $coupon = Coupon::create([
            'code'        => 'SAVE10',
            'percent'     => 10,
            'limit'       => 5,
            'used'        => 0,
            'status'      => 'active',
            'expiry_date' => now()->addDays(7)->toDateString(),
        ]);

        $payTabsMock = Mockery::mock(PayTabsService::class);
        $payTabsMock->shouldReceive('createPayment')
            ->once()
            ->withArgs(function (Order $order) {
                return (float) $order->amount === 270.00
                    && $order->currency === 'SAR';
            })
            ->andReturn(['redirect_url' => 'https://paytabs.test/checkout/2']);

        $this->app->instance(PayTabsService::class, $payTabsMock);

        $response = $this->postJson('/api/student/package/buy', [
            'package_id' => $package->id,
            'coupon'     => 'SAVE10',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('payment_url', 'https://paytabs.test/checkout/2');

        $this->assertDatabaseHas('orders', [
            'user_id'    => $user->id,
            'package_id' => $package->id,
            'coupon_id'  => $coupon->id,
            'amount'     => 270.00,
            'currency'   => 'SAR',
        ]);
    }

    public function test_buy_package_without_package_discount_applies_only_coupon(): void
    {
        $user = $this->createStudent('USD', 1.0, 'foreign');
        Sanctum::actingAs($user);

        $package = Package::create([
            'name'          => 'No Discount Package',
            'egypt_price'   => 10.00,
            'arab_price'    => 20.00,
            'foreign_price' => 40.00,
            'discount'      => 0,
            'base_minutes'  => 60,
            'bonus_minutes' => 5,
            'validity_days' => 30,
            'description'   => 'Test package',
            'status'        => 'active',
        ]);

        $coupon = Coupon::create([
            'code'        => 'SAVE25',
            'percent'     => 25,
            'limit'       => 5,
            'used'        => 0,
            'status'      => 'active',
            'expiry_date' => now()->addDays(7)->toDateString(),
        ]);

        $payTabsMock = Mockery::mock(PayTabsService::class);
        $payTabsMock->shouldReceive('createPayment')
            ->once()
            ->withArgs(function (Order $order) {
                return (float) $order->amount === 30.00
                    && $order->currency === 'USD';
            })
            ->andReturn(['redirect_url' => 'https://paytabs.test/checkout/3']);

        $this->app->instance(PayTabsService::class, $payTabsMock);

        $response = $this->postJson('/api/student/package/buy', [
            'package_id' => $package->id,
            'coupon'     => 'SAVE25',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('payment_url', 'https://paytabs.test/checkout/3');

        $this->assertDatabaseHas('orders', [
            'user_id'   => $user->id,
            'coupon_id' => $coupon->id,
            'amount'    => 30.00,
        ]);
    }

    public function test_buy_package_with_100_percent_package_discount_activates_free_without_consuming_coupon(): void
    {
        $user = $this->createStudent('EGP', 1.0, 'egypt');
        Sanctum::actingAs($user);

        $package = Package::create([
            'name'          => 'Free Promo Package',
            'egypt_price'   => 100.00,
            'arab_price'    => 100.00,
            'foreign_price' => 100.00,
            'discount'      => 100,
            'base_minutes'  => 30,
            'bonus_minutes' => 15,
            'validity_days' => 15,
            'description'   => '100% off promo',
            'status'        => 'active',
        ]);

        $coupon = Coupon::create([
            'code'        => 'EXTRA10',
            'percent'     => 10,
            'limit'       => 5,
            'used'        => 0,
            'status'      => 'active',
            'expiry_date' => now()->addDays(7)->toDateString(),
        ]);

        $payTabsMock = Mockery::mock(PayTabsService::class);
        $payTabsMock->shouldNotReceive('createPayment');
        $this->app->instance(PayTabsService::class, $payTabsMock);

        $response = $this->postJson('/api/student/package/buy', [
            'package_id' => $package->id,
            'coupon'     => 'EXTRA10',
        ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('user_packages', [
            'user_id'           => $user->id,
            'package_id'        => $package->id,
            'remaining_minutes' => 45,
            'status'            => 'active',
        ]);

        $this->assertSame(0, $coupon->fresh()->used);
        $this->assertSame(0, Order::count());
    }

    public function test_xpay_buy_package_applies_package_discount_like_dashboard(): void
    {
        $user = $this->createStudent('EGP', 1.0, 'egypt');
        Sanctum::actingAs($user);

        $package = Package::create([
            'name'          => 'باقة بشائر',
            'egypt_price'   => 400.00,
            'arab_price'    => 800.00,
            'foreign_price' => 1150.00,
            'discount'      => 10, // 10% off => 360.00 EGP
            'base_minutes'  => 120,
            'bonus_minutes' => 0,
            'validity_days' => 30,
            'description'   => 'Test package',
            'status'        => 'active',
        ]);

        $xpayMock = Mockery::mock(XPayService::class);
        $xpayMock->shouldReceive('createPayment')
            ->once()
            ->withArgs(function (Order $order, User $passedUser) use ($user) {
                return (float) $order->amount === 360.00
                    && $order->currency === 'EGP'
                    && $passedUser->id === $user->id;
            })
            ->andReturn(['url' => 'https://xpay.test/checkout/92']);

        $this->app->instance(XPayService::class, $xpayMock);

        $response = $this->postJson('/api/student/package/buy/xpay', [
            'package_id' => $package->id,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('payment_url', 'https://xpay.test/checkout/92');

        $this->assertDatabaseHas('orders', [
            'user_id'    => $user->id,
            'package_id' => $package->id,
            'amount'     => 360.00,
            'currency'   => 'EGP',
        ]);
    }

    public function test_xpay_and_coupon_preview_apply_package_discount_then_coupon(): void
    {
        $user = $this->createStudent('EGP', 1.0, 'egypt');
        Sanctum::actingAs($user);

        $package = Package::create([
            'name'          => 'باقة بشائر مع كوبون',
            'egypt_price'   => 400.00,
            'arab_price'    => 800.00,
            'foreign_price' => 1150.00,
            'discount'      => 10, // 360.00
            'base_minutes'  => 120,
            'bonus_minutes' => 0,
            'validity_days' => 30,
            'description'   => 'Test package',
            'status'        => 'active',
        ]);

        $coupon = Coupon::create([
            'code'        => 'BASH10',
            'percent'     => 10, // 10% off 360 => 324.00
            'limit'       => 5,
            'used'        => 0,
            'status'      => 'active',
            'expiry_date' => now()->addDays(7)->toDateString(),
        ]);

        $previewResponse = $this->postJson("/api/student/package/{$package->id}/coupon", [
            'coupon' => 'BASH10',
        ]);

        $previewResponse->assertStatus(200)
            ->assertJsonPath('data.converted_price', 360)
            ->assertJsonPath('data.discount_amount', 36)
            ->assertJsonPath('data.final_price', 324);

        $xpayMock = Mockery::mock(XPayService::class);
        $xpayMock->shouldReceive('createPayment')
            ->once()
            ->withArgs(fn (Order $order) => (float) $order->amount === 324.00 && $order->currency === 'EGP')
            ->andReturn(['url' => 'https://xpay.test/checkout/93']);

        $this->app->instance(XPayService::class, $xpayMock);

        $buyResponse = $this->postJson('/api/student/package/buy/xpay', [
            'package_id' => $package->id,
            'coupon'     => 'BASH10',
        ]);

        $buyResponse->assertStatus(200);
        $this->assertDatabaseHas('orders', [
            'user_id'    => $user->id,
            'package_id' => $package->id,
            'coupon_id'  => $coupon->id,
            'amount'     => 324.00,
        ]);
    }

    public function test_packages_index_handles_regular_and_100_percent_discount(): void
    {
        $user = $this->createStudent('EGP', 1.0, 'egypt');
        Sanctum::actingAs($user);

        Package::create([
            'name'          => 'Regular Discount',
            'egypt_price'   => 400.00,
            'discount'      => 10,
            'base_minutes'  => 100,
            'validity_days' => 30,
            'status'        => 'active',
        ]);

        Package::create([
            'name'          => 'Full Free Discount',
            'egypt_price'   => 400.00,
            'discount'      => 100,
            'base_minutes'  => 50,
            'validity_days' => 15,
            'status'        => 'active',
        ]);

        $response = $this->getJson('/api/student/packages');

        $response->assertStatus(200)
            ->assertJsonPath('packages.data.0.local_original_price', 400)
            ->assertJsonPath('packages.data.0.local_final_price', 360)
            ->assertJsonPath('packages.data.1.local_original_price', 400)
            ->assertJsonPath('packages.data.1.local_final_price', 0);
    }
}

