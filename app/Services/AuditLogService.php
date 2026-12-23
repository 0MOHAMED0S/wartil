<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AuditLogService
{
    /**
     * Sensitive key fragments that must NEVER be stored in audit payloads.
     *
     * @var list<string>
     */
    private const SECRET_KEY_FRAGMENTS = [
        'password',
        'token',
        'secret',
        'private_key',
        'auth_key',
        'api_key',
        'card_number',
        'cvv',
        'cvc',
        'authorization',
        'signature',
    ];

    /**
     * Field-name patterns grouped by `config('permissions.sensitive_fields')` keys.
     *
     * @var array<string, list<string>>
     */
    private const SENSITIVE_FIELD_PATTERNS = [
        'contact_info' => [
            'email',
            'phone',
            'mobile',
            'whatsapp',
            'address',
        ],
        'documents' => [
            'cv',
            'document',
            'certificate',
            'id_card',
            'attachment',
        ],
        'balances' => [
            'balance',
            'minutes',
            'wallet',
            'credits',
        ],
        'payouts' => [
            'amount',
            'payout',
            'withdrawal',
            'account_number',
            'bank_account',
            'iban',
            'salary',
            'earnings',
            'refund',
            'egypt_price',
            'arab_price',
            'foreign_price',
        ],
        'recordings' => [
            'recording',
            'audio_url',
            'video_url',
            'agora_sid',
            'agora_resource_id',
        ],
        'private_notes' => [
            'notes',
            'private_notes',
            'admin_notes',
            'internal_notes',
            'rejected_reason',
        ],
    ];

    /**
     * Arabic labels for audit modules.
     *
     * @var array<string, string>
     */
    public const MODULE_LABELS = [
        'auth' => 'المصادقة والجلسات',
        'supervisors' => 'المشرفون',
        'departments' => 'الأقسام',
        'roles' => 'قوالب الأدوار',
        'students' => 'الطلاب',
        'teachers' => 'المعلمون',
        'teacher_categories' => 'فئات المعلمين',
        'withdrawals' => 'طلبات السحب',
        'subscriptions' => 'الاشتراكات والطلبات',
        'packages' => 'الباقات',
        'coupons' => 'الكوبونات',
        'tracks' => 'المسارات',
        'ads' => 'الإعلانات',
        'settings' => 'الإعدادات',
        'bookings' => 'الحجوزات',
        'calls' => 'المكالمات',
        'maqraa' => 'المقرأة',
        'notifications' => 'الإشعارات والبث الجماعي',
        'app_versions' => 'إصدارات التطبيقات',
    ];

    /**
     * Arabic labels for audit actions.
     *
     * @var array<string, string>
     */
    public const ACTION_LABELS = [
        'login' => 'تسجيل دخول',
        'logout' => 'تسجيل خروج',
        'create' => 'إنشاء',
        'update' => 'تعديل',
        'delete' => 'حذف نهائي',
        'archive' => 'أرشفة',
        'restore' => 'استعادة',
        'approve' => 'اعتماد / موافقة',
        'reject' => 'رفض',
        'suspend' => 'إيقاف',
        'activate' => 'تفعيل',
        'invite_sent' => 'إرسال دعوة',
        'invite_resent' => 'إعادة إرسال دعوة',
        'invite_accepted' => 'قبول دعوة وتفعيل',
        'duplicate' => 'نسخ قالب',
        'gift' => 'إهداء باقة',
        'assign' => 'إسناد',
        'export' => 'تصدير',
        'broadcast' => 'إرسال بث جماعي',
    ];

    /**
     * Modules considered sensitive/financial/governance for KPI reporting.
     *
     * @var list<string>
     */
    public const SENSITIVE_MODULES = [
        'withdrawals',
        'subscriptions',
        'supervisors',
        'roles',
        'departments',
        'settings',
        'app_versions',
    ];

    /**
     * Arabic labels for audit payload keys (replaces raw English keys in UI & CSV).
     *
     * @var array<string, string>
     */
    public const FIELD_LABELS = [
        'id' => 'المعرّف',
        'user_id' => 'معرّف المستخدم',
        'supervisor_id' => 'معرّف المشرف',
        'teacher_id' => 'معرّف المعلم',
        'name' => 'الاسم',
        'email' => 'البريد الإلكتروني',
        'phone' => 'رقم الهاتف',
        'role' => 'الدور',
        'roles' => 'الأدوار المسندة',
        'role_ids' => 'معرّفات الأدوار',
        'department' => 'القسم',
        'department_name' => 'القسم',
        'department_id' => 'معرّف القسم',
        'manager' => 'المدير المباشر',
        'manager_id' => 'معرّف المدير المباشر',
        'status' => 'الحالة',
        'description' => 'الوصف',
        'data_scope' => 'نطاق البيانات',
        'default_scope' => 'نطاق البيانات الافتراضي',
        'scope_config' => 'إعدادات نطاق البيانات',
        'scope_countries' => 'الدول المسموحة',
        'scope_tracks' => 'المسارات المسموحة',
        'scope_categories' => 'فئات المعلمين المسموحة',
        'hidden_fields' => 'الحقول الحساسة المخفية',
        'overrides' => 'الاستثناءات الفردية',
        'allow_overrides' => 'استثناءات السماح',
        'deny_overrides' => 'استثناءات المنع الصريح',
        'overrides_count' => 'عدد الاستثناءات',
        'onboarding_mode' => 'طريقة التفعيل',
        'credentials_updated' => 'تحديث كلمة المرور',
        'expires_at' => 'صلاحية الرابط حتى',
        'permissions' => 'الصلاحيات',
        'permissions_count' => 'عدد الصلاحيات',
        'added_permissions' => 'صلاحيات مضافة',
        'removed_permissions' => 'صلاحيات محذوفة',
        'source_role_id' => 'معرّف الدور الأصلي',
        'source_role_name' => 'الدور المنسوخ منه',
        'amount' => 'المبلغ (ج.م)',
        'account_number' => 'حساب التحويل',
        'teacher_name' => 'اسم المعلم',
        'notes' => 'الملاحظات',
        'country' => 'الدولة',
        'country_id' => 'معرّف الدولة',
        'gender' => 'النوع',
        'qualification' => 'المؤهل العلمي',
        'professional_status' => 'الحالة الوظيفية',
        'address' => 'العنوان',
        'category' => 'فئة المعلم',
        'category_id' => 'معرّف فئة المعلم',
        'package_id' => 'معرّف الباقة',
        'package_name' => 'اسم الباقة',
        'user_package_id' => 'معرّف الاشتراك',
        'minutes' => 'الدقائق',
        'base_minutes' => 'الدقائق الأساسية',
        'bonus_minutes' => 'دقائق الهدية',
        'validity_days' => 'مدة الصلاحية (أيام)',
        'egypt_price' => 'السعر (مصر)',
        'arab_price' => 'السعر (العرب)',
        'foreign_price' => 'السعر (الأجانب)',
        'discount' => 'نسبة الخصم (%)',
        'code' => 'الكود',
        'percent' => 'نسبة الخصم (%)',
        'limit' => 'حد الاستخدام',
        'expiry_date' => 'تاريخ الانتهاء',
        'target_group' => 'الفئة المستهدفة',
        'track_ids' => 'المسارات المسندة',
        'link' => 'الرابط',
        'format' => 'صيغة التصدير',
        'records_count' => 'عدد السجلات',
        'status_filter' => 'فلتر الحالة',
        'teacher_application_status' => 'حالة تسجيل المعلمين',
        'free_minutes_enabled' => 'تفعيل الدقائق المجانية',
        'free_minutes_amount' => 'عدد الدقائق المجانية',
        'free_minutes_validity_days' => 'صلاحية الدقائق المجانية (أيام)',
        'daily_free_minutes_enabled' => 'تفعيل الدقائق المجانية اليومية',
        'daily_free_minutes_amount' => 'عدد الدقائق المجانية اليومية',
        'daily_free_minutes_target' => 'الفئة المستفيدة من الدقائق اليومية',
        'daily_free_minutes_renewal_time' => 'موعد تجديد الدقائق اليومية',
        'daily_free_minutes_notify_enabled' => 'تفعيل إشعار تجديد الدقائق اليومية',
        'daily_free_minutes_rollover_enabled' => 'ترحيل الدقائق اليومية المتبقية',
        'daily_free_minutes_max_cap' => 'الحد الأقصى لرصيد الترحيل اليومي',
        'daily_free_minutes_new_student_days' => 'فترة تصنيف الطالب الجديد (أيام)',
        'daily_free_minutes_active_days' => 'أيام تفعيل الدقائق اليومية',
        'daily_free_minutes_notify_title' => 'عنوان إشعار التجديد اليومي',
        'daily_free_minutes_notify_body' => 'نص إشعار التجديد اليومي',
        'audience' => 'الجمهور المستهدف',
        'title' => 'عنوان الإشعار',
        'channel_id' => 'قناة الإشعار',
        'image_url' => 'صورة الإشعار',
        'action_url' => 'رابط التوجيه',
        'users_targeted' => 'المستخدمون المستهدفون',
        'in_app_created' => 'إشعارات داخل التطبيق',
        'tokens_targeted' => 'الأجهزة النشطة',
        'push_sent' => 'تم الإرسال (FCM)',
        'push_failed' => 'فشل الإرسال (FCM)',
        'app_type' => 'نوع التطبيق',
        'platform' => 'المنصة',
        'min_version' => 'الحد الأدنى للإصدار',
        'min_build_number' => 'الحد الأدنى لرقم البناء',
        'latest_version' => 'أحدث إصدار',
        'latest_build_number' => 'أحدث رقم بناء',
        'enforce_http_426' => 'تفعيل حظر النسخ القديمة (HTTP 426)',
        'store_url' => 'رابط المتجر',
        'title_ar' => 'العنوان (عربي)',
        'title_en' => 'العنوان (إنجليزي)',
        'message_ar' => 'الرسالة (عربي)',
        'message_en' => 'الرسالة (إنجليزي)',
        'call_id' => 'معرّف المكالمة',
        'channel_name' => 'اسم القناة',
        'recording_url' => 'رابط التسجيل',
        'deleted_files' => 'الملفات المحذوفة',
        'storage_disk' => 'قرص التخزين',
    ];

    /**
     * Actions considered sensitive/high-impact for KPI reporting.
     *
     * @var list<string>
     */
    public const SENSITIVE_ACTIONS = [
        'approve',
        'reject',
        'delete',
        'suspend',
        'archive',
        'export',
    ];

    public function __construct(
        private readonly SensitiveDataService $sensitiveData
    ) {}

    /**
     * Static convenience shortcut resolving the container singleton.
     */
    public static function record(
        string $module,
        string $action,
        string $description,
        ?Model $subject = null,
        ?string $subjectLabel = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?User $actor = null
    ): ?AuditLog {
        return app(self::class)->log(
            $module,
            $action,
            $description,
            $subject,
            $subjectLabel,
            $oldValues,
            $newValues,
            $actor
        );
    }

    /**
     * Record an append-only audit log entry safely (fault-isolated).
     */
    public function log(
        string $module,
        string $action,
        string $description,
        ?Model $subject = null,
        ?string $subjectLabel = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?User $actor = null
    ): ?AuditLog {
        try {
            $resolvedActor = $actor ?? Auth::guard('web')->user() ?? Auth::user();

            $actorId = $resolvedActor?->id;
            $actorName = $resolvedActor?->name
                ? Str::limit(trim((string) $resolvedActor->name), 191, '')
                : 'النظام';
            $actorRole = $this->resolveActorRole($resolvedActor);

            $sanitizedOld = $this->sanitizePayload($oldValues);
            $sanitizedNew = $this->sanitizePayload($newValues);

            $req = app()->bound('request') ? request() : null;
            $ipAddress = $req?->ip();
            $userAgent = $req?->userAgent();
            if ($userAgent !== null) {
                $userAgent = Str::limit((string) $userAgent, 500, '');
            }

            return AuditLog::create([
                'actor_id' => $actorId,
                'actor_name' => $actorName,
                'actor_role' => $actorRole,
                'module' => Str::limit(trim($module), 64, ''),
                'action' => Str::limit(trim($action), 64, ''),
                'subject_type' => $subject ? Str::limit($subject::class, 191, '') : null,
                'subject_id' => $subject?->getKey() !== null ? (int) $subject->getKey() : null,
                'subject_label' => $subjectLabel !== null ? Str::limit(trim($subjectLabel), 255, '') : null,
                'description' => Str::limit(trim($description), 500, ''),
                'old_values' => $sanitizedOld,
                'new_values' => $sanitizedNew,
                'ip_address' => $ipAddress !== null ? Str::limit((string) $ipAddress, 45, '') : null,
                'user_agent' => $userAgent,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('AuditLogService write failed (non-blocking)', [
                'module' => $module,
                'action' => $action,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Recursively strip/redact secret keys and raw private-key/bearer strings before persistence.
     *
     * @param  array<mixed>|null  $data
     * @return array<mixed>|null
     */
    public function sanitizePayload(?array $data): ?array
    {
        if ($data === null) {
            return null;
        }

        $cleaned = $this->sanitizeArray($data);

        return $cleaned === [] ? null : $cleaned;
    }

    /**
     * Mask sensitive payload values according to the viewer's SensitiveDataService hidden fields.
     *
     * @param  array<mixed>|null  $payload
     * @return array<mixed>|null
     */
    public function maskPayloadForViewer(?User $viewer, ?array $payload): ?array
    {
        if ($payload === null) {
            return null;
        }

        $hiddenFields = $this->sensitiveData->hiddenFields($viewer);
        if ($hiddenFields === []) {
            return $payload;
        }

        return $this->applySensitiveMaskToArray($payload, $hiddenFields);
    }

    /**
     * Mask raw contact info patterns (emails / phone numbers) in displayed strings when `contact_info` is hidden.
     */
    public function maskTextForViewer(?User $viewer, ?string $text): ?string
    {
        if ($text === null || $text === '') {
            return $text;
        }

        if (! $this->sensitiveData->isHidden($viewer, 'contact_info')) {
            return $text;
        }

        return $this->maskContactPatternsInString($text);
    }

    /**
     * Extract ONLY changed keys between a before and after snapshot for clean update diffs.
     *
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return array{old: array<string, mixed>|null, new: array<string, mixed>|null}
     */
    public function extractDiff(array $before, array $after): array
    {
        $allKeys = array_values(array_unique(array_merge(array_keys($before), array_keys($after))));
        $changedOld = [];
        $changedNew = [];

        foreach ($allKeys as $key) {
            $oldVal = $before[$key] ?? null;
            $newVal = $after[$key] ?? null;

            if ($this->valuesAreEqual($oldVal, $newVal)) {
                continue;
            }

            $changedOld[$key] = $oldVal;
            $changedNew[$key] = $newVal;
        }

        return [
            'old' => $changedOld === [] ? null : $changedOld,
            'new' => $changedNew === [] ? null : $changedNew,
        ];
    }

    /**
     * Translate a payload key into a clean Arabic label.
     */
    public function fieldLabel(string $key): string
    {
        return self::FIELD_LABELS[$key] ?? $key;
    }

    /**
     * Summarize a raw HTTP User-Agent string into a concise browser/OS label.
     */
    public function summarizeUserAgent(?string $userAgent): string
    {
        $ua = trim((string) $userAgent);
        if ($ua === '') {
            return 'غير محدد';
        }

        $browser = match (true) {
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'OPR/') || str_contains($ua, 'Opera') => 'Opera',
            str_contains($ua, 'Chrome/') && ! str_contains($ua, 'Chromium') => 'Chrome',
            str_contains($ua, 'Firefox/') => 'Firefox',
            str_contains($ua, 'Safari/') && ! str_contains($ua, 'Chrome/') => 'Safari',
            str_contains($ua, 'Symfony') || str_contains($ua, 'Laravel') || str_contains($ua, 'Guzzle') => 'طلب نظام / اختبار',
            default => 'متصفح آخر',
        };

        $os = match (true) {
            str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') => 'iOS',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Mac OS X') || str_contains($ua, 'Macintosh') => 'macOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => '',
        };

        return $os !== '' ? "{$browser} • {$os}" : $browser;
    }

    /**
     * Format a masked payload array into a readable Arabic string for CSV exports.
     *
     * @param  array<mixed>|null  $payload
     */
    public function formatPayloadForCsv(?array $payload): string
    {
        if (empty($payload)) {
            return '';
        }

        $parts = [];
        foreach ($payload as $key => $value) {
            $label = is_string($key) ? $this->fieldLabel($key) : (string) $key;
            $formattedVal = $this->stringifyDisplayValue($value);
            $parts[] = "{$label}: {$formattedVal}";
        }

        return implode(' | ', $parts);
    }

    /**
     * Build structured diff rows with translated Arabic labels for the details modal.
     *
     * @param  array<mixed>|null  $oldValues
     * @param  array<mixed>|null  $newValues
     * @return list<array{key: string, label: string, old: mixed, new: mixed, changed: bool}>
     */
    public function buildDiffRows(?array $oldValues, ?array $newValues): array
    {
        $oldMap = is_array($oldValues) ? $oldValues : [];
        $newMap = is_array($newValues) ? $newValues : [];
        $keys = array_values(array_unique(array_merge(array_keys($oldMap), array_keys($newMap))));

        $rows = [];
        foreach ($keys as $key) {
            $strKey = (string) $key;
            $oldVal = $oldMap[$key] ?? null;
            $newVal = $newMap[$key] ?? null;

            $rows[] = [
                'key' => $strKey,
                'label' => $this->fieldLabel($strKey),
                'old' => $oldVal,
                'new' => $newVal,
                'changed' => ! $this->valuesAreEqual($oldVal, $newVal),
            ];
        }

        return $rows;
    }

    /**
     * Format an AuditLog model into a viewer-safe array for Blade tables, modals, and CSV export.
     *
     * @return array<string, mixed>
     */
    public function formatForViewer(?User $viewer, AuditLog $log): array
    {
        $oldValues = $this->maskPayloadForViewer($viewer, $log->old_values);
        $newValues = $this->maskPayloadForViewer($viewer, $log->new_values);
        $diffRows = $this->buildDiffRows($oldValues, $newValues);
        $hasOld = ! empty($oldValues);
        $hasNew = ! empty($newValues);

        return [
            'id' => (int) $log->id,
            'actor_id' => $log->actor_id ? (int) $log->actor_id : null,
            'actor_name' => (string) $log->actor_name,
            'actor_role' => (string) $log->actor_role,
            'actor_role_label' => $this->actorRoleLabel((string) $log->actor_role),
            'module' => (string) $log->module,
            'module_label' => $this->moduleLabel((string) $log->module),
            'action' => (string) $log->action,
            'action_label' => $this->actionLabel((string) $log->action),
            'action_badge_class' => $this->actionBadgeClass((string) $log->action),
            'subject_type' => $log->subject_type ? class_basename($log->subject_type) : null,
            'subject_id' => $log->subject_id ? (int) $log->subject_id : null,
            'subject_label' => $this->maskTextForViewer($viewer, $log->subject_label),
            'description' => (string) $this->maskTextForViewer($viewer, $log->description),
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'diff_rows' => $diffRows,
            'is_update_diff' => $hasOld && $hasNew,
            'has_diff' => $hasOld || $hasNew,
            'ip_address' => $log->ip_address ? (string) $log->ip_address : '—',
            'user_agent' => $log->user_agent ? (string) $log->user_agent : '—',
            'user_agent_summary' => $this->summarizeUserAgent($log->user_agent),
            'created_at_formatted' => $log->created_at ? $log->created_at->format('Y-m-d h:i A') : '—',
            'created_at_iso' => $log->created_at ? $log->created_at->format('Y-m-d H:i:s') : '',
            'created_at_human' => $log->created_at ? $log->created_at->diffForHumans() : '—',
        ];
    }

    public function moduleLabel(string $module): string
    {
        return self::MODULE_LABELS[$module] ?? $module;
    }

    public function actionLabel(string $action): string
    {
        return self::ACTION_LABELS[$action] ?? $action;
    }

    public function actorRoleLabel(string $role): string
    {
        return match ($role) {
            'admin' => 'مالك المنصة',
            'supervisor' => 'مشرف',
            default => 'النظام',
        };
    }

    public function actionBadgeClass(string $action): string
    {
        return match ($action) {
            'create', 'approve', 'activate', 'restore', 'invite_accepted', 'gift' => 'audit-badge-success',
            'delete', 'reject', 'suspend' => 'audit-badge-danger',
            'archive', 'invite_sent', 'invite_resent', 'export' => 'audit-badge-warning',
            'login', 'logout' => 'audit-badge-slate',
            default => 'audit-badge-teal',
        };
    }

    private function resolveActorRole(?User $actor): string
    {
        if (! $actor) {
            return 'system';
        }

        return in_array($actor->role, ['admin', 'supervisor'], true)
            ? (string) $actor->role
            : 'system';
    }

    /**
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    private function sanitizeArray(array $data): array
    {
        $result = [];

        foreach ($data as $key => $value) {
            if (is_string($key) && $this->isSecretKey($key)) {
                continue;
            }

            if (is_array($value)) {
                $nested = $this->sanitizeArray($value);
                $result[$key] = $nested;

                continue;
            }

            if ($value instanceof \DateTimeInterface) {
                $result[$key] = $value->format('Y-m-d H:i:s');

                continue;
            }

            if (is_object($value)) {
                $result[$key] = method_exists($value, '__toString')
                    ? Str::limit((string) $value, 500, '...')
                    : get_class($value);

                continue;
            }

            if (is_string($value)) {
                if ($this->containsRawSecretValue($value)) {
                    continue;
                }
                $result[$key] = Str::limit($value, 1000, '...');

                continue;
            }

            $result[$key] = $value;
        }

        return $result;
    }

    private function isSecretKey(string $key): bool
    {
        $normalized = strtolower(trim($key));
        if ($normalized === '_token') {
            return true;
        }

        foreach (self::SECRET_KEY_FRAGMENTS as $fragment) {
            if (str_contains($normalized, $fragment)) {
                return true;
            }
        }

        return false;
    }

    private function containsRawSecretValue(string $value): bool
    {
        return str_contains($value, '-----BEGIN PRIVATE KEY-----')
            || str_contains($value, '-----BEGIN RSA PRIVATE KEY-----')
            || str_starts_with(trim($value), 'Bearer ')
            || str_starts_with(trim($value), 'sk_live_')
            || str_starts_with(trim($value), 'whsec_');
    }

    /**
     * @param  array<mixed>  $data
     * @param  list<string>  $hiddenFields
     * @return array<mixed>
     */
    private function applySensitiveMaskToArray(array $data, array $hiddenFields): array
    {
        $hideContact = in_array('contact_info', $hiddenFields, true);
        $result = [];

        foreach ($data as $key => $value) {
            if (is_string($key) && $this->isHiddenSensitiveKey($key, $hiddenFields)) {
                $result[$key] = SensitiveDataService::DEFAULT_PLACEHOLDER;

                continue;
            }

            if (is_array($value)) {
                $result[$key] = $this->applySensitiveMaskToArray($value, $hiddenFields);

                continue;
            }

            if ($hideContact && is_string($value)) {
                $result[$key] = $this->maskContactPatternsInString($value);

                continue;
            }

            $result[$key] = $value;
        }

        return $result;
    }

    /**
     * @param  list<string>  $hiddenFields
     */
    private function isHiddenSensitiveKey(string $key, array $hiddenFields): bool
    {
        $normalized = strtolower(trim($key));

        foreach ($hiddenFields as $fieldCategory) {
            $patterns = self::SENSITIVE_FIELD_PATTERNS[$fieldCategory] ?? [];
            foreach ($patterns as $pattern) {
                if ($normalized === $pattern || str_contains($normalized, $pattern)) {
                    return true;
                }
            }
        }

        return false;
    }

    private function maskContactPatternsInString(string $text): string
    {
        $placeholder = SensitiveDataService::DEFAULT_PLACEHOLDER;

        // Mask email addresses
        $masked = preg_replace(
            '/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i',
            $placeholder,
            $text
        ) ?? $text;

        // Mask phone numbers (8+ digits with optional +, spaces, or dashes)
        $masked = preg_replace(
            '/(?<!\d)(?:\+?\d[\d\s\-]{7,18}\d)(?!\d)/',
            $placeholder,
            $masked
        ) ?? $masked;

        return $masked;
    }

    private function valuesAreEqual(mixed $a, mixed $b): bool
    {
        if ($a === $b) {
            return true;
        }

        if (($a === null || $a === '' || $a === []) && ($b === null || $b === '' || $b === [])) {
            return true;
        }

        if (is_array($a) && is_array($b)) {
            if (array_is_list($a) && array_is_list($b)) {
                $normA = array_map(fn ($v) => is_scalar($v) ? (string) $v : json_encode($v), $a);
                $normB = array_map(fn ($v) => is_scalar($v) ? (string) $v : json_encode($v), $b);
                sort($normA);
                sort($normB);

                return $normA === $normB;
            }

            return json_encode($a) === json_encode($b);
        }

        if (is_scalar($a) && is_scalar($b)) {
            return (string) $a === (string) $b;
        }

        return false;
    }

    private function stringifyDisplayValue(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        if (is_bool($value)) {
            return $value ? 'نعم' : 'لا';
        }

        if (is_array($value)) {
            if ($value === []) {
                return '—';
            }

            if (array_is_list($value)) {
                return implode('، ', array_map(fn ($v) => $this->stringifyDisplayValue($v), $value));
            }

            $nested = [];
            foreach ($value as $k => $v) {
                $lbl = is_string($k) ? $this->fieldLabel($k) : (string) $k;
                $nested[] = "{$lbl}: ".$this->stringifyDisplayValue($v);
            }

            return implode(' | ', $nested);
        }

        return (string) $value;
    }
}
