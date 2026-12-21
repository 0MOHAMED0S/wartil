<?php

namespace App\Http\Controllers\web\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Profile\UpdatePasswordProfileRequest;
use App\Http\Requests\Admin\Profile\UpdateProfileRequest;
use App\Models\ContactSetting;
use App\Models\Country;
use App\Models\Supervisor;
use App\Models\SupervisorPermissionOverride;
use App\Models\TeacherCategory;
use App\Models\Track;
use App\Services\PermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class ProfileController extends Controller
{
    public function __construct(
        private readonly PermissionService $permissionService
    ) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $isOwner = $this->permissionService->isOwner($user);
        $contact = null;
        try {
            $contact = ContactSetting::first();
        } catch (\Throwable) {
            $contact = null;
        }

        $modules = $this->permissionService->modules();
        $actionLabels = (array) config('permissions.action_labels', []);
        $scopeLabels = $this->permissionService->scopes();
        $sensitiveFieldLabels = $this->permissionService->sensitiveFields();
        $statusLabels = (array) config('permissions.supervisor_statuses', []);

        $totalSystemModules = count($modules);
        $totalSystemActions = collect($modules)->sum(fn (array $m) => count($m['actions'] ?? []));

        $supervisor = null;
        $effective = null;
        $profileSummary = [
            'accessible_modules_count' => $isOwner ? $totalSystemModules : 0,
            'granted_actions_count' => $isOwner ? $totalSystemActions : 0,
            'assigned_roles_count' => 0,
            'hidden_fields_count' => 0,
            'allow_overrides_count' => 0,
            'deny_overrides_count' => 0,
            'last_login_label' => null,
            'status_label' => $isOwner ? 'مالك المنصة' : 'مشرف',
        ];

        $scopeShowcase = [
            'key' => 'all',
            'label' => $scopeLabels['all'] ?? 'جميع السجلات',
            'countries' => [],
            'tracks' => [],
            'categories' => [],
            'assigned_students_count' => 0,
            'assigned_teachers_count' => 0,
        ];

        $hiddenFieldsShowcase = [];
        $permissionModulesShowcase = [];

        if (! $isOwner && $user->isSupervisor()) {
            $supervisor = $user->supervisorProfile()
                ->with([
                    'department',
                    'manager',
                    'roles' => fn ($q) => $q->where('status', 'active'),
                    'permissionOverrides',
                ])
                ->first();

            if ($supervisor) {
                $effective = $this->permissionService->resolveEffectivePermissions($supervisor);
                $scopeConfig = (array) ($supervisor->scope_config ?? []);

                $resolvedScopeKey = $this->resolveShowcaseScope($supervisor, $effective);
                $scopeShowcase = $this->buildScopeShowcase($resolvedScopeKey, $scopeConfig, $scopeLabels);

                $hiddenFieldsShowcase = collect($effective['hidden_fields'] ?? [])
                    ->map(fn (string $fieldKey) => [
                        'key' => $fieldKey,
                        'label' => $sensitiveFieldLabels[$fieldKey] ?? $fieldKey,
                    ])
                    ->values()
                    ->all();

                $grantedMap = [];
                foreach ($effective['granted_list'] ?? [] as $item) {
                    $grantedMap["{$item['module']}.{$item['action']}"] = $item['source'] ?? 'role';
                }

                $deniedMap = [];
                foreach ($effective['denied_overrides'] ?? [] as $item) {
                    $deniedMap["{$item['module']}.{$item['action']}"] = true;
                }

                $accessibleModulesCount = 0;
                foreach ($modules as $modKey => $modDef) {
                    $actionsList = [];
                    $grantedInMod = 0;
                    $deniedInMod = 0;

                    foreach ($modDef['actions'] ?? [] as $actKey) {
                        $composite = "{$modKey}.{$actKey}";
                        $isAllowed = (bool) ($effective['permissions'][$modKey][$actKey] ?? false);
                        $isExplicitDeny = isset($deniedMap[$composite]);
                        $source = $isAllowed
                            ? ($grantedMap[$composite] ?? 'role')
                            : ($isExplicitDeny ? 'denied' : 'none');

                        if ($isAllowed) {
                            $grantedInMod++;
                        }
                        if ($isExplicitDeny) {
                            $deniedInMod++;
                        }

                        $actionsList[] = [
                            'key' => $actKey,
                            'label' => $actionLabels[$actKey] ?? $actKey,
                            'allowed' => $isAllowed,
                            'source' => $source,
                        ];
                    }

                    if ($grantedInMod > 0) {
                        $accessibleModulesCount++;
                    }

                    $permissionModulesShowcase[] = [
                        'key' => $modKey,
                        'label' => (string) ($modDef['label'] ?? $modKey),
                        'icon' => (string) ($modDef['icon'] ?? 'fa-cube'),
                        'granted_count' => $grantedInMod,
                        'denied_count' => $deniedInMod,
                        'total_actions' => count($actionsList),
                        'has_any_granted' => $grantedInMod > 0,
                        'actions' => $actionsList,
                    ];
                }

                $allowOverridesCount = $supervisor->permissionOverrides
                    ->where('effect', SupervisorPermissionOverride::EFFECT_ALLOW)
                    ->count();
                $denyOverridesCount = $supervisor->permissionOverrides
                    ->where('effect', SupervisorPermissionOverride::EFFECT_DENY)
                    ->count();

                $profileSummary = [
                    'accessible_modules_count' => $accessibleModulesCount,
                    'granted_actions_count' => (int) ($effective['summary']['granted_count'] ?? 0),
                    'assigned_roles_count' => $supervisor->roles->count(),
                    'hidden_fields_count' => count($hiddenFieldsShowcase),
                    'allow_overrides_count' => $allowOverridesCount,
                    'deny_overrides_count' => $denyOverridesCount,
                    'last_login_label' => $supervisor->last_login_at
                        ? $supervisor->last_login_at->format('Y-m-d h:i A')
                        : 'أول تسجيل دخول',
                    'status_label' => $statusLabels[$supervisor->status] ?? $supervisor->status,
                ];
            }
        }

        return view('dashboard.profile', [
            'user' => $user,
            'contact' => $contact,
            'isOwner' => $isOwner,
            'supervisor' => $supervisor,
            'profileSummary' => $profileSummary,
            'scopeShowcase' => $scopeShowcase,
            'hiddenFieldsShowcase' => $hiddenFieldsShowcase,
            'permissionModulesShowcase' => $permissionModulesShowcase,
            'totalSystemModules' => $totalSystemModules,
            'totalSystemActions' => $totalSystemActions,
        ]);
    }

    public function updateProfile(UpdateProfileRequest $request)
    {
        try {
            $user = Auth::user();
            $validated = $request->validated();

            // Explicitly whitelist ONLY safe profile attributes — ignore any tampered role/status/permissions payload
            $user->update([
                'name' => trim((string) $validated['name']),
                'email' => strtolower(trim((string) $validated['email'])),
            ]);

            if ($user->isSupervisor() && $request->has('phone')) {
                $supervisor = $user->supervisorProfile()->first();
                if ($supervisor) {
                    $cleanPhone = isset($validated['phone']) ? trim((string) $validated['phone']) : null;
                    $supervisor->update([
                        'phone' => $cleanPhone !== '' ? $cleanPhone : null,
                    ]);
                }
            }

            return redirect()->back()->with('success', 'تم تحديث البيانات الشخصية بنجاح');
        } catch (\Throwable $e) {
            Log::error('Profile update error', [
                'user_id' => Auth::id(),
                'data' => $request->only(['name', 'email']),
                'error' => $e->getMessage(),
            ]);

            return redirect()->back()
                ->withInput()
                ->with('error', 'حدث خطأ أثناء تحديث البيانات الشخصية');
        }
    }

    /**
     * Update the password.
     */
    public function updatePassword(UpdatePasswordProfileRequest $request)
    {
        try {
            $user = Auth::user();
            $validated = $request->validated();

            $user->update([
                'password' => Hash::make($validated['new_password']),
            ]);

            return redirect()->back()->with('success', 'تم تغيير كلمة المرور بنجاح');
        } catch (\Throwable $e) {
            Log::error('Password update error', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
            ]);

            return redirect()->back()
                ->with('error', 'حدث خطأ أثناء تغيير كلمة المرور');
        }
    }

    /**
     * @param  array<string, mixed>  $effective
     */
    private function resolveShowcaseScope(Supervisor $supervisor, array $effective): string
    {
        $configuredDefault = (string) ($supervisor->scope_config['default_scope'] ?? '');
        if ($this->permissionService->isValidScope($configuredDefault) && $configuredDefault !== 'all') {
            return $configuredDefault;
        }

        $priority = ['assigned' => 1, 'custom' => 2, 'department' => 3, 'all' => 4];
        $narrowest = 'all';

        foreach ($effective['granted_list'] ?? [] as $item) {
            $candidate = (string) ($item['scope'] ?? 'all');
            if (($priority[$candidate] ?? 4) < ($priority[$narrowest] ?? 4)) {
                $narrowest = $candidate;
            }
        }

        return $narrowest;
    }

    /**
     * @param  array<string, mixed>  $scopeConfig
     * @param  array<string, string>  $scopeLabels
     * @return array{
     *     key: string,
     *     label: string,
     *     countries: list<string>,
     *     tracks: list<string>,
     *     categories: list<string>,
     *     assigned_students_count: int,
     *     assigned_teachers_count: int
     * }
     */
    private function buildScopeShowcase(string $scopeKey, array $scopeConfig, array $scopeLabels): array
    {
        $countryIds = $this->normalizeIds($scopeConfig['country_ids'] ?? []);
        $trackIds = $this->normalizeIds($scopeConfig['track_ids'] ?? []);
        $categoryIds = $this->normalizeIds($scopeConfig['teacher_category_ids'] ?? []);
        $assignedStudentIds = array_values(array_unique(array_merge(
            $this->normalizeIds($scopeConfig['assigned_student_ids'] ?? []),
            $this->normalizeIds($scopeConfig['student_ids'] ?? [])
        )));
        $assignedTeacherIds = array_values(array_unique(array_merge(
            $this->normalizeIds($scopeConfig['assigned_teacher_ids'] ?? []),
            $this->normalizeIds($scopeConfig['teacher_ids'] ?? [])
        )));

        $countries = [];
        if ($countryIds !== []) {
            try {
                $countries = Country::whereIn('id', $countryIds)->orderBy('name')->pluck('name')->all();
            } catch (\Throwable) {
                $countries = [];
            }
        }

        $tracks = [];
        if ($trackIds !== []) {
            try {
                $tracks = Track::whereIn('id', $trackIds)->orderBy('name')->pluck('name')->all();
            } catch (\Throwable) {
                $tracks = [];
            }
        }

        $categories = [];
        if ($categoryIds !== []) {
            try {
                $categories = TeacherCategory::whereIn('id', $categoryIds)->orderBy('id')->pluck('name')->all();
            } catch (\Throwable) {
                $categories = [];
            }
        }

        return [
            'key' => $scopeKey,
            'label' => $scopeLabels[$scopeKey] ?? $scopeKey,
            'countries' => $countries,
            'tracks' => $tracks,
            'categories' => $categories,
            'assigned_students_count' => count($assignedStudentIds),
            'assigned_teachers_count' => count($assignedTeacherIds),
        ];
    }

    /**
     * @return list<int>
     */
    private function normalizeIds(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        return array_values(array_unique(array_filter(
            array_map('intval', $raw),
            fn (int $id) => $id > 0
        )));
    }
}
