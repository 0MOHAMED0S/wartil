<?php

namespace App\Http\Controllers\web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Teacher;
use App\Models\TeacherCategory;
use App\Models\Track;
use App\Models\User;
use App\Services\Admin\PerformanceExportBuilder;
use App\Services\Admin\TeacherPerformanceService;
use App\Services\DataScopeService;
use App\Services\SensitiveDataService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;

class TeacherManagementController extends Controller
{
    public function __construct(
        private readonly TeacherPerformanceService $performanceService,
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
        $teachers = $this->performanceService->getPaginatedTeachers($actor, $filters, $dateRange, $hideContact, $hideBalances);

        $tracks = Schema::hasTable('tracks')
            ? Track::query()->orderBy('name')->get(['id', 'name'])
            : collect();

        $categories = Schema::hasTable('teacher_categories')
            ? TeacherCategory::query()->orderBy('name')->get(['id', 'name'])
            : collect();

        $allowedPerPage = TeacherPerformanceService::ALLOWED_PER_PAGE;

        return view('dashboard.teachers_management', compact(
            'teachers',
            'kpis',
            'genderCounts',
            'dateRange',
            'filters',
            'tracks',
            'categories',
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
        $table = $this->exportBuilder->buildTeachersExcelTable(
            $data['teachers'],
            $data['kpis'],
            $hideContact,
            $hideBalances
        );

        return $this->exportBuilder->buildExcelResponse(
            'teachers_performance',
            'أداء المعلمين',
            'تقرير أداء المعلمين الشامل (360°) — منصة ورتّل',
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
            'dashboard.exports.teachers_performance_pdf',
            $data,
            'تقرير أداء المعلمين — ورتّل',
            'teachers_performance',
            $data['teachers']->count()
        );
    }

    public function ratings(Request $request, Teacher $teacher): JsonResponse
    {
        $this->authorizeTeacherScope($request->user(), $teacher);
        $dateRange = $this->performanceService->resolveDateRange($request);

        return response()->json([
            'status' => true,
            'data' => $this->performanceService->getTeacherRatings($teacher, $dateRange),
        ]);
    }

    public function activities(Request $request, Teacher $teacher): JsonResponse
    {
        $this->authorizeTeacherScope($request->user(), $teacher);
        $dateRange = $this->performanceService->resolveDateRange($request);

        return response()->json([
            'status' => true,
            'data' => $this->performanceService->getTeacherActivities($teacher, $dateRange),
        ]);
    }

    public function onlineLogs(Request $request, Teacher $teacher): JsonResponse
    {
        $this->authorizeTeacherScope($request->user(), $teacher);
        $dateRange = $this->performanceService->resolveDateRange($request);

        return response()->json([
            'status' => true,
            'data' => $this->performanceService->getTeacherOnlineLogs($teacher, $dateRange),
        ]);
    }

    public function students(Request $request, Teacher $teacher): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->authorizeTeacherScope($actor, $teacher);

        $dateRange = $this->performanceService->resolveDateRange($request);
        $hideContact = $this->sensitiveData->isHidden($actor, 'contact_info');

        return response()->json([
            'status' => true,
            'data' => $this->performanceService->getTeacherStudents($teacher, $dateRange, $hideContact),
        ]);
    }

    public function financials(Request $request, Teacher $teacher): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->authorizeTeacherScope($actor, $teacher);

        $dateRange = $this->performanceService->resolveDateRange($request);
        $hideBalances = $this->sensitiveData->isHidden($actor, 'balances');

        return response()->json([
            'status' => true,
            'data' => $this->performanceService->getTeacherFinancials($teacher, $dateRange, $hideBalances),
        ]);
    }

    private function authorizeTeacherScope(User $actor, Teacher $teacher): void
    {
        $scoped = Teacher::query()->whereKey($teacher->id);
        $this->dataScope->scopeTeachers($scoped, $actor, 'view');

        if (! $scoped->exists()) {
            abort(403, 'غير مصرح لك بعرض بيانات هذا المعلم.');
        }
    }
}
