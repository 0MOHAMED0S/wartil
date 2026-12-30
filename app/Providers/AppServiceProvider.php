<?php

namespace App\Providers;

use App\Models\Teacher;
use App\Observers\TeacherObserver;
use App\Services\PermissionService;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // استخدام Bootstrap لترقيم الصفحات لمنع تكبير أيقونات SVG
        Paginator::useBootstrapFive();

        // Track teacher online/offline availability sessions automatically across all entry points
        Teacher::observe(TeacherObserver::class);

        // Blade directive for clean dashboard permission gating: @canPerm('module', 'action') ... @endcanPerm
        Blade::if('canPerm', function (string $module, string $action = 'view'): bool {
            return app(PermissionService::class)->can(auth()->user(), $module, $action);
        });

        // Broadcast routes are registered in routes/api.php
        // channels.php is loaded by bootstrap/app.php
        // 1️⃣ تسجيل أي نجاح في الإشعارات
        \Illuminate\Support\Facades\Event::listen(function (\Illuminate\Notifications\Events\NotificationSent $event) {
            \Illuminate\Support\Facades\Log::info('✅ الإشعار نجح!', [
                'channel' => $event->channel, // 👈 هنا سنرى اسم القناة التي نجحت
                'user' => $event->notifiable->id ?? 'Unknown',
            ]);
        });

        // 2️⃣ تسجيل أي فشل
        \Illuminate\Support\Facades\Event::listen(function (\Illuminate\Notifications\Events\NotificationFailed $event) {
            \Illuminate\Support\Facades\Log::error('🚨 الإشعار فشل!', [
                'channel' => $event->channel,
                'error' => $event->data,
            ]);
        });
    }
}
