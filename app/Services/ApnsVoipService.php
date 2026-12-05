<?php

namespace App\Services;

use App\Models\CallSession;
use App\Models\TeacherVoipToken;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class ApnsVoipService
{
    public const DEFAULT_UUID_NAMESPACE = '6ba7b811-9dad-11d1-80b4-00c04fd430c8';

    /**
     * Normalize a raw APNs device token string (strips spaces and angle brackets).
     */
    public function normalizeToken(string $rawToken): string
    {
        return strtolower(str_replace(['<', '>', ' ', "\r", "\n", "\t"], '', trim($rawToken)));
    }

    /**
     * Check whether APNs VoIP credentials and private key are configured.
     */
    public function isConfigured(): bool
    {
        $enabled = filter_var(config('services.apns_voip.enabled', false), FILTER_VALIDATE_BOOLEAN);
        if (!$enabled) {
            return false;
        }

        $teamId = trim((string) config('services.apns_voip.team_id', ''));
        $keyId = trim((string) config('services.apns_voip.key_id', ''));
        $bundleId = trim((string) config('services.apns_voip.bundle_id', ''));

        if ($teamId === '' || $keyId === '' || $bundleId === '') {
            return false;
        }

        return $this->resolvePrivateKeyPem() !== null;
    }

    /**
     * Compute a deterministic RFC 4122 UUID v5 from a call ID so Pusher and PushKit can share or match it.
     */
    public function generateCallUuid(int $callId): string
    {
        $namespace = (string) config('services.apns_voip.uuid_namespace', self::DEFAULT_UUID_NAMESPACE);
        $cleanHex = str_replace(['-', '{', '}'], '', $namespace);

        if (strlen($cleanHex) !== 32 || !ctype_xdigit($cleanHex)) {
            $cleanHex = str_replace('-', '', self::DEFAULT_UUID_NAMESPACE);
        }

        $namespaceBinary = hex2bin($cleanHex);
        $hash = sha1($namespaceBinary . (string) $callId);

        return sprintf(
            '%08s-%04s-%04x-%04x-%12s',
            substr($hash, 0, 8),
            substr($hash, 8, 4),
            (hexdec(substr($hash, 12, 4)) & 0x0fff) | 0x5000,
            (hexdec(substr($hash, 16, 4)) & 0x3fff) | 0x8000,
            substr($hash, 20, 12)
        );
    }

    /**
     * Resolve the APNs VoIP topic (<bundle_id>.voip).
     */
    public function resolveTopic(?string $overrideBundleId = null): string
    {
        $bundleId = trim((string) ($overrideBundleId ?: config('services.apns_voip.bundle_id', '')));

        return str_ends_with($bundleId, '.voip') ? $bundleId : $bundleId . '.voip';
    }

    /**
     * Build the PushKit VoIP payload for an incoming private call.
     */
    public function buildIncomingCallPayload(array $callData): array
    {
        $callId = (int) $callData['call_id'];
        $callUuid = (string) ($callData['call_uuid'] ?? $this->generateCallUuid($callId));
        $studentName = (string) ($callData['student_name'] ?? 'طالب');
        $channelName = (string) ($callData['channel_name'] ?? '');
        $studentId = isset($callData['student_id']) ? (int) $callData['student_id'] : null;

        $extra = [
            'call_id'      => $callId,
            'channel_name' => $channelName,
            'student_id'   => $studentId,
            'student_name' => $studentName,
            'call_uuid'    => $callUuid,
        ];

        return [
            'aps'          => new \stdClass(),
            'event'        => 'incoming_call',
            'type'         => 'incoming_call',
            'id'           => $callUuid,
            'uuid'         => $callUuid,
            'call_uuid'    => $callUuid,
            'call_id'      => $callId,
            'channel_name' => $channelName,
            'student_id'   => $studentId,
            'student_name' => $studentName,
            'nameCaller'   => $studentName,
            'handle'       => $studentName,
            'extra'        => $extra,
        ];
    }

    /**
     * Build the PushKit VoIP payload for cancelling/ending a ringing incoming call on iOS CallKit.
     */
    public function buildCallEndedPayload(CallSession $call): array
    {
        $callId = (int) $call->id;
        $callUuid = $this->generateCallUuid($callId);
        $studentName = (string) (optional($call->student)->name ?? 'طالب');
        $channelName = (string) ($call->channel_name ?? '');
        $studentId = $call->student_id ? (int) $call->student_id : null;
        $status = (string) $call->status;

        $extra = [
            'call_id'      => $callId,
            'status'       => $status,
            'channel_name' => $channelName,
            'student_id'   => $studentId,
            'student_name' => $studentName,
            'call_uuid'    => $callUuid,
        ];

        return [
            'aps'          => new \stdClass(),
            'event'        => 'call_ended',
            'type'         => 'call_ended',
            'action'       => 'cancel',
            'id'           => $callUuid,
            'uuid'         => $callUuid,
            'call_uuid'    => $callUuid,
            'call_id'      => $callId,
            'status'       => $status,
            'channel_name' => $channelName,
            'student_id'   => $studentId,
            'student_name' => $studentName,
            'nameCaller'   => $studentName,
            'handle'       => $studentName,
            'extra'        => $extra,
        ];
    }

    /**
     * Send an incoming-call VoIP push notification to all registered iOS VoIP tokens for a teacher.
     */
    public function sendIncomingCallPush(int $teacherId, array $callData): array
    {
        $payload = $this->buildIncomingCallPayload($callData);
        $expiration = now()->addSeconds(PrivateCallLifecycleService::RINGING_TIMEOUT_SECONDS)->timestamp;

        return $this->sendToTeacher($teacherId, $payload, $expiration);
    }

    /**
     * Send a call-ended/cancelled VoIP push notification so iOS can dismiss a ringing CallKit call.
     */
    public function sendCallEndedPush(CallSession $call): array
    {
        if (!$call->teacher_id) {
            return ['sent' => 0, 'failed' => 0, 'skipped' => 'missing_teacher'];
        }

        $call->loadMissing('student');
        $payload = $this->buildCallEndedPayload($call);

        return $this->sendToTeacher((int) $call->teacher_id, $payload, 0);
    }

    /**
     * Create and cache an ES256 provider authentication JWT for APNs HTTP/2 requests.
     */
    public function createJwtToken(): string
    {
        $teamId = trim((string) config('services.apns_voip.team_id', ''));
        $keyId = trim((string) config('services.apns_voip.key_id', ''));
        $pem = $this->resolvePrivateKeyPem();

        if ($teamId === '' || $keyId === '' || $pem === null) {
            throw new \RuntimeException('APNs VoIP credentials or .p8 private key are missing.');
        }

        $cacheKey = 'apns_voip_jwt_' . md5($teamId . '|' . $keyId . '|' . md5($pem));

        return Cache::remember($cacheKey, 2700, function () use ($teamId, $keyId, $pem) {
            $header = $this->base64UrlEncode(json_encode([
                'alg' => 'ES256',
                'kid' => $keyId,
            ], JSON_UNESCAPED_SLASHES));

            $claims = $this->base64UrlEncode(json_encode([
                'iss' => $teamId,
                'iat' => time(),
            ], JSON_UNESCAPED_SLASHES));

            $signingInput = $header . '.' . $claims;
            $privateKey = openssl_pkey_get_private($pem);

            if ($privateKey === false) {
                throw new \RuntimeException('Unable to parse APNs .p8 EC private key.');
            }

            $derSignature = '';
            $signed = openssl_sign($signingInput, $derSignature, $privateKey, OPENSSL_ALGO_SHA256);

            if (!$signed || $derSignature === '') {
                throw new \RuntimeException('Unable to sign APNs JWT with ES256 private key.');
            }

            $joseSignature = $this->derToJose($derSignature);

            return $signingInput . '.' . $this->base64UrlEncode($joseSignature);
        });
    }

    /**
     * Deliver a VoIP push payload to all iOS tokens registered for a teacher.
     */
    protected function sendToTeacher(int $teacherId, array $payload, int $expiration): array
    {
        $tokens = TeacherVoipToken::where('teacher_id', $teacherId)
            ->where('platform', 'ios')
            ->get();

        if ($tokens->isEmpty()) {
            return ['sent' => 0, 'failed' => 0, 'skipped' => 'no_tokens'];
        }

        if (!$this->isConfigured()) {
            Log::warning('APNs VoIP push skipped: configuration or .p8 key is incomplete.', [
                'teacher_id' => $teacherId,
                'call_id'    => $payload['call_id'] ?? null,
                'event'      => $payload['event'] ?? null,
            ]);

            return ['sent' => 0, 'failed' => 0, 'skipped' => 'not_configured'];
        }

        try {
            $jwt = $this->createJwtToken();
        } catch (\Throwable $e) {
            Log::error('APNs VoIP JWT creation failed: ' . $e->getMessage(), [
                'teacher_id' => $teacherId,
                'call_id'    => $payload['call_id'] ?? null,
            ]);

            return ['sent' => 0, 'failed' => $tokens->count(), 'error' => $e->getMessage()];
        }

        $jsonBody = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $timeout = max(2, (int) config('services.apns_voip.timeout', 5));
        $defaultProd = filter_var(config('services.apns_voip.production', true), FILTER_VALIDATE_BOOLEAN);

        $sent = 0;
        $failed = 0;

        foreach ($tokens as $tokenRow) {
            $isProd = $tokenRow->environment !== null
                ? ($tokenRow->environment === 'production')
                : $defaultProd;

            $host = $isProd ? 'https://api.push.apple.com' : 'https://api.sandbox.push.apple.com';
            $url = "{$host}/3/device/{$tokenRow->token}";
            $topic = $this->resolveTopic($tokenRow->bundle_id);

            $headers = [
                'authorization: bearer ' . $jwt,
                'apns-push-type: voip',
                'apns-topic: ' . $topic,
                'apns-priority: 10',
                'apns-expiration: ' . max(0, $expiration),
                'content-type: application/json',
            ];

            $response = $this->dispatchHttp2Request($url, $headers, (string) $jsonBody, $timeout);
            $status = (int) ($response['status'] ?? 0);

            if ($status === 200) {
                $tokenRow->forceFill(['last_used_at' => now()])->save();
                $sent++;
                continue;
            }

            $failed++;
            $decodedBody = json_decode((string) ($response['body'] ?? ''), true);
            $reason = is_array($decodedBody) ? ($decodedBody['reason'] ?? null) : null;

            Log::warning('APNs VoIP push failed', [
                'teacher_id'   => $teacherId,
                'call_id'      => $payload['call_id'] ?? null,
                'event'        => $payload['event'] ?? null,
                'status'       => $status,
                'reason'       => $reason,
                'environment'  => $isProd ? 'production' : 'sandbox',
                'token_prefix' => substr($tokenRow->token, 0, 12),
                'curl_error'   => $response['error'] ?? null,
            ]);

            if ($status === 410 || $reason === 'Unregistered') {
                $tokenRow->delete();
            }
        }

        return ['sent' => $sent, 'failed' => $failed];
    }

    /**
     * Send an HTTP/2 POST request to Apple APNs using PHP cURL.
     *
     * @return array{status: int, body: string, error: ?string}
     */
    protected function dispatchHttp2Request(string $url, array $headers, string $jsonBody, int $timeout): array
    {
        if (!function_exists('curl_init') || !defined('CURL_HTTP_VERSION_2_0')) {
            return [
                'status' => 0,
                'body'   => '',
                'error'  => 'PHP cURL HTTP/2 support is unavailable.',
            ];
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $jsonBody,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_2_0,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_CONNECTTIMEOUT => min(3, $timeout),
        ]);

        $body = curl_exec($ch);
        $error = curl_error($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return [
            'status' => $status,
            'body'   => is_string($body) ? $body : '',
            'error'  => $error !== '' ? $error : null,
        ];
    }

    private function resolvePrivateKeyPem(): ?string
    {
        $inlineKey = trim((string) config('services.apns_voip.private_key', ''));
        if ($inlineKey !== '') {
            return str_replace('\n', "\n", $inlineKey);
        }

        $keyPath = trim((string) config('services.apns_voip.key_path', ''));
        if ($keyPath === '') {
            return null;
        }

        $resolvedPath = $this->isAbsolutePath($keyPath) ? $keyPath : base_path($keyPath);
        if (!file_exists($resolvedPath)) {
            return null;
        }

        $contents = @file_get_contents($resolvedPath);
        if (!is_string($contents) || trim($contents) === '') {
            return null;
        }

        return $contents;
    }

    private function isAbsolutePath(string $path): bool
    {
        return str_starts_with($path, '/')
            || str_starts_with($path, '\\')
            || (strlen($path) > 2 && ctype_alpha($path[0]) && $path[1] === ':');
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Convert OpenSSL's ASN.1 DER ECDSA signature into raw 64-byte R || S expected by JWT ES256.
     */
    private function derToJose(string $der): string
    {
        if (strlen($der) < 8 || ord($der[0]) !== 0x30) {
            throw new \RuntimeException('Invalid ECDSA DER signature format.');
        }

        $pos = 1;
        $seqLen = ord($der[$pos++]);
        if (($seqLen & 0x80) !== 0) {
            $pos += ($seqLen & 0x7f);
        }

        $readInt = static function () use ($der, &$pos): string {
            if (!isset($der[$pos]) || ord($der[$pos]) !== 0x02) {
                throw new \RuntimeException('Malformed ASN.1 integer in ECDSA signature.');
            }
            $pos++;
            $len = ord($der[$pos++]);
            $value = substr($der, $pos, $len);
            $pos += $len;
            $trimmed = ltrim($value, "\x00");

            return str_pad(substr($trimmed, -32), 32, "\x00", STR_PAD_LEFT);
        };

        return $readInt() . $readInt();
    }
}

