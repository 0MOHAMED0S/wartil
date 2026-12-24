<?php

namespace App\Http\Controllers\web\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ApproveTeacherRequest;
use App\Models\Teacher_application;
use App\Models\User;
use App\Models\UserDeviceToken;
use App\Services\AuditLogService;
use App\Services\DataScopeService;
use App\Services\NotificationCenterService;
use App\Services\SensitiveDataService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class TeacherController extends Controller
{
    public function __construct(
        private readonly DataScopeService $dataScope,
        private readonly SensitiveDataService $sensitiveData,
        private readonly AuditLogService $auditLog
    ) {}

    /**
     * Normalize a raw storage path stored in the database for the public disk.
     */
    private function normalizeStoragePath(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        $path = trim($path);
        if ($path === '') {
            return null;
        }

        if (filter_var($path, FILTER_VALIDATE_URL)) {
            $urlPath = parse_url($path, PHP_URL_PATH) ?: '';
            if (str_contains($urlPath, '/storage/')) {
                $afterStorage = substr($urlPath, strpos($urlPath, '/storage/') + strlen('/storage/'));

                return ltrim($afterStorage, '/');
            }

            return $path;
        }

        $path = ltrim(str_replace('\\', '/', $path), '/');
        $path = preg_replace('#^(?:public/)?storage/#', '', $path);

        return $path !== '' ? $path : null;
    }

    /**
     * Convert a stored relative path or URL into a browser-accessible URL.
     */
    private function toPublicUrl(?string $path): ?string
    {
        $normalized = $this->normalizeStoragePath($path);
        if (! $normalized) {
            return null;
        }

        if (filter_var($normalized, FILTER_VALIDATE_URL)) {
            return $normalized;
        }

        return asset('storage/'.$normalized);
    }

    /**
     * Read a model attribute without triggering mutators/accessors when raw value exists.
     */
    private function getRawModelAttribute($model, string $attribute): ?string
    {
        if (! $model) {
            return null;
        }

        $attributes = $model->getAttributes();
        if (array_key_exists($attribute, $attributes)) {
            return $attributes[$attribute];
        }

        return $model->getRawOriginal($attribute);
    }

    /**
     * Resolve the best photo URL for a teacher application in the admin dashboard.
     */
    private function resolveDashboardPhotoUrl(Teacher_application $application): ?string
    {
        $profilePath = $this->normalizeStoragePath(
            $this->getRawModelAttribute($application->profile, 'profile_photo_path')
        );
        $applicationPath = $this->normalizeStoragePath(
            $this->getRawModelAttribute($application, 'profile_photo_path')
        );

        $candidates = $application->status === 'pending'
            ? [$applicationPath, $profilePath]
            : [$profilePath, $applicationPath];

        $disk = Storage::disk('public');
        $fallback = null;

        foreach ($candidates as $candidate) {
            if (! $candidate) {
                continue;
            }

            $fallback ??= $candidate;

            if (filter_var($candidate, FILTER_VALIDATE_URL) || $disk->exists($candidate)) {
                return $this->toPublicUrl($candidate);
            }
        }

        return $this->toPublicUrl($fallback);
    }

    /**
     * Ensure an approved teacher profile has a photo inside teachers/photos when available.
     */
    private function resolveOrCopyApplicationPhoto(?string $rawApplicationPhoto): ?string
    {
        $normalized = $this->normalizeStoragePath($rawApplicationPhoto);
        if (! $normalized) {
            return null;
        }

        if (filter_var($normalized, FILTER_VALIDATE_URL)) {
            return $normalized;
        }

        $disk = Storage::disk('public');
        $targetPath = 'teachers/photos/'.basename($normalized);

        if ($normalized === $targetPath || $disk->exists($targetPath)) {
            return $targetPath;
        }

        if ($disk->exists($normalized)) {
            try {
                $disk->makeDirectory('teachers/photos');
                if ($disk->copy($normalized, $targetPath)) {
                    return $targetPath;
                }
            } catch (\Throwable $e) {
                Log::warning('Failed copying teacher photo to teachers/photos: '.$e->getMessage());
            }
        }

        return $normalized;
    }

    public function index(Request $request)
    {
        $actor = $request->user();
        $hideContact = $this->sensitiveData->isHidden($actor, 'contact_info');
        $hideDocuments = $this->sensitiveData->isHidden($actor, 'documents');
        $hideBalances = $this->sensitiveData->isHidden($actor, 'balances');

        // بناء الاستعلام الأساسي المقيّد بنطاق البيانات
        $query = \App\Models\Teacher_application::with(['tracks', 'profile.user', 'profile.category'])->latest();
        if ($actor) {
            $this->dataScope->scopeTeachers($query, $actor, 'view');
        }

        // 1. فلترة حسب حالة الحساب (Status) من الـ Request
        if ($request->has('status') && $request->status !== 'all' && $request->status != '') {
            $query->where('status', $request->status);
        }

        // 2. البحث (Search) الشامل في قاعدة البيانات (مع حجب البحث في البريد/الهاتف عند إخفاء بيانات التواصل)
        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function ($q) use ($search, $hideContact) {
                $q->where('full_name', 'like', '%'.$search.'%')
                    ->orWhere('origin_country', 'like', '%'.$search.'%')
                    ->orWhereHas('profile.user', function ($qu) use ($search, $hideContact) {
                        $qu->where('name', 'like', '%'.$search.'%');
                        if (! $hideContact) {
                            $qu->orWhere('email', 'like', '%'.$search.'%');
                        }
                    });
                if (! $hideContact) {
                    $q->orWhere('email', 'like', '%'.$search.'%')
                        ->orWhere('phone', 'like', '%'.$search.'%');
                }
            });
        }

        // 3. حساب الإحصائيات (العدادات) ضمن نطاق بيانات المشرف
        $scopedBase = \App\Models\Teacher_application::query();
        if ($actor) {
            $this->dataScope->scopeTeachers($scopedBase, $actor, 'view');
        }
        $pendingCount = (clone $scopedBase)->where('status', 'pending')->count();
        $approvedCount = (clone $scopedBase)->where('status', 'approved')->count();
        $rejectedCount = (clone $scopedBase)->whereIn('status', ['rejected', 'not_active'])->count();

        // 4. جلب البيانات مع الترقيم والاحتفاظ بالبحث في الرابط (withQueryString)
        $teachers = $query->paginate(10)->withQueryString();
        $teachers->getCollection()->transform(function ($teacher) use ($hideDocuments) {
            $teacher->display_photo_url = $this->resolveDashboardPhotoUrl($teacher);
            $teacher->display_cv_url = $hideDocuments
                ? null
                : $this->toPublicUrl($this->getRawModelAttribute($teacher, 'cv_pdf_path'));

            return $teacher;
        });
        $categories = \App\Models\TeacherCategory::all();

        return view('dashboard.teachers', compact(
            'teachers',
            'pendingCount',
            'approvedCount',
            'rejectedCount',
            'categories',
            'hideContact',
            'hideDocuments',
            'hideBalances'
        ));
    }

    public function approve(ApproveTeacherRequest $request, $id)
    {
        $application = Teacher_application::findOrFail($id);
        $this->dataScope->assertCanAccessRecord($request->user(), 'teachers', $application, 'approve');

        // التحقق من أن الطلب لم يتم قبوله مسبقاً لتجنب تكرار إنشاء الحسابات
        if ($application->status === 'approved') {
            return back()->with('error', 'هذا الطلب تم قبوله مسبقاً.');
        }

        \Illuminate\Support\Facades\DB::beginTransaction(); // استخدام الترانزاكشن لضمان سلامة البيانات

        $rawApplicationPhoto = $this->normalizeStoragePath(
            $this->getRawModelAttribute($application, 'profile_photo_path')
        );
        $photoPath = null;

        try {
            // 1. معالجة الصورة الشخصية (التحقق من وجودها)
            if ($request->hasFile('profile_photo')) {
                // حفظ الصورة التي رفعها الأدمن داخل مجلد المعلمين
                $photoPath = $request->file('profile_photo')
                    ->store('teachers/photos', 'public');
            } else {
                // نسخ صورة الطلب من teacher-applications/photos إلى teachers/photos مع الإبقاء على الأصلية
                $photoPath = $this->resolveOrCopyApplicationPhoto($rawApplicationPhoto) ?? '';
            }

            // 2. إنشاء المستخدم مع تأكيد البريد الإلكتروني فوراً
            $user = User::create([
                'name' => $application->full_name,
                'email' => $request->email,
                'password' => \Illuminate\Support\Facades\Hash::make($request->password),
                'role' => 'teacher',
                'email_verified_at' => now(), // ✅ تم إضافة توثيق البريد هنا
            ]);

            // 3. إنشاء بروفايل المعلم
            $teacher = \App\Models\Teacher::create([
                'user_id' => $user->id,
                'teacher_application_id' => $application->id,
                'category_id' => $request->category_id,
                'salary' => 0,
                'profile_photo_path' => $photoPath,
                'minutes' => 0, // تعيين القيمة الافتراضية للدقائق
            ]);

            // 4. تحديث حالة الطلب
            $application->update([
                'status' => 'approved',
            ]);

            \Illuminate\Support\Facades\DB::commit(); // اعتماد التغييرات في قاعدة البيانات

            $this->auditLog->log(
                'teachers',
                'approve',
                "اعتماد وقبول المعلم: {$application->full_name}",
                $application,
                "المعلم: {$application->full_name}",
                ['status' => 'pending'],
                [
                    'status' => 'approved',
                    'teacher_id' => (int) $teacher->id,
                    'category_id' => (int) $request->category_id,
                    'email' => (string) $user->email,
                ],
                $request->user()
            );

            // 5. إرسال الإشعارات الموحدة (In-App + FCM Push) بشكل معزول تماماً
            $category = \App\Models\TeacherCategory::find($request->category_id);
            $categoryName = $category ? $category->name : 'غير محدد';
            $notificationData = [
                'target_id' => (string) $teacher->id,
                'teacher_id' => $teacher->id,
                'application_id' => $application->id,
                'category' => $categoryName,
            ];

            try {
                $notificationCenter = app(NotificationCenterService::class);
                $notificationCenter->notifyUser(
                    $user,
                    'teacher_approved',
                    'تم قبول طلب انضمامك كمعلم! 🎉',
                    'مبارك! تم اعتماد طلب انضمامك لفريق معلمي ورتّل بنجاح. يمكنك الآن إعداد جدولك والبدء في تقديم الجلسات.',
                    $notificationData,
                    [
                        'channel_id' => 'wartil_general',
                        'app_type' => UserDeviceToken::APP_TEACHER,
                    ]
                );

                // في حال كان لدى المتقدم حساب مسبق بنفس بريد الطلب، نرسل له أيضاً تنبيهاً فورياً
                if (is_string($application->email) && trim($application->email) !== '') {
                    $existingApplicant = User::where('email', $application->email)
                        ->where('id', '!=', $user->id)
                        ->first();

                    if ($existingApplicant) {
                        $notificationCenter->notifyUser(
                            $existingApplicant,
                            'teacher_approved',
                            'تم قبول طلب انضمامك كمعلم! 🎉',
                            'مبارك! تم اعتماد طلب انضمامك لفريق معلمي ورتّل بنجاح. تم إرسال بيانات الدخول إلى بريدك الإلكتروني.',
                            $notificationData,
                            [
                                'channel_id' => 'wartil_general',
                            ]
                        );
                    }
                }
            } catch (\Throwable $unifiedNotifyException) {
                \Illuminate\Support\Facades\Log::warning('Teacher Approved Unified Notification Error', [
                    'teacher_id' => $teacher->id,
                    'application_id' => $application->id,
                    'error' => $unifiedNotifyException->getMessage(),
                ]);
            }

            // 6. إرسال الإيميل والإشعار اللحظي (خارج الترانزاكشن لتجنب تأخير الاستجابة في حال بطء السيرفر)
            try {
                // إرسال الإيميل
                \Illuminate\Support\Facades\Mail::to($user->email)->send(new \App\Mail\TeacherApprovedMail($user, $request->password, $categoryName));

                // إشعار لحظي عبر Pusher مع تفادي تكرار السجل في جدول الإشعارات
                $user->notify(new \App\Notifications\DynamicNotification(
                    'تم قبول طلبك! 🎉',
                    'مرحباً بك في فريق المعلمين الخاص بنا. يمكنك الآن إعداد جدولك والبدء في تقديم الجلسات.',
                    'application_approved',
                    array_merge($notificationData, ['_skip_database' => true])
                ));

                // إرسال البث اللحظي (في حال كان يمتلك حساب طالب مثلاً وتمت ترقيته ومسجل دخوله حالياً)
                broadcast(new \App\Events\TeacherAccountApproved($teacher->id, $notificationData));
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('فشل إرسال إيميل أو إشعار قبول المعلم: '.$e->getMessage());
                // لا نوقف العملية هنا لأن الحساب تم إنشاؤه بالفعل
            }

            return back()->with('success', 'تم قبول المعلم بنجاح، إنشاء الحساب، وإرسال تفاصيل الدخول للبريد الإلكتروني');
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\DB::rollBack(); // تراجع عن كل العمليات في حال حدوث أي خطأ

            // حذف الصورة المرفوعة إذا فشلت العملية
            if ($photoPath && Storage::disk('public')->exists($photoPath) && $photoPath !== $rawApplicationPhoto) {
                Storage::disk('public')->delete($photoPath);
            }

            \Illuminate\Support\Facades\Log::error('خطأ في اعتماد المعلم: '.$e->getMessage());

            return back()->with('error', 'حدث خطأ تقني: '.$e->getMessage());
        }
    }

    public function reject(Request $request, $id)
    {
        $application = Teacher_application::findOrFail($id);
        $this->dataScope->assertCanAccessRecord($request->user(), 'teachers', $application, 'reject');

        if ($application->status === 'rejected') {
            return back()->with('error', 'هذا الطلب تم رفضه مسبقاً.');
        }
        $oldStatus = (string) $application->status;
        $application->update([
            'status' => 'rejected',
        ]);

        $this->auditLog->log(
            'teachers',
            'reject',
            "رفض طلب انضمام المعلم: {$application->full_name}",
            $application,
            "المعلم: {$application->full_name}",
            ['status' => $oldStatus],
            ['status' => 'rejected'],
            $request->user()
        );

        try {
            $applicantUser = is_string($application->email) && trim($application->email) !== ''
                ? User::where('email', $application->email)->first()
                : null;

            if ($applicantUser) {
                $reason = trim((string) $request->input('reason', ''));
                $body = $reason !== ''
                    ? "نعتذر، لم يتم قبول طلب انضمامك كمعلم في الوقت الحالي. السبب: {$reason}"
                    : 'نعتذر، لم يتم قبول طلب انضمامك كمعلم في الوقت الحالي. يمكنك التقديم مجدداً مستقبلاً.';

                app(NotificationCenterService::class)->notifyUser(
                    $applicantUser,
                    'teacher_rejected',
                    'تحديث بشأن طلب الانضمام كمعلم',
                    $body,
                    [
                        'target_id' => (string) $application->id,
                        'application_id' => $application->id,
                        'reason' => $reason !== '' ? $reason : null,
                    ],
                    [
                        'channel_id' => 'wartil_general',
                    ]
                );
            }
        } catch (\Throwable $unifiedRejectException) {
            Log::warning('Teacher Rejected Unified Notification Error', [
                'application_id' => $application->id,
                'error' => $unifiedRejectException->getMessage(),
            ]);
        }

        try {
            Mail::to($application->email)
                ->send(new \App\Mail\TeacherRejectedMail($application));

            return redirect()->back()->with('success', 'تم رفض طلب المعلم وإرسال بريد إلكتروني بالاعتذار.');
        } catch (\Exception $e) {
            Log::error('فشل إرسال إيميل رفض المعلم: '.$e->getMessage());

            return redirect()->back()->with('success', 'تم رفض طلب المعلم، ولكن تعذر إرسال الإيميل التنبيهي.');
        }
    }

    public function updateDetails(Request $request, $id)
    {
        $application = Teacher_application::findOrFail($id);
        $this->dataScope->assertCanAccessRecord($request->user(), 'teachers', $application, 'edit');

        // التأكد من وجود البروفايل والمستخدم (لأننا نحدث بياناتهم)
        if (! $application->profile || ! $application->profile->user) {
            return redirect()->back()->with('error', 'لا يوجد حساب مستخدم مرتبط لهذا الطلب');
        }

        $profile = $application->profile;
        $user = $profile->user;

        // التحقق من البيانات
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,'.$user->id,
            'password' => 'nullable|string|min:8',
            'profile_photo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'status' => 'required|in:approved,not_active',
            'category_id' => 'required|exists:teacher_categories,id',
        ]);

        $oldSnapshot = [
            'name' => (string) $user->name,
            'email' => (string) $user->email,
            'category_id' => $profile->category_id ? (int) $profile->category_id : null,
            'status' => (string) $application->status,
        ];

        // 1. تحديث جدول المستخدمين (Login Info)
        $user->name = $request->name;
        $user->email = $request->email;
        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }
        $user->save();

        // 2. تحديث بروفايل المعلم
        $profile->category_id = $request->category_id;
        $uploadedPhotoPath = null;
        if ($request->hasFile('profile_photo')) {
            $uploadedPhotoPath = $request->file('profile_photo')->store('teachers/photos', 'public');
            $profile->profile_photo_path = $uploadedPhotoPath;
        } elseif (empty($profile->profile_photo_path)) {
            $copiedPhoto = $this->resolveOrCopyApplicationPhoto(
                $this->getRawModelAttribute($application, 'profile_photo_path')
            );
            if ($copiedPhoto) {
                $profile->profile_photo_path = $copiedPhoto;
            }
        }
        $profile->save();

        // 3. تحديث حالة الطلب ومزامنة الصورة المحدثة لمنع عرض صور قديمة
        $application->status = $request->status;
        if ($uploadedPhotoPath !== null) {
            $application->profile_photo_path = $uploadedPhotoPath;
        }
        $application->save();

        $this->auditLog->log(
            'teachers',
            'update',
            "تحديث بيانات المعلم: {$user->name}",
            $application,
            "المعلم: {$user->name}",
            $oldSnapshot,
            [
                'name' => (string) $user->name,
                'email' => (string) $user->email,
                'category_id' => (int) $profile->category_id,
                'status' => (string) $application->status,
                'credentials_updated' => $request->filled('password'),
            ],
            $request->user()
        );

        return redirect()->back()->with('success', 'تم تحديث بيانات المعلم بنجاح');
    }

    public function exportCsv(Request $request)
    {
        $actor = $request->user();
        $hideContact = $this->sensitiveData->isHidden($actor, 'contact_info');
        $hideBalances = $this->sensitiveData->isHidden($actor, 'balances');

        $query = \App\Models\Teacher_application::with(['profile.user', 'profile.category', 'tracks'])->latest();
        if ($actor) {
            $this->dataScope->scopeTeachers($query, $actor, 'export');
        }

        if ($request->has('status') && $request->status !== 'all' && $request->status != '') {
            $query->where('status', $request->status);
        }

        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function ($q) use ($search, $hideContact) {
                $q->where('full_name', 'like', '%'.$search.'%')
                    ->orWhere('origin_country', 'like', '%'.$search.'%')
                    ->orWhereHas('profile.user', function ($qu) use ($search, $hideContact) {
                        $qu->where('name', 'like', '%'.$search.'%');
                        if (! $hideContact) {
                            $qu->orWhere('email', 'like', '%'.$search.'%');
                        }
                    });
                if (! $hideContact) {
                    $q->orWhere('email', 'like', '%'.$search.'%')
                        ->orWhere('phone', 'like', '%'.$search.'%');
                }
            });
        }

        $applications = $query->get();

        $this->auditLog->log(
            'teachers',
            'export',
            "تصدير قائمة المعلمين بصيغة CSV ({$applications->count()} سجل)",
            null,
            'قائمة المعلمين (CSV)',
            null,
            [
                'format' => 'csv',
                'records_count' => $applications->count(),
                'status_filter' => (string) $request->input('status', 'all'),
            ],
            $actor
        );

        $filename = 'teachers_export_'.date('Ymd').'.csv';
        $headers = [
            'Content-type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=$filename",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $columns = [
            'المعرف (ID)',
            'اسم المعلم (Name)',
            'البريد الإلكتروني (Email)',
            'رقم الهاتف (Phone)',
            'النوع (Gender)',
            'بلد المنشأ (Origin Country)',
            'مكان الإقامة (Residence)',
            'المؤهل (Qualification)',
            'اللغات (Languages)',
            'سنوات الخبرة (Experience Years)',
            'الإجازات (Ijazas)',
            'ساعات العمل المتاحة (Work Hours)',
            'جودة الإنترنت (Internet Quality)',
            'التقنية (Tech Skills)',
            'المسارات (Tracks)',
            'فئة المعلم (Category)',
            'الرصيد المالي (Financial Balance)',
            'رصيد الدقائق (Minutes)',
            'الحالة (Status)',
            'تاريخ الطلب/الانضمام (Join Date)',
        ];

        $callback = function () use ($applications, $columns, $hideContact, $hideBalances) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF"); // Add BOM for UTF-8 Arabic support in Excel
            fputcsv($file, $columns);

            foreach ($applications as $app) {
                $languages = '';
                if (is_array($app->languages) || is_object($app->languages)) {
                    $languages = implode(', ', (array) $app->languages);
                }

                $tracks = '';
                if ($app->tracks) {
                    $tracks = $app->tracks->pluck('name')->implode('، ');
                }

                $statusArr = [
                    'pending' => 'قيد المراجعة',
                    'approved' => 'نشط/مقبول',
                    'not_active' => 'غير مفعل',
                    'rejected' => 'مرفوض',
                ];
                $status = $statusArr[$app->status] ?? $app->status;
                $gender = $app->gender == 'male' ? 'ذكر' : 'أنثى';

                fputcsv($file, [
                    $app->id,
                    $app->full_name,
                    $hideContact ? SensitiveDataService::DEFAULT_PLACEHOLDER : $app->email,
                    $hideContact ? SensitiveDataService::DEFAULT_PLACEHOLDER : $app->phone,
                    $gender,
                    $app->origin_country,
                    $app->residence_location,
                    $app->qualification,
                    $languages,
                    $app->experience_years,
                    $app->ijazas_text,
                    $app->work_hours,
                    $app->internet_quality,
                    $app->tech_skills,
                    $tracks,
                    optional(optional($app->profile)->category)->name ?? 'بدون فئة',
                    $hideBalances ? SensitiveDataService::DEFAULT_PLACEHOLDER : (optional($app->profile)->balance ?? 0),
                    $hideBalances ? SensitiveDataService::DEFAULT_PLACEHOLDER : (optional($app->profile)->minutes ?? 0),
                    $status,
                    $app->created_at ? $app->created_at->format('Y-m-d') : '',
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportPdf(Request $request)
    {
        $actor = $request->user();
        $hideContact = $this->sensitiveData->isHidden($actor, 'contact_info');
        $hideBalances = $this->sensitiveData->isHidden($actor, 'balances');

        // بناء الاستعلام مع العلاقات ونطاق البيانات
        $query = Teacher_application::with(['profile.user', 'profile.category', 'tracks']);
        if ($actor) {
            $this->dataScope->scopeTeachers($query, $actor, 'export');
        }

        // البحث (مطابق لنفس الفلتر في صفحة العرض)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search, $hideContact) {
                $q->where('full_name', 'like', "%{$search}%");
                if (! $hideContact) {
                    $q->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                }
            });
        }

        // فلترة بالحالة (مطابق لصفحة العرض)
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $teachers = $query->latest()->get();

        $this->auditLog->log(
            'teachers',
            'export',
            "تصدير قائمة المعلمين بصيغة PDF ({$teachers->count()} سجل)",
            null,
            'قائمة المعلمين (PDF)',
            null,
            [
                'format' => 'pdf',
                'records_count' => $teachers->count(),
                'status_filter' => (string) $request->input('status', 'all'),
            ],
            $actor
        );

        // تمرير البيانات لملف الـ View لتوليد الـ PDF
        $pdf = \PDF::loadView('dashboard.exports.teachers_pdf', [
            'teachers' => $teachers,
            'hideContact' => $hideContact,
            'hideBalances' => $hideBalances,
        ], [], [
            'title' => 'قائمة المعلمين',
            'format' => 'A4-L', // عرضي Landscape ليتسع للأعمدة
            'orientation' => 'L',
            'autoArabic' => true,
            'autoLangToFont' => true,
            'autoScriptToLang' => true,
        ]);

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="teachers_list_'.date('Y-m-d').'.pdf"',
            'Cache-Control' => 'private, max-age=0, must-revalidate',
        ]);
    }
}
