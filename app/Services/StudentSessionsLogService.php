<?php

namespace App\Services;

use App\Models\CallSession;
use App\Models\Rating;
use App\Models\RecitationSession;
use App\Models\Session_student;
use App\Models\SlotBooking;
use App\Models\TeacherReport;
use App\Support\TeacherPhotoResolver;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class StudentSessionsLogService
{
    public const VALID_TYPES = ['all', 'booked', 'private', 'maqra'];

    public const DEFAULT_PER_PAGE = 15;

    public const MAX_PER_PAGE = 50;

    /**
     * Fetch unified, SQL-paginated student sessions log across private calls, booked slots, and maqra'a sessions.
     *
     * Executes in strictly O(1) SQL queries regardless of total history size or page size (zero N+1).
     *
     * @param  array<string, mixed>  $queryParams
     * @return array{
     *     summary: array{total_sessions: int, average_rating: float},
     *     sessions: list<array<string, mixed>>,
     *     pagination: array{current_page: int, per_page: int, total: int, total_pages: int, next_page_url: ?string}
     * }
     */
    public function getUnifiedLog(
        int $studentId,
        string $type = 'all',
        int $page = 1,
        int $perPage = self::DEFAULT_PER_PAGE,
        string $baseUrl = '',
        array $queryParams = []
    ): array {
        $type = in_array($type, self::VALID_TYPES, true) ? $type : 'all';
        $page = max(1, $page);
        $perPage = max(1, min(self::MAX_PER_PAGE, $perPage));
        $now = Carbon::now();

        $branches = $this->buildSourceBranches($studentId, $type, $now);

        if ($branches === []) {
            return $this->emptyPayload($page, $perPage);
        }

        $unionQuery = array_shift($branches);
        foreach ($branches as $branch) {
            $unionQuery->unionAll($branch);
        }

        // 1. Exact total count in SQL
        $total = (int) DB::query()->fromSub(clone $unionQuery, 'unified_sessions')->count();

        // 2. Exact summary average_rating across all matching sessions in 1 SQL query
        $averageRating = $this->computeSummaryAverageRating($studentId, $type, $now);

        // 3. Slice strictly the current page's keys in SQL BEFORE hydrating models
        $pageRows = $total > 0
            ? DB::query()
                ->fromSub(clone $unionQuery, 'unified_sessions')
                ->orderByDesc('sort_date')
                ->orderByDesc('record_id')
                ->offset(($page - 1) * $perPage)
                ->limit($perPage)
                ->get()
            : collect();

        // 4. Batch-hydrate ONLY the <= per_page items on this page (ZERO N+1!)
        $sessions = $this->hydratePageRows($studentId, $pageRows);

        // 5. Build standard Laravel paginator to generate exact next_page_url with preserved query parameters
        $paginator = new LengthAwarePaginator(
            $sessions,
            $total,
            $perPage,
            $page,
            [
                'path' => $baseUrl !== '' ? $baseUrl : request()->url(),
                'pageName' => 'page',
            ]
        );

        $preservedParams = $queryParams;
        unset($preservedParams['page']);
        if ($preservedParams !== []) {
            $paginator->appends($preservedParams);
        }

        return [
            'summary' => [
                'total_sessions' => $total,
                'average_rating' => $averageRating,
            ],
            'sessions' => $sessions,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => (int) $paginator->perPage(),
                'total' => $paginator->total(),
                'total_pages' => $paginator->lastPage(),
                'next_page_url' => $paginator->nextPageUrl(),
            ],
        ];
    }

    /**
     * Build lightweight SQL UNION ALL branches selecting strictly (session_type, record_id, sort_date).
     *
     * @return list<Builder>
     */
    private function buildSourceBranches(int $studentId, string $type, Carbon $now): array
    {
        $branches = [];

        if (in_array($type, ['all', 'private'], true) && Schema::hasTable('call_sessions')) {
            $branches[] = DB::table('call_sessions')
                ->where('call_sessions.student_id', $studentId)
                ->selectRaw(
                    "'private' as session_type, "
                    .'call_sessions.id as record_id, '
                    .'COALESCE(call_sessions.started_at, call_sessions.created_at) as sort_date'
                );
        }

        if (
            in_array($type, ['all', 'booked'], true)
            && Schema::hasTable('slot_bookings')
            && Schema::hasTable('teacher_slots')
        ) {
            $bookedDateExpr = $this->bookedSortDateExpr();

            $bookedBranch = DB::table('slot_bookings')
                ->join('teacher_slots', 'slot_bookings.teacher_slot_id', '=', 'teacher_slots.id')
                ->where('slot_bookings.user_id', $studentId)
                ->selectRaw(
                    "'booked' as session_type, "
                    .'slot_bookings.id as record_id, '
                    ."{$bookedDateExpr} as sort_date"
                );

            $this->applyBookedHistoryConstraint($bookedBranch, $now);
            $branches[] = $bookedBranch;
        }

        if (
            in_array($type, ['all', 'maqra'], true)
            && Schema::hasTable('recitation_sessions')
            && Schema::hasTable('session_students')
        ) {
            $branches[] = DB::table('recitation_sessions')
                ->where('recitation_sessions.status', 'ended')
                ->whereExists(function (Builder $sub) use ($studentId) {
                    $sub->selectRaw('1')
                        ->from('session_students')
                        ->whereColumn('session_students.recitation_session_id', 'recitation_sessions.id')
                        ->where('session_students.user_id', $studentId);
                })
                ->selectRaw(
                    "'maqra' as session_type, "
                    .'recitation_sessions.id as record_id, '
                    .'COALESCE(recitation_sessions.start_at, recitation_sessions.actual_started_at, recitation_sessions.created_at) as sort_date'
                );
        }

        return $branches;
    }

    /**
     * Constraint matching history bookings (completed, cancelled, missed, past date, or already-ended same-day slot).
     */
    private function applyBookedHistoryConstraint(Builder $query, Carbon $now): void
    {
        $today = $now->toDateString();
        $nowTime = $now->toTimeString();

        $query->where(function (Builder $q) use ($today, $nowTime) {
            $q->whereIn('slot_bookings.status', ['completed', 'cancelled', 'missed'])
                ->orWhere('teacher_slots.date', '<', $today)
                ->orWhere(function (Builder $sameDayEnded) use ($today, $nowTime) {
                    $sameDayEnded->where('teacher_slots.date', $today)
                        ->where('teacher_slots.end_time', '<=', $nowTime)
                        ->whereNotIn('teacher_slots.end_time', ['00:00:00', '00:00']);
                });
        });
    }

    /**
     * Compute exact average student rating across all matching history sessions in 1 O(1) SQL query.
     */
    private function computeSummaryAverageRating(int $studentId, string $type, Carbon $now): float
    {
        if (! Schema::hasTable('ratings')) {
            return 0.0;
        }

        $hasAnyBranch = false;

        $query = DB::table('ratings')
            ->where('ratings.user_id', $studentId)
            ->where(function (Builder $outer) use ($type, $studentId, $now, &$hasAnyBranch) {
                if (in_array($type, ['all', 'private'], true) && Schema::hasTable('call_sessions')) {
                    $hasAnyBranch = true;
                    $outer->orWhere(function (Builder $q) use ($studentId) {
                        $q->whereIn('ratings.rateable_type', [CallSession::class, 'App\\Models\\CallSession', 'CallSession'])
                            ->whereExists(function (Builder $sub) use ($studentId) {
                                $sub->selectRaw('1')
                                    ->from('call_sessions')
                                    ->whereColumn('call_sessions.id', 'ratings.rateable_id')
                                    ->where('call_sessions.student_id', $studentId);
                            });
                    });
                }

                if (
                    in_array($type, ['all', 'booked'], true)
                    && Schema::hasTable('slot_bookings')
                    && Schema::hasTable('teacher_slots')
                ) {
                    $hasAnyBranch = true;
                    $outer->orWhere(function (Builder $q) use ($studentId, $now) {
                        $q->whereIn('ratings.rateable_type', [SlotBooking::class, 'App\\Models\\SlotBooking', 'SlotBooking'])
                            ->whereExists(function (Builder $sub) use ($studentId, $now) {
                                $sub->selectRaw('1')
                                    ->from('slot_bookings')
                                    ->join('teacher_slots', 'slot_bookings.teacher_slot_id', '=', 'teacher_slots.id')
                                    ->whereColumn('slot_bookings.id', 'ratings.rateable_id')
                                    ->where('slot_bookings.user_id', $studentId);
                                $this->applyBookedHistoryConstraint($sub, $now);
                            });
                    });
                }

                if (
                    in_array($type, ['all', 'maqra'], true)
                    && Schema::hasTable('recitation_sessions')
                    && Schema::hasTable('session_students')
                ) {
                    $hasAnyBranch = true;
                    $outer->orWhere(function (Builder $q) use ($studentId) {
                        $q->whereIn('ratings.rateable_type', [Session_student::class, 'App\\Models\\Session_student', 'Session_student'])
                            ->whereExists(function (Builder $sub) use ($studentId) {
                                $sub->selectRaw('1')
                                    ->from('session_students')
                                    ->join('recitation_sessions', 'session_students.recitation_session_id', '=', 'recitation_sessions.id')
                                    ->whereColumn('session_students.id', 'ratings.rateable_id')
                                    ->where('session_students.user_id', $studentId)
                                    ->where('recitation_sessions.status', 'ended');
                            });
                    })->orWhere(function (Builder $q) use ($studentId) {
                        $q->whereIn('ratings.rateable_type', [RecitationSession::class, 'App\\Models\\RecitationSession', 'RecitationSession'])
                            ->whereExists(function (Builder $sub) use ($studentId) {
                                $sub->selectRaw('1')
                                    ->from('recitation_sessions')
                                    ->whereColumn('recitation_sessions.id', 'ratings.rateable_id')
                                    ->where('recitation_sessions.status', 'ended')
                                    ->whereExists(function (Builder $att) use ($studentId) {
                                        $att->selectRaw('1')
                                            ->from('session_students')
                                            ->whereColumn('session_students.recitation_session_id', 'recitation_sessions.id')
                                            ->where('session_students.user_id', $studentId);
                                    });
                            });
                    });
                }
            });

        if (! $hasAnyBranch) {
            return 0.0;
        }

        $avg = $query->avg('rating');

        return $avg !== null ? round((float) $avg, 1) : 0.0;
    }

    /**
     * Batch-hydrate only the current page's items in O(1) SQL queries and preserve exact SQL order.
     *
     * @param  Collection<int, object>  $pageRows
     * @return list<array<string, mixed>>
     */
    private function hydratePageRows(int $studentId, Collection $pageRows): array
    {
        if ($pageRows->isEmpty()) {
            return [];
        }

        $privateIds = $pageRows->where('session_type', 'private')->pluck('record_id')->map(fn ($id) => (int) $id)->values()->all();
        $bookedIds = $pageRows->where('session_type', 'booked')->pluck('record_id')->map(fn ($id) => (int) $id)->values()->all();
        $maqraIds = $pageRows->where('session_type', 'maqra')->pluck('record_id')->map(fn ($id) => (int) $id)->values()->all();

        $teacherRelations = [
            'user' => fn ($userQuery) => $userQuery->withTrashed()->select('id', 'name'),
            'application',
        ];

        // 1. Load source records in at most 3 batch queries (one per present type)
        $privateMap = $privateIds !== []
            ? CallSession::query()
                ->whereIn('id', $privateIds)
                ->with(['teacher' => fn ($q) => $q->withTrashed()->with($teacherRelations)])
                ->get()
                ->keyBy('id')
            : collect();

        $bookedMap = $bookedIds !== []
            ? SlotBooking::query()
                ->whereIn('id', $bookedIds)
                ->with(['slot.teacher' => fn ($q) => $q->withTrashed()->with($teacherRelations)])
                ->get()
                ->keyBy('id')
            : collect();

        $maqraMap = $maqraIds !== []
            ? RecitationSession::query()
                ->whereIn('id', $maqraIds)
                ->with([
                    'teacher' => fn ($q) => $q->withTrashed()->with($teacherRelations),
                    'attendees' => fn ($q) => $q->where('user_id', $studentId),
                ])
                ->get()
                ->keyBy('id')
            : collect();

        // 2. Batch-load fallback CallSessions for any booked sessions lacking recording_url or actual_duration
        $bookedFallbackCalls = $this->loadBookedFallbackCallSessions($studentId, $bookedMap);

        // 3. Collect all attendance IDs & slot IDs for batch ratings & reports lookup
        $maqraAttendanceIds = $maqraMap->flatMap(fn (RecitationSession $s) => $s->attendees->pluck('id'))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $bookedSlotIds = $bookedMap->pluck('teacher_slot_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        // 4. Single batch query for all Ratings belonging to this page's items
        $ratingsLookup = $this->loadPageRatings($studentId, $privateIds, $bookedIds, $maqraIds, $maqraAttendanceIds);

        // 5. Single batch query for all TeacherReports belonging to this page's items
        $reportsLookup = $this->loadPageReports($studentId, $privateIds, $bookedIds, $bookedSlotIds, $maqraIds, $maqraAttendanceIds);

        // 6. Map strictly in SQL sort order
        $items = [];
        foreach ($pageRows as $row) {
            $rowType = (string) $row->session_type;
            $recordId = (int) $row->record_id;

            if ($rowType === 'private' && $privateMap->has($recordId)) {
                /** @var CallSession $call */
                $call = $privateMap->get($recordId);
                $items[] = $this->formatPrivateCall($call, $ratingsLookup, $reportsLookup);
            } elseif ($rowType === 'booked' && $bookedMap->has($recordId)) {
                /** @var SlotBooking $booking */
                $booking = $bookedMap->get($recordId);
                $items[] = $this->formatBookedSession($booking, $bookedFallbackCalls, $ratingsLookup, $reportsLookup);
            } elseif ($rowType === 'maqra' && $maqraMap->has($recordId)) {
                /** @var RecitationSession $session */
                $session = $maqraMap->get($recordId);
                $items[] = $this->formatMaqraSession($session, $ratingsLookup, $reportsLookup);
            }
        }

        return $items;
    }

    /**
     * Batch-load matching legacy CallSession records for booked slots on the current page (ZERO N+1).
     *
     * @param  Collection<int, SlotBooking>  $bookedMap
     * @return array<string, CallSession>
     */
    private function loadBookedFallbackCallSessions(int $studentId, Collection $bookedMap): array
    {
        if ($bookedMap->isEmpty() || ! Schema::hasTable('call_sessions')) {
            return [];
        }

        $teacherIds = [];
        $startTimes = [];

        foreach ($bookedMap as $booking) {
            $slot = $booking->slot;
            if (! $slot) {
                continue;
            }
            if (! empty($booking->recording_url) && $booking->actual_duration !== null && $booking->actual_duration > 0) {
                continue;
            }
            if ($slot->teacher_id) {
                $teacherIds[] = (int) $slot->teacher_id;
            }
            if ($slot->date && $slot->start_time) {
                $startTimes[] = Carbon::parse($slot->date.' '.$slot->start_time)->toDateTimeString();
            }
        }

        $teacherIds = array_values(array_unique($teacherIds));
        $startTimes = array_values(array_unique($startTimes));

        if ($teacherIds === [] || $startTimes === []) {
            return [];
        }

        $calls = CallSession::query()
            ->where('student_id', $studentId)
            ->whereIn('teacher_id', $teacherIds)
            ->whereIn('started_at', $startTimes)
            ->get(['id', 'teacher_id', 'started_at', 'recording_url', 'duration_minutes']);

        $lookup = [];
        foreach ($calls as $call) {
            if ($call->started_at) {
                $key = $call->teacher_id.'|'.$call->started_at->toDateTimeString();
                $lookup[$key] = $call;
            }
        }

        return $lookup;
    }

    /**
     * Batch-load student ratings for all sessions on the current page in 1 SQL query.
     *
     * @param  list<int>  $privateIds
     * @param  list<int>  $bookedIds
     * @param  list<int>  $maqraIds
     * @param  list<int>  $maqraAttendanceIds
     * @return array{private: array<int, int>, booked: array<int, int>, maqra_session: array<int, int>, maqra_attendance: array<int, int>}
     */
    private function loadPageRatings(
        int $studentId,
        array $privateIds,
        array $bookedIds,
        array $maqraIds,
        array $maqraAttendanceIds
    ): array {
        $result = [
            'private' => [],
            'booked' => [],
            'maqra_session' => [],
            'maqra_attendance' => [],
        ];

        if (! Schema::hasTable('ratings')) {
            return $result;
        }

        if ($privateIds === [] && $bookedIds === [] && $maqraIds === [] && $maqraAttendanceIds === []) {
            return $result;
        }

        $rows = Rating::query()
            ->where('user_id', $studentId)
            ->where(function ($outer) use ($privateIds, $bookedIds, $maqraIds, $maqraAttendanceIds) {
                if ($privateIds !== []) {
                    $outer->orWhere(function ($q) use ($privateIds) {
                        $q->whereIn('rateable_type', [CallSession::class, 'App\\Models\\CallSession', 'CallSession'])
                            ->whereIn('rateable_id', $privateIds);
                    });
                }
                if ($bookedIds !== []) {
                    $outer->orWhere(function ($q) use ($bookedIds) {
                        $q->whereIn('rateable_type', [SlotBooking::class, 'App\\Models\\SlotBooking', 'SlotBooking'])
                            ->whereIn('rateable_id', $bookedIds);
                    });
                }
                if ($maqraIds !== []) {
                    $outer->orWhere(function ($q) use ($maqraIds) {
                        $q->whereIn('rateable_type', [RecitationSession::class, 'App\\Models\\RecitationSession', 'RecitationSession'])
                            ->whereIn('rateable_id', $maqraIds);
                    });
                }
                if ($maqraAttendanceIds !== []) {
                    $outer->orWhere(function ($q) use ($maqraAttendanceIds) {
                        $q->whereIn('rateable_type', [Session_student::class, 'App\\Models\\Session_student', 'Session_student'])
                            ->whereIn('rateable_id', $maqraAttendanceIds);
                    });
                }
            })
            ->get(['rateable_type', 'rateable_id', 'rating']);

        foreach ($rows as $row) {
            $bucket = $this->resolvePolymorphicBucket((string) $row->rateable_type);
            if ($bucket !== null) {
                $result[$bucket][(int) $row->rateable_id] = (int) $row->rating;
            }
        }

        return $result;
    }

    /**
     * Batch-load teacher reports for all sessions on the current page in 1 SQL query.
     *
     * @param  list<int>  $privateIds
     * @param  list<int>  $bookedIds
     * @param  list<int>  $bookedSlotIds
     * @param  list<int>  $maqraIds
     * @param  list<int>  $maqraAttendanceIds
     * @return array{private: array<int, bool>, booked: array<int, bool>, booked_slot: array<int, bool>, maqra_session: array<int, bool>, maqra_attendance: array<int, bool>}
     */
    private function loadPageReports(
        int $studentId,
        array $privateIds,
        array $bookedIds,
        array $bookedSlotIds,
        array $maqraIds,
        array $maqraAttendanceIds
    ): array {
        $result = [
            'private' => [],
            'booked' => [],
            'booked_slot' => [],
            'maqra_session' => [],
            'maqra_attendance' => [],
        ];

        if (! Schema::hasTable('teacher_reports')) {
            return $result;
        }

        if ($privateIds === [] && $bookedIds === [] && $bookedSlotIds === [] && $maqraIds === [] && $maqraAttendanceIds === []) {
            return $result;
        }

        $rows = TeacherReport::query()
            ->where(function ($outer) use ($studentId, $privateIds, $bookedIds, $bookedSlotIds, $maqraIds, $maqraAttendanceIds) {
                if ($privateIds !== []) {
                    $outer->orWhere(function ($q) use ($privateIds) {
                        $q->whereIn('reportable_type', [CallSession::class, 'App\\Models\\CallSession', 'CallSession'])
                            ->whereIn('reportable_id', $privateIds);
                    });
                }
                if ($bookedIds !== []) {
                    $outer->orWhere(function ($q) use ($bookedIds) {
                        $q->whereIn('reportable_type', [SlotBooking::class, 'App\\Models\\SlotBooking', 'SlotBooking'])
                            ->whereIn('reportable_id', $bookedIds);
                    });
                }
                if ($bookedSlotIds !== []) {
                    $outer->orWhere(function ($q) use ($studentId, $bookedSlotIds) {
                        $q->where('student_id', $studentId)
                            ->whereIn('reportable_type', [SlotBooking::class, 'App\\Models\\SlotBooking', 'SlotBooking'])
                            ->whereIn('reportable_id', $bookedSlotIds);
                    });
                }
                if ($maqraIds !== []) {
                    $outer->orWhere(function ($q) use ($studentId, $maqraIds) {
                        $q->where('student_id', $studentId)
                            ->whereIn('reportable_type', [RecitationSession::class, 'App\\Models\\RecitationSession', 'RecitationSession'])
                            ->whereIn('reportable_id', $maqraIds);
                    });
                }
                if ($maqraAttendanceIds !== []) {
                    $outer->orWhere(function ($q) use ($studentId, $maqraAttendanceIds) {
                        $q->where('student_id', $studentId)
                            ->whereIn('reportable_type', [Session_student::class, 'App\\Models\\Session_student', 'Session_student'])
                            ->whereIn('reportable_id', $maqraAttendanceIds);
                    });
                }
            })
            ->get(['student_id', 'reportable_type', 'reportable_id']);

        $bookedIdsSet = array_flip($bookedIds);
        $bookedSlotIdsSet = array_flip($bookedSlotIds);

        foreach ($rows as $row) {
            $bucket = $this->resolvePolymorphicBucket((string) $row->reportable_type);
            $id = (int) $row->reportable_id;

            if ($bucket === 'booked') {
                if (isset($bookedIdsSet[$id])) {
                    $result['booked'][$id] = true;
                }
                if ((int) $row->student_id === $studentId && isset($bookedSlotIdsSet[$id])) {
                    $result['booked_slot'][$id] = true;
                }
            } elseif ($bucket !== null) {
                $result[$bucket][$id] = true;
            }
        }

        return $result;
    }

    /**
     * @param  array<string, array<int, int>>  $ratingsLookup
     * @param  array<string, array<int, bool>>  $reportsLookup
     * @return array<string, mixed>
     */
    private function formatPrivateCall(CallSession $call, array $ratingsLookup, array $reportsLookup): array
    {
        $teacher = $call->teacher;
        $teacherName = $teacher?->user?->name ?? $teacher?->application?->full_name ?? 'معلم ورتل';
        $teacherPhoto = TeacherPhotoResolver::resolve($teacher, $teacherName, true);
        $date = $call->started_at ?? $call->created_at;
        $ratingStars = $ratingsLookup['private'][(int) $call->id] ?? null;

        return [
            'id' => (int) $call->id,
            'type' => 'private',
            'title' => 'جلسة خاصة',
            'teacher_name' => $teacherName,
            'teacher_photo' => $teacherPhoto,
            'date' => $date ? $date->format('Y-m-d H:i:s') : null,
            'duration_minutes' => (int) ($call->duration_minutes ?? 0),
            'status' => $this->normalizeStatus((string) ($call->status ?? 'completed')),
            'recording_url' => ! empty($call->recording_url) ? (string) $call->recording_url : null,
            'is_rated' => $ratingStars !== null,
            'rating_stars' => $ratingStars,
            'is_reported' => isset($reportsLookup['private'][(int) $call->id]),
        ];
    }

    /**
     * @param  array<string, CallSession>  $fallbackCalls
     * @param  array<string, array<int, int>>  $ratingsLookup
     * @param  array<string, array<int, bool>>  $reportsLookup
     * @return array<string, mixed>
     */
    private function formatBookedSession(
        SlotBooking $booking,
        array $fallbackCalls,
        array $ratingsLookup,
        array $reportsLookup
    ): array {
        $slot = $booking->slot;
        $teacher = $slot?->teacher;
        $teacherName = $teacher?->user?->name ?? $teacher?->application?->full_name ?? 'معلم ورتل';
        $teacherPhoto = TeacherPhotoResolver::resolve($teacher, $teacherName, true);

        $slotStart = ($slot && $slot->date && $slot->start_time)
            ? Carbon::parse($slot->date.' '.$slot->start_time)
            : ($booking->started_at ?? $booking->created_at);

        $fallbackKey = ($slot?->teacher_id && $slotStart)
            ? $slot->teacher_id.'|'.$slotStart->toDateTimeString()
            : null;
        $fallbackCall = $fallbackKey !== null ? ($fallbackCalls[$fallbackKey] ?? null) : null;

        $recordingUrl = ! empty($booking->recording_url)
            ? (string) $booking->recording_url
            : (! empty($fallbackCall?->recording_url) ? (string) $fallbackCall->recording_url : null);

        $normalizedStatus = $this->normalizeStatus((string) ($booking->status ?? 'completed'));

        if ($booking->actual_duration !== null && ($booking->actual_duration > 0 || $normalizedStatus === 'completed')) {
            $durationMinutes = (int) $booking->actual_duration;
        } elseif ($fallbackCall && $fallbackCall->duration_minutes !== null) {
            $durationMinutes = (int) $fallbackCall->duration_minutes;
        } elseif ($normalizedStatus === 'completed' && $booking->deducted_minutes !== null) {
            $durationMinutes = (int) $booking->deducted_minutes;
        } else {
            $durationMinutes = 0;
        }

        $ratingStars = $ratingsLookup['booked'][(int) $booking->id] ?? null;
        $isReported = isset($reportsLookup['booked'][(int) $booking->id])
            || ($booking->teacher_slot_id !== null && isset($reportsLookup['booked_slot'][(int) $booking->teacher_slot_id]));

        return [
            'id' => (int) $booking->id,
            'type' => 'booked',
            'title' => 'جلسة محجوزة',
            'teacher_name' => $teacherName,
            'teacher_photo' => $teacherPhoto,
            'date' => $slotStart ? $slotStart->format('Y-m-d H:i:s') : null,
            'duration_minutes' => $durationMinutes,
            'status' => $normalizedStatus,
            'recording_url' => $recordingUrl,
            'is_rated' => $ratingStars !== null,
            'rating_stars' => $ratingStars,
            'is_reported' => $isReported,
        ];
    }

    /**
     * @param  array<string, array<int, int>>  $ratingsLookup
     * @param  array<string, array<int, bool>>  $reportsLookup
     * @return array<string, mixed>
     */
    private function formatMaqraSession(RecitationSession $session, array $ratingsLookup, array $reportsLookup): array
    {
        $teacher = $session->teacher;
        $teacherName = $teacher?->user?->name ?? $teacher?->application?->full_name ?? 'معلم ورتل';
        $teacherPhoto = TeacherPhotoResolver::resolve($teacher, $teacherName, true);

        $date = $session->start_at ?? $session->actual_started_at ?? $session->created_at;

        // Calculate attendance duration across all attendance rows for this student in this session
        $totalAttendedSeconds = 0;
        $hasCompletedAttendance = false;
        $ratingStars = $ratingsLookup['maqra_session'][(int) $session->id] ?? null;
        $isReported = isset($reportsLookup['maqra_session'][(int) $session->id]);

        foreach ($session->attendees as $attendance) {
            $attId = (int) $attendance->id;
            if ($ratingStars === null && isset($ratingsLookup['maqra_attendance'][$attId])) {
                $ratingStars = $ratingsLookup['maqra_attendance'][$attId];
            }
            if (isset($reportsLookup['maqra_attendance'][$attId])) {
                $isReported = true;
            }
            if ($attendance->joined_at && $attendance->left_at) {
                $hasCompletedAttendance = true;
                $totalAttendedSeconds += max(0, $attendance->joined_at->diffInSeconds($attendance->left_at, false));
            }
        }

        $durationMinutes = $hasCompletedAttendance
            ? (int) round($totalAttendedSeconds / 60)
            : (int) ($session->duration_minutes ?? 0);

        $title = trim((string) ($session->title ?? '')) !== '' ? trim((string) $session->title) : 'جلسة مقرأة';

        return [
            'id' => (int) $session->id,
            'type' => 'maqra',
            'title' => $title,
            'teacher_name' => $teacherName,
            'teacher_photo' => $teacherPhoto,
            'date' => $date ? $date->format('Y-m-d H:i:s') : null,
            'duration_minutes' => $durationMinutes,
            'status' => $this->normalizeStatus((string) ($session->status ?? 'ended')),
            'recording_url' => ! empty($session->recording_url) ? (string) $session->recording_url : null,
            'is_rated' => $ratingStars !== null,
            'rating_stars' => $ratingStars,
            'is_reported' => $isReported,
        ];
    }

    private function normalizeStatus(string $rawStatus): string
    {
        return match (strtolower(trim($rawStatus))) {
            'ended', 'completed' => 'completed',
            'cancelled', 'canceled' => 'cancelled',
            'missed' => 'missed',
            'rejected' => 'rejected',
            'ongoing', 'live' => 'ongoing',
            'scheduled', 'initiated', 'upcoming' => 'scheduled',
            default => strtolower(trim($rawStatus)) ?: 'completed',
        };
    }

    private function resolvePolymorphicBucket(string $morphType): ?string
    {
        return match ($morphType) {
            CallSession::class, 'App\\Models\\CallSession', 'CallSession' => 'private',
            SlotBooking::class, 'App\\Models\\SlotBooking', 'SlotBooking' => 'booked',
            RecitationSession::class, 'App\\Models\\RecitationSession', 'RecitationSession' => 'maqra_session',
            Session_student::class, 'App\\Models\\Session_student', 'Session_student' => 'maqra_attendance',
            default => null,
        };
    }

    private function bookedSortDateExpr(): string
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            return "(teacher_slots.date || ' ' || CASE WHEN length(teacher_slots.start_time) = 5 THEN teacher_slots.start_time || ':00' ELSE teacher_slots.start_time END)";
        }

        return "CONCAT(teacher_slots.date, ' ', CASE WHEN CHAR_LENGTH(teacher_slots.start_time) = 5 THEN CONCAT(teacher_slots.start_time, ':00') ELSE teacher_slots.start_time END)";
    }

    /**
     * @return array{
     *     summary: array{total_sessions: int, average_rating: float},
     *     sessions: list<array<string, mixed>>,
     *     pagination: array{current_page: int, per_page: int, total: int, total_pages: int, next_page_url: ?string}
     * }
     */
    private function emptyPayload(int $page, int $perPage): array
    {
        return [
            'summary' => [
                'total_sessions' => 0,
                'average_rating' => 0.0,
            ],
            'sessions' => [],
            'pagination' => [
                'current_page' => max(1, $page),
                'per_page' => $perPage,
                'total' => 0,
                'total_pages' => 1,
                'next_page_url' => null,
            ],
        ];
    }
}

