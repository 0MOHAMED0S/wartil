<?php

namespace App\Http\Controllers\web\Admin;

use App\Http\Controllers\Controller;
use App\Models\SlotBooking;
use App\Services\DataScopeService;
use App\Services\SensitiveDataService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class AdminBookingController extends Controller
{
    public function __construct(
        private readonly DataScopeService $dataScope,
        private readonly SensitiveDataService $sensitiveData
    ) {}

    private const ALLOWED_STATUSES = [
        'ongoing',
        'scheduled',
        'completed',
        'cancelled',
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

        $scopedBase = SlotBooking::query();
        if ($actor) {
            $this->dataScope->scopeBookings($scopedBase, $actor, 'view');
        }

        // 1. Accurate Executive KPI Widgets & Per-Status Counts (Scoped to supervisor data visibility)
        $rawStatusCounts = (clone $scopedBase)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $statusCounts = [];
        foreach (self::ALLOWED_STATUSES as $statusKey) {
            $statusCounts[$statusKey] = (int) ($rawStatusCounts[$statusKey] ?? 0);
        }

        $totalBookings = (int) $rawStatusCounts->sum();

        $recordedBookings = $hideRecordings
            ? 0
            : (clone $scopedBase)
                ->whereNotNull('recording_url')
                ->where('recording_url', '!=', '')
                ->count();

        $completedAggregates = (clone $scopedBase)
            ->where('status', 'completed')
            ->selectRaw('COALESCE(SUM(actual_duration), 0) as total_actual_minutes, COALESCE(SUM(teacher_earnings), 0) as total_earnings')
            ->first();

        $stats = [
            'total_bookings' => $totalBookings,
            'ongoing_bookings' => $statusCounts['ongoing'],
            'scheduled_bookings' => $statusCounts['scheduled'],
            'completed_bookings' => $statusCounts['completed'],
            'recorded_bookings' => $recordedBookings,
            'total_actual_minutes' => (int) ($completedAggregates->total_actual_minutes ?? 0),
            'total_teacher_earnings' => $hidePayouts ? 0.0 : round((float) ($completedAggregates->total_earnings ?? 0), 2),
            'status_counts' => $statusCounts,
        ];

        // 2. Server-Side Filtered Query with Soft-Delete Safe Eager Loading
        $query = (clone $scopedBase)
            ->with([
                'user' => fn ($q) => $q->withTrashed()->with([
                    'student' => fn ($sq) => $sq->withTrashed(),
                ]),
                'slot.teacher' => fn ($q) => $q->withTrashed()->with([
                    'user' => fn ($uq) => $uq->withTrashed(),
                    'application:id,full_name,email,profile_photo_path',
                ]),
            ]);

        // Status filter
        $statusFilter = (string) $request->input('status', 'all');
        if (in_array($statusFilter, self::ALLOWED_STATUSES, true)) {
            $query->where('slot_bookings.status', $statusFilter);
        }

        // Recording filter
        $recordingFilter = (string) $request->input('recording', 'all');
        if ($recordingFilter === 'has_recording') {
            $query->whereNotNull('slot_bookings.recording_url')
                ->where('slot_bookings.recording_url', '!=', '');
        } elseif ($recordingFilter === 'no_recording') {
            $query->where(function (Builder $q) {
                $q->whereNull('slot_bookings.recording_url')
                    ->orWhere('slot_bookings.recording_url', '');
            });
        }

        // Region filter
        $regionFilter = (string) $request->input('region', 'all');
        if (in_array($regionFilter, self::ALLOWED_REGIONS, true)) {
            $query->where('slot_bookings.student_region', $regionFilter);
        }

        // Date range filter (teacher_slots.date, fallback to slot_bookings.created_at if slot missing)
        if ($request->filled('from_date')) {
            $fromDate = trim((string) $request->input('from_date'));
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate) === 1) {
                $query->where(function (Builder $q) use ($fromDate) {
                    $q->whereHas('slot', fn (Builder $sq) => $sq->whereDate('date', '>=', $fromDate))
                        ->orWhere(function (Builder $sub) use ($fromDate) {
                            $sub->whereDoesntHave('slot')
                                ->whereDate('slot_bookings.created_at', '>=', $fromDate);
                        });
                });
            }
        }

        if ($request->filled('to_date')) {
            $toDate = trim((string) $request->input('to_date'));
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate) === 1) {
                $query->where(function (Builder $q) use ($toDate) {
                    $q->whereHas('slot', fn (Builder $sq) => $sq->whereDate('date', '<=', $toDate))
                        ->orWhere(function (Builder $sub) use ($toDate) {
                            $sub->whereDoesntHave('slot')
                                ->whereDate('slot_bookings.created_at', '<=', $toDate);
                        });
                });
            }
        }

        // Search filter (#ID / ID, channel_name, student name/email, teacher user name/email)
        if ($request->filled('search')) {
            $rawSearch = trim((string) $request->input('search'));
            if ($rawSearch !== '') {
                $strippedNumeric = ltrim($rawSearch, '#');
                $isNumericId = ctype_digit($strippedNumeric) && (int) $strippedNumeric > 0;

                $query->where(function (Builder $q) use ($rawSearch, $strippedNumeric, $isNumericId) {
                    if ($isNumericId) {
                        $q->orWhere('slot_bookings.id', (int) $strippedNumeric);
                    }

                    $q->orWhere('slot_bookings.channel_name', 'like', '%'.$rawSearch.'%')
                        ->orWhereHas('user', function (Builder $uq) use ($rawSearch) {
                            $uq->withTrashed()->where(function (Builder $sub) use ($rawSearch) {
                                $sub->where('name', 'like', '%'.$rawSearch.'%')
                                    ->orWhere('email', 'like', '%'.$rawSearch.'%');
                            });
                        })
                        ->orWhereHas('slot', function (Builder $sq) use ($rawSearch) {
                            $sq->whereHas('teacher', function (Builder $tq) use ($rawSearch) {
                                $tq->withTrashed()->whereHas('user', function (Builder $uq) use ($rawSearch) {
                                    $uq->withTrashed()->where(function (Builder $sub) use ($rawSearch) {
                                        $sub->where('name', 'like', '%'.$rawSearch.'%')
                                            ->orWhere('email', 'like', '%'.$rawSearch.'%');
                                    });
                                });
                            });
                        });
                });
            }
        }

        // Clamped pagination
        $requestedPerPage = (int) $request->input('per_page', 15);
        $perPage = in_array($requestedPerPage, self::ALLOWED_PER_PAGE, true) ? $requestedPerPage : 15;

        $bookings = $query
            ->latest('slot_bookings.id')
            ->paginate($perPage)
            ->withQueryString();

        // 3. Build Clean XSS-Safe Structured Payload for Current Page (Table, Mobile Cards, Modals)
        $bookingsPayload = [];

        foreach ($bookings->getCollection() as $booking) {
            $studentUser = $booking->user;
            $studentIsDeleted = ! $studentUser || (method_exists($studentUser, 'trashed') && $studentUser->trashed());
            $studentName = $studentIsDeleted ? 'طالب محذوف' : (string) $studentUser->name;
            $studentEmail = $studentIsDeleted
                ? ''
                : ($hideContact ? SensitiveDataService::DEFAULT_PLACEHOLDER : (string) ($studentUser->email ?? ''));
            $studentPhotoUrl = $studentIsDeleted
                ? null
                : $this->formatProfilePhotoUrl($studentUser->student?->getRawOriginal('profile_photo_path'));

            $slot = $booking->slot;
            $slotMissing = ! $slot;
            $teacherModel = $slot?->teacher;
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

            $slotDateLabel = $slot && $slot->date ? Carbon::parse($slot->date)->format('Y-m-d') : null;
            $slotStartTimeLabel = $slot && $slot->start_time ? Carbon::parse($slot->start_time)->format('h:i A') : null;
            $slotEndTimeLabel = $slot && $slot->end_time ? Carbon::parse($slot->end_time)->format('h:i A') : null;

            $startedAt = $booking->started_at ? Carbon::parse($booking->started_at) : null;
            $endedAt = $booking->ended_at ? Carbon::parse($booking->ended_at) : null;
            $createdAt = $booking->created_at ? Carbon::parse($booking->created_at) : null;

            $channelName = is_string($booking->channel_name) && trim($booking->channel_name) !== ''
                ? trim($booking->channel_name)
                : null;

            $recordingUrl = (! $hideRecordings && is_string($booking->recording_url) && trim($booking->recording_url) !== '')
                ? trim($booking->recording_url)
                : null;

            $regionKey = $booking->student_region ? strtolower((string) $booking->student_region) : null;
            $regionLabel = match ($regionKey) {
                'egypt' => 'مصري',
                'arab' => 'عربي',
                'foreign' => 'غير عربي',
                default => 'غير محدد',
            };

            $statusMeta = $this->resolveStatusMeta((string) $booking->status);

            $mapped = [
                'id' => (int) $booking->id,
                'channel_name' => $channelName,
                'status' => (string) $booking->status,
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
                'slot_missing' => $slotMissing,
                'slot_date' => $slotDateLabel,
                'slot_start_time' => $slotStartTimeLabel,
                'slot_end_time' => $slotEndTimeLabel,
                'started_at_label' => $startedAt ? $startedAt->format('Y-m-d h:i A') : null,
                'ended_at_label' => $endedAt ? $endedAt->format('Y-m-d h:i A') : null,
                'created_at_label' => $createdAt ? $createdAt->format('Y-m-d h:i A') : '—',
                'deducted_minutes' => (int) ($booking->deducted_minutes ?? 0),
                'actual_duration' => (int) ($booking->actual_duration ?? 0),
                'region' => $regionKey,
                'region_label' => $regionLabel,
                'teacher_earnings' => $hidePayouts ? 0.0 : round((float) ($booking->teacher_earnings ?? 0), 2),
                'recording_url' => $recordingUrl,
                'recording_type' => $recordingUrl ? $this->resolveRecordingType($recordingUrl) : null,
            ];

            $booking->display = (object) $mapped;
            $bookingsPayload[$booking->id] = $mapped;
        }

        return view('dashboard.booking', [
            'bookings' => $bookings,
            'stats' => $stats,
            'bookingsPayload' => $bookingsPayload,
            'perPage' => $perPage,
            'allowedPerPage' => self::ALLOWED_PER_PAGE,
        ]);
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
            'scheduled' => ['label' => 'بانتظار الموعد', 'badge_class' => 'bg-primary-subtle text-primary border-primary-subtle'],
            'completed' => ['label' => 'مكتملة', 'badge_class' => 'bg-success-subtle text-success border-success-subtle'],
            'cancelled' => ['label' => 'ملغاة', 'badge_class' => 'bg-warning-subtle text-warning-emphasis border-warning-subtle'],
            'missed' => ['label' => 'فائتة', 'badge_class' => 'bg-secondary-subtle text-secondary border-secondary-subtle'],
            default => ['label' => $status, 'badge_class' => 'bg-secondary-subtle text-secondary border-secondary-subtle'],
        };
    }
}
