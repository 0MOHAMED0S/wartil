<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    public $timestamps = false;

    protected $table = 'audit_logs';

    protected $fillable = [
        'actor_id',
        'actor_name',
        'actor_role',
        'module',
        'action',
        'subject_type',
        'subject_id',
        'subject_label',
        'description',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'created_at' => 'datetime',
    ];

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function scopeModule(Builder $query, ?string $module): Builder
    {
        $module = trim((string) $module);
        if ($module === '' || $module === 'all') {
            return $query;
        }

        return $query->where('module', $module);
    }

    public function scopeAction(Builder $query, ?string $action): Builder
    {
        $action = trim((string) $action);
        if ($action === '' || $action === 'all') {
            return $query;
        }

        return $query->where('action', $action);
    }

    public function scopeActor(Builder $query, int|string|null $actorId): Builder
    {
        if ($actorId === null || $actorId === '' || $actorId === 'all') {
            return $query;
        }

        if (is_int($actorId) || ctype_digit((string) $actorId)) {
            return $query->where('actor_id', (int) $actorId);
        }

        return $query;
    }

    public function scopeDateRange(Builder $query, ?string $dateFrom, ?string $dateTo): Builder
    {
        $from = trim((string) $dateFrom);
        if ($from !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) === 1) {
            $query->whereDate('created_at', '>=', $from);
        }

        $to = trim((string) $dateTo);
        if ($to !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) === 1) {
            $query->whereDate('created_at', '<=', $to);
        }

        return $query;
    }

    public function scopeSearch(Builder $query, ?string $search): Builder
    {
        $term = trim((string) $search);
        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $sub) use ($term) {
            $sub->where('description', 'like', "%{$term}%")
                ->orWhere('actor_name', 'like', "%{$term}%")
                ->orWhere('subject_label', 'like', "%{$term}%")
                ->orWhere('ip_address', 'like', "%{$term}%");
        });
    }
}
