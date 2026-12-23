<?php

namespace App\Http\Controllers\web\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Track\StoreTrackRequest;
use App\Http\Requests\Admin\Track\UpdateTrackRequest;
use App\Models\Teacher;
use App\Models\TeacherCategory;
use App\Models\Track;
use App\Services\AuditLogService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class TrackController extends Controller
{
    private const ALLOWED_PER_PAGE = [10, 15, 25, 50];

    public function index(Request $request)
    {
        // 1. Tracks with active teacher counts & full Category catalog
        $tracks = Track::withCount('teachers')
            ->latest('id')
            ->get();

        $categories = TeacherCategory::orderBy('id', 'asc')->get();

        // 2. Accurate SQL KPI Stats (Zero N+1, All EGP)
        $totalTracks = $tracks->count();
        $activeTracks = $tracks->where('status', 'active')->count();
        $stoppedTracks = $tracks->where('status', 'stopped')->count();

        $totalTeachers = Teacher::count();
        $onlineTeachers = Teacher::where('is_online', true)->count();
        $unassignedCategoryTeachers = Teacher::whereNull('category_id')->count();
        $totalTeachersBalance = round((float) Teacher::sum('balance'), 2);
        $totalTeachersMinutes = (int) Teacher::sum('minutes');

        $stats = [
            'total_tracks' => $totalTracks,
            'active_tracks' => $activeTracks,
            'stopped_tracks' => $stoppedTracks,
            'total_teachers' => $totalTeachers,
            'online_teachers' => $onlineTeachers,
            'unassigned_category_teachers' => $unassignedCategoryTeachers,
            'categorized_teachers' => max(0, $totalTeachers - $unassignedCategoryTeachers),
            'total_teachers_balance' => $totalTeachersBalance,
            'total_teachers_minutes' => $totalTeachersMinutes,
        ];

        // 3. Server-Side Filtered & Paginated Teachers Query (Zero N+1)
        $teacherQuery = Teacher::query()
            ->with([
                'user:id,name,email',
                'application',
                'tracks:id,name',
                'category',
            ]);

        // Track filter
        if ($request->filled('track_id') && $request->input('track_id') !== 'all') {
            $trackId = (int) $request->input('track_id');
            if ($trackId > 0) {
                $teacherQuery->whereHas('tracks', function (Builder $tq) use ($trackId) {
                    $tq->where('tracks.id', $trackId);
                });
            }
        }

        // Category filter (specific ID or 'unassigned')
        $categoryFilter = (string) $request->input('category_id', 'all');
        if ($categoryFilter === 'unassigned') {
            $teacherQuery->whereNull('teachers.category_id');
        } elseif ($categoryFilter !== 'all' && ctype_digit($categoryFilter) && (int) $categoryFilter > 0) {
            $teacherQuery->where('teachers.category_id', (int) $categoryFilter);
        }

        // Online status filter
        $onlineFilter = (string) $request->input('online', 'all');
        if ($onlineFilter === 'online') {
            $teacherQuery->where('teachers.is_online', true);
        } elseif ($onlineFilter === 'offline') {
            $teacherQuery->where('teachers.is_online', false);
        }

        // Search filter (#ID / ID, teacher user name/email, application phone/name/email)
        if ($request->filled('search')) {
            $rawSearch = trim((string) $request->input('search'));
            if ($rawSearch !== '') {
                $strippedNumeric = ltrim($rawSearch, '#');
                $isNumericId = ctype_digit($strippedNumeric) && (int) $strippedNumeric > 0;

                $teacherQuery->where(function (Builder $q) use ($rawSearch, $strippedNumeric, $isNumericId) {
                    if ($isNumericId) {
                        $q->orWhere('teachers.id', (int) $strippedNumeric);
                    }

                    $q->orWhereHas('user', function (Builder $uq) use ($rawSearch) {
                        $uq->where(function (Builder $sub) use ($rawSearch) {
                            $sub->where('name', 'like', '%'.$rawSearch.'%')
                                ->orWhere('email', 'like', '%'.$rawSearch.'%');
                        });
                    })->orWhereHas('application', function (Builder $aq) use ($rawSearch) {
                        $aq->where(function (Builder $sub) use ($rawSearch) {
                            $sub->where('phone', 'like', '%'.$rawSearch.'%')
                                ->orWhere('full_name', 'like', '%'.$rawSearch.'%')
                                ->orWhere('email', 'like', '%'.$rawSearch.'%');
                        });
                    });
                });
            }
        }

        $requestedPerPage = (int) $request->input('per_page', 15);
        $perPage = in_array($requestedPerPage, self::ALLOWED_PER_PAGE, true) ? $requestedPerPage : 15;

        $teachers = $teacherQuery
            ->latest('teachers.id')
            ->paginate($perPage)
            ->withQueryString();

        // 4. Clean Structured Payloads (XSS-Safe, Zero Raw Eloquent Models, Zero Legacy USD Salary)
        $tracksPayload = [];
        foreach ($tracks as $track) {
            $iconUrl = $this->formatAssetUrl($track->getRawOriginal('icon'));
            $track->resolved_icon_url = $iconUrl;

            $tracksPayload[$track->id] = [
                'id' => (int) $track->id,
                'name' => (string) $track->name,
                'description' => (string) ($track->description ?? ''),
                'target_group' => $track->target_group ? (string) $track->target_group : '',
                'marketing_value' => $track->marketing_value ? (string) $track->marketing_value : '',
                'status' => (string) $track->status,
                'teachers_count' => (int) ($track->teachers_count ?? 0),
                'icon_url' => $iconUrl,
            ];
        }

        $teachersPayload = [];
        foreach ($teachers->getCollection() as $teacher) {
            $user = $teacher->user;
            $app = $teacher->application;
            $category = $teacher->category;

            $name = (string) ($user?->name ?? $app?->getRawOriginal('full_name') ?? 'معلم #'.$teacher->id);
            $email = (string) ($user?->email ?? $app?->email ?? '');
            $phone = filled($app?->phone) ? (string) $app->phone : null;

            $rawPhoto = $teacher->getRawOriginal('profile_photo_path')
                ?: $app?->getRawOriginal('profile_photo_path');
            $photoUrl = $this->formatAssetUrl($rawPhoto);
            $cvUrl = $this->formatAssetUrl($app?->getRawOriginal('cv_pdf_path'));

            $balanceRaw = round((float) ($teacher->balance ?? 0), 2);
            $minutes = max(0, (int) ($teacher->minutes ?? 0));

            $categoryData = null;
            if ($category) {
                $egRate = round((float) $category->egypt_rate, 2);
                $arRate = round((float) $category->arab_rate, 2);
                $foRate = round((float) $category->foreign_rate, 2);

                $categoryData = [
                    'id' => (int) $category->id,
                    'name' => (string) $category->name,
                    'egypt_rate' => $egRate,
                    'arab_rate' => $arRate,
                    'foreign_rate' => $foRate,
                    'egypt_30m' => round($egRate / 2, 2),
                    'arab_30m' => round($arRate / 2, 2),
                    'foreign_30m' => round($foRate / 2, 2),
                ];
            }

            $assignedTracks = $teacher->tracks->unique('id')->map(fn (Track $t) => [
                'id' => (int) $t->id,
                'name' => (string) $t->name,
            ])->values()->all();

            $languages = $app?->languages;
            if (is_string($languages)) {
                $decoded = json_decode($languages, true);
                $languages = is_array($decoded) ? $decoded : [$languages];
            }
            $languagesList = is_array($languages) ? array_values(array_filter($languages)) : [];

            $mapped = [
                'id' => (int) $teacher->id,
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'photo_url' => $photoUrl,
                'initials' => mb_substr($name, 0, 1, 'UTF-8'),
                'is_online' => (bool) $teacher->is_online,
                'balance_raw' => $balanceRaw,
                'balance_formatted' => number_format($balanceRaw, 2),
                'minutes' => $minutes,
                'category' => $categoryData,
                'track_ids' => array_column($assignedTracks, 'id'),
                'tracks' => $assignedTracks,
                'application' => [
                    'gender' => $app?->gender ?? null,
                    'origin_country' => $app?->origin_country ?? null,
                    'residence_location' => $app?->residence_location ?? null,
                    'qualification' => $app?->qualification ?? null,
                    'languages' => $languagesList,
                    'experience_years' => (int) ($app?->experience_years ?? 0),
                    'work_hours' => (int) ($app?->work_hours ?? 0),
                    'online_experience' => $app?->online_experience ?? null,
                    'tech_skills' => $app?->tech_skills ?? null,
                    'internet_quality' => $app?->internet_quality ?? null,
                    'ijazas_text' => $app?->ijazas_text ?? null,
                    'cv_url' => $cvUrl,
                ],
            ];

            $teacher->display = (object) $mapped;
            $teachersPayload[$teacher->id] = $mapped;
        }

        return view('dashboard.tracks', [
            'tracks' => $tracks,
            'teachers' => $teachers,
            'categories' => $categories,
            'stats' => $stats,
            'tracksPayload' => $tracksPayload,
            'teachersPayload' => $teachersPayload,
            'perPage' => $perPage,
            'allowedPerPage' => self::ALLOWED_PER_PAGE,
        ]);
    }

    public function store(StoreTrackRequest $request)
    {
        $uploadedIconPath = null;

        try {
            $data = $request->validated();

            if ($request->hasFile('icon')) {
                $uploadedIconPath = $request->file('icon')->store('tracks', 'public');
                $data['icon'] = $uploadedIconPath;
            }

            $track = DB::transaction(function () use ($data) {
                return Track::create($data);
            });

            AuditLogService::record(
                'tracks',
                'create',
                "إنشاء مسار تعليمي جديد: {$track->name}",
                $track,
                "المسار: {$track->name}",
                null,
                [
                    'name' => $track->name,
                    'status' => $track->status,
                    'target_group' => $track->target_group,
                ]
            );

            return back()->with('success', 'تم إضافة المسار بنجاح');
        } catch (\Throwable $e) {
            if ($uploadedIconPath) {
                Storage::disk('public')->delete($uploadedIconPath);
            }

            Log::error('Track Store Error', ['error' => $e->getMessage()]);

            return back()->withInput()->with('error', 'حدث خطأ أثناء إضافة المسار');
        }
    }

    public function update(UpdateTrackRequest $request, Track $track)
    {
        $newIconPath = null;
        $oldIconPath = $track->getRawOriginal('icon');

        try {
            $data = $request->validated();

            // Preserve target_group & marketing_value if omitted (e.g. quick status toggle)
            if (! $request->exists('target_group')) {
                unset($data['target_group']);
            }
            if (! $request->exists('marketing_value')) {
                unset($data['marketing_value']);
            }

            if ($request->hasFile('icon')) {
                $newIconPath = $request->file('icon')->store('tracks', 'public');
                $data['icon'] = $newIconPath;
            } else {
                unset($data['icon']);
            }

            $oldSnapshot = [
                'name' => $track->name,
                'status' => $track->status,
                'target_group' => $track->target_group,
            ];

            $updatedTrack = DB::transaction(function () use ($track, $data) {
                $lockedTrack = Track::whereKey($track->id)->lockForUpdate()->firstOrFail();
                $lockedTrack->update($data);

                return $lockedTrack->fresh();
            });

            AuditLogService::record(
                'tracks',
                'update',
                "تحديث بيانات المسار التعليمي: {$updatedTrack->name}",
                $updatedTrack,
                "المسار: {$updatedTrack->name}",
                $oldSnapshot,
                [
                    'name' => $updatedTrack->name,
                    'status' => $updatedTrack->status,
                    'target_group' => $updatedTrack->target_group,
                ]
            );

            // Only delete old icon strictly AFTER transaction commit succeeds
            if ($newIconPath && $oldIconPath && ! filter_var($oldIconPath, FILTER_VALIDATE_URL)) {
                Storage::disk('public')->delete(ltrim($oldIconPath, '/'));
            }

            return back()->with('success', 'تم تعديل المسار بنجاح');
        } catch (\Throwable $e) {
            if ($newIconPath) {
                Storage::disk('public')->delete($newIconPath);
            }

            Log::error('Track Update Error', [
                'track_id' => $track->id,
                'error' => $e->getMessage(),
            ]);

            return back()->withInput()->with('error', 'حدث خطأ أثناء تعديل المسار');
        }
    }

    public function destroy(Track $track)
    {
        try {
            $result = DB::transaction(function () use ($track) {
                $lockedTrack = Track::whereKey($track->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                // Block deletion if active (non-soft-deleted) teachers are still assigned
                if ($lockedTrack->teachers()->exists()) {
                    return ['outcome' => 'has_teachers', 'old_icon' => null];
                }

                $oldIcon = $lockedTrack->getRawOriginal('icon');
                $snapshot = [
                    'id' => (int) $lockedTrack->id,
                    'name' => (string) $lockedTrack->name,
                    'status' => (string) $lockedTrack->status,
                ];

                // Safely detach any lingering pivot references (e.g. from soft-deleted teachers/applications)
                $lockedTrack->teacherApplications()->detach();
                $lockedTrack->delete();

                return ['outcome' => 'deleted', 'old_icon' => $oldIcon, 'snapshot' => $snapshot];
            });

            if ($result['outcome'] === 'has_teachers') {
                return back()->with('error', 'عفواً، لا يمكن حذف هذا المسار لارتباطه بمعلمين حاليين. يمكنك بدلاً من ذلك تغيير حالته إلى "متوقف".');
            }

            // Delete icon strictly AFTER transaction commits
            $oldIcon = $result['old_icon'];
            if ($oldIcon && ! filter_var($oldIcon, FILTER_VALIDATE_URL)) {
                Storage::disk('public')->delete(ltrim($oldIcon, '/'));
            }

            $snapshot = $result['snapshot'] ?? ['name' => $track->name];
            AuditLogService::record(
                'tracks',
                'delete',
                "حذف المسار التعليمي: {$snapshot['name']}",
                $track,
                "المسار: {$snapshot['name']}",
                $snapshot,
                null
            );

            return back()->with('success', 'تم حذف المسار بنجاح');
        } catch (\Throwable $e) {
            Log::error('Track Delete Error', [
                'track_id' => $track->id,
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'حدث خطأ أثناء محاولة حذف المسار');
        }
    }

    public function updateTeacherTracks(Request $request, Teacher $teacher)
    {
        $validated = $request->validate([
            'tracks' => ['required', 'array', 'min:1'],
            'tracks.*' => ['integer', 'exists:tracks,id'],
        ], [
            'tracks.required' => 'يرجى تحديد مسار واحد على الأقل للمعلم.',
            'tracks.array' => 'صيغة المسارات المحددة غير صالحة.',
            'tracks.min' => 'يجب اختيار مسار واحد على الأقل للمعلم.',
            'tracks.*.exists' => 'أحد المسارات المختارة غير موجود.',
        ]);

        try {
            $normalizedTrackIds = array_values(array_unique(array_map('intval', $validated['tracks'])));
            $oldTrackIds = $teacher->tracks()->pluck('tracks.id')->map(fn ($id) => (int) $id)->unique()->values()->all();

            $synced = DB::transaction(function () use ($teacher, $normalizedTrackIds) {
                $lockedTeacher = Teacher::whereKey($teacher->id)->lockForUpdate()->firstOrFail();

                if (! $lockedTeacher->teacher_application_id) {
                    return false;
                }

                $lockedTeacher->tracks()->sync($normalizedTrackIds);

                return true;
            });

            if (! $synced) {
                return back()->with('error', 'تعذر تحديث المسارات لعدم وجود طلب انضمام مرتبط بهذا المعلم.');
            }

            $teacherName = (string) ($teacher->user?->name ?? "معلم #{$teacher->id}");
            AuditLogService::record(
                'tracks',
                'assign',
                "تحديث المسارات المسندة للمعلم: {$teacherName}",
                $teacher,
                "المعلم: {$teacherName}",
                ['track_ids' => $oldTrackIds],
                ['track_ids' => $normalizedTrackIds]
            );

            return back()->with('success', 'تم تحديث المسارات المسندة للمعلم بنجاح.');
        } catch (\Throwable $e) {
            Log::error('Update Teacher Tracks Error', [
                'teacher_id' => $teacher->id,
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'حدث خطأ أثناء محاولة تحديث مسارات المعلم.');
        }
    }

    private function formatAssetUrl(?string $rawPath): ?string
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
