@extends('dashboard.layouts.master')

@section('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
        :root {
            --wd-primary: #0d9488;
            --wd-dark: #1a4d2e;
            --wd-soft: #f0fdfa;
            --wd-border: #e2e8f0;
            --wd-muted: #64748b;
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
            padding: 20px;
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

        .kpi-card.hero-emerald {
            background: linear-gradient(135deg, var(--wd-dark) 0%, var(--wd-primary) 100%);
            color: #ffffff;
            border: none;
            box-shadow: 0 12px 24px -6px rgba(13, 148, 136, 0.32);
        }

        .kpi-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.15rem;
            flex-shrink: 0;
        }

        /* --- Server-Side Filter Panel --- */
        .filter-panel {
            background: #ffffff;
            border-radius: 18px;
            padding: 18px 20px;
            border: 1px solid var(--wd-border);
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
            border-color: var(--wd-primary);
            color: var(--wd-primary);
            background: var(--wd-soft);
        }

        .status-pill-btn.active {
            background: linear-gradient(135deg, var(--wd-dark), var(--wd-primary));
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
            border-color: var(--wd-primary);
            box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.12);
        }

        /* --- Desktop Table --- */
        .table-card {
            border-radius: 18px;
            overflow: hidden;
            border: 1px solid var(--wd-border);
            box-shadow: 0 8px 22px -6px rgba(15, 23, 42, 0.05);
            background: #ffffff;
        }

        .withdrawals-table {
            width: 100%;
            margin-bottom: 0;
        }

        .withdrawals-table th {
            padding: 15px 16px;
            font-size: 0.8rem;
            font-weight: 800;
            color: #475569;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            white-space: nowrap;
        }

        .withdrawals-table td {
            padding: 15px 16px;
            vertical-align: middle;
            border-bottom: 1px solid #f1f5f9;
        }

        .withdrawals-table tbody tr:hover td {
            background-color: #f8fafc;
        }

        /* --- Real Teacher Avatar + Initials Fallback --- */
        .teacher-avatar-box {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            overflow: hidden;
            flex-shrink: 0;
            border: 2px solid #ffffff;
            box-shadow: 0 3px 8px rgba(15, 23, 42, 0.08);
            background: linear-gradient(135deg, #ccfbf1, #99f6e4);
            color: #115e59;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 1rem;
        }

        .teacher-avatar-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .account-pill {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            background: #f8fafc;
            color: #1e293b;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 5px 10px;
            font-size: 0.82rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-copy-mini {
            border: none;
            background: #e2e8f0;
            color: #334155;
            width: 26px;
            height: 26px;
            border-radius: 7px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.18s ease;
        }

        .btn-copy-mini:hover {
            background: var(--wd-primary);
            color: #ffffff;
        }

        .btn-process-primary {
            background: linear-gradient(135deg, var(--wd-dark), var(--wd-primary));
            color: #ffffff;
            border: none;
            border-radius: 999px;
            padding: 7px 16px;
            font-size: 0.78rem;
            font-weight: 700;
            box-shadow: 0 4px 10px rgba(13, 148, 136, 0.22);
            transition: transform 0.18s ease, box-shadow 0.18s ease;
        }

        .btn-process-primary:hover {
            color: #ffffff;
            transform: translateY(-1px);
            box-shadow: 0 8px 16px rgba(13, 148, 136, 0.3);
        }

        /* --- Mobile Cards --- */
        .mobile-withdrawal-card {
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid var(--wd-border);
            padding: 16px;
            margin-bottom: 14px;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
        }

        /* --- Modals --- */
        .exec-modal-header {
            background: linear-gradient(135deg, #1a4d2e 0%, #0d9488 75%, #14b8a6 100%);
            color: #ffffff;
            padding: 20px 24px;
            border-radius: 20px 20px 0 0;
            position: relative;
        }

        .wallet-stat-box {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 15px;
            height: 100%;
            text-align: center;
        }

        .payment-detail-box {
            background: #f8fafc;
            border: 1px dashed #cbd5e1;
            border-radius: 14px;
            padding: 18px;
        }

        .amount-hero {
            font-size: 2rem;
            font-weight: 900;
            color: var(--wd-primary);
            line-height: 1.1;
        }

        @media (max-width: 768px) {
            .fixed-alert-container { right: 10px; left: 10px; top: 10px; width: auto; max-width: none; }
        }
    </style>
@endsection

@section('title')
    <h5 class="m-0 fw-bold fs-5 text-dark">الطلبات المالية (سحب الرصيد)</h5>
@endsection

@section('content')
    @php
        $currentStatus = request('status', 'all');
        $hasActiveFilters = ($currentStatus !== 'all')
            || request()->filled('from_date')
            || request()->filled('to_date')
            || request()->filled('search')
            || ((int) request('per_page', 15) !== 15);

        $statusCounts = $stats['status_counts'] ?? [];
        $statusTabs = [
            ['key' => 'all', 'label' => 'الكل', 'count' => $stats['total_requests']],
            ['key' => 'pending', 'label' => 'قيد المراجعة', 'count' => $statusCounts['pending'] ?? 0],
            ['key' => 'approved', 'label' => 'مكتملة', 'count' => $statusCounts['approved'] ?? 0],
            ['key' => 'rejected', 'label' => 'مرفوضة', 'count' => $statusCounts['rejected'] ?? 0],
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
                        <span class="toast-title">تحقق من البيانات</span>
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
                        <li class="breadcrumb-item small active text-success fw-bold">طلبات سحب الرصيد</li>
                    </ol>
                </nav>
                <h4 class="fw-bold text-dark m-0">مركز إدارة طلبات سحب أرباح المعلمين</h4>
                <p class="text-muted small mt-1 mb-0">
                    مراجعة التحويلات المالية، تدقيق محافظ المعلمين بالجنيه المصري (ج.م)، ومعالجة الطلبات بأمان.
                </p>
            </div>
        </div>

        {{-- 1. Executive 4-Card Financial KPI Row (100% EGP) --}}
        <div class="row g-3 mb-4">
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="kpi-card d-flex flex-column justify-content-between gap-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted fw-bold">طلبات قيد المراجعة</small>
                        <span class="kpi-icon" style="background: #fef3c7; color: #d97706;">
                            <i class="fa-solid fa-clock-rotate-left"></i>
                        </span>
                    </div>
                    <div class="d-flex justify-content-between align-items-end flex-wrap gap-2">
                        <h3 class="m-0 fw-bold text-dark">
                            {{ number_format($stats['pending_count']) }} <small class="fs-6 fw-normal text-muted">طلب</small>
                        </h3>
                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-2 py-1 fw-bold">
                            {{ number_format($stats['pending_amount'], 2) }} ج.م
                        </span>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="kpi-card hero-emerald d-flex flex-column justify-content-between gap-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-white text-opacity-75 fw-bold">إجمالي المدفوعات المكتملة</small>
                        <span class="kpi-icon" style="background: rgba(255, 255, 255, 0.16); color: #ffffff;">
                            <i class="fa-solid fa-money-bill-wave"></i>
                        </span>
                    </div>
                    <div>
                        <h3 class="m-0 fw-bold text-white">
                            {{ number_format($stats['approved_amount'], 2) }} <small class="fs-6 fw-normal">ج.م</small>
                        </h3>
                        <small class="text-white text-opacity-75 d-block mt-1" style="font-size: 0.76rem;">
                            {{ number_format($stats['approved_count']) }} طلب مكتمل
                        </small>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="kpi-card d-flex flex-column justify-content-between gap-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted fw-bold">الطلبات المرفوضة</small>
                        <span class="kpi-icon" style="background: #fef2f2; color: #dc2626;">
                            <i class="fa-solid fa-ban"></i>
                        </span>
                    </div>
                    <div class="d-flex justify-content-between align-items-end flex-wrap gap-2">
                        <h3 class="m-0 fw-bold text-dark">
                            {{ number_format($stats['rejected_count']) }} <small class="fs-6 fw-normal text-muted">طلب</small>
                        </h3>
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2 py-1 fw-bold">
                            {{ number_format($stats['rejected_amount'], 2) }} ج.م
                        </span>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="kpi-card d-flex flex-column justify-content-between gap-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted fw-bold">أرصدة المعلمين الحالية بالمحافظ</small>
                        <span class="kpi-icon" style="background: #f0fdfa; color: #0d9488;">
                            <i class="fa-solid fa-wallet"></i>
                        </span>
                    </div>
                    <div class="d-flex align-items-baseline gap-1 flex-wrap">
                        <h3 class="m-0 fw-bold text-success">{{ number_format($stats['teachers_current_balance'], 2) }}</h3>
                        <small class="text-muted fw-bold">ج.م</small>
                    </div>
                </div>
            </div>
        </div>

        {{-- 2. True Server-Side Filter & Search Form --}}
        <form action="{{ route('admin.withdrawals.index') }}" method="GET" id="withdrawalsFilterForm" class="filter-panel">
            <input type="hidden" name="status" id="statusFilterInput" value="{{ $currentStatus }}">

            <div class="status-pills-wrap mb-3">
                @foreach ($statusTabs as $tab)
                    <button type="button"
                        class="status-pill-btn js-status-pill {{ $currentStatus === $tab['key'] ? 'active' : '' }}"
                        data-status="{{ $tab['key'] }}">
                        <span>{{ $tab['label'] }}</span>
                        <span class="status-pill-count">{{ number_format($tab['count']) }}</span>
                    </button>
                @endforeach
            </div>

            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-6 col-xl-4">
                    <label class="form-label small fw-bold text-muted mb-1" for="searchInput">بحث سريع</label>
                    <input type="text" name="search" id="searchInput" class="form-control filter-input"
                        placeholder="#REQ-00012، اسم المعلم، البريد، رقم الحساب، أو الملاحظات..." value="{{ request('search') }}">
                </div>

                <div class="col-6 col-md-3 col-xl-2">
                    <label class="form-label small fw-bold text-muted mb-1" for="fromDate">من تاريخ</label>
                    <input type="date" name="from_date" id="fromDate" class="form-control filter-input" value="{{ request('from_date') }}">
                </div>

                <div class="col-6 col-md-3 col-xl-2">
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

                <div class="col-6 col-md-8 col-xl-auto d-flex gap-2">
                    <button type="submit" class="btn btn-success rounded-pill px-4 fw-bold">
                        <i class="fa-solid fa-filter me-1"></i> تطبيق
                    </button>
                    @if ($hasActiveFilters)
                        <a href="{{ route('admin.withdrawals.index') }}" class="btn btn-outline-secondary rounded-pill px-3 fw-bold">
                            <i class="fa-solid fa-rotate-left me-1"></i> إعادة ضبط الفلاتر
                        </a>
                    @endif
                </div>
            </div>
        </form>

        {{-- 3. Dual Responsive Layout (Desktop Table + Mobile Cards) + Pagination --}}
        <div class="table-card mb-5">
            @if ($requests->isEmpty())
                <div class="text-center py-5 px-3 text-muted">
                    <i class="fa-solid fa-receipt fs-1 opacity-25 mb-3 d-block"></i>
                    <h6 class="fw-bold text-dark">لا توجد طلبات سحب تطابق الفلاتر الحالية</h6>
                    <p class="small mb-3">جرب تعديل شروط البحث أو إعادة ضبط الفلاتر لعرض جميع الطلبات.</p>
                    @if ($hasActiveFilters)
                        <a href="{{ route('admin.withdrawals.index') }}" class="btn btn-outline-success btn-sm rounded-pill px-4 fw-bold">
                            عرض جميع الطلبات
                        </a>
                    @endif
                </div>
            @else
                {{-- Desktop Table (d-none d-lg-block) --}}
                <div class="d-none d-lg-block table-responsive">
                    <table class="table withdrawals-table align-middle">
                        <thead>
                            <tr>
                                <th class="text-start">رقم الطلب والتاريخ</th>
                                <th class="text-start">المعلم (المحفظة والسجل)</th>
                                <th class="text-center">المبلغ المطلوب (ج.م)</th>
                                <th class="text-center">حساب التحويل</th>
                                <th class="text-center">الحالة</th>
                                <th class="text-end">الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($requests as $req)
                                @php
                                    $item = $req->display;
                                    $tInfo = $item->teacher;
                                @endphp
                                <tr>
                                    {{-- Request Code & Timestamp --}}
                                    <td class="text-start">
                                        <span class="fw-bold text-dark d-block">{{ $item->code }}</span>
                                        <small class="text-muted">
                                            <i class="fa-regular fa-calendar me-1"></i>{{ $item->created_at_label }}
                                        </small>
                                    </td>

                                    {{-- Teacher Real Photo + Wallet Button --}}
                                    <td class="text-start">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="teacher-avatar-box">
                                                @if ($tInfo['photo_url'])
                                                    <img src="{{ $tInfo['photo_url'] }}" alt="{{ $tInfo['name'] }}" class="js-avatar-img">
                                                    <span class="d-none">{{ $tInfo['initials'] }}</span>
                                                @else
                                                    <span>{{ $tInfo['initials'] }}</span>
                                                @endif
                                            </div>
                                            <div class="min-w-0">
                                                <div class="fw-bold text-dark small d-flex align-items-center gap-1">
                                                    <span>{{ $tInfo['name'] }}</span>
                                                    @if ($tInfo['is_deleted'])
                                                        <span class="badge bg-secondary-subtle text-secondary rounded-pill" style="font-size: 0.65rem;">محذوف</span>
                                                    @endif
                                                </div>
                                                <button type="button" class="btn btn-link btn-sm p-0 text-success text-decoration-none fw-bold js-open-wallet"
                                                    data-request-id="{{ $item->id }}" style="font-size: 0.74rem;">
                                                    <i class="fa-solid fa-wallet me-1"></i> المحفظة والسجل ({{ $tInfo['balance_formatted'] }} ج.م)
                                                </button>
                                            </div>
                                        </div>
                                    </td>

                                    {{-- Requested Amount (EGP) --}}
                                    <td class="text-center">
                                        <span class="fw-bold text-success fs-6">{{ $item->amount_formatted }} ج.م</span>
                                    </td>

                                    {{-- Copyable Account Number --}}
                                    <td class="text-center">
                                        <span class="account-pill">
                                            <span>{{ $item->account_number }}</span>
                                            <button type="button" class="btn-copy-mini js-copy-account"
                                                data-account="{{ $item->account_number }}" title="نسخ رقم الحساب">
                                                <i class="fa-regular fa-copy"></i>
                                            </button>
                                        </span>
                                    </td>

                                    {{-- Status --}}
                                    <td class="text-center">
                                        <span class="badge border rounded-pill px-3 py-2 fw-bold {{ $item->status_badge_class }}">
                                            {{ $item->status_label }}
                                        </span>
                                    </td>

                                    {{-- Actions --}}
                                    <td class="text-end">
                                        @if ($item->status === 'pending')
                                            <button type="button" class="btn-process-primary js-open-process"
                                                data-request-id="{{ $item->id }}">
                                                <i class="fa-solid fa-money-bill-transfer me-1"></i> معالجة الطلب
                                            </button>
                                        @else
                                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-bold js-open-process"
                                                data-request-id="{{ $item->id }}">
                                                <i class="fa-regular fa-eye me-1"></i> عرض التفاصيل
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Responsive Stacked Cards (d-block d-lg-none) --}}
                <div class="d-block d-lg-none p-3 bg-light bg-opacity-50">
                    @foreach ($requests as $req)
                        @php
                            $item = $req->display;
                            $tInfo = $item->teacher;
                        @endphp
                        <div class="mobile-withdrawal-card">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div>
                                    <div class="fw-bold text-dark">{{ $item->code }}</div>
                                    <small class="text-muted">{{ $item->created_at_label }}</small>
                                </div>
                                <span class="badge border rounded-pill px-2 py-1 fw-bold {{ $item->status_badge_class }}">
                                    {{ $item->status_label }}
                                </span>
                            </div>

                            <div class="d-flex align-items-center justify-content-between gap-2 p-2 rounded-3 bg-light mb-2">
                                <div class="d-flex align-items-center gap-2 min-w-0">
                                    <div class="teacher-avatar-box">
                                        @if ($tInfo['photo_url'])
                                            <img src="{{ $tInfo['photo_url'] }}" alt="{{ $tInfo['name'] }}" class="js-avatar-img">
                                            <span class="d-none">{{ $tInfo['initials'] }}</span>
                                        @else
                                            <span>{{ $tInfo['initials'] }}</span>
                                        @endif
                                    </div>
                                    <div class="min-w-0">
                                        <div class="fw-bold text-dark small text-truncate">{{ $tInfo['name'] }}</div>
                                        <small class="text-muted" style="font-size: 0.72rem;">رصيد المحفظة: {{ $tInfo['balance_formatted'] }} ج.م</small>
                                    </div>
                                </div>
                                <div class="fw-bold text-success">{{ $item->amount_formatted }} ج.م</div>
                            </div>

                            <div class="d-flex justify-content-between align-items-center bg-white border rounded-3 px-3 py-2 mb-3">
                                <span class="font-monospace fw-bold small text-dark text-truncate">{{ $item->account_number }}</span>
                                <button type="button" class="btn-copy-mini js-copy-account"
                                    data-account="{{ $item->account_number }}" title="نسخ رقم الحساب">
                                    <i class="fa-regular fa-copy"></i>
                                </button>
                            </div>

                            <div class="d-flex flex-wrap gap-2">
                                <button type="button" class="btn btn-sm btn-outline-success rounded-pill flex-grow-1 fw-bold js-open-wallet"
                                    data-request-id="{{ $item->id }}">
                                    <i class="fa-solid fa-wallet me-1"></i> المحفظة والسجل
                                </button>
                                @if ($item->status === 'pending')
                                    <button type="button" class="btn-process-primary flex-grow-1 js-open-process"
                                        data-request-id="{{ $item->id }}">
                                        <i class="fa-solid fa-money-bill-transfer me-1"></i> معالجة الطلب
                                    </button>
                                @else
                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill flex-grow-1 fw-bold js-open-process"
                                        data-request-id="{{ $item->id }}">
                                        <i class="fa-regular fa-eye me-1"></i> التفاصيل
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Professional Pagination Footer --}}
                <div class="p-3 border-top bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="small text-muted fw-bold">
                        عرض {{ number_format($requests->firstItem()) }} - {{ number_format($requests->lastItem()) }}
                        من إجمالي {{ number_format($requests->total()) }} طلب
                        <span class="badge bg-light text-dark border rounded-pill ms-2">{{ $perPage }} / صفحة</span>
                    </div>
                    <div class="laravel-pagination">
                        {{ $requests->links('pagination::bootstrap-5') }}
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection

{{-- ONLY 2 CLEAN REUSABLE MODALS STRICTLY OUTSIDE LOOPS --}}
@section('modals')
    {{-- 1. Reusable Teacher Wallet & Latest-5 History Modal --}}
    <div class="modal fade" id="teacherWalletModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">
                <div class="exec-modal-header">
                    <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3 shadow-none"
                        data-bs-dismiss="modal" aria-label="Close"></button>
                    <div class="d-flex align-items-center gap-3">
                        <div class="teacher-avatar-box" id="wmTeacherAvatar" style="width: 54px; height: 54px;"></div>
                        <div>
                            <h5 class="fw-bold m-0" id="wmTeacherName"></h5>
                            <div class="small text-white text-opacity-90" id="wmTeacherEmail"></div>
                            <span class="badge bg-white text-success rounded-pill mt-1 px-2" id="wmCategoryBadge"></span>
                        </div>
                    </div>
                </div>

                <div class="modal-body p-4 bg-light">
                    <div class="row g-3 mb-4">
                        <div class="col-12 col-md-4">
                            <div class="wallet-stat-box">
                                <small class="text-muted fw-bold d-block mb-1">الرصيد المتاح حالياً</small>
                                <h4 class="fw-bold text-success m-0" id="wmBalance">0.00 ج.م</h4>
                            </div>
                        </div>
                        <div class="col-6 col-md-4">
                            <div class="wallet-stat-box">
                                <small class="text-muted fw-bold d-block mb-1">الدقائق المتبقية</small>
                                <h4 class="fw-bold text-dark m-0"><span id="wmMinutes">0</span> <small class="fs-6 text-muted">دقيقة</small></h4>
                            </div>
                        </div>
                        <div class="col-6 col-md-4">
                            <div class="wallet-stat-box">
                                <small class="text-muted fw-bold d-block mb-1">فئة التسعير (ج.م / ساعة)</small>
                                <div class="fw-bold text-dark small" id="wmCategoryName"></div>
                                <div class="text-muted mt-1" style="font-size: 0.72rem;" id="wmCategoryRates"></div>
                            </div>
                        </div>
                    </div>

                    <h6 class="fw-bold mb-2 text-dark">
                        <i class="fa-solid fa-clock-rotate-left text-success me-1"></i> آخر 5 طلبات سحب للمعلم
                    </h6>
                    <div class="bg-white border rounded-4 overflow-hidden">
                        <table class="table table-sm align-middle m-0 text-center small">
                            <thead class="bg-light border-bottom">
                                <tr>
                                    <th class="py-2 text-start ps-3">رقم الطلب والتاريخ</th>
                                    <th class="py-2">المبلغ (ج.م)</th>
                                    <th class="py-2">الحالة</th>
                                </tr>
                            </thead>
                            <tbody id="wmHistoryBody"></tbody>
                        </table>
                    </div>
                </div>

                <div class="modal-footer border-0 bg-white px-4 py-3">
                    <button type="button" class="btn btn-light border rounded-pill px-4 fw-bold" data-bs-dismiss="modal">إغلاق</button>
                </div>
            </div>
        </div>
    </div>

    {{-- 2. Reusable Process / View Withdrawal Details Modal --}}
    <div class="modal fade" id="processWithdrawalModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">
                <div class="exec-modal-header">
                    <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3 shadow-none"
                        data-bs-dismiss="modal" aria-label="Close"></button>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <h5 class="fw-bold m-0"><i class="fa-solid fa-money-bill-transfer me-2"></i> <span id="pmModalTitle">معالجة طلب السحب</span></h5>
                        <span class="badge bg-white text-dark rounded-pill px-2 py-1 fw-bold" id="pmReqCode"></span>
                    </div>
                </div>

                <div class="modal-body p-4">
                    <div class="d-flex align-items-center justify-content-between gap-3 mb-3 p-3 rounded-4 bg-light border">
                        <div class="d-flex align-items-center gap-2 min-w-0">
                            <div class="teacher-avatar-box" id="pmTeacherAvatar"></div>
                            <div class="min-w-0">
                                <div class="fw-bold text-dark text-truncate" id="pmTeacherName"></div>
                                <small class="text-muted" id="pmCreatedAt"></small>
                            </div>
                        </div>
                        <span class="badge border rounded-pill px-3 py-2 fw-bold" id="pmStatusBadge"></span>
                    </div>

                    <div class="text-center mb-3">
                        <small class="text-muted fw-bold d-block mb-1">المبلغ المطلوب تحويله</small>
                        <div class="amount-hero" id="pmAmount">0.00 ج.م</div>
                    </div>

                    <div class="payment-detail-box mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-muted small fw-bold"><i class="fa-solid fa-building-columns text-success me-1"></i> رقم الحساب / المحفظة</span>
                            <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3 fw-bold" id="pmCopyAccountBtn">
                                <i class="fa-regular fa-copy me-1"></i> نسخ
                            </button>
                        </div>
                        <div class="bg-white border rounded-3 p-3 text-center">
                            <span class="fw-bold fs-5 font-monospace text-dark user-select-all" id="pmAccountNumber"></span>
                        </div>

                        <div class="mt-3 d-none" id="pmNotesWrap">
                            <span class="text-muted small fw-bold d-block mb-1">ملاحظات المعلم:</span>
                            <div class="bg-white border rounded-3 p-3 text-dark small" id="pmNotes"></div>
                        </div>
                    </div>

                    <div class="alert alert-warning border-0 small rounded-3 mb-0 d-flex align-items-start gap-2" id="pmRefundNotice">
                        <i class="fa-solid fa-circle-info fs-5 mt-1"></i>
                        <span><strong>ملاحظة هامة:</strong> عند الرفض سيتم إرجاع المبلغ والدقائق إلى محفظة المعلم تلقائياً.</span>
                    </div>
                </div>

                <div class="modal-footer border-0 bg-light px-4 py-3">
                    <form action="" method="POST" id="processWithdrawalForm" class="w-100 m-0">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="status" id="pmActionStatusInput" value="">

                        <div class="d-flex flex-nowrap gap-2" id="pmActionButtons">
                            @canPerm('withdrawals', 'reject')
                                <button type="button" class="btn btn-outline-danger flex-fill rounded-pill fw-bold py-2 js-confirm-action"
                                    data-action="rejected">
                                    <i class="fa-solid fa-xmark me-1"></i> رفض وإرجاع الرصيد
                                </button>
                            @endcanPerm
                            @canPerm('withdrawals', 'approve')
                                <button type="button" class="btn btn-success flex-fill rounded-pill fw-bold py-2 js-confirm-action"
                                    data-action="approved">
                                    <i class="fa-solid fa-check me-1"></i> تم الدفع (تأكيد)
                                </button>
                            @endcanPerm
                        </div>

                        <div class="text-end d-none" id="pmReadOnlyClose">
                            <button type="button" class="btn btn-light border rounded-pill px-4 fw-bold" data-bs-dismiss="modal">إغلاق</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        (function () {
            const REQUESTS_MAP = @js($requestsPayload ?? []);
            const UPDATE_STATUS_URL_TEMPLATE = @js(route('admin.withdrawals.update_status', ['id' => '__ID__']));
            let activeRequestForProcess = null;

            function escapeHtml(value) {
                return String(value ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            }

            function getRequest(id) {
                return REQUESTS_MAP[String(id)] || REQUESTS_MAP[Number(id)] || null;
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

            function copyAccountNumber(account) {
                if (!account) return;
                const onSuccess = () => {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'success',
                            title: 'تم نسخ رقم الحساب',
                            text: account,
                            showConfirmButton: false,
                            timer: 2200,
                        });
                    }
                };

                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(account).then(onSuccess);
                }
            }

            // --- Reusable Teacher Wallet Modal ---
            function openWalletModal(requestId) {
                const req = getRequest(requestId);
                if (!req) return;
                const t = req.teacher;

                renderAvatarContent(document.getElementById('wmTeacherAvatar'), t.photo_url, t.name, t.initials);
                document.getElementById('wmTeacherName').textContent = t.name;
                document.getElementById('wmTeacherEmail').textContent = t.email || '—';
                document.getElementById('wmCategoryBadge').textContent = t.category_name;

                document.getElementById('wmBalance').textContent = `${t.balance_formatted} ج.م`;
                document.getElementById('wmMinutes').textContent = t.minutes;
                document.getElementById('wmCategoryName').textContent = t.category_name;

                const ratesParts = [`مصري: ${Number(t.egypt_rate || 0).toFixed(2)} ج.م`];
                if (t.arab_rate !== null) ratesParts.push(`عربي: ${Number(t.arab_rate).toFixed(2)} ج.م`);
                if (t.foreign_rate !== null) ratesParts.push(`أجنبي: ${Number(t.foreign_rate).toFixed(2)} ج.م`);
                document.getElementById('wmCategoryRates').textContent = ratesParts.join(' • ');

                const tbody = document.getElementById('wmHistoryBody');
                const history = Array.isArray(t.history) ? t.history : [];

                if (history.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="3" class="text-muted py-4">لا يوجد سجل سحوبات سابق.</td></tr>';
                } else {
                    tbody.innerHTML = history.map(h => `
                        <tr class="border-bottom">
                            <td class="py-2 text-start ps-3">
                                <span class="fw-bold d-block text-dark">${escapeHtml(h.code)}</span>
                                <small class="text-muted">${escapeHtml(h.date_label)}</small>
                            </td>
                            <td class="fw-bold text-dark">${escapeHtml(h.amount_formatted)} ج.م</td>
                            <td>
                                <span class="badge border rounded-pill px-2 py-1 fw-bold ${escapeHtml(h.status_badge_class)}">
                                    ${escapeHtml(h.status_label)}
                                </span>
                            </td>
                        </tr>
                    `).join('');
                }

                bootstrap.Modal.getOrCreateInstance(document.getElementById('teacherWalletModal')).show();
            }

            // --- Reusable Process / View Details Modal ---
            function openProcessModal(requestId) {
                const req = getRequest(requestId);
                if (!req) return;
                activeRequestForProcess = req;
                const t = req.teacher;
                const isPending = req.status === 'pending';

                document.getElementById('pmModalTitle').textContent = isPending ? 'معالجة طلب السحب' : 'تفاصيل طلب السحب';
                document.getElementById('pmReqCode').textContent = req.code;

                renderAvatarContent(document.getElementById('pmTeacherAvatar'), t.photo_url, t.name, t.initials);
                document.getElementById('pmTeacherName').textContent = t.name;
                document.getElementById('pmCreatedAt').textContent = req.created_at_label;

                const statusBadge = document.getElementById('pmStatusBadge');
                statusBadge.className = `badge border rounded-pill px-3 py-2 fw-bold ${req.status_badge_class}`;
                statusBadge.textContent = req.status_label;

                document.getElementById('pmAmount').textContent = `${req.amount_formatted} ج.م`;
                document.getElementById('pmAccountNumber').textContent = req.account_number;
                document.getElementById('pmCopyAccountBtn').dataset.account = req.account_number;

                const notesWrap = document.getElementById('pmNotesWrap');
                if (req.notes) {
                    notesWrap.classList.remove('d-none');
                    document.getElementById('pmNotes').textContent = req.notes;
                } else {
                    notesWrap.classList.add('d-none');
                }

                const form = document.getElementById('processWithdrawalForm');
                form.action = UPDATE_STATUS_URL_TEMPLATE.replace('__ID__', encodeURIComponent(req.id));

                const refundNotice = document.getElementById('pmRefundNotice');
                const actionButtons = document.getElementById('pmActionButtons');
                const readOnlyClose = document.getElementById('pmReadOnlyClose');

                if (isPending) {
                    refundNotice.classList.remove('d-none');
                    actionButtons.classList.remove('d-none');
                    readOnlyClose.classList.add('d-none');
                    actionButtons.querySelectorAll('button').forEach(b => { b.disabled = false; });
                } else {
                    refundNotice.classList.add('d-none');
                    actionButtons.classList.add('d-none');
                    readOnlyClose.classList.remove('d-none');
                }

                bootstrap.Modal.getOrCreateInstance(document.getElementById('processWithdrawalModal')).show();
            }

            function confirmWithdrawalAction(action) {
                if (!activeRequestForProcess || activeRequestForProcess.status !== 'pending') return;

                const isApprove = action === 'approved';
                const req = activeRequestForProcess;

                Swal.fire({
                    title: isApprove ? 'تأكيد إتمام التحويل' : 'تأكيد رفض الطلب وإرجاع الرصيد',
                    text: isApprove
                        ? `هل قمت بتحويل مبلغ ${req.amount_formatted} ج.م إلى المعلم ${req.teacher.name} وتود تأكيد الطلب ${req.code}؟`
                        : `هل أنت متأكد من رفض الطلب ${req.code} بمبلغ ${req.amount_formatted} ج.م وإرجاع الرصيد والدقائق تلقائياً لمحفظة المعلم؟`,
                    icon: isApprove ? 'question' : 'warning',
                    showCancelButton: true,
                    confirmButtonColor: isApprove ? '#0d9488' : '#dc2626',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: isApprove ? 'نعم، تم الدفع' : 'نعم، ارفض وأرجع الرصيد',
                    cancelButtonText: 'تراجع',
                }).then(result => {
                    if (result.isConfirmed) {
                        const actionButtons = document.getElementById('pmActionButtons');
                        actionButtons.querySelectorAll('button').forEach(b => { b.disabled = true; });
                        document.getElementById('pmActionStatusInput').value = action;
                        document.getElementById('processWithdrawalForm').submit();
                    }
                });
            }

            document.addEventListener('DOMContentLoaded', () => {
                setTimeout(() => {
                    document.querySelectorAll('.custom-toast').forEach(toast => {
                        toast.style.animation = 'slideOutRight 0.4s ease forwards';
                        setTimeout(() => toast.remove(), 400);
                    });
                }, 5000);

                attachAvatarFallback(document);

                const form = document.getElementById('withdrawalsFilterForm');

                document.querySelectorAll('.js-status-pill').forEach(btn => {
                    btn.addEventListener('click', () => {
                        document.getElementById('statusFilterInput').value = btn.dataset.status || 'all';
                        form.submit();
                    });
                });

                document.querySelectorAll('.js-auto-submit').forEach(el => {
                    el.addEventListener('change', () => form.submit());
                });

                document.querySelectorAll('.js-copy-account').forEach(btn => {
                    btn.addEventListener('click', () => copyAccountNumber(btn.dataset.account));
                });

                document.getElementById('pmCopyAccountBtn')?.addEventListener('click', (e) => {
                    copyAccountNumber(e.currentTarget.dataset.account);
                });

                document.querySelectorAll('.js-open-wallet').forEach(btn => {
                    btn.addEventListener('click', () => openWalletModal(btn.dataset.requestId));
                });

                document.querySelectorAll('.js-open-process').forEach(btn => {
                    btn.addEventListener('click', () => openProcessModal(btn.dataset.requestId));
                });

                document.querySelectorAll('.js-confirm-action').forEach(btn => {
                    btn.addEventListener('click', () => confirmWithdrawalAction(btn.dataset.action));
                });
            });
        })();
    </script>
@endsection
