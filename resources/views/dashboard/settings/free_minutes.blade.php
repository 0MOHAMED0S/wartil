@extends('dashboard.layouts.master')

@section('styles')
    <style>
        :root {
            --fm-primary: #0d9488;
            --fm-dark: #1a4d2e;
            --fm-soft: #f0fdfa;
            --fm-border: #e2e8f0;
            --fm-muted: #64748b;
        }

        /* --- Executive Toasts --- */
        .fixed-alert-container {
            position: fixed;
            top: 24px;
            right: 24px;
            z-index: 10000;
            width: 100%;
            max-width: 360px;
            pointer-events: none;
        }

        .custom-toast {
            pointer-events: auto;
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(10px);
            border-radius: 12px;
            margin-bottom: 12px;
            overflow: hidden;
            position: relative;
            border-left: 5px solid transparent;
            animation: slideInRight 0.4s ease;
            direction: rtl;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.1);
        }

        .custom-toast.success { border-left-color: #0d9488; }
        .custom-toast.error { border-left-color: #ef4444; }
        .toast-content { padding: 14px 16px; display: flex; align-items: center; gap: 12px; }
        .toast-title { font-weight: 800; font-size: 0.88rem; color: #1e293b; display: block; }
        .toast-message { margin: 0; font-size: 0.8rem; color: #64748b; }

        @keyframes slideInRight { from { transform: translateX(120%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
        @keyframes slideOutRight { from { transform: translateX(0); opacity: 1; } to { transform: translateX(120%); opacity: 0; } }

        /* --- Executive 4-Card KPI Row --- */
        .kpi-card {
            background: #ffffff;
            border-radius: 18px;
            padding: 18px 20px;
            border: 1px solid #edf2f7;
            box-shadow: 0 6px 16px -4px rgba(15, 23, 42, 0.04);
            transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
            height: 100%;
        }

        .kpi-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 14px 24px -8px rgba(15, 23, 42, 0.08);
            border-color: rgba(13, 148, 136, 0.32);
        }

        .kpi-icon {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            flex-shrink: 0;
        }

        .status-active-pulse {
            width: 8px;
            height: 8px;
            background: #16a34a;
            border-radius: 50%;
            display: inline-block;
            animation: pulseGreen 1.6s infinite;
        }

        @keyframes pulseGreen {
            0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(22, 163, 74, 0.65); }
            70% { transform: scale(1); box-shadow: 0 0 0 7px rgba(22, 163, 74, 0); }
            100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(22, 163, 74, 0); }
        }

        /* --- Settings Card --- */
        .settings-card {
            border-radius: 20px;
            border: 1px solid var(--fm-border);
            box-shadow: 0 10px 26px -6px rgba(15, 23, 42, 0.06);
            overflow: hidden;
            background: #ffffff;
        }

        .settings-card-header {
            background: linear-gradient(135deg, var(--fm-dark) 0%, var(--fm-primary) 100%);
            color: #ffffff;
            padding: 22px 26px;
        }

        .header-icon-badge {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            background: rgba(255, 255, 255, 0.16);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.35rem;
            flex-shrink: 0;
        }

        .toggle-panel {
            background: #f8fafc;
            border: 1.5px solid #e2e8f0;
            border-radius: 15px;
            padding: 18px 20px;
            transition: border-color 0.2s ease, background-color 0.2s ease;
        }

        .toggle-panel.is-enabled {
            background: #f0fdfa;
            border-color: #99f6e4;
        }

        .form-control-pro {
            border: 1.5px solid #e2e8f0;
            border-radius: 12px;
            padding: 11px 14px;
            background: #f8fafc;
            font-size: 0.96rem;
            font-weight: 700;
            color: #0f172a;
            transition: all 0.2s ease;
        }

        .form-control-pro:focus {
            background: #ffffff;
            border-color: var(--fm-primary);
            box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.14);
        }

        .fields-section {
            transition: opacity 0.2s ease;
        }

        .fields-section.is-muted {
            opacity: 0.72;
        }

        .preset-chip {
            border-radius: 999px;
            padding: 5px 12px;
            font-size: 0.76rem;
            font-weight: 700;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #475569;
            cursor: pointer;
            transition: all 0.18s ease;
        }

        .preset-chip:hover {
            border-color: var(--fm-primary);
            color: var(--fm-primary);
            background: var(--fm-soft);
        }

        .preset-chip.active {
            background: var(--fm-primary);
            border-color: var(--fm-primary);
            color: #ffffff;
            box-shadow: 0 3px 8px rgba(13, 148, 136, 0.22);
        }

        .btn-save-wartil {
            background: linear-gradient(135deg, var(--fm-dark) 0%, var(--fm-primary) 100%);
            color: #ffffff;
            border: none;
            border-radius: 999px;
            padding: 11px 28px;
            font-weight: 700;
            font-size: 0.92rem;
            box-shadow: 0 6px 14px rgba(13, 148, 136, 0.25);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .btn-save-wartil:hover:not(:disabled) {
            color: #ffffff;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(13, 148, 136, 0.34);
        }

        /* --- Live Student Wallet Preview Card --- */
        .preview-card {
            border-radius: 20px;
            border: 1px solid var(--fm-border);
            background: #ffffff;
            box-shadow: 0 10px 26px -6px rgba(15, 23, 42, 0.06);
            overflow: hidden;
            height: 100%;
            display: flex;
            flex-direction: column;
        }

        .wallet-mock-banner {
            border-radius: 16px;
            padding: 22px;
            color: #ffffff;
            background: linear-gradient(135deg, #1a4d2e 0%, #0d9488 70%, #14b8a6 100%);
            box-shadow: 0 10px 22px -6px rgba(13, 148, 136, 0.35);
            transition: all 0.25s ease;
        }

        .wallet-mock-banner.is-disabled {
            background: linear-gradient(135deg, #475569 0%, #64748b 100%);
            box-shadow: 0 8px 18px -6px rgba(71, 85, 105, 0.28);
        }

        .wallet-mock-banner.is-warning {
            background: linear-gradient(135deg, #b45309 0%, #d97706 100%);
            box-shadow: 0 8px 18px -6px rgba(180, 83, 9, 0.3);
        }

        /* --- Daily Free Minutes Section (Wartil Green / Cream Executive Aesthetic) --- */
        .daily-section-divider {
            border-top: 1.5px dashed #cbd5e1;
            margin: 2rem 0 1.75rem;
        }

        .daily-card {
            border-radius: 20px;
            border: 1px solid #d1e7dd;
            box-shadow: 0 10px 26px -6px rgba(26, 77, 46, 0.08);
            overflow: hidden;
            background: #ffffff;
        }

        .daily-card-header {
            background: linear-gradient(135deg, #1a4d2e 0%, #155e43 60%, #0d9488 100%);
            color: #ffffff;
            padding: 20px 24px;
        }

        .badge-new-pill {
            background: #fef3c7;
            color: #92400e;
            font-size: 0.72rem;
            font-weight: 800;
            padding: 4px 10px;
            border-radius: 999px;
            border: 1px solid #fde68a;
        }

        .daily-preset-chip {
            border-radius: 999px;
            padding: 6px 14px;
            font-size: 0.78rem;
            font-weight: 700;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #334155;
            cursor: pointer;
            transition: all 0.18s ease;
        }

        .daily-preset-chip:hover {
            border-color: #1a4d2e;
            color: #1a4d2e;
            background: #f0fdf4;
        }

        .daily-preset-chip.active {
            background: #1a4d2e;
            border-color: #1a4d2e;
            color: #ffffff;
            box-shadow: 0 4px 10px rgba(26, 77, 46, 0.25);
        }

        .rollover-locked-box {
            background: #fefce8;
            border: 1px solid #fde68a;
            border-radius: 14px;
            padding: 14px 16px;
        }

        .daily-preview-shell {
            border-radius: 20px;
            border: 1px solid #d1e7dd;
            background: #f7faf8;
            box-shadow: 0 10px 26px -6px rgba(26, 77, 46, 0.08);
            height: 100%;
            display: flex;
            flex-direction: column;
        }

        .daily-preview-banner {
            border-radius: 18px;
            padding: 26px 24px;
            color: #ffffff;
            background: linear-gradient(135deg, #1a4d2e 0%, #143d24 55%, #0f5132 100%);
            box-shadow: 0 12px 24px -8px rgba(26, 77, 46, 0.42);
            position: relative;
            overflow: hidden;
            transition: all 0.25s ease;
        }

        .daily-preview-banner::after {
            content: '';
            position: absolute;
            top: -36px;
            left: -36px;
            width: 130px;
            height: 130px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.07);
            pointer-events: none;
        }

        .daily-preview-banner.is-disabled {
            background: linear-gradient(135deg, #475569 0%, #64748b 100%);
            box-shadow: 0 8px 18px -6px rgba(71, 85, 105, 0.28);
        }

        .daily-refresh-circle {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.16);
            border: 1px solid rgba(255, 255, 255, 0.24);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            color: #fef3c7;
            flex-shrink: 0;
        }

        .daily-mini-kpi {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 12px 14px;
            text-align: center;
        }

        .daily-kpi-strip-card {
            background: #ffffff;
            border: 1px solid #d1e7dd;
            border-radius: 16px;
            padding: 16px 18px;
            box-shadow: 0 6px 16px -6px rgba(26, 77, 46, 0.08);
            height: 100%;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .daily-kpi-strip-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 22px -8px rgba(26, 77, 46, 0.14);
        }

        .rollover-panel {
            background: #f8fafc;
            border: 1.5px solid #cbd5e1;
            border-radius: 14px;
            padding: 16px;
            transition: all 0.2s ease;
        }

        .rollover-panel.is-rollover-on {
            background: #f0fdf4;
            border-color: #86efac;
        }

        .day-chip-label {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 999px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #334155;
            font-size: 0.78rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.18s ease;
            user-select: none;
        }

        .day-chip-label:has(input:checked) {
            background: #1a4d2e;
            border-color: #1a4d2e;
            color: #ffffff;
            box-shadow: 0 3px 8px rgba(26, 77, 46, 0.22);
        }

        .day-chip-label input {
            accent-color: #0d9488;
            width: 14px;
            height: 14px;
            margin: 0;
        }

        .eligible-count-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #f0fdfa;
            border: 1px solid #99f6e4;
            color: #0f766e;
            font-size: 0.76rem;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 999px;
        }

        .daily-logs-card {
            border-radius: 20px;
            border: 1px solid #d1e7dd;
            background: #ffffff;
            box-shadow: 0 10px 26px -6px rgba(26, 77, 46, 0.08);
            overflow: hidden;
        }

        .daily-logs-table th {
            font-size: 0.76rem;
            font-weight: 800;
            color: #475569;
            background: #f8fafc;
            border-bottom: 1.5px solid #e2e8f0;
            white-space: nowrap;
            padding: 12px 14px;
        }

        .daily-logs-table td {
            font-size: 0.82rem;
            vertical-align: middle;
            padding: 12px 14px;
            white-space: nowrap;
        }

        @media (max-width: 768px) {
            .fixed-alert-container { right: 10px; left: 10px; top: 10px; width: auto; max-width: none; }
        }
    </style>
@endsection

@section('title')
    <h5 class="m-0 fw-bold fs-5 text-dark">إعدادات الدقائق المجانية</h5>
@endsection

@section('content')
    @php
        $isEnabled = old('_token') !== null
            ? (bool) old('free_minutes_enabled')
            : (bool) $setting->free_minutes_enabled;
        $initialAmount = (int) old('free_minutes_amount', (int) round((float) ($setting->free_minutes_amount ?? 0)));
        $initialValidity = (int) old('free_minutes_validity_days', (int) ($setting->free_minutes_validity_days ?? 0));

        $dailyIsOld = old('daily_free_minutes_amount') !== null || old('daily_free_minutes_renewal_time') !== null;
        $dailyEnabled = $dailyIsOld
            ? (bool) old('daily_free_minutes_enabled')
            : (bool) ($setting->daily_free_minutes_enabled ?? false);
        $dailyAmount = (int) old('daily_free_minutes_amount', (int) ($setting->daily_free_minutes_amount ?? 10));
        $dailyTarget = (string) old('daily_free_minutes_target', (string) ($setting->daily_free_minutes_target ?? 'all_students'));
        $dailyRenewalTime = (string) old('daily_free_minutes_renewal_time', (string) ($setting->daily_free_minutes_renewal_time ?? '00:00'));
        $dailyNotifyEnabled = $dailyIsOld
            ? (bool) old('daily_free_minutes_notify_enabled')
            : (bool) ($setting->daily_free_minutes_notify_enabled ?? true);
        $dailyRolloverEnabled = $dailyIsOld
            ? (bool) old('daily_free_minutes_rollover_enabled')
            : (bool) ($setting->daily_free_minutes_rollover_enabled ?? false);
        $dailyMaxCap = old('daily_free_minutes_max_cap', $setting->daily_free_minutes_max_cap ?? '');
        $dailyNewStudentDays = (int) old('daily_free_minutes_new_student_days', (int) ($setting->daily_free_minutes_new_student_days ?? 7));
        $rawActiveDays = $dailyIsOld
            ? old('daily_free_minutes_active_days', [0, 1, 2, 3, 4, 5, 6])
            : ($setting->daily_free_minutes_active_days ?? [0, 1, 2, 3, 4, 5, 6]);
        if (is_string($rawActiveDays)) {
            $rawActiveDays = json_decode($rawActiveDays, true) ?: [0, 1, 2, 3, 4, 5, 6];
        }
        $dailyActiveDays = array_map('intval', is_array($rawActiveDays) && $rawActiveDays !== [] ? $rawActiveDays : [0, 1, 2, 3, 4, 5, 6]);
        $dailyNotifyTitle = (string) old('daily_free_minutes_notify_title', (string) ($setting->daily_free_minutes_notify_title ?? ''));
        $dailyNotifyBody = (string) old('daily_free_minutes_notify_body', (string) ($setting->daily_free_minutes_notify_body ?? ''));

        $dailyStatsData = $dailyStats ?? [
            'unique_beneficiaries_count' => 0,
            'active_grants_count' => 0,
            'total_remaining_minutes' => 0,
            'total_grants_count' => 0,
            'expired_grants_count' => 0,
            'total_minutes_granted' => 0,
            'today_minutes_granted' => 0,
            'expired_unused_minutes' => 0,
            'consumed_minutes' => 0,
            'utilization_percent' => 0.0,
            'last_renewed_for_date' => null,
            'next_renewal_at' => '-',
        ];
        $timeOptions = $renewalTimeOptions ?? ['00:00' => 'يوميًا، 12:00 منتصف الليل'];
        if (! array_key_exists($dailyRenewalTime, $timeOptions)) {
            $timeOptions = [$dailyRenewalTime => 'يوميًا، ' . $dailyRenewalTime] + $timeOptions;
        }
        $targetOptions = $targetAudienceOptions ?? ['all_students' => 'جميع الطلاب (الحاليون والجدد)'];
        $targetCountsMap = $targetAudienceCounts ?? ['all_students' => 0];
        $dayOptions = $weekDayOptions ?? [6 => 'السبت', 0 => 'الأحد', 1 => 'الاثنين', 2 => 'الثلاثاء', 3 => 'الأربعاء', 4 => 'الخميس', 5 => 'الجمعة'];
        $logsList = $recentDailyLogs ?? collect();
    @endphp

    {{-- Executive Toast Container --}}
    <div class="fixed-alert-container" id="toastContainer">
        @if (session('success'))
            <div class="custom-toast success shadow-lg" role="alert">
                <div class="toast-content">
                    <i class="fa-solid fa-circle-check text-success fs-4"></i>
                    <div class="flex-grow-1">
                        <span class="toast-title">تم الحفظ بنجاح</span>
                        <p class="toast-message">{{ session('success') }}</p>
                    </div>
                    <button type="button" class="btn-close" onclick="this.closest('.custom-toast').remove()"></button>
                </div>
            </div>
        @endif

        @if ($errors->any())
            <div class="custom-toast error shadow-lg" role="alert">
                <div class="toast-content">
                    <i class="fa-solid fa-triangle-exclamation text-danger fs-4"></i>
                    <div class="flex-grow-1">
                        <span class="toast-title">يرجى التحقق من المدخلات</span>
                        <p class="toast-message">{{ $errors->first() }}</p>
                    </div>
                    <button type="button" class="btn-close" onclick="this.closest('.custom-toast').remove()"></button>
                </div>
            </div>
        @endif
    </div>

    <div class="container-fluid p-3 p-md-4">

        {{-- Page Header --}}
        <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-3">
            <div>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-1">
                        <li class="breadcrumb-item small">
                            @if (Route::has('admin.dashboard'))
                                <a href="{{ route('admin.dashboard') }}" class="text-decoration-none text-muted">الرئيسية</a>
                            @else
                                <span class="text-muted">الرئيسية</span>
                            @endif
                        </li>
                        <li class="breadcrumb-item small active text-success fw-bold">إعدادات الدقائق المجانية</li>
                    </ol>
                </nav>
                <h4 class="fw-bold text-dark m-0">إعدادات الدقائق الترحيبية المجانية</h4>
                <p class="text-muted small mt-1 mb-0">
                    التحكم الكامل في الرصيد الترحيبي الممنوح تلقائياً للطلاب الجدد فور إكمال التسجيل.
                </p>
            </div>
        </div>

        {{-- 1. Executive 4-Card KPI Row --}}
        <div class="row g-3 mb-4">
            <div class="col-6 col-xl-3">
                <div class="kpi-card d-flex flex-column justify-content-between gap-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted fw-bold">حالة الميزة الآن</small>
                        <span class="kpi-icon" style="background: {{ $setting->free_minutes_enabled ? '#f0fdf4' : '#f1f5f9' }}; color: {{ $setting->free_minutes_enabled ? '#16a34a' : '#64748b' }};">
                            <i class="fa-solid fa-power-off"></i>
                        </span>
                    </div>
                    <div>
                        @if ($setting->free_minutes_enabled)
                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-2 fw-bold d-inline-flex align-items-center gap-2">
                                <span class="status-active-pulse"></span> مفعّلة حالياً
                            </span>
                        @else
                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-3 py-2 fw-bold">
                                معطّلة حالياً
                            </span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-6 col-xl-3">
                <div class="kpi-card d-flex flex-column justify-content-between gap-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted fw-bold">إجمالي الطلاب المستفيدين</small>
                        <span class="kpi-icon" style="background: #f0fdfa; color: #0d9488;">
                            <i class="fa-solid fa-user-graduate"></i>
                        </span>
                    </div>
                    <div>
                        <h3 class="m-0 fw-bold text-dark">
                            {{ number_format($stats['total_grants_count']) }} <small class="fs-6 fw-normal text-muted">طالب</small>
                        </h3>
                        <small class="text-muted" style="font-size: 0.72rem;">
                            مستخدمة / منتهية: {{ number_format($stats['expired_or_used_count']) }}
                        </small>
                    </div>
                </div>
            </div>

            <div class="col-6 col-xl-3">
                <div class="kpi-card d-flex flex-column justify-content-between gap-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted fw-bold">منح نشطة حالياً</small>
                        <span class="kpi-icon" style="background: #eff6ff; color: #2563eb;">
                            <i class="fa-solid fa-gift"></i>
                        </span>
                    </div>
                    <h3 class="m-0 fw-bold text-dark">
                        {{ number_format($stats['active_grants_count']) }} <small class="fs-6 fw-normal text-muted">منحة</small>
                    </h3>
                </div>
            </div>

            <div class="col-6 col-xl-3">
                <div class="kpi-card d-flex flex-column justify-content-between gap-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted fw-bold">الدقائق الترحيبية المتبقية</small>
                        <span class="kpi-icon" style="background: #fef3c7; color: #d97706;">
                            <i class="fa-regular fa-clock"></i>
                        </span>
                    </div>
                    <h3 class="m-0 fw-bold text-success">
                        {{ number_format($stats['total_remaining_minutes']) }} <small class="fs-6 fw-normal text-muted">دقيقة</small>
                    </h3>
                </div>
            </div>
        </div>

        {{-- 2. 2-Column Responsive Layout (Settings Form + Live Student Preview) --}}
        <div class="row g-4 align-items-stretch">
            {{-- Settings Form Card --}}
            <div class="col-12 col-lg-7">
                <div class="settings-card h-100">
                    <div class="settings-card-header d-flex align-items-center gap-3">
                        <div class="header-icon-badge">
                            <i class="fa-solid fa-gift"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold m-0 text-white">تكوين الهدية الترحيبية للطلاب الجدد</h5>
                            <p class="small text-white text-opacity-75 mb-0 mt-1">
                                تُضاف تلقائياً لمحفظة الطالب فور إكمال التسجيل دون الحاجة لشراء باقة.
                            </p>
                        </div>
                    </div>

                    <div class="p-4">
                        @if ($errors->any())
                            <div class="alert alert-danger rounded-3 border-0 small mb-4">
                                <div class="fw-bold mb-1"><i class="fa-solid fa-circle-exclamation me-1"></i> تعذر حفظ الإعدادات:</div>
                                <ul class="mb-0 ps-3">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form action="{{ route('settings.updateFreeMinutes') }}" method="POST" id="freeMinutesForm">
                            @csrf

                            {{-- Master Enable Toggle --}}
                            <div class="toggle-panel mb-4 d-flex justify-content-between align-items-center gap-3 {{ $isEnabled ? 'is-enabled' : '' }}" id="togglePanelBox">
                                <div>
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <h6 class="m-0 fw-bold text-dark">تفعيل منح الدقائق المجانية</h6>
                                        <span class="badge rounded-pill px-2 py-1 fw-bold {{ $isEnabled ? 'bg-success text-white' : 'bg-secondary-subtle text-secondary' }}" id="toggleStatusPill">
                                            {{ $isEnabled ? 'مفعّلة' : 'معطّلة' }}
                                        </span>
                                    </div>
                                    <p class="text-muted small mb-0">
                                        عند التفعيل، يحصل كل طالب جديد على الرصيد المحدد أدناه تلقائياً بمجرد إكمال التسجيل.
                                    </p>
                                </div>
                                <div class="form-check form-switch m-0 p-0">
                                    <input class="form-check-input m-0" type="checkbox" role="switch"
                                        id="free_minutes_enabled" name="free_minutes_enabled" value="1"
                                        {{ $isEnabled ? 'checked' : '' }}
                                        style="width: 3.1rem; height: 1.6rem; cursor: pointer;">
                                </div>
                            </div>

                            <div class="alert alert-secondary border-0 rounded-3 small py-2 px-3 mb-3 {{ $isEnabled ? 'd-none' : '' }}" id="disabledHelperHint">
                                <i class="fa-solid fa-circle-info me-1"></i>
                                الميزة معطّلة حالياً؛ يمكنك تعديل القيم وحفظها مسبقاً ليتم تطبيقها فور إعادة التفعيل.
                            </div>

                            {{-- Amount & Validity Fields --}}
                            <div class="row g-4 fields-section {{ $isEnabled ? '' : 'is-muted' }}" id="fieldsSection">
                                <div class="col-12 col-md-6">
                                    <label class="form-label fw-bold small text-dark" for="freeMinutesAmount">
                                        عدد الدقائق المجانية <span class="text-danger">*</span>
                                    </label>
                                    <input type="number" id="freeMinutesAmount" name="free_minutes_amount"
                                        class="form-control form-control-pro @error('free_minutes_amount') is-invalid @enderror"
                                        value="{{ $initialAmount }}" min="0" max="10000" step="1" required placeholder="مثال: 30">
                                    <div class="d-flex flex-wrap gap-1 mt-2">
                                        @foreach ([15, 30, 45, 60] as $presetMin)
                                            <button type="button" class="preset-chip js-minute-preset" data-value="{{ $presetMin }}">
                                                {{ $presetMin }} دقيقة
                                            </button>
                                        @endforeach
                                    </div>
                                    <small class="text-muted mt-2 d-block">
                                        <i class="fa-solid fa-circle-info text-success me-1"></i>
                                        الرصيد الذي يُضاف مباشرة لمحفظة الطالب الجديد (الحد الأقصى 10,000 دقيقة).
                                    </small>
                                </div>

                                <div class="col-12 col-md-6">
                                    <label class="form-label fw-bold small text-dark" for="freeMinutesValidity">
                                        فترة الصلاحية (بالأيام) <span class="text-danger">*</span>
                                    </label>
                                    <input type="number" id="freeMinutesValidity" name="free_minutes_validity_days"
                                        class="form-control form-control-pro @error('free_minutes_validity_days') is-invalid @enderror"
                                        value="{{ $initialValidity }}" min="0" max="3650" step="1" required placeholder="مثال: 7">
                                    <div class="d-flex flex-wrap gap-1 mt-2">
                                        @foreach ([0 => 'بدون انتهاء (0)', 7 => '7 أيام', 14 => '14 يوم', 30 => '30 يوم'] as $days => $label)
                                            <button type="button" class="preset-chip js-validity-preset" data-value="{{ $days }}">
                                                {{ $label }}
                                            </button>
                                        @endforeach
                                    </div>
                                    <small class="text-muted mt-2 d-block">
                                        <i class="fa-solid fa-circle-info text-success me-1"></i>
                                        القيمة <strong class="text-dark">0</strong> تعني صلاحية مفتوحة بدون تاريخ انتهاء.
                                    </small>
                                </div>
                            </div>

                            <hr class="my-4 border-secondary-subtle">

                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <small class="text-muted">
                                    <i class="fa-regular fa-clock me-1"></i>
                                    آخر تحديث: <strong>{{ $setting->updated_at ? $setting->updated_at->format('Y-m-d h:i A') : 'لم يتم التعديل بعد' }}</strong>
                                </small>
                                @canPerm('settings', 'edit')
                                    <button type="submit" class="btn btn-save-wartil" id="saveSettingsBtn">
                                        <span class="js-btn-label"><i class="fa-solid fa-floppy-disk me-2"></i> حفظ الإعدادات</span>
                                        <span class="js-btn-loading d-none"><span class="spinner-border spinner-border-sm me-2"></span> جاري الحفظ...</span>
                                    </button>
                                @endcanPerm
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Live Student Experience Preview Card --}}
            <div class="col-12 col-lg-5">
                <div class="preview-card p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h6 class="fw-bold text-dark m-0"><i class="fa-solid fa-mobile-screen-button text-success me-1"></i> معاينة تجربة الطالب الجديد</h6>
                            <small class="text-muted">تتحدث تلقائياً أثناء تعديلك للإعدادات</small>
                        </div>
                        <span class="badge bg-light text-dark border rounded-pill px-2 py-1 small">معاينة حية</span>
                    </div>

                    <div class="wallet-mock-banner mb-4" id="previewBanner">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <span class="badge bg-white bg-opacity-25 text-white rounded-pill px-3 py-1 fw-bold" id="previewBadge">
                                هدية ترحيبية 🎁
                            </span>
                            <i class="fa-solid fa-wallet fs-4 text-white text-opacity-75"></i>
                        </div>
                        <h4 class="fw-bold text-white mb-2" id="previewHeadline"></h4>
                        <p class="small text-white text-opacity-90 mb-0" id="previewSubtext"></p>
                    </div>

                    <div class="bg-light rounded-4 p-3 border mt-auto">
                        <div class="fw-bold small text-dark mb-2">
                            <i class="fa-solid fa-shield-check text-success me-1"></i> ملخص التأثير الفعلي عند التسجيل
                        </div>
                        <ul class="small text-muted mb-0 ps-3 d-flex flex-column gap-2">
                            <li>تُطبق التغييرات فوراً على <strong>الطلاب الجدد فقط</strong> ولا تؤثر على المنح الصادرة سابقاً.</li>
                            <li>عند ضبط الصلاحية على <strong>0</strong> يُحفظ تاريخ الانتهاء كـ <code>null</code> (رصيد دائم).</li>
                            <li>عدد المنح المنتهية أو المستهلكة حتى الآن: <strong class="text-dark">{{ number_format($stats['expired_or_used_count']) }}</strong> منحة.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        {{-- 3. Full-Width Daily Free Minutes Section --}}
        <div class="daily-section-divider"></div>

        {{-- 3A. Daily Free Minutes Analytics KPI Strip --}}
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <div>
                <h5 class="fw-bold text-dark m-0 d-flex align-items-center gap-2">
                    <i class="fa-solid fa-chart-line text-success"></i>
                    مؤشرات أداء الدقائق المجانية اليومية
                    <span class="badge-new-pill">مباشر</span>
                </h5>
                <small class="text-muted">إحصائيات فورية ومستقلة تمامًا عن الباقات المدفوعة والهدية الترحيبية.</small>
            </div>
            <span class="eligible-count-pill">
                <i class="fa-solid fa-clock-rotate-left"></i>
                التجديد القادم: <strong>{{ $dailyStatsData['next_renewal_at'] }}</strong>
            </span>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-6 col-xl-3">
                <div class="daily-kpi-strip-card d-flex flex-column justify-content-between gap-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted fw-bold">إجمالي الطلاب المستفيدين</small>
                        <span class="kpi-icon" style="background: #f0fdf4; color: #1a4d2e;">
                            <i class="fa-solid fa-users"></i>
                        </span>
                    </div>
                    <div>
                        <h3 class="m-0 fw-bold text-dark">
                            {{ number_format($dailyStatsData['unique_beneficiaries_count']) }}
                            <small class="fs-6 fw-normal text-muted">طالب</small>
                        </h3>
                        <small class="text-muted" style="font-size: 0.72rem;">طلاب فريدون تلقوا منحًا يومية</small>
                    </div>
                </div>
            </div>

            <div class="col-6 col-xl-3">
                <div class="daily-kpi-strip-card d-flex flex-column justify-content-between gap-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted fw-bold">منح يومية نشطة حاليًا</small>
                        <span class="kpi-icon" style="background: #eff6ff; color: #2563eb;">
                            <i class="fa-solid fa-bolt"></i>
                        </span>
                    </div>
                    <div>
                        <h3 class="m-0 fw-bold text-dark">
                            {{ number_format($dailyStatsData['active_grants_count']) }}
                            <small class="fs-6 fw-normal text-muted">منحة</small>
                        </h3>
                        <small class="text-success fw-bold" style="font-size: 0.74rem;">
                            متبقٍ: {{ number_format($dailyStatsData['total_remaining_minutes']) }} دقيقة
                        </small>
                    </div>
                </div>
            </div>

            <div class="col-6 col-xl-3">
                <div class="daily-kpi-strip-card d-flex flex-column justify-content-between gap-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted fw-bold">إجمالي الدقائق الممنوحة</small>
                        <span class="kpi-icon" style="background: #f0fdfa; color: #0d9488;">
                            <i class="fa-solid fa-gift"></i>
                        </span>
                    </div>
                    <div>
                        <h3 class="m-0 fw-bold text-dark">
                            {{ number_format($dailyStatsData['total_minutes_granted']) }}
                            <small class="fs-6 fw-normal text-muted">دقيقة</small>
                        </h3>
                        <small class="text-muted" style="font-size: 0.72rem;">
                            اليوم: {{ number_format($dailyStatsData['today_minutes_granted']) }} دقيقة
                        </small>
                    </div>
                </div>
            </div>

            <div class="col-6 col-xl-3">
                <div class="daily-kpi-strip-card d-flex flex-column justify-content-between gap-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted fw-bold">المستهلك ونسبة الاستفادة</small>
                        <span class="kpi-icon" style="background: #fef3c7; color: #b45309;">
                            <i class="fa-solid fa-fire"></i>
                        </span>
                    </div>
                    <div>
                        <h3 class="m-0 fw-bold text-dark">
                            {{ number_format($dailyStatsData['consumed_minutes']) }}
                            <small class="fs-6 fw-normal text-muted">دقيقة</small>
                        </h3>
                        <small class="fw-bold" style="font-size: 0.74rem; color: #0f766e;">
                            نسبة الاستفادة: {{ number_format($dailyStatsData['utilization_percent'], 1) }}%
                        </small>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4 align-items-stretch" id="dailyFreeMinutesSection">
            {{-- Right Card: Daily Free Minutes Configuration --}}
            <div class="col-12 col-lg-7">
                <div class="daily-card h-100">
                    <div class="daily-card-header d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <div class="header-icon-badge">
                                <i class="fa-solid fa-arrows-rotate"></i>
                            </div>
                            <div>
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <h5 class="fw-bold m-0 text-white">الدقائق المجانية اليومية</h5>
                                    <span class="badge-new-pill">جديد</span>
                                </div>
                                <p class="small text-white text-opacity-75 mb-0 mt-1">
                                    تحكم كامل في الفئة المستفيدة، سياسة الترحيل، أيام التجديد، والإشعارات.
                                </p>
                            </div>
                        </div>
                        <span class="badge rounded-pill px-3 py-2 fw-bold {{ $dailyEnabled ? 'bg-white text-success' : 'bg-white bg-opacity-25 text-white' }}" id="dailyHeaderStateBadge">
                            {{ $dailyEnabled ? 'مفعّلة' : 'معطّلة' }}
                        </span>
                    </div>

                    <div class="p-4">
                        <form action="{{ route('settings.updateDailyFreeMinutes') }}" method="POST" id="dailyFreeMinutesForm">
                            @csrf

                            {{-- Master Daily Enable Toggle --}}
                            <div class="toggle-panel mb-4 d-flex justify-content-between align-items-center gap-3 {{ $dailyEnabled ? 'is-enabled' : '' }}" id="dailyTogglePanelBox">
                                <div>
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <h6 class="m-0 fw-bold text-dark">تفعيل الدقائق المجانية اليومية</h6>
                                        <span class="badge rounded-pill px-2 py-1 fw-bold {{ $dailyEnabled ? 'bg-success text-white' : 'bg-secondary-subtle text-secondary' }}" id="dailyToggleStatusPill">
                                            {{ $dailyEnabled ? 'مفعّلة' : 'معطّلة' }}
                                        </span>
                                    </div>
                                    <p class="text-muted small mb-0">
                                        منح دقائق مجانية تلقائيًا للطلاب المستهدفين حسب الإعدادات أدناه.
                                    </p>
                                </div>
                                <div class="form-check form-switch m-0 p-0">
                                    <input class="form-check-input m-0" type="checkbox" role="switch"
                                        id="daily_free_minutes_enabled" name="daily_free_minutes_enabled" value="1"
                                        {{ $dailyEnabled ? 'checked' : '' }}
                                        style="width: 3.1rem; height: 1.6rem; cursor: pointer;">
                                </div>
                            </div>

                            <div class="row g-4 fields-section {{ $dailyEnabled ? '' : 'is-muted' }}" id="dailyFieldsSection">
                                {{-- Daily Minutes Amount + Presets --}}
                                <div class="col-12">
                                    <label class="form-label fw-bold small text-dark" for="dailyFreeMinutesAmount">
                                        عدد الدقائق اليومية لكل طالب <span class="text-danger">*</span>
                                    </label>
                                    <input type="number" id="dailyFreeMinutesAmount" name="daily_free_minutes_amount"
                                        class="form-control form-control-pro @error('daily_free_minutes_amount') is-invalid @enderror"
                                        value="{{ $dailyAmount }}" min="1" max="1440" step="1" required placeholder="مثال: 10">
                                    @error('daily_free_minutes_amount')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                    <div class="d-flex flex-wrap gap-2 mt-2">
                                        @foreach ([1 => '1 دقيقة', 5 => '5 دقائق', 10 => '10 دقائق', 30 => '30 دقيقة', 100 => '100 دقيقة'] as $presetVal => $presetLabel)
                                            <button type="button" class="daily-preset-chip js-daily-preset {{ $dailyAmount === $presetVal ? 'active' : '' }}" data-value="{{ $presetVal }}">
                                                {{ $presetLabel }}
                                            </button>
                                        @endforeach
                                    </div>
                                </div>

                                {{-- Target Students Select (6 Segments + Live Reach Count) --}}
                                <div class="col-12 col-md-6">
                                    <label class="form-label fw-bold small text-dark" for="dailyTargetSelect">
                                        الطلاب المستفيدون <span class="text-danger">*</span>
                                    </label>
                                    <select id="dailyTargetSelect" name="daily_free_minutes_target"
                                        class="form-select form-control-pro @error('daily_free_minutes_target') is-invalid @enderror">
                                        @foreach ($targetOptions as $tVal => $tLabel)
                                            <option value="{{ $tVal }}" {{ $dailyTarget === $tVal ? 'selected' : '' }}>
                                                {{ $tLabel }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('daily_free_minutes_target')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                    <div class="mt-2">
                                        <span class="eligible-count-pill" id="dailyEligibleCountBadge">
                                            <i class="fa-solid fa-user-check"></i>
                                            عدد الطلاب المطابقين حاليًا:
                                            <strong id="dailyEligibleCountValue">{{ number_format($targetCountsMap[$dailyTarget] ?? 0) }}</strong> طالب
                                        </span>
                                    </div>
                                </div>

                                {{-- Renewal Time Select --}}
                                <div class="col-12 col-md-6">
                                    <label class="form-label fw-bold small text-dark" for="dailyRenewalTime">
                                        موعد التجديد <span class="text-danger">*</span>
                                    </label>
                                    <select id="dailyRenewalTime" name="daily_free_minutes_renewal_time"
                                        class="form-select form-control-pro @error('daily_free_minutes_renewal_time') is-invalid @enderror">
                                        @foreach ($timeOptions as $timeVal => $timeLabel)
                                            <option value="{{ $timeVal }}" {{ $dailyRenewalTime === $timeVal ? 'selected' : '' }}>
                                                {{ $timeLabel }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('daily_free_minutes_renewal_time')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Dynamic New/Existing Student Days Window --}}
                                <div class="col-12 {{ in_array($dailyTarget, ['new_students', 'existing_students'], true) ? '' : 'd-none' }}" id="newStudentDaysWrapper">
                                    <div class="bg-light border rounded-4 p-3">
                                        <label class="form-label fw-bold small text-dark mb-1" for="dailyNewStudentDays">
                                            فترة تصنيف الطالب الجديد (بالأيام منذ التسجيل)
                                        </label>
                                        <input type="number" id="dailyNewStudentDays" name="daily_free_minutes_new_student_days"
                                            class="form-control form-control-pro @error('daily_free_minutes_new_student_days') is-invalid @enderror"
                                            value="{{ $dailyNewStudentDays }}" min="1" max="365" step="1">
                                        @error('daily_free_minutes_new_student_days')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                        <small class="text-muted d-block mt-1">
                                            الطالب الجديد = مسجل خلال آخر <strong>X</strong> يومًا. الطالب القديم = مسجل قبل أكثر من <strong>X</strong> يومًا.
                                        </small>
                                    </div>
                                </div>

                                {{-- Rollover Policy Toggle + Optional Max Cap --}}
                                <div class="col-12">
                                    <div class="rollover-panel {{ $dailyRolloverEnabled ? 'is-rollover-on' : '' }}" id="dailyRolloverPanel">
                                        <div class="d-flex justify-content-between align-items-center gap-3 flex-wrap">
                                            <div>
                                                <div class="d-flex align-items-center gap-2 mb-1">
                                                    <span class="fw-bold small text-dark">
                                                        <i class="fa-solid fa-repeat text-success me-1"></i>
                                                        ترحيل الدقائق المتبقية (Rollover)
                                                    </span>
                                                    <span class="badge rounded-pill px-2 py-1 fw-bold {{ $dailyRolloverEnabled ? 'bg-success text-white' : 'bg-secondary-subtle text-secondary' }}" id="dailyRolloverPill">
                                                        {{ $dailyRolloverEnabled ? 'مسموح' : 'غير مسموح' }}
                                                    </span>
                                                </div>
                                                <small class="text-muted" id="dailyRolloverHint">
                                                    {{ $dailyRolloverEnabled
                                                        ? 'تُضاف الدقائق المتبقية من اليوم السابق إلى رصيد اليوم الجديد (حتى الحد الأقصى إن تم ضبطه).'
                                                        : 'تنتهي الدقائق غير المستخدمة بنهاية اليوم ويُعاد ضبط الرصيد تلقائيًا.' }}
                                                </small>
                                            </div>
                                            <div class="form-check form-switch m-0 p-0">
                                                <input class="form-check-input m-0" type="checkbox" role="switch"
                                                    id="daily_free_minutes_rollover_enabled" name="daily_free_minutes_rollover_enabled" value="1"
                                                    {{ $dailyRolloverEnabled ? 'checked' : '' }}
                                                    style="width: 3rem; height: 1.55rem; cursor: pointer;">
                                            </div>
                                        </div>

                                        <div class="mt-3 pt-3 border-top border-success-subtle {{ $dailyRolloverEnabled ? '' : 'd-none' }}" id="dailyMaxCapWrapper">
                                            <label class="form-label fw-bold small text-dark mb-1" for="dailyMaxCapInput">
                                                الحد الأقصى لرصيد الترحيل (اختياري)
                                            </label>
                                            <input type="number" id="dailyMaxCapInput" name="daily_free_minutes_max_cap"
                                                class="form-control form-control-pro @error('daily_free_minutes_max_cap') is-invalid @enderror"
                                                value="{{ $dailyMaxCap }}" min="1" max="10000" step="1" placeholder="اتركه فارغًا لترحيل بدون سقف">
                                            @error('daily_free_minutes_max_cap')
                                                <div class="invalid-feedback d-block">{{ $message }}</div>
                                            @enderror
                                            <small class="text-muted d-block mt-1">
                                                مثال: إذا كان اليومي <strong>10</strong> دقائق والسقف <strong>15</strong> وتبقى <strong>7</strong> دقائق، يصبح الرصيد <strong>15</strong> بدلًا من 17.
                                            </small>
                                        </div>
                                    </div>
                                </div>

                                {{-- Active Days of Week Checkboxes --}}
                                <div class="col-12">
                                    <label class="form-label fw-bold small text-dark mb-2">
                                        <i class="fa-regular fa-calendar-days text-success me-1"></i>
                                        أيام التجديد المفعّلة <span class="text-danger">*</span>
                                    </label>
                                    <div class="d-flex flex-wrap gap-2">
                                        @foreach ($dayOptions as $dayIndex => $dayLabel)
                                            <label class="day-chip-label">
                                                <input type="checkbox" name="daily_free_minutes_active_days[]" value="{{ $dayIndex }}"
                                                    class="js-daily-day-checkbox"
                                                    {{ in_array((int) $dayIndex, $dailyActiveDays, true) ? 'checked' : '' }}>
                                                <span>{{ $dayLabel }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                    @error('daily_free_minutes_active_days')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Notification Toggle + Optional Custom Message --}}
                                <div class="col-12">
                                    <div class="bg-light border rounded-4 p-3">
                                        <div class="d-flex justify-content-between align-items-center gap-3">
                                            <div>
                                                <div class="fw-bold small text-dark">
                                                    <i class="fa-regular fa-bell text-success me-1"></i>
                                                    إشعارات التجديد اليومي
                                                </div>
                                                <small class="text-muted">إرسال إشعار للطلاب تلقائيًا عند تجديد رصيدهم اليومي.</small>
                                            </div>
                                            <div class="form-check form-switch m-0 p-0">
                                                <input class="form-check-input m-0" type="checkbox" role="switch"
                                                    id="daily_free_minutes_notify_enabled" name="daily_free_minutes_notify_enabled" value="1"
                                                    {{ $dailyNotifyEnabled ? 'checked' : '' }}
                                                    style="width: 2.9rem; height: 1.5rem; cursor: pointer;">
                                            </div>
                                        </div>

                                        <div class="mt-3 pt-3 border-top {{ $dailyNotifyEnabled ? '' : 'd-none' }}" id="dailyCustomNotifyWrapper">
                                            <div class="row g-2">
                                                <div class="col-12">
                                                    <label class="form-label small fw-bold text-dark mb-1" for="dailyNotifyTitle">عنوان الإشعار (اختياري)</label>
                                                    <input type="text" id="dailyNotifyTitle" name="daily_free_minutes_notify_title" maxlength="120"
                                                        class="form-control form-control-pro @error('daily_free_minutes_notify_title') is-invalid @enderror"
                                                        value="{{ $dailyNotifyTitle }}" placeholder="تم تجديد دقائقك المجانية اليومية 🎁">
                                                </div>
                                                <div class="col-12">
                                                    <label class="form-label small fw-bold text-dark mb-1" for="dailyNotifyBody">
                                                        نص الإشعار (اختياري — يدعم <code>{minutes}</code>)
                                                    </label>
                                                    <textarea id="dailyNotifyBody" name="daily_free_minutes_notify_body" rows="2" maxlength="300"
                                                        class="form-control form-control-pro @error('daily_free_minutes_notify_body') is-invalid @enderror"
                                                        placeholder="أُضيفت {minutes} دقائق مجانية جديدة إلى رصيدك اليوم. استثمرها في تلاوتك قبل انتهاء اليوم!">{{ $dailyNotifyBody }}</textarea>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <hr class="my-4 border-secondary-subtle">

                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <small class="text-muted">
                                    <i class="fa-regular fa-calendar-check me-1"></i>
                                    آخر دورة تجديد:
                                    <strong class="text-dark">{{ $dailyStatsData['last_renewed_for_date'] ?? 'لم تتم بعد' }}</strong>
                                </small>
                                @canPerm('settings', 'edit')
                                    <button type="submit" class="btn btn-save-wartil" id="saveDailySettingsBtn">
                                        <span class="js-btn-label"><i class="fa-solid fa-floppy-disk me-2"></i> حفظ الإعدادات</span>
                                        <span class="js-btn-loading d-none"><span class="spinner-border spinner-border-sm me-2"></span> جاري الحفظ...</span>
                                    </button>
                                @endcanPerm
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Left Card: Live Daily Free Minutes Preview --}}
            <div class="col-12 col-lg-5">
                <div class="daily-preview-shell p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h6 class="fw-bold text-dark m-0">
                                <i class="fa-solid fa-eye text-success me-1"></i>
                                معاينة الدقائق المجانية اليومية
                            </h6>
                            <small class="text-muted">كما ستظهر للطلاب داخل المنصة</small>
                        </div>
                        <span class="badge bg-white text-dark border rounded-pill px-2 py-1 small">معاينة حية</span>
                    </div>

                    <div class="daily-preview-banner mb-4 {{ $dailyEnabled ? '' : 'is-disabled' }}" id="dailyPreviewBanner">
                        <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                            <span class="badge bg-white bg-opacity-25 text-white rounded-pill px-3 py-1 fw-bold" id="dailyPreviewBadge">
                                {{ $dailyEnabled ? 'رصيد يومي متجدد' : 'الميزة معطّلة' }}
                            </span>
                            <span class="daily-refresh-circle">
                                <i class="fa-solid fa-arrows-rotate"></i>
                            </span>
                        </div>
                        <h3 class="fw-bold text-white mb-2" id="dailyPreviewHeadline"></h3>
                        <p class="small text-white text-opacity-90 mb-2" id="dailyPreviewSubtitle"></p>
                        <div class="d-flex flex-wrap gap-2 mt-2">
                            <span class="badge bg-white bg-opacity-20 text-white rounded-pill px-2 py-1 small fw-normal" id="dailyPreviewTargetPill"></span>
                            <span class="badge bg-white bg-opacity-20 text-white rounded-pill px-2 py-1 small fw-normal" id="dailyPreviewRolloverPill"></span>
                        </div>
                    </div>

                    {{-- Daily Live Operational Stats --}}
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <div class="daily-mini-kpi">
                                <small class="text-muted d-block" style="font-size: 0.72rem;">منح يومية نشطة</small>
                                <strong class="fs-5 text-dark">{{ number_format($dailyStatsData['active_grants_count']) }}</strong>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="daily-mini-kpi">
                                <small class="text-muted d-block" style="font-size: 0.72rem;">دقائق غير مستخدمة منتهية</small>
                                <strong class="fs-5 text-warning">{{ number_format($dailyStatsData['expired_unused_minutes']) }}</strong>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-4 p-3 border mt-auto">
                        <div class="fw-bold small text-dark mb-2">
                            <i class="fa-solid fa-layer-group text-success me-1"></i>
                            تكامل مستقل مع المحفظة
                        </div>
                        <ul class="small text-muted mb-0 ps-3 d-flex flex-column gap-2">
                            <li>منفصلة تمامًا عن <strong>الهدية الترحيبية</strong> وعن <strong>الباقات المدفوعة</strong>.</li>
                            <li>تُستهلك الدقائق اليومية <strong>أولاً</strong> قبل الباقات الشهرية لحماية رصيد الطالب المدفوع.</li>
                            <li>التوقيت المعتمد للتجديد: <strong class="text-dark">{{ config('app.timezone') }}</strong>.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        {{-- 4. Renewal Cycles Log Table --}}
        <div class="daily-logs-card mt-4" id="dailyLogsSection">
            <div class="p-3 p-md-4 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2 bg-white">
                <div>
                    <h5 class="fw-bold text-dark m-0">
                        <i class="fa-solid fa-clock-rotate-left text-success me-1"></i>
                        سجل دورات التجديد اليومي
                    </h5>
                    <small class="text-muted">آخر 15 عملية تجديد أو تفعيل أو منح فوري للطلاب الجدد.</small>
                </div>
                <span class="badge bg-light text-dark border rounded-pill px-3 py-2 fw-bold">
                    {{ number_format($logsList->count()) }} سجل
                </span>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 daily-logs-table">
                    <thead>
                        <tr>
                            <th>تاريخ الدورة</th>
                            <th>نوع التشغيل</th>
                            <th>الفئة المستهدفة</th>
                            <th>الطلاب الممنوحون</th>
                            <th>إجمالي الدقائق</th>
                            <th>سياسة الترحيل</th>
                            <th>الإشعارات</th>
                            <th>الحالة</th>
                            <th>التوقيت</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($logsList as $log)
                            @php
                                $triggerMeta = match ($log->trigger_type) {
                                    'admin_toggle_on' => ['label' => 'تفعيل يدوي', 'class' => 'bg-primary-subtle text-primary'],
                                    'new_student' => ['label' => 'طالب جديد', 'class' => 'bg-info-subtle text-info'],
                                    default => ['label' => 'مجدول تلقائي', 'class' => 'bg-success-subtle text-success'],
                                };
                                $statusMeta = match ($log->status) {
                                    'skipped' => ['label' => 'متخطى', 'class' => 'bg-warning-subtle text-dark'],
                                    'failed' => ['label' => 'فشل', 'class' => 'bg-danger-subtle text-danger'],
                                    default => ['label' => 'مكتمل', 'class' => 'bg-success-subtle text-success'],
                                };
                                $audienceLabel = $targetOptions[$log->target_audience] ?? $log->target_audience;
                            @endphp
                            <tr>
                                <td class="fw-bold text-dark">{{ $log->cycle_date }}</td>
                                <td><span class="badge rounded-pill px-2 py-1 {{ $triggerMeta['class'] }}">{{ $triggerMeta['label'] }}</span></td>
                                <td class="text-muted">{{ $audienceLabel }}</td>
                                <td class="fw-bold text-dark">{{ number_format($log->students_granted_count) }}</td>
                                <td class="fw-bold text-success">+{{ number_format($log->total_minutes_granted) }} د</td>
                                <td>
                                    @if ($log->rollover_enabled)
                                        <span class="badge bg-success-subtle text-success rounded-pill px-2 py-1">
                                            مسموح @if($log->max_cap) (سقف {{ $log->max_cap }}) @endif
                                        </span>
                                    @else
                                        <span class="badge bg-secondary-subtle text-secondary rounded-pill px-2 py-1">غير مسموح</span>
                                    @endif
                                </td>
                                <td class="text-muted">{{ number_format($log->notifications_sent_count) }}</td>
                                <td><span class="badge rounded-pill px-2 py-1 {{ $statusMeta['class'] }}">{{ $statusMeta['label'] }}</span></td>
                                <td class="text-muted small">{{ $log->created_at ? $log->created_at->format('Y-m-d h:i A') : '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center py-5 text-muted">
                                    <i class="fa-regular fa-folder-open fs-3 d-block mb-2 opacity-50"></i>
                                    لا توجد دورات تجديد مسجلة حتى الآن. ستظهر هنا تلقائيًا فور تشغيل أول دورة أو تفعيل الميزة.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        (function () {
            function syncPreviewAndPresets() {
                const toggle = document.getElementById('free_minutes_enabled');
                const amountInput = document.getElementById('freeMinutesAmount');
                const validityInput = document.getElementById('freeMinutesValidity');
                if (!toggle || !amountInput || !validityInput) return;

                const enabled = toggle.checked;
                const amount = Math.max(0, parseInt(amountInput.value || '0', 10) || 0);
                const validity = Math.max(0, parseInt(validityInput.value || '0', 10) || 0);

                // Toggle panel visual state
                const panel = document.getElementById('togglePanelBox');
                const pill = document.getElementById('toggleStatusPill');
                const fields = document.getElementById('fieldsSection');
                const hint = document.getElementById('disabledHelperHint');

                panel.classList.toggle('is-enabled', enabled);
                fields.classList.toggle('is-muted', !enabled);
                hint.classList.toggle('d-none', enabled);

                pill.textContent = enabled ? 'مفعّلة' : 'معطّلة';
                pill.className = `badge rounded-pill px-2 py-1 fw-bold ${enabled ? 'bg-success text-white' : 'bg-secondary-subtle text-secondary'}`;

                // Active chip highlights
                document.querySelectorAll('.js-minute-preset').forEach(btn => {
                    btn.classList.toggle('active', Number(btn.dataset.value) === amount);
                });
                document.querySelectorAll('.js-validity-preset').forEach(btn => {
                    btn.classList.toggle('active', Number(btn.dataset.value) === validity);
                });

                // Live Student Wallet Preview
                const banner = document.getElementById('previewBanner');
                const badge = document.getElementById('previewBadge');
                const headline = document.getElementById('previewHeadline');
                const subtext = document.getElementById('previewSubtext');

                banner.classList.remove('is-disabled', 'is-warning');

                if (!enabled) {
                    banner.classList.add('is-disabled');
                    badge.textContent = 'الميزة معطّلة';
                    headline.textContent = 'بدون رصيد ترحيبي حالياً';
                    subtext.textContent = 'الميزة معطّلة حالياً — لن يحصل الطلاب الجدد على دقائق مجانية عند التسجيل.';
                } else if (amount <= 0) {
                    banner.classList.add('is-warning');
                    badge.textContent = 'يلزم تحديد الدقائق';
                    headline.textContent = 'أدخل عدداً أكبر من 0 دقيقة';
                    subtext.textContent = 'تنبيه: عند تفعيل الميزة يجب أن يكون عدد الدقائق المجانية أكبر من 0 ليتم الحفظ.';
                } else {
                    badge.textContent = 'هدية ترحيبية مفعّلة 🎁';
                    headline.textContent = `+${amount.toLocaleString()} دقيقة ترحيبية مجانية`;
                    subtext.textContent = validity > 0
                        ? `صلاحية لمدة ${validity} ${validity === 1 ? 'يوم' : 'أيام'} من تاريخ إكمال التسجيل في محفظة الطالب.`
                        : 'بدون تاريخ انتهاء — تبقى الدقائق متاحة في محفظة الطالب حتى استهلاكها.';
                }
            }

            document.addEventListener('DOMContentLoaded', () => {
                setTimeout(() => {
                    document.querySelectorAll('.custom-toast').forEach(toast => {
                        toast.style.animation = 'slideOutRight 0.4s ease forwards';
                        setTimeout(() => toast.remove(), 400);
                    });
                }, 5000);

                const toggle = document.getElementById('free_minutes_enabled');
                const amountInput = document.getElementById('freeMinutesAmount');
                const validityInput = document.getElementById('freeMinutesValidity');

                toggle?.addEventListener('change', syncPreviewAndPresets);
                amountInput?.addEventListener('input', syncPreviewAndPresets);
                validityInput?.addEventListener('input', syncPreviewAndPresets);

                document.querySelectorAll('.js-minute-preset').forEach(btn => {
                    btn.addEventListener('click', () => {
                        amountInput.value = btn.dataset.value;
                        syncPreviewAndPresets();
                    });
                });

                document.querySelectorAll('.js-validity-preset').forEach(btn => {
                    btn.addEventListener('click', () => {
                        validityInput.value = btn.dataset.value;
                        syncPreviewAndPresets();
                    });
                });

                const form = document.getElementById('freeMinutesForm');
                const saveBtn = document.getElementById('saveSettingsBtn');
                form?.addEventListener('submit', () => {
                    if (!saveBtn) return;
                    saveBtn.disabled = true;
                    saveBtn.querySelector('.js-btn-label')?.classList.add('d-none');
                    saveBtn.querySelector('.js-btn-loading')?.classList.remove('d-none');
                });

                syncPreviewAndPresets();

                // --- Daily Free Minutes Live Preview & Presets ---
                function formatDailyMinutesHeadline(amount) {
                    if (amount <= 0) return '0 دقيقة مجانية يوميًا';
                    if (amount === 1) return '1 دقيقة مجانية يوميًا';
                    if (amount === 2) return '2 دقيقتان مجانيتان يوميًا';
                    if (amount <= 10) return `${amount} دقائق مجانية يوميًا`;
                    return `${amount.toLocaleString()} دقيقة مجانية يوميًا`;
                }

                function formatDailyRenewalSubtitle(timeValue) {
                    const normalized = String(timeValue || '00:00').trim();
                    const parts = normalized.split(':');
                    const hour = parseInt(parts[0] || '0', 10) || 0;
                    const minute = parseInt(parts[1] || '0', 10) || 0;

                    if (hour === 0 && minute === 0) return 'تتجدد كل يوم عند منتصف الليل';
                    if (hour === 12 && minute === 0) return 'تتجدد كل يوم عند الساعة 12:00 ظهرًا';

                    const displayHour = String(hour % 12 === 0 ? 12 : hour % 12).padStart(2, '0');
                    const displayMinute = String(minute).padStart(2, '0');
                    const period = hour < 12 ? 'صباحًا' : 'مساءً';
                    return `تتجدد كل يوم عند الساعة ${displayHour}:${displayMinute} ${period}`;
                }

                const targetCounts = @js($targetCountsMap);
                const targetLabels = @js($targetOptions);

                function syncDailyPreviewAndPresets() {
                    const dToggle = document.getElementById('daily_free_minutes_enabled');
                    const dAmountInput = document.getElementById('dailyFreeMinutesAmount');
                    const dTargetSelect = document.getElementById('dailyTargetSelect');
                    const dTimeSelect = document.getElementById('dailyRenewalTime');
                    const dRolloverToggle = document.getElementById('daily_free_minutes_rollover_enabled');
                    const dMaxCapInput = document.getElementById('dailyMaxCapInput');
                    const dNotifyToggle = document.getElementById('daily_free_minutes_notify_enabled');
                    if (!dToggle || !dAmountInput || !dTimeSelect) return;

                    const enabled = dToggle.checked;
                    const amount = Math.max(0, parseInt(dAmountInput.value || '0', 10) || 0);
                    const targetVal = dTargetSelect?.value || 'all_students';
                    const timeVal = dTimeSelect.value || '00:00';
                    const rolloverOn = Boolean(dRolloverToggle?.checked);
                    const maxCapVal = parseInt(dMaxCapInput?.value || '0', 10) || 0;
                    const notifyOn = Boolean(dNotifyToggle?.checked);

                    const dPanel = document.getElementById('dailyTogglePanelBox');
                    const dPill = document.getElementById('dailyToggleStatusPill');
                    const dHeaderBadge = document.getElementById('dailyHeaderStateBadge');
                    const dFields = document.getElementById('dailyFieldsSection');
                    const dBanner = document.getElementById('dailyPreviewBanner');
                    const dBadge = document.getElementById('dailyPreviewBadge');
                    const dHeadline = document.getElementById('dailyPreviewHeadline');
                    const dSubtitle = document.getElementById('dailyPreviewSubtitle');
                    const dTargetPill = document.getElementById('dailyPreviewTargetPill');
                    const dRolloverPreviewPill = document.getElementById('dailyPreviewRolloverPill');
                    const dEligibleValue = document.getElementById('dailyEligibleCountValue');
                    const dDaysWrap = document.getElementById('newStudentDaysWrapper');
                    const dRolloverPanel = document.getElementById('dailyRolloverPanel');
                    const dRolloverPill = document.getElementById('dailyRolloverPill');
                    const dRolloverHint = document.getElementById('dailyRolloverHint');
                    const dMaxCapWrap = document.getElementById('dailyMaxCapWrapper');
                    const dCustomNotifyWrap = document.getElementById('dailyCustomNotifyWrapper');

                    dPanel?.classList.toggle('is-enabled', enabled);
                    dFields?.classList.toggle('is-muted', !enabled);
                    dBanner?.classList.toggle('is-disabled', !enabled);

                    if (dPill) {
                        dPill.textContent = enabled ? 'مفعّلة' : 'معطّلة';
                        dPill.className = `badge rounded-pill px-2 py-1 fw-bold ${enabled ? 'bg-success text-white' : 'bg-secondary-subtle text-secondary'}`;
                    }

                    if (dHeaderBadge) {
                        dHeaderBadge.textContent = enabled ? 'مفعّلة' : 'معطّلة';
                        dHeaderBadge.className = `badge rounded-pill px-3 py-2 fw-bold ${enabled ? 'bg-white text-success' : 'bg-white bg-opacity-25 text-white'}`;
                    }

                    if (dDaysWrap) {
                        dDaysWrap.classList.toggle('d-none', !(targetVal === 'new_students' || targetVal === 'existing_students'));
                    }

                    if (dEligibleValue) {
                        const matched = Number(targetCounts[targetVal] ?? 0);
                        dEligibleValue.textContent = matched.toLocaleString();
                    }

                    dRolloverPanel?.classList.toggle('is-rollover-on', rolloverOn);
                    dMaxCapWrap?.classList.toggle('d-none', !rolloverOn);
                    if (dRolloverPill) {
                        dRolloverPill.textContent = rolloverOn ? 'مسموح' : 'غير مسموح';
                        dRolloverPill.className = `badge rounded-pill px-2 py-1 fw-bold ${rolloverOn ? 'bg-success text-white' : 'bg-secondary-subtle text-secondary'}`;
                    }
                    if (dRolloverHint) {
                        dRolloverHint.textContent = rolloverOn
                            ? 'تُضاف الدقائق المتبقية من اليوم السابق إلى رصيد اليوم الجديد (حتى الحد الأقصى إن تم ضبطه).'
                            : 'تنتهي الدقائق غير المستخدمة بنهاية اليوم ويُعاد ضبط الرصيد تلقائيًا.';
                    }

                    dCustomNotifyWrap?.classList.toggle('d-none', !notifyOn);

                    document.querySelectorAll('.js-daily-preset').forEach(btn => {
                        btn.classList.toggle('active', Number(btn.dataset.value) === amount);
                    });

                    if (!enabled) {
                        if (dBadge) dBadge.textContent = 'الميزة معطّلة حاليًا';
                        if (dHeadline) dHeadline.textContent = 'الدقائق اليومية متوقفة';
                        if (dSubtitle) dSubtitle.textContent = 'لن يتم منح أو تجديد الدقائق اليومية حتى إعادة تفعيل الميزة.';
                        if (dTargetPill) dTargetPill.textContent = '';
                        if (dRolloverPreviewPill) dRolloverPreviewPill.textContent = '';
                    } else {
                        if (dBadge) dBadge.textContent = 'رصيد يومي متجدد';
                        if (dHeadline) dHeadline.textContent = formatDailyMinutesHeadline(amount);
                        if (dSubtitle) dSubtitle.textContent = formatDailyRenewalSubtitle(timeVal);
                        if (dTargetPill) dTargetPill.textContent = `الفئة: ${targetLabels[targetVal] || targetVal}`;
                        if (dRolloverPreviewPill) {
                            dRolloverPreviewPill.textContent = rolloverOn
                                ? (maxCapVal > 0 ? `الترحيل: مسموح (سقف ${maxCapVal} د)` : 'الترحيل: مسموح')
                                : 'الترحيل: غير مسموح';
                        }
                    }
                }

                const dToggle = document.getElementById('daily_free_minutes_enabled');
                const dAmountInput = document.getElementById('dailyFreeMinutesAmount');
                const dTargetSelect = document.getElementById('dailyTargetSelect');
                const dTimeSelect = document.getElementById('dailyRenewalTime');
                const dRolloverToggle = document.getElementById('daily_free_minutes_rollover_enabled');
                const dMaxCapInput = document.getElementById('dailyMaxCapInput');
                const dNotifyToggle = document.getElementById('daily_free_minutes_notify_enabled');

                dToggle?.addEventListener('change', syncDailyPreviewAndPresets);
                dAmountInput?.addEventListener('input', syncDailyPreviewAndPresets);
                dTargetSelect?.addEventListener('change', syncDailyPreviewAndPresets);
                dTimeSelect?.addEventListener('change', syncDailyPreviewAndPresets);
                dRolloverToggle?.addEventListener('change', syncDailyPreviewAndPresets);
                dMaxCapInput?.addEventListener('input', syncDailyPreviewAndPresets);
                dNotifyToggle?.addEventListener('change', syncDailyPreviewAndPresets);

                document.querySelectorAll('.js-daily-preset').forEach(btn => {
                    btn.addEventListener('click', () => {
                        if (!dAmountInput) return;
                        dAmountInput.value = btn.dataset.value;
                        syncDailyPreviewAndPresets();
                    });
                });

                const dailyForm = document.getElementById('dailyFreeMinutesForm');
                const saveDailyBtn = document.getElementById('saveDailySettingsBtn');
                dailyForm?.addEventListener('submit', () => {
                    if (!saveDailyBtn) return;
                    saveDailyBtn.disabled = true;
                    saveDailyBtn.querySelector('.js-btn-label')?.classList.add('d-none');
                    saveDailyBtn.querySelector('.js-btn-loading')?.classList.remove('d-none');
                });

                syncDailyPreviewAndPresets();
            });
        })();
    </script>
@endsection
