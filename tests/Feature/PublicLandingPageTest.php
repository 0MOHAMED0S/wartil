<?php

namespace Tests\Feature;

use App\Models\Ad;
use App\Models\ContactSetting;
use App\Models\Country;
use App\Models\Package;
use App\Models\Rating;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Teacher_application;
use App\Models\Track;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PublicLandingPageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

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

        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 10);
            $table->string('currency_code', 10)->default('EGP');
            $table->string('currency_name')->nullable();
            $table->string('currency_symbol', 10)->nullable();
            $table->decimal('rate_to_usd', 10, 4)->default(1);
            $table->string('phone_code', 10)->nullable();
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
            $table->string('name');
            $table->decimal('egypt_price', 10, 2)->default(0);
            $table->decimal('arab_price', 10, 2)->default(0);
            $table->decimal('foreign_price', 10, 2)->default(0);
            $table->boolean('show_in_egypt')->default(true);
            $table->boolean('show_in_arab')->default(true);
            $table->boolean('show_in_foreign')->default(true);
            $table->decimal('discount', 5, 2)->default(0);
            $table->integer('base_minutes')->default(60);
            $table->integer('bonus_minutes')->default(0);
            $table->integer('validity_days')->default(30);
            $table->text('description')->nullable();
            $table->string('status')->default('active');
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
            $table->string('gender')->default('male');
            $table->string('email')->unique();
            $table->string('phone')->nullable();
            $table->string('origin_country')->nullable();
            $table->string('residence_location')->nullable();
            $table->string('qualification')->nullable();
            $table->text('languages')->nullable();
            $table->integer('experience_years')->nullable();
            $table->integer('work_hours')->nullable();
            $table->string('online_experience')->nullable();
            $table->string('tech_skills')->nullable();
            $table->string('internet_quality')->nullable();
            $table->text('ijazas_text')->nullable();
            $table->string('cv_pdf_path')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->string('status')->default('approved');
            $table->timestamps();
        });

        Schema::create('teacher_application_tracks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_application_id');
            $table->foreignId('track_id');
            $table->timestamps();
        });

        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('teacher_application_id')->nullable();
            $table->foreignId('category_id')->nullable();
            $table->decimal('salary', 8, 2)->default(0);
            $table->decimal('balance', 10, 2)->default(0);
            $table->string('profile_photo_path')->nullable();
            $table->integer('minutes')->default(0);
            $table->boolean('is_online')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id');
            $table->foreignId('student_id')->nullable();
            $table->unsignedBigInteger('call_session_id')->nullable();
            $table->decimal('rating', 3, 1);
            $table->text('comment')->nullable();
            $table->timestamps();
        });

        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->decimal('percent', 5, 2)->default(0);
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('ads', function (Blueprint $table) {
            $table->id();
            $table->string('title')->nullable();
            $table->string('subtitle')->nullable();
            $table->string('image')->nullable();
            $table->string('bg_color')->nullable();
            $table->string('status')->default('active');
            $table->unsignedBigInteger('coupon_id')->nullable();
            $table->string('link')->nullable();
            $table->timestamps();
        });

        Schema::create('contact_settings', function (Blueprint $table) {
            $table->id();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->timestamps();
        });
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

    public function test_guest_landing_page_renders_only_active_content_real_photos_and_clean_markup(): void
    {
        // Packages: active Egypt (basic, discounted, VIP), inactive, and non-Egypt only
        Package::create([
            'name' => 'باقة البداية',
            'egypt_price' => 400,
            'arab_price' => 20,
            'foreign_price' => 30,
            'show_in_egypt' => true,
            'show_in_arab' => true,
            'show_in_foreign' => true,
            'discount' => 0,
            'base_minutes' => 120,
            'bonus_minutes' => 0,
            'validity_days' => 30,
            'description' => 'مناسبة لبداية الحفظ الأسبوعي',
            'status' => 'active',
        ]);

        Package::create([
            'name' => 'باقة التميز',
            'egypt_price' => 1000,
            'arab_price' => 50,
            'foreign_price' => 70,
            'show_in_egypt' => true,
            'show_in_arab' => true,
            'show_in_foreign' => true,
            'discount' => 20,
            'base_minutes' => 300,
            'bonus_minutes' => 30,
            'validity_days' => 60,
            'description' => 'الأفضل للمنتظمين في التلاوة',
            'status' => 'active',
        ]);

        Package::create([
            'name' => 'باقة VIP النخبة',
            'egypt_price' => 2000,
            'arab_price' => 100,
            'foreign_price' => 120,
            'show_in_egypt' => true,
            'show_in_arab' => true,
            'show_in_foreign' => true,
            'discount' => 10,
            'base_minutes' => 600,
            'bonus_minutes' => 60,
            'validity_days' => 90,
            'description' => 'مرافقة مكثفة للإجازة',
            'status' => 'active',
        ]);

        Package::create([
            'name' => 'باقة معطلة لا تظهر',
            'egypt_price' => 300,
            'show_in_egypt' => true,
            'base_minutes' => 60,
            'validity_days' => 15,
            'status' => 'inactive',
        ]);

        Package::create([
            'name' => 'باقة للخارج فقط',
            'egypt_price' => 500,
            'foreign_price' => 40,
            'show_in_egypt' => false,
            'show_in_arab' => false,
            'show_in_foreign' => true,
            'base_minutes' => 150,
            'validity_days' => 30,
            'status' => 'active',
        ]);

        // Tracks: active vs inactive
        $trackHifz = Track::create([
            'name' => 'مسار الحفظ والتلقين',
            'description' => 'حفظ متقن للقرآن الكريم',
            'status' => 'active',
        ]);
        $trackIjaza = Track::create([
            'name' => 'مسار الإجازة بالسند',
            'description' => 'إجازة متصلة السند',
            'status' => 'active',
        ]);
        Track::create([
            'name' => 'مسار معطل مخفي',
            'description' => 'لا يجب أن يظهر',
            'status' => 'inactive',
        ]);

        // Approved Teacher 1: relative storage photo + real ratings + 2 tracks
        $tUser1 = $this->createUser('teacher', 'sheikh1@wartil.test', 'الشيخ أحمد المنشاوي');
        $app1 = Teacher_application::create([
            'full_name' => 'الشيخ أحمد المنشاوي',
            'email' => 'sheikh1@wartil.test',
            'qualification' => 'ليسانس علوم القرآن',
            'experience_years' => 12,
            'ijazas_text' => 'إجازة برواية حفص عن عاصم',
            'profile_photo_path' => 'teacher-applications/photos/sheikh1.jpg',
            'status' => 'approved',
        ]);
        $app1->tracks()->attach([$trackHifz->id, $trackIjaza->id]);
        $teacher1 = Teacher::create([
            'user_id' => $tUser1->id,
            'teacher_application_id' => $app1->id,
            'profile_photo_path' => 'teacher-applications/photos/sheikh1.jpg',
        ]);

        $studentRater = $this->createUser('student', 'rater@wartil.test', 'طالب مقيّم');
        Rating::create(['teacher_id' => $teacher1->id, 'student_id' => $studentRater->id, 'rating' => 5]);
        Rating::create(['teacher_id' => $teacher1->id, 'student_id' => $studentRater->id, 'rating' => 4]);

        // Approved Teacher 2: full external HTTPS photo URL (must NOT get prefixed with storage/)
        $tUser2 = $this->createUser('teacher', 'sheikh2@wartil.test', 'الشيخ محمود الحصري');
        $app2 = Teacher_application::create([
            'full_name' => 'الشيخ محمود الحصري',
            'email' => 'sheikh2@wartil.test',
            'experience_years' => 8,
            'status' => 'approved',
        ]);
        Teacher::create([
            'user_id' => $tUser2->id,
            'teacher_application_id' => $app2->id,
            'profile_photo_path' => 'https://cdn.example.com/teachers/sheikh2.jpg',
        ]);

        // Approved Teacher 3: fallback to application photo that already starts with storage/
        $tUser3 = $this->createUser('teacher', 'sheikh3@wartil.test', 'المعلمة فاطمة الزهراء');
        $app3 = Teacher_application::create([
            'full_name' => 'المعلمة فاطمة الزهراء',
            'email' => 'sheikh3@wartil.test',
            'profile_photo_path' => 'storage/teacher-applications/photos/sheikh3.jpg',
            'status' => 'approved',
        ]);
        Teacher::create([
            'user_id' => $tUser3->id,
            'teacher_application_id' => $app3->id,
            'profile_photo_path' => null,
        ]);

        // Unapproved Teacher (must NOT appear)
        $tUserPending = $this->createUser('teacher', 'pending@wartil.test', 'معلم قيد المراجعة');
        $appPending = Teacher_application::create([
            'full_name' => 'معلم قيد المراجعة',
            'email' => 'pending@wartil.test',
            'status' => 'pending',
        ]);
        Teacher::create([
            'user_id' => $tUserPending->id,
            'teacher_application_id' => $appPending->id,
        ]);

        // Ads: active vs inactive
        Ad::create([
            'title' => 'عرض رمضان الخاص',
            'image' => 'ads/ramadan-banner.jpg',
            'link' => 'https://wartil.com/offers',
            'status' => 'active',
        ]);
        Ad::create([
            'title' => 'إعلان معطل مخفي',
            'image' => 'ads/inactive-banner.jpg',
            'status' => 'inactive',
        ]);

        // Contact setting with leading '+'
        ContactSetting::create([
            'email' => 'support@wartil.com',
            'phone' => '+201110562097',
        ]);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $response = $this->get('/');

        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        $response->assertStatus(200);

        // Zero N+1 sanity bound (single-digit queries total for entire landing page)
        $this->assertLessThanOrEqual(12, $queryCount, "Expected bounded zero-N+1 queries, got {$queryCount}");

        $html = $response->getContent();

        // Active packages appear with accurate EGP pricing, discounts & VIP badges
        $response->assertSee('باقة البداية');
        $response->assertSee('400.00');
        $response->assertSee('باقة التميز');
        $response->assertSee('1,000.00');
        $response->assertSee('800.00');
        $response->assertSee('200.00');
        $response->assertSee('30 دقيقة هدية');
        $response->assertSee('باقة VIP النخبة');
        $response->assertSee('1,800.00');
        $response->assertSee('ج.م');

        // Inactive & hidden-in-Egypt packages do NOT appear
        $response->assertDontSee('باقة معطلة لا تظهر');
        $response->assertDontSee('باقة للخارج فقط');

        // Active vs inactive tracks
        $response->assertSee('مسار الحفظ والتلقين');
        $response->assertDontSee('مسار معطل مخفي');

        // Approved teachers appear with real ratings, experience & tracks; pending teacher does NOT
        $response->assertSee('الشيخ أحمد المنشاوي');
        $response->assertSee('ليسانس علوم القرآن');
        $this->assertMatchesRegularExpression('/خبرة\s+12\s+سنوات/u', $html);
        $response->assertSee('4.5');
        $response->assertSee('(2 تقييم)');
        $response->assertSee('+1');
        $response->assertSee('الشيخ محمود الحصري');
        $response->assertSee('المعلمة فاطمة الزهراء');
        $response->assertDontSee('معلم قيد المراجعة');

        // Interactive 3D Dual-Phone Showcase (Student + Teacher App) with local non-famous portraits
        $this->assertStringContainsString('phone-mode-switcher', $html);
        $this->assertStringContainsString('data-target="student"', $html);
        $this->assertStringContainsString('data-target="teacher"', $html);
        $this->assertStringContainsString('dual-phone-stage', $html);
        $this->assertStringContainsString('phone-device phone-student is-front', $html);
        $this->assertStringContainsString('phone-device phone-teacher is-back', $html);

        foreach ([
            'images/mockup-sheikh-1.jpg',
            'images/mockup-sheikh-2.jpg',
            'images/mockup-student-1.jpg',
            'images/mockup-student-2.jpg',
            'images/mockup-student-3.jpg',
            'images/mockup-student-4.jpg',
        ] as $localPortrait) {
            $this->assertFileExists(public_path($localPortrait));
            $this->assertStringContainsString($localPortrait, $html);
        }

        // Student App & Teacher App authentic UI strings + diverse ordinary names
        $this->assertStringContainsString('232 دقيقة', $html);
        $this->assertStringContainsString('348 دقيقة', $html);
        $this->assertStringContainsString('www.wartil.com', $html);
        $this->assertStringContainsString('رفيقك في طريق القرآن', $html);
        $this->assertStringContainsString('الشيخ محمود عبد الله', $html);
        $this->assertStringContainsString('الشيخ طارق السيد', $html);
        $this->assertStringContainsString('متوسط تقييماتك', $html);
        $this->assertStringContainsString('4.92', $html);
        $this->assertStringContainsString('المكالمات الأخيرة', $html);
        $this->assertStringContainsString('كريم أحمد', $html);
        $this->assertStringContainsString('يوسف حسن', $html);
        $this->assertStringContainsString('عمر خالد', $html);
        $this->assertStringContainsString('بلال سامي', $html);

        // Zero famous reciters or legacy static screenshot
        $this->assertStringNotContainsString('msa.jpeg', $html);
        $this->assertStringNotContainsString('السديس', $html);
        $this->assertStringNotContainsString('المعيقلي', $html);
        $this->assertStringNotContainsString('العفاسي', $html);

        // Real teacher photo URLs with ZERO double storage/ prefixing
        $this->assertStringContainsString('/storage/teacher-applications/photos/sheikh1.jpg', $html);
        $this->assertStringContainsString('https://cdn.example.com/teachers/sheikh2.jpg', $html);
        $this->assertStringContainsString('/storage/teacher-applications/photos/sheikh3.jpg', $html);
        $this->assertStringNotContainsString('storage/storage/', $html);
        $this->assertStringNotContainsString('storage/https://', $html);

        // Active vs inactive ads
        $this->assertStringContainsString('/storage/ads/ramadan-banner.jpg', $html);
        $this->assertStringNotContainsString('inactive-banner.jpg', $html);

        // Required upgraded sections & Arabic grammar fix
        $response->assertSee('id="about"', false);
        $response->assertSee('من نحن');
        $response->assertSee('هدفنا');
        $response->assertSee('رسالتنا');
        $response->assertSee('رؤيتنا');
        $response->assertSee('id="packages"', false);
        $response->assertSee('id="teachers"', false);
        $response->assertSee('id="testimonials"', false);
        $response->assertSee('id="contact"', false);
        $response->assertSee('id="download-app"', false);
        $response->assertSee('نخبة من المعلمين والمعلمات المجازين بالسند المتصل');

        // Contact phone single '+' and clean WhatsApp URL
        $response->assertSee('support@wartil.com');
        $response->assertSee('+201110562097');
        $this->assertStringContainsString('https://wa.me/201110562097', $html);
        $this->assertStringNotContainsString('++201110562097', $html);

        // Removed bugs & external avatar dependency
        $this->assertStringNotContainsString('ui-avatars.com', $html);
        $this->assertStringNotContainsString('loader-screen', $html);
        $this->assertStringNotContainsString('text-center: center', $html);
        $this->assertStringNotContainsString('class="font-size:14px"', $html);
    }

    public function test_authenticated_non_egypt_student_sees_regional_packages_and_converted_currency(): void
    {
        $saudi = Country::create([
            'name' => 'Saudi Arabia',
            'code' => 'SA',
            'currency_code' => 'SAR',
            'currency_name' => 'Saudi Riyal',
            'currency_symbol' => 'ر.س',
            'rate_to_usd' => 3.75,
            'phone_code' => '+966',
            'status' => true,
        ]);

        $studentUser = $this->createUser('student', 'saudi.student@wartil.test', 'عبدالله السعودي');
        Student::create([
            'user_id' => $studentUser->id,
            'country_id' => $saudi->id,
            'phone' => '+966501234567',
        ]);

        Package::create([
            'name' => 'باقة مصر الحصرية',
            'egypt_price' => 250,
            'arab_price' => 15,
            'foreign_price' => 20,
            'show_in_egypt' => true,
            'show_in_arab' => false,
            'show_in_foreign' => false,
            'discount' => 0,
            'base_minutes' => 90,
            'validity_days' => 30,
            'status' => 'active',
        ]);

        Package::create([
            'name' => 'باقة الخليج المميزة',
            'egypt_price' => 900,
            'arab_price' => 100,
            'foreign_price' => 140,
            'show_in_egypt' => false,
            'show_in_arab' => true,
            'show_in_foreign' => false,
            'discount' => 10,
            'base_minutes' => 180,
            'bonus_minutes' => 20,
            'validity_days' => 45,
            'description' => 'مخصصة لطلاب الدول العربية',
            'status' => 'active',
        ]);

        Package::create([
            'name' => 'باقة المغتربين فقط',
            'egypt_price' => 1200,
            'arab_price' => 120,
            'foreign_price' => 160,
            'show_in_egypt' => false,
            'show_in_arab' => false,
            'show_in_foreign' => true,
            'discount' => 0,
            'base_minutes' => 240,
            'validity_days' => 60,
            'status' => 'active',
        ]);

        $response = $this->actingAs($studentUser)->get('/');

        $response->assertStatus(200);
        // Only Arab-visible package renders, converted at 3.75 SAR/USD (100*3.75 = 375.00 -> 10% off = 337.50, savings 37.50)
        $response->assertSee('باقة الخليج المميزة');
        $response->assertSee('375.00');
        $response->assertSee('337.50');
        $response->assertSee('37.50');
        $response->assertSee('SAR');

        $response->assertDontSee('باقة مصر الحصرية');
        $response->assertDontSee('باقة المغتربين فقط');
    }

    public function test_authenticated_student_without_profile_falls_back_gracefully_and_double_plus_phone_is_fixed(): void
    {
        $studentWithoutProfile = $this->createUser('student', 'noprofile@wartil.test', 'طالب جديد');

        ContactSetting::create([
            'email' => 'care@wartil.com',
            'phone' => '++201099887766',
        ]);

        $response = $this->actingAs($studentWithoutProfile)->get('/');

        $response->assertStatus(200);
        $html = $response->getContent();

        $response->assertSee('+201099887766');
        $this->assertStringContainsString('https://wa.me/201099887766', $html);
        $this->assertStringNotContainsString('++201099887766', $html);

        // Graceful empty states when no packages or teachers exist
        $response->assertSee('الباقات متاحة مباشرة داخل التطبيق');
        $response->assertSee('كوكبة من المعلمين المجازين بانتظارك داخل التطبيق');
    }

    public function test_contact_form_submission_route_works_with_expected_payload(): void
    {
        Mail::fake();

        $response = $this->postJson(route('contact.send'), [
            'name' => 'أحمد محمود',
            'email' => 'ahmed@example.com',
            'subject' => 'استفسار عن الباقات',
            'message' => 'السلام عليكم، أريد معرفة تفاصيل باقات حفظ القرآن للأطفال.',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
            ]);
    }
}
