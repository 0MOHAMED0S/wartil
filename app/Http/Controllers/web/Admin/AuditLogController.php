<?php

namespace App\Http\Controllers\web\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\PermissionService;
use App\Services\SensitiveDataService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    private const ALLOWED_PER_PAGE = [15, 25, 50, 100];

    public function __construct(
        private readonly PermissionService $permissionService,
        private readonly AuditLogService $auditLog,
        private readonly SensitiveDataService $sensitiveData
    ) {}

    public function index(Request $request)
    {
        $actor = $request->user();
        $this->permissionService->authorizeOrAbort($actor, 'supervisors', 'view_audit');

        $filters = $this->extractFilters($request);

        // 1. Accurate Global Executive KPIs (SQL aggregates)
        $today = now()->toDateString();
        $totalLogs = AuditLog::count();
        $todayLogs = AuditLog::whereDate('created_at', $today)->count();
        $activeActorsToday = AuditLog::whereDate('created_at', $today)
            ->whereNotNull('actor_id')
            ->distinct('actor_id')
            ->count('actor_id');
        $sensitiveLogs = AuditLog::query()
            ->where(function (Builder $q) {
                $q->whereIn('module', AuditLogService::SENSITIVE_MODULES)
                    ->orWhereIn('action', AuditLogService::SENSITIVE_ACTIONS);
            })
            ->count();

        $stats = [
            'total_logs' => $totalLogs,
            'today_logs' => $todayLogs,
            'active_actors_today' => $activeActorsToday,
            'sensitive_logs' => $sensitiveLogs,
        ];

        // 2. Server-Side Filtered & Paginated Query
        $logs = $this->buildFilteredQuery($filters)
            ->paginate($filters['per_page'])
            ->withQueryString();

        // 3. Viewer-Safe Masked Payloads (respects SensitiveDataService)
        $logsPayload = [];
        $logs->getCollection()->transform(function (AuditLog $log) use ($actor, &$logsPayload) {
            $formatted = $this->auditLog->formatForViewer($actor, $log);
            $log->display = (object) $formatted;
            $logsPayload[$log->id] = $formatted;

            return $log;
        });

        // 4. Filter Dropdown Data
        $actors = User::query()
            ->whereIn('role', ['admin', 'supervisor'])
            ->orderBy('name')
            ->get(['id', 'name', 'role']);

        $moduleOptions = AuditLogService::MODULE_LABELS;
        $actionOptions = AuditLogService::ACTION_LABELS;

        $hiddenFields = $this->sensitiveData->hiddenFields($actor);

        return view('dashboard.audit_logs.index', [
            'logs' => $logs,
            'logsPayload' => $logsPayload,
            'stats' => $stats,
            'filters' => $filters,
            'actors' => $actors,
            'moduleOptions' => $moduleOptions,
            'actionOptions' => $actionOptions,
            'allowedPerPage' => self::ALLOWED_PER_PAGE,
            'hiddenFields' => $hiddenFields,
            'fieldLabels' => AuditLogService::FIELD_LABELS,
        ]);
    }

    public function exportCsv(Request $request)
    {
        $actor = $request->user();
        $this->permissionService->authorizeOrAbort($actor, 'supervisors', 'view_audit');

        $filters = $this->extractFilters($request);
        $query = $this->buildFilteredQuery($filters);

        $filename = 'wartil_audit_logs_'.now()->format('Y-m-d').'.csv';
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $columns = [
            'المعرف',
            'التاريخ والوقت',
            'المستخدم',
            'الدور',
            'الوحدة',
            'الإجراء',
            'العنصر المتأثر',
            'الوصف',
            'القيم السابقة',
            'القيم الجديدة',
            'عنوان IP',
        ];

        $callback = function () use ($query, $columns, $actor) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $columns);

            foreach ($query->cursor() as $log) {
                $row = $this->auditLog->formatForViewer($actor, $log);

                $oldFormatted = $this->auditLog->formatPayloadForCsv($row['old_values']);
                $newFormatted = $this->auditLog->formatPayloadForCsv($row['new_values']);

                fputcsv($handle, [
                    $row['id'],
                    $row['created_at_iso'],
                    $this->sanitizeCsvCell($row['actor_name']),
                    $this->sanitizeCsvCell($row['actor_role_label']),
                    $this->sanitizeCsvCell($row['module_label']),
                    $this->sanitizeCsvCell($row['action_label']),
                    $this->sanitizeCsvCell($row['subject_label'] ?? ''),
                    $this->sanitizeCsvCell($row['description']),
                    $this->sanitizeCsvCell($oldFormatted),
                    $this->sanitizeCsvCell($newFormatted),
                    $this->sanitizeCsvCell($row['ip_address']),
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * @return array{search: string, actor_id: string, module: string, action: string, date_from: string, date_to: string, per_page: int}
     */
    private function extractFilters(Request $request): array
    {
        $requestedPerPage = (int) $request->query('per_page', 25);
        $perPage = in_array($requestedPerPage, self::ALLOWED_PER_PAGE, true) ? $requestedPerPage : 25;

        return [
            'search' => trim((string) $request->query('search', '')),
            'actor_id' => trim((string) $request->query('actor_id', 'all')),
            'module' => trim((string) $request->query('module', 'all')),
            'action' => trim((string) $request->query('action', 'all')),
            'date_from' => trim((string) $request->query('date_from', '')),
            'date_to' => trim((string) $request->query('date_to', '')),
            'per_page' => $perPage,
        ];
    }

    /**
     * @param  array{search: string, actor_id: string, module: string, action: string, date_from: string, date_to: string, per_page: int}  $filters
     */
    private function buildFilteredQuery(array $filters): Builder
    {
        return AuditLog::query()
            ->module($filters['module'])
            ->action($filters['action'])
            ->actor($filters['actor_id'])
            ->dateRange($filters['date_from'], $filters['date_to'])
            ->search($filters['search'])
            ->latest('id');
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
