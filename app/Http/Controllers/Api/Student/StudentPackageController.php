<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\Student\PackagePriceRequest;
use App\Models\Coupon;
use App\Models\Package;
use App\Models\Setting;
use App\Models\Student;
use App\Models\UserPackage;
use App\Services\PricingEngineService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class StudentPackageController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            $studentProfile = $user->studentProfile;

            if (! $studentProfile || ! $studentProfile->country) {
                return response()->json([
                    'status' => false,
                    'message' => 'ملف الطالب أو بيانات الدولة غير موجودة.',
                ], 404);
            }

            $country = $studentProfile->country;
            $rate = ($country && $country->rate_to_usd > 0) ? (float) $country->rate_to_usd : 1;
            $bestSellerPackageId = \Illuminate\Support\Facades\DB::table('orders')
                ->where('status', 'paid')
                ->select('package_id', \Illuminate\Support\Facades\DB::raw('count(*) as total'))
                ->groupBy('package_id')
                ->orderByDesc('total')
                ->value('package_id');

            $perPage = $request->query('per_page', 10);
            $pricingService = app(PricingEngineService::class);
            $region = $pricingService->getStudentRegion($studentProfile);

            $packages = Package::where('status', 'active')
                ->where('show_in_'.$region, true)
                ->paginate($perPage);

            $packages->getCollection()->transform(function ($package) use ($country, $rate, $bestSellerPackageId, $pricingService, $studentProfile) {

                $originalPriceUsd = $pricingService->getPackagePriceUsd($package, $studentProfile);
                $discountPercent = $pricingService->getPackageDiscountPercent($package);
                $finalPriceUsd = $pricingService->getFinalPackagePriceUsd($package, $studentProfile);

                $localOriginalPrice = $originalPriceUsd * $rate;
                $localFinalPrice = $finalPriceUsd * $rate;

                return [
                    'id' => $package->id,
                    'name' => $package->name,
                    'description' => $package->description,

                    'base_minutes' => $package->base_minutes,
                    'bonus_minutes' => $package->bonus_minutes,
                    'validity_days' => $package->validity_days,

                    'is_best_seller' => $package->id === $bestSellerPackageId,

                    'discount_percent' => $discountPercent,
                    'has_discount' => $discountPercent > 0,

                    'local_original_price' => (int) round($localOriginalPrice),
                    'local_final_price' => (int) round($localFinalPrice),

                    'original_price_usd' => round($originalPriceUsd, 2),
                    'final_price_usd' => round($finalPriceUsd, 2),

                    'currency_code' => $country->currency_code,
                    'currency_symbol' => $country->currency_symbol,

                    'display_original_price' => sprintf('%s %s', $country->currency_symbol, number_format($localOriginalPrice, 0)),
                    'display_final_price' => sprintf('%s %s', $country->currency_symbol, number_format($localFinalPrice, 0)),
                ];
            })->filter()->values();

            return response()->json([
                'status' => true,
                'message' => 'تم استرجاع الباقات بنجاح.',
                'user_country' => [
                    'name' => $country->name,
                    'currency' => $country->currency_code,
                    'rate_to_usd' => $rate,
                ],
                'packages' => $packages,
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Get Packages Pagination Error', [
                'user_id' => optional($request->user())->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'status' => false,
                'message' => 'فشل في تحميل الباقات.',
            ], 500);
        }
    }

    public function userPackages(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            $user->load('country');
            $country = $user->country;
            $rate = ($country && $country->rate_to_usd > 0) ? (float) $country->rate_to_usd : 1;
            $setting = UserPackage::resolveSetting();
            $now = Carbon::now();

            $ownerId = $user->accountOwner()->id;
            $userIds = array_unique([$user->id, $ownerId]);
            $query = UserPackage::whereIn('user_id', $userIds)
                ->validOrFree()
                ->orderByRaw("CASE WHEN user_id = {$user->id} THEN 1 ELSE 2 END")
                ->with('package')
                ->latest();
            $allUserPackages = $query->get();

            $totalRemainingMinutes = UserPackage::normalizeNumber($allUserPackages->sum('remaining_minutes'));
            $totalOriginalMinutes = UserPackage::normalizeNumber(
                $allUserPackages->sum(fn (UserPackage $up) => $up->resolveOriginalMinutes($setting))
            );
            $totalActiveRemainingMinutes = UserPackage::normalizeNumber(
                $allUserPackages
                    ->filter(fn (UserPackage $up) => $up->isCurrentlyActive($now))
                    ->sum('remaining_minutes')
            );

            $perPage = $request->query('per_page', 10);
            $paginatedPackages = $query->paginate($perPage);

            $studentProfile = $user->studentProfile ?? $user->student;
            $pricingService = app(PricingEngineService::class);

            $paginatedPackages->getCollection()->transform(
                fn (UserPackage $userPackage) => $this->formatUserPackageItem(
                    $userPackage,
                    $country,
                    $rate,
                    $pricingService,
                    $studentProfile,
                    $setting
                )
            );

            return response()->json([
                'status' => true,
                'message' => 'تم استرجاع باقات المستخدم بنجاح.',
                'country' => $country?->name ?? 'Default (EGP)',
                'summary' => [
                    'total_original_minutes' => $totalOriginalMinutes,
                    'total_remaining_minutes' => $totalRemainingMinutes,
                    'total_active_remaining_minutes' => $totalActiveRemainingMinutes,
                ],
                'packages' => $paginatedPackages,
            ], 200);
        } catch (\Throwable $e) {
            Log::error('User Packages Pagination Error', [
                'user_id' => auth()->id(),
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ أثناء جلب باقات المستخدم.',
            ], 500);
        }
    }

    private function formatUserPackageItem(
        UserPackage $userPackage,
        $country,
        float|int $rate,
        PricingEngineService $pricingService,
        ?Student $studentProfile,
        ?Setting $setting = null
    ): array {
        $package = $userPackage->package;
        $currencyCode = $country?->currency_code ?? 'EGP';
        $currencySymbol = $country?->currency_symbol ?? 'ج.م';
        $purchaseDate = $userPackage->created_at ? Carbon::parse($userPackage->created_at) : null;

        if ($package) {
            $originalPriceUsd = $pricingService->getPackagePriceUsd($package, $studentProfile ?? new Student);
            $discountPercent = $pricingService->getPackageDiscountPercent($package);
            $finalPriceUsd = $pricingService->getFinalPackagePriceUsd($package, $studentProfile ?? new Student);
        } else {
            $originalPriceUsd = 0;
            $discountPercent = 0;
            $finalPriceUsd = 0;
        }

        $localOriginalPrice = $originalPriceUsd * $rate;
        $localFinalPrice = $finalPriceUsd * $rate;

        return [
            'id' => $userPackage->id,
            'remaining_minutes' => UserPackage::normalizeNumber($userPackage->remaining_minutes),
            'expires_at' => $userPackage->expires_at,
            'status' => $userPackage->status,
            'is_gift' => (bool) $userPackage->is_gift,
            'is_free' => $userPackage->isFreeMinutes(),
            'purchase_date' => $purchaseDate ? $purchaseDate->format('Y-m-d') : null,
            'purchase_time' => $purchaseDate ? $purchaseDate->format('h:i A') : null,
            'purchase_datetime' => $purchaseDate ? $purchaseDate->format('Y-m-d h:i A') : null,
            'package' => [
                'id' => $package?->id,
                'name' => $package ? $package->name : $userPackage->resolveDisplayName(),
                'base_minutes' => $package ? $package->base_minutes : $userPackage->resolveOriginalMinutes($setting),
                'bonus_minutes' => $package ? $package->bonus_minutes : 0,
                'validity_days' => $package ? $package->validity_days : (int) ($setting?->free_minutes_validity_days ?? 0),
                'description' => $package ? $package->description : 'رصيد دقائق مجانية ترحيبية',
                'discount_percent' => $discountPercent,
                'has_discount' => $discountPercent > 0,
                'local_original_price' => (int) round($localOriginalPrice),
                'local_final_price' => (int) round($localFinalPrice),
                'original_price_usd' => round($originalPriceUsd, 2),
                'final_price_usd' => round($finalPriceUsd, 2),
                'currency' => $currencyCode,
                'currency_symbol' => $currencySymbol,
                'display_original_price' => sprintf('%s %s', $currencySymbol, number_format($localOriginalPrice, 0)),
                'display_final_price' => sprintf('%s %s', $currencySymbol, number_format($localFinalPrice, 0)),
            ],
        ];
    }

    public function getPrice(PackagePriceRequest $request, $id): JsonResponse
    {
        try {
            $user = $request->user();

            $package = Package::find($id);
            if (! $package) {
                return response()->json([
                    'status' => false,
                    'message' => 'الباقة غير موجودة.',
                ], 404);
            }
            $studentProfile = $user->studentProfile ?? $user->student ?? new Student;
            $packageFinalPriceUsd = app(PricingEngineService::class)->getFinalPackagePriceUsd($package, $studentProfile);
            $country = $user->country;
            $rate = ($country && $country->rate_to_usd > 0) ? (float) $country->rate_to_usd : 1;
            $convertedPrice = $packageFinalPriceUsd * $rate;

            $discountAmount = 0;
            $discountPercentage = 0;
            $rawCoupon = $request->input('coupon');
            $couponCode = is_string($rawCoupon) ? trim($rawCoupon) : null;
            if ($couponCode === '') {
                $couponCode = null;
            }

            if ($couponCode) {
                $coupon = Coupon::whereRaw('UPPER(code) = ?', [strtoupper($couponCode)])->first();

                if (! $coupon || $coupon->status !== 'active') {
                    return response()->json(['status' => false, 'message' => 'كود الخصم غير صحيح أو غير مفعل.'], 422);
                }

                if ($coupon->used >= $coupon->limit) {
                    return response()->json(['status' => false, 'message' => 'تم تجاوز الحد الأقصى لاستخدام هذا الكود.'], 422);
                }

                if ($coupon->expiry_date && $coupon->expiry_date->copy()->endOfDay()->isPast()) {
                    return response()->json(['status' => false, 'message' => 'كود الخصم منتهي الصلاحية.'], 422);
                }

                $discountPercentage = max(0, min(100, (int) ($coupon->percent ?? 0)));
                $discountAmount = ($convertedPrice * $discountPercentage) / 100;
            }

            $finalPriceAfterCoupon = max($convertedPrice - $discountAmount, 0);

            return response()->json([
                'status' => true,
                'message' => 'تم احتساب السعر بنجاح.',
                'data' => [
                    'package_id' => $package->id,
                    'package_name' => $package->name,
                    'original_price' => round($packageFinalPriceUsd, 2),
                    'country_currency' => $user->country?->currency_code ?? 'EGP',
                    'converted_price' => round($convertedPrice, 2),
                    'discount_percent' => $discountPercentage,
                    'discount_amount' => round($discountAmount, 2),
                    'final_price' => round($finalPriceAfterCoupon, 2),
                    'coupon_used' => $couponCode,
                ],
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Package Price Error', [
                'user_id' => optional($request->user())->id,
                'package_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ ما، يرجى المحاولة لاحقاً.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }
}
