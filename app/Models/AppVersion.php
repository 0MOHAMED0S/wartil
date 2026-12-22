<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class AppVersion extends Model
{
    public const APP_TYPES = ['teacher', 'student'];

    public const PLATFORMS = ['android', 'ios'];

    public const DEFAULT_TITLE_AR = 'يتوفر تحديث جديد';

    public const DEFAULT_TITLE_EN = 'New Update Available';

    public const DEFAULT_MESSAGE_AR = 'يتوفر إصدار جديد يتضمن تحسينات مهمة على الأداء والمكالمات. يرجى التحديث للمتابعة.';

    public const DEFAULT_MESSAGE_EN = 'A new version with important improvements is available. Please update to continue.';

    /**
     * Canonical default rows for all 4 mobile app targets (safe initial deployment defaults).
     *
     * @var list<array{app_type: string, platform: string, store_url: string}>
     */
    public const DEFAULT_PLATFORMS = [
        [
            'app_type' => 'teacher',
            'platform' => 'android',
            'store_url' => 'https://play.google.com/store/apps/details?id=com.wartilteacher.app',
        ],
        [
            'app_type' => 'teacher',
            'platform' => 'ios',
            'store_url' => 'https://apps.apple.com/app/id6833252122',
        ],
        [
            'app_type' => 'student',
            'platform' => 'android',
            'store_url' => 'https://play.google.com/store/apps/details?id=com.wartil.app',
        ],
        [
            'app_type' => 'student',
            'platform' => 'ios',
            'store_url' => 'https://apps.apple.com/app/id6833256285',
        ],
    ];

    protected $fillable = [
        'app_type',
        'platform',
        'min_version',
        'min_build_number',
        'latest_version',
        'latest_build_number',
        'enforce_http_426',
        'store_url',
        'title_ar',
        'title_en',
        'message_ar',
        'message_en',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'min_build_number' => 'integer',
            'latest_build_number' => 'integer',
            'enforce_http_426' => 'boolean',
            'updated_by' => 'integer',
        ];
    }

    public function updatedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Idempotently ensure all 4 platform version configs exist with safe initial defaults.
     */
    public static function ensureDefaults(): void
    {
        $now = now();

        foreach (self::DEFAULT_PLATFORMS as $item) {
            DB::table('app_versions')->insertOrIgnore([
                'app_type' => $item['app_type'],
                'platform' => $item['platform'],
                'min_version' => '1.0.0',
                'min_build_number' => 1,
                'latest_version' => '1.0.0',
                'latest_build_number' => 1,
                'enforce_http_426' => false,
                'store_url' => $item['store_url'],
                'title_ar' => self::DEFAULT_TITLE_AR,
                'title_en' => self::DEFAULT_TITLE_EN,
                'message_ar' => self::DEFAULT_MESSAGE_AR,
                'message_en' => self::DEFAULT_MESSAGE_EN,
                'updated_by' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function displayLabelAr(): string
    {
        $appLabel = $this->app_type === 'teacher' ? 'تطبيق المعلم' : 'تطبيق الطالب';
        $platformLabel = $this->platform === 'ios' ? 'iOS' : 'Android';

        return "{$appLabel} — {$platformLabel}";
    }
}

