<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\AppVersionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AppVersionController extends Controller
{
    public function __construct(
        private readonly AppVersionService $appVersionService
    ) {}

    /**
     * Public cached app version check endpoint for Flutter Student & Teacher apps.
     */
    public function show(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'app_type' => ['required', 'in:teacher,student'],
            'platform' => ['required', 'in:android,ios'],
            'current_build' => ['nullable', 'integer', 'min:0'],
            'current_version' => ['nullable', 'string', 'max:30'],
        ]);

        $config = $this->appVersionService->getConfig(
            (string) $validated['app_type'],
            (string) $validated['platform']
        );

        if (! $config) {
            return response()->json([
                'status' => false,
                'message' => 'App version configuration not found.',
            ], 404);
        }

        $currentBuild = array_key_exists('current_build', $validated) && $validated['current_build'] !== null
            ? (int) $validated['current_build']
            : null;

        return response()->json([
            'status' => true,
            'message' => 'ok',
            'data' => $this->appVersionService->evaluate($config, $currentBuild),
        ], 200);
    }
}

