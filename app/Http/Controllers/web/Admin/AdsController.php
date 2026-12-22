<?php

namespace App\Http\Controllers\web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ad;
use App\Models\User;
use App\Models\UserDeviceToken;
use App\Services\AuditLogService;
use App\Services\NotificationCenterService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class AdsController extends Controller
{
    public function index()
    {
        try {
            $ads = Ad::latest()->get();

            return view('dashboard.ads', compact('ads'));
        } catch (\Throwable $e) {
            Log::error('Failed to fetch ads: '.$e->getMessage());

            return back()->with('error', 'فشل تحميل الإعلانات.');
        }
    }

    public function store(Request $request)
    {
        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg,webp|max:2048',
            'link' => 'nullable|url',
            'notify_users' => 'nullable|boolean',
            'notification_title' => 'nullable|string|max:120',
            'notification_body' => 'nullable|string|max:500',
        ]);

        try {
            $data = $request->only(['link']);

            if ($request->hasFile('image')) {
                $data['image'] = $request->file('image')->store('ads', 'public');
            }

            $data['status'] = 'active';
            $ad = Ad::create($data);

            AuditLogService::record(
                'ads',
                'create',
                "إنشاء بنر إعلاني جديد #{$ad->id}",
                $ad,
                "إعلان #{$ad->id}",
                null,
                [
                    'link' => $ad->link,
                    'status' => $ad->status,
                ]
            );

            $shouldNotify = $request->has('notify_users')
                ? $request->boolean('notify_users')
                : true;

            if ($shouldNotify && $ad->status === 'active') {
                try {
                    $adTitle = trim((string) $request->input('notification_title', '')) ?: 'إعلان وعرض جديد في ورتّل 📢';
                    $adBody = trim((string) $request->input('notification_body', '')) ?: 'تعرّف على أحدث العروض والإعلانات المتاحة الآن داخل تطبيق ورتّل.';
                    $adImageUrl = $ad->image
                        ? (filter_var($ad->image, FILTER_VALIDATE_URL) ? $ad->image : asset('storage/'.ltrim((string) $ad->image, '/')))
                        : null;
                    $notificationCenter = app(NotificationCenterService::class);

                    User::query()
                        ->where('role', 'student')
                        ->select('id')
                        ->chunkById(200, function ($students) use ($notificationCenter, $ad, $adTitle, $adBody, $adImageUrl) {
                            $notificationCenter->notifyUsers(
                                $students->pluck('id')->all(),
                                'new_ad',
                                $adTitle,
                                $adBody,
                                [
                                    'target_id' => (string) $ad->id,
                                    'ad_id' => (int) $ad->id,
                                    'action_url' => (string) ($ad->link ?? ''),
                                ],
                                [
                                    'channel_id' => 'wartil_general',
                                    'image_url' => $adImageUrl,
                                    'app_type' => UserDeviceToken::APP_STUDENT,
                                ]
                            );
                        });
                } catch (\Throwable $notifyException) {
                    Log::warning('New Ad Notification Dispatch Error', [
                        'ad_id' => $ad->id,
                        'error' => $notifyException->getMessage(),
                    ]);
                }
            }

            return back()->with('success', 'تم إضافة البنر الإعلاني بنجاح');
        } catch (\Throwable $e) {
            Log::error('Ad Store Error: '.$e->getMessage());

            return back()->with('error', 'فشل إضافة الإعلان.');
        }
    }

    public function update(Request $request, Ad $ad)
    {
        $request->validate([
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'link' => 'nullable|url',
            'status' => 'required|in:active,inactive',
        ]);

        try {
            $data = $request->only(['link', 'status']);

            if ($request->hasFile('image')) {
                if ($ad->image) {
                    Storage::disk('public')->delete($ad->image);
                }
                $data['image'] = $request->file('image')->store('ads', 'public');
            }

            $oldSnapshot = [
                'link' => $ad->link,
                'status' => $ad->status,
            ];

            $ad->update($data);

            AuditLogService::record(
                'ads',
                'update',
                "تحديث البنر الإعلاني #{$ad->id}",
                $ad,
                "إعلان #{$ad->id}",
                $oldSnapshot,
                [
                    'link' => $ad->link,
                    'status' => $ad->status,
                ]
            );

            return back()->with('success', 'تم تحديث الإعلان بنجاح');
        } catch (\Throwable $e) {
            Log::error('Ad Update Error: '.$e->getMessage());

            return back()->with('error', 'فشل تحديث الإعلان.');
        }
    }

    public function destroy(Ad $ad)
    {
        try {
            if ($ad->image) {
                Storage::disk('public')->delete($ad->image);
            }

            $snapshot = [
                'id' => (int) $ad->id,
                'link' => $ad->link,
                'status' => $ad->status,
            ];

            $ad->delete();

            AuditLogService::record(
                'ads',
                'delete',
                "حذف البنر الإعلاني #{$snapshot['id']}",
                $ad,
                "إعلان #{$snapshot['id']}",
                $snapshot,
                null
            );

            return back()->with('success', 'تم حذف الإعلان بنجاح');
        } catch (\Throwable $e) {
            Log::error('Failed to delete ad: '.$e->getMessage());

            return back()->with('error', 'حدث خطأ أثناء محاولة الحذف');
        }
    }
}
