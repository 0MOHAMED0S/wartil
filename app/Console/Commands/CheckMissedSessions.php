<?php

namespace App\Console\Commands;

use App\Models\SlotBooking;
use App\Models\TeacherSlot;
use App\Models\User;
use App\Models\UserPackage;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CheckMissedSessions extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'bookings:check-missed';

    /**
     * The console command description.
     */
    protected $description = 'التحقق من الحصص الفائتة أو المعلقة وإعادة الدقائق للطلاب';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $now = Carbon::now();
        // فترة السماح: 15 دقيقة بعد موعد انتهاء الحصة
        $gracePeriodMinutes = 15;

        // 1. جلب الحجوزات المعلقة (مجدولة أو مستمرة) ولم يتم إنهاؤها
        $missedBookings = SlotBooking::with('slot')
            ->whereIn('status', ['scheduled', 'ongoing'])
            ->get();

        $processedCount = 0;

        foreach ($missedBookings as $booking) {
            $slot = $booking->slot;

            // تخطي إذا كان الموعد محذوفاً لسبب ما
            if (! $slot) {
                continue;
            }

            // حساب وقت انتهاء الحصة وإضافة فترة السماح
            $resolvedEndTime = $slot->endDateTime();
            if (! $resolvedEndTime) {
                continue;
            }

            $slotEndTime = $resolvedEndTime->copy()->addMinutes($gracePeriodMinutes);

            // إذا كان الوقت الحالي قد تجاوز وقت انتهاء الحصة + 15 دقيقة
            if ($now->greaterThan($slotEndTime)) {

                DB::beginTransaction();
                try {
                    $lockedBooking = SlotBooking::whereKey($booking->id)
                        ->lockForUpdate()
                        ->first();

                    if (! $lockedBooking || ! in_array($lockedBooking->status, ['scheduled', 'ongoing'], true)) {
                        DB::rollBack();

                        continue;
                    }

                    $lockedSlot = TeacherSlot::whereKey($slot->id)->lockForUpdate()->first();

                    // أ. إعادة الدقائق المخصومة لرصيد الطالب (أو حساب ولي الأمر للتابع)
                    $refundMinutes = (int) ($lockedBooking->deducted_minutes ?? 0);

                    if ($refundMinutes > 0) {
                        $studentId = (int) $lockedBooking->user_id;
                        $studentUser = User::find($studentId);
                        $ownerId = $studentUser ? $studentUser->accountOwner()->id : $studentId;
                        $userIds = array_unique([$studentId, $ownerId]);

                        // 1. Prefer an active, unexpired package (student's own first, then parent's)
                        $userPackage = UserPackage::whereIn('user_id', $userIds)
                            ->whereIn('status', ['active', 'Active'])
                            ->where(function ($q) use ($now) {
                                $q->where('expires_at', '>', $now)->orWhereNull('expires_at');
                            })
                            ->orderByRaw('CASE WHEN user_id = ? THEN 1 ELSE 2 END', [$studentId])
                            ->orderBy('expires_at', 'desc')
                            ->orderBy('id', 'desc')
                            ->lockForUpdate()
                            ->first();

                        if ($userPackage) {
                            $userPackage->increment('remaining_minutes', $refundMinutes);
                        } else {
                            // 2. Otherwise reactivate an unexpired exhausted package, or fall back to latest package
                            $exhaustedPackage = UserPackage::whereIn('user_id', $userIds)
                                ->whereIn('status', ['exhausted', 'Exhausted', 'active', 'Active'])
                                ->where(function ($q) use ($now) {
                                    $q->where('expires_at', '>', $now)->orWhereNull('expires_at');
                                })
                                ->orderByRaw('CASE WHEN user_id = ? THEN 1 ELSE 2 END', [$studentId])
                                ->orderBy('id', 'desc')
                                ->lockForUpdate()
                                ->first();

                            if (! $exhaustedPackage) {
                                $exhaustedPackage = UserPackage::whereIn('user_id', $userIds)
                                    ->orderByRaw('CASE WHEN user_id = ? THEN 1 ELSE 2 END', [$studentId])
                                    ->latest('id')
                                    ->lockForUpdate()
                                    ->first();
                            }

                            if ($exhaustedPackage) {
                                $exhaustedPackage->update([
                                    'remaining_minutes' => $exhaustedPackage->remaining_minutes + $refundMinutes,
                                    'status' => 'active',
                                ]);
                            }
                        }
                    }

                    // ب. تغيير حالة الحجز إلى (فائتة / missed)
                    $lockedBooking->update([
                        'status' => 'missed',
                        'ended_at' => $now, // توثيق وقت إغلاق الحصة من قبل النظام
                    ]);

                    // ج. تحرير الموعد لكي لا يبقى معلقاً في جدول المعلم
                    if ($lockedSlot) {
                        $lockedSlot->update(['is_booked' => false]);
                    }

                    DB::commit();
                    $processedCount++;

                    Log::info("System Cron: Missed session processed. Booking ID {$lockedBooking->id}. Refunded {$refundMinutes} mins to Student {$lockedBooking->user_id}.");

                } catch (\Throwable $e) {
                    DB::rollBack();
                    Log::error("System Cron Error (Booking ID {$booking->id}): ".$e->getMessage());
                }
            }
        }

        $this->info("تم الانتهاء من فحص الحجوزات. عدد الحصص الفائتة التي عولجت: {$processedCount}");
    }
}
