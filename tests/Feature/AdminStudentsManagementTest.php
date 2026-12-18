<?php

namespace Tests\Feature;

use App\Models\CallSession;
use App\Models\Country;
use App\Models\Package;
use App\Models\SlotBooking;
use App\Models\Student;
use App\Models\TeacherSlot;
use App\Models\User;
use App\Models\UserPackage;
use App\Notifications\DynamicNotification;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminStudentsManagementTest extends TestCase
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
            $table->string('code', 2);
            $table->string('currency_code')->default('EGP');
            $table->string('currency_name')->default('Currency');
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
            $table->string('gender')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->date('birth_date')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->decimal('egypt_price', 8, 2)->default(100);
            $table->decimal('arab_price', 8, 2)->default(150);
            $table->decimal('foreign_price', 8, 2)->default(200);
            $table->unsignedInteger('base_minutes')->default(60);
            $table->unsignedInteger('bonus_minutes')->default(0);
            $table->unsignedInteger('validity_days')->default(30);
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('user_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->unsignedBigInteger('package_id')->nullable();
            $table->decimal('remaining_minutes', 8, 2)->default(0);
            $table->timestamp('expires_at')->nullable();
            $table->string('status')->default('active');
            $table->boolean('is_gift')->default(false);
            $table->timestamps();
        });

        Schema::create('call_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id');
            $table->foreignId('teacher_id')->default(1);
            $table->string('channel_name')->unique();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->integer('duration_minutes')->default(0);
            $table->string('status')->default('ended');
            $table->timestamps();
        });

        Schema::create('teacher_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->default(1);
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
            $table->integer('deducted_minutes')->default(30);
            $table->string('status')->default('completed');
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function createAdmin(): User
    {
        return User::create([
            'name' => 'Admin User',
            'email' => 'admin@wartil.com',
            'password' => Hash::make('Admin123!'),
            'role' => 'admin',
            'privacy_agree' => true,
        ]);
    }

    /**
     * @return array{
     *     admin: User,
     *     egypt: Country,
     *     saudi: Country,
     *     pkg1: Package,
     *     pkg2: Package,
     *     parentStudent: User,
     *     dependentStudent: User,
     *     zeroStudent: User
     * }
     */
    private function seedStudentDataset(): array
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 18, 15, 0, 0));

        $admin = $this->createAdmin();

        $egypt = Country::create(['name' => 'مصر', 'code' => 'EG', 'region' => 'egypt']);
        $saudi = Country::create(['name' => 'السعودية', 'code' => 'SA', 'region' => 'arab']);

        $pkg1 = Package::create([
            'name' => 'باقة بشائر',
            'base_minutes' => 60,
            'bonus_minutes' => 10,
            'validity_days' => 30,
            'status' => 'active',
        ]);
        $pkg2 = Package::create([
            'name' => 'باقة الإتقان',
            'base_minutes' => 120,
            'bonus_minutes' => 0,
            'validity_days' => 30,
            'status' => 'active',
        ]);

        // Student A: Parent, Egypt, created TODAY (active 50 + welcome 10 = 60 usable; expired 99 & exhausted 0 excluded)
        $parentStudent = User::create([
            'name' => "Ahmad 'Parent' Ali",
            'email' => 'parent.student@example.com',
            'password' => Hash::make('Pass123!'),
            'role' => 'student',
        ]);
        $parentStudent->forceFill(['created_at' => Carbon::create(2026, 12, 18, 10, 0, 0)])->save();

        Student::create([
            'user_id' => $parentStudent->id,
            'country_id' => $egypt->id,
            'phone' => '01011112222',
            'address' => 'Nasr City, Cairo',
            'qualification' => 'BSc',
            'professional_status' => 'Engineer',
            'gender' => 'male',
            'profile_photo_path' => 'https://cdn.wartil.com/avatars/parent.png',
        ]);

        UserPackage::create([
            'user_id' => $parentStudent->id,
            'package_id' => $pkg1->id,
            'remaining_minutes' => 50,
            'expires_at' => now()->addDays(10),
            'status' => 'active',
            'is_gift' => false,
        ]);
        UserPackage::create([
            'user_id' => $parentStudent->id,
            'package_id' => $pkg1->id,
            'remaining_minutes' => 99,
            'expires_at' => now()->subDay(),
            'status' => 'active', // stale status, actually expired!
            'is_gift' => false,
        ]);
        UserPackage::create([
            'user_id' => $parentStudent->id,
            'package_id' => $pkg2->id,
            'remaining_minutes' => 0,
            'expires_at' => now()->addDays(10),
            'status' => 'active', // exhausted!
            'is_gift' => false,
        ]);
        // Free welcome minutes (package_id = null, is_gift = true => NOT an admin gift!)
        UserPackage::create([
            'user_id' => $parentStudent->id,
            'package_id' => null,
            'remaining_minutes' => 10,
            'expires_at' => now()->addDays(20),
            'status' => 'active',
            'is_gift' => true,
        ]);

        // Completed calls & bookings for Student A
        CallSession::create([
            'student_id' => $parentStudent->id,
            'channel_name' => 'call_a_1',
            'status' => 'ended',
        ]);
        CallSession::create([
            'student_id' => $parentStudent->id,
            'channel_name' => 'call_a_2',
            'status' => 'ended',
        ]);
        CallSession::create([
            'student_id' => $parentStudent->id,
            'channel_name' => 'call_a_missed',
            'status' => 'missed',
        ]);

        $slot = TeacherSlot::create([
            'date' => '2026-12-17',
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
        ]);
        SlotBooking::create([
            'user_id' => $parentStudent->id,
            'teacher_slot_id' => $slot->id,
            'status' => 'completed',
        ]);
        SlotBooking::create([
            'user_id' => $parentStudent->id,
            'teacher_slot_id' => $slot->id,
            'status' => 'cancelled',
        ]);

        // Student B: Dependent of Student A, Saudi, created THIS MONTH (3 days ago), Admin-gifted 80 min
        $dependentStudent = User::create([
            'name' => 'Bilal Dependent',
            'email' => 'bilal.dep@example.com',
            'password' => Hash::make('Pass123!'),
            'role' => 'student',
            'parent_id' => $parentStudent->id,
        ]);
        $dependentStudent->forceFill(['created_at' => Carbon::create(2026, 12, 15, 12, 0, 0)])->save();

        Student::create([
            'user_id' => $dependentStudent->id,
            'country_id' => $saudi->id,
            'phone' => '05533334444',
            'gender' => 'male',
            'profile_photo_path' => 'students/photos/bilal.jpg',
        ]);

        UserPackage::create([
            'user_id' => $dependentStudent->id,
            'package_id' => $pkg2->id,
            'remaining_minutes' => 80,
            'expires_at' => now()->addDays(15),
            'status' => 'active',
            'is_gift' => true,
        ]);

        // Student C: Independent, Egypt, created LAST MONTH, zero usable balance (only expired 40 min), nullable profile fields
        $zeroStudent = User::create([
            'name' => 'Zaid Independent',
            'email' => 'zaid.zero@example.com',
            'password' => Hash::make('Pass123!'),
            'role' => 'student',
        ]);
        $zeroStudent->forceFill(['created_at' => Carbon::create(2026, 11, 20, 9, 0, 0)])->save();

        Student::create([
            'user_id' => $zeroStudent->id,
            'country_id' => $egypt->id,
            'phone' => null,
            'address' => null,
            'qualification' => null,
            'professional_status' => null,
            'gender' => 'male',
        ]);

        UserPackage::create([
            'user_id' => $zeroStudent->id,
            'package_id' => $pkg1->id,
            'remaining_minutes' => 40,
            'expires_at' => now()->subDays(3),
            'status' => 'active',
            'is_gift' => false,
        ]);

        return compact('admin', 'egypt', 'saudi', 'pkg1', 'pkg2', 'parentStudent', 'dependentStudent', 'zeroStudent');
    }

    public function test_data_accuracy_kpi_stats_unexpired_minutes_packages_hierarchy_and_sessions(): void
    {
        $data = $this->seedStudentDataset();

        $response = $this->actingAs($data['admin'])->get(route('admin.students'));
        $response->assertOk()->assertViewIs('dashboard.students');

        // Exact KPI stats
        $this->assertSame(3, $response->viewData('totalStudents'));
        $this->assertSame(1, $response->viewData('newStudentsToday'));
        $this->assertSame(2, $response->viewData('newStudentsThisMonth'));
        $this->assertSame(140, $response->viewData('totalMinutesRegistered')); // 50 + 10 + 80 (expired 99 & 40 excluded)
        $this->assertSame(3, $response->viewData('activePackagesCount')); // 50 paid + 10 welcome + 80 admin gift
        $this->assertSame(1, $response->viewData('totalGifts')); // ONLY Admin-gifted pkg (excludes free welcome!)

        // Lightweight SQL-grouped registration counts
        $this->assertSame([
            '2026-11-20' => 1,
            '2026-12-15' => 1,
            '2026-12-18' => 1,
        ], $response->viewData('dailyRegistrationCounts'));

        $studentsById = $response->viewData('students')->getCollection()->keyBy('id');

        // Student A verification
        $studentA = $studentsById->get($data['parentStudent']->id);
        $this->assertSame(60, $studentA->total_minutes);
        $this->assertSame(2, $studentA->active_packages_count);
        $this->assertSame('باقة بشائر', $studentA->package_name);
        $this->assertFalse($studentA->is_dependent);
        $this->assertSame(1, $studentA->dependents_count);
        $this->assertSame(2, $studentA->completed_calls_count);
        $this->assertSame(1, $studentA->completed_bookings_count);
        $this->assertSame('https://cdn.wartil.com/avatars/parent.png', $studentA->profile_image);

        $allPkgsA = collect($studentA->all_packages);
        $this->assertTrue($allPkgsA->contains(fn ($p) => $p['name'] === 'دقائق ترحيبية مجانية' && $p['is_free_welcome'] === true && $p['is_gift'] === false));
        $this->assertTrue($allPkgsA->contains(fn ($p) => $p['status_badge'] === 'expired' && $p['status_label'] === 'منتهية الصلاحية'));
        $this->assertTrue($allPkgsA->contains(fn ($p) => $p['status_badge'] === 'exhausted' && $p['status_label'] === 'مستنفدة'));

        // Student B verification
        $studentB = $studentsById->get($data['dependentStudent']->id);
        $this->assertSame(80, $studentB->total_minutes);
        $this->assertTrue($studentB->is_dependent);
        $this->assertSame($data['parentStudent']->name, $studentB->parent_name);
        $this->assertSame(asset('storage/students/photos/bilal.jpg'), $studentB->profile_image);
        $this->assertTrue(collect($studentB->all_packages)->contains(fn ($p) => $p['is_gift'] === true && $p['status_badge'] === 'active'));

        // Student C verification (zero usable minutes + raw empty fields never placeholder strings)
        $studentC = $studentsById->get($data['zeroStudent']->id);
        $this->assertSame(0, $studentC->total_minutes);
        $this->assertSame('لا يوجد باقة', $studentC->package_name);
        $this->assertSame('غير مسجل', $studentC->phone);
        $this->assertSame('', $studentC->raw_phone);
        $this->assertSame('', $studentC->raw_qualification);
        $this->assertSame('', $studentC->raw_job);
        $this->assertSame('', $studentC->raw_address);
    }

    public function test_filters_and_sorting_work_accurately(): void
    {
        $data = $this->seedStudentDataset();
        $admin = $data['admin'];

        $fetchIds = function (array $params) use ($admin): array {
            $res = $this->actingAs($admin)->get(route('admin.students', $params))->assertOk();

            return $res->viewData('students')->getCollection()->pluck('id')->all();
        };

        // Search by name, email, phone
        $this->assertSame([$data['dependentStudent']->id], $fetchIds(['search' => 'Bilal']));
        $this->assertSame([$data['zeroStudent']->id], $fetchIds(['search' => 'zaid.zero@example.com']));
        $this->assertSame([$data['parentStudent']->id], $fetchIds(['search' => '01011112222']));

        // Country & Date filters
        $this->assertSame([$data['dependentStudent']->id], $fetchIds(['country' => 'السعودية']));
        $this->assertSame([$data['parentStudent']->id], $fetchIds(['date' => '2026-12-18']));

        // Gift filter: strictly Admin-gifted packages (excludes Student A who only has free welcome minutes!)
        $this->assertSame([$data['dependentStudent']->id], $fetchIds(['filter' => 'gift']));

        // Package name filter
        $this->assertSame(
            [$data['parentStudent']->id, $data['dependentStudent']->id],
            $fetchIds(['filter' => 'pkg-باقة الإتقان'])
        );

        // Balance status filter (expired-only Student C lands in zero_balance!)
        $this->assertSame(
            [$data['parentStudent']->id, $data['dependentStudent']->id],
            $fetchIds(['balance_status' => 'has_balance'])
        );
        $this->assertSame([$data['zeroStudent']->id], $fetchIds(['balance_status' => 'zero_balance']));

        // Account type filter
        $this->assertSame([$data['parentStudent']->id], $fetchIds(['account_type' => 'parent']));
        $this->assertSame([$data['dependentStudent']->id], $fetchIds(['account_type' => 'dependent']));
        $this->assertSame([$data['zeroStudent']->id], $fetchIds(['account_type' => 'independent']));

        // Sorting
        $this->assertSame(
            [$data['dependentStudent']->id, $data['parentStudent']->id, $data['zeroStudent']->id],
            $fetchIds(['sort' => 'most_minutes'])
        );
        $this->assertSame(
            [$data['zeroStudent']->id, $data['dependentStudent']->id, $data['parentStudent']->id],
            $fetchIds(['sort' => 'oldest'])
        );
        $this->assertSame(
            [$data['parentStudent']->id, $data['dependentStudent']->id, $data['zeroStudent']->id],
            $fetchIds(['sort' => 'name_asc'])
        );
    }

    public function test_update_student_preserves_null_optional_fields_and_rejects_non_student_with_404(): void
    {
        $data = $this->seedStudentDataset();
        $admin = $data['admin'];
        $student = $data['zeroStudent'];

        // 1. Update only name with empty optional strings => DB stays strictly NULL (zero placeholder corruption!)
        $this->actingAs($admin)
            ->put(route('admin.students.update', ['id' => $student->id]), [
                'name' => 'Zaid Clean Update',
                'phone' => '',
                'qualification' => '',
                'professional_status' => '',
                'address' => '',
                'country_id' => $data['egypt']->id,
                'gender' => 'male',
            ])
            ->assertRedirect(route('admin.students'))
            ->assertSessionHas('success');

        $student->refresh();
        $studentProfile = $student->student()->firstOrFail();

        $this->assertSame('Zaid Clean Update', $student->name);
        $this->assertNull($studentProfile->phone);
        $this->assertNull($studentProfile->qualification);
        $this->assertNull($studentProfile->professional_status);
        $this->assertNull($studentProfile->address);

        // 2. Full update with country_id, address, phone, gender
        $this->actingAs($admin)
            ->put(route('admin.students.update', ['id' => $student->id]), [
                'name' => 'Zaid Full Profile',
                'phone' => '05599998888',
                'qualification' => 'MA',
                'professional_status' => 'Teacher',
                'address' => 'Riyadh, KSA',
                'country_id' => $data['saudi']->id,
                'gender' => 'female',
            ])
            ->assertRedirect(route('admin.students'))
            ->assertSessionHas('success');

        $studentProfile->refresh();
        $this->assertSame('05599998888', $studentProfile->phone);
        $this->assertSame('MA', $studentProfile->qualification);
        $this->assertSame('Teacher', $studentProfile->professional_status);
        $this->assertSame('Riyadh, KSA', $studentProfile->address);
        $this->assertSame($data['saudi']->id, (int) $studentProfile->country_id);
        $this->assertSame('female', $studentProfile->gender);

        // 3. Reject non-student (teacher) with 404
        $teacherUser = User::create([
            'name' => 'Sheikh Teacher',
            'email' => 'teacher.target@example.com',
            'password' => Hash::make('Pass123!'),
            'role' => 'teacher',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.students.update', ['id' => $teacherUser->id]), [
                'name' => 'Hacked Teacher Name',
                'gender' => 'male',
            ])
            ->assertNotFound();

        $this->assertSame('Sheikh Teacher', $teacherUser->fresh()->name);
    }

    public function test_gift_package_blocks_active_duplicate_allows_expired_or_exhausted_notifies_and_rejects_non_student(): void
    {
        Notification::fake();
        Event::fake();

        $data = $this->seedStudentDataset();
        $admin = $data['admin'];
        $student = $data['zeroStudent'];
        $pkg = $data['pkg1']; // base 60 + bonus 10 = 70 min

        // 1. Gift succeeds even though student has an EXPIRED previous row of the same pkg1!
        $this->actingAs($admin)
            ->post(route('admin.students.gift', ['id' => $student->id]), [
                'package_id' => $pkg->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $gifted = UserPackage::where('user_id', $student->id)
            ->where('package_id', $pkg->id)
            ->where('is_gift', true)
            ->firstOrFail();

        $this->assertEquals(70, (int) $gifted->remaining_minutes);
        $this->assertSame('active', $gifted->status);
        $this->assertTrue((bool) $gifted->is_gift);

        Notification::assertSentTo($student, DynamicNotification::class);

        // 2. Gifting the exact same package while active, unexpired & remaining_minutes > 0 is BLOCKED
        $this->actingAs($admin)
            ->post(route('admin.students.gift', ['id' => $student->id]), [
                'package_id' => $pkg->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(
            1,
            UserPackage::where('user_id', $student->id)->where('package_id', $pkg->id)->where('is_gift', true)->count()
        );

        // 3. When exhausted (remaining_minutes = 0 even if status is still 'active'), gifting succeeds!
        $gifted->update(['remaining_minutes' => 0]);

        $this->actingAs($admin)
            ->post(route('admin.students.gift', ['id' => $student->id]), [
                'package_id' => $pkg->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(
            2,
            UserPackage::where('user_id', $student->id)->where('package_id', $pkg->id)->where('is_gift', true)->count()
        );

        // 4. Attempting to gift to a non-student (teacher) returns 404
        $teacherUser = User::create([
            'name' => 'Teacher User',
            'email' => 'teacher.gift@example.com',
            'password' => Hash::make('Pass123!'),
            'role' => 'teacher',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.students.gift', ['id' => $teacherUser->id]), [
                'package_id' => $pkg->id,
            ])
            ->assertNotFound();

        $this->assertSame(0, UserPackage::where('user_id', $teacherUser->id)->count());
    }

    public function test_csv_export_uses_filtered_unexpired_minutes_neutralizes_formula_injection_and_pdf_view_is_safe(): void
    {
        $data = $this->seedStudentDataset();
        $admin = $data['admin'];

        // Student with spreadsheet formula injection payload in name & phone
        $formulaStudent = User::create([
            'name' => "=CMD|'/C calc'!A0",
            'email' => 'formula@example.com',
            'password' => Hash::make('Pass123!'),
            'role' => 'student',
        ]);
        Student::create([
            'user_id' => $formulaStudent->id,
            'country_id' => $data['egypt']->id,
            'phone' => '+201012345678',
            'address' => '@SUM(A1:A5)',
            'gender' => 'male',
        ]);
        // Active 45 min + Expired 90 min => CSV & PDF MUST show 45 (NOT 135)
        UserPackage::create([
            'user_id' => $formulaStudent->id,
            'package_id' => $data['pkg1']->id,
            'remaining_minutes' => 45,
            'expires_at' => now()->addDays(10),
            'status' => 'active',
        ]);
        UserPackage::create([
            'user_id' => $formulaStudent->id,
            'package_id' => $data['pkg1']->id,
            'remaining_minutes' => 90,
            'expires_at' => now()->subDay(),
            'status' => 'active',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.students.export', ['search' => 'formula@example.com']));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));

        $csvContent = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csvContent);
        $this->assertStringContainsString("'=CMD|'/C calc'!A0", $csvContent);
        $this->assertStringContainsString("'+201012345678", $csvContent);
        $this->assertStringContainsString("'@SUM(A1:A5)", $csvContent);
        $this->assertStringContainsString(',45,', $csvContent);
        $this->assertStringNotContainsString(',135,', $csvContent);
        $this->assertStringNotContainsString('zaid.zero@example.com', $csvContent);

        // Also verify PDF Blade view renders exact unexpired minutes & null-safe student profile
        $nullProfileStudent = User::create([
            'name' => 'No Student Row',
            'email' => 'nostudent@example.com',
            'password' => Hash::make('Pass123!'),
            'role' => 'student',
        ]);

        $pdfStudents = User::whereIn('id', [$formulaStudent->id, $nullProfileStudent->id])
            ->with(['student.country', 'packages.package'])
            ->get();

        $pdfHtml = view('dashboard.exports.students_pdf', ['students' => $pdfStudents])->render();
        $this->assertStringContainsString('<td>45</td>', $pdfHtml);
        $this->assertStringNotContainsString('<td>135</td>', $pdfHtml);
        $this->assertStringContainsString('No Student Row', $pdfHtml);
    }
}

