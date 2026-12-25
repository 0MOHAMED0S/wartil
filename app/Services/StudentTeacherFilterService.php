<?php

namespace App\Services;

use App\Models\Country;
use App\Models\Track;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class StudentTeacherFilterService
{
    public const MAX_PER_PAGE = 50;

    /**
     * Bidirectional ISO-2 -> aliases map for matching teacher_applications.origin_country
     * regardless of whether the DB or query stores ISO code, English name, or Arabic name.
     *
     * @var array<string, list<string>>
     */
    private const COUNTRY_ALIASES = [
        'EG' => ['eg', 'egy', 'egypt', 'مصر', 'جمهورية مصر العربية'],
        'SA' => ['sa', 'sau', 'ksa', 'saudi arabia', 'saudi', 'السعودية', 'السعوديه', 'المملكة العربية السعودية'],
        'SY' => ['sy', 'syr', 'syria', 'سوريا', 'سورية', 'سوريه'],
        'MA' => ['ma', 'mar', 'morocco', 'المغرب'],
        'JO' => ['jo', 'jor', 'jordan', 'الأردن', 'الاردن'],
        'AE' => ['ae', 'are', 'uae', 'united arab emirates', 'الإمارات', 'الامارات'],
        'KW' => ['kw', 'kwt', 'kuwait', 'الكويت'],
        'QA' => ['qa', 'qat', 'qatar', 'قطر'],
        'BH' => ['bh', 'bhr', 'bahrain', 'البحرين'],
        'OM' => ['om', 'omn', 'oman', 'عمان', 'عُمان'],
        'DZ' => ['dz', 'dza', 'algeria', 'الجزائر', 'الجزایر'],
        'TN' => ['tn', 'tun', 'tunisia', 'تونس'],
        'PS' => ['ps', 'pse', 'palestine', 'فلسطين'],
        'IQ' => ['iq', 'irq', 'iraq', 'العراق'],
        'LB' => ['lb', 'lbn', 'lebanon', 'لبنان'],
        'LY' => ['ly', 'lby', 'libya', 'ليبيا'],
        'SD' => ['sd', 'sdn', 'sudan', 'السودان'],
        'YE' => ['ye', 'yem', 'yemen', 'اليمن'],
        'MR' => ['mr', 'mrt', 'mauritania', 'موريتانيا'],
        'SO' => ['so', 'som', 'somalia', 'الصومال'],
        'TR' => ['tr', 'tur', 'turkey', 'turkiye', 'تركيا'],
        'MY' => ['my', 'mys', 'malaysia', 'ماليزيا'],
        'ID' => ['id', 'idn', 'indonesia', 'إندونيسيا', 'اندونيسيا'],
        'PK' => ['pk', 'pak', 'pakistan', 'باكستان'],
        'US' => ['us', 'usa', 'united states', 'الولايات المتحدة', 'أمريكا', 'امريكا'],
        'GB' => ['gb', 'uk', 'united kingdom', 'المملكة المتحدة', 'بريطانيا'],
        'CA' => ['ca', 'can', 'canada', 'كندا'],
        'DE' => ['de', 'deu', 'germany', 'ألمانيا', 'المانيا'],
        'FR' => ['fr', 'fra', 'france', 'فرنسا'],
        'AU' => ['au', 'aus', 'australia', 'أستراليا', 'استراليا'],
    ];

    /**
     * Canonical language keys & multilingual synonyms matching teacher_applications.languages JSON.
     *
     * @var array<string, list<string>>
     */
    private const LANGUAGE_ALIASES = [
        'arabic' => ['arabic', 'ar', 'العربية', 'العربيه', 'عربي', 'عربية', 'عربيه'],
        'english' => ['english', 'en', 'الإنجليزية', 'الانجليزية', 'الانجليزيه', 'إنجليزي', 'انجليزي', 'إنجليزية', 'انجليزية'],
        'french' => ['french', 'fr', 'الفرنسية', 'الفرنسيه', 'فرنسي', 'فرنسية', 'فرنسيه'],
        'urdu' => ['urdu', 'ur', 'الأردية', 'الاردية', 'الارديه', 'أردو', 'اردو'],
        'indonesian' => ['indonesian', 'id', 'الإندونيسية', 'الاندونيسية', 'الاندونيسيه', 'إندونيسي', 'اندونيسي'],
        'turkish' => ['turkish', 'tr', 'التركية', 'التركيه', 'تركي', 'تركية'],
        'spanish' => ['spanish', 'es', 'الإسبانية', 'الاسبانية', 'الاسبانيه', 'إسباني', 'اسباني'],
        'german' => ['german', 'de', 'الألمانية', 'الالمانية', 'الالمانيه', 'ألماني', 'الماني'],
    ];

    /**
     * Common Quranic riwaya (narration) synonyms so both Arabic and English inputs match ijazas_text.
     *
     * @var array<string, list<string>>
     */
    private const RIWAYA_SYNONYMS = [
        'حفص' => ['حفص', 'hafs'],
        'ورش' => ['ورش', 'warsh'],
        'قالون' => ['قالون', 'qaloon', 'qalun'],
        'شعبه' => ['شعبه', 'شعبة', 'shubah', 'shuba'],
        'الدوري' => ['الدوري', 'دوري', 'duri', 'alduri'],
        'السوسي' => ['السوسي', 'سوسي', 'susi', 'alsusi'],
        'خلف' => ['خلف', 'khalaf'],
        'ابن كثير' => ['ابن كثير', 'ibn kathir'],
        'القراءات العشر' => ['القراءات العشر', 'العشر', 'ten qiraat'],
    ];

    /**
     * Safely resolve and clamp per_page (1..50), preserving the endpoint default when omitted/invalid.
     */
    public function resolvePerPage(Request $request, int $default = 10, int $max = self::MAX_PER_PAGE): int
    {
        $raw = $request->query('per_page');
        if ($raw === null || $raw === '' || ! is_numeric($raw)) {
            return $default;
        }

        $parsed = (int) $raw;
        if ($parsed < 1) {
            return $default;
        }

        return min($max, $parsed);
    }

    /**
     * Apply automatic student reading_track matching with explicit specialty_id / track override.
     *
     * Priority: specialty_id query -> track query -> authenticated student's reading_track.
     * - Explicit "all" bypasses track filtering.
     * - Null, empty, or unresolvable student reading_track gracefully skips filtering (zero empty-screen regressions).
     */
    public function applyTrackFilter(Builder $query, Request $request, $student): void
    {
        $explicitSpecialty = $this->trimmedQuery($request, 'specialty_id');
        $explicitTrack = $this->trimmedQuery($request, 'track');

        $isExplicit = $explicitSpecialty !== null || $explicitTrack !== null;
        $rawValue = $explicitSpecialty ?? $explicitTrack;

        if (! $isExplicit) {
            $studentTrack = trim((string) ($student->reading_track ?? ''));
            $rawValue = $studentTrack !== '' ? $studentTrack : null;
        }

        if ($rawValue === null) {
            return;
        }

        $lowerRaw = mb_strtolower($rawValue, 'UTF-8');
        if (in_array($lowerRaw, ['all', 'الكل', 'جميع المسارات'], true)) {
            return;
        }

        if (! $isExplicit && in_array($lowerRaw, ['none', 'null', 'غير محدد'], true)) {
            return;
        }

        if (ctype_digit($rawValue)) {
            $trackId = (int) $rawValue;
            if ($trackId <= 0) {
                if ($isExplicit) {
                    $query->whereRaw('1 = 0');
                }

                return;
            }

            if (! $isExplicit) {
                if (! Schema::hasTable('tracks') || ! Track::query()->where('id', $trackId)->exists()) {
                    return;
                }
            }

            $query->whereHas('tracks', function ($trackQuery) use ($trackId) {
                $trackQuery->where('tracks.id', $trackId);
            });

            return;
        }

        $resolvedTrackId = $this->resolveTrackIdByName($rawValue);

        if ($resolvedTrackId !== null) {
            $query->whereHas('tracks', function ($trackQuery) use ($resolvedTrackId) {
                $trackQuery->where('tracks.id', $resolvedTrackId);
            });

            return;
        }

        // Unresolvable explicit override returns empty result set; unresolvable legacy student profile skips gracefully
        if ($isExplicit) {
            $query->whereRaw('1 = 0');
        }
    }

    /**
     * Apply all server-side filters (track, status, search, nationality, language, riwaya, rating)
     * directly in SQL BEFORE paginate().
     */
    public function applyFilters(Builder $query, Request $request, $student): void
    {
        $this->applyTrackFilter($query, $request, $student);
        $this->applyAttributeFilters($query, $request);
    }

    /**
     * Apply non-track attribute filters (status, search, nationality, language, riwaya, rating)
     * directly in SQL BEFORE paginate(). Used on path-scoped track endpoints where `{trackId}`
     * must not be overridden by `specialty_id` / `track` query parameters.
     */
    public function applyAttributeFilters(Builder $query, Request $request): void
    {
        $this->applyStatusFilter($query, $request);
        $this->applySearchFilter($query, $request);
        $this->applyNationalityFilter($query, $request);
        $this->applyLanguageFilter($query, $request);
        $this->applyRiwayaFilter($query, $request);
        $this->applyRatingFilter($query, $request);
    }

    /**
     * Apply deterministic SQL-level online-first + quality ordering BEFORE paginate().
     *
     * Order:
     * 1. is_online DESC (online teachers always first)
     * 2. avg(ratings.rating) DESC
     * 3. count(ratings.id) DESC
     * 4. experience_years DESC
     * 5. teacher_applications.id DESC
     */
    public function applyOnlineFirstOrdering(Builder $query): void
    {
        $query->select('teacher_applications.*')
            ->selectRaw(
                'COALESCE((SELECT MAX(CASE WHEN t.is_online = 1 THEN 1 ELSE 0 END) '
                .'FROM teachers t '
                .'WHERE t.teacher_application_id = teacher_applications.id AND t.deleted_at IS NULL), 0) as computed_is_online'
            )
            ->selectRaw(
                'COALESCE((SELECT AVG(r.rating) '
                .'FROM ratings r '
                .'INNER JOIN teachers t ON t.id = r.teacher_id '
                .'WHERE t.teacher_application_id = teacher_applications.id AND t.deleted_at IS NULL), 0) as computed_avg_rating'
            )
            ->selectRaw(
                'COALESCE((SELECT COUNT(r.id) '
                .'FROM ratings r '
                .'INNER JOIN teachers t ON t.id = r.teacher_id '
                .'WHERE t.teacher_application_id = teacher_applications.id AND t.deleted_at IS NULL), 0) as computed_reviews_count'
            )
            ->orderByDesc('computed_is_online')
            ->orderByDesc('computed_avg_rating')
            ->orderByDesc('computed_reviews_count')
            ->orderByDesc('teacher_applications.experience_years')
            ->orderByDesc('teacher_applications.id');
    }

    private function applyStatusFilter(Builder $query, Request $request): void
    {
        $status = $this->trimmedQuery($request, 'status');
        if ($status === null) {
            return;
        }

        $normalized = strtolower($status);
        if ($normalized === 'online') {
            $query->whereHas('profile', function ($profileQuery) {
                $profileQuery->where('is_online', true);
            });
        } elseif ($normalized === 'offline') {
            $query->whereHas('profile', function ($profileQuery) {
                $profileQuery->where('is_online', false);
            });
        }
    }

    private function applySearchFilter(Builder $query, Request $request): void
    {
        $search = $this->trimmedQuery($request, 'search');
        if ($search === null) {
            return;
        }

        $normalized = $this->normalizeArabic($search);
        if ($normalized === '') {
            return;
        }

        $pattern = '%'.$this->escapeLike($normalized).'%';
        $appNameExpr = $this->sqlNormalizeArabicExpr('teacher_applications.full_name');
        $userNameExpr = $this->sqlNormalizeArabicExpr('users.name');

        $query->where(function (Builder $q) use ($appNameExpr, $userNameExpr, $pattern) {
            $q->whereRaw("{$appNameExpr} LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereHas('profile.user', function ($userQuery) use ($userNameExpr, $pattern) {
                    $userQuery->whereRaw("{$userNameExpr} LIKE ? ESCAPE '!'", [$pattern]);
                });
        });
    }

    private function applyNationalityFilter(Builder $query, Request $request): void
    {
        $nationality = $this->trimmedQuery($request, 'nationality');
        if ($nationality === null) {
            return;
        }

        $lower = mb_strtolower($nationality, 'UTF-8');
        if (in_array($lower, ['all', 'الكل'], true)) {
            return;
        }

        $candidates = $this->resolveNationalityCandidates($nationality);
        $placeholders = implode(', ', array_fill(0, count($candidates), '?'));

        $query->whereRaw(
            "LOWER(TRIM(COALESCE(teacher_applications.origin_country, ''))) IN ({$placeholders})",
            $candidates
        );
    }

    private function applyLanguageFilter(Builder $query, Request $request): void
    {
        $language = $this->trimmedQuery($request, 'language');
        if ($language === null) {
            return;
        }

        $lower = mb_strtolower($language, 'UTF-8');
        if (in_array($lower, ['all', 'الكل'], true)) {
            return;
        }

        $candidates = $this->resolveLanguageCandidates($language);

        if ($this->isSqlite()) {
            $placeholders = implode(', ', array_fill(0, count($candidates), '?'));
            $query->where(function (Builder $q) use ($candidates, $placeholders) {
                $q->whereRaw(
                    "EXISTS (SELECT 1 FROM json_each(CASE WHEN json_valid(teacher_applications.languages) THEN teacher_applications.languages ELSE '[]' END) je WHERE LOWER(TRIM(CAST(je.value AS TEXT))) IN ({$placeholders}))",
                    $candidates
                )->orWhere(function (Builder $fallback) use ($candidates) {
                    $fallback->whereNotNull('teacher_applications.languages')
                        ->whereRaw('NOT json_valid(teacher_applications.languages)')
                        ->where(function (Builder $likeGroup) use ($candidates) {
                            foreach ($candidates as $alias) {
                                $likeGroup->orWhereRaw(
                                    "LOWER(teacher_applications.languages) LIKE ? ESCAPE '!'",
                                    ['%'.$this->escapeLike($alias).'%']
                                );
                            }
                        });
                });
            });

            return;
        }

        // MySQL 5.7 / MySQL 8.0 / MariaDB 10.x compatible JSON + plain-string fallback
        $query->where(function (Builder $q) use ($candidates) {
            foreach ($candidates as $alias) {
                $quotedUtf8 = '%"'.$this->escapeLike($alias).'"%';
                $q->orWhereRaw(
                    "LOWER(CAST(COALESCE(teacher_applications.languages, '[]') AS CHAR)) LIKE ? ESCAPE '!'",
                    [$quotedUtf8]
                );

                // Also match Unicode-escaped JSON strings (e.g. "\u0627...") when stored without JSON_UNESCAPED_UNICODE
                $encoded = json_encode($alias);
                if (is_string($encoded)) {
                    $innerEscaped = strtolower(trim($encoded, '"'));
                    if ($innerEscaped !== $alias) {
                        $quotedEscaped = '%"'.$this->escapeLike($innerEscaped).'"%';
                        $q->orWhereRaw(
                            "LOWER(CAST(COALESCE(teacher_applications.languages, '[]') AS CHAR)) LIKE ? ESCAPE '!'",
                            [$quotedEscaped]
                        );
                    }
                }
            }

            // Fallback for any legacy non-JSON comma-separated strings
            $q->orWhere(function (Builder $fallback) use ($candidates) {
                $fallback->whereNotNull('teacher_applications.languages')
                    ->whereRaw('NOT JSON_VALID(teacher_applications.languages)')
                    ->where(function (Builder $likeGroup) use ($candidates) {
                        foreach ($candidates as $alias) {
                            $likeGroup->orWhereRaw(
                                "LOWER(CAST(teacher_applications.languages AS CHAR)) LIKE ? ESCAPE '!'",
                                ['%'.$this->escapeLike($alias).'%']
                            );
                        }
                    });
            });
        });
    }

    private function applyRiwayaFilter(Builder $query, Request $request): void
    {
        $riwaya = $this->trimmedQuery($request, 'riwaya');
        if ($riwaya === null) {
            return;
        }

        $lower = mb_strtolower($riwaya, 'UTF-8');
        if (in_array($lower, ['all', 'الكل'], true)) {
            return;
        }

        $terms = $this->resolveRiwayaTerms($riwaya);
        if ($terms === []) {
            return;
        }

        $ijazasExpr = $this->sqlNormalizeArabicExpr("COALESCE(teacher_applications.ijazas_text, '')");
        $qualExpr = $this->sqlNormalizeArabicExpr("COALESCE(teacher_applications.qualification, '')");

        $query->where(function (Builder $q) use ($terms, $ijazasExpr, $qualExpr) {
            foreach ($terms as $term) {
                $pattern = '%'.$this->escapeLike($term).'%';
                $q->orWhereRaw("{$ijazasExpr} LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("{$qualExpr} LIKE ? ESCAPE '!'", [$pattern]);
            }
        });
    }

    private function applyRatingFilter(Builder $query, Request $request): void
    {
        $rawRating = $this->trimmedQuery($request, 'rating');
        if ($rawRating === null || ! is_numeric($rawRating)) {
            return;
        }

        $minRating = (float) $rawRating;
        if ($minRating <= 0) {
            return;
        }

        $thresholdExpr = $this->isSqlite() ? 'CAST(? AS REAL)' : 'CAST(? AS DECIMAL(5,2))';

        $query->whereRaw(
            'COALESCE((SELECT AVG(r.rating) '
            .'FROM ratings r '
            .'INNER JOIN teachers t ON t.id = r.teacher_id '
            ."WHERE t.teacher_application_id = teacher_applications.id AND t.deleted_at IS NULL), 0) >= {$thresholdExpr}",
            [$minRating]
        );
    }

    private function resolveTrackIdByName(string $rawName): ?int
    {
        if (! Schema::hasTable('tracks')) {
            return null;
        }

        $needle = $this->normalizeArabic($rawName);
        if ($needle === '') {
            return null;
        }

        $needleNoPrefix = $this->stripTrackPrefix($needle);
        $tracks = Track::query()->get(['id', 'name']);

        // 1. Exact normalized match
        foreach ($tracks as $track) {
            $normalizedTrack = $this->normalizeArabic((string) $track->name);
            if ($normalizedTrack === $needle) {
                return (int) $track->id;
            }
        }

        // 2. Exact normalized match ignoring leading "مسار " prefix
        foreach ($tracks as $track) {
            $trackNoPrefix = $this->stripTrackPrefix($this->normalizeArabic((string) $track->name));
            if ($trackNoPrefix !== '' && $trackNoPrefix === $needleNoPrefix) {
                return (int) $track->id;
            }
        }

        // 3. Safe substring fallback for meaningful inputs (>= 3 chars)
        if (mb_strlen($needleNoPrefix, 'UTF-8') >= 3) {
            $bestId = null;
            $bestLength = PHP_INT_MAX;

            foreach ($tracks as $track) {
                $normalizedTrack = $this->normalizeArabic((string) $track->name);
                if (str_contains($normalizedTrack, $needleNoPrefix) || str_contains($needleNoPrefix, $this->stripTrackPrefix($normalizedTrack))) {
                    $len = mb_strlen($normalizedTrack, 'UTF-8');
                    if ($len < $bestLength) {
                        $bestLength = $len;
                        $bestId = (int) $track->id;
                    }
                }
            }

            if ($bestId !== null) {
                return $bestId;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private function resolveNationalityCandidates(string $raw): array
    {
        $lower = mb_strtolower(trim($raw), 'UTF-8');
        $normalizedArabic = $this->normalizeArabic($raw);
        $candidates = [$lower];

        foreach (self::COUNTRY_ALIASES as $iso => $aliases) {
            $normalizedAliases = array_map(fn ($a) => $this->normalizeArabic($a), $aliases);
            if (
                in_array($lower, $aliases, true)
                || in_array($normalizedArabic, $normalizedAliases, true)
                || strtolower($iso) === $lower
            ) {
                $candidates = array_merge($candidates, $aliases);
                break;
            }
        }

        // Also resolve from countries table if present (covers any custom country rows in production)
        try {
            if (Schema::hasTable('countries')) {
                $country = Country::query()
                    ->whereRaw('LOWER(TRIM(code)) = ?', [$lower])
                    ->orWhereRaw('LOWER(TRIM(name)) = ?', [$lower])
                    ->first(['code', 'name']);

                if ($country) {
                    if (! empty($country->code)) {
                        $candidates[] = mb_strtolower(trim((string) $country->code), 'UTF-8');
                    }
                    if (! empty($country->name)) {
                        $candidates[] = mb_strtolower(trim((string) $country->name), 'UTF-8');
                    }
                }
            }
        } catch (\Throwable) {
            // Non-blocking fallback
        }

        return array_values(array_unique(array_filter($candidates, fn ($v) => $v !== '')));
    }

    /**
     * @return list<string>
     */
    private function resolveLanguageCandidates(string $raw): array
    {
        $lower = mb_strtolower(trim($raw), 'UTF-8');
        $normalizedArabic = $this->normalizeArabic($raw);
        $candidates = [$lower];

        foreach (self::LANGUAGE_ALIASES as $aliases) {
            $normalizedAliases = array_map(fn ($a) => $this->normalizeArabic($a), $aliases);
            if (in_array($lower, $aliases, true) || in_array($normalizedArabic, $normalizedAliases, true)) {
                $candidates = array_merge($candidates, $aliases);
                break;
            }
        }

        return array_values(array_unique(array_filter($candidates, fn ($v) => $v !== '')));
    }

    /**
     * @return list<string>
     */
    private function resolveRiwayaTerms(string $raw): array
    {
        $normalized = $this->normalizeArabic($raw);
        if ($normalized === '') {
            return [];
        }

        $terms = [$normalized];

        foreach (self::RIWAYA_SYNONYMS as $synonyms) {
            $normalizedSynonyms = array_map(fn ($s) => $this->normalizeArabic($s), $synonyms);
            if (in_array($normalized, $normalizedSynonyms, true)) {
                $terms = array_merge($terms, $normalizedSynonyms);
                break;
            }
        }

        return array_values(array_unique(array_filter($terms, fn ($v) => $v !== '')));
    }

    private function trimmedQuery(Request $request, string $key): ?string
    {
        $val = $request->query($key);
        if (! is_scalar($val)) {
            return null;
        }

        $trimmed = trim((string) $val);

        return $trimmed !== '' ? $trimmed : null;
    }

    private function normalizeArabic(string $value): string
    {
        $value = mb_strtolower(trim($value), 'UTF-8');
        // Strip Arabic tashkeel (diacritics) and tatweel
        $value = (string) preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $value);
        // Normalize Alef, Ta Marbuta, and Alif Maqsura
        $value = str_replace(['أ', 'إ', 'آ', 'ة', 'ى'], ['ا', 'ا', 'ا', 'ه', 'ي'], $value);
        // Collapse repeated spaces
        $value = (string) preg_replace('/\s+/u', ' ', $value);

        return trim($value);
    }

    private function stripTrackPrefix(string $normalizedTrack): string
    {
        return trim((string) preg_replace('/^مسار\s+/u', '', $normalizedTrack));
    }

    private function sqlNormalizeArabicExpr(string $columnExpr): string
    {
        return "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(LOWER({$columnExpr}), 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا'), 'ة', 'ه'), 'ى', 'ي')";
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value);
    }

    private function isSqlite(): bool
    {
        return DB::connection()->getDriverName() === 'sqlite';
    }
}
