<?php

namespace App\Services;

use App\Models\Student;
use App\Models\Teacher;
use App\Models\Package;

class PricingEngineService
{
    /**
     * Get the student's region (egypt, arab, foreign).
     */
    public function getStudentRegion(Student $student): string
    {
        if (!$student->country) {
            return 'foreign'; // Default fallback
        }
        
        $code = strtoupper(trim((string) $student->country->currency_code));
        if ($code === 'EGP') return 'egypt';
        
        $arabCurrencies = ['SAR', 'AED', 'QAR', 'KWD', 'JOD', 'OMR', 'BHD', 'LYD', 'DZD', 'MAD', 'TND', 'SDG', 'IQD', 'SYP', 'YER'];
        if (in_array($code, $arabCurrencies)) return 'arab';
        
        $region = trim((string) $student->country->region);
        if (!empty($region) && in_array(strtolower($region), ['egypt', 'arab', 'foreign'])) {
            return strtolower($region);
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
        
        if (!$category) {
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
        if ($durationMinutes <= 0) {
            return ['earnings' => 0.0, 'region' => 'foreign'];
        }

        $region = $this->getStudentRegion($student);
        $hourlyRate = $this->getTeacherHourlyRate($teacher, $student);
        $earnings = ($hourlyRate / 60) * $durationMinutes;
        
        // Add earnings to teacher's balance
        $teacher->balance += $earnings;
        $teacher->save();

        return [
            'earnings' => $earnings,
            'region'   => $region
        ];
    }
}
