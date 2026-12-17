<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Peterujah\Agora\Agora;
use Peterujah\Agora\Builders\RtcToken;
use Peterujah\Agora\Roles;
use Peterujah\Agora\User;

class AgoraService
{
    public const DEFAULT_TOKEN_EXPIRE_SECONDS = 3600;

    public const MAX_TOKEN_EXPIRE_SECONDS = 86400;

    public const RECORDER_UID = 2000000999;

    private const MAX_UID = 4294967295;

    private const CHANNEL_NAME_REGEX = '/^[a-zA-Z0-9!#$%&()+\-:;<=.>?@\[\]^_{}|~, ]{1,64}$/';

    protected $appId;

    protected $customerId;

    protected $customerSecret;

    protected $baseUrl;

    protected int $timeout;

    public function __construct()
    {
        $this->appId = (string) config('services.agora.app_id', '');
        $this->customerId = (string) config('services.agora.customer_id', '');
        $this->customerSecret = (string) config('services.agora.customer_certificate', '');
        $this->timeout = max(3, (int) config('services.agora.timeout', 15));

        $this->baseUrl = "https://api.agora.io/v1/apps/{$this->appId}/cloud_recording";
    }

    private function refreshConfig(): void
    {
        $this->appId = trim((string) config('services.agora.app_id', ''));
        $this->customerId = trim((string) config('services.agora.customer_id', ''));
        $this->customerSecret = trim((string) config('services.agora.customer_certificate', ''));
        $this->timeout = max(3, (int) config('services.agora.timeout', 15));
        $this->baseUrl = "https://api.agora.io/v1/apps/{$this->appId}/cloud_recording";
    }

    /**
     * Canonical high-range UID for the Agora Cloud Recording bot so it never collides with user IDs.
     */
    public static function recorderUid(): int
    {
        $configured = (int) config('services.agora.recorder_uid', self::RECORDER_UID);

        if ($configured >= 1 && $configured <= self::MAX_UID) {
            return $configured;
        }

        return self::RECORDER_UID;
    }

    /**
     * Validate an Agora channel name (1-64 ASCII bytes within Agora's permitted character set).
     */
    public static function isValidChannelName(?string $channelName): bool
    {
        if (! is_string($channelName) || $channelName === '' || strlen($channelName) > 64) {
            return false;
        }

        return preg_match(self::CHANNEL_NAME_REGEX, $channelName) === 1;
    }

    /**
     * Check whether both Agora Cloud Recording REST credentials and R2/S3 storage credentials are configured.
     */
    public function isRecordingConfigured(): bool
    {
        return $this->hasRecordingCredentials() && $this->storageConfig() !== null;
    }

    /**
     * Build the validated Cloudflare R2 / S3-compatible storageConfig payload for Agora Cloud Recording.
     */
    public function storageConfig(): ?array
    {
        $bucket = trim((string) config('services.agora.storage_bucket', ''));
        $accessKey = trim((string) config('services.agora.storage_access_key', ''));
        $secretKey = trim((string) config('services.agora.storage_secret_key', ''));

        if ($bucket === '' || $accessKey === '' || $secretKey === '') {
            return null;
        }

        $storageConfig = [
            'vendor' => (int) config('services.agora.storage_vendor', 11), // 11 = Cloudflare R2 / S3-compatible
            'region' => (int) config('services.agora.storage_region', 0),
            'bucket' => $bucket,
            'accessKey' => $accessKey,
            'secretKey' => $secretKey,
            'fileNamePrefix' => ['records', 'sessions'],
        ];

        $endpoint = trim((string) config('services.agora.storage_endpoint', ''));
        if ($endpoint !== '') {
            $storageConfig['extensionParams'] = [
                'endpoint' => $endpoint,
            ];
        }

        return $storageConfig;
    }

    /**
     * Build the public playback URL for an Agora Cloud Recording artifact using cached config.
     */
    public static function buildRecordingUrl(?string $sid, ?string $channelName, ?string $fileName = null): ?string
    {
        if (empty($sid) && empty($fileName)) {
            return null;
        }

        $rawPath = ($fileName !== null && trim($fileName) !== '')
            ? trim($fileName)
            : "records/sessions/{$sid}_{$channelName}.m3u8";

        $path = preg_replace('#/+#', '/', ltrim($rawPath, '/'));
        if (! is_string($path) || $path === '') {
            return null;
        }

        $publicUrl = trim((string) config('services.agora.public_url', ''));
        if ($publicUrl !== '') {
            return rtrim($publicUrl, '/').'/'.$path;
        }

        $endpoint = trim((string) config('services.agora.storage_endpoint', ''));
        $bucket = trim((string) config('services.agora.storage_bucket', ''));
        if ($endpoint === '' || $bucket === '') {
            return null;
        }

        $cleanEndpoint = preg_replace('#^https?://#i', '', rtrim($endpoint, '/'));
        $cleanBucket = trim($bucket, '/');

        return "https://{$cleanEndpoint}/{$cleanBucket}/{$path}";
    }

    /**
     * Generate an Agora AccessToken2 (v007) RTC token for audio & video communication.
     */
    public function generateToken(string $channelName, $userId, string $role, ?int $expireSeconds = null): ?string
    {
        $appId = trim((string) config('services.agora.app_id', ''));
        $appCertificate = trim((string) config('services.agora.app_certificate', ''));

        if (! self::isValidHex32($appId) || ! self::isValidHex32($appCertificate)) {
            Log::error('Agora token generation failed: AGORA_APP_ID or AGORA_APP_CERTIFICATE is missing or invalid.');

            return null;
        }

        if (! self::isValidChannelName($channelName)) {
            Log::error('Agora token generation failed: invalid channel name.', [
                'channel_name' => $channelName,
            ]);

            return null;
        }

        $normalizedUid = $this->normalizeUid($userId);
        if ($normalizedUid === null) {
            Log::error('Agora token generation failed: invalid UID.', [
                'uid' => $userId,
            ]);

            return null;
        }

        $expirationInSeconds = ($expireSeconds !== null && $expireSeconds > 0)
            ? min($expireSeconds, self::MAX_TOKEN_EXPIRE_SECONDS)
            : self::DEFAULT_TOKEN_EXPIRE_SECONDS;

        try {
            // AccessToken2 (v007) expects relative TTL in seconds from issueTs (max 24h)
            $client = new Agora($appId, $appCertificate);
            $client->setExpiration($expirationInSeconds);

            $user = (new User($normalizedUid))
                ->setChannel($channelName)
                ->setRole(
                    in_array(strtolower(trim($role)), ['host', 'publisher'], true)
                        ? Roles::RTC_PUBLISHER
                        : Roles::RTC_SUBSCRIBER
                )
                ->setPrivilegeExpire($expirationInSeconds);

            return RtcToken::buildTokenWithUid($client, $user);
        } catch (\Throwable $e) {
            Log::error('Agora token generation exception: '.$e->getMessage(), [
                'channel_name' => $channelName,
                'uid' => $normalizedUid,
            ]);

            return null;
        }
    }

    public function acquire($channelName, $recorderUid)
    {
        if (! $this->isRecordingConfigured() || ! self::isValidChannelName((string) $channelName)) {
            Log::warning('Agora acquire skipped: missing recording/storage credentials or invalid channel name.', [
                'channel_name' => $channelName,
            ]);

            return null;
        }

        try {
            $response = Http::timeout($this->timeout)
                ->withBasicAuth($this->customerId, $this->customerSecret)
                ->post("{$this->baseUrl}/acquire", [
                    'cname' => (string) $channelName,
                    'uid' => (string) $recorderUid,
                    'clientRequest' => [
                        'resourceExpiredHour' => 24,
                    ],
                ]);

            if ($response->successful()) {
                return $response->json('resourceId');
            }

            Log::error('Agora Acquire Error', [
                'channel_name' => $channelName,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return null;
        } catch (\Throwable $e) {
            Log::error('Agora Acquire Exception: '.$e->getMessage(), [
                'channel_name' => $channelName,
            ]);

            return null;
        }
    }

    public function start($resourceId, $channelName, $token, $recorderUid)
    {
        if (! $this->hasRecordingCredentials() || empty($resourceId) || empty($token) || ! self::isValidChannelName((string) $channelName)) {
            Log::warning('Agora recording start skipped: missing credentials, resourceId, token, or invalid channel name.', [
                'channel_name' => $channelName,
            ]);

            return null;
        }

        $storageConfig = $this->storageConfig();
        if ($storageConfig === null) {
            Log::warning('Agora recording start skipped: storage bucket/credentials are not configured.');

            return null;
        }

        try {
            $response = Http::timeout($this->timeout)
                ->withBasicAuth($this->customerId, $this->customerSecret)
                ->post("{$this->baseUrl}/resourceid/".rawurlencode((string) $resourceId).'/mode/mix/start', [
                    'cname' => (string) $channelName,
                    'uid' => (string) $recorderUid,
                    'clientRequest' => [
                        'token' => (string) $token,
                        'recordingConfig' => [
                            'maxIdleTime' => 30,
                            'streamTypes' => 2, // Audio + Video
                            'channelType' => 0,
                            'transcodingConfig' => [
                                'height' => 480,
                                'width' => 640,
                                'bitrate' => 500,
                                'fps' => 15,
                                'mixedVideoLayout' => 1,
                                'backgroundColor' => '#000000',
                            ],
                        ],
                        'storageConfig' => $storageConfig,
                    ],
                ]);

            if ($response->successful()) {
                return $response->json('sid');
            }

            Log::error('Agora Start Recording Error', [
                'channel_name' => $channelName,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return null;
        } catch (\Throwable $e) {
            Log::error('Agora Start Recording Exception: '.$e->getMessage(), [
                'channel_name' => $channelName,
            ]);

            return null;
        }
    }

    public function stop($resourceId, $sid, $channelName, $recorderUid)
    {
        if (! $this->hasRecordingCredentials() || empty($resourceId) || empty($sid) || ! self::isValidChannelName((string) $channelName)) {
            return null;
        }

        try {
            $response = Http::timeout($this->timeout)
                ->withBasicAuth($this->customerId, $this->customerSecret)
                ->post(
                    "{$this->baseUrl}/resourceid/".rawurlencode((string) $resourceId).'/sid/'.rawurlencode((string) $sid).'/mode/mix/stop',
                    [
                        'cname' => (string) $channelName,
                        'uid' => (string) $recorderUid,
                        // Force JSON empty object {} instead of array []
                        'clientRequest' => new \stdClass,
                    ]
                );

            if ($response->successful()) {
                $fileList = $response->json('serverResponse.fileList');

                if (is_string($fileList) && trim($fileList) !== '') {
                    return trim($fileList);
                }

                if (is_array($fileList)) {
                    // Prefer playable HLS (.m3u8) manifest if multiple files are listed
                    foreach ($fileList as $entry) {
                        if (is_array($entry) && isset($entry['fileName']) && is_string($entry['fileName'])) {
                            $candidate = trim($entry['fileName']);
                            if ($candidate !== '' && str_ends_with(strtolower($candidate), '.m3u8')) {
                                return $candidate;
                            }
                        }
                    }

                    foreach ($fileList as $entry) {
                        if (is_array($entry) && isset($entry['fileName']) && is_string($entry['fileName'])) {
                            $candidate = trim($entry['fileName']);
                            if ($candidate !== '') {
                                return $candidate;
                            }
                        }
                    }
                }

                return "records/sessions/{$sid}_{$channelName}.m3u8";
            }

            if ($response->status() === 404) {
                Log::info('Agora recording already stopped (404).', [
                    'channel_name' => $channelName,
                    'sid' => $sid,
                ]);

                return null;
            }

            Log::error('Agora Stop Recording Error', [
                'channel_name' => $channelName,
                'sid' => $sid,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return null;
        } catch (\Throwable $e) {
            Log::warning('Agora Stop Recording Exception: '.$e->getMessage(), [
                'channel_name' => $channelName,
                'sid' => $sid,
            ]);

            return null;
        }
    }

    /**
     * Query the live status of an active Agora Cloud Recording worker.
     */
    public function query(string $resourceId, string $sid): ?array
    {
        if (! $this->hasRecordingCredentials() || trim($resourceId) === '' || trim($sid) === '') {
            return null;
        }

        try {
            $response = Http::timeout($this->timeout)
                ->withBasicAuth($this->customerId, $this->customerSecret)
                ->get("{$this->baseUrl}/resourceid/".rawurlencode($resourceId).'/sid/'.rawurlencode($sid).'/mode/mix/query');

            if ($response->successful()) {
                $data = $response->json();

                return is_array($data) ? $data : null;
            }

            if ($response->status() === 404) {
                return null;
            }

            Log::warning('Agora Query Recording Error', [
                'sid' => $sid,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return null;
        } catch (\Throwable $e) {
            Log::warning('Agora Query Recording Exception: '.$e->getMessage(), [
                'sid' => $sid,
            ]);

            return null;
        }
    }

    public function kickAllUsers($channelName)
    {
        // Reserved for future Agora REST Rule Management channel termination.
    }

    private function hasRecordingCredentials(): bool
    {
        $this->refreshConfig();

        return $this->appId !== ''
            && $this->customerId !== ''
            && $this->customerSecret !== '';
    }

    private static function isValidHex32(string $value): bool
    {
        return strlen($value) === 32 && ctype_xdigit($value);
    }

    private function normalizeUid($userId): int|string|null
    {
        if (is_int($userId)) {
            return ($userId >= 0 && $userId <= self::MAX_UID) ? $userId : null;
        }

        if (is_string($userId)) {
            $trimmed = trim($userId);
            if ($trimmed === '') {
                return null;
            }
            if (ctype_digit($trimmed)) {
                $asInt = (int) $trimmed;

                return ($asInt >= 0 && $asInt <= self::MAX_UID) ? $asInt : null;
            }

            return (strlen($trimmed) <= 255 && mb_check_encoding($trimmed, 'ASCII')) ? $trimmed : null;
        }

        return null;
    }
}
