<?php

namespace App\Services\Agora;

use App\Models\Student;
use App\Models\Teacher;
use GdImage;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class RecordingCardGenerator
{
    public const CARD_WIDTH = 640;

    public const CARD_HEIGHT = 720;

    public const AVATAR_SIZE = 240;

    public const RING_THICKNESS = 4;

    public const STORAGE_DIRECTORY = 'recording-cards';

    public const DEFAULT_CARD_FILENAME = 'default_card.png';

    private const CACHE_VERSION = 'v1';

    /**
     * Distinct, calm executive palettes for Teacher, Student, and Default fallback cards.
     *
     * @var array<string, array{
     *     bg: array{0: int, 1: int, 2: int},
     *     glow: array{0: int, 1: int, 2: int},
     *     ring: array{0: int, 1: int, 2: int},
     *     fallback_bg: array{0: int, 1: int, 2: int},
     *     silhouette: array{0: int, 1: int, 2: int}
     * }>
     */
    private const PALETTES = [
        'teacher' => [
            'bg' => [15, 46, 40],           // #0F2E28 — Deep Wartil emerald
            'glow' => [27, 94, 75],         // #1B5E4B — Ambient emerald glow
            'ring' => [63, 168, 140],       // #3FA88C — Luminous subtle border ring
            'fallback_bg' => [23, 69, 58],  // #17453A — Centered fallback disc
            'silhouette' => [167, 215, 201], // #A7D7C9 — Crisp light silhouette
        ],
        'student' => [
            'bg' => [21, 34, 56],           // #152238 — Calm deep slate-navy
            'glow' => [43, 69, 112],        // #2B4570 — Ambient slate-navy glow
            'ring' => [92, 130, 186],       // #5C82BA — Luminous subtle border ring
            'fallback_bg' => [30, 49, 80],  // #1E3150 — Centered fallback disc
            'silhouette' => [180, 200, 232], // #B4C8E8 — Crisp light silhouette
        ],
        'default' => [
            'bg' => [11, 18, 30],           // #0B121E — Deep calm slate fallback
            'glow' => [31, 48, 71],         // #1F3047 — Ambient slate glow
            'ring' => [71, 98, 133],        // #476285 — Luminous subtle border ring
            'fallback_bg' => [21, 34, 52],  // #152234 — Centered fallback disc
            'silhouette' => [155, 177, 206], // #9BB1CE — Crisp light silhouette
        ],
    ];

    /**
     * Generate (or reuse cached) 640x720 PNG card for a Teacher participant.
     */
    public function generateForTeacher(
        int $teacherUserId,
        ?string $photoPath = null,
        ?string $fallbackPhotoPath = null
    ): string {
        $primaryLocal = $this->resolveLocalPhotoPath($photoPath);
        if ($primaryLocal !== null) {
            $resolvedLocal = $primaryLocal;
            $rawIdentifier = trim((string) $photoPath);
        } else {
            $resolvedLocal = $this->resolveLocalPhotoPath($fallbackPhotoPath);
            $rawIdentifier = $resolvedLocal !== null ? trim((string) $fallbackPhotoPath) : '';
        }

        return $this->generateRoleCard('teacher', $teacherUserId, $resolvedLocal, $rawIdentifier);
    }

    /**
     * Convenience wrapper resolving Teacher photo with exact TeacherPhotoResolver priority
     * (teachers.profile_photo_path -> teacher_applications.profile_photo_path).
     */
    public function generateForTeacherModel(?Teacher $teacher, int $teacherUserId): string
    {
        $liveRaw = $this->extractRawPhotoPath($teacher);
        $appRaw = $this->extractRawPhotoPath($teacher?->application);

        return $this->generateForTeacher($teacherUserId, $liveRaw, $appRaw);
    }

    /**
     * Generate (or reuse cached) 640x720 PNG card for a Student participant.
     */
    public function generateForStudent(int $studentUserId, ?string $photoPath = null): string
    {
        $resolvedLocal = $this->resolveLocalPhotoPath($photoPath);
        $rawIdentifier = $resolvedLocal !== null ? trim((string) $photoPath) : '';

        return $this->generateRoleCard('student', $studentUserId, $resolvedLocal, $rawIdentifier);
    }

    /**
     * Convenience wrapper resolving Student profile photo path.
     */
    public function generateForStudentModel(?Student $student, int $studentUserId): string
    {
        return $this->generateForStudent($studentUserId, $this->extractRawPhotoPath($student));
    }

    /**
     * Generate (or reuse cached) 640x720 PNG fallback card for defaultUserBackgroundImage.
     */
    public function generateDefaultCard(): string
    {
        $relativePath = self::STORAGE_DIRECTORY.'/'.self::DEFAULT_CARD_FILENAME;
        $disk = Storage::disk('public');

        if (! $this->isCachedFileValid($disk, $relativePath)) {
            $pngBinary = $this->renderCardPng('default', null);
            $disk->put($relativePath, $pngBinary);
        }

        return $this->toPublicHttpsUrl($relativePath);
    }

    /**
     * Resolve a raw stored photo path or same-origin URL safely into an existing local filesystem path.
     * Never makes remote HTTP calls to external URLs and rejects path traversal.
     */
    public function resolveLocalPhotoPath(?string $rawPath): ?string
    {
        if (! is_string($rawPath)) {
            return null;
        }

        $trimmed = trim($rawPath);
        if ($trimmed === '' || str_contains($trimmed, "\0")) {
            return null;
        }

        if (filter_var($trimmed, FILTER_VALIDATE_URL)) {
            $urlHost = strtolower((string) parse_url($trimmed, PHP_URL_HOST));
            $appHost = strtolower((string) parse_url((string) config('app.url', ''), PHP_URL_HOST));

            // Never fetch untrusted/remote URLs over HTTP
            if ($urlHost === '' || ($appHost !== '' && $urlHost !== $appHost && $urlHost !== 'wartil.com')) {
                return null;
            }

            $urlPath = (string) parse_url($trimmed, PHP_URL_PATH);
            if ($urlPath === '') {
                return null;
            }
            $trimmed = $urlPath;
        }

        $normalized = ltrim(str_replace('\\', '/', $trimmed), '/');
        if ($normalized === '' || str_contains($normalized, '..')) {
            return null;
        }

        // 1. Check Storage::disk('public') (supports both production storage/app/public & Storage::fake('public'))
        $storageRelative = (string) preg_replace('#^(?:public/|storage/)+#i', '', $normalized);
        if ($storageRelative !== '' && ! str_contains($storageRelative, '..')) {
            $disk = Storage::disk('public');
            if ($disk->exists($storageRelative)) {
                $candidate = $disk->path($storageRelative);
                if (is_file($candidate) && is_readable($candidate)) {
                    return $candidate;
                }
            }
        }

        // 2. Check directly inside public_path() with strict realpath containment
        $publicRoot = realpath(public_path());
        if ($publicRoot !== false) {
            $candidate = realpath(public_path($normalized));
            if (
                $candidate !== false
                && str_starts_with($candidate, $publicRoot.DIRECTORY_SEPARATOR)
                && is_file($candidate)
                && is_readable($candidate)
            ) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * Build a public HTTPS URL for a file stored on the public disk.
     * Agora Cloud Recording backgroundConfig requires HTTPS JPEG/PNG URLs.
     */
    public function toPublicHttpsUrl(string $relativePath): string
    {
        $cleanPath = ltrim(str_replace('\\', '/', $relativePath), '/');

        $baseUrl = trim((string) config('services.agora.cards_base_url', ''));
        if ($baseUrl === '') {
            $baseUrl = trim((string) config('app.url', ''));
        }

        $host = strtolower((string) parse_url($baseUrl, PHP_URL_HOST));
        if ($baseUrl === '' || (app()->environment('production') && in_array($host, ['', 'localhost', '127.0.0.1'], true))) {
            $baseUrl = 'https://wartil.com';
        }

        $baseUrl = rtrim($baseUrl, '/');
        if (preg_match('#^https?://#i', $baseUrl) !== 1) {
            $baseUrl = 'https://'.$baseUrl;
        } else {
            $baseUrl = (string) preg_replace('#^http://#i', 'https://', $baseUrl);
        }

        return $baseUrl.'/storage/'.$cleanPath;
    }

    private function generateRoleCard(
        string $role,
        int $userId,
        ?string $resolvedLocalPath,
        string $rawIdentifier
    ): string {
        $safeId = max(0, $userId);
        $hash = $this->computeCacheHash($role, $resolvedLocalPath, $rawIdentifier);
        $relativePath = self::STORAGE_DIRECTORY."/{$role}_{$safeId}_{$hash}.png";

        $disk = Storage::disk('public');

        if (! $this->isCachedFileValid($disk, $relativePath)) {
            $pngBinary = $this->renderCardPng($role, $resolvedLocalPath);
            $disk->put($relativePath, $pngBinary);
        }

        return $this->toPublicHttpsUrl($relativePath);
    }

    private function computeCacheHash(string $role, ?string $resolvedLocalPath, string $rawIdentifier): string
    {
        if ($resolvedLocalPath === null) {
            return substr(sha1(self::CACHE_VERSION."|{$role}|none"), 0, 12);
        }

        $mtime = @filemtime($resolvedLocalPath) ?: 0;
        $size = @filesize($resolvedLocalPath) ?: 0;
        $fingerprint = self::CACHE_VERSION."|{$role}|{$rawIdentifier}|{$mtime}|{$size}";

        return substr(sha1($fingerprint), 0, 12);
    }

    private function isCachedFileValid($disk, string $relativePath): bool
    {
        if (! $disk->exists($relativePath)) {
            return false;
        }

        try {
            return (int) $disk->size($relativePath) > 0;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Render the 640x720 PNG binary with calm palette, subtle concentric glow,
     * and anti-aliased 240x240 circular avatar (or fallback silhouette) with a 4px luminous ring.
     */
    private function renderCardPng(string $role, ?string $localPhotoPath): string
    {
        if (! extension_loaded('gd')) {
            throw new RuntimeException('PHP GD extension is required to render Agora recording cards.');
        }

        $palette = self::PALETTES[$role] ?? self::PALETTES['default'];

        $canvas = imagecreatetruecolor(self::CARD_WIDTH, self::CARD_HEIGHT);
        if (! $canvas instanceof GdImage) {
            throw new RuntimeException('Failed to allocate GD canvas for Agora recording card.');
        }

        imagealphablending($canvas, true);
        imagesavealpha($canvas, false);

        // 1. Fill full 640x720 background with calm role-specific color
        [$bgR, $bgG, $bgB] = $palette['bg'];
        $bgColor = imagecolorallocate($canvas, $bgR, $bgG, $bgB);
        imagefilledrectangle($canvas, 0, 0, self::CARD_WIDTH - 1, self::CARD_HEIGHT - 1, $bgColor);

        // 2. Subtle concentric ambient glow / accent rings strictly centered (corners remain pure bg)
        $cxInt = (int) (self::CARD_WIDTH / 2);
        $cyInt = (int) (self::CARD_HEIGHT / 2);
        [$glowR, $glowG, $glowB] = $palette['glow'];

        $outerGlow = imagecolorallocatealpha($canvas, $glowR, $glowG, $glowB, 114);
        $midGlow = imagecolorallocatealpha($canvas, $glowR, $glowG, $glowB, 102);
        $accentHalo = imagecolorallocatealpha($canvas, $glowR, $glowG, $glowB, 86);

        imagefilledellipse($canvas, $cxInt, $cyInt, 410, 410, $outerGlow);
        imagefilledellipse($canvas, $cxInt, $cyInt, 330, 330, $midGlow);
        imagefilledellipse($canvas, $cxInt, $cyInt, 274, 274, $accentHalo);

        // 3. Prepare 240x240 avatar surface (decoded photo OR supersampled fallback silhouette)
        $avatarSquare = $localPhotoPath !== null
            ? $this->buildPhotoSquare($localPhotoPath, $palette['fallback_bg'])
            : null;

        if (! $avatarSquare instanceof GdImage) {
            $avatarSquare = $this->buildFallbackSilhouetteSquare($palette['fallback_bg'], $palette['silhouette']);
        }

        // 4. Composite anti-aliased circular avatar + crisp 4px luminous ring onto center of canvas
        $this->compositeCircularAvatarWithRing($canvas, $avatarSquare, $palette['ring']);

        unset($avatarSquare);

        ob_start();
        $encoded = imagepng($canvas, null, 6);
        $pngBinary = ob_get_clean();
        unset($canvas);

        if (! $encoded || ! is_string($pngBinary) || $pngBinary === '') {
            throw new RuntimeException('Failed to encode Agora recording card PNG.');
        }

        return $pngBinary;
    }

    /**
     * Load a local JPG/PNG/WebP/GIF/BMP photo, center-crop to square, and resample smoothly to 240x240.
     * Returns null safely if the file is missing, unsupported, or corrupt.
     *
     * @param  array{0: int, 1: int, 2: int}  $underlayRgb
     */
    private function buildPhotoSquare(string $localPath, array $underlayRgb): ?GdImage
    {
        $info = @getimagesize($localPath);
        if (! is_array($info) || empty($info[0]) || empty($info[1]) || empty($info[2])) {
            return null;
        }

        $imageType = (int) $info[2];
        $source = match ($imageType) {
            IMAGETYPE_JPEG => function_exists('imagecreatefromjpeg') ? @imagecreatefromjpeg($localPath) : false,
            IMAGETYPE_PNG => function_exists('imagecreatefrompng') ? @imagecreatefrompng($localPath) : false,
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($localPath) : false,
            IMAGETYPE_GIF => function_exists('imagecreatefromgif') ? @imagecreatefromgif($localPath) : false,
            IMAGETYPE_BMP => function_exists('imagecreatefrombmp') ? @imagecreatefrombmp($localPath) : false,
            default => false,
        };

        if (! $source instanceof GdImage) {
            return null;
        }

        if ($imageType === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $source = $this->applyJpegExifOrientation($source, $localPath);
        }

        $srcW = imagesx($source);
        $srcH = imagesy($source);
        if ($srcW <= 0 || $srcH <= 0) {
            unset($source);

            return null;
        }

        $side = min($srcW, $srcH);
        $srcX = (int) floor(($srcW - $side) / 2);
        $srcY = (int) floor(($srcH - $side) / 2);

        $square = imagecreatetruecolor(self::AVATAR_SIZE, self::AVATAR_SIZE);
        if (! $square instanceof GdImage) {
            unset($source);

            return null;
        }

        imagealphablending($square, true);
        imagesavealpha($square, false);

        // Fill underlay so transparent PNG avatars blend naturally into the card disc
        $underlay = imagecolorallocate($square, $underlayRgb[0], $underlayRgb[1], $underlayRgb[2]);
        imagefilledrectangle($square, 0, 0, self::AVATAR_SIZE - 1, self::AVATAR_SIZE - 1, $underlay);

        imagecopyresampled(
            $square,
            $source,
            0,
            0,
            $srcX,
            $srcY,
            self::AVATAR_SIZE,
            self::AVATAR_SIZE,
            $side,
            $side
        );

        unset($source);

        return $square;
    }

    /**
     * Render a 2x-supersampled geometric user silhouette on a 240x240 surface for crisp anti-aliased fallback.
     *
     * @param  array{0: int, 1: int, 2: int}  $bgRgb
     * @param  array{0: int, 1: int, 2: int}  $silhouetteRgb
     */
    private function buildFallbackSilhouetteSquare(array $bgRgb, array $silhouetteRgb): GdImage
    {
        $scale = 2;
        $hiSize = self::AVATAR_SIZE * $scale; // 480x480

        $hi = imagecreatetruecolor($hiSize, $hiSize);
        imagealphablending($hi, true);

        $bgColor = imagecolorallocate($hi, $bgRgb[0], $bgRgb[1], $bgRgb[2]);
        $fgColor = imagecolorallocate($hi, $silhouetteRgb[0], $silhouetteRgb[1], $silhouetteRgb[2]);

        imagefilledrectangle($hi, 0, 0, $hiSize - 1, $hiSize - 1, $bgColor);

        // Centered minimalist user silhouette (head + rounded shoulders)
        $centerX = (int) ($hiSize / 2);
        imagefilledellipse($hi, $centerX, (int) round($hiSize * 0.375), (int) round($hiSize * 0.30), (int) round($hiSize * 0.30), $fgColor);
        imagefilledellipse($hi, $centerX, (int) round($hiSize * 0.86), (int) round($hiSize * 0.65), (int) round($hiSize * 0.48), $fgColor);

        $square = imagecreatetruecolor(self::AVATAR_SIZE, self::AVATAR_SIZE);
        imagealphablending($square, true);
        imagecopyresampled($square, $hi, 0, 0, 0, 0, self::AVATAR_SIZE, self::AVATAR_SIZE, $hiSize, $hiSize);

        unset($hi);

        return $square;
    }

    /**
     * Composite the 240x240 square avatar into a centered anti-aliased circle framed by a 4px luminous ring.
     *
     * @param  array{0: int, 1: int, 2: int}  $ringRgb
     */
    private function compositeCircularAvatarWithRing(GdImage $canvas, GdImage $avatarSquare, array $ringRgb): void
    {
        $cx = (self::CARD_WIDTH - 1) / 2.0;    // 319.5
        $cy = (self::CARD_HEIGHT - 1) / 2.0;   // 359.5
        $avatarRadius = self::AVATAR_SIZE / 2.0; // 120.0
        $ringOuterRadius = $avatarRadius + self::RING_THICKNESS; // 124.0

        $innerAaStart = $avatarRadius - 0.8;
        $innerAaEnd = $avatarRadius + 0.4;
        $outerAaStart = $ringOuterRadius - 0.4;
        $outerAaEnd = $ringOuterRadius + 1.0;

        $avatarOffsetX = (int) ((self::CARD_WIDTH - self::AVATAR_SIZE) / 2);  // 200
        $avatarOffsetY = (int) ((self::CARD_HEIGHT - self::AVATAR_SIZE) / 2); // 240

        $minX = max(0, (int) floor($cx - $outerAaEnd - 1));
        $maxX = min(self::CARD_WIDTH - 1, (int) ceil($cx + $outerAaEnd + 1));
        $minY = max(0, (int) floor($cy - $outerAaEnd - 1));
        $maxY = min(self::CARD_HEIGHT - 1, (int) ceil($cy + $outerAaEnd + 1));

        [$ringR, $ringG, $ringB] = $ringRgb;
        $ringColorInt = ($ringR << 16) | ($ringG << 8) | $ringB;

        for ($y = $minY; $y <= $maxY; $y++) {
            $dy = $y - $cy;
            $dySq = $dy * $dy;

            for ($x = $minX; $x <= $maxX; $x++) {
                $dx = $x - $cx;
                $dist = sqrt(($dx * $dx) + $dySq);

                if ($dist > $outerAaEnd) {
                    continue;
                }

                if ($dist <= $innerAaStart) {
                    $ax = max(0, min(self::AVATAR_SIZE - 1, $x - $avatarOffsetX));
                    $ay = max(0, min(self::AVATAR_SIZE - 1, $y - $avatarOffsetY));
                    imagesetpixel($canvas, $x, $y, imagecolorat($avatarSquare, $ax, $ay));

                    continue;
                }

                if ($dist <= $innerAaEnd) {
                    $t = ($dist - $innerAaStart) / ($innerAaEnd - $innerAaStart);
                    $ax = max(0, min(self::AVATAR_SIZE - 1, $x - $avatarOffsetX));
                    $ay = max(0, min(self::AVATAR_SIZE - 1, $y - $avatarOffsetY));
                    $srcRgb = imagecolorat($avatarSquare, $ax, $ay);
                    imagesetpixel($canvas, $x, $y, $this->blendRgbInt($srcRgb, $ringColorInt, $t));

                    continue;
                }

                if ($dist <= $outerAaStart) {
                    imagesetpixel($canvas, $x, $y, $ringColorInt);

                    continue;
                }

                $t = ($dist - $outerAaStart) / ($outerAaEnd - $outerAaStart);
                $bgRgbInt = imagecolorat($canvas, $x, $y);
                imagesetpixel($canvas, $x, $y, $this->blendRgbInt($ringColorInt, $bgRgbInt, $t));
            }
        }
    }

    private function blendRgbInt(int $fromRgb, int $toRgb, float $t): int
    {
        $clamped = max(0.0, min(1.0, $t));
        $inv = 1.0 - $clamped;

        $r = (int) round((($fromRgb >> 16) & 0xFF) * $inv + (($toRgb >> 16) & 0xFF) * $clamped);
        $g = (int) round((($fromRgb >> 8) & 0xFF) * $inv + (($toRgb >> 8) & 0xFF) * $clamped);
        $b = (int) round(($fromRgb & 0xFF) * $inv + ($toRgb & 0xFF) * $clamped);

        return ($r << 16) | ($g << 8) | $b;
    }

    private function applyJpegExifOrientation(GdImage $image, string $localPath): GdImage
    {
        try {
            $exif = @exif_read_data($localPath);
            $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;

            $angle = match ($orientation) {
                3 => 180,
                6 => -90,
                8 => 90,
                default => 0,
            };

            if ($angle !== 0) {
                $rotated = @imagerotate($image, $angle, 0);
                if ($rotated instanceof GdImage) {
                    unset($image);

                    return $rotated;
                }
            }
        } catch (\Throwable) {
            // Ignore malformed EXIF headers
        }

        return $image;
    }

    private function extractRawPhotoPath(mixed $model): ?string
    {
        if ($model === null) {
            return null;
        }

        $value = method_exists($model, 'getRawOriginal')
            ? $model->getRawOriginal('profile_photo_path')
            : ($model->profile_photo_path ?? null);

        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed !== '' ? $trimmed : null;
    }
}
