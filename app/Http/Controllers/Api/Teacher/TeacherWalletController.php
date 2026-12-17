<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Teacher;
use App\Models\WithdrawalRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class TeacherWalletController extends Controller
{
    /**
     * 1. جلب تفاصيل محفظة المعلم (الرصيد وآخر 5 طلبات سحب)
     */
    public function getWallet(Request $request)
    {
        try {
            $teacher = Teacher::with('category')->where('user_id', auth()->id())->first();

            if (! $teacher) {
                return response()->json(['status' => false, 'message' => 'بيانات المعلم غير موجودة.'], 404);
            }

            $totalMinutes = $teacher->minutes ?? 0;
            $hourlyRate = $teacher->category ? $teacher->category->egypt_rate : ($teacher->salary ?? 0);
            $currentBalance = $teacher->balance ?? 0;

            // جلب آخر 5 طلبات للعرض السريع في المحفظة
            $recentWithdrawals = WithdrawalRequest::where('teacher_id', $teacher->id)
                ->orderBy('created_at', 'desc')
                ->orderBy('id', 'desc')
                ->take(5)
                ->get()
                ->map(function ($req) {
                    return [
                        'id' => $req->id,
                        'amount' => (float) $req->amount,
                        'account_number' => $req->account_number,
                        'status' => $req->status,
                        'date' => $req->created_at->format('Y-m-d H:i'),
                    ];
                });

            return response()->json([
                'status' => true,
                'message' => 'تم استرجاع بيانات المحفظة بنجاح.',
                'data' => [
                    'wallet' => [
                        'total_minutes' => (int) $totalMinutes,
                        'hourly_rate' => (float) $hourlyRate,
                        'current_balance' => round((float) $currentBalance, 2),
                        'currency' => 'EGP',
                    ],
                    'recent_withdrawals' => $recentWithdrawals,
                ],
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Get Teacher Wallet Error: '.$e->getMessage());

            return response()->json(['status' => false, 'message' => 'حدث خطأ تقني: '.$e->getMessage()], 500);
        }
    }

    /**
     * 2. جلب جميع طلبات السحب (سجل العمليات بالكامل) مع Pagination
     */
    public function getAllRequests(Request $request)
    {
        try {
            $teacher = Teacher::where('user_id', auth()->id())->first();

            if (! $teacher) {
                return response()->json(['status' => false, 'message' => 'بيانات المعلم غير موجودة.'], 404);
            }

            // تحديد عدد العناصر في الصفحة بأمان (1..100، الافتراضي 15)
            $requestedPerPage = (int) $request->query('per_page', 15);
            $perPage = $requestedPerPage > 0 ? min(100, $requestedPerPage) : 15;

            $requests = WithdrawalRequest::where('teacher_id', $teacher->id)
                ->orderBy('created_at', 'desc')
                ->orderBy('id', 'desc')
                ->paginate($perPage);

            // تنسيق البيانات
            $requests->getCollection()->transform(function ($req) {
                return [
                    'id' => $req->id,
                    'amount' => (float) $req->amount,
                    'account_number' => $req->account_number,
                    'notes' => $req->notes,
                    'status' => $req->status,
                    'created_at' => $req->created_at->format('Y-m-d H:i A'),
                ];
            });

            return response()->json([
                'status' => true,
                'message' => 'تم جلب سجل السحوبات بنجاح.',
                'data' => $requests,
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Get All Withdrawals Error: '.$e->getMessage());

            return response()->json(['status' => false, 'message' => 'حدث خطأ أثناء جلب السجل.'], 500);
        }
    }

    /**
     * 3. طلب سحب رصيد مالي
     */
    public function requestWithdrawal(Request $request)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:1',
            'account_number' => 'required|string|min:5|max:50',
            'notes' => 'nullable|string|max:500',
        ], [
            'amount.required' => 'يرجى إدخال المبلغ المراد سحبه بالجنيه المصري.',
            'amount.numeric' => 'المبلغ يجب أن يكون رقماً.',
            'amount.min' => 'المبلغ يجب أن يكون أكبر من الصفر.',
            'account_number.required' => 'يرجى إدخال رقم الكاش أو الحساب البنكي.',
            'account_number.min' => 'رقم الحساب قصير جداً.',
        ]);

        $teacherUser = auth()->user();
        $amount = round((float) $validated['amount'], 2);
        $hasMinutesDeductedColumn = Schema::hasColumn('withdrawal_requests', 'minutes_deducted');

        try {
            $outcome = DB::transaction(function () use ($teacherUser, $validated, $amount, $hasMinutesDeductedColumn) {
                $teacher = Teacher::with('category')
                    ->where('user_id', $teacherUser->id)
                    ->lockForUpdate()
                    ->first();

                if (! $teacher) {
                    return ['outcome' => 'not_found'];
                }

                $currentBalance = round((float) ($teacher->balance ?? 0), 2);

                if ($currentBalance < $amount) {
                    return [
                        'outcome' => 'insufficient',
                        'current_balance' => $currentBalance,
                    ];
                }

                // 1. خصم الرصيد المالي بدقة عشرية
                $remainingBalance = round(max(0.0, $currentBalance - $amount), 2);

                // 2. حساب عدد الدقائق التي يساويها المبلغ بناءً على الأجر بالساعة
                $hourlyRate = $teacher->category ? (float) $teacher->category->egypt_rate : (float) ($teacher->salary ?? 0);
                $availableMinutes = max(0, (int) ($teacher->minutes ?? 0));
                $minutesToDeduct = 0;

                if ($hourlyRate > 0) {
                    $minutesToDeduct = (int) round(($amount / $hourlyRate) * 60);
                    if ($minutesToDeduct > $availableMinutes) {
                        $minutesToDeduct = $availableMinutes;
                    }
                }

                $teacher->update([
                    'balance' => $remainingBalance,
                    'minutes' => max(0, $availableMinutes - $minutesToDeduct),
                ]);

                // 3. إنشاء سجل طلب السحب
                $createData = [
                    'teacher_id' => $teacher->id,
                    'amount' => number_format($amount, 2, '.', ''),
                    'account_number' => $validated['account_number'],
                    'notes' => $validated['notes'] ?? null,
                    'status' => 'pending',
                ];

                if ($hasMinutesDeductedColumn) {
                    $createData['minutes_deducted'] = $minutesToDeduct;
                }

                $withdrawal = WithdrawalRequest::create($createData);

                return [
                    'outcome' => 'created',
                    'withdrawal' => $withdrawal,
                    'remaining_balance' => $remainingBalance,
                ];
            });

            if ($outcome['outcome'] === 'not_found') {
                return response()->json(['status' => false, 'message' => 'بيانات المعلم غير موجودة.'], 404);
            }

            if ($outcome['outcome'] === 'insufficient') {
                return response()->json([
                    'status' => false,
                    'message' => 'رصيدك الحالي لا يكفي لإتمام عملية السحب.',
                    'current_balance' => round((float) $outcome['current_balance'], 2),
                ], 400);
            }

            /** @var WithdrawalRequest $withdrawal */
            $withdrawal = $outcome['withdrawal'];
            $remainingBalance = $outcome['remaining_balance'];

            // ==========================================
            // 🔔 إرسال إشعار لحظي للإدارة بطلب السحب (معزول ضد الأخطاء)
            // ==========================================
            $admins = \App\Models\User::where('role', 'admin')->get();
            if ($admins->count() > 0) {
                $notificationData = [
                    'withdrawal_id' => $withdrawal->id,
                    'teacher_name' => $teacherUser->name,
                    'amount' => $withdrawal->amount,
                    'account' => $withdrawal->account_number,
                ];

                try {
                    \Illuminate\Support\Facades\Notification::send($admins, new \App\Notifications\DynamicNotification(
                        'طلب سحب أرباح جديد 💸',
                        "طلب المعلم {$teacherUser->name} سحب مبلغ {$withdrawal->amount} جنيه.",
                        'new_withdrawal',
                        $notificationData
                    ));
                } catch (\Throwable $e) {
                    Log::warning('Admin Withdrawal Notification Error: '.$e->getMessage());
                }

                try {
                    foreach ($admins as $admin) {
                        broadcast(new \App\Events\WithdrawalRequested($admin->id, $notificationData));
                    }
                } catch (\Throwable $e) {
                    Log::warning('Admin Withdrawal Broadcast Error: '.$e->getMessage());
                }
            }

            return response()->json([
                'status' => true,
                'message' => 'تم إرسال طلب السحب بنجاح وجاري مراجعته.',
                'data' => [
                    'request_id' => $withdrawal->id,
                    'withdrawn_amount' => (string) $withdrawal->amount,
                    'remaining_balance' => round((float) $remainingBalance, 2),
                    'currency' => 'EGP',
                ],
            ], 201);
        } catch (\Throwable $e) {
            Log::error('Withdrawal Request Error: '.$e->getMessage());

            return response()->json(['status' => false, 'message' => 'حدث خطأ أثناء معالجة الطلب: '.$e->getMessage()], 500);
        }
    }

    public function cancelRequest($id)
    {
        $teacherUser = auth()->user();

        try {
            $outcome = DB::transaction(function () use ($teacherUser, $id) {
                $teacher = Teacher::with('category')
                    ->where('user_id', $teacherUser->id)
                    ->lockForUpdate()
                    ->first();

                if (! $teacher) {
                    return ['outcome' => 'teacher_not_found'];
                }

                $withdrawal = WithdrawalRequest::where('id', $id)
                    ->where('teacher_id', $teacher->id)
                    ->lockForUpdate()
                    ->first();

                if (! $withdrawal) {
                    return ['outcome' => 'withdrawal_not_found'];
                }

                if ($withdrawal->status !== 'pending') {
                    return [
                        'outcome' => 'invalid_status',
                        'status' => $withdrawal->status,
                    ];
                }

                $withdrawnAmount = round((float) $withdrawal->amount, 2);
                $minutesToRefund = $withdrawal->resolveMinutesToRefund($teacher);

                $newBalance = round((float) ($teacher->balance ?? 0) + $withdrawnAmount, 2);
                $newMinutes = max(0, (int) ($teacher->minutes ?? 0)) + $minutesToRefund;

                $teacher->update([
                    'balance' => $newBalance,
                    'minutes' => $newMinutes,
                ]);

                $withdrawal->delete();

                return [
                    'outcome' => 'cancelled',
                    'withdrawn_amount' => $withdrawnAmount,
                    'new_balance' => $newBalance,
                ];
            });

            if ($outcome['outcome'] === 'teacher_not_found') {
                return response()->json(['status' => false, 'message' => 'بيانات المعلم غير موجودة.'], 404);
            }

            if ($outcome['outcome'] === 'withdrawal_not_found') {
                return response()->json(['status' => false, 'message' => 'الطلب غير موجود أو لا تملك صلاحية الوصول إليه.'], 404);
            }

            if ($outcome['outcome'] === 'invalid_status') {
                return response()->json(['status' => false, 'message' => 'لا يمكن إلغاء الطلب لأن حالته الحالية: '.$outcome['status']], 400);
            }

            $withdrawnAmount = $outcome['withdrawn_amount'];
            $newBalance = $outcome['new_balance'];

            // ==========================================
            // 🔔 إرسال إشعار لحظي للإدارة بإلغاء الطلب (معزول ضد الأخطاء)
            // ==========================================
            $admins = \App\Models\User::where('role', 'admin')->get();
            if ($admins->count() > 0) {
                $notificationData = [
                    'withdrawal_id' => $id,
                    'teacher_name' => $teacherUser->name,
                    'amount' => $withdrawnAmount,
                ];

                try {
                    \Illuminate\Support\Facades\Notification::send($admins, new \App\Notifications\DynamicNotification(
                        'إلغاء طلب سحب 🔄',
                        "قام المعلم {$teacherUser->name} بالتراجع عن طلب السحب بقيمة {$withdrawnAmount} جنيه.",
                        'withdrawal_cancelled',
                        $notificationData
                    ));
                } catch (\Throwable $e) {
                    Log::warning('Admin Withdrawal Cancel Notification Error: '.$e->getMessage());
                }

                try {
                    foreach ($admins as $admin) {
                        broadcast(new \App\Events\WithdrawalCancelled($admin->id, $notificationData));
                    }
                } catch (\Throwable $e) {
                    Log::warning('Admin Withdrawal Cancel Broadcast Error: '.$e->getMessage());
                }
            }

            return response()->json([
                'status' => true,
                'message' => 'تم إلغاء الطلب وإرجاع الرصيد إلى محفظتك بنجاح.',
                'data' => [
                    'current_balance' => round((float) $newBalance, 2),
                    'currency' => 'EGP',
                ],
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Cancel Withdrawal Error: '.$e->getMessage());

            return response()->json(['status' => false, 'message' => 'حدث خطأ أثناء محاولة إلغاء الطلب.'], 500);
        }
    }

    /**
     * تقرير مفصل لأرباح المعلم حسب منطقة الطلاب (مصر، عرب، أجانب)
     */
    public function earningsReport(Request $request)
    {
        try {
            $teacher = Teacher::where('user_id', auth()->id())->first();

            if (! $teacher) {
                return response()->json(['status' => false, 'message' => 'بيانات المعلم غير موجودة.'], 404);
            }

            // Report logic: Aggregate from call_sessions
            $callSessions = \App\Models\CallSession::where('teacher_id', $teacher->id)
                ->where('status', 'ended')
                ->select(
                    DB::raw("COALESCE(student_region, 'foreign') as region"),
                    DB::raw('SUM(duration_minutes) as total_minutes'),
                    DB::raw('SUM(teacher_earnings) as total_earnings')
                )
                ->groupBy('region')
                ->get();

            // Report logic: Aggregate from slot_bookings
            // Note: slot_bookings belongs to teacher_slot_id, we need to join teacher_slots
            $slotBookings = DB::table('slot_bookings')
                ->join('teacher_slots', 'slot_bookings.teacher_slot_id', '=', 'teacher_slots.id')
                ->where('teacher_slots.teacher_id', $teacher->id)
                ->where('slot_bookings.status', 'completed')
                ->select(
                    DB::raw("COALESCE(slot_bookings.student_region, 'foreign') as region"),
                    DB::raw('SUM(slot_bookings.actual_duration) as total_minutes'),
                    DB::raw('SUM(slot_bookings.teacher_earnings) as total_earnings')
                )
                ->groupBy('region')
                ->get();

            // Merge and calculate totals
            $report = [
                'egypt' => ['total_minutes' => 0, 'total_earnings' => 0.0],
                'arab' => ['total_minutes' => 0, 'total_earnings' => 0.0],
                'foreign' => ['total_minutes' => 0, 'total_earnings' => 0.0],
            ];

            foreach ($callSessions as $session) {
                $region = $session->region;
                if (! isset($report[$region])) {
                    $region = 'foreign';
                }
                $report[$region]['total_minutes'] += (int) $session->total_minutes;
                $report[$region]['total_earnings'] = round($report[$region]['total_earnings'] + (float) $session->total_earnings, 2);
            }

            foreach ($slotBookings as $booking) {
                $region = $booking->region;
                if (! isset($report[$region])) {
                    $region = 'foreign';
                }
                $report[$region]['total_minutes'] += (int) $booking->total_minutes;
                $report[$region]['total_earnings'] = round($report[$region]['total_earnings'] + (float) $booking->total_earnings, 2);
            }

            return response()->json([
                'status' => true,
                'message' => 'تم استرجاع تقرير الأرباح بنجاح.',
                'data' => [
                    'report' => $report,
                    'grand_total_minutes' => array_sum(array_column($report, 'total_minutes')),
                    'grand_total_earnings' => round(array_sum(array_column($report, 'total_earnings')), 2),
                ],
            ]);
        } catch (\Throwable $e) {
            Log::error('Teacher Earnings Report Error: '.$e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'حدث خطأ غير متوقع أثناء تحميل التقرير.',
            ], 500);
        }
    }
}
