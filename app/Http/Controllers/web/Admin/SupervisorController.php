<?php

namespace App\Http\Controllers\web\Admin;

use App\Http\Controllers\Controller;
use App\Mail\SupervisorInvitationMail;
use App\Models\Department;
use App\Models\Role;
use App\Models\Supervisor;
use App\Models\SupervisorInvitation;
use App\Models\SupervisorPermissionOverride;
use App\Models\User;
use App\Services\PermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SupervisorController extends Controller
{
    public function __construct(
        private readonly PermissionService $permissionService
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
        $totalSupervisors = Supervisor::count();
        $activeSupervisors = Supervisor::where('status', Supervisor::STATUS_ACTIVE)->count();
        $invitedSupervisors = Supervisor::where('status', Supervisor::STATUS_INVITED)->count();
        $activeDepartmentsCount = Department::where('status', 'active')->count();
        $activeRolesCount = Role::where('status', 'active')->count();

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

        $supervisorsPayload = $supervisors->getCollection()->mapWithKeys(fn (Supervisor $sup) => [
            $sup->id => [
                'id' => (int) $sup->id,
                'user_id' => (int) $sup->user_id,
                'name' => (string) ($sup->user?->name ?? ''),
                'email' => (string) ($sup->user?->email ?? ''),
                'phone' => (string) ($sup->phone ?? ''),
                'status' => (string) $sup->status,
                'department_id' => $sup->department_id ? (int) $sup->department_id : null,
                'manager_id' => $sup->manager_id ? (int) $sup->manager_id : null,
                'role_ids' => $sup->roles->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
                'default_scope' => (string) ($sup->scope_config['default_scope'] ?? 'all'),
                'hidden_fields' => array_values((array) ($sup->hidden_fields ?? [])),
                'overrides' => $sup->permissionOverrides->map(fn ($ov) => [
                    'module' => (string) $ov->module,
                    'action' => (string) $ov->action,
                    'effect' => (string) $ov->effect,
                    'scope' => $ov->scope ? (string) $ov->scope : null,
                ])->values()->all(),
                'update_url' => route('admin.supervisors.update', $sup),
            ],
        ])->all();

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

        $modules = $this->permissionService->modules();
        $actionLabels = (array) config('permissions.action_labels', []);
        $scopes = $this->permissionService->scopes();
        $sensitiveFields = $this->permissionService->sensitiveFields();
        $statuses = (array) config('permissions.supervisor_statuses', []);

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

            $scopeConfig = [
                'default_scope' => $validated['default_scope'] ?? 'all',
            ];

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
            $supervisor->load(['user', 'department', 'roles']);
            $this->sendInvitationEmailSafely($supervisor, $activationUrl, $expiresAt->format('Y-m-d H:i'));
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

        DB::transaction(function () use ($supervisor, $validated, $roleIds, $normalizedOverrides, $hiddenFields) {
            $userUpdates = [
                'name' => $validated['name'],
                'email' => $validated['email'],
            ];

            if (! empty($validated['password'])) {
                $userUpdates['password'] = Hash::make($validated['password']);
            }

            $supervisor->user()->update($userUpdates);

            $scopeConfig = (array) ($supervisor->scope_config ?? []);
            $scopeConfig['default_scope'] = $validated['default_scope'] ?? ($scopeConfig['default_scope'] ?? 'all');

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

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => "تم تحديث حالة المشرف إلى: {$label}.",
                'supervisor_status' => $targetStatus,
            ]);
        }

        return redirect()
            ->route('admin.supervisors.index', ['tab' => 'supervisors'])
            ->with('success', "تم تحديث حالة المشرف إلى: {$label}.");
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

            if ($request->expectsJson()) {
                return response()->json(['status' => 'error', 'message' => $error], 422);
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
        $supervisor->load(['user', 'department', 'roles']);
        $this->sendInvitationEmailSafely($supervisor, $activationUrl, $expiresAt->format('Y-m-d H:i'));

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => 'تم إصدار رابط تفعيل جديد وإلغاء الرابط السابق بنجاح.',
                'activation_url' => $activationUrl,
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
