<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class UserPackage extends Model
{
    protected $fillable = [
        'user_id',
        'package_id',
        'remaining_minutes',
        'expires_at',
        'status',
        'is_gift',
        'is_daily_gift',
    ];

    protected $casts = [
        'is_daily_gift' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function package()
    {
        return $this->belongsTo(Package::class);
    }

    /**
     * Include standalone free-minute grants (null package_id) and packages whose template still exists.
     */
    public function scopeValidOrFree(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->whereNull('package_id')
                ->orWhereHas('package');
        });
    }

    /**
     * Restrict query to active, unexpired packages.
     */
    public function scopeCurrentlyActive(Builder $query, ?Carbon $now = null): Builder
    {
        $now ??= Carbon::now();

        return $query->whereIn('status', ['active', 'Active'])
            ->where(function (Builder $q) use ($now) {
                $q->where('expires_at', '>', $now)
                    ->orWhereNull('expires_at');
            });
    }

    /**
     * Restrict query to daily free minute grants only.
     */
    public function scopeDailyGifts(Builder $query): Builder
    {
        return $query->where('is_daily_gift', true);
    }

    /**
     * Exclude daily free minute grants (preserves welcome gifts & paid packages).
     */
    public function scopeExcludeDailyGifts(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->where('is_daily_gift', false)
                ->orWhereNull('is_daily_gift');
        });
    }

    public function isDailyGift(): bool
    {
        return (bool) ($this->attributes['is_daily_gift'] ?? false);
    }

    public function isWelcomeFreeMinutes(): bool
    {
        return $this->package_id === null && ! $this->isDailyGift();
    }

    public function isFreeMinutes(): bool
    {
        return $this->package_id === null;
    }

    public function isCurrentlyActive(?Carbon $now = null): bool
    {
        if (strtolower((string) $this->status) !== 'active') {
            return false;
        }

        if ($this->expires_at === null) {
            return true;
        }

        return Carbon::parse($this->expires_at)->greaterThan($now ?? Carbon::now());
    }

    public function resolveDisplayName(): string
    {
        if ($this->isDailyGift()) {
            return 'دقائق مجانية يومية';
        }

        if ($this->isFreeMinutes()) {
            return 'دقائق مجانية';
        }

        return $this->package->name ?? 'باقة مخصصة';
    }

    public function resolveOriginalMinutes(?Setting $setting = null): float|int
    {
        if ($this->package !== null) {
            return self::normalizeNumber(($this->package->base_minutes ?? 0) + ($this->package->bonus_minutes ?? 0));
        }

        if (! $this->isFreeMinutes()) {
            return 0;
        }

        if ($this->isDailyGift()) {
            $configuredDailyMinutes = (float) ($setting?->daily_free_minutes_amount ?? 0);

            return self::normalizeNumber(max((float) $this->remaining_minutes, $configuredDailyMinutes));
        }

        $configuredFreeMinutes = (float) ($setting?->free_minutes_amount ?? 0);

        return self::normalizeNumber(max((float) $this->remaining_minutes, $configuredFreeMinutes));
    }

    public static function resolveSetting(): ?Setting
    {
        return Schema::hasTable('settings') ? Setting::first() : null;
    }

    public static function normalizeNumber(int|float|string|null $value): int|float
    {
        $float = (float) ($value ?? 0);

        return fmod($float, 1.0) === 0.0 ? (int) $float : $float;
    }
}
