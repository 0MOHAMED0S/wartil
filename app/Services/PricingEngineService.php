<?php

namespace App\Services;

use App\Models\Package;
use App\Models\Student;
use App\Models\Teacher;

class PricingEngineService
{
    private const ARAB_COUNTRY_CODES = [
        'SA', 'AE', 'KW', 'QA', 'BH', 'OM',
        'JO', 'LB', 'SY', 'IQ', 'YE', 'SD',
        'LY', 'TN', 'DZ', 'MA', 'MR', 'SO',
        'DJ', 'KM', 'PS',
    ];

    private const ARAB_CURRENCIES = [
        'SAR', 'AED', 'QAR', 'KWD', 'JOD', 'OMR', 'BHD',
        'LYD', 'DZD', 'MAD', 'TND', 'SDG', 'IQD', 'SYP',
        'YER', 'LBP', 'MRU', 'SOS', 'DJF', 'KMF',
    ];

    /**
     * Resolve a pricing region (egypt, arab, foreign) from an ISO-2 country code.
     */
    public function getRegionFromCountryCode(?string $countryCode): string
    {
        $normalized = strtoupper(trim((string) $countryCode));

        if ($normalized === 'EG') {
            return 'egypt';
        }

        if ($normalized !== '' && in_array($normalized, self::ARAB_COUNTRY_CODES, true)) {
            return 'arab';
        }

        return 'foreign';
    }

    /**
     * Get the student's region (egypt, arab, foreign).
     */
    public function getStudentRegion(Student $student): string
    {
        $country = $student->country;
        if (! $country) {
            return 'foreign'; // Default fallback
        }

        $countryCode = strtoupper(trim((string) $country->code));
        if ($countryCode === 'EG') {
            return 'egypt';
        }
        if ($countryCode !== '' && in_array($countryCode, self::ARAB_COUNTRY_CODES, true)) {
            return 'arab';
        }

        $currencyCode = strtoupper(trim((string) $country->currency_code));
        if ($currencyCode === 'EGP') {
            return 'egypt';
        }
        if ($currencyCode !== '' && in_array($currencyCode, self::ARAB_CURRENCIES, true)) {
            return 'arab';
        }

        $region = strtolower(trim((string) $country->region));
        if ($region !== '' && in_array($region, ['egypt', 'arab', 'foreign'], true)) {
            return $region;
        }

        return 'foreign';
    }

    /**
     * Get the base USD price for a package based on the student's region.
     */
    public function getPackagePriceUsd(Package $package, Student $student): float
    {
        $region = $this->getStudentRegion($student);

        switch ($region) {
            case 'egypt':
                return (float) $package->egypt_price;
            case 'arab':
                return (float) $package->arab_price;
            case 'foreign':
            default:
                return (float) $package->foreign_price;
        }
    }

    /**
     * Get the normalized package discount percentage clamped to 0..100.
     */
    public function getPackageDiscountPercent(Package $package): float
    {
        return max(0.0, min(100.0, (float) ($package->discount ?? 0)));
    }

    /**
     * Get the regional package price after applying the package discount.
     */
    public function getFinalPackagePriceUsd(Package $package, Student $student): float
    {
        $originalPriceUsd = $this->getPackagePriceUsd($package, $student);
        $discountPercent = $this->getPackageDiscountPercent($package);

        return $originalPriceUsd * (1 - ($discountPercent / 100));
    }

    /**
     * Get the teacher's hourly rate for a specific student's region.
     */
    public function getTeacherHourlyRate(Teacher $teacher, Student $student): float
    {
        $region = $this->getStudentRegion($student);

        $category = $teacher->category;

        if (! $category) {
            // Fallback to the old `salary` column if they don't have a category yet
            return (float) $teacher->salary;
        }

        switch ($region) {
            case 'egypt':
                return (float) $category->egypt_rate;
            case 'arab':
                return (float) $category->arab_rate;
            case 'foreign':
            default:
                return (float) $category->foreign_rate;
        }
    }

    /**
     * Calculate teacher earnings for a session and add it to their balance.
     */
    public function processSessionEarnings(Teacher $teacher, Student $student, int $durationMinutes): array
    {
        $region = $this->getStudentRegion($student);

        if ($durationMinutes <= 0) {
            return ['earnings' => 0.0, 'region' => $region];
        }

        $hourlyRate = $this->getTeacherHourlyRate($teacher, $student);
        $earnings = round(($hourlyRate / 60) * $durationMinutes, 2);

        if ($earnings > 0) {
            $teacher->increment('balance', $earnings);
        }

        return [
            'earnings' => $earnings,
            'region' => $region,
        ];
    }
}
