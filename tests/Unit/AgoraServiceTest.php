<?php

namespace Tests\Unit;

use App\Services\AgoraService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Peterujah\Agora\Privileges;
use Peterujah\Agora\Util;
use Tests\TestCase;

class AgoraServiceTest extends TestCase
{
    private const TEST_APP_ID = '0123456789abcdef0123456789abcdef';

    private const TEST_APP_CERT = 'fedcba9876543210fedcba9876543210';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.agora.app_id' => self::TEST_APP_ID,
            'services.agora.app_certificate' => self::TEST_APP_CERT,
            'services.agora.customer_id' => 'cust_id_123',
            'services.agora.customer_certificate' => 'cust_secret_456',
            'services.agora.recorder_uid' => 2000000999,
            'services.agora.timeout' => 10,
            'services.agora.storage_vendor' => 11,
            'services.agora.storage_region' => 0,
            'services.agora.storage_bucket' => 'wartil-recordings',
            'services.agora.storage_access_key' => 'r2_access_key',
            'services.agora.storage_secret_key' => 'r2_secret_key',
            'services.agora.storage_endpoint' => 'https://r2.example.com',
            'services.agora.public_url' => 'https://cdn.wartil.com',
        ]);
    }

    private function unpackToken(string $token): array
    {
        $this->assertStringStartsWith('007', $token);
        $raw = zlib_decode(base64_decode(substr($token, 3)));
        Util::unpackString($raw); // signature
        $appId = Util::unpackString($raw);
        $issueTs = Util::unpackUint32($raw);
        $expire = Util::unpackUint32($raw);
        Util::unpackUint32($raw); // salt
        Util::unpackUint16($raw); // serviceCount
        Util::unpackUint16($raw); // serviceType
        $privileges = Util::unpackMapUint32($raw);
        $channel = Util::unpackString($raw);
        $account = Util::unpackString($raw);

        return [
            'appId' => $appId,
            'issueTs' => $issueTs,
            'expire' => $expire,
            'privileges' => $privileges,
            'channel' => $channel,
            'account' => $account,
        ];
    }

    public function test_generates_valid_007_tokens_for_publisher_and_subscriber_with_exact_relative_ttl(): void
    {
        $service = new AgoraService;

        $pubToken = $service->generateToken('private_call_42_7_1700000000', 42, 'publisher', 630);
        $this->assertNotNull($pubToken);
        $pub = $this->unpackToken($pubToken);

        $this->assertSame(self::TEST_APP_ID, $pub['appId']);
        $this->assertSame('private_call_42_7_1700000000', $pub['channel']);
        $this->assertSame('42', $pub['account']);
        $this->assertSame(630, $pub['expire']);
        $this->assertSame([
            Privileges::RTC_JOIN_CHANNEL => 630,
            Privileges::RTC_PUBLISH_AUDIO_STREAM => 630,
            Privileges::RTC_PUBLISH_VIDEO_STREAM => 630,
            Privileges::RTC_PUBLISH_DATA_STREAM => 630,
        ], $pub['privileges']);

        $subToken = $service->generateToken('recitation_abc123', '99', 'subscriber', 900);
        $this->assertNotNull($subToken);
        $sub = $this->unpackToken($subToken);

        $this->assertSame('recitation_abc123', $sub['channel']);
        $this->assertSame('99', $sub['account']);
        $this->assertSame(900, $sub['expire']);
        $this->assertSame([
            Privileges::RTC_JOIN_CHANNEL => 900,
        ], $sub['privileges']);
    }

    public function test_ttl_bounds_clamping_default_and_max_24_hours(): void
    {
        $service = new AgoraService;

        // Default when null or non-positive => 3600s
        $default = $this->unpackToken($service->generateToken('chan_def', 1, 'host'));
        $zero = $this->unpackToken($service->generateToken('chan_zero', 1, 'host', 0));
        $negative = $this->unpackToken($service->generateToken('chan_neg', 1, 'host', -50));

        $this->assertSame(3600, $default['expire']);
        $this->assertSame(3600, $zero['expire']);
        $this->assertSame(3600, $negative['expire']);

        // Clamped to Agora's 24h max (86400s)
        $max = $this->unpackToken($service->generateToken('chan_max', 1, 'publisher', 500000));
        $this->assertSame(86400, $max['expire']);
        $this->assertSame(86400, $max['privileges'][Privileges::RTC_JOIN_CHANNEL]);
    }

    public function test_channel_name_and_uid_validation_and_missing_credentials_fail_gracefully(): void
    {
        $service = new AgoraService;

        // Invalid channel names
        $this->assertFalse(AgoraService::isValidChannelName(''));
        $this->assertFalse(AgoraService::isValidChannelName(str_repeat('a', 65)));
        $this->assertFalse(AgoraService::isValidChannelName('قناة_عربية'));
        $this->assertFalse(AgoraService::isValidChannelName('bad/channel'));
        $this->assertTrue(AgoraService::isValidChannelName(str_repeat('a', 64)));

        $this->assertNull($service->generateToken('', 10, 'publisher'));
        $this->assertNull($service->generateToken(str_repeat('x', 65), 10, 'publisher'));
        $this->assertNull($service->generateToken('invalid/slash', 10, 'publisher'));

        // Invalid UIDs
        $this->assertNull($service->generateToken('valid_channel', -1, 'publisher'));
        $this->assertNull($service->generateToken('valid_channel', 5000000000, 'publisher'));
        $this->assertNull($service->generateToken('valid_channel', '', 'publisher'));

        // Recorder UID is high-range and valid
        $this->assertSame(2000000999, AgoraService::recorderUid());
        $this->assertNotNull($service->generateToken('valid_channel', AgoraService::recorderUid(), 'publisher'));

        // Missing or malformed Agora credentials fail gracefully (null, no fatal exception)
        config(['services.agora.app_id' => '']);
        $this->assertNull($service->generateToken('valid_channel', 10, 'publisher'));

        config(['services.agora.app_id' => 'not-32-hex', 'services.agora.app_certificate' => self::TEST_APP_CERT]);
        $this->assertNull($service->generateToken('valid_channel', 10, 'publisher'));
    }

    public function test_cloud_recording_acquire_start_query_stop_and_url_building(): void
    {
        $base = 'https://api.agora.io/v1/apps/'.self::TEST_APP_ID.'/cloud_recording';
        $expectedBasic = 'Basic '.base64_encode('cust_id_123:cust_secret_456');

        Http::fake([
            "{$base}/acquire" => Http::response(['resourceId' => 'res_abc_123'], 200),
            "{$base}/resourceid/res_abc_123/mode/mix/start" => Http::response(['sid' => 'sid_xyz_789'], 200),
            "{$base}/resourceid/res_abc_123/sid/sid_xyz_789/mode/mix/query" => Http::response([
                'serverResponse' => ['status' => 5],
            ], 200),
            "{$base}/resourceid/res_abc_123/sid/sid_xyz_789/mode/mix/stop" => Http::response([
                'serverResponse' => [
                    'fileList' => [
                        ['fileName' => 'records/sessions/sid_xyz_789_chan_rec.m3u8'],
                    ],
                ],
            ], 200),
        ]);

        $service = new AgoraService;
        $recorderUid = AgoraService::recorderUid();
        $recorderToken = $service->generateToken('chan_rec', $recorderUid, 'publisher', 630);

        $resourceId = $service->acquire('chan_rec', $recorderUid);
        $this->assertSame('res_abc_123', $resourceId);

        $sid = $service->start($resourceId, 'chan_rec', $recorderToken, $recorderUid);
        $this->assertSame('sid_xyz_789', $sid);

        $status = $service->query($resourceId, $sid);
        $this->assertSame(5, $status['serverResponse']['status']);

        $fileName = $service->stop($resourceId, $sid, 'chan_rec', $recorderUid);
        $this->assertSame('records/sessions/sid_xyz_789_chan_rec.m3u8', $fileName);

        // Verify Basic Auth, audio+video streamTypes=2, and storage config were sent
        Http::assertSent(fn ($req) => $req->url() === "{$base}/acquire"
            && $req->hasHeader('Authorization', $expectedBasic)
            && $req->data()['uid'] === (string) $recorderUid);

        Http::assertSent(fn ($req) => $req->url() === "{$base}/resourceid/res_abc_123/mode/mix/start"
            && $req->hasHeader('Authorization', $expectedBasic)
            && $req->data()['clientRequest']['recordingConfig']['streamTypes'] === 2
            && $req->data()['clientRequest']['storageConfig']['bucket'] === 'wartil-recordings'
            && $req->data()['clientRequest']['storageConfig']['extensionParams']['endpoint'] === 'https://r2.example.com');

        // Verify URL builder with public_url and fallback storage_endpoint (no double https://)
        $this->assertSame(
            'https://cdn.wartil.com/records/sessions/sid_xyz_789_chan_rec.m3u8',
            AgoraService::buildRecordingUrl($sid, 'chan_rec', $fileName)
        );

        config(['services.agora.public_url' => '']);
        $this->assertSame(
            'https://r2.example.com/wartil-recordings/records/sessions/sid_xyz_789_chan_rec.m3u8',
            AgoraService::buildRecordingUrl($sid, 'chan_rec', $fileName)
        );
    }

    public function test_cloud_recording_handles_404_500_and_timeouts_gracefully(): void
    {
        $base = 'https://api.agora.io/v1/apps/'.self::TEST_APP_ID.'/cloud_recording';

        Http::fake([
            "{$base}/acquire" => Http::response('Gateway Error', 500),
            "{$base}/resourceid/res_404/sid/sid_404/mode/mix/stop" => Http::response([
                'code' => 404,
                'reason' => 'failed to find worker',
            ], 404),
            "{$base}/resourceid/res_timeout/sid/sid_timeout/mode/mix/stop" => function () {
                throw new ConnectionException('Agora REST timeout');
            },
        ]);

        $service = new AgoraService;

        $this->assertNull($service->acquire('chan_err', AgoraService::recorderUid()));
        $this->assertNull($service->stop('res_404', 'sid_404', 'chan_err', AgoraService::recorderUid()));
        $this->assertNull($service->stop('res_timeout', 'sid_timeout', 'chan_err', AgoraService::recorderUid()));
    }
}

