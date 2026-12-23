<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Models\UserPackage;
use App\Services\StudentLearningStatsService;
use App\Services\StudentTransactionsService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class StudentWalletController extends Controller
{
    public function getTransactions(Request $request, StudentTransactionsService $transactionsService)
    {
        $sortedData = $transactionsService->getTransactionsForUser(auth()->user());

        return response()->json([
            'status' => true,
            'message' => 'تم جلب سجل العمليات بنجاح.',
            'data' => $sortedData,
        ]);
    }

    public function getWalletSummary(StudentLearningStatsService $learningStatsService)
    {
        $user = auth()->user();
        $userId = $user->id;
        $ownerId = $user->accountOwner()->id;
        $now = Carbon::now();
        $userIds = array_unique([$userId, $ownerId]);
        $setting = UserPackage::resolveSetting();

        $activePackages = UserPackage::with('package:id,name,base_minutes,bonus_minutes')
            ->whereIn('user_id', $userIds)
            ->currentlyActive($now)
            ->validOrFree()
            ->get();

        $stats = $learningStatsService->getStats($user);
        $availableMinutes = $stats['remaining_minutes'];
        $totalOriginalMinutes = UserPackage::normalizeNumber(
            $activePackages->sum(fn (UserPackage $up) => $up->resolveOriginalMinutes($setting))
        );
        $expiredMinutesQuery = UserPackage::whereIn('user_id', $userIds)
            ->validOrFree()
            ->where(function ($q) use ($now) {
                $q->whereIn('status', ['expired', 'Expired'])
                    ->orWhere('expires_at', '<=', $now);
            })
            ->where('remaining_minutes', '>', 0);

        if (Schema::hasColumn('user_packages', 'is_daily_gift')) {
            $expiredMinutesQuery->excludeDailyGifts();
        }

        $expiredMinutes = $expiredMinutesQuery->sum('remaining_minutes');
        $myPackages = UserPackage::with('package:id,name,base_minutes,bonus_minutes')
            ->whereIn('user_id', $userIds)
            ->validOrFree()
            ->orderByRaw("CASE WHEN user_id = {$userId} THEN 1 ELSE 2 END")
            ->latest()
            ->get()
            ->map(function (UserPackage $up) use ($setting) {
                $original = $up->resolveOriginalMinutes($setting);
                $remaining = UserPackage::normalizeNumber($up->remaining_minutes);

                return [
                    'package_name' => $up->resolveDisplayName(),
                    'remaining' => $remaining,
                    'total_original' => $original,
                    'text_format' => "{$remaining} دقيقة من أصل {$original}",
                    'is_expired' => $up->expires_at ? Carbon::parse($up->expires_at)->isPast() : false,
                    'expiry_date' => $up->expires_at ? $up->expires_at : 'لا تنتهي',
                    'status' => $up->status,
                ];
            })->values();

        return response()->json([
            'status' => true,
            'message' => 'تم استرجاع بيانات المحفظة بنجاح.',
            'data' => [
                'summary' => [
                    'available_minutes' => (int) $availableMinutes,
                    'total_original_minutes' => (int) $totalOriginalMinutes,
                    'balance_text' => "الرصيد المتبقي {$availableMinutes} من أصل {$totalOriginalMinutes} دقيقة",
                    'used_minutes' => (int) $stats['used_minutes'],
                    'expired_minutes' => (int) $expiredMinutes,
                ],
                'learning_stats' => [
                    'total_hours' => (int) $stats['hours'],
                    'total_minutes' => (int) $stats['learning_minutes'],
                    'formatted' => $stats['formatted'],
                ],
                'packages_details' => $myPackages,
            ],
        ]);
    }
}
