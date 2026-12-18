<?php

namespace App\Http\Controllers\web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Teacher;
use App\Models\TeacherCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class TeacherCategoryController extends Controller
{
    public function index()
    {
        $categories = TeacherCategory::query()
            ->withCount('teachers')
            ->with([
                'teachers' => fn ($q) => $q
                    ->with(['user:id,name,email', 'application:id,full_name,email,phone,profile_photo_path'])
                    ->orderByDesc('is_online')
                    ->orderBy('id', 'asc'),
            ])
            ->orderBy('id', 'asc')
            ->get();

        $totalCategories = $categories->count();
        $totalAssignedTeachers = Teacher::whereNotNull('category_id')->count();
        $unassignedTeachersCount = Teacher::whereNull('category_id')->count();

        $avgEgyptRate = $totalCategories > 0 ? round((float) $categories->avg('egypt_rate'), 2) : 0.0;
        $avgArabRate = $totalCategories > 0 ? round((float) $categories->avg('arab_rate'), 2) : 0.0;
        $avgForeignRate = $totalCategories > 0 ? round((float) $categories->avg('foreign_rate'), 2) : 0.0;

        $highestCategory = $categories
            ->sortByDesc(fn (TeacherCategory $cat) => (float) $cat->foreign_rate + (float) $cat->arab_rate + (float) $cat->egypt_rate)
            ->first();

        $stats = [
            'total_categories' => $totalCategories,
            'total_assigned_teachers' => $totalAssignedTeachers,
            'unassigned_teachers_count' => $unassignedTeachersCount,
            'avg_egypt_rate' => $avgEgyptRate,
            'avg_arab_rate' => $avgArabRate,
            'avg_foreign_rate' => $avgForeignRate,
            'highest_category_name' => $highestCategory?->name,
            'highest_category_max_rate' => $highestCategory
                ? round(max((float) $highestCategory->egypt_rate, (float) $highestCategory->arab_rate, (float) $highestCategory->foreign_rate), 2)
                : 0.0,
        ];

        // Clean XSS-safe payload for Edit, Delete, and Category Teachers Modals (avoids Teacher::$appends N+1)
        $categoriesPayload = $categories->mapWithKeys(function (TeacherCategory $category) {
            $egyptRate = round((float) $category->egypt_rate, 2);
            $arabRate = round((float) $category->arab_rate, 2);
            $foreignRate = round((float) $category->foreign_rate, 2);

            $teachersList = $category->teachers->map(function (Teacher $teacher) {
                $name = $teacher->user?->name
                    ?? $teacher->application?->name
                    ?? ('معلم #'.$teacher->id);
                $email = $teacher->user?->email
                    ?? $teacher->application?->email
                    ?? '';
                $phone = $teacher->application?->phone
                    ?? ($teacher->getAttributes()['phone'] ?? null);

                $rawPhoto = $teacher->getRawOriginal('profile_photo_path')
                    ?: $teacher->application?->getRawOriginal('profile_photo_path');

                return [
                    'id' => (int) $teacher->id,
                    'name' => (string) $name,
                    'email' => (string) $email,
                    'phone' => $phone ? (string) $phone : '',
                    'photo_url' => $this->formatProfilePhotoUrl($rawPhoto),
                    'initials' => mb_substr((string) $name, 0, 1, 'UTF-8'),
                    'is_online' => (bool) $teacher->is_online,
                    'balance' => round((float) ($teacher->balance ?? 0), 2),
                    'minutes' => (int) ($teacher->minutes ?? 0),
                ];
            })->values()->all();

            return [
                $category->id => [
                    'id' => (int) $category->id,
                    'name' => (string) $category->name,
                    'egypt_rate' => $egyptRate,
                    'arab_rate' => $arabRate,
                    'foreign_rate' => $foreignRate,
                    'egypt_half_rate' => round($egyptRate / 2, 2),
                    'arab_half_rate' => round($arabRate / 2, 2),
                    'foreign_half_rate' => round($foreignRate / 2, 2),
                    'teachers_count' => (int) $category->teachers_count,
                    'teachers' => $teachersList,
                ],
            ];
        })->all();

        return view('dashboard.teacher_categories', compact('categories', 'stats', 'categoriesPayload'));
    }

    public function store(Request $request)
    {
        if (is_string($request->input('name'))) {
            $request->merge(['name' => trim($request->input('name'))]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('teacher_categories', 'name')],
            'egypt_rate' => ['required', 'numeric', 'min:0', 'max:100000'],
            'arab_rate' => ['required', 'numeric', 'min:0', 'max:100000'],
            'foreign_rate' => ['required', 'numeric', 'min:0', 'max:100000'],
        ], $this->validationMessages());

        TeacherCategory::create([
            'name' => $validated['name'],
            'egypt_rate' => round((float) $validated['egypt_rate'], 2),
            'arab_rate' => round((float) $validated['arab_rate'], 2),
            'foreign_rate' => round((float) $validated['foreign_rate'], 2),
        ]);

        return redirect()->back()->with('success', 'تم إضافة الفئة بنجاح');
    }

    public function update(Request $request, $id)
    {
        $category = TeacherCategory::findOrFail($id);

        if (is_string($request->input('name'))) {
            $request->merge(['name' => trim($request->input('name'))]);
        }

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('teacher_categories', 'name')->ignore($category->id),
            ],
            'egypt_rate' => ['required', 'numeric', 'min:0', 'max:100000'],
            'arab_rate' => ['required', 'numeric', 'min:0', 'max:100000'],
            'foreign_rate' => ['required', 'numeric', 'min:0', 'max:100000'],
        ], $this->validationMessages());

        $category->update([
            'name' => $validated['name'],
            'egypt_rate' => round((float) $validated['egypt_rate'], 2),
            'arab_rate' => round((float) $validated['arab_rate'], 2),
            'foreign_rate' => round((float) $validated['foreign_rate'], 2),
        ]);

        return redirect()->back()->with('success', 'تم تحديث الفئة بنجاح');
    }

    public function destroy($id)
    {
        try {
            $outcome = DB::transaction(function () use ($id) {
                $category = TeacherCategory::whereKey($id)->lockForUpdate()->firstOrFail();

                if ($category->teachers()->count() > 0) {
                    return ['outcome' => 'has_active_teachers'];
                }

                // Nullify soft-deleted teachers' nullable category_id before deleting to prevent FK errors
                Teacher::onlyTrashed()
                    ->where('category_id', $category->id)
                    ->update(['category_id' => null]);

                $category->delete();

                return ['outcome' => 'deleted'];
            });

            if ($outcome['outcome'] === 'has_active_teachers') {
                return redirect()->back()->with('error', 'لا يمكن حذف الفئة لوجود معلمين مرتبطين بها.');
            }

            return redirect()->back()->with('success', 'تم حذف الفئة بنجاح');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Delete TeacherCategory Error: '.$e->getMessage(), ['category_id' => $id]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء حذف الفئة. يرجى المحاولة مرة أخرى.');
        }
    }

    private function validationMessages(): array
    {
        return [
            'name.required' => 'اسم الفئة مطلوب.',
            'name.max' => 'اسم الفئة يجب ألا يتجاوز 255 حرفاً.',
            'name.unique' => 'يوجد فئة أخرى بنفس هذا الاسم بالفعل.',
            'egypt_rate.required' => 'سعر الساعة للمصريين مطلوب.',
            'egypt_rate.numeric' => 'سعر الساعة للمصريين يجب أن يكون رقماً صحيحاً.',
            'egypt_rate.min' => 'سعر الساعة للمصريين لا يمكن أن يكون سالباً.',
            'egypt_rate.max' => 'سعر الساعة للمصريين يتجاوز الحد الأقصى المسموح به.',
            'arab_rate.required' => 'سعر الساعة للعرب مطلوب.',
            'arab_rate.numeric' => 'سعر الساعة للعرب يجب أن يكون رقماً صحيحاً.',
            'arab_rate.min' => 'سعر الساعة للعرب لا يمكن أن يكون سالباً.',
            'arab_rate.max' => 'سعر الساعة للعرب يتجاوز الحد الأقصى المسموح به.',
            'foreign_rate.required' => 'سعر الساعة لغير العرب مطلوب.',
            'foreign_rate.numeric' => 'سعر الساعة لغير العرب يجب أن يكون رقماً صحيحاً.',
            'foreign_rate.min' => 'سعر الساعة لغير العرب لا يمكن أن يكون سالباً.',
            'foreign_rate.max' => 'سعر الساعة لغير العرب يتجاوز الحد الأقصى المسموح به.',
        ];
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
}
