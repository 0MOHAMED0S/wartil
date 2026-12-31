<?php

namespace App\Services\Admin;

use App\Models\CallSession;
use App\Models\Rating;
use App\Models\RecitationSession;
use App\Models\Session_student;
use App\Models\SlotBooking;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TeacherCategory;
use App\Models\TeacherOnlineLog;
use App\Models\Track;
use App\Models\User;
use App\Models\WithdrawalRequest;
use App\Services\DataScopeService;
use App\Services\PricingEngineService;
use App\Support\TeacherPhotoResolver;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TeacherPerformanceService
{
    public const VALID_PERIODS = ['today', 'week', 'month', 'all', 'custom'];

    public const ALLOWED_PER_PAGE = [15, 30, 50];

    public const VALID_SORTS = [
        'online_hours',
        'rating',
        'total_sessions',
        'calls_count',
        'bookings_count',
        'maqra_count',
        'teaching_hours',
        'balance',
        'students_count',
        'joined_at',
    ];

    private const MALE_VALUES = ['male', 'm', 'boy', 'man', 'ذكر', 'رجل'];

    private const FEMALE_VALUES = ['female', 'f', 'girl', 'woman', 'أنثى', 'انثى', 'أنثي', 'انثي', 'امرأة', 'امراة'];

    private const ARAB_COUNTRY_NAMES = [
        'السعودية', 'السعوديه', 'الإمارات', 'الامارات', 'الكويت', 'قطر', 'البحرين', 'عمان', 'عُمان',
        'الأردن', 'الاردن', 'لبنان', 'سوريا', 'سورية', 'العراق', 'اليمن', 'السودان',
        'ليبيا', 'تونس', 'الجزائر', 'المغرب', 'موريتانيا', 'الصومال', 'جيبوتي', 'جزر القمر', 'فلسطين',
        'saudi arabia', 'uae', 'united arab emirates', 'kuwait', 'qatar', 'bahrain', 'oman',
        'jordan', 'lebanon', 'syria', 'iraq', 'yemen', 'sudan', 'libya', 'tunisia', 'algeria',
        'morocco', 'mauritania', 'somalia', 'djibouti', 'comoros', 'palestine',
    ];

    public function __construct(
        private readonly DataScopeService $dataScope,
        private readonly PricingEngineService $pricingEngine
    ) {}

    /**
     * Resolve active time period filter into concrete Carbon bounds and Arabic display label.
     *
     * @return array{
     *     period: string,
     *     date_from: ?string,
     *     date_to: ?string,
     *     from: ?Carbon,
     *     to: ?Carbon,
     *     label: string
     * }
     */
    public function resolveDateRange(Request $request): array
    {
        $rawPeriod = strtolower(trim((string) $request->query('period', 'month')));
        $period = in_array($rawPeriod, self::VALID_PERIODS, true) ? $rawPeriod : 'month';
        $now = Carbon::now();

        if ($period === 'today') {
            $from = $now->copy()->startOfDay();
            $to = $now->copy()->endOfDay();

            return [
                'period' => 'today',
                'date_from' => $from->toDateString(),
                'date_to' => $to->toDateString(),
                'from' => $from,
                'to' => $to,
                'label' => 'اليوم ('.$from->format('Y-m-d').')',
            ];
        }

        if ($period === 'week') {
            $from = $now->copy()->subDays(6)->startOfDay();
            $to = $now->copy()->endOfDay();

            return [
                'period' => 'week',
                'date_from' => $from->toDateString(),
                'date_to' => $to->toDateString(),
                'from' => $from,
                'to' => $to,
                'label' => 'آخر 7 أيام',
            ];
        }

        if ($period === 'all') {
            return [
                'period' => 'all',
                'date_from' => null,
                'date_to' => null,
                'from' => null,
                'to' => null,
                'label' => 'منذ بداية الانضمام',
            ];
        }

        if ($period === 'custom') {
            $from = $this->parseDate($request->query('date_from'), true);
            $to = $this->parseDate($request->query('date_to'), false);

            if ($from !== null && $to !== null) {
                if ($from->greaterThan($to)) {
                    [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
                }

                return [
                    'period' => 'custom',
                    'date_from' => $from->toDateString(),
                    'date_to' => $to->toDateString(),
                    'from' => $from,
                    'to' => $to,
                    'label' => 'من '.$from->format('Y-m-d').' إلى '.$to->format('Y-m-d'),
                ];
            }

            if ($from !== null) {
                $to = $now->copy()->endOfDay();

                return [
                    'period' => 'custom',
                    'date_from' => $from->toDateString(),
                    'date_to' => $to->toDateString(),
                    'from' => $from,
                    'to' => $to,
                    'label' => 'من '.$from->format('Y-m-d').' حتى اليوم',
                ];
            }

            if ($to !== null) {
                $from = $to->copy()->subDays(29)->startOfDay();

                return [
                    'period' => 'custom',
                    'date_from' => $from->toDateString(),
                    'date_to' => $to->toDateString(),
                    'from' => $from,
                    'to' => $to,
                    'label' => 'حتى '.$to->format('Y-m-d'),
                ];
            }
        }

        // Default: last 30 days ('month')
        $from = $now->copy()->subDays(29)->startOfDay();
        $to = $now->copy()->endOfDay();

        return [
            'period' => 'month',
            'date_from' => $from->toDateString(),
            'date_to' => $to->toDateString(),
            'from' => $from,
            'to' => $to,
            'label' => 'آخر 30 يوم',
        ];
    }

    /**
     * Extract normalized filter & sorting parameters from Request.
     *
     * @return array{
     *     gender: string,
     *     search: string,
     *     online_status: string,
     *     track_id: ?int,
     *     category_id: ?int,
     *     sort_by: string,
     *     sort_dir: string,
     *     per_page: int
     * }
     */
    public function resolveFilters(Request $request): array
    {
        $gender = strtolower(trim((string) $request->query('gender', 'all')));
        if (! in_array($gender, ['all', 'male', 'female'], true)) {
            $gender = 'all';
        }

        $onlineStatus = strtolower(trim((string) $request->query('online_status', 'all')));
        if (! in_array($onlineStatus, ['all', 'online', 'offline'], true)) {
            $onlineStatus = 'all';
        }

        $rawTrack = $request->query('track_id');
        $trackId = (is_numeric($rawTrack) && (int) $rawTrack > 0) ? (int) $rawTrack : null;

        $rawCategory = $request->query('category_id');
        $categoryId = (is_numeric($rawCategory) && (int) $rawCategory > 0) ? (int) $rawCategory : null;

        $sortBy = strtolower(trim((string) $request->query('sort_by', 'teaching_hours')));
        if (! in_array($sortBy, self::VALID_SORTS, true)) {
            $sortBy = 'teaching_hours';
        }

        $sortDir = strtolower(trim((string) $request->query('sort_dir', 'desc')));
        if (! in_array($sortDir, ['asc', 'desc'], true)) {
            $sortDir = 'desc';
        }

        $rawPerPage = (int) $request->query('per_page', 15);
        $perPage = in_array($rawPerPage, self::ALLOWED_PER_PAGE, true) ? $rawPerPage : 15;

        return [
            'gender' => $gender,
            'search' => trim((string) $request->query('search', '')),
            'online_status' => $onlineStatus,
            'track_id' => $trackId,
            'category_id' => $categoryId,
            'sort_by' => $sortBy,
            'sort_dir' => $sortDir,
            'per_page' => $perPage,
        ];
    }

    /**
     * Build the base Teacher query scoped by supervisor DataScope + filters.
     *
     * @param  array<string, mixed>  $filters
     */
    public function buildBaseTeacherQuery(
        User $actor,
        array $filters,
        bool $includeGender = true,
        bool $hideContact = false
    ): Builder {
        $query = Teacher::query();
        $this->dataScope->scopeTeachers($query, $actor, 'view');

        if (($filters['online_status'] ?? 'all') === 'online') {
            $query->where('teachers.is_online', true);
        } elseif (($filters['online_status'] ?? 'all') === 'offline') {
            $query->where('teachers.is_online', false);
        }

        if (! empty($filters['category_id'])) {
            $query->where('teachers.category_id', (int) $filters['category_id']);
        }

        if (! empty($filters['track_id'])) {
            $trackId = (int) $filters['track_id'];
            $query->whereHas('application.tracks', fn (Builder $tq) => $tq->where('tracks.id', $trackId));
        }

        if ($includeGender && in_array($filters['gender'] ?? 'all', ['male', 'female'], true)) {
            $values = $filters['gender'] === 'male' ? self::MALE_VALUES : self::FEMALE_VALUES;
            $placeholders = implode(', ', array_fill(0, count($values), '?'));
            $query->whereHas('application', function (Builder $aq) use ($placeholders, $values) {
                $aq->whereRaw("LOWER(TRIM(COALESCE(gender, ''))) IN ({$placeholders})", $values);
            });
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $like = '%'.mb_strtolower($search, 'UTF-8').'%';
            $query->where(function (Builder $sq) use ($like, $hideContact) {
                $sq->whereHas('user', function (Builder $uq) use ($like, $hideContact) {
                    $uq->whereRaw('LOWER(name) LIKE ?', [$like]);
                    if (! $hideContact) {
                        $uq->orWhereRaw('LOWER(email) LIKE ?', [$like]);
                    }
                })->orWhereHas('application', function (Builder $aq) use ($like, $hideContact) {
                    $aq->whereRaw('LOWER(full_name) LIKE ?', [$like]);
                    if (! $hideContact) {
                        $aq->orWhereRaw('LOWER(COALESCE(email, \'\')) LIKE ?', [$like])
                            ->orWhereRaw('LOWER(COALESCE(phone, \'\')) LIKE ?', [$like]);
                    }
                });
            });
        }

        return $query;
    }

    /**
     * Compute gender tab counts (all / male / female) in 1 O(1) SQL query.
     *
     * @param  array<string, mixed>  $filters
     * @return array{all: int, male: int, female: int}
     */
    public function getGenderCounts(User $actor, array $filters, bool $hideContact = false): array
    {
        $baseIdsQuery = $this->buildBaseTeacherQuery($actor, $filters, false, $hideContact)->select('teachers.id');

        $malePlaceholders = implode(', ', array_fill(0, count(self::MALE_VALUES), '?'));
        $femalePlaceholders = implode(', ', array_fill(0, count(self::FEMALE_VALUES), '?'));

        $row = DB::table('teachers')
            ->leftJoin('teacher_applications', 'teacher_applications.id', '=', 'teachers.teacher_application_id')
            ->whereIn('teachers.id', $baseIdsQuery)
            ->selectRaw(
                'COUNT(*) as total_count, '
                ."SUM(CASE WHEN LOWER(TRIM(COALESCE(teacher_applications.gender, ''))) IN ({$malePlaceholders}) THEN 1 ELSE 0 END) as male_count, "
                ."SUM(CASE WHEN LOWER(TRIM(COALESCE(teacher_applications.gender, ''))) IN ({$femalePlaceholders}) THEN 1 ELSE 0 END) as female_count",
                array_merge(self::MALE_VALUES, self::FEMALE_VALUES)
            )
            ->first();

        return [
            'all' => (int) ($row->total_count ?? 0),
            'male' => (int) ($row->male_count ?? 0),
            'female' => (int) ($row->female_count ?? 0),
        ];
    }

    /**
     * Compute dynamic top KPI summary strip for all teachers matching current filters & date range (O(1) SQL).
     *
     * @param  array<string, mixed>  $filters
     * @param  array<string, mixed>  $dateRange
     * @return array<string, mixed>
     */
    public function getGlobalKpis(User $actor, array $filters, array $dateRange, bool $hideContact = false): array
    {
        $baseQuery = $this->buildBaseTeacherQuery($actor, $filters, true, $hideContact);
        $teacherIdsSubquery = (clone $baseQuery)->select('teachers.id');

        $malePlaceholders = implode(', ', array_fill(0, count(self::MALE_VALUES), '?'));
        $femalePlaceholders = implode(', ', array_fill(0, count(self::FEMALE_VALUES), '?'));

        // 1. Teachers counts, online now & total wallet balance
        $teacherAgg = DB::table('teachers')
            ->leftJoin('teacher_applications', 'teacher_applications.id', '=', 'teachers.teacher_application_id')
            ->whereIn('teachers.id', clone $teacherIdsSubquery)
            ->selectRaw(
                'COUNT(*) as total_teachers, '
                .'SUM(CASE WHEN teachers.is_online = 1 THEN 1 ELSE 0 END) as online_now, '
                .'COALESCE(SUM(teachers.balance), 0) as total_balance, '
                ."SUM(CASE WHEN LOWER(TRIM(COALESCE(teacher_applications.gender, ''))) IN ({$malePlaceholders}) THEN 1 ELSE 0 END) as male_teachers, "
                ."SUM(CASE WHEN LOWER(TRIM(COALESCE(teacher_applications.gender, ''))) IN ({$femalePlaceholders}) THEN 1 ELSE 0 END) as female_teachers",
                array_merge(self::MALE_VALUES, self::FEMALE_VALUES)
            )
            ->first();

        // 2. Total online seconds in period
        $totalOnlineSeconds = 0;
        if (Schema::hasTable('teacher_online_logs')) {
            [$expr, $bindings] = $this->onlineSecondsSumExpression('teacher_online_logs', $dateRange);
            $onlineQuery = DB::table('teacher_online_logs')
                ->whereIn('teacher_id', clone $teacherIdsSubquery);
            $this->applyOnlineLogOverlapWhere($onlineQuery, 'teacher_online_logs', $dateRange);
            $onlineRow = $onlineQuery->selectRaw("{$expr} as total_seconds", $bindings)->first();
            $totalOnlineSeconds = (int) ($onlineRow->total_seconds ?? 0);
        }

        // 3. Calls, bookings, maqra & teaching minutes in period
        $callsCount = 0;
        $callsMinutes = 0;
        if (Schema::hasTable('call_sessions')) {
            $callQuery = DB::table('call_sessions')->whereIn('teacher_id', clone $teacherIdsSubquery);
            $this->applyTimestampRange($callQuery, 'COALESCE(call_sessions.started_at, call_sessions.created_at)', $dateRange);
            $callAgg = $callQuery->selectRaw(
                'COUNT(*) as cnt, '
                ."COALESCE(SUM(CASE WHEN status = 'ended' THEN COALESCE(duration_minutes, 0) ELSE 0 END), 0) as mins"
            )->first();
            $callsCount = (int) ($callAgg->cnt ?? 0);
            $callsMinutes = (int) ($callAgg->mins ?? 0);
        }

        $bookingsCount = 0;
        $bookingsMinutes = 0;
        if (Schema::hasTable('slot_bookings') && Schema::hasTable('teacher_slots')) {
            $bookingQuery = DB::table('slot_bookings')
                ->join('teacher_slots', 'teacher_slots.id', '=', 'slot_bookings.teacher_slot_id')
                ->whereIn('teacher_slots.teacher_id', clone $teacherIdsSubquery)
                ->where('slot_bookings.status', '!=', 'cancelled');
            $this->applyBookingRange($bookingQuery, $dateRange);
            $bookingAgg = $bookingQuery->selectRaw(
                'COUNT(*) as cnt, '
                ."COALESCE(SUM(CASE WHEN slot_bookings.status = 'completed' THEN COALESCE(slot_bookings.actual_duration, slot_bookings.deducted_minutes, 0) ELSE 0 END), 0) as mins"
            )->first();
            $bookingsCount = (int) ($bookingAgg->cnt ?? 0);
            $bookingsMinutes = (int) ($bookingAgg->mins ?? 0);
        }

        $maqraCount = 0;
        $maqraMinutes = 0;
        if (Schema::hasTable('recitation_sessions')) {
            $maqraQuery = DB::table('recitation_sessions')->whereIn('teacher_id', clone $teacherIdsSubquery);
            $this->applyTimestampRange($maqraQuery, 'COALESCE(recitation_sessions.start_at, recitation_sessions.created_at)', $dateRange);
            $maqraAgg = $maqraQuery->selectRaw(
                'COUNT(*) as cnt, '
                ."COALESCE(SUM(CASE WHEN status = 'ended' THEN COALESCE(duration_minutes, 0) ELSE 0 END), 0) as mins"
            )->first();
            $maqraCount = (int) ($maqraAgg->cnt ?? 0);
            $maqraMinutes = (int) ($maqraAgg->mins ?? 0);
        }

        // 4. Overall rating in period
        $avgRating = 0.0;
        $reviewsCount = 0;
        if (Schema::hasTable('ratings')) {
            $ratingQuery = DB::table('ratings')->whereIn('teacher_id', clone $teacherIdsSubquery);
            $this->applyTimestampRange($ratingQuery, 'ratings.created_at', $dateRange);
            $ratingAgg = $ratingQuery->selectRaw('COUNT(*) as cnt, COALESCE(AVG(rating), 0) as avg_r')->first();
            $reviewsCount = (int) ($ratingAgg->cnt ?? 0);
            $avgRating = $reviewsCount > 0 ? round((float) $ratingAgg->avg_r, 1) : 0.0;
        }

        $totalTeachingMinutes = $callsMinutes + $bookingsMinutes + $maqraMinutes;

        return [
            'total_teachers' => (int) ($teacherAgg->total_teachers ?? 0),
            'male_teachers' => (int) ($teacherAgg->male_teachers ?? 0),
            'female_teachers' => (int) ($teacherAgg->female_teachers ?? 0),
            'online_now' => (int) ($teacherAgg->online_now ?? 0),
            'total_balance' => round((float) ($teacherAgg->total_balance ?? 0), 2),
            'total_online_seconds' => $totalOnlineSeconds,
            'total_online_hours' => round($totalOnlineSeconds / 3600, 1),
            'total_online_formatted' => $this->formatSecondsShort($totalOnlineSeconds),
            'total_calls' => $callsCount,
            'total_bookings' => $bookingsCount,
            'total_maqra' => $maqraCount,
            'total_sessions' => $callsCount + $bookingsCount + $maqraCount,
            'total_teaching_minutes' => $totalTeachingMinutes,
            'total_teaching_hours' => round($totalTeachingMinutes / 60, 1),
            'overall_avg_rating' => $avgRating,
            'total_reviews' => $reviewsCount,
        ];
    }

    /**
     * Paginate teachers with SQL-level dynamic metrics & sorting BEFORE paginate() + O(1) batch enrichment (zero N+1).
     *
     * @param  array<string, mixed>  $filters
     * @param  array<string, mixed>  $dateRange
     */
    public function getPaginatedTeachers(
        User $actor,
        array $filters,
        array $dateRange,
        bool $hideContact = false,
        bool $hideBalances = false
    ): LengthAwarePaginator {
        $paginator = $this->buildScoredTeachersQuery($actor, $filters, $dateRange, $hideContact)
            ->paginate($filters['per_page'])
            ->withQueryString();

        $transformed = $this->transformTeachersCollection(
            $paginator->getCollection(),
            $dateRange,
            $hideContact,
            $hideBalances
        );

        $paginator->setCollection($transformed);

        return $paginator;
    }

    /**
     * Build the full unpaginated dataset (ignoring page & per_page) for Excel / PDF exports
     * while preserving 100% of active filters, sorting, DataScope, and SensitiveData rules.
     *
     * @return array{
     *     teachers: Collection<int, object>,
     *     kpis: array<string, mixed>,
     *     dateRange: array<string, mixed>,
     *     filters: array<string, mixed>,
     *     filterSummary: list<string>,
     *     hideContact: bool,
     *     hideBalances: bool,
     *     generatedAt: string
     * }
     */
    public function getExportData(
        Request $request,
        User $actor,
        bool $hideContact = false,
        bool $hideBalances = false
    ): array {
        $dateRange = $this->resolveDateRange($request);
        $filters = $this->resolveFilters($request);

        $kpis = $this->getGlobalKpis($actor, $filters, $dateRange, $hideContact);
        $rawTeachers = $this->buildScoredTeachersQuery($actor, $filters, $dateRange, $hideContact)->get();
        $teachers = $this->transformTeachersCollection($rawTeachers, $dateRange, $hideContact, $hideBalances);

        return [
            'teachers' => $teachers,
            'kpis' => $kpis,
            'dateRange' => $dateRange,
            'filters' => $filters,
            'filterSummary' => $this->buildFilterSummary($filters),
            'hideContact' => $hideContact,
            'hideBalances' => $hideBalances,
            'generatedAt' => now()->format('Y-m-d h:i A'),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @param  array<string, mixed>  $dateRange
     */
    private function buildScoredTeachersQuery(
        User $actor,
        array $filters,
        array $dateRange,
        bool $hideContact
    ): Builder {
        $query = $this->buildBaseTeacherQuery($actor, $filters, true, $hideContact)
            ->select('teachers.*');

        // Attach SQL scalar subqueries for accurate SQL-level sorting across ALL rows
        $this->attachMetricSubqueries($query, $dateRange, $filters['sort_by'] === 'students_count');

        $sortDir = $filters['sort_dir'] === 'asc' ? 'asc' : 'desc';
        $sortColumnMap = [
            'online_hours' => 'metric_online_seconds',
            'rating' => 'metric_avg_rating',
            'total_sessions' => 'metric_total_sessions',
            'calls_count' => 'metric_calls_count',
            'bookings_count' => 'metric_bookings_count',
            'maqra_count' => 'metric_maqra_count',
            'teaching_hours' => 'metric_teaching_minutes',
            'balance' => 'teachers.balance',
            'students_count' => 'metric_students_count',
            'joined_at' => 'teachers.created_at',
        ];
        $orderColumn = $sortColumnMap[$filters['sort_by']] ?? 'metric_teaching_minutes';

        $query->with([
            'user:id,name,email',
            'category:id,name,egypt_rate,arab_rate,foreign_rate',
            'application' => function ($aq) {
                $aq->select(['id', 'full_name', 'gender', 'email', 'phone', 'origin_country', 'profile_photo_path', 'status'])
                    ->with(['tracks:id,name']);
            },
        ]);

        if ($filters['sort_by'] === 'teaching_hours') {
            return $query
                ->orderBy('metric_teaching_minutes', $sortDir)
                ->orderByDesc('metric_avg_rating')
                ->orderByDesc('metric_total_sessions')
                ->orderByDesc('metric_online_seconds')
                ->orderBy('teachers.id', 'asc');
        }

        return $query
            ->orderBy($orderColumn, $sortDir)
            ->orderByDesc('metric_teaching_minutes')
            ->orderByDesc('metric_avg_rating')
            ->orderBy('teachers.id', 'asc');
    }

    /**
     * Enrich a collection of scored Teacher models in O(1) batch queries.
     *
     * @param  Collection<int, Teacher>  $teachers
     * @param  array<string, mixed>  $dateRange
     * @return Collection<int, object>
     */
    private function transformTeachersCollection(
        Collection $teachers,
        array $dateRange,
        bool $hideContact,
        bool $hideBalances
    ): Collection {
        $teacherIds = $teachers->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
        $demographicsMap = $this->batchComputeStudentDemographics($teacherIds, $dateRange);

        // Compute max online seconds & max teaching minutes safely (guards max = 0)
        $maxOnlineSeconds = max(
            1,
            (int) $teachers->max(fn ($t) => (int) ($t->metric_online_seconds ?? 0))
        );
        $maxTeachingMinutes = max(
            1,
            (int) $teachers->max(fn ($t) => (int) ($t->metric_teaching_minutes ?? 0))
        );

        return $teachers->map(function (Teacher $teacher) use (
            $demographicsMap,
            $maxOnlineSeconds,
            $maxTeachingMinutes,
            $hideContact,
            $hideBalances
        ) {
            $application = $teacher->application;
            $name = trim((string) (optional($teacher->user)->name ?? optional($application)->full_name ?? ''));
            if ($name === '') {
                $name = 'معلم #'.$teacher->id;
            }

            [$gender, $genderLabel] = $this->normalizeGender(optional($application)->gender);
            $photoUrl = TeacherPhotoResolver::resolve($teacher, $name, true, $application);

            $onlineSeconds = max(0, (int) ($teacher->metric_online_seconds ?? 0));
            $callsCount = max(0, (int) ($teacher->metric_calls_count ?? 0));
            $bookingsCount = max(0, (int) ($teacher->metric_bookings_count ?? 0));
            $maqraCount = max(0, (int) ($teacher->metric_maqra_count ?? 0));
            $teachingMinutes = max(0, (int) ($teacher->metric_teaching_minutes ?? 0));
            $reviewsCount = max(0, (int) ($teacher->metric_reviews_count ?? 0));
            $avgRating = $reviewsCount > 0 ? round((float) ($teacher->metric_avg_rating ?? 0), 1) : 0.0;

            $demo = $demographicsMap[(int) $teacher->id] ?? [
                'egyptian' => 0,
                'arab' => 0,
                'other' => 0,
                'total' => 0,
            ];

            $rawPhone = $hideContact ? null : (optional($application)->phone ?? null);
            $cleanPhone = is_string($rawPhone) && trim($rawPhone) !== '' ? trim($rawPhone) : null;
            $waPhone = $cleanPhone !== null
                ? $this->normalizeWhatsAppDigits($cleanPhone, optional($application)->origin_country)
                : null;

            $tracks = $application && $application->relationLoaded('tracks')
                ? $application->tracks->unique('id')->pluck('name')->filter()->values()->all()
                : [];

            return (object) [
                'id' => (int) $teacher->id,
                'name' => $name,
                'email' => $hideContact ? null : (optional($teacher->user)->email ?? optional($application)->email),
                'photo_url' => $photoUrl,
                'gender' => $gender,
                'gender_label' => $genderLabel,
                'is_online' => (bool) $teacher->is_online,
                'joined_at' => $teacher->created_at ? $teacher->created_at->format('Y-m-d') : '—',
                'category_name' => optional($teacher->category)->name,
                'tracks' => $tracks,
                'country' => optional($application)->origin_country,
                'phone' => $cleanPhone,
                'whatsapp_url' => $waPhone ? "https://wa.me/{$waPhone}" : null,
                'tel_url' => $cleanPhone ? 'tel:'.preg_replace('/[^\d+]/', '', $cleanPhone) : null,

                'online_seconds' => $onlineSeconds,
                'online_hours' => round($onlineSeconds / 3600, 2),
                'online_formatted' => $this->formatSecondsShort($onlineSeconds),
                'online_progress_pct' => $onlineSeconds > 0 ? min(100, (int) round(($onlineSeconds / $maxOnlineSeconds) * 100)) : 0,

                'calls_count' => $callsCount,
                'bookings_count' => $bookingsCount,
                'maqra_count' => $maqraCount,
                'total_sessions' => $callsCount + $bookingsCount + $maqraCount,
                'teaching_minutes' => $teachingMinutes,
                'teaching_hours' => round($teachingMinutes / 60, 1),
                'teaching_formatted' => $this->formatMinutesShort($teachingMinutes),
                'teaching_progress_pct' => $teachingMinutes > 0 ? min(100, (int) round(($teachingMinutes / $maxTeachingMinutes) * 100)) : 0,

                'egyptian_students_count' => $demo['egyptian'],
                'arab_students_count' => $demo['arab'],
                'other_students_count' => $demo['other'],
                'total_students_count' => $demo['total'],

                'balance' => $hideBalances ? null : round((float) ($teacher->balance ?? 0), 2),
                'balance_hidden' => $hideBalances,

                'avg_rating' => $avgRating,
                'reviews_count' => $reviewsCount,
            ];
        })->values();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<string>
     */
    private function buildFilterSummary(array $filters): array
    {
        $parts = [];

        if (($filters['gender'] ?? 'all') === 'male') {
            $parts[] = 'الجنس: ذكور';
        } elseif (($filters['gender'] ?? 'all') === 'female') {
            $parts[] = 'الجنس: إناث';
        }

        if (($filters['online_status'] ?? 'all') === 'online') {
            $parts[] = 'الحالة: متصل الآن';
        } elseif (($filters['online_status'] ?? 'all') === 'offline') {
            $parts[] = 'الحالة: غير متصل';
        }

        if (! empty($filters['track_id']) && Schema::hasTable('tracks')) {
            $trackName = Track::query()->whereKey((int) $filters['track_id'])->value('name');
            if (is_string($trackName) && $trackName !== '') {
                $parts[] = 'المسار: '.$trackName;
            }
        }

        if (! empty($filters['category_id']) && Schema::hasTable('teacher_categories')) {
            $catName = TeacherCategory::query()->whereKey((int) $filters['category_id'])->value('name');
            if (is_string($catName) && $catName !== '') {
                $parts[] = 'الفئة: '.$catName;
            }
        }

        if (trim((string) ($filters['search'] ?? '')) !== '') {
            $parts[] = 'بحث: '.trim((string) $filters['search']);
        }

        return $parts;
    }

    /**
     * Drill-Down 1: Ratings breakdown (average, 5★–1★ distribution, reviews list) in selected period.
     *
     * @param  array<string, mixed>  $dateRange
     * @return array<string, mixed>
     */
    public function getTeacherRatings(Teacher $teacher, array $dateRange): array
    {
        $header = $this->buildTeacherHeader($teacher);

        $distribution = [];
        for ($star = 5; $star >= 1; $star--) {
            $distribution[$star] = ['stars' => $star, 'count' => 0, 'percent' => 0];
        }

        if (! Schema::hasTable('ratings')) {
            return [
                'teacher' => $header,
                'period_label' => $dateRange['label'],
                'average' => 0.0,
                'total' => 0,
                'distribution' => array_values($distribution),
                'reviews' => [],
            ];
        }

        $query = Rating::query()
            ->where('teacher_id', $teacher->id)
            ->with(['user' => fn ($q) => $q->withTrashed()->select('id', 'name')]);

        $this->applyTimestampRange($query, 'ratings.created_at', $dateRange);

        $ratings = $query->orderByDesc('created_at')->orderByDesc('id')->limit(100)->get();

        $aggQuery = DB::table('ratings')->where('teacher_id', $teacher->id);
        $this->applyTimestampRange($aggQuery, 'ratings.created_at', $dateRange);
        $starRows = $aggQuery
            ->selectRaw('rating, COUNT(*) as cnt')
            ->groupBy('rating')
            ->get();

        $total = 0;
        $weightedSum = 0;
        foreach ($starRows as $row) {
            $star = max(1, min(5, (int) $row->rating));
            $cnt = (int) $row->cnt;
            $distribution[$star]['count'] += $cnt;
            $total += $cnt;
            $weightedSum += ($star * $cnt);
        }

        foreach ($distribution as $star => $item) {
            $distribution[$star]['percent'] = $total > 0 ? (int) round(($item['count'] / $total) * 100) : 0;
        }

        $reviews = $ratings->map(function (Rating $r) {
            return [
                'id' => (int) $r->id,
                'student_name' => optional($r->user)->name ?? 'طالب ورتل',
                'rating' => (int) $r->rating,
                'comment' => trim((string) ($r->comment ?? '')) !== '' ? trim((string) $r->comment) : null,
                'session_type_label' => $this->resolveRateableLabel((string) ($r->rateable_type ?? '')),
                'date' => $r->created_at ? $r->created_at->format('Y-m-d h:i A') : '—',
            ];
        })->values()->all();

        return [
            'teacher' => $header,
            'period_label' => $dateRange['label'],
            'average' => $total > 0 ? round($weightedSum / $total, 1) : 0.0,
            'total' => $total,
            'distribution' => array_values($distribution),
            'reviews' => $reviews,
        ];
    }

    /**
     * Drill-Down 2: Unified Sessions & Recordings (Private Calls | Booked Slots | Maqra Sessions).
     *
     * @param  array<string, mixed>  $dateRange
     * @return array<string, mixed>
     */
    public function getTeacherActivities(Teacher $teacher, array $dateRange): array
    {
        $header = $this->buildTeacherHeader($teacher);

        $calls = [];
        if (Schema::hasTable('call_sessions')) {
            $callQuery = CallSession::query()
                ->where('teacher_id', $teacher->id)
                ->with(['student' => fn ($q) => $q->withTrashed()->select('id', 'name')]);
            $this->applyTimestampRange($callQuery, 'COALESCE(call_sessions.started_at, call_sessions.created_at)', $dateRange);

            $calls = $callQuery
                ->orderByRaw('COALESCE(started_at, created_at) DESC')
                ->orderByDesc('id')
                ->limit(100)
                ->get()
                ->map(function (CallSession $call) {
                    $dt = $call->started_at ?? $call->created_at;
                    $recUrl = is_string($call->recording_url) && trim($call->recording_url) !== '' ? trim($call->recording_url) : null;

                    return [
                        'id' => (int) $call->id,
                        'student_name' => optional($call->student)->name ?? 'طالب #'.$call->student_id,
                        'date' => $dt ? $dt->format('Y-m-d h:i A') : '—',
                        'duration_minutes' => (int) ($call->duration_minutes ?? 0),
                        'status' => (string) ($call->status ?? 'ended'),
                        'status_label' => $this->resolveActivityStatusLabel((string) ($call->status ?? 'ended')),
                        'recording_url' => $recUrl,
                        'recording_type' => $recUrl ? $this->resolveRecordingType($recUrl) : null,
                        'earnings' => round((float) ($call->teacher_earnings ?? 0), 2),
                    ];
                })->values()->all();
        }

        $bookings = [];
        if (Schema::hasTable('slot_bookings') && Schema::hasTable('teacher_slots')) {
            $bookingQuery = SlotBooking::query()
                ->join('teacher_slots', 'teacher_slots.id', '=', 'slot_bookings.teacher_slot_id')
                ->where('teacher_slots.teacher_id', $teacher->id)
                ->where('slot_bookings.status', '!=', 'cancelled')
                ->select('slot_bookings.*')
                ->with([
                    'user' => fn ($q) => $q->withTrashed()->select('id', 'name'),
                    'slot:id,teacher_id,date,start_time,end_time',
                ]);
            $this->applyBookingRange($bookingQuery, $dateRange);

            $bookings = $bookingQuery
                ->orderByDesc('teacher_slots.date')
                ->orderByDesc('teacher_slots.start_time')
                ->orderByDesc('slot_bookings.id')
                ->limit(100)
                ->get()
                ->map(function (SlotBooking $booking) {
                    $slot = $booking->slot;
                    $dateStr = $slot && $slot->date
                        ? Carbon::parse($slot->date.' '.($slot->start_time ?? '00:00:00'))->format('Y-m-d h:i A')
                        : ($booking->started_at ? $booking->started_at->format('Y-m-d h:i A') : '—');
                    $duration = $booking->actual_duration !== null
                        ? (int) $booking->actual_duration
                        : ($booking->status === 'completed' ? (int) ($booking->deducted_minutes ?? 0) : 0);
                    $recUrl = is_string($booking->recording_url) && trim($booking->recording_url) !== '' ? trim($booking->recording_url) : null;

                    return [
                        'id' => (int) $booking->id,
                        'student_name' => optional($booking->user)->name ?? 'طالب #'.$booking->user_id,
                        'date' => $dateStr,
                        'duration_minutes' => $duration,
                        'status' => (string) ($booking->status ?? 'scheduled'),
                        'status_label' => $this->resolveActivityStatusLabel((string) ($booking->status ?? 'scheduled')),
                        'recording_url' => $recUrl,
                        'recording_type' => $recUrl ? $this->resolveRecordingType($recUrl) : null,
                        'earnings' => round((float) ($booking->teacher_earnings ?? 0), 2),
                    ];
                })->values()->all();
        }

        $maqra = [];
        if (Schema::hasTable('recitation_sessions')) {
            $maqraQuery = RecitationSession::query()
                ->where('teacher_id', $teacher->id);
            if (Schema::hasTable('session_students')) {
                $maqraQuery->withCount('attendees');
            }
            $this->applyTimestampRange($maqraQuery, 'COALESCE(recitation_sessions.start_at, recitation_sessions.created_at)', $dateRange);

            $maqra = $maqraQuery
                ->orderByRaw('COALESCE(start_at, created_at) DESC')
                ->orderByDesc('id')
                ->limit(100)
                ->get()
                ->map(function (RecitationSession $session) {
                    $dt = $session->start_at ?? $session->created_at;
                    $recUrl = is_string($session->recording_url) && trim($session->recording_url) !== '' ? trim($session->recording_url) : null;

                    return [
                        'id' => (int) $session->id,
                        'title' => trim((string) ($session->title ?? '')) !== '' ? trim((string) $session->title) : 'جلسة مقرأة',
                        'date' => $dt ? $dt->format('Y-m-d h:i A') : '—',
                        'duration_minutes' => (int) ($session->duration_minutes ?? 0),
                        'attendees_count' => (int) ($session->attendees_count ?? 0),
                        'status' => (string) ($session->status ?? 'ended'),
                        'status_label' => $this->resolveActivityStatusLabel((string) ($session->status ?? 'ended')),
                        'recording_url' => $recUrl,
                        'recording_type' => $recUrl ? $this->resolveRecordingType($recUrl) : null,
                    ];
                })->values()->all();
        }

        return [
            'teacher' => $header,
            'period_label' => $dateRange['label'],
            'counts' => [
                'calls' => count($calls),
                'bookings' => count($bookings),
                'maqra' => count($maqra),
                'total' => count($calls) + count($bookings) + count($maqra),
            ],
            'calls' => $calls,
            'bookings' => $bookings,
            'maqra' => $maqra,
        ];
    }

    /**
     * Drill-Down 3: Exact Online Availability Log Sessions in selected period.
     *
     * @param  array<string, mixed>  $dateRange
     * @return array<string, mixed>
     */
    public function getTeacherOnlineLogs(Teacher $teacher, array $dateRange): array
    {
        $header = $this->buildTeacherHeader($teacher);
        $now = Carbon::now();

        if (! Schema::hasTable('teacher_online_logs')) {
            return [
                'teacher' => $header,
                'period_label' => $dateRange['label'],
                'is_online' => (bool) $teacher->is_online,
                'total_seconds' => 0,
                'total_hours' => 0.0,
                'total_formatted' => '0 د',
                'sessions_count' => 0,
                'logs' => [],
            ];
        }

        $query = TeacherOnlineLog::query()->where('teacher_id', $teacher->id);
        $this->applyOnlineLogOverlapWhere($query, 'teacher_online_logs', $dateRange);

        $rows = $query->orderByDesc('started_at')->orderByDesc('id')->limit(150)->get();

        $rangeFrom = $dateRange['from'];
        $rangeTo = $dateRange['to'] !== null ? ($dateRange['to']->lessThan($now) ? $dateRange['to'] : $now) : $now;

        $totalSeconds = 0;
        $logs = $rows->map(function (TeacherOnlineLog $log) use ($now, $rangeFrom, $rangeTo, &$totalSeconds) {
            $start = $log->started_at ?? $now;
            $end = $log->ended_at ?? $now;
            $isActive = $log->ended_at === null;

            $effStart = ($rangeFrom !== null && $start->lessThan($rangeFrom)) ? $rangeFrom : $start;
            $effEnd = $end->greaterThan($rangeTo) ? $rangeTo : $end;
            $overlapSeconds = $effEnd->greaterThan($effStart)
                ? (int) $effStart->diffInSeconds($effEnd)
                : 0;

            $totalSeconds += $overlapSeconds;

            return [
                'id' => (int) $log->id,
                'started_at' => $start->format('Y-m-d h:i A'),
                'ended_at' => $log->ended_at ? $log->ended_at->format('Y-m-d h:i A') : null,
                'is_active' => $isActive,
                'duration_seconds' => $overlapSeconds,
                'duration_formatted' => $this->formatSecondsShort($overlapSeconds),
            ];
        })->values()->all();

        return [
            'teacher' => $header,
            'period_label' => $dateRange['label'],
            'is_online' => (bool) $teacher->is_online,
            'total_seconds' => $totalSeconds,
            'total_hours' => round($totalSeconds / 3600, 2),
            'total_formatted' => $this->formatSecondsShort($totalSeconds),
            'sessions_count' => count($logs),
            'logs' => $logs,
        ];
    }

    /**
     * Drill-Down 4: Distinct Students Taught in period classified as egyptian | arab | other.
     *
     * @param  array<string, mixed>  $dateRange
     * @return array<string, mixed>
     */
    public function getTeacherStudents(Teacher $teacher, array $dateRange, bool $hideContact = false): array
    {
        $header = $this->buildTeacherHeader($teacher);

        /** @var array<int, array{calls: int, bookings: int, maqra: int, last_at: ?string}> $byStudent */
        $byStudent = [];

        $recordTouch = function (int $studentUserId, string $bucket, ?string $timestamp) use (&$byStudent): void {
            if ($studentUserId <= 0) {
                return;
            }
            if (! isset($byStudent[$studentUserId])) {
                $byStudent[$studentUserId] = ['calls' => 0, 'bookings' => 0, 'maqra' => 0, 'last_at' => null];
            }
            $byStudent[$studentUserId][$bucket]++;
            if ($timestamp !== null && ($byStudent[$studentUserId]['last_at'] === null || $timestamp > $byStudent[$studentUserId]['last_at'])) {
                $byStudent[$studentUserId]['last_at'] = $timestamp;
            }
        };

        if (Schema::hasTable('call_sessions')) {
            $callQ = DB::table('call_sessions')->where('teacher_id', $teacher->id);
            $this->applyTimestampRange($callQ, 'COALESCE(call_sessions.started_at, call_sessions.created_at)', $dateRange);
            foreach ($callQ->get(['student_id', 'started_at', 'created_at']) as $row) {
                $recordTouch((int) $row->student_id, 'calls', (string) ($row->started_at ?? $row->created_at ?? ''));
            }
        }

        if (Schema::hasTable('slot_bookings') && Schema::hasTable('teacher_slots')) {
            $bookQ = DB::table('slot_bookings')
                ->join('teacher_slots', 'teacher_slots.id', '=', 'slot_bookings.teacher_slot_id')
                ->where('teacher_slots.teacher_id', $teacher->id)
                ->where('slot_bookings.status', '!=', 'cancelled');
            $this->applyBookingRange($bookQ, $dateRange);
            foreach ($bookQ->get(['slot_bookings.user_id', 'teacher_slots.date', 'teacher_slots.start_time']) as $row) {
                $ts = $row->date ? trim($row->date.' '.($row->start_time ?? '00:00:00')) : null;
                $recordTouch((int) $row->user_id, 'bookings', $ts);
            }
        }

        if (Schema::hasTable('recitation_sessions') && Schema::hasTable('session_students')) {
            $maqraQ = DB::table('session_students')
                ->join('recitation_sessions', 'recitation_sessions.id', '=', 'session_students.recitation_session_id')
                ->where('recitation_sessions.teacher_id', $teacher->id);
            $this->applyTimestampRange($maqraQ, 'COALESCE(recitation_sessions.start_at, recitation_sessions.created_at)', $dateRange);
            foreach ($maqraQ->get(['session_students.user_id', 'recitation_sessions.start_at', 'recitation_sessions.created_at']) as $row) {
                $recordTouch((int) $row->user_id, 'maqra', (string) ($row->start_at ?? $row->created_at ?? ''));
            }
        }

        $userIds = array_keys($byStudent);
        $usersMap = $userIds !== []
            ? User::withTrashed()->whereIn('id', $userIds)->get(['id', 'name', 'email'])->keyBy('id')
            : collect();

        $studentCountries = $this->loadStudentCountryInfoMap($userIds);

        $counts = ['total' => 0, 'egyptian' => 0, 'arab' => 0, 'other' => 0];
        $studentsList = [];

        foreach ($byStudent as $uid => $agg) {
            $user = $usersMap->get($uid);
            $countryInfo = $studentCountries[$uid] ?? ['code' => null, 'name' => null, 'region' => 'other'];
            $region = $countryInfo['region'];

            $counts['total']++;
            $counts[$region]++;

            $totalSessions = $agg['calls'] + $agg['bookings'] + $agg['maqra'];

            $studentsList[] = [
                'user_id' => (int) $uid,
                'name' => $user ? (string) $user->name : "طالب #{$uid}",
                'email' => $hideContact ? null : ($user ? (string) $user->email : null),
                'country_code' => $countryInfo['code'],
                'country_name' => $countryInfo['name'] ?? 'غير محدد',
                'region' => $region,
                'region_label' => match ($region) {
                    'egyptian' => 'مصري',
                    'arab' => 'عربي',
                    default => 'أخرى',
                },
                'calls_count' => $agg['calls'],
                'bookings_count' => $agg['bookings'],
                'maqra_count' => $agg['maqra'],
                'total_sessions' => $totalSessions,
                'last_session_at' => $agg['last_at'] ? Carbon::parse($agg['last_at'])->format('Y-m-d') : '—',
            ];
        }

        usort($studentsList, fn ($a, $b) => $b['total_sessions'] <=> $a['total_sessions']);

        return [
            'teacher' => $header,
            'period_label' => $dateRange['label'],
            'counts' => $counts,
            'students' => $studentsList,
        ];
    }

    /**
     * Drill-Down 5: Teacher Wallet & Financial Ledger (Balance, Period Earnings, Withdrawals, Transactions).
     *
     * @param  array<string, mixed>  $dateRange
     * @return array<string, mixed>
     */
    public function getTeacherFinancials(Teacher $teacher, array $dateRange, bool $hideBalances = false): array
    {
        $teacher->loadMissing(['user:id,name', 'application:id,full_name,gender,origin_country,profile_photo_path', 'category']);
        $header = $this->buildTeacherHeader($teacher);

        if ($hideBalances) {
            return [
                'teacher' => $header,
                'period_label' => $dateRange['label'],
                'hidden' => true,
                'summary' => null,
                'withdrawals' => [],
                'transactions' => [],
            ];
        }

        $callEarnings = 0.0;
        $bookingEarnings = 0.0;
        $transactions = [];

        if (Schema::hasTable('call_sessions')) {
            $callSumQ = DB::table('call_sessions')
                ->where('teacher_id', $teacher->id)
                ->where('status', 'ended');
            $this->applyTimestampRange($callSumQ, 'COALESCE(call_sessions.ended_at, call_sessions.started_at, call_sessions.created_at)', $dateRange);
            $callEarnings = round((float) $callSumQ->sum('teacher_earnings'), 2);

            $recentCallsQ = CallSession::query()
                ->where('teacher_id', $teacher->id)
                ->where('status', 'ended')
                ->where('teacher_earnings', '>', 0)
                ->with(['student' => fn ($q) => $q->withTrashed()->select('id', 'name')]);
            $this->applyTimestampRange($recentCallsQ, 'COALESCE(call_sessions.ended_at, call_sessions.started_at, call_sessions.created_at)', $dateRange);

            foreach ($recentCallsQ->orderByRaw('COALESCE(ended_at, started_at, created_at) DESC')->limit(25)->get() as $c) {
                $dt = $c->ended_at ?? $c->started_at ?? $c->created_at;
                $transactions[] = [
                    'type' => 'credit',
                    'source' => 'call',
                    'title' => 'أرباح مكالمة خاصة — '.(optional($c->student)->name ?? 'طالب'),
                    'amount' => round((float) $c->teacher_earnings, 2),
                    'status' => 'completed',
                    'status_label' => 'مضاف للمحفظة',
                    'date' => $dt ? $dt->format('Y-m-d h:i A') : '—',
                    '_sort' => $dt ? $dt->timestamp : 0,
                ];
            }
        }

        if (Schema::hasTable('slot_bookings') && Schema::hasTable('teacher_slots')) {
            $bookSumQ = DB::table('slot_bookings')
                ->join('teacher_slots', 'teacher_slots.id', '=', 'slot_bookings.teacher_slot_id')
                ->where('teacher_slots.teacher_id', $teacher->id)
                ->where('slot_bookings.status', 'completed');
            $this->applyBookingRange($bookSumQ, $dateRange);
            $bookingEarnings = round((float) $bookSumQ->sum('slot_bookings.teacher_earnings'), 2);

            $recentBooksQ = SlotBooking::query()
                ->join('teacher_slots', 'teacher_slots.id', '=', 'slot_bookings.teacher_slot_id')
                ->where('teacher_slots.teacher_id', $teacher->id)
                ->where('slot_bookings.status', 'completed')
                ->where('slot_bookings.teacher_earnings', '>', 0)
                ->select('slot_bookings.*')
                ->with(['user' => fn ($q) => $q->withTrashed()->select('id', 'name')]);
            $this->applyBookingRange($recentBooksQ, $dateRange);

            foreach ($recentBooksQ->orderByDesc('slot_bookings.id')->limit(25)->get() as $b) {
                $dt = $b->ended_at ?? $b->started_at ?? $b->updated_at ?? $b->created_at;
                $transactions[] = [
                    'type' => 'credit',
                    'source' => 'booking',
                    'title' => 'أرباح جلسة محجوزة — '.(optional($b->user)->name ?? 'طالب'),
                    'amount' => round((float) $b->teacher_earnings, 2),
                    'status' => 'completed',
                    'status_label' => 'مضاف للمحفظة',
                    'date' => $dt ? $dt->format('Y-m-d h:i A') : '—',
                    '_sort' => $dt ? $dt->timestamp : 0,
                ];
            }
        }

        $approvedWithdrawals = 0.0;
        $pendingWithdrawals = 0.0;
        $withdrawals = [];

        if (Schema::hasTable('withdrawal_requests')) {
            $wAggQ = DB::table('withdrawal_requests')->where('teacher_id', $teacher->id);
            $this->applyTimestampRange($wAggQ, 'withdrawal_requests.created_at', $dateRange);
            $wAgg = $wAggQ->selectRaw(
                "COALESCE(SUM(CASE WHEN status = 'approved' THEN amount ELSE 0 END), 0) as approved_sum, "
                ."COALESCE(SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END), 0) as pending_sum"
            )->first();
            $approvedWithdrawals = round((float) ($wAgg->approved_sum ?? 0), 2);
            $pendingWithdrawals = round((float) ($wAgg->pending_sum ?? 0), 2);

            $wListQ = WithdrawalRequest::query()->where('teacher_id', $teacher->id);
            $this->applyTimestampRange($wListQ, 'withdrawal_requests.created_at', $dateRange);
            foreach ($wListQ->orderByDesc('created_at')->limit(30)->get() as $w) {
                $statusLabel = match ($w->status) {
                    'approved' => 'تم التحويل',
                    'pending' => 'قيد المراجعة',
                    'rejected' => 'مرفوض (مسترد)',
                    'cancelled' => 'ملغي',
                    default => (string) $w->status,
                };
                $withdrawals[] = [
                    'id' => (int) $w->id,
                    'amount' => round((float) $w->amount, 2),
                    'status' => (string) $w->status,
                    'status_label' => $statusLabel,
                    'account_number' => $w->account_number ?: '—',
                    'date' => $w->created_at ? $w->created_at->format('Y-m-d h:i A') : '—',
                ];

                $transactions[] = [
                    'type' => 'debit',
                    'source' => 'withdrawal',
                    'title' => "طلب سحب #{$w->id} ({$statusLabel})",
                    'amount' => round((float) $w->amount, 2),
                    'status' => (string) $w->status,
                    'status_label' => $statusLabel,
                    'date' => $w->created_at ? $w->created_at->format('Y-m-d h:i A') : '—',
                    '_sort' => $w->created_at ? $w->created_at->timestamp : 0,
                ];
            }
        }

        usort($transactions, fn ($a, $b) => $b['_sort'] <=> $a['_sort']);
        $transactions = array_map(function ($t) {
            unset($t['_sort']);

            return $t;
        }, array_slice($transactions, 0, 40));

        $category = $teacher->category;

        return [
            'teacher' => $header,
            'period_label' => $dateRange['label'],
            'hidden' => false,
            'summary' => [
                'current_balance' => round((float) ($teacher->balance ?? 0), 2),
                'period_earnings' => round($callEarnings + $bookingEarnings, 2),
                'call_earnings' => $callEarnings,
                'booking_earnings' => $bookingEarnings,
                'approved_withdrawals' => $approvedWithdrawals,
                'pending_withdrawals' => $pendingWithdrawals,
                'category_name' => $category ? (string) $category->name : null,
                'rates' => $category ? [
                    'egypt' => round((float) $category->egypt_rate, 2),
                    'arab' => round((float) $category->arab_rate, 2),
                    'foreign' => round((float) $category->foreign_rate, 2),
                ] : null,
            ],
            'withdrawals' => $withdrawals,
            'transactions' => $transactions,
        ];
    }

    public function formatMinutesShort(int $minutes): string
    {
        if ($minutes <= 0) {
            return '0 د';
        }

        $hours = intdiv($minutes, 60);
        $mins = $minutes % 60;

        if ($hours > 0 && $mins > 0) {
            return "{$hours} س {$mins} د";
        }
        if ($hours > 0) {
            return "{$hours} س";
        }

        return "{$mins} د";
    }

    /**
     * Format seconds into a crisp Arabic duration label (e.g. "12 س 30 د" or "45 د").
     */
    public function formatSecondsShort(int $seconds): string
    {
        if ($seconds <= 0) {
            return '0 د';
        }

        $totalMinutes = (int) floor($seconds / 60);
        if ($totalMinutes === 0) {
            return '< 1 د';
        }

        $hours = intdiv($totalMinutes, 60);
        $mins = $totalMinutes % 60;

        if ($hours > 0 && $mins > 0) {
            return "{$hours} س {$mins} د";
        }
        if ($hours > 0) {
            return "{$hours} س";
        }

        return "{$mins} د";
    }

    /**
     * Attach correlated scalar subqueries for SQL-level sorting BEFORE paginate() (zero duplicate rows).
     *
     * @param  array<string, mixed>  $dateRange
     */
    private function attachMetricSubqueries(Builder $query, array $dateRange, bool $includeStudentsSort): void
    {
        // 1. Online availability seconds
        if (Schema::hasTable('teacher_online_logs')) {
            [$sumExpr, $sumBindings] = $this->onlineSecondsSumExpression('ol', $dateRange);
            [$whereSql, $whereBindings] = $this->onlineLogOverlapWhereSql('ol', $dateRange);

            $query->selectRaw(
                "(SELECT {$sumExpr} FROM teacher_online_logs ol WHERE ol.teacher_id = teachers.id{$whereSql}) as metric_online_seconds",
                array_merge($sumBindings, $whereBindings)
            );
        } else {
            $query->selectRaw('0 as metric_online_seconds');
        }

        // 2. Calls count & ended calls duration minutes
        [$callWhereSql, $callWhereBindings] = $this->timestampRangeSql('COALESCE(cs.started_at, cs.created_at)', $dateRange);
        if (Schema::hasTable('call_sessions')) {
            $query->selectRaw(
                "(SELECT COUNT(*) FROM call_sessions cs WHERE cs.teacher_id = teachers.id{$callWhereSql}) as metric_calls_count",
                $callWhereBindings
            );
            $callMinsExpr = "(SELECT COALESCE(SUM(CASE WHEN cs.status = 'ended' THEN COALESCE(cs.duration_minutes, 0) ELSE 0 END), 0) FROM call_sessions cs WHERE cs.teacher_id = teachers.id{$callWhereSql})";
        } else {
            $query->selectRaw('0 as metric_calls_count');
            $callMinsExpr = '0';
            $callWhereBindings = [];
        }

        // 3. Bookings count & completed bookings minutes
        [$bookWhereSql, $bookWhereBindings] = $this->bookingRangeSql('sb', 'ts', $dateRange);
        if (Schema::hasTable('slot_bookings') && Schema::hasTable('teacher_slots')) {
            $query->selectRaw(
                "(SELECT COUNT(*) FROM slot_bookings sb INNER JOIN teacher_slots ts ON ts.id = sb.teacher_slot_id WHERE ts.teacher_id = teachers.id AND sb.status != 'cancelled'{$bookWhereSql}) as metric_bookings_count",
                $bookWhereBindings
            );
            $bookMinsExpr = "(SELECT COALESCE(SUM(CASE WHEN sb.status = 'completed' THEN COALESCE(sb.actual_duration, sb.deducted_minutes, 0) ELSE 0 END), 0) FROM slot_bookings sb INNER JOIN teacher_slots ts ON ts.id = sb.teacher_slot_id WHERE ts.teacher_id = teachers.id AND sb.status != 'cancelled'{$bookWhereSql})";
        } else {
            $query->selectRaw('0 as metric_bookings_count');
            $bookMinsExpr = '0';
            $bookWhereBindings = [];
        }

        // 4. Maqra sessions count & ended maqra minutes
        [$maqraWhereSql, $maqraWhereBindings] = $this->timestampRangeSql('COALESCE(rs.start_at, rs.created_at)', $dateRange);
        if (Schema::hasTable('recitation_sessions')) {
            $query->selectRaw(
                "(SELECT COUNT(*) FROM recitation_sessions rs WHERE rs.teacher_id = teachers.id{$maqraWhereSql}) as metric_maqra_count",
                $maqraWhereBindings
            );
            $maqraMinsExpr = "(SELECT COALESCE(SUM(CASE WHEN rs.status = 'ended' THEN COALESCE(rs.duration_minutes, 0) ELSE 0 END), 0) FROM recitation_sessions rs WHERE rs.teacher_id = teachers.id{$maqraWhereSql})";
        } else {
            $query->selectRaw('0 as metric_maqra_count');
            $maqraMinsExpr = '0';
            $maqraWhereBindings = [];
        }

        // 5. Total sessions & total teaching minutes (for direct SQL sorting)
        $callsCountExpr = Schema::hasTable('call_sessions')
            ? "(SELECT COUNT(*) FROM call_sessions cs WHERE cs.teacher_id = teachers.id{$callWhereSql})"
            : '0';
        $bookCountExpr = (Schema::hasTable('slot_bookings') && Schema::hasTable('teacher_slots'))
            ? "(SELECT COUNT(*) FROM slot_bookings sb INNER JOIN teacher_slots ts ON ts.id = sb.teacher_slot_id WHERE ts.teacher_id = teachers.id AND sb.status != 'cancelled'{$bookWhereSql})"
            : '0';
        $maqraCountExpr = Schema::hasTable('recitation_sessions')
            ? "(SELECT COUNT(*) FROM recitation_sessions rs WHERE rs.teacher_id = teachers.id{$maqraWhereSql})"
            : '0';

        $combinedBindings = array_merge($callWhereBindings, $bookWhereBindings, $maqraWhereBindings);

        $query->selectRaw(
            "({$callsCountExpr} + {$bookCountExpr} + {$maqraCountExpr}) as metric_total_sessions",
            $combinedBindings
        );
        $query->selectRaw(
            "({$callMinsExpr} + {$bookMinsExpr} + {$maqraMinsExpr}) as metric_teaching_minutes",
            $combinedBindings
        );

        // 6. Ratings avg & count
        if (Schema::hasTable('ratings')) {
            [$rateWhereSql, $rateWhereBindings] = $this->timestampRangeSql('rt.created_at', $dateRange);
            $query->selectRaw(
                "(SELECT COALESCE(AVG(rt.rating), 0) FROM ratings rt WHERE rt.teacher_id = teachers.id{$rateWhereSql}) as metric_avg_rating",
                $rateWhereBindings
            );
            $query->selectRaw(
                "(SELECT COUNT(*) FROM ratings rt WHERE rt.teacher_id = teachers.id{$rateWhereSql}) as metric_reviews_count",
                $rateWhereBindings
            );
        } else {
            $query->selectRaw('0 as metric_avg_rating');
            $query->selectRaw('0 as metric_reviews_count');
        }

        // 7. Distinct students sort column (only when sorting by students_count; MariaDB-safe 1-level EXISTS!)
        if ($includeStudentsSort) {
            $existsParts = [];
            $existsBindings = [];

            if (Schema::hasTable('call_sessions')) {
                $existsParts[] = "EXISTS (SELECT 1 FROM call_sessions cs WHERE cs.teacher_id = teachers.id AND cs.student_id = u.id{$callWhereSql})";
                $existsBindings = array_merge($existsBindings, $callWhereBindings);
            }
            if (Schema::hasTable('slot_bookings') && Schema::hasTable('teacher_slots')) {
                $existsParts[] = "EXISTS (SELECT 1 FROM slot_bookings sb INNER JOIN teacher_slots ts ON ts.id = sb.teacher_slot_id WHERE ts.teacher_id = teachers.id AND sb.user_id = u.id AND sb.status != 'cancelled'{$bookWhereSql})";
                $existsBindings = array_merge($existsBindings, $bookWhereBindings);
            }
            if (Schema::hasTable('recitation_sessions') && Schema::hasTable('session_students')) {
                $existsParts[] = "EXISTS (SELECT 1 FROM session_students ss INNER JOIN recitation_sessions rs ON rs.id = ss.recitation_session_id WHERE rs.teacher_id = teachers.id AND ss.user_id = u.id{$maqraWhereSql})";
                $existsBindings = array_merge($existsBindings, $maqraWhereBindings);
            }

            if ($existsParts !== []) {
                $query->selectRaw(
                    '(SELECT COUNT(u.id) FROM users u WHERE '.implode(' OR ', $existsParts).') as metric_students_count',
                    $existsBindings
                );
            } else {
                $query->selectRaw('0 as metric_students_count');
            }
        }
    }

    /**
     * Batch-compute distinct student demographics (Egyptian / Arab / Other) for a page of teachers in O(1) SQL queries.
     *
     * @param  list<int>  $teacherIds
     * @param  array<string, mixed>  $dateRange
     * @return array<int, array{egyptian: int, arab: int, other: int, total: int}>
     */
    private function batchComputeStudentDemographics(array $teacherIds, array $dateRange): array
    {
        if ($teacherIds === []) {
            return [];
        }

        /** @var array<int, array<int, true>> $studentsByTeacher */
        $studentsByTeacher = [];
        $allStudentUserIds = [];

        foreach ($teacherIds as $tid) {
            $studentsByTeacher[$tid] = [];
        }

        if (Schema::hasTable('call_sessions')) {
            $q = DB::table('call_sessions')->whereIn('teacher_id', $teacherIds);
            $this->applyTimestampRange($q, 'COALESCE(call_sessions.started_at, call_sessions.created_at)', $dateRange);
            foreach ($q->distinct()->get(['teacher_id', 'student_id']) as $row) {
                $tid = (int) $row->teacher_id;
                $uid = (int) $row->student_id;
                if ($uid > 0 && isset($studentsByTeacher[$tid])) {
                    $studentsByTeacher[$tid][$uid] = true;
                    $allStudentUserIds[$uid] = true;
                }
            }
        }

        if (Schema::hasTable('slot_bookings') && Schema::hasTable('teacher_slots')) {
            $q = DB::table('slot_bookings')
                ->join('teacher_slots', 'teacher_slots.id', '=', 'slot_bookings.teacher_slot_id')
                ->whereIn('teacher_slots.teacher_id', $teacherIds)
                ->where('slot_bookings.status', '!=', 'cancelled');
            $this->applyBookingRange($q, $dateRange);
            foreach ($q->distinct()->get(['teacher_slots.teacher_id as teacher_id', 'slot_bookings.user_id as user_id']) as $row) {
                $tid = (int) $row->teacher_id;
                $uid = (int) $row->user_id;
                if ($uid > 0 && isset($studentsByTeacher[$tid])) {
                    $studentsByTeacher[$tid][$uid] = true;
                    $allStudentUserIds[$uid] = true;
                }
            }
        }

        if (Schema::hasTable('recitation_sessions') && Schema::hasTable('session_students')) {
            $q = DB::table('session_students')
                ->join('recitation_sessions', 'recitation_sessions.id', '=', 'session_students.recitation_session_id')
                ->whereIn('recitation_sessions.teacher_id', $teacherIds);
            $this->applyTimestampRange($q, 'COALESCE(recitation_sessions.start_at, recitation_sessions.created_at)', $dateRange);
            foreach ($q->distinct()->get(['recitation_sessions.teacher_id as teacher_id', 'session_students.user_id as user_id']) as $row) {
                $tid = (int) $row->teacher_id;
                $uid = (int) $row->user_id;
                if ($uid > 0 && isset($studentsByTeacher[$tid])) {
                    $studentsByTeacher[$tid][$uid] = true;
                    $allStudentUserIds[$uid] = true;
                }
            }
        }

        $countryInfoMap = $this->loadStudentCountryInfoMap(array_keys($allStudentUserIds));

        $result = [];
        foreach ($studentsByTeacher as $tid => $uidSet) {
            $counts = ['egyptian' => 0, 'arab' => 0, 'other' => 0, 'total' => 0];
            foreach (array_keys($uidSet) as $uid) {
                $region = $countryInfoMap[$uid]['region'] ?? 'other';
                $counts[$region]++;
                $counts['total']++;
            }
            $result[$tid] = $counts;
        }

        return $result;
    }

    /**
     * Batch-load student country code, name, and region ('egyptian'|'arab'|'other') in 1 SQL query.
     *
     * @param  list<int>  $userIds
     * @return array<int, array{code: ?string, name: ?string, region: string}>
     */
    private function loadStudentCountryInfoMap(array $userIds): array
    {
        if ($userIds === [] || ! Schema::hasTable('students')) {
            return [];
        }

        $hasCountries = Schema::hasTable('countries');
        $hasSoftDeletes = Schema::hasColumn('students', 'deleted_at');

        $query = Student::query()
            ->when($hasSoftDeletes, fn ($q) => $q->withTrashed())
            ->whereIn('user_id', $userIds);

        if ($hasCountries) {
            $query->with('country');
        }

        $map = [];
        foreach ($query->get() as $student) {
            $country = $hasCountries ? $student->country : null;
            $region = $this->classifyStudentRegion($student, $country);

            $map[(int) $student->user_id] = [
                'code' => $country ? (string) ($country->code ?? '') : null,
                'name' => $country ? (string) ($country->name ?? '') : null,
                'region' => $region,
            ];
        }

        return $map;
    }

    private function classifyStudentRegion(Student $student, mixed $country): string
    {
        if ($country) {
            $pricingRegion = $this->pricingEngine->getStudentRegion($student);
            if ($pricingRegion === 'egypt') {
                return 'egyptian';
            }
            if ($pricingRegion === 'arab') {
                return 'arab';
            }

            $nameLower = mb_strtolower(trim((string) ($country->name ?? '')), 'UTF-8');
            if (in_array($nameLower, ['مصر', 'egypt'], true)) {
                return 'egyptian';
            }
            if (in_array($nameLower, self::ARAB_COUNTRY_NAMES, true)) {
                return 'arab';
            }
        }

        return 'other';
    }

    /**
     * @return array{0: string, 1: list<mixed>}
     */
    private function onlineSecondsSumExpression(string $alias, array $dateRange): array
    {
        $nowStr = Carbon::now()->toDateTimeString();
        $isSqlite = $this->isSqlite();

        if ($dateRange['from'] !== null && $dateRange['to'] !== null) {
            $fromStr = $dateRange['from']->toDateTimeString();
            $effectiveTo = $dateRange['to']->lessThan(Carbon::now())
                ? $dateRange['to']->toDateTimeString()
                : $nowStr;

            if ($isSqlite) {
                return [
                    "COALESCE(SUM(MAX(0, CAST(strftime('%s', MIN(COALESCE({$alias}.ended_at, ?), ?)) AS INTEGER) - CAST(strftime('%s', MAX({$alias}.started_at, ?)) AS INTEGER))), 0)",
                    [$nowStr, $effectiveTo, $fromStr],
                ];
            }

            return [
                "COALESCE(SUM(GREATEST(0, TIMESTAMPDIFF(SECOND, GREATEST({$alias}.started_at, ?), LEAST(COALESCE({$alias}.ended_at, ?), ?)))), 0)",
                [$fromStr, $nowStr, $effectiveTo],
            ];
        }

        if ($isSqlite) {
            return [
                "COALESCE(SUM(CASE WHEN {$alias}.ended_at IS NOT NULL THEN COALESCE({$alias}.duration_seconds, 0) ELSE MAX(0, CAST(strftime('%s', ?) AS INTEGER) - CAST(strftime('%s', {$alias}.started_at) AS INTEGER)) END), 0)",
                [$nowStr],
            ];
        }

        return [
            "COALESCE(SUM(CASE WHEN {$alias}.ended_at IS NOT NULL THEN COALESCE({$alias}.duration_seconds, 0) ELSE GREATEST(0, TIMESTAMPDIFF(SECOND, {$alias}.started_at, ?)) END), 0)",
            [$nowStr],
        ];
    }

    /**
     * @param  array<string, mixed>  $dateRange
     * @return array{0: string, 1: list<string>}
     */
    private function onlineLogOverlapWhereSql(string $alias, array $dateRange): array
    {
        if ($dateRange['from'] === null || $dateRange['to'] === null) {
            return ['', []];
        }

        $nowStr = Carbon::now()->toDateTimeString();
        $fromStr = $dateRange['from']->toDateTimeString();
        $effectiveTo = $dateRange['to']->lessThan(Carbon::now())
            ? $dateRange['to']->toDateTimeString()
            : $nowStr;

        return [
            " AND {$alias}.started_at <= ? AND COALESCE({$alias}.ended_at, ?) >= ?",
            [$effectiveTo, $nowStr, $fromStr],
        ];
    }

    /**
     * @param  \Illuminate\Database\Query\Builder|Builder  $query
     * @param  array<string, mixed>  $dateRange
     */
    private function applyOnlineLogOverlapWhere($query, string $alias, array $dateRange): void
    {
        if ($dateRange['from'] === null || $dateRange['to'] === null) {
            return;
        }

        $nowStr = Carbon::now()->toDateTimeString();
        $fromStr = $dateRange['from']->toDateTimeString();
        $effectiveTo = $dateRange['to']->lessThan(Carbon::now())
            ? $dateRange['to']->toDateTimeString()
            : $nowStr;

        $query->where("{$alias}.started_at", '<=', $effectiveTo)
            ->whereRaw("COALESCE({$alias}.ended_at, ?) >= ?", [$nowStr, $fromStr]);
    }

    /**
     * @param  array<string, mixed>  $dateRange
     * @return array{0: string, 1: list<string>}
     */
    private function timestampRangeSql(string $columnExpr, array $dateRange): array
    {
        if ($dateRange['from'] === null || $dateRange['to'] === null) {
            return ['', []];
        }

        return [
            " AND {$columnExpr} BETWEEN ? AND ?",
            [$dateRange['from']->toDateTimeString(), $dateRange['to']->toDateTimeString()],
        ];
    }

    /**
     * @param  \Illuminate\Database\Query\Builder|Builder  $query
     * @param  array<string, mixed>  $dateRange
     */
    private function applyTimestampRange($query, string $columnExpr, array $dateRange): void
    {
        if ($dateRange['from'] === null || $dateRange['to'] === null) {
            return;
        }

        $query->whereRaw("{$columnExpr} BETWEEN ? AND ?", [
            $dateRange['from']->toDateTimeString(),
            $dateRange['to']->toDateTimeString(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $dateRange
     * @return array{0: string, 1: list<string>}
     */
    private function bookingRangeSql(string $bookingAlias, string $slotAlias, array $dateRange): array
    {
        if ($dateRange['from'] === null || $dateRange['to'] === null) {
            return ['', []];
        }

        $dateExpr = $this->isSqlite()
            ? "COALESCE({$bookingAlias}.started_at, {$slotAlias}.date || ' ' || {$slotAlias}.start_time, {$bookingAlias}.created_at)"
            : "COALESCE({$bookingAlias}.started_at, CONCAT({$slotAlias}.date, ' ', {$slotAlias}.start_time), {$bookingAlias}.created_at)";

        return [
            " AND {$dateExpr} BETWEEN ? AND ?",
            [$dateRange['from']->toDateTimeString(), $dateRange['to']->toDateTimeString()],
        ];
    }

    /**
     * @param  \Illuminate\Database\Query\Builder|Builder  $query
     * @param  array<string, mixed>  $dateRange
     */
    private function applyBookingRange($query, array $dateRange): void
    {
        if ($dateRange['from'] === null || $dateRange['to'] === null) {
            return;
        }

        $dateExpr = $this->isSqlite()
            ? "COALESCE(slot_bookings.started_at, teacher_slots.date || ' ' || teacher_slots.start_time, slot_bookings.created_at)"
            : "COALESCE(slot_bookings.started_at, CONCAT(teacher_slots.date, ' ', teacher_slots.start_time), slot_bookings.created_at)";

        $query->whereRaw("{$dateExpr} BETWEEN ? AND ?", [
            $dateRange['from']->toDateTimeString(),
            $dateRange['to']->toDateTimeString(),
        ]);
    }

    /**
     * @return array{id: int, name: string, photo_url: ?string, is_online: bool, gender: string, gender_label: string}
     */
    private function buildTeacherHeader(Teacher $teacher): array
    {
        $teacher->loadMissing(['user:id,name', 'application:id,full_name,gender,origin_country,profile_photo_path']);
        $application = $teacher->application;
        $name = trim((string) (optional($teacher->user)->name ?? optional($application)->full_name ?? ''));
        if ($name === '') {
            $name = 'معلم #'.$teacher->id;
        }
        [$gender, $genderLabel] = $this->normalizeGender(optional($application)->gender);

        return [
            'id' => (int) $teacher->id,
            'name' => $name,
            'photo_url' => TeacherPhotoResolver::resolve($teacher, $name, true, $application),
            'is_online' => (bool) $teacher->is_online,
            'gender' => $gender,
            'gender_label' => $genderLabel,
        ];
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function normalizeGender(?string $rawGender): array
    {
        $normalized = mb_strtolower(trim((string) $rawGender), 'UTF-8');
        $normalized = (string) preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $normalized);
        $normalized = str_replace(['أ', 'إ', 'آ', 'ة', 'ى'], ['ا', 'ا', 'ا', 'ه', 'ي'], $normalized);

        if (in_array($normalized, ['male', 'm', 'boy', 'man', 'ذكر', 'رجل'], true)) {
            return ['male', 'ذكر'];
        }

        if (in_array($normalized, ['female', 'f', 'girl', 'woman', 'انثي', 'انثه', 'امراه', 'سيده'], true)) {
            return ['female', 'أنثى'];
        }

        return ['unknown', 'غير محدد'];
    }

    private function normalizeWhatsAppDigits(string $rawPhone, ?string $originCountry): ?string
    {
        $digits = (string) preg_replace('/\D+/', '', $rawPhone);
        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        $country = strtoupper(trim((string) $originCountry));
        if (strlen($digits) === 11 && str_starts_with($digits, '01')) {
            return '20'.substr($digits, 1);
        }
        if (strlen($digits) === 10 && str_starts_with($digits, '05') && $country === 'SA') {
            return '966'.substr($digits, 1);
        }

        return $digits;
    }

    private function resolveRateableLabel(string $rateableType): string
    {
        return match ($rateableType) {
            CallSession::class, 'App\\Models\\CallSession', 'CallSession' => 'مكالمة خاصة',
            SlotBooking::class, 'App\\Models\\SlotBooking', 'SlotBooking' => 'جلسة محجوزة',
            Session_student::class, 'App\\Models\\Session_student', 'Session_student',
            RecitationSession::class, 'App\\Models\\RecitationSession', 'RecitationSession' => 'جلسة مقرأة',
            default => 'تقييم عام',
        };
    }

    private function resolveActivityStatusLabel(string $status): string
    {
        return match (strtolower(trim($status))) {
            'ended', 'completed' => 'مكتملة',
            'ongoing', 'live' => 'جارية الآن',
            'scheduled', 'initiated' => 'مجدولة',
            'cancelled' => 'ملغاة',
            'missed' => 'فائتة',
            'rejected' => 'مرفوضة',
            default => $status,
        };
    }

    private function resolveRecordingType(string $url): string
    {
        $path = strtolower((string) parse_url($url, PHP_URL_PATH));
        if (str_ends_with($path, '.m3u8')) {
            return 'hls';
        }
        if (preg_match('/\.(mp3|wav|aac|m4a|oga|ogg)$/', $path) === 1) {
            return 'audio';
        }

        return 'video';
    }

    private function parseDate(mixed $raw, bool $startOfDay): ?Carbon
    {
        if (! is_string($raw)) {
            return null;
        }
        $trimmed = trim($raw);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed) !== 1) {
            return null;
        }

        try {
            $carbon = Carbon::createFromFormat('Y-m-d', $trimmed);

            return $startOfDay ? $carbon->startOfDay() : $carbon->endOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    private function isSqlite(): bool
    {
        return DB::connection()->getDriverName() === 'sqlite';
    }
}
