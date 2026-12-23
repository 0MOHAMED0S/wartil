<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\Package;
use App\Models\Setting;
use App\Models\Student;
use App\Models\User;
use App\Models\UserPackage;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StudentWalletAndPackagesTest extends TestCase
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
            $table->unsignedInteger('bonus_minutes')->default(0);
            $table->unsignedInteger('validity_days')->default(30);
            $table->text('description')->nullable();
            $table->string('status')->default('active');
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

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('teacher_application_status')->default('open');
            $table->boolean('free_minutes_enabled')->default(true);
            $table->decimal('free_minutes_amount', 8, 2)->default(10);
            $table->integer('free_minutes_validity_days')->default(30);
            $table->timestamps();
        });

        Schema::create('call_sessions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('student_id');
            $table->string('status')->default('ended');
            $table->unsignedInteger('duration_minutes')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamps();
        });

        Schema::create('slot_bookings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('teacher_slot_id')->default(1);
            $table->unsignedInteger('deducted_minutes')->default(0);
            $table->string('status')->default('scheduled');
            $table->timestamps();
        });

        Schema::create('gift_cards', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sender_id')->nullable();
            $table->unsignedBigInteger('claimed_by_user_id')->nullable();
            $table->unsignedBigInteger('package_id')->nullable();
            $table->unsignedInteger('minutes')->default(0);
            $table->string('occasion')->nullable();
            $table->string('status')->default('pending');
            $table->timestamp('claimed_at')->nullable();
            $table->timestamps();
        });
    }

    private function createStudentWithCountry(): User
    {
        $country = Country::create([
            'name' => 'Egypt',
            'code' => 'EG',
            'currency_code' => 'EGP',
            'currency_name' => 'Egyptian Pound',
            'currency_symbol' => 'ج.م',
            'rate_to_usd' => 50,
            'region' => 'egypt',
            'status' => true,
        ]);

        $user = User::create([
            'name' => 'Mohamed Student',
            'email' => 'student@example.com',
            'password' => Hash::make('password123'),
            'role' => 'student',
        ]);

        Student::create([
            'user_id' => $user->id,
            'country_id' => $country->id,
        ]);

        return $user;
    }

    public function test_free_signup_minutes_appear_in_profile_wallet_and_user_packages(): void
    {
        Setting::create([
            'teacher_application_status' => 'open',
            'free_minutes_enabled' => true,
            'free_minutes_amount' => 10,
            'free_minutes_validity_days' => 30,
        ]);

        $user = $this->createStudentWithCountry();

        UserPackage::create([
            'user_id' => $user->id,
            'package_id' => null,
            'remaining_minutes' => 10,
            'expires_at' => now()->addDays(30),
            'status' => 'active',
            'is_gift' => true,
        ]);

        Sanctum::actingAs($user);

        // 1. Profile still reports 10 available minutes
        $this->getJson('/api/student/profile')
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.statistics.available_minutes', 10);

        // 2. Wallet reports 10 available & 10 original minutes (was returning 0)
        $this->getJson('/api/student/wallet')
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.summary.available_minutes', 10)
            ->assertJsonPath('data.summary.total_original_minutes', 10)
            ->assertJsonPath('data.summary.balance_text', 'الرصيد المتبقي 10 من أصل 10 دقيقة')
            ->assertJsonPath('data.summary.used_minutes', 0)
            ->assertJsonPath('data.summary.expired_minutes', 0)
            ->assertJsonCount(1, 'data.packages_details')
            ->assertJsonPath('data.packages_details.0.package_name', 'دقائق مجانية')
            ->assertJsonPath('data.packages_details.0.remaining', 10)
            ->assertJsonPath('data.packages_details.0.total_original', 10)
            ->assertJsonPath('data.packages_details.0.text_format', '10 دقيقة من أصل 10');

        // 3. Wallet transactions shows +10 دقيقة free grant
        $this->getJson('/api/student/wallet/transactions')
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'دقائق مجانية')
            ->assertJsonPath('data.0.minutes', '+10 دقيقة')
            ->assertJsonPath('data.0.icon_type', 'gift_received');

        // 4. User packages returns 10 across summary & includes the free-minutes item
        $this->getJson('/api/student/user-packages?page=1&per_page=5')
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('country', 'Egypt')
            ->assertJsonPath('summary.total_original_minutes', 10)
            ->assertJsonPath('summary.total_remaining_minutes', 10)
            ->assertJsonPath('summary.total_active_remaining_minutes', 10)
            ->assertJsonCount(1, 'packages.data')
            ->assertJsonPath('packages.data.0.remaining_minutes', 10)
            ->assertJsonPath('packages.data.0.is_free', true)
            ->assertJsonPath('packages.data.0.package.name', 'دقائق مجانية')
            ->assertJsonPath('packages.data.0.package.base_minutes', 10);
    }

    public function test_combined_partially_used_free_minutes_and_paid_package_totals_match(): void
    {
        Setting::create([
            'teacher_application_status' => 'open',
            'free_minutes_enabled' => true,
            'free_minutes_amount' => 10,
            'free_minutes_validity_days' => 30,
        ]);

        $user = $this->createStudentWithCountry();

        // Student used 4 out of 10 free minutes
        UserPackage::create([
            'user_id' => $user->id,
            'package_id' => null,
            'remaining_minutes' => 6,
            'expires_at' => now()->addDays(25),
            'status' => 'active',
            'is_gift' => true,
        ]);

        DB::table('call_sessions')->insert([
            'student_id' => $user->id,
            'status' => 'ended',
            'duration_minutes' => 4,
            'started_at' => now()->subHour(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Plus an active paid package (100 base + 20 bonus = 120)
        $paidPackage = Package::create([
            'name' => 'باقة بشائر',
            'egypt_price' => 10,
            'arab_price' => 15,
            'foreign_price' => 20,
            'discount' => 10,
            'base_minutes' => 100,
            'bonus_minutes' => 20,
            'validity_days' => 30,
            'description' => 'باقة 120 دقيقة',
            'status' => 'active',
        ]);

        UserPackage::create([
            'user_id' => $user->id,
            'package_id' => $paidPackage->id,
            'remaining_minutes' => 120,
            'expires_at' => now()->addDays(30),
            'status' => 'active',
            'is_gift' => false,
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/student/wallet')
            ->assertOk()
            ->assertJsonPath('data.summary.available_minutes', 126)
            ->assertJsonPath('data.summary.total_original_minutes', 130)
            ->assertJsonPath('data.summary.used_minutes', 4)
            ->assertJsonPath('data.summary.balance_text', 'الرصيد المتبقي 126 من أصل 130 دقيقة')
            ->assertJsonCount(2, 'data.packages_details');

        $this->getJson('/api/student/user-packages')
            ->assertOk()
            ->assertJsonPath('summary.total_original_minutes', 130)
            ->assertJsonPath('summary.total_remaining_minutes', 126)
            ->assertJsonPath('summary.total_active_remaining_minutes', 126)
            ->assertJsonCount(2, 'packages.data');
    }

    public function test_orphaned_deleted_package_is_excluded_while_expired_free_minutes_are_tracked(): void
    {
        Setting::create([
            'teacher_application_status' => 'open',
            'free_minutes_enabled' => true,
            'free_minutes_amount' => 10,
            'free_minutes_validity_days' => 30,
        ]);

        $user = $this->createStudentWithCountry();

        // Expired free minutes (status already past expiry date)
        UserPackage::create([
            'user_id' => $user->id,
            'package_id' => null,
            'remaining_minutes' => 10,
            'expires_at' => now()->subDay(),
            'status' => 'expired',
            'is_gift' => true,
        ]);

        // Orphaned UserPackage whose package_id no longer exists
        UserPackage::create([
            'user_id' => $user->id,
            'package_id' => 99999,
            'remaining_minutes' => 50,
            'expires_at' => now()->addDays(10),
            'status' => 'active',
            'is_gift' => false,
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/student/wallet')
            ->assertOk()
            ->assertJsonPath('data.summary.available_minutes', 0)
            ->assertJsonPath('data.summary.expired_minutes', 10)
            ->assertJsonCount(1, 'data.packages_details');

        $this->getJson('/api/student/user-packages')
            ->assertOk()
            ->assertJsonPath('summary.total_original_minutes', 10)
            ->assertJsonPath('summary.total_remaining_minutes', 10)
            ->assertJsonPath('summary.total_active_remaining_minutes', 0)
            ->assertJsonCount(1, 'packages.data');
    }

    public function test_wallet_transactions_distinguishes_admin_gifted_package_from_purchased_package(): void
    {
        Setting::create([
            'teacher_application_status' => 'open',
            'free_minutes_enabled' => true,
            'free_minutes_amount' => 10,
            'free_minutes_validity_days' => 30,
        ]);

        $user = $this->createStudentWithCountry();

        $purchasedPackage = Package::create([
            'name' => 'باقة بشائر',
            'egypt_price' => 10,
            'arab_price' => 15,
            'foreign_price' => 20,
            'discount' => 0,
            'base_minutes' => 100,
            'bonus_minutes' => 20,
            'validity_days' => 30,
            'description' => 'باقة مشتراة',
            'status' => 'active',
        ]);

        $giftedPackage = Package::create([
            'name' => 'باقة الإتقان',
            'egypt_price' => 20,
            'arab_price' => 30,
            'foreign_price' => 40,
            'discount' => 0,
            'base_minutes' => 60,
            'bonus_minutes' => 30,
            'validity_days' => 30,
            'description' => 'باقة هدية من الإدارة',
            'status' => 'active',
        ]);

        // 1. Purchased package (is_gift = false, as created by StudentXPayController / StudentBuyPackageController)
        $purchasedUp = UserPackage::create([
            'user_id' => $user->id,
            'package_id' => $purchasedPackage->id,
            'remaining_minutes' => 120,
            'expires_at' => now()->addDays(30),
            'status' => 'active',
            'is_gift' => false,
        ]);
        $purchasedUp->forceFill(['created_at' => now()->subMinutes(10)])->save();

        // 2. Admin-gifted package (exact same columns as Admin\StudentsController::giftPackage)
        $giftedUp = UserPackage::create([
            'user_id' => $user->id,
            'package_id' => $giftedPackage->id,
            'remaining_minutes' => $giftedPackage->base_minutes + $giftedPackage->bonus_minutes,
            'expires_at' => now()->addDays($giftedPackage->validity_days),
            'status' => 'active',
            'is_gift' => true,
        ]);
        $giftedUp->forceFill(['created_at' => now()->subMinutes(5)])->save();

        // 3. Free signup welcome minutes (package_id = null, is_gift = true)
        $freeUp = UserPackage::create([
            'user_id' => $user->id,
            'package_id' => null,
            'remaining_minutes' => 10,
            'expires_at' => now()->addDays(30),
            'status' => 'active',
            'is_gift' => true,
        ]);
        $freeUp->forceFill(['created_at' => now()->subMinutes(15)])->save();

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/student/wallet/transactions');

        $response
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'تم جلب سجل العمليات بنجاح.')
            ->assertJsonCount(3, 'data');

        $items = collect($response->json('data'));
        $expectedKeys = ['id', 'title', 'subtitle', 'minutes', 'type', 'datetime', 'icon_type'];

        // Admin-gifted package (newest, index 0)
        $giftItem = $items->firstWhere('id', $giftedUp->id);
        $this->assertNotNull($giftItem);
        $this->assertSame($expectedKeys, array_keys($giftItem));
        $this->assertSame('هدية من الإدارة: باقة الإتقان', $giftItem['title']);
        $this->assertSame('باقة هدية مضافة لحسابك', $giftItem['subtitle']);
        $this->assertSame('+90 دقيقة', $giftItem['minutes']);
        $this->assertSame('in', $giftItem['type']);
        $this->assertSame('gift_received', $giftItem['icon_type']);
        $this->assertIsInt($giftItem['id']);
        $this->assertIsString($giftItem['datetime']);

        // Purchased package (unchanged labels & contract)
        $purchaseItem = $items->firstWhere('id', $purchasedUp->id);
        $this->assertNotNull($purchaseItem);
        $this->assertSame($expectedKeys, array_keys($purchaseItem));
        $this->assertSame('شراء باقة: باقة بشائر', $purchaseItem['title']);
        $this->assertSame('إضافة رصيد دقائق', $purchaseItem['subtitle']);
        $this->assertSame('+120 دقيقة', $purchaseItem['minutes']);
        $this->assertSame('in', $purchaseItem['type']);
        $this->assertSame('purchase', $purchaseItem['icon_type']);

        // Free signup minutes (unchanged labels & contract)
        $freeItem = $items->firstWhere('id', $freeUp->id);
        $this->assertNotNull($freeItem);
        $this->assertSame($expectedKeys, array_keys($freeItem));
        $this->assertSame('دقائق مجانية', $freeItem['title']);
        $this->assertSame('رصيد ترحيبي مجاني', $freeItem['subtitle']);
        $this->assertSame('+10 دقيقة', $freeItem['minutes']);
        $this->assertSame('in', $freeItem['type']);
        $this->assertSame('gift_received', $freeItem['icon_type']);
    }
}
