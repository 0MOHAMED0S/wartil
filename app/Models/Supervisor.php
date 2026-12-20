<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
}

