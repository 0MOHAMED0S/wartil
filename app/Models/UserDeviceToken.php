<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserDeviceToken extends Model
{
    public const PLATFORM_ANDROID = 'android';

    public const PLATFORM_IOS = 'ios';

    public const PLATFORM_WEB = 'web';

    public const APP_STUDENT = 'student';

    public const APP_TEACHER = 'teacher';

    public const APP_ADMIN = 'admin';

    protected $table = 'user_device_tokens';

    protected $fillable = [
        'user_id',
        'token',
        'platform',
        'app_type',
        'device_id',
        'device_name',
        'locale',
        'is_active',
        'last_used_at',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'last_used_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $model): void {
            if (is_string($model->platform)) {
                $normalized = strtolower(trim($model->platform));
                if (in_array($normalized, ['iphone', 'ipad', 'ipados', 'apple', 'darwin', 'apns'], true)) {
                    $normalized = self::PLATFORM_IOS;
                }
                $model->platform = $normalized;
            }

            if (is_string($model->app_type)) {
                $model->app_type = strtolower(trim($model->app_type));
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeForPlatform(Builder $query, string $platform): Builder
    {
        return $query->where('platform', strtolower(trim($platform)));
    }

    public function scopeForAppType(Builder $query, string $appType): Builder
    {
        return $query->where('app_type', strtolower(trim($appType)));
    }
}
