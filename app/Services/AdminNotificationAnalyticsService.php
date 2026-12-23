<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminNotificationAnalyticsService
{
    /**
     * Canonical Arabic metadata for notification types across platform & admin inbox.
     *
     * @return array<string, array{label: string, category: string, badge_class: string, icon: string}>
     */
    public function typeCatalog(): array
    {
        return [
            'admin_broadcast' => [
                'label' => 'بث إداري',
                'category' => 'إداري',
                'badge_class' => 'bg-success-subtle text-success border border-success-subtle',
                'icon' => 'fa-bullhorn',
            ],
            'daily_free_minutes' => [
                'label' => 'دقائق مجانية يومية',
                'category' => 'دقائق يومية',
                'badge_class' => 'bg-info-subtle text-info-emphasis border border-info-subtle',
                'icon' => 'fa-arrows-rotate',
            ],
            'gift_received' => [
                'label' => 'هدية / دقائق مجانية',
                'category' => 'مالي',
                'badge_class' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
                'icon' => 'fa-gift',
            ],
            'wallet_recharged' => [
                'label' => 'شحن المحفظة',
                'category' => 'مالي',
                'badge_class' => 'bg-success-subtle text-success border border-success-subtle',
                'icon' => 'fa-wallet',
            ],
            'low_balance' => [
                'label' => 'تنبيه انخفاض الرصيد',
                'category' => 'مالي',
                'badge_class' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
                'icon' => 'fa-hourglass-half',
            ],
            'booking_confirmed' => [
                'label' => 'تأكيد حجز',
                'category' => 'حجوزات',
                'badge_class' => 'bg-primary-subtle text-primary border border-primary-subtle',
                'icon' => 'fa-calendar-check',
            ],
            'booking_reminder' => [
                'label' => 'تذكير حجز',
                'category' => 'حجوزات',
                'badge_class' => 'bg-primary-subtle text-primary border border-primary-subtle',
                'icon' => 'fa-clock',
            ],
            'booking_cancelled' => [
                'label' => 'إلغاء حجز',
                'category' => 'حجوزات',
                'badge_class' => 'bg-danger-subtle text-danger border border-danger-subtle',
                'icon' => 'fa-calendar-xmark',
            ],
            'maqraa_reminder' => [
                'label' => 'تذكير بالمقرأة',
                'category' => 'المقرأة',
                'badge_class' => 'bg-info-subtle text-info-emphasis border border-info-subtle',
                'icon' => 'fa-book-quran',
            ],
            'maqraa_started' => [
                'label' => 'بدء جلسة المقرأة',
                'category' => 'المقرأة',
                'badge_class' => 'bg-info-subtle text-info-emphasis border border-info-subtle',
                'icon' => 'fa-video',
            ],
            'teacher_approved' => [
                'label' => 'قبول معلم',
                'category' => 'إداري',
                'badge_class' => 'bg-success-subtle text-success border border-success-subtle',
                'icon' => 'fa-user-check',
            ],
            'teacher_rejected' => [
                'label' => 'رفض طلب معلم',
                'category' => 'إداري',
                'badge_class' => 'bg-danger-subtle text-danger border border-danger-subtle',
                'icon' => 'fa-user-xmark',
            ],
            'withdrawal_approved' => [
                'label' => 'موافقة سحب أرباح',
                'category' => 'مالي',
                'badge_class' => 'bg-success-subtle text-success border border-success-subtle',
                'icon' => 'fa-money-bill-transfer',
            ],
            'withdrawal_rejected' => [
                'label' => 'رفض سحب أرباح',
                'category' => 'مالي',
                'badge_class' => 'bg-danger-subtle text-danger border border-danger-subtle',
                'icon' => 'fa-ban',
            ],
            'new_ad' => [
                'label' => 'إعلان وعرض جديد',
                'category' => 'عام',
                'badge_class' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
                'icon' => 'fa-rectangle-ad',
            ],
            'new_rating' => [
                'label' => 'تقييم جديد',
                'category' => 'عام',
                'badge_class' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
                'icon' => 'fa-star',
            ],
            'new_report' => [
                'label' => 'تقرير جلسة جديد',
                'category' => 'عام',
                'badge_class' => 'bg-secondary-subtle text-secondary border border-secondary-subtle',
                'icon' => 'fa-file-lines',
            ],
            'new_student' => [
                'label' => 'طالب جديد',
                'category' => 'إداري',
                'badge_class' => 'bg-primary-subtle text-primary border border-primary-subtle',
                'icon' => 'fa-user-graduate',
            ],
            'new_order' => [
                'label' => 'طلب شراء باقة',
                'category' => 'مالي',
                'badge_class' => 'bg-success-subtle text-success border border-success-subtle',
                'icon' => 'fa-sack-dollar',
            ],
            'new_teacher_application' => [
                'label' => 'طلب انضمام معلم',
                'category' => 'إداري',
                'badge_class' => 'bg-info-subtle text-info-emphasis border border-info-subtle',
                'icon' => 'fa-chalkboard-user',
            ],
            'new_withdrawal' => [
                'label' => 'طلب سحب أرباح',
                'category' => 'مالي',
                'badge_class' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
                'icon' => 'fa-money-bill-transfer',
            ],
            'withdrawal_cancelled' => [
                'label' => 'إلغاء طلب سحب',
                'category' => 'مالي',
                'badge_class' => 'bg-danger-subtle text-danger border border-danger-subtle',
                'icon' => 'fa-ban',
            ],
            'missed_call' => [
                'label' => 'مكالمة فائتة',
                'category' => 'حجوزات',
                'badge_class' => 'bg-danger-subtle text-danger border border-danger-subtle',
                'icon' => 'fa-phone-slash',
            ],
            'incoming_call' => [
                'label' => 'مكالمة واردة',
                'category' => 'حجوزات',
                'badge_class' => 'bg-primary-subtle text-primary border border-primary-subtle',
                'icon' => 'fa-phone-volume',
            ],
        ];
    }

    /**
     * Resolve display metadata for a notification type key.
     *
     * @return array{label: string, category: string, badge_class: string, icon: string}
     */
    public function resolveTypeMeta(?string $type): array
    {
        $key = trim((string) $type);
        $catalog = $this->typeCatalog();

        if ($key !== '' && isset($catalog[$key])) {
            return $catalog[$key];
        }

        $fcmTypes = (array) config('fcm.types', []);
        if ($key !== '' && isset($fcmTypes[$key]['label'])) {
            return [
                'label' => (string) $fcmTypes[$key]['label'],
                'category' => 'عام',
                'badge_class' => 'bg-secondary-subtle text-secondary border border-secondary-subtle',
                'icon' => 'fa-bell',
            ];
        }

        return [
            'label' => $key !== '' ? $key : 'إشعار عام',
            'category' => 'عام',
            'badge_class' => 'bg-secondary-subtle text-secondary border border-secondary-subtle',
            'icon' => 'fa-bell',
        ];
    }

    /**
     * Resolve Arabic channel label.
     */
    public function resolveChannelLabel(?string $channelId): string
    {
        $key = trim((string) $channelId);
        if ($key === '') {
            return 'عام';
        }

        $configured = (array) config('fcm.channels', []);
        if (isset($configured[$key]['label'])) {
            return (string) $configured[$key]['label'];
        }

        return $key;
    }

    /**
     * Compute platform-wide delivery KPIs in 2 indexed O(1) SQL queries (zero N+1).
     *
     * @return array{
     *     total_campaigns: int,
     *     total_reached: int,
     *     read_count: int,
     *     unread_count: int,
     *     read_rate: float,
     *     today_count: int
     * }
     */
    public function getGlobalDeliveryKpis(): array
    {
        if (! Schema::hasTable('notifications')) {
            return [
                'total_campaigns' => 0,
                'total_reached' => 0,
                'read_count' => 0,
                'unread_count' => 0,
                'read_rate' => 0.0,
                'today_count' => 0,
            ];
        }

        $todayStart = Carbon::today()->toDateTimeString();

        $agg = DB::table('notifications')
            ->selectRaw(
                'COUNT(*) as total_reached, '
                .'SUM(CASE WHEN read_at IS NOT NULL THEN 1 ELSE 0 END) as read_count, '
                .'SUM(CASE WHEN read_at IS NULL THEN 1 ELSE 0 END) as unread_count, '
                .'SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) as today_count',
                [$todayStart]
            )
            ->first();

        $totalReached = (int) ($agg->total_reached ?? 0);
        $readCount = (int) ($agg->read_count ?? 0);
        $unreadCount = (int) ($agg->unread_count ?? 0);
        $todayCount = (int) ($agg->today_count ?? 0);
        $readRate = $totalReached > 0 ? round(($readCount / $totalReached) * 100, 1) : 0.0;

        $totalCampaigns = $totalReached > 0
            ? (int) DB::query()->fromSub($this->buildGroupedHistoryBaseQuery([]), 'dfm_campaigns')->count()
            : 0;

        return [
            'total_campaigns' => $totalCampaigns,
            'total_reached' => $totalReached,
            'read_count' => $readCount,
            'unread_count' => $unreadCount,
            'read_rate' => $readRate,
            'today_count' => $todayCount,
        ];
    }

    /**
     * Paginate the authenticated Admin's Inbox notifications with server-side filters (zero N+1).
     *
     * @param  array{status?: string, type?: string, search?: string, from?: string, to?: string}  $filters
     */
    public function getFilteredAdminInbox(User $user, array $filters = [], int $perPage = 15, string $pageName = 'inbox_page'): LengthAwarePaginator
    {
        $query = $user->notifications()->latest('created_at');

        $status = (string) ($filters['status'] ?? 'all');
        if ($status === 'unread') {
            $query->whereNull('read_at');
        } elseif ($status === 'read') {
            $query->whereNotNull('read_at');
        }

        $type = trim((string) ($filters['type'] ?? ''));
        if ($type !== '' && $type !== 'all') {
            $typeExpr = $this->jsonExtractExpr('type');
            $query->whereRaw("{$typeExpr} = ?", [$type]);
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $like = '%'.$search.'%';
            $titleExpr = $this->jsonExtractExpr('title');
            $bodyExpr = $this->bodyExtractExpr();
            $query->where(function ($q) use ($titleExpr, $bodyExpr, $like) {
                $q->whereRaw("{$titleExpr} LIKE ?", [$like])
                    ->orWhereRaw("{$bodyExpr} LIKE ?", [$like]);
            });
        }

        $from = $this->parseDateFilter($filters['from'] ?? null, true);
        if ($from !== null) {
            $query->where('created_at', '>=', $from);
        }

        $to = $this->parseDateFilter($filters['to'] ?? null, false);
        if ($to !== null) {
            $query->where('created_at', '<=', $to);
        }

        return $query->paginate($perPage, ['*'], $pageName)->withQueryString();
    }

    /**
     * Paginate grouped platform-wide Sent & System Notification History with exact delivery/read metrics.
     * Executes in strictly 2 O(1) SQL queries regardless of row count (Hostinger-safe).
     *
     * @param  array{type?: string, channel?: string, status?: string, search?: string, from?: string, to?: string}  $filters
     */
    public function getGroupedSentHistory(
        array $filters = [],
        int $perPage = 15,
        int $page = 1,
        string $pageName = 'history_page',
        string $path = ''
    ): LengthAwarePaginator {
        $page = max(1, $page);

        if (! Schema::hasTable('notifications')) {
            return new LengthAwarePaginator([], 0, $perPage, $page, ['path' => $path, 'pageName' => $pageName]);
        }

        $groupedQuery = $this->buildGroupedHistoryBaseQuery($filters);
        $total = (int) DB::query()->fromSub(clone $groupedQuery, 'notif_history_count')->count();

        $rows = $total > 0
            ? (clone $groupedQuery)
                ->orderByDesc('latest_sent_at')
                ->orderByDesc('sample_id')
                ->offset(($page - 1) * $perPage)
                ->limit($perPage)
                ->get()
            : collect();

        $items = $rows->map(function ($row) {
            $reached = (int) ($row->reached_count ?? 0);
            $read = (int) ($row->read_count ?? 0);
            $unread = (int) ($row->unread_count ?? 0);
            $readRate = $reached > 0 ? round(($read / $reached) * 100, 1) : 0.0;
            $typeKey = trim((string) ($row->notif_type ?? ''));
            $channelKey = trim((string) ($row->notif_channel ?? ''));
            $meta = $this->resolveTypeMeta($typeKey);
            $sentAt = ! empty($row->latest_sent_at) ? Carbon::parse($row->latest_sent_at) : null;

            return (object) [
                'sample_id' => (string) $row->sample_id,
                'type' => $typeKey !== '' ? $typeKey : 'general',
                'type_label' => $meta['label'],
                'category_label' => $meta['category'],
                'badge_class' => $meta['badge_class'],
                'icon' => $meta['icon'],
                'channel_id' => $channelKey !== '' ? $channelKey : 'wartil_general',
                'channel_label' => $this->resolveChannelLabel($channelKey),
                'title' => trim((string) ($row->notif_title ?? '')) !== '' ? (string) $row->notif_title : 'إشعار بدون عنوان',
                'body' => (string) ($row->notif_body ?? ''),
                'reached_count' => $reached,
                'read_count' => $read,
                'unread_count' => $unread,
                'read_rate' => $readRate,
                'sent_at' => $sentAt,
                'sent_at_formatted' => $sentAt ? $sentAt->format('Y-m-d h:i A') : '-',
                'sent_at_human' => $sentAt ? $sentAt->diffForHumans() : '-',
            ];
        });

        $paginator = new LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $page,
            [
                'path' => $path !== '' ? $path : request()->url(),
                'pageName' => $pageName,
            ]
        );

        return $paginator->withQueryString();
    }

    /**
     * Load complete delivery analytics & paginated/limited recipients breakdown for a notification group
     * identified by any representative notification UUID from that group. Strictly O(1) queries (zero N+1).
     *
     * @return array<string, mixed>|null
     */
    public function getHistoryGroupDetails(string $sampleNotificationId, string $recipientStatus = 'all', int $page = 1, int $perPage = 25): ?array
    {
        if (! Schema::hasTable('notifications')) {
            return null;
        }

        $sample = DB::table('notifications')->where('id', $sampleNotificationId)->first();
        if (! $sample) {
            return null;
        }

        $decoded = is_string($sample->data) ? (json_decode($sample->data, true) ?: []) : (array) $sample->data;
        $typeKey = (string) ($decoded['type'] ?? '');
        $title = (string) ($decoded['title'] ?? '');
        $body = (string) ($decoded['body'] ?? ($decoded['message'] ?? ''));
        $channelKey = (string) ($decoded['channel_id'] ?? '');
        $imageUrl = isset($decoded['image_url']) && is_string($decoded['image_url']) && trim($decoded['image_url']) !== ''
            ? trim($decoded['image_url'])
            : null;
        $actionUrl = isset($decoded['action_url']) && is_string($decoded['action_url']) && trim($decoded['action_url']) !== ''
            ? trim($decoded['action_url'])
            : null;
        $sentAt = $sample->created_at ? Carbon::parse($sample->created_at) : Carbon::now();
        $sentMinute = $sentAt->format('Y-m-d H:i');

        $typeExpr = $this->jsonExtractExpr('type');
        $titleExpr = $this->jsonExtractExpr('title');
        $bodyExpr = $this->bodyExtractExpr();
        $channelExpr = $this->jsonExtractExpr('channel_id');
        $minuteExpr = $this->minuteBucketExpr();

        $matchQuery = DB::table('notifications')
            ->whereRaw("{$typeExpr} = ?", [$typeKey])
            ->whereRaw("{$titleExpr} = ?", [$title])
            ->whereRaw("{$bodyExpr} = ?", [$body])
            ->whereRaw("{$channelExpr} = ?", [$channelKey])
            ->whereRaw("{$minuteExpr} = ?", [$sentMinute]);

        // 1. Exact group-wide delivery counts
        $agg = (clone $matchQuery)
            ->selectRaw(
                'COUNT(*) as reached_count, '
                .'SUM(CASE WHEN read_at IS NOT NULL THEN 1 ELSE 0 END) as read_count, '
                .'SUM(CASE WHEN read_at IS NULL THEN 1 ELSE 0 END) as unread_count, '
                .'MAX(created_at) as latest_sent_at'
            )
            ->first();

        $reached = (int) ($agg->reached_count ?? 0);
        $read = (int) ($agg->read_count ?? 0);
        $unread = (int) ($agg->unread_count ?? 0);
        $readRate = $reached > 0 ? round(($read / $reached) * 100, 1) : 0.0;

        // 2. Paginated recipients sample filtered by read/unread status
        $recipientQuery = clone $matchQuery;
        if ($recipientStatus === 'read') {
            $recipientQuery->whereNotNull('read_at');
        } elseif ($recipientStatus === 'unread') {
            $recipientQuery->whereNull('read_at');
        }

        $filteredTotal = (int) (clone $recipientQuery)->count();
        $page = max(1, $page);
        $perPage = max(1, min(50, $perPage));

        $recipientRows = (clone $recipientQuery)
            ->orderByRaw('CASE WHEN read_at IS NULL THEN 1 ELSE 0 END ASC')
            ->orderByDesc('read_at')
            ->orderByDesc('created_at')
            ->offset(($page - 1) * $perPage)
            ->limit($perPage)
            ->get(['id', 'notifiable_id', 'notifiable_type', 'read_at', 'created_at']);

        // 3. Single batch query to hydrate all recipient Users (ZERO N+1!)
        $userIds = $recipientRows->pluck('notifiable_id')->filter()->unique()->values()->all();

        $usersMap = $userIds !== []
            ? User::withTrashed()
                ->whereIn('id', $userIds)
                ->get(['id', 'name', 'email', 'role'])
                ->keyBy('id')
            : collect();

        $roleLabels = [
            'student' => 'طالب',
            'teacher' => 'معلم',
            'admin' => 'مدير عام',
            'supervisor' => 'مشرف',
        ];

        $recipients = $recipientRows->map(function ($row) use ($usersMap, $roleLabels) {
            $user = $usersMap->get($row->notifiable_id);
            $isRead = $row->read_at !== null;
            $readAt = $isRead ? Carbon::parse($row->read_at) : null;
            $role = $user ? (string) $user->role : 'unknown';

            return [
                'notification_id' => (string) $row->id,
                'user_id' => (int) $row->notifiable_id,
                'name' => $user ? (string) $user->name : "مستخدم #{$row->notifiable_id}",
                'email' => $user ? (string) $user->email : '—',
                'role' => $role,
                'role_label' => $roleLabels[$role] ?? $role,
                'is_read' => $isRead,
                'status_label' => $isRead ? 'مقروء' : 'غير مقروء',
                'read_at' => $readAt ? $readAt->format('Y-m-d h:i A') : null,
                'read_at_human' => $readAt ? $readAt->diffForHumans() : null,
            ];
        })->values()->all();

        $meta = $this->resolveTypeMeta($typeKey);
        $latestSent = ! empty($agg->latest_sent_at) ? Carbon::parse($agg->latest_sent_at) : $sentAt;

        return [
            'sample_id' => (string) $sample->id,
            'title' => $title !== '' ? $title : 'إشعار بدون عنوان',
            'body' => $body,
            'type' => $typeKey !== '' ? $typeKey : 'general',
            'type_label' => $meta['label'],
            'category_label' => $meta['category'],
            'badge_class' => $meta['badge_class'],
            'icon' => $meta['icon'],
            'channel_id' => $channelKey !== '' ? $channelKey : 'wartil_general',
            'channel_label' => $this->resolveChannelLabel($channelKey),
            'image_url' => $imageUrl,
            'action_url' => $actionUrl,
            'sent_at' => $latestSent->format('Y-m-d h:i A'),
            'sent_at_human' => $latestSent->diffForHumans(),
            'stats' => [
                'reached_count' => $reached,
                'read_count' => $read,
                'unread_count' => $unread,
                'read_rate' => $readRate,
            ],
            'recipients' => $recipients,
            'pagination' => [
                'total' => $filteredTotal,
                'per_page' => $perPage,
                'current_page' => $page,
                'last_page' => max(1, (int) ceil($filteredTotal / $perPage)),
            ],
        ];
    }

    /**
     * Build the base SQL grouping query for platform-wide notification history.
     * 100% compliant with MySQL ONLY_FULL_GROUP_BY and SQLite 3.38+.
     *
     * @param  array{type?: string, channel?: string, status?: string, search?: string, from?: string, to?: string}  $filters
     */
    private function buildGroupedHistoryBaseQuery(array $filters): Builder
    {
        $typeExpr = $this->jsonExtractExpr('type');
        $titleExpr = $this->jsonExtractExpr('title');
        $bodyExpr = $this->bodyExtractExpr();
        $channelExpr = $this->jsonExtractExpr('channel_id');
        $minuteExpr = $this->minuteBucketExpr();

        $query = DB::table('notifications')
            ->selectRaw(
                'MAX(id) as sample_id, '
                ."{$typeExpr} as notif_type, "
                ."{$titleExpr} as notif_title, "
                ."{$bodyExpr} as notif_body, "
                ."{$channelExpr} as notif_channel, "
                ."{$minuteExpr} as sent_minute, "
                .'MAX(created_at) as latest_sent_at, '
                .'COUNT(*) as reached_count, '
                .'SUM(CASE WHEN read_at IS NOT NULL THEN 1 ELSE 0 END) as read_count, '
                .'SUM(CASE WHEN read_at IS NULL THEN 1 ELSE 0 END) as unread_count'
            );

        $type = trim((string) ($filters['type'] ?? ''));
        if ($type !== '' && $type !== 'all') {
            $query->whereRaw("{$typeExpr} = ?", [$type]);
        }

        $channel = trim((string) ($filters['channel'] ?? ''));
        if ($channel !== '' && $channel !== 'all') {
            $query->whereRaw("{$channelExpr} = ?", [$channel]);
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function (Builder $q) use ($titleExpr, $bodyExpr, $like) {
                $q->whereRaw("{$titleExpr} LIKE ?", [$like])
                    ->orWhereRaw("{$bodyExpr} LIKE ?", [$like]);
            });
        }

        $from = $this->parseDateFilter($filters['from'] ?? null, true);
        if ($from !== null) {
            $query->where('created_at', '>=', $from);
        }

        $to = $this->parseDateFilter($filters['to'] ?? null, false);
        if ($to !== null) {
            $query->where('created_at', '<=', $to);
        }

        $query->groupByRaw("{$typeExpr}, {$titleExpr}, {$bodyExpr}, {$channelExpr}, {$minuteExpr}");

        $status = (string) ($filters['status'] ?? 'all');
        if ($status === 'all_read') {
            $query->havingRaw('SUM(CASE WHEN read_at IS NULL THEN 1 ELSE 0 END) = 0');
        } elseif ($status === 'has_unread') {
            $query->havingRaw('SUM(CASE WHEN read_at IS NULL THEN 1 ELSE 0 END) > 0');
        } elseif ($status === 'unread_only') {
            $query->havingRaw('SUM(CASE WHEN read_at IS NOT NULL THEN 1 ELSE 0 END) = 0');
        }

        return $query;
    }

    private function isSqlite(): bool
    {
        return DB::connection()->getDriverName() === 'sqlite';
    }

    private function jsonExtractExpr(string $key): string
    {
        return $this->isSqlite()
            ? "COALESCE(json_extract(data, '\$.{$key}'), '')"
            : "COALESCE(JSON_UNQUOTE(JSON_EXTRACT(data, '\$.{$key}')), '')";
    }

    private function bodyExtractExpr(): string
    {
        return $this->isSqlite()
            ? "COALESCE(json_extract(data, '\$.body'), json_extract(data, '\$.message'), '')"
            : "COALESCE(JSON_UNQUOTE(JSON_EXTRACT(data, '\$.body')), JSON_UNQUOTE(JSON_EXTRACT(data, '\$.message')), '')";
    }

    private function minuteBucketExpr(): string
    {
        return $this->isSqlite()
            ? "strftime('%Y-%m-%d %H:%M', created_at)"
            : "DATE_FORMAT(created_at, '%Y-%m-%d %H:%i')";
    }

    private function parseDateFilter(?string $raw, bool $startOfDay): ?string
    {
        $trimmed = trim((string) $raw);
        if ($trimmed === '' || preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed) !== 1) {
            return null;
        }

        try {
            $carbon = Carbon::createFromFormat('Y-m-d', $trimmed);

            return $startOfDay
                ? $carbon->startOfDay()->toDateTimeString()
                : $carbon->endOfDay()->toDateTimeString();
        } catch (\Throwable) {
            return null;
        }
    }
}
