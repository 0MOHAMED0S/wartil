<?php

namespace App\Services;

use App\Models\AppVersion;
use Illuminate\Support\Facades\Cache;

class AppVersionService
{
    public function cacheKey(string $appType, string $platform): string
    {
        $normalizedAppType = strtolower(trim($appType));
        $normalizedPlatform = strtolower(trim($platform));

        return "app_version:{$normalizedAppType}:{$normalizedPlatform}";
    }

    public function getConfig(string $appType, string $platform): ?AppVersion
    {
        $normalizedAppType = strtolower(trim($appType));
        $normalizedPlatform = strtolower(trim($platform));

        if (! in_array($normalizedAppType, AppVersion::APP_TYPES, true)
            || ! in_array($normalizedPlatform, AppVersion::PLATFORMS, true)) {
            return null;
        }

        $key = $this->cacheKey($normalizedAppType, $normalizedPlatform);

        /** @var ?AppVersion $config */
        $config = Cache::rememberForever($key, function () use ($normalizedAppType, $normalizedPlatform): ?AppVersion {
            $record = AppVersion::query()
                ->where('app_type', $normalizedAppType)
                ->where('platform', $normalizedPlatform)
                ->first();

            if (! $record) {
                AppVersion::ensureDefaults();

                $record = AppVersion::query()
                    ->where('app_type', $normalizedAppType)
                    ->where('platform', $normalizedPlatform)
                    ->first();
            }

            return $record;
        });

        return $config instanceof AppVersion ? $config : null;
    }

    public function clearCache(string $appType, string $platform): void
    {
        Cache::forget($this->cacheKey($appType, $platform));
    }

    /**
     * Evaluate a platform version configuration against an optional client build number.
     *
     * @return array{
     *     app_type: string,
     *     platform: string,
     *     min_version: string,
     *     min_build_number: int,
     *     latest_version: string,
     *     latest_build_number: int,
     *     force_update: bool,
     *     update_available: bool,
     *     store_url: ?string,
     *     title_ar: string,
     *     title_en: string,
     *     message_ar: string,
     *     message_en: string
     * }
     */
    public function evaluate(AppVersion $config, ?int $currentBuild = null): array
    {
        $minBuild = (int) $config->min_build_number;
        $latestBuild = (int) $config->latest_build_number;

        $forceUpdate = $currentBuild !== null ? ($currentBuild < $minBuild) : false;
        $updateAvailable = $currentBuild !== null ? ($currentBuild < $latestBuild) : false;

        return [
            'app_type' => (string) $config->app_type,
            'platform' => (string) $config->platform,
            'min_version' => (string) $config->min_version,
            'min_build_number' => $minBuild,
            'latest_version' => (string) $config->latest_version,
            'latest_build_number' => $latestBuild,
            'force_update' => $forceUpdate,
            'update_available' => $updateAvailable,
            'store_url' => $config->store_url !== null ? (string) $config->store_url : null,
            'title_ar' => (string) $config->title_ar,
            'title_en' => (string) $config->title_en,
            'message_ar' => (string) $config->message_ar,
            'message_en' => (string) $config->message_en,
        ];
    }
}

