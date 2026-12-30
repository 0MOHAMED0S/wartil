<?php

namespace App\Services;

use App\Models\UserDeviceToken;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FcmService
{
    private ?array $cachedCredentials = null;

    private bool $credentialsLoaded = false;

    /**
     * Determine whether FCM HTTP v1 is enabled and has valid credentials loaded.
     */
    public function isEnabled(): bool
    {
        $configuredFlag = config('fcm.enabled');

        if ($configuredFlag !== null && $configuredFlag !== '') {
            $explicitlyEnabled = filter_var($configuredFlag, FILTER_VALIDATE_BOOLEAN);
            if (! $explicitlyEnabled) {
                return false;
            }
        }

        return $this->loadCredentials() !== null;
    }

    /**
     * Send a standard push notification (with optional rich image, Android channel & iOS APNs alert)
     * to a single FCM registration token.
     *
     * @param  array{
     *     title: string,
     *     body: string,
     *     image_url?: ?string,
     *     channel_id?: ?string,
     *     sound?: ?string,
     *     badge?: int,
     *     data?: array<string, mixed>
     * }  $payload
     * @return array{ok: bool, skipped?: bool, invalid_token?: bool, message_id?: ?string, status?: int, error_code?: ?string, error?: ?string}
     */
    public function sendToToken(string $token, array $payload): array
    {
        $cleanToken = trim($token);
        if ($cleanToken === '') {
            return ['ok' => false, 'skipped' => true, 'error' => 'Empty FCM token'];
        }

        if (! $this->isEnabled()) {
            return ['ok' => false, 'skipped' => true, 'error' => 'FCM is disabled or credentials missing'];
        }

        $credentials = $this->loadCredentials();
        if (! $credentials) {
            return ['ok' => false, 'skipped' => true, 'error' => 'FCM credentials unavailable'];
        }

        $accessToken = $this->getAccessToken($credentials);
        if (! $accessToken) {
            return ['ok' => false, 'error' => 'Unable to acquire FCM OAuth2 access token'];
        }

        $message = $this->buildStandardMessage($cleanToken, $payload);

        return $this->dispatchMessage($credentials['project_id'], $accessToken, $cleanToken, $message);
    }

    /**
     * Send a standard push notification to multiple tokens in safe batches,
     * automatically deactivating permanently invalid / UNREGISTERED tokens.
     *
     * @param  list<string>  $tokens
     * @param  array<string, mixed>  $payload
     * @return array{sent: int, failed: int, skipped: int, invalid_tokens: list<string>}
     */
    public function sendToTokens(array $tokens, array $payload): array
    {
        $uniqueTokens = array_values(array_unique(array_filter(
            array_map(fn ($t) => trim((string) $t), $tokens),
            fn (string $t) => $t !== ''
        )));

        if ($uniqueTokens === []) {
            return ['sent' => 0, 'failed' => 0, 'skipped' => 0, 'invalid_tokens' => []];
        }

        if (! $this->isEnabled()) {
            return ['sent' => 0, 'failed' => 0, 'skipped' => count($uniqueTokens), 'invalid_tokens' => []];
        }

        $credentials = $this->loadCredentials();
        $accessToken = $credentials ? $this->getAccessToken($credentials) : null;
        if (! $credentials || ! $accessToken) {
            return ['sent' => 0, 'failed' => count($uniqueTokens), 'skipped' => 0, 'invalid_tokens' => []];
        }

        $batchSize = max(1, (int) config('fcm.batch_size', 100));
        $sent = 0;
        $failed = 0;
        $invalidTokens = [];

        foreach (array_chunk($uniqueTokens, $batchSize) as $chunk) {
            foreach ($chunk as $token) {
                $message = $this->buildStandardMessage($token, $payload);
                $res = $this->dispatchMessage($credentials['project_id'], $accessToken, $token, $message);

                if ($res['ok']) {
                    $sent++;
                } else {
                    $failed++;
                    if (! empty($res['invalid_token'])) {
                        $invalidTokens[] = $token;
                    }
                }
            }
        }

        if ($invalidTokens !== []) {
            $this->deactivateInvalidTokens($invalidTokens);
        }

        return [
            'sent' => $sent,
            'failed' => $failed,
            'skipped' => 0,
            'invalid_tokens' => $invalidTokens,
        ];
    }

    /**
     * Send a high-priority data-only call signal to Android tokens (NO notification block)
     * so Flutter's background handler wakes up immediately to trigger CallKit ringing.
     * Coexists cleanly alongside iOS APNs VoIP (PushKit).
     *
     * @param  list<string>  $androidTokens
     * @param  array<string, mixed>  $callData
     * @return array{sent: int, failed: int, skipped: int, invalid_tokens: list<string>}
     */
    public function sendAndroidCallSignal(array $androidTokens, array $callData): array
    {
        $uniqueTokens = array_values(array_unique(array_filter(
            array_map(fn ($t) => trim((string) $t), $androidTokens),
            fn (string $t) => $t !== ''
        )));

        if ($uniqueTokens === []) {
            return ['sent' => 0, 'failed' => 0, 'skipped' => 0, 'invalid_tokens' => []];
        }

        if (! $this->isEnabled()) {
            return ['sent' => 0, 'failed' => 0, 'skipped' => count($uniqueTokens), 'invalid_tokens' => []];
        }

        $credentials = $this->loadCredentials();
        $accessToken = $credentials ? $this->getAccessToken($credentials) : null;
        if (! $credentials || ! $accessToken) {
            return ['sent' => 0, 'failed' => count($uniqueTokens), 'skipped' => 0, 'invalid_tokens' => []];
        }

        $mergedData = array_merge([
            'type' => 'incoming_call',
            'channel_id' => 'wartil_calls',
            'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
        ], $callData);

        $stringData = $this->stringifyDataMap($mergedData);
        $sent = 0;
        $failed = 0;
        $invalidTokens = [];

        foreach ($uniqueTokens as $token) {
            // Strictly data-only payload (NO 'notification' key!)
            $message = [
                'token' => $token,
                'data' => $stringData,
                'android' => [
                    'priority' => 'HIGH',
                    'ttl' => '30s',
                ],
            ];

            $res = $this->dispatchMessage($credentials['project_id'], $accessToken, $token, $message);
            if ($res['ok']) {
                $sent++;
            } else {
                $failed++;
                if (! empty($res['invalid_token'])) {
                    $invalidTokens[] = $token;
                }
            }
        }

        if ($invalidTokens !== []) {
            $this->deactivateInvalidTokens($invalidTokens);
        }

        return [
            'sent' => $sent,
            'failed' => $failed,
            'skipped' => 0,
            'invalid_tokens' => $invalidTokens,
        ];
    }

    /**
     * Build the FCM HTTP v1 standard message payload.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function buildStandardMessage(string $token, array $payload): array
    {
        $title = (string) ($payload['title'] ?? '');
        $body = (string) ($payload['body'] ?? '');
        $channelId = (string) ($payload['channel_id'] ?? config('fcm.default_channel_id', 'wartil_general'));
        $sound = (string) ($payload['sound'] ?? config('fcm.default_sound', 'default'));
        $imageUrl = isset($payload['image_url']) && is_string($payload['image_url']) && trim($payload['image_url']) !== ''
            ? trim($payload['image_url'])
            : null;
        $badge = isset($payload['badge']) ? max(0, (int) $payload['badge']) : 1;

        $notificationBlock = [
            'title' => $title,
            'body' => $body,
        ];
        if ($imageUrl !== null) {
            $notificationBlock['image'] = $imageUrl;
        }

        $rawData = is_array($payload['data'] ?? null) ? $payload['data'] : [];
        $mergedData = array_merge([
            'type' => 'admin_broadcast',
            'target_id' => '',
            'action_url' => '',
            'sound' => $sound,
            'channel_id' => $channelId,
            'notification_id' => '',
            'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
        ], $rawData);

        $androidNotification = [
            'channel_id' => $channelId,
            'sound' => $sound,
            'color' => (string) config('fcm.brand_color', '#1a4d2e'),
            'default_sound' => true,
        ];
        if ($imageUrl !== null) {
            $androidNotification['image'] = $imageUrl;
        }

        $apnsSound = trim($sound) !== '' ? trim($sound) : 'default';
        $apnsAlert = array_filter([
            'title' => $title,
            'body' => $body,
        ], fn (string $v) => $v !== '');

        $aps = [
            'sound' => $apnsSound,
            'badge' => $badge,
            'mutable-content' => 1,
        ];
        if ($apnsAlert !== []) {
            $aps['alert'] = $apnsAlert;
        }

        $apns = [
            'headers' => [
                'apns-priority' => '10',
                'apns-push-type' => 'alert',
            ],
            'payload' => [
                'aps' => $aps,
            ],
        ];
        if ($imageUrl !== null) {
            $apns['fcm_options'] = ['image' => $imageUrl];
        }

        return [
            'token' => $token,
            'notification' => $notificationBlock,
            'data' => $this->stringifyDataMap($mergedData),
            'android' => [
                'priority' => 'HIGH',
                'notification' => $androidNotification,
            ],
            'apns' => $apns,
        ];
    }

    /**
     * Cast every value in the FCM `data` map strictly to string (FCM HTTP v1 requirement).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, string>
     */
    public function stringifyDataMap(array $data): array
    {
        $result = [];

        foreach ($data as $key => $value) {
            $strKey = (string) $key;
            if ($strKey === '') {
                continue;
            }

            if ($value === null) {
                $result[$strKey] = '';
            } elseif (is_bool($value)) {
                $result[$strKey] = $value ? 'true' : 'false';
            } elseif (is_array($value) || is_object($value)) {
                $result[$strKey] = (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            } else {
                $result[$strKey] = (string) $value;
            }
        }

        return $result;
    }

    /**
     * Reset in-memory credentials cache (useful when config changes between tests).
     */
    public function resetCredentialsCache(): void
    {
        $this->cachedCredentials = null;
        $this->credentialsLoaded = false;
    }

    /**
     * @param  array<string, mixed>  $message
     * @return array{ok: bool, invalid_token?: bool, message_id?: ?string, status?: int, error_code?: ?string, error?: ?string}
     */
    private function dispatchMessage(string $projectId, string $accessToken, string $token, array $message): array
    {
        $endpoint = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";
        $timeout = max(2, (int) config('fcm.timeout', 8));

        try {
            $response = Http::withToken($accessToken)
                ->acceptJson()
                ->asJson()
                ->timeout($timeout)
                ->post($endpoint, ['message' => $message]);

            if ($response->successful()) {
                return [
                    'ok' => true,
                    'status' => $response->status(),
                    'message_id' => $response->json('name'),
                ];
            }

            $errorCode = $this->extractFcmErrorCode($response->json());
            $errorMessage = (string) ($response->json('error.message') ?? $response->body());
            $isInvalidToken = $this->isPermanentTokenError($response->status(), $errorCode, $errorMessage);

            Log::warning('FCM HTTP v1 push failed', [
                'status' => $response->status(),
                'error_code' => $errorCode,
                'invalid_token' => $isInvalidToken,
                'token_masked' => DeviceTokenService::maskToken($token),
                'message' => $errorMessage,
            ]);

            if ($isInvalidToken) {
                $this->deactivateInvalidTokens([$token]);
            }

            return [
                'ok' => false,
                'status' => $response->status(),
                'error_code' => $errorCode,
                'invalid_token' => $isInvalidToken,
                'error' => $errorMessage,
            ];
        } catch (\Throwable $e) {
            Log::warning('FCM HTTP v1 transport exception (non-blocking)', [
                'token_masked' => DeviceTokenService::maskToken($token),
                'error' => $e->getMessage(),
            ]);

            return [
                'ok' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * @param  array{project_id: string, client_email: string, private_key: string, token_uri: string}  $credentials
     */
    private function getAccessToken(array $credentials): ?string
    {
        $cacheKey = 'fcm_oauth_token_'.hash('sha256', $credentials['project_id'].'|'.$credentials['client_email']);
        $ttl = max(60, (int) config('fcm.oauth_cache_ttl', 3000));

        try {
            $cached = Cache::get($cacheKey);
            if (is_string($cached) && $cached !== '') {
                return $cached;
            }
        } catch (\Throwable $e) {
            Log::warning('FCM OAuth cache read failed', ['error' => $e->getMessage()]);
        }

        try {
            $assertion = $this->createOAuthJwtAssertion($credentials);
            if ($assertion === null) {
                return null;
            }

            $timeout = max(2, (int) config('fcm.timeout', 8));
            $response = Http::asForm()
                ->acceptJson()
                ->timeout($timeout)
                ->post($credentials['token_uri'], [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion' => $assertion,
                ]);

            if (! $response->successful()) {
                Log::warning('FCM OAuth2 token exchange failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return null;
            }

            $token = $response->json('access_token');
            if (! is_string($token) || trim($token) === '') {
                return null;
            }

            try {
                Cache::put($cacheKey, $token, now()->addSeconds($ttl));
            } catch (\Throwable $cacheErr) {
                Log::warning('FCM OAuth cache write failed', ['error' => $cacheErr->getMessage()]);
            }

            return $token;
        } catch (\Throwable $e) {
            Log::warning('FCM OAuth2 token request exception', ['error' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * Generate an RS256 signed JWT assertion for Google OAuth2 Service Account authentication.
     *
     * @param  array{client_email: string, private_key: string, token_uri: string}  $credentials
     */
    private function createOAuthJwtAssertion(array $credentials): ?string
    {
        $now = time();
        $header = $this->base64UrlEncode((string) json_encode([
            'alg' => 'RS256',
            'typ' => 'JWT',
        ]));

        $claims = $this->base64UrlEncode((string) json_encode([
            'iss' => $credentials['client_email'],
            'scope' => (string) config('fcm.oauth_scope', 'https://www.googleapis.com/auth/firebase.messaging'),
            'aud' => $credentials['token_uri'],
            'iat' => $now,
            'exp' => $now + 3600,
        ]));

        $signingInput = "{$header}.{$claims}";
        $privateKey = openssl_pkey_get_private($credentials['private_key']);
        if ($privateKey === false) {
            Log::warning('FCM service account private key could not be parsed by OpenSSL');

            return null;
        }

        $signature = '';
        $signed = openssl_sign($signingInput, $signature, $privateKey, OPENSSL_ALGO_SHA256);
        if (! $signed) {
            Log::warning('FCM OAuth2 JWT signing failed');

            return null;
        }

        return $signingInput.'.'.$this->base64UrlEncode($signature);
    }

    /**
     * @return array{project_id: string, client_email: string, private_key: string, token_uri: string}|null
     */
    private function loadCredentials(): ?array
    {
        $inline = config('fcm.credentials');
        if (is_array($inline)) {
            return $this->validateCredentialsArray($inline);
        }

        if ($this->credentialsLoaded) {
            return $this->cachedCredentials;
        }

        $this->credentialsLoaded = true;
        $rawPath = (string) config('fcm.credentials_path', '');
        if (trim($rawPath) === '') {
            return null;
        }

        $resolvedPath = $this->resolveCredentialsPath($rawPath);
        if (! is_file($resolvedPath) || ! is_readable($resolvedPath)) {
            return null;
        }

        try {
            $decoded = json_decode((string) file_get_contents($resolvedPath), true);
            if (! is_array($decoded)) {
                Log::warning('FCM credentials JSON is invalid', ['path' => $resolvedPath]);

                return null;
            }

            $this->cachedCredentials = $this->validateCredentialsArray($decoded);

            return $this->cachedCredentials;
        } catch (\Throwable $e) {
            Log::warning('Failed to read FCM credentials file', [
                'path' => $resolvedPath,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{project_id: string, client_email: string, private_key: string, token_uri: string}|null
     */
    private function validateCredentialsArray(array $data): ?array
    {
        $projectId = trim((string) ($data['project_id'] ?? ''));
        $clientEmail = trim((string) ($data['client_email'] ?? ''));
        $privateKey = (string) ($data['private_key'] ?? '');
        $tokenUri = trim((string) ($data['token_uri'] ?? config('fcm.oauth_token_uri', 'https://oauth2.googleapis.com/token')));

        if ($projectId === '' || $clientEmail === '' || trim($privateKey) === '') {
            return null;
        }

        return [
            'project_id' => $projectId,
            'client_email' => $clientEmail,
            'private_key' => $privateKey,
            'token_uri' => $tokenUri,
        ];
    }

    private function resolveCredentialsPath(string $path): string
    {
        $trimmed = trim($path);
        // Handle absolute Unix or Windows paths
        if (str_starts_with($trimmed, '/') || preg_match('/^[A-Za-z]:[\\\\\/]/', $trimmed) === 1) {
            return $trimmed;
        }

        return base_path($trimmed);
    }

    private function extractFcmErrorCode(mixed $responseBody): ?string
    {
        if (! is_array($responseBody)) {
            return null;
        }

        $details = $responseBody['error']['details'] ?? [];
        if (is_array($details)) {
            foreach ($details as $detail) {
                if (is_array($detail) && ! empty($detail['errorCode'])) {
                    return strtoupper((string) $detail['errorCode']);
                }
            }
        }

        if (! empty($responseBody['error']['status'])) {
            return strtoupper((string) $responseBody['error']['status']);
        }

        return null;
    }

    private function isPermanentTokenError(int $httpStatus, ?string $errorCode, string $errorMessage): bool
    {
        if ($errorCode === 'UNREGISTERED' || ($httpStatus === 404 && $errorCode === 'NOT_FOUND')) {
            return true;
        }

        if ($errorCode === 'INVALID_ARGUMENT' && (
            stripos($errorMessage, 'registration token') !== false
            || stripos($errorMessage, 'not a valid fcm') !== false
            || stripos($errorMessage, 'invalid token') !== false
            || stripos($errorMessage, 'requested entity was not found') !== false
        )) {
            return true;
        }

        return false;
    }

    /**
     * @param  list<string>  $tokens
     */
    private function deactivateInvalidTokens(array $tokens): void
    {
        if ($tokens === []) {
            return;
        }

        try {
            UserDeviceToken::query()
                ->whereIn('token', $tokens)
                ->update(['is_active' => false]);
        } catch (\Throwable $e) {
            Log::warning('Failed to deactivate invalid FCM tokens', ['error' => $e->getMessage()]);
        }
    }

    private function base64UrlEncode(string $input): string
    {
        return rtrim(strtr(base64_encode($input), '+/', '-_'), '=');
    }
}
