<?php

namespace App\Http\Middleware;

use App\Models\AppVersion;
use App\Services\AppVersionService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnforceAppVersion
{
    public function __construct(
        private readonly AppVersionService $appVersionService
    ) {}

    /**
     * Optionally enforce HTTP 426 Upgrade Required ONLY when:
     * 1) Request is not hitting api/v1/app-version (never self-block).
     * 2) All 3 headers (X-App-Type, X-Platform, X-App-Build) are present and valid.
     * 3) Matched config has enforce_http_426 === true.
     * 4) (int) X-App-Build < (int) min_build_number.
     *
     * Legacy apps without headers, webhooks, and transient cache/DB errors always pass through untouched.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('api/v1/app-version')) {
            return $next($request);
        }

        $rawAppType = $request->header('X-App-Type');
        $rawPlatform = $request->header('X-Platform');
        $rawBuild = $request->header('X-App-Build');

        if (! is_string($rawAppType) || ! is_string($rawPlatform) || ! is_string($rawBuild)) {
            return $next($request);
        }

        $appType = strtolower(trim($rawAppType));
        $platform = strtolower(trim($rawPlatform));
        $build = trim($rawBuild);

        if (
            ! in_array($appType, AppVersion::APP_TYPES, true)
            || ! in_array($platform, AppVersion::PLATFORMS, true)
            || $build === ''
            || ! ctype_digit($build)
        ) {
            return $next($request);
        }

        $buildNumber = (int) $build;

        try {
            $config = $this->appVersionService->getConfig($appType, $platform);

            if ($config && $config->enforce_http_426 === true && $buildNumber < (int) $config->min_build_number) {
                $evaluated = $this->appVersionService->evaluate($config, $buildNumber);

                return response()->json([
                    'status' => false,
                    'message' => (string) $config->message_ar,
                    'data' => $evaluated,
                ], 426);
            }
        } catch (\Throwable $e) {
            report($e);

            return $next($request);
        }

        return $next($request);
    }
}

