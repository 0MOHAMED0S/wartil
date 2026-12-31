<?php

namespace App\Services\Admin;

use App\Models\CallSession;
use App\Models\Order;
use App\Models\Rating;
use App\Models\RecitationSession;
use App\Models\Session_student;
use App\Models\SlotBooking;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Models\UserPackage;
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

class StudentPerformanceService
{
    public const VALID_PERIODS = ['today', 'week', 'month', 'all', 'custom'];

    public const ALLOWED_PER_PAGE = [15, 30, 50];

    public const VALID_SORTS = [
        'learning_hours',
        'total_sessions',
        'calls_count',
        'bookings_count',
        'maqra_count',
        'ratings_given_count',
        'remaining_minutes',
        'joined_at',
    ];

    private const MALE_VALUES = ['male', 'm', 'boy', 'man', 'ذكر', 'رجل'];

    private const FEMALE_VALUES = ['female', 'f', 'girl', 'woman', 'أنثى', 'انثى', 'أنثي', 'انثي', 'امرأة', 'امراة'];

    private const ARAB_COUNTRY_CODES = [
        'SA', 'AE', 'KW', 'QA', 'BH', 'OM',
        'JO', 'LB', 'SY', 'IQ', 'YE', 'SD',
        'LY', 'TN', 'DZ', 'MA', 'MR', 'SO',
        'DJ', 'KM', 'PS',
    ];

    private const ARAB_CURRENCIES = [
        'SAR', 'AED', 'QAR', 'KWD', 'JOD', 'OMR', 'BHD',
        'LYD', 'DZD', 'MAD', 'TND', 'SDG', 'IQD', 'SYP',
        'YER', 'LBP', 'MRU', 'SOS', 'DJF', 'KMF',
    ];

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
     * Resolve active time period filter into concrete Carbon bounds and Arabic label.
     *
     * @return array{period: string, date_from: ?string, date_to: ?string, from: ?Carbon, to: ?Carbon, label: string}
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
     *     region: string,
     *     subscription_status: string,
     *     search: string,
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

        $region = strtolower(trim((string) $request->query('region', 'all')));
        if (! in_array($region, ['all', 'egyptian', 'arab', 'other'], true)) {
            $region = 'all';
        }

        $subscriptionStatus = strtolower(trim((string) $request->query('subscription_status', 'all')));
        if (! in_array($subscriptionStatus, ['all', 'active', 'inactive'], true)) {
            $subscriptionStatus = 'all';
        }

        $sortBy = strtolower(trim((string) $request->query('sort_by', 'learning_hours')));
        if (! in_array($sortBy, self::VALID_SORTS, true)) {
            $sortBy = 'learning_hours';
        }

        $sortDir = strtolower(trim((string) $request->query('sort_dir', 'desc')));
        if (! in_array($sortDir, ['asc', 'desc'], true)) {
            $sortDir = 'desc';
        }

        $rawPerPage = (int) $request->query('per_page', 15);
        $perPage = in_array($rawPerPage, self::ALLOWED_PER_PAGE, true) ? $rawPerPage : 15;

        return [
            'gender' => $gender,
            'region' => $region,
            'subscription_status' => $subscriptionStatus,
            'search' => trim((string) $request->query('search', '')),
            'sort_by' => $sortBy,
            'sort_dir' => $sortDir,
            'per_page' => $perPage,
        ];
    }

    /**
     * Build the base Student (User role='student') query scoped by supervisor DataScope + filters.
     *
     * @param  array<string, mixed>  $filters
     */
    public function buildBaseStudentQuery(
        User $actor,
        array $filters,
        bool $includeGender = true,
        bool $hideContact = false
    ): Builder {
        $query = User::query()->where('users.role', 'student');
        $this->dataScope->scopeStudents($query, $actor, 'view');

        if ($includeGender && in_array($filters['gender'] ?? 'all', ['male', 'female'], true)) {
            $values = $filters['gender'] === 'male' ? self::MALE_VALUES : self::FEMALE_VALUES;
            $placeholders = implode(', ', array_fill(0, count($values), '?'));
            $query->whereHas('student', function (Builder $sq) use ($placeholders, $values) {
                $sq->whereRaw("LOWER(TRIM(COALESCE(gender, ''))) IN ({$placeholders})", $values);
            });
        }

        $region = $filters['region'] ?? 'all';
        if (in_array($region, ['egyptian', 'arab', 'other'], true) && Schema::hasTable('countries')) {
            $this->applyRegionFilter($query, $region);
        }

        $subStatus = $filters['subscription_status'] ?? 'all';
        if (in_array($subStatus, ['active', 'inactive'], true) && Schema::hasTable('user_packages')) {
            $nowStr = Carbon::now()->toDateTimeString();
            $existsClosure = function ($sub) use ($nowStr) {
                $sub->selectRaw('1')
                    ->from('user_packages')
                    ->whereColumn('user_packages.user_id', 'users.id')
                    ->whereIn('user_packages.status', ['active', 'Active'])
                    ->where('user_packages.remaining_minutes', '>', 0)
                    ->where(function ($exp) use ($nowStr) {
                        $exp->whereNull('user_packages.expires_at')
                            ->orWhere('user_packages.expires_at', '>', $nowStr);
                    });
            };

            if ($subStatus === 'active') {
                $query->whereExists($existsClosure);
            } else {
                $query->whereNotExists($existsClosure);
            }
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $like = '%'.mb_strtolower($search, 'UTF-8').'%';
            $query->where(function (Builder $sq) use ($like, $hideContact) {
                $sq->whereRaw('LOWER(users.name) LIKE ?', [$like]);
                if (! $hideContact) {
                    $sq->orWhereRaw('LOWER(COALESCE(users.email, \'\')) LIKE ?', [$like])
                        ->orWhereHas('student', function (Builder $stq) use ($like) {
                            $stq->whereRaw("LOWER(COALESCE(phone, '')) LIKE ?", [$like]);
                        });
                }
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
        $baseIdsQuery = $this->buildBaseStudentQuery($actor, $filters, false, $hideContact)->select('users.id');

        $malePlaceholders = implode(', ', array_fill(0, count(self::MALE_VALUES), '?'));
        $femalePlaceholders = implode(', ', array_fill(0, count(self::FEMALE_VALUES), '?'));

        $row = DB::table('users')
            ->leftJoin('students', function ($join) {
                $join->on('students.user_id', '=', 'users.id');
                if (Schema::hasColumn('students', 'deleted_at')) {
                    $join->whereNull('students.deleted_at');
                }
            })
            ->whereIn('users.id', $baseIdsQuery)
            ->selectRaw(
                'COUNT(*) as total_count, '
                ."SUM(CASE WHEN LOWER(TRIM(COALESCE(students.gender, ''))) IN ({$malePlaceholders}) THEN 1 ELSE 0 END) as male_count, "
                ."SUM(CASE WHEN LOWER(TRIM(COALESCE(students.gender, ''))) IN ({$femalePlaceholders}) THEN 1 ELSE 0 END) as female_count",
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
     * Compute dynamic top KPI summary strip for all students matching current filters & date range (O(1) SQL).
     *
     * @param  array<string, mixed>  $filters
     * @param  array<string, mixed>  $dateRange
     * @return array<string, mixed>
     */
    public function getGlobalKpis(User $actor, array $filters, array $dateRange, bool $hideContact = false): array
    {
        $baseQuery = $this->buildBaseStudentQuery($actor, $filters, true, $hideContact);
        $userIdsSubquery = (clone $baseQuery)->select('users.id');

        $malePlaceholders = implode(', ', array_fill(0, count(self::MALE_VALUES), '?'));
        $femalePlaceholders = implode(', ', array_fill(0, count(self::FEMALE_VALUES), '?'));

        // 1. Students totals by gender
        $studentAgg = DB::table('users')
            ->leftJoin('students', function ($join) {
                $join->on('students.user_id', '=', 'users.id');
                if (Schema::hasColumn('students', 'deleted_at')) {
                    $join->whereNull('students.deleted_at');
                }
            })
            ->whereIn('users.id', clone $userIdsSubquery)
            ->selectRaw(
                'COUNT(*) as total_students, '
                ."SUM(CASE WHEN LOWER(TRIM(COALESCE(students.gender, ''))) IN ({$malePlaceholders}) THEN 1 ELSE 0 END) as male_students, "
                ."SUM(CASE WHEN LOWER(TRIM(COALESCE(students.gender, ''))) IN ({$femalePlaceholders}) THEN 1 ELSE 0 END) as female_students",
                array_merge(self::MALE_VALUES, self::FEMALE_VALUES)
            )
            ->first();

        // 2. Active students in period (at least 1 call, booking, or maqra attendance)
        $activeStudentsInPeriod = 0;
        $activeWhereParts = [];
        $activeBindings = [];
        [$callRangeSql, $callRangeBindings] = $this->timestampRangeSql('COALESCE(cs.started_at, cs.created_at)', $dateRange);
        [$bookRangeSql, $bookRangeBindings] = $this->bookingRangeSql('sb', 'ts', $dateRange);
        [$maqraRangeSql, $maqraRangeBindings] = $this->timestampRangeSql('COALESCE(rs.start_at, rs.created_at)', $dateRange);

        if (Schema::hasTable('call_sessions')) {
            $activeWhereParts[] = "EXISTS (SELECT 1 FROM call_sessions cs WHERE cs.student_id = users.id{$callRangeSql})";
            $activeBindings = array_merge($activeBindings, $callRangeBindings);
        }
        if (Schema::hasTable('slot_bookings') && Schema::hasTable('teacher_slots')) {
            $activeWhereParts[] = "EXISTS (SELECT 1 FROM slot_bookings sb INNER JOIN teacher_slots ts ON ts.id = sb.teacher_slot_id WHERE sb.user_id = users.id AND sb.status != 'cancelled'{$bookRangeSql})";
            $activeBindings = array_merge($activeBindings, $bookRangeBindings);
        }
        if (Schema::hasTable('session_students') && Schema::hasTable('recitation_sessions')) {
            $activeWhereParts[] = "EXISTS (SELECT 1 FROM session_students ss INNER JOIN recitation_sessions rs ON rs.id = ss.recitation_session_id WHERE ss.user_id = users.id{$maqraRangeSql})";
            $activeBindings = array_merge($activeBindings, $maqraRangeBindings);
        }

        if ($activeWhereParts !== []) {
            $activeStudentsInPeriod = (int) DB::table('users')
                ->whereIn('users.id', clone $userIdsSubquery)
                ->whereRaw('('.implode(' OR ', $activeWhereParts).')', $activeBindings)
                ->count();
        }

        // 3. Calls, bookings, maqra counts & learning minutes
        $callsCount = 0;
        $callsMinutes = 0;
        if (Schema::hasTable('call_sessions')) {
            $callQ = DB::table('call_sessions')->whereIn('student_id', clone $userIdsSubquery);
            $this->applyTimestampRange($callQ, 'COALESCE(call_sessions.started_at, call_sessions.created_at)', $dateRange);
            $cAgg = $callQ->selectRaw(
                'COUNT(*) as cnt, '
                ."COALESCE(SUM(CASE WHEN status = 'ended' THEN COALESCE(duration_minutes, 0) ELSE 0 END), 0) as mins"
            )->first();
            $callsCount = (int) ($cAgg->cnt ?? 0);
            $callsMinutes = (int) ($cAgg->mins ?? 0);
        }

        $bookingsCount = 0;
        $bookingsMinutes = 0;
        if (Schema::hasTable('slot_bookings') && Schema::hasTable('teacher_slots')) {
            $bookQ = DB::table('slot_bookings')
                ->join('teacher_slots', 'teacher_slots.id', '=', 'slot_bookings.teacher_slot_id')
                ->whereIn('slot_bookings.user_id', clone $userIdsSubquery)
                ->where('slot_bookings.status', '!=', 'cancelled');
            $this->applyBookingRange($bookQ, $dateRange);
            $bAgg = $bookQ->selectRaw(
                'COUNT(*) as cnt, '
                ."COALESCE(SUM(CASE WHEN slot_bookings.status = 'completed' THEN COALESCE(slot_bookings.actual_duration, slot_bookings.deducted_minutes, 0) ELSE 0 END), 0) as mins"
            )->first();
            $bookingsCount = (int) ($bAgg->cnt ?? 0);
            $bookingsMinutes = (int) ($bAgg->mins ?? 0);
        }

        $maqraCount = 0;
        $maqraMinutes = 0;
        if (Schema::hasTable('session_students') && Schema::hasTable('recitation_sessions')) {
            $maqraQ = DB::table('session_students')
                ->join('recitation_sessions', 'recitation_sessions.id', '=', 'session_students.recitation_session_id')
                ->whereIn('session_students.user_id', clone $userIdsSubquery);
            $this->applyTimestampRange($maqraQ, 'COALESCE(recitation_sessions.start_at, recitation_sessions.created_at)', $dateRange);
            $maqraDurExpr = $this->maqraAttendanceMinutesExpr('session_students', 'recitation_sessions');
            $mAgg = $maqraQ->selectRaw("COUNT(*) as cnt, COALESCE(SUM({$maqraDurExpr}), 0) as mins")->first();
            $maqraCount = (int) ($mAgg->cnt ?? 0);
            $maqraMinutes = (int) round((float) ($mAgg->mins ?? 0));
        }

        // 4. Ratings given in period
        $ratingsGivenCount = 0;
        $avgRatingGiven = 0.0;
        if (Schema::hasTable('ratings')) {
            $rQ = DB::table('ratings')->whereIn('user_id', clone $userIdsSubquery);
            $this->applyTimestampRange($rQ, 'ratings.created_at', $dateRange);
            $rAgg = $rQ->selectRaw('COUNT(*) as cnt, COALESCE(AVG(rating), 0) as avg_r')->first();
            $ratingsGivenCount = (int) ($rAgg->cnt ?? 0);
            $avgRatingGiven = $ratingsGivenCount > 0 ? round((float) $rAgg->avg_r, 1) : 0.0;
        }

        $totalLearningMinutes = $callsMinutes + $bookingsMinutes + $maqraMinutes;

        return [
            'total_students' => (int) ($studentAgg->total_students ?? 0),
            'male_students' => (int) ($studentAgg->male_students ?? 0),
            'female_students' => (int) ($studentAgg->female_students ?? 0),
            'active_students_in_period' => $activeStudentsInPeriod,
            'total_calls' => $callsCount,
            'total_bookings' => $bookingsCount,
            'total_maqra' => $maqraCount,
            'total_sessions' => $callsCount + $bookingsCount + $maqraCount,
            'total_learning_minutes' => $totalLearningMinutes,
            'total_learning_hours' => round($totalLearningMinutes / 60, 1),
            'total_learning_formatted' => $this->formatMinutesShort($totalLearningMinutes),
            'total_ratings_given' => $ratingsGivenCount,
            'overall_avg_rating_given' => $avgRatingGiven,
        ];
    }

    /**
     * Paginate students with SQL-level dynamic metrics & sorting BEFORE paginate() + O(1) batch enrichment (zero N+1).
     *
     * @param  array<string, mixed>  $filters
     * @param  array<string, mixed>  $dateRange
     */
    public function getPaginatedStudents(
        User $actor,
        array $filters,
        array $dateRange,
        bool $hideContact = false,
        bool $hideBalances = false
    ): LengthAwarePaginator {
        $paginator = $this->buildScoredStudentsQuery($actor, $filters, $dateRange, $hideContact)
            ->paginate($filters['per_page'])
            ->withQueryString();

        $transformed = $this->transformStudentsCollection(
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
     *     students: Collection<int, object>,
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
        $rawStudents = $this->buildScoredStudentsQuery($actor, $filters, $dateRange, $hideContact)->get();
        $students = $this->transformStudentsCollection($rawStudents, $dateRange, $hideContact, $hideBalances);

        return [
            'students' => $students,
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
    private function buildScoredStudentsQuery(
        User $actor,
        array $filters,
        array $dateRange,
        bool $hideContact
    ): Builder {
        $query = $this->buildBaseStudentQuery($actor, $filters, true, $hideContact)
            ->select('users.*');

        $this->attachMetricSubqueries($query, $dateRange);

        $sortDir = $filters['sort_dir'] === 'asc' ? 'asc' : 'desc';
        $sortColumnMap = [
            'learning_hours' => 'metric_learning_minutes',
            'total_sessions' => 'metric_total_sessions',
            'calls_count' => 'metric_calls_count',
            'bookings_count' => 'metric_bookings_count',
            'maqra_count' => 'metric_maqra_count',
            'ratings_given_count' => 'metric_ratings_given_count',
            'remaining_minutes' => 'metric_remaining_minutes',
            'joined_at' => 'users.created_at',
        ];
        $orderColumn = $sortColumnMap[$filters['sort_by']] ?? 'metric_learning_minutes';

        $with = ['student'];
        if (Schema::hasTable('countries')) {
            $with[] = 'student.country';
        }
        if (Schema::hasTable('user_packages')) {
            $now = Carbon::now();
            $with['packages'] = function ($pq) use ($now) {
                $pq->whereIn('status', ['active', 'Active'])
                    ->where('remaining_minutes', '>', 0)
                    ->where(function ($exp) use ($now) {
                        $exp->whereNull('expires_at')->orWhere('expires_at', '>', $now);
                    })
                    ->orderByDesc('id');
                if (Schema::hasTable('packages')) {
                    $pq->with('package:id,name');
                }
            };
        }

        return $query
            ->with($with)
            ->orderBy($orderColumn, $sortDir)
            ->orderByDesc('users.id');
    }

    /**
     * Enrich a collection of scored Student User models in O(1) batch queries.
     *
     * @param  Collection<int, User>  $users
     * @param  array<string, mixed>  $dateRange
     * @return Collection<int, object>
     */
    private function transformStudentsCollection(
        Collection $users,
        array $dateRange,
        bool $hideContact,
        bool $hideBalances
    ): Collection {
        $userIds = $users->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
        $teachersCountMap = $this->batchComputeDistinctTeachersCount($userIds, $dateRange);

        $maxLearningMinutes = max(
            1,
            (int) $users->max(fn ($u) => (int) round((float) ($u->metric_learning_minutes ?? 0)))
        );

        return $users->map(function (User $user) use (
            $teachersCountMap,
            $maxLearningMinutes,
            $hideContact,
            $hideBalances
        ) {
            $student = $user->student;
            $country = ($student && $student->relationLoaded('country')) ? $student->country : null;

            [$gender, $genderLabel] = $this->normalizeGender(optional($student)->gender);
            $region = $student ? $this->classifyStudentRegion($student, $country) : 'other';
            $regionLabel = match ($region) {
                'egyptian' => 'مصري',
                'arab' => 'عربي',
                default => 'أخرى',
            };

            $learningMinutes = max(0, (int) round((float) ($user->metric_learning_minutes ?? 0)));
            $callsCount = max(0, (int) ($user->metric_calls_count ?? 0));
            $bookingsCount = max(0, (int) ($user->metric_bookings_count ?? 0));
            $maqraCount = max(0, (int) ($user->metric_maqra_count ?? 0));
            $ratingsGivenCount = max(0, (int) ($user->metric_ratings_given_count ?? 0));
            $avgRatingGiven = $ratingsGivenCount > 0 ? round((float) ($user->metric_avg_rating_given ?? 0), 1) : 0.0;
            $remainingMinutes = max(0, (int) round((float) ($user->metric_remaining_minutes ?? 0)));

            $activePackages = $user->relationLoaded('packages') ? $user->packages : collect();
            $primaryPkg = $activePackages->first(fn (UserPackage $up) => ! $up->isFreeMinutes() && $up->package !== null)
                ?? $activePackages->first();

            $packageName = $primaryPkg ? $primaryPkg->resolveDisplayName() : null;
            $hasActiveSubscription = $remainingMinutes > 0;

            $rawPhoto = optional($student)->getRawOriginal('profile_photo_path');
            $photoUrl = TeacherPhotoResolver::formatUrl(is_string($rawPhoto) ? $rawPhoto : null)
                ?? 'https://ui-avatars.com/api/?name='.urlencode((string) $user->name).'&background=1a4d2e&color=fff&size=128';

            $rawPhone = $hideContact ? null : (optional($student)->phone ?? null);
            $cleanPhone = is_string($rawPhone) && trim($rawPhone) !== '' ? trim($rawPhone) : null;
            $waPhone = $cleanPhone !== null
                ? $this->normalizeWhatsAppDigits($cleanPhone, optional($country)->code)
                : null;

            return (object) [
                'id' => (int) $user->id,
                'student_profile_id' => $student ? (int) $student->id : null,
                'name' => (string) $user->name,
                'email' => $hideContact ? null : (string) $user->email,
                'photo_url' => $photoUrl,
                'gender' => $gender,
                'gender_label' => $genderLabel,
                'country_code' => $country ? (string) ($country->code ?? '') : null,
                'country_name' => $country ? (string) ($country->name ?? '') : 'غير محدد',
                'region' => $region,
                'region_label' => $regionLabel,
                'joined_at' => $user->created_at ? $user->created_at->format('Y-m-d') : '—',

                'phone' => $cleanPhone,
                'whatsapp_url' => $waPhone ? "https://wa.me/{$waPhone}" : null,
                'tel_url' => $cleanPhone ? 'tel:'.preg_replace('/[^\d+]/', '', $cleanPhone) : null,

                'learning_minutes' => $learningMinutes,
                'learning_hours' => round($learningMinutes / 60, 2),
                'learning_formatted' => $this->formatMinutesShort($learningMinutes),
                'learning_progress_pct' => $learningMinutes > 0 ? min(100, (int) round(($learningMinutes / $maxLearningMinutes) * 100)) : 0,

                'calls_count' => $callsCount,
                'bookings_count' => $bookingsCount,
                'maqra_count' => $maqraCount,
                'total_sessions' => $callsCount + $bookingsCount + $maqraCount,

                'teachers_count' => $teachersCountMap[(int) $user->id] ?? 0,

                'ratings_given_count' => $ratingsGivenCount,
                'avg_rating_given' => $avgRatingGiven,

                'has_active_subscription' => $hasActiveSubscription,
                'package_name' => $packageName ?? 'لا يوجد باقة نشطة',
                'remaining_minutes' => $hideBalances ? null : $remainingMinutes,
                'balance_hidden' => $hideBalances,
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

        if (($filters['region'] ?? 'all') === 'egyptian') {
            $parts[] = 'المنطقة: مصريون';
        } elseif (($filters['region'] ?? 'all') === 'arab') {
            $parts[] = 'المنطقة: عرب';
        } elseif (($filters['region'] ?? 'all') === 'other') {
            $parts[] = 'المنطقة: أخرى';
        }

        if (($filters['subscription_status'] ?? 'all') === 'active') {
            $parts[] = 'الاشتراك: نشط';
        } elseif (($filters['subscription_status'] ?? 'all') === 'inactive') {
            $parts[] = 'الاشتراك: غير مشترك / منتهي';
        }

        if (trim((string) ($filters['search'] ?? '')) !== '') {
            $parts[] = 'بحث: '.trim((string) $filters['search']);
        }

        return $parts;
    }

    /**
     * Drill-Down 1: Student's Activities & Recordings (Calls | Bookings | Maqra Attendance).
     *
     * @param  array<string, mixed>  $dateRange
     * @return array<string, mixed>
     */
    public function getStudentActivities(User $studentUser, array $dateRange): array
    {
        $header = $this->buildStudentHeader($studentUser);

        $teacherRelations = [
            'user' => fn ($q) => $q->withTrashed()->select('id', 'name'),
            'application:id,full_name,profile_photo_path',
        ];

        $calls = [];
        if (Schema::hasTable('call_sessions')) {
            $callQ = CallSession::query()
                ->where('student_id', $studentUser->id)
                ->with(['teacher' => fn ($q) => $q->withTrashed()->with($teacherRelations)]);
            $this->applyTimestampRange($callQ, 'COALESCE(call_sessions.started_at, call_sessions.created_at)', $dateRange);

            $calls = $callQ
                ->orderByRaw('COALESCE(started_at, created_at) DESC')
                ->orderByDesc('id')
                ->limit(100)
                ->get()
                ->map(function (CallSession $call) {
                    $dt = $call->started_at ?? $call->created_at;
                    $teacher = $call->teacher;
                    $teacherName = optional($teacher?->user)->name ?? optional($teacher?->application)->full_name ?? 'معلم ورتل';
                    $recUrl = is_string($call->recording_url) && trim($call->recording_url) !== '' ? trim($call->recording_url) : null;

                    return [
                        'id' => (int) $call->id,
                        'teacher_name' => $teacherName,
                        'date' => $dt ? $dt->format('Y-m-d h:i A') : '—',
                        'duration_minutes' => (int) ($call->duration_minutes ?? 0),
                        'status' => (string) ($call->status ?? 'ended'),
                        'status_label' => $this->resolveStatusLabel((string) ($call->status ?? 'ended')),
                        'recording_url' => $recUrl,
                    ];
                })->values()->all();
        }

        $bookings = [];
        if (Schema::hasTable('slot_bookings') && Schema::hasTable('teacher_slots')) {
            $bookQ = SlotBooking::query()
                ->join('teacher_slots', 'teacher_slots.id', '=', 'slot_bookings.teacher_slot_id')
                ->where('slot_bookings.user_id', $studentUser->id)
                ->where('slot_bookings.status', '!=', 'cancelled')
                ->select('slot_bookings.*')
                ->with([
                    'slot:id,teacher_id,date,start_time,end_time',
                    'slot.teacher' => fn ($q) => $q->withTrashed()->with($teacherRelations),
                ]);
            $this->applyBookingRange($bookQ, $dateRange);

            $bookings = $bookQ
                ->orderByDesc('teacher_slots.date')
                ->orderByDesc('teacher_slots.start_time')
                ->orderByDesc('slot_bookings.id')
                ->limit(100)
                ->get()
                ->map(function (SlotBooking $booking) {
                    $slot = $booking->slot;
                    $teacher = $slot?->teacher;
                    $teacherName = optional($teacher?->user)->name ?? optional($teacher?->application)->full_name ?? 'معلم ورتل';
                    $dateStr = $slot && $slot->date
                        ? Carbon::parse($slot->date.' '.($slot->start_time ?? '00:00:00'))->format('Y-m-d h:i A')
                        : ($booking->started_at ? $booking->started_at->format('Y-m-d h:i A') : '—');
                    $duration = $booking->actual_duration !== null
                        ? (int) $booking->actual_duration
                        : ($booking->status === 'completed' ? (int) ($booking->deducted_minutes ?? 0) : 0);
                    $recUrl = is_string($booking->recording_url) && trim($booking->recording_url) !== '' ? trim($booking->recording_url) : null;

                    return [
                        'id' => (int) $booking->id,
                        'teacher_name' => $teacherName,
                        'date' => $dateStr,
                        'duration_minutes' => $duration,
                        'status' => (string) ($booking->status ?? 'scheduled'),
                        'status_label' => $this->resolveStatusLabel((string) ($booking->status ?? 'scheduled')),
                        'recording_url' => $recUrl,
                    ];
                })->values()->all();
        }

        $maqra = [];
        if (Schema::hasTable('session_students') && Schema::hasTable('recitation_sessions')) {
            $maqraQ = Session_student::query()
                ->join('recitation_sessions', 'recitation_sessions.id', '=', 'session_students.recitation_session_id')
                ->where('session_students.user_id', $studentUser->id)
                ->select('session_students.*')
                ->with([
                    'session' => fn ($sq) => $sq->with([
                        'teacher' => fn ($tq) => $tq->withTrashed()->with($teacherRelations),
                    ]),
                ]);
            $this->applyTimestampRange($maqraQ, 'COALESCE(recitation_sessions.start_at, recitation_sessions.created_at)', $dateRange);

            $maqra = $maqraQ
                ->orderByRaw('COALESCE(recitation_sessions.start_at, recitation_sessions.created_at) DESC')
                ->orderByDesc('session_students.id')
                ->limit(100)
                ->get()
                ->map(function (Session_student $att) {
                    $session = $att->session;
                    $teacher = $session?->teacher;
                    $teacherName = optional($teacher?->user)->name ?? optional($teacher?->application)->full_name ?? 'معلم ورتل';
                    $dt = $session?->start_at ?? $att->joined_at ?? $session?->created_at;

                    $duration = ($att->joined_at && $att->left_at)
                        ? (int) round(max(0, $att->joined_at->diffInSeconds($att->left_at, false)) / 60)
                        : ($session && $session->status === 'ended' ? (int) ($session->duration_minutes ?? 0) : 0);

                    $recUrl = is_string($session?->recording_url) && trim((string) $session->recording_url) !== ''
                        ? trim((string) $session->recording_url)
                        : null;

                    $attendanceLabel = $att->joined_at
                        ? ($att->left_at ? 'حضر وغادر' : 'حضر الجلسة')
                        : 'مسجل';

                    return [
                        'id' => (int) ($session?->id ?? $att->id),
                        'title' => trim((string) ($session?->title ?? '')) !== '' ? trim((string) $session->title) : 'جلسة مقرأة',
                        'teacher_name' => $teacherName,
                        'date' => $dt ? $dt->format('Y-m-d h:i A') : '—',
                        'duration_minutes' => $duration,
                        'status' => (string) ($session?->status ?? 'ended'),
                        'status_label' => $attendanceLabel,
                        'recording_url' => $recUrl,
                    ];
                })->values()->all();
        }

        return [
            'student' => $header,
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
     * Drill-Down 2: Ratings GIVEN by this student to teachers in period.
     *
     * @param  array<string, mixed>  $dateRange
     * @return array<string, mixed>
     */
    public function getStudentRatings(User $studentUser, array $dateRange): array
    {
        $header = $this->buildStudentHeader($studentUser);

        $distribution = [];
        for ($star = 5; $star >= 1; $star--) {
            $distribution[$star] = ['stars' => $star, 'count' => 0, 'percent' => 0];
        }

        if (! Schema::hasTable('ratings')) {
            return [
                'student' => $header,
                'period_label' => $dateRange['label'],
                'average' => 0.0,
                'total' => 0,
                'distribution' => array_values($distribution),
                'reviews' => [],
            ];
        }

        $query = Rating::query()->where('user_id', $studentUser->id);
        $this->applyTimestampRange($query, 'ratings.created_at', $dateRange);

        $ratings = $query->orderByDesc('created_at')->orderByDesc('id')->limit(100)->get();

        $teacherIds = $ratings->pluck('teacher_id')->filter()->unique()->values()->all();
        $teachersMap = $teacherIds !== []
            ? Teacher::withTrashed()
                ->whereIn('id', $teacherIds)
                ->with([
                    'user' => fn ($q) => $q->withTrashed()->select('id', 'name'),
                    'application:id,full_name',
                ])
                ->get()
                ->keyBy('id')
            : collect();

        $aggQuery = DB::table('ratings')->where('user_id', $studentUser->id);
        $this->applyTimestampRange($aggQuery, 'ratings.created_at', $dateRange);
        $starRows = $aggQuery->selectRaw('rating, COUNT(*) as cnt')->groupBy('rating')->get();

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

        $reviews = $ratings->map(function (Rating $r) use ($teachersMap) {
            $teacher = $teachersMap->get($r->teacher_id);
            $teacherName = optional($teacher?->user)->name ?? optional($teacher?->application)->full_name ?? 'معلم ورتل';

            return [
                'id' => (int) $r->id,
                'teacher_name' => $teacherName,
                'rating' => (int) $r->rating,
                'comment' => trim((string) ($r->comment ?? '')) !== '' ? trim((string) $r->comment) : null,
                'session_type_label' => $this->resolveRateableLabel((string) ($r->rateable_type ?? '')),
                'date' => $r->created_at ? $r->created_at->format('Y-m-d h:i A') : '—',
            ];
        })->values()->all();

        return [
            'student' => $header,
            'period_label' => $dateRange['label'],
            'average' => $total > 0 ? round($weightedSum / $total, 1) : 0.0,
            'total' => $total,
            'distribution' => array_values($distribution),
            'reviews' => $reviews,
        ];
    }

    /**
     * Drill-Down 3: Distinct teachers this student learned with in the period.
     *
     * @param  array<string, mixed>  $dateRange
     * @return array<string, mixed>
     */
    public function getStudentTeachers(User $studentUser, array $dateRange): array
    {
        $header = $this->buildStudentHeader($studentUser);

        /** @var array<int, array{calls: int, bookings: int, maqra: int, minutes: int, last_at: ?string}> $byTeacher */
        $byTeacher = [];

        $record = function (int $teacherId, string $bucket, int $minutes, ?string $ts) use (&$byTeacher): void {
            if ($teacherId <= 0) {
                return;
            }
            if (! isset($byTeacher[$teacherId])) {
                $byTeacher[$teacherId] = ['calls' => 0, 'bookings' => 0, 'maqra' => 0, 'minutes' => 0, 'last_at' => null];
            }
            $byTeacher[$teacherId][$bucket]++;
            $byTeacher[$teacherId]['minutes'] += max(0, $minutes);
            if ($ts !== null && ($byTeacher[$teacherId]['last_at'] === null || $ts > $byTeacher[$teacherId]['last_at'])) {
                $byTeacher[$teacherId]['last_at'] = $ts;
            }
        };

        if (Schema::hasTable('call_sessions')) {
            $q = DB::table('call_sessions')->where('student_id', $studentUser->id);
            $this->applyTimestampRange($q, 'COALESCE(call_sessions.started_at, call_sessions.created_at)', $dateRange);
            foreach ($q->get(['teacher_id', 'status', 'duration_minutes', 'started_at', 'created_at']) as $row) {
                $mins = $row->status === 'ended' ? (int) ($row->duration_minutes ?? 0) : 0;
                $record((int) $row->teacher_id, 'calls', $mins, (string) ($row->started_at ?? $row->created_at ?? ''));
            }
        }

        if (Schema::hasTable('slot_bookings') && Schema::hasTable('teacher_slots')) {
            $q = DB::table('slot_bookings')
                ->join('teacher_slots', 'teacher_slots.id', '=', 'slot_bookings.teacher_slot_id')
                ->where('slot_bookings.user_id', $studentUser->id)
                ->where('slot_bookings.status', '!=', 'cancelled');
            $this->applyBookingRange($q, $dateRange);
            foreach ($q->get(['teacher_slots.teacher_id', 'slot_bookings.status', 'slot_bookings.actual_duration', 'slot_bookings.deducted_minutes', 'teacher_slots.date', 'teacher_slots.start_time']) as $row) {
                $mins = $row->status === 'completed'
                    ? (int) ($row->actual_duration ?? $row->deducted_minutes ?? 0)
                    : 0;
                $ts = $row->date ? trim($row->date.' '.($row->start_time ?? '00:00:00')) : null;
                $record((int) $row->teacher_id, 'bookings', $mins, $ts);
            }
        }

        if (Schema::hasTable('session_students') && Schema::hasTable('recitation_sessions')) {
            $q = DB::table('session_students')
                ->join('recitation_sessions', 'recitation_sessions.id', '=', 'session_students.recitation_session_id')
                ->where('session_students.user_id', $studentUser->id);
            $this->applyTimestampRange($q, 'COALESCE(recitation_sessions.start_at, recitation_sessions.created_at)', $dateRange);
            foreach ($q->get(['recitation_sessions.teacher_id', 'recitation_sessions.status', 'recitation_sessions.duration_minutes', 'recitation_sessions.start_at', 'recitation_sessions.created_at', 'session_students.joined_at', 'session_students.left_at']) as $row) {
                $mins = 0;
                if ($row->joined_at && $row->left_at) {
                    $mins = (int) round(max(0, Carbon::parse($row->joined_at)->diffInSeconds(Carbon::parse($row->left_at), false)) / 60);
                } elseif ($row->status === 'ended') {
                    $mins = (int) ($row->duration_minutes ?? 0);
                }
                $record((int) $row->teacher_id, 'maqra', $mins, (string) ($row->start_at ?? $row->created_at ?? ''));
            }
        }

        $teacherIds = array_keys($byTeacher);
        $teachersMap = $teacherIds !== []
            ? Teacher::withTrashed()
                ->whereIn('id', $teacherIds)
                ->with([
                    'user' => fn ($q) => $q->withTrashed()->select('id', 'name'),
                    'application:id,full_name,profile_photo_path',
                ])
                ->get()
                ->keyBy('id')
            : collect();

        $list = [];
        foreach ($byTeacher as $tid => $agg) {
            /** @var Teacher|null $teacher */
            $teacher = $teachersMap->get($tid);
            $name = optional($teacher?->user)->name ?? optional($teacher?->application)->full_name ?? "معلم #{$tid}";
            $photoUrl = TeacherPhotoResolver::resolve($teacher, $name, true, $teacher?->application);

            $list[] = [
                'teacher_id' => (int) $tid,
                'name' => $name,
                'photo_url' => $photoUrl,
                'is_online' => (bool) optional($teacher)->is_online,
                'calls_count' => $agg['calls'],
                'bookings_count' => $agg['bookings'],
                'maqra_count' => $agg['maqra'],
                'total_sessions' => $agg['calls'] + $agg['bookings'] + $agg['maqra'],
                'total_minutes' => $agg['minutes'],
                'last_session_at' => $agg['last_at'] ? Carbon::parse($agg['last_at'])->format('Y-m-d') : '—',
            ];
        }

        usort($list, fn ($a, $b) => $b['total_sessions'] <=> $a['total_sessions']);

        return [
            'student' => $header,
            'period_label' => $dateRange['label'],
            'total_teachers' => count($list),
            'teachers' => $list,
        ];
    }

    /**
     * Drill-Down 4: Student Subscriptions, Remaining Minutes, and Period Payments/Orders.
     *
     * @param  array<string, mixed>  $dateRange
     * @return array<string, mixed>
     */
    public function getStudentSubscriptions(User $studentUser, array $dateRange, bool $hideBalances = false): array
    {
        $header = $this->buildStudentHeader($studentUser);

        if ($hideBalances) {
            return [
                'student' => $header,
                'period_label' => $dateRange['label'],
                'hidden' => true,
                'summary' => null,
                'packages' => [],
                'orders' => [],
            ];
        }

        $now = Carbon::now();
        $remainingMinutes = 0;
        $activeCount = 0;
        $primaryPackageName = 'لا يوجد باقة نشطة';
        $packagesList = [];

        if (Schema::hasTable('user_packages')) {
            $pkgQ = UserPackage::query()->where('user_id', $studentUser->id)->orderByDesc('id');
            if (Schema::hasTable('packages')) {
                $pkgQ->with('package:id,name,base_minutes,bonus_minutes');
            }
            $allPackages = $pkgQ->limit(50)->get();

            foreach ($allPackages as $up) {
                $isActive = $up->isCurrentlyActive($now) && (float) $up->remaining_minutes > 0;
                if ($isActive) {
                    $activeCount++;
                    $remainingMinutes += (int) round((float) $up->remaining_minutes);
                    if ($primaryPackageName === 'لا يوجد باقة نشطة' || (! $up->isFreeMinutes() && $up->package !== null)) {
                        $primaryPackageName = $up->resolveDisplayName();
                    }
                }

                $packagesList[] = [
                    'id' => (int) $up->id,
                    'name' => $up->resolveDisplayName(),
                    'remaining_minutes' => UserPackage::normalizeNumber($up->remaining_minutes),
                    'status' => $isActive ? 'active' : strtolower((string) ($up->status ?? 'expired')),
                    'status_label' => $isActive ? 'نشطة' : ($up->status === 'exhausted' ? 'مستنفدة' : 'منتهية'),
                    'is_gift' => (bool) ($up->is_gift ?? false) || $up->isFreeMinutes(),
                    'expires_at' => $up->expires_at ? Carbon::parse($up->expires_at)->format('Y-m-d') : 'بلا انتهاء',
                    'created_at' => $up->created_at ? $up->created_at->format('Y-m-d') : '—',
                ];
            }
        }

        $periodPaidAmount = 0.0;
        $ordersCount = 0;
        $ordersList = [];

        if (Schema::hasTable('orders')) {
            $paidAggQ = DB::table('orders')
                ->where('user_id', $studentUser->id)
                ->where('status', 'paid');
            $this->applyTimestampRange($paidAggQ, 'orders.created_at', $dateRange);
            $periodPaidAmount = round((float) $paidAggQ->sum('amount'), 2);
            $ordersCount = (int) $paidAggQ->count();

            $ordQ = Order::query()->where('user_id', $studentUser->id)->orderByDesc('created_at')->limit(30);
            if (Schema::hasTable('packages')) {
                $ordQ->with('package:id,name');
            }
            $this->applyTimestampRange($ordQ, 'orders.created_at', $dateRange);

            foreach ($ordQ->get() as $ord) {
                $ordersList[] = [
                    'id' => (int) $ord->id,
                    'package_name' => optional($ord->package)->name ?? ($ord->is_gift ? 'بطاقة هدية' : 'باقة دقائق'),
                    'amount' => round((float) $ord->amount, 2),
                    'currency' => (string) ($ord->currency ?: 'EGP'),
                    'status' => (string) $ord->status,
                    'status_label' => match (strtolower((string) $ord->status)) {
                        'paid' => 'مدفوع',
                        'pending' => 'قيد الانتظار',
                        'failed' => 'فشل',
                        default => (string) $ord->status,
                    },
                    'date' => $ord->created_at ? $ord->created_at->format('Y-m-d h:i A') : '—',
                ];
            }
        }

        return [
            'student' => $header,
            'period_label' => $dateRange['label'],
            'hidden' => false,
            'summary' => [
                'remaining_minutes' => $remainingMinutes,
                'active_packages_count' => $activeCount,
                'primary_package_name' => $primaryPackageName,
                'period_paid_amount' => $periodPaidAmount,
                'total_orders_in_period' => $ordersCount,
            ],
            'packages' => $packagesList,
            'orders' => $ordersList,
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
     * Attach correlated scalar subqueries for SQL-level sorting BEFORE paginate() (zero duplicates).
     *
     * @param  array<string, mixed>  $dateRange
     */
    private function attachMetricSubqueries(Builder $query, array $dateRange): void
    {
        // 1. Calls count & ended minutes
        [$callWhereSql, $callWhereBindings] = $this->timestampRangeSql('COALESCE(cs.started_at, cs.created_at)', $dateRange);
        if (Schema::hasTable('call_sessions')) {
            $query->selectRaw(
                "(SELECT COUNT(*) FROM call_sessions cs WHERE cs.student_id = users.id{$callWhereSql}) as metric_calls_count",
                $callWhereBindings
            );
            $callCountExpr = "(SELECT COUNT(*) FROM call_sessions cs WHERE cs.student_id = users.id{$callWhereSql})";
            $callMinsExpr = "(SELECT COALESCE(SUM(CASE WHEN cs.status = 'ended' THEN COALESCE(cs.duration_minutes, 0) ELSE 0 END), 0) FROM call_sessions cs WHERE cs.student_id = users.id{$callWhereSql})";
        } else {
            $query->selectRaw('0 as metric_calls_count');
            $callCountExpr = '0';
            $callMinsExpr = '0';
            $callWhereBindings = [];
        }

        // 2. Bookings count & completed minutes
        [$bookWhereSql, $bookWhereBindings] = $this->bookingRangeSql('sb', 'ts', $dateRange);
        if (Schema::hasTable('slot_bookings') && Schema::hasTable('teacher_slots')) {
            $query->selectRaw(
                "(SELECT COUNT(*) FROM slot_bookings sb INNER JOIN teacher_slots ts ON ts.id = sb.teacher_slot_id WHERE sb.user_id = users.id AND sb.status != 'cancelled'{$bookWhereSql}) as metric_bookings_count",
                $bookWhereBindings
            );
            $bookCountExpr = "(SELECT COUNT(*) FROM slot_bookings sb INNER JOIN teacher_slots ts ON ts.id = sb.teacher_slot_id WHERE sb.user_id = users.id AND sb.status != 'cancelled'{$bookWhereSql})";
            $bookMinsExpr = "(SELECT COALESCE(SUM(CASE WHEN sb.status = 'completed' THEN COALESCE(sb.actual_duration, sb.deducted_minutes, 0) ELSE 0 END), 0) FROM slot_bookings sb INNER JOIN teacher_slots ts ON ts.id = sb.teacher_slot_id WHERE sb.user_id = users.id AND sb.status != 'cancelled'{$bookWhereSql})";
        } else {
            $query->selectRaw('0 as metric_bookings_count');
            $bookCountExpr = '0';
            $bookMinsExpr = '0';
            $bookWhereBindings = [];
        }

        // 3. Maqra attendance count & minutes
        [$maqraWhereSql, $maqraWhereBindings] = $this->timestampRangeSql('COALESCE(rs.start_at, rs.created_at)', $dateRange);
        if (Schema::hasTable('session_students') && Schema::hasTable('recitation_sessions')) {
            $maqraDurExpr = $this->maqraAttendanceMinutesExpr('ss', 'rs');
            $query->selectRaw(
                "(SELECT COUNT(*) FROM session_students ss INNER JOIN recitation_sessions rs ON rs.id = ss.recitation_session_id WHERE ss.user_id = users.id{$maqraWhereSql}) as metric_maqra_count",
                $maqraWhereBindings
            );
            $maqraCountExpr = "(SELECT COUNT(*) FROM session_students ss INNER JOIN recitation_sessions rs ON rs.id = ss.recitation_session_id WHERE ss.user_id = users.id{$maqraWhereSql})";
            $maqraMinsExpr = "(SELECT COALESCE(SUM({$maqraDurExpr}), 0) FROM session_students ss INNER JOIN recitation_sessions rs ON rs.id = ss.recitation_session_id WHERE ss.user_id = users.id{$maqraWhereSql})";
        } else {
            $query->selectRaw('0 as metric_maqra_count');
            $maqraCountExpr = '0';
            $maqraMinsExpr = '0';
            $maqraWhereBindings = [];
        }

        $combinedBindings = array_merge($callWhereBindings, $bookWhereBindings, $maqraWhereBindings);

        $query->selectRaw("({$callCountExpr} + {$bookCountExpr} + {$maqraCountExpr}) as metric_total_sessions", $combinedBindings);
        $query->selectRaw("({$callMinsExpr} + {$bookMinsExpr} + {$maqraMinsExpr}) as metric_learning_minutes", $combinedBindings);

        // 4. Ratings given count & average
        if (Schema::hasTable('ratings')) {
            [$rateWhereSql, $rateWhereBindings] = $this->timestampRangeSql('rt.created_at', $dateRange);
            $query->selectRaw(
                "(SELECT COUNT(*) FROM ratings rt WHERE rt.user_id = users.id{$rateWhereSql}) as metric_ratings_given_count",
                $rateWhereBindings
            );
            $query->selectRaw(
                "(SELECT COALESCE(AVG(rt.rating), 0) FROM ratings rt WHERE rt.user_id = users.id{$rateWhereSql}) as metric_avg_rating_given",
                $rateWhereBindings
            );
        } else {
            $query->selectRaw('0 as metric_ratings_given_count');
            $query->selectRaw('0 as metric_avg_rating_given');
        }

        // 5. Currently active remaining minutes across user_packages
        if (Schema::hasTable('user_packages')) {
            $nowStr = Carbon::now()->toDateTimeString();
            $query->selectRaw(
                "(SELECT COALESCE(SUM(up.remaining_minutes), 0) FROM user_packages up WHERE up.user_id = users.id AND up.status IN ('active', 'Active') AND up.remaining_minutes > 0 AND (up.expires_at IS NULL OR up.expires_at > ?)) as metric_remaining_minutes",
                [$nowStr]
            );
        } else {
            $query->selectRaw('0 as metric_remaining_minutes');
        }
    }

    /**
     * Batch-compute distinct teachers learned with per student on current page in O(1) SQL queries.
     *
     * @param  list<int>  $userIds
     * @param  array<string, mixed>  $dateRange
     * @return array<int, int>
     */
    private function batchComputeDistinctTeachersCount(array $userIds, array $dateRange): array
    {
        if ($userIds === []) {
            return [];
        }

        /** @var array<int, array<int, true>> $sets */
        $sets = [];
        foreach ($userIds as $uid) {
            $sets[$uid] = [];
        }

        if (Schema::hasTable('call_sessions')) {
            $q = DB::table('call_sessions')->whereIn('student_id', $userIds);
            $this->applyTimestampRange($q, 'COALESCE(call_sessions.started_at, call_sessions.created_at)', $dateRange);
            foreach ($q->distinct()->get(['student_id', 'teacher_id']) as $row) {
                $uid = (int) $row->student_id;
                $tid = (int) $row->teacher_id;
                if ($tid > 0 && isset($sets[$uid])) {
                    $sets[$uid][$tid] = true;
                }
            }
        }

        if (Schema::hasTable('slot_bookings') && Schema::hasTable('teacher_slots')) {
            $q = DB::table('slot_bookings')
                ->join('teacher_slots', 'teacher_slots.id', '=', 'slot_bookings.teacher_slot_id')
                ->whereIn('slot_bookings.user_id', $userIds)
                ->where('slot_bookings.status', '!=', 'cancelled');
            $this->applyBookingRange($q, $dateRange);
            foreach ($q->distinct()->get(['slot_bookings.user_id as user_id', 'teacher_slots.teacher_id as teacher_id']) as $row) {
                $uid = (int) $row->user_id;
                $tid = (int) $row->teacher_id;
                if ($tid > 0 && isset($sets[$uid])) {
                    $sets[$uid][$tid] = true;
                }
            }
        }

        if (Schema::hasTable('session_students') && Schema::hasTable('recitation_sessions')) {
            $q = DB::table('session_students')
                ->join('recitation_sessions', 'recitation_sessions.id', '=', 'session_students.recitation_session_id')
                ->whereIn('session_students.user_id', $userIds);
            $this->applyTimestampRange($q, 'COALESCE(recitation_sessions.start_at, recitation_sessions.created_at)', $dateRange);
            foreach ($q->distinct()->get(['session_students.user_id as user_id', 'recitation_sessions.teacher_id as teacher_id']) as $row) {
                $uid = (int) $row->user_id;
                $tid = (int) $row->teacher_id;
                if ($tid > 0 && isset($sets[$uid])) {
                    $sets[$uid][$tid] = true;
                }
            }
        }

        $counts = [];
        foreach ($sets as $uid => $teacherSet) {
            $counts[$uid] = count($teacherSet);
        }

        return $counts;
    }

    private function applyRegionFilter(Builder $query, string $region): void
    {
        $arabCodes = self::ARAB_COUNTRY_CODES;
        $arabCurrencies = self::ARAB_CURRENCIES;

        $isEgyptCheck = function (Builder $cq) {
            $cq->whereRaw("UPPER(TRIM(COALESCE(code, ''))) = 'EG'")
                ->orWhereRaw("UPPER(TRIM(COALESCE(currency_code, ''))) = 'EGP'")
                ->orWhereRaw("LOWER(TRIM(COALESCE(name, ''))) IN ('مصر', 'egypt')");
        };

        $isArabCheck = function (Builder $cq) use ($arabCodes, $arabCurrencies) {
            $cq->whereIn(DB::raw("UPPER(TRIM(COALESCE(code, '')))"), $arabCodes)
                ->orWhereIn(DB::raw("UPPER(TRIM(COALESCE(currency_code, '')))"), $arabCurrencies);
        };

        if ($region === 'egyptian') {
            $query->whereHas('student.country', $isEgyptCheck);
        } elseif ($region === 'arab') {
            $query->whereHas('student.country', function (Builder $cq) use ($isArabCheck) {
                $cq->whereRaw("UPPER(TRIM(COALESCE(code, ''))) != 'EG'")
                    ->where($isArabCheck);
            });
        } elseif ($region === 'other') {
            $query->whereDoesntHave('student.country', $isEgyptCheck)
                ->whereDoesntHave('student.country', $isArabCheck);
        }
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
     * @return array{id: int, name: string, photo_url: string, gender: string, gender_label: string}
     */
    private function buildStudentHeader(User $studentUser): array
    {
        $studentUser->loadMissing('student');
        $student = $studentUser->student;
        [$gender, $genderLabel] = $this->normalizeGender(optional($student)->gender);
        $rawPhoto = optional($student)->getRawOriginal('profile_photo_path');
        $photoUrl = TeacherPhotoResolver::formatUrl(is_string($rawPhoto) ? $rawPhoto : null)
            ?? 'https://ui-avatars.com/api/?name='.urlencode((string) $studentUser->name).'&background=1a4d2e&color=fff&size=128';

        return [
            'id' => (int) $studentUser->id,
            'name' => (string) $studentUser->name,
            'photo_url' => $photoUrl,
            'gender' => $gender,
            'gender_label' => $genderLabel,
        ];
    }

    private function maqraAttendanceMinutesExpr(string $attAlias, string $sessAlias): string
    {
        if ($this->isSqlite()) {
            return "CASE WHEN {$attAlias}.joined_at IS NOT NULL AND {$attAlias}.left_at IS NOT NULL THEN MAX(0, (CAST(strftime('%s', {$attAlias}.left_at) AS INTEGER) - CAST(strftime('%s', {$attAlias}.joined_at) AS INTEGER)) / 60.0) WHEN {$sessAlias}.status = 'ended' THEN COALESCE({$sessAlias}.duration_minutes, 0) ELSE 0 END";
        }

        return "CASE WHEN {$attAlias}.joined_at IS NOT NULL AND {$attAlias}.left_at IS NOT NULL THEN GREATEST(0, TIMESTAMPDIFF(MINUTE, {$attAlias}.joined_at, {$attAlias}.left_at)) WHEN {$sessAlias}.status = 'ended' THEN COALESCE({$sessAlias}.duration_minutes, 0) ELSE 0 END";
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

    private function normalizeWhatsAppDigits(string $rawPhone, ?string $countryCode): ?string
    {
        $digits = (string) preg_replace('/\D+/', '', $rawPhone);
        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        $country = strtoupper(trim((string) $countryCode));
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

    private function resolveStatusLabel(string $status): string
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
