@extends('dashboard.layouts.master')

@section('styles')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        :root {
            --maq-primary: #0d9488;
            --maq-dark: #1a4d2e;
            --maq-soft: #f0fdfa;
            --maq-border: #e2e8f0;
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

        /* --- KPI Cards (6-Card Executive Row) --- */
        .kpi-card {
            background: #ffffff;
            border-radius: 16px;
            padding: 18px;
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
            width: 38px;
            height: 38px;
            border-radius: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
        }

        .status-live-pulse {
            width: 8px;
            height: 8px;
            background: #ef4444;
            border-radius: 50%;
            display: inline-block;
            animation: pulseDot 1.5s infinite;
        }

        @keyframes pulseDot {
            0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7); }
            70% { transform: scale(1); box-shadow: 0 0 0 7px rgba(239, 68, 68, 0); }
            100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
        }

        .btn-premium {
            background: linear-gradient(135deg, var(--maq-dark) 0%, var(--maq-primary) 100%);
            color: #ffffff;
            border: none;
            font-weight: 700;
            padding: 10px 22px;
            border-radius: 999px;
            box-shadow: 0 6px 14px rgba(13, 148, 136, 0.25);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .btn-premium:hover {
            color: #ffffff;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(13, 148, 136, 0.34);
        }

        /* --- Filter Panel --- */
        .filter-panel {
            background: #ffffff;
            border-radius: 18px;
            padding: 18px 20px;
            border: 1px solid var(--maq-border);
            box-shadow: 0 4px 12px -4px rgba(15, 23, 42, 0.04);
            margin-bottom: 20px;
        }

        .status-pills-wrap {
            display: flex;
            gap: 8px;
            overflow-x: auto;
            padding-bottom: 6px;
            scrollbar-width: none;
        }

        .status-pills-wrap::-webkit-scrollbar { display: none; }

        .status-pill-btn {
            border-radius: 999px;
            padding: 6px 15px;
            font-weight: 700;
            font-size: 0.83rem;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            color: #475569;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            white-space: nowrap;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .status-pill-btn:hover:not(.active) {
            border-color: var(--maq-primary);
            color: var(--maq-primary);
            background: var(--maq-soft);
        }

        .status-pill-btn.active {
            background: linear-gradient(135deg, var(--maq-dark), var(--maq-primary));
            color: #ffffff;
            border-color: transparent;
            box-shadow: 0 4px 10px rgba(13, 148, 136, 0.22);
        }

        .status-pill-count {
            background: rgba(15, 23, 42, 0.08);
            border-radius: 999px;
            padding: 1px 8px;
            font-size: 0.72rem;
            font-weight: 800;
        }

        .status-pill-btn.active .status-pill-count {
            background: rgba(255, 255, 255, 0.22);
        }

        .filter-input {
            border-radius: 11px;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            font-size: 0.84rem;
            font-weight: 600;
            padding: 8px 12px;
        }

        .filter-input:focus {
            background: #ffffff;
            border-color: var(--maq-primary);
            box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.12);
        }

        /* --- Desktop Table --- */
        .table-card {
            border-radius: 18px;
            overflow: hidden;
            border: 1px solid var(--maq-border);
            box-shadow: 0 8px 22px -6px rgba(15, 23, 42, 0.05);
            background: #ffffff;
        }

        .sessions-table {
            width: 100%;
            margin-bottom: 0;
        }

        .sessions-table th {
            padding: 15px 16px;
            font-size: 0.8rem;
            font-weight: 800;
            color: #475569;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            white-space: nowrap;
        }

        .sessions-table td {
            padding: 15px 16px;
            vertical-align: middle;
            border-bottom: 1px solid #f1f5f9;
        }

        .sessions-table tbody tr:hover td {
            background-color: #f8fafc;
        }

        .channel-code {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            background: #f1f5f9;
            color: #334155;
            padding: 2px 8px;
            border-radius: 7px;
            font-size: 0.72rem;
            font-weight: 700;
            border: 1px dashed #cbd5e1;
            max-width: 190px;
            display: inline-block;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            vertical-align: middle;
        }

        /* --- Real Avatar Box + Graceful Initials Fallback --- */
        .avatar-box {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            overflow: hidden;
            flex-shrink: 0;
            border: 2px solid #ffffff;
            box-shadow: 0 3px 8px rgba(15, 23, 42, 0.08);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 1rem;
        }

        .avatar-box.teacher-theme {
            background: linear-gradient(135deg, #ccfbf1, #99f6e4);
            color: #115e59;
        }

        .avatar-box.student-theme {
            background: linear-gradient(135deg, #e0e7ff, #c7d2fe);
            color: #3730a3;
        }

        .avatar-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* --- Attendance Progress Bar --- */
        .attendance-bar-track {
            height: 6px;
            background: #e2e8f0;
            border-radius: 999px;
            overflow: hidden;
            width: 110px;
            margin: 5px auto;
        }

        .attendance-bar-fill {
            height: 100%;
            background: linear-gradient(90deg, #0d9488, #10b981);
            border-radius: 999px;
        }

        /* --- Action Buttons --- */
        .btn-play-rec {
            background: linear-gradient(135deg, #1a4d2e, #0d9488);
            color: #ffffff;
            border: none;
            border-radius: 999px;
            padding: 6px 12px;
            font-size: 0.74rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: transform 0.18s ease, box-shadow 0.18s ease;
        }

        .btn-play-rec:hover {
            color: #ffffff;
            transform: translateY(-1px);
            box-shadow: 0 6px 12px rgba(13, 148, 136, 0.25);
        }

        .icon-action-btn {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            color: #475569;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.18s ease;
            cursor: pointer;
        }

        .icon-action-btn:hover:not(:disabled) {
            background: var(--maq-soft);
            border-color: var(--maq-primary);
            color: var(--maq-primary);
            transform: translateY(-1px);
        }

        .icon-action-btn.btn-del { color: #ef4444; }
        .icon-action-btn.btn-del:hover:not(:disabled) { background: #fef2f2; border-color: #ef4444; color: #dc2626; }
        .icon-action-btn:disabled { opacity: 0.4; cursor: not-allowed; background: #f8fafc; }

        /* --- Mobile Session Cards --- */
        .mobile-session-card {
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid var(--maq-border);
            padding: 16px;
            margin-bottom: 14px;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
        }

        /* --- Modals & Select2 --- */
        .exec-modal-header {
            background: linear-gradient(135deg, #1a4d2e 0%, #0d9488 75%, #14b8a6 100%);
            color: #ffffff;
            padding: 20px 24px;
            border-radius: 20px 20px 0 0;
            position: relative;
        }

        .form-control-pro {
            border-radius: 11px;
            padding: 10px 14px;
            border: 1.5px solid #e2e8f0;
            background-color: #f8fafc;
            font-size: 0.92rem;
            font-weight: 600;
        }

        .form-control-pro:focus {
            background-color: #ffffff;
            border-color: var(--maq-primary);
            box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.12);
        }

        .duration-preview-bar {
            background: #f0fdfa;
            border: 1px dashed #5eead4;
            border-radius: 11px;
            padding: 9px 14px;
            font-size: 0.82rem;
            font-weight: 700;
            color: #0f766e;
        }

        .select2-container--default .select2-selection--single {
            height: auto !important;
            min-height: 48px !important;
            padding: 6px 12px !important;
            border-radius: 11px !important;
            border: 1.5px solid #e2e8f0 !important;
            background-color: #f8fafc !important;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            top: 11px !important;
            right: 10px !important;
        }

        .select2-track-badge {
            background: #e0f2fe;
            color: #0369a1;
            font-size: 0.65rem;
            padding: 1px 6px;
            border-radius: 999px;
            margin-left: 4px;
            font-weight: 700;
        }

        .select2-dropdown { z-index: 100000; }

        .player-stage {
            background: #0f172a;
            border-radius: 14px;
            overflow: hidden;
            min-height: 220px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .player-stage video {
            width: 100%;
            max-height: 440px;
            background: #000000;
            display: block;
        }

        .audio-player-card {
            width: 100%;
            padding: 36px 24px;
            text-align: center;
            color: #ffffff;
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
        }

        .attendees-scroll {
            max-height: 390px;
            overflow-y: auto;
            scrollbar-width: thin;
        }

        @media (max-width: 768px) {
            .fixed-alert-container { right: 10px; left: 10px; top: 10px; width: auto; max-width: none; }
        }
    </style>
@endsection

@section('title')
    <h5 class="m-0 fw-bold fs-5 text-dark">المقرأة والفصول الذكية</h5>
@endsection

@section('content')
    @php
        $currentStatus = request('status', 'all');
        $currentRecording = request('recording', 'all');
        $currentTeacher = request('teacher_id', 'all');
        $hasActiveFilters = ($currentStatus !== 'all')
            || ($currentRecording !== 'all')
            || ($currentTeacher !== 'all')
            || request()->filled('from_date')
            || request()->filled('to_date')
            || request()->filled('search')
            || ((int) request('per_page', 15) !== 15);

        $statusTabs = [
            ['key' => 'all', 'label' => 'الكل', 'count' => $stats['total_sessions'], 'pulse' => false],
            ['key' => 'live', 'label' => 'جاري الآن', 'count' => $stats['live_sessions'], 'pulse' => true],
            ['key' => 'upcoming', 'label' => 'قادمة', 'count' => $stats['upcoming_sessions'], 'pulse' => false],
            ['key' => 'ended', 'label' => 'مكتملة', 'count' => $stats['ended_sessions'], 'pulse' => false],
        ];
    @endphp

    {{-- Executive Toast Container --}}
    <div class="fixed-alert-container" id="toastContainer">
        @if (session('success'))
            <div class="custom-toast success shadow-lg" role="alert">
                <div class="toast-content">
                    <i class="fa-solid fa-circle-check text-success fs-4"></i>
                    <div class="flex-grow-1">
                        <span class="toast-title">تم بنجاح</span>
                        <p class="toast-message">{{ session('success') }}</p>
                    </div>
                    <button type="button" class="btn-close" onclick="this.closest('.custom-toast').remove()"></button>
                </div>
            </div>
        @endif

        @if (session('error'))
            <div class="custom-toast error shadow-lg" role="alert">
                <div class="toast-content">
                    <i class="fa-solid fa-circle-exclamation text-danger fs-4"></i>
                    <div class="flex-grow-1">
                        <span class="toast-title">تنبيه</span>
                        <p class="toast-message">{{ session('error') }}</p>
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
                        <span class="toast-title">تحقق من البيانات المدخلة</span>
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
                        <li class="breadcrumb-item small active text-success fw-bold">المقرأة والفصول الذكية</li>
                    </ol>
                </nav>
                <h4 class="fw-bold text-dark m-0">إدارة جلسات المقرأة الحية والتسجيلات</h4>
                <p class="text-muted small mt-1 mb-0">
                    جدولة ومتابعة جلسات التلاوة الجماعية، سجل الحضور، والتسجيلات السحابية.
                </p>
            </div>
            <button type="button" class="btn btn-premium js-open-create-modal">
                <i class="fa-solid fa-video me-2"></i> جدولة جلسة جديدة
            </button>
        </div>

        {{-- 1. Executive 6-Card KPI Row --}}
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-4 col-xl-2">
                <div class="kpi-card d-flex flex-column justify-content-between gap-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted fw-bold">إجمالي الجلسات</small>
                        <span class="kpi-icon" style="background: #f0fdfa; color: #0d9488;">
                            <i class="fa-solid fa-chalkboard"></i>
                        </span>
                    </div>
                    <h4 class="m-0 fw-bold text-dark">{{ number_format($stats['total_sessions']) }}</h4>
                </div>
            </div>

            <div class="col-6 col-md-4 col-xl-2">
                <div class="kpi-card d-flex flex-column justify-content-between gap-2 {{ $stats['live_sessions'] > 0 ? 'border-danger border-opacity-25' : '' }}">
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted fw-bold">جارية الآن</small>
                        <span class="kpi-icon" style="background: #fef2f2; color: #dc2626;">
                            <i class="fa-solid fa-tower-broadcast"></i>
                        </span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <h4 class="m-0 fw-bold text-danger">{{ number_format($stats['live_sessions']) }}</h4>
                        @if ($stats['live_sessions'] > 0)
                            <span class="status-live-pulse"></span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-4 col-xl-2">
                <div class="kpi-card d-flex flex-column justify-content-between gap-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted fw-bold">الجلسات القادمة</small>
                        <span class="kpi-icon" style="background: #eff6ff; color: #2563eb;">
                            <i class="fa-regular fa-calendar-check"></i>
                        </span>
                    </div>
                    <h4 class="m-0 fw-bold text-dark">{{ number_format($stats['upcoming_sessions']) }}</h4>
                </div>
            </div>

            <div class="col-6 col-md-4 col-xl-2">
                <div class="kpi-card d-flex flex-column justify-content-between gap-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted fw-bold">الجلسات المكتملة</small>
                        <span class="kpi-icon" style="background: #f0fdf4; color: #16a34a;">
                            <i class="fa-solid fa-check-double"></i>
                        </span>
                    </div>
                    <h4 class="m-0 fw-bold text-dark">{{ number_format($stats['ended_sessions']) }}</h4>
                </div>
            </div>

            <div class="col-6 col-md-4 col-xl-2">
                <div class="kpi-card d-flex flex-column justify-content-between gap-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted fw-bold">التسجيلات المتاحة</small>
                        <span class="kpi-icon" style="background: #faf5ff; color: #7c3aed;">
                            <i class="fa-solid fa-clapperboard"></i>
                        </span>
                    </div>
                    <h4 class="m-0 fw-bold text-dark">{{ number_format($stats['recorded_sessions']) }}</h4>
                </div>
            </div>

            <div class="col-6 col-md-4 col-xl-2">
                <div class="kpi-card d-flex flex-column justify-content-between gap-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted fw-bold">إجمالي الحضور</small>
                        <span class="kpi-icon" style="background: #fef3c7; color: #d97706;">
                            <i class="fa-solid fa-users"></i>
                        </span>
                    </div>
                    <h4 class="m-0 fw-bold text-dark">{{ number_format($stats['total_attendances']) }}</h4>
                </div>
            </div>
        </div>

        {{-- 2. Server-Side Filter & Search Panel --}}
        <form action="{{ route('admin.recitations.create') }}" method="GET" id="sessionsFilterForm" class="filter-panel">
            <input type="hidden" name="status" id="statusFilterInput" value="{{ $currentStatus }}">

            <div class="status-pills-wrap mb-3">
                @foreach ($statusTabs as $tab)
                    <button type="button"
                        class="status-pill-btn js-status-pill {{ $currentStatus === $tab['key'] ? 'active' : '' }}"
                        data-status="{{ $tab['key'] }}">
                        @if ($tab['pulse'] && $tab['count'] > 0)
                            <span class="status-live-pulse"></span>
                        @endif
                        <span>{{ $tab['label'] }}</span>
                        <span class="status-pill-count">{{ number_format($tab['count']) }}</span>
                    </button>
                @endforeach
            </div>

            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-6 col-xl-3">
                    <label class="form-label small fw-bold text-muted mb-1" for="searchInput">بحث سريع</label>
                    <input type="text" name="search" id="searchInput" class="form-control filter-input"
                        placeholder="عنوان، معلم، قناة، أو #معرف..." value="{{ request('search') }}">
                </div>

                <div class="col-6 col-md-3 col-xl-2">
                    <label class="form-label small fw-bold text-muted mb-1" for="recordingFilter">حالة التسجيل</label>
                    <select name="recording" id="recordingFilter" class="form-select filter-input js-auto-submit">
                        <option value="all" {{ $currentRecording === 'all' ? 'selected' : '' }}>الكل</option>
                        <option value="has_recording" {{ $currentRecording === 'has_recording' ? 'selected' : '' }}>متاح للتشغيل</option>
                        <option value="recording_enabled_no_file" {{ $currentRecording === 'recording_enabled_no_file' ? 'selected' : '' }}>مفعّل بدون ملف</option>
                        <option value="not_recorded" {{ $currentRecording === 'not_recorded' ? 'selected' : '' }}>غير مسجلة</option>
                    </select>
                </div>

                <div class="col-6 col-md-3 col-xl-2">
                    <label class="form-label small fw-bold text-muted mb-1" for="teacherFilter">المعلم</label>
                    <select name="teacher_id" id="teacherFilter" class="form-select filter-input js-auto-submit">
                        <option value="all" {{ $currentTeacher === 'all' ? 'selected' : '' }}>كل المعلمين</option>
                        @foreach ($teachers as $teacher)
                            <option value="{{ $teacher->id }}" {{ (string) $currentTeacher === (string) $teacher->id ? 'selected' : '' }}>
                                {{ $teacher->user?->name ?? ('معلم #' . $teacher->id) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-4" style="flex: 1 0 125px;">
                    <label class="form-label small fw-bold text-muted mb-1" for="fromDate">من تاريخ</label>
                    <input type="date" name="from_date" id="fromDate" class="form-control filter-input" value="{{ request('from_date') }}">
                </div>

                <div class="col-6 col-md-4" style="flex: 1 0 125px;">
                    <label class="form-label small fw-bold text-muted mb-1" for="toDate">إلى تاريخ</label>
                    <input type="date" name="to_date" id="toDate" class="form-control filter-input" value="{{ request('to_date') }}">
                </div>

                <div class="col-6 col-md-4 col-xl-1" style="min-width: 92px;">
                    <label class="form-label small fw-bold text-muted mb-1" for="perPageFilter">لكل صفحة</label>
                    <select name="per_page" id="perPageFilter" class="form-select filter-input js-auto-submit">
                        @foreach ($allowedPerPage as $size)
                            <option value="{{ $size }}" {{ $perPage === $size ? 'selected' : '' }}>{{ $size }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-12 col-xl-auto d-flex gap-2">
                    <button type="submit" class="btn btn-success rounded-pill px-4 fw-bold">
                        <i class="fa-solid fa-filter me-1"></i> تطبيق
                    </button>
                    @if ($hasActiveFilters)
                        <a href="{{ route('admin.recitations.create') }}" class="btn btn-outline-secondary rounded-pill px-3 fw-bold">
                            <i class="fa-solid fa-rotate-left me-1"></i> إعادة ضبط
                        </a>
                    @endif
                </div>
            </div>
        </form>

        {{-- 3. Desktop Table + Mobile Cards + Professional Pagination --}}
        <div class="table-card mb-5">
            @if ($sessions->isEmpty())
                <div class="text-center py-5 px-3 text-muted">
                    <i class="fa-solid fa-video-slash fs-1 opacity-25 mb-3 d-block"></i>
                    <h6 class="fw-bold text-dark">لا توجد جلسات تطابق الفلاتر الحالية</h6>
                    <p class="small mb-3">يمكنك جدولة جلسة جديدة أو تعديل خيارات البحث.</p>
                    @if ($hasActiveFilters)
                        <a href="{{ route('admin.recitations.create') }}" class="btn btn-outline-success btn-sm rounded-pill px-4 fw-bold">
                            عرض جميع الجلسات
                        </a>
                    @endif
                </div>
            @else
                {{-- Desktop Table (d-none d-lg-block) --}}
                <div class="d-none d-lg-block table-responsive">
                    <table class="table sessions-table align-middle">
                        <thead>
                            <tr>
                                <th class="text-start">تفاصيل الجلسة والقناة</th>
                                <th class="text-start">المعلم</th>
                                <th class="text-center">التوقيت والمدة</th>
                                <th class="text-center">الحضور والسعة</th>
                                <th class="text-center">التسجيل</th>
                                <th class="text-center">الحالة</th>
                                <th class="text-end">الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($sessions as $session)
                                @php
                                    $item = $session->display;
                                    $teacherInfo = $item->teacher;
                                @endphp
                                <tr>
                                    {{-- Title & Channel --}}
                                    <td class="text-start">
                                        <div class="fw-bold text-dark mb-1">
                                            <span class="text-muted small me-1">#{{ $item->id }}</span>
                                            {{ $item->title }}
                                        </div>
                                        <span class="channel-code" title="{{ $item->channel_name }}">{{ $item->channel_name }}</span>
                                    </td>

                                    {{-- Teacher with Real Profile Photo --}}
                                    <td class="text-start">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="avatar-box teacher-theme">
                                                @if ($teacherInfo['photo_url'])
                                                    <img src="{{ $teacherInfo['photo_url'] }}" alt="{{ $teacherInfo['name'] }}" class="js-avatar-img">
                                                    <span class="d-none">{{ $teacherInfo['initials'] }}</span>
                                                @else
                                                    <span>{{ $teacherInfo['initials'] }}</span>
                                                @endif
                                            </div>
                                            <div class="min-w-0">
                                                <div class="fw-bold text-dark small d-flex align-items-center gap-1">
                                                    <span>{{ $teacherInfo['name'] }}</span>
                                                    @if ($teacherInfo['is_deleted'])
                                                        <span class="badge bg-secondary-subtle text-secondary rounded-pill" style="font-size: 0.65rem;">محذوف</span>
                                                    @endif
                                                </div>
                                                <small class="text-muted d-block text-truncate" style="max-width: 170px; font-size: 0.72rem;">
                                                    {{ $teacherInfo['email'] ?: '—' }}
                                                </small>
                                            </div>
                                        </div>
                                    </td>

                                    {{-- Schedule & Duration --}}
                                    <td class="text-center">
                                        <div class="fw-bold text-dark small">{{ $item->start_date_label }}</div>
                                        <div class="text-muted" style="font-size: 0.74rem;">
                                            {{ $item->start_time_label }} ← {{ $item->end_time_label }}
                                        </div>
                                        <span class="badge bg-success-subtle text-success rounded-pill mt-1 px-2">
                                            {{ $item->duration_minutes }} دقيقة
                                        </span>
                                    </td>

                                    {{-- Attendance Progress Bar --}}
                                    <td class="text-center">
                                        <div class="fw-bold small text-dark">
                                            {{ $item->attendees_count }} / {{ $item->max_participants }}
                                        </div>
                                        <div class="attendance-bar-track">
                                            <div class="attendance-bar-fill" style="width: {{ $item->fill_percent }}%;"></div>
                                        </div>
                                        <button type="button" class="btn btn-link btn-sm text-success text-decoration-none fw-bold p-0 js-open-attendees"
                                            data-session-id="{{ $item->id }}" style="font-size: 0.74rem;">
                                            عرض السجل ({{ $item->attendees_count }})
                                        </button>
                                    </td>

                                    {{-- Recording State --}}
                                    <td class="text-center">
                                        @if ($item->recording_state === 'available')
                                            <button type="button" class="btn-play-rec js-open-recording"
                                                data-session-id="{{ $item->id }}">
                                                <i class="fa-solid fa-play"></i> تشغيل التسجيل
                                            </button>
                                        @elseif ($item->recording_state === 'enabled_no_file')
                                            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle rounded-pill px-2 py-1" style="font-size: 0.72rem;">
                                                <i class="fa-solid fa-record-vinyl me-1"></i> تسجيل مفعّل
                                            </span>
                                        @else
                                            <span class="badge bg-light text-muted border rounded-pill px-2 py-1" style="font-size: 0.72rem;">
                                                غير مسجلة
                                            </span>
                                        @endif
                                    </td>

                                    {{-- Computed Status --}}
                                    <td class="text-center">
                                        @if ($item->status === 'live')
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3 py-2 fw-bold d-inline-flex align-items-center gap-1">
                                                <span class="status-live-pulse"></span> جاري الآن
                                            </span>
                                        @elseif ($item->status === 'upcoming')
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-2 fw-bold">
                                                <i class="fa-regular fa-clock me-1"></i> قادمة
                                            </span>
                                        @else
                                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-3 py-2 fw-bold">
                                                <i class="fa-solid fa-check-double me-1"></i> مكتملة
                                            </span>
                                        @endif
                                    </td>

                                    {{-- Actions --}}
                                    <td class="text-end">
                                        <div class="d-inline-flex align-items-center gap-1">
                                            @if ($item->recording_url)
                                                <button type="button" class="icon-action-btn text-success js-open-recording"
                                                    data-session-id="{{ $item->id }}" title="تشغيل التسجيل">
                                                    <i class="fa-solid fa-play"></i>
                                                </button>
                                            @endif
                                            <button type="button" class="icon-action-btn js-open-attendees"
                                                data-session-id="{{ $item->id }}" title="عرض الحضور">
                                                <i class="fa-solid fa-users"></i>
                                            </button>
                                            <button type="button" class="icon-action-btn js-copy-channel"
                                                data-channel="{{ $item->channel_name }}" title="نسخ القناة">
                                                <i class="fa-regular fa-copy"></i>
                                            </button>
                                            <button type="button" class="icon-action-btn text-primary js-open-edit"
                                                data-session-id="{{ $item->id }}" title="تعديل الجلسة">
                                                <i class="fa-solid fa-pen"></i>
                                            </button>
                                            <button type="button" class="icon-action-btn btn-del js-open-delete"
                                                data-session-id="{{ $item->id }}"
                                                @if ($item->is_db_live) disabled title="لا يمكن حذف جلسة قيد التشغيل حالياً" @else title="حذف الجلسة" @endif>
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Responsive Stacked Cards (d-block d-lg-none) --}}
                <div class="d-block d-lg-none p-3 bg-light bg-opacity-50">
                    @foreach ($sessions as $session)
                        @php
                            $item = $session->display;
                            $teacherInfo = $item->teacher;
                        @endphp
                        <div class="mobile-session-card">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div>
                                    <div class="fw-bold text-dark">#{{ $item->id }} {{ $item->title }}</div>
                                    <span class="channel-code mt-1">{{ $item->channel_name }}</span>
                                </div>
                                @if ($item->status === 'live')
                                    <span class="badge bg-danger-subtle text-danger rounded-pill px-2 py-1 fw-bold">جاري الآن</span>
                                @elseif ($item->status === 'upcoming')
                                    <span class="badge bg-primary-subtle text-primary rounded-pill px-2 py-1 fw-bold">قادمة</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary rounded-pill px-2 py-1 fw-bold">مكتملة</span>
                                @endif
                            </div>

                            <div class="d-flex align-items-center gap-2 p-2 rounded-3 bg-light mb-3">
                                <div class="avatar-box teacher-theme">
                                    @if ($teacherInfo['photo_url'])
                                        <img src="{{ $teacherInfo['photo_url'] }}" alt="{{ $teacherInfo['name'] }}" class="js-avatar-img">
                                        <span class="d-none">{{ $teacherInfo['initials'] }}</span>
                                    @else
                                        <span>{{ $teacherInfo['initials'] }}</span>
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    <div class="fw-bold text-dark small text-truncate">{{ $teacherInfo['name'] }}</div>
                                    <div class="text-muted" style="font-size: 0.72rem;">
                                        {{ $item->start_date_label }} &bull; {{ $item->start_time_label }} ({{ $item->duration_minutes }} د)
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <div class="d-flex justify-content-between small fw-bold mb-1">
                                    <span class="text-muted">الحضور: {{ $item->attendees_count }} / {{ $item->max_participants }}</span>
                                    <span class="text-success">{{ $item->fill_percent }}%</span>
                                </div>
                                <div class="attendance-bar-track w-100 m-0">
                                    <div class="attendance-bar-fill" style="width: {{ $item->fill_percent }}%;"></div>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap gap-2">
                                @if ($item->recording_url)
                                    <button type="button" class="btn-play-rec flex-grow-1 justify-content-center js-open-recording"
                                        data-session-id="{{ $item->id }}">
                                        <i class="fa-solid fa-play"></i> تشغيل التسجيل
                                    </button>
                                @endif
                                <button type="button" class="btn btn-sm btn-outline-success rounded-pill flex-grow-1 fw-bold js-open-attendees"
                                    data-session-id="{{ $item->id }}">
                                    <i class="fa-solid fa-users me-1"></i> الحضور ({{ $item->attendees_count }})
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill fw-bold px-3 js-open-edit"
                                    data-session-id="{{ $item->id }}">
                                    <i class="fa-solid fa-pen"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-danger rounded-pill fw-bold px-3 js-open-delete"
                                    data-session-id="{{ $item->id }}"
                                    @if ($item->is_db_live) disabled @endif>
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Professional Pagination Footer --}}
                <div class="p-3 border-top bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="small text-muted fw-bold">
                        عرض {{ number_format($sessions->firstItem()) }} - {{ number_format($sessions->lastItem()) }}
                        من إجمالي {{ number_format($sessions->total()) }} جلسة
                        <span class="badge bg-light text-dark border rounded-pill ms-2">{{ $perPage }} / صفحة</span>
                    </div>
                    <div class="laravel-pagination">
                        {{ $sessions->links('pagination::bootstrap-5') }}
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection

{{-- ONLY 5 CLEAN REUSABLE MODALS STRICTLY OUTSIDE TABLE / LOOPS --}}
@section('modals')
    {{-- 1. Create Session Modal --}}
    <div class="modal fade" id="createSessionModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <form action="{{ route('admin.recitations.store') }}" method="POST" class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
                @csrf
                <div class="exec-modal-header">
                    <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3 shadow-none"
                        data-bs-dismiss="modal" aria-label="Close"></button>
                    <h5 class="fw-bold m-0"><i class="fa-solid fa-video me-2"></i> جدولة جلسة مقرأة جديدة</h5>
                </div>

                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label fw-bold small" for="createTitle">عنوان الجلسة <span class="text-danger">*</span></label>
                            <input type="text" name="title" id="createTitle" class="form-control form-control-pro"
                                placeholder="مثلاً: مراجعة أحكام التجويد - سورة البقرة" value="{{ old('title') }}" required>
                        </div>

                        <div class="col-12 col-md-8">
                            <label class="form-label fw-bold small" for="teacherSelectCreate">اختيار المعلم <span class="text-danger">*</span></label>
                            <select name="teacher_id" id="teacherSelectCreate" class="form-select" style="width: 100%" required>
                                <option value=""></option>
                                @foreach ($teachers as $teacher)
                                    @php
                                        $tracksString = $teacher->tracks->pluck('name')->implode(' , ');
                                        $tName = $teacher->user?->name ?? ('معلم #' . $teacher->id);
                                        $tInitial = mb_substr($tName, 0, 1, 'UTF-8');
                                    @endphp
                                    <option value="{{ $teacher->id }}"
                                        data-image="{{ $teacher->resolved_photo_url ?? '' }}"
                                        data-initials="{{ $tInitial }}"
                                        data-tracks="{{ $tracksString }}"
                                        {{ (string) old('teacher_id') === (string) $teacher->id ? 'selected' : '' }}>
                                        {{ $tName }}{{ $tracksString ? ' - (' . $tracksString . ')' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-12 col-md-4">
                            <label class="form-label fw-bold small" for="createMaxParticipants">أقصى عدد للطلاب <span class="text-danger">*</span></label>
                            <input type="number" name="max_participants" id="createMaxParticipants" class="form-control form-control-pro"
                                value="{{ old('max_participants', 20) }}" min="1" max="500" required>
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label fw-bold small" for="createStartAt">تاريخ ووقت البدء <span class="text-danger">*</span></label>
                            <input type="datetime-local" name="start_at" id="createStartAt" class="form-control form-control-pro js-create-time"
                                value="{{ old('start_at') }}" required>
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label fw-bold small" for="createEndAt">تاريخ ووقت الانتهاء <span class="text-danger">*</span></label>
                            <input type="datetime-local" name="end_at" id="createEndAt" class="form-control form-control-pro js-create-time"
                                value="{{ old('end_at') }}" required>
                        </div>

                        <div class="col-12">
                            <div class="duration-preview-bar d-none" id="createDurationPreview"></div>
                        </div>

                        <div class="col-12">
                            <input type="hidden" name="is_recorded" value="0">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" id="createIsRecorded" name="is_recorded" value="1" checked>
                                <label class="form-check-label fw-bold small" for="createIsRecorded">
                                    تسجيل الجلسة تلقائياً (Agora Cloud Recording)
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-0 bg-light px-4 py-3">
                    <button type="button" class="btn btn-light border rounded-pill px-4 fw-bold" data-bs-dismiss="modal">إغلاق</button>
                    <button type="submit" class="btn btn-premium px-4">حفظ وتفعيل الجلسة</button>
                </div>
            </form>
        </div>
    </div>

    {{-- 2. Reusable Edit Session Modal --}}
    <div class="modal fade" id="editSessionModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <form action="" method="POST" id="editSessionForm" class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
                @csrf
                @method('PUT')
                <div class="exec-modal-header">
                    <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3 shadow-none"
                        data-bs-dismiss="modal" aria-label="Close"></button>
                    <h5 class="fw-bold m-0"><i class="fa-solid fa-pen-to-square me-2"></i> تعديل بيانات الجلسة</h5>
                </div>

                <div class="modal-body p-4">
                    <div class="alert alert-warning small d-none rounded-3 mb-3" id="editLiveLockNotice">
                        <i class="fa-solid fa-lock me-1"></i>
                        هذه الجلسة <strong>مباشرة قيد التشغيل حالياً</strong>؛ لا يمكن تغيير المعلم أو حالة التسجيل أثناء البث.
                    </div>

                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label fw-bold small" for="editTitle">عنوان الجلسة <span class="text-danger">*</span></label>
                            <input type="text" name="title" id="editTitle" class="form-control form-control-pro" required>
                        </div>

                        <div class="col-12 col-md-8">
                            <label class="form-label fw-bold small" for="teacherSelectEdit">المعلم المسؤول <span class="text-danger">*</span></label>
                            <input type="hidden" id="editLockedTeacherId" value="">
                            <select name="teacher_id" id="teacherSelectEdit" class="form-select" style="width: 100%" required>
                                @foreach ($teachers as $teacher)
                                    @php
                                        $tracksString = $teacher->tracks->pluck('name')->implode(' , ');
                                        $tName = $teacher->user?->name ?? ('معلم #' . $teacher->id);
                                        $tInitial = mb_substr($tName, 0, 1, 'UTF-8');
                                    @endphp
                                    <option value="{{ $teacher->id }}"
                                        data-image="{{ $teacher->resolved_photo_url ?? '' }}"
                                        data-initials="{{ $tInitial }}"
                                        data-tracks="{{ $tracksString }}">
                                        {{ $tName }}{{ $tracksString ? ' - (' . $tracksString . ')' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-12 col-md-4">
                            <label class="form-label fw-bold small" for="editMaxParticipants">أقصى عدد للطلاب <span class="text-danger">*</span></label>
                            <input type="number" name="max_participants" id="editMaxParticipants" class="form-control form-control-pro" min="1" max="500" required>
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label fw-bold small" for="editStartAt">تاريخ ووقت البدء <span class="text-danger">*</span></label>
                            <input type="datetime-local" name="start_at" id="editStartAt" class="form-control form-control-pro js-edit-time" required>
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label fw-bold small" for="editEndAt">تاريخ ووقت الانتهاء <span class="text-danger">*</span></label>
                            <input type="datetime-local" name="end_at" id="editEndAt" class="form-control form-control-pro js-edit-time" required>
                        </div>

                        <div class="col-12">
                            <div class="duration-preview-bar d-none" id="editDurationPreview"></div>
                        </div>

                        <div class="col-12">
                            <input type="hidden" name="is_recorded" id="editIsRecordedHidden" value="0">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" id="editIsRecorded" name="is_recorded" value="1">
                                <label class="form-check-label fw-bold small" for="editIsRecorded">
                                    تسجيل الجلسة تلقائياً (Agora Cloud Recording)
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-0 bg-light px-4 py-3">
                    <button type="button" class="btn btn-light border rounded-pill px-4 fw-bold" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-premium px-4">حفظ التعديلات</button>
                </div>
            </form>
        </div>
    </div>

    {{-- 3. Reusable Delete Confirmation Modal --}}
    <div class="modal fade" id="deleteSessionModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 shadow-lg text-center" style="border-radius: 20px;">
                <div class="modal-body p-4">
                    <i class="fa-solid fa-triangle-exclamation text-danger mb-3" style="font-size: 3rem;"></i>
                    <h5 class="fw-bold mb-2">حذف الجلسة</h5>
                    <p class="text-muted small mb-4">
                        هل أنت متأكد من حذف الجلسة <strong class="text-dark" id="deleteSessionTitle"></strong> نهائياً؟
                    </p>
                    <form action="" method="POST" id="deleteSessionForm">
                        @csrf
                        @method('DELETE')
                        <div class="d-flex justify-content-center gap-2">
                            <button type="button" class="btn btn-light border rounded-pill px-4 fw-bold" data-bs-dismiss="modal">إلغاء</button>
                            <button type="submit" class="btn btn-danger rounded-pill px-4 fw-bold">تأكيد الحذف</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- 4. Reusable Attendees Modal --}}
    <div class="modal fade" id="attendeesModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
                <div class="exec-modal-header">
                    <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3 shadow-none"
                        data-bs-dismiss="modal" aria-label="Close"></button>
                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <h5 class="fw-bold m-0"><i class="fa-solid fa-clipboard-user me-2"></i> سجل الحضور</h5>
                        <span class="badge bg-white text-success rounded-pill px-3 py-1 fw-bold" id="attCountBadge">0 / 0</span>
                    </div>
                    <div class="small text-white text-opacity-90 mt-1" id="attSessionTitle"></div>
                </div>

                <div class="modal-body p-4 bg-light bg-opacity-50">
                    <div class="mb-3">
                        <input type="text" id="attSearchInput" class="form-control filter-input bg-white"
                            placeholder="ابحث داخل قائمة الحضور بالاسم أو البريد...">
                    </div>
                    <div class="attendees-scroll d-flex flex-column gap-2" id="attListContainer"></div>
                </div>

                <div class="modal-footer border-0 bg-white px-4 py-3">
                    <button type="button" class="btn btn-light border rounded-pill px-4 fw-bold" data-bs-dismiss="modal">إغلاق</button>
                </div>
            </div>
        </div>
    </div>

    {{-- 5. Reusable Cloud Recording Player Modal --}}
    <div class="modal fade" id="recordingPlayerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
                <div class="exec-modal-header">
                    <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3 shadow-none"
                        data-bs-dismiss="modal" aria-label="Close"></button>
                    <h5 class="fw-bold m-0 mb-1">
                        <i class="fa-solid fa-circle-play me-2"></i> مشغّل التسجيل السحابي للجلسة
                    </h5>
                    <div class="small text-white text-opacity-90 d-flex flex-wrap gap-3 mt-1" id="recSessionMeta"></div>
                </div>

                <div class="modal-body p-4">
                    <div class="player-stage" id="recordingPlayerStage"></div>
                    <div id="recordingFallbackAlert" class="alert alert-warning small mt-3 mb-0 d-none rounded-3">
                        <i class="fa-solid fa-circle-info me-1"></i>
                        قد لا يدعم متصفحك تشغيل هذا النوع من البث مباشرة. يمكنك فتح التسجيل في نافذة جديدة أو تحميله بالأسفل.
                    </div>
                </div>

                <div class="modal-footer border-0 bg-light px-4 py-3 d-flex justify-content-between flex-wrap gap-2">
                    <div class="d-flex flex-wrap gap-2">
                        <a href="#" id="recOpenExternalBtn" target="_blank" rel="noopener noreferrer"
                            class="btn btn-sm btn-outline-success rounded-pill px-3 fw-bold">
                            <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> فتح في نافذة جديدة
                        </a>
                        <a href="#" id="recDownloadBtn" download
                            class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-bold">
                            <i class="fa-solid fa-download me-1"></i> تحميل التسجيل
                        </a>
                    </div>
                    <button type="button" class="btn btn-light border rounded-pill px-4 fw-bold" data-bs-dismiss="modal">إغلاق</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        (function () {
            const SESSIONS_MAP = @js($sessionsPayload ?? []);
            const UPDATE_URL_TEMPLATE = @js(route('admin.recitations.update', ['id' => '__ID__']));
            const DESTROY_URL_TEMPLATE = @js(route('admin.recitations.destroy', ['id' => '__ID__']));
            const HLS_CDN_URL = 'https://cdn.jsdelivr.net/npm/hls.js@1.5.15/dist/hls.min.js';

            let activeSessionForAttendees = null;
            let activeHlsInstance = null;
            let activeMediaEl = null;

            function escapeHtml(value) {
                return String(value ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            }

            function getSession(id) {
                return SESSIONS_MAP[String(id)] || SESSIONS_MAP[Number(id)] || null;
            }

            function showToast(title, message, isError = false) {
                const container = document.getElementById('toastContainer');
                if (!container) return;

                const el = document.createElement('div');
                el.className = `custom-toast ${isError ? 'error' : 'success'} shadow-lg`;
                el.innerHTML = `
                    <div class="toast-content">
                        <i class="fa-solid ${isError ? 'fa-circle-exclamation text-danger' : 'fa-circle-check text-success'} fs-4"></i>
                        <div class="flex-grow-1">
                            <span class="toast-title">${escapeHtml(title)}</span>
                            <p class="toast-message">${escapeHtml(message)}</p>
                        </div>
                    </div>`;
                container.appendChild(el);
                setTimeout(() => {
                    el.style.animation = 'slideOutRight 0.4s ease forwards';
                    setTimeout(() => el.remove(), 400);
                }, 3200);
            }

            function copyChannel(channelName) {
                if (!channelName) return;
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(channelName)
                        .then(() => showToast('تم النسخ', `تم نسخ القناة: ${channelName}`))
                        .catch(() => showToast('تعذر النسخ', 'يرجى النسخ يدوياً.', true));
                }
            }

            function updateDurationPreview(startId, endId, previewId) {
                const startVal = document.getElementById(startId)?.value;
                const endVal = document.getElementById(endId)?.value;
                const preview = document.getElementById(previewId);
                if (!preview) return;

                if (!startVal || !endVal) {
                    preview.classList.add('d-none');
                    return;
                }

                const diffMins = Math.round((new Date(endVal).getTime() - new Date(startVal).getTime()) / 60000);
                preview.classList.remove('d-none');
                if (diffMins <= 0) {
                    preview.className = 'duration-preview-bar text-danger border-danger bg-danger-subtle';
                    preview.textContent = 'تنبيه: يجب أن يكون وقت الانتهاء بعد وقت البدء.';
                } else {
                    const hrs = Math.floor(diffMins / 60);
                    const rem = diffMins % 60;
                    const formatted = hrs > 0 ? `${hrs} ساعة و ${rem} دقيقة (${diffMins} د)` : `${diffMins} دقيقة`;
                    preview.className = 'duration-preview-bar';
                    preview.textContent = `مدة الجلسة المحسوبة: ${formatted}`;
                }
            }

            // --- XSS-Safe Select2 Teacher Template with Real Photos ---
            function formatTeacherOption(teacher) {
                if (!teacher.id) {
                    return teacher.text;
                }

                const $el = $(teacher.element);
                const img = $el.attr('data-image') || '';
                const initials = $el.attr('data-initials') || 'م';
                const tracks = $el.attr('data-tracks') || '';
                const name = String(teacher.text || '').split(' - ')[0].trim();

                const avatarHtml = img
                    ? `<img src="${escapeHtml(img)}" class="rounded-circle shadow-sm" width="34" height="34" style="object-fit:cover;" />`
                    : `<span class="rounded-circle d-inline-flex align-items-center justify-content-center fw-bold" style="width:34px;height:34px;background:#ccfbf1;color:#115e59;">${escapeHtml(initials)}</span>`;

                let trackBadges = '';
                if (tracks.trim() !== '') {
                    trackBadges = tracks.split(',')
                        .map(t => `<span class="select2-track-badge">${escapeHtml(t.trim())}</span>`)
                        .join('');
                }

                return $(`
                    <div class="d-flex align-items-center gap-2">
                        ${avatarHtml}
                        <div class="d-flex flex-column">
                            <span class="fw-bold text-dark" style="font-size: 0.88rem; line-height: 1.2;">${escapeHtml(name)}</span>
                            ${trackBadges ? `<div class="mt-1 d-flex flex-wrap gap-1">${trackBadges}</div>` : ''}
                        </div>
                    </div>
                `);
            }

            // --- Attendees Modal ---
            function renderAttendeesList() {
                if (!activeSessionForAttendees) return;

                const all = Array.isArray(activeSessionForAttendees.attendees) ? activeSessionForAttendees.attendees : [];
                const query = (document.getElementById('attSearchInput').value || '').trim().toLowerCase();
                const filtered = all.filter(att => {
                    if (query === '') return true;
                    return `${att.name} ${att.email}`.toLowerCase().includes(query);
                });

                const container = document.getElementById('attListContainer');

                if (all.length === 0) {
                    container.innerHTML = `
                        <div class="text-center py-5 text-muted bg-white rounded-4 border">
                            <i class="fa-solid fa-users-slash fs-2 opacity-25 mb-2 d-block"></i>
                            <div class="fw-bold text-dark">لا يوجد حضور مسجل لهذه الجلسة حتى الآن</div>
                        </div>`;
                    return;
                }

                if (filtered.length === 0) {
                    container.innerHTML = `
                        <div class="text-center py-4 text-muted bg-white rounded-4 border">
                            <div class="fw-bold">لا توجد نتائج مطابقة للبحث</div>
                        </div>`;
                    return;
                }

                container.innerHTML = filtered.map(att => {
                    const avatar = att.photo_url
                        ? `<img src="${escapeHtml(att.photo_url)}" alt="${escapeHtml(att.name)}" class="js-avatar-img"><span class="d-none">${escapeHtml(att.initials)}</span>`
                        : `<span>${escapeHtml(att.initials)}</span>`;
                    const deletedTag = att.is_deleted
                        ? '<span class="badge bg-secondary-subtle text-secondary rounded-pill ms-1" style="font-size:0.65rem;">محذوف</span>'
                        : '';
                    const presenceHtml = att.left_at
                        ? `<small class="d-block text-danger fw-bold"><i class="fa-solid fa-arrow-right-from-bracket me-1"></i>خروج: ${escapeHtml(att.left_at)}</small>`
                        : (att.is_present
                            ? '<span class="badge bg-success-subtle text-success rounded-pill mt-1">متواجد حالياً</span>'
                            : '<span class="badge bg-secondary-subtle text-secondary rounded-pill mt-1">انتهت الجلسة</span>');

                    return `
                        <div class="bg-white border rounded-4 p-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div class="d-flex align-items-center gap-3">
                                <div class="avatar-box student-theme">${avatar}</div>
                                <div>
                                    <div class="fw-bold text-dark">${escapeHtml(att.name)} ${deletedTag}</div>
                                    <small class="text-muted">${escapeHtml(att.email || '—')}</small>
                                </div>
                            </div>
                            <div class="text-end bg-light border rounded-3 px-3 py-2">
                                <small class="d-block text-success fw-bold"><i class="fa-solid fa-arrow-right-to-bracket me-1"></i>دخول: ${escapeHtml(att.joined_at)}</small>
                                ${presenceHtml}
                            </div>
                        </div>`;
                }).join('');

                container.querySelectorAll('.js-avatar-img').forEach(img => {
                    img.addEventListener('error', () => {
                        img.classList.add('d-none');
                        const initSpan = img.nextElementSibling;
                        if (initSpan) initSpan.classList.remove('d-none');
                    });
                });
            }

            function openAttendeesModal(sessionId) {
                const s = getSession(sessionId);
                if (!s) return;

                activeSessionForAttendees = s;
                document.getElementById('attSessionTitle').textContent = s.title;
                document.getElementById('attCountBadge').textContent = `${s.attendees_count} / ${s.max_participants}`;
                document.getElementById('attSearchInput').value = '';

                renderAttendeesList();
                bootstrap.Modal.getOrCreateInstance(document.getElementById('attendeesModal')).show();
            }

            // --- Reusable Edit Modal ---
            function openEditModal(sessionId) {
                const s = getSession(sessionId);
                if (!s) return;

                document.getElementById('editSessionForm').action =
                    UPDATE_URL_TEMPLATE.replace('__ID__', encodeURIComponent(s.id));
                document.getElementById('editTitle').value = s.title;
                document.getElementById('editMaxParticipants').value = s.max_participants;
                document.getElementById('editStartAt').value = s.start_at_input;
                document.getElementById('editEndAt').value = s.end_at_input;

                const $teacherSelect = $('#teacherSelectEdit');
                // Remove any previous temporary deleted-teacher option
                $teacherSelect.find('option[data-temp-teacher="1"]').remove();
                if ($teacherSelect.find(`option[value="${s.teacher_id}"]`).length === 0) {
                    const opt = new Option(s.teacher.name, s.teacher_id, true, true);
                    opt.setAttribute('data-temp-teacher', '1');
                    opt.setAttribute('data-image', s.teacher.photo_url || '');
                    opt.setAttribute('data-initials', s.teacher.initials || 'م');
                    $teacherSelect.append(opt);
                }
                $teacherSelect.val(String(s.teacher_id)).trigger('change');

                const isLive = Boolean(s.is_db_live);
                const liveNotice = document.getElementById('editLiveLockNotice');
                const lockedHidden = document.getElementById('editLockedTeacherId');
                const recCheckbox = document.getElementById('editIsRecorded');
                const recHidden = document.getElementById('editIsRecordedHidden');

                recCheckbox.checked = Boolean(s.is_recorded);

                if (isLive) {
                    liveNotice.classList.remove('d-none');
                    $teacherSelect.prop('disabled', true);
                    lockedHidden.name = 'teacher_id';
                    lockedHidden.value = String(s.teacher_id);
                    recCheckbox.disabled = true;
                    recHidden.disabled = true;
                } else {
                    liveNotice.classList.add('d-none');
                    $teacherSelect.prop('disabled', false);
                    lockedHidden.removeAttribute('name');
                    lockedHidden.value = '';
                    recCheckbox.disabled = false;
                    recHidden.disabled = false;
                }

                updateDurationPreview('editStartAt', 'editEndAt', 'editDurationPreview');
                bootstrap.Modal.getOrCreateInstance(document.getElementById('editSessionModal')).show();
            }

            // --- Reusable Delete Modal ---
            function openDeleteModal(sessionId) {
                const s = getSession(sessionId);
                if (!s || s.is_db_live) return;

                document.getElementById('deleteSessionForm').action =
                    DESTROY_URL_TEMPLATE.replace('__ID__', encodeURIComponent(s.id));
                document.getElementById('deleteSessionTitle').textContent = s.title;

                bootstrap.Modal.getOrCreateInstance(document.getElementById('deleteSessionModal')).show();
            }

            // --- Cloud Recording Player Modal ---
            function cleanupRecordingPlayer() {
                if (activeHlsInstance) {
                    try { activeHlsInstance.destroy(); } catch (e) {}
                    activeHlsInstance = null;
                }
                if (activeMediaEl) {
                    try {
                        activeMediaEl.pause();
                        activeMediaEl.removeAttribute('src');
                        activeMediaEl.load();
                    } catch (e) {}
                    activeMediaEl = null;
                }
                const stage = document.getElementById('recordingPlayerStage');
                if (stage) stage.innerHTML = '';
                document.getElementById('recordingFallbackAlert')?.classList.add('d-none');
            }

            function loadHlsScript() {
                return new Promise((resolve, reject) => {
                    if (typeof window.Hls !== 'undefined') {
                        resolve(window.Hls);
                        return;
                    }
                    const script = document.createElement('script');
                    script.src = HLS_CDN_URL;
                    script.onload = () => resolve(window.Hls);
                    script.onerror = reject;
                    document.head.appendChild(script);
                });
            }

            function openRecordingModal(sessionId) {
                const s = getSession(sessionId);
                if (!s || !s.recording_url) return;

                cleanupRecordingPlayer();

                document.getElementById('recSessionMeta').innerHTML = `
                    <span><i class="fa-solid fa-book-quran me-1"></i> ${escapeHtml(s.title)}</span>
                    <span><i class="fa-solid fa-chalkboard-user me-1"></i> ${escapeHtml(s.teacher.name)}</span>
                    <span><i class="fa-regular fa-calendar me-1"></i> ${escapeHtml(s.start_date_label)}</span>
                    <span><i class="fa-solid fa-stopwatch me-1"></i> ${escapeHtml(s.duration_minutes)} دقيقة</span>
                `;

                document.getElementById('recOpenExternalBtn').href = s.recording_url;
                document.getElementById('recDownloadBtn').href = s.recording_url;

                const stage = document.getElementById('recordingPlayerStage');
                const fallback = document.getElementById('recordingFallbackAlert');

                if (s.recording_type === 'audio') {
                    stage.innerHTML = `
                        <div class="audio-player-card">
                            <i class="fa-solid fa-headphones fs-1 text-info mb-3 d-block"></i>
                            <div class="fw-bold mb-3">${escapeHtml(s.title)}</div>
                            <audio id="activeRecAudio" controls class="w-100"></audio>
                        </div>`;
                    const audio = document.getElementById('activeRecAudio');
                    audio.src = s.recording_url;
                    audio.addEventListener('error', () => fallback.classList.remove('d-none'));
                    activeMediaEl = audio;
                } else {
                    stage.innerHTML = '<video id="activeRecVideo" controls playsinline></video>';
                    const video = document.getElementById('activeRecVideo');
                    activeMediaEl = video;
                    video.addEventListener('error', () => fallback.classList.remove('d-none'));

                    if (s.recording_type === 'hls') {
                        if (video.canPlayType('application/vnd.apple.mpegurl')) {
                            video.src = s.recording_url;
                        } else {
                            loadHlsScript().then(HlsCtor => {
                                if (HlsCtor && HlsCtor.isSupported()) {
                                    activeHlsInstance = new HlsCtor();
                                    activeHlsInstance.loadSource(s.recording_url);
                                    activeHlsInstance.attachMedia(video);
                                    activeHlsInstance.on(HlsCtor.Events.ERROR, (_, data) => {
                                        if (data && data.fatal) fallback.classList.remove('d-none');
                                    });
                                } else {
                                    video.src = s.recording_url;
                                    fallback.classList.remove('d-none');
                                }
                            }).catch(() => {
                                video.src = s.recording_url;
                                fallback.classList.remove('d-none');
                            });
                        }
                    } else {
                        video.src = s.recording_url;
                    }
                }

                bootstrap.Modal.getOrCreateInstance(document.getElementById('recordingPlayerModal')).show();
            }

            document.addEventListener('DOMContentLoaded', () => {
                // Auto-dismiss toasts
                setTimeout(() => {
                    document.querySelectorAll('.custom-toast').forEach(toast => {
                        toast.style.animation = 'slideOutRight 0.4s ease forwards';
                        setTimeout(() => toast.remove(), 400);
                    });
                }, 5000);

                // Graceful real avatar error fallback
                document.querySelectorAll('.js-avatar-img').forEach(img => {
                    img.addEventListener('error', () => {
                        img.classList.add('d-none');
                        const initSpan = img.nextElementSibling;
                        if (initSpan) initSpan.classList.remove('d-none');
                    });
                });

                // Select2 initialization inside Bootstrap 5 modals (safe on repeated opens)
                $('#createSessionModal').on('shown.bs.modal', function () {
                    const $sel = $('#teacherSelectCreate');
                    if (!$sel.hasClass('select2-hidden-accessible')) {
                        $sel.select2({
                            placeholder: 'ابحث عن معلم بالاسم أو المسار...',
                            templateResult: formatTeacherOption,
                            templateSelection: formatTeacherOption,
                            dropdownParent: $('#createSessionModal')
                        });
                    }
                });

                $('#editSessionModal').on('shown.bs.modal', function () {
                    const $sel = $('#teacherSelectEdit');
                    if ($sel.hasClass('select2-hidden-accessible')) {
                        $sel.select2('destroy');
                    }
                    $sel.select2({
                        placeholder: 'اختر المعلم...',
                        templateResult: formatTeacherOption,
                        templateSelection: formatTeacherOption,
                        dropdownParent: $('#editSessionModal')
                    });
                });

                // Filter controls
                document.querySelectorAll('.js-status-pill').forEach(btn => {
                    btn.addEventListener('click', () => {
                        document.getElementById('statusFilterInput').value = btn.dataset.status || 'all';
                        document.getElementById('sessionsFilterForm').submit();
                    });
                });

                document.querySelectorAll('.js-auto-submit').forEach(el => {
                    el.addEventListener('change', () => document.getElementById('sessionsFilterForm').submit());
                });

                // Modal & action triggers
                document.querySelectorAll('.js-open-create-modal').forEach(btn => {
                    btn.addEventListener('click', () => {
                        bootstrap.Modal.getOrCreateInstance(document.getElementById('createSessionModal')).show();
                    });
                });

                document.querySelectorAll('.js-open-attendees').forEach(btn => {
                    btn.addEventListener('click', () => openAttendeesModal(btn.dataset.sessionId));
                });

                document.querySelectorAll('.js-open-edit').forEach(btn => {
                    btn.addEventListener('click', () => openEditModal(btn.dataset.sessionId));
                });

                document.querySelectorAll('.js-open-delete').forEach(btn => {
                    btn.addEventListener('click', () => openDeleteModal(btn.dataset.sessionId));
                });

                document.querySelectorAll('.js-open-recording').forEach(btn => {
                    btn.addEventListener('click', () => openRecordingModal(btn.dataset.sessionId));
                });

                document.querySelectorAll('.js-copy-channel').forEach(btn => {
                    btn.addEventListener('click', () => copyChannel(btn.dataset.channel));
                });

                // Live duration preview listeners
                document.querySelectorAll('.js-create-time').forEach(el => {
                    el.addEventListener('change', () => updateDurationPreview('createStartAt', 'createEndAt', 'createDurationPreview'));
                });
                document.querySelectorAll('.js-edit-time').forEach(el => {
                    el.addEventListener('change', () => updateDurationPreview('editStartAt', 'editEndAt', 'editDurationPreview'));
                });

                // Attendees modal live search
                document.getElementById('attSearchInput').addEventListener('input', renderAttendeesList);

                // Stop recording playback cleanly on modal close
                document.getElementById('recordingPlayerModal').addEventListener('hidden.bs.modal', cleanupRecordingPlayer);
            });
        })();
    </script>
@endsection
