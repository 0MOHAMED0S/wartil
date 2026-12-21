<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminMiddleware
{
    /**
     * Allow Platform Owners (role === 'admin') unconditionally.
     * Allow Supervisors (role === 'supervisor') ONLY while their supervisor profile is active.
     * Immediately revoke sessions of suspended/archived/invited supervisors on their next request.
     */
    public function handle(Request $request, Closure $next)
    {
        if (! Auth::guard('web')->check()) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'status' => false,
                    'message' => 'غير مصرح بالدخول.',
                ], 401);
            }

            return redirect()->route('admin.login');
        }

        $user = Auth::guard('web')->user();

        if ($user->isAdmin()) {
            return $next($request);
        }

        if ($user->isSupervisor()) {
            $supervisor = $user->supervisorProfile()->first();

            if (! $supervisor || ! $supervisor->isActive()) {
                Auth::guard('web')->logout();

                if ($request->hasSession()) {
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();
                }

                $message = 'تم إيقاف حسابك أو إلغاء صلاحية الوصول.';

                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json([
                        'status' => false,
                        'message' => $message,
                    ], 403);
                }

                return redirect()
                    ->route('admin.login')
                    ->withErrors(['email' => $message]);
            }

            if ($supervisor->last_action_at === null || $supervisor->last_action_at->lt(now()->subMinute())) {
                $supervisor->forceFill(['last_action_at' => now()])->saveQuietly();
            }

            return $next($request);
        }

        abort(403);
    }
}
