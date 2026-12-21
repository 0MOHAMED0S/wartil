<?php

namespace App\Http\Controllers\web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\Package;
use App\Models\User;
use App\Models\UserDeviceToken;
use App\Models\UserPackage;
use App\Notifications\DynamicNotification;
use App\Services\AuditLogService;
use App\Services\DataScopeService;
use App\Services\NotificationCenterService;
use App\Services\SensitiveDataService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class StudentsController extends Controller
{
    public function __construct(
        private readonly DataScopeService $dataScope,
        private readonly SensitiveDataService $sensitiveData,
        private readonly AuditLogService $auditLog
    ) {}

    /**
     * عرض قائمة الطلاب مع إحصائيات دقيقة وفلاتر مرنة.
     */
    public function index(Request $request)
    {
        try {
            $actor = $request->user();
            $hideContact = $this->sensitiveData->isHidden($actor, 'contact_info');
            $hideBalances = $this->sensitiveData->isHidden($actor, 'balances');

            $now = Carbon::now();
            $todayStart = $now->copy()->startOfDay();
            $todayEnd = $now->copy()->endOfDay();
            $monthStart = $now->copy()->startOfMonth();
            $monthEnd = $now->copy()->endOfMonth();

            // 1. البيانات المرجعية للفلاتر والمودالات
            $allPackages = Package::where('status', 'active')->orderBy('name')->get();
            $countries = Country::whereHas('students')->orderBy('name')->get();
            $allCountries = Country::orderBy('name')->get();

            // 2. الاستعلام الموحد مع eager loading و counts بدون N+1 (مقيّد بنطاق البيانات)
            $query = $this->buildFilteredQuery($request, $now, true, 'view');

            // 3. الإحصائيات الشاملة الدقيقة (مقيّدة بنفس نطاق بيانات المشرف)
            $scopedStudentsBase = $this->dataScope->scopeStudents(
                User::where('role', 'student'),
                $actor,
                'view'
            );

            $totalStudents = (clone $scopedStudentsBase)->count();
            $newStudentsToday = (clone $scopedStudentsBase)
                ->whereBetween('users.created_at', [$todayStart, $todayEnd])
                ->count();
            $newStudentsThisMonth = (clone $scopedStudentsBase)
                ->whereBetween('users.created_at', [$monthStart, $monthEnd])
                ->count();

            $activeUsablePackagesQuery = UserPackage::query();
            if ($actor->role !== 'admin') {
                $activeUsablePackagesQuery->whereIn('user_id', (clone $scopedStudentsBase)->select('users.id'));
            }
            $this->applyActiveUsablePackageConstraint($activeUsablePackagesQuery, $now);

            $rawTotalMinutesRegistered = UserPackage::normalizeNumber(
                (clone $activeUsablePackagesQuery)->sum('remaining_minutes')
            );
            $totalMinutesRegistered = $hideBalances ? SensitiveDataService::DEFAULT_PLACEHOLDER : $rawTotalMinutesRegistered;
            $activePackagesCount = (clone $activeUsablePackagesQuery)->count();

            $giftsQuery = UserPackage::where('is_gift', true)
                ->whereNotNull('package_id');
            if ($actor->role !== 'admin') {
                $giftsQuery->whereIn('user_id', (clone $scopedStudentsBase)->select('users.id'));
            }
            $totalGifts = $giftsQuery->count();

            // 4. تجميع تسجيلات الطلاب يومياً عبر SQL (بدلاً من تحميل كل التواريخ في الذاكرة)
            $dailyRegistrationCounts = (clone $scopedStudentsBase)
                ->selectRaw('DATE(users.created_at) as reg_date, COUNT(*) as total')
                ->groupBy(DB::raw('DATE(users.created_at)'))
                ->orderBy('reg_date')
                ->pluck('total', 'reg_date')
                ->map(fn ($count) => (int) $count)
                ->all();

            // 5. الترقيم والتحويل الآمن للعرض
            $studentsPaginated = $query->paginate(15)->withQueryString();

            $studentsPaginated->getCollection()->transform(function (User $user) use ($now, $hideContact, $hideBalances) {
                $student = $user->student;
                $activeUnexpiredPackages = $user->packages
                    ->filter(fn (UserPackage $up) => $this->isActiveUsablePackage($up, $now))
                    ->values();

                $rawTotalMinutes = UserPackage::normalizeNumber($activeUnexpiredPackages->sum('remaining_minutes'));
                $totalMinutes = $hideBalances ? SensitiveDataService::DEFAULT_PLACEHOLDER : $rawTotalMinutes;

                $primaryActive = $activeUnexpiredPackages->first(fn (UserPackage $up) => ! $up->isFreeMinutes() && $up->package !== null)
                    ?? $activeUnexpiredPackages->first();

                if ($primaryActive) {
                    $packageName = $primaryActive->isFreeMinutes()
                        ? 'دقائق ترحيبية مجانية'
                        : ($primaryActive->package->name ?? 'باقة غير معروفة');
                } else {
                    $packageName = 'لا يوجد باقة';
                }

                $allPackagesData = $user->packages
                    ->sortByDesc('created_at')
                    ->values()
                    ->map(function (UserPackage $up) use ($now, $hideBalances) {
                        $isFreeWelcome = $up->isFreeMinutes();
                        $isAdminGift = ! $isFreeWelcome && (bool) $up->is_gift;
                        $remain = $hideBalances
                            ? SensitiveDataService::DEFAULT_PLACEHOLDER
                            : UserPackage::normalizeNumber($up->remaining_minutes);
                        $expiresAt = $up->expires_at ? Carbon::parse($up->expires_at) : null;
                        $isExpired = strtolower((string) $up->status) === 'expired'
                            || ($expiresAt !== null && $expiresAt->lessThanOrEqualTo($now));
                        $isExhausted = ! $isExpired
                            && (strtolower((string) $up->status) === 'exhausted' || (float) $up->remaining_minutes <= 0);

                        if ($isExpired) {
                            $statusLabel = 'منتهية الصلاحية';
                            $statusBadge = 'expired';
                        } elseif ($isExhausted) {
                            $statusLabel = 'مستنفدة';
                            $statusBadge = 'exhausted';
                        } else {
                            $statusLabel = 'نشطة';
                            $statusBadge = 'active';
                        }

                        return [
                            'name' => $isFreeWelcome ? 'دقائق ترحيبية مجانية' : ($up->package->name ?? 'باقة غير معروفة'),
                            'remain' => $remain,
                            'is_gift' => $isAdminGift,
                            'is_free_welcome' => $isFreeWelcome,
                            'status_label' => $statusLabel,
                            'status_badge' => $statusBadge,
                            'expires_at' => $expiresAt ? $expiresAt->format('Y/m/d') : 'لا تنتهي',
                            'date' => $up->created_at ? Carbon::parse($up->created_at)->format('Y/m/d') : '—',
                        ];
                    })
                    ->all();

                $rawPhone = $student?->phone;
                $rawQualification = $student?->qualification;
                $rawJob = $student?->professional_status;
                $rawGender = $student?->gender;
                $rawAddress = $student?->address;

                return (object) [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $hideContact ? SensitiveDataService::DEFAULT_PLACEHOLDER : $user->email,
                    'phone' => $hideContact ? SensitiveDataService::DEFAULT_PLACEHOLDER : ($rawPhone ?: 'غير مسجل'),
                    'raw_phone' => $hideContact ? '' : ($rawPhone ?? ''),
                    'avatar_initials' => mb_substr($user->name, 0, 1, 'utf-8'),
                    'created_at' => $user->created_at ? $user->created_at->toDateTimeString() : null,
                    'created_at_human' => $user->created_at ? $user->created_at->format('Y/m/d') : '—',
                    'profile_image' => $this->formatProfilePhotoUrl($student?->getRawOriginal('profile_photo_path')),
                    'package_name' => $packageName,
                    'active_packages_count' => $activeUnexpiredPackages->count(),
                    'country_id' => $student?->country_id,
                    'country_name' => $student?->country?->name ?? 'غير محدد',
                    'address' => $rawAddress ?: 'غير محدد',
                    'raw_address' => $rawAddress ?? '',
                    'total_minutes' => $totalMinutes,
                    'gender' => $rawGender === 'male' ? 'ذكر' : ($rawGender === 'female' ? 'أنثى' : 'غير محدد'),
                    'raw_gender' => in_array($rawGender, ['male', 'female'], true) ? $rawGender : 'male',
                    'qualification' => $rawQualification ?: 'غير محدد',
                    'raw_qualification' => $rawQualification ?? '',
                    'job' => $rawJob ?: 'غير محدد',
                    'raw_job' => $rawJob ?? '',
                    'is_dependent' => ! is_null($user->parent_id),
                    'parent_name' => $user->parent?->name,
                    'dependents_count' => (int) ($user->dependents_count ?? 0),
                    'completed_calls_count' => (int) ($user->completed_calls_count ?? 0),
                    'completed_bookings_count' => (int) ($user->completed_bookings_count ?? 0),
                    'all_packages' => $allPackagesData,
                ];
            });

            return view('dashboard.students', [
                'students' => $studentsPaginated,
                'allPackages' => $allPackages,
                'countries' => $countries,
                'allCountries' => $allCountries,
                'totalStudents' => $totalStudents,
                'newStudentsToday' => $newStudentsToday,
                'newStudentsThisMonth' => $newStudentsThisMonth,
                'totalMinutesRegistered' => $totalMinutesRegistered,
                'totalGifts' => $totalGifts,
                'activePackagesCount' => $activePackagesCount,
                'dailyRegistrationCounts' => $dailyRegistrationCounts,
                'hideContact' => $hideContact,
                'hideBalances' => $hideBalances,
            ]);
        } catch (\Throwable $e) {
            Log::error('Admin Students Index Error: '.$e->getMessage());

            return redirect()->back()->with('error', 'حدث خطأ أثناء تحميل قائمة الطلاب.');
        }
    }

    /**
     * تحديث بيانات الطالب وتفاصيله الشخصية بدون الكتابة فوق الحقول الفارغة بقيم وهمية.
     */
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'qualification' => ['nullable', 'string', 'max:255'],
            'professional_status' => ['nullable', 'string', 'max:255'],
            'gender' => ['required', 'in:male,female'],
            'country_id' => ['nullable', 'exists:countries,id'],
            'address' => ['nullable', 'string', 'max:500'],
        ]);

        // التحقق الصارم أن المعرّف يعود لطالب حقيقي (يرجع 404 للمعلمين أو المعرفات غير الموجودة)
        $user = User::where('role', 'student')->with('student.country')->findOrFail($id);
        $this->dataScope->assertCanAccessRecord($request->user(), 'students', $user, 'edit');
        $hideContact = $this->sensitiveData->isHidden($request->user(), 'contact_info');

        $oldSnapshot = [
            'name' => (string) $user->name,
            'email' => (string) $user->email,
            'phone' => $user->student?->phone,
            'qualification' => $user->student?->qualification,
            'professional_status' => $user->student?->professional_status,
            'gender' => $user->student?->gender,
            'country' => $user->student?->country?->name,
            'address' => $user->student?->address,
        ];

        try {
            $newStudentSnapshot = [];
            DB::transaction(function () use ($request, $user, $validated, $hideContact, &$newStudentSnapshot) {
                $user->update(['name' => trim($validated['name'])]);

                $studentData = [
                    'qualification' => $this->normalizeNullableField($validated['qualification'] ?? null),
                    'professional_status' => $this->normalizeNullableField($validated['professional_status'] ?? null),
                    'gender' => $validated['gender'],
                ];

                if (! $hideContact) {
                    $studentData['phone'] = $this->normalizeNullableField($validated['phone'] ?? null);
                }

                if ($request->exists('country_id')) {
                    $studentData['country_id'] = $validated['country_id'] ?? null;
                }

                if ($request->exists('address')) {
                    $studentData['address'] = $this->normalizeNullableField($validated['address'] ?? null);
                }

                $studentProfile = $user->student()->updateOrCreate(
                    ['user_id' => $user->id],
                    $studentData
                );
                $studentProfile->load('country');

                $newStudentSnapshot = [
                    'name' => (string) $user->name,
                    'email' => (string) $user->email,
                    'phone' => $studentProfile->phone,
                    'qualification' => $studentProfile->qualification,
                    'professional_status' => $studentProfile->professional_status,
                    'gender' => $studentProfile->gender,
                    'country' => $studentProfile->country?->name,
                    'address' => $studentProfile->address,
                ];
            });

            $diff = $this->auditLog->extractDiff($oldSnapshot, $newStudentSnapshot);

            $this->auditLog->log(
                'students',
                'update',
                "تحديث بيانات الطالب: {$user->name}",
                $user,
                "الطالب: {$user->name}",
                $diff['old'],
                $diff['new'],
                $request->user()
            );

            return redirect()->route('admin.students')->with('success', 'تم تحديث بيانات الطالب بنجاح');
        } catch (\Throwable $e) {
            Log::error('Update Student Error: '.$e->getMessage(), ['student_id' => $id]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء التحديث.');
        }
    }

    /**
     * إهداء باقة لطالب من لوحة الإدارة مع حماية من التكرار النشط وإرسال إشعار معزول.
     */
    public function giftPackage(Request $request, $id)
    {
        $request->validate([
            'package_id' => 'required|exists:packages,id',
        ]);

        // التحقق الصارم أن المستلم طالب وليس معلماً أو أدمن (يرجع 404)
        $student = User::where('role', 'student')->findOrFail($id);
        $this->dataScope->assertCanAccessRecord($request->user(), 'students', $student, 'edit');
        $package = Package::findOrFail($request->package_id);

        try {
            $now = Carbon::now();
            $totalMinutes = (int) $package->base_minutes + (int) ($package->bonus_minutes ?? 0);

            $outcome = DB::transaction(function () use ($student, $package, $now, $totalMinutes) {
                // منع التكرار فقط إذا كانت الباقة نفسها ما زالت نشطة وغير منتهية وبها رصيد > 0
                $alreadyHasActiveQuery = UserPackage::where('user_id', $student->id)
                    ->where('package_id', $package->id)
                    ->lockForUpdate();

                $this->applyActiveUsablePackageConstraint($alreadyHasActiveQuery, $now);

                if ($alreadyHasActiveQuery->exists()) {
                    return ['outcome' => 'already_active'];
                }

                $userPackage = UserPackage::create([
                    'user_id' => $student->id,
                    'package_id' => $package->id,
                    'remaining_minutes' => $totalMinutes,
                    'expires_at' => $now->copy()->addDays((int) $package->validity_days),
                    'status' => 'active',
                    'is_gift' => true,
                ]);

                return [
                    'outcome' => 'gifted',
                    'user_package' => $userPackage,
                ];
            });

            if ($outcome['outcome'] === 'already_active') {
                return redirect()->back()->with('error', 'هذا الطالب يمتلك هذه الباقة بالفعل وهي لا تزال نشطة.');
            }

            /** @var UserPackage $userPackage */
            $userPackage = $outcome['user_package'];

            $this->auditLog->log(
                'students',
                'gift',
                "إهداء باقة ({$package->name}) للطالب: {$student->name}",
                $student,
                "الطالب: {$student->name}",
                null,
                [
                    'package_id' => (int) $package->id,
                    'package_name' => (string) $package->name,
                    'minutes' => $totalMinutes,
                    'user_package_id' => (int) $userPackage->id,
                ],
                $request->user()
            );

            try {
                app(NotificationCenterService::class)->notifyUser(
                    $student,
                    'gift_received',
                    'هدية جديدة من ورتّل 🎁',
                    "تمت إضافة {$totalMinutes} دقيقة مجانية ({$package->name}) إلى رصيدك كهدية من إدارة ورتّل.",
                    [
                        'target_id' => (string) $userPackage->id,
                        'user_package_id' => $userPackage->id,
                        'package_id' => $package->id,
                        'package_name' => $package->name,
                        'minutes' => $totalMinutes,
                        'source' => 'admin_gift',
                    ],
                    [
                        'channel_id' => 'wartil_finance',
                        'app_type' => UserDeviceToken::APP_STUDENT,
                    ]
                );
            } catch (\Throwable $unifiedNotifyException) {
                Log::warning('Admin Gift Package Unified Notification Error', [
                    'student_id' => $student->id,
                    'package_id' => $package->id,
                    'error' => $unifiedNotifyException->getMessage(),
                ]);
            }

            try {
                $student->notify(new DynamicNotification(
                    'هدية جديدة من الإدارة 🎁',
                    "أهدتك إدارة ورتل {$package->name} برصيد {$totalMinutes} دقيقة مجانية.",
                    'admin_gift_package',
                    [
                        'user_package_id' => $userPackage->id,
                        'package_id' => $package->id,
                        'package_name' => $package->name,
                        'minutes' => $totalMinutes,
                        '_skip_database' => true,
                    ]
                ));
            } catch (\Throwable $notifyException) {
                Log::warning('Admin Gift Package Notification Error', [
                    'student_id' => $student->id,
                    'package_id' => $package->id,
                    'error' => $notifyException->getMessage(),
                ]);
            }

            return redirect()->back()->with('success', 'تم إهداء الباقة بنجاح! 🎁');
        } catch (\Throwable $e) {
            Log::error('Gift Package Error: '.$e->getMessage(), [
                'student_id' => $student->id,
                'package_id' => $package->id,
            ]);

            return redirect()->back()->with('error', 'حدث خطأ أثناء عملية الإهداء.');
        }
    }

    public function exportCsv(Request $request)
    {
        $now = Carbon::now();
        $actor = $request->user();
        $hideContact = $this->sensitiveData->isHidden($actor, 'contact_info');
        $hideBalances = $this->sensitiveData->isHidden($actor, 'balances');

        $students = $this->buildFilteredQuery($request, $now, false, 'export')->get();

        $this->auditLog->log(
            'students',
            'export',
            "تصدير قائمة الطلاب بصيغة CSV ({$students->count()} سجل)",
            null,
            'قائمة الطلاب (CSV)',
            null,
            [
                'format' => 'csv',
                'records_count' => $students->count(),
            ],
            $actor
        );

        $filename = 'students_export_'.date('Ymd').'.csv';
        $headers = [
            'Content-type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=$filename",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $columns = [
            'المعرف (ID)',
            'اسم الطالب (Name)',
            'البريد الإلكتروني (Email)',
            'رقم الهاتف (Phone)',
            'النوع (Gender)',
            'البلد (Country)',
            'العنوان (Address)',
            'رصيد الدقائق المتبقي (Remaining Minutes)',
            'تاريخ التسجيل (Join Date)',
        ];

        $callback = function () use ($students, $columns, $now, $hideContact, $hideBalances) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF");
            fputcsv($file, $columns);

            foreach ($students as $student) {
                $rawGender = $student->student?->gender;
                $gender = $rawGender === 'male' ? 'ذكر' : ($rawGender === 'female' ? 'أنثى' : '');
                $remainingMinutes = $hideBalances
                    ? SensitiveDataService::DEFAULT_PLACEHOLDER
                    : UserPackage::normalizeNumber(
                        $student->packages
                            ->filter(fn (UserPackage $up) => $this->isActiveUsablePackage($up, $now))
                            ->sum('remaining_minutes')
                    );

                fputcsv($file, [
                    $student->id,
                    $this->sanitizeCsvCell($student->name),
                    $hideContact ? SensitiveDataService::DEFAULT_PLACEHOLDER : $this->sanitizeCsvCell($student->email),
                    $hideContact ? SensitiveDataService::DEFAULT_PLACEHOLDER : $this->sanitizeCsvCell($student->student?->phone ?? ''),
                    $gender,
                    $this->sanitizeCsvCell($student->student?->country?->name ?? ''),
                    $this->sanitizeCsvCell($student->student?->address ?? ''),
                    $remainingMinutes,
                    $student->created_at ? $student->created_at->format('Y-m-d') : '',
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportPdf(Request $request)
    {
        $now = Carbon::now();
        $actor = $request->user();
        $hideContact = $this->sensitiveData->isHidden($actor, 'contact_info');
        $hideBalances = $this->sensitiveData->isHidden($actor, 'balances');

        $students = $this->buildFilteredQuery($request, $now, false, 'export')->get();

        $this->auditLog->log(
            'students',
            'export',
            "تصدير قائمة الطلاب بصيغة PDF ({$students->count()} سجل)",
            null,
            'قائمة الطلاب (PDF)',
            null,
            [
                'format' => 'pdf',
                'records_count' => $students->count(),
            ],
            $actor
        );

        $students->each(function (User $student) use ($now, $hideBalances) {
            $student->active_unexpired_minutes = $hideBalances
                ? SensitiveDataService::DEFAULT_PLACEHOLDER
                : UserPackage::normalizeNumber(
                    $student->packages
                        ->filter(fn (UserPackage $up) => $this->isActiveUsablePackage($up, $now))
                        ->sum('remaining_minutes')
                );
        });

        $pdf = \PDF::loadView('dashboard.exports.students_pdf', [
            'students' => $students,
            'hideContact' => $hideContact,
            'hideBalances' => $hideBalances,
        ], [], [
            'title' => 'قائمة الطلاب',
            'format' => 'A4-L',
            'orientation' => 'L',
            'autoArabic' => true,
            'autoLangToFont' => true,
            'autoScriptToLang' => true,
        ]);

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="students_list_'.date('Y-m-d').'.pdf"',
            'Cache-Control' => 'private, max-age=0, must-revalidate',
        ]);
    }

    /**
     * مصدر الحقيقة الموحد لفلترة وترتيب الطلاب في العرض والتصدير.
     */
    private function buildFilteredQuery(Request $request, Carbon $now, bool $includeActivityCounts = false, string $action = 'view'): Builder
    {
        $actor = $request->user();
        $hideContact = $this->sensitiveData->isHidden($actor, 'contact_info');

        $activePackageConstraint = function (Builder $q) use ($now) {
            $this->applyActiveUsablePackageConstraint($q, $now);
        };

        $relations = ['student.country', 'packages.package'];
        if ($includeActivityCounts) {
            $relations[] = 'parent:id,name';
        }

        $query = User::where('role', 'student')
            ->with($relations);

        if ($actor) {
            $this->dataScope->scopeStudents($query, $actor, $action);
        }

        if ($includeActivityCounts) {
            $query->withCount([
                'dependents',
                'callSessions as completed_calls_count' => fn (Builder $q) => $q->where('status', 'ended'),
                'slotBookings as completed_bookings_count' => fn (Builder $q) => $q->where('status', 'completed'),
            ]);
        }

        // أ. البحث المفتوح (الاسم، الإيميل، الهاتف — مع حجب البحث في البريد/الهاتف إذا كانت بيانات التواصل مخفية)
        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            if ($search !== '') {
                $query->where(function (Builder $q) use ($search, $hideContact) {
                    $q->where('users.name', 'like', '%'.$search.'%');
                    if (! $hideContact) {
                        $q->orWhere('users.email', 'like', '%'.$search.'%')
                            ->orWhereHas('student', function (Builder $sq) use ($search) {
                                $sq->where('phone', 'like', '%'.$search.'%');
                            });
                    }
                });
            }
        }

        // ب. فلتر الدولة
        if ($request->filled('country') && $request->input('country') !== 'all') {
            $country = (string) $request->input('country');
            $query->whereHas('student.country', function (Builder $q) use ($country) {
                $q->where('name', $country);
            });
        }

        // ج. فلتر تاريخ الانضمام
        if ($request->filled('date')) {
            $query->whereDate('users.created_at', (string) $request->input('date'));
        }

        // د. فلتر الباقات وهدايا الإدارة
        if ($request->filled('filter') && $request->input('filter') !== 'all') {
            $filter = (string) $request->input('filter');
            if ($filter === 'gift') {
                $query->whereHas('packages', function (Builder $q) {
                    $q->where('is_gift', true)
                        ->whereNotNull('package_id');
                });
            } elseif (str_starts_with($filter, 'pkg-')) {
                $pkgName = substr($filter, 4);
                $query->whereHas('packages.package', function (Builder $q) use ($pkgName) {
                    $q->where('name', $pkgName);
                });
            }
        }

        // هـ. فلتر حالة الرصيد النشط غير المنتهي
        $balanceStatus = (string) $request->input('balance_status', 'all');
        if ($balanceStatus === 'has_balance') {
            $query->whereHas('packages', $activePackageConstraint);
        } elseif ($balanceStatus === 'zero_balance') {
            $query->whereDoesntHave('packages', $activePackageConstraint);
        }

        // و. فلتر نوع الحساب (مستقل / ولي أمر / تابع)
        $accountType = (string) $request->input('account_type', 'all');
        if ($accountType === 'independent') {
            $query->whereNull('users.parent_id')
                ->whereDoesntHave('dependents');
        } elseif ($accountType === 'parent') {
            $query->whereHas('dependents');
        } elseif ($accountType === 'dependent') {
            $query->whereNotNull('users.parent_id');
        }

        // ز. الترتيب المرن
        $sort = (string) $request->input('sort', 'latest');
        if ($sort === 'most_minutes') {
            $query->withSum(['packages as active_minutes_sum' => $activePackageConstraint], 'remaining_minutes')
                ->orderByDesc('active_minutes_sum')
                ->orderByDesc('users.id');
        } elseif ($sort === 'oldest') {
            $query->orderBy('users.created_at', 'asc')
                ->orderBy('users.id', 'asc');
        } elseif ($sort === 'name_asc') {
            $query->orderBy('users.name', 'asc')
                ->orderBy('users.id', 'asc');
        } else {
            $query->orderBy('users.created_at', 'desc')
                ->orderBy('users.id', 'desc');
        }

        return $query;
    }

    private function applyActiveUsablePackageConstraint(Builder $query, Carbon $now): void
    {
        $query->whereIn('status', ['active', 'Active'])
            ->where('remaining_minutes', '>', 0)
            ->where(function (Builder $q) use ($now) {
                $q->whereNull('expires_at')
                    ->orWhere('expires_at', '>', $now);
            });
    }

    private function isActiveUsablePackage(UserPackage $package, Carbon $now): bool
    {
        return $package->isCurrentlyActive($now) && (float) $package->remaining_minutes > 0;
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

    private function normalizeNullableField(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    private function sanitizeCsvCell(mixed $value): string
    {
        $str = (string) ($value ?? '');

        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$str;
        }

        return $str;
    }
}
