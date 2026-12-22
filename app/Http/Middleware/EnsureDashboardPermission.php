<?php

namespace App\Http\Middleware;

use App\Services\PermissionService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureDashboardPermission
{
    public function __construct(
        private readonly PermissionService $permissionService
    ) {}

    /**
     * Enforce server-side dashboard module/action permissions.
     * Supports pipe-separated OR actions (e.g., `perm:withdrawals,approve|reject`).
     */
    public function handle(Request $request, Closure $next, string $module, string $action = 'view'): Response
    {
        $user = Auth::guard('web')->user() ?? $request->user();

        if (! $user) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'status' => false,
                    'message' => 'يرجى تسجيل الدخول أولاً.',
                ], 401);
            }

            return redirect()->route('admin.login');
        }

        if ($this->permissionService->isOwner($user)) {
            return $next($request);
        }

        $actions = array_values(array_filter(array_map('trim', explode('|', $action))));
        if ($actions === []) {
            $actions = ['view'];
        }

        $allowed = false;
        foreach ($actions as $candidateAction) {
            if ($this->permissionService->can($user, $module, $candidateAction)) {
                $allowed = true;
                break;
            }
        }

        if ($allowed) {
            return $next($request);
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => false,
                'message' => 'عذراً، لا تملك صلاحية تنفيذ هذا الإجراء.',
            ], 403);
        }

        $fallbackRoute = $this->permissionService->firstPermittedRoute($user);

        return response()->view('errors.403_dashboard', [
            'module' => $module,
            'action' => $action,
            'moduleLabel' => $this->permissionService->moduleLabel($module),
            'actionLabel' => collect($actions)
                ->map(fn (string $act) => $this->permissionService->actionLabel($act))
                ->implode(' / '),
            'fallbackRoute' => $fallbackRoute,
        ], 403);
    }
}
