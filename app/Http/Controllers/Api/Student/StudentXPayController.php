<?php

namespace App\Http\Controllers\Api\Student;

use App\Events\NewOrderPaid;
use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Package;
use App\Models\Student;
use App\Models\User;
use App\Models\UserDeviceToken;
use App\Models\UserPackage;
use App\Notifications\DynamicNotification;
use App\Services\NotificationCenterService;
use App\Services\PricingEngineService;
use App\Services\XPayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

class StudentXPayController extends Controller
{
    public function buyPackage(Request $request, XPayService $xpayService)
    {
        $request->validate([
            'package_id' => 'required|exists:packages,id',
            'coupon' => 'nullable|string',
        ]);

        try {
            $user = auth()->user();
            $package = Package::findOrFail($request->package_id);

            $hasActive = UserPackage::where('user_id', $user->id)
                ->where('package_id', $package->id)
                ->where('status', 'active')
                ->where('expires_at', '>', now())
                ->exists();

            if ($hasActive) {
                return response()->json(['error' => 'لديك باقة نشطة بالفعل.'], 400);
            }

            $country = $user->country;
            $studentProfile = $user->studentProfile ?? $user->student ?? new Student;
            $pricingService = app(PricingEngineService::class);
            $basePrice = $pricingService->getFinalPackagePriceUsd($package, $studentProfile);

            $charge = $xpayService->resolveChargeDetails($basePrice, $country);
            $currency = $charge['currency'];
            $convertedPrice = $charge['converted_amount'];

            $discountAmount = 0;
            $couponId = null;
            $rawCoupon = $request->input('coupon');
            $couponCode = is_string($rawCoupon) ? trim($rawCoupon) : null;

            if ($couponCode !== null && $couponCode !== '') {
                $coupon = Coupon::whereRaw('UPPER(code) = ?', [strtoupper($couponCode)])
                    ->where('status', 'active')
                    ->first();

                if (
                    ! $coupon
                    || ($coupon->expiry_date && $coupon->expiry_date->copy()->endOfDay()->isPast())
                    || ($coupon->used >= $coupon->limit)
                ) {
                    return response()->json(['error' => 'كود الخصم غير صحيح أو منتهي الصلاحية.'], 422);
                }

                if ($convertedPrice > 0) {
                    $couponId = $coupon->id;
                    $couponPercent = max(0.0, min(100.0, (float) ($coupon->percent ?? 0)));
                    $discountAmount = ($convertedPrice * $couponPercent) / 100;
                }
            }

            $finalPriceToPay = max($convertedPrice - $discountAmount, 0);
            $finalPriceToPay = round($finalPriceToPay, 2);

            if ($finalPriceToPay <= 0) {
                return DB::transaction(function () use ($user, $package, $couponId) {
                    $alreadyActive = UserPackage::where('user_id', $user->id)
                        ->where('package_id', $package->id)
                        ->where('status', 'active')
                        ->where('expires_at', '>', now())
                        ->lockForUpdate()
                        ->exists();

                    if ($alreadyActive) {
                        return response()->json(['error' => 'لديك باقة نشطة بالفعل.'], 400);
                    }

                    if ($couponId) {
                        $lockedCoupon = Coupon::whereKey($couponId)->lockForUpdate()->first();

                        if (
                            ! $lockedCoupon
                            || $lockedCoupon->status !== 'active'
                            || ($lockedCoupon->expiry_date && $lockedCoupon->expiry_date->copy()->endOfDay()->isPast())
                            || ($lockedCoupon->used >= $lockedCoupon->limit)
                        ) {
                            return response()->json(['error' => 'كود الخصم غير صحيح أو منتهي الصلاحية.'], 422);
                        }

                        $lockedCoupon->increment('used');
                    }

                    UserPackage::create([
                        'user_id' => $user->id,
                        'package_id' => $package->id,
                        'remaining_minutes' => $package->base_minutes + ($package->bonus_minutes ?? 0),
                        'expires_at' => now()->addDays($package->validity_days),
                        'status' => 'active',
                    ]);

                    return response()->json([
                        'message' => 'تم تفعيل الباقة بنجاح مجاناً باستخدام الكوبون.',
                        'redirect_url' => route('payment.success'),
                    ]);
                });
            }

            $order = Order::create([
                'user_id' => $user->id,
                'package_id' => $package->id,
                'coupon_id' => $couponId,
                'country_id' => optional($country)->id,
                'amount' => $finalPriceToPay,
                'currency' => strtoupper($currency),
                'status' => 'pending',
            ]);

            $payment = $xpayService->createPayment($order, $user);

            // New XPay API returns 'url' directly
            if (isset($payment['url'])) {
                return response()->json([
                    'payment_url' => $payment['url'],
                    'order_id' => $order->id,
                    'data' => $payment,
                ]);
            }

            // Fallback for old API if still active for some reason
            if (isset($payment['data']['iframe_url'])) {
                return response()->json([
                    'payment_url' => $payment['data']['iframe_url'],
                    'order_id' => $order->id,
                    'data' => $payment,
                ]);
            }

            $order->update(['status' => 'failed']);

            return response()->json([
                'error' => 'فشل في إنشاء طلب الدفع عبر XPay',
                'debug' => config('app.debug') ? $payment : null,
            ], 400);
        } catch (\Throwable $e) {
            Log::error('XPay Purchase Error: '.$e->getMessage());

            return response()->json(['error' => 'حدث خطأ غير متوقع أثناء معالجة الطلب.'], 500);
        }
    }

    private function fulfillOrder($orderId, $transactionId = null): bool
    {
        $fulfilledOrder = DB::transaction(function () use ($orderId, $transactionId) {
            $order = Order::with(['user', 'package', 'giftCard'])
                ->whereKey($orderId)
                ->lockForUpdate()
                ->first();

            if (! $order || $order->status === 'paid') {
                return null;
            }

            $order->update([
                'status' => 'paid',
                'transaction_id' => $transactionId ?? $order->transaction_id,
            ]);

            if ($order->is_gift) {
                $giftCard = $order->giftCard;
                if ($giftCard) {
                    $couponCode = 'GFT-'.strtoupper(Str::random(6));
                    $giftCard->update([
                        'payment_status' => 'paid',
                        'coupon_code' => $couponCode,
                    ]);
                    Log::info("Gift Order #{$order->id} paid successfully via XPay. Gift Code generated: {$couponCode}");
                }
            } else {
                if ($order->coupon_id) {
                    $coupon = Coupon::whereKey($order->coupon_id)->lockForUpdate()->first();
                    if ($coupon) {
                        $coupon->increment('used');
                        Log::info("Coupon ID {$coupon->id} usage incremented for Order #{$order->id}");
                    }
                }

                $package = $order->package;
                if ($package) {
                    UserPackage::create([
                        'user_id' => $order->user_id,
                        'package_id' => $order->package_id,
                        'remaining_minutes' => $package->base_minutes + ($package->bonus_minutes ?? 0),
                        'expires_at' => now()->addDays($package->validity_days),
                        'status' => 'active',
                    ]);
                }

                Log::info("Order #{$order->id} fulfilled successfully via XPay.");
            }

            return $order;
        });

        if (! $fulfilledOrder) {
            return false;
        }

        try {
            if ($fulfilledOrder->user) {
                $package = $fulfilledOrder->package;
                $packageName = (string) ($package->name ?? 'الباقة');
                $totalMinutes = $package
                    ? ((int) ($package->base_minutes ?? 0) + (int) ($package->bonus_minutes ?? 0))
                    : 0;

                if ($fulfilledOrder->is_gift) {
                    $title = 'تم تأكيد شراء بطاقة الهدية ✅';
                    $body = "تم تأكيد دفع هديتك ({$packageName}) بنجاح وهي جاهزة الآن للمشاركة.";
                } else {
                    $title = 'تم شحن رصيدك بنجاح ✅';
                    $body = $totalMinutes > 0
                        ? "تم تفعيل {$packageName} وإضافة {$totalMinutes} دقيقة إلى محفظتك بنجاح."
                        : "تم تأكيد اشتراكك في {$packageName} بنجاح.";
                }

                app(NotificationCenterService::class)->notifyUser(
                    $fulfilledOrder->user,
                    'wallet_recharged',
                    $title,
                    $body,
                    [
                        'target_id' => (string) $fulfilledOrder->id,
                        'order_id' => $fulfilledOrder->id,
                        'package_id' => $fulfilledOrder->package_id,
                        'package_name' => $packageName,
                        'minutes' => $totalMinutes,
                        'amount' => (float) $fulfilledOrder->amount,
                        'currency' => (string) $fulfilledOrder->currency,
                        'is_gift' => (bool) $fulfilledOrder->is_gift,
                    ],
                    [
                        'channel_id' => 'wartil_finance',
                        'app_type' => UserDeviceToken::APP_STUDENT,
                    ]
                );
            }
        } catch (\Throwable $studentNotifyError) {
            Log::warning('Student Wallet Recharged Notification Error', [
                'order_id' => $fulfilledOrder->id,
                'error' => $studentNotifyError->getMessage(),
            ]);
        }

        try {
            $admins = User::where('role', 'admin')->get();

            if ($admins->count() > 0) {
                $studentName = $fulfilledOrder->user->name ?? 'طالب';
                $packageName = $fulfilledOrder->package->name ?? 'باقة';

                $notificationData = [
                    'order_id' => $fulfilledOrder->id,
                    'student_name' => $studentName,
                    'package_name' => $packageName,
                    'amount' => $fulfilledOrder->amount,
                    'currency' => $fulfilledOrder->currency,
                ];

                Notification::send($admins, new DynamicNotification(
                    'عملية شراء جديدة 💰',
                    "قام الطالب {$studentName} بشراء {$packageName} بنجاح عبر XPay.",
                    'new_order',
                    $notificationData
                ));

                foreach ($admins as $admin) {
                    broadcast(new NewOrderPaid($admin->id, $notificationData));
                }
            }
        } catch (\Throwable $e) {
            Log::error('Admin Order Notification Error: '.$e->getMessage());
        }

        return true;
    }

    public function handleCallback(Request $request, XPayService $xpayService)
    {
        if (! $xpayService->verifyWebhookSignature($request)) {
            Log::warning('XPay Webhook Invalid Signature', [
                'ip' => $request->ip(),
                'has_secret' => trim((string) config('xpay.webhook_secret', '')) !== '',
                'has_signature_header' => (bool) ($request->header('XPay-Signature')
                    ?? $request->header('X-XPay-Signature')
                    ?? $request->header('X-Pay-Signature')
                    ?? $request->header('X-Signature')),
            ]);

            return response('Invalid signature', 401);
        }

        $payload = $request->all();
        Log::info('XPay Webhook Callback Payload:', $payload);

        $orderId = null;

        // New API Structure: check metadata
        if (isset($payload['data']['object']['metadata']['orderId'])) {
            $orderId = $payload['data']['object']['metadata']['orderId'];
        } elseif (isset($payload['metadata']['orderId'])) {
            $orderId = $payload['metadata']['orderId'];
        }

        // Old API Structure / custom_fields fallback
        if (! $orderId && isset($payload['custom_fields']) && is_array($payload['custom_fields'])) {
            foreach ($payload['custom_fields'] as $field) {
                if (! is_array($field)) {
                    continue;
                }
                $label = $field['field_label'] ?? $field['custom_field_label'] ?? '';
                $value = $field['field_value'] ?? $field['custom_field_value'] ?? null;
                if (is_string($label) && (strtolower($label) === 'order id' || strtolower($label) === 'order_id')) {
                    $orderId = $value;
                    break;
                }
            }
        }

        if (! $orderId) {
            $orderId = $payload['order_id'] ?? $request->query('order_id');
        }

        // Check new API paymentStatus or old transactionStatus
        $rawPaymentStatus = $payload['data']['object']['paymentStatus'] ?? $payload['paymentStatus'] ?? null;
        $rawTransactionStatus = $payload['transaction_status'] ?? $payload['status'] ?? null;
        $transactionId = $payload['transaction_uuid']
            ?? $payload['transaction_id']
            ?? $payload['data']['object']['paymentIntentId']
            ?? $payload['data']['object']['id']
            ?? null;

        $paymentStatus = is_scalar($rawPaymentStatus) ? strtolower(trim((string) $rawPaymentStatus)) : '';
        $transactionStatus = is_scalar($rawTransactionStatus) ? strtoupper(trim((string) $rawTransactionStatus)) : '';

        $isSuccessful = $paymentStatus === 'paid' || $transactionStatus === 'SUCCESSFUL';

        if ($isSuccessful && $orderId) {
            $this->fulfillOrder($orderId, $transactionId);
        }

        return response('OK');
    }

    public function handleResponse(Request $request, XPayService $xpayService)
    {
        $data = $request->all();
        $status = $data['transaction_status'] ?? $data['status'] ?? null;
        $orderId = $data['order_id'] ?? $request->query('order_id');
        $sessionId = $data['session_id'] ?? $request->query('session_id');
        $transactionId = $data['transaction_uuid'] ?? null;

        $normalizedStatus = is_scalar($status) ? strtolower(trim((string) $status)) : '';
        $explicitlyFailed = $normalizedStatus !== ''
            && ! in_array($normalizedStatus, ['paid', 'successful'], true);

        $order = (is_scalar($orderId) && trim((string) $orderId) !== '')
            ? Order::find($orderId)
            : null;

        // Case A: Order was already verified and fulfilled by the signed webhook
        if ($order && $order->status === 'paid' && ! $explicitlyFailed) {
            return response()->json([
                'status' => 'true',
                'message' => 'تمت عملية الدفع بنجاح',
                'data' => [
                    'order_id' => $orderId,
                    'transaction_id' => $transactionId,
                ],
            ], 200);
        }

        // Case B: Pending order with session_id -> verify server-to-server with XPay API
        $cleanSessionId = is_scalar($sessionId) ? trim((string) $sessionId) : '';
        if (
            $order
            && ! $explicitlyFailed
            && $cleanSessionId !== ''
            && ! str_contains($cleanSessionId, '{')
            && ! str_contains($cleanSessionId, '}')
        ) {
            $session = $xpayService->retrieveCheckoutSession($cleanSessionId);
            $sessionObject = is_array($session)
                ? ($session['data']['object'] ?? $session['data'] ?? $session)
                : null;

            if (is_array($sessionObject) && $this->isVerifiedPaidSession($sessionObject, $order)) {
                $verifiedTransactionId = $transactionId
                    ?? $sessionObject['paymentIntentId']
                    ?? $sessionObject['id']
                    ?? $cleanSessionId;

                $this->fulfillOrder($order->id, $verifiedTransactionId);

                return response()->json([
                    'status' => 'true',
                    'message' => 'تمت عملية الدفع بنجاح',
                    'data' => [
                        'order_id' => $orderId,
                        'transaction_id' => $transactionId,
                    ],
                ], 200);
            }

            Log::warning('XPay Redirect Session Verification Failed', [
                'order_id' => $order->id,
                'session_id' => $cleanSessionId,
                'ip' => $request->ip(),
            ]);
        }

        // Case C: Forged, unverified, failed, or cancelled redirect
        Log::warning('XPay Payment Response Error:', [
            'received_data' => $data,
            'status_extracted' => $status,
            'order_id_extracted' => $orderId,
            'ip' => $request->ip(),
        ]);

        return response()->json([
            'status' => 'false',
            'message' => 'فشلت عملية الدفع أو تم إلغاؤها',
            'received_status' => $status,
        ], 400);
    }

    private function isVerifiedPaidSession(array $sessionObject, Order $order): bool
    {
        $rawPaymentStatus = $sessionObject['paymentStatus'] ?? null;
        $rawTransactionStatus = $sessionObject['transaction_status'] ?? null;

        $paymentStatus = is_scalar($rawPaymentStatus) ? strtolower(trim((string) $rawPaymentStatus)) : '';
        $transactionStatus = is_scalar($rawTransactionStatus) ? strtoupper(trim((string) $rawTransactionStatus)) : '';

        if ($paymentStatus !== 'paid' && $transactionStatus !== 'SUCCESSFUL') {
            return false;
        }

        $remoteOrderId = $sessionObject['metadata']['orderId']
            ?? $sessionObject['metadata']['order_id']
            ?? null;

        if (! is_scalar($remoteOrderId) || (string) $remoteOrderId !== (string) $order->id) {
            return false;
        }

        $expectedUnitAmount = (int) round((float) $order->amount * 100);
        $remoteAmount = $sessionObject['amountTotal'] ?? $sessionObject['amount_total'] ?? null;
        if ($remoteAmount !== null && (! is_numeric($remoteAmount) || (int) round((float) $remoteAmount) !== $expectedUnitAmount)) {
            return false;
        }

        $remoteCurrency = $sessionObject['currency'] ?? null;
        if ($remoteCurrency !== null && (! is_scalar($remoteCurrency) || strtoupper(trim((string) $remoteCurrency)) !== strtoupper((string) $order->currency))) {
            return false;
        }

        return true;
    }
}
