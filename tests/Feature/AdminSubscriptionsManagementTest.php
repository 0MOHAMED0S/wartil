<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\Coupon;
use App\Models\GiftCard;
use App\Models\Order;
use App\Models\Package;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminSubscriptionsManagementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow();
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

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 10)->nullable();
            $table->string('currency_code', 10)->default('EGP');
            $table->string('currency_name')->nullable();
            $table->string('currency_symbol', 10)->default('ج.م');
            $table->decimal('rate_to_usd', 10, 4)->default(1.0);
            $table->string('phone_code', 10)->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('country_id')->nullable();
            $table->string('phone')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->string('gender')->default('male');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->decimal('egypt_price', 10, 2)->default(0);
            $table->decimal('arab_price', 10, 2)->default(0);
            $table->decimal('foreign_price', 10, 2)->default(0);
            $table->decimal('discount', 5, 2)->default(0);
            $table->unsignedInteger('base_minutes')->default(60);
            $table->unsignedInteger('bonus_minutes')->default(0);
            $table->unsignedInteger('validity_days')->default(30);
            $table->text('description')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->decimal('percent', 5, 2)->default(0);
            $table->unsignedInteger('limit')->default(100);
            $table->unsignedInteger('used')->default(0);
            $table->string('status')->default('active');
            $table->date('expiry_date')->nullable();
            $table->timestamps();
        });

        Schema::create('gift_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sender_id');
            $table->foreignId('package_id')->nullable();
            $table->integer('minutes')->default(60);
            $table->decimal('price', 10, 2)->default(0);
            $table->string('recipient_name')->default('مستلم');
            $table->string('occasion')->default('تخرج');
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
            $table->string('currency', 10)->default('EGP');
            $table->string('paymob_order_id')->nullable();
            $table->string('transaction_id')->nullable();
            $table->foreignId('coupon_id')->nullable();
            $table->string('status')->default('pending');
            $table->boolean('is_gift')->default(false);
            $table->foreignId('gift_card_id')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function createUser(string $role, string $email, string $name): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('Password123!'),
            'role' => $role,
            'privacy_agree' => true,
        ]);
    }

    private function createStudent(
        string $name,
        string $email,
        ?Country $country = null,
        ?string $photoPath = null,
        ?string $phone = null
    ): User {
        $user = $this->createUser('student', $email, $name);
        Student::create([
            'user_id' => $user->id,
            'country_id' => $country?->id,
            'phone' => $phone,
            'profile_photo_path' => $photoPath,
            'gender' => 'male',
        ]);

        return $user;
    }

    public function test_access_control_protects_admin_subscriptions_route(): void
    {
        $this->get(route('admin.subscriptions'))->assertRedirect(route('admin.login'));

        $student = $this->createStudent('طالب عادي', 'student@wartil.com');
        $this->actingAs($student)->get(route('admin.subscriptions'))->assertForbidden();
    }

    public function test_exact_financial_kpis_high_value_orders_multi_currency_gifts_and_pagination(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 18, 16, 0, 0));

        $admin = $this->createUser('admin', 'admin@wartil.com', 'Admin');

        $egypt = Country::create(['name' => 'مصر', 'code' => 'EG', 'currency_code' => 'EGP', 'rate_to_usd' => 1.0]);
        $saudi = Country::create(['name' => 'السعودية', 'code' => 'SA', 'currency_code' => 'SAR', 'rate_to_usd' => 0.08]);
        $usa = Country::create(['name' => 'أمريكا', 'code' => 'US', 'currency_code' => 'USD', 'rate_to_usd' => 0.02]);
        $unusedCountry = Country::create(['name' => 'الأردن', 'code' => 'JO', 'currency_code' => 'JOD', 'rate_to_usd' => 0.015]);

        $pkgLarge = Package::create([
            'name' => 'باقة كبرى',
            'egypt_price' => 2000.00,
            'arab_price' => 2500.00,
            'foreign_price' => 3000.00,
            'base_minutes' => 600,
            'bonus_minutes' => 60,
            'validity_days' => 90,
        ]);
        $pkgBasic = Package::create([
            'name' => 'باقة بشائر',
            'egypt_price' => 400.00,
            'arab_price' => 800.00,
            'foreign_price' => 1000.00,
            'base_minutes' => 120,
            'bonus_minutes' => 15,
            'validity_days' => 30,
        ]);
        $unusedPackage = Package::create([
            'name' => 'باقة غير مستخدمة',
            'egypt_price' => 300.00,
            'arab_price' => 500.00,
            'foreign_price' => 700.00,
        ]);

        $coupon = Coupon::create(['code' => 'SAVE25', 'percent' => 25]);

        $studentEg = $this->createStudent('أحمد المصري', 'eg@wartil.com', $egypt, 'students/eg.jpg', '01011112222');
        $studentSa = $this->createStudent('فهد السعودي', 'sa@wartil.com', $saudi, 'https://cdn.wartil.com/sa.png', '0551111222');
        $studentUs = $this->createStudent('John Doe', 'us@wartil.com', $usa);

        // 1. 6 regular paid EGP orders on page 2 (6 * 400 = 2,400 EGP, 0 discount)
        for ($i = 1; $i <= 6; $i++) {
            Order::create([
                'user_id' => $studentEg->id,
                'package_id' => $pkgBasic->id,
                'country_id' => $egypt->id,
                'amount' => 400.00,
                'currency' => 'EGP',
                'transaction_id' => "TX-REG-{$i}",
                'status' => 'paid',
                'is_gift' => false,
            ]);
        }

        // 2. 5 pending orders (including a pending gift order -> MUST NOT count in revenue/discounts/gift_orders_count)
        for ($i = 1; $i <= 5; $i++) {
            Order::create([
                'user_id' => $studentEg->id,
                'package_id' => $pkgLarge->id,
                'country_id' => $egypt->id,
                'amount' => 1000.00,
                'currency' => 'EGP',
                'transaction_id' => "TX-PEND-{$i}",
                'status' => 'pending',
                'is_gift' => $i === 1,
            ]);
        }

        // 3. 3 failed orders (MUST NOT count in revenue/discounts)
        for ($i = 1; $i <= 3; $i++) {
            Order::create([
                'user_id' => $studentSa->id,
                'package_id' => $pkgBasic->id,
                'country_id' => $saudi->id,
                'amount' => 64.00,
                'currency' => 'SAR',
                'transaction_id' => "TX-FAIL-{$i}",
                'status' => 'failed',
            ]);
        }

        // 4. Paid Gift Card order (360 EGP on 400 EGP pkg -> 40 EGP discount)
        $giftCard = GiftCard::create([
            'sender_id' => $studentEg->id,
            'package_id' => $pkgBasic->id,
            'minutes' => 135,
            'price' => 360.00,
            'recipient_name' => 'عمر بن الخطاب',
            'occasion' => 'نجاح',
            'coupon_code' => 'GFT-ABC123',
            'payment_status' => 'paid',
            'status' => 'active',
        ]);
        $giftOrder = Order::create([
            'user_id' => $studentEg->id,
            'package_id' => $pkgBasic->id,
            'country_id' => $egypt->id,
            'amount' => 360.00,
            'currency' => 'EGP',
            'transaction_id' => 'TX-GIFT-PAID',
            'status' => 'paid',
            'is_gift' => true,
            'gift_card_id' => $giftCard->id,
        ]);

        // 5. Multi-currency US paid order (20.00 USD / 0.02 = 1,000 EGP, 0 discount)
        Order::create([
            'user_id' => $studentUs->id,
            'package_id' => $pkgBasic->id,
            'country_id' => $usa->id,
            'amount' => 20.00,
            'currency' => 'USD',
            'transaction_id' => 'TX-US-PAID',
            'status' => 'paid',
        ]);

        // 6. Multi-currency Saudi paid order (57.60 SAR / 0.08 = 720 EGP on 800 EGP arab_price -> 80 EGP discount)
        Order::create([
            'user_id' => $studentSa->id,
            'package_id' => $pkgBasic->id,
            'country_id' => $saudi->id,
            'amount' => 57.60,
            'currency' => 'SAR',
            'transaction_id' => 'TX-SA-PAID',
            'status' => 'paid',
        ]);

        // 7. High-value (>= 1,000 EGP) Egyptian paid order with coupon (1,500 EGP on 2,000 EGP -> 500 EGP / 25% discount)
        $highValueOrder = Order::create([
            'user_id' => $studentEg->id,
            'package_id' => $pkgLarge->id,
            'country_id' => $egypt->id,
            'amount' => 1500.00,
            'currency' => 'EGP',
            'transaction_id' => 'TX-HIGH-1500',
            'paymob_order_id' => 'PM-9001',
            'coupon_id' => $coupon->id,
            'status' => 'paid',
        ]);

        // Request Page 1 (per_page=10)
        $this->assertTrue(
            in_array('subscriptions.blade.php', scandir(resource_path('views/dashboard')), true),
            'View filename must be exact lowercase subscriptions.blade.php for Linux case-sensitive filesystems.'
        );
        $page1 = $this->actingAs($admin)->get(route('admin.subscriptions', ['per_page' => 10]));
        $page1->assertOk()->assertViewIs('dashboard.subscriptions');

        // Exact server-side KPI totals across ALL 18 orders (NOT just the 10 on page 1!)
        $stats = $page1->viewData('stats');
        $this->assertSame(5980.0, $stats['net_revenue_egp']);
        $this->assertSame(620.0, $stats['total_discounts_egp']);
        $this->assertSame(598.0, $stats['avg_order_value_egp']);
        $this->assertSame(10, $stats['success_orders']);
        $this->assertSame(5, $stats['pending_orders']);
        $this->assertSame(3, $stats['failed_orders']);
        $this->assertSame(18, $stats['total_orders']);
        $this->assertSame(1, $stats['gift_orders_count']);
        $this->assertSame(['paid' => 10, 'pending' => 5, 'failed' => 3], $stats['status_counts']);

        // Pagination check
        $paginator = $page1->viewData('orders');
        $this->assertSame(18, $paginator->total());
        $this->assertCount(10, $paginator->items());
        $this->assertSame(2, $paginator->lastPage());
        $this->assertStringContainsString('per_page=10', (string) $paginator->nextPageUrl());

        $page2 = $this->actingAs($admin)->get(route('admin.subscriptions', ['per_page' => 10, 'page' => 2]));
        $page2->assertOk();
        $this->assertCount(8, $page2->viewData('orders')->items());

        // High-value order payload uses exact raw numeric values (immune to comma parseFloat bug) + real order_id & user_id
        $payload = $page1->viewData('ordersPayload');
        $hv = $payload[$highValueOrder->id];
        $this->assertSame($highValueOrder->id, $hv['order_id']);
        $this->assertSame($studentEg->id, $hv['user_id']);
        $this->assertSame(2000.0, $hv['price_before_egp_raw']);
        $this->assertSame(1500.0, $hv['price_after_egp_raw']);
        $this->assertSame(500.0, $hv['discount_amount_egp_raw']);
        $this->assertSame(25, $hv['discount_percent_raw']);
        $this->assertSame('1,500.00', $hv['price_after_egp']);
        $this->assertSame('Paymob', $hv['gateway_label']);

        // Gift order metadata exposed accurately
        $giftItem = $payload[$giftOrder->id];
        $this->assertTrue($giftItem['is_gift']);
        $this->assertSame('عمر بن الخطاب', $giftItem['gift_recipient']);
        $this->assertSame('GFT-ABC123', $giftItem['gift_coupon_code']);
        $this->assertSame('XPay', $giftItem['gateway_label']);

        // Country & Package dropdowns include FULL DB catalog (not just page 1 rows)
        $this->assertTrue($page1->viewData('countries')->pluck('id')->contains($unusedCountry->id));
        $this->assertTrue($page1->viewData('packages')->pluck('id')->contains($unusedPackage->id));

        // Verify broken client-side KPI overwrite, parseFloat comma bug, inline json_encode, and PayTabs label are gone
        $html = $page1->getContent();
        $this->assertStringContainsString('5,980.00', $html);
        $this->assertStringNotContainsString('runFilters', $html);
        $this->assertStringNotContainsString('parseFloat(', $html);
        $this->assertStringNotContainsString('viewComprehensiveDossier(', $html);
        $this->assertStringNotContainsString('PAYTABS', $html);
    }

    public function test_server_side_filters_for_status_type_country_package_dates_period_and_search(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 18, 16, 0, 0));

        $admin = $this->createUser('admin', 'admin@wartil.com', 'Admin');

        $egypt = Country::create(['name' => 'مصر', 'code' => 'EG', 'currency_code' => 'EGP', 'rate_to_usd' => 1.0]);
        $saudi = Country::create(['name' => 'السعودية', 'code' => 'SA', 'currency_code' => 'SAR', 'rate_to_usd' => 0.08]);

        $pkg1 = Package::create(['name' => 'باقة 1', 'egypt_price' => 400, 'arab_price' => 800, 'foreign_price' => 1000]);
        $pkg2 = Package::create(['name' => 'باقة 2', 'egypt_price' => 900, 'arab_price' => 1200, 'foreign_price' => 1500]);

        $coupon = Coupon::create(['code' => 'VIP50', 'percent' => 50]);

        $s1 = $this->createStudent('خالد عمر', 'khaled@wartil.com', $egypt, null, '02099887766');
        $s2 = $this->createStudent('نورة العتيبي', 'noura@wartil.com', $saudi, null, '0554433229');

        $todayPaidPkg = Order::create([
            'user_id' => $s1->id,
            'package_id' => $pkg1->id,
            'country_id' => $egypt->id,
            'amount' => 200.00,
            'currency' => 'EGP',
            'transaction_id' => 'XP-TODAY-111',
            'coupon_id' => $coupon->id,
            'status' => 'paid',
            'is_gift' => false,
        ]);
        $todayPaidPkg->forceFill([
            'created_at' => Carbon::create(2026, 12, 18, 10, 0, 0),
            'updated_at' => Carbon::create(2026, 12, 18, 10, 0, 0),
        ])->save();

        $monthPendingGift = Order::create([
            'user_id' => $s2->id,
            'package_id' => $pkg2->id,
            'country_id' => $saudi->id,
            'amount' => 96.00,
            'currency' => 'SAR',
            'paymob_order_id' => 'PM-MONTH-222',
            'status' => 'pending',
            'is_gift' => true,
        ]);
        $monthPendingGift->forceFill([
            'created_at' => Carbon::create(2026, 12, 5, 10, 0, 0),
            'updated_at' => Carbon::create(2026, 12, 5, 10, 0, 0),
        ])->save();

        $lastYearFailed = Order::create([
            'user_id' => $s1->id,
            'package_id' => $pkg2->id,
            'country_id' => $egypt->id,
            'amount' => 900.00,
            'currency' => 'EGP',
            'transaction_id' => 'XP-OLD-333',
            'status' => 'failed',
            'is_gift' => false,
        ]);
        $lastYearFailed->forceFill([
            'created_at' => Carbon::create(2025, 6, 10, 10, 0, 0),
            'updated_at' => Carbon::create(2025, 6, 10, 10, 0, 0),
        ])->save();

        $fetchIds = function (array $params) use ($admin): array {
            $res = $this->actingAs($admin)->get(route('admin.subscriptions', $params))->assertOk();

            return $res->viewData('orders')->getCollection()->pluck('id')->all();
        };

        // Status
        $this->assertSame([$todayPaidPkg->id], $fetchIds(['status' => 'paid']));
        $this->assertSame([$monthPendingGift->id], $fetchIds(['status' => 'pending']));
        $this->assertSame([$lastYearFailed->id], $fetchIds(['status' => 'failed']));

        // Type (package vs gift)
        $this->assertSame([$monthPendingGift->id], $fetchIds(['type' => 'gift']));
        $this->assertEqualsCanonicalizing([$todayPaidPkg->id, $lastYearFailed->id], $fetchIds(['type' => 'package']));

        // Country & Package
        $this->assertSame([$monthPendingGift->id], $fetchIds(['country_id' => $saudi->id]));
        $this->assertSame([$todayPaidPkg->id], $fetchIds(['package_id' => $pkg1->id]));

        // Period (today, month, year) & explicit date range
        $this->assertSame([$todayPaidPkg->id], $fetchIds(['period' => 'today']));
        $this->assertEqualsCanonicalizing([$todayPaidPkg->id, $monthPendingGift->id], $fetchIds(['period' => 'month']));
        $this->assertEqualsCanonicalizing([$todayPaidPkg->id, $monthPendingGift->id], $fetchIds(['period' => 'year']));
        $this->assertSame([$lastYearFailed->id], $fetchIds(['from_date' => '2025-06-01', 'to_date' => '2025-06-30']));

        // Search (student name, student email without OR leakage, phone, tx, paymob_order_id, coupon, ID, #ID)
        $this->assertSame([$monthPendingGift->id], $fetchIds(['search' => 'نورة العتيبي']));
        $this->assertSame([$monthPendingGift->id], $fetchIds(['search' => 'noura@wartil.com']));
        $this->assertSame([$monthPendingGift->id], $fetchIds(['search' => '0554433229']));
        $this->assertSame([$todayPaidPkg->id], $fetchIds(['search' => 'XP-TODAY-111']));
        $this->assertSame([$monthPendingGift->id], $fetchIds(['search' => 'PM-MONTH-222']));
        $this->assertSame([$todayPaidPkg->id], $fetchIds(['search' => 'VIP50']));
        $this->assertSame([$todayPaidPkg->id], $fetchIds(['search' => (string) $todayPaidPkg->id]));
        $this->assertSame([$todayPaidPkg->id], $fetchIds(['search' => '#'.$todayPaidPkg->id]));

        // KPIs respect active period filter (year 2025 has 0 paid revenue)
        $res2025 = $this->actingAs($admin)->get(route('admin.subscriptions', [
            'from_date' => '2025-01-01',
            'to_date' => '2025-12-31',
        ]))->assertOk();
        $this->assertSame(0.0, $res2025->viewData('stats')['net_revenue_egp']);
        $this->assertSame(1, $res2025->viewData('stats')['failed_orders']);
    }

    public function test_real_profile_photos_without_double_prefix_and_soft_deleted_student_safety(): void
    {
        $admin = $this->createUser('admin', 'admin@wartil.com', 'Admin');
        $egypt = Country::create(['name' => 'مصر', 'code' => 'EG', 'currency_code' => 'EGP', 'rate_to_usd' => 1.0]);
        $pkg = Package::create(['name' => 'باقة النور', 'egypt_price' => 400, 'arab_price' => 800, 'foreign_price' => 1000]);

        $studentRel = $this->createStudent('طالب محلي', 'rel@wartil.com', $egypt, 'students/ali.jpg');
        $studentCdn = $this->createStudent('طالب سحابي', 'cdn@wartil.com', $egypt, 'https://cdn.wartil.com/students/sara.png');
        $deletedStudent = $this->createStudent('طالب محذوف سابقاً', 'del@wartil.com', $egypt, 'students/del.jpg');

        $oRel = Order::create([
            'user_id' => $studentRel->id,
            'package_id' => $pkg->id,
            'country_id' => $egypt->id,
            'amount' => 400,
            'currency' => 'EGP',
            'status' => 'paid',
        ]);

        $oCdn = Order::create([
            'user_id' => $studentCdn->id,
            'package_id' => $pkg->id,
            'country_id' => $egypt->id,
            'amount' => 400,
            'currency' => 'EGP',
            'status' => 'paid',
        ]);

        $oDeleted = Order::create([
            'user_id' => $deletedStudent->id,
            'package_id' => 999999,
            'country_id' => $egypt->id,
            'amount' => 400,
            'currency' => 'EGP',
            'status' => 'paid',
        ]);

        // Soft-delete student AFTER creating order
        $deletedStudent->student->delete();
        $deletedStudent->delete();

        $response = $this->actingAs($admin)->get(route('admin.subscriptions'));
        $response->assertOk();

        $payload = $response->viewData('ordersPayload');

        // Relative path prefixed once with storage/
        $this->assertSame(asset('storage/students/ali.jpg'), $payload[$oRel->id]['user_photo']);
        $this->assertStringNotContainsString('storage/storage/', (string) $payload[$oRel->id]['user_photo']);

        // Full CDN URL kept intact
        $this->assertSame('https://cdn.wartil.com/students/sara.png', $payload[$oCdn->id]['user_photo']);

        // Soft-deleted student & missing package render safely with fallback labels and null photo
        $this->assertTrue($payload[$oDeleted->id]['user_deleted']);
        $this->assertSame('مستخدم محذوف', $payload[$oDeleted->id]['user_name']);
        $this->assertNull($payload[$oDeleted->id]['user_photo']);
        $this->assertSame('باقة غير معروفة', $payload[$oDeleted->id]['package_name']);

        $response->assertSee('مستخدم محذوف');
        $response->assertSee('باقة غير معروفة');
    }
}
