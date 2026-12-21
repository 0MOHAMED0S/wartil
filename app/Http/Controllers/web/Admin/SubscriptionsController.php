<?php

namespace App\Http\Controllers\web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\Order;
use App\Models\Package;
use App\Services\DataScopeService;
use App\Services\PricingEngineService;
use App\Services\SensitiveDataService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class SubscriptionsController extends Controller
{
    public function __construct(
        private readonly DataScopeService $dataScope,
        private readonly SensitiveDataService $sensitiveData
    ) {}

    private const ALLOWED_STATUSES = ['paid', 'pending', 'failed'];

    private const ALLOWED_PERIODS = ['today', 'month', 'year'];

    private const ALLOWED_PER_PAGE = [10, 15, 25, 50];

    public function index(Request $request, PricingEngineService $pricingService)
    {
        $now = Carbon::now();
        $actor = $request->user();
        $hideContact = $this->sensitiveData->isHidden($actor, 'contact_info');

        // 1. Full catalog lists for filter dropdowns (NOT limited to current page rows)
        $countries = Country::orderBy('name')->get(['id', 'name']);
        $packages = Package::orderBy('name')->get(['id', 'name']);

        // 2. Base Filtered Query (applies data scope + all active filters EXCEPT status so KPIs & status pills stay accurate)
        $baseQuery = Order::query();
        if ($actor) {
            $this->dataScope->scopeSubscriptions($baseQuery, $actor, 'view');
        }
        $this->applySharedFilters($baseQuery, $request, $now);

        // 3. Accurate Server-Side Financial KPIs & Per-Status Counts (Bounded-Memory Chunking, Zero Full-Table Hydration)
        $rawStatusCounts = (clone $baseQuery)
            ->selectRaw('orders.status, COUNT(*) as total')
            ->groupBy('orders.status')
            ->pluck('total', 'status');

        $statusCounts = [];
        foreach (self::ALLOWED_STATUSES as $statusKey) {
            $statusCounts[$statusKey] = (int) ($rawStatusCounts[$statusKey] ?? 0);
        }

        $totalOrders = (int) $rawStatusCounts->sum();
        $successOrders = $statusCounts['paid'];
        $pendingOrders = $statusCounts['pending'];
        $failedOrders = $statusCounts['failed'];

        $giftOrdersCount = (clone $baseQuery)
            ->where('orders.status', 'paid')
            ->where('orders.is_gift', true)
            ->count();

        $netRevenueEgp = 0.0;
        $totalDiscountsEgp = 0.0;

        (clone $baseQuery)
            ->where('orders.status', 'paid')
            ->select([
                'orders.id',
                'orders.user_id',
                'orders.package_id',
                'orders.country_id',
                'orders.amount',
                'orders.currency',
                'orders.is_gift',
                'orders.gift_card_id',
            ])
            ->with([
                'package:id,egypt_price,arab_price,foreign_price',
                'country:id,code,currency_code,rate_to_usd',
                'giftCard:id,price',
                'user' => fn ($q) => $q->withTrashed()->select('id')->with([
                    'student' => fn ($sq) => $sq->withTrashed()->select('id', 'user_id', 'country_id')->with([
                        'country:id,code,currency_code,rate_to_usd',
                    ]),
                ]),
            ])
            ->chunkById(500, function ($chunk) use (&$netRevenueEgp, &$totalDiscountsEgp, $pricingService) {
                foreach ($chunk as $order) {
                    $calc = $this->calculateOrderFinancials($order, $pricingService);
                    $netRevenueEgp += $calc['after_egp'];
                    $totalDiscountsEgp += $calc['discount_egp'];
                }
            }, 'orders.id', 'id');

        $netRevenueEgp = round($netRevenueEgp, 2);
        $totalDiscountsEgp = round($totalDiscountsEgp, 2);
        $avgOrderValueEgp = $successOrders > 0 ? round($netRevenueEgp / $successOrders, 2) : 0.0;

        $stats = [
            'net_revenue_egp' => $netRevenueEgp,
            'total_discounts_egp' => $totalDiscountsEgp,
            'avg_order_value_egp' => $avgOrderValueEgp,
            'success_orders' => $successOrders,
            'pending_orders' => $pendingOrders,
            'failed_orders' => $failedOrders,
            'total_orders' => $totalOrders,
            'gift_orders_count' => $giftOrdersCount,
            'status_counts' => $statusCounts,
        ];

        // 4. Paginated Table Query (Soft-Delete Safe Eager Loading, Zero N+1)
        $listQuery = (clone $baseQuery)
            ->with([
                'package',
                'coupon',
                'country',
                'giftCard',
                'user' => fn ($q) => $q->withTrashed()->with([
                    'student' => fn ($sq) => $sq->withTrashed()->with('country'),
                ]),
            ]);

        $statusFilter = (string) $request->input('status', 'all');
        if (in_array($statusFilter, self::ALLOWED_STATUSES, true)) {
            $listQuery->where('orders.status', $statusFilter);
        }

        $requestedPerPage = (int) $request->input('per_page', 15);
        $perPage = in_array($requestedPerPage, self::ALLOWED_PER_PAGE, true) ? $requestedPerPage : 15;

        $orders = $listQuery
            ->latest('orders.id')
            ->paginate($perPage)
            ->withQueryString();

        // 5. Build XSS-Safe Structured Payload (Raw Numeric Values + Formatted Display Strings)
        $ordersPayload = [];
        $recentThreshold = $now->copy()->subHours(24);

        foreach ($orders->getCollection() as $order) {
            $user = $order->user;
            $userIsDeleted = ! $user || (method_exists($user, 'trashed') && $user->trashed());
            $student = $user?->student;
            $country = $order->country ?? $student?->country;
            $package = $order->package;
            $giftCard = $order->giftCard;
            $isGift = (bool) $order->is_gift;

            $userName = $userIsDeleted ? 'مستخدم محذوف' : (string) $user->name;
            $userEmail = $userIsDeleted
                ? ''
                : ($hideContact ? SensitiveDataService::DEFAULT_PLACEHOLDER : (string) ($user->email ?? ''));
            $userPhone = (! $userIsDeleted && $student && filled($student->phone))
                ? ($hideContact ? SensitiveDataService::DEFAULT_PLACEHOLDER : (string) $student->phone)
                : null;
            $userPhotoUrl = $userIsDeleted
                ? null
                : $this->formatProfilePhotoUrl($student?->getRawOriginal('profile_photo_path'));

            $calc = $this->calculateOrderFinancials($order, $pricingService);
            $beforeEgp = round($calc['before_egp'], 2);
            $afterEgp = round($calc['after_egp'], 2);
            $discountEgp = round($calc['discount_egp'], 2);
            $discountPercent = $beforeEgp > 0 ? (int) round(($discountEgp / $beforeEgp) * 100) : 0;
            $amountLocal = round((float) $order->amount, 2);

            $packageName = $package?->name
                ?? ($isGift ? 'بطاقة هدية' : 'باقة غير معروفة');
            $packageBaseMins = (int) ($package?->base_minutes ?? ($isGift ? ($giftCard?->minutes ?? 0) : 0));
            $packageBonusMins = (int) ($package?->bonus_minutes ?? 0);
            $packageValidityDays = (int) ($package?->validity_days ?? 0);
            $packageDesc = $package?->description
                ?? ($isGift && $giftCard?->occasion ? 'مناسبة الهدية: '.$giftCard->occasion : 'لا يوجد وصف متاح.');

            $gatewayLabel = $this->resolveGatewayLabel($order);
            $statusMeta = $this->resolveStatusMeta((string) $order->status);
            $createdAt = $order->created_at ? Carbon::parse($order->created_at) : null;
            $isNew = $createdAt ? $createdAt->gt($recentThreshold) : false;

            $mapped = [
                'order_id' => (int) $order->id,
                'user_id' => (int) $order->user_id,
                'transaction_id' => filled($order->transaction_id) ? (string) $order->transaction_id : null,
                'paymob_order_id' => filled($order->paymob_order_id) ? (string) $order->paymob_order_id : null,
                'gateway_label' => $gatewayLabel,
                'is_gift' => $isGift,
                'gift_recipient' => $isGift ? ($giftCard?->recipient_name ?? null) : null,
                'gift_occasion' => $isGift ? ($giftCard?->occasion ?? null) : null,
                'gift_coupon_code' => $isGift ? ($giftCard?->coupon_code ?? null) : null,
                'status' => (string) $order->status,
                'status_label' => $statusMeta['label'],
                'status_badge_class' => $statusMeta['badge_class'],
                'is_new' => $isNew,
                'user_name' => $userName,
                'user_email' => $userEmail,
                'user_phone' => $userPhone,
                'user_photo' => $userPhotoUrl,
                'user_initials' => mb_substr($userName, 0, 1, 'UTF-8'),
                'user_deleted' => $userIsDeleted,
                'country_name' => $country?->name ?? 'غير محدد',
                'currency' => $calc['currency'],
                'exchange_rate_raw' => $calc['rate'],
                'package_name' => $packageName,
                'package_base_minutes' => $packageBaseMins,
                'package_bonus_minutes' => $packageBonusMins,
                'package_validity_days' => $packageValidityDays,
                'package_description' => $packageDesc,
                'price_before_egp_raw' => $beforeEgp,
                'price_after_egp_raw' => $afterEgp,
                'discount_amount_egp_raw' => $discountEgp,
                'discount_percent_raw' => $discountPercent,
                'amount_local_raw' => $amountLocal,
                'price_before_egp' => number_format($beforeEgp, 2),
                'price_after_egp' => number_format($afterEgp, 2),
                'discount_amount_egp' => number_format($discountEgp, 2),
                'amount_local' => number_format($amountLocal, 2),
                'coupon_code' => $order->coupon?->code ?? null,
                'coupon_percent' => $order->coupon ? (float) $order->coupon->percent : null,
                'date_human' => $createdAt ? $createdAt->format('Y-m-d h:i A') : '—',
                'date_short' => $createdAt ? $createdAt->format('Y-m-d') : '—',
            ];

            $order->display = (object) $mapped;
            $ordersPayload[$order->id] = $mapped;
        }

        return view()->first(['dashboard.subscriptions', 'dashboard.Subscriptions'], [
            'orders' => $orders,
            'stats' => $stats,
            'ordersPayload' => $ordersPayload,
            'countries' => $countries,
            'packages' => $packages,
            'perPage' => $perPage,
            'allowedPerPage' => self::ALLOWED_PER_PAGE,
        ]);
    }

    private function applySharedFilters(Builder $query, Request $request, Carbon $now): void
    {
        // Order type filter (package vs gift card)
        $typeFilter = (string) $request->input('type', 'all');
        if ($typeFilter === 'gift') {
            $query->where('orders.is_gift', true);
        } elseif ($typeFilter === 'package') {
            $query->where(function (Builder $q) {
                $q->where('orders.is_gift', false)->orWhereNull('orders.is_gift');
            });
        }

        // Country filter (checks order.country_id or falls back to student's country_id)
        if ($request->filled('country_id') && $request->input('country_id') !== 'all') {
            $countryId = (int) $request->input('country_id');
            if ($countryId > 0) {
                $query->where(function (Builder $q) use ($countryId) {
                    $q->where('orders.country_id', $countryId)
                        ->orWhere(function (Builder $sub) use ($countryId) {
                            $sub->whereNull('orders.country_id')
                                ->whereHas('user', function (Builder $uq) use ($countryId) {
                                    $uq->withTrashed()->whereHas('student', function (Builder $sq) use ($countryId) {
                                        $sq->withTrashed()->where('country_id', $countryId);
                                    });
                                });
                        });
                });
            }
        }

        // Package filter
        if ($request->filled('package_id') && $request->input('package_id') !== 'all') {
            $packageId = (int) $request->input('package_id');
            if ($packageId > 0) {
                $query->where('orders.package_id', $packageId);
            }
        }

        // Date filters: explicit from_date / to_date OR quick period (today / month / year)
        $hasExplicitDates = false;
        if ($request->filled('from_date')) {
            $fromDate = trim((string) $request->input('from_date'));
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate) === 1) {
                $query->whereDate('orders.created_at', '>=', $fromDate);
                $hasExplicitDates = true;
            }
        }

        if ($request->filled('to_date')) {
            $toDate = trim((string) $request->input('to_date'));
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate) === 1) {
                $query->whereDate('orders.created_at', '<=', $toDate);
                $hasExplicitDates = true;
            }
        }

        if (! $hasExplicitDates) {
            $period = (string) $request->input('period', 'all');
            if (in_array($period, self::ALLOWED_PERIODS, true)) {
                if ($period === 'today') {
                    $query->whereBetween('orders.created_at', [$now->copy()->startOfDay(), $now->copy()->endOfDay()]);
                } elseif ($period === 'month') {
                    $query->whereBetween('orders.created_at', [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()]);
                } elseif ($period === 'year') {
                    $query->whereBetween('orders.created_at', [$now->copy()->startOfYear(), $now->copy()->endOfYear()]);
                }
            }
        }

        // Search filter (#ID/ID, transaction_id, paymob_order_id, student name/email/phone, coupon code)
        if ($request->filled('search')) {
            $rawSearch = trim((string) $request->input('search'));
            if ($rawSearch !== '') {
                $strippedNumeric = ltrim($rawSearch, '#');
                $isNumericId = ctype_digit($strippedNumeric) && (int) $strippedNumeric > 0;

                $query->where(function (Builder $q) use ($rawSearch, $strippedNumeric, $isNumericId) {
                    if ($isNumericId) {
                        $q->orWhere('orders.id', (int) $strippedNumeric);
                    }

                    $q->orWhere('orders.transaction_id', 'like', '%'.$rawSearch.'%')
                        ->orWhere('orders.paymob_order_id', 'like', '%'.$rawSearch.'%')
                        ->orWhereHas('coupon', function (Builder $cq) use ($rawSearch) {
                            $cq->where('code', 'like', '%'.$rawSearch.'%');
                        })
                        ->orWhereHas('user', function (Builder $uq) use ($rawSearch) {
                            $uq->withTrashed()->where(function (Builder $sub) use ($rawSearch) {
                                $sub->where('name', 'like', '%'.$rawSearch.'%')
                                    ->orWhere('email', 'like', '%'.$rawSearch.'%')
                                    ->orWhereHas('student', function (Builder $sq) use ($rawSearch) {
                                        $sq->withTrashed()->where('phone', 'like', '%'.$rawSearch.'%');
                                    });
                            });
                        });
                });
            }
        }
    }

    /**
     * @return array{before_egp: float, after_egp: float, discount_egp: float, rate: float, currency: string}
     */
    private function calculateOrderFinancials(Order $order, PricingEngineService $pricingService): array
    {
        $student = $order->user?->student;
        $country = $order->country ?? $student?->country;
        $currency = strtoupper(trim((string) ($order->currency ?: ($country?->currency_code ?: 'EGP'))));
        $rate = ($country && (float) $country->rate_to_usd > 0) ? (float) $country->rate_to_usd : 1.0;

        $amountLocal = (float) ($order->amount ?? 0);
        $afterEgp = ($currency === 'EGP')
            ? $amountLocal
            : ($rate > 0 ? ($amountLocal / $rate) : $amountLocal);

        $beforeEgp = 0.0;
        if ($order->package) {
            $region = $this->resolveOrderRegion($country, $currency, $pricingService);
            $beforeEgp = match ($region) {
                'egypt' => (float) ($order->package->egypt_price ?? 0),
                'arab' => (float) (($order->package->arab_price ?? 0) > 0 ? $order->package->arab_price : ($order->package->egypt_price ?? 0)),
                default => (float) (($order->package->foreign_price ?? 0) > 0 ? $order->package->foreign_price : ($order->package->egypt_price ?? 0)),
            };
        } elseif ($order->is_gift && $order->giftCard) {
            $giftPrice = (float) ($order->giftCard->price ?? 0);
            $beforeEgp = ($currency === 'EGP')
                ? $giftPrice
                : ($rate > 0 ? ($giftPrice / $rate) : $giftPrice);
        }

        $discountEgp = max(0.0, $beforeEgp - $afterEgp);

        return [
            'before_egp' => $beforeEgp,
            'after_egp' => $afterEgp,
            'discount_egp' => $discountEgp,
            'rate' => $rate,
            'currency' => $currency,
        ];
    }

    private function resolveOrderRegion(?Country $country, string $currency, PricingEngineService $pricingService): string
    {
        if ($country && filled($country->code)) {
            return $pricingService->getRegionFromCountryCode($country->code);
        }

        if ($currency === 'EGP') {
            return 'egypt';
        }

        if (in_array($currency, ['SAR', 'AED', 'QAR', 'KWD', 'JOD', 'OMR', 'BHD', 'LYD', 'DZD', 'MAD', 'TND', 'SDG', 'IQD', 'SYP', 'YER', 'LBP'], true)) {
            return 'arab';
        }

        return 'foreign';
    }

    private function resolveGatewayLabel(Order $order): string
    {
        if (filled($order->paymob_order_id)) {
            return 'Paymob';
        }

        if (filled($order->transaction_id)) {
            return 'XPay';
        }

        return 'بوابة الدفع الإلكترونية';
    }

    private function formatProfilePhotoUrl(?string $rawPath): ?string
    {
        if (! $rawPath) {
            return null;
        }

        if (filter_var($rawPath, FILTER_VALIDATE_URL)) {
            return $rawPath;
        }

        return asset('storage/'.ltrim($rawPath, '/'));
    }

    /**
     * @return array{label: string, badge_class: string}
     */
    private function resolveStatusMeta(string $status): array
    {
        return match ($status) {
            'paid' => ['label' => 'ناجحة', 'badge_class' => 'bg-success-subtle text-success border-success-subtle'],
            'pending' => ['label' => 'قيد الانتظار', 'badge_class' => 'bg-warning-subtle text-warning-emphasis border-warning-subtle'],
            'failed' => ['label' => 'فاشلة', 'badge_class' => 'bg-danger-subtle text-danger border-danger-subtle'],
            default => ['label' => $status, 'badge_class' => 'bg-secondary-subtle text-secondary border-secondary-subtle'],
        };
    }
}
