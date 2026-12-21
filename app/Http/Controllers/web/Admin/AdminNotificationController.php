<?php

namespace App\Http\Controllers\web\Admin;

use App\Events\AdminBroadcastEvent;
use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\User;
use App\Models\UserDeviceToken;
use App\Services\AuditLogService;
use App\Services\NotificationCenterService;
use App\Services\PermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AdminNotificationController extends Controller
{
    public const BROADCAST_CHANNELS = [
        'wartil_general',
        'wartil_bookings',
        'wartil_maqraa',
        'wartil_finance',
    ];

    public function __construct(
        private readonly NotificationCenterService $notificationCenter,
        private readonly AuditLogService $auditLog,
        private readonly PermissionService $permissionService
    ) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $notifications = $user->notifications()->latest()->paginate(20);

        $countries = collect();
        try {
            if (Schema::hasTable('countries')) {
                $countries = Country::query()
                    ->orderBy('name')
                    ->get(['id', 'name', 'code']);
            }
        } catch (\Throwable $e) {
            Log::warning('AdminNotificationController failed loading countries: '.$e->getMessage());
        }

        $targetUsers = User::query()
            ->whereIn('role', ['student', 'teacher'])
            ->orderBy('name')
            ->limit(500)
            ->get(['id', 'name', 'email', 'role']);

        $activeTokensCount = 0;
        try {
            if (Schema::hasTable('user_device_tokens')) {
                $activeTokensCount = UserDeviceToken::query()->active()->count();
            }
        } catch (\Throwable $e) {
            Log::warning('AdminNotificationController failed counting device tokens: '.$e->getMessage());
        }

        $stats = [
            'total_students' => User::query()->where('role', 'student')->count(),
            'total_teachers' => User::query()->where('role', 'teacher')->count(),
            'active_tokens' => $activeTokensCount,
            'unread_admin_count' => (int) $user->unreadNotifications()->count(),
        ];

        $configuredChannels = (array) config('fcm.channels', []);
        $channels = [];
        foreach (self::BROADCAST_CHANNELS as $channelKey) {
            $channels[$channelKey] = (string) ($configuredChannels[$channelKey]['label'] ?? $channelKey);
        }

        $canBroadcast = $this->permissionService->can($user, 'settings', 'edit');

        return view('dashboard.notification', compact(
            'notifications',
            'countries',
            'targetUsers',
            'stats',
            'channels',
            'canBroadcast'
        ));
    }

    public function markAsRead($id)
    {
        $notification = auth()->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        return back();
    }

    public function markAllAsRead()
    {
        auth()->user()->unreadNotifications->markAsRead();

        return back()->with('success', 'تم تحديد جميع الإشعارات كمقروءة.');
    }

    /**
     * Send unified broadcast notifications (In-App + FCM HTTP v1 Push + Audit Log).
     * Supports both AJAX JSON and traditional web redirects.
     */
    public function broadcast(Request $request)
    {
        // Backward compatibility with legacy form field names (target -> audience, message -> body)
        $request->merge([
            'audience' => $request->input('audience', $request->input('target')),
            'body' => $request->input('body', $request->input('message')),
            'channel_id' => $request->input('channel_id') ?: 'wartil_general',
        ]);

        $validated = $request->validate([
            'audience' => ['required', 'in:all,students,teachers,country,specific_user'],
            'country_id' => ['nullable', 'required_if:audience,country', 'integer', 'exists:countries,id'],
            'user_id' => ['nullable', 'required_if:audience,specific_user', 'integer', 'exists:users,id'],
            'title' => ['required', 'string', 'max:120'],
            'body' => ['required', 'string', 'max:500'],
            'channel_id' => ['required', 'in:'.implode(',', self::BROADCAST_CHANNELS)],
            'image_url' => ['nullable', 'url', 'max:500'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'action_url' => ['nullable', 'string', 'max:255'],
        ], [
            'audience.required' => 'يرجى تحديد الجمهور المستهدف للإشعار.',
            'audience.in' => 'فئة الجمهور المستهدف غير صالحة.',
            'country_id.required_if' => 'يرجى اختيار الدولة المستهدفة.',
            'country_id.exists' => 'الدولة المحددة غير موجودة.',
            'user_id.required_if' => 'يرجى اختيار المستخدم المستهدف.',
            'user_id.exists' => 'المستخدم المحدد غير موجود.',
            'title.required' => 'عنوان الإشعار مطلوب.',
            'title.max' => 'عنوان الإشعار يجب ألا يتجاوز 120 حرفاً.',
            'body.required' => 'نص الإشعار مطلوب.',
            'body.max' => 'نص الإشعار يجب ألا يتجاوز 500 حرف.',
            'channel_id.in' => 'قناة الإشعار المحددة غير صالحة.',
            'image_url.url' => 'رابط صورة الإشعار غير صالح.',
            'image.image' => 'الملف المرفوع يجب أن يكون صورة صالحة.',
            'image.max' => 'حجم الصورة يجب ألا يتجاوز 2 ميجابايت.',
        ]);

        try {
            $audience = (string) $validated['audience'];
            $title = trim((string) $validated['title']);
            $body = trim((string) $validated['body']);
            $channelId = (string) $validated['channel_id'];
            $actionUrl = ! empty($validated['action_url']) ? trim((string) $validated['action_url']) : null;

            // Handle optional Rich Push image upload or URL
            $resolvedImageUrl = null;
            if ($request->hasFile('image')) {
                $file = $request->file('image');
                $uploadDir = public_path('uploads/notifications');
                File::ensureDirectoryExists($uploadDir);
                $extension = strtolower((string) ($file->getClientOriginalExtension() ?: 'png'));
                $filename = 'notif_'.now()->format('Ymd_His').'_'.Str::random(10).'.'.$extension;
                $file->move($uploadDir, $filename);
                $resolvedImageUrl = asset('uploads/notifications/'.$filename);
            } elseif (! empty($validated['image_url'])) {
                $resolvedImageUrl = trim((string) $validated['image_url']);
            }

            // Resolve targeted users & optional app_type filter
            $country = null;
            $specificUser = null;
            $appTypeFilter = null;

            [$userIds, $country, $specificUser, $appTypeFilter] = $this->resolveAudienceTarget(
                $audience,
                isset($validated['country_id']) ? (int) $validated['country_id'] : null,
                isset($validated['user_id']) ? (int) $validated['user_id'] : null
            );

            if ($userIds->isEmpty()) {
                $emptyMessage = 'لا يوجد مستخدمون نشطون في الفئة المستهدفة لإرسال الإشعار.';

                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json([
                        'status' => false,
                        'message' => $emptyMessage,
                    ], 422);
                }

                return back()->with('error', $emptyMessage);
            }

            $payloadData = array_filter([
                'audience' => $audience,
                'action_url' => $actionUrl,
                'country_id' => $country?->id,
                'target_user_id' => $specificUser?->id,
                'sent_by_id' => $request->user()?->id,
            ], fn ($v) => $v !== null && $v !== '');

            $dispatchOptions = [
                'channel_id' => $channelId,
                'image_url' => $resolvedImageUrl,
            ];

            if ($appTypeFilter !== null) {
                $dispatchOptions['app_type'] = $appTypeFilter;
            }

            // Dispatch unified In-App + FCM HTTP v1 Push in chunks
            $summary = $this->notificationCenter->notifyUsers(
                $userIds,
                'admin_broadcast',
                $title,
                $body,
                $payloadData,
                $dispatchOptions
            );

            // Best-effort Pusher broadcast for legacy connected web/mobile listeners
            try {
                broadcast(new AdminBroadcastEvent($audience, [
                    'type' => 'admin_broadcast',
                    'title' => $title,
                    'body' => $body,
                    'message' => $body,
                    'channel_id' => $channelId,
                    'image_url' => $resolvedImageUrl,
                    'action_url' => $actionUrl,
                ]));
            } catch (\Throwable $pusherException) {
                Log::warning('AdminBroadcastEvent Pusher dispatch failed (non-blocking)', [
                    'audience' => $audience,
                    'error' => $pusherException->getMessage(),
                ]);
            }

            $audienceLabel = $this->resolveAudienceLabel($audience, $country, $specificUser);

            // Record Executive Audit Log entry
            $this->auditLog->log(
                'notifications',
                'broadcast',
                "إرسال إشعار جماعي بعنوان ({$title}) إلى {$audienceLabel}",
                $specificUser,
                "بث جماعي: {$audienceLabel}",
                null,
                [
                    'audience' => $audience,
                    'title' => $title,
                    'channel_id' => $channelId,
                    'image_url' => $resolvedImageUrl,
                    'action_url' => $actionUrl,
                    'users_targeted' => $summary['users_targeted'],
                    'in_app_created' => $summary['in_app_created'],
                    'tokens_targeted' => $summary['tokens_targeted'],
                    'push_sent' => $summary['push_sent'],
                    'push_failed' => $summary['push_failed'],
                ],
                $request->user()
            );

            $successMessage = "تم إرسال الإشعار بنجاح إلى {$summary['users_targeted']} مستخدم ({$summary['push_sent']} إشعار فوري ناجح من أصل {$summary['tokens_targeted']} جهاز نشط).";

            $summaryPayload = array_merge($summary, [
                'audience' => $audience,
                'audience_label' => $audienceLabel,
                'channel_id' => $channelId,
                'image_url' => $resolvedImageUrl,
                'title' => $title,
            ]);

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'status' => true,
                    'message' => $successMessage,
                    'summary' => $summaryPayload,
                ], 200);
            }

            return back()
                ->with('success', $successMessage)
                ->with('broadcast_summary', $summaryPayload);
        } catch (\Throwable $e) {
            Log::error('Broadcast Notification Error: '.$e->getMessage(), [
                'audience' => $validated['audience'] ?? null,
            ]);

            $errorMessage = 'حدث خطأ أثناء إرسال الإشعار. يرجى المحاولة مجدداً.';

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'status' => false,
                    'message' => $errorMessage,
                ], 500);
            }

            return back()->with('error', $errorMessage);
        }
    }

    /**
     * Resolve target user IDs, optional Country/User models, and app_type filter.
     *
     * @return array{0: Collection<int, int>, 1: ?Country, 2: ?User, 3: ?string}
     */
    private function resolveAudienceTarget(string $audience, ?int $countryId, ?int $userId): array
    {
        if ($audience === 'students') {
            return [
                User::query()->where('role', 'student')->pluck('id'),
                null,
                null,
                UserDeviceToken::APP_STUDENT,
            ];
        }

        if ($audience === 'teachers') {
            return [
                User::query()->where('role', 'teacher')->pluck('id'),
                null,
                null,
                UserDeviceToken::APP_TEACHER,
            ];
        }

        if ($audience === 'country' && $countryId) {
            $country = Country::find($countryId);
            if (! $country) {
                return [collect(), null, null, null];
            }

            $hasTeachersTable = Schema::hasTable('teachers') && Schema::hasTable('teacher_applications');
            $countryMatchers = array_values(array_filter(array_unique([
                trim((string) $country->code),
                trim((string) $country->name),
            ])));

            $ids = User::query()
                ->whereIn('role', ['student', 'teacher'])
                ->where(function ($query) use ($country, $hasTeachersTable, $countryMatchers) {
                    $query->whereHas('student', fn ($sq) => $sq->where('country_id', $country->id));

                    if ($hasTeachersTable && $countryMatchers !== []) {
                        $query->orWhereHas('teacher.application', function ($tq) use ($countryMatchers) {
                            $tq->whereIn('origin_country', $countryMatchers)
                                ->orWhereIn('residence_location', $countryMatchers);
                        });
                    }
                })
                ->pluck('id');

            return [$ids, $country, null, null];
        }

        if ($audience === 'specific_user' && $userId) {
            $specificUser = User::find($userId);

            return [
                $specificUser ? collect([$specificUser->id]) : collect(),
                null,
                $specificUser,
                null,
            ];
        }

        // Default: 'all' — all active students and teachers
        return [
            User::query()->whereIn('role', ['student', 'teacher'])->pluck('id'),
            null,
            null,
            null,
        ];
    }

    private function resolveAudienceLabel(string $audience, ?Country $country, ?User $specificUser): string
    {
        return match ($audience) {
            'students' => 'جميع الطلاب',
            'teachers' => 'جميع المعلمين',
            'country' => $country ? "مستخدمي دولة {$country->name}" : 'دولة محددة',
            'specific_user' => $specificUser ? "المستخدم: {$specificUser->name}" : 'مستخدم محدد',
            default => 'جميع المستخدمين (الطلاب والمعلمين)',
        };
    }
}
