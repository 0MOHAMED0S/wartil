<?php

namespace App\Services;

use App\Models\Role;
use App\Models\Supervisor;
use App\Models\SupervisorPermissionOverride;
use App\Models\User;

class PermissionService
{
    private const SCOPE_PRIORITY = [
        'assigned' => 1,
        'custom' => 2,
        'department' => 3,
        'all' => 4,
    ];

    public function isOwner(?User $user): bool
    {
        return $user !== null && $user->role === 'admin';
    }

    /**
     * @return array<string, array{label: string, icon: string, actions: list<string>}>
     */
    public function modules(): array
    {
        return (array) config('permissions.modules', []);
    }

    /**
     * @return array<string, string>
     */
    public function scopes(): array
    {
        return (array) config('permissions.scopes', []);
    }

    /**
     * @return array<string, string>
     */
    public function sensitiveFields(): array
    {
        return (array) config('permissions.sensitive_fields', []);
    }

    public function isValidPermission(string $module, string $action): bool
    {
        $modules = $this->modules();

        return isset($modules[$module]) && in_array($action, $modules[$module]['actions'] ?? [], true);
    }

    public function isValidScope(?string $scope): bool
    {
        return is_string($scope) && array_key_exists($scope, $this->scopes());
    }

    /**
     * Resolve effective permissions, scopes, and hidden fields for a supervisor
     * (or draft configuration before saving).
     *
     * Rules:
     * 1. Default-Deny for all unlisted or ungranted (module, action) pairs.
     * 2. Active assigned roles merge additively (widest scope wins across roles).
     * 3. Explicit individual `allow` overrides grant additional permissions.
     * 4. Explicit individual `deny` overrides ALWAYS override any role `allow`.
     * 5. `hidden_fields` merges as a union (most-restrictive wins).
     *
     * @param  list<int|string>|null  $draftRoleIds
     * @param  list<array{module: string, action: string, effect: string, scope?: string|null}>|null  $draftOverrides
     * @param  list<string>|null  $draftHiddenFields
     * @return array{
     *     permissions: array<string, array<string, bool>>,
     *     scopes: array<string, array<string, string>>,
     *     granted_list: list<array{module: string, action: string, scope: string, source: string}>,
     *     denied_overrides: list<array{module: string, action: string}>,
     *     hidden_fields: list<string>,
     *     roles: list<array{id: int, name: string}>,
     *     summary: array{granted_count: int, denied_count: int, hidden_fields_count: int}
     * }
     */
    public function resolveEffectivePermissions(
        ?Supervisor $supervisor = null,
        ?array $draftRoleIds = null,
        ?array $draftOverrides = null,
        ?array $draftHiddenFields = null
    ): array {
        $modules = $this->modules();
        $validSensitiveKeys = array_keys($this->sensitiveFields());

        // Initialize Default-Deny matrix
        $matrix = [];
        $scopes = [];
        $sources = [];

        foreach ($modules as $moduleKey => $moduleDef) {
            $matrix[$moduleKey] = [];
            foreach ($moduleDef['actions'] ?? [] as $actionKey) {
                $matrix[$moduleKey][$actionKey] = false;
            }
        }

        // 1. Load active roles
        if ($draftRoleIds !== null) {
            $cleanRoleIds = array_values(array_unique(array_filter(array_map('intval', $draftRoleIds))));
            $roles = $cleanRoleIds !== []
                ? Role::query()->whereIn('id', $cleanRoleIds)->where('status', 'active')->with('permissions')->get()
                : collect();
        } elseif ($supervisor !== null) {
            $roles = $supervisor->roles()
                ->where('status', 'active')
                ->with('permissions')
                ->get();
        } else {
            $roles = collect();
        }

        $hiddenFieldsSet = [];
        $roleSummaries = [];

        foreach ($roles as $role) {
            $roleSummaries[] = [
                'id' => (int) $role->id,
                'name' => (string) $role->name,
            ];

            foreach ((array) ($role->hidden_fields ?? []) as $field) {
                if (is_string($field) && in_array($field, $validSensitiveKeys, true)) {
                    $hiddenFieldsSet[$field] = true;
                }
            }

            foreach ($role->permissions as $permission) {
                $mod = (string) $permission->module;
                $act = (string) $permission->action;

                if (! $this->isValidPermission($mod, $act)) {
                    continue;
                }

                $permScope = $this->isValidScope($permission->scope)
                    ? $permission->scope
                    : ($this->isValidScope($role->default_scope) ? $role->default_scope : 'all');

                $matrix[$mod][$act] = true;
                $sources[$mod][$act] = 'role';

                if (! isset($scopes[$mod][$act])) {
                    $scopes[$mod][$act] = $permScope;
                } else {
                    $scopes[$mod][$act] = $this->pickWiderScope($scopes[$mod][$act], $permScope);
                }
            }
        }

        // 2. Gather individual overrides
        $allowOverrides = [];
        $denyOverrides = [];

        if ($draftOverrides !== null) {
            foreach ($draftOverrides as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $mod = (string) ($item['module'] ?? '');
                $act = (string) ($item['action'] ?? '');
                $effect = strtolower(trim((string) ($item['effect'] ?? '')));
                $scope = isset($item['scope']) && $this->isValidScope((string) $item['scope'])
                    ? (string) $item['scope']
                    : null;

                if (! $this->isValidPermission($mod, $act)) {
                    continue;
                }

                if ($effect === SupervisorPermissionOverride::EFFECT_ALLOW) {
                    $allowOverrides["{$mod}.{$act}"] = ['module' => $mod, 'action' => $act, 'scope' => $scope];
                } elseif ($effect === SupervisorPermissionOverride::EFFECT_DENY) {
                    $denyOverrides["{$mod}.{$act}"] = ['module' => $mod, 'action' => $act];
                }
            }
        } elseif ($supervisor !== null) {
            $overrides = $supervisor->permissionOverrides()->get();
            foreach ($overrides as $override) {
                $mod = (string) $override->module;
                $act = (string) $override->action;
                $effect = strtolower(trim((string) $override->effect));
                $scope = $this->isValidScope($override->scope) ? $override->scope : null;

                if (! $this->isValidPermission($mod, $act)) {
                    continue;
                }

                if ($effect === SupervisorPermissionOverride::EFFECT_ALLOW) {
                    $allowOverrides["{$mod}.{$act}"] = ['module' => $mod, 'action' => $act, 'scope' => $scope];
                } elseif ($effect === SupervisorPermissionOverride::EFFECT_DENY) {
                    $denyOverrides["{$mod}.{$act}"] = ['module' => $mod, 'action' => $act];
                }
            }
        }

        // 3. Apply individual ALLOW overrides
        foreach ($allowOverrides as $item) {
            $mod = $item['module'];
            $act = $item['action'];
            $matrix[$mod][$act] = true;
            $sources[$mod][$act] = 'override';
            $scopes[$mod][$act] = $item['scope'] ?? ($scopes[$mod][$act] ?? 'all');
        }

        // 4. Apply individual DENY overrides LAST (explicit deny ALWAYS wins)
        $deniedList = [];
        foreach ($denyOverrides as $item) {
            $mod = $item['module'];
            $act = $item['action'];
            $matrix[$mod][$act] = false;
            unset($scopes[$mod][$act], $sources[$mod][$act]);
            $deniedList[] = ['module' => $mod, 'action' => $act];
        }

        // 5. Merge supervisor-level hidden_fields (union / most-restrictive wins)
        $supervisorHidden = $draftHiddenFields !== null
            ? $draftHiddenFields
            : (array) ($supervisor?->hidden_fields ?? []);

        foreach ($supervisorHidden as $field) {
            if (is_string($field) && in_array($field, $validSensitiveKeys, true)) {
                $hiddenFieldsSet[$field] = true;
            }
        }

        $hiddenFields = array_keys($hiddenFieldsSet);

        // Build flat granted list
        $grantedList = [];
        foreach ($matrix as $mod => $actions) {
            foreach ($actions as $act => $allowed) {
                if ($allowed) {
                    $grantedList[] = [
                        'module' => $mod,
                        'action' => $act,
                        'scope' => $scopes[$mod][$act] ?? 'all',
                        'source' => $sources[$mod][$act] ?? 'role',
                    ];
                }
            }
        }

        return [
            'permissions' => $matrix,
            'scopes' => $scopes,
            'granted_list' => $grantedList,
            'denied_overrides' => $deniedList,
            'hidden_fields' => $hiddenFields,
            'roles' => $roleSummaries,
            'summary' => [
                'granted_count' => count($grantedList),
                'denied_count' => count($deniedList),
                'hidden_fields_count' => count($hiddenFields),
            ],
        ];
    }

    public function can(?User $user, string $module, string $action): bool
    {
        if ($this->isOwner($user)) {
            return true;
        }

        if ($user === null || $user->role !== 'supervisor') {
            return false;
        }

        if (! $this->isValidPermission($module, $action)) {
            return false;
        }

        $supervisor = $user->supervisorProfile()->first();

        if (! $supervisor || ! $supervisor->isActive()) {
            return false;
        }

        $effective = $this->resolveEffectivePermissions($supervisor);

        return (bool) ($effective['permissions'][$module][$action] ?? false);
    }

    /**
     * @return list<string>
     */
    public function hiddenFieldsFor(?User $user): array
    {
        if ($this->isOwner($user)) {
            return [];
        }

        if ($user === null || $user->role !== 'supervisor') {
            return array_keys($this->sensitiveFields());
        }

        $supervisor = $user->supervisorProfile()->first();
        if (! $supervisor || ! $supervisor->isActive()) {
            return array_keys($this->sensitiveFields());
        }

        return $this->resolveEffectivePermissions($supervisor)['hidden_fields'];
    }

    /**
     * Enforce Anti-Privilege-Escalation:
     * - Platform Owners bypass.
     * - A supervisor can NEVER edit their own account, roles, permissions, or status.
     * - A supervisor can NEVER grant any (module, action) they do not themselves hold.
     *
     * @param  list<array{module: string, action: string}>  $targetPermissions
     */
    public function assertCanGrant(User $actor, array $targetPermissions, ?Supervisor $targetSupervisor = null): void
    {
        if ($this->isOwner($actor)) {
            return;
        }

        if ($actor->role !== 'supervisor') {
            abort(403, 'ليس لديك صلاحية تنفيذ هذا الإجراء.');
        }

        if ($targetSupervisor !== null && (int) $targetSupervisor->user_id === (int) $actor->id) {
            abort(403, 'لا يمكنك تعديل صلاحياتك أو حالة حسابك بنفسك.');
        }

        $actorSupervisor = $actor->supervisorProfile()->first();
        if (! $actorSupervisor || ! $actorSupervisor->isActive()) {
            abort(403, 'حسابك غير نشط لتنفيذ هذا الإجراء.');
        }

        $actorEffective = $this->resolveEffectivePermissions($actorSupervisor);

        foreach ($targetPermissions as $perm) {
            $mod = (string) ($perm['module'] ?? '');
            $act = (string) ($perm['action'] ?? '');

            if (! $this->isValidPermission($mod, $act)) {
                continue;
            }

            if (! ($actorEffective['permissions'][$mod][$act] ?? false)) {
                abort(403, 'لا يمكنك منح صلاحية لا تملكها بالفعل.');
            }
        }
    }

    public function authorizeOrAbort(?User $user, string $module, string $action): void
    {
        if (! $this->can($user, $module, $action)) {
            abort(403, 'ليس لديك صلاحية الوصول إلى هذا القسم أو تنفيذ هذا الإجراء.');
        }
    }

    private function pickWiderScope(string $current, string $candidate): string
    {
        $currentWeight = self::SCOPE_PRIORITY[$current] ?? 0;
        $candidateWeight = self::SCOPE_PRIORITY[$candidate] ?? 0;

        return $candidateWeight > $currentWeight ? $candidate : $current;
    }
}

