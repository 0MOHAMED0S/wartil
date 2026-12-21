<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Supervisor extends Model
{
    public const STATUS_INVITED = 'invited';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_SUSPENDED = 'suspended';

    public const STATUS_ARCHIVED = 'archived';

    protected $fillable = [
        'user_id',
        'department_id',
        'manager_id',
        'phone',
        'status',
        'scope_config',
        'hidden_fields',
        'two_factor_enabled',
        'last_login_at',
        'last_action_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'scope_config' => 'array',
            'hidden_fields' => 'array',
            'two_factor_enabled' => 'boolean',
            'last_login_at' => 'datetime',
            'last_action_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'supervisor_roles')->withTimestamps();
    }

    public function permissionOverrides(): HasMany
    {
        return $this->hasMany(SupervisorPermissionOverride::class);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(SupervisorInvitation::class);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /**
     * Evaluate whether this supervisor can be safely & permanently deleted without
     * breaking audit integrity or organizational references.
     *
     * @param  array{
     *     audit_actor_ids?: array<int, true>,
     *     dept_manager_ids?: array<int, true>,
     *     subordinate_manager_ids?: array<int, true>,
     *     creator_user_ids?: array<int, true>,
     *     assigned_supervisor_ids?: array<int, true>
     * }|null  $preloadedSets
     * @return array{eligible: bool, reasons: list<string>, message: ?string}
     */
    public function evaluatePermanentDeleteEligibility(?int $actorUserId = null, ?array $preloadedSets = null): array
    {
        $reasons = [];
        $hasActivity = false;
        $userId = (int) $this->user_id;

        if ($actorUserId !== null && $userId === $actorUserId) {
            $reasons[] = 'لا يمكنك حذف حسابك الشخصي نهائياً.';
        }

        if ($this->last_login_at !== null || $this->last_action_at !== null) {
            $hasActivity = true;
            $reasons[] = 'سجّل المشرف دخولاً أو نشاطاً مسبقاً على النظام.';
        }

        $hasAuditLogs = false;
        if ($preloadedSets !== null && array_key_exists('audit_actor_ids', $preloadedSets)) {
            $hasAuditLogs = isset($preloadedSets['audit_actor_ids'][$userId]);
        } else {
            try {
                if (Schema::hasTable('audit_logs')) {
                    $hasAuditLogs = AuditLog::query()->where('actor_id', $userId)->exists();
                }
            } catch (\Throwable) {
                $hasAuditLogs = false;
            }
        }
        if ($hasAuditLogs) {
            $hasActivity = true;
            $reasons[] = 'يمتلك المشرف عمليات موثّقة في سجل التدقيق.';
        }

        $managesDepartments = $preloadedSets !== null && array_key_exists('dept_manager_ids', $preloadedSets)
            ? isset($preloadedSets['dept_manager_ids'][$userId])
            : Department::query()->where('manager_id', $userId)->exists();
        if ($managesDepartments) {
            $reasons[] = 'المشرف معيّن كمدير لقسم أو أكثر.';
        }

        $managesSupervisors = $preloadedSets !== null && array_key_exists('subordinate_manager_ids', $preloadedSets)
            ? isset($preloadedSets['subordinate_manager_ids'][$userId])
            : self::query()->where('id', '!=', $this->id)->where('manager_id', $userId)->exists();
        if ($managesSupervisors) {
            $reasons[] = 'المشرف معيّن كمدير مباشر لمشرفين آخرين.';
        }

        $createdSupervisors = $preloadedSets !== null && array_key_exists('creator_user_ids', $preloadedSets)
            ? isset($preloadedSets['creator_user_ids'][$userId])
            : self::query()->where('id', '!=', $this->id)->where('created_by', $userId)->exists();
        if ($createdSupervisors) {
            $reasons[] = 'قام المشرف بإنشاء حسابات مشرفين آخرين في النظام.';
        }

        $hasWorkAssignments = false;
        if ($preloadedSets !== null && array_key_exists('assigned_supervisor_ids', $preloadedSets)) {
            $hasWorkAssignments = isset($preloadedSets['assigned_supervisor_ids'][(int) $this->id]);
        } else {
            try {
                if (Schema::hasTable('work_assignments')) {
                    $hasWorkAssignments = DB::table('work_assignments')
                        ->where('supervisor_id', $this->id)
                        ->exists();
                }
            } catch (\Throwable) {
                $hasWorkAssignments = false;
            }
        }
        if ($hasWorkAssignments) {
            $reasons[] = 'يمتلك المشرف مهام أو تعيينات عمل مرتبطة به.';
        }

        if ($reasons === []) {
            return [
                'eligible' => true,
                'reasons' => [],
                'message' => null,
            ];
        }

        $message = $hasActivity && count($reasons) <= 2
            ? 'لا يمكن حذف هذا المشرف نهائياً لأنه سجّل دخولاً مسبقاً أو لديه نشاط مسجّل. يمكنك أرشفته بدلاً من الحذف للحفاظ على السجلات.'
            : 'لا يمكن حذف هذا المشرف نهائياً: '.implode(' ', $reasons).' يمكنك أرشفته بدلاً من الحذف للحفاظ على السجلات.';

        return [
            'eligible' => false,
            'reasons' => $reasons,
            'message' => $message,
        ];
    }
}
