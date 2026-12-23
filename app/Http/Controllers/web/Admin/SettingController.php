<?php

namespace App\Http\Controllers\web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\UserPackage;
use App\Services\AuditLogService;
use App\Services\DailyFreeMinutesService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class SettingController extends Controller
{
    public function toggleTeacherRegistration(Request $request)
    {
        $raw = $request->input('teacher_application_status');
        $isOpen = $request->boolean('teacher_application_status')
            || (is_string($raw) && strtolower(trim($raw)) === 'open');
        $status = $isOpen ? 'open' : 'close';

        $oldStatus = null;
        $setting = DB::transaction(function () use ($status, &$oldStatus) {
            $setting = Setting::firstOrCreate([]);
            $oldStatus = (string) ($setting->teacher_application_status ?? '');
            $setting->teacher_application_status = $status;
            $setting->save();

            return $setting;
        });

        AuditLogService::record(
            'settings',
            'update',
            $status === 'open' ? 'فتح باب تسجيل المعلمين الجدد' : 'إغلاق باب تسجيل المعلمين الجدد',
            $setting,
            'إعدادات تسجيل المعلمين',
            ['teacher_application_status' => $oldStatus],
            ['teacher_application_status' => $status],
            $request->user()
        );

        $message = ($status === 'open')
            ? 'تم فتح باب التسجيل بنجاح'
            : 'تم إغلاق باب التسجيل بنجاح';

        return redirect()->back()->with('success', $message);
    }

    public function freeMinutes(DailyFreeMinutesService $dailyFreeMinutesService)
    {
        $setting = Setting::firstOrCreate([]);
        $now = Carbon::now();

        $welcomeQuery = UserPackage::query()
            ->whereNull('package_id')
            ->where('is_gift', true);

        if (Schema::hasTable('user_packages') && Schema::hasColumn('user_packages', 'is_daily_gift')) {
            $welcomeQuery->excludeDailyGifts();
        }

        $totalGrantsCount = (clone $welcomeQuery)->count();

        $activeAggregates = (clone $welcomeQuery)
            ->whereIn('status', ['active', 'Active'])
            ->where('remaining_minutes', '>', 0)
            ->where(function ($q) use ($now) {
                $q->whereNull('expires_at')
                    ->orWhere('expires_at', '>', $now);
            })
            ->selectRaw('COUNT(*) as active_count, COALESCE(SUM(remaining_minutes), 0) as total_remaining')
            ->first();

        $activeGrantsCount = (int) ($activeAggregates->active_count ?? 0);
        $totalRemainingMinutes = UserPackage::normalizeNumber(round((float) ($activeAggregates->total_remaining ?? 0), 2));
        $expiredOrUsedCount = max(0, $totalGrantsCount - $activeGrantsCount);

        $stats = [
            'total_grants_count' => $totalGrantsCount,
            'active_grants_count' => $activeGrantsCount,
            'total_remaining_minutes' => $totalRemainingMinutes,
            'expired_or_used_count' => $expiredOrUsedCount,
        ];

        $dailyStats = $dailyFreeMinutesService->getAdminStats($setting, $now);
        $renewalTimeOptions = $dailyFreeMinutesService->renewalTimeOptions();
        $targetAudienceOptions = $dailyFreeMinutesService->targetAudienceOptions();
        $newStudentDays = max(1, (int) ($setting->daily_free_minutes_new_student_days ?? DailyFreeMinutesService::DEFAULT_NEW_STUDENT_DAYS));
        $targetAudienceCounts = $dailyFreeMinutesService->getTargetAudienceCounts($newStudentDays, $now);
        $weekDayOptions = $dailyFreeMinutesService->weekDayOptions();
        $recentDailyLogs = $dailyFreeMinutesService->getRecentLogs(15);

        return view('dashboard.settings.free_minutes', compact(
            'setting',
            'stats',
            'dailyStats',
            'renewalTimeOptions',
            'targetAudienceOptions',
            'targetAudienceCounts',
            'weekDayOptions',
            'recentDailyLogs'
        ));
    }

    public function updateFreeMinutes(Request $request)
    {
        $validated = $request->validate([
            'free_minutes_amount' => ['required', 'integer', 'min:0', 'max:10000'],
            'free_minutes_validity_days' => ['required', 'integer', 'min:0', 'max:3650'],
        ], [
            'free_minutes_amount.required' => 'عدد الدقائق المجانية مطلوب.',
            'free_minutes_amount.integer' => 'عدد الدقائق المجانية يجب أن يكون رقماً صحيحاً.',
            'free_minutes_amount.min' => 'عدد الدقائق المجانية يجب أن يكون 0 أو أكثر.',
            'free_minutes_amount.max' => 'عدد الدقائق المجانية لا يمكن أن يتجاوز 10,000 دقيقة.',
            'free_minutes_validity_days.required' => 'فترة الصلاحية مطلوبة.',
            'free_minutes_validity_days.integer' => 'فترة الصلاحية يجب أن تكون رقماً صحيحاً بالأيام.',
            'free_minutes_validity_days.min' => 'فترة الصلاحية يجب أن تكون 0 أو أكثر.',
            'free_minutes_validity_days.max' => 'فترة الصلاحية لا يمكن أن تتجاوز 3,650 يوماً.',
        ]);

        $enabled = $request->boolean('free_minutes_enabled');
        $amount = (int) $validated['free_minutes_amount'];
        $validityDays = (int) $validated['free_minutes_validity_days'];

        if ($enabled && $amount <= 0) {
            return redirect()->back()
                ->withInput()
                ->withErrors([
                    'free_minutes_amount' => 'عند تفعيل الميزة يجب أن يكون عدد الدقائق المجانية أكبر من 0.',
                ]);
        }

        $oldSnapshot = [];
        $setting = DB::transaction(function () use ($enabled, $amount, $validityDays, &$oldSnapshot) {
            $setting = Setting::firstOrCreate([]);
            $oldSnapshot = [
                'free_minutes_enabled' => (bool) $setting->free_minutes_enabled,
                'free_minutes_amount' => (int) $setting->free_minutes_amount,
                'free_minutes_validity_days' => (int) $setting->free_minutes_validity_days,
            ];
            $setting->free_minutes_enabled = $enabled;
            $setting->free_minutes_amount = $amount;
            $setting->free_minutes_validity_days = $validityDays;
            $setting->save();

            return $setting;
        });

        AuditLogService::record(
            'settings',
            'update',
            'تحديث إعدادات الدقائق الترحيبية المجانية',
            $setting,
            'إعدادات الدقائق المجانية',
            $oldSnapshot,
            [
                'free_minutes_enabled' => $enabled,
                'free_minutes_amount' => $amount,
                'free_minutes_validity_days' => $validityDays,
            ],
            $request->user()
        );

        return redirect()->back()->with('success', 'تم حفظ إعدادات الدقائق المجانية بنجاح.');
    }

    public function updateDailyFreeMinutes(Request $request, DailyFreeMinutesService $dailyFreeMinutesService)
    {
        $validated = $request->validate([
            'daily_free_minutes_amount' => ['required', 'integer', 'min:1', 'max:1440'],
            'daily_free_minutes_target' => ['required', 'string', Rule::in($dailyFreeMinutesService->allowedTargetAudiences())],
            'daily_free_minutes_renewal_time' => ['required', 'string', 'regex:/^(?:[01]\d|2[0-3]):[0-5]\d$/'],
            'daily_free_minutes_max_cap' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'daily_free_minutes_new_student_days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'daily_free_minutes_active_days' => ['nullable', 'array', 'min:1'],
            'daily_free_minutes_active_days.*' => ['integer', 'between:0,6'],
            'daily_free_minutes_notify_title' => ['nullable', 'string', 'max:120'],
            'daily_free_minutes_notify_body' => ['nullable', 'string', 'max:300'],
        ], [
            'daily_free_minutes_amount.required' => 'عدد الدقائق اليومية مطلوب.',
            'daily_free_minutes_amount.integer' => 'عدد الدقائق اليومية يجب أن يكون رقماً صحيحاً.',
            'daily_free_minutes_amount.min' => 'عدد الدقائق اليومية يجب أن يكون دقيقة واحدة على الأقل.',
            'daily_free_minutes_amount.max' => 'عدد الدقائق اليومية لا يمكن أن يتجاوز 1,440 دقيقة.',
            'daily_free_minutes_target.required' => 'يجب تحديد الفئة المستفيدة.',
            'daily_free_minutes_target.in' => 'الفئة المستفيدة المختارة غير صالحة.',
            'daily_free_minutes_renewal_time.required' => 'موعد التجديد اليومي مطلوب.',
            'daily_free_minutes_renewal_time.regex' => 'صيغة موعد التجديد غير صالحة (المطلوب HH:MM بنظام 24 ساعة).',
            'daily_free_minutes_max_cap.integer' => 'الحد الأقصى للترحيل يجب أن يكون رقماً صحيحاً.',
            'daily_free_minutes_max_cap.min' => 'الحد الأقصى للترحيل يجب أن يكون دقيقة واحدة على الأقل.',
            'daily_free_minutes_max_cap.max' => 'الحد الأقصى للترحيل لا يمكن أن يتجاوز 10,000 دقيقة.',
            'daily_free_minutes_new_student_days.integer' => 'عدد أيام تصنيف الطالب الجديد يجب أن يكون رقماً صحيحاً.',
            'daily_free_minutes_new_student_days.min' => 'عدد أيام تصنيف الطالب الجديد يجب أن يكون يوماً واحداً على الأقل.',
            'daily_free_minutes_new_student_days.max' => 'عدد أيام تصنيف الطالب الجديد لا يمكن أن يتجاوز 365 يوماً.',
            'daily_free_minutes_active_days.array' => 'صيغة الأيام المفعّلة غير صالحة.',
            'daily_free_minutes_active_days.min' => 'يجب اختيار يوم واحد على الأقل للتجديد.',
            'daily_free_minutes_active_days.*.integer' => 'قيمة اليوم المحدد غير صالحة.',
            'daily_free_minutes_active_days.*.between' => 'قيمة اليوم يجب أن تكون بين 0 و 6.',
            'daily_free_minutes_notify_title.max' => 'عنوان الإشعار لا يجب أن يتجاوز 120 حرفاً.',
            'daily_free_minutes_notify_body.max' => 'نص الإشعار لا يجب أن يتجاوز 300 حرف.',
        ]);

        $enabled = $request->boolean('daily_free_minutes_enabled');
        $amount = (int) $validated['daily_free_minutes_amount'];
        $target = (string) $validated['daily_free_minutes_target'];
        $renewalTime = $dailyFreeMinutesService->normalizeRenewalTime($validated['daily_free_minutes_renewal_time']);
        $notifyEnabled = $request->boolean('daily_free_minutes_notify_enabled');
        $rolloverEnabled = $request->boolean('daily_free_minutes_rollover_enabled');
        $maxCap = isset($validated['daily_free_minutes_max_cap']) && $validated['daily_free_minutes_max_cap'] !== ''
            ? (int) $validated['daily_free_minutes_max_cap']
            : null;
        $newStudentDays = isset($validated['daily_free_minutes_new_student_days']) && $validated['daily_free_minutes_new_student_days'] !== ''
            ? (int) $validated['daily_free_minutes_new_student_days']
            : DailyFreeMinutesService::DEFAULT_NEW_STUDENT_DAYS;
        $activeDays = isset($validated['daily_free_minutes_active_days'])
            ? $dailyFreeMinutesService->normalizeActiveDays($validated['daily_free_minutes_active_days'])
            : DailyFreeMinutesService::DEFAULT_ACTIVE_DAYS;
        $notifyTitle = isset($validated['daily_free_minutes_notify_title']) && trim($validated['daily_free_minutes_notify_title']) !== ''
            ? trim($validated['daily_free_minutes_notify_title'])
            : null;
        $notifyBody = isset($validated['daily_free_minutes_notify_body']) && trim($validated['daily_free_minutes_notify_body']) !== ''
            ? trim($validated['daily_free_minutes_notify_body'])
            : null;

        if ($rolloverEnabled && $maxCap !== null && $maxCap < $amount) {
            return redirect()->back()
                ->withInput()
                ->withErrors([
                    'daily_free_minutes_max_cap' => 'الحد الأقصى للترحيل يجب أن يكون مساوياً أو أكبر من عدد الدقائق اليومية.',
                ]);
        }

        $oldSnapshot = [];
        $wasEnabled = false;

        $setting = DB::transaction(function () use (
            $enabled,
            $amount,
            $target,
            $renewalTime,
            $notifyEnabled,
            $rolloverEnabled,
            $maxCap,
            $newStudentDays,
            $activeDays,
            $notifyTitle,
            $notifyBody,
            &$oldSnapshot,
            &$wasEnabled
        ) {
            $setting = Setting::firstOrCreate([]);
            $wasEnabled = (bool) $setting->daily_free_minutes_enabled;
            $oldSnapshot = [
                'daily_free_minutes_enabled' => $wasEnabled,
                'daily_free_minutes_amount' => (int) ($setting->daily_free_minutes_amount ?? 10),
                'daily_free_minutes_target' => (string) ($setting->daily_free_minutes_target ?? DailyFreeMinutesService::TARGET_ALL_STUDENTS),
                'daily_free_minutes_renewal_time' => (string) ($setting->daily_free_minutes_renewal_time ?? '00:00'),
                'daily_free_minutes_notify_enabled' => (bool) ($setting->daily_free_minutes_notify_enabled ?? true),
                'daily_free_minutes_rollover_enabled' => (bool) ($setting->daily_free_minutes_rollover_enabled ?? false),
                'daily_free_minutes_max_cap' => $setting->daily_free_minutes_max_cap,
                'daily_free_minutes_new_student_days' => (int) ($setting->daily_free_minutes_new_student_days ?? DailyFreeMinutesService::DEFAULT_NEW_STUDENT_DAYS),
                'daily_free_minutes_active_days' => $setting->daily_free_minutes_active_days ?? DailyFreeMinutesService::DEFAULT_ACTIVE_DAYS,
            ];

            $setting->daily_free_minutes_enabled = $enabled;
            $setting->daily_free_minutes_amount = $amount;
            $setting->daily_free_minutes_target = $target;
            $setting->daily_free_minutes_renewal_time = $renewalTime;
            $setting->daily_free_minutes_notify_enabled = $notifyEnabled;
            $setting->daily_free_minutes_rollover_enabled = $rolloverEnabled;
            $setting->daily_free_minutes_max_cap = $rolloverEnabled ? $maxCap : null;
            $setting->daily_free_minutes_new_student_days = $newStudentDays;
            $setting->daily_free_minutes_active_days = $activeDays;
            $setting->daily_free_minutes_notify_title = $notifyTitle;
            $setting->daily_free_minutes_notify_body = $notifyBody;
            $setting->save();

            return $setting;
        });

        // Apply enable / disable transitions immediately and safely
        if (! $enabled) {
            $dailyFreeMinutesService->deactivateAllActiveGrants();
        } elseif (! $wasEnabled && $enabled) {
            $dailyFreeMinutesService->grantCurrentCycleOnEnable($setting, null, $request->user()?->id);
        }

        AuditLogService::record(
            'settings',
            'update',
            'تحديث إعدادات الدقائق المجانية اليومية',
            $setting,
            'إعدادات الدقائق المجانية اليومية',
            $oldSnapshot,
            [
                'daily_free_minutes_enabled' => $enabled,
                'daily_free_minutes_amount' => $amount,
                'daily_free_minutes_target' => $target,
                'daily_free_minutes_renewal_time' => $renewalTime,
                'daily_free_minutes_notify_enabled' => $notifyEnabled,
                'daily_free_minutes_rollover_enabled' => $rolloverEnabled,
                'daily_free_minutes_max_cap' => $rolloverEnabled ? $maxCap : null,
                'daily_free_minutes_new_student_days' => $newStudentDays,
                'daily_free_minutes_active_days' => $activeDays,
                'daily_free_minutes_notify_title' => $notifyTitle,
                'daily_free_minutes_notify_body' => $notifyBody,
            ],
            $request->user()
        );

        return redirect()->back()->with('success', 'تم حفظ إعدادات الدقائق المجانية اليومية بنجاح.');
    }
}
