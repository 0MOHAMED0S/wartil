<?php

namespace App\Http\Controllers\web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Services\PermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DepartmentController extends Controller
{
    public function __construct(
        private readonly PermissionService $permissionService
    ) {}

    public function store(Request $request)
    {
        $this->permissionService->authorizeOrAbort($request->user(), 'supervisors', 'manage_departments');

        $request->merge([
            'name' => trim((string) $request->input('name', '')),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:150', Rule::unique('departments', 'name')],
            'description' => ['nullable', 'string', 'max:1000'],
            'manager_id' => ['nullable', 'integer', 'exists:users,id'],
        ], [
            'name.required' => 'اسم القسم مطلوب.',
            'name.unique' => 'يوجد قسم مسجل بنفس هذا الاسم بالفعل.',
        ]);

        $department = Department::create([
            'name' => $validated['name'],
            'slug' => $this->generateUniqueSlug($validated['name']),
            'description' => $validated['description'] ?? null,
            'manager_id' => $validated['manager_id'] ?? null,
            'status' => 'active',
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => 'تم إنشاء القسم بنجاح.',
                'department' => $department,
            ], 201);
        }

        return redirect()
            ->route('admin.supervisors.index', ['tab' => 'departments'])
            ->with('success', 'تم إنشاء القسم بنجاح.');
    }

    public function update(Request $request, Department $department)
    {
        $this->permissionService->authorizeOrAbort($request->user(), 'supervisors', 'manage_departments');

        $request->merge([
            'name' => trim((string) $request->input('name', '')),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:150', Rule::unique('departments', 'name')->ignore($department->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'manager_id' => ['nullable', 'integer', 'exists:users,id'],
        ], [
            'name.required' => 'اسم القسم مطلوب.',
            'name.unique' => 'يوجد قسم مسجل بنفس هذا الاسم بالفعل.',
        ]);

        $department->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'manager_id' => $validated['manager_id'] ?? null,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => 'تم تحديث بيانات القسم بنجاح.',
                'department' => $department->fresh(),
            ]);
        }

        return redirect()
            ->route('admin.supervisors.index', ['tab' => 'departments'])
            ->with('success', 'تم تحديث بيانات القسم بنجاح.');
    }

    public function toggleStatus(Request $request, Department $department)
    {
        $this->permissionService->authorizeOrAbort($request->user(), 'supervisors', 'manage_departments');

        $nextStatus = $department->status === 'active' ? 'archived' : 'active';
        $department->update(['status' => $nextStatus]);

        $message = $nextStatus === 'archived'
            ? 'تمت أرشفة القسم بنجاح.'
            : 'تم استعادة القسم وتفعيله بنجاح.';

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => $message,
                'department_status' => $nextStatus,
            ]);
        }

        return redirect()
            ->route('admin.supervisors.index', ['tab' => 'departments'])
            ->with('success', $message);
    }

    public function destroy(Request $request, Department $department)
    {
        $this->permissionService->authorizeOrAbort($request->user(), 'supervisors', 'manage_departments');

        $result = DB::transaction(function () use ($department) {
            $locked = Department::whereKey($department->id)->lockForUpdate()->firstOrFail();

            $supervisorsCount = $locked->supervisors()->count();
            $rolesCount = $locked->roles()->count();

            if ($supervisorsCount > 0 || $rolesCount > 0) {
                return [
                    'deleted' => false,
                    'message' => "لا يمكن حذف هذا القسم لارتباطه بـ ({$supervisorsCount} مشرف و {$rolesCount} قالب دور). يمكنك أرشفته بدلاً من الحذف للحفاظ على السجلات.",
                ];
            }

            $locked->delete();

            return [
                'deleted' => true,
                'message' => 'تم حذف القسم نهائياً بنجاح.',
            ];
        });

        if (! $result['deleted']) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $result['message'],
                ], 422);
            }

            return redirect()
                ->route('admin.supervisors.index', ['tab' => 'departments'])
                ->with('error', $result['message']);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => $result['message'],
            ]);
        }

        return redirect()
            ->route('admin.supervisors.index', ['tab' => 'departments'])
            ->with('success', $result['message']);
    }

    private function generateUniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        if ($base === '') {
            $base = 'dept-'.Str::lower(Str::random(6));
        }

        $slug = $base;
        $counter = 2;

        while (Department::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
