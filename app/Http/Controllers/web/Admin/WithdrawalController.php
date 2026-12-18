<?php

namespace App\Http\Controllers\web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Teacher;
use App\Models\WithdrawalRequest;
use App\Notifications\DynamicNotification;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class WithdrawalController extends Controller
{
    private const ALLOWED_STATUSES = ['pending', 'approved', 'rejected'];

    private const ALLOWED_PER_PAGE = [10, 15, 25, 50];

    public function index(Request $request)
    {
        // 1. Accurate Executive KPI Stats (Single SQL Grouped Aggregate + Teacher Wallet Balance, All in EGP)
        $rawGrouped = WithdrawalRequest::query()
            ->selectRaw('status, COUNT(*) as total_count, COALESCE(SUM(amount), 0) as total_amount')
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        $pendingCount = (int) ($rawGrouped->get('pending')->total_count ?? 0);
        $pendingAmount = round((float) ($rawGrouped->get('pending')->total_amount ?? 0), 2);
        $approvedCount = (int) ($rawGrouped->get('approved')->total_count ?? 0);
        $approvedAmount = round((float) ($rawGrouped->get('approved')->total_amount ?? 0), 2);
        $rejectedCount = (int) ($rawGrouped->get('rejected')->total_count ?? 0);
        $rejectedAmount = round((float) ($rawGrouped->get('rejected')->total_amount ?? 0), 2);
        $totalRequests = $pendingCount + $approvedCount + $rejectedCount;
        $teachersCurrentBalance = round((float) Teacher::sum('balance'), 2);

        $stats = [
            'pending_count' => $pendingCount,
            'pending_amount' => $pendingAmount,
            'approved_count' => $approvedCount,
            'approved_amount' => $approvedAmount,
            'rejected_count' => $rejectedCount,
            'rejected_amount' => $rejectedAmount,
            'total_requests' => $totalRequests,
            'teachers_current_balance' => $teachersCurrentBalance,
            'status_counts' => [
                'pending' => $pendingCount,
                'approved' => $approvedCount,
                'rejected' => $rejectedCount,
            ],
        ];

        // 2. Server-Side Filtered Query with Soft-Delete Safe Eager Loading
        $query = WithdrawalRequest::query()
            ->with([
                'teacher' => fn ($q) => $q->withTrashed()->with([
                    'user' => fn ($uq) => $uq->withTrashed(),
                    'category',
                    'application:id,full_name,email,profile_photo_path',
                ]),
            ]);

        // Status filter
        $statusFilter = (string) $request->input('status', 'all');
        if (in_array($statusFilter, self::ALLOWED_STATUSES, true)) {
            $query->where('withdrawal_requests.status', $statusFilter);
        }

        // Date range filter (withdrawal_requests.created_at)
        if ($request->filled('from_date')) {
            $fromDate = trim((string) $request->input('from_date'));
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate) === 1) {
                $query->whereDate('withdrawal_requests.created_at', '>=', $fromDate);
            }
        }

        if ($request->filled('to_date')) {
            $toDate = trim((string) $request->input('to_date'));
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate) === 1) {
                $query->whereDate('withdrawal_requests.created_at', '<=', $toDate);
            }
        }

        // Search filter (#REQ-00012 / ID, account_number, notes, teacher name/email)
        if ($request->filled('search')) {
            $rawSearch = trim((string) $request->input('search'));
            if ($rawSearch !== '') {
                $normalizedId = ltrim($rawSearch, '#');
                if (stripos($normalizedId, 'req-') === 0) {
                    $normalizedId = substr($normalizedId, 4);
                }
                $strippedNumeric = ltrim($normalizedId, '0');
                $isNumericId = $strippedNumeric !== '' && ctype_digit($strippedNumeric) && (int) $strippedNumeric > 0;

                $query->where(function (Builder $q) use ($rawSearch, $strippedNumeric, $isNumericId) {
                    if ($isNumericId) {
                        $q->orWhere('withdrawal_requests.id', (int) $strippedNumeric);
                    }

                    $q->orWhere('withdrawal_requests.account_number', 'like', '%'.$rawSearch.'%')
                        ->orWhere('withdrawal_requests.notes', 'like', '%'.$rawSearch.'%')
                        ->orWhereHas('teacher', function (Builder $tq) use ($rawSearch) {
                            $tq->withTrashed()->whereHas('user', function (Builder $uq) use ($rawSearch) {
                                $uq->withTrashed()->where(function (Builder $sub) use ($rawSearch) {
                                    $sub->where('name', 'like', '%'.$rawSearch.'%')
                                        ->orWhere('email', 'like', '%'.$rawSearch.'%');
                                });
                            });
                        });
                });
            }
        }

        // Clamped pagination
        $requestedPerPage = (int) $request->input('per_page', 15);
        $perPage = in_array($requestedPerPage, self::ALLOWED_PER_PAGE, true) ? $requestedPerPage : 15;

        $requests = $query
            ->latest('withdrawal_requests.id')
            ->paginate($perPage)
            ->withQueryString();

        // 3. Accurate Per-Teacher Latest 5 Withdrawal Requests (Fixes Global Eloquent take(5) Bug, Zero N+1)
        $teacherIds = $requests->getCollection()
            ->pluck('teacher_id')
            ->filter()
            ->unique()
            ->values();

        $historyByTeacher = collect();
        if ($teacherIds->isNotEmpty()) {
            $historyByTeacher = WithdrawalRequest::query()
                ->whereIn('teacher_id', $teacherIds)
                ->latest('id')
                ->get(['id', 'teacher_id', 'amount', 'status', 'created_at'])
                ->groupBy('teacher_id')
                ->map(fn ($items) => $items->take(5)->values());
        }

        // 4. Build Clean XSS-Safe Structured Payload for Current Page (Table, Mobile Cards, Modals)
        $requestsPayload = [];

        foreach ($requests->getCollection() as $req) {
            $teacher = $req->teacher;
            $teacherUser = $teacher?->user;
            $teacherIsDeleted = ! $teacher
                || (method_exists($teacher, 'trashed') && $teacher->trashed())
                || ! $teacherUser
                || (method_exists($teacherUser, 'trashed') && $teacherUser->trashed());

            $teacherName = $teacherIsDeleted ? 'معلم محذوف' : (string) $teacherUser->name;
            $teacherEmail = $teacherIsDeleted ? '' : (string) ($teacherUser->email ?? '');
            $teacherRawPhoto = $teacherIsDeleted
                ? null
                : ($teacher->getRawOriginal('profile_photo_path') ?: $teacher->application?->getRawOriginal('profile_photo_path'));
            $teacherPhotoUrl = $this->formatProfilePhotoUrl($teacherRawPhoto);

            $teacherBalance = round((float) ($teacher?->balance ?? 0), 2);
            $teacherMinutes = max(0, (int) ($teacher?->minutes ?? 0));
            $category = $teacher?->category;
            $categoryName = $category?->name ?? 'بدون فئة';
            $egyptRate = $category ? round((float) $category->egypt_rate, 2) : round((float) ($teacher?->salary ?? 0), 2);
            $arabRate = $category ? round((float) $category->arab_rate, 2) : null;
            $foreignRate = $category ? round((float) $category->foreign_rate, 2) : null;

            $teacherHistory = ($historyByTeacher->get($req->teacher_id) ?? collect())
                ->map(function (WithdrawalRequest $hist) {
                    $histMeta = $this->resolveStatusMeta((string) $hist->status);
                    $histDate = $hist->created_at ? Carbon::parse($hist->created_at)->format('Y-m-d') : '—';
                    $histAmount = round((float) $hist->amount, 2);

                    return [
                        'id' => (int) $hist->id,
                        'code' => '#REQ-'.str_pad((string) $hist->id, 5, '0', STR_PAD_LEFT),
                        'amount_raw' => $histAmount,
                        'amount_formatted' => number_format($histAmount, 2),
                        'status' => (string) $hist->status,
                        'status_label' => $histMeta['label'],
                        'status_badge_class' => $histMeta['badge_class'],
                        'date_label' => $histDate,
                    ];
                })
                ->values()
                ->all();

            $amountRaw = round((float) $req->amount, 2);
            $statusMeta = $this->resolveStatusMeta((string) $req->status);
            $createdAt = $req->created_at ? Carbon::parse($req->created_at) : null;

            $mapped = [
                'id' => (int) $req->id,
                'code' => '#REQ-'.str_pad((string) $req->id, 5, '0', STR_PAD_LEFT),
                'amount_raw' => $amountRaw,
                'amount_formatted' => number_format($amountRaw, 2),
                'minutes_deducted' => $req->minutes_deducted !== null ? (int) $req->minutes_deducted : null,
                'account_number' => (string) ($req->account_number ?? ''),
                'notes' => filled($req->notes) ? (string) $req->notes : null,
                'status' => (string) $req->status,
                'status_label' => $statusMeta['label'],
                'status_badge_class' => $statusMeta['badge_class'],
                'created_at_label' => $createdAt ? $createdAt->format('Y-m-d h:i A') : '—',
                'created_date_label' => $createdAt ? $createdAt->format('Y-m-d') : '—',
                'teacher' => [
                    'id' => (int) $req->teacher_id,
                    'name' => $teacherName,
                    'email' => $teacherEmail,
                    'photo_url' => $teacherPhotoUrl,
                    'initials' => mb_substr($teacherName, 0, 1, 'UTF-8'),
                    'is_deleted' => $teacherIsDeleted,
                    'balance_raw' => $teacherBalance,
                    'balance_formatted' => number_format($teacherBalance, 2),
                    'minutes' => $teacherMinutes,
                    'category_name' => $categoryName,
                    'egypt_rate' => $egyptRate,
                    'arab_rate' => $arabRate,
                    'foreign_rate' => $foreignRate,
                    'history' => $teacherHistory,
                ],
            ];

            $req->display = (object) $mapped;
            $requestsPayload[$req->id] = $mapped;
        }

        return view('dashboard.withdrawals', [
            'requests' => $requests,
            'stats' => $stats,
            'requestsPayload' => $requestsPayload,
            'perPage' => $perPage,
            'allowedPerPage' => self::ALLOWED_PER_PAGE,
        ]);
    }

    public function updateStatus(Request $request, $id)
    {
        $validated = $request->validate([
            'status' => 'required|in:approved,rejected',
        ]);

        try {
            $outcome = DB::transaction(function () use ($id, $validated) {
                $withdrawal = WithdrawalRequest::whereKey($id)
                    ->lockForUpdate()
                    ->firstOrFail();

                // التأكد الذري داخل القفل أن الطلب ما زال قيد المراجعة لمنع المعالجة أو الاسترداد المزدوج
                if ($withdrawal->status !== 'pending') {
                    return ['outcome' => 'already_processed'];
                }

                $teacher = Teacher::withTrashed()
                    ->with(['category', 'user'])
                    ->whereKey($withdrawal->teacher_id)
                    ->lockForUpdate()
                    ->first();

                if ($validated['status'] === 'approved') {
                    // في حالة الموافقة: نغير الحالة فقط (الرصيد والدقائق مخصومان مسبقاً عند تقديم الطلب)
                    $withdrawal->update(['status' => 'approved']);

                    return [
                        'outcome' => 'approved',
                        'message' => 'تمت الموافقة على الطلب بنجاح.',
                        'withdrawal' => $withdrawal,
                        'teacher_user' => optional($teacher)->user,
                    ];
                }

                // في حالة الرفض: إرجاع الرصيد المالي والدقائق المخصومة للمعلم بدقة
                if ($teacher) {
                    $refundAmount = round((float) $withdrawal->amount, 2);
                    $refundMinutes = $withdrawal->resolveMinutesToRefund($teacher);

                    $teacher->update([
                        'balance' => round((float) ($teacher->balance ?? 0) + $refundAmount, 2),
                        'minutes' => max(0, (int) ($teacher->minutes ?? 0)) + $refundMinutes,
                    ]);
                }

                $withdrawal->update(['status' => 'rejected']);

                return [
                    'outcome' => 'rejected',
                    'message' => 'تم رفض الطلب وإرجاع الرصيد لمحفظة المعلم.',
                    'withdrawal' => $withdrawal,
                    'teacher_user' => optional($teacher)->user,
                ];
            });

            if ($outcome['outcome'] === 'already_processed') {
                return back()->with('error', 'تمت معالجة هذا الطلب مسبقاً.');
            }

            $teacherUser = $outcome['teacher_user'] ?? null;
            /** @var WithdrawalRequest $withdrawal */
            $withdrawal = $outcome['withdrawal'];

            if ($teacherUser && (! method_exists($teacherUser, 'trashed') || ! $teacherUser->trashed())) {
                try {
                    if ($outcome['outcome'] === 'approved') {
                        $teacherUser->notify(new DynamicNotification(
                            'تمت الموافقة على طلب السحب ✅',
                            "تمت الموافقة على طلب سحب مبلغ {$withdrawal->amount} جنيه بنجاح.",
                            'withdrawal_approved',
                            [
                                'withdrawal_id' => $withdrawal->id,
                                'amount' => (float) $withdrawal->amount,
                                'status' => 'approved',
                            ]
                        ));
                    } else {
                        $teacherUser->notify(new DynamicNotification(
                            'تم رفض طلب السحب ❌',
                            "تم رفض طلب سحب مبلغ {$withdrawal->amount} جنيه، وتمت إعادة الرصيد والدقائق إلى محفظتك.",
                            'withdrawal_rejected',
                            [
                                'withdrawal_id' => $withdrawal->id,
                                'amount' => (float) $withdrawal->amount,
                                'status' => 'rejected',
                            ]
                        ));
                    }
                } catch (\Throwable $e) {
                    Log::warning('Teacher Withdrawal Status Notification Error: '.$e->getMessage());
                }
            }

            return back()->with('success', $outcome['message']);
        } catch (ModelNotFoundException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Admin Update Withdrawal Error: '.$e->getMessage(), ['withdrawal_id' => $id]);

            return back()->with('error', 'حدث خطأ أثناء تحديث حالة الطلب.');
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

    /**
     * @return array{label: string, badge_class: string}
     */
    private function resolveStatusMeta(string $status): array
    {
        return match ($status) {
            'pending' => ['label' => 'قيد المراجعة', 'badge_class' => 'bg-warning-subtle text-warning-emphasis border-warning-subtle'],
            'approved' => ['label' => 'مكتمل', 'badge_class' => 'bg-success-subtle text-success border-success-subtle'],
            'rejected' => ['label' => 'مرفوض', 'badge_class' => 'bg-danger-subtle text-danger border-danger-subtle'],
            default => ['label' => $status, 'badge_class' => 'bg-secondary-subtle text-secondary border-secondary-subtle'],
        };
    }
}
