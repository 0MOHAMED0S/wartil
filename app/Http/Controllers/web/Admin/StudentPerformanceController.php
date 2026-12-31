<?php

namespace App\Http\Controllers\web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\User;
use App\Services\Admin\PerformanceExportBuilder;
use App\Services\Admin\StudentPerformanceService;
use App\Services\DataScopeService;
use App\Services\SensitiveDataService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class StudentPerformanceController extends Controller
{
    public function __construct(
        private readonly StudentPerformanceService $performanceService,
        private readonly PerformanceExportBuilder $exportBuilder,
        private readonly DataScopeService $dataScope,
        private readonly SensitiveDataService $sensitiveData
    ) {}

    public function index(Request $request)
    {
        /** @var User $actor */
        $actor = $request->user();
        $hideContact = $this->sensitiveData->isHidden($actor, 'contact_info');
        $hideBalances = $this->sensitiveData->isHidden($actor, 'balances');

        $dateRange = $this->performanceService->resolveDateRange($request);
        $filters = $this->performanceService->resolveFilters($request);

        $genderCounts = $this->performanceService->getGenderCounts($actor, $filters, $hideContact);
        $kpis = $this->performanceService->getGlobalKpis($actor, $filters, $dateRange, $hideContact);
        $students = $this->performanceService->getPaginatedStudents($actor, $filters, $dateRange, $hideContact, $hideBalances);

        $allowedPerPage = StudentPerformanceService::ALLOWED_PER_PAGE;

        return view('dashboard.students_performance', compact(
            'students',
            'kpis',
            'genderCounts',
            'dateRange',
            'filters',
            'allowedPerPage',
            'hideContact',
            'hideBalances'
        ));
    }

    public function exportExcel(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $hideContact = $this->sensitiveData->isHidden($actor, 'contact_info');
        $hideBalances = $this->sensitiveData->isHidden($actor, 'balances');

        $data = $this->performanceService->getExportData($request, $actor, $hideContact, $hideBalances);
        $table = $this->exportBuilder->buildStudentsExcelTable(
            $data['students'],
            $data['kpis'],
            $hideContact,
            $hideBalances
        );

        return $this->exportBuilder->buildExcelResponse(
            'students_performance',
            'أداء الطلاب',
            'تقرير أداء الطلاب الشامل (360°) — منصة ورتّل',
            $data['dateRange']['label'],
            $data['filterSummary'],
            $table['columns'],
            $table['rows'],
            $table['totals'],
            $data['generatedAt']
        );
    }

    public function exportPdf(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $hideContact = $this->sensitiveData->isHidden($actor, 'contact_info');
        $hideBalances = $this->sensitiveData->isHidden($actor, 'balances');

        $data = $this->performanceService->getExportData($request, $actor, $hideContact, $hideBalances);

        return $this->exportBuilder->buildPdfResponse(
            'dashboard.exports.students_performance_pdf',
            $data,
            'تقرير أداء الطلاب — ورتّل',
            'students_performance',
            $data['students']->count()
        );
    }

    public function activities(Request $request, int $student): JsonResponse
    {
        $studentUser = $this->resolveAuthorizedStudentUser($request->user(), $student);
        $dateRange = $this->performanceService->resolveDateRange($request);

        return response()->json([
            'status' => true,
            'data' => $this->performanceService->getStudentActivities($studentUser, $dateRange),
        ]);
    }

    public function ratings(Request $request, int $student): JsonResponse
    {
        $studentUser = $this->resolveAuthorizedStudentUser($request->user(), $student);
        $dateRange = $this->performanceService->resolveDateRange($request);

        return response()->json([
            'status' => true,
            'data' => $this->performanceService->getStudentRatings($studentUser, $dateRange),
        ]);
    }

    public function teachers(Request $request, int $student): JsonResponse
    {
        $studentUser = $this->resolveAuthorizedStudentUser($request->user(), $student);
        $dateRange = $this->performanceService->resolveDateRange($request);

        return response()->json([
            'status' => true,
            'data' => $this->performanceService->getStudentTeachers($studentUser, $dateRange),
        ]);
    }

    public function subscriptions(Request $request, int $student): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $studentUser = $this->resolveAuthorizedStudentUser($actor, $student);
        $dateRange = $this->performanceService->resolveDateRange($request);
        $hideBalances = $this->sensitiveData->isHidden($actor, 'balances');

        return response()->json([
            'status' => true,
            'data' => $this->performanceService->getStudentSubscriptions($studentUser, $dateRange, $hideBalances),
        ]);
    }

    /**
     * Resolve student by canonical `users.id` (falling back to `students.id` if needed)
     * and strictly enforce supervisor DataScope boundaries.
     */
    private function resolveAuthorizedStudentUser(User $actor, int $studentIdentifier): User
    {
        $user = User::query()
            ->where('role', 'student')
            ->whereKey($studentIdentifier)
            ->first();

        if (! $user) {
            $profile = Student::query()->whereKey($studentIdentifier)->first();
            if ($profile && $profile->user_id) {
                $user = User::query()
                    ->where('role', 'student')
                    ->whereKey($profile->user_id)
                    ->first();
            }
        }

        if (! $user) {
            abort(404, 'الطالب غير موجود.');
        }

        $scoped = User::query()->where('role', 'student')->whereKey($user->id);
        $this->dataScope->scopeStudents($scoped, $actor, 'view');

        if (! $scoped->exists()) {
            abort(403, 'غير مصرح لك بعرض بيانات هذا الطالب.');
        }

        return $user;
    }
}
