<?php

namespace App\Http\Controllers\web\Admin;

use App\Http\Controllers\Controller;
use App\Models\CallSession;
use App\Models\GiftCard;
use App\Models\Order;
use App\Models\Package;
use App\Models\SlotBooking;
use App\Models\Teacher;
use App\Models\Teacher_application;
use App\Models\TeacherSlot;
use App\Models\User;
use App\Models\WithdrawalRequest;
use App\Services\PermissionService;
use App\Support\TeacherPhotoResolver;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

class DashboardController extends Controller
{
    public function index(Request $request, PermissionService $permissionService)
    {
        $actor = $request->user();
        if ($actor && ! $permissionService->can($actor, 'dashboard', 'view')) {
            $fallbackRoute = $permissionService->firstPermittedRoute($actor);
            if ($fallbackRoute !== null && $fallbackRoute !== 'admin.dashboard') {
                return redirect()->route($fallbackRoute);
            }

            return response()->view('errors.403_dashboard', [
                'module' => 'dashboard',
                'action' => 'view',
                'moduleLabel' => $permissionService->moduleLabel('dashboard'),
                'actionLabel' => $permissionService->actionLabel('view'),
                'fallbackRoute' => null,
            ], 403);
        }

        $now = Carbon::now();
        $todayDate = $now->toDateString();
        $nowTime = $now->toTimeString();
        $todayStart = $now->copy()->startOfDay();
        $todayEnd = $now->copy()->endOfDay();
        $monthStart = $now->copy()->startOfMonth();
        $monthEnd = $now->copy()->endOfMonth();

        // ============================================================
        // A. Financial Reconciliation & Cash Position (All in EGP)
        // ============================================================
        // Note: GiftController::buyGift() creates BOTH a GiftCard and a linked Order
        // (orders.gift_card_id = gift_cards.id). To prevent double-counting revenue,
        // total_revenue = paid orders + ONLY standalone paid gift cards that do not
        // have a corresponding paid Order row.
        $ordersRevenue = round((float) Order::where('status', 'paid')->sum('amount'), 2);
        $giftsRevenue = round((float) GiftCard::where('payment_status', 'paid')->sum('price'), 2);
        $standaloneGiftsRevenue = round((float) GiftCard::where('payment_status', 'paid')
            ->whereDoesntHave('order', fn ($q) => $q->where('status', 'paid'))
            ->sum('price'), 2);

        $totalRevenue = round($ordersRevenue + $standaloneGiftsRevenue, 2);

        $monthlyOrdersRevenue = round((float) Order::where('status', 'paid')
            ->whereBetween('created_at', [$monthStart, $monthEnd])
            ->sum('amount'), 2);
        $monthlyStandaloneGiftsRevenue = round((float) GiftCard::where('payment_status', 'paid')
            ->whereDoesntHave('order', fn ($q) => $q->where('status', 'paid'))
            ->whereBetween('created_at', [$monthStart, $monthEnd])
            ->sum('price'), 2);
        $monthlyRevenue = round($monthlyOrdersRevenue + $monthlyStandaloneGiftsRevenue, 2);

        $todayOrdersRevenue = round((float) Order::where('status', 'paid')
            ->whereBetween('created_at', [$todayStart, $todayEnd])
            ->sum('amount'), 2);
        $todayStandaloneGiftsRevenue = round((float) GiftCard::where('payment_status', 'paid')
            ->whereDoesntHave('order', fn ($q) => $q->where('status', 'paid'))
            ->whereBetween('created_at', [$todayStart, $todayEnd])
            ->sum('price'), 2);
        $todayRevenue = round($todayOrdersRevenue + $todayStandaloneGiftsRevenue, 2);

        // Withdrawals (single grouped aggregate query; rejected withdrawals strictly excluded)
        $withdrawalAggregates = WithdrawalRequest::query()
            ->whereIn('status', ['approved', 'pending'])
            ->selectRaw('status, COUNT(*) as total_count, COALESCE(SUM(amount), 0) as total_amount')
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        $approvedWithdrawalsAmount = round((float) ($withdrawalAggregates->get('approved')->total_amount ?? 0), 2);
        $approvedWithdrawalsCount = (int) ($withdrawalAggregates->get('approved')->total_count ?? 0);
        $pendingWithdrawalsAmount = round((float) ($withdrawalAggregates->get('pending')->total_amount ?? 0), 2);
        $pendingWithdrawalsCount = (int) ($withdrawalAggregates->get('pending')->total_count ?? 0);

        // Teacher wallet balances & liabilities
        $teachersCurrentBalance = round((float) Teacher::sum('balance'), 2);
        $totalTeacherLiabilities = round($teachersCurrentBalance + $pendingWithdrawalsAmount, 2);
        $totalTeacherEarnings = round($approvedWithdrawalsAmount + $pendingWithdrawalsAmount + $teachersCurrentBalance, 2);

        // Cross-check against session-level recorded teacher_earnings
        $sessionRecordedTeacherEarnings = round(
            (float) CallSession::where('status', 'ended')->sum('teacher_earnings')
            + (float) SlotBooking::where('status', 'completed')->sum('teacher_earnings'),
            2
        );

        // Net platform profit & available cash in hand
        $netPlatformRevenue = round($totalRevenue - $totalTeacherEarnings, 2);
        $netCashBalance = round($totalRevenue - $approvedWithdrawalsAmount, 2);

        // ============================================================
        // B. Live Operations, Sessions & Users
        // ============================================================
        $liveInstantCalls = CallSession::where('status', 'ongoing')->count();
        $liveBookedSessions = SlotBooking::query()
            ->join('teacher_slots', 'slot_bookings.teacher_slot_id', '=', 'teacher_slots.id')
            ->where('slot_bookings.status', 'ongoing')
            ->tap(fn ($query) => TeacherSlot::applyNotEndedConstraint($query, $now, true, 'teacher_slots'))
            ->count();

        $scheduledBookings = SlotBooking::query()
            ->join('teacher_slots', 'slot_bookings.teacher_slot_id', '=', 'teacher_slots.id')
            ->where('slot_bookings.status', 'scheduled')
            ->tap(fn ($query) => TeacherSlot::applyNotEndedConstraint($query, $now, true, 'teacher_slots'))
            ->count();

        $totalCalls = CallSession::count();
        $completedBookings = SlotBooking::where('status', 'completed')->count();

        $totalTeachers = Teacher::count();
        $onlineTeachers = $this->onlineTeachersQuery()->count();

        $stats = [
            // 👥 Users & Content
            'total_students' => User::where('role', 'student')->count(),
            'total_teachers' => $totalTeachers,
            'online_teachers' => $onlineTeachers,
            'pending_applications' => Teacher_application::where('status', 'pending')->count(),
            'active_packages' => Package::where('status', 'active')->count(),

            // 💰 Financial Reconciliation & Cash Position
            'orders_revenue' => $ordersRevenue,
            'gifts_revenue' => $giftsRevenue,
            'total_revenue' => $totalRevenue,
            'monthly_revenue' => $monthlyRevenue,
            'today_revenue' => $todayRevenue,
            'total_orders' => Order::where('status', 'paid')->count(),
            'total_gifts' => GiftCard::where('payment_status', 'paid')->count(),
            'approved_withdrawals_amount' => $approvedWithdrawalsAmount,
            'approved_withdrawals_count' => $approvedWithdrawalsCount,
            'pending_withdrawals' => $pendingWithdrawalsCount,
            'pending_withdrawals_amount' => $pendingWithdrawalsAmount,
            'teachers_current_balance' => $teachersCurrentBalance,
            'total_teacher_liabilities' => $totalTeacherLiabilities,
            'total_teacher_earnings' => $totalTeacherEarnings,
            'session_recorded_teacher_earnings' => $sessionRecordedTeacherEarnings,
            'net_platform_revenue' => $netPlatformRevenue,
            'net_cash_balance' => $netCashBalance,

            // 📞 Live & Historical Sessions
            'live_calls' => $liveInstantCalls + $liveBookedSessions,
            'live_instant_calls' => $liveInstantCalls,
            'live_booked_sessions' => $liveBookedSessions,
            'total_calls' => $totalCalls,
            'completed_bookings' => $completedBookings,
            'scheduled_bookings' => $scheduledBookings,
        ];

        // ============================================================
        // C. Last 7 Days Daily Series (Aggregated SQL, Zero N+1)
        // ============================================================
        $chartStart = $now->copy()->subDays(6)->startOfDay();
        $chartEnd = $todayEnd;

        $dailyOrdersMap = Order::query()
            ->where('status', 'paid')
            ->whereBetween('created_at', [$chartStart, $chartEnd])
            ->selectRaw('DATE(created_at) as day, COALESCE(SUM(amount), 0) as total')
            ->groupBy(DB::raw('DATE(created_at)'))
            ->pluck('total', 'day');

        $dailyStandaloneGiftsMap = GiftCard::query()
            ->where('payment_status', 'paid')
            ->whereDoesntHave('order', fn ($q) => $q->where('status', 'paid'))
            ->whereBetween('created_at', [$chartStart, $chartEnd])
            ->selectRaw('DATE(created_at) as day, COALESCE(SUM(price), 0) as total')
            ->groupBy(DB::raw('DATE(created_at)'))
            ->pluck('total', 'day');

        $dailyCallsMap = CallSession::query()
            ->where('status', 'ended')
            ->whereRaw('COALESCE(ended_at, started_at, created_at) BETWEEN ? AND ?', [
                $chartStart->toDateTimeString(),
                $chartEnd->toDateTimeString(),
            ])
            ->selectRaw('DATE(COALESCE(ended_at, started_at, created_at)) as day, COUNT(*) as total')
            ->groupBy(DB::raw('DATE(COALESCE(ended_at, started_at, created_at))'))
            ->pluck('total', 'day');

        $dailyBookingsMap = SlotBooking::query()
            ->where('status', 'completed')
            ->whereRaw('COALESCE(ended_at, started_at, updated_at) BETWEEN ? AND ?', [
                $chartStart->toDateTimeString(),
                $chartEnd->toDateTimeString(),
            ])
            ->selectRaw('DATE(COALESCE(ended_at, started_at, updated_at)) as day, COUNT(*) as total')
            ->groupBy(DB::raw('DATE(COALESCE(ended_at, started_at, updated_at))'))
            ->pluck('total', 'day');

        $chartData = [
            'dates' => [],
            'labels' => [],
            'revenue' => [],
            'instant_calls' => [],
            'booked_sessions' => [],
            'sessions' => [],
        ];

        for ($offset = 6; $offset >= 0; $offset--) {
            $day = $now->copy()->subDays($offset);
            $dayKey = $day->toDateString();

            $dayRevenue = round(
                (float) ($dailyOrdersMap[$dayKey] ?? 0) + (float) ($dailyStandaloneGiftsMap[$dayKey] ?? 0),
                2
            );
            $dayInstantCalls = (int) ($dailyCallsMap[$dayKey] ?? 0);
            $dayBookedSessions = (int) ($dailyBookingsMap[$dayKey] ?? 0);

            $chartData['dates'][] = $dayKey;
            $chartData['labels'][] = $day->format('d/m');
            $chartData['revenue'][] = $dayRevenue;
            $chartData['instant_calls'][] = $dayInstantCalls;
            $chartData['booked_sessions'][] = $dayBookedSessions;
            $chartData['sessions'][] = $dayInstantCalls + $dayBookedSessions;
        }

        // ============================================================
        // D. Actionable Quick Lists (Limit 5 Each, Eager-Loaded)
        // ============================================================
        $recent_pending_withdrawals = WithdrawalRequest::with([
            'teacher' => fn ($query) => $query->withTrashed()->with([
                'user' => fn ($userQuery) => $userQuery->withTrashed(),
            ]),
        ])
            ->where('status', 'pending')
            ->latest()
            ->take(5)
            ->get();

        $recent_pending_applications = Teacher_application::query()
            ->where('status', 'pending')
            ->latest()
            ->take(5)
            ->get();

        $recent_paid_orders = Order::with([
            'user' => fn ($query) => $query->withTrashed(),
            'package',
        ])
            ->where('status', 'paid')
            ->latest()
            ->take(5)
            ->get();

        return view('dashboard.index', compact(
            'stats',
            'chartData',
            'recent_pending_withdrawals',
            'recent_pending_applications',
            'recent_paid_orders'
        ));
    }

    /**
     * Live JSON breakdown of currently online teachers (Total / Male / Female) for the Dashboard modal.
     * Matches the exact KPI card query scope (`teachers.is_online = 1`, non-deleted) in O(1) SQL queries.
     */
    public function onlineTeachers(Request $request, PermissionService $permissionService): JsonResponse
    {
        $actor = $request->user();
        if (! $actor || ! $permissionService->can($actor, 'dashboard', 'view')) {
            return response()->json([
                'status' => false,
                'message' => 'غير مصرح لك بعرض بيانات لوحة التحكم.',
            ], 403);
        }

        $canViewTeachers = $permissionService->can($actor, 'teachers', 'view') && Route::has('teachers.index');

        $teachers = $this->onlineTeachersQuery()
            ->with([
                'user:id,name',
                'application' => function ($query) {
                    $query->select(['id', 'full_name', 'gender', 'origin_country', 'profile_photo_path'])
                        ->with(['tracks:id,name']);
                },
            ])
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        $maleCount = 0;
        $femaleCount = 0;

        $items = $teachers->map(function (Teacher $teacher) use (&$maleCount, &$femaleCount, $canViewTeachers): array {
            $application = $teacher->application;
            $name = trim((string) (optional($teacher->user)->name ?? optional($application)->full_name ?? ''));
            if ($name === '') {
                $name = 'معلم #'.$teacher->id;
            }

            [$gender, $genderLabel] = $this->normalizeGender(optional($application)->gender);
            if ($gender === 'male') {
                $maleCount++;
            } elseif ($gender === 'female') {
                $femaleCount++;
            }

            $specialties = $application && $application->relationLoaded('tracks')
                ? $application->tracks->unique('id')->pluck('name')->filter()->values()->all()
                : [];

            $country = optional($application)->origin_country;
            $countryClean = is_string($country) && trim($country) !== '' ? trim($country) : null;

            return [
                'id' => (int) $teacher->id,
                'name' => $name,
                'gender' => $gender,
                'gender_label' => $genderLabel,
                'photo_url' => TeacherPhotoResolver::resolve($teacher, $name, true, $application),
                'country' => $countryClean,
                'specialties' => $specialties,
                'profile_url' => $canViewTeachers
                    ? route('teachers.index', ['status' => 'approved', 'search' => $name])
                    : null,
            ];
        })->values()->all();

        return response()->json([
            'status' => true,
            'data' => [
                'counts' => [
                    'total' => count($items),
                    'male' => $maleCount,
                    'female' => $femaleCount,
                ],
                'teachers' => $items,
            ],
        ]);
    }

    /**
     * Canonical online-teachers query shared between Dashboard KPI card and live modal endpoint.
     */
    private function onlineTeachersQuery()
    {
        return Teacher::query()->where('is_online', true);
    }

    /**
     * Normalize stored gender values cleanly to ['male'|'female'|'unknown', Arabic label].
     *
     * @return array{0: string, 1: string}
     */
    private function normalizeGender(?string $rawGender): array
    {
        $normalized = mb_strtolower(trim((string) $rawGender), 'UTF-8');
        $normalized = (string) preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $normalized);
        $normalized = str_replace(['أ', 'إ', 'آ', 'ة', 'ى'], ['ا', 'ا', 'ا', 'ه', 'ي'], $normalized);

        if (in_array($normalized, ['male', 'm', 'boy', 'man', 'ذكر', 'رجل'], true)) {
            return ['male', 'ذكر'];
        }

        if (in_array($normalized, ['female', 'f', 'girl', 'woman', 'انثي', 'انثه', 'امراه', 'سيده'], true)) {
            return ['female', 'أنثى'];
        }

        return ['unknown', 'غير محدد'];
    }
}
