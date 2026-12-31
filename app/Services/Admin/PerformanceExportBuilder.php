<?php

namespace App\Services\Admin;

use Illuminate\Http\Response;
use Illuminate\Support\Collection;

class PerformanceExportBuilder
{
    /**
     * Build a styled, RTL Arabic Excel-compatible SpreadsheetML (.xls) download response
     * with Wartil emerald header styling, frozen header pane, auto-sized columns,
     * formula-injection safety, and a bold KPI totals summary row.
     *
     * @param  list<array{label: string, width: int, type?: 'String'|'Number'}>  $columns
     * @param  list<list<string|int|float|null>>  $rows
     * @param  list<string|int|float|null>  $totalsRow
     * @param  list<string>  $filterSummary
     */
    public function buildExcelResponse(
        string $filenameBase,
        string $sheetTitle,
        string $reportTitle,
        string $periodLabel,
        array $filterSummary,
        array $columns,
        array $rows,
        array $totalsRow,
        string $generatedAt
    ): Response {
        $xml = $this->renderSpreadsheetMlXml(
            $sheetTitle,
            $reportTitle,
            $periodLabel,
            $filterSummary,
            $columns,
            $rows,
            $totalsRow,
            $generatedAt
        );

        $filename = $filenameBase.'_'.now()->format('Y-m-d').'.xls';

        return response($xml, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'private, max-age=0, must-revalidate',
            'Pragma' => 'no-cache',
            'X-Export-Total-Records' => (string) count($rows),
        ]);
    }

    /**
     * Build an RTL Arabic A4-Landscape executive PDF download response via laravel-mpdf.
     *
     * @param  array<string, mixed>  $viewData
     */
    public function buildPdfResponse(
        string $viewName,
        array $viewData,
        string $documentTitle,
        string $filenameBase,
        int $totalRecords
    ): Response {
        $pdf = \PDF::loadView($viewName, $viewData, [], [
            'title' => $documentTitle,
            'format' => 'A4-L',
            'orientation' => 'L',
            'autoArabic' => true,
            'autoLangToFont' => true,
            'autoScriptToLang' => true,
            'margin_top' => 10,
            'margin_bottom' => 12,
            'margin_left' => 8,
            'margin_right' => 8,
        ]);

        $filename = $filenameBase.'_'.now()->format('Y-m-d').'.pdf';

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'private, max-age=0, must-revalidate',
            'X-Export-Total-Records' => (string) $totalRecords,
        ]);
    }

    /**
     * Build columns, rows, and totals row for "أداء المعلمين" Excel export.
     *
     * @param  Collection<int, object>  $teachers
     * @param  array<string, mixed>  $kpis
     * @return array{
     *     columns: list<array{label: string, width: int, type?: 'String'|'Number'}>,
     *     rows: list<list<string|int|float|null>>,
     *     totals: list<string|int|float|null>
     * }
     */
    public function buildTeachersExcelTable(
        Collection $teachers,
        array $kpis,
        bool $hideContact,
        bool $hideBalances
    ): array {
        $columns = [
            ['label' => '#', 'width' => 36, 'type' => 'Number'],
            ['label' => 'اسم المعلم', 'width' => 155, 'type' => 'String'],
            ['label' => 'الجنس', 'width' => 58, 'type' => 'String'],
            ['label' => 'الحالة الآن', 'width' => 76, 'type' => 'String'],
            ['label' => 'الفئة / المسارات', 'width' => 165, 'type' => 'String'],
            ['label' => 'ساعات التدريس الفعلي', 'width' => 115, 'type' => 'String'],
            ['label' => 'ساعات التواجد أونلاين', 'width' => 115, 'type' => 'String'],
            ['label' => 'المكالمات الخاصة', 'width' => 82, 'type' => 'Number'],
            ['label' => 'الحجوزات', 'width' => 68, 'type' => 'Number'],
            ['label' => 'جلسات المقرأة', 'width' => 76, 'type' => 'Number'],
            ['label' => 'إجمالي الجلسات', 'width' => 82, 'type' => 'Number'],
            ['label' => 'طلاب مصريون', 'width' => 76, 'type' => 'Number'],
            ['label' => 'طلاب عرب', 'width' => 68, 'type' => 'Number'],
            ['label' => 'طلاب أخرى', 'width' => 68, 'type' => 'Number'],
            ['label' => 'متوسط التقييم', 'width' => 76, 'type' => 'Number'],
            ['label' => 'عدد التقييمات', 'width' => 76, 'type' => 'Number'],
            ['label' => 'الرصيد الحالي (ج.م)', 'width' => 98, 'type' => $hideBalances ? 'String' : 'Number'],
        ];

        if (! $hideContact) {
            $columns[] = ['label' => 'رقم التواصل', 'width' => 108, 'type' => 'String'];
        }
        $columns[] = ['label' => 'تاريخ الانضمام', 'width' => 88, 'type' => 'String'];

        $rows = [];
        $sumEg = 0;
        $sumArab = 0;
        $sumOther = 0;
        $sumBalance = 0.0;

        foreach ($teachers->values() as $idx => $teacher) {
            $catTracks = [];
            if (! empty($teacher->category_name)) {
                $catTracks[] = $teacher->category_name;
            }
            if (! empty($teacher->tracks)) {
                $catTracks[] = implode('، ', $teacher->tracks);
            }

            $sumEg += (int) $teacher->egyptian_students_count;
            $sumArab += (int) $teacher->arab_students_count;
            $sumOther += (int) $teacher->other_students_count;
            if (! $hideBalances) {
                $sumBalance += (float) ($teacher->balance ?? 0);
            }

            $row = [
                $idx + 1,
                $teacher->name,
                $teacher->gender_label,
                $teacher->is_online ? 'متصل الآن' : 'غير متصل',
                $catTracks !== [] ? implode(' — ', $catTracks) : '—',
                $teacher->teaching_formatted.' ('.number_format((float) $teacher->teaching_hours, 1).' س)',
                $teacher->online_formatted.' ('.number_format((float) $teacher->online_hours, 1).' س)',
                (int) $teacher->calls_count,
                (int) $teacher->bookings_count,
                (int) $teacher->maqra_count,
                (int) $teacher->total_sessions,
                (int) $teacher->egyptian_students_count,
                (int) $teacher->arab_students_count,
                (int) $teacher->other_students_count,
                round((float) $teacher->avg_rating, 1),
                (int) $teacher->reviews_count,
                $hideBalances ? 'محجوب' : round((float) ($teacher->balance ?? 0), 2),
            ];

            if (! $hideContact) {
                $row[] = $teacher->phone ?? '—';
            }
            $row[] = $teacher->joined_at;

            $rows[] = $row;
        }

        $totals = [
            '',
            'الإجمالي ('.count($rows).' معلم)',
            '',
            'متصل: '.(int) ($kpis['online_now'] ?? 0),
            '',
            number_format((float) ($kpis['total_teaching_hours'] ?? 0), 1).' س',
            ($kpis['total_online_formatted'] ?? '0 د').' ('.number_format((float) ($kpis['total_online_hours'] ?? 0), 1).' س)',
            (int) ($kpis['total_calls'] ?? 0),
            (int) ($kpis['total_bookings'] ?? 0),
            (int) ($kpis['total_maqra'] ?? 0),
            (int) ($kpis['total_sessions'] ?? 0),
            $sumEg,
            $sumArab,
            $sumOther,
            round((float) ($kpis['overall_avg_rating'] ?? 0), 1),
            (int) ($kpis['total_reviews'] ?? 0),
            $hideBalances ? 'محجوب' : round($sumBalance, 2),
        ];

        if (! $hideContact) {
            $totals[] = '';
        }
        $totals[] = '';

        return [
            'columns' => $columns,
            'rows' => $rows,
            'totals' => $totals,
        ];
    }

    /**
     * Build columns, rows, and totals row for "أداء الطلاب" Excel export.
     *
     * @param  Collection<int, object>  $students
     * @param  array<string, mixed>  $kpis
     * @return array{
     *     columns: list<array{label: string, width: int, type?: 'String'|'Number'}>,
     *     rows: list<list<string|int|float|null>>,
     *     totals: list<string|int|float|null>
     * }
     */
    public function buildStudentsExcelTable(
        Collection $students,
        array $kpis,
        bool $hideContact,
        bool $hideBalances
    ): array {
        $columns = [
            ['label' => '#', 'width' => 36, 'type' => 'Number'],
            ['label' => 'اسم الطالب', 'width' => 155, 'type' => 'String'],
            ['label' => 'الجنس', 'width' => 58, 'type' => 'String'],
            ['label' => 'الدولة / المنطقة', 'width' => 128, 'type' => 'String'],
            ['label' => 'ساعات التعلم', 'width' => 112, 'type' => 'String'],
            ['label' => 'المكالمات الخاصة', 'width' => 82, 'type' => 'Number'],
            ['label' => 'الحجوزات', 'width' => 68, 'type' => 'Number'],
            ['label' => 'حضور المقرأة', 'width' => 76, 'type' => 'Number'],
            ['label' => 'إجمالي الجلسات', 'width' => 82, 'type' => 'Number'],
            ['label' => 'عدد المعلمين', 'width' => 76, 'type' => 'Number'],
            ['label' => 'التقييمات المقدّمة', 'width' => 88, 'type' => 'Number'],
            ['label' => 'متوسط التقييم المقدّم', 'width' => 92, 'type' => 'Number'],
            ['label' => 'الباقة النشطة', 'width' => 125, 'type' => 'String'],
            ['label' => 'الدقائق / الرصيد المتبقي', 'width' => 105, 'type' => $hideBalances ? 'String' : 'Number'],
        ];

        if (! $hideContact) {
            $columns[] = ['label' => 'رقم التواصل', 'width' => 108, 'type' => 'String'];
        }
        $columns[] = ['label' => 'تاريخ الانضمام', 'width' => 88, 'type' => 'String'];

        $rows = [];
        $sumRemaining = 0;

        foreach ($students->values() as $idx => $student) {
            $countryRegion = ($student->country_name && $student->country_name !== 'غير محدد')
                ? $student->country_name.' ('.$student->region_label.')'
                : $student->region_label;

            if (! $hideBalances) {
                $sumRemaining += (int) ($student->remaining_minutes ?? 0);
            }

            $row = [
                $idx + 1,
                $student->name,
                $student->gender_label,
                $countryRegion,
                $student->learning_formatted.' ('.number_format((float) $student->learning_hours, 1).' س)',
                (int) $student->calls_count,
                (int) $student->bookings_count,
                (int) $student->maqra_count,
                (int) $student->total_sessions,
                (int) $student->teachers_count,
                (int) $student->ratings_given_count,
                round((float) $student->avg_rating_given, 1),
                $hideBalances ? 'محجوب' : $student->package_name,
                $hideBalances ? 'محجوب' : (int) ($student->remaining_minutes ?? 0),
            ];

            if (! $hideContact) {
                $row[] = $student->phone ?? '—';
            }
            $row[] = $student->joined_at;

            $rows[] = $row;
        }

        $totals = [
            '',
            'الإجمالي ('.count($rows).' طالب)',
            '',
            'نشط بالفترة: '.(int) ($kpis['active_students_in_period'] ?? 0),
            ($kpis['total_learning_formatted'] ?? '0 د').' ('.number_format((float) ($kpis['total_learning_hours'] ?? 0), 1).' س)',
            (int) ($kpis['total_calls'] ?? 0),
            (int) ($kpis['total_bookings'] ?? 0),
            (int) ($kpis['total_maqra'] ?? 0),
            (int) ($kpis['total_sessions'] ?? 0),
            '',
            (int) ($kpis['total_ratings_given'] ?? 0),
            round((float) ($kpis['overall_avg_rating_given'] ?? 0), 1),
            '',
            $hideBalances ? 'محجوب' : $sumRemaining,
        ];

        if (! $hideContact) {
            $totals[] = '';
        }
        $totals[] = '';

        return [
            'columns' => $columns,
            'rows' => $rows,
            'totals' => $totals,
        ];
    }

    /**
     * Render valid Microsoft Excel 2003+ SpreadsheetML XML with RTL direction,
     * Wartil emerald styling, frozen header row, and UTF-8 Arabic integrity.
     *
     * @param  list<array{label: string, width: int, type?: 'String'|'Number'}>  $columns
     * @param  list<list<string|int|float|null>>  $rows
     * @param  list<string|int|float|null>  $totalsRow
     * @param  list<string>  $filterSummary
     */
    private function renderSpreadsheetMlXml(
        string $sheetTitle,
        string $reportTitle,
        string $periodLabel,
        array $filterSummary,
        array $columns,
        array $rows,
        array $totalsRow,
        string $generatedAt
    ): string {
        $colCount = count($columns);
        $mergeAcross = max(0, $colCount - 1);
        $safeSheet = mb_substr((string) preg_replace('/[\\\\\/\?\*\[\]:]/', '', $sheetTitle), 0, 31) ?: 'Report';

        $metaLine = 'الفترة: '.$periodLabel.'  |  تاريخ التصدير: '.$generatedAt;
        if ($filterSummary !== []) {
            $metaLine .= '  |  الفلاتر: '.implode(' • ', $filterSummary);
        }

        $out = [];
        $out[] = '<?xml version="1.0" encoding="UTF-8"?>';
        $out[] = '<?mso-application progid="Excel.Sheet"?>';
        $out[] = '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">';
        $out[] = '<Styles>';
        $out[] = '<Style ss:ID="Default" ss:Name="Normal"><Alignment ss:Horizontal="Right" ss:Vertical="Center" ss:ReadingOrder="RightToLeft"/><Font ss:FontName="Cairo" ss:Size="10" ss:Color="#1E293B"/></Style>';
        $out[] = '<Style ss:ID="Title"><Alignment ss:Horizontal="Right" ss:Vertical="Center" ss:ReadingOrder="RightToLeft"/><Font ss:FontName="Cairo" ss:Size="14" ss:Bold="1" ss:Color="#FFFFFF"/><Interior ss:Color="#1A4D2E" ss:Pattern="Solid"/></Style>';
        $out[] = '<Style ss:ID="Meta"><Alignment ss:Horizontal="Right" ss:Vertical="Center" ss:ReadingOrder="RightToLeft"/><Font ss:FontName="Cairo" ss:Size="9" ss:Color="#334155"/><Interior ss:Color="#F0FDFA" ss:Pattern="Solid"/><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#99F6E4"/></Borders></Style>';
        $out[] = '<Style ss:ID="Header"><Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1" ss:ReadingOrder="RightToLeft"/><Font ss:FontName="Cairo" ss:Size="10" ss:Bold="1" ss:Color="#FFFFFF"/><Interior ss:Color="#0D9488" ss:Pattern="Solid"/><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#0F766E"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#14B8A6"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#14B8A6"/></Borders></Style>';
        $out[] = '<Style ss:ID="RowEven"><Alignment ss:Horizontal="Right" ss:Vertical="Center" ss:WrapText="1" ss:ReadingOrder="RightToLeft"/><Font ss:FontName="Cairo" ss:Size="10" ss:Color="#1E293B"/><Interior ss:Color="#FFFFFF" ss:Pattern="Solid"/><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/></Borders></Style>';
        $out[] = '<Style ss:ID="RowOdd"><Alignment ss:Horizontal="Right" ss:Vertical="Center" ss:WrapText="1" ss:ReadingOrder="RightToLeft"/><Font ss:FontName="Cairo" ss:Size="10" ss:Color="#1E293B"/><Interior ss:Color="#F8FAFC" ss:Pattern="Solid"/><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/></Borders></Style>';
        $out[] = '<Style ss:ID="NumEven"><Alignment ss:Horizontal="Center" ss:Vertical="Center"/><Font ss:FontName="Cairo" ss:Size="10" ss:Color="#0F172A"/><Interior ss:Color="#FFFFFF" ss:Pattern="Solid"/><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/></Borders></Style>';
        $out[] = '<Style ss:ID="NumOdd"><Alignment ss:Horizontal="Center" ss:Vertical="Center"/><Font ss:FontName="Cairo" ss:Size="10" ss:Color="#0F172A"/><Interior ss:Color="#F8FAFC" ss:Pattern="Solid"/><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E2E8F0"/></Borders></Style>';
        $out[] = '<Style ss:ID="Totals"><Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:ReadingOrder="RightToLeft"/><Font ss:FontName="Cairo" ss:Size="10" ss:Bold="1" ss:Color="#1A4D2E"/><Interior ss:Color="#ECFDF5" ss:Pattern="Solid"/><Borders><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="2" ss:Color="#0D9488"/><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="2" ss:Color="#0D9488"/></Borders></Style>';
        $out[] = '</Styles>';

        $out[] = '<Worksheet ss:Name="'.$this->xmlEscape($safeSheet).'">';
        $out[] = '<Table>';

        foreach ($columns as $col) {
            $width = max(40, (int) ($col['width'] ?? 90));
            $out[] = '<Column ss:AutoFitWidth="1" ss:Width="'.$width.'"/>';
        }

        // Row 1: Executive Title
        $out[] = '<Row ss:Height="30"><Cell ss:MergeAcross="'.$mergeAcross.'" ss:StyleID="Title"><Data ss:Type="String">'.$this->xmlEscape($reportTitle).'</Data></Cell></Row>';

        // Row 2: Active Period & Filters Meta
        $out[] = '<Row ss:Height="22"><Cell ss:MergeAcross="'.$mergeAcross.'" ss:StyleID="Meta"><Data ss:Type="String">'.$this->xmlEscape($metaLine).'</Data></Cell></Row>';

        // Row 3: Column Headers (frozen)
        $headerCells = [];
        foreach ($columns as $col) {
            $headerCells[] = '<Cell ss:StyleID="Header"><Data ss:Type="String">'.$this->xmlEscape($col['label']).'</Data></Cell>';
        }
        $out[] = '<Row ss:Height="26">'.implode('', $headerCells).'</Row>';

        // Data Rows
        foreach ($rows as $rowIndex => $row) {
            $isOdd = ($rowIndex % 2) === 1;
            $cells = [];
            foreach ($row as $colIndex => $val) {
                $colType = $columns[$colIndex]['type'] ?? 'String';
                if ($colType === 'Number' && is_numeric($val)) {
                    $style = $isOdd ? 'NumOdd' : 'NumEven';
                    $cells[] = '<Cell ss:StyleID="'.$style.'"><Data ss:Type="Number">'.$val.'</Data></Cell>';
                } else {
                    $style = $isOdd ? 'RowOdd' : 'RowEven';
                    $cells[] = '<Cell ss:StyleID="'.$style.'"><Data ss:Type="String">'.$this->xmlEscape($this->sanitizeExcelString((string) ($val ?? ''))).'</Data></Cell>';
                }
            }
            $out[] = '<Row ss:Height="22">'.implode('', $cells).'</Row>';
        }

        // Totals Summary Row
        if ($totalsRow !== []) {
            $totalCells = [];
            foreach ($totalsRow as $colIndex => $val) {
                $colType = $columns[$colIndex]['type'] ?? 'String';
                if ($colType === 'Number' && is_numeric($val)) {
                    $totalCells[] = '<Cell ss:StyleID="Totals"><Data ss:Type="Number">'.$val.'</Data></Cell>';
                } else {
                    $totalCells[] = '<Cell ss:StyleID="Totals"><Data ss:Type="String">'.$this->xmlEscape($this->sanitizeExcelString((string) ($val ?? ''))).'</Data></Cell>';
                }
            }
            $out[] = '<Row ss:Height="25">'.implode('', $totalCells).'</Row>';
        }

        $out[] = '</Table>';
        $out[] = '<WorksheetOptions xmlns="urn:schemas-microsoft-com:office:excel">';
        $out[] = '<DisplayRightToLeft/>';
        $out[] = '<FreezePanes/>';
        $out[] = '<FrozenNoSplit/>';
        $out[] = '<SplitHorizontal>3</SplitHorizontal>';
        $out[] = '<TopRowBottomPane>3</TopRowBottomPane>';
        $out[] = '<ActivePane>2</ActivePane>';
        $out[] = '</WorksheetOptions>';
        $out[] = '</Worksheet>';
        $out[] = '</Workbook>';

        return implode("\n", $out);
    }

    /**
     * Neutralize spreadsheet formula injection characters (=, +, -, @, tab, CR) on exported text cells.
     */
    private function sanitizeExcelString(string $value): string
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            return '';
        }

        if (preg_match('/^[=+\-@\t\r]/', $trimmed) === 1) {
            return "'".$trimmed;
        }

        return $trimmed;
    }

    private function xmlEscape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
