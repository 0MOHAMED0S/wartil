<?php

namespace App\Http\Controllers\web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Teacher;
use App\Models\WithdrawalRequest;
use App\Notifications\DynamicNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class WithdrawalController extends Controller
{
    public function index(Request $request)
    {
        try {
            // جلب الطلبات مع بيانات المعلم (بما في ذلك المحذوفين ناعماً) وحسابه وتاريخ سحوباته
            $requests = WithdrawalRequest::with([
                'teacher' => fn ($query) => $query->withTrashed()->with([
                    'user' => fn ($userQuery) => $userQuery->withTrashed(),
                    'withdrawalRequests' => fn ($q) => $q->latest()->take(5),
                ]),
            ])
                ->latest()
                ->paginate(20);

            // إحصائيات علوية للوحة التحكم
            $stats = [
                'pending' => WithdrawalRequest::where('status', 'pending')->count(),
                'approved' => WithdrawalRequest::where('status', 'approved')->sum('amount'), // إجمالي المبالغ المدفوعة
                'rejected' => WithdrawalRequest::where('status', 'rejected')->count(),
            ];

            return view('dashboard.withdrawals', compact('requests', 'stats'));
        } catch (\Throwable $e) {
            Log::error('Admin Withdrawals Index Error: '.$e->getMessage());

            return back()->with('error', 'حدث خطأ أثناء تحميل الطلبات.');
        }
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

            if ($teacherUser) {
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
        } catch (\Throwable $e) {
            Log::error('Admin Update Withdrawal Error: '.$e->getMessage());

            return back()->with('error', 'حدث خطأ أثناء تحديث حالة الطلب.');
        }
    }
}
