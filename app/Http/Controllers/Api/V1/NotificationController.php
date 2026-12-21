<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * List paginated In-App notifications for the authenticated user alongside unread_count.
     */
    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $perPage = (int) $request->query('per_page', 15);
        $perPage = max(1, min(50, $perPage));

        $query = $user->notifications()->latest();

        if ($request->boolean('unread_only')) {
            $query->whereNull('read_at');
        }

        $paginator = $query->paginate($perPage);

        $items = $paginator->getCollection()->map(function ($notification) {
            $raw = is_array($notification->data) ? $notification->data : [];
            $body = (string) ($raw['body'] ?? $raw['message'] ?? '');
            $extraData = is_array($raw['data'] ?? null)
                ? $raw['data']
                : (is_array($raw['payload'] ?? null) ? $raw['payload'] : []);

            return [
                'id' => (string) $notification->id,
                'type' => (string) ($raw['type'] ?? 'admin_broadcast'),
                'title' => (string) ($raw['title'] ?? 'إشعار جديد'),
                'body' => $body,
                'channel_id' => (string) ($raw['channel_id'] ?? config('fcm.default_channel_id', 'wartil_general')),
                'image_url' => $raw['image_url'] ?? null,
                'logo_url' => $raw['logo_url'] ?? ($raw['icon'] ?? asset(ltrim((string) config('fcm.default_logo_path', 'images/mainlogo.png'), '/'))),
                'target_id' => $raw['target_id'] ?? null,
                'action_url' => $raw['action_url'] ?? null,
                'data' => $extraData,
                'is_read' => $notification->read_at !== null,
                'read_at' => $notification->read_at?->toIso8601String(),
                'created_at' => $notification->created_at?->toIso8601String(),
                'created_at_human' => $notification->created_at?->diffForHumans(),
            ];
        })->values()->all();

        return response()->json([
            'status' => true,
            'message' => 'تم استرجاع الإشعارات بنجاح.',
            'data' => [
                'unread_count' => (int) $user->unreadNotifications()->count(),
                'notifications' => $items,
                'pagination' => [
                    'current_page' => $paginator->currentPage(),
                    'last_page' => $paginator->lastPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                    'has_more' => $paginator->hasMorePages(),
                ],
            ],
        ], 200);
    }

    /**
     * Mark a single In-App notification as read (strictly scoped to the authenticated user).
     */
    public function markAsRead(Request $request, string $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $notification = $user->notifications()
            ->where('id', $id)
            ->first();

        if (! $notification) {
            return response()->json([
                'status' => false,
                'message' => 'الإشعار غير موجود أو لا يخص المستخدم.',
            ], 404);
        }

        if ($notification->read_at === null) {
            $notification->markAsRead();
            $notification->refresh();
        }

        return response()->json([
            'status' => true,
            'message' => 'تم تحديد الإشعار كمقروء بنجاح.',
            'data' => [
                'notification_id' => (string) $notification->id,
                'is_read' => true,
                'read_at' => $notification->read_at?->toIso8601String(),
                'unread_count' => (int) $user->unreadNotifications()->count(),
            ],
        ], 200);
    }

    /**
     * Mark all unread In-App notifications for the authenticated user as read.
     */
    public function markAllAsRead(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $markedCount = $user->unreadNotifications()->update([
            'read_at' => now(),
        ]);

        return response()->json([
            'status' => true,
            'message' => 'تم تحديد جميع الإشعارات كمقروءة بنجاح.',
            'data' => [
                'marked_count' => (int) $markedCount,
                'unread_count' => 0,
            ],
        ], 200);
    }
}
