<?php

namespace App\Services;

use App\Models\Country;
use App\Models\Supervisor;
use App\Models\Teacher;
use App\Models\Teacher_application;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DataScopeService
{
    public function __construct(
        private readonly PermissionService $permissionService
    ) {}

    public function scopeStudents(Builder $query, User $user, string $action = 'view'): Builder
    {
        $ctx = $this->resolveContext($user, 'students', $action);
        if ($ctx === null) {
            return $query;
        }
        if ($ctx['deny_all']) {
            return $query->whereRaw('1 = 0');
        }

        $scope = $ctx['scope'];
        $config = $ctx['config'];

        if ($scope === 'assigned') {
            $studentIds = $this->resolveAssignedIds($ctx['supervisor'], $config, 'student');
            if ($studentIds === []) {
                return $query->whereRaw('1 = 0');
            }

            return $query->whereIn('users.id', $studentIds);
        }

        if ($scope === 'custom' || $scope === 'department') {
            $studentIds = $this->mergeIntArrays($config['student_ids'] ?? [], $config['assigned_student_ids'] ?? []);
            $countryIds = $this->normalizeIntArray($config['country_ids'] ?? []);

            if ($studentIds === [] && $countryIds === []) {
                return $scope === 'custom' ? $query->whereRaw('1 = 0') : $query;
            }

            return $query->where(function (Builder $q) use ($studentIds, $countryIds) {
                if ($studentIds !== []) {
                    $q->whereIn('users.id', $studentIds);
                }
                if ($countryIds !== []) {
                    $q->whereHas('student', fn (Builder $sq) => $sq->withTrashed()->whereIn('country_id', $countryIds));
                }
            });
        }

        return $query;
    }

    public function scopeTeachers(Builder $query, User $user, string $action = 'view'): Builder
    {
        $ctx = $this->resolveContext($user, 'teachers', $action);
        if ($ctx === null) {
            return $query;
        }
        if ($ctx['deny_all']) {
            return $query->whereRaw('1 = 0');
        }

        $scope = $ctx['scope'];
        $config = $ctx['config'];
        $isTeacherProfileModel = $query->getModel() instanceof Teacher;

        if ($scope === 'assigned') {
            $teacherIds = $this->resolveAssignedIds($ctx['supervisor'], $config, 'teacher');
            $appIds = $this->normalizeIntArray($config['assigned_application_ids'] ?? []);

            if ($teacherIds === [] && $appIds === []) {
                return $query->whereRaw('1 = 0');
            }

            if ($isTeacherProfileModel) {
                return $query->where(function (Builder $q) use ($teacherIds, $appIds) {
                    if ($teacherIds !== []) {
                        $q->orWhereIn('teachers.id', $teacherIds);
                    }
                    if ($appIds !== []) {
                        $q->orWhereIn('teachers.teacher_application_id', $appIds);
                    }
                });
            }

            return $query->where(function (Builder $q) use ($teacherIds, $appIds) {
                if ($teacherIds !== []) {
                    $q->orWhereHas('profile', fn (Builder $pq) => $pq->withTrashed()->whereIn('teachers.id', $teacherIds));
                }
                if ($appIds !== []) {
                    $q->orWhereIn('teacher_applications.id', $appIds);
                }
            });
        }

        if ($scope === 'custom' || $scope === 'department') {
            $teacherIds = $this->mergeIntArrays($config['teacher_ids'] ?? [], $config['assigned_teacher_ids'] ?? []);
            $categoryIds = $this->normalizeIntArray($config['teacher_category_ids'] ?? []);
            $trackIds = $this->normalizeIntArray($config['track_ids'] ?? []);
            $countryIds = $this->normalizeIntArray($config['country_ids'] ?? []);

            if ($teacherIds === [] && $categoryIds === [] && $trackIds === [] && $countryIds === []) {
                return $scope === 'custom' ? $query->whereRaw('1 = 0') : $query;
            }

            $countryMatchers = $countryIds !== [] ? $this->resolveCountryMatchers($countryIds) : [];

            if ($isTeacherProfileModel) {
                return $query->where(function (Builder $q) use ($teacherIds, $categoryIds, $trackIds, $countryIds, $countryMatchers) {
                    if ($teacherIds !== []) {
                        $q->whereIn('teachers.id', $teacherIds);
                    }
                    if ($categoryIds !== []) {
                        $q->whereIn('teachers.category_id', $categoryIds);
                    }
                    if ($trackIds !== []) {
                        $q->whereHas('application.tracks', fn (Builder $tq) => $tq->whereIn('tracks.id', $trackIds));
                    }
                    if ($countryIds !== []) {
                        if ($countryMatchers === []) {
                            $q->whereRaw('1 = 0');
                        } else {
                            $q->whereHas('application', fn (Builder $aq) => $aq->whereIn('origin_country', $countryMatchers));
                        }
                    }
                });
            }

            return $query->where(function (Builder $q) use ($teacherIds, $categoryIds, $trackIds, $countryIds, $countryMatchers) {
                if ($teacherIds !== []) {
                    $q->whereHas('profile', fn (Builder $pq) => $pq->withTrashed()->whereIn('teachers.id', $teacherIds));
                }
                if ($categoryIds !== []) {
                    $q->whereHas('profile', fn (Builder $pq) => $pq->withTrashed()->whereIn('teachers.category_id', $categoryIds));
                }
                if ($trackIds !== []) {
                    $q->whereHas('tracks', fn (Builder $tq) => $tq->whereIn('tracks.id', $trackIds));
                }
                if ($countryIds !== []) {
                    if ($countryMatchers === []) {
                        $q->whereRaw('1 = 0');
                    } else {
                        $q->whereIn('origin_country', $countryMatchers);
                    }
                }
            });
        }

        return $query;
    }

    public function scopeSubscriptions(Builder $query, User $user, string $action = 'view'): Builder
    {
        $ctx = $this->resolveContext($user, 'subscriptions', $action);
        if ($ctx === null) {
            return $query;
        }
        if ($ctx['deny_all']) {
            return $query->whereRaw('1 = 0');
        }

        $scope = $ctx['scope'];
        $config = $ctx['config'];

        if ($scope === 'assigned') {
            $studentIds = $this->resolveAssignedIds($ctx['supervisor'], $config, 'student');
            if ($studentIds === []) {
                return $query->whereRaw('1 = 0');
            }

            return $query->whereIn('orders.user_id', $studentIds);
        }

        if ($scope === 'custom' || $scope === 'department') {
            $studentIds = $this->mergeIntArrays($config['student_ids'] ?? [], $config['assigned_student_ids'] ?? []);
            $countryIds = $this->normalizeIntArray($config['country_ids'] ?? []);

            if ($studentIds === [] && $countryIds === []) {
                return $scope === 'custom' ? $query->whereRaw('1 = 0') : $query;
            }

            return $query->where(function (Builder $q) use ($studentIds, $countryIds) {
                if ($studentIds !== []) {
                    $q->whereIn('orders.user_id', $studentIds);
                }
                if ($countryIds !== []) {
                    $q->where(function (Builder $cq) use ($countryIds) {
                        $cq->whereIn('orders.country_id', $countryIds)
                            ->orWhere(function (Builder $sub) use ($countryIds) {
                                $sub->whereNull('orders.country_id')
                                    ->whereHas('user', fn (Builder $uq) => $uq->withTrashed()->whereHas(
                                        'student',
                                        fn (Builder $sq) => $sq->withTrashed()->whereIn('country_id', $countryIds)
                                    ));
                            });
                    });
                }
            });
        }

        return $query;
    }

    public function scopeWithdrawals(Builder $query, User $user, string $action = 'view'): Builder
    {
        $ctx = $this->resolveContext($user, 'withdrawals', $action);
        if ($ctx === null) {
            return $query;
        }
        if ($ctx['deny_all']) {
            return $query->whereRaw('1 = 0');
        }

        $scope = $ctx['scope'];
        $config = $ctx['config'];

        if ($scope === 'assigned') {
            $teacherIds = $this->resolveAssignedIds($ctx['supervisor'], $config, 'teacher');
            if ($teacherIds === []) {
                return $query->whereRaw('1 = 0');
            }

            return $query->whereIn('withdrawal_requests.teacher_id', $teacherIds);
        }

        if ($scope === 'custom' || $scope === 'department') {
            $teacherIds = $this->mergeIntArrays($config['teacher_ids'] ?? [], $config['assigned_teacher_ids'] ?? []);
            $categoryIds = $this->normalizeIntArray($config['teacher_category_ids'] ?? []);
            $trackIds = $this->normalizeIntArray($config['track_ids'] ?? []);

            if ($teacherIds === [] && $categoryIds === [] && $trackIds === []) {
                return $scope === 'custom' ? $query->whereRaw('1 = 0') : $query;
            }

            return $query->where(function (Builder $q) use ($teacherIds, $categoryIds, $trackIds) {
                if ($teacherIds !== []) {
                    $q->whereIn('withdrawal_requests.teacher_id', $teacherIds);
                }
                if ($categoryIds !== []) {
                    $q->whereHas('teacher', fn (Builder $tq) => $tq->withTrashed()->whereIn('category_id', $categoryIds));
                }
                if ($trackIds !== []) {
                    $q->whereHas('teacher.application.tracks', fn (Builder $trq) => $trq->whereIn('tracks.id', $trackIds));
                }
            });
        }

        return $query;
    }

    public function scopeBookings(Builder $query, User $user, string $action = 'view'): Builder
    {
        $ctx = $this->resolveContext($user, 'bookings', $action);
        if ($ctx === null) {
            return $query;
        }
        if ($ctx['deny_all']) {
            return $query->whereRaw('1 = 0');
        }

        $scope = $ctx['scope'];
        $config = $ctx['config'];

        if ($scope === 'assigned') {
            $studentIds = $this->resolveAssignedIds($ctx['supervisor'], $config, 'student');
            $teacherIds = $this->resolveAssignedIds($ctx['supervisor'], $config, 'teacher');

            if ($studentIds === [] && $teacherIds === []) {
                return $query->whereRaw('1 = 0');
            }

            return $query->where(function (Builder $q) use ($studentIds, $teacherIds) {
                if ($studentIds !== []) {
                    $q->orWhereIn('slot_bookings.user_id', $studentIds);
                }
                if ($teacherIds !== []) {
                    $q->orWhereHas('slot', fn (Builder $sq) => $sq->whereIn('teacher_id', $teacherIds));
                }
            });
        }

        if ($scope === 'custom' || $scope === 'department') {
            $studentIds = $this->mergeIntArrays($config['student_ids'] ?? [], $config['assigned_student_ids'] ?? []);
            $teacherIds = $this->mergeIntArrays($config['teacher_ids'] ?? [], $config['assigned_teacher_ids'] ?? []);
            $countryIds = $this->normalizeIntArray($config['country_ids'] ?? []);
            $categoryIds = $this->normalizeIntArray($config['teacher_category_ids'] ?? []);
            $trackIds = $this->normalizeIntArray($config['track_ids'] ?? []);

            if ($studentIds === [] && $teacherIds === [] && $countryIds === [] && $categoryIds === [] && $trackIds === []) {
                return $scope === 'custom' ? $query->whereRaw('1 = 0') : $query;
            }

            return $query->where(function (Builder $q) use ($studentIds, $teacherIds, $countryIds, $categoryIds, $trackIds) {
                if ($studentIds !== []) {
                    $q->whereIn('slot_bookings.user_id', $studentIds);
                }
                if ($teacherIds !== []) {
                    $q->whereHas('slot', fn (Builder $sq) => $sq->whereIn('teacher_id', $teacherIds));
                }
                if ($countryIds !== []) {
                    $q->whereHas('user', fn (Builder $uq) => $uq->withTrashed()->whereHas(
                        'student',
                        fn (Builder $sq) => $sq->withTrashed()->whereIn('country_id', $countryIds)
                    ));
                }
                if ($categoryIds !== []) {
                    $q->whereHas('slot.teacher', fn (Builder $tq) => $tq->withTrashed()->whereIn('category_id', $categoryIds));
                }
                if ($trackIds !== []) {
                    $q->whereHas('slot.teacher.application.tracks', fn (Builder $trq) => $trq->whereIn('tracks.id', $trackIds));
                }
            });
        }

        return $query;
    }

    /**
     * Assert that a user's data scope permits access to a single record (protects against URL/ID tampering).
     */
    public function assertCanAccessRecord(User $user, string $module, Model $record, string $action = 'view'): void
    {
        if ($this->permissionService->isOwner($user)) {
            return;
        }

        $query = $record->newQuery()->whereKey($record->getKey());

        $scoped = match ($module) {
            'students' => $this->scopeStudents($query, $user, $action),
            'teachers' => $this->scopeTeachers($query, $user, $action),
            'subscriptions' => $this->scopeSubscriptions($query, $user, $action),
            'withdrawals' => $this->scopeWithdrawals($query, $user, $action),
            'bookings' => $this->scopeBookings($query, $user, $action),
            default => $query,
        };

        if (! $scoped->exists()) {
            abort(403, 'عذراً، هذا السجل خارج نطاق البيانات المسموح لك بالوصول إليه.');
        }
    }

    /**
     * Returns null when the user has unrestricted ('all' or Owner) access.
     *
     * @return array{deny_all: bool, scope: string, supervisor: ?Supervisor, config: array<string, mixed>}|null
     */
    private function resolveContext(User $user, string $module, string $action): ?array
    {
        if ($this->permissionService->isOwner($user)) {
            return null;
        }

        if ($user->role !== 'supervisor') {
            return ['deny_all' => true, 'scope' => 'assigned', 'supervisor' => null, 'config' => []];
        }

        $supervisor = $user->supervisorProfile()->first();
        if (! $supervisor || ! $supervisor->isActive()) {
            return ['deny_all' => true, 'scope' => 'assigned', 'supervisor' => null, 'config' => []];
        }

        $scope = $this->permissionService->effectiveScopeFor($user, $module, $action);
        if ($scope === 'all') {
            return null;
        }

        $config = (array) ($supervisor->scope_config ?? []);

        if ($scope === 'department' && $supervisor->department_id) {
            $config = $this->mergeDepartmentConfigs($supervisor, $config);
        }

        return [
            'deny_all' => false,
            'scope' => $scope,
            'supervisor' => $supervisor,
            'config' => $config,
        ];
    }

    /**
     * Merge scope criteria across active supervisors in the same department when department-scoped.
     *
     * @param  array<string, mixed>  $baseConfig
     * @return array<string, mixed>
     */
    private function mergeDepartmentConfigs(Supervisor $supervisor, array $baseConfig): array
    {
        $peers = Supervisor::query()
            ->where('department_id', $supervisor->department_id)
            ->where('status', Supervisor::STATUS_ACTIVE)
            ->get(['id', 'scope_config']);

        $keys = [
            'country_ids',
            'track_ids',
            'teacher_category_ids',
            'student_ids',
            'teacher_ids',
            'assigned_student_ids',
            'assigned_teacher_ids',
        ];

        $merged = $baseConfig;
        foreach ($keys as $key) {
            $bag = $this->normalizeIntArray($baseConfig[$key] ?? []);
            foreach ($peers as $peer) {
                $peerCfg = (array) ($peer->scope_config ?? []);
                $bag = array_merge($bag, $this->normalizeIntArray($peerCfg[$key] ?? []));
            }
            if ($bag !== []) {
                $merged[$key] = array_values(array_unique($bag));
            }
        }

        return $merged;
    }

    /**
     * Resolve assigned student or teacher IDs from scope_config + forward-compatible Phase 3 work_assignments table.
     *
     * @param  array<string, mixed>  $config
     * @return list<int>
     */
    private function resolveAssignedIds(?Supervisor $supervisor, array $config, string $entityType): array
    {
        $ids = $entityType === 'student'
            ? $this->mergeIntArrays($config['assigned_student_ids'] ?? [], $config['student_ids'] ?? [])
            : $this->mergeIntArrays($config['assigned_teacher_ids'] ?? [], $config['teacher_ids'] ?? []);

        if ($supervisor !== null && Schema::hasTable('work_assignments')) {
            $assignableTypes = $entityType === 'student'
                ? [User::class, 'student', 'students']
                : [Teacher::class, Teacher_application::class, 'teacher', 'teachers'];

            $dbAssignedIds = DB::table('work_assignments')
                ->where('supervisor_id', $supervisor->id)
                ->whereIn('assignable_type', $assignableTypes)
                ->where(function ($q) {
                    $q->whereNull('status')->orWhere('status', 'active');
                })
                ->pluck('assignable_id')
                ->map(fn ($id) => (int) $id)
                ->filter(fn ($id) => $id > 0)
                ->all();

            $ids = array_values(array_unique(array_merge($ids, $dbAssignedIds)));
        }

        return $ids;
    }

    /**
     * @param  list<int>  $countryIds
     * @return list<string>
     */
    private function resolveCountryMatchers(array $countryIds): array
    {
        $countries = Country::whereIn('id', $countryIds)->get(['code', 'name']);
        $matchers = [];

        foreach ($countries as $country) {
            if (filled($country->code)) {
                $matchers[] = (string) $country->code;
                $matchers[] = strtoupper((string) $country->code);
                $matchers[] = strtolower((string) $country->code);
            }
            if (filled($country->name)) {
                $matchers[] = (string) $country->name;
            }
        }

        return array_values(array_unique($matchers));
    }

    /**
     * @return list<int>
     */
    private function normalizeIntArray(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        return array_values(array_unique(array_filter(
            array_map('intval', $raw),
            fn (int $id) => $id > 0
        )));
    }

    /**
     * @return list<int>
     */
    private function mergeIntArrays(mixed $a, mixed $b): array
    {
        return array_values(array_unique(array_merge(
            $this->normalizeIntArray($a),
            $this->normalizeIntArray($b)
        )));
    }
}
