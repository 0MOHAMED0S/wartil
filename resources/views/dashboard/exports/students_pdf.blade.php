<!DOCTYPE html>
<html dir="rtl" lang="ar">
<head>
    <meta charset="UTF-8">
    <title>قائمة الطلاب</title>
    <style>
        body {
            font-family: 'cairo', sans-serif;
            font-size: 12px;
            color: #333;
        }
        h2 {
            text-align: center;
            color: #2d8a74;
            margin-bottom: 20px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        table, th, td {
            border: 1px solid #dddddd;
        }
        th, td {
            padding: 8px;
            text-align: right;
        }
        th {
            background-color: #f2f2f2;
            color: #333;
            font-weight: bold;
        }
    </style>
</head>
<body>

    <h2>سجل الطلاب - ورتل</h2>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>المعرف (ID)</th>
                <th>اسم الطالب</th>
                <th>البريد الإلكتروني</th>
                <th>رقم الهاتف</th>
                <th>النوع</th>
                <th>البلد</th>
                <th>الرصيد المتبقي (دقائق)</th>
                <th>تاريخ التسجيل</th>
            </tr>
        </thead>
        <tbody>
            @php
                $sensitiveService = app(\App\Services\SensitiveDataService::class);
                $maskContact = isset($hideContact)
                    ? (bool) $hideContact
                    : (auth()->check() && $sensitiveService->isHidden(auth()->user(), 'contact_info'));
                $maskBalances = isset($hideBalances)
                    ? (bool) $hideBalances
                    : (auth()->check() && $sensitiveService->isHidden(auth()->user(), 'balances'));
            @endphp
            @foreach($students as $index => $student)
            @php
                $rawGender = optional($student->student)->gender;
                $gender = $rawGender === 'male' ? 'ذكر' : ($rawGender === 'female' ? 'أنثى' : '-');
                $remainingMinutes = $maskBalances
                    ? 'محجوب'
                    : (isset($student->active_unexpired_minutes)
                        ? $student->active_unexpired_minutes
                        : \App\Models\UserPackage::normalizeNumber(
                            collect($student->packages)
                                ->filter(fn ($up) => $up->isCurrentlyActive() && (float) $up->remaining_minutes > 0)
                                ->sum('remaining_minutes')
                        ));
                $emailDisplay = $maskContact ? 'محجوب' : $student->email;
                $phoneDisplay = $maskContact ? 'محجوب' : (optional($student->student)->phone ?? '');
            @endphp
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $student->id }}</td>
                <td>{{ $student->name }}</td>
                <td>{{ $emailDisplay }}</td>
                <td dir="ltr">{{ $phoneDisplay }}</td>
                <td>{{ $gender }}</td>
                <td>{{ optional(optional($student->student)->country)->name ?? '-' }}</td>
                <td>{{ $remainingMinutes }}</td>
                <td>{{ $student->created_at ? $student->created_at->format('Y-m-d') : '-' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

</body>
</html>
