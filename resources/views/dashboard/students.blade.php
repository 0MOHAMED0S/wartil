@extends('dashboard.layouts.master')

@section('styles')
    <link rel="stylesheet" href="{{ asset('dashboard/css/tracks.css') }}">
    <style>
        /* --- التصميم العام --- */
        .student-avatar {
            width: 42px;
            height: 42px;
            object-fit: cover;
            background-color: #f0fdfa;
            color: #2d8a74;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            flex-shrink: 0;
            border: 1px solid #ccfbf1;
        }

        .table-card {
            border-radius: 16px;
            overflow: hidden;
            border: 1px solid #edf2f7;
            box-shadow: 0 6px 16px -4px rgba(15, 23, 42, 0.04);
        }

        .table-hover tbody tr:hover {
            background-color: #f8fafc;
        }

        .action-btn {
            width: 34px;
            height: 34px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 9px;
            transition: all 0.2s;
            border: 1px solid #f1f5f9;
            background: #ffffff;
        }

        .action-btn:hover {
            background-color: #f0fdfa;
            border-color: #2d8a74;
            transform: translateY(-2px);
        }

        .kpi-card {
            background: #ffffff;
            border-radius: 16px;
            padding: 18px 20px;
            border: 1px solid #edf2f7;
            box-shadow: 0 6px 16px -4px rgba(15, 23, 42, 0.04);
            transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
            height: 100%;
        }

        .kpi-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 14px 24px -8px rgba(15, 23, 42, 0.08);
            border-color: rgba(45, 138, 116, 0.35);
        }

        .kpi-sub-pill {
            font-size: 0.72rem;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 999px;
            display: inline-block;
        }

        .filter-panel {
            background: #ffffff;
            border-radius: 16px;
            padding: 18px 20px;
            border: 1px solid #edf2f7;
            box-shadow: 0 4px 12px -4px rgba(15, 23, 42, 0.04);
            margin-bottom: 18px;
        }

        /* --- Smart Search Styles --- */
        .search-box {
            position: relative;
            min-width: 260px;
            flex-grow: 1;
        }

        .search-icon-wrapper {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            background: none;
            border: none;
            outline: none;
            padding: 0;
            transition: 0.25s;
        }

        .search-icon-wrapper:hover {
            color: #2d8a74;
            cursor: pointer;
        }

        .search-box input {
            padding-right: 40px;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            padding-top: 9px;
            padding-bottom: 9px;
            transition: 0.25s;
            width: 100%;
        }

        .search-box input:focus {
            border-color: #2d8a74;
            box-shadow: 0 0 0 3px rgba(45, 138, 116, 0.12);
            outline: none;
        }

        .search-hint {
            font-size: 0.72rem;
            position: absolute;
            bottom: -19px;
            right: 10px;
            font-weight: 600;
        }

        .filter-select {
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            padding: 8px 14px;
            font-size: 0.85rem;
            font-weight: 600;
            color: #334155;
            background-color: #f8fafc;
        }

        .filter-select:focus {
            border-color: #2d8a74;
            background-color: #ffffff;
            box-shadow: 0 0 0 3px rgba(45, 138, 116, 0.12);
        }

        /* --- تنسيق حقول الإدخال --- */
        .form-label {
            font-weight: 600;
            color: #475569;
            font-size: 0.85rem;
            margin-bottom: 0.4rem;
        }

        .custom-input {
            border: 1px solid #e2e8f0;
            border-radius: 10px !important;
            padding: 10px 14px;
            font-size: 0.92rem;
            background-color: #f8fafc;
            transition: all 0.25s ease;
        }

        .custom-input:focus {
            background-color: #ffffff;
            border-color: #2d8a74;
            box-shadow: 0 0 0 3px rgba(45, 138, 116, 0.12);
        }

        /* --- التنبيهات الثابتة --- */
        .fixed-alert-container {
            position: fixed;
            top: 25px;
            right: 25px;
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
            animation: slideInRight 0.45s cubic-bezier(0.68, -0.55, 0.265, 1.55);
            direction: rtl;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
        }

        .custom-toast.success { border-left-color: #2d8a74; }
        .custom-toast.error { border-left-color: #e11d48; }

        .toast-content {
            padding: 14px 16px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .toast-icon { font-size: 1.5rem; }
        .success .toast-icon { color: #2d8a74; }
        .error .toast-icon { color: #e11d48; }
        .toast-body { flex-grow: 1; text-align: right; }
        .toast-title { display: block; font-weight: 800; font-size: 0.88rem; color: #1e293b; }
        .toast-message { margin: 0; font-size: 0.8rem; color: #64748b; }
        .toast-close { background: none; border: none; font-size: 1.2rem; color: #94a3b8; cursor: pointer; order: -1; }

        .toast-progress {
            height: 3px;
            width: 100%;
            background: #f1f5f9;
            position: absolute;
            bottom: 0;
            right: 0;
        }

        .toast-progress::before {
            content: "";
            position: absolute;
            bottom: 0;
            right: 0;
            height: 100%;
            width: 100%;
        }

        .success .toast-progress::before { background: #2d8a74; animation: progressRun 5s linear forwards; }
        .error .toast-progress::before { background: #e11d48; animation: progressRun 5s linear forwards; }

        @keyframes progressRun {
            from { width: 100%; }
            to { width: 0%; }
        }

        @keyframes slideInRight {
            from { transform: translateX(120%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        @keyframes slideOutRight {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(120%); opacity: 0; }
        }

        /* --- تصميم أزرار الفلترة السريعة --- */
        .filter-scroll-wrapper {
            display: flex;
            gap: 8px;
            overflow-x: auto;
            padding-bottom: 4px;
            scrollbar-width: none;
            -webkit-overflow-scrolling: touch;
        }

        .filter-scroll-wrapper::-webkit-scrollbar { display: none; }

        .filter-badge {
            padding: 6px 15px;
            border-radius: 50px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            font-size: 0.84rem;
            font-weight: 700;
            color: #64748b;
            cursor: pointer;
            transition: all 0.2s;
            white-space: nowrap;
        }

        .filter-badge.active {
            background: #2d8a74;
            color: #ffffff;
            border-color: #2d8a74;
            box-shadow: 0 4px 10px rgba(45, 138, 116, 0.22);
        }

        .filter-badge:hover:not(.active) {
            border-color: #2d8a74;
            color: #2d8a74;
        }

        /* --- Gift Modal Header --- */
        .gift-card-header {
            background: linear-gradient(135deg, #2d8a74 0%, #1e5e4f 100%);
            border-radius: 20px 20px 0 0;
            padding: 28px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .gift-icon-anim {
            font-size: 3rem;
            color: #fde68a;
            text-shadow: 0 4px 10px rgba(0, 0, 0, 0.15);
            animation: bounce 2.2s infinite;
        }

        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% { transform: translateY(0); }
            40% { transform: translateY(-8px); }
            60% { transform: translateY(-4px); }
        }

        .gift-selection-box {
            border: 2px dashed #cbd5e1;
            border-radius: 14px;
            transition: all 0.25s;
        }

        .gift-selection-box:focus-within {
            border-color: #2d8a74;
            background-color: #f0fdfa;
        }

        /* --- Profile Modal --- */
        .profile-header-bg {
            background: linear-gradient(135deg, #2d8a74 0%, #1e5e4f 100%);
            height: 92px;
            border-radius: 20px 20px 0 0;
            position: relative;
        }

        .profile-avatar-wrapper {
            position: relative;
            margin-top: -46px;
            text-align: center;
            margin-bottom: 12px;
        }

        .profile-avatar-wrapper img,
        .profile-avatar-wrapper .student-avatar-large {
            width: 92px;
            height: 92px;
            border-radius: 50%;
            border: 4px solid #ffffff;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            object-fit: cover;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 2.2rem;
            font-weight: 800;
            background: linear-gradient(135deg, #f0fdfa, #ccfbf1);
            color: #1e5e4f;
        }

        .info-list-item {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin-bottom: 10px;
            padding: 9px 11px;
            border-radius: 10px;
            background: #f8fafc;
        }

        .info-list-icon {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            background: #ffffff;
            color: #2d8a74;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.03);
        }

        .info-list-content h6 {
            font-size: 0.7rem;
            color: #64748b;
            margin: 0 0 2px 0;
            font-weight: 700;
        }

        .info-list-content p {
            font-size: 0.88rem;
            color: #1e293b;
            font-weight: 600;
            margin: 0;
            word-break: break-word;
        }

        .mini-stat-box {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 10px 12px;
            text-align: center;
        }

        .mini-stat-box .num {
            font-size: 1.15rem;
            font-weight: 800;
            color: #1e293b;
            line-height: 1.1;
        }

        .mini-stat-box .lbl {
            font-size: 0.7rem;
            font-weight: 700;
            color: #64748b;
        }

        .package-scroll {
            max-height: 280px;
            overflow-y: auto;
            scrollbar-width: thin;
        }

        .package-scroll::-webkit-scrollbar { width: 4px; }
        .package-scroll::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }

        .bg-soft-primary { background-color: rgba(45, 138, 116, 0.12); color: #1e5e4f; }

        .stat-icon {
            width: 48px;
            height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .badge-new {
            background: linear-gradient(45deg, #2d8a74, #14b8a6);
            color: #ffffff;
            font-size: 0.62rem;
            padding: 2px 8px;
            border-radius: 999px;
            margin-right: 6px;
            font-weight: 700;
        }

        .hierarchy-badge {
            font-size: 0.68rem;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .stats-summary-card {
            background: linear-gradient(135deg, #2d8a74 0%, #1e5e4f 100%);
            color: #ffffff;
            border-radius: 22px;
            padding: 28px;
            position: relative;
            overflow: hidden;
        }

        .stats-summary-card::after {
            content: "\f501";
            font-family: "Font Awesome 6 Free";
            font-weight: 900;
            position: absolute;
            left: -15px;
            bottom: -20px;
            font-size: 140px;
            opacity: 0.1;
        }

        .stats-filter-box {
            background: #ffffff;
            border-radius: 20px;
            padding: 22px;
            border: 1px solid #edf2f7;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.04);
        }

        @media (max-width: 768px) {
            .search-box { min-width: 100%; }
            .modal-dialog { margin: 10px; }
            .fixed-alert-container { right: 10px; left: 10px; top: 10px; width: auto; max-width: none; }
        }
    </style>
@endsection

@section('title')
    <h5 class="m-0 fw-bold fs-5">إدارة الطلاب</h5>
@endsection

@section('content')
    @php
        $hasActiveFilters = request()->filled('search')
            || (request('country', 'all') !== 'all')
            || request()->filled('date')
            || (request('filter', 'all') !== 'all')
            || (request('balance_status', 'all') !== 'all')
            || (request('account_type', 'all') !== 'all')
            || (request('sort', 'latest') !== 'latest');
    @endphp

    <div class="fixed-alert-container">
        @if (session('success'))
            <div class="custom-toast success shadow-lg" role="alert">
                <div class="toast-content">
                    <button type="button" class="toast-close" onclick="this.closest('.custom-toast').remove()">&times;</button>
                    <div class="toast-body">
                        <span class="toast-title">تم بنجاح</span>
                        <p class="toast-message">{{ session('success') }}</p>
                    </div>
                    <div class="toast-icon"><i class="fa-solid fa-circle-check"></i></div>
                </div>
                <div class="toast-progress"></div>
            </div>
        @endif
        @if (session('error'))
            <div class="custom-toast error shadow-lg" role="alert">
                <div class="toast-content">
                    <button type="button" class="toast-close" onclick="this.closest('.custom-toast').remove()">&times;</button>
                    <div class="toast-body">
                        <span class="toast-title">خطأ في العملية</span>
                        <p class="toast-message">{{ session('error') }}</p>
                    </div>
                    <div class="toast-icon"><i class="fa-solid fa-circle-exclamation"></i></div>
                </div>
                <div class="toast-progress"></div>
            </div>
        @endif
        @if ($errors->any())
            <div class="custom-toast error shadow-lg" role="alert">
                <div class="toast-content">
                    <button type="button" class="toast-close" onclick="this.closest('.custom-toast').remove()">&times;</button>
                    <div class="toast-body">
                        <span class="toast-title">تحقق من المدخلات</span>
                        <p class="toast-message">{{ $errors->first() }}</p>
                    </div>
                    <div class="toast-icon"><i class="fa-solid fa-triangle-exclamation"></i></div>
                </div>
                <div class="toast-progress"></div>
            </div>
        @endif
    </div>

    <div class="container-fluid p-3 p-md-4">
        {{-- 1. كروت الإحصائيات العلوية الدقيقة --}}
        <div class="row g-3 mb-4">
            <div class="col-12 col-md-6 col-xl-3">
                <div class="kpi-card d-flex align-items-center justify-content-between gap-3">
                    <div class="text-start">
                        <small class="text-muted fw-bold d-block mb-1">إجمالي الطلاب</small>
                        <h4 class="m-0 fw-bold text-dark">{{ number_format($totalStudents) }}</h4>
                        <div class="mt-2 d-flex flex-wrap gap-1">
                            <span class="kpi-sub-pill bg-success-subtle text-success">اليوم +{{ number_format($newStudentsToday) }}</span>
                            <span class="kpi-sub-pill bg-info-subtle text-primary">الشهر +{{ number_format($newStudentsThisMonth) }}</span>
                        </div>
                    </div>
                    <div class="stat-icon bg-primary bg-opacity-10 text-primary rounded-4">
                        <i class="fa-solid fa-user-graduate fs-4"></i>
                    </div>
                </div>
            </div>

            <div class="col-12 col-md-6 col-xl-3">
                <div class="kpi-card d-flex align-items-center justify-content-between gap-3">
                    <div class="text-start">
                        <small class="text-muted fw-bold d-block mb-1">دقائق الرصيد النشطة</small>
                        <h4 class="m-0 fw-bold text-dark">{{ is_numeric($totalMinutesRegistered) ? number_format($totalMinutesRegistered) : $totalMinutesRegistered }}</h4>
                        <small class="text-muted d-block mt-2" style="font-size: 0.72rem;">رصيد صالح وغير منتهي فقط</small>
                    </div>
                    <div class="stat-icon bg-warning bg-opacity-10 text-warning rounded-4">
                        <i class="fa-solid fa-hourglass-half fs-4"></i>
                    </div>
                </div>
            </div>

            <div class="col-12 col-md-6 col-xl-3">
                <div class="kpi-card d-flex align-items-center justify-content-between gap-3">
                    <div class="text-start">
                        <small class="text-muted fw-bold d-block mb-1">باقات هدايا الإدارة</small>
                        <h4 class="m-0 fw-bold text-dark">{{ number_format($totalGifts) }}</h4>
                        <small class="text-muted d-block mt-2" style="font-size: 0.72rem;">دون احتساب الدقائق الترحيبية</small>
                    </div>
                    <div class="stat-icon bg-danger bg-opacity-10 text-danger rounded-4">
                        <i class="fa-solid fa-gift fs-4"></i>
                    </div>
                </div>
            </div>

            <div class="col-12 col-md-6 col-xl-3">
                <div class="kpi-card d-flex align-items-center justify-content-between gap-3">
                    <div class="text-start">
                        <small class="text-muted fw-bold d-block mb-1">اشتراكات نشطة حالياً</small>
                        <h4 class="m-0 fw-bold text-dark">{{ number_format($activePackagesCount) }}</h4>
                        <small class="text-muted d-block mt-2" style="font-size: 0.72rem;">باقات غير منتهية برصيد &gt; 0</small>
                    </div>
                    <div class="stat-icon bg-success bg-opacity-10 text-success rounded-4">
                        <i class="fa-solid fa-box-open fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        {{-- 2. لوحة البحث والفلترة المرنة --}}
        <form action="{{ route('admin.students') }}" method="GET" id="searchFilterForm" class="filter-panel">
            <input type="hidden" name="filter" id="filterInput" value="{{ request('filter', 'all') }}">

            {{-- الفلاتر السريعة (الباقات والهدايا) --}}
            <div class="filter-scroll-wrapper mb-3" id="filterButtons">
                <button type="button" class="filter-badge js-quick-filter {{ request('filter', 'all') === 'all' ? 'active' : '' }}"
                    data-filter="all">الكل</button>
                <button type="button" class="filter-badge js-quick-filter {{ request('filter') === 'gift' ? 'active' : '' }}"
                    data-filter="gift">باقات هدايا الإدارة 🎁</button>
                @foreach ($allPackages as $pkg)
                    <button type="button"
                        class="filter-badge js-quick-filter {{ request('filter') === 'pkg-' . $pkg->name ? 'active' : '' }}"
                        data-filter="pkg-{{ $pkg->name }}">{{ $pkg->name }}</button>
                @endforeach
            </div>

            {{-- صف الفلاتر والبحث --}}
            <div class="row g-2 align-items-center">
                <div class="col-12 col-lg-4">
                    <div class="search-box">
                        <button type="submit" class="search-icon-wrapper" id="searchIcon" title="بحث">
                            <i class="fa-solid fa-search"></i>
                        </button>
                        <input type="text" name="search" id="searchInput" class="form-control bg-white"
                            placeholder="ابحث بالاسم، الهاتف، الإيميل واضغط Enter..." value="{{ request('search') }}">
                        <div id="searchHint" class="search-hint" style="display: none;"></div>
                    </div>
                </div>

                <div class="col-6 col-md-4 col-lg-2">
                    <select name="country" id="countryFilter" class="form-select filter-select js-auto-submit">
                        <option value="all" {{ request('country', 'all') === 'all' ? 'selected' : '' }}>كل الدول</option>
                        @foreach ($countries as $c)
                            <option value="{{ $c->name }}" {{ request('country') === $c->name ? 'selected' : '' }}>
                                {{ $c->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-4 col-lg-2">
                    <select name="balance_status" id="balanceStatusFilter" class="form-select filter-select js-auto-submit">
                        <option value="all" {{ request('balance_status', 'all') === 'all' ? 'selected' : '' }}>حالة الرصيد: الكل</option>
                        <option value="has_balance" {{ request('balance_status') === 'has_balance' ? 'selected' : '' }}>لديه رصيد نشط</option>
                        <option value="zero_balance" {{ request('balance_status') === 'zero_balance' ? 'selected' : '' }}>رصيد صفر</option>
                    </select>
                </div>

                <div class="col-6 col-md-4 col-lg-2">
                    <select name="account_type" id="accountTypeFilter" class="form-select filter-select js-auto-submit">
                        <option value="all" {{ request('account_type', 'all') === 'all' ? 'selected' : '' }}>نوع الحساب: الكل</option>
                        <option value="independent" {{ request('account_type') === 'independent' ? 'selected' : '' }}>طالب مستقل</option>
                        <option value="parent" {{ request('account_type') === 'parent' ? 'selected' : '' }}>ولي أمر</option>
                        <option value="dependent" {{ request('account_type') === 'dependent' ? 'selected' : '' }}>تابع</option>
                    </select>
                </div>

                <div class="col-6 col-md-4 col-lg-2">
                    <select name="sort" id="sortFilter" class="form-select filter-select js-auto-submit">
                        <option value="latest" {{ request('sort', 'latest') === 'latest' ? 'selected' : '' }}>الأحدث تسجيلاً</option>
                        <option value="oldest" {{ request('sort') === 'oldest' ? 'selected' : '' }}>الأقدم تسجيلاً</option>
                        <option value="most_minutes" {{ request('sort') === 'most_minutes' ? 'selected' : '' }}>الأكثر دقائق</option>
                        <option value="name_asc" {{ request('sort') === 'name_asc' ? 'selected' : '' }}>الاسم (أ - ي)</option>
                    </select>
                </div>

                <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top mt-3">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <h6 class="fw-bold m-0 text-dark">قائمة الطلاب</h6>
                        <span class="badge bg-soft-primary rounded-pill px-3 py-2" id="resultsCount">
                            {{ method_exists($students, 'total') ? number_format($students->total()) : $students->count() }} نتيجة
                        </span>

                        <div class="d-inline-flex align-items-center gap-1">
                            <label for="joinDateFilter" class="small text-muted fw-bold mb-0 ms-1">تاريخ الانضمام:</label>
                            <input type="date" name="date" id="joinDateFilter"
                                class="form-control form-control-sm filter-select py-1 js-auto-submit"
                                style="width: 155px;" value="{{ request('date') }}">
                        </div>

                        @if ($hasActiveFilters)
                            <a href="{{ route('admin.students') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-bold">
                                <i class="fa-solid fa-rotate-left me-1"></i> إعادة ضبط الفلاتر
                            </a>
                        @endif
                    </div>

                    @canPerm('students', 'export')
                        <div class="d-flex align-items-center gap-2">
                            @if (Route::has('admin.students.export'))
                                <a href="{{ route('admin.students.export', request()->query()) }}" class="btn btn-outline-success btn-sm rounded-pill px-3 fw-bold">
                                    <i class="fa-solid fa-file-csv me-1"></i> تصدير CSV
                                </a>
                            @endif
                            @if (Route::has('admin.students.export.pdf'))
                                <a href="{{ route('admin.students.export.pdf', request()->query()) }}" class="btn btn-outline-danger btn-sm rounded-pill px-3 fw-bold">
                                    <i class="fa-solid fa-file-pdf me-1"></i> تصدير PDF
                                </a>
                            @endif
                        </div>
                    @endcanPerm
                </div>
            </div>
        </form>

        {{-- 3. جدول الطلاب المحسّن والآمن ضد XSS --}}
        <div class="card table-card border-0 shadow-sm mb-5">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="studentsTable" style="min-width: 900px;">
                        <thead class="bg-light">
                            <tr>
                                <th class="p-3 text-muted small fw-bold border-0 text-start">الطالب ونوع الحساب</th>
                                <th class="p-3 text-muted small fw-bold border-0 text-start">الاتصال</th>
                                <th class="p-3 text-muted small fw-bold border-0 text-start">الباقة النشطة</th>
                                <th class="p-3 text-muted small fw-bold border-0 text-center">الرصيد النشط</th>
                                <th class="p-3 text-muted small fw-bold border-0 text-center">الجلسات المكتملة</th>
                                <th class="p-3 text-muted small fw-bold border-0 text-end">إجراءات</th>
                            </tr>
                        </thead>
                        <tbody id="studentsTableBody">
                            @forelse($students as $student)
                                @php
                                    $extraActivePackages = $student->active_packages_count > 1
                                        ? ' +' . ($student->active_packages_count - 1)
                                        : '';
                                    $isNewToday = $student->created_at ? \Carbon\Carbon::parse($student->created_at)->isToday() : false;
                                    $totalSessionsCompleted = $student->completed_calls_count + $student->completed_bookings_count;
                                @endphp
                                <tr class="student-row">
                                    <td class="p-3 border-bottom-0 text-start">
                                        <div class="d-flex align-items-center">
                                            @if ($student->profile_image)
                                                <img src="{{ $student->profile_image }}" alt="{{ $student->name }}"
                                                    class="student-avatar rounded-circle me-3 shadow-sm">
                                            @else
                                                <div class="student-avatar rounded-circle me-3">
                                                    {{ $student->avatar_initials }}
                                                </div>
                                            @endif
                                            <div class="mx-2 text-start">
                                                <h6 class="m-0 fw-bold text-dark d-flex align-items-center flex-wrap gap-1" style="font-size: 0.92rem;">
                                                    <span>{{ $student->name }}</span>
                                                    @if ($isNewToday)
                                                        <span class="badge-new">جديد</span>
                                                    @endif
                                                </h6>
                                                <div class="d-flex flex-wrap align-items-center gap-1 mt-1">
                                                    <small class="text-muted" style="font-size: 0.74rem;">
                                                        #{{ 1000 + $student->id }} | {{ $student->country_name }}
                                                    </small>
                                                    @if ($student->is_dependent)
                                                        <span class="hierarchy-badge bg-info-subtle text-info-emphasis">
                                                            <i class="fa-solid fa-child"></i>
                                                            تابع لـ {{ $student->parent_name ?? 'ولي أمر' }}
                                                        </span>
                                                    @elseif ($student->dependents_count > 0)
                                                        <span class="hierarchy-badge bg-primary-subtle text-primary">
                                                            <i class="fa-solid fa-people-roof"></i>
                                                            ولي أمر ({{ $student->dependents_count }} تابع)
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="p-3 border-bottom-0 text-start">
                                        <div class="d-flex flex-column text-start">
                                            <small class="mb-1 text-muted">
                                                <i class="fa-solid fa-envelope me-1"></i> {{ $student->email }}
                                            </small>
                                            <small class="text-muted">
                                                <i class="fa-solid fa-phone me-1"></i>
                                                <span dir="ltr">{{ $student->phone }}</span>
                                            </small>
                                        </div>
                                    </td>

                                    <td class="p-3 border-bottom-0 text-start">
                                        <span class="badge {{ $student->package_name === 'لا يوجد باقة' ? 'bg-secondary text-secondary' : 'bg-success text-success' }} bg-opacity-10 px-3 py-2 rounded-pill fw-bold"
                                            style="font-size: 0.75rem;">
                                            <i class="fa-solid fa-box-open me-1"></i>
                                            {{ $student->package_name }}{{ $extraActivePackages }}
                                        </span>
                                    </td>

                                    <td class="p-3 border-bottom-0 text-center">
                                        @if (is_numeric($student->total_minutes))
                                            <span class="fw-bold {{ $student->total_minutes > 0 ? 'text-dark' : 'text-danger' }}">
                                                {{ number_format($student->total_minutes) }}
                                            </span>
                                            <small class="text-muted d-block" style="font-size: 0.7rem;">دقيقة نشطة</small>
                                        @else
                                            <span class="badge bg-secondary-subtle text-secondary rounded-pill px-2 py-1">{{ $student->total_minutes }}</span>
                                        @endif
                                    </td>

                                    <td class="p-3 border-bottom-0 text-center">
                                        <span class="fw-bold text-dark">{{ number_format($totalSessionsCompleted) }}</span>
                                        <small class="text-muted d-block" style="font-size: 0.7rem;">
                                            {{ $student->completed_calls_count }} فوري / {{ $student->completed_bookings_count }} مجدول
                                        </small>
                                    </td>

                                    <td class="p-3 border-bottom-0 text-end">
                                        <div class="d-flex justify-content-end gap-1">
                                            <button type="button" class="action-btn text-secondary js-view-student"
                                                data-student-id="{{ $student->id }}" title="عرض الملف 360°">
                                                <i class="fa-solid fa-eye"></i>
                                            </button>
                                            @canPerm('students', 'edit')
                                                <button type="button" class="action-btn text-primary js-edit-student"
                                                    data-student-id="{{ $student->id }}" title="تعديل البيانات">
                                                    <i class="fa-solid fa-pen"></i>
                                                </button>
                                                <button type="button" class="action-btn text-warning js-gift-student"
                                                    data-student-id="{{ $student->id }}" title="إهداء باقة">
                                                    <i class="fa-solid fa-gift"></i>
                                                </button>
                                            @endcanPerm
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">
                                        <i class="fa-solid fa-magnifying-glass fs-2 mb-3 d-block opacity-25"></i>
                                        <h6 class="fw-bold">لا توجد نتائج تطابق بحثك</h6>
                                        <p class="small mb-2">الرجاء تعديل الفلاتر أو البحث بكلمة أخرى.</p>
                                        <a href="{{ route('admin.students') }}" class="btn btn-outline-success btn-sm rounded-pill px-4">
                                            عرض كل الطلاب
                                        </a>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="p-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                    @if (method_exists($students, 'firstItem') && method_exists($students, 'lastItem') && $students->total() > 0)
                        <small class="text-muted fw-bold">
                            عرض {{ $students->firstItem() }} - {{ $students->lastItem() }} من {{ number_format($students->total()) }} طالب
                        </small>
                    @else
                        <small class="text-muted">0 نتائج</small>
                    @endif
                    <div class="laravel-pagination">
                        @if (method_exists($students, 'links'))
                            {{ $students->links('pagination::bootstrap-5') }}
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- 4. قسم تحليلات التسجيل (يعتمد على SQL Grouped Counts خفيف الوزن) --}}
        <div class="row g-4 mb-5">
            <div class="col-12 col-xl-5">
                <div class="stats-summary-card h-100 shadow-lg border-0">
                    <div class="d-flex justify-content-between align-items-start mb-4">
                        <div>
                            <h6 class="text-white text-opacity-75 fw-bold mb-1">تحليل التسجيلات</h6>
                            <h2 class="text-white fw-bold mb-0">إحصائيات الطلاب</h2>
                        </div>
                        <div class="bg-white bg-opacity-25 p-2 rounded-3 text-white">
                            <i class="fa-solid fa-chart-line fs-4"></i>
                        </div>
                    </div>
                    <div class="display-stats py-3">
                        <h1 class="fw-bold text-white mb-2" id="filteredStudentsDisplay">
                            {{ number_format($totalStudents) }} <small class="fs-4">طالب</small>
                        </h1>
                        <span class="badge bg-white bg-opacity-25 rounded-pill text-white border-0 py-2 px-3" id="statsDateLabel">
                            الفترة: كافة الأوقات
                        </span>
                    </div>
                </div>
            </div>

            <div class="col-12 col-xl-7">
                <div class="stats-filter-box h-100">
                    <h6 class="fw-bold mb-4 text-dark d-flex align-items-center gap-2">
                        <i class="fa-solid fa-calendar-days text-success"></i> تتبع نشاط التسجيل
                    </h6>
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-bold" for="statsFromDate">من تاريخ</label>
                            <input type="date" id="statsFromDate" class="form-control custom-input">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-bold" for="statsToDate">إلى تاريخ</label>
                            <input type="date" id="statsToDate" class="form-control custom-input">
                        </div>
                        <div class="col-12 mt-4">
                            <label class="form-label fw-bold d-block mb-3">اختصارات زمنية</label>
                            <div class="filter-scroll-wrapper">
                                <button type="button" class="btn btn-light rounded-pill px-4 fw-bold small text-muted border quick-stat-btn"
                                    data-period="today">اليوم</button>
                                <button type="button" class="btn btn-light rounded-pill px-4 fw-bold small text-muted border quick-stat-btn"
                                    data-period="month">هذا الشهر</button>
                                <button type="button" class="btn btn-light rounded-pill px-4 fw-bold small text-muted border quick-stat-btn"
                                    data-period="lastMonth">الشهر الماضي</button>
                                <button type="button" class="btn btn-success rounded-pill px-4 fw-bold small text-white border quick-stat-btn active-all"
                                    data-period="all">كل الأوقات</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- MODALS --}}

    {{-- 1. مودال عرض التفاصيل (بروفايل 360°) --}}
    <div class="modal fade" id="studentDetailsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg overflow-hidden" style="border-radius: 20px;">
                <div class="profile-header-bg">
                    <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3"
                        data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0">
                    <div class="row g-0">
                        <div class="col-12 col-lg-5 bg-white border-end position-relative">
                            <div class="profile-avatar-wrapper">
                                <img id="modalImage" src="" style="display: none;" alt="Student Avatar">
                                <div id="modalInitialsLarge" class="student-avatar-large" style="display: none;"></div>
                            </div>
                            <div class="text-center px-4 pb-4">
                                <h4 id="modalName" class="fw-bold text-dark mb-1"></h4>
                                <div class="d-flex justify-content-center flex-wrap gap-2 mb-3">
                                    <span id="modalCountry" class="badge bg-light text-dark border px-3 py-1 rounded-pill"></span>
                                    <span id="modalHierarchyBadge" class="badge rounded-pill px-3 py-1"></span>
                                </div>

                                <div class="info-list-item">
                                    <div class="info-list-icon"><i class="fa-solid fa-envelope"></i></div>
                                    <div class="info-list-content text-start">
                                        <h6>البريد الإلكتروني</h6>
                                        <p id="modalEmail"></p>
                                    </div>
                                </div>
                                <div class="info-list-item">
                                    <div class="info-list-icon"><i class="fa-solid fa-phone"></i></div>
                                    <div class="info-list-content text-start">
                                        <h6>رقم الهاتف</h6>
                                        <p id="modalPhone" dir="ltr"></p>
                                    </div>
                                </div>
                                <div class="info-list-item">
                                    <div class="info-list-icon"><i class="fa-solid fa-location-dot"></i></div>
                                    <div class="info-list-content text-start">
                                        <h6>العنوان</h6>
                                        <p id="modalAddress"></p>
                                    </div>
                                </div>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <div class="info-list-item px-2 py-2">
                                            <div class="info-list-content text-start w-100">
                                                <h6>الجنس</h6>
                                                <p id="modalGender"></p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="info-list-item px-2 py-2">
                                            <div class="info-list-content text-start w-100">
                                                <h6>الوظيفة</h6>
                                                <p id="modalJob"></p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="info-list-item">
                                    <div class="info-list-icon"><i class="fa-solid fa-graduation-cap"></i></div>
                                    <div class="info-list-content text-start">
                                        <h6>المؤهل العلمي</h6>
                                        <p id="modalQualification"></p>
                                    </div>
                                </div>

                                @canPerm('students', 'edit')
                                    <div class="d-flex gap-2 mt-3">
                                        <button type="button" id="modalQuickEditBtn" class="btn btn-outline-primary btn-sm rounded-pill flex-grow-1 fw-bold">
                                            <i class="fa-solid fa-pen me-1"></i> تعديل البيانات
                                        </button>
                                        <button type="button" id="modalQuickGiftBtn" class="btn btn-outline-warning btn-sm rounded-pill flex-grow-1 fw-bold">
                                            <i class="fa-solid fa-gift me-1"></i> إهداء باقة
                                        </button>
                                    </div>
                                @endcanPerm
                            </div>
                        </div>

                        <div class="col-12 col-lg-7 p-4 bg-light bg-opacity-50 d-flex flex-column justify-content-between">
                            <div>
                                {{-- ملخص النشاط والرصيد --}}
                                <div class="row g-2 mb-4">
                                    <div class="col-4">
                                        <div class="mini-stat-box">
                                            <div class="num text-success" id="modalActiveMinutes">0</div>
                                            <div class="lbl">دقائق نشطة</div>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="mini-stat-box">
                                            <div class="num text-primary" id="modalCompletedCalls">0</div>
                                            <div class="lbl">مكالمات فورية</div>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="mini-stat-box">
                                            <div class="num text-dark" id="modalCompletedBookings">0</div>
                                            <div class="lbl">حصص مجدولة</div>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h6 class="fw-bold m-0 text-dark">
                                        <i class="fa-solid fa-box-open text-success me-2"></i>سجل الباقات والاشتراكات
                                    </h6>
                                    <span class="badge bg-white text-dark border px-3 py-2 rounded-pill shadow-sm" id="packageCount"></span>
                                </div>

                                <div class="package-scroll pe-1">
                                    <table class="table table-borderless align-middle mb-0">
                                        <tbody id="modalPackagesTable"></tbody>
                                    </table>
                                </div>
                            </div>

                            <div class="mt-4 pt-3 border-top text-center text-muted small">
                                تاريخ الانضمام للمنصة: <span id="modalJoinDate" class="fw-bold text-dark"></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- 2. مودال التعديل (يقرأ القيم الخام فقط - بدون غير مسجل/غير محدد) --}}
    <div class="modal fade" id="editStudentModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
                <form id="updateForm" method="POST" action="">
                    @csrf
                    @method('PUT')
                    <div class="modal-header border-0 bg-light p-4 pb-3 rounded-top-4">
                        <div class="d-flex align-items-center">
                            <div class="bg-success bg-opacity-10 text-success rounded-circle d-flex align-items-center justify-content-center me-3"
                                style="width: 45px; height: 45px;">
                                <i class="fa-solid fa-user-pen fs-5"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold m-0 text-dark">تعديل بيانات الطالب</h5>
                                <small class="text-muted">تحديث آمن للقيم الفعلية دون الكتابة فوق الحقول الفارغة</small>
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label" for="edit_name"><i class="fa-regular fa-user text-muted me-1"></i>الاسم بالكامل</label>
                                <input type="text" name="name" id="edit_name" class="form-control custom-input" required>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label" for="edit_phone"><i class="fa-solid fa-phone text-muted me-1"></i>رقم الهاتف</label>
                                <input type="text" name="phone" id="edit_phone" class="form-control custom-input" dir="ltr" placeholder="اختياري">
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label" for="edit_country_id"><i class="fa-solid fa-globe text-muted me-1"></i>الدولة</label>
                                <select name="country_id" id="edit_country_id" class="form-select custom-input">
                                    <option value="">— غير محدد —</option>
                                    @foreach ($allCountries as $countryOption)
                                        <option value="{{ $countryOption->id }}">{{ $countryOption->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="edit_address"><i class="fa-solid fa-location-dot text-muted me-1"></i>العنوان</label>
                                <input type="text" name="address" id="edit_address" class="form-control custom-input" placeholder="اختياري">
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="edit_qualification"><i class="fa-solid fa-graduation-cap text-muted me-1"></i>المؤهل العلمي</label>
                                <input type="text" name="qualification" id="edit_qualification" class="form-control custom-input" placeholder="اختياري">
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label" for="edit_job"><i class="fa-solid fa-briefcase text-muted me-1"></i>الحالة المهنية</label>
                                <input type="text" name="professional_status" id="edit_job" class="form-control custom-input" placeholder="اختياري">
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label" for="edit_gender"><i class="fa-solid fa-venus-mars text-muted me-1"></i>الجنس</label>
                                <select name="gender" id="edit_gender" class="form-select custom-input">
                                    <option value="male">ذكر</option>
                                    <option value="female">أنثى</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0">
                        <button type="button" class="btn btn-light rounded-pill px-4 fw-bold text-muted" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-success rounded-pill px-5 fw-bold shadow-sm">حفظ التعديلات</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- 3. مودال إهداء باقة --}}
    <div class="modal fade" id="giftPackageModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
                <form id="giftForm" method="POST" action="">
                    @csrf
                    <div class="gift-card-header">
                        <i class="fa-solid fa-gift gift-icon-anim"></i>
                        <h4 class="text-white fw-bold mt-3 mb-1">إهداء باقة من الإدارة</h4>
                        <p class="text-white text-opacity-75 small mb-0">إضافة باقة هدية مع إشعار فوري للطالب</p>
                        <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3"
                            data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4 text-center">
                        <p class="text-muted mb-1">أنت الآن تقوم بإهداء باقة للطالب</p>
                        <h5 id="giftStudentName" class="fw-bold text-dark mb-4"></h5>
                        <div class="gift-selection-box p-3 text-start bg-light">
                            <label class="form-label fw-bold small text-success mb-2" for="giftPackageSelect">
                                <i class="fa-solid fa-star me-1"></i> اختر الباقة
                            </label>
                            <select name="package_id" id="giftPackageSelect" class="form-select custom-input fw-bold bg-white" required>
                                <option value="" selected disabled>تصفح الباقات المتوفرة...</option>
                                @foreach ($allPackages as $pkg)
                                    <option value="{{ $pkg->id }}">
                                        🎁 {{ $pkg->name }} — ({{ $pkg->base_minutes + ($pkg->bonus_minutes ?? 0) }} دقيقة)
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pb-4 justify-content-center">
                        <button type="submit" class="btn btn-success btn-lg rounded-pill px-5 fw-bold shadow-sm w-100 mx-3">
                            إرسال الهدية الآن
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        (function () {
            const STUDENTS_MAP = @js($students->getCollection()->keyBy('id'));
            const DAILY_REGISTRATION_COUNTS = @js($dailyRegistrationCounts ?? []);
            const TOTAL_STUDENTS_ALL = @js((int) $totalStudents);
            const UPDATE_URL_TEMPLATE = @js(route('admin.students.update', ['id' => '__ID__']));
            const GIFT_URL_TEMPLATE = @js(route('admin.students.gift', ['id' => '__ID__']));

            let activeDetailsStudentId = null;

            function escapeHtml(value) {
                return String(value ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            }

            function getStudent(studentId) {
                return STUDENTS_MAP[String(studentId)] || STUDENTS_MAP[Number(studentId)] || null;
            }

            // --- تحليلات التسجيل (O(days) باستخدام SQL Grouped Counts) ---
            function calculatePeriodStats() {
                const fromInput = document.getElementById('statsFromDate').value;
                const toInput = document.getElementById('statsToDate').value;
                if (!fromInput || !toInput) {
                    return;
                }

                let count = 0;
                Object.entries(DAILY_REGISTRATION_COUNTS).forEach(([dateStr, dayCount]) => {
                    if (dateStr >= fromInput && dateStr <= toInput) {
                        count += Number(dayCount || 0);
                    }
                });

                document.getElementById('filteredStudentsDisplay').innerHTML =
                    `${count.toLocaleString()} <small class="fs-4">طالب</small>`;
                document.getElementById('statsDateLabel').textContent = `الفترة: من ${fromInput} إلى ${toInput}`;
            }

            function quickStatsFilter(period, btn) {
                document.querySelectorAll('.quick-stat-btn').forEach(b => {
                    b.classList.remove('btn-success', 'text-white', 'active-all');
                    b.classList.add('btn-light', 'text-muted');
                });
                btn.classList.remove('btn-light', 'text-muted');
                btn.classList.add('btn-success', 'text-white', 'active-all');

                const now = new Date();
                const offset = now.getTimezoneOffset() * 60000;
                const todayStr = new Date(now - offset).toISOString().split('T')[0];

                if (period === 'all') {
                    document.getElementById('filteredStudentsDisplay').innerHTML =
                        `${TOTAL_STUDENTS_ALL.toLocaleString()} <small class="fs-4">طالب</small>`;
                    document.getElementById('statsDateLabel').textContent = 'الفترة: كافة الأوقات';
                    document.getElementById('statsFromDate').value = '';
                    document.getElementById('statsToDate').value = '';
                    return;
                }

                let fromStr = todayStr;
                let toStr = todayStr;

                if (period === 'month') {
                    const firstDay = new Date(now.getFullYear(), now.getMonth(), 1);
                    fromStr = new Date(firstDay.getTime() - offset).toISOString().split('T')[0];
                } else if (period === 'lastMonth') {
                    const firstDayLastMonth = new Date(now.getFullYear(), now.getMonth() - 1, 1);
                    const lastDayLastMonth = new Date(now.getFullYear(), now.getMonth(), 0);
                    fromStr = new Date(firstDayLastMonth.getTime() - offset).toISOString().split('T')[0];
                    toStr = new Date(lastDayLastMonth.getTime() - offset).toISOString().split('T')[0];
                }

                document.getElementById('statsFromDate').value = fromStr;
                document.getElementById('statsToDate').value = toStr;
                calculatePeriodStats();
            }

            // --- مودال عرض التفاصيل 360° ---
            function showStudentDetails(studentId) {
                const student = getStudent(studentId);
                if (!student) return;

                activeDetailsStudentId = student.id;

                const modalImg = document.getElementById('modalImage');
                const modalInit = document.getElementById('modalInitialsLarge');

                if (student.profile_image) {
                    modalImg.src = student.profile_image;
                    modalImg.style.display = 'inline-flex';
                    modalInit.style.display = 'none';
                } else {
                    modalImg.style.display = 'none';
                    modalInit.style.display = 'inline-flex';
                    modalInit.textContent = student.avatar_initials || '';
                }

                document.getElementById('modalName').textContent = student.name || '';
                document.getElementById('modalEmail').textContent = student.email || '';
                document.getElementById('modalPhone').textContent = student.phone || 'غير مسجل';
                document.getElementById('modalAddress').textContent = student.address || 'غير محدد';
                document.getElementById('modalGender').textContent = student.gender || 'غير محدد';
                document.getElementById('modalJob').textContent = student.job || 'غير محدد';
                document.getElementById('modalQualification').textContent = student.qualification || 'غير محدد';
                document.getElementById('modalJoinDate').textContent = student.created_at_human || '—';

                document.getElementById('modalCountry').innerHTML =
                    `<i class="fa-solid fa-location-dot text-danger me-1"></i> ${escapeHtml(student.country_name || 'غير محدد')}`;

                const hierarchyBadge = document.getElementById('modalHierarchyBadge');
                if (student.is_dependent) {
                    hierarchyBadge.className = 'badge bg-info-subtle text-info-emphasis rounded-pill px-3 py-1';
                    hierarchyBadge.textContent = `تابع لـ ${student.parent_name || 'ولي أمر'}`;
                } else if (Number(student.dependents_count) > 0) {
                    hierarchyBadge.className = 'badge bg-primary-subtle text-primary rounded-pill px-3 py-1';
                    hierarchyBadge.textContent = `ولي أمر (${student.dependents_count} تابع)`;
                } else {
                    hierarchyBadge.className = 'badge bg-secondary-subtle text-secondary rounded-pill px-3 py-1';
                    hierarchyBadge.textContent = 'حساب مستقل';
                }

                document.getElementById('modalActiveMinutes').textContent = typeof student.total_minutes === 'number'
                    ? Number(student.total_minutes).toLocaleString()
                    : String(student.total_minutes ?? '0');
                document.getElementById('modalCompletedCalls').textContent = Number(student.completed_calls_count || 0).toLocaleString();
                document.getElementById('modalCompletedBookings').textContent = Number(student.completed_bookings_count || 0).toLocaleString();

                const tableBody = document.getElementById('modalPackagesTable');
                const countBadge = document.getElementById('packageCount');
                tableBody.innerHTML = '';

                const packages = Array.isArray(student.all_packages) ? student.all_packages : [];
                if (packages.length > 0) {
                    countBadge.textContent = `${packages.length} باقات`;
                    const rowsHtml = packages.map(pkg => {
                        const statusClass = pkg.status_badge === 'active'
                            ? 'bg-success-subtle text-success'
                            : (pkg.status_badge === 'expired'
                                ? 'bg-danger-subtle text-danger'
                                : 'bg-secondary-subtle text-secondary');

                        let typeTag = '';
                        if (pkg.is_gift) {
                            typeTag = '<span class="badge bg-warning-subtle text-warning-emphasis ms-1 rounded-pill" style="font-size: 0.65rem;">هدية الإدارة 🎁</span>';
                        } else if (pkg.is_free_welcome) {
                            typeTag = '<span class="badge bg-info-subtle text-info-emphasis ms-1 rounded-pill" style="font-size: 0.65rem;">دقائق ترحيبية</span>';
                        }

                        return `
                            <tr class="bg-white rounded-3 shadow-sm mb-2 d-block w-100">
                                <td class="p-3 border-0 w-100 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <div>
                                        <h6 class="fw-bold text-dark mb-1 d-flex align-items-center flex-wrap gap-1">
                                            <span>${escapeHtml(pkg.name)}</span>
                                            ${typeTag}
                                            <span class="badge ${statusClass} rounded-pill" style="font-size: 0.65rem;">${escapeHtml(pkg.status_label)}</span>
                                        </h6>
                                        <small class="text-muted d-block">
                                            <i class="fa-regular fa-calendar me-1"></i> إضافة: ${escapeHtml(pkg.date)}
                                            &nbsp;|&nbsp;
                                            <i class="fa-regular fa-clock me-1"></i> الانتهاء: ${escapeHtml(pkg.expires_at)}
                                        </small>
                                    </div>
                                    <div class="text-end">
                                        <span class="badge bg-soft-primary fs-6 rounded-pill px-3 py-2">${escapeHtml(pkg.remain)} دقيقة</span>
                                    </div>
                                </td>
                            </tr>`;
                    }).join('');
                    tableBody.innerHTML = rowsHtml;
                } else {
                    countBadge.textContent = '0 باقات';
                    tableBody.innerHTML =
                        '<tr><td class="text-center py-5 text-muted"><i class="fa-solid fa-box-open fs-2 mb-2 opacity-50 d-block"></i>لا توجد باقات مسجلة</td></tr>';
                }

                bootstrap.Modal.getOrCreateInstance(document.getElementById('studentDetailsModal')).show();
            }

            // --- مودال التعديل (يستخدم القيم الخام حصراً) ---
            function showEditModal(studentId) {
                const student = getStudent(studentId);
                if (!student) return;

                document.getElementById('updateForm').action = UPDATE_URL_TEMPLATE.replace('__ID__', encodeURIComponent(student.id));
                document.getElementById('edit_name').value = student.name || '';
                document.getElementById('edit_phone').value = student.raw_phone || '';
                document.getElementById('edit_qualification').value = student.raw_qualification || '';
                document.getElementById('edit_job').value = student.raw_job || '';
                document.getElementById('edit_address').value = student.raw_address || '';
                document.getElementById('edit_country_id').value = student.country_id ? String(student.country_id) : '';
                document.getElementById('edit_gender').value = student.raw_gender === 'female' ? 'female' : 'male';

                bootstrap.Modal.getOrCreateInstance(document.getElementById('editStudentModal')).show();
            }

            // --- مودال الإهداء ---
            function showGiftModal(studentId) {
                const student = getStudent(studentId);
                if (!student) return;

                document.getElementById('giftForm').action = GIFT_URL_TEMPLATE.replace('__ID__', encodeURIComponent(student.id));
                document.getElementById('giftStudentName').textContent = student.name || '';
                document.getElementById('giftPackageSelect').value = '';

                bootstrap.Modal.getOrCreateInstance(document.getElementById('giftPackageModal')).show();
            }

            document.addEventListener('DOMContentLoaded', () => {
                // إخفاء التنبيهات تلقائياً بعد 5 ثوانٍ
                setTimeout(() => {
                    document.querySelectorAll('.custom-toast').forEach(toast => {
                        toast.style.animation = 'slideOutRight 0.5s ease-in forwards';
                        setTimeout(() => toast.remove(), 500);
                    });
                }, 5000);

                // الفلاتر السريعة والأزرار التلقائية
                document.querySelectorAll('.js-quick-filter').forEach(btn => {
                    btn.addEventListener('click', () => {
                        document.getElementById('filterInput').value = btn.dataset.filter || 'all';
                        document.getElementById('searchFilterForm').submit();
                    });
                });

                document.querySelectorAll('.js-auto-submit').forEach(el => {
                    el.addEventListener('change', () => document.getElementById('searchFilterForm').submit());
                });

                // أزرار الصفوف الآمنة
                document.querySelectorAll('.js-view-student').forEach(btn => {
                    btn.addEventListener('click', () => showStudentDetails(btn.dataset.studentId));
                });

                document.querySelectorAll('.js-edit-student').forEach(btn => {
                    btn.addEventListener('click', () => showEditModal(btn.dataset.studentId));
                });

                document.querySelectorAll('.js-gift-student').forEach(btn => {
                    btn.addEventListener('click', () => showGiftModal(btn.dataset.studentId));
                });

                // أزرار الانتقال السريع من داخل مودال التفاصيل
                document.getElementById('modalQuickEditBtn')?.addEventListener('click', () => {
                    if (!activeDetailsStudentId) return;
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('studentDetailsModal')).hide();
                    showEditModal(activeDetailsStudentId);
                });

                document.getElementById('modalQuickGiftBtn')?.addEventListener('click', () => {
                    if (!activeDetailsStudentId) return;
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('studentDetailsModal')).hide();
                    showGiftModal(activeDetailsStudentId);
                });

                // تحليلات التسجيل
                document.getElementById('statsFromDate').addEventListener('change', calculatePeriodStats);
                document.getElementById('statsToDate').addEventListener('change', calculatePeriodStats);
                document.querySelectorAll('.quick-stat-btn').forEach(btn => {
                    btn.addEventListener('click', () => quickStatsFilter(btn.dataset.period, btn));
                });

                // التلميح الذكي أثناء البحث
                const searchInput = document.getElementById('searchInput');
                const hintBox = document.getElementById('searchHint');
                if (searchInput && hintBox) {
                    searchInput.addEventListener('keyup', function () {
                        const search = this.value.trim();
                        if (search.length > 0) {
                            hintBox.style.display = 'block';
                            if (search.includes('@')) {
                                hintBox.innerHTML = '<i class="fa-solid fa-envelope text-primary ms-1"></i> اضغط Enter للبحث بالبريد...';
                                hintBox.className = 'search-hint text-primary';
                            } else if (/^\d+$/.test(search)) {
                                hintBox.innerHTML = '<i class="fa-solid fa-phone text-success ms-1"></i> اضغط Enter للبحث بالرقم...';
                                hintBox.className = 'search-hint text-success';
                            } else {
                                hintBox.innerHTML = '<i class="fa-solid fa-user text-info ms-1"></i> اضغط Enter للبحث بالاسم...';
                                hintBox.className = 'search-hint text-info';
                            }
                        } else {
                            hintBox.style.display = 'none';
                        }
                    });
                }
            });
        })();
    </script>
@endsection
