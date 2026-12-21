<?php

namespace App\Http\Controllers\web\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Package\StorePackageRequest;
use App\Http\Requests\Admin\Package\UpdatePackageRequest;
use App\Models\Package;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PackageController extends Controller
{
    public function index()
    {
        try {
            // جلب الباقات مع عدد المشتركين الحقيقيين في كل باقة
            $packages = Package::withCount(['userPackages as subscribers_count'])
                ->latest()
                ->get();

            $totalPackages    = $packages->count();
            $activePackages   = $packages->where('status', 'active')->count();
            $inactivePackages = $packages->where('status', 'inactive')->count();

            // إجمالي المشتركين الحقيقيين (Unique Users) في كل الباقات النشطة
            $totalSubscribers = \App\Models\UserPackage::distinct('user_id')->count();

            return view('dashboard.packages', compact(
                'packages',
                'totalPackages',
                'activePackages',
                'inactivePackages',
                'totalSubscribers'
            ));
        } catch (\Throwable $e) {
            Log::error('Packages Index Error: ' . $e->getMessage());
            return back()->with('error', 'حدث خطأ أثناء تحميل الباقات');
        }
    }

    public function store(StorePackageRequest $request)
    {
        try {
            $data = $request->validated();
            $data['show_in_egypt'] = $request->has('show_in_egypt');
            $data['show_in_arab'] = $request->has('show_in_arab');
            $data['show_in_foreign'] = $request->has('show_in_foreign');
            $data['status'] = 'active';

            $package = Package::create($data);

            AuditLogService::record(
                'packages',
                'create',
                "إنشاء باقة جديدة: {$package->name}",
                $package,
                "الباقة: {$package->name}",
                null,
                [
                    'name' => $package->name,
                    'egypt_price' => $package->egypt_price,
                    'arab_price' => $package->arab_price,
                    'foreign_price' => $package->foreign_price,
                    'base_minutes' => $package->base_minutes,
                    'bonus_minutes' => $package->bonus_minutes,
                    'validity_days' => $package->validity_days,
                    'status' => $package->status,
                ]
            );

            return redirect()
                ->route('packages.index')
                ->with('success', 'تم إنشاء الباقة بنجاح');
        } catch (\Throwable $e) {
            Log::error('Package Store Error', [
                'data'    => $request->validated(),
                'message' => $e->getMessage(),
            ]);

            return back()
                ->withInput()
                ->with('error', 'حدث خطأ أثناء إنشاء الباقة');
        }
    }

    public function update(UpdatePackageRequest $request, Package $package)
    {
        try {
            $data = $request->validated();
            
            // Only update checkboxes if this is a full form submission
            if ($request->has('is_full_update')) {
                $data['show_in_egypt'] = $request->has('show_in_egypt') ? 1 : 0;
                $data['show_in_arab'] = $request->has('show_in_arab') ? 1 : 0;
                $data['show_in_foreign'] = $request->has('show_in_foreign') ? 1 : 0;
            } else {
                // Handle individual toggles
                if ($request->has('toggle_show_in_egypt')) {
                    $data['show_in_egypt'] = $request->has('show_in_egypt') ? 1 : 0;
                }
                if ($request->has('toggle_show_in_arab')) {
                    $data['show_in_arab'] = $request->has('show_in_arab') ? 1 : 0;
                }
                if ($request->has('toggle_show_in_foreign')) {
                    $data['show_in_foreign'] = $request->has('show_in_foreign') ? 1 : 0;
                }
            }

            $oldSnapshot = [
                'name' => $package->name,
                'egypt_price' => $package->egypt_price,
                'arab_price' => $package->arab_price,
                'foreign_price' => $package->foreign_price,
                'discount' => $package->discount,
                'base_minutes' => $package->base_minutes,
                'bonus_minutes' => $package->bonus_minutes,
                'validity_days' => $package->validity_days,
                'status' => $package->status,
            ];

            \Illuminate\Support\Facades\Log::info('Package Update Data', ['id' => $package->id, 'data' => $data]);
            $package->forceFill($data)->save();

            AuditLogService::record(
                'packages',
                'update',
                "تحديث بيانات الباقة: {$package->name}",
                $package,
                "الباقة: {$package->name}",
                $oldSnapshot,
                [
                    'name' => $package->name,
                    'egypt_price' => $package->egypt_price,
                    'arab_price' => $package->arab_price,
                    'foreign_price' => $package->foreign_price,
                    'discount' => $package->discount,
                    'base_minutes' => $package->base_minutes,
                    'bonus_minutes' => $package->bonus_minutes,
                    'validity_days' => $package->validity_days,
                    'status' => $package->status,
                ]
            );

            return redirect()
                ->route('packages.index')
                ->with('success', 'تم تحديث الباقة بنجاح');
        } catch (\Throwable $e) {
            Log::error('Package Update Error', [
                'package_id' => $package->id,
                'data'       => $request->validated(),
                'message'    => $e->getMessage(),
            ]);

            return back()
                ->withInput()
                ->with('error', 'حدث خطأ أثناء تحديث الباقة');
        }
    }

    /**
     * حذف الباقة فقط إذا لم تكن مرتبطة بأي مستخدمين
     */
    public function destroy(Package $package)
    {
        try {
            // التحقق مما إذا كانت الباقة مستخدمة (مرتبطة بجدول user_packages)
            if ($package->userPackages()->exists()) {
                return back()->with('error', 'عفواً، لا يمكن حذف هذه الباقة لوجود مشتركين (حاليين أو سابقين) مرتبطين بها. بدلاً من ذلك، يمكنك تغيير حالتها إلى "معطلة".');
            }

            // إذا كان لديك جدول آخر مثل الطلبات (orders) يمكنك إضافة الشرط أيضاً:
            // if ($package->orders()->exists()) { ... }

            $snapshot = [
                'id' => (int) $package->id,
                'name' => (string) $package->name,
                'egypt_price' => $package->egypt_price,
                'status' => $package->status,
            ];

            // إذا لم تكن مرتبطة بأي شيء، قم بحذفها
            $package->delete();

            AuditLogService::record(
                'packages',
                'delete',
                "حذف الباقة: {$snapshot['name']}",
                $package,
                "الباقة: {$snapshot['name']}",
                $snapshot,
                null
            );

            return redirect()
                ->route('packages.index')
                ->with('success', 'تم حذف الباقة بنجاح من النظام');

        } catch (\Throwable $e) {
            Log::error('Package Delete Error', [
                'package_id' => $package->id,
                'message'    => $e->getMessage(),
            ]);

            return back()->with('error', 'حدث خطأ غير متوقع أثناء محاولة حذف الباقة');
        }
    }
}
