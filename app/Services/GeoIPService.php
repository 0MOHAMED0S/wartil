<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeoIPService
{
    private const DEFAULT_COUNTRY_CODE = 'EG';

    private const CACHE_KEY_PREFIX = 'geoip_country_code:';

    private const CACHE_TTL_HOURS = 24;

    private const HTTP_TIMEOUT_SECONDS = 3;

    public static function getCountryCode($ip = null)
    {
        try {
            $request = app()->bound('request') ? request() : null;
            $useRequestHeaders = $ip === null || ($request !== null && $ip === $request->ip());

            // 1. If behind Cloudflare on the active request, trust a valid CF-IPCountry header first
            if ($useRequestHeaders && $request !== null) {
                $cfCountry = self::normalizeCountryCode($request->header('CF-IPCountry'));
                if ($cfCountry !== null) {
                    return $cfCountry;
                }
            }

            // 2. Resolve the candidate IP (respecting explicit non-request IP arguments)
            $resolvedIp = $useRequestHeaders && $request !== null
                ? ($request->header('CF-Connecting-IP')
                    ?? $request->header('X-Forwarded-For')
                    ?? $ip
                    ?? $request->ip())
                : $ip;

            if (! is_string($resolvedIp)) {
                return self::DEFAULT_COUNTRY_CODE;
            }

            // Take the first client IP if X-Forwarded-For contains a chain
            if (str_contains($resolvedIp, ',')) {
                $resolvedIp = explode(',', $resolvedIp)[0];
            }

            $resolvedIp = trim($resolvedIp);

            // Reject invalid, loopback, private, and reserved IPs before any external HTTP call
            if (filter_var($resolvedIp, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                return self::DEFAULT_COUNTRY_CODE;
            }

            // 3. Return cached country code if available (24-hour TTL for successful lookups only)
            $cacheKey = self::CACHE_KEY_PREFIX.sha1($resolvedIp);
            $cachedCode = self::normalizeCountryCode(Cache::get($cacheKey));

            if ($cachedCode !== null) {
                return $cachedCode;
            }

            // 4. Query ip-api.com with encoded IP, restricted fields, and short timeout
            $countryCode = self::fetchCountryCodeFromIpApi($resolvedIp);

            if ($countryCode !== null) {
                Cache::put($cacheKey, $countryCode, now()->addHours(self::CACHE_TTL_HOURS));

                return $countryCode;
            }
        } catch (\Throwable $e) {
            Log::warning('GeoIPService error: '.$e->getMessage());
        }

        return self::DEFAULT_COUNTRY_CODE;
    }

    private static function fetchCountryCodeFromIpApi(string $ip): ?string
    {
        try {
            $response = Http::timeout(self::HTTP_TIMEOUT_SECONDS)->get(
                'http://ip-api.com/json/'.rawurlencode($ip).'?fields=status,countryCode'
            );

            if ($response->successful() && $response->json('status') === 'success') {
                return self::normalizeCountryCode($response->json('countryCode'));
            }
        } catch (\Throwable $e) {
            Log::warning('GeoIPService lookup failed: '.$e->getMessage());
        }

        return null;
    }

    private static function normalizeCountryCode(mixed $code): ?string
    {
        if (! is_string($code)) {
            return null;
        }

        $normalized = strtoupper(trim($code));

        if (preg_match('/^[A-Z]{2}$/', $normalized) !== 1) {
            return null;
        }

        // Ignore Cloudflare special non-country placeholders (Unknown / Tor)
        if (in_array($normalized, ['XX', 'T1'], true)) {
            return null;
        }

        return $normalized;
    }
}
