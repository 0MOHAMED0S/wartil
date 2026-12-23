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

        return view('dashboard.settings.free_minutes', compact('setting', 'stats', 'dailyStats', 'renewalTimeOptions'));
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
            'daily_free_minutes_target' => ['required', 'string', 'in:all_students'],
            'daily_free_minutes_renewal_time' => ['required', 'string', 'regex:/^(?:[01]\d|2[0-3]):[0-5]\d$/'],
        ], [
            'daily_free_minutes_amount.required' => 'عدد الدقائق اليومية مطلوب.',
            'daily_free_minutes_amount.integer' => 'عدد الدقائق اليومية يجب أن يكون رقماً صحيحاً.',
            'daily_free_minutes_amount.min' => 'عدد الدقائق اليومية يجب أن يكون دقيقة واحدة على الأقل.',
            'daily_free_minutes_amount.max' => 'عدد الدقائق اليومية لا يمكن أن يتجاوز 1,440 دقيقة.',
            'daily_free_minutes_target.required' => 'يجب تحديد الفئة المستفيدة.',
            'daily_free_minutes_target.in' => 'الفئة المستفيدة المختارة غير صالحة.',
            'daily_free_minutes_renewal_time.required' => 'موعد التجديد اليومي مطلوب.',
            'daily_free_minutes_renewal_time.regex' => 'صيغة موعد التجديد غير صالحة (المطلوب HH:MM بنظام 24 ساعة).',
        ]);

        $enabled = $request->boolean('daily_free_minutes_enabled');
        $amount = (int) $validated['daily_free_minutes_amount'];
        $target = (string) $validated['daily_free_minutes_target'];
        $renewalTime = $dailyFreeMinutesService->normalizeRenewalTime($validated['daily_free_minutes_renewal_time']);
        $notifyEnabled = $request->boolean('daily_free_minutes_notify_enabled');

        $oldSnapshot = [];
        $wasEnabled = false;

        $setting = DB::transaction(function () use (
            $enabled,
            $amount,
            $target,
            $renewalTime,
            $notifyEnabled,
            &$oldSnapshot,
            &$wasEnabled
        ) {
            $setting = Setting::firstOrCreate([]);
            $wasEnabled = (bool) $setting->daily_free_minutes_enabled;
            $oldSnapshot = [
                'daily_free_minutes_enabled' => $wasEnabled,
                'daily_free_minutes_amount' => (int) ($setting->daily_free_minutes_amount ?? 10),
                'daily_free_minutes_target' => (string) ($setting->daily_free_minutes_target ?? 'all_students'),
                'daily_free_minutes_renewal_time' => (string) ($setting->daily_free_minutes_renewal_time ?? '00:00'),
                'daily_free_minutes_notify_enabled' => (bool) ($setting->daily_free_minutes_notify_enabled ?? true),
            ];

            $setting->daily_free_minutes_enabled = $enabled;
            $setting->daily_free_minutes_amount = $amount;
            $setting->daily_free_minutes_target = $target;
            $setting->daily_free_minutes_renewal_time = $renewalTime;
            $setting->daily_free_minutes_notify_enabled = $notifyEnabled;
            $setting->save();

            return $setting;
        });

        // Apply enable / disable transitions immediately and safely
        if (! $enabled) {
            $dailyFreeMinutesService->deactivateAllActiveGrants();
        } elseif (! $wasEnabled && $enabled) {
            $dailyFreeMinutesService->grantCurrentCycleOnEnable($setting);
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
            ],
            $request->user()
        );

        return redirect()->back()->with('success', 'تم حفظ إعدادات الدقائق المجانية اليومية بنجاح.');
    }
}
