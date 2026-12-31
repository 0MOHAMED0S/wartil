<!DOCTYPE html>
<html dir="rtl" lang="ar">
<head>
    <meta charset="UTF-8">
    <title>تقرير أداء المعلمين — ورتّل</title>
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
        .status-on { color: #15803d; font-weight: bold; }
        .status-off { color: #64748b; }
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
        <div class="header-title">تقرير أداء المعلمين الشامل (360°) — منصة ورتّل</div>
        <div class="header-meta">
            الفترة الزمنية: {{ $dateRange['label'] }} &nbsp;|&nbsp;
            إجمالي السجلات المصدّرة: {{ number_format($teachers->count()) }} معلم &nbsp;|&nbsp;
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
                <span class="kpi-label">إجمالي المعلمين</span>
                <span class="kpi-value">{{ number_format($kpis['total_teachers']) }}</span>
            </td>
            <td class="kpi-cell">
                <span class="kpi-label">المتصلون الآن</span>
                <span class="kpi-value">{{ number_format($kpis['online_now']) }}</span>
            </td>
            <td class="kpi-cell">
                <span class="kpi-label">ساعات التدريس الفعلي</span>
                <span class="kpi-value">{{ number_format($kpis['total_teaching_hours'], 1) }} س</span>
            </td>
            <td class="kpi-cell">
                <span class="kpi-label">إجمالي التواجد أونلاين</span>
                <span class="kpi-value">{{ $kpis['total_online_formatted'] }}</span>
            </td>
            <td class="kpi-cell">
                <span class="kpi-label">الجلسات / التقييم</span>
                <span class="kpi-value">{{ number_format($kpis['total_sessions']) }} / {{ number_format($kpis['overall_avg_rating'], 1) }} ★</span>
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th>#</th>
                <th>اسم المعلم</th>
                <th>الجنس</th>
                <th>الحالة</th>
                <th>الفئة / المسارات</th>
                <th>التدريس الفعلي</th>
                <th>التواجد أونلاين</th>
                <th>مكالمات</th>
                <th>حجوزات</th>
                <th>مقرأة</th>
                <th>الإجمالي</th>
                <th>مصري</th>
                <th>عربي</th>
                <th>أخرى</th>
                <th>التقييم</th>
                <th>الرصيد (ج.م)</th>
                @if(!$hideContact)
                    <th>التواصل</th>
                @endif
                <th>الانضمام</th>
            </tr>
        </thead>
        <tbody>
            @php
                $sumEg = 0;
                $sumArab = 0;
                $sumOther = 0;
                $sumBalance = 0.0;
            @endphp
            @forelse($teachers as $idx => $teacher)
                @php
                    $catTracks = [];
                    if (! empty($teacher->category_name)) {
                        $catTracks[] = $teacher->category_name;
                    }
                    if (! empty($teacher->tracks)) {
                        $catTracks[] = implode('، ', array_slice($teacher->tracks, 0, 2));
                    }
                    $sumEg += (int) $teacher->egyptian_students_count;
                    $sumArab += (int) $teacher->arab_students_count;
                    $sumOther += (int) $teacher->other_students_count;
                    if (! $hideBalances) {
                        $sumBalance += (float) ($teacher->balance ?? 0);
                    }
                @endphp
                <tr class="{{ $idx % 2 === 1 ? 'zebra' : '' }}">
                    <td>{{ $idx + 1 }}</td>
                    <td class="text-right"><strong>{{ $teacher->name }}</strong></td>
                    <td>{{ $teacher->gender_label }}</td>
                    <td class="{{ $teacher->is_online ? 'status-on' : 'status-off' }}">{{ $teacher->is_online ? 'متصل' : 'غير متصل' }}</td>
                    <td class="text-right">{{ $catTracks !== [] ? implode(' — ', $catTracks) : '—' }}</td>
                    <td><strong>{{ $teacher->teaching_formatted }}</strong><br><small>({{ number_format($teacher->teaching_hours, 1) }} س)</small></td>
                    <td>{{ $teacher->online_formatted }}<br><small>({{ number_format($teacher->online_hours, 1) }} س)</small></td>
                    <td>{{ $teacher->calls_count }}</td>
                    <td>{{ $teacher->bookings_count }}</td>
                    <td>{{ $teacher->maqra_count }}</td>
                    <td><strong>{{ $teacher->total_sessions }}</strong></td>
                    <td>{{ $teacher->egyptian_students_count }}</td>
                    <td>{{ $teacher->arab_students_count }}</td>
                    <td>{{ $teacher->other_students_count }}</td>
                    <td>{{ number_format($teacher->avg_rating, 1) }} ({{ $teacher->reviews_count }})</td>
                    <td>{{ $hideBalances ? 'محجوب' : number_format((float) ($teacher->balance ?? 0), 2) }}</td>
                    @if(!$hideContact)
                        <td dir="ltr">{{ $teacher->phone ?? '—' }}</td>
                    @endif
                    <td>{{ $teacher->joined_at }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $hideContact ? 17 : 18 }}" style="padding: 16px; color: #64748b;">
                        لا يوجد معلمون مطابقون لمعايير التصفية الحالية.
                    </td>
                </tr>
            @endforelse
            @if($teachers->count() > 0)
                <tr class="totals-row">
                    <td colspan="5" class="text-right">الإجمالي العام ({{ number_format($teachers->count()) }} معلم)</td>
                    <td>{{ number_format($kpis['total_teaching_hours'], 1) }} س</td>
                    <td>{{ $kpis['total_online_formatted'] }}</td>
                    <td>{{ number_format($kpis['total_calls']) }}</td>
                    <td>{{ number_format($kpis['total_bookings']) }}</td>
                    <td>{{ number_format($kpis['total_maqra']) }}</td>
                    <td>{{ number_format($kpis['total_sessions']) }}</td>
                    <td>{{ number_format($sumEg) }}</td>
                    <td>{{ number_format($sumArab) }}</td>
                    <td>{{ number_format($sumOther) }}</td>
                    <td>{{ number_format($kpis['overall_avg_rating'], 1) }} ({{ number_format($kpis['total_reviews']) }})</td>
                    <td>{{ $hideBalances ? 'محجوب' : number_format($sumBalance, 2) }}</td>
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

