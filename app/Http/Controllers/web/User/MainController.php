<?php

namespace App\Http\Controllers\web\User;

use App\Http\Controllers\Controller;
use App\Models\Ad;
use App\Models\ContactSetting;
use App\Models\Package;
use App\Models\Teacher;
use App\Models\Track;
use App\Services\PricingEngineService;
use Illuminate\Support\Collection;

class MainController extends Controller
{
    public function index(PricingEngineService $pricingService)
    {
        $contact = ContactSetting::first();
        $contactInfo = $this->normalizeContactInfo($contact);

        $packages = $this->resolvePackages($pricingService);
        $teachers = $this->resolveTeachers();
        $ads = $this->resolveAds();
        $tracks = Track::query()
            ->where('status', 'active')
            ->withCount('teachers')
            ->get();

        return view('welcome', compact(
            'packages',
            'contact',
            'contactInfo',
            'teachers',
            'ads',
            'tracks'
        ));
    }

    /**
     * Resolve active packages for the current visitor (guest defaults to Egypt EGP;
     * authenticated students use their regional visibility & currency conversion).
     */
    private function resolvePackages(PricingEngineService $pricingService): Collection
    {
        $region = 'egypt';
        $rate = 1.0;
        $currencyCode = 'EGP';
        $studentProfile = null;

        $user = auth()->user();
        if ($user && $user->isStudent()) {
            $studentProfile = $user->studentProfile()->with('country')->first();

            if ($studentProfile && $studentProfile->country) {
                $country = $studentProfile->country;
                $region = $pricingService->getStudentRegion($studentProfile);
                $rate = ($country->rate_to_usd && (float) $country->rate_to_usd > 0)
                    ? (float) $country->rate_to_usd
                    : 1.0;
                $currencyCode = strtoupper(trim((string) ($country->currency_code ?: 'EGP')));
            }
        }

        $currencyLabel = $currencyCode === 'EGP' ? 'ج.م' : $currencyCode;
        $visibilityColumn = 'show_in_'.$region;
        $priceOrderColumn = match ($region) {
            'arab' => 'arab_price',
            'foreign' => 'foreign_price',
            default => 'egypt_price',
        };

        $packageModels = Package::query()
            ->where('status', 'active')
            ->where($visibilityColumn, true)
            ->orderBy($priceOrderColumn, 'asc')
            ->orderBy('base_minutes', 'asc')
            ->get();

        $resolved = $packageModels->map(function (Package $package) use ($pricingService, $studentProfile, $rate, $currencyCode, $currencyLabel) {
            $baseRegionPrice = ($studentProfile && $studentProfile->country)
                ? $pricingService->getPackagePriceUsd($package, $studentProfile)
                : (float) ($package->egypt_price ?? 0);

            $discount = $pricingService->getPackageDiscountPercent($package);
            $hasDiscount = $discount > 0;

            $originalPrice = round($baseRegionPrice * $rate, 2);
            $finalPrice = round(
                ($hasDiscount ? $baseRegionPrice * (1 - ($discount / 100)) : $baseRegionPrice) * $rate,
                2
            );
            $savingsAmount = round(max(0.0, $originalPrice - $finalPrice), 2);

            $baseMinutes = max(0, (int) ($package->base_minutes ?? 0));
            $bonusMinutes = max(0, (int) ($package->bonus_minutes ?? 0));
            $totalMinutes = $baseMinutes + $bonusMinutes;
            $pricePerMinute = $totalMinutes > 0 ? round($finalPrice / $totalMinutes, 2) : 0.0;

            $name = (string) $package->name;
            $isVip = str_contains(strtolower($name), 'vip') || str_contains($name, 'في آي بي');

            return (object) [
                'id' => $package->id,
                'name' => $name,
                'description' => $package->description ? trim((string) $package->description) : null,
                'base_minutes' => $baseMinutes,
                'bonus_minutes' => $bonusMinutes,
                'total_minutes' => $totalMinutes,
                'validity_days' => (int) ($package->validity_days ?? 0),
                'discount' => $discount,
                'has_discount' => $hasDiscount,
                'is_vip' => $isVip,
                'is_popular' => false,
                'original_price' => $originalPrice,
                'final_price' => $finalPrice,
                'savings_amount' => $savingsAmount,
                'price_per_minute' => $pricePerMinute,
                'currency_code' => $currencyCode,
                'currency_label' => $currencyLabel,
            ];
        });

        $popularId = $this->resolvePopularPackageId($resolved);

        return $resolved->map(function (object $dto) use ($popularId) {
            $dto->is_popular = $popularId !== null && $dto->id === $popularId;

            return $dto;
        })->values();
    }

    /**
     * Pick a single non-VIP package to highlight as most popular / best value.
     */
    private function resolvePopularPackageId(Collection $packages): ?int
    {
        $nonVip = $packages->filter(fn (object $pkg) => ! $pkg->is_vip)->values();

        if ($nonVip->isEmpty()) {
            return null;
        }

        $bestDiscounted = $nonVip
            ->filter(fn (object $pkg) => $pkg->has_discount)
            ->sortByDesc('discount')
            ->first();

        if ($bestDiscounted) {
            return (int) $bestDiscounted->id;
        }

        if ($nonVip->count() >= 2) {
            $middleIndex = (int) floor($nonVip->count() / 2);

            return (int) $nonVip->get($middleIndex)->id;
        }

        return null;
    }

    /**
     * Resolve approved teachers with zero N+1 queries, safe photo URLs, and real ratings.
     */
    private function resolveTeachers(): Collection
    {
        $teacherModels = Teacher::query()
            ->with(['user', 'tracks', 'application'])
            ->withAvg('ratings', 'rating')
            ->withCount('ratings')
            ->whereHas('application', function ($query) {
                $query->where('status', 'approved');
            })
            ->orderByDesc('ratings_avg_rating')
            ->orderByDesc('ratings_count')
            ->take(8)
            ->get();

        return $teacherModels->map(function (Teacher $teacher) {
            $application = $teacher->application;
            $rawName = $teacher->user?->name
                ?? $application?->getRawOriginal('full_name')
                ?? 'معلم قرآن كريم';
            $name = trim((string) $rawName) !== '' ? trim((string) $rawName) : 'معلم قرآن كريم';

            $rawPhoto = $teacher->getRawOriginal('profile_photo_path')
                ?: $application?->getRawOriginal('profile_photo_path');

            $trackNames = $teacher->tracks
                ->pluck('name')
                ->filter(fn ($value) => is_string($value) && trim($value) !== '')
                ->values();

            $ratingsCount = (int) ($teacher->ratings_count ?? 0);
            $rating = $ratingsCount > 0 && $teacher->ratings_avg_rating !== null
                ? round((float) $teacher->ratings_avg_rating, 1)
                : 5.0;

            $experienceYears = $application && $application->experience_years !== null
                ? max(0, (int) $application->experience_years)
                : null;

            $qualification = $application && trim((string) ($application->qualification ?? '')) !== ''
                ? trim((string) $application->qualification)
                : null;

            return (object) [
                'id' => $teacher->id,
                'name' => $name,
                'initials' => $this->extractInitials($name),
                'photo_url' => $this->formatAssetUrl($rawPhoto),
                'primary_track' => $trackNames->first() ?? 'القرآن الكريم',
                'extra_tracks_count' => max(0, $trackNames->count() - 1),
                'tracks' => $trackNames->all(),
                'rating' => $rating,
                'ratings_count' => $ratingsCount,
                'experience_years' => $experienceYears,
                'qualification' => $qualification,
                'has_ijaza' => $application && trim((string) ($application->ijazas_text ?? '')) !== '',
                'is_online' => (bool) ($teacher->is_online ?? false),
            ];
        })->values();
    }

    /**
     * Resolve active promotional ads with safe image & link URLs.
     */
    private function resolveAds(): Collection
    {
        return Ad::query()
            ->with('coupon')
            ->where('status', 'active')
            ->latest()
            ->get()
            ->map(function (Ad $ad) {
                return (object) [
                    'id' => $ad->id,
                    'title' => $ad->title ? trim((string) $ad->title) : null,
                    'subtitle' => $ad->subtitle ? trim((string) $ad->subtitle) : null,
                    'image_url' => $this->formatAssetUrl($ad->getRawOriginal('image')),
                    'bg_color' => $ad->bg_color,
                    'link' => $this->sanitizeUrl($ad->link),
                    'coupon_code' => $ad->coupon?->code,
                ];
            })
            ->filter(fn (object $ad) => $ad->image_url !== null || $ad->title !== null)
            ->values();
    }

    /**
     * Normalize ContactSetting phone & email so phone never displays double '++'.
     */
    private function normalizeContactInfo(?ContactSetting $contact): object
    {
        $email = trim((string) ($contact?->email ?? ''));
        if ($email === '') {
            $email = 'info@wartel.app';
        }

        $rawPhone = trim((string) ($contact?->phone ?? ''));
        $strippedPhone = ltrim($rawPhone, "+ \t\n\r\0\x0B");

        if ($strippedPhone === '' || preg_replace('/[^0-9]/', '', $strippedPhone) === '') {
            $strippedPhone = '201110562097';
        }

        $phoneDisplay = '+'.$strippedPhone;
        $phoneDigits = preg_replace('/[^0-9]/', '', $strippedPhone) ?: '201110562097';

        return (object) [
            'email' => $email,
            'phone_display' => $phoneDisplay,
            'phone_digits' => $phoneDigits,
            'whatsapp_url' => 'https://wa.me/'.$phoneDigits.'?text='.rawurlencode('مرحبًا فريق ورتل، لدي استفسار حول التطبيق'),
        ];
    }

    /**
     * Format a raw DB storage path or external URL without ever double-prefixing 'storage/'.
     */
    private function formatAssetUrl(?string $rawPath): ?string
    {
        $trimmed = trim((string) ($rawPath ?? ''));
        if ($trimmed === '') {
            return null;
        }

        if (preg_match('#^https?://#i', $trimmed) === 1) {
            return $trimmed;
        }

        $normalized = ltrim(str_replace('\\', '/', $trimmed), '/');
        if (str_starts_with($normalized, 'public/')) {
            $normalized = substr($normalized, 7);
        }

        while (str_starts_with($normalized, 'storage/storage/')) {
            $normalized = substr($normalized, 8);
        }

        if (
            str_starts_with($normalized, 'storage/')
            || str_starts_with($normalized, 'images/')
            || str_starts_with($normalized, 'assets/')
        ) {
            return asset($normalized);
        }

        return asset('storage/'.$normalized);
    }

    /**
     * Allow only safe web/relative/anchor links on promotional banners.
     */
    private function sanitizeUrl(?string $url): ?string
    {
        $trimmed = trim((string) ($url ?? ''));
        if ($trimmed === '') {
            return null;
        }

        if (
            preg_match('#^https?://#i', $trimmed) === 1
            || str_starts_with($trimmed, '/')
            || str_starts_with($trimmed, '#')
        ) {
            return $trimmed;
        }

        return null;
    }

    /**
     * Extract up to 2 UTF-8 initials for fallback avatar badges.
     */
    private function extractInitials(string $name): string
    {
        $parts = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY);
        if (! $parts || count($parts) === 0) {
            return 'ور';
        }

        if (count($parts) === 1) {
            return mb_substr($parts[0], 0, 2, 'UTF-8');
        }

        return mb_substr($parts[0], 0, 1, 'UTF-8').' '.mb_substr($parts[1], 0, 1, 'UTF-8');
    }
}
