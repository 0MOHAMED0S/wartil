<?php

namespace App\Services;

use App\Models\Country;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class XPayService
{
    public const DEFAULT_ALLOWED_CURRENCIES = [
        'EGP',
        'USD',
        'EUR',
        'GBP',
        'SAR',
        'AED',
        'QAR',
        'KWD',
        'JOD',
        'OMR',
        'BHD',
        'LYD',
        'AUD',
        'CAD',
        'CNY',
    ];

    private const DEFAULT_SIGNATURE_HEADERS = [
        'XPay-Signature',
        'X-XPay-Signature',
        'X-Pay-Signature',
        'X-Signature',
    ];

    public function defaultCurrency(): string
    {
        $configured = strtoupper(trim((string) config('xpay.default_currency', 'EGP')));

        return $configured !== '' ? $configured : 'EGP';
    }

    public function normalizeCurrency(?string $currency): string
    {
        $normalized = strtoupper(trim((string) $currency));

        return $normalized !== '' ? $normalized : $this->defaultCurrency();
    }

    /**
     * @return list<string>
     */
    public function allowedCurrencies(): array
    {
        $configured = config('xpay.allowed_currencies');

        if (is_string($configured) && trim($configured) !== '') {
            $parsed = array_values(array_unique(array_filter(array_map(
                static fn (string $code): string => strtoupper(trim($code)),
                explode(',', $configured)
            ))));

            if ($parsed !== []) {
                return $parsed;
            }
        }

        if (is_array($configured) && $configured !== []) {
            $parsed = array_values(array_unique(array_filter(array_map(
                static fn ($code): string => strtoupper(trim((string) $code)),
                $configured
            ))));

            if ($parsed !== []) {
                return $parsed;
            }
        }

        return self::DEFAULT_ALLOWED_CURRENCIES;
    }

    /**
     * Resolve the normalized charge currency and accurately converted amount
     * BEFORE creating Order, XPay Price, and XPay Checkout Session so that
     * Price.currency === Session.currency === Order.currency always holds.
     *
     * @return array{currency: string, converted_amount: float, amount: float, rate: float}
     */
    public function resolveChargeDetails(float $basePrice, ?Country $country): array
    {
        $allowedCurrencies = $this->allowedCurrencies();
        $requestedCurrency = $this->normalizeCurrency($country?->currency_code);
        $countryRate = ($country && (float) $country->rate_to_usd > 0)
            ? (float) $country->rate_to_usd
            : 1.0;

        if (! in_array($requestedCurrency, $allowedCurrencies, true)) {
            $fallbackCurrency = $this->defaultCurrency();
            $fallbackRate = (float) (Country::whereRaw('UPPER(currency_code) = ?', [$fallbackCurrency])
                ->where('rate_to_usd', '>', 0)
                ->value('rate_to_usd') ?? 1.0);
            $convertedAmount = $basePrice * $fallbackRate;

            return [
                'currency' => $fallbackCurrency,
                'converted_amount' => $convertedAmount,
                'amount' => round($convertedAmount, 2),
                'rate' => $fallbackRate,
            ];
        }

        $convertedAmount = $basePrice * $countryRate;

        return [
            'currency' => $requestedCurrency,
            'converted_amount' => $convertedAmount,
            'amount' => round($convertedAmount, 2),
            'rate' => $countryRate,
        ];
    }

    /**
     * Create a payment request for XPay Variable Amount.
     *
     * @param  \App\Models\Order  $order
     * @param  \App\Models\User  $user
     * @return array|null
     */
    public function createPayment($order, $user, $redirectUrl = null)
    {
        try {
            $baseUrl = config('xpay.base_url') ?: 'https://api.xpay.app/';
            $endpoint = rtrim($baseUrl, '/').'/checkout/sessions';

            $chargeCurrency = $this->normalizeCurrency($order->currency);

            // Amount usually handled in the smallest unit (piasters/cents)
            $amountInCents = (int) round((float) $order->amount * 100);

            $finalRedirectUrl = $redirectUrl ?? (route('api.xpay.response').'?session_id={CHECKOUT_SESSION_ID}&order_id='.$order->id);

            $response = Http::timeout(15)->withHeaders([
                'Authorization' => 'Bearer '.config('xpay.secret_key'),
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])->post($endpoint, [
                'currency' => $chargeCurrency,
                'customerDetails' => [
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone ?? $user->studentProfile?->phone ?? '01000000000',
                ],
                'lineItems' => [
                    [
                        'priceData' => [
                            'currency' => $chargeCurrency,
                            'productData' => [
                                'name' => 'Order #'.$order->id,
                                'description' => 'Order Payment ID: '.$order->id,
                            ],
                            'unitAmount' => $amountInCents,
                        ],
                        'quantity' => 1,
                    ],
                ],
                'metadata' => [
                    'orderId' => (string) $order->id,
                ],
                'afterCompletion' => [
                    'type' => 'redirect',
                    'redirect' => [
                        'url' => $finalRedirectUrl,
                    ],
                ],
            ]);

            if ($response->successful()) {
                return $response->json();
            }

            Log::error('XPay API Error: '.$response->body(), [
                'order_id' => $order->id,
                'currency' => $chargeCurrency,
                'amount' => $order->amount,
                'status' => $response->status(),
            ]);

            return null;
        } catch (\Throwable $e) {
            Log::error('XPay Service Exception: '.$e->getMessage());

            return null;
        }
    }

    /**
     * Retrieve a checkout session directly from XPay to verify payment status server-to-server.
     */
    public function retrieveCheckoutSession(string $sessionId): ?array
    {
        $sessionId = trim($sessionId);

        if ($sessionId === '') {
            return null;
        }

        $secretKey = trim((string) config('xpay.secret_key', ''));

        if ($secretKey === '') {
            Log::error('XPay secret key is not configured; cannot verify checkout session.');

            return null;
        }

        try {
            $baseUrl = config('xpay.base_url') ?: 'https://api.xpay.app/';
            $endpoint = rtrim($baseUrl, '/').'/checkout/sessions/'.rawurlencode($sessionId);

            $response = Http::timeout(15)->withHeaders([
                'Authorization' => 'Bearer '.$secretKey,
                'Accept' => 'application/json',
            ])->get($endpoint);

            if ($response->successful()) {
                $data = $response->json();

                return is_array($data) ? $data : null;
            }

            Log::warning('XPay Retrieve Session Error', [
                'session_id' => $sessionId,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return null;
        } catch (\Throwable $e) {
            Log::error('XPay Retrieve Session Exception: '.$e->getMessage(), [
                'session_id' => $sessionId,
            ]);

            return null;
        }
    }

    /**
     * Verify incoming XPay webhook HMAC-SHA256 signature in constant time.
     *
     * Supports both:
     * 1. Timestamped Stripe/XPay format: `t=<unix_ts>,v1=<hmac_sha256(t.rawBody)>`
     * 2. Direct raw-body HMAC format: `<hmac_sha256(rawBody)>` or `sha256=<hmac_sha256(rawBody)>`
     */
    public function verifyWebhookSignature(Request $request): bool
    {
        $secret = trim((string) config('xpay.webhook_secret', ''));

        if ($secret === '') {
            return false;
        }

        $signatureHeader = $this->extractSignatureHeader($request);

        if ($signatureHeader === null || $signatureHeader === '') {
            return false;
        }

        $rawBody = $request->getContent();
        $tolerance = (int) config('xpay.webhook_tolerance', 300);

        // Format 1: Timestamped header (e.g. "t=1730000000,v1=<hex>")
        if (str_contains($signatureHeader, 'v1=')) {
            $timestamp = null;
            $signatures = [];

            foreach (explode(',', $signatureHeader) as $part) {
                $kv = explode('=', trim($part), 2);
                if (count($kv) !== 2) {
                    continue;
                }

                $key = strtolower(trim($kv[0]));
                $value = trim($kv[1]);

                if ($key === 't' && ctype_digit($value)) {
                    $timestamp = (int) $value;
                } elseif ($key === 'v1' && $value !== '') {
                    $signatures[] = $value;
                }
            }

            if ($timestamp === null || $signatures === []) {
                return false;
            }

            if ($tolerance > 0 && abs(now()->timestamp - $timestamp) > $tolerance) {
                return false;
            }

            $expected = hash_hmac('sha256', "{$timestamp}.{$rawBody}", $secret);

            foreach ($signatures as $candidate) {
                $normalized = strtolower(preg_replace('/^sha256=/i', '', $candidate));
                if (ctype_xdigit($normalized) && hash_equals($expected, $normalized)) {
                    return true;
                }
            }

            return false;
        }

        // Format 2: Direct HMAC-SHA256 hex digest (with optional "sha256=" prefix)
        $normalized = strtolower(trim((string) preg_replace('/^sha256=/i', '', trim($signatureHeader))));

        if (! ctype_xdigit($normalized) || strlen($normalized) !== 64) {
            return false;
        }

        // Optional separate XPay-Timestamp header support
        $timestampHeader = $request->header('XPay-Timestamp') ?? $request->header('X-XPay-Timestamp');
        if (is_string($timestampHeader) && ctype_digit(trim($timestampHeader))) {
            $timestamp = (int) trim($timestampHeader);

            if ($tolerance > 0 && abs(now()->timestamp - $timestamp) > $tolerance) {
                return false;
            }

            $expectedWithTimestamp = hash_hmac('sha256', "{$timestamp}.{$rawBody}", $secret);
            if (hash_equals($expectedWithTimestamp, $normalized)) {
                return true;
            }
        }

        $expected = hash_hmac('sha256', $rawBody, $secret);

        return hash_equals($expected, $normalized);
    }

    private function extractSignatureHeader(Request $request): ?string
    {
        $configuredHeader = trim((string) config('xpay.webhook_signature_header', ''));
        $headersToCheck = $configuredHeader !== ''
            ? array_merge([$configuredHeader], self::DEFAULT_SIGNATURE_HEADERS)
            : self::DEFAULT_SIGNATURE_HEADERS;

        foreach ($headersToCheck as $headerName) {
            $value = $request->header($headerName);
            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }
        }

        return null;
    }
}
