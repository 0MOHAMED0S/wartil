<?php

namespace App\Http\Controllers\web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\RolePermission;
use App\Services\AuditLogService;
use App\Services\PermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    public function __construct(
        private readonly PermissionService $permissionService,
        private readonly AuditLogService $auditLog
    ) {}

    public function store(Request $request)
    {
        $actor = $request->user();
        $this->permissionService->authorizeOrAbort($actor, 'supervisors', 'manage_roles');

        $request->merge([
            'name' => trim((string) $request->input('name', '')),
        ]);

        $validScopes = array_keys($this->permissionService->scopes());
        $validSensitiveFields = array_keys($this->permissionService->sensitiveFields());

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:150', Rule::unique('roles', 'name')],
            'description' => ['nullable', 'string', 'max:1000'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'default_scope' => ['required', 'string', Rule::in($validScopes)],
            'hidden_fields' => ['nullable', 'array'],
            'hidden_fields.*' => ['string', Rule::in($validSensitiveFields)],
            'permissions' => ['nullable', 'array'],
        ], [
            'name.required' => 'اسم قالب الدور مطلوب.',
            'name.unique' => 'يوجد قالب دور بهذا الاسم بالفعل.',
            'default_scope.required' => 'يرجى تحديد نطاق البيانات الافتراضي.',
        ]);

        $parsedPermissions = $this->parsePermissions(
            $validated['permissions'] ?? [],
            $validated['default_scope']
        );

        // Anti-Privilege-Escalation check
        $this->permissionService->assertCanGrant($actor, $parsedPermissions);

        $role = DB::transaction(function () use ($validated, $parsedPermissions) {
            $role = Role::create([
                'name' => $validated['name'],
                'slug' => $this->generateUniqueSlug($validated['name']),
                'description' => $validated['description'] ?? null,
                'department_id' => $validated['department_id'] ?? null,
                'default_scope' => $validated['default_scope'],
                'hidden_fields' => array_values(array_unique($validated['hidden_fields'] ?? [])),
                'status' => 'active',
                'is_system' => false,
            ]);

            foreach ($parsedPermissions as $perm) {
                RolePermission::create([
                    'role_id' => $role->id,
                    'module' => $perm['module'],
                    'action' => $perm['action'],
                    'scope' => $perm['scope'],
                ]);
            }

            return $role;
        });

        $role->load(['department:id,name', 'permissions']);
        $scopes = $this->permissionService->scopes();
        $sensitiveLabels = $this->permissionService->sensitiveFields();

        $this->auditLog->log(
            'roles',
            'create',
            "إنشاء قالب دور جديد: {$role->name}",
            $role,
            "الدور: {$role->name}",
            null,
            [
                'name' => $role->name,
                'department' => $role->department?->name ?? 'قالب عام',
                'default_scope' => $scopes[$role->default_scope] ?? $role->default_scope,
                'hidden_fields' => array_values(array_map(fn (string $k) => $sensitiveLabels[$k] ?? $k, (array) ($role->hidden_fields ?? []))),
                'permissions_count' => count($parsedPermissions),
                'permissions' => $this->formatPermissionsForAudit($parsedPermissions),
            ],
            $actor
        );

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => 'تم إنشاء قالب الدور بنجاح.',
                'role' => $role->load('permissions'),
            ], 201);
        }

        return redirect()
            ->route('admin.supervisors.index', ['tab' => 'roles'])
            ->with('success', 'تم إنشاء قالب الدور بنجاح.');
    }

    public function update(Request $request, Role $role)
    {
        $actor = $request->user();
        $this->permissionService->authorizeOrAbort($actor, 'supervisors', 'manage_roles');

        $request->merge([
            'name' => trim((string) $request->input('name', '')),
        ]);

        $validScopes = array_keys($this->permissionService->scopes());
        $validSensitiveFields = array_keys($this->permissionService->sensitiveFields());

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:150', Rule::unique('roles', 'name')->ignore($role->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'default_scope' => ['required', 'string', Rule::in($validScopes)],
            'hidden_fields' => ['nullable', 'array'],
            'hidden_fields.*' => ['string', Rule::in($validSensitiveFields)],
            'permissions' => ['nullable', 'array'],
        ], [
            'name.required' => 'اسم قالب الدور مطلوب.',
            'name.unique' => 'يوجد قالب دور بهذا الاسم بالفعل.',
        ]);

        $parsedPermissions = $this->parsePermissions(
            $validated['permissions'] ?? [],
            $validated['default_scope']
        );

        // Anti-Privilege-Escalation check
        $this->permissionService->assertCanGrant($actor, $parsedPermissions);

        $role->loadMissing(['department:id,name', 'permissions']);
        $scopes = $this->permissionService->scopes();
        $sensitiveLabels = $this->permissionService->sensitiveFields();
        $oldPermList = $this->formatPermissionsForAudit(
            $role->permissions->map(fn (RolePermission $p) => ['module' => $p->module, 'action' => $p->action])->all()
        );
        $beforeSnapshot = [
            'name' => $role->name,
            'department' => $role->department?->name ?? 'قالب عام',
            'default_scope' => $scopes[$role->default_scope] ?? $role->default_scope,
            'hidden_fields' => array_values(array_map(fn (string $k) => $sensitiveLabels[$k] ?? $k, (array) ($role->hidden_fields ?? []))),
            'permissions_count' => count($oldPermList),
        ];

        DB::transaction(function () use ($role, $validated, $parsedPermissions) {
            $role->update([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'department_id' => $validated['department_id'] ?? null,
                'default_scope' => $validated['default_scope'],
                'hidden_fields' => array_values(array_unique($validated['hidden_fields'] ?? [])),
            ]);

            $role->permissions()->delete();
            foreach ($parsedPermissions as $perm) {
                RolePermission::create([
                    'role_id' => $role->id,
                    'module' => $perm['module'],
                    'action' => $perm['action'],
                    'scope' => $perm['scope'],
                ]);
            }
        });

        $freshRole = $role->fresh(['department:id,name']);
        $newPermList = $this->formatPermissionsForAudit($parsedPermissions);
        $afterSnapshot = [
            'name' => $freshRole->name,
            'department' => $freshRole->department?->name ?? 'قالب عام',
            'default_scope' => $scopes[$freshRole->default_scope] ?? $freshRole->default_scope,
            'hidden_fields' => array_values(array_map(fn (string $k) => $sensitiveLabels[$k] ?? $k, (array) ($freshRole->hidden_fields ?? []))),
            'permissions_count' => count($newPermList),
        ];

        $diff = $this->auditLog->extractDiff($beforeSnapshot, $afterSnapshot);
        $addedPerms = array_values(array_diff($newPermList, $oldPermList));
        $removedPerms = array_values(array_diff($oldPermList, $newPermList));
        if ($addedPerms !== []) {
            $diff['old'] = ($diff['old'] ?? []) + ['added_permissions' => []];
            $diff['new'] = ($diff['new'] ?? []) + ['added_permissions' => $addedPerms];
        }
        if ($removedPerms !== []) {
            $diff['old'] = ($diff['old'] ?? []) + ['removed_permissions' => $removedPerms];
            $diff['new'] = ($diff['new'] ?? []) + ['removed_permissions' => []];
        }

        $this->auditLog->log(
            'roles',
            'update',
            "تحديث قالب الدور: {$validated['name']}",
            $role,
            "الدور: {$validated['name']}",
            $diff['old'],
            $diff['new'],
            $actor
        );

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => 'تم تحديث قالب الدور بنجاح.',
                'role' => $role->fresh('permissions'),
            ]);
        }

        return redirect()
            ->route('admin.supervisors.index', ['tab' => 'roles'])
            ->with('success', 'تم تحديث قالب الدور بنجاح.');
    }

    public function duplicate(Request $request, Role $role)
    {
        $actor = $request->user();
        $this->permissionService->authorizeOrAbort($actor, 'supervisors', 'manage_roles');

        $role->load('permissions');

        $clonedPermissions = $role->permissions->map(fn (RolePermission $perm) => [
            'module' => $perm->module,
            'action' => $perm->action,
            'scope' => $perm->scope,
        ])->all();

        // Actor cannot clone a role containing permissions they don't hold
        $this->permissionService->assertCanGrant($actor, $clonedPermissions);

        $copyName = $this->generateUniqueCopyName($role->name);

        $duplicated = DB::transaction(function () use ($role, $copyName, $clonedPermissions) {
            $newRole = Role::create([
                'name' => $copyName,
                'slug' => $this->generateUniqueSlug($copyName),
                'description' => $role->description,
                'department_id' => $role->department_id,
                'default_scope' => $role->default_scope,
                'hidden_fields' => $role->hidden_fields,
                'status' => 'active',
                'is_system' => false,
            ]);

            foreach ($clonedPermissions as $perm) {
                RolePermission::create([
                    'role_id' => $newRole->id,
                    'module' => $perm['module'],
                    'action' => $perm['action'],
                    'scope' => $perm['scope'],
                ]);
            }

            return $newRole;
        });

        $this->auditLog->log(
            'roles',
            'duplicate',
            "نسخ قالب الدور ({$role->name}) إلى: {$duplicated->name}",
            $duplicated,
            "الدور: {$duplicated->name}",
            null,
            [
                'source_role_id' => (int) $role->id,
                'source_role_name' => (string) $role->name,
                'name' => (string) $duplicated->name,
                'permissions_count' => count($clonedPermissions),
            ],
            $actor
        );

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => 'تم نسخ قالب الدور بنجاح.',
                'role' => $duplicated->load('permissions'),
            ], 201);
        }

        return redirect()
            ->route('admin.supervisors.index', ['tab' => 'roles'])
            ->with('success', "تم نسخ قالب الدور بنجاح باسم: {$duplicated->name}");
    }

    public function toggleStatus(Request $request, Role $role)
    {
        $this->permissionService->authorizeOrAbort($request->user(), 'supervisors', 'manage_roles');

        $oldStatus = (string) $role->status;
        $nextStatus = $role->status === 'active' ? 'archived' : 'active';
        $role->update(['status' => $nextStatus]);

        $message = $nextStatus === 'archived'
            ? 'تمت أرشفة قالب الدور بنجاح.'
            : 'تم استعادة قالب الدور وتفعيله بنجاح.';

        $this->auditLog->log(
            'roles',
            $nextStatus === 'archived' ? 'archive' : 'restore',
            $nextStatus === 'archived'
                ? "أرشفة قالب الدور: {$role->name}"
                : "استعادة وتفعيل قالب الدور: {$role->name}",
            $role,
            "الدور: {$role->name}",
            ['status' => $oldStatus],
            ['status' => $nextStatus],
            $request->user()
        );

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => $message,
                'role_status' => $nextStatus,
            ]);
        }

        return redirect()
            ->route('admin.supervisors.index', ['tab' => 'roles'])
            ->with('success', $message);
    }

    public function destroy(Request $request, Role $role)
    {
        $this->permissionService->authorizeOrAbort($request->user(), 'supervisors', 'manage_roles');

        $result = DB::transaction(function () use ($role) {
            $locked = Role::whereKey($role->id)->lockForUpdate()->firstOrFail();

            if ($locked->is_system) {
                return [
                    'deleted' => false,
                    'message' => 'لا يمكن حذف قالب دور أساسي في النظام.',
                ];
            }

            $supervisorsCount = $locked->supervisors()->count();
            if ($supervisorsCount > 0) {
                return [
                    'deleted' => false,
                    'message' => "لا يمكن حذف هذا القالب لارتباطه بـ ({$supervisorsCount} مشرف). يمكنك أرشفته أو نقل المشرفين لقالب آخر أولاً.",
                ];
            }

            $snapshot = [
                'id' => (int) $locked->id,
                'name' => (string) $locked->name,
                'default_scope' => (string) $locked->default_scope,
                'status' => (string) $locked->status,
            ];

            $locked->permissions()->delete();
            $locked->delete();

            return [
                'deleted' => true,
                'message' => 'تم حذف قالب الدور نهائياً بنجاح.',
                'snapshot' => $snapshot,
            ];
        });

        if (! $result['deleted']) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $result['message'],
                ], 422);
            }

            return redirect()
                ->route('admin.supervisors.index', ['tab' => 'roles'])
                ->with('error', $result['message']);
        }

        $snapshot = $result['snapshot'] ?? ['name' => $role->name];
        $this->auditLog->log(
            'roles',
            'delete',
            "حذف قالب الدور نهائياً: {$snapshot['name']}",
            $role,
            "الدور: {$snapshot['name']}",
            $snapshot,
            null,
            $request->user()
        );

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => $result['message'],
            ]);
        }

        return redirect()
            ->route('admin.supervisors.index', ['tab' => 'roles'])
            ->with('success', $result['message']);
    }

    /**
     * Support both flat "module.action" checkbox strings and structured arrays.
     *
     * @param  array<mixed>  $rawPermissions
     * @return list<array{module: string, action: string, scope: string}>
     */
    private function parsePermissions(array $rawPermissions, string $defaultScope): array
    {
        $deduped = [];

        foreach ($rawPermissions as $item) {
            $module = '';
            $action = '';
            $scope = $defaultScope;

            if (is_string($item) && str_contains($item, '.')) {
                [$module, $action] = explode('.', $item, 2);
            } elseif (is_array($item)) {
                $module = (string) ($item['module'] ?? '');
                $action = (string) ($item['action'] ?? '');
                if (isset($item['scope']) && $this->permissionService->isValidScope((string) $item['scope'])) {
                    $scope = (string) $item['scope'];
                }
            }

            $module = trim($module);
            $action = trim($action);

            if (! $this->permissionService->isValidPermission($module, $action)) {
                continue;
            }

            $deduped["{$module}.{$action}"] = [
                'module' => $module,
                'action' => $action,
                'scope' => $scope,
            ];
        }

        return array_values($deduped);
    }

    /**
     * @param  list<array{module: string, action: string}>  $permissions
     * @return list<string>
     */
    private function formatPermissionsForAudit(array $permissions): array
    {
        $formatted = array_map(
            fn (array $p) => $this->permissionService->moduleLabel((string) $p['module'])
                .': '.$this->permissionService->actionLabel((string) $p['action']),
            $permissions
        );
        sort($formatted);

        return array_values(array_unique($formatted));
    }

    private function generateUniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        if ($base === '') {
            $base = 'role-'.Str::lower(Str::random(6));
        }

        $slug = $base;
        $counter = 2;

        while (Role::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    private function generateUniqueCopyName(string $originalName): string
    {
        $candidate = "{$originalName} (نسخة)";
        $counter = 2;

        while (Role::where('name', $candidate)->exists()) {
            $candidate = "{$originalName} (نسخة {$counter})";
            $counter++;
        }

        return $candidate;
    }
}
