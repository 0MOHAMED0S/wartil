@extends('dashboard.layouts.master')

@section('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
        :root {
            --call-primary: #0d9488;
            --call-dark: #1a4d2e;
            --call-soft: #f0fdfa;
            --call-border: #e2e8f0;
            --call-muted: #64748b;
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

        /* --- KPI Cards (6-Card Executive Grid) --- */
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
            width: 46px;
            height: 46px;
            border-radius: 13px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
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

        /* --- Filter Panel --- */
        .filter-panel {
            background: #ffffff;
            border-radius: 18px;
            padding: 18px 20px;
            border: 1px solid var(--call-border);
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
            padding: 6px 14px;
            font-weight: 700;
            font-size: 0.82rem;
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
            border-color: var(--call-primary);
            color: var(--call-primary);
            background: var(--call-soft);
        }

        .status-pill-btn.active {
            background: linear-gradient(135deg, var(--call-dark), var(--call-primary));
            color: #ffffff;
            border-color: transparent;
            box-shadow: 0 4px 10px rgba(13, 148, 136, 0.22);
        }

        .status-pill-count {
            background: rgba(15, 23, 42, 0.08);
            color: inherit;
            border-radius: 999px;
            padding: 1px 7px;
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
            border-color: var(--call-primary);
            box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.12);
        }

        /* --- Desktop Table --- */
        .table-card {
            border-radius: 18px;
            overflow: hidden;
            border: 1px solid var(--call-border);
            box-shadow: 0 8px 22px -6px rgba(15, 23, 42, 0.05);
            background: #ffffff;
        }

        .calls-table {
            width: 100%;
            margin-bottom: 0;
        }

        .calls-table th {
            padding: 15px 16px;
            font-size: 0.8rem;
            font-weight: 800;
            color: #475569;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            white-space: nowrap;
        }

        .calls-table td {
            padding: 15px 16px;
            vertical-align: middle;
            border-bottom: 1px solid #f1f5f9;
        }

        .calls-table tbody tr:hover td {
            background-color: #f8fafc;
        }

        .channel-code {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            background: #f1f5f9;
            color: #334155;
            padding: 3px 8px;
            border-radius: 7px;
            font-size: 0.72rem;
            font-weight: 700;
            border: 1px dashed #cbd5e1;
            max-width: 185px;
            display: inline-block;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            vertical-align: middle;
        }

        /* --- Real Photo Avatar + Graceful Initials Fallback --- */
        .party-avatar-box {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            overflow: hidden;
            position: relative;
            flex-shrink: 0;
            border: 2px solid #ffffff;
            box-shadow: 0 3px 8px rgba(15, 23, 42, 0.08);
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .party-avatar-box.student-theme {
            background: linear-gradient(135deg, #e0e7ff, #c7d2fe);
            color: #3730a3;
        }

        .party-avatar-box.teacher-theme {
            background: linear-gradient(135deg, #ccfbf1, #99f6e4);
            color: #115e59;
        }

        .party-avatar-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .party-avatar-initials {
            font-weight: 800;
            font-size: 1rem;
            line-height: 1;
        }

        .party-connector {
            color: var(--call-primary);
            opacity: 0.7;
            font-size: 0.85rem;
            flex-shrink: 0;
        }

        /* --- Action Buttons --- */
        .btn-play-rec {
            background: linear-gradient(135deg, #1a4d2e, #0d9488);
            color: #ffffff;
            border: none;
            border-radius: 999px;
            padding: 6px 13px;
            font-size: 0.76rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 6px;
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

        .icon-action-btn:hover {
            background: var(--call-soft);
            border-color: var(--call-primary);
            color: var(--call-primary);
            transform: translateY(-1px);
        }

        .icon-action-btn-danger {
            color: #dc2626;
            border-color: #fecaca;
            background: #fef2f2;
        }

        .icon-action-btn-danger:hover {
            background: #dc2626;
            border-color: #dc2626;
            color: #ffffff;
            transform: translateY(-1px);
            box-shadow: 0 4px 10px rgba(220, 38, 38, 0.22);
        }

        /* --- Mobile Call Cards --- */
        .mobile-call-card {
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid var(--call-border);
            padding: 16px;
            margin-bottom: 14px;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
        }

        /* --- Modals (Recording Player + Details) --- */
        .exec-modal-header {
            background: linear-gradient(135deg, #1a4d2e 0%, #0d9488 75%, #14b8a6 100%);
            color: #ffffff;
            padding: 20px 24px;
            border-radius: 20px 20px 0 0;
            position: relative;
        }

        .player-stage {
            background: #0f172a;
            border-radius: 14px;
            overflow: hidden;
            min-height: 220px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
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

        .detail-party-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 14px;
            display: flex;
            align-items: center;
            gap: 12px;
            height: 100%;
        }

        @media (max-width: 768px) {
            .fixed-alert-container { right: 10px; left: 10px; top: 10px; width: auto; max-width: none; }
        }
    </style>
@endsection

@section('title')
    <h5 class="m-0 fw-bold fs-5 text-dark">سجل المكالمات الفردية (1-on-1)</h5>
@endsection

@section('content')
    @php
        $currentStatus = request('status', 'all');
        $currentRecording = request('recording', 'all');
        $currentRegion = request('region', 'all');
        $hasActiveFilters = ($currentStatus !== 'all')
            || ($currentRecording !== 'all')
            || ($currentRegion !== 'all')
            || request()->filled('from_date')
            || request()->filled('to_date')
            || request()->filled('search')
            || ((int) request('per_page', 15) !== 15);

        $totalHours = round($stats['total_duration_minutes'] / 60, 1);

        $statusTabs = [
            ['key' => 'all', 'label' => 'الكل', 'count' => $stats['total_calls'], 'pulse' => false],
            ['key' => 'ongoing', 'label' => 'جارية الآن', 'count' => $stats['status_counts']['ongoing'], 'pulse' => true],
            ['key' => 'initiated', 'label' => 'بانتظار الدخول', 'count' => $stats['status_counts']['initiated'], 'pulse' => false],
            ['key' => 'ended', 'label' => 'منتهية', 'count' => $stats['status_counts']['ended'], 'pulse' => false],
            ['key' => 'cancelled', 'label' => 'ملغاة', 'count' => $stats['status_counts']['cancelled'], 'pulse' => false],
            ['key' => 'rejected', 'label' => 'مرفوضة', 'count' => $stats['status_counts']['rejected'], 'pulse' => false],
            ['key' => 'missed', 'label' => 'فائتة', 'count' => $stats['status_counts']['missed'], 'pulse' => false],
        ];
    @endphp

    {{-- Toast Container --}}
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

        @if ($errors->any())
            <div class="custom-toast error shadow-lg" role="alert">
                <div class="toast-content">
                    <i class="fa-solid fa-circle-exclamation text-danger fs-4"></i>
                    <div class="flex-grow-1">
                        <span class="toast-title">تنبيه</span>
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
                        <li class="breadcrumb-item small active text-success fw-bold">المكالمات الفردية</li>
                    </ol>
                </nav>
                <h4 class="fw-bold text-dark m-0">
                    سجل المكالمات الفردية والتسجيلات السحابية
                </h4>
                <p class="text-muted small mt-1 mb-0">
                    متابعة المكالمات المباشرة، أرباح المعلمين، والتسجيلات السحابية بدقة عالية وترقيم احترافي.
                </p>
            </div>
        </div>

        {{-- 1. Executive 6-Card KPI Row --}}
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-4 col-xl-2">
                <div class="kpi-card d-flex flex-column justify-content-between gap-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted fw-bold">إجمالي المكالمات</small>
                        <span class="kpi-icon" style="background: #f0fdfa; color: #0d9488; width: 38px; height: 38px; font-size: 1rem;">
                            <i class="fa-solid fa-phone"></i>
                        </span>
                    </div>
                    <h4 class="m-0 fw-bold text-dark">{{ number_format($stats['total_calls']) }}</h4>
                </div>
            </div>

            <div class="col-6 col-md-4 col-xl-2">
                <div class="kpi-card d-flex flex-column justify-content-between gap-2 {{ $stats['live_calls'] > 0 ? 'border-danger border-opacity-25' : '' }}">
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted fw-bold">جارية الآن</small>
                        <span class="kpi-icon" style="background: #fef2f2; color: #dc2626; width: 38px; height: 38px; font-size: 1rem;">
                            <i class="fa-solid fa-phone-volume"></i>
                        </span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <h4 class="m-0 fw-bold text-danger">{{ number_format($stats['live_calls']) }}</h4>
                        @if ($stats['live_calls'] > 0)
                            <span class="status-live-pulse"></span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-4 col-xl-2">
                <div class="kpi-card d-flex flex-column justify-content-between gap-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted fw-bold">المكالمات المنتهية</small>
                        <span class="kpi-icon" style="background: #f0fdf4; color: #16a34a; width: 38px; height: 38px; font-size: 1rem;">
                            <i class="fa-solid fa-circle-check"></i>
                        </span>
                    </div>
                    <h4 class="m-0 fw-bold text-dark">{{ number_format($stats['ended_calls']) }}</h4>
                </div>
            </div>

            <div class="col-6 col-md-4 col-xl-2">
                <div class="kpi-card d-flex flex-column justify-content-between gap-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted fw-bold">إجمالي الدقائق</small>
                        <span class="kpi-icon" style="background: #eff6ff; color: #2563eb; width: 38px; height: 38px; font-size: 1rem;">
                            <i class="fa-regular fa-clock"></i>
                        </span>
                    </div>
                    <div>
                        <h4 class="m-0 fw-bold text-dark">{{ number_format($stats['total_duration_minutes']) }} <small class="fs-6 text-muted">د</small></h4>
                        <small class="text-muted" style="font-size: 0.72rem;">≈ {{ $totalHours }} ساعة</small>
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-4 col-xl-2">
                <div class="kpi-card d-flex flex-column justify-content-between gap-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted fw-bold">التسجيلات السحابية</small>
                        <span class="kpi-icon" style="background: #faf5ff; color: #7c3aed; width: 38px; height: 38px; font-size: 1rem;">
                            <i class="fa-solid fa-clapperboard"></i>
                        </span>
                    </div>
                    <h4 class="m-0 fw-bold text-dark" id="kpiRecordedCallsCount">{{ number_format($stats['recorded_calls']) }}</h4>
                </div>
            </div>

            <div class="col-6 col-md-4 col-xl-2">
                <div class="kpi-card d-flex flex-column justify-content-between gap-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted fw-bold">أرباح المعلمين (فوري)</small>
                        <span class="kpi-icon" style="background: #fef3c7; color: #d97706; width: 38px; height: 38px; font-size: 1rem;">
                            <i class="fa-solid fa-sack-dollar"></i>
                        </span>
                    </div>
                    <h5 class="m-0 fw-bold text-success">{{ number_format($stats['total_teacher_earnings'], 2) }} <small class="fs-6 text-muted">ج.م</small></h5>
                </div>
            </div>
        </div>

        {{-- 2. Server-Side Filter & Search Form --}}
        <form action="{{ route('calls.index') }}" method="GET" id="callsFilterForm" class="filter-panel">
            <input type="hidden" name="status" id="statusFilterInput" value="{{ $currentStatus }}">

            {{-- Status Pills with Live Accurate Counts --}}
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

            {{-- Filter Inputs Row --}}
            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-6 col-xl-3">
                    <label class="form-label small fw-bold text-muted mb-1" for="searchInput">بحث سريع</label>
                    <input type="text" name="search" id="searchInput" class="form-control filter-input"
                        placeholder="طالب، معلم، قناة، أو #معرف..." value="{{ request('search') }}">
                </div>

                <div class="col-6 col-md-3 col-xl-2">
                    <label class="form-label small fw-bold text-muted mb-1" for="recordingFilter">التسجيل السحابي</label>
                    <select name="recording" id="recordingFilter" class="form-select filter-input js-auto-submit">
                        <option value="all" {{ $currentRecording === 'all' ? 'selected' : '' }}>الكل</option>
                        <option value="has_recording" {{ $currentRecording === 'has_recording' ? 'selected' : '' }}>مع تسجيل فقط</option>
                        <option value="no_recording" {{ $currentRecording === 'no_recording' ? 'selected' : '' }}>بدون تسجيل</option>
                    </select>
                </div>

                <div class="col-6 col-md-3 col-xl-2">
                    <label class="form-label small fw-bold text-muted mb-1" for="regionFilter">المنطقة / التسعير</label>
                    <select name="region" id="regionFilter" class="form-select filter-input js-auto-submit">
                        <option value="all" {{ $currentRegion === 'all' ? 'selected' : '' }}>كل المناطق</option>
                        <option value="egypt" {{ $currentRegion === 'egypt' ? 'selected' : '' }}>مصري</option>
                        <option value="arab" {{ $currentRegion === 'arab' ? 'selected' : '' }}>عربي</option>
                        <option value="foreign" {{ $currentRegion === 'foreign' ? 'selected' : '' }}>غير عربي</option>
                    </select>
                </div>

                <div class="col-6 col-md-4 col-xl-1.5" style="flex: 1 0 130px;">
                    <label class="form-label small fw-bold text-muted mb-1" for="fromDate">من تاريخ</label>
                    <input type="date" name="from_date" id="fromDate" class="form-control filter-input" value="{{ request('from_date') }}">
                </div>

                <div class="col-6 col-md-4 col-xl-1.5" style="flex: 1 0 130px;">
                    <label class="form-label small fw-bold text-muted mb-1" for="toDate">إلى تاريخ</label>
                    <input type="date" name="to_date" id="toDate" class="form-control filter-input" value="{{ request('to_date') }}">
                </div>

                <div class="col-6 col-md-4 col-xl-1" style="min-width: 96px;">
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
                        <a href="{{ route('calls.index') }}" class="btn btn-outline-secondary rounded-pill px-3 fw-bold">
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
                    <i class="fa-solid fa-headset fs-1 opacity-25 mb-3 d-block"></i>
                    <h6 class="fw-bold text-dark">لا توجد مكالمات تطابق الفلاتر الحالية</h6>
                    <p class="small mb-3">جرّب تغيير حالة المكالمة أو إزالة قيود البحث.</p>
                    @if ($hasActiveFilters)
                        <a href="{{ route('calls.index') }}" class="btn btn-outline-success btn-sm rounded-pill px-4 fw-bold">
                            عرض جميع المكالمات
                        </a>
                    @endif
                </div>
            @else
                {{-- Desktop View (d-none d-lg-block) --}}
                <div class="d-none d-lg-block table-responsive">
                    <table class="table calls-table align-middle">
                        <thead>
                            <tr>
                                <th class="text-start">المعرف والقناة</th>
                                <th class="text-start">أطراف المكالمة (طالب ↔ معلم)</th>
                                <th class="text-center">التوقيت والمدة</th>
                                <th class="text-center">المنطقة والأرباح</th>
                                <th class="text-center">الحالة</th>
                                <th class="text-end">التسجيل والإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($sessions as $session)
                                @php $item = $session->display; @endphp
                                <tr>
                                    {{-- ID & Channel --}}
                                    <td class="text-start">
                                        <div class="fw-bold text-dark mb-1">#{{ $item->id }}</div>
                                        <span class="channel-code" title="{{ $item->channel_name }}">
                                            {{ $item->channel_name }}
                                        </span>
                                    </td>

                                    {{-- Real Photos: Student <-> Teacher --}}
                                    <td class="text-start">
                                        <div class="d-flex align-items-center gap-2">
                                            {{-- Student --}}
                                            <div class="d-flex align-items-center gap-2" style="min-width: 155px; max-width: 190px;">
                                                <div class="party-avatar-box student-theme">
                                                    @if ($item->student_photo)
                                                        <img src="{{ $item->student_photo }}" alt="{{ $item->student_name }}" class="js-avatar-img">
                                                        <span class="party-avatar-initials d-none">{{ $item->student_initials }}</span>
                                                    @else
                                                        <span class="party-avatar-initials">{{ $item->student_initials }}</span>
                                                    @endif
                                                </div>
                                                <div class="min-w-0">
                                                    <div class="fw-bold text-dark small text-truncate" title="{{ $item->student_name }}">{{ $item->student_name }}</div>
                                                    <div class="text-muted" style="font-size: 0.7rem;">طالب</div>
                                                </div>
                                            </div>

                                            <span class="party-connector"><i class="fa-solid fa-arrows-left-right"></i></span>

                                            {{-- Teacher --}}
                                            <div class="d-flex align-items-center gap-2" style="min-width: 155px; max-width: 190px;">
                                                <div class="party-avatar-box teacher-theme">
                                                    @if ($item->teacher_photo)
                                                        <img src="{{ $item->teacher_photo }}" alt="{{ $item->teacher_name }}" class="js-avatar-img">
                                                        <span class="party-avatar-initials d-none">{{ $item->teacher_initials }}</span>
                                                    @else
                                                        <span class="party-avatar-initials">{{ $item->teacher_initials }}</span>
                                                    @endif
                                                </div>
                                                <div class="min-w-0">
                                                    <div class="fw-bold text-dark small text-truncate" title="{{ $item->teacher_name }}">{{ $item->teacher_name }}</div>
                                                    <div class="text-muted" style="font-size: 0.7rem;">معلم</div>
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    {{-- Timing & Duration --}}
                                    <td class="text-center">
                                        <div class="fw-bold text-dark small">{{ $item->date_label }}</div>
                                        @if ($item->started_time_label)
                                            <div class="text-muted" style="font-size: 0.75rem;">
                                                {{ $item->started_time_label }}
                                                @if ($item->ended_time_label)
                                                    ← {{ $item->ended_time_label }}
                                                @endif
                                            </div>
                                        @else
                                            <div class="text-muted" style="font-size: 0.73rem;">لم تبدأ بعد</div>
                                        @endif
                                        @if ($item->duration_minutes > 0)
                                            <span class="badge bg-success-subtle text-success rounded-pill mt-1 px-2">
                                                <i class="fa-solid fa-stopwatch me-1"></i>{{ $item->duration_minutes }} د
                                            </span>
                                        @endif
                                    </td>

                                    {{-- Region & Earnings --}}
                                    <td class="text-center">
                                        <span class="badge bg-light text-dark border rounded-pill px-2 py-1 mb-1">
                                            {{ $item->region_label }}
                                        </span>
                                        <div class="fw-bold small {{ $item->teacher_earnings > 0 ? 'text-success' : 'text-muted' }}">
                                            {{ number_format($item->teacher_earnings, 2) }} ج.م
                                        </div>
                                    </td>

                                    {{-- Status --}}
                                    <td class="text-center">
                                        <span class="badge {{ $item->status_badge_class }} border rounded-pill px-3 py-2 fw-bold d-inline-flex align-items-center gap-1">
                                            @if ($item->status === 'ongoing')
                                                <span class="status-live-pulse"></span>
                                            @endif
                                            <span>{{ $item->status_label }}</span>
                                        </span>
                                    </td>

                                    {{-- Recording & Actions --}}
                                    <td class="text-end">
                                        <div class="d-inline-flex align-items-center justify-content-end gap-1">
                                            <span class="d-inline-flex align-items-center gap-1" data-desktop-rec-wrap="{{ $item->id }}">
                                                @if ($item->recording_url)
                                                    <button type="button" class="btn-play-rec js-open-recording"
                                                        data-session-id="{{ $item->id }}">
                                                        <i class="fa-solid fa-play"></i> تشغيل التسجيل
                                                    </button>
                                                    @canPerm('calls', 'delete')
                                                        <button type="button"
                                                            class="icon-action-btn icon-action-btn-danger js-delete-recording"
                                                            data-session-id="{{ $item->id }}"
                                                            data-delete-url="{{ route('calls.recording.destroy', $item->id, false) }}"
                                                            title="حذف التسجيل"
                                                            aria-label="حذف التسجيل">
                                                            <i class="fa-solid fa-trash-can"></i>
                                                        </button>
                                                    @endcanPerm
                                                @else
                                                    <span class="badge bg-light text-muted border rounded-pill px-2 py-1" style="font-size: 0.72rem;">
                                                        لا يوجد تسجيل
                                                    </span>
                                                @endif
                                            </span>

                                            <button type="button" class="icon-action-btn js-open-details"
                                                data-session-id="{{ $item->id }}" title="عرض التفاصيل">
                                                <i class="fa-solid fa-eye"></i>
                                            </button>

                                            <button type="button" class="icon-action-btn js-copy-channel"
                                                data-channel="{{ $item->channel_name }}" title="نسخ معرف القناة">
                                                <i class="fa-regular fa-copy"></i>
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
                        @php $item = $session->display; @endphp
                        <div class="mobile-call-card">
                            <div class="d-flex justify-content-between align-items-center mb-3 gap-2">
                                <div>
                                    <span class="fw-bold text-dark">#{{ $item->id }}</span>
                                    <span class="text-muted small ms-2">{{ $item->date_label }}</span>
                                </div>
                                <span class="badge {{ $item->status_badge_class }} border rounded-pill px-3 py-1 fw-bold">
                                    {{ $item->status_label }}
                                </span>
                            </div>

                            <div class="d-flex align-items-center justify-content-between gap-2 mb-3 p-2 rounded-3 bg-light">
                                <div class="d-flex align-items-center gap-2 min-w-0">
                                    <div class="party-avatar-box student-theme">
                                        @if ($item->student_photo)
                                            <img src="{{ $item->student_photo }}" alt="{{ $item->student_name }}" class="js-avatar-img">
                                            <span class="party-avatar-initials d-none">{{ $item->student_initials }}</span>
                                        @else
                                            <span class="party-avatar-initials">{{ $item->student_initials }}</span>
                                        @endif
                                    </div>
                                    <div class="min-w-0">
                                        <div class="fw-bold text-dark small text-truncate">{{ $item->student_name }}</div>
                                        <small class="text-muted" style="font-size: 0.68rem;">طالب</small>
                                    </div>
                                </div>

                                <span class="party-connector"><i class="fa-solid fa-arrows-left-right"></i></span>

                                <div class="d-flex align-items-center gap-2 min-w-0">
                                    <div class="party-avatar-box teacher-theme">
                                        @if ($item->teacher_photo)
                                            <img src="{{ $item->teacher_photo }}" alt="{{ $item->teacher_name }}" class="js-avatar-img">
                                            <span class="party-avatar-initials d-none">{{ $item->teacher_initials }}</span>
                                        @else
                                            <span class="party-avatar-initials">{{ $item->teacher_initials }}</span>
                                        @endif
                                    </div>
                                    <div class="min-w-0">
                                        <div class="fw-bold text-dark small text-truncate">{{ $item->teacher_name }}</div>
                                        <small class="text-muted" style="font-size: 0.68rem;">معلم</small>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap gap-2 mb-3">
                                <span class="badge bg-light text-dark border rounded-pill">{{ $item->region_label }}</span>
                                <span class="badge bg-success-subtle text-success rounded-pill">{{ number_format($item->teacher_earnings, 2) }} ج.م</span>
                                <span class="badge bg-info-subtle text-primary rounded-pill">{{ $item->duration_minutes }} دقيقة</span>
                                @if ($item->started_time_label)
                                    <span class="badge bg-light text-muted border rounded-pill">{{ $item->started_time_label }}</span>
                                @endif
                            </div>

                            <div class="d-flex flex-wrap gap-2">
                                <span class="d-inline-flex gap-1 flex-grow-1" data-mobile-rec-wrap="{{ $item->id }}">
                                    @if ($item->recording_url)
                                        <button type="button" class="btn-play-rec flex-grow-1 justify-content-center js-open-recording"
                                            data-session-id="{{ $item->id }}">
                                            <i class="fa-solid fa-play"></i> تشغيل التسجيل
                                        </button>
                                        @canPerm('calls', 'delete')
                                            <button type="button"
                                                class="icon-action-btn icon-action-btn-danger js-delete-recording"
                                                data-session-id="{{ $item->id }}"
                                                data-delete-url="{{ route('calls.recording.destroy', $item->id, false) }}"
                                                title="حذف التسجيل"
                                                aria-label="حذف التسجيل">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        @endcanPerm
                                    @else
                                        <span class="badge bg-light text-muted border rounded-pill px-3 py-2 align-self-center" style="font-size: 0.74rem;">
                                            لا يوجد تسجيل
                                        </span>
                                    @endif
                                </span>
                                <button type="button" class="btn btn-sm btn-outline-success rounded-pill flex-grow-1 fw-bold js-open-details"
                                    data-session-id="{{ $item->id }}">
                                    <i class="fa-solid fa-eye me-1"></i> التفاصيل
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-bold js-copy-channel"
                                    data-channel="{{ $item->channel_name }}">
                                    <i class="fa-regular fa-copy"></i>
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Professional Server-Side Pagination Footer --}}
                <div class="p-3 border-top bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="small text-muted fw-bold">
                        عرض {{ number_format($sessions->firstItem()) }} - {{ number_format($sessions->lastItem()) }}
                        من إجمالي {{ number_format($sessions->total()) }} مكالمة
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

{{-- MODALS STRICTLY OUTSIDE TABLE / CONTENT --}}
@section('modals')
    {{-- 1. Cloud Recording Player Modal --}}
    <div class="modal fade" id="recordingPlayerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
                <div class="exec-modal-header">
                    <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3 shadow-none"
                        data-bs-dismiss="modal" aria-label="Close"></button>
                    <h5 class="fw-bold m-0 mb-1">
                        <i class="fa-solid fa-circle-play me-2"></i> مشغّل التسجيل السحابي
                    </h5>
                    <div class="small text-white text-opacity-90 d-flex flex-wrap gap-3 mt-1" id="recContextMeta"></div>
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

    {{-- 2. Call Details 360° Modal --}}
    <div class="modal fade" id="callDetailsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
                <div class="exec-modal-header">
                    <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3 shadow-none"
                        data-bs-dismiss="modal" aria-label="Close"></button>
                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <h5 class="fw-bold m-0" id="detModalTitle">تفاصيل المكالمة</h5>
                        <span class="badge bg-white text-dark rounded-pill px-3 py-1 fw-bold" id="detStatusBadge"></span>
                    </div>
                    <div class="small text-white text-opacity-75 mt-1" id="detCreatedAt"></div>
                </div>

                <div class="modal-body p-4">
                    <div class="row g-3 mb-4">
                        <div class="col-12 col-md-6">
                            <div class="detail-party-card" id="detStudentCard"></div>
                        </div>
                        <div class="col-12 col-md-6">
                            <div class="detail-party-card" id="detTeacherCard"></div>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-6 col-md-3">
                            <div class="p-3 bg-light rounded-3 border text-center">
                                <small class="text-muted d-block fw-bold mb-1">المدة</small>
                                <span class="fw-bold text-dark" id="detDuration">0 دقيقة</span>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="p-3 bg-light rounded-3 border text-center">
                                <small class="text-muted d-block fw-bold mb-1">المنطقة</small>
                                <span class="fw-bold text-dark" id="detRegion">—</span>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="p-3 bg-light rounded-3 border text-center">
                                <small class="text-muted d-block fw-bold mb-1">أرباح المعلم</small>
                                <span class="fw-bold text-success" id="detEarnings">0.00 ج.م</span>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="p-3 bg-light rounded-3 border text-center">
                                <small class="text-muted d-block fw-bold mb-1">وقت البدء</small>
                                <span class="fw-bold text-dark small" id="detStartedAt">—</span>
                            </div>
                        </div>
                    </div>

                    <div class="p-3 bg-light rounded-3 border d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <small class="text-muted fw-bold d-block">اسم قناة Agora</small>
                            <code class="fw-bold text-dark" id="detChannelName"></code>
                        </div>
                        <button type="button" id="detCopyChannelBtn" class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-bold">
                            <i class="fa-regular fa-copy me-1"></i> نسخ القناة
                        </button>
                    </div>
                </div>

                <div class="modal-footer border-0 bg-white px-4 py-3 d-flex justify-content-between">
                    <button type="button" id="detPlayRecordingBtn" class="btn-play-rec d-none">
                        <i class="fa-solid fa-play"></i> تشغيل التسجيل السحابي
                    </button>
                    <button type="button" class="btn btn-light border rounded-pill px-4 fw-bold ms-auto" data-bs-dismiss="modal">إغلاق</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        (function () {
            const SESSIONS_MAP = @js($sessionsPayload ?? []);
            const HLS_CDN_URL = 'https://cdn.jsdelivr.net/npm/hls.js@1.5.15/dist/hls.min.js';

            let activeHlsInstance = null;
            let activeMediaEl = null;
            let activeDetailsSessionId = null;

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
                        .then(() => showToast('تم النسخ', `تم نسخ معرف القناة: ${channelName}`))
                        .catch(() => showToast('تعذر النسخ', 'يرجى نسخ القناة يدوياً.', true));
                } else {
                    const temp = document.createElement('textarea');
                    temp.value = channelName;
                    document.body.appendChild(temp);
                    temp.select();
                    document.execCommand('copy');
                    temp.remove();
                    showToast('تم النسخ', `تم نسخ معرف القناة: ${channelName}`);
                }
            }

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
                if (stage) {
                    stage.innerHTML = '';
                }
                const fallback = document.getElementById('recordingFallbackAlert');
                if (fallback) {
                    fallback.classList.add('d-none');
                }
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

                document.getElementById('recContextMeta').innerHTML = `
                    <span><i class="fa-solid fa-user-graduate me-1"></i> ${escapeHtml(s.student_name)}</span>
                    <span><i class="fa-solid fa-chalkboard-user me-1"></i> ${escapeHtml(s.teacher_name)}</span>
                    <span><i class="fa-regular fa-calendar me-1"></i> ${escapeHtml(s.date_label)}</span>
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
                            <div class="fw-bold mb-3">${escapeHtml(s.student_name)} ↔ ${escapeHtml(s.teacher_name)}</div>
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
                                        if (data && data.fatal) {
                                            fallback.classList.remove('d-none');
                                        }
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

            function buildPartyCardHtml(roleLabel, name, email, photoUrl, initials, themeClass) {
                const avatar = photoUrl
                    ? `<img src="${escapeHtml(photoUrl)}" alt="${escapeHtml(name)}">`
                    : `<span class="party-avatar-initials">${escapeHtml(initials)}</span>`;

                return `
                    <div class="party-avatar-box ${themeClass}" style="width: 50px; height: 50px;">${avatar}</div>
                    <div class="min-w-0 text-start">
                        <span class="badge bg-white text-muted border rounded-pill mb-1" style="font-size: 0.68rem;">${escapeHtml(roleLabel)}</span>
                        <div class="fw-bold text-dark text-truncate">${escapeHtml(name)}</div>
                        <small class="text-muted d-block text-truncate">${escapeHtml(email || '—')}</small>
                    </div>`;
            }

            function openDetailsModal(sessionId) {
                const s = getSession(sessionId);
                if (!s) return;

                activeDetailsSessionId = s.id;

                document.getElementById('detModalTitle').textContent = `تفاصيل المكالمة #${s.id}`;
                document.getElementById('detStatusBadge').textContent = s.status_label;
                document.getElementById('detCreatedAt').textContent = `تاريخ الإنشاء: ${s.created_at_label}`;

                document.getElementById('detStudentCard').innerHTML = buildPartyCardHtml(
                    'الطالب', s.student_name, s.student_email, s.student_photo, s.student_initials, 'student-theme'
                );
                document.getElementById('detTeacherCard').innerHTML = buildPartyCardHtml(
                    'المعلم', s.teacher_name, s.teacher_email, s.teacher_photo, s.teacher_initials, 'teacher-theme'
                );

                document.getElementById('detDuration').textContent = `${s.duration_minutes} دقيقة`;
                document.getElementById('detRegion').textContent = s.region_label;
                document.getElementById('detEarnings').textContent = `${Number(s.teacher_earnings || 0).toFixed(2)} ج.م`;
                document.getElementById('detStartedAt').textContent = s.started_at_label || 'لم تبدأ';
                document.getElementById('detChannelName').textContent = s.channel_name;

                const copyBtn = document.getElementById('detCopyChannelBtn');
                copyBtn.dataset.channel = s.channel_name;

                const playBtn = document.getElementById('detPlayRecordingBtn');
                if (s.recording_url) {
                    playBtn.classList.remove('d-none');
                } else {
                    playBtn.classList.add('d-none');
                }

                bootstrap.Modal.getOrCreateInstance(document.getElementById('callDetailsModal')).show();
            }

            document.addEventListener('DOMContentLoaded', () => {
                // Auto-dismiss flash toasts
                setTimeout(() => {
                    document.querySelectorAll('.custom-toast').forEach(toast => {
                        toast.style.animation = 'slideOutRight 0.4s ease forwards';
                        setTimeout(() => toast.remove(), 400);
                    });
                }, 5000);

                // Graceful avatar image error fallback to initials
                document.querySelectorAll('.js-avatar-img').forEach(img => {
                    img.addEventListener('error', () => {
                        img.classList.add('d-none');
                        const initialsEl = img.nextElementSibling;
                        if (initialsEl) initialsEl.classList.remove('d-none');
                    });
                });

                // Status pills submit form server-side
                document.querySelectorAll('.js-status-pill').forEach(btn => {
                    btn.addEventListener('click', () => {
                        document.getElementById('statusFilterInput').value = btn.dataset.status || 'all';
                        document.getElementById('callsFilterForm').submit();
                    });
                });

                document.querySelectorAll('.js-auto-submit').forEach(el => {
                    el.addEventListener('change', () => document.getElementById('callsFilterForm').submit());
                });

                // Modals & copy triggers
                document.querySelectorAll('.js-open-recording').forEach(btn => {
                    btn.addEventListener('click', () => openRecordingModal(btn.dataset.sessionId));
                });

                // Delete recording with SweetAlert2 RTL confirmation & instant AJAX row update
                document.querySelectorAll('.js-delete-recording').forEach(btn => {
                    btn.addEventListener('click', async () => {
                        const sessionId = btn.dataset.sessionId;
                        const deleteUrl = btn.dataset.deleteUrl;
                        if (!sessionId || !deleteUrl) return;

                        const confirmResult = await Swal.fire({
                            icon: 'warning',
                            title: 'حذف تسجيل المكالمة؟',
                            text: 'سيتم حذف ملف التسجيل نهائياً من السيرفر، مع الاحتفاظ ببيانات المكالمة والأرباح. لا يمكن التراجع عن هذا الإجراء.',
                            showCancelButton: true,
                            confirmButtonColor: '#dc2626',
                            cancelButtonColor: '#64748b',
                            confirmButtonText: 'نعم، احذف التسجيل',
                            cancelButtonText: 'إلغاء',
                            reverseButtons: true,
                        });

                        if (!confirmResult.isConfirmed) return;

                        btn.disabled = true;
                        const originalHtml = btn.innerHTML;
                        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';

                        try {
                            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @json(csrf_token());
                            const response = await fetch(deleteUrl, {
                                method: 'DELETE',
                                credentials: 'same-origin',
                                headers: {
                                    'Accept': 'application/json',
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'X-CSRF-TOKEN': csrfToken,
                                },
                            });

                            const payload = await response.json().catch(() => ({}));

                            if (!response.ok || !payload.status) {
                                btn.disabled = false;
                                btn.innerHTML = originalHtml;

                                let errTitle = 'تعذر حذف التسجيل';
                                let errText = payload.message || 'حدث خطأ أثناء حذف تسجيل المكالمة.';

                                if (response.status === 401) {
                                    errTitle = 'انتهت جلسة الدخول';
                                    errText = payload.message || 'انتهت جلسة تسجيل الدخول. يرجى إعادة تسجيل الدخول ثم المحاولة مرة أخرى.';
                                } else if (response.status === 403) {
                                    errTitle = 'غير مصرح';
                                    errText = payload.message || 'عذراً، لا تملك صلاحية حذف تسجيلات المكالمات.';
                                } else if (response.status === 419) {
                                    errTitle = 'انتهت صلاحية الصفحة';
                                    errText = 'انتهت صلاحية رمز الأمان (CSRF). يرجى تحديث الصفحة ثم المحاولة مرة أخرى.';
                                }

                                Swal.fire({
                                    icon: 'error',
                                    title: errTitle,
                                    text: errText,
                                    confirmButtonColor: '#1a4d2e',
                                    confirmButtonText: 'حسناً',
                                });
                                return;
                            }

                            const s = getSession(sessionId);
                            if (s) {
                                s.recording_url = null;
                                s.recording_type = null;
                            }

                            const noRecBadgeDesktop = '<span class="badge bg-light text-muted border rounded-pill px-2 py-1" style="font-size: 0.72rem;">لا يوجد تسجيل</span>';
                            const noRecBadgeMobile = '<span class="badge bg-light text-muted border rounded-pill px-3 py-2 align-self-center" style="font-size: 0.74rem;">لا يوجد تسجيل</span>';

                            document.querySelectorAll(`[data-desktop-rec-wrap="${sessionId}"]`).forEach(el => {
                                el.innerHTML = noRecBadgeDesktop;
                            });
                            document.querySelectorAll(`[data-mobile-rec-wrap="${sessionId}"]`).forEach(el => {
                                el.innerHTML = noRecBadgeMobile;
                            });

                            const kpiCountEl = document.getElementById('kpiRecordedCallsCount');
                            if (kpiCountEl && payload.data && typeof payload.data.recorded_calls_count === 'number') {
                                kpiCountEl.textContent = Number(payload.data.recorded_calls_count).toLocaleString();
                            }

                            showToast('تم بنجاح', payload.message || 'تم حذف تسجيل المكالمة بنجاح مع الاحتفاظ بسجل المكالمة.');
                        } catch (err) {
                            btn.disabled = false;
                            btn.innerHTML = originalHtml;
                            showToast('خطأ في الاتصال', 'تعذر الاتصال بالسيرفر أثناء حذف التسجيل.', true);
                        }
                    });
                });

                document.querySelectorAll('.js-open-details').forEach(btn => {
                    btn.addEventListener('click', () => openDetailsModal(btn.dataset.sessionId));
                });

                document.querySelectorAll('.js-copy-channel').forEach(btn => {
                    btn.addEventListener('click', () => copyChannel(btn.dataset.channel));
                });

                document.getElementById('detCopyChannelBtn').addEventListener('click', function () {
                    copyChannel(this.dataset.channel);
                });

                document.getElementById('detPlayRecordingBtn').addEventListener('click', () => {
                    if (!activeDetailsSessionId) return;
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('callDetailsModal')).hide();
                    openRecordingModal(activeDetailsSessionId);
                });

                // Always stop & reset playback when recording modal closes
                document.getElementById('recordingPlayerModal').addEventListener('hidden.bs.modal', cleanupRecordingPlayer);
            });
        })();
    </script>
@endsection
