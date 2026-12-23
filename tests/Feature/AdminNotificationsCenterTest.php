<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\Department;
use App\Models\Role;
use App\Models\RolePermission;
use App\Models\Student;
use App\Models\Supervisor;
use App\Models\User;
use App\Models\UserDeviceToken;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminNotificationsCenterTest extends TestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        Event::fake();
        Mail::fake();
        Notification::fake();
        Http::fake();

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

        foreach ([
            '2026_01_29_010524_create_personal_access_tokens_table.php',
            '2026_03_04_210531_create_notifications_table.php',
            '2026_12_23_225000_add_analytics_indexes_to_notifications_table.php',
            '2026_12_20_000002_create_departments_table.php',
            '2026_12_20_000003_create_roles_table.php',
            '2026_12_20_000004_create_role_permissions_table.php',
            '2026_12_20_000005_create_supervisors_table.php',
            '2026_12_20_000006_create_supervisor_roles_table.php',
            '2026_12_20_000007_create_supervisor_permission_overrides_table.php',
            '2026_12_20_000009_create_audit_logs_table.php',
            '2026_12_21_000001_create_user_device_tokens_table.php',
        ] as $migrationFile) {
            $migration = require database_path('migrations/'.$migrationFile);
            $migration->up();
        }

        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 5);
            $table->string('currency_code')->default('EGP');
            $table->string('currency_name')->default('EGP');
            $table->string('currency_symbol')->nullable()->default('ج.م');
            $table->decimal('rate_to_usd', 15, 6)->default(1);
            $table->string('phone_code')->nullable();
            $table->boolean('status')->default(true);
            $table->timestamps();
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('country_id')->nullable();
            $table->string('phone')->nullable();
            $table->string('gender')->nullable()->default('male');
            $table->timestamps();
            $table->softDeletes();
        });

        $this->admin = $this->createUser('المدير العام', 'admin@wartil.test', 'admin');
    }

    private function createUser(string $name, string $email, string $role = 'student'): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'role' => $role,
            'password' => Hash::make('password123'),
            'privacy_agree' => true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function insertNotification(
        User $recipient,
        array $data,
        ?Carbon $createdAt = null,
        ?Carbon $readAt = null
    ): string {
        $id = (string) Str::uuid();
        $created = ($createdAt ?? Carbon::now())->format('Y-m-d H:i:s');

        DB::table('notifications')->insert([
            'id' => $id,
            'type' => \App\Notifications\DynamicNotification::class,
            'notifiable_type' => User::class,
            'notifiable_id' => $recipient->id,
            'data' => json_encode($data, JSON_UNESCAPED_UNICODE),
            'read_at' => $readAt?->format('Y-m-d H:i:s'),
            'created_at' => $created,
            'updated_at' => $created,
        ]);

        return $id;
    }

    private function createSupervisor(bool $canEditSettings): User
    {
        $suffix = Str::random(6);

        $department = Department::create([
            'name' => 'قسم المتابعة '.$suffix,
            'slug' => 'follow-up-'.$suffix,
            'is_active' => true,
        ]);

        $role = Role::create([
            'name' => 'مشرف إشعارات '.$suffix,
            'slug' => 'notif-sup-'.$suffix,
            'department_id' => $department->id,
            'is_active' => true,
        ]);

        if ($canEditSettings) {
            RolePermission::create([
                'role_id' => $role->id,
                'module' => 'settings',
                'action' => 'edit',
            ]);
        }

        $user = $this->createUser('مشرف ورتل', 'sup.'.Str::random(6).'@wartil.test', 'supervisor');

        $supervisor = Supervisor::create([
            'user_id' => $user->id,
            'department_id' => $department->id,
            'status' => Supervisor::STATUS_ACTIVE,
            'scope_config' => ['mode' => 'all'],
        ]);

        $supervisor->roles()->attach($role->id);

        return $user;
    }

    public function test_sidebar_and_topbar_both_expose_canonical_notifications_entry_point_with_badge_and_active_state(): void
    {
        $now = Carbon::now();

        for ($i = 1; $i <= 3; $i++) {
            $this->insertNotification($this->admin, [
                'type' => 'new_order',
                'title' => "طلب شراء رقم {$i}",
                'body' => "تفاصيل الطلب رقم {$i}",
                'channel_id' => 'wartil_finance',
            ], $now->copy()->subMinutes($i));
        }

        $canonicalUrl = route('admin.notifications.index');

        // 1. On Notifications page: sidebar link is active + unread badge + top-bar bell dropdown intact
        $notifResponse = $this->actingAs($this->admin)->get($canonicalUrl);
        $notifResponse->assertOk();
        $notifResponse->assertSee('id="sidebarNotificationsLink"', false);
        $notifResponse->assertSee('الإشعارات');
        $notifResponse->assertSee('عرض كل الإشعارات');
        $notifResponse->assertSee('3 جديد');

        $html = $notifResponse->getContent();
        $this->assertMatchesRegularExpression(
            '/<a\s+href="'.preg_quote($canonicalUrl, '/').'"[^>]*class="sidebar-link[^"]*active[^"]*"[^>]*id="sidebarNotificationsLink"/s',
            $html
        );
        // Both sidebar and top-bar "عرض كل الإشعارات" point to the exact same canonical route
        $this->assertGreaterThanOrEqual(2, substr_count($html, 'href="'.$canonicalUrl.'"'));

        // 2. On another dashboard page (/profile): sidebar link is present with badge and NOT active
        $profileResponse = $this->actingAs($this->admin)->get(route('profile'));
        $profileResponse->assertOk();
        $profileResponse->assertSee('id="sidebarNotificationsLink"', false);
        $profileResponse->assertSee('عرض كل الإشعارات');

        $profileHtml = $profileResponse->getContent();
        $this->assertMatchesRegularExpression(
            '/<a\s+href="'.preg_quote($canonicalUrl, '/').'"[^>]*class="sidebar-link justify-content-between "\s*id="sidebarNotificationsLink"/s',
            $profileHtml
        );
    }

    public function test_mark_single_read_mark_all_read_and_delete_preserve_behavior_and_enforce_owner_isolation(): void
    {
        $student = $this->createUser('طالب ورتل', 'student1@wartil.test', 'student');

        $n1 = $this->insertNotification($this->admin, [
            'type' => 'new_student',
            'title' => 'انضمام طالب جديد',
            'body' => 'سجل طالب جديد في المنصة.',
            'channel_id' => 'wartil_general',
        ]);
        $n2 = $this->insertNotification($this->admin, [
            'type' => 'new_order',
            'title' => 'عملية شراء جديدة',
            'body' => 'تم شراء باقة جديدة.',
            'channel_id' => 'wartil_finance',
        ]);
        $n3 = $this->insertNotification($this->admin, [
            'type' => 'new_withdrawal',
            'title' => 'طلب سحب أرباح',
            'body' => 'طلب معلم سحب أرباحه.',
            'channel_id' => 'wartil_finance',
        ]);
        $studentNotif = $this->insertNotification($student, [
            'type' => 'admin_broadcast',
            'title' => 'إشعار خاص بالطالب',
            'body' => 'محتوى خاص بالطالب.',
            'channel_id' => 'wartil_general',
        ]);

        // 1. Mark single notification as read (redirect)
        $this->actingAs($this->admin)
            ->post(route('admin.notifications.read', $n1))
            ->assertRedirect();

        $this->assertNotNull(DB::table('notifications')->where('id', $n1)->value('read_at'));
        $this->assertNull(DB::table('notifications')->where('id', $n2)->value('read_at'));

        // 2. Mark single notification as read (AJAX JSON)
        $this->actingAs($this->admin)
            ->postJson(route('admin.notifications.read', $n2))
            ->assertOk()
            ->assertJson([
                'status' => true,
                'unread_count' => 1,
            ]);

        // 3. Mark all as read preserves exact flash message & never touches other users' notifications
        $this->actingAs($this->admin)
            ->post(route('admin.notifications.readAll'))
            ->assertRedirect()
            ->assertSessionHas('success', 'تم تحديد جميع الإشعارات كمقروءة.');

        $this->assertNotNull(DB::table('notifications')->where('id', $n3)->value('read_at'));
        $this->assertNull(DB::table('notifications')->where('id', $studentNotif)->value('read_at'));

        // 4. Delete single admin notification (redirect + AJAX JSON)
        $this->actingAs($this->admin)
            ->delete(route('admin.notifications.destroy', $n1))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('notifications', ['id' => $n1]);

        $this->actingAs($this->admin)
            ->deleteJson(route('admin.notifications.destroy', $n2))
            ->assertOk()
            ->assertJson([
                'status' => true,
                'unread_count' => 0,
            ]);
        $this->assertDatabaseMissing('notifications', ['id' => $n2]);

        // 5. Isolation: Admin cannot mark read or delete another user's notification via inbox endpoints
        $this->actingAs($this->admin)
            ->post(route('admin.notifications.read', $studentNotif))
            ->assertNotFound();

        $this->actingAs($this->admin)
            ->delete(route('admin.notifications.destroy', $studentNotif))
            ->assertNotFound();

        $this->assertDatabaseHas('notifications', ['id' => $studentNotif]);
    }

    public function test_kpi_summary_strip_computes_exact_campaigns_reach_read_unread_rate_and_today_counts(): void
    {
        $today = Carbon::now()->startOfHour();
        $yesterday = Carbon::yesterday()->setTime(15, 30, 0);

        $students = [
            $this->createUser('أحمد محمد', 'st1@wartil.test', 'student'),
            $this->createUser('سارة علي', 'st2@wartil.test', 'student'),
            $this->createUser('عمر حسن', 'st3@wartil.test', 'student'),
        ];
        $teacher = $this->createUser('الشيخ طارق', 't1@wartil.test', 'teacher');

        UserDeviceToken::create([
            'user_id' => $students[0]->id,
            'token' => 'fcm_token_active_1',
            'platform' => 'android',
            'app_type' => UserDeviceToken::APP_STUDENT,
            'is_active' => true,
        ]);

        // Campaign A (Today): Broadcast to 4 users -> 3 read, 1 unread
        foreach ([$students[0], $students[1], $students[2], $teacher] as $idx => $recipient) {
            $this->insertNotification($recipient, [
                'type' => 'admin_broadcast',
                'title' => 'إعلان مسابقة رمضان',
                'body' => 'شارك معنا في مسابقة التلاوة الكبرى.',
                'channel_id' => 'wartil_general',
            ], $today, $idx < 3 ? $today->copy()->addMinutes(5) : null);
        }

        // Campaign B (Yesterday): Daily free minutes to 2 students -> 1 read, 1 unread
        foreach ([$students[0], $students[1]] as $idx => $student) {
            $this->insertNotification($student, [
                'type' => 'daily_free_minutes',
                'title' => 'دقائقك اليومية المجانية جاهزة',
                'body' => 'تم إضافة 10 دقائق مجانية لحسابك اليوم.',
                'channel_id' => 'wartil_finance',
                'target_id' => 100 + $idx, // distinct per-user target_id must still group cleanly!
            ], $yesterday, $idx === 0 ? $yesterday->copy()->addMinutes(12) : null);
        }

        // Campaign C (Today): Admin alert -> 0 read, 1 unread
        $this->insertNotification($this->admin, [
            'type' => 'new_order',
            'title' => 'عملية دفع جديدة',
            'body' => 'تم تأكيد طلب جديد بقيمة 250 ج.م.',
            'channel_id' => 'wartil_finance',
        ], $today->copy()->addMinutes(10), null);

        $response = $this->actingAs($this->admin)->get(route('admin.notifications.index'));
        $response->assertOk();

        $stats = $response->viewData('stats');

        $this->assertSame(3, $stats['total_campaigns']);
        $this->assertSame(7, $stats['total_reached']);
        $this->assertSame(4, $stats['read_count']);
        $this->assertSame(3, $stats['unread_count']);
        $this->assertSame(57.1, $stats['read_rate']);
        $this->assertSame(5, $stats['today_count']);
        $this->assertSame(1, $stats['unread_admin_count']);

        // Legacy KPI keys preserved 100%
        $this->assertSame(3, $stats['total_students']);
        $this->assertSame(1, $stats['total_teachers']);
        $this->assertSame(1, $stats['active_tokens']);
    }

    public function test_sent_history_groups_broadcasts_and_per_user_system_batches_and_returns_exact_recipient_details(): void
    {
        $country = Country::create(['name' => 'مصر', 'code' => 'EG']);
        $s1 = $this->createUser('أحمد خالد', 'ahmed@wartil.test', 'student');
        $s2 = $this->createUser('مريم سعيد', 'mariam@wartil.test', 'student');
        $s3 = $this->createUser('يوسف طارق', 'youssef@wartil.test', 'student');
        $t1 = $this->createUser('الشيخ محمود', 'mahmoud@wartil.test', 'teacher');

        foreach ([$s1, $s2, $s3] as $student) {
            Student::create(['user_id' => $student->id, 'country_id' => $country->id]);
        }

        Carbon::setTestNow(Carbon::parse('2026-12-23 14:20:00'));

        // 1. Trigger a real admin broadcast to all (3 students + 1 teacher = 4 recipients)
        $this->actingAs($this->admin)
            ->postJson(route('admin.notifications.broadcast'), [
                'audience' => 'all',
                'title' => 'تحديث مهم للمنصة',
                'body' => 'تم إضافة ميزة التلاوة اليومية لجميع المستخدمين.',
                'channel_id' => 'wartil_general',
                'image_url' => 'https://wartil.com/images/banner.png',
                'action_url' => '/home',
            ])
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('summary.users_targeted', 4);

        // Mark 3 of the 4 recipients as read (leave yusef unread)
        $readAt = Carbon::parse('2026-12-23 14:25:00');
        DB::table('notifications')
            ->whereIn('notifiable_id', [$s1->id, $s2->id, $t1->id])
            ->update(['read_at' => $readAt->format('Y-m-d H:i:s')]);

        // 2. Insert a system batch (daily_free_minutes) at another minute with distinct per-user metadata
        $batchTime = Carbon::parse('2026-12-23 09:00:00');
        foreach ([$s1, $s2, $s3] as $i => $student) {
            $this->insertNotification($student, [
                'type' => 'daily_free_minutes',
                'title' => 'تم تجديد دقائقك اليومية',
                'body' => 'رصيدك اليومي المجاني جاهز الآن للاستخدام.',
                'channel_id' => 'wartil_finance',
                'user_package_id' => 500 + $i,
                'minutes' => 10,
            ], $batchTime, $i === 0 ? $batchTime->copy()->addMinutes(15) : null);
        }

        // Verify grouped Sent History tab
        $historyResponse = $this->actingAs($this->admin)
            ->get(route('admin.notifications.index', ['tab' => 'history']));

        $historyResponse->assertOk();
        $historyResponse->assertSee('تحديث مهم للمنصة');
        $historyResponse->assertSee('تم تجديد دقائقك اليومية');
        $historyResponse->assertSee('وصلت لـ 4 مستخدم');
        $historyResponse->assertSee('وصلت لـ 3 مستخدم');

        $sentHistory = $historyResponse->viewData('sentHistory');
        $this->assertSame(2, $sentHistory->total());

        $broadcastRow = $sentHistory->firstWhere('type', 'admin_broadcast');
        $this->assertNotNull($broadcastRow);
        $this->assertSame(4, $broadcastRow->reached_count);
        $this->assertSame(3, $broadcastRow->read_count);
        $this->assertSame(1, $broadcastRow->unread_count);
        $this->assertSame(75.0, $broadcastRow->read_rate);
        $this->assertSame('بث إداري', $broadcastRow->type_label);

        $dailyRow = $sentHistory->firstWhere('type', 'daily_free_minutes');
        $this->assertNotNull($dailyRow);
        $this->assertSame(3, $dailyRow->reached_count);
        $this->assertSame(1, $dailyRow->read_count);
        $this->assertSame(2, $dailyRow->unread_count);
        $this->assertSame(33.3, $dailyRow->read_rate);
        $this->assertSame('دقائق مجانية يومية', $dailyRow->type_label);

        // Verify Details JSON Endpoint (status=all)
        $detailsAll = $this->actingAs($this->admin)
            ->getJson(route('admin.notifications.history.details', $broadcastRow->sample_id));

        $detailsAll->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.title', 'تحديث مهم للمنصة')
            ->assertJsonPath('data.body', 'تم إضافة ميزة التلاوة اليومية لجميع المستخدمين.')
            ->assertJsonPath('data.type', 'admin_broadcast')
            ->assertJsonPath('data.image_url', 'https://wartil.com/images/banner.png')
            ->assertJsonPath('data.action_url', '/home')
            ->assertJsonPath('data.stats.reached_count', 4)
            ->assertJsonPath('data.stats.read_count', 3)
            ->assertJsonPath('data.stats.unread_count', 1)
            ->assertJsonPath('data.stats.read_rate', 75);

        $recipients = collect($detailsAll->json('data.recipients'));
        $this->assertCount(4, $recipients);

        $unreadRecipient = $recipients->firstWhere('email', 'youssef@wartil.test');
        $this->assertNotNull($unreadRecipient);
        $this->assertFalse($unreadRecipient['is_read']);
        $this->assertSame('غير مقروء', $unreadRecipient['status_label']);
        $this->assertNull($unreadRecipient['read_at']);
        $this->assertSame('طالب', $unreadRecipient['role_label']);

        $teacherRecipient = $recipients->firstWhere('email', 'mahmoud@wartil.test');
        $this->assertNotNull($teacherRecipient);
        $this->assertTrue($teacherRecipient['is_read']);
        $this->assertSame('مقروء', $teacherRecipient['status_label']);
        $this->assertNotNull($teacherRecipient['read_at']);
        $this->assertSame('معلم', $teacherRecipient['role_label']);

        // Verify Details JSON Endpoint (status=read)
        $detailsRead = $this->actingAs($this->admin)
            ->getJson(route('admin.notifications.history.details', ['id' => $broadcastRow->sample_id, 'status' => 'read']));
        $detailsRead->assertOk();
        $this->assertCount(3, $detailsRead->json('data.recipients'));
        foreach ($detailsRead->json('data.recipients') as $r) {
            $this->assertTrue($r['is_read']);
        }

        // Verify Details JSON Endpoint (status=unread)
        $detailsUnread = $this->actingAs($this->admin)
            ->getJson(route('admin.notifications.history.details', ['id' => $broadcastRow->sample_id, 'status' => 'unread']));
        $detailsUnread->assertOk();
        $this->assertCount(1, $detailsUnread->json('data.recipients'));
        $this->assertSame('youssef@wartil.test', $detailsUnread->json('data.recipients.0.email'));
        $this->assertFalse($detailsUnread->json('data.recipients.0.is_read'));

        // Non-existent ID returns 404
        $this->actingAs($this->admin)
            ->getJson(route('admin.notifications.history.details', (string) Str::uuid()))
            ->assertNotFound()
            ->assertJson(['status' => false]);

        Carbon::setTestNow();
    }

    public function test_server_side_search_and_filters_work_accurately_for_both_inbox_and_sent_history(): void
    {
        $student = $this->createUser('طالبة ورتل', 'filter.student@wartil.test', 'student');
        $day1 = Carbon::parse('2026-12-20 10:00:00');
        $day2 = Carbon::parse('2026-12-23 11:00:00');

        // Admin Inbox fixtures
        $this->insertNotification($this->admin, [
            'type' => 'new_order',
            'title' => 'طلب باقة ذهبية',
            'body' => 'عملية دفع ناجحة عبر إكس باي.',
            'channel_id' => 'wartil_finance',
        ], $day1, $day1->copy()->addMinutes(5)); // READ, day1

        $this->insertNotification($this->admin, [
            'type' => 'new_withdrawal',
            'title' => 'طلب سحب معلم عاجل',
            'body' => 'يرجى مراجعة طلب التحويل البنكي.',
            'channel_id' => 'wartil_finance',
        ], $day2, null); // UNREAD, day2

        // Sent History fixtures
        $this->insertNotification($student, [
            'type' => 'daily_free_minutes',
            'title' => 'دقائق مجانية يومية خاصة',
            'body' => 'استمتع بـ 15 دقيقة مجانية اليوم.',
            'channel_id' => 'wartil_finance',
        ], $day2, null); // UNREAD ONLY

        $this->insertNotification($student, [
            'type' => 'booking_reminder',
            'title' => 'تذكير بحجزك القادم',
            'body' => 'تبدأ جلستك بعد 10 دقائق.',
            'channel_id' => 'wartil_bookings',
        ], $day1, $day1->copy()->addMinutes(2)); // ALL READ

        // --- Inbox Filters ---
        $inboxUnread = $this->actingAs($this->admin)->get(route('admin.notifications.index', [
            'tab' => 'inbox',
            'inbox_status' => 'unread',
        ]));
        $inboxUnread->assertOk();
        $this->assertSame(1, $inboxUnread->viewData('notifications')->total());
        $this->assertSame('طلب سحب معلم عاجل', $inboxUnread->viewData('notifications')->first()->data['title']);

        $inboxRead = $this->actingAs($this->admin)->get(route('admin.notifications.index', [
            'tab' => 'inbox',
            'inbox_status' => 'read',
        ]));
        $this->assertSame(1, $inboxRead->viewData('notifications')->total());
        $this->assertSame('طلب باقة ذهبية', $inboxRead->viewData('notifications')->first()->data['title']);

        $inboxTypeSearchDate = $this->actingAs($this->admin)->get(route('admin.notifications.index', [
            'tab' => 'inbox',
            'inbox_type' => 'new_order',
            'inbox_search' => 'إكس باي',
            'inbox_from' => '2026-12-20',
            'inbox_to' => '2026-12-20',
        ]));
        $this->assertSame(1, $inboxTypeSearchDate->viewData('notifications')->total());

        // --- History Filters (auto-activates history tab even without explicit tab=history) ---
        $histByType = $this->actingAs($this->admin)->get(route('admin.notifications.index', [
            'history_type' => 'daily_free_minutes',
        ]));
        $histByType->assertOk();
        $this->assertSame('history', $histByType->viewData('activeTab'));
        $this->assertSame(1, $histByType->viewData('sentHistory')->total());
        $this->assertSame('دقائق مجانية يومية خاصة', $histByType->viewData('sentHistory')->first()->title);

        $histByChannel = $this->actingAs($this->admin)->get(route('admin.notifications.index', [
            'history_channel' => 'wartil_bookings',
        ]));
        $this->assertSame(1, $histByChannel->viewData('sentHistory')->total());
        $this->assertSame('booking_reminder', $histByChannel->viewData('sentHistory')->first()->type);

        $histAllRead = $this->actingAs($this->admin)->get(route('admin.notifications.index', [
            'history_status' => 'all_read',
        ]));
        $this->assertSame(2, $histAllRead->viewData('sentHistory')->total());

        $histUnreadOnly = $this->actingAs($this->admin)->get(route('admin.notifications.index', [
            'history_status' => 'unread_only',
        ]));
        $this->assertSame(2, $histUnreadOnly->viewData('sentHistory')->total());

        $histSearchDate = $this->actingAs($this->admin)->get(route('admin.notifications.index', [
            'history_search' => '15 دقيقة',
            'history_from' => '2026-12-23',
            'history_to' => '2026-12-23',
        ]));
        $this->assertSame(1, $histSearchDate->viewData('sentHistory')->total());
        $this->assertSame('daily_free_minutes', $histSearchDate->viewData('sentHistory')->first()->type);
    }

    public function test_authorization_and_permission_boundaries_for_guests_students_teachers_and_supervisors(): void
    {
        $student = $this->createUser('طالب', 'auth.student@wartil.test', 'student');
        $teacher = $this->createUser('معلم', 'auth.teacher@wartil.test', 'teacher');
        $supReadOnly = $this->createSupervisor(false);
        $supCanBroadcast = $this->createSupervisor(true);

        $notifId = $this->insertNotification($this->admin, [
            'type' => 'new_student',
            'title' => 'إشعار اختبار صلاحيات',
            'body' => 'محتوى اختبار.',
            'channel_id' => 'wartil_general',
        ]);

        // 1. Unauthenticated guests are redirected to admin.login across all notification routes
        $this->get(route('admin.notifications.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.notifications.history.details', $notifId))->assertRedirect(route('admin.login'));
        $this->post(route('admin.notifications.read', $notifId))->assertRedirect(route('admin.login'));
        $this->post(route('admin.notifications.readAll'))->assertRedirect(route('admin.login'));
        $this->delete(route('admin.notifications.destroy', $notifId))->assertRedirect(route('admin.login'));
        $this->post(route('admin.notifications.broadcast'), [])->assertRedirect(route('admin.login'));

        // 2. Non-admin roles (student & teacher) are strictly forbidden (403)
        foreach ([$student, $teacher] as $nonAdmin) {
            $this->actingAs($nonAdmin)->get(route('admin.notifications.index'))->assertForbidden();
            $this->actingAs($nonAdmin)->get(route('admin.notifications.history.details', $notifId))->assertForbidden();
            $this->actingAs($nonAdmin)->post(route('admin.notifications.read', $notifId))->assertForbidden();
            $this->actingAs($nonAdmin)->post(route('admin.notifications.readAll'))->assertForbidden();
            $this->actingAs($nonAdmin)->delete(route('admin.notifications.destroy', $notifId))->assertForbidden();
            $this->actingAs($nonAdmin)->post(route('admin.notifications.broadcast'), [
                'audience' => 'all',
                'title' => 'x',
                'body' => 'y',
            ])->assertForbidden();
        }

        // 3. Supervisor without settings.edit can view Notifications Center & history details, but cannot broadcast
        $supPage = $this->actingAs($supReadOnly)->get(route('admin.notifications.index'));
        $supPage->assertOk();
        $supPage->assertSee('id="sidebarNotificationsLink"', false);
        $supPage->assertDontSee('id="broadcastForm"', false);

        $this->actingAs($supReadOnly)
            ->getJson(route('admin.notifications.history.details', $notifId))
            ->assertOk()
            ->assertJsonPath('status', true);

        $this->actingAs($supReadOnly)
            ->postJson(route('admin.notifications.broadcast'), [
                'audience' => 'all',
                'title' => 'محاولة بث',
                'body' => 'غير مصرح.',
            ])
            ->assertForbidden();

        // 4. Supervisor WITH settings.edit sees Broadcast Composer
        $this->actingAs($supCanBroadcast)
            ->get(route('admin.notifications.index'))
            ->assertOk()
            ->assertSee('id="broadcastForm"', false);
    }

    public function test_history_and_details_endpoints_execute_in_constant_o1_queries_without_n_plus_1_and_indexes_exist(): void
    {
        // Verify analytics indexes exist and migration down()/up() is idempotent
        $this->assertTrue(Schema::hasIndex('notifications', 'notifications_created_at_idx'));
        $this->assertTrue(Schema::hasIndex('notifications', 'notifications_read_created_idx'));

        $indexMigration = require database_path('migrations/2026_12_23_225000_add_analytics_indexes_to_notifications_table.php');
        $indexMigration->down();
        $this->assertFalse(Schema::hasIndex('notifications', 'notifications_created_at_idx'));
        $indexMigration->up();
        $this->assertTrue(Schema::hasIndex('notifications', 'notifications_created_at_idx'));
        $this->assertTrue(Schema::hasIndex('notifications', 'notifications_read_created_idx'));

        $sentAt = Carbon::parse('2026-12-23 16:00:00');
        $u1 = $this->createUser('طالب أول', 'perf1@wartil.test', 'student');
        $u2 = $this->createUser('طالب ثاني', 'perf2@wartil.test', 'student');

        $sampleId = $this->insertNotification($u1, [
            'type' => 'admin_broadcast',
            'title' => 'اختبار الأداء',
            'body' => 'إشعار لاختبار استقرار عدد الاستعلامات.',
            'channel_id' => 'wartil_general',
        ], $sentAt, $sentAt->copy()->addMinutes(2));

        $this->insertNotification($u2, [
            'type' => 'admin_broadcast',
            'title' => 'اختبار الأداء',
            'body' => 'إشعار لاختبار استقرار عدد الاستعلامات.',
            'channel_id' => 'wartil_general',
        ], $sentAt, null);

        // Warm up once before measuring
        $this->actingAs($this->admin)->get(route('admin.notifications.index', ['tab' => 'history']))->assertOk();
        $this->actingAs($this->admin)->getJson(route('admin.notifications.history.details', $sampleId))->assertOk();

        // Baseline query counts with 2 recipients
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($this->admin)->get(route('admin.notifications.index', ['tab' => 'history']))->assertOk();
        $historyQueriesSmall = count(DB::getQueryLog());

        DB::flushQueryLog();
        $this->actingAs($this->admin)->getJson(route('admin.notifications.history.details', $sampleId))->assertOk();
        $detailsQueriesSmall = count(DB::getQueryLog());
        DB::disableQueryLog();

        // Scale up: add 18 more users & 18 more notifications in the same campaign + 5 extra campaigns
        for ($i = 3; $i <= 20; $i++) {
            $user = $this->createUser("طالب {$i}", "perf{$i}@wartil.test", 'student');
            $this->insertNotification($user, [
                'type' => 'admin_broadcast',
                'title' => 'اختبار الأداء',
                'body' => 'إشعار لاختبار استقرار عدد الاستعلامات.',
                'channel_id' => 'wartil_general',
            ], $sentAt, $i % 2 === 0 ? $sentAt->copy()->addMinutes(4) : null);
        }

        for ($c = 1; $c <= 5; $c++) {
            $this->insertNotification($u1, [
                'type' => 'daily_free_minutes',
                'title' => "حملة إضافية {$c}",
                'body' => "محتوى الحملة الإضافية رقم {$c}.",
                'channel_id' => 'wartil_finance',
            ], $sentAt->copy()->subMinutes($c * 10), null);
        }

        // Measure query counts again at 10x scale
        DB::flushQueryLog();
        DB::enableQueryLog();
        $largeHistory = $this->actingAs($this->admin)->get(route('admin.notifications.index', ['tab' => 'history']));
        $largeHistory->assertOk();
        $historyQueriesLarge = count(DB::getQueryLog());

        DB::flushQueryLog();
        $largeDetails = $this->actingAs($this->admin)->getJson(route('admin.notifications.history.details', $sampleId));
        $largeDetails->assertOk()
            ->assertJsonPath('data.stats.reached_count', 20);
        $detailsQueriesLarge = count(DB::getQueryLog());
        DB::disableQueryLog();

        // Exact O(1) constant query counts regardless of recipient/campaign growth
        $this->assertSame($historyQueriesSmall, $historyQueriesLarge);
        $this->assertSame($detailsQueriesSmall, $detailsQueriesLarge);
        $this->assertLessThanOrEqual(8, $detailsQueriesLarge);
    }

    public function test_mobile_notifications_api_remains_100_percent_unchanged(): void
    {
        $student = $this->createUser('طالب الموبايل', 'mobile.notif@wartil.test', 'student');

        $notifId = $this->insertNotification($student, [
            'type' => 'daily_free_minutes',
            'title' => 'دقائقك اليومية',
            'body' => 'تم إضافة 10 دقائق مجانية.',
            'channel_id' => 'wartil_finance',
        ]);

        Sanctum::actingAs($student);

        $this->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.unread_count', 1)
            ->assertJsonPath('data.notifications.0.id', $notifId);

        // Legacy Mobile Notifications API remains untouched
        $this->getJson('/api/notifications')->assertOk();

        $this->postJson("/api/v1/notifications/{$notifId}/read")
            ->assertOk()
            ->assertJsonPath('status', true);

        $this->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonPath('data.unread_count', 0);
    }
}
