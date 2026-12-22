<?php

namespace App\Http\Controllers\web\Admin;

use App\Http\Controllers\Controller;
use App\Models\CallSession;
use App\Services\AuditLogService;
use App\Services\CallRecordingStorageService;
use App\Services\SensitiveDataService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminCallSessionController extends Controller
{
    public function __construct(
        private readonly SensitiveDataService $sensitiveData,
        private readonly AuditLogService $auditLog,
        private readonly CallRecordingStorageService $recordingStorage
    ) {}

    private const ALLOWED_STATUSES = [
        'ongoing',
        'initiated',
        'ended',
        'cancelled',
        'rejected',
        'missed',
    ];

    private const ALLOWED_REGIONS = [
        'egypt',
        'arab',
        'foreign',
    ];

    private const ALLOWED_PER_PAGE = [10, 15, 25, 50];

    public function index(Request $request)
    {
        $actor = $request->user();
        $hideContact = $this->sensitiveData->isHidden($actor, 'contact_info');
        $hideRecordings = $this->sensitiveData->isHidden($actor, 'recordings');
        $hidePayouts = $this->sensitiveData->isHidden($actor, 'payouts');
        // 1. Executive KPI Stats & Per-Status Counts (Single grouped query + clean SQL aggregates, zero N+1)
        $rawStatusCounts = CallSession::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $statusCounts = [];
        foreach (self::ALLOWED_STATUSES as $statusKey) {
            $statusCounts[$statusKey] = (int) ($rawStatusCounts[$statusKey] ?? 0);
        }

        $totalCalls = (int) $rawStatusCounts->sum();
        $recordedCalls = CallSession::query()
            ->whereNotNull('recording_url')
            ->where('recording_url', '!=', '')
            ->count();

        $endedAggregates = CallSession::query()
            ->where('status', 'ended')
            ->selectRaw('COALESCE(SUM(duration_minutes), 0) as total_duration, COALESCE(SUM(teacher_earnings), 0) as total_earnings')
            ->first();

        $stats = [
            'total_calls' => $totalCalls,
            'live_calls' => $statusCounts['ongoing'],
            'ended_calls' => $statusCounts['ended'],
            'recorded_calls' => $recordedCalls,
            'total_duration_minutes' => (int) ($endedAggregates->total_duration ?? 0),
            'total_teacher_earnings' => round((float) ($endedAggregates->total_earnings ?? 0), 2),
            'status_counts' => $statusCounts,
        ];

        // 2. Server-Side Filtered Query with Soft-Delete Safe Eager Loading
        $query = CallSession::query()
            ->with([
                'student' => fn ($q) => $q->withTrashed()->with([
                    'student' => fn ($sq) => $sq->withTrashed(),
                ]),
                'teacher' => fn ($q) => $q->withTrashed()->with([
                    'user' => fn ($uq) => $uq->withTrashed(),
                    'application:id,full_name,email,profile_photo_path',
                ]),
            ]);

        // Status filter
        $statusFilter = (string) $request->input('status', 'all');
        if (in_array($statusFilter, self::ALLOWED_STATUSES, true)) {
            $query->where('status', $statusFilter);
        }

        // Recording filter
        $recordingFilter = (string) $request->input('recording', 'all');
        if ($recordingFilter === 'has_recording') {
            $query->whereNotNull('recording_url')->where('recording_url', '!=', '');
        } elseif ($recordingFilter === 'no_recording') {
            $query->where(function (Builder $q) {
                $q->whereNull('recording_url')->orWhere('recording_url', '');
            });
        }

        // Region filter
        $regionFilter = (string) $request->input('region', 'all');
        if (in_array($regionFilter, self::ALLOWED_REGIONS, true)) {
            $query->where('student_region', $regionFilter);
        }

        // Date range filter (by COALESCE(started_at, created_at))
        if ($request->filled('from_date')) {
            $fromDate = trim((string) $request->input('from_date'));
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate) === 1) {
                $query->whereRaw('DATE(COALESCE(started_at, created_at)) >= ?', [$fromDate]);
            }
        }

        if ($request->filled('to_date')) {
            $toDate = trim((string) $request->input('to_date'));
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate) === 1) {
                $query->whereRaw('DATE(COALESCE(started_at, created_at)) <= ?', [$toDate]);
            }
        }

        // Search filter (ID / #ID, channel_name, student name/email, teacher user name/email)
        if ($request->filled('search')) {
            $rawSearch = trim((string) $request->input('search'));
            if ($rawSearch !== '') {
                $strippedNumeric = ltrim($rawSearch, '#');
                $isNumericId = ctype_digit($strippedNumeric) && (int) $strippedNumeric > 0;

                $query->where(function (Builder $q) use ($rawSearch, $strippedNumeric, $isNumericId) {
                    if ($isNumericId) {
                        $q->orWhere('call_sessions.id', (int) $strippedNumeric);
                    }

                    $q->orWhere('call_sessions.channel_name', 'like', '%'.$rawSearch.'%')
                        ->orWhereHas('student', function (Builder $sq) use ($rawSearch) {
                            $sq->where('name', 'like', '%'.$rawSearch.'%')
                                ->orWhere('email', 'like', '%'.$rawSearch.'%');
                        })
                        ->orWhereHas('teacher.user', function (Builder $tq) use ($rawSearch) {
                            $tq->where('name', 'like', '%'.$rawSearch.'%')
                                ->orWhere('email', 'like', '%'.$rawSearch.'%');
                        });
                });
            }
        }

        // Per-page clamped strictly to allowed values
        $requestedPerPage = (int) $request->input('per_page', 15);
        $perPage = in_array($requestedPerPage, self::ALLOWED_PER_PAGE, true) ? $requestedPerPage : 15;

        $sessions = $query
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        // 3. Build Clean XSS-Safe Structured Payload for Current Page (Table, Mobile Cards, Modals)
        $sessionsPayload = [];

        foreach ($sessions->getCollection() as $session) {
            $studentUser = $session->student;
            $studentIsDeleted = ! $studentUser || (method_exists($studentUser, 'trashed') && $studentUser->trashed());
            $studentName = $studentIsDeleted ? 'طالب محذوف' : (string) $studentUser->name;
            $studentEmail = $studentIsDeleted
                ? ''
                : ($hideContact ? SensitiveDataService::DEFAULT_PLACEHOLDER : (string) ($studentUser->email ?? ''));
            $studentPhotoUrl = $studentIsDeleted
                ? null
                : $this->formatProfilePhotoUrl($studentUser->student?->getRawOriginal('profile_photo_path'));

            $teacherModel = $session->teacher;
            $teacherUser = $teacherModel?->user;
            $teacherIsDeleted = ! $teacherModel
                || (method_exists($teacherModel, 'trashed') && $teacherModel->trashed())
                || ! $teacherUser
                || (method_exists($teacherUser, 'trashed') && $teacherUser->trashed());
            $teacherName = $teacherIsDeleted ? 'معلم محذوف' : (string) $teacherUser->name;
            $teacherEmail = $teacherIsDeleted
                ? ''
                : ($hideContact ? SensitiveDataService::DEFAULT_PLACEHOLDER : (string) ($teacherUser->email ?? ''));
            $teacherRawPhoto = $teacherIsDeleted
                ? null
                : ($teacherModel->getRawOriginal('profile_photo_path') ?: $teacherModel->application?->getRawOriginal('profile_photo_path'));
            $teacherPhotoUrl = $this->formatProfilePhotoUrl($teacherRawPhoto);

            $startAt = $session->started_at ? Carbon::parse($session->started_at) : null;
            $endAt = $session->ended_at ? Carbon::parse($session->ended_at) : null;
            $createdAt = $session->created_at ? Carbon::parse($session->created_at) : null;

            $recordingUrl = (! $hideRecordings && is_string($session->recording_url) && trim($session->recording_url) !== '')
                ? trim($session->recording_url)
                : null;

            $regionKey = $session->student_region ? strtolower((string) $session->student_region) : null;
            $regionLabel = match ($regionKey) {
                'egypt' => 'مصري',
                'arab' => 'عربي',
                'foreign' => 'غير عربي',
                default => 'غير محدد',
            };

            $statusMeta = $this->resolveStatusMeta((string) $session->status);

            $mapped = [
                'id' => (int) $session->id,
                'channel_name' => (string) $session->channel_name,
                'status' => (string) $session->status,
                'status_label' => $statusMeta['label'],
                'status_badge_class' => $statusMeta['badge_class'],
                'student_name' => $studentName,
                'student_email' => $studentEmail,
                'student_photo' => $studentPhotoUrl,
                'student_initials' => mb_substr($studentName, 0, 1, 'UTF-8'),
                'student_deleted' => $studentIsDeleted,
                'teacher_name' => $teacherName,
                'teacher_email' => $teacherEmail,
                'teacher_photo' => $teacherPhotoUrl,
                'teacher_initials' => mb_substr($teacherName, 0, 1, 'UTF-8'),
                'teacher_deleted' => $teacherIsDeleted,
                'region' => $regionKey,
                'region_label' => $regionLabel,
                'duration_minutes' => (int) ($session->duration_minutes ?? 0),
                'teacher_earnings' => $hidePayouts ? 0.0 : round((float) ($session->teacher_earnings ?? 0), 2),
                'date_label' => ($startAt ?? $createdAt)?->format('Y-m-d') ?? '—',
                'started_at_label' => $startAt ? $startAt->format('Y-m-d h:i A') : null,
                'started_time_label' => $startAt ? $startAt->format('h:i A') : null,
                'ended_at_label' => $endAt ? $endAt->format('Y-m-d h:i A') : null,
                'ended_time_label' => $endAt ? $endAt->format('h:i A') : null,
                'created_at_label' => $createdAt ? $createdAt->format('Y-m-d h:i A') : '—',
                'recording_url' => $recordingUrl,
                'recording_type' => $recordingUrl ? $this->resolveRecordingType($recordingUrl) : null,
            ];

            $session->display = (object) $mapped;
            $sessionsPayload[$session->id] = $mapped;
        }

        return view('dashboard.call', [
            'sessions' => $sessions,
            'stats' => $stats,
            'sessionsPayload' => $sessionsPayload,
            'perPage' => $perPage,
            'allowedPerPage' => self::ALLOWED_PER_PAGE,
            'hideRecordings' => $hideRecordings,
        ]);
    }

    /**
     * Delete ONLY the recording file(s) and clear recording metadata columns on a call session,
     * preserving the call record, duration, status, and teacher earnings 100% intact.
     */
    public function destroyRecording(Request $request, CallSession $call)
    {
        $actor = Auth::guard('web')->user() ?? $request->user();
        if (! $actor) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'status' => false,
                    'message' => 'غير مصرح بالدخول. يرجى تسجيل الدخول أولاً.',
                ], 401);
            }

            return redirect()->route('admin.login');
        }

        if ($this->sensitiveData->isHidden($actor, 'recordings')) {
            abort(403, 'غير مصرح لك بإدارة أو حذف تسجيلات المكالمات.');
        }

        $oldRecordingUrl = is_string($call->recording_url) ? trim($call->recording_url) : '';
        $hasRecordingMetadata = $oldRecordingUrl !== ''
            || ! empty($call->agora_sid)
            || ! empty($call->agora_resource_id);

        if (! $hasRecordingMetadata) {
            $notice = 'لا يوجد تسجيل محفوظ لهذه المكالمة بالفعل.';

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'status' => false,
                    'message' => $notice,
                ], 404);
            }

            return back()->with('error', $notice);
        }

        // 1. Delete physical file(s) safely (fault-isolated — missing file never blocks DB cleanup)
        $storageResult = $this->recordingStorage->deleteCallRecordingFiles($call);

        $oldValues = [
            'call_id' => (int) $call->id,
            'channel_name' => (string) $call->channel_name,
            'recording_url' => $oldRecordingUrl !== '' ? $oldRecordingUrl : null,
            'agora_sid' => $call->agora_sid,
            'agora_resource_id' => $call->agora_resource_id,
        ];

        // 2. Clear ONLY recording columns (NEVER delete the call row or touch duration/status/teacher_earnings)
        $call->update([
            'recording_url' => null,
            'agora_sid' => null,
            'agora_resource_id' => null,
        ]);

        // 3. Record audited event in AuditLogService
        $this->auditLog->log(
            'calls',
            'delete',
            "حذف تسجيل المكالمة #{$call->id} (القناة: {$call->channel_name}) مع الاحتفاظ بسجل المكالمة والأرباح",
            $call,
            "تسجيل مكالمة #{$call->id}",
            $oldValues,
            [
                'call_id' => (int) $call->id,
                'channel_name' => (string) $call->channel_name,
                'recording_url' => null,
                'storage_disk' => $storageResult['disk'],
                'deleted_files' => $storageResult['deleted_files'],
            ],
            $actor
        );

        $successMessage = 'تم حذف تسجيل المكالمة بنجاح مع الاحتفاظ بسجل المكالمة.';

        if ($request->expectsJson() || $request->ajax()) {
            $recordedCount = CallSession::query()
                ->whereNotNull('recording_url')
                ->where('recording_url', '!=', '')
                ->count();

            return response()->json([
                'status' => true,
                'message' => $successMessage,
                'data' => [
                    'call_id' => (int) $call->id,
                    'recorded_calls_count' => $recordedCount,
                ],
            ], 200);
        }

        return back()->with('success', $successMessage);
    }

    public function destroy($id)
    {
        try {
            $session = CallSession::findOrFail($id);
            $session->delete();

            return back()->with('success', 'تم حذف سجل المكالمة بنجاح.');
        } catch (\Throwable $e) {
            return back()->withErrors(['حدث خطأ أثناء حذف المكالمة.']);
        }
    }

    private function formatProfilePhotoUrl(?string $rawPath): ?string
    {
        if (! $rawPath) {
            return null;
        }

        if (filter_var($rawPath, FILTER_VALIDATE_URL)) {
            return $rawPath;
        }

        return asset('storage/'.ltrim($rawPath, '/'));
    }

    private function resolveRecordingType(string $url): string
    {
        $path = strtolower((string) parse_url($url, PHP_URL_PATH));

        if (str_ends_with($path, '.m3u8')) {
            return 'hls';
        }

        if (preg_match('/\.(mp3|wav|aac|m4a|oga)$/', $path) === 1) {
            return 'audio';
        }

        return 'video';
    }

    /**
     * @return array{label: string, badge_class: string}
     */
    private function resolveStatusMeta(string $status): array
    {
        return match ($status) {
            'ongoing' => ['label' => 'جارية الآن', 'badge_class' => 'bg-danger-subtle text-danger border-danger-subtle'],
            'initiated' => ['label' => 'بانتظار الدخول', 'badge_class' => 'bg-primary-subtle text-primary border-primary-subtle'],
            'ended' => ['label' => 'منتهية', 'badge_class' => 'bg-success-subtle text-success border-success-subtle'],
            'cancelled' => ['label' => 'ملغاة', 'badge_class' => 'bg-warning-subtle text-warning-emphasis border-warning-subtle'],
            'rejected' => ['label' => 'مرفوضة', 'badge_class' => 'bg-danger-subtle text-danger border-danger-subtle'],
            'missed' => ['label' => 'فائتة (لم يرد)', 'badge_class' => 'bg-secondary-subtle text-secondary border-secondary-subtle'],
            default => ['label' => $status, 'badge_class' => 'bg-secondary-subtle text-secondary border-secondary-subtle'],
        };
    }
}
