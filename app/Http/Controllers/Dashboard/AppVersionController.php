<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\AppVersion;
use App\Services\AppVersionService;
use App\Services\AuditLogService;
use App\Services\PermissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AppVersionController extends Controller
{
    public function __construct(
        private readonly AppVersionService $appVersionService,
        private readonly AuditLogService $auditLog,
        private readonly PermissionService $permissionService
    ) {}

    public function index(Request $request): View
    {
        AppVersion::ensureDefaults();

        $orderMap = [
            'teacher:android' => 1,
            'teacher:ios' => 2,
            'student:android' => 3,
            'student:ios' => 4,
        ];

        $versions = AppVersion::query()
            ->with('updatedByUser:id,name')
            ->get()
            ->sortBy(fn (AppVersion $v) => $orderMap["{$v->app_type}:{$v->platform}"] ?? 99)
            ->values();

        $canEdit = $this->permissionService->can($request->user(), 'settings', 'edit');

        return view('dashboard.app_versions', compact('versions', 'canEdit'));
    }

    public function update(Request $request, AppVersion $appVersion): RedirectResponse
    {
        $validated = $request->validate([
            'min_version' => ['required', 'string', 'max:30'],
            'min_build_number' => ['required', 'integer', 'min:1'],
            'latest_version' => ['required', 'string', 'max:30'],
            'latest_build_number' => ['required', 'integer', 'gte:min_build_number'],
            'enforce_http_426' => ['nullable', 'boolean'],
            'store_url' => ['nullable', 'url', 'max:500'],
            'title_ar' => ['required', 'string', 'max:150'],
            'title_en' => ['required', 'string', 'max:150'],
            'message_ar' => ['required', 'string', 'max:1000'],
            'message_en' => ['required', 'string', 'max:1000'],
        ], [
            'min_version.required' => 'يرجى إدخال الحد الأدنى للإصدار.',
            'min_build_number.required' => 'يرجى إدخال الحد الأدنى لرقم البناء.',
            'min_build_number.min' => 'رقم البناء الأدنى يجب أن يكون 1 على الأقل.',
            'latest_version.required' => 'يرجى إدخال رقم أحدث إصدار.',
            'latest_build_number.required' => 'يرجى إدخال رقم أحدث بناء.',
            'latest_build_number.gte' => 'أحدث رقم بناء (latest_build_number) يجب أن يكون أكبر من أو يساوي الحد الأدنى (min_build_number).',
            'store_url.url' => 'رابط المتجر يجب أن يكون رابطاً صحيحاً يبدأ بـ https://.',
            'title_ar.required' => 'العنوان العربي مطلوب.',
            'title_en.required' => 'العنوان الإنجليزي مطلوب.',
            'message_ar.required' => 'نص الرسالة العربية مطلوب.',
            'message_en.required' => 'نص الرسالة الإنجليزية مطلوب.',
        ]);

        $oldValues = [
            'app_type' => $appVersion->app_type,
            'platform' => $appVersion->platform,
            'min_version' => $appVersion->min_version,
            'min_build_number' => (int) $appVersion->min_build_number,
            'latest_version' => $appVersion->latest_version,
            'latest_build_number' => (int) $appVersion->latest_build_number,
            'enforce_http_426' => (bool) $appVersion->enforce_http_426,
            'store_url' => $appVersion->store_url,
            'title_ar' => $appVersion->title_ar,
            'title_en' => $appVersion->title_en,
            'message_ar' => $appVersion->message_ar,
            'message_en' => $appVersion->message_en,
        ];

        $enforce426 = $request->boolean('enforce_http_426');

        $appVersion->update([
            'min_version' => trim((string) $validated['min_version']),
            'min_build_number' => (int) $validated['min_build_number'],
            'latest_version' => trim((string) $validated['latest_version']),
            'latest_build_number' => (int) $validated['latest_build_number'],
            'enforce_http_426' => $enforce426,
            'store_url' => ! empty($validated['store_url']) ? trim((string) $validated['store_url']) : null,
            'title_ar' => trim((string) $validated['title_ar']),
            'title_en' => trim((string) $validated['title_en']),
            'message_ar' => trim((string) $validated['message_ar']),
            'message_en' => trim((string) $validated['message_en']),
            'updated_by' => $request->user()?->id,
        ]);

        $this->appVersionService->clearCache($appVersion->app_type, $appVersion->platform);

        $newValues = [
            'app_type' => $appVersion->app_type,
            'platform' => $appVersion->platform,
            'min_version' => $appVersion->min_version,
            'min_build_number' => (int) $appVersion->min_build_number,
            'latest_version' => $appVersion->latest_version,
            'latest_build_number' => (int) $appVersion->latest_build_number,
            'enforce_http_426' => (bool) $appVersion->enforce_http_426,
            'store_url' => $appVersion->store_url,
            'title_ar' => $appVersion->title_ar,
            'title_en' => $appVersion->title_en,
            'message_ar' => $appVersion->message_ar,
            'message_en' => $appVersion->message_en,
        ];

        $label = $appVersion->displayLabelAr();

        $this->auditLog->log(
            'app_versions',
            'update',
            "تحديث إعدادات إصدار {$label} (min: {$appVersion->min_version} #{$appVersion->min_build_number} / latest: {$appVersion->latest_version} #{$appVersion->latest_build_number})",
            $appVersion,
            $label,
            $oldValues,
            $newValues,
            $request->user()
        );

        return redirect()
            ->back()
            ->with('success', "تم حفظ إعدادات {$label} وتحديث الكاش فوراً بنجاح.")
            ->with('updated_version_id', $appVersion->id);
    }
}

