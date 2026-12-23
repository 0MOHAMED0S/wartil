<?php

namespace App\Services;

use App\Models\CallSession;
use App\Models\GiftCard;
use App\Models\Setting;
use App\Models\SlotBooking;
use App\Models\User;
use App\Models\UserPackage;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class StudentTransactionsService
{
    /**
     * Allowed `user_packages.status` values representing genuinely credited packages.
     * Excludes unpaid/pending/failed/cancelled rows.
     */
    private const VALID_PACKAGE_STATUSES = [
        'active',
        'Active',
        'expired',
        'Expired',
        'exhausted',
        'Exhausted',
    ];

    /**
     * Maximum timestamp delta (in seconds) between a claimed `GiftCard` and the
     * `UserPackage` row created inside `GiftController::claimGift()` to prevent
     * double-counting the same claimed gift as both a package purchase and a gift.
     */
    private const GIFT_DEDUP_WINDOW_SECONDS = 60;

    /**
     * Build the canonical, chronologically sorted wallet transaction history for a student.
     *
     * Reconciles `out` movements 1:1 with `StudentLearningStatsService` across:
     *  - Ended instant calls (`call_sessions`, status = 'ended', duration_minutes > 0)
     *  - Completed booked sessions (`slot_bookings`, status = 'completed', positive actual_duration / deducted_minutes)
     *
     * Reconciles `in` movements across valid/free `user_packages` and paid claimed `gift_cards`
     * with 1-to-1 gift deduplication and without phantom unbacked refund entries.
     *
     * @return array<int, array{
     *     id: int,
     *     title: string,
     *     subtitle: string,
     *     minutes: string,
     *     type: string,
     *     datetime: string,
     *     icon_type: string
     * }>
     */
    public function getTransactionsForUser(User $user): array
    {
        $userId = (int) $user->id;
        $owner = $user->accountOwner();
        $ownerId = $owner ? (int) $owner->id : $userId;
        $isDependent = (bool) $user->parent_id;

        // Primary account owners see family consumption (self + dependents); dependents see only their own.
        if ($isDependent) {
            $targetIds = [$userId];
        } else {
            $targetIds = User::where('id', $ownerId)
                ->orWhere('parent_id', $ownerId)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->values()
                ->all();
        }

        $packageOwnerIds = array_values(array_unique([$userId, $ownerId]));
        $schema = $this->resolveSchemaCapabilities();

        $transactions = collect();

        $this->appendInstantCalls($transactions, $targetIds, $userId, $schema);
        $this->appendCompletedBookedSessions($transactions, $targetIds, $userId, $schema);
        $this->appendPackagesAndReceivedGifts($transactions, $packageOwnerIds, $schema);

        return $transactions
            ->sort(function (array $a, array $b) {
                if ($a['sort_timestamp'] !== $b['sort_timestamp']) {
                    return $b['sort_timestamp'] <=> $a['sort_timestamp'];
                }

                return $b['id'] <=> $a['id'];
            })
            ->values()
            ->map(function (array $item) {
                unset($item['sort_timestamp']);

                return $item;
            })
            ->all();
    }

    /**
     * Resolve table/column capabilities once (cached in production to avoid repeated
     * INFORMATION_SCHEMA queries on shared hosting, freshly inspected in unit tests).
     *
     * @return array<string, bool>
     */
    private function resolveSchemaCapabilities(): array
    {
        if (app()->runningUnitTests()) {
            return $this->inspectSchemaCapabilities();
        }

        return Cache::remember('wartil:student_transactions:schema_capabilities_v1', 600, function () {
            return $this->inspectSchemaCapabilities();
        });
    }

    /**
     * @return array<string, bool>
     */
    private function inspectSchemaCapabilities(): array
    {
        $tables = array_fill_keys(
            array_map(
                fn (string $table) => strtolower(str_contains($table, '.') ? substr($table, strrpos($table, '.') + 1) : $table),
                Schema::getTableListing()
            ),
            true
        );

        $columnsFor = function (string $table) use ($tables): array {
            if (! isset($tables[$table])) {
                return [];
            }

            return array_fill_keys(Schema::getColumnListing($table), true);
        };

        $userCols = $columnsFor('users');
        $teacherCols = $columnsFor('teachers');
        $slotCols = $columnsFor('teacher_slots');
        $callCols = $columnsFor('call_sessions');
        $bookingCols = $columnsFor('slot_bookings');
        $giftCols = $columnsFor('gift_cards');
        $userPackageCols = $columnsFor('user_packages');

        return [
            'users_deleted_at' => isset($userCols['deleted_at']),
            'teachers_table' => isset($tables['teachers']),
            'teachers_deleted_at' => isset($teacherCols['deleted_at']),
            'teacher_slots_table' => isset($tables['teacher_slots']),
            'teacher_slots_date' => isset($slotCols['date']),
            'teacher_slots_start_time' => isset($slotCols['start_time']),
            'call_sessions_table' => isset($tables['call_sessions']),
            'call_sessions_teacher_id' => isset($callCols['teacher_id']),
            'call_sessions_started_at' => isset($callCols['started_at']),
            'call_sessions_ended_at' => isset($callCols['ended_at']),
            'slot_bookings_table' => isset($tables['slot_bookings']),
            'slot_bookings_teacher_slot_id' => isset($bookingCols['teacher_slot_id']),
            'slot_bookings_actual_duration' => isset($bookingCols['actual_duration']),
            'slot_bookings_started_at' => isset($bookingCols['started_at']),
            'slot_bookings_ended_at' => isset($bookingCols['ended_at']),
            'user_packages_table' => isset($tables['user_packages']),
            'user_packages_is_daily_gift' => isset($userPackageCols['is_daily_gift']),
            'packages_table' => isset($tables['packages']),
            'gift_cards_table' => isset($tables['gift_cards']),
            'gift_cards_payment_status' => isset($giftCols['payment_status']),
            'gift_cards_package_id' => isset($giftCols['package_id']),
            'settings_table' => isset($tables['settings']),
        ];
    }

    /**
     * Append ended 1-on-1 instant calls (`call_sessions`) with duration > 0.
     *
     * @param  array<int, int>  $targetIds
     * @param  array<string, bool>  $schema
     */
    private function appendInstantCalls(
        Collection $transactions,
        array $targetIds,
        int $currentUserId,
        array $schema
    ): void {
        if (! $schema['call_sessions_table'] || empty($targetIds)) {
            return;
        }

        $hasTeacherId = $schema['call_sessions_teacher_id'];
        $hasStartedAt = $schema['call_sessions_started_at'];
        $hasEndedAt = $schema['call_sessions_ended_at'];
        $canLoadTeacher = $hasTeacherId && $schema['teachers_table'];
        $usersHasSoftDeletes = $schema['users_deleted_at'];
        $teachersHasSoftDeletes = $schema['teachers_deleted_at'];

        $columns = ['id', 'student_id', 'duration_minutes', 'created_at'];
        if ($hasTeacherId) {
            $columns[] = 'teacher_id';
        }
        if ($hasStartedAt) {
            $columns[] = 'started_at';
        }
        if ($hasEndedAt) {
            $columns[] = 'ended_at';
        }

        $with = [
            'student' => function ($q) use ($usersHasSoftDeletes) {
                if ($usersHasSoftDeletes) {
                    $q->withTrashed();
                }
                $q->select('id', 'name');
            },
        ];

        if ($canLoadTeacher) {
            $with['teacher'] = function ($q) use ($teachersHasSoftDeletes, $usersHasSoftDeletes) {
                if ($teachersHasSoftDeletes) {
                    $q->withTrashed();
                }
                $q->select('id', 'user_id')->with([
                    'user' => function ($uq) use ($usersHasSoftDeletes) {
                        if ($usersHasSoftDeletes) {
                            $uq->withTrashed();
                        }
                        $uq->select('id', 'name');
                    },
                ]);
            };
        }

        $calls = CallSession::query()
            ->whereIn('student_id', $targetIds)
            ->where('status', 'ended')
            ->where('duration_minutes', '>', 0)
            ->with($with)
            ->get($columns);

        foreach ($calls as $call) {
            $duration = (int) ($call->duration_minutes ?? 0);
            if ($duration <= 0) {
                continue;
            }

            $teacherName = $canLoadTeacher ? trim((string) ($call->teacher?->user?->name ?? '')) : '';
            $subtitle = $teacherName !== ''
                ? "مكالمة مع المعلم {$teacherName}"
                : 'استهلاك رصيد مكالمة مباشرة';

            if ((int) $call->student_id !== $currentUserId && $call->student) {
                $subtitle .= ' (التابع: '.$call->student->name.')';
            }

            $dateValue = ($hasStartedAt ? $call->started_at : null)
                ?? ($hasEndedAt ? $call->ended_at : null)
                ?? $call->created_at;

            $transactions->push($this->formatTransaction(
                (int) $call->id,
                'out',
                'مكالمة مباشرة',
                $subtitle,
                $duration,
                'call',
                $dateValue
            ));
        }
    }

    /**
     * Append completed 1-on-1 booked sessions (`slot_bookings`), matching
     * `StudentLearningStatsService` duration rules (positive `actual_duration`, else `deducted_minutes`).
     *
     * @param  array<int, int>  $targetIds
     * @param  array<string, bool>  $schema
     */
    private function appendCompletedBookedSessions(
        Collection $transactions,
        array $targetIds,
        int $currentUserId,
        array $schema
    ): void {
        if (! $schema['slot_bookings_table'] || empty($targetIds)) {
            return;
        }

        $hasActualDuration = $schema['slot_bookings_actual_duration'];
        $hasStartedAt = $schema['slot_bookings_started_at'];
        $hasEndedAt = $schema['slot_bookings_ended_at'];
        $hasTeacherSlotId = $schema['slot_bookings_teacher_slot_id'];
        $canLoadSlot = $hasTeacherSlotId && $schema['teacher_slots_table'];
        $canLoadTeacher = $canLoadSlot && $schema['teachers_table'];
        $usersHasSoftDeletes = $schema['users_deleted_at'];
        $teachersHasSoftDeletes = $schema['teachers_deleted_at'];

        $columns = ['id', 'user_id', 'deducted_minutes', 'created_at', 'updated_at'];
        if ($hasTeacherSlotId) {
            $columns[] = 'teacher_slot_id';
        }
        if ($hasActualDuration) {
            $columns[] = 'actual_duration';
        }
        if ($hasStartedAt) {
            $columns[] = 'started_at';
        }
        if ($hasEndedAt) {
            $columns[] = 'ended_at';
        }

        $with = [
            'user' => function ($q) use ($usersHasSoftDeletes) {
                if ($usersHasSoftDeletes) {
                    $q->withTrashed();
                }
                $q->select('id', 'name');
            },
        ];

        if ($canLoadSlot) {
            $slotCols = ['id', 'teacher_id'];
            if ($schema['teacher_slots_date']) {
                $slotCols[] = 'date';
            }
            if ($schema['teacher_slots_start_time']) {
                $slotCols[] = 'start_time';
            }

            $with['slot'] = function ($q) use ($slotCols, $canLoadTeacher, $teachersHasSoftDeletes, $usersHasSoftDeletes) {
                $q->select($slotCols);

                if ($canLoadTeacher) {
                    $q->with([
                        'teacher' => function ($tq) use ($teachersHasSoftDeletes, $usersHasSoftDeletes) {
                            if ($teachersHasSoftDeletes) {
                                $tq->withTrashed();
                            }
                            $tq->select('id', 'user_id')->with([
                                'user' => function ($uq) use ($usersHasSoftDeletes) {
                                    if ($usersHasSoftDeletes) {
                                        $uq->withTrashed();
                                    }
                                    $uq->select('id', 'name');
                                },
                            ]);
                        },
                    ]);
                }
            };
        }

        $bookings = SlotBooking::query()
            ->whereIn('user_id', $targetIds)
            ->where('status', 'completed')
            ->with($with)
            ->get($columns);

        foreach ($bookings as $booking) {
            $actualDuration = $hasActualDuration ? (int) ($booking->actual_duration ?? 0) : 0;
            $deductedMinutes = (int) ($booking->deducted_minutes ?? 0);
            $duration = $actualDuration > 0
                ? $actualDuration
                : ($deductedMinutes > 0 ? $deductedMinutes : 0);

            if ($duration <= 0) {
                continue;
            }

            $teacherName = $canLoadTeacher ? trim((string) ($booking->slot?->teacher?->user?->name ?? '')) : '';
            $subtitle = $teacherName !== ''
                ? "جلسة مع المعلم {$teacherName}"
                : 'استهلاك رصيد جلسة محجوزة';

            if ((int) $booking->user_id !== $currentUserId && $booking->user) {
                $subtitle .= ' (التابع: '.$booking->user->name.')';
            }

            $slotDateTime = ($canLoadSlot && ! empty($booking->slot?->date) && ! empty($booking->slot?->start_time))
                ? $booking->slot->startDateTime()
                : null;

            $dateValue = ($hasStartedAt ? $booking->started_at : null)
                ?? ($hasEndedAt ? $booking->ended_at : null)
                ?? $slotDateTime
                ?? $booking->updated_at
                ?? $booking->created_at;

            // Use existing supported `call` icon_type (`booking` is not a registered icon_type in this codebase).
            $transactions->push($this->formatTransaction(
                (int) $booking->id,
                'out',
                'جلسة محجوزة',
                $subtitle,
                $duration,
                'call',
                $dateValue
            ));
        }
    }

    /**
     * Append valid/free packages (`user_packages`) and paid claimed gift cards (`gift_cards`),
     * deduplicating 1-to-1 any `UserPackage` row spawned by `GiftController::claimGift()`.
     *
     * @param  array<int, int>  $packageOwnerIds
     * @param  array<string, bool>  $schema
     */
    private function appendPackagesAndReceivedGifts(
        Collection $transactions,
        array $packageOwnerIds,
        array $schema
    ): void {
        if (empty($packageOwnerIds)) {
            return;
        }

        $setting = $schema['settings_table'] ? Setting::first() : null;
        $hasPackagesTable = $schema['packages_table'];
        $usersHasSoftDeletes = $schema['users_deleted_at'];

        // 1. Load valid claimed user-to-user gift cards first so we can deduplicate against user_packages.
        $receivedGifts = collect();
        if ($schema['gift_cards_table']) {
            $giftQuery = GiftCard::query()
                ->whereIn('claimed_by_user_id', $packageOwnerIds)
                ->where('status', 'claimed');

            if ($schema['gift_cards_payment_status']) {
                $giftQuery->where('payment_status', 'paid');
            }

            $giftWith = [
                'sender' => function ($q) use ($usersHasSoftDeletes) {
                    if ($usersHasSoftDeletes) {
                        $q->withTrashed();
                    }
                    $q->select('id', 'name');
                },
            ];

            if ($hasPackagesTable && $schema['gift_cards_package_id']) {
                $giftWith['package'] = fn ($q) => $q->select('id', 'name', 'base_minutes', 'bonus_minutes');
            }

            $giftCols = ['id', 'sender_id', 'claimed_by_user_id', 'minutes', 'claimed_at', 'created_at', 'updated_at'];
            if ($schema['gift_cards_package_id']) {
                $giftCols[] = 'package_id';
            }

            $receivedGifts = $giftQuery->with($giftWith)->get($giftCols);
        }

        // 2. Load valid/free user_packages (strictly excluding unpaid/pending/failed/cancelled statuses).
        $additions = collect();
        if ($schema['user_packages_table']) {
            $upQuery = UserPackage::query()
                ->whereIn('user_id', $packageOwnerIds)
                ->whereIn('status', self::VALID_PACKAGE_STATUSES);

            if ($hasPackagesTable) {
                $upQuery->validOrFree()
                    ->with('package:id,name,base_minutes,bonus_minutes');
            }

            $upCols = [
                'id',
                'user_id',
                'package_id',
                'remaining_minutes',
                'is_gift',
                'status',
                'created_at',
                'updated_at',
            ];
            if ($schema['user_packages_is_daily_gift']) {
                $upCols[] = 'is_daily_gift';
            }

            $additions = $upQuery->get($upCols);
        }

        // 3. Match each claimed GiftCard 1-to-1 with its spawned UserPackage so the gift is never double-counted.
        $deduplicatedUserPackageIds = $this->resolveGiftClaimedUserPackageIds($receivedGifts, $additions);

        foreach ($additions as $addition) {
            if (isset($deduplicatedUserPackageIds[(int) $addition->id])) {
                continue;
            }

            $totalMins = UserPackage::normalizeNumber($addition->resolveOriginalMinutes($setting));
            if ($totalMins <= 0) {
                continue;
            }

            $packageName = $addition->package->name ?? 'باقة دقائق';
            $dateValue = $addition->created_at ?? $addition->updated_at;

            if ($addition->isDailyGift()) {
                $transactions->push($this->formatTransaction(
                    (int) $addition->id,
                    'in',
                    'دقائق مجانية يومية',
                    'تتجدد يوميًا تلقائيًا',
                    $totalMins,
                    'gift_received',
                    $dateValue
                ));
            } elseif ($addition->isFreeMinutes()) {
                $transactions->push($this->formatTransaction(
                    (int) $addition->id,
                    'in',
                    'دقائق مجانية',
                    'رصيد ترحيبي مجاني',
                    $totalMins,
                    'gift_received',
                    $dateValue
                ));
            } elseif ((bool) $addition->is_gift) {
                $transactions->push($this->formatTransaction(
                    (int) $addition->id,
                    'in',
                    'هدية من الإدارة: '.$packageName,
                    'باقة هدية مضافة لحسابك',
                    $totalMins,
                    'gift_received',
                    $dateValue
                ));
            } else {
                $transactions->push($this->formatTransaction(
                    (int) $addition->id,
                    'in',
                    'شراء باقة: '.$packageName,
                    'إضافة رصيد دقائق',
                    $totalMins,
                    'purchase',
                    $dateValue
                ));
            }
        }

        foreach ($receivedGifts as $gift) {
            $giftMinutes = (int) ($gift->minutes ?? 0);
            if ($giftMinutes <= 0 && $gift->package) {
                $giftMinutes = (int) ($gift->package->base_minutes ?? 0) + (int) ($gift->package->bonus_minutes ?? 0);
            }
            if ($giftMinutes <= 0) {
                continue;
            }

            $senderName = trim((string) ($gift->sender?->name ?? ''));
            $subtitle = 'من: '.($senderName !== '' ? $senderName : 'فاعل خير');
            $dateValue = $gift->claimed_at ?? $gift->updated_at ?? $gift->created_at;

            $transactions->push($this->formatTransaction(
                (int) $gift->id,
                'in',
                'هدية مستلمة',
                $subtitle,
                $giftMinutes,
                'gift_received',
                $dateValue
            ));
        }
    }

    /**
     * Identify `user_packages.id` entries that were automatically created when claiming a `GiftCard`
     * (same `user_id`, same `package_id`, and `created_at` within the claim transaction window).
     *
     * @return array<int, true>
     */
    private function resolveGiftClaimedUserPackageIds(Collection $receivedGifts, Collection $additions): array
    {
        $matchedIds = [];

        foreach ($receivedGifts as $gift) {
            $giftPackageId = $gift->package_id ? (int) $gift->package_id : null;
            $giftClaimerId = $gift->claimed_by_user_id ? (int) $gift->claimed_by_user_id : null;

            if ($giftPackageId === null || $giftClaimerId === null) {
                continue;
            }

            $giftTime = $gift->claimed_at ?? $gift->updated_at ?? $gift->created_at;
            if (! $giftTime) {
                continue;
            }

            $giftTimestamp = Carbon::parse($giftTime)->timestamp;
            $bestMatchId = null;
            $bestDelta = self::GIFT_DEDUP_WINDOW_SECONDS + 1;

            foreach ($additions as $addition) {
                $upId = (int) $addition->id;
                if (isset($matchedIds[$upId])) {
                    continue;
                }

                if ((int) $addition->user_id !== $giftClaimerId) {
                    continue;
                }

                if ($addition->package_id === null || (int) $addition->package_id !== $giftPackageId) {
                    continue;
                }

                $upTime = $addition->created_at ?? $addition->updated_at;
                if (! $upTime) {
                    continue;
                }

                $delta = abs(Carbon::parse($upTime)->timestamp - $giftTimestamp);
                if ($delta <= self::GIFT_DEDUP_WINDOW_SECONDS && $delta < $bestDelta) {
                    $bestDelta = $delta;
                    $bestMatchId = $upId;
                }
            }

            if ($bestMatchId !== null) {
                $matchedIds[$bestMatchId] = true;
            }
        }

        return $matchedIds;
    }

    /**
     * Build a single transaction item preserving the exact Flutter API contract.
     *
     * @return array{
     *     id: int,
     *     title: string,
     *     subtitle: string,
     *     minutes: string,
     *     type: string,
     *     datetime: string,
     *     sort_timestamp: int,
     *     icon_type: string
     * }
     */
    private function formatTransaction(
        int $id,
        string $type,
        string $title,
        string $subtitle,
        int|float $minutes,
        string $iconType,
        mixed $dateValue
    ): array {
        $parsedDate = $dateValue ? Carbon::parse($dateValue) : Carbon::now();
        $prefix = $type === 'out' ? '-' : ($type === 'in' ? '+' : '');
        $normalizedMinutes = UserPackage::normalizeNumber($minutes);

        return [
            'id' => $id,
            'title' => $title,
            'subtitle' => $subtitle,
            'minutes' => "{$prefix}{$normalizedMinutes} دقيقة",
            'type' => $type,
            'datetime' => $parsedDate->format('Y-m-d h:i A'),
            'sort_timestamp' => $parsedDate->timestamp,
            'icon_type' => $iconType,
        ];
    }
}
