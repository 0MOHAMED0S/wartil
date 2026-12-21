<?php

namespace App\Http\Controllers\web\Admin;

use App\Http\Controllers\Controller;
use App\Mail\SupervisorInvitationMail;
use App\Models\AuditLog;
use App\Models\Country;
use App\Models\Department;
use App\Models\Role;
use App\Models\Supervisor;
use App\Models\SupervisorInvitation;
use App\Models\SupervisorPermissionOverride;
use App\Models\TeacherCategory;
use App\Models\Track;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\PermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SupervisorController extends Controller
{
    public function __construct(
        private readonly PermissionService $permissionService,
        private readonly AuditLogService $auditLog
    ) {}

    public function index(Request $request)
    {
        $actor = $request->user();
        $this->permissionService->authorizeOrAbort($actor, 'supervisors', 'view');

        $activeTab = in_array($request->query('tab'), ['supervisors', 'departments', 'roles'], true)
            ? (string) $request->query('tab')
            : 'supervisors';

        $search = trim((string) $request->query('search', ''));
        $departmentId = $request->query('department_id');
        $roleId = $request->query('role_id');
        $status = (string) $request->query('status', 'all');
        $perPage = (int) $request->query('per_page', 15);
        if (! in_array($perPage, [10, 15, 25, 50], true)) {
            $perPage = 15;
        }

        // KPI aggregates
        $kpis = $this->buildKpisPayload();
        $totalSupervisors = $kpis['total_supervisors'];
        $activeSupervisors = $kpis['active_supervisors'];
        $invitedSupervisors = $kpis['invited_supervisors'];
        $activeDepartmentsCount = $kpis['active_departments'];
        $activeRolesCount = $kpis['active_roles'];

        // Filtered & paginated supervisors
        $supervisorsQuery = Supervisor::query()
            ->with(['user', 'department', 'manager', 'roles', 'permissionOverrides'])
            ->latest('id');

        if ($search !== '') {
            $supervisorsQuery->where(function ($query) use ($search) {
                $query->where('phone', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        if ($departmentId !== null && $departmentId !== '' && ctype_digit((string) $departmentId)) {
            $supervisorsQuery->where('department_id', (int) $departmentId);
        }

        if ($roleId !== null && $roleId !== '' && ctype_digit((string) $roleId)) {
            $supervisorsQuery->whereHas('roles', function ($roleQuery) use ($roleId) {
                $roleQuery->where('roles.id', (int) $roleId);
            });
        }

        if (in_array($status, [
            Supervisor::STATUS_ACTIVE,
            Supervisor::STATUS_INVITED,
            Supervisor::STATUS_SUSPENDED,
            Supervisor::STATUS_ARCHIVED,
        ], true)) {
            $supervisorsQuery->where('status', $status);
        }

        $supervisors = $supervisorsQuery->paginate($perPage)->withQueryString();

        $departments = Department::query()
            ->with('manager')
            ->withCount(['supervisors', 'roles'])
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get();

        $roles = Role::query()
            ->with(['department', 'permissions'])
            ->withCount(['supervisors', 'permissions'])
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get();

        $activeDepartments = $departments->where('status', 'active')->values();
        $activeRoles = $roles->where('status', 'active')->values();

        $activeRolesPayload = $activeRoles->map(fn (Role $role) => [
            'id' => (int) $role->id,
            'name' => (string) $role->name,
            'department_id' => $role->department_id ? (int) $role->department_id : null,
            'department_name' => $role->department?->name ?? 'قالب عام',
            'description' => (string) ($role->description ?? ''),
            'default_scope' => (string) $role->default_scope,
            'permissions_count' => (int) $role->permissions_count,
            'hidden_fields' => array_values((array) ($role->hidden_fields ?? [])),
        ])->values()->all();

        $departmentsPayload = $departments->map(fn (Department $dept) => [
            'id' => (int) $dept->id,
            'name' => (string) $dept->name,
            'description' => (string) ($dept->description ?? ''),
            'manager_id' => $dept->manager_id ? (int) $dept->manager_id : null,
            'supervisors_count' => (int) $dept->supervisors_count,
            'roles_count' => (int) $dept->roles_count,
            'status' => (string) $dept->status,
            'update_url' => route('admin.departments.update', $dept),
        ])->values()->all();

        $preloadedDeleteSets = $this->preloadDeleteEligibilitySets($supervisors->getCollection());
        $statuses = (array) config('permissions.supervisor_statuses', []);

        $supervisorsPayload = $supervisors->getCollection()->mapWithKeys(function (Supervisor $sup) use ($actor, $preloadedDeleteSets, $statuses) {
            $eligibility = $sup->evaluatePermanentDeleteEligibility($actor?->id, $preloadedDeleteSets);
            $sup->can_delete = $eligibility['eligible'];
            $sup->delete_block_reason = $eligibility['message'];

            return [
                $sup->id => [
                    'id' => (int) $sup->id,
                    'user_id' => (int) $sup->user_id,
                    'name' => (string) ($sup->user?->name ?? ''),
                    'email' => (string) ($sup->user?->email ?? ''),
                    'phone' => (string) ($sup->phone ?? ''),
                    'status' => (string) $sup->status,
                    'status_label' => (string) ($statuses[$sup->status] ?? $sup->status),
                    'last_login_human' => $sup->last_login_at ? $sup->last_login_at->diffForHumans() : 'لم يسجل دخولاً بعد',
                    'department_id' => $sup->department_id ? (int) $sup->department_id : null,
                    'manager_id' => $sup->manager_id ? (int) $sup->manager_id : null,
                    'role_ids' => $sup->roles->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
                    'default_scope' => (string) ($sup->scope_config['default_scope'] ?? 'all'),
                    'scope_config' => [
                        'country_ids' => array_values(array_map('intval', (array) ($sup->scope_config['country_ids'] ?? []))),
                        'track_ids' => array_values(array_map('intval', (array) ($sup->scope_config['track_ids'] ?? []))),
                        'teacher_category_ids' => array_values(array_map('intval', (array) ($sup->scope_config['teacher_category_ids'] ?? []))),
                    ],
                    'hidden_fields' => array_values((array) ($sup->hidden_fields ?? [])),
                    'overrides' => $sup->permissionOverrides->map(fn ($ov) => [
                        'module' => (string) $ov->module,
                        'action' => (string) $ov->action,
                        'effect' => (string) $ov->effect,
                        'scope' => $ov->scope ? (string) $ov->scope : null,
                    ])->values()->all(),
                    'can_delete' => (bool) $eligibility['eligible'],
                    'delete_block_reason' => $eligibility['message'],
                    'is_self' => $actor !== null && (int) $sup->user_id === (int) $actor->id,
                    'update_url' => route('admin.supervisors.update', $sup),
                    'status_url' => route('admin.supervisors.status', $sup),
                    'resend_invite_url' => route('admin.supervisors.resend_invite', $sup),
                    'delete_url' => route('admin.supervisors.destroy', $sup),
                ],
            ];
        })->all();

        $rolesPayload = $roles->mapWithKeys(fn (Role $role) => [
            $role->id => [
                'id' => (int) $role->id,
                'name' => (string) $role->name,
                'description' => (string) ($role->description ?? ''),
                'department_id' => $role->department_id ? (int) $role->department_id : null,
                'default_scope' => (string) $role->default_scope,
                'hidden_fields' => array_values((array) ($role->hidden_fields ?? [])),
                'permissions' => $role->permissions->map(fn ($p) => "{$p->module}.{$p->action}")->values()->all(),
                'update_url' => route('admin.roles.update', $role),
            ],
        ])->all();

        $eligibleManagers = User::query()
            ->where(function ($query) {
                $query->where('role', 'admin')
                    ->orWhere(function ($supQuery) {
                        $supQuery->where('role', 'supervisor')
                            ->whereHas('supervisorProfile', fn ($q) => $q->where('status', Supervisor::STATUS_ACTIVE));
                    });
            })
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'role']);

        $scopeCountries = $this->loadScopeCountries();
        $scopeTracks = $this->loadScopeTracks();
        $scopeTeacherCategories = $this->loadScopeTeacherCategories();

        $scopeOptionsPayload = [
            'countries' => $scopeCountries->map(fn (Country $country) => [
                'id' => (int) $country->id,
                'label' => (string) $country->name,
                'meta' => filled($country->code ?? null) ? strtoupper((string) $country->code) : null,
            ])->values()->all(),
            'tracks' => $scopeTracks->map(fn (Track $track) => [
                'id' => (int) $track->id,
                'label' => (string) $track->name,
                'meta' => ($track->status ?? 'active') === 'stopped' ? 'متوقف' : null,
            ])->values()->all(),
            'teacher_categories' => $scopeTeacherCategories->map(fn (TeacherCategory $category) => [
                'id' => (int) $category->id,
                'label' => (string) $category->name,
                'meta' => null,
            ])->values()->all(),
        ];

        $modules = $this->permissionService->modules();
        $actionLabels = (array) config('permissions.action_labels', []);
        $scopes = $this->permissionService->scopes();
        $sensitiveFields = $this->permissionService->sensitiveFields();

        $canCreate = $this->permissionService->can($actor, 'supervisors', 'create');
        $canEdit = $this->permissionService->can($actor, 'supervisors', 'edit');
        $canSuspend = $this->permissionService->can($actor, 'supervisors', 'suspend');
        $canArchive = $this->permissionService->can($actor, 'supervisors', 'archive');
        $canManageDepartments = $this->permissionService->can($actor, 'supervisors', 'manage_departments');
        $canManageRoles = $this->permissionService->can($actor, 'supervisors', 'manage_roles');

        return view('dashboard.supervisors.index', compact(
            'activeTab',
            'supervisors',
            'departments',
            'activeDepartments',
            'roles',
            'activeRoles',
            'activeRolesPayload',
            'departmentsPayload',
            'supervisorsPayload',
            'rolesPayload',
            'eligibleManagers',
            'scopeCountries',
            'scopeTracks',
            'scopeTeacherCategories',
            'scopeOptionsPayload',
            'totalSupervisors',
            'activeSupervisors',
            'invitedSupervisors',
            'activeDepartmentsCount',
            'activeRolesCount',
            'search',
            'departmentId',
            'roleId',
            'status',
            'perPage',
            'modules',
            'actionLabels',
            'scopes',
            'sensitiveFields',
            'statuses',
            'canCreate',
            'canEdit',
            'canSuspend',
            'canArchive',
            'canManageDepartments',
            'canManageRoles'
        ));
    }

    public function store(Request $request)
    {
        $actor = $request->user();
        $this->permissionService->authorizeOrAbort($actor, 'supervisors', 'create');

        $request->merge([
            'email' => strtolower(trim((string) $request->input('email', ''))),
            'name' => trim((string) $request->input('name', '')),
            'phone' => $request->filled('phone') ? trim((string) $request->input('phone')) : null,
            'onboarding_mode' => $request->input('onboarding_mode', 'invite'),
        ]);

        $validScopes = array_keys($this->permissionService->scopes());
        $validSensitiveFields = array_keys($this->permissionService->sensitiveFields());

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'email' => ['required', 'string', 'email:rfc', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:30'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'manager_id' => ['nullable', 'integer', 'exists:users,id'],
            'role_ids' => ['nullable', 'array'],
            'role_ids.*' => ['integer', 'exists:roles,id'],
            'default_scope' => ['nullable', 'string', Rule::in($validScopes)],
            'scope_config' => ['nullable', 'array'],
            'scope_config.country_ids' => ['nullable', 'array'],
            'scope_config.country_ids.*' => ['integer', 'min:1'],
            'scope_config.track_ids' => ['nullable', 'array'],
            'scope_config.track_ids.*' => ['integer', 'min:1'],
            'scope_config.teacher_category_ids' => ['nullable', 'array'],
            'scope_config.teacher_category_ids.*' => ['integer', 'min:1'],
            'scope_config.student_ids' => ['nullable', 'array'],
            'scope_config.student_ids.*' => ['integer', 'min:1'],
            'scope_config.teacher_ids' => ['nullable', 'array'],
            'scope_config.teacher_ids.*' => ['integer', 'min:1'],
            'scope_config.assigned_student_ids' => ['nullable', 'array'],
            'scope_config.assigned_student_ids.*' => ['integer', 'min:1'],
            'scope_config.assigned_teacher_ids' => ['nullable', 'array'],
            'scope_config.assigned_teacher_ids.*' => ['integer', 'min:1'],
            'hidden_fields' => ['nullable', 'array'],
            'hidden_fields.*' => ['string', Rule::in($validSensitiveFields)],
            'overrides' => ['nullable', 'array'],
            'overrides.*.module' => ['required_with:overrides', 'string'],
            'overrides.*.action' => ['required_with:overrides', 'string'],
            'overrides.*.effect' => ['required_with:overrides', Rule::in(['allow', 'deny'])],
            'overrides.*.scope' => ['nullable', 'string', Rule::in($validScopes)],
            'onboarding_mode' => ['required', Rule::in(['invite', 'instant'])],
            'password' => ['required_if:onboarding_mode,instant', 'nullable', 'string', 'min:8', 'max:100', 'confirmed'],
        ], [
            'name.required' => 'اسم المشرف مطلوب.',
            'email.required' => 'البريد الإلكتروني مطلوب.',
            'email.email' => 'صيغة البريد الإلكتروني غير صحيحة.',
            'email.unique' => 'هذا البريد الإلكتروني مستخدم بالفعل.',
            'password.required_if' => 'كلمة المرور مطلوبة عند اختيار التفعيل الفوري.',
            'password.min' => 'كلمة المرور يجب ألا تقل عن 8 أحرف.',
            'password.confirmed' => 'تأكيد كلمة المرور غير مطابق.',
        ]);

        $roleIds = array_values(array_unique(array_map('intval', $validated['role_ids'] ?? [])));
        $normalizedOverrides = $this->normalizeOverrides($validated['overrides'] ?? []);
        $hiddenFields = array_values(array_unique($validated['hidden_fields'] ?? []));

        // Anti-Privilege-Escalation check before persisting
        $effectiveDraft = $this->permissionService->resolveEffectivePermissions(
            null,
            $roleIds,
            $normalizedOverrides,
            $hiddenFields
        );
        $this->permissionService->assertCanGrant($actor, $effectiveDraft['granted_list']);

        $isInstant = $validated['onboarding_mode'] === 'instant';
        $plainToken = null;
        $expiresAt = null;

        $supervisor = DB::transaction(function () use (
            $validated,
            $roleIds,
            $normalizedOverrides,
            $hiddenFields,
            $actor,
            $isInstant,
            &$plainToken,
            &$expiresAt
        ) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($isInstant ? $validated['password'] : Str::random(40)),
                'role' => 'supervisor',
                'privacy_agree' => true,
            ]);

            $scopeConfig = $this->buildScopeConfig(
                $validated['default_scope'] ?? 'all',
                (array) ($validated['scope_config'] ?? [])
            );

            $supervisor = Supervisor::create([
                'user_id' => $user->id,
                'department_id' => $validated['department_id'] ?? null,
                'manager_id' => $validated['manager_id'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'status' => $isInstant ? Supervisor::STATUS_ACTIVE : Supervisor::STATUS_INVITED,
                'scope_config' => $scopeConfig,
                'hidden_fields' => $hiddenFields,
                'created_by' => $actor->id,
            ]);

            if ($roleIds !== []) {
                $supervisor->roles()->sync($roleIds);
            }

            foreach ($normalizedOverrides as $override) {
                SupervisorPermissionOverride::create([
                    'supervisor_id' => $supervisor->id,
                    'module' => $override['module'],
                    'action' => $override['action'],
                    'effect' => $override['effect'],
                    'scope' => $override['scope'],
                ]);
            }

            if (! $isInstant) {
                $plainToken = Str::random(64);
                $expiresAt = now()->addHours(48);

                SupervisorInvitation::create([
                    'supervisor_id' => $supervisor->id,
                    'token_hash' => hash('sha256', $plainToken),
                    'expires_at' => $expiresAt,
                    'created_by' => $actor->id,
                ]);
            }

            return $supervisor;
        });

        $activationUrl = null;
        if (! $isInstant && $plainToken !== null) {
            $activationUrl = route('admin.supervisors.invite.show', ['token' => $plainToken]);
            $supervisor->load(['user', 'department', 'manager', 'roles', 'permissionOverrides']);
            $this->sendInvitationEmailSafely($supervisor, $activationUrl, $expiresAt->format('Y-m-d H:i'));
        } else {
            $supervisor->load(['user', 'department', 'manager', 'roles', 'permissionOverrides']);
        }

        $createSnapshot = $this->buildSupervisorAuditSnapshot($supervisor);
        $createSnapshot['onboarding_mode'] = $isInstant ? 'تفعيل فوري بكلمة مرور' : 'دعوة آمنة بالبريد';

        $this->auditLog->log(
            'supervisors',
            'create',
            $isInstant
                ? "إنشاء حساب مشرف جديد وتفعيله فوراً: {$validated['name']}"
                : "إنشاء حساب مشرف جديد بدعوة تفعيل: {$validated['name']}",
            $supervisor,
            "المشرف: {$validated['name']}",
            null,
            $createSnapshot,
            $actor
        );

        if (! $isInstant && $expiresAt !== null) {
            $this->auditLog->log(
                'supervisors',
                'invite_sent',
                "إرسال رابط دعوة تفعيل للمشرف: {$validated['name']}",
                $supervisor,
                "المشرف: {$validated['name']}",
                null,
                [
                    'email' => $validated['email'],
                    'expires_at' => $expiresAt->format('Y-m-d H:i:s'),
                ],
                $actor
            );
        }

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => $isInstant
                    ? 'تم إنشاء حساب المشرف وتفعيله فوراً بنجاح.'
                    : 'تم إنشاء حساب المشرف وإصدار رابط التفعيل بنجاح.',
                'supervisor_id' => $supervisor->id,
                'activation_url' => $activationUrl,
            ], 201);
        }

        $redirect = redirect()
            ->route('admin.supervisors.index', ['tab' => 'supervisors'])
            ->with('success', $isInstant
                ? 'تم إنشاء حساب المشرف وتفعيله فوراً بنجاح.'
                : 'تم إنشاء حساب المشرف بنجاح، يمكنك نسخ رابط التفعيل أدناه.');

        if ($activationUrl !== null) {
            $redirect->with('invitation_url', $activationUrl)
                ->with('invitation_name', $supervisor->user?->name);
        }

        return $redirect;
    }

    public function update(Request $request, Supervisor $supervisor)
    {
        $actor = $request->user();
        $this->permissionService->authorizeOrAbort($actor, 'supervisors', 'edit');

        // Immediately block self-modification for non-owners
        $this->permissionService->assertCanGrant($actor, [], $supervisor);

        $request->merge([
            'email' => strtolower(trim((string) $request->input('email', ''))),
            'name' => trim((string) $request->input('name', '')),
            'phone' => $request->filled('phone') ? trim((string) $request->input('phone')) : null,
        ]);

        $validScopes = array_keys($this->permissionService->scopes());
        $validSensitiveFields = array_keys($this->permissionService->sensitiveFields());

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'email' => ['required', 'string', 'email:rfc', 'max:255', Rule::unique('users', 'email')->ignore($supervisor->user_id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'manager_id' => ['nullable', 'integer', 'exists:users,id', Rule::notIn([$supervisor->user_id])],
            'role_ids' => ['nullable', 'array'],
            'role_ids.*' => ['integer', 'exists:roles,id'],
            'default_scope' => ['nullable', 'string', Rule::in($validScopes)],
            'scope_config' => ['nullable', 'array'],
            'scope_config.country_ids' => ['nullable', 'array'],
            'scope_config.country_ids.*' => ['integer', 'min:1'],
            'scope_config.track_ids' => ['nullable', 'array'],
            'scope_config.track_ids.*' => ['integer', 'min:1'],
            'scope_config.teacher_category_ids' => ['nullable', 'array'],
            'scope_config.teacher_category_ids.*' => ['integer', 'min:1'],
            'scope_config.student_ids' => ['nullable', 'array'],
            'scope_config.student_ids.*' => ['integer', 'min:1'],
            'scope_config.teacher_ids' => ['nullable', 'array'],
            'scope_config.teacher_ids.*' => ['integer', 'min:1'],
            'scope_config.assigned_student_ids' => ['nullable', 'array'],
            'scope_config.assigned_student_ids.*' => ['integer', 'min:1'],
            'scope_config.assigned_teacher_ids' => ['nullable', 'array'],
            'scope_config.assigned_teacher_ids.*' => ['integer', 'min:1'],
            'hidden_fields' => ['nullable', 'array'],
            'hidden_fields.*' => ['string', Rule::in($validSensitiveFields)],
            'overrides' => ['nullable', 'array'],
            'overrides.*.module' => ['required_with:overrides', 'string'],
            'overrides.*.action' => ['required_with:overrides', 'string'],
            'overrides.*.effect' => ['required_with:overrides', Rule::in(['allow', 'deny'])],
            'overrides.*.scope' => ['nullable', 'string', Rule::in($validScopes)],
            'password' => ['nullable', 'string', 'min:8', 'max:100', 'confirmed'],
        ], [
            'name.required' => 'اسم المشرف مطلوب.',
            'email.required' => 'البريد الإلكتروني مطلوب.',
            'email.unique' => 'هذا البريد الإلكتروني مستخدم بالفعل.',
            'manager_id.not_in' => 'لا يمكن تعيين المشرف مديراً مباشراً لنفسه.',
            'password.min' => 'كلمة المرور يجب ألا تقل عن 8 أحرف.',
            'password.confirmed' => 'تأكيد كلمة المرور غير مطابق.',
        ]);

        $roleIds = array_values(array_unique(array_map('intval', $validated['role_ids'] ?? [])));
        $normalizedOverrides = $this->normalizeOverrides($validated['overrides'] ?? []);
        $hiddenFields = array_values(array_unique($validated['hidden_fields'] ?? []));

        // Anti-Privilege-Escalation check
        $effectiveDraft = $this->permissionService->resolveEffectivePermissions(
            $supervisor,
            $roleIds,
            $normalizedOverrides,
            $hiddenFields
        );
        $this->permissionService->assertCanGrant($actor, $effectiveDraft['granted_list'], $supervisor);

        $supervisor->loadMissing(['user', 'department', 'manager', 'roles', 'permissionOverrides']);
        $beforeSnapshot = $this->buildSupervisorAuditSnapshot($supervisor);

        $scopeConfigSubmitted = $request->boolean('scope_config_submitted');

        DB::transaction(function () use ($supervisor, $validated, $roleIds, $normalizedOverrides, $hiddenFields, $scopeConfigSubmitted) {
            $userUpdates = [
                'name' => $validated['name'],
                'email' => $validated['email'],
            ];

            if (! empty($validated['password'])) {
                $userUpdates['password'] = Hash::make($validated['password']);
            }

            $supervisor->user()->update($userUpdates);

            $existingScopeConfig = (array) ($supervisor->scope_config ?? []);
            if ($scopeConfigSubmitted) {
                $submittedScopeConfig = (array) ($validated['scope_config'] ?? []);
                foreach (['student_ids', 'teacher_ids', 'assigned_student_ids', 'assigned_teacher_ids'] as $preservedKey) {
                    if (! array_key_exists($preservedKey, $submittedScopeConfig) && ! empty($existingScopeConfig[$preservedKey])) {
                        $submittedScopeConfig[$preservedKey] = $existingScopeConfig[$preservedKey];
                    }
                }
                $rawScopeConfig = $submittedScopeConfig;
            } else {
                $rawScopeConfig = array_key_exists('scope_config', $validated)
                    ? (array) $validated['scope_config']
                    : $existingScopeConfig;
            }

            $scopeConfig = $this->buildScopeConfig(
                $validated['default_scope'] ?? ($existingScopeConfig['default_scope'] ?? 'all'),
                $rawScopeConfig
            );

            $supervisor->update([
                'department_id' => $validated['department_id'] ?? null,
                'manager_id' => $validated['manager_id'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'scope_config' => $scopeConfig,
                'hidden_fields' => $hiddenFields,
            ]);

            $supervisor->roles()->sync($roleIds);

            $supervisor->permissionOverrides()->delete();
            foreach ($normalizedOverrides as $override) {
                SupervisorPermissionOverride::create([
                    'supervisor_id' => $supervisor->id,
                    'module' => $override['module'],
                    'action' => $override['action'],
                    'effect' => $override['effect'],
                    'scope' => $override['scope'],
                ]);
            }
        });

        $afterSupervisor = $supervisor->fresh(['user', 'department', 'manager', 'roles', 'permissionOverrides']);
        $afterSnapshot = $this->buildSupervisorAuditSnapshot($afterSupervisor);
        $diff = $this->auditLog->extractDiff($beforeSnapshot, $afterSnapshot);
        if (! empty($validated['password'])) {
            $diff['old'] = ($diff['old'] ?? []) + ['credentials_updated' => '—'];
            $diff['new'] = ($diff['new'] ?? []) + ['credentials_updated' => 'تم تحديث كلمة المرور'];
        }

        $this->auditLog->log(
            'supervisors',
            'update',
            "تحديث بيانات وصلاحيات المشرف: {$validated['name']}",
            $supervisor,
            "المشرف: {$validated['name']}",
            $diff['old'],
            $diff['new'],
            $actor
        );

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => 'تم تحديث بيانات وصلاحيات المشرف بنجاح.',
            ]);
        }

        return redirect()
            ->route('admin.supervisors.index', ['tab' => 'supervisors'])
            ->with('success', 'تم تحديث بيانات وصلاحيات المشرف بنجاح.');
    }

    public function updateStatus(Request $request, Supervisor $supervisor)
    {
        $actor = $request->user();

        $validated = $request->validate([
            'status' => ['required', Rule::in([
                Supervisor::STATUS_ACTIVE,
                Supervisor::STATUS_SUSPENDED,
                Supervisor::STATUS_ARCHIVED,
            ])],
        ]);

        $targetStatus = $validated['status'];

        if ($targetStatus === Supervisor::STATUS_ARCHIVED) {
            $this->permissionService->authorizeOrAbort($actor, 'supervisors', 'archive');
        } else {
            $this->permissionService->authorizeOrAbort($actor, 'supervisors', 'suspend');
        }

        // Block self-suspension/self-activation/self-archiving for non-owners
        $this->permissionService->assertCanGrant($actor, [], $supervisor);

        $oldStatus = (string) $supervisor->status;
        $supervisor->update(['status' => $targetStatus]);

        // If archived or suspended, revoke any unaccepted invitations
        if (in_array($targetStatus, [Supervisor::STATUS_SUSPENDED, Supervisor::STATUS_ARCHIVED], true)) {
            $supervisor->invitations()
                ->whereNull('accepted_at')
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);
        }

        $statusLabels = (array) config('permissions.supervisor_statuses', []);
        $label = $statusLabels[$targetStatus] ?? $targetStatus;
        $supervisorName = (string) ($supervisor->user?->name ?? "مشرف #{$supervisor->id}");

        $auditAction = match (true) {
            $targetStatus === Supervisor::STATUS_SUSPENDED => 'suspend',
            $targetStatus === Supervisor::STATUS_ARCHIVED => 'archive',
            $oldStatus === Supervisor::STATUS_ARCHIVED && $targetStatus === Supervisor::STATUS_ACTIVE => 'restore',
            default => 'activate',
        };

        $oldLabel = $statusLabels[$oldStatus] ?? $oldStatus;

        $this->auditLog->log(
            'supervisors',
            $auditAction,
            "تغيير حالة المشرف ({$supervisorName}) من «{$oldLabel}» إلى «{$label}»",
            $supervisor,
            "المشرف: {$supervisorName}",
            ['status' => $oldLabel],
            ['status' => $label],
            $actor
        );

        if ($request->expectsJson() || $request->ajax()) {
            $freshSupervisor = $supervisor->fresh(['user', 'department', 'manager', 'roles', 'permissionOverrides']);

            return response()->json([
                'status' => true,
                'message' => "تم تحديث حالة المشرف إلى: {$label}.",
                'supervisor_status' => $targetStatus,
                'supervisor' => $this->serializeSupervisorRow($freshSupervisor, $actor),
                'kpis' => $this->buildKpisPayload(),
            ]);
        }

        return redirect()
            ->route('admin.supervisors.index', ['tab' => 'supervisors'])
            ->with('success', "تم تحديث حالة المشرف إلى: {$label}.");
    }

    public function destroy(Request $request, Supervisor $supervisor)
    {
        $actor = $request->user();
        $this->permissionService->authorizeOrAbort($actor, 'supervisors', 'archive');

        if ((int) $supervisor->user_id === (int) $actor->id) {
            abort(403, 'لا يمكنك حذف حسابك الشخصي نهائياً.');
        }

        $this->permissionService->assertCanGrant($actor, [], $supervisor);

        $deletedId = (int) $supervisor->id;

        $result = DB::transaction(function () use ($supervisor, $actor) {
            /** @var Supervisor $locked */
            $locked = Supervisor::query()
                ->with(['user', 'department'])
                ->whereKey($supervisor->id)
                ->lockForUpdate()
                ->firstOrFail();

            $eligibility = $locked->evaluatePermanentDeleteEligibility($actor?->id);
            if (! $eligibility['eligible']) {
                return [
                    'deleted' => false,
                    'message' => $eligibility['message'],
                    'reasons' => $eligibility['reasons'],
                ];
            }

            $linkedUser = $locked->user;
            $snapshot = [
                'id' => (int) $locked->id,
                'user_id' => (int) $locked->user_id,
                'name' => (string) ($linkedUser?->name ?? "مشرف #{$locked->id}"),
                'email' => (string) ($linkedUser?->email ?? ''),
                'department_name' => $locked->department?->name,
                'status' => (string) $locked->status,
            ];

            $locked->invitations()->delete();
            $locked->permissionOverrides()->delete();
            $locked->roles()->detach();
            $locked->delete();

            // Permanently remove the linked User record STRICTLY only if role === 'supervisor'
            if ($linkedUser && $linkedUser->role === 'supervisor') {
                SupervisorInvitation::query()
                    ->where('created_by', $linkedUser->id)
                    ->update(['created_by' => null]);

                $linkedUser->forceDelete();
            }

            return [
                'deleted' => true,
                'snapshot' => $snapshot,
            ];
        });

        if (! $result['deleted']) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'status' => false,
                    'message' => $result['message'],
                    'reasons' => $result['reasons'] ?? [],
                ], 422);
            }

            return redirect()
                ->route('admin.supervisors.index', ['tab' => 'supervisors'])
                ->with('error', $result['message']);
        }

        $snapshot = $result['snapshot'];
        $this->auditLog->log(
            'supervisors',
            'delete',
            "حذف حساب المشرف غير المستخدم نهائياً: {$snapshot['name']}",
            $supervisor,
            "المشرف: {$snapshot['name']}",
            $snapshot,
            null,
            $actor
        );

        $successMessage = 'تم حذف المشرف نهائياً بنجاح.';

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => true,
                'message' => $successMessage,
                'deleted_id' => $deletedId,
                'kpis' => $this->buildKpisPayload(),
            ]);
        }

        return redirect()
            ->route('admin.supervisors.index', ['tab' => 'supervisors'])
            ->with('success', $successMessage);
    }

    public function resendInvitation(Request $request, Supervisor $supervisor)
    {
        $actor = $request->user();
        if (
            ! $this->permissionService->can($actor, 'supervisors', 'create')
            && ! $this->permissionService->can($actor, 'supervisors', 'edit')
        ) {
            abort(403, 'ليس لديك صلاحية إعادة إرسال الدعوة.');
        }

        if ($supervisor->status !== Supervisor::STATUS_INVITED) {
            $error = 'لا يمكن إعادة إرسال الدعوة إلا للمشرفين بانتظار التفعيل.';

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['status' => false, 'message' => $error], 422);
            }

            return back()->with('error', $error);
        }

        $plainToken = Str::random(64);
        $expiresAt = now()->addHours(48);

        DB::transaction(function () use ($supervisor, $plainToken, $expiresAt, $actor) {
            $supervisor->invitations()
                ->whereNull('accepted_at')
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);

            SupervisorInvitation::create([
                'supervisor_id' => $supervisor->id,
                'token_hash' => hash('sha256', $plainToken),
                'expires_at' => $expiresAt,
                'created_by' => $actor->id,
            ]);
        });

        $activationUrl = route('admin.supervisors.invite.show', ['token' => $plainToken]);
        $supervisor->load(['user', 'department', 'manager', 'roles', 'permissionOverrides']);
        $this->sendInvitationEmailSafely($supervisor, $activationUrl, $expiresAt->format('Y-m-d H:i'));

        $supervisorName = (string) ($supervisor->user?->name ?? "مشرف #{$supervisor->id}");
        $this->auditLog->log(
            'supervisors',
            'invite_resent',
            "إعادة إرسال رابط دعوة التفعيل للمشرف: {$supervisorName}",
            $supervisor,
            "المشرف: {$supervisorName}",
            null,
            [
                'email' => $supervisor->user?->email,
                'expires_at' => $expiresAt->format('Y-m-d H:i:s'),
            ],
            $actor
        );

        $whatsappUrl = 'https://wa.me/?text='.rawurlencode(
            'مرحباً، يمكنك تفعيل حساب المشرف الخاص بك في منصة ورتّل عبر الرابط التالي: '.$activationUrl
        );

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => true,
                'message' => 'تم إصدار رابط تفعيل جديد وإلغاء الرابط السابق بنجاح.',
                'activation_url' => $activationUrl,
                'invitation_url' => $activationUrl,
                'whatsapp_url' => $whatsappUrl,
                'supervisor_name' => $supervisorName,
                'supervisor' => $this->serializeSupervisorRow($supervisor, $actor),
                'kpis' => $this->buildKpisPayload(),
            ]);
        }

        return redirect()
            ->route('admin.supervisors.index', ['tab' => 'supervisors'])
            ->with('success', 'تم إعادة إرسال الدعوة وإلغاء الرابط السابق بنجاح.')
            ->with('invitation_url', $activationUrl)
            ->with('invitation_name', $supervisor->user?->name);
    }

    public function previewPermissions(Request $request)
    {
        $actor = $request->user();
        $this->permissionService->authorizeOrAbort($actor, 'supervisors', 'view');

        $supervisor = null;
        if ($request->filled('supervisor_id')) {
            $supervisor = Supervisor::with(['roles.permissions', 'permissionOverrides'])
                ->find((int) $request->input('supervisor_id'));
        }

        $draftRoleIds = $request->has('role_ids')
            ? array_values(array_unique(array_map('intval', (array) $request->input('role_ids', []))))
            : null;

        $draftOverrides = $request->has('overrides')
            ? $this->normalizeOverrides((array) $request->input('overrides', []))
            : null;

        $draftHiddenFields = $request->has('hidden_fields')
            ? array_values(array_unique(array_map('strval', (array) $request->input('hidden_fields', []))))
            : null;

        $effective = $this->permissionService->resolveEffectivePermissions(
            $supervisor,
            $draftRoleIds,
            $draftOverrides,
            $draftHiddenFields
        );

        return response()->json([
            'status' => 'success',
            'effective' => $effective,
            'labels' => [
                'modules' => collect($this->permissionService->modules())
                    ->mapWithKeys(fn ($def, $key) => [$key => $def['label']])
                    ->all(),
                'actions' => (array) config('permissions.action_labels', []),
                'scopes' => $this->permissionService->scopes(),
                'sensitive_fields' => $this->permissionService->sensitiveFields(),
            ],
        ]);
    }

    public function guidePdf(Request $request)
    {
        $this->permissionService->authorizeOrAbort($request->user(), 'supervisors', 'view');

        $pdf = \PDF::loadView('dashboard.supervisors.guide_pdf', [
            'modules' => $this->permissionService->modules(),
            'scopes' => $this->permissionService->scopes(),
            'sensitiveFields' => $this->permissionService->sensitiveFields(),
            'generatedAt' => now()->format('Y-m-d'),
        ], [], [
            'title' => 'دليل استخدام نظام المشرفين والصلاحيات — ورتّل',
            'format' => 'A4',
            'orientation' => 'P',
            'autoArabic' => true,
            'autoLangToFont' => true,
            'autoScriptToLang' => true,
        ]);

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="wartil-supervisors-guide.pdf"',
            'Cache-Control' => 'private, max-age=0, must-revalidate',
        ]);
    }

    /**
     * Build a human-readable Arabic snapshot of a supervisor for rich audit diffs.
     *
     * @return array<string, mixed>
     */
    private function buildSupervisorAuditSnapshot(Supervisor $supervisor): array
    {
        $scopes = $this->permissionService->scopes();
        $sensitiveLabels = $this->permissionService->sensitiveFields();
        $statusLabels = (array) config('permissions.supervisor_statuses', []);

        $scopeConfig = (array) ($supervisor->scope_config ?? []);
        $defaultScopeKey = (string) ($scopeConfig['default_scope'] ?? 'all');

        $countryIds = array_values(array_filter(array_map('intval', (array) ($scopeConfig['country_ids'] ?? []))));
        $trackIds = array_values(array_filter(array_map('intval', (array) ($scopeConfig['track_ids'] ?? []))));
        $catIds = array_values(array_filter(array_map('intval', (array) ($scopeConfig['teacher_category_ids'] ?? []))));

        $countryNames = [];
        if ($countryIds !== []) {
            try {
                $countryNames = Country::whereIn('id', $countryIds)->orderBy('name')->pluck('name')->all();
            } catch (\Throwable) {
                $countryNames = [];
            }
        }

        $trackNames = [];
        if ($trackIds !== []) {
            try {
                $trackNames = Track::whereIn('id', $trackIds)->orderBy('name')->pluck('name')->all();
            } catch (\Throwable) {
                $trackNames = [];
            }
        }

        $categoryNames = [];
        if ($catIds !== []) {
            try {
                $categoryNames = TeacherCategory::whereIn('id', $catIds)->orderBy('id')->pluck('name')->all();
            } catch (\Throwable) {
                $categoryNames = [];
            }
        }

        $allowOverrides = [];
        $denyOverrides = [];
        foreach ($supervisor->permissionOverrides as $ov) {
            $entry = $this->permissionService->moduleLabel((string) $ov->module)
                .': '.$this->permissionService->actionLabel((string) $ov->action);
            if ($ov->effect === SupervisorPermissionOverride::EFFECT_ALLOW) {
                $allowOverrides[] = $entry;
            } elseif ($ov->effect === SupervisorPermissionOverride::EFFECT_DENY) {
                $denyOverrides[] = $entry;
            }
        }
        sort($allowOverrides);
        sort($denyOverrides);

        $hiddenFieldNames = array_values(array_map(
            fn (string $key) => $sensitiveLabels[$key] ?? $key,
            array_values((array) ($supervisor->hidden_fields ?? []))
        ));

        return [
            'name' => (string) ($supervisor->user?->name ?? ''),
            'email' => (string) ($supervisor->user?->email ?? ''),
            'phone' => $supervisor->phone,
            'department' => $supervisor->department?->name ?? 'غير محدد',
            'manager' => $supervisor->manager?->name ?? 'بدون مدير مباشر',
            'roles' => $supervisor->roles->pluck('name')->values()->all(),
            'data_scope' => $scopes[$defaultScopeKey] ?? $defaultScopeKey,
            'scope_countries' => $countryNames,
            'scope_tracks' => $trackNames,
            'scope_categories' => $categoryNames,
            'hidden_fields' => $hiddenFieldNames,
            'allow_overrides' => $allowOverrides,
            'deny_overrides' => $denyOverrides,
            'status' => $statusLabels[$supervisor->status] ?? $supervisor->status,
        ];
    }

    /**
     * Build fresh live KPI aggregates for initial render and zero-reload AJAX updates.
     *
     * @return array{
     *     total_supervisors: int,
     *     active_supervisors: int,
     *     invited_supervisors: int,
     *     suspended_supervisors: int,
     *     archived_supervisors: int,
     *     active_departments: int,
     *     active_roles: int
     * }
     */
    private function buildKpisPayload(): array
    {
        $statusCounts = Supervisor::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $active = (int) ($statusCounts[Supervisor::STATUS_ACTIVE] ?? 0);
        $invited = (int) ($statusCounts[Supervisor::STATUS_INVITED] ?? 0);
        $suspended = (int) ($statusCounts[Supervisor::STATUS_SUSPENDED] ?? 0);
        $archived = (int) ($statusCounts[Supervisor::STATUS_ARCHIVED] ?? 0);

        return [
            'total_supervisors' => $active + $invited + $suspended + $archived,
            'active_supervisors' => $active,
            'invited_supervisors' => $invited,
            'suspended_supervisors' => $suspended,
            'archived_supervisors' => $archived,
            'active_departments' => Department::where('status', 'active')->count(),
            'active_roles' => Role::where('status', 'active')->count(),
        ];
    }

    /**
     * Serialize an updated supervisor row for live in-place DOM updates.
     *
     * @return array<string, mixed>
     */
    private function serializeSupervisorRow(Supervisor $supervisor, ?User $actor = null): array
    {
        $supervisor->loadMissing(['user', 'department', 'manager', 'roles', 'permissionOverrides']);
        $statuses = (array) config('permissions.supervisor_statuses', []);
        $eligibility = $supervisor->evaluatePermanentDeleteEligibility($actor?->id);

        return [
            'id' => (int) $supervisor->id,
            'user_id' => (int) $supervisor->user_id,
            'name' => (string) ($supervisor->user?->name ?? 'مشرف'),
            'email' => (string) ($supervisor->user?->email ?? ''),
            'phone' => (string) ($supervisor->phone ?? ''),
            'status' => (string) $supervisor->status,
            'status_label' => (string) ($statuses[$supervisor->status] ?? $supervisor->status),
            'last_login_human' => $supervisor->last_login_at
                ? $supervisor->last_login_at->diffForHumans()
                : 'لم يسجل دخولاً بعد',
            'can_delete' => (bool) $eligibility['eligible'],
            'delete_block_reason' => $eligibility['message'],
            'is_self' => $actor !== null && (int) $supervisor->user_id === (int) $actor->id,
            'status_url' => route('admin.supervisors.status', $supervisor),
            'resend_invite_url' => route('admin.supervisors.resend_invite', $supervisor),
            'delete_url' => route('admin.supervisors.destroy', $supervisor),
        ];
    }

    /**
     * Batch-preload permanent-delete blocker ID sets for the paginated supervisors page (Zero N+1).
     *
     * @param  \Illuminate\Support\Collection<int, Supervisor>  $supervisors
     * @return array{
     *     audit_actor_ids: array<int, true>,
     *     dept_manager_ids: array<int, true>,
     *     subordinate_manager_ids: array<int, true>,
     *     creator_user_ids: array<int, true>,
     *     assigned_supervisor_ids: array<int, true>
     * }
     */
    private function preloadDeleteEligibilitySets($supervisors): array
    {
        $userIds = $supervisors->pluck('user_id')->filter()->map(fn ($id) => (int) $id)->unique()->values()->all();
        $supIds = $supervisors->pluck('id')->filter()->map(fn ($id) => (int) $id)->unique()->values()->all();

        if ($userIds === []) {
            return [
                'audit_actor_ids' => [],
                'dept_manager_ids' => [],
                'subordinate_manager_ids' => [],
                'creator_user_ids' => [],
                'assigned_supervisor_ids' => [],
            ];
        }

        $auditActorIds = [];
        try {
            if (Schema::hasTable('audit_logs')) {
                $auditActorIds = array_fill_keys(
                    AuditLog::query()->whereIn('actor_id', $userIds)->distinct()->pluck('actor_id')->map(fn ($id) => (int) $id)->all(),
                    true
                );
            }
        } catch (\Throwable) {
            $auditActorIds = [];
        }

        $deptManagerIds = array_fill_keys(
            Department::query()->whereIn('manager_id', $userIds)->distinct()->pluck('manager_id')->map(fn ($id) => (int) $id)->all(),
            true
        );

        $subordinateManagerIds = array_fill_keys(
            Supervisor::query()
                ->whereIn('manager_id', $userIds)
                ->whereColumn('manager_id', '!=', 'user_id')
                ->distinct()
                ->pluck('manager_id')
                ->map(fn ($id) => (int) $id)
                ->all(),
            true
        );

        $creatorUserIds = array_fill_keys(
            Supervisor::query()
                ->whereIn('created_by', $userIds)
                ->whereColumn('created_by', '!=', 'user_id')
                ->distinct()
                ->pluck('created_by')
                ->map(fn ($id) => (int) $id)
                ->all(),
            true
        );

        $assignedSupervisorIds = [];
        try {
            if (Schema::hasTable('work_assignments') && $supIds !== []) {
                $assignedSupervisorIds = array_fill_keys(
                    DB::table('work_assignments')->whereIn('supervisor_id', $supIds)->distinct()->pluck('supervisor_id')->map(fn ($id) => (int) $id)->all(),
                    true
                );
            }
        } catch (\Throwable) {
            $assignedSupervisorIds = [];
        }

        return [
            'audit_actor_ids' => $auditActorIds,
            'dept_manager_ids' => $deptManagerIds,
            'subordinate_manager_ids' => $subordinateManagerIds,
            'creator_user_ids' => $creatorUserIds,
            'assigned_supervisor_ids' => $assignedSupervisorIds,
        ];
    }

    /**
     * Load Countries reliably without relying on information_schema metadata checks.
     *
     * @return \Illuminate\Support\Collection<int, Country>
     */
    private function loadScopeCountries()
    {
        try {
            return Country::query()
                ->orderByDesc('status')
                ->orderBy('name')
                ->get(['id', 'name', 'code', 'status']);
        } catch (\Throwable $e) {
            try {
                return Country::query()
                    ->orderBy('name')
                    ->get(['id', 'name']);
            } catch (\Throwable $fallbackException) {
                Log::warning('Failed to load scope countries for supervisors view', [
                    'error' => $fallbackException->getMessage(),
                ]);

                return collect();
            }
        }
    }

    /**
     * Load Tracks reliably (active tracks first, then alphabetically).
     *
     * @return \Illuminate\Support\Collection<int, Track>
     */
    private function loadScopeTracks()
    {
        try {
            return Track::query()
                ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
                ->orderBy('name')
                ->get(['id', 'name', 'status']);
        } catch (\Throwable $e) {
            try {
                return Track::query()
                    ->orderBy('name')
                    ->get(['id', 'name']);
            } catch (\Throwable $fallbackException) {
                Log::warning('Failed to load scope tracks for supervisors view', [
                    'error' => $fallbackException->getMessage(),
                ]);

                return collect();
            }
        }
    }

    /**
     * Load Teacher Categories in natural tier order (id ASC).
     *
     * @return \Illuminate\Support\Collection<int, TeacherCategory>
     */
    private function loadScopeTeacherCategories()
    {
        try {
            return TeacherCategory::query()
                ->orderBy('id', 'asc')
                ->get(['id', 'name']);
        } catch (\Throwable $e) {
            Log::warning('Failed to load scope teacher categories for supervisors view', [
                'error' => $e->getMessage(),
            ]);

            return collect();
        }
    }

    /**
     * @param  array<string, mixed>  $rawScopeConfig
     * @return array<string, mixed>
     */
    private function buildScopeConfig(string $defaultScope, array $rawScopeConfig): array
    {
        $config = [
            'default_scope' => $defaultScope,
        ];

        $intListKeys = [
            'country_ids',
            'track_ids',
            'teacher_category_ids',
            'student_ids',
            'teacher_ids',
            'assigned_student_ids',
            'assigned_teacher_ids',
        ];

        foreach ($intListKeys as $key) {
            if (isset($rawScopeConfig[$key]) && is_array($rawScopeConfig[$key])) {
                $clean = array_values(array_unique(array_filter(
                    array_map('intval', $rawScopeConfig[$key]),
                    fn (int $id) => $id > 0
                )));
                if ($clean !== []) {
                    $config[$key] = $clean;
                }
            }
        }

        return $config;
    }

    /**
     * @param  array<mixed>  $rawOverrides
     * @return list<array{module: string, action: string, effect: string, scope: ?string}>
     */
    private function normalizeOverrides(array $rawOverrides): array
    {
        $deduped = [];

        foreach ($rawOverrides as $row) {
            if (! is_array($row)) {
                continue;
            }

            $module = trim((string) ($row['module'] ?? ''));
            $action = trim((string) ($row['action'] ?? ''));
            $effect = strtolower(trim((string) ($row['effect'] ?? '')));
            $scope = isset($row['scope']) && $this->permissionService->isValidScope((string) $row['scope'])
                ? (string) $row['scope']
                : null;

            if (! $this->permissionService->isValidPermission($module, $action)) {
                continue;
            }

            if (! in_array($effect, [SupervisorPermissionOverride::EFFECT_ALLOW, SupervisorPermissionOverride::EFFECT_DENY], true)) {
                continue;
            }

            $deduped["{$module}.{$action}"] = [
                'module' => $module,
                'action' => $action,
                'effect' => $effect,
                'scope' => $effect === SupervisorPermissionOverride::EFFECT_ALLOW ? $scope : null,
            ];
        }

        return array_values($deduped);
    }

    private function sendInvitationEmailSafely(Supervisor $supervisor, string $activationUrl, string $expiresAtFormatted): void
    {
        try {
            if ($supervisor->user?->email) {
                Mail::to($supervisor->user->email)
                    ->send(new SupervisorInvitationMail($supervisor, $activationUrl, $expiresAtFormatted));
            }
        } catch (\Throwable $e) {
            Log::warning('Supervisor invitation email delivery failed (link still generated)', [
                'supervisor_id' => $supervisor->id,
                'email' => $supervisor->user?->email,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
