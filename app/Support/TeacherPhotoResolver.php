<?php

namespace App\Support;

use App\Models\Teacher;
use App\Models\Teacher_application;

class TeacherPhotoResolver
{
    /**
     * Resolve the most up-to-date public photo URL for a teacher.
     *
     * Priority:
     * 1. Live Teacher profile photo (`teachers.profile_photo_path`) — updated by both Teacher App & Admin Dashboard.
     * 2. Teacher application photo (`teacher_applications.profile_photo_path`) — fallback only when live path is null/empty.
     * 3. Optional UI-Avatars fallback when `$useAvatarFallback` is true and no stored photo exists.
     */
    public static function resolve(
        ?Teacher $teacher,
        ?string $fallbackName = null,
        bool $useAvatarFallback = false,
        ?Teacher_application $application = null
    ): ?string {
        $resolvedApplication = $application ?? $teacher?->application;

        $liveRaw = self::extractRawPath($teacher, 'profile_photo_path');
        $appRaw = self::extractRawPath($resolvedApplication, 'profile_photo_path');

        $url = self::formatUrl($liveRaw) ?? self::formatUrl($appRaw);
        if ($url !== null) {
            return $url;
        }

        if ($useAvatarFallback) {
            $name = trim((string) $fallbackName) !== '' ? trim((string) $fallbackName) : 'معلم ورتل';

            return 'https://ui-avatars.com/api/?name='.urlencode($name).'&background=1a4d2e&color=fff&size=128';
        }

        return null;
    }

    /**
     * Format any stored profile photo path (relative, storage-prefixed, or full URL) into a clean public URL.
     */
    public static function formatUrl(?string $rawPath): ?string
    {
        if (! is_string($rawPath)) {
            return null;
        }

        $trimmed = trim($rawPath);
        if ($trimmed === '') {
            return null;
        }

        if (filter_var($trimmed, FILTER_VALIDATE_URL)) {
            return $trimmed;
        }

        $clean = ltrim(str_replace('\\', '/', $trimmed), '/');
        $clean = (string) preg_replace('#^(?:public/|storage/)+#i', '', $clean);

        if ($clean === '') {
            return null;
        }

        return asset('storage/'.$clean);
    }

    private static function extractRawPath(mixed $model, string $attribute): ?string
    {
        if ($model === null) {
            return null;
        }

        $value = method_exists($model, 'getRawOriginal')
            ? $model->getRawOriginal($attribute)
            : ($model->{$attribute} ?? null);

        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed !== '' ? $trimmed : null;
    }
}

