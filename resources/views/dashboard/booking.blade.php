@extends('dashboard.layouts.master')

@section('styles')
    <style>
        :root {
            --bk-primary: #0d9488;
            --bk-dark: #1a4d2e;
            --bk-soft: #f0fdfa;
            --bk-border: #e2e8f0;
            --bk-muted: #64748b;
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
            width: 40px;
            height: 40px;
            border-radius: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.05rem;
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
            border: 1px solid var(--bk-border);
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
            border-color: var(--bk-primary);
            color: var(--bk-primary);
            background: var(--bk-soft);
        }

        .status-pill-btn.active {
            background: linear-gradient(135deg, var(--bk-dark), var(--bk-primary));
            color: #ffffff;
            border-color: transparent;
            box-shadow: 0 4px 10px rgba(13, 148, 136, 0.22);
        }

        .status-pill-count {
            background: rgba(15, 23, 42, 0.08);
            color: inherit;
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
            border-color: var(--bk-primary);
            box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.12);
        }

        /* --- Desktop Table --- */
        .table-card {
            border-radius: 18px;
            overflow: hidden;
            border: 1px solid var(--bk-border);
            box-shadow: 0 8px 22px -6px rgba(15, 23, 42, 0.05);
            background: #ffffff;
        }

        .bookings-table {
            width: 100%;
            margin-bottom: 0;
        }

        .bookings-table th {
            padding: 15px 16px;
            font-size: 0.8rem;
            font-weight: 800;
            color: #475569;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            white-space: nowrap;
        }

        .bookings-table td {
            padding: 15px 16px;
            vertical-align: middle;
            border-bottom: 1px solid #f1f5f9;
        }

        .bookings-table tbody tr:hover td {
            background-color: #f8fafc;
        }

        .channel-code {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            background: #f1f5f9;
            color: #334155;
            padding: 2px 8px;
            border-radius: 7px;
            font-size: 0.7rem;
            font-weight: 700;
            border: 1px dashed #cbd5e1;
            max-width: 170px;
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
            font-weight: 800;
            font-size: 0.98rem;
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

        .parties-connector {
            display: flex;
            flex-direction: column;
            align-items: center;
            color: #0d9488;
            opacity: 0.7;
        }

        .parties-connector .line {
            width: 24px;
            height: 2px;
            margin-top: 2px;
            background: repeating-linear-gradient(to right, #94a3b8 0, #94a3b8 4px, transparent 4px, transparent 7px);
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

        .icon-action-btn:hover {
            background: var(--bk-soft);
            border-color: var(--bk-primary);
            color: var(--bk-primary);
            transform: translateY(-1px);
        }

        /* --- Mobile Cards --- */
        .mobile-booking-card {
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid var(--bk-border);
            padding: 16px;
            margin-bottom: 14px;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
        }

        /* --- Modals & Recording Player --- */
        .exec-modal-header {
            background: linear-gradient(135deg, #1a4d2e 0%, #0d9488 75%, #14b8a6 100%);
            color: #ffffff;
            padding: 20px 24px;
            border-radius: 20px 20px 0 0;
            position: relative;
        }

        .detail-stat-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 13px;
            padding: 12px 14px;
            height: 100%;
        }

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

        @media (max-width: 768px) {
            .fixed-alert-container { right: 10px; left: 10px; top: 10px; width: auto; max-width: none; }
        }
    </style>
@endsection

@section('title')
    <h5 class="m-0 fw-bold fs-5 text-dark">سجل المواعيد المحجوزة</h5>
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

        $statusCounts = $stats['status_counts'] ?? [];
        $statusTabs = [
            ['key' => 'all', 'label' => 'الكل', 'count' => $stats['total_bookings'], 'pulse' => false],
            ['key' => 'ongoing', 'label' => 'جارية الآن', 'count' => $statusCounts['ongoing'] ?? 0, 'pulse' => true],
            ['key' => 'scheduled', 'label' => 'بانتظار الموعد', 'count' => $statusCounts['scheduled'] ?? 0, 'pulse' => false],
            ['key' => 'completed', 'label' => 'مكتملة', 'count' => $statusCounts['completed'] ?? 0, 'pulse' => false],
            ['key' => 'cancelled', 'label' => 'ملغاة', 'count' => $statusCounts['cancelled'] ?? 0, 'pulse' => false],
            ['key' => 'missed', 'label' => 'فائتة', 'count' => $statusCounts['missed'] ?? 0, 'pulse' => false],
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
                        <li class="breadcrumb-item small active text-success fw-bold">الجلسات والمواعيد المحجوزة</li>
                    </ol>
                </nav>
                <h4 class="fw-bold text-dark m-0">سجل المواعيد المحجوزة والتسجيلات</h4>
                <p class="text-muted small mt-1 mb-0">
                    متابعة حجوزات المواعيد المسبقة بين الطلاب والمعلمين، الأرباح، الدقائق الفعلية، والتسجيلات السحابية.
                </p>
            </div>
        </div>

        {{-- 1. Executive 6-Card KPI Widgets Grid --}}
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-4 col-xl-2">
                <div class="kpi-card d-flex flex-column justify-content-between gap-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted fw-bold">إجمالي الحجوزات</small>
                        <span class="kpi-icon" style="background: #f0fdfa; color: #0d9488;">
                            <i class="fa-regular fa-calendar-check"></i>
                        </span>
                    </div>
                    <h4 class="m-0 fw-bold text-dark">{{ number_format($stats['total_bookings']) }}</h4>
                </div>
            </div>

            <div class="col-6 col-md-4 col-xl-2">
                <div class="kpi-card d-flex flex-column justify-content-between gap-2 {{ $stats['ongoing_bookings'] > 0 ? 'border-danger border-opacity-25' : '' }}">
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted fw-bold">حصص جارية الآن</small>
                        <span class="kpi-icon" style="background: #fef2f2; color: #dc2626;">
                            <i class="fa-solid fa-tower-broadcast"></i>
                        </span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <h4 class="m-0 fw-bold text-danger">{{ number_format($stats['ongoing_bookings']) }}</h4>
                        @if ($stats['ongoing_bookings'] > 0)
                            <span class="status-live-pulse"></span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-4 col-xl-2">
                <div class="kpi-card d-flex flex-column justify-content-between gap-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted fw-bold">بانتظار الموعد</small>
                        <span class="kpi-icon" style="background: #eff6ff; color: #2563eb;">
                            <i class="fa-regular fa-clock"></i>
                        </span>
                    </div>
                    <h4 class="m-0 fw-bold text-dark">{{ number_format($stats['scheduled_bookings']) }}</h4>
                </div>
            </div>

            <div class="col-6 col-md-4 col-xl-2">
                <div class="kpi-card d-flex flex-column justify-content-between gap-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted fw-bold">الحصص المكتملة</small>
                        <span class="kpi-icon" style="background: #f0fdf4; color: #16a34a;">
                            <i class="fa-solid fa-check-double"></i>
                        </span>
                    </div>
                    <div>
                        <h4 class="m-0 fw-bold text-dark">{{ number_format($stats['completed_bookings']) }}</h4>
                        <small class="text-success fw-bold" style="font-size: 0.72rem;">
                            {{ number_format($stats['total_actual_minutes']) }} دقيقة فعلية
                        </small>
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-4 col-xl-2">
                <div class="kpi-card d-flex flex-column justify-content-between gap-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted fw-bold">التسجيلات السحابية</small>
                        <span class="kpi-icon" style="background: #faf5ff; color: #7c3aed;">
                            <i class="fa-solid fa-clapperboard"></i>
                        </span>
                    </div>
                    <h4 class="m-0 fw-bold text-dark">{{ number_format($stats['recorded_bookings']) }}</h4>
                </div>
            </div>

            <div class="col-6 col-md-4 col-xl-2">
                <div class="kpi-card d-flex flex-column justify-content-between gap-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted fw-bold">أرباح المعلمين (حجوزات)</small>
                        <span class="kpi-icon" style="background: #fef3c7; color: #d97706;">
                            <i class="fa-solid fa-coins"></i>
                        </span>
                    </div>
                    <div class="d-flex align-items-baseline gap-1 flex-wrap">
                        <h4 class="m-0 fw-bold text-dark">{{ number_format($stats['total_teacher_earnings'], 2) }}</h4>
                        <small class="text-muted fw-bold">ج.م</small>
                    </div>
                </div>
            </div>
        </div>

        {{-- 2. Server-Side Filter & Search Bar --}}
        <form action="{{ route('admin.bookings.index') }}" method="GET" id="bookingsFilterForm" class="filter-panel">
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
                        placeholder="طالب، معلم، قناة، أو #رقم الحجز..." value="{{ request('search') }}">
                </div>

                <div class="col-6 col-md-3 col-xl-2">
                    <label class="form-label small fw-bold text-muted mb-1" for="recordingFilter">التسجيل</label>
                    <select name="recording" id="recordingFilter" class="form-select filter-input js-auto-submit">
                        <option value="all" {{ $currentRecording === 'all' ? 'selected' : '' }}>الكل</option>
                        <option value="has_recording" {{ $currentRecording === 'has_recording' ? 'selected' : '' }}>مع تسجيل</option>
                        <option value="no_recording" {{ $currentRecording === 'no_recording' ? 'selected' : '' }}>بدون تسجيل</option>
                    </select>
                </div>

                <div class="col-6 col-md-3 col-xl-2">
                    <label class="form-label small fw-bold text-muted mb-1" for="regionFilter">المنطقة</label>
                    <select name="region" id="regionFilter" class="form-select filter-input js-auto-submit">
                        <option value="all" {{ $currentRegion === 'all' ? 'selected' : '' }}>الكل</option>
                        <option value="egypt" {{ $currentRegion === 'egypt' ? 'selected' : '' }}>مصري</option>
                        <option value="arab" {{ $currentRegion === 'arab' ? 'selected' : '' }}>عربي</option>
                        <option value="foreign" {{ $currentRegion === 'foreign' ? 'selected' : '' }}>أجنبي</option>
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
                        <a href="{{ route('admin.bookings.index') }}" class="btn btn-outline-secondary rounded-pill px-3 fw-bold">
                            <i class="fa-solid fa-rotate-left me-1"></i> إعادة ضبط
                        </a>
                    @endif
                </div>
            </div>
        </form>

        {{-- 3. Dual Responsive Layout (Desktop Table + Mobile Cards) + Pagination --}}
        <div class="table-card mb-5">
            @if ($bookings->isEmpty())
                <div class="text-center py-5 px-3 text-muted">
                    <i class="fa-regular fa-calendar-xmark fs-1 opacity-25 mb-3 d-block"></i>
                    <h6 class="fw-bold text-dark">لا توجد مواعيد محجوزة تطابق الفلاتر الحالية</h6>
                    <p class="small mb-3">جرب تعديل شروط البحث أو إعادة ضبط الفلاتر لعرض جميع السجلات.</p>
                    @if ($hasActiveFilters)
                        <a href="{{ route('admin.bookings.index') }}" class="btn btn-outline-success btn-sm rounded-pill px-4 fw-bold">
                            عرض جميع الحجوزات
                        </a>
                    @endif
                </div>
            @else
                {{-- Desktop Table (d-none d-lg-block) --}}
                <div class="d-none d-lg-block table-responsive">
                    <table class="table bookings-table align-middle">
                        <thead>
                            <tr>
                                <th class="text-start">رقم الحجز والدقائق</th>
                                <th class="text-center">أطراف الحجز (بالصور الحقيقية)</th>
                                <th class="text-center">تاريخ ووقت الموعد</th>
                                <th class="text-center">المنطقة والأرباح</th>
                                <th class="text-center">الحالة</th>
                                <th class="text-end">التسجيل والإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($bookings as $booking)
                                @php $item = $booking->display; @endphp
                                <tr>
                                    {{-- Booking ID, Minutes & Channel --}}
                                    <td class="text-start">
                                        <div class="fw-bold text-dark mb-1">#{{ $item->id }}</div>
                                        <div class="d-flex flex-wrap gap-1 mb-1">
                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill" style="font-size: 0.7rem;" title="الدقائق المخصومة">
                                                <i class="fa-solid fa-hourglass-half me-1"></i> خصم: {{ $item->deducted_minutes }} د
                                            </span>
                                            @if ($item->status === 'completed' || $item->actual_duration > 0)
                                                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill" style="font-size: 0.7rem;" title="المدة الفعلية">
                                                    <i class="fa-solid fa-stopwatch me-1"></i> فعلي: {{ $item->actual_duration }} د
                                                </span>
                                            @endif
                                        </div>
                                        @if ($item->channel_name)
                                            <span class="channel-code" title="{{ $item->channel_name }}">{{ $item->channel_name }}</span>
                                        @endif
                                    </td>

                                    {{-- Student <-> Teacher with Real Photos --}}
                                    <td class="text-center">
                                        <div class="d-flex align-items-center justify-content-center gap-2">
                                            <div class="d-flex align-items-center gap-2 text-start" style="min-width: 145px; max-width: 170px;">
                                                <div class="party-avatar-box student-theme">
                                                    @if ($item->student_photo)
                                                        <img src="{{ $item->student_photo }}" alt="{{ $item->student_name }}" class="js-avatar-img">
                                                        <span class="d-none">{{ $item->student_initials }}</span>
                                                    @else
                                                        <span>{{ $item->student_initials }}</span>
                                                    @endif
                                                </div>
                                                <div class="min-w-0">
                                                    <div class="fw-bold text-dark small text-truncate" title="{{ $item->student_name }}">
                                                        {{ $item->student_name }}
                                                    </div>
                                                    <small class="text-muted d-block" style="font-size: 0.68rem;">طالب</small>
                                                </div>
                                            </div>

                                            <div class="parties-connector">
                                                <i class="fa-regular fa-calendar-check" style="font-size: 0.85rem;"></i>
                                                <div class="line"></div>
                                            </div>

                                            <div class="d-flex align-items-center gap-2 text-start" style="min-width: 145px; max-width: 170px;">
                                                <div class="party-avatar-box teacher-theme">
                                                    @if ($item->teacher_photo)
                                                        <img src="{{ $item->teacher_photo }}" alt="{{ $item->teacher_name }}" class="js-avatar-img">
                                                        <span class="d-none">{{ $item->teacher_initials }}</span>
                                                    @else
                                                        <span>{{ $item->teacher_initials }}</span>
                                                    @endif
                                                </div>
                                                <div class="min-w-0">
                                                    <div class="fw-bold text-dark small text-truncate" title="{{ $item->teacher_name }}">
                                                        {{ $item->teacher_name }}
                                                    </div>
                                                    <small class="text-success d-block" style="font-size: 0.68rem;">معلم</small>
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    {{-- Slot Schedule --}}
                                    <td class="text-center">
                                        @if (! $item->slot_missing && $item->slot_date)
                                            <div class="fw-bold text-dark small">{{ $item->slot_date }}</div>
                                            <div class="text-muted" style="font-size: 0.74rem;">
                                                {{ $item->slot_start_time }}
                                                @if ($item->slot_end_time)
                                                    ← {{ $item->slot_end_time }}
                                                @endif
                                            </div>
                                        @else
                                            <span class="badge bg-light text-muted border rounded-pill px-2 py-1" style="font-size: 0.72rem;">
                                                <i class="fa-solid fa-triangle-exclamation me-1"></i> الموعد محذوف
                                            </span>
                                        @endif
                                    </td>

                                    {{-- Region & Earnings --}}
                                    <td class="text-center">
                                        <span class="badge bg-light text-dark border rounded-pill px-2 py-1 mb-1" style="font-size: 0.72rem;">
                                            {{ $item->region_label }}
                                        </span>
                                        <div class="fw-bold text-success small">
                                            {{ number_format($item->teacher_earnings, 2) }} <small class="text-muted">ج.م</small>
                                        </div>
                                    </td>

                                    {{-- All 5 Statuses --}}
                                    <td class="text-center">
                                        <span class="badge border rounded-pill px-3 py-2 fw-bold d-inline-flex align-items-center gap-1 {{ $item->status_badge_class }}">
                                            @if ($item->status === 'ongoing')
                                                <span class="status-live-pulse"></span>
                                            @elseif ($item->status === 'scheduled')
                                                <i class="fa-regular fa-clock"></i>
                                            @elseif ($item->status === 'completed')
                                                <i class="fa-solid fa-check-double"></i>
                                            @elseif ($item->status === 'cancelled')
                                                <i class="fa-solid fa-ban"></i>
                                            @elseif ($item->status === 'missed')
                                                <i class="fa-regular fa-calendar-xmark"></i>
                                            @endif
                                            <span>{{ $item->status_label }}</span>
                                        </span>
                                    </td>

                                    {{-- Recording & Actions --}}
                                    <td class="text-end">
                                        <div class="d-inline-flex align-items-center gap-1">
                                            @if ($item->recording_url)
                                                <button type="button" class="btn-play-rec js-open-recording"
                                                    data-booking-id="{{ $item->id }}" title="تشغيل التسجيل السحابي">
                                                    <i class="fa-solid fa-play"></i> تشغيل
                                                </button>
                                            @endif

                                            <button type="button" class="icon-action-btn js-open-details"
                                                data-booking-id="{{ $item->id }}" title="عرض التفاصيل">
                                                <i class="fa-regular fa-eye"></i>
                                            </button>

                                            @if ($item->channel_name)
                                                <button type="button" class="icon-action-btn js-copy-channel"
                                                    data-channel="{{ $item->channel_name }}" title="نسخ القناة">
                                                    <i class="fa-regular fa-copy"></i>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Responsive Stacked Cards (d-block d-lg-none) --}}
                <div class="d-block d-lg-none p-3 bg-light bg-opacity-50">
                    @foreach ($bookings as $booking)
                        @php $item = $booking->display; @endphp
                        <div class="mobile-booking-card">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div>
                                    <div class="fw-bold text-dark">#{{ $item->id }}</div>
                                    <div class="d-flex flex-wrap gap-1 mt-1">
                                        <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill" style="font-size: 0.7rem;">
                                            خصم: {{ $item->deducted_minutes }} د
                                        </span>
                                        @if ($item->status === 'completed' || $item->actual_duration > 0)
                                            <span class="badge bg-success-subtle text-success rounded-pill" style="font-size: 0.7rem;">
                                                فعلي: {{ $item->actual_duration }} د
                                            </span>
                                        @endif
                                    </div>
                                </div>
                                <span class="badge border rounded-pill px-2 py-1 fw-bold d-inline-flex align-items-center gap-1 {{ $item->status_badge_class }}">
                                    @if ($item->status === 'ongoing')
                                        <span class="status-live-pulse"></span>
                                    @endif
                                    <span>{{ $item->status_label }}</span>
                                </span>
                            </div>

                            <div class="d-flex align-items-center justify-content-between gap-2 p-2 rounded-3 bg-light mb-2">
                                <div class="d-flex align-items-center gap-2 min-w-0">
                                    <div class="party-avatar-box student-theme">
                                        @if ($item->student_photo)
                                            <img src="{{ $item->student_photo }}" alt="{{ $item->student_name }}" class="js-avatar-img">
                                            <span class="d-none">{{ $item->student_initials }}</span>
                                        @else
                                            <span>{{ $item->student_initials }}</span>
                                        @endif
                                    </div>
                                    <div class="min-w-0">
                                        <div class="fw-bold text-dark small text-truncate">{{ $item->student_name }}</div>
                                        <small class="text-muted" style="font-size: 0.68rem;">طالب</small>
                                    </div>
                                </div>

                                <i class="fa-solid fa-arrow-left text-muted small"></i>

                                <div class="d-flex align-items-center gap-2 min-w-0">
                                    <div class="party-avatar-box teacher-theme">
                                        @if ($item->teacher_photo)
                                            <img src="{{ $item->teacher_photo }}" alt="{{ $item->teacher_name }}" class="js-avatar-img">
                                            <span class="d-none">{{ $item->teacher_initials }}</span>
                                        @else
                                            <span>{{ $item->teacher_initials }}</span>
                                        @endif
                                    </div>
                                    <div class="min-w-0">
                                        <div class="fw-bold text-dark small text-truncate">{{ $item->teacher_name }}</div>
                                        <small class="text-success" style="font-size: 0.68rem;">معلم</small>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small mb-3 px-1">
                                <span class="text-muted fw-bold">
                                    <i class="fa-regular fa-calendar me-1 text-success"></i>
                                    @if (! $item->slot_missing && $item->slot_date)
                                        {{ $item->slot_date }} &bull; {{ $item->slot_start_time }}
                                    @else
                                        الموعد محذوف
                                    @endif
                                </span>
                                <div class="d-flex gap-1 align-items-center">
                                    <span class="badge bg-light text-dark border rounded-pill">{{ $item->region_label }}</span>
                                    <span class="badge bg-success-subtle text-success rounded-pill">
                                        {{ number_format($item->teacher_earnings, 2) }} ج.م
                                    </span>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap gap-2">
                                @if ($item->recording_url)
                                    <button type="button" class="btn-play-rec flex-grow-1 justify-content-center js-open-recording"
                                        data-booking-id="{{ $item->id }}">
                                        <i class="fa-solid fa-play"></i> تشغيل التسجيل
                                    </button>
                                @endif
                                <button type="button" class="btn btn-sm btn-outline-success rounded-pill flex-grow-1 fw-bold js-open-details"
                                    data-booking-id="{{ $item->id }}">
                                    <i class="fa-regular fa-eye me-1"></i> عرض التفاصيل
                                </button>
                                @if ($item->channel_name)
                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-bold js-copy-channel"
                                        data-channel="{{ $item->channel_name }}">
                                        <i class="fa-regular fa-copy"></i>
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Professional Pagination Footer --}}
                <div class="p-3 border-top bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="small text-muted fw-bold">
                        عرض {{ number_format($bookings->firstItem()) }} - {{ number_format($bookings->lastItem()) }}
                        من إجمالي {{ number_format($bookings->total()) }} حجز
                        <span class="badge bg-light text-dark border rounded-pill ms-2">{{ $perPage }} / صفحة</span>
                    </div>
                    <div class="laravel-pagination">
                        {{ $bookings->links('pagination::bootstrap-5') }}
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection

{{-- REUSABLE MODALS STRICTLY OUTSIDE TABLE / LOOPS --}}
@section('modals')
    {{-- 1. 360° Booking Details Modal --}}
    <div class="modal fade" id="bookingDetailsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
                <div class="exec-modal-header">
                    <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3 shadow-none"
                        data-bs-dismiss="modal" aria-label="Close"></button>
                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <h5 class="fw-bold m-0"><i class="fa-regular fa-calendar-check me-2"></i> تفاصيل الحجز <span id="detBookingId">#</span></h5>
                        <span class="badge rounded-pill bg-white text-dark px-3 py-1 fw-bold" id="detStatusBadge"></span>
                    </div>
                    <div class="small text-white text-opacity-90 mt-1" id="detCreatedAt"></div>
                </div>

                <div class="modal-body p-4">
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-6">
                            <div class="detail-stat-box d-flex align-items-center gap-3">
                                <div class="party-avatar-box student-theme" id="detStudentAvatar"></div>
                                <div class="min-w-0">
                                    <small class="text-muted fw-bold d-block">الطالب</small>
                                    <div class="fw-bold text-dark text-truncate" id="detStudentName"></div>
                                    <small class="text-muted d-block text-truncate" id="detStudentEmail"></small>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-md-6">
                            <div class="detail-stat-box d-flex align-items-center gap-3">
                                <div class="party-avatar-box teacher-theme" id="detTeacherAvatar"></div>
                                <div class="min-w-0">
                                    <small class="text-success fw-bold d-block">المعلم</small>
                                    <div class="fw-bold text-dark text-truncate" id="detTeacherName"></div>
                                    <small class="text-muted d-block text-truncate" id="detTeacherEmail"></small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-6 col-md-3">
                            <div class="detail-stat-box">
                                <small class="text-muted fw-bold d-block mb-1">الدقائق المخصومة</small>
                                <div class="fw-bold text-dark" id="detDeductedMinutes">0 دقيقة</div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="detail-stat-box">
                                <small class="text-muted fw-bold d-block mb-1">المدة الفعلية</small>
                                <div class="fw-bold text-success" id="detActualDuration">0 دقيقة</div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="detail-stat-box">
                                <small class="text-muted fw-bold d-block mb-1">المنطقة</small>
                                <div class="fw-bold text-dark" id="detRegion">غير محدد</div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="detail-stat-box">
                                <small class="text-muted fw-bold d-block mb-1">أرباح المعلم</small>
                                <div class="fw-bold text-success" id="detEarnings">0.00 ج.م</div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-4">
                            <div class="detail-stat-box">
                                <small class="text-muted fw-bold d-block mb-1">موعد الحصة المجدول</small>
                                <div class="fw-bold text-dark small" id="detSlotSchedule">—</div>
                            </div>
                        </div>
                        <div class="col-6 col-md-4">
                            <div class="detail-stat-box">
                                <small class="text-muted fw-bold d-block mb-1">بدء الحصة الفعلي</small>
                                <div class="fw-bold text-dark small" id="detStartedAt">—</div>
                            </div>
                        </div>
                        <div class="col-6 col-md-4">
                            <div class="detail-stat-box">
                                <small class="text-muted fw-bold d-block mb-1">انتهاء الحصة الفعلي</small>
                                <div class="fw-bold text-dark small" id="detEndedAt">—</div>
                            </div>
                        </div>
                    </div>

                    <div class="detail-stat-box d-flex justify-content-between align-items-center flex-wrap gap-2 d-none" id="detChannelWrap">
                        <div>
                            <small class="text-muted fw-bold d-block mb-1">قناة Agora</small>
                            <span class="channel-code" id="detChannelName" style="max-width: 100%;"></span>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-bold" id="detCopyChannelBtn">
                            <i class="fa-regular fa-copy me-1"></i> نسخ القناة
                        </button>
                    </div>
                </div>

                <div class="modal-footer border-0 bg-light px-4 py-3 d-flex justify-content-between flex-wrap gap-2">
                    <button type="button" class="btn-play-rec d-none" id="detLaunchRecordingBtn">
                        <i class="fa-solid fa-play"></i> تشغيل التسجيل السحابي
                    </button>
                    <button type="button" class="btn btn-light border rounded-pill px-4 fw-bold ms-auto" data-bs-dismiss="modal">إغلاق</button>
                </div>
            </div>
        </div>
    </div>

    {{-- 2. Reusable Cloud Recording Player Modal --}}
    <div class="modal fade" id="recordingPlayerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
                <div class="exec-modal-header">
                    <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3 shadow-none"
                        data-bs-dismiss="modal" aria-label="Close"></button>
                    <h5 class="fw-bold m-0 mb-1">
                        <i class="fa-solid fa-circle-play me-2"></i> مشغّل التسجيل السحابي للحجز
                    </h5>
                    <div class="small text-white text-opacity-90 d-flex flex-wrap gap-3 mt-1" id="recBookingMeta"></div>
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
    <script>
        (function () {
            const BOOKINGS_MAP = @js($bookingsPayload ?? []);
            const HLS_CDN_URL = 'https://cdn.jsdelivr.net/npm/hls.js@1.5.15/dist/hls.min.js';

            let activeHlsInstance = null;
            let activeMediaEl = null;
            let activeDetailsBookingId = null;

            function escapeHtml(value) {
                return String(value ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            }

            function getBooking(id) {
                return BOOKINGS_MAP[String(id)] || BOOKINGS_MAP[Number(id)] || null;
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

            function attachAvatarFallback(root) {
                root.querySelectorAll('.js-avatar-img').forEach(img => {
                    img.addEventListener('error', () => {
                        img.classList.add('d-none');
                        const initSpan = img.nextElementSibling;
                        if (initSpan) initSpan.classList.remove('d-none');
                    });
                });
            }

            function renderAvatarContent(container, photoUrl, name, initials) {
                if (!container) return;
                if (photoUrl) {
                    container.innerHTML = `<img src="${escapeHtml(photoUrl)}" alt="${escapeHtml(name)}" class="js-avatar-img"><span class="d-none">${escapeHtml(initials)}</span>`;
                    attachAvatarFallback(container);
                } else {
                    container.innerHTML = `<span>${escapeHtml(initials)}</span>`;
                }
            }

            // --- Booking Details Modal ---
            function openDetailsModal(bookingId) {
                const b = getBooking(bookingId);
                if (!b) return;

                activeDetailsBookingId = b.id;

                document.getElementById('detBookingId').textContent = `#${b.id}`;
                document.getElementById('detStatusBadge').textContent = b.status_label;
                document.getElementById('detCreatedAt').textContent = `تاريخ إنشاء الحجز: ${b.created_at_label}`;

                renderAvatarContent(document.getElementById('detStudentAvatar'), b.student_photo, b.student_name, b.student_initials);
                document.getElementById('detStudentName').textContent = b.student_name;
                document.getElementById('detStudentEmail').textContent = b.student_email || '—';

                renderAvatarContent(document.getElementById('detTeacherAvatar'), b.teacher_photo, b.teacher_name, b.teacher_initials);
                document.getElementById('detTeacherName').textContent = b.teacher_name;
                document.getElementById('detTeacherEmail').textContent = b.teacher_email || '—';

                document.getElementById('detDeductedMinutes').textContent = `${b.deducted_minutes} دقيقة`;
                document.getElementById('detActualDuration').textContent = `${b.actual_duration} دقيقة`;
                document.getElementById('detRegion').textContent = b.region_label;
                document.getElementById('detEarnings').textContent = `${Number(b.teacher_earnings || 0).toFixed(2)} ج.م`;

                const scheduleEl = document.getElementById('detSlotSchedule');
                if (!b.slot_missing && b.slot_date) {
                    const timePart = b.slot_end_time ? `${b.slot_start_time} ← ${b.slot_end_time}` : (b.slot_start_time || '');
                    scheduleEl.textContent = `${b.slot_date}${timePart ? ' • ' + timePart : ''}`;
                } else {
                    scheduleEl.textContent = 'الموعد محذوف';
                }

                document.getElementById('detStartedAt').textContent = b.started_at_label || 'لم تبدأ بعد';
                document.getElementById('detEndedAt').textContent = b.ended_at_label || '—';

                const channelWrap = document.getElementById('detChannelWrap');
                const copyBtn = document.getElementById('detCopyChannelBtn');
                if (b.channel_name) {
                    channelWrap.classList.remove('d-none');
                    document.getElementById('detChannelName').textContent = b.channel_name;
                    copyBtn.dataset.channel = b.channel_name;
                } else {
                    channelWrap.classList.add('d-none');
                }

                const recBtn = document.getElementById('detLaunchRecordingBtn');
                if (b.recording_url) {
                    recBtn.classList.remove('d-none');
                } else {
                    recBtn.classList.add('d-none');
                }

                bootstrap.Modal.getOrCreateInstance(document.getElementById('bookingDetailsModal')).show();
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

            function openRecordingModal(bookingId) {
                const b = getBooking(bookingId);
                if (!b || !b.recording_url) return;

                cleanupRecordingPlayer();

                document.getElementById('recBookingMeta').innerHTML = `
                    <span><i class="fa-solid fa-hashtag me-1"></i> حجز ${escapeHtml(b.id)}</span>
                    <span><i class="fa-solid fa-user-graduate me-1"></i> ${escapeHtml(b.student_name)}</span>
                    <span><i class="fa-solid fa-chalkboard-user me-1"></i> ${escapeHtml(b.teacher_name)}</span>
                    <span><i class="fa-regular fa-calendar me-1"></i> ${escapeHtml(b.slot_date || '—')}</span>
                `;

                document.getElementById('recOpenExternalBtn').href = b.recording_url;
                document.getElementById('recDownloadBtn').href = b.recording_url;

                const stage = document.getElementById('recordingPlayerStage');
                const fallback = document.getElementById('recordingFallbackAlert');

                if (b.recording_type === 'audio') {
                    stage.innerHTML = `
                        <div class="audio-player-card">
                            <i class="fa-solid fa-headphones fs-1 text-info mb-3 d-block"></i>
                            <div class="fw-bold mb-3">حجز #${escapeHtml(b.id)} — ${escapeHtml(b.student_name)}</div>
                            <audio id="activeRecAudio" controls class="w-100"></audio>
                        </div>`;
                    const audio = document.getElementById('activeRecAudio');
                    audio.src = b.recording_url;
                    audio.addEventListener('error', () => fallback.classList.remove('d-none'));
                    activeMediaEl = audio;
                } else {
                    stage.innerHTML = '<video id="activeRecVideo" controls playsinline></video>';
                    const video = document.getElementById('activeRecVideo');
                    activeMediaEl = video;
                    video.addEventListener('error', () => fallback.classList.remove('d-none'));

                    if (b.recording_type === 'hls') {
                        if (video.canPlayType('application/vnd.apple.mpegurl')) {
                            video.src = b.recording_url;
                        } else {
                            loadHlsScript().then(HlsCtor => {
                                if (HlsCtor && HlsCtor.isSupported()) {
                                    activeHlsInstance = new HlsCtor();
                                    activeHlsInstance.loadSource(b.recording_url);
                                    activeHlsInstance.attachMedia(video);
                                    activeHlsInstance.on(HlsCtor.Events.ERROR, (_, data) => {
                                        if (data && data.fatal) fallback.classList.remove('d-none');
                                    });
                                } else {
                                    video.src = b.recording_url;
                                    fallback.classList.remove('d-none');
                                }
                            }).catch(() => {
                                video.src = b.recording_url;
                                fallback.classList.remove('d-none');
                            });
                        }
                    } else {
                        video.src = b.recording_url;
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

                // Attach real photo error fallback
                attachAvatarFallback(document);

                // Server-side status filter pills
                document.querySelectorAll('.js-status-pill').forEach(btn => {
                    btn.addEventListener('click', () => {
                        document.getElementById('statusFilterInput').value = btn.dataset.status || 'all';
                        document.getElementById('bookingsFilterForm').submit();
                    });
                });

                // Auto-submit dropdowns
                document.querySelectorAll('.js-auto-submit').forEach(el => {
                    el.addEventListener('change', () => document.getElementById('bookingsFilterForm').submit());
                });

                // Action triggers
                document.querySelectorAll('.js-open-details').forEach(btn => {
                    btn.addEventListener('click', () => openDetailsModal(btn.dataset.bookingId));
                });

                document.querySelectorAll('.js-open-recording').forEach(btn => {
                    btn.addEventListener('click', () => openRecordingModal(btn.dataset.bookingId));
                });

                document.querySelectorAll('.js-copy-channel').forEach(btn => {
                    btn.addEventListener('click', () => copyChannel(btn.dataset.channel));
                });

                document.getElementById('detCopyChannelBtn')?.addEventListener('click', (e) => {
                    copyChannel(e.currentTarget.dataset.channel);
                });

                document.getElementById('detLaunchRecordingBtn')?.addEventListener('click', () => {
                    if (!activeDetailsBookingId) return;
                    const bookingIdToPlay = activeDetailsBookingId;
                    const detModalEl = document.getElementById('bookingDetailsModal');
                    detModalEl.addEventListener('hidden.bs.modal', () => {
                        openRecordingModal(bookingIdToPlay);
                    }, { once: true });
                    bootstrap.Modal.getOrCreateInstance(detModalEl).hide();
                });

                // Cleanup player cleanly on modal close
                document.getElementById('recordingPlayerModal').addEventListener('hidden.bs.modal', cleanupRecordingPlayer);
            });
        })();
    </script>
@endsection
