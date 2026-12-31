<!DOCTYPE html>
<html dir="rtl" lang="ar">
<head>
    <meta charset="UTF-8">
    <title>تقرير أداء الطلاب — ورتّل</title>
    <style>
        body {
            font-family: 'cairo', 'dejavusans', sans-serif;
            font-size: 9.5px;
            color: #1e293b;
            direction: rtl;
        }
        .header-banner {
            background-color: #1a4d2e;
            color: #ffffff;
            padding: 12px 16px;
            border-radius: 6px;
            margin-bottom: 10px;
        }
        .header-title {
            font-size: 16px;
            font-weight: bold;
            margin: 0 0 4px 0;
        }
        .header-meta {
            font-size: 9.5px;
            color: #d1fae5;
            margin: 0;
        }
        .filter-bar {
            background-color: #f0fdfa;
            border: 1px solid #99f6e4;
            padding: 6px 10px;
            border-radius: 4px;
            margin-bottom: 10px;
            font-size: 9px;
            color: #0f766e;
        }
        .kpi-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px 0;
            margin: 0 -6px 10px -6px;
        }
        .kpi-cell {
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 5px;
            padding: 7px 8px;
            text-align: center;
            width: 20%;
        }
        .kpi-label {
            font-size: 8.5px;
            color: #64748b;
            display: block;
            margin-bottom: 2px;
        }
        .kpi-value {
            font-size: 13px;
            font-weight: bold;
            color: #1a4d2e;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        .data-table th {
            background-color: #0d9488;
            color: #ffffff;
            font-weight: bold;
            padding: 6px 4px;
            border: 1px solid #0f766e;
            text-align: center;
            font-size: 8.5px;
        }
        .data-table td {
            padding: 5px 4px;
            border: 1px solid #e2e8f0;
            text-align: center;
            font-size: 8.5px;
            vertical-align: middle;
        }
        .data-table td.text-right {
            text-align: right;
        }
        .data-table tr.zebra td {
            background-color: #f8fafc;
        }
        .data-table tr.totals-row td {
            background-color: #ecfdf5;
            font-weight: bold;
            color: #1a4d2e;
            border-top: 2px solid #0d9488;
            border-bottom: 2px solid #0d9488;
        }
        .footer-note {
            margin-top: 10px;
            text-align: left;
            font-size: 8px;
            color: #64748b;
        }
    </style>
</head>
<body>
    <div class="header-banner">
        <div class="header-title">تقرير أداء الطلاب الشامل (360°) — منصة ورتّل</div>
        <div class="header-meta">
            الفترة الزمنية: {{ $dateRange['label'] }} &nbsp;|&nbsp;
            إجمالي السجلات المصدّرة: {{ number_format($students->count()) }} طالب &nbsp;|&nbsp;
            تاريخ التصدير: {{ $generatedAt }}
        </div>
    </div>

    @if(!empty($filterSummary))
        <div class="filter-bar">
            <strong>الفلاتر المطبّقة:</strong> {{ implode('  •  ', $filterSummary) }}
        </div>
    @endif

    <table class="kpi-table">
        <tr>
            <td class="kpi-cell">
                <span class="kpi-label">إجمالي الطلاب</span>
                <span class="kpi-value">{{ number_format($kpis['total_students']) }}</span>
            </td>
            <td class="kpi-cell">
                <span class="kpi-label">النشطون في الفترة</span>
                <span class="kpi-value">{{ number_format($kpis['active_students_in_period']) }}</span>
            </td>
            <td class="kpi-cell">
                <span class="kpi-label">إجمالي ساعات التعلم</span>
                <span class="kpi-value">{{ $kpis['total_learning_formatted'] }}</span>
            </td>
            <td class="kpi-cell">
                <span class="kpi-label">إجمالي الجلسات</span>
                <span class="kpi-value">{{ number_format($kpis['total_sessions']) }}</span>
            </td>
            <td class="kpi-cell">
                <span class="kpi-label">التقييمات المقدمة</span>
                <span class="kpi-value">{{ number_format($kpis['total_ratings_given']) }} ({{ number_format($kpis['overall_avg_rating_given'], 1) }} ★)</span>
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th>#</th>
                <th>اسم الطالب</th>
                <th>الجنس</th>
                <th>الدولة / المنطقة</th>
                <th>ساعات التعلم</th>
                <th>مكالمات</th>
                <th>حجوزات</th>
                <th>المقرأة</th>
                <th>إجمالي الجلسات</th>
                <th>المعلمون</th>
                <th>التقييمات المقدّمة</th>
                <th>الباقة النشطة</th>
                <th>الدقائق المتبقية</th>
                @if(!$hideContact)
                    <th>التواصل</th>
                @endif
                <th>الانضمام</th>
            </tr>
        </thead>
        <tbody>
            @php
                $sumRemaining = 0;
            @endphp
            @forelse($students as $idx => $student)
                @php
                    $countryRegion = ($student->country_name && $student->country_name !== 'غير محدد')
                        ? $student->country_name.' ('.$student->region_label.')'
                        : $student->region_label;
                    if (! $hideBalances) {
                        $sumRemaining += (int) ($student->remaining_minutes ?? 0);
                    }
                @endphp
                <tr class="{{ $idx % 2 === 1 ? 'zebra' : '' }}">
                    <td>{{ $idx + 1 }}</td>
                    <td class="text-right"><strong>{{ $student->name }}</strong></td>
                    <td>{{ $student->gender_label }}</td>
                    <td class="text-right">{{ $countryRegion }}</td>
                    <td><strong>{{ $student->learning_formatted }}</strong><br><small>({{ number_format($student->learning_hours, 1) }} س)</small></td>
                    <td>{{ $student->calls_count }}</td>
                    <td>{{ $student->bookings_count }}</td>
                    <td>{{ $student->maqra_count }}</td>
                    <td><strong>{{ $student->total_sessions }}</strong></td>
                    <td>{{ $student->teachers_count }}</td>
                    <td>{{ $student->ratings_given_count }} ({{ number_format($student->avg_rating_given, 1) }} ★)</td>
                    <td class="text-right">{{ $hideBalances ? 'محجوب' : $student->package_name }}</td>
                    <td>{{ $hideBalances ? 'محجوب' : number_format((int) ($student->remaining_minutes ?? 0)).' د' }}</td>
                    @if(!$hideContact)
                        <td dir="ltr">{{ $student->phone ?? '—' }}</td>
                    @endif
                    <td>{{ $student->joined_at }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $hideContact ? 14 : 15 }}" style="padding: 16px; color: #64748b;">
                        لا يوجد طلاب مطابقون لمعايير التصفية الحالية.
                    </td>
                </tr>
            @endforelse
            @if($students->count() > 0)
                <tr class="totals-row">
                    <td colspan="4" class="text-right">الإجمالي العام ({{ number_format($students->count()) }} طالب)</td>
                    <td>{{ $kpis['total_learning_formatted'] }}</td>
                    <td>{{ number_format($kpis['total_calls']) }}</td>
                    <td>{{ number_format($kpis['total_bookings']) }}</td>
                    <td>{{ number_format($kpis['total_maqra']) }}</td>
                    <td>{{ number_format($kpis['total_sessions']) }}</td>
                    <td>—</td>
                    <td>{{ number_format($kpis['total_ratings_given']) }} ({{ number_format($kpis['overall_avg_rating_given'], 1) }} ★)</td>
                    <td>—</td>
                    <td>{{ $hideBalances ? 'محجوب' : number_format($sumRemaining).' د' }}</td>
                    @if(!$hideContact)
                        <td>—</td>
                    @endif
                    <td>—</td>
                </tr>
            @endif
        </tbody>
    </table>

    <div class="footer-note">منصة ورتّل لتعليم القرآن الكريم — تقرير تنفيذي صادر تلقائياً</div>
</body>
</html>

