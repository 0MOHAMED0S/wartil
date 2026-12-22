<?php

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'admin' => \App\Http\Middleware\AdminMiddleware::class,
            'perm' => \App\Http\Middleware\EnsureDashboardPermission::class,
        ]);

        $middleware->redirectGuestsTo(function (Request $request): ?string {
            if ($request->expectsJson() || $request->ajax() || $request->is('api/*')) {
                return null;
            }

            return route('admin.login');
        });

        $middleware->appendToGroup('api', \App\Http\Middleware\EnforceAppVersion::class);

        $middleware->validateCsrfTokens(except: [
            'api/student/paytabs/*',
            'api/student/paytabs/response',
            'api/student/paytabs/callback',

            'api/gifts/payment/callback', // مسار الـ Webhook (إن كان يطبق عليه الـ CSRF)
            'gifts/payment/response',     // 🚨 أهم مسار لأنه في web.php وسيستقبل POST من المتصفح
            'gifts/payment/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->expectsJson() || $request->ajax() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'Unauthenticated.',
                ], 401);
            }

            return redirect()->guest(route('admin.login'));
        });
    })->create();
