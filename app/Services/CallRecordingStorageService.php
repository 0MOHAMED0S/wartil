<?php

namespace App\Services;

use App\Models\CallSession;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class CallRecordingStorageService
{
    /**
     * Safely delete the physical recording file(s) associated with a CallSession
     * across local/public/s3 Laravel Storage disks and Cloudflare R2 (SigV4),
     * without ever throwing an unhandled exception if a file is already missing.
     *
     * @return array{resolved_path: ?string, deleted_files: list<string>, disk: ?string}
     */
    public function deleteCallRecordingFiles(CallSession $call): array
    {
        $recordingUrl = is_string($call->recording_url) ? trim($call->recording_url) : '';
        $resolvedPath = $this->extractStoragePath($recordingUrl);
        $deletedFiles = [];
        $deletedDisk = null;

        if ($resolvedPath === null || $resolvedPath === '' || str_contains($resolvedPath, '..')) {
            return [
                'resolved_path' => $resolvedPath,
                'deleted_files' => [],
                'disk' => null,
            ];
        }

        // 1. Check Laravel local/public disks first
        foreach (['public', 'local'] as $diskName) {
            try {
                $disk = Storage::disk($diskName);
                if ($disk->exists($resolvedPath)) {
                    $disk->delete($resolvedPath);
                    $deletedFiles[] = "{$diskName}:{$resolvedPath}";
                    $deletedDisk = $deletedDisk ?? $diskName;
                }
            } catch (\Throwable $e) {
                Log::warning("CallRecordingStorageService failed checking/deleting on disk [{$diskName}]", [
                    'call_id' => $call->id,
                    'path' => $resolvedPath,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // 2. Check Laravel S3 disk if configured or faked in tests
        if ($deletedFiles === [] && $this->shouldAttemptS3Disk()) {
            try {
                $s3Disk = Storage::disk('s3');
                if ($s3Disk->exists($resolvedPath)) {
                    $s3Disk->delete($resolvedPath);
                    $deletedFiles[] = "s3:{$resolvedPath}";
                    $deletedDisk = 's3';
                }
            } catch (\Throwable $e) {
                Log::warning('CallRecordingStorageService S3 disk delete failed (non-blocking)', [
                    'call_id' => $call->id,
                    'path' => $resolvedPath,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // 3. Check Cloudflare R2 (Agora Cloud Recording S3-compatible REST API with AWS SigV4)
        if ($deletedFiles === [] && $this->isCloudflareR2Configured()) {
            $r2Deleted = $this->deleteFromCloudflareR2($resolvedPath, $call);
            if ($r2Deleted !== []) {
                $deletedFiles = array_merge($deletedFiles, $r2Deleted);
                $deletedDisk = 'r2';
            }
        }

        return [
            'resolved_path' => $resolvedPath,
            'deleted_files' => $deletedFiles,
            'disk' => $deletedDisk,
        ];
    }

    /**
     * Extract a normalized relative object key / disk path from a recording URL or path.
     */
    public function extractStoragePath(?string $recordingUrl): ?string
    {
        if (! is_string($recordingUrl)) {
            return null;
        }

        $trimmed = trim($recordingUrl);
        if ($trimmed === '') {
            return null;
        }

        // Match configured Cloudflare R2 public URL prefix
        $r2PublicUrl = rtrim(trim((string) config('services.agora.public_url', '')), '/');
        if ($r2PublicUrl !== '' && str_starts_with($trimmed, $r2PublicUrl.'/')) {
            return ltrim(substr($trimmed, strlen($r2PublicUrl) + 1), '/');
        }

        // Match configured public disk URL prefix
        $publicDiskUrl = rtrim(trim((string) config('filesystems.disks.public.url', '')), '/');
        if ($publicDiskUrl !== '' && str_starts_with($trimmed, $publicDiskUrl.'/')) {
            return ltrim(substr($trimmed, strlen($publicDiskUrl) + 1), '/');
        }

        // If full URL, extract URL path and strip leading /storage/ or /{bucket}/ prefixes
        if (filter_var($trimmed, FILTER_VALIDATE_URL)) {
            $urlPath = ltrim((string) parse_url($trimmed, PHP_URL_PATH), '/');
            if ($urlPath === '') {
                return null;
            }

            if (str_starts_with($urlPath, 'storage/')) {
                return ltrim(substr($urlPath, strlen('storage/')), '/');
            }

            $bucket = trim((string) config('services.agora.storage_bucket', ''), '/');
            if ($bucket !== '' && str_starts_with($urlPath, $bucket.'/')) {
                return ltrim(substr($urlPath, strlen($bucket) + 1), '/');
            }

            return $urlPath;
        }

        $cleanPath = ltrim($trimmed, '/');
        if (str_starts_with($cleanPath, 'storage/')) {
            return ltrim(substr($cleanPath, strlen('storage/')), '/');
        }

        return $cleanPath;
    }

    private function shouldAttemptS3Disk(): bool
    {
        $s3Config = config('filesystems.disks.s3', []);
        if (! is_array($s3Config)) {
            return false;
        }

        // True when Storage::fake('s3') switches driver to 'local' OR real S3 bucket/credentials exist
        if (($s3Config['driver'] ?? null) === 'local') {
            return true;
        }

        return ! empty($s3Config['bucket']) && ! empty($s3Config['key']) && ! empty($s3Config['secret']);
    }

    private function isCloudflareR2Configured(): bool
    {
        return trim((string) config('services.agora.storage_bucket', '')) !== ''
            && trim((string) config('services.agora.storage_access_key', '')) !== ''
            && trim((string) config('services.agora.storage_secret_key', '')) !== ''
            && trim((string) config('services.agora.storage_endpoint', '')) !== '';
    }

    /**
     * Issue AWS SigV4 signed DELETE request(s) to Cloudflare R2 (including HLS .ts segments when applicable).
     *
     * @return list<string>
     */
    private function deleteFromCloudflareR2(string $objectKey, CallSession $call): array
    {
        $deleted = [];
        $keysToDelete = [$objectKey];

        // If an Agora HLS playlist (.m3u8) has a known agora_sid, also list matching segment objects under that prefix
        $sid = is_string($call->agora_sid) ? trim($call->agora_sid) : '';
        if ($sid !== '' && str_ends_with(strtolower($objectKey), '.m3u8')) {
            $dir = trim(dirname($objectKey), '.');
            $prefix = ($dir !== '' ? $dir.'/' : '').$sid.'_';
            $listedKeys = $this->listR2ObjectsByPrefix($prefix);
            foreach ($listedKeys as $listedKey) {
                $keysToDelete[] = $listedKey;
            }
        }

        $keysToDelete = array_values(array_unique(array_filter($keysToDelete)));

        foreach ($keysToDelete as $key) {
            if ($this->sendSignedR2Delete($key, (int) $call->id)) {
                $deleted[] = "r2:{$key}";
            }
        }

        return $deleted;
    }

    /**
     * @return list<string>
     */
    private function listR2ObjectsByPrefix(string $prefix): array
    {
        try {
            $bucket = trim((string) config('services.agora.storage_bucket', ''), '/');
            $endpoint = rtrim(trim((string) config('services.agora.storage_endpoint', '')), '/');
            $canonicalUri = '/'.$bucket;
            $queryParams = [
                'list-type' => '2',
                'prefix' => $prefix,
            ];
            ksort($queryParams);
            $canonicalQuery = http_build_query($queryParams, '', '&', PHP_QUERY_RFC3986);

            $headers = $this->buildSigV4Headers('GET', $endpoint, $canonicalUri, $canonicalQuery, '');
            $response = Http::timeout(8)->withHeaders($headers)->get("{$endpoint}{$canonicalUri}?{$canonicalQuery}");

            if (! $response->successful()) {
                return [];
            }

            $keys = [];
            if (preg_match_all('/<Key>([^<]+)<\/Key>/', $response->body(), $matches) > 0) {
                foreach ($matches[1] as $rawKey) {
                    $decoded = html_entity_decode($rawKey, ENT_QUOTES | ENT_XML1, 'UTF-8');
                    if ($decoded !== '') {
                        $keys[] = $decoded;
                    }
                }
            }

            return $keys;
        } catch (\Throwable $e) {
            Log::warning('Cloudflare R2 list objects failed (non-blocking): '.$e->getMessage());

            return [];
        }
    }

    private function sendSignedR2Delete(string $objectKey, int $callId): bool
    {
        try {
            $bucket = trim((string) config('services.agora.storage_bucket', ''), '/');
            $endpoint = rtrim(trim((string) config('services.agora.storage_endpoint', '')), '/');
            $encodedSegments = array_map('rawurlencode', explode('/', ltrim($objectKey, '/')));
            $canonicalUri = '/'.$bucket.'/'.implode('/', $encodedSegments);

            $headers = $this->buildSigV4Headers('DELETE', $endpoint, $canonicalUri, '', '');
            $response = Http::timeout(8)->withHeaders($headers)->delete("{$endpoint}{$canonicalUri}");

            // S3/R2 DELETE returns 204 No Content (or 200 OK); 404 means already deleted
            return in_array($response->status(), [200, 204], true);
        } catch (\Throwable $e) {
            Log::warning("Cloudflare R2 DELETE failed for call {$callId} (non-blocking)", [
                'key' => $objectKey,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Build AWS Signature Version 4 headers for Cloudflare R2 S3-compatible requests.
     *
     * @return array<string, string>
     */
    private function buildSigV4Headers(
        string $method,
        string $endpoint,
        string $canonicalUri,
        string $canonicalQuery,
        string $payload
    ): array {
        $accessKey = trim((string) config('services.agora.storage_access_key', ''));
        $secretKey = trim((string) config('services.agora.storage_secret_key', ''));
        $region = 'auto';
        $service = 's3';

        $host = (string) parse_url($endpoint, PHP_URL_HOST);
        $port = parse_url($endpoint, PHP_URL_PORT);
        if ($port) {
            $host .= ":{$port}";
        }

        $amzDate = gmdate('Ymd\THis\Z');
        $dateStamp = gmdate('Ymd');
        $payloadHash = hash('sha256', $payload);

        $canonicalHeaders = "host:{$host}\nx-amz-content-sha256:{$payloadHash}\nx-amz-date:{$amzDate}\n";
        $signedHeaders = 'host;x-amz-content-sha256;x-amz-date';

        $canonicalRequest = implode("\n", [
            strtoupper($method),
            $canonicalUri,
            $canonicalQuery,
            $canonicalHeaders,
            $signedHeaders,
            $payloadHash,
        ]);

        $credentialScope = "{$dateStamp}/{$region}/{$service}/aws4_request";
        $stringToSign = implode("\n", [
            'AWS4-HMAC-SHA256',
            $amzDate,
            $credentialScope,
            hash('sha256', $canonicalRequest),
        ]);

        $kDate = hash_hmac('sha256', $dateStamp, 'AWS4'.$secretKey, true);
        $kRegion = hash_hmac('sha256', $region, $kDate, true);
        $kService = hash_hmac('sha256', $service, $kRegion, true);
        $kSigning = hash_hmac('sha256', 'aws4_request', $kService, true);
        $signature = hash_hmac('sha256', $stringToSign, $kSigning);

        return [
            'Host' => $host,
            'x-amz-date' => $amzDate,
            'x-amz-content-sha256' => $payloadHash,
            'Authorization' => "AWS4-HMAC-SHA256 Credential={$accessKey}/{$credentialScope}, SignedHeaders={$signedHeaders}, Signature={$signature}",
        ];
    }
}
