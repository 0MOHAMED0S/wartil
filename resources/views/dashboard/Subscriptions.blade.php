@extends('dashboard.layouts.master')

@section('styles')
    <style>
        :root {
            --sub-primary: #0d9488;
            --sub-dark: #1a4d2e;
            --sub-soft: #f0fdfa;
            --sub-border: #e2e8f0;
            --sub-muted: #64748b;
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

        /* --- 6-Card Financial KPI Row --- */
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

        .kpi-card.hero-revenue {
            background: linear-gradient(135deg, var(--sub-dark) 0%, var(--sub-primary) 100%);
            color: #ffffff;
            border: none;
            box-shadow: 0 12px 24px -6px rgba(13, 148, 136, 0.32);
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

        /* --- Server-Side Filter Panel --- */
        .filter-panel {
            background: #ffffff;
            border-radius: 18px;
            padding: 18px 20px;
            border: 1px solid var(--sub-border);
            box-shadow: 0 4px 12px -4px rgba(15, 23, 42, 0.04);
            margin-bottom: 20px;
        }

        .pills-scroll-wrap {
            display: flex;
            gap: 8px;
            overflow-x: auto;
            padding-bottom: 4px;
            scrollbar-width: none;
        }

        .pills-scroll-wrap::-webkit-scrollbar { display: none; }

        .pill-btn {
            border-radius: 999px;
            padding: 6px 14px;
            font-weight: 700;
            font-size: 0.81rem;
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

        .pill-btn:hover:not(.active) {
            border-color: var(--sub-primary);
            color: var(--sub-primary);
            background: var(--sub-soft);
        }

        .pill-btn.active {
            background: linear-gradient(135deg, var(--sub-dark), var(--sub-primary));
            color: #ffffff;
            border-color: transparent;
            box-shadow: 0 4px 10px rgba(13, 148, 136, 0.22);
        }

        .pill-btn.period-btn.active {
            background: #0f172a;
            color: #ffffff;
            box-shadow: 0 4px 10px rgba(15, 23, 42, 0.18);
        }

        .pill-count {
            background: rgba(15, 23, 42, 0.08);
            color: inherit;
            border-radius: 999px;
            padding: 1px 8px;
            font-size: 0.71rem;
            font-weight: 800;
        }

        .pill-btn.active .pill-count {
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
            border-color: var(--sub-primary);
            box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.12);
        }

        /* --- Desktop Table --- */
        .table-card {
            border-radius: 18px;
            overflow: hidden;
            border: 1px solid var(--sub-border);
            box-shadow: 0 8px 22px -6px rgba(15, 23, 42, 0.05);
            background: #ffffff;
        }

        .orders-table {
            width: 100%;
            margin-bottom: 0;
        }

        .orders-table th {
            padding: 15px 14px;
            font-size: 0.79rem;
            font-weight: 800;
            color: #475569;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            white-space: nowrap;
        }

        .orders-table td {
            padding: 14px;
            vertical-align: middle;
            border-bottom: 1px solid #f1f5f9;
        }

        .orders-table tbody tr:hover td {
            background-color: #f8fafc;
        }

        .tx-code {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            background: #f1f5f9;
            color: #334155;
            padding: 2px 8px;
            border-radius: 7px;
            font-size: 0.72rem;
            font-weight: 700;
            border: 1px dashed #cbd5e1;
            max-width: 165px;
            display: inline-block;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            vertical-align: middle;
        }

        .new-order-badge {
            background: #0d9488;
            color: #ffffff;
            font-size: 0.64rem;
            font-weight: 800;
            padding: 2px 7px;
            border-radius: 999px;
        }

        /* --- Real Avatar Box + Initials Fallback --- */
        .student-avatar-box {
            width: 42px;
            height: 42px;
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

        .student-avatar-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .price-before-pill {
            text-decoration: line-through;
            color: #94a3b8;
            background: #f1f5f9;
            font-size: 0.74rem;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 7px;
        }

        .price-after-pill {
            color: #0f766e;
            background: #f0fdfa;
            border: 1px solid #ccfbf1;
            font-size: 0.8rem;
            font-weight: 800;
            padding: 3px 9px;
            border-radius: 8px;
        }

        /* --- Mobile Order Cards --- */
        .mobile-order-card {
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid var(--sub-border);
            padding: 16px;
            margin-bottom: 14px;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
        }

        /* --- Printable Invoice / Dossier Modal --- */
        .modal-profile-header {
            background: linear-gradient(135deg, #1a4d2e 0%, #0d9488 75%, #14b8a6 100%);
            height: 112px;
            border-radius: 20px 20px 0 0;
            position: relative;
        }

        .modal-status-badge {
            position: absolute;
            top: 18px;
            left: 18px;
            z-index: 5;
        }

        .avatar-overlap {
            margin-top: -54px;
            text-align: center;
            margin-bottom: 18px;
            position: relative;
            z-index: 2;
        }

        .modal-avatar-circle {
            width: 96px;
            height: 96px;
            border-radius: 50%;
            border: 4px solid #ffffff;
            box-shadow: 0 6px 18px rgba(15, 23, 42, 0.14);
            background: linear-gradient(135deg, #ccfbf1, #99f6e4);
            color: #115e59;
            margin: 0 auto;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 2rem;
        }

        .modal-avatar-circle img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .detail-card {
            background: #f8fafc;
            border-radius: 15px;
            padding: 18px;
            height: 100%;
            border: 1px solid #e2e8f0;
        }

        .detail-card.highlight-card {
            background: #f0fdfa;
            border-color: #99f6e4;
        }

        .detail-card-title {
            font-size: 0.82rem;
            font-weight: 800;
            color: #475569;
            margin-bottom: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .info-label { font-size: 0.74rem; color: #64748b; font-weight: 700; display: block; margin-bottom: 2px; }
        .info-value { font-size: 0.92rem; color: #0f172a; font-weight: 700; word-break: break-word; }

        .modal-coupon-box {
            background: #eef2ff;
            border: 1px dashed #a5b4fc;
            border-radius: 14px;
            padding: 14px 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        /* --- Clean Printable Invoice Styling --- */
        @media print {
            body * { visibility: hidden !important; }
            #dossierModal, #dossierModal * { visibility: visible !important; }
            #dossierModal {
                position: fixed !important;
                inset: 0 !important;
                width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
                overflow: visible !important;
            }
            #dossierModal .modal-dialog {
                max-width: 100% !important;
                margin: 0 !important;
            }
            #dossierModal .modal-footer,
            #dossierModal .btn-close {
                display: none !important;
            }
            #dossierModal .modal-content {
                border: none !important;
                box-shadow: none !important;
            }
            #dossierModal .detail-card {
                border: 1px solid #cbd5e1 !important;
                background: #ffffff !important;
                break-inside: avoid;
            }
            #dossierModal .modal-profile-header {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }

        @media (max-width: 768px) {
            .fixed-alert-container { right: 10px; left: 10px; top: 10px; width: auto; max-width: none; }
        }
    </style>
@endsection

@section('title')
    <h5 class="m-0 fw-bold fs-5 text-dark">مركز إدارة الاشتراكات والمدفوعات</h5>
@endsection

@section('content')
    @php
        $currentStatus = request('status', 'all');
        $currentType = request('type', 'all');
        $currentCountry = request('country_id', 'all');
        $currentPackage = request('package_id', 'all');
        $currentPeriod = (request()->filled('from_date') || request()->filled('to_date'))
            ? 'custom'
            : request('period', 'all');

        $hasActiveFilters = ($currentStatus !== 'all')
            || ($currentType !== 'all')
            || ($currentCountry !== 'all')
            || ($currentPackage !== 'all')
            || ($currentPeriod !== 'all')
            || request()->filled('from_date')
            || request()->filled('to_date')
            || request()->filled('search')
            || ((int) request('per_page', 15) !== 15);

        $statusCounts = $stats['status_counts'] ?? [];
        $statusTabs = [
            ['key' => 'all', 'label' => 'الكل', 'count' => $stats['total_orders']],
            ['key' => 'paid', 'label' => 'ناجحة', 'count' => $statusCounts['paid'] ?? 0],
            ['key' => 'pending', 'label' => 'انتظار', 'count' => $statusCounts['pending'] ?? 0],
            ['key' => 'failed', 'label' => 'فاشلة', 'count' => $statusCounts['failed'] ?? 0],
        ];

        $periodTabs = [
            ['key' => 'all', 'label' => 'كل الفترات'],
            ['key' => 'today', 'label' => 'اليوم'],
            ['key' => 'month', 'label' => 'هذا الشهر'],
            ['key' => 'year', 'label' => 'هذه السنة'],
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
                        <li class="breadcrumb-item small active text-success fw-bold">الاشتراكات والمدفوعات</li>
                    </ol>
                </nav>
                <h4 class="fw-bold text-dark m-0">مركز إدارة الاشتراكات والفواتير</h4>
                <p class="text-muted small mt-1 mb-0">
                    التدقيق المالي الشامل لطلبات الباقات وبطاقات الهدايا، الخصومات، والعملات المتعددة.
                </p>
            </div>
        </div>

        {{-- 1. Executive 6-Card Financial KPI Row (Server-Side Verified Totals) --}}
        <div class="row g-3 mb-4">
            <div class="col-12 col-md-6 col-xl-3">
                <div class="kpi-card hero-revenue d-flex flex-column justify-content-between gap-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-white text-opacity-75 fw-bold">صافي الإيرادات المحققة</small>
                        <span class="kpi-icon" style="background: rgba(255, 255, 255, 0.16); color: #ffffff;">
                            <i class="fa-solid fa-sack-dollar"></i>
                        </span>
                    </div>
                    <div>
                        <h3 class="m-0 fw-bold text-white">
                            {{ number_format($stats['net_revenue_egp'], 2) }} <small class="fs-6 fw-normal">ج.م</small>
                        </h3>
                        <small class="text-white text-opacity-75 d-block mt-1" style="font-size: 0.74rem;">
                            متوسط الفاتورة: <strong>{{ number_format($stats['avg_order_value_egp'], 2) }} ج.م</strong>
                        </small>
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-3 col-xl-2">
                <div class="kpi-card d-flex flex-column justify-content-between gap-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted fw-bold">العمليات الناجحة</small>
                        <span class="kpi-icon" style="background: #f0fdf4; color: #16a34a;">
                            <i class="fa-solid fa-circle-check"></i>
                        </span>
                    </div>
                    <h4 class="m-0 fw-bold text-success">{{ number_format($stats['success_orders']) }}</h4>
                </div>
            </div>

            <div class="col-6 col-md-3 col-xl-2">
                <div class="kpi-card d-flex flex-column justify-content-between gap-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted fw-bold">قيد الانتظار</small>
                        <span class="kpi-icon" style="background: #fefce8; color: #ca8a04;">
                            <i class="fa-regular fa-hourglass-half"></i>
                        </span>
                    </div>
                    <h4 class="m-0 fw-bold text-dark">{{ number_format($stats['pending_orders']) }}</h4>
                </div>
            </div>

            <div class="col-6 col-md-4 col-xl-1" style="flex: 1 0 135px;">
                <div class="kpi-card d-flex flex-column justify-content-between gap-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted fw-bold">العمليات الفاشلة</small>
                        <span class="kpi-icon" style="background: #fef2f2; color: #dc2626;">
                            <i class="fa-solid fa-circle-xmark"></i>
                        </span>
                    </div>
                    <h4 class="m-0 fw-bold text-danger">{{ number_format($stats['failed_orders']) }}</h4>
                </div>
            </div>

            <div class="col-6 col-md-4 col-xl-2">
                <div class="kpi-card d-flex flex-column justify-content-between gap-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted fw-bold">إجمالي الخصومات</small>
                        <span class="kpi-icon" style="background: #fff1f2; color: #e11d48;">
                            <i class="fa-solid fa-tags"></i>
                        </span>
                    </div>
                    <div class="d-flex align-items-baseline gap-1 flex-wrap">
                        <h4 class="m-0 fw-bold text-danger">{{ number_format($stats['total_discounts_egp'], 2) }}</h4>
                        <small class="text-muted fw-bold">ج.م</small>
                    </div>
                </div>
            </div>

            <div class="col-12 col-md-4 col-xl-2">
                <div class="kpi-card d-flex flex-column justify-content-between gap-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted fw-bold">طلبات بطاقات الهدايا</small>
                        <span class="kpi-icon" style="background: #faf5ff; color: #7c3aed;">
                            <i class="fa-solid fa-gift"></i>
                        </span>
                    </div>
                    <h4 class="m-0 fw-bold text-dark">{{ number_format($stats['gift_orders_count']) }}</h4>
                </div>
            </div>
        </div>

        {{-- 2. True Server-Side Filter Form --}}
        <form action="{{ route('admin.subscriptions') }}" method="GET" id="subscriptionsFilterForm" class="filter-panel">
            <input type="hidden" name="status" id="statusFilterInput" value="{{ $currentStatus }}">
            <input type="hidden" name="period" id="periodFilterInput" value="{{ $currentPeriod === 'custom' ? 'all' : $currentPeriod }}">

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                {{-- Status Pills with Live Server Counts --}}
                <div class="pills-scroll-wrap">
                    @foreach ($statusTabs as $tab)
                        <button type="button"
                            class="pill-btn js-status-pill {{ $currentStatus === $tab['key'] ? 'active' : '' }}"
                            data-status="{{ $tab['key'] }}">
                            <span>{{ $tab['label'] }}</span>
                            <span class="pill-count">{{ number_format($tab['count']) }}</span>
                        </button>
                    @endforeach
                </div>

                {{-- Quick Period Pills --}}
                <div class="pills-scroll-wrap">
                    @foreach ($periodTabs as $pTab)
                        <button type="button"
                            class="pill-btn period-btn js-period-pill {{ $currentPeriod === $pTab['key'] ? 'active' : '' }}"
                            data-period="{{ $pTab['key'] }}">
                            <i class="fa-regular fa-calendar"></i>
                            <span>{{ $pTab['label'] }}</span>
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-6 col-xl-3">
                    <label class="form-label small fw-bold text-muted mb-1" for="searchInput">بحث سريع</label>
                    <input type="text" name="search" id="searchInput" class="form-control filter-input"
                        placeholder="اسم، بريد، هاتف، كوبون، معاملة، أو #رقم..." value="{{ request('search') }}">
                </div>

                <div class="col-6 col-md-3 col-xl-2">
                    <label class="form-label small fw-bold text-muted mb-1" for="typeFilter">نوع الطلب</label>
                    <select name="type" id="typeFilter" class="form-select filter-input js-auto-submit">
                        <option value="all" {{ $currentType === 'all' ? 'selected' : '' }}>الكل</option>
                        <option value="package" {{ $currentType === 'package' ? 'selected' : '' }}>باقات</option>
                        <option value="gift" {{ $currentType === 'gift' ? 'selected' : '' }}>بطاقات هدايا</option>
                    </select>
                </div>

                <div class="col-6 col-md-3 col-xl-2">
                    <label class="form-label small fw-bold text-muted mb-1" for="countryFilter">الدولة</label>
                    <select name="country_id" id="countryFilter" class="form-select filter-input js-auto-submit">
                        <option value="all" {{ $currentCountry === 'all' ? 'selected' : '' }}>كل الدول</option>
                        @foreach ($countries as $country)
                            <option value="{{ $country->id }}" {{ (string) $currentCountry === (string) $country->id ? 'selected' : '' }}>
                                {{ $country->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-3 col-xl-2">
                    <label class="form-label small fw-bold text-muted mb-1" for="packageFilter">الباقة</label>
                    <select name="package_id" id="packageFilter" class="form-select filter-input js-auto-submit">
                        <option value="all" {{ $currentPackage === 'all' ? 'selected' : '' }}>كل الباقات</option>
                        @foreach ($packages as $pkg)
                            <option value="{{ $pkg->id }}" {{ (string) $currentPackage === (string) $pkg->id ? 'selected' : '' }}>
                                {{ $pkg->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-3 col-xl-1" style="min-width: 118px; flex: 1 0 118px;">
                    <label class="form-label small fw-bold text-muted mb-1" for="fromDate">من تاريخ</label>
                    <input type="date" name="from_date" id="fromDate" class="form-control filter-input js-date-input" value="{{ request('from_date') }}">
                </div>

                <div class="col-6 col-md-3 col-xl-1" style="min-width: 118px; flex: 1 0 118px;">
                    <label class="form-label small fw-bold text-muted mb-1" for="toDate">إلى تاريخ</label>
                    <input type="date" name="to_date" id="toDate" class="form-control filter-input js-date-input" value="{{ request('to_date') }}">
                </div>

                <div class="col-6 col-md-3 col-xl-1" style="min-width: 90px;">
                    <label class="form-label small fw-bold text-muted mb-1" for="perPageFilter">لكل صفحة</label>
                    <select name="per_page" id="perPageFilter" class="form-select filter-input js-auto-submit">
                        @foreach ($allowedPerPage as $size)
                            <option value="{{ $size }}" {{ $perPage === $size ? 'selected' : '' }}>{{ $size }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-xl-auto d-flex gap-2 mt-2 mt-xl-0">
                    <button type="submit" class="btn btn-success rounded-pill px-4 fw-bold">
                        <i class="fa-solid fa-filter me-1"></i> تطبيق
                    </button>
                    @if ($hasActiveFilters)
                        <a href="{{ route('admin.subscriptions') }}" class="btn btn-outline-secondary rounded-pill px-3 fw-bold">
                            <i class="fa-solid fa-rotate-left me-1"></i> إعادة ضبط الفلاتر
                        </a>
                    @endif
                </div>
            </div>
        </form>

        {{-- 3. Dual Responsive Layout (Desktop Table + Mobile Cards) + Pagination --}}
        <div class="table-card mb-5">
            @if ($orders->isEmpty())
                <div class="text-center py-5 px-3 text-muted">
                    <i class="fa-solid fa-receipt fs-1 opacity-25 mb-3 d-block"></i>
                    <h6 class="fw-bold text-dark">لا توجد عمليات تطابق الفلاتر الحالية</h6>
                    <p class="small mb-3">جرب تعديل شروط البحث أو الفترة الزمنية لعرض المزيد من السجلات.</p>
                    @if ($hasActiveFilters)
                        <a href="{{ route('admin.subscriptions') }}" class="btn btn-outline-success btn-sm rounded-pill px-4 fw-bold">
                            عرض جميع العمليات
                        </a>
                    @endif
                </div>
            @else
                {{-- Desktop Table (d-none d-lg-block) --}}
                <div class="d-none d-lg-block table-responsive">
                    <table class="table orders-table align-middle">
                        <thead>
                            <tr>
                                <th class="text-start">تفاصيل العملية (#ID / Transaction)</th>
                                <th class="text-start">بيانات الطالب (بالصورة الحقيقية)</th>
                                <th class="text-center">الباقة / النوع</th>
                                <th class="text-center">تحليل السعر (ج.م)</th>
                                <th class="text-center">التحصيل المحلي</th>
                                <th class="text-center">الحالة</th>
                                <th class="text-end">الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($orders as $order)
                                @php $item = $order->display; @endphp
                                <tr>
                                    {{-- Order ID, Transaction & Date --}}
                                    <td class="text-start">
                                        <div class="d-flex align-items-center gap-2 mb-1">
                                            <span class="fw-bold text-dark">#{{ $item->order_id }}</span>
                                            @if ($item->is_new)
                                                <span class="new-order-badge">جديد</span>
                                            @endif
                                        </div>
                                        @if ($item->transaction_id)
                                            <span class="tx-code mb-1" title="{{ $item->transaction_id }}">{{ $item->transaction_id }}</span>
                                        @endif
                                        <div class="text-muted" style="font-size: 0.72rem;">
                                            <i class="fa-regular fa-calendar me-1"></i>{{ $item->date_human }}
                                        </div>
                                    </td>

                                    {{-- Real Student Avatar & Info --}}
                                    <td class="text-start">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="student-avatar-box">
                                                @if ($item->user_photo)
                                                    <img src="{{ $item->user_photo }}" alt="{{ $item->user_name }}" class="js-avatar-img">
                                                    <span class="d-none">{{ $item->user_initials }}</span>
                                                @else
                                                    <span>{{ $item->user_initials }}</span>
                                                @endif
                                            </div>
                                            <div class="min-w-0">
                                                <div class="fw-bold text-dark small text-truncate" style="max-width: 175px;" title="{{ $item->user_name }}">
                                                    {{ $item->user_name }}
                                                </div>
                                                <div class="text-muted" style="font-size: 0.72rem;">
                                                    <i class="fa-solid fa-location-dot text-danger opacity-75 me-1"></i>{{ $item->country_name }}
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    {{-- Package / Gift & Coupon --}}
                                    <td class="text-center">
                                        <div class="fw-bold text-dark small mb-1">{{ $item->package_name }}</div>
                                        <div class="d-flex justify-content-center flex-wrap gap-1">
                                            @if ($item->is_gift)
                                                <span class="badge bg-purple-subtle text-primary border rounded-pill" style="background: #f3e8ff; color: #7e22ce !important; border-color: #e9d5ff !important; font-size: 0.68rem;">
                                                    بطاقة هدية 🎁
                                                </span>
                                            @endif
                                            @if ($item->coupon_code)
                                                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle rounded-pill font-monospace" style="font-size: 0.68rem;">
                                                    <i class="fa-solid fa-tag me-1"></i>{{ $item->coupon_code }}
                                                </span>
                                            @endif
                                        </div>
                                    </td>

                                    {{-- EGP Price Breakdown --}}
                                    <td class="text-center">
                                        @if ($item->discount_amount_egp_raw > 0)
                                            <div class="mb-1">
                                                <span class="price-before-pill">{{ $item->price_before_egp }} ج.م</span>
                                            </div>
                                        @endif
                                        <span class="price-after-pill">{{ $item->price_after_egp }} ج.م</span>
                                    </td>

                                    {{-- Local Collection --}}
                                    <td class="text-center">
                                        <div class="fw-bold text-dark small">
                                            {{ $item->amount_local }} <span class="text-muted">{{ $item->currency }}</span>
                                        </div>
                                    </td>

                                    {{-- Status --}}
                                    <td class="text-center">
                                        <span class="badge border rounded-pill px-3 py-2 fw-bold {{ $item->status_badge_class }}">
                                            {{ $item->status_label }}
                                        </span>
                                    </td>

                                    {{-- Actions --}}
                                    <td class="text-end">
                                        <button type="button"
                                            class="btn btn-sm btn-outline-success rounded-pill px-3 fw-bold js-open-dossier"
                                            data-order-id="{{ $item->order_id }}">
                                            <i class="fa-solid fa-file-invoice me-1"></i> التفاصيل
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Responsive Stacked Cards (d-block d-lg-none) --}}
                <div class="d-block d-lg-none p-3 bg-light bg-opacity-50">
                    @foreach ($orders as $order)
                        @php $item = $order->display; @endphp
                        <div class="mobile-order-card">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="fw-bold text-dark">#{{ $item->order_id }}</span>
                                        @if ($item->is_new)
                                            <span class="new-order-badge">جديد</span>
                                        @endif
                                    </div>
                                    @if ($item->transaction_id)
                                        <span class="tx-code mt-1">{{ $item->transaction_id }}</span>
                                    @endif
                                </div>
                                <span class="badge border rounded-pill px-2 py-1 fw-bold {{ $item->status_badge_class }}">
                                    {{ $item->status_label }}
                                </span>
                            </div>

                            <div class="d-flex align-items-center gap-2 p-2 rounded-3 bg-light mb-2">
                                <div class="student-avatar-box">
                                    @if ($item->user_photo)
                                        <img src="{{ $item->user_photo }}" alt="{{ $item->user_name }}" class="js-avatar-img">
                                        <span class="d-none">{{ $item->user_initials }}</span>
                                    @else
                                        <span>{{ $item->user_initials }}</span>
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    <div class="fw-bold text-dark small text-truncate">{{ $item->user_name }}</div>
                                    <div class="text-muted" style="font-size: 0.72rem;">
                                        {{ $item->country_name }} &bull; {{ $item->date_human }}
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 px-1">
                                <div>
                                    <div class="fw-bold small text-dark">{{ $item->package_name }}</div>
                                    @if ($item->is_gift)
                                        <span class="badge rounded-pill" style="background: #f3e8ff; color: #7e22ce; font-size: 0.68rem;">بطاقة هدية 🎁</span>
                                    @endif
                                    @if ($item->coupon_code)
                                        <span class="badge bg-info-subtle text-info-emphasis rounded-pill font-monospace" style="font-size: 0.68rem;">{{ $item->coupon_code }}</span>
                                    @endif
                                </div>
                                <div class="text-end">
                                    <div class="fw-bold text-success small">{{ $item->price_after_egp }} ج.م</div>
                                    <small class="text-muted">{{ $item->amount_local }} {{ $item->currency }}</small>
                                </div>
                            </div>

                            <button type="button"
                                class="btn btn-sm btn-outline-success rounded-pill w-100 fw-bold js-open-dossier"
                                data-order-id="{{ $item->order_id }}">
                                <i class="fa-solid fa-file-invoice me-1"></i> عرض الفاتورة والتفاصيل
                            </button>
                        </div>
                    @endforeach
                </div>

                {{-- Professional Pagination Footer --}}
                <div class="p-3 border-top bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="small text-muted fw-bold">
                        عرض {{ number_format($orders->firstItem()) }} - {{ number_format($orders->lastItem()) }}
                        من إجمالي {{ number_format($orders->total()) }} عملية
                        <span class="badge bg-light text-dark border rounded-pill ms-2">{{ $perPage }} / صفحة</span>
                    </div>
                    <div class="laravel-pagination">
                        {{ $orders->links('pagination::bootstrap-5') }}
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection

{{-- PRINTABLE INVOICE / DOSSIER MODAL STRICTLY OUTSIDE TABLE / LOOPS --}}
@section('modals')
    <div class="modal fade" id="dossierModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">

                <div class="modal-profile-header">
                    <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3 shadow-none"
                        data-bs-dismiss="modal" aria-label="Close"></button>
                    <span id="m-modalStatusBadge" class="modal-status-badge"></span>
                </div>

                <div class="modal-body p-0 pb-4 bg-white">
                    <div class="avatar-overlap">
                        <div class="modal-avatar-circle" id="m-avatar-container"></div>
                        <h5 class="fw-bold mt-2 mb-1 text-dark" id="m-name"></h5>
                        <div class="d-flex justify-content-center flex-wrap gap-2">
                            <span class="badge bg-light text-dark border rounded-pill px-3 py-1">
                                رقم الطلب: <span class="font-monospace text-success fw-bold" id="m-orderId">#</span>
                            </span>
                            <span class="badge bg-light text-dark border rounded-pill px-3 py-1">
                                معرف المستخدم: <span class="font-monospace text-primary fw-bold" id="m-userId">#</span>
                            </span>
                        </div>
                    </div>

                    <div class="px-4">
                        <div class="row g-3">
                            {{-- Customer Card --}}
                            <div class="col-12 col-lg-5">
                                <div class="detail-card">
                                    <h6 class="detail-card-title"><i class="fa-solid fa-user text-success"></i> بيانات العميل</h6>
                                    <div class="mb-2">
                                        <span class="info-label">البريد الإلكتروني</span>
                                        <span class="info-value" id="m-email">—</span>
                                    </div>
                                    <div class="mb-2">
                                        <span class="info-label">رقم الهاتف</span>
                                        <span class="info-value" id="m-phone" dir="ltr">—</span>
                                    </div>
                                    <div>
                                        <span class="info-label">الدولة</span>
                                        <span class="info-value"><i class="fa-solid fa-location-dot text-danger me-1"></i> <span id="m-country">—</span></span>
                                    </div>
                                </div>
                            </div>

                            {{-- Financial Breakdown Card --}}
                            <div class="col-12 col-lg-7">
                                <div class="detail-card highlight-card">
                                    <h6 class="detail-card-title"><i class="fa-solid fa-sack-dollar text-success"></i> التحليل المالي للفاتورة</h6>

                                    <div id="m-unpaidWarning" class="alert alert-warning border-warning d-none mb-3 py-2 px-3 small">
                                        <i class="fa-solid fa-triangle-exclamation me-1 text-warning"></i>
                                        <strong>تنبيه:</strong> هذه المعاملة <span id="m-unpaidStatusText" class="text-danger fw-bold"></span>، ولم يتم تحصيل المبلغ الفعلي.
                                    </div>

                                    <div class="row g-3">
                                        <div class="col-6">
                                            <span class="info-label">السعر قبل الخصم (ج.م)</span>
                                            <span class="info-value fs-6 text-dark" id="m-pkgPrice">0.00 ج.م</span>
                                        </div>
                                        <div class="col-6">
                                            <span class="info-label">الصافي المطلوب (ج.م)</span>
                                            <span class="info-value fs-5 text-success" id="m-netEGP">0.00 ج.م</span>
                                        </div>
                                        <div class="col-6">
                                            <span class="info-label">المبلغ بالعملة المحلية</span>
                                            <span class="info-value" id="m-localPaid">—</span>
                                        </div>
                                        <div class="col-6">
                                            <span class="info-label">معامل التحويل</span>
                                            <span class="info-value text-primary font-monospace small" id="m-rate">—</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Package / Gift Details Card --}}
                            <div class="col-12">
                                <div class="detail-card border-start border-4 border-success">
                                    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                                        <h6 class="detail-card-title m-0"><i class="fa-solid fa-box-open text-success"></i> تفاصيل الباقة / الطلب</h6>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="badge rounded-pill d-none px-3 py-1" id="m-giftBadge" style="background: #f3e8ff; color: #7e22ce;">بطاقة هدية 🎁</span>
                                            <span class="badge bg-success-subtle text-success fs-6 px-3 py-1 rounded-pill" id="m-pkgName"></span>
                                        </div>
                                    </div>

                                    <div class="row g-3 text-center">
                                        <div class="col-4 border-end">
                                            <span class="info-label">الدقائق الأساسية</span>
                                            <span class="info-value"><span id="m-pkgBaseMins">0</span> د</span>
                                        </div>
                                        <div class="col-4 border-end">
                                            <span class="info-label">الدقائق الإضافية</span>
                                            <span class="info-value text-success"><span id="m-pkgBonusMins">0</span> د</span>
                                        </div>
                                        <div class="col-4">
                                            <span class="info-label">مدة الصلاحية</span>
                                            <span class="info-value"><span id="m-pkgValidity">0</span> يوم</span>
                                        </div>
                                    </div>

                                    <div id="m-giftMetaBox" class="alert alert-light border mt-3 mb-0 py-2 px-3 small d-none">
                                        <div class="d-flex flex-wrap gap-3">
                                            <span><strong>المستلم:</strong> <span id="m-giftRecipient">—</span></span>
                                            <span><strong>المناسبة:</strong> <span id="m-giftOccasion">—</span></span>
                                            <span><strong>كود الهدية:</strong> <span class="font-monospace fw-bold text-primary" id="m-giftCode">—</span></span>
                                        </div>
                                    </div>

                                    <div class="mt-3 pt-2 border-top text-center">
                                        <span class="text-muted small" id="m-pkgDesc"></span>
                                    </div>
                                </div>
                            </div>

                            {{-- Coupon & Savings Card (Computed Strictly From Raw Numbers) --}}
                            <div class="col-12 d-none" id="m-couponBox">
                                <div class="modal-coupon-box">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="bg-white p-2 rounded-circle shadow-sm text-primary" style="width: 40px; height: 40px; display:flex; align-items:center; justify-content:center;">
                                            <i class="fa-solid fa-tag"></i>
                                        </div>
                                        <div>
                                            <span class="info-label mb-0">تفاصيل الخصم</span>
                                            <div class="info-value font-monospace" id="m-couponCode"></div>
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <span class="info-label mb-0">قيمة الخصم الفعلي</span>
                                        <span class="fw-bold text-danger fs-5" id="m-savings"></span>
                                    </div>
                                </div>
                            </div>

                            {{-- Technical Gateway Card --}}
                            <div class="col-12">
                                <div class="detail-card">
                                    <div class="row text-center g-3">
                                        <div class="col-sm-4 border-end">
                                            <span class="info-label">رقم المعاملة (Transaction)</span>
                                            <div class="tx-code mt-1" id="m-txId" style="max-width: 100%;">—</div>
                                        </div>
                                        <div class="col-sm-4 border-end">
                                            <span class="info-label" id="m-gatewayTitle">بوابة الدفع</span>
                                            <div class="info-value font-monospace small mt-1" id="m-gatewayRef">—</div>
                                        </div>
                                        <div class="col-sm-4">
                                            <span class="info-label">توقيت العملية</span>
                                            <div class="info-value small mt-1" id="m-date">—</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-0 px-4 py-3 bg-light justify-content-between">
                    <button type="button" class="btn btn-light rounded-pill px-4 fw-bold border" data-bs-dismiss="modal">إغلاق</button>
                    <button type="button" class="btn btn-dark rounded-pill px-4 fw-bold shadow-sm" onclick="window.print()">
                        <i class="fa-solid fa-print me-2"></i> طباعة الفاتورة
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        (function () {
            const ORDERS_MAP = @js($ordersPayload ?? []);

            function escapeHtml(value) {
                return String(value ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            }

            function getOrder(id) {
                return ORDERS_MAP[String(id)] || ORDERS_MAP[Number(id)] || null;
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

            function openDossierModal(orderId) {
                const order = getOrder(orderId);
                if (!order) return;

                // Status badge & unpaid warning
                const statusBadge = document.getElementById('m-modalStatusBadge');
                const unpaidWarning = document.getElementById('m-unpaidWarning');
                const unpaidStatusText = document.getElementById('m-unpaidStatusText');

                if (order.status === 'paid') {
                    statusBadge.className = 'badge rounded-pill px-3 py-2 modal-status-badge bg-success text-white shadow-sm';
                    statusBadge.innerHTML = '<i class="fa-solid fa-circle-check me-1"></i> مدفوعة بنجاح';
                    unpaidWarning.classList.add('d-none');
                } else {
                    const isPending = order.status === 'pending';
                    statusBadge.className = `badge rounded-pill px-3 py-2 modal-status-badge shadow-sm ${isPending ? 'bg-warning text-dark' : 'bg-danger text-white'}`;
                    statusBadge.innerHTML = `<i class="fa-solid fa-circle-exclamation me-1"></i> ${isPending ? 'قيد الانتظار' : 'عملية فاشلة'}`;
                    unpaidWarning.classList.remove('d-none');
                    unpaidStatusText.textContent = isPending ? 'قيد الانتظار ولم تكتمل' : 'فاشلة أو ملغاة';
                }

                // Real avatar with graceful fallback
                const avatarBox = document.getElementById('m-avatar-container');
                if (order.user_photo) {
                    avatarBox.innerHTML = `<img src="${escapeHtml(order.user_photo)}" alt="${escapeHtml(order.user_name)}" class="js-avatar-img"><span class="d-none">${escapeHtml(order.user_initials)}</span>`;
                    attachAvatarFallback(avatarBox);
                } else {
                    avatarBox.innerHTML = `<span>${escapeHtml(order.user_initials)}</span>`;
                }

                // Identity
                document.getElementById('m-name').textContent = order.user_name;
                document.getElementById('m-orderId').textContent = `#${order.order_id}`;
                document.getElementById('m-userId').textContent = `#${order.user_id}`;
                document.getElementById('m-email').textContent = order.user_email || '—';
                document.getElementById('m-phone').textContent = order.user_phone || 'غير مسجل';
                document.getElementById('m-country').textContent = order.country_name;

                // Financials (formatted strings from backend + raw numeric calculations!)
                document.getElementById('m-pkgPrice').textContent = `${order.price_before_egp} ج.م`;
                document.getElementById('m-netEGP').textContent = `${order.price_after_egp} ج.م`;
                document.getElementById('m-localPaid').textContent = `${order.amount_local} ${order.currency}`;
                document.getElementById('m-rate').textContent = `1 ج.م = ${order.exchange_rate_raw} ${order.currency}`;

                // Package / Gift details
                document.getElementById('m-pkgName').textContent = order.package_name;
                document.getElementById('m-pkgBaseMins').textContent = order.package_base_minutes;
                document.getElementById('m-pkgBonusMins').textContent = order.package_bonus_minutes;
                document.getElementById('m-pkgValidity').textContent = order.package_validity_days;
                document.getElementById('m-pkgDesc').textContent = order.package_description || '—';

                const giftBadge = document.getElementById('m-giftBadge');
                const giftMetaBox = document.getElementById('m-giftMetaBox');
                if (order.is_gift) {
                    giftBadge.classList.remove('d-none');
                    giftMetaBox.classList.remove('d-none');
                    document.getElementById('m-giftRecipient').textContent = order.gift_recipient || '—';
                    document.getElementById('m-giftOccasion').textContent = order.gift_occasion || '—';
                    document.getElementById('m-giftCode').textContent = order.gift_coupon_code || 'قيد الإصدار';
                } else {
                    giftBadge.classList.add('d-none');
                    giftMetaBox.classList.add('d-none');
                }

                // Coupon & savings using strictly RAW numeric values (safe for >= 1,000 EGP!)
                const couponBox = document.getElementById('m-couponBox');
                const discountRaw = Number(order.discount_amount_egp_raw || 0);
                const percentRaw = Number(order.discount_percent_raw || 0);

                if (discountRaw > 0 || order.coupon_code) {
                    couponBox.classList.remove('d-none');
                    const label = order.coupon_code
                        ? `كوبون: ${order.coupon_code} (${percentRaw}%)`
                        : `خصم باقة / عرض (${percentRaw}%)`;
                    document.getElementById('m-couponCode').textContent = label;
                    document.getElementById('m-savings').textContent = `-${order.discount_amount_egp} ج.م`;
                } else {
                    couponBox.classList.add('d-none');
                }

                // Technical payment metadata (dynamic gateway label)
                document.getElementById('m-txId').textContent = order.transaction_id || `#${order.order_id}`;
                document.getElementById('m-gatewayTitle').textContent = `بوابة الدفع (${order.gateway_label})`;
                document.getElementById('m-gatewayRef').textContent = order.paymob_order_id || order.transaction_id || order.gateway_label;
                document.getElementById('m-date').textContent = order.date_human;

                bootstrap.Modal.getOrCreateInstance(document.getElementById('dossierModal')).show();
            }

            document.addEventListener('DOMContentLoaded', () => {
                setTimeout(() => {
                    document.querySelectorAll('.custom-toast').forEach(toast => {
                        toast.style.animation = 'slideOutRight 0.4s ease forwards';
                        setTimeout(() => toast.remove(), 400);
                    });
                }, 5000);

                attachAvatarFallback(document);

                const form = document.getElementById('subscriptionsFilterForm');

                document.querySelectorAll('.js-status-pill').forEach(btn => {
                    btn.addEventListener('click', () => {
                        document.getElementById('statusFilterInput').value = btn.dataset.status || 'all';
                        form.submit();
                    });
                });

                document.querySelectorAll('.js-period-pill').forEach(btn => {
                    btn.addEventListener('click', () => {
                        document.getElementById('periodFilterInput').value = btn.dataset.period || 'all';
                        document.getElementById('fromDate').value = '';
                        document.getElementById('toDate').value = '';
                        form.submit();
                    });
                });

                document.querySelectorAll('.js-date-input').forEach(input => {
                    input.addEventListener('change', () => {
                        document.getElementById('periodFilterInput').value = 'all';
                    });
                });

                document.querySelectorAll('.js-auto-submit').forEach(el => {
                    el.addEventListener('change', () => form.submit());
                });

                document.querySelectorAll('.js-open-dossier').forEach(btn => {
                    btn.addEventListener('click', () => openDossierModal(btn.dataset.orderId));
                });
            });
        })();
    </script>
@endsection
