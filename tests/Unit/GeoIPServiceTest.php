<?php

namespace Tests\Unit;

use App\Services\GeoIPService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GeoIPServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        $this->app->instance('request', Request::create('/', 'GET', [], [], [], ['REMOTE_ADDR' => '127.0.0.1']));
    }

    public function test_public_ip_resolves_normalized_country_code_and_caches_for_24_hours(): void
    {
        Http::fake([
            'http://ip-api.com/json/41.44.10.10?fields=status,countryCode' => Http::sequence()
                ->push(['status' => 'success', 'countryCode' => ' sa '], 200)
                ->push(['status' => 'success', 'countryCode' => 'AE'], 200),
        ]);

        $first = GeoIPService::getCountryCode('41.44.10.10');
        $second = GeoIPService::getCountryCode('41.44.10.10');

        $this->assertSame('SA', $first);
        $this->assertSame('SA', $second);
        $this->assertSame('SA', Cache::get('geoip_country_code:'.sha1('41.44.10.10')));
        Http::assertSentCount(1);

        // Still cached after 23 hours
        $this->travel(23)->hours();
        $this->assertSame('SA', GeoIPService::getCountryCode('41.44.10.10'));
        Http::assertSentCount(1);

        // Expires after 24 hours and re-fetches
        $this->travel(2)->hours();
        $this->assertSame('AE', GeoIPService::getCountryCode('41.44.10.10'));
        Http::assertSentCount(2);
    }

    public function test_private_loopback_reserved_and_invalid_ips_skip_http_completely(): void
    {
        Http::fake();

        $invalidOrNonPublicIps = [
            '127.0.0.1',
            '::1',
            '10.0.0.1',
            '172.16.0.1',
            '192.168.1.10',
            '169.254.169.254',
            '0.0.0.0',
            'not-an-ip',
            '41.44.10.10/../../etc',
            '',
        ];

        foreach ($invalidOrNonPublicIps as $ip) {
            $this->assertSame('EG', GeoIPService::getCountryCode($ip), "Failed asserting fallback for IP: {$ip}");
        }

        Http::assertNothingSent();
    }

    public function test_external_http_500_falls_back_safely_without_caching_failure(): void
    {
        Http::fake([
            'http://ip-api.com/json/8.8.4.4?fields=status,countryCode' => Http::sequence()
                ->push('Internal Server Error', 500)
                ->push(['status' => 'success', 'countryCode' => 'US'], 200),
        ]);

        // First call gets 500 -> returns default EG and does NOT cache failure
        $this->assertSame('EG', GeoIPService::getCountryCode('8.8.4.4'));
        $this->assertNull(Cache::get('geoip_country_code:'.sha1('8.8.4.4')));
        Http::assertSentCount(1);

        // Second call recovers cleanly and caches US
        $this->assertSame('US', GeoIPService::getCountryCode('8.8.4.4'));
        $this->assertSame('US', Cache::get('geoip_country_code:'.sha1('8.8.4.4')));
        Http::assertSentCount(2);

        // Third call hits cache (0 additional HTTP requests)
        $this->assertSame('US', GeoIPService::getCountryCode('8.8.4.4'));
        Http::assertSentCount(2);
    }

    public function test_external_timeout_falls_back_safely_without_caching_failure(): void
    {
        $attempt = 0;

        Http::fake(function () use (&$attempt) {
            $attempt++;

            if ($attempt === 1) {
                throw new ConnectionException('Connection timed out');
            }

            return Http::response(['status' => 'success', 'countryCode' => 'gb'], 200);
        });

        // First call times out -> falls back to EG without caching failure
        $this->assertSame('EG', GeoIPService::getCountryCode('1.1.1.1'));
        $this->assertNull(Cache::get('geoip_country_code:'.sha1('1.1.1.1')));
        $this->assertSame(1, $attempt);

        // Second call succeeds and caches normalized uppercase GB
        $this->assertSame('GB', GeoIPService::getCountryCode('1.1.1.1'));
        $this->assertSame('GB', Cache::get('geoip_country_code:'.sha1('1.1.1.1')));
        $this->assertSame(2, $attempt);

        // Third call hits cache (no additional outbound request)
        $this->assertSame('GB', GeoIPService::getCountryCode('1.1.1.1'));
        $this->assertSame(2, $attempt);
    }

    public function test_ipv6_public_ip_is_url_encoded_in_outbound_request(): void
    {
        $ipv6 = '2001:4860:4860::8888';
        $encoded = rawurlencode($ipv6);

        Http::fake([
            "http://ip-api.com/json/{$encoded}?fields=status,countryCode" => Http::response([
                'status' => 'success',
                'countryCode' => 'US',
            ], 200),
        ]);

        $this->assertSame('US', GeoIPService::getCountryCode($ipv6));
        Http::assertSent(fn ($request) => $request->url() === "http://ip-api.com/json/{$encoded}?fields=status,countryCode");
    }

    public function test_cloudflare_valid_header_is_normalized_and_special_codes_are_ignored(): void
    {
        Http::fake();

        // Valid CF-IPCountry header returns immediately without HTTP
        $this->app->instance('request', Request::create('/', 'GET', [], [], [], [
            'REMOTE_ADDR' => '127.0.0.1',
            'HTTP_CF_IPCOUNTRY' => ' ae ',
        ]));

        $this->assertSame('AE', GeoIPService::getCountryCode());
        Http::assertNothingSent();

        // Cloudflare unknown/Tor placeholders ('XX', 'T1') are ignored and fall through safely
        $this->app->instance('request', Request::create('/', 'GET', [], [], [], [
            'REMOTE_ADDR' => '127.0.0.1',
            'HTTP_CF_IPCOUNTRY' => 'XX',
        ]));

        $this->assertSame('EG', GeoIPService::getCountryCode());
        Http::assertNothingSent();

        $this->app->instance('request', Request::create('/', 'GET', [], [], [], [
            'REMOTE_ADDR' => '127.0.0.1',
            'HTTP_CF_IPCOUNTRY' => 'T1',
        ]));

        $this->assertSame('EG', GeoIPService::getCountryCode());
        Http::assertNothingSent();
    }
}
