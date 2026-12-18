@extends('dashboard.layouts.master')

@section('styles')
    <link rel="stylesheet" href="{{ asset('dashboard/css/tracks.css') }}">
    <style>
        :root {
            --cat-primary: #0d9488;
            --cat-emerald: #10b981;
            --cat-dark: #1a4d2e;
            --cat-soft: #f0fdfa;
        }

        /* --- Executive KPI Cards --- */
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
            transform: translateY(-4px);
            box-shadow: 0 14px 24px -8px rgba(15, 23, 42, 0.08);
            border-color: rgba(13, 148, 136, 0.32);
        }

        .kpi-icon {
            width: 50px;
            height: 50px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            flex-shrink: 0;
        }

        .kpi-pill {
            font-size: 0.72rem;
            font-weight: 700;
            padding: 3px 9px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            text-decoration: none;
        }

        /* --- Main Pricing Container --- */
        .pricing-card {
            background: #ffffff;
            border-radius: 18px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 6px 20px rgba(15, 23, 42, 0.04);
            overflow: hidden;
        }

        .pricing-card-header {
            padding: 20px 24px;
            border-bottom: 1px solid #f1f5f9;
            background: #ffffff;
        }

        .pricing-card-title {
            font-weight: 800;
            font-size: 1.1rem;
            color: #1e293b;
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 0;
        }

        .pricing-card-icon {
            color: var(--cat-primary);
            background: #ccfbf1;
            width: 36px;
            height: 36px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
        }

        /* --- Desktop Pricing Matrix Table --- */
        .premium-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }

        .premium-table th {
            padding: 16px 20px;
            font-weight: 800;
            color: #475569;
            font-size: 0.85rem;
            text-align: center;
            border-bottom: 1px solid #e2e8f0;
            background: #f8fafc;
            white-space: nowrap;
        }

        .premium-table th:first-child { text-align: right; }
        .premium-table th:last-child { text-align: left; }

        .premium-table td {
            padding: 16px 20px;
            vertical-align: middle;
            border-bottom: 1px solid #f1f5f9;
            text-align: center;
            transition: background 0.18s ease;
        }

        .premium-table td:first-child { text-align: right; }
        .premium-table td:last-child { text-align: left; }
        .premium-table tr:last-child td { border-bottom: none; }
        .premium-table tbody tr:hover td { background-color: #f8fafc; }

        .cat-name-text {
            font-weight: 800;
            color: #0f172a;
            font-size: 1rem;
        }

        .teacher-count-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 12px;
            border-radius: 999px;
            font-size: 0.76rem;
            font-weight: 700;
            background: #f0fdfa;
            color: #0f766e;
            border: 1px solid #99f6e4;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .teacher-count-pill:hover {
            background: var(--cat-primary);
            color: #ffffff;
            border-color: var(--cat-primary);
            transform: translateY(-1px);
        }

        .rate-hourly {
            font-weight: 800;
            font-size: 1.08rem;
            color: #0f172a;
            line-height: 1.2;
        }

        .rate-unit {
            font-size: 0.72rem;
            color: #64748b;
            font-weight: 600;
        }

        .rate-half-badge {
            display: inline-block;
            margin-top: 5px;
            font-size: 0.7rem;
            font-weight: 700;
            color: #0f766e;
            background: #f0fdfa;
            border: 1px solid #ccfbf1;
            padding: 2px 8px;
            border-radius: 999px;
        }

        /* --- Action Buttons --- */
        .action-icon-btn {
            width: 34px;
            height: 34px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            color: #475569;
            font-size: 0.88rem;
            transition: all 0.2s ease;
            cursor: pointer;
        }

        .action-icon-btn:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(15, 23, 42, 0.08);
        }

        .action-icon-btn.btn-view:hover { background: #f0fdfa; border-color: #0d9488; color: #0d9488; }
        .action-icon-btn.btn-edit:hover { background: #eff6ff; border-color: #3b82f6; color: #2563eb; }
        .action-icon-btn.btn-del { color: #ef4444; }
        .action-icon-btn.btn-del:hover:not(:disabled) { background: #fef2f2; border-color: #ef4444; color: #dc2626; }
        .action-icon-btn:disabled { opacity: 0.42; cursor: not-allowed; background: #f8fafc; }

        .btn-premium {
            background: linear-gradient(135deg, var(--cat-dark) 0%, var(--cat-primary) 100%);
            color: #ffffff;
            border: none;
            font-weight: 700;
            padding: 10px 22px;
            border-radius: 999px;
            transition: all 0.22s ease;
            box-shadow: 0 6px 14px rgba(13, 148, 136, 0.24);
        }

        .btn-premium:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 18px rgba(13, 148, 136, 0.32);
            color: #ffffff;
        }

        /* --- Mobile Category Cards --- */
        .mobile-cat-card {
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            padding: 16px;
            margin-bottom: 14px;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
        }

        .mobile-rate-box {
            background: #f8fafc;
            border: 1px solid #edf2f7;
            border-radius: 12px;
            padding: 10px 6px;
            text-align: center;
        }

        .mobile-rate-box .region-lbl {
            font-size: 0.72rem;
            font-weight: 700;
            color: #64748b;
            margin-bottom: 4px;
        }

        .mobile-rate-box .hourly-val {
            font-size: 0.98rem;
            font-weight: 800;
            color: #0f172a;
        }

        .mobile-rate-box .half-val {
            font-size: 0.68rem;
            font-weight: 700;
            color: #0f766e;
            margin-top: 2px;
        }

        /* --- Category Teachers Modal --- */
        .teachers-modal-header {
            background: linear-gradient(135deg, #1a4d2e 0%, #0d9488 70%, #10b981 100%);
            color: #ffffff;
            padding: 22px 24px;
            border-radius: 20px 20px 0 0;
            position: relative;
        }

        .modal-rate-pill {
            background: rgba(255, 255, 255, 0.16);
            border: 1px solid rgba(255, 255, 255, 0.25);
            color: #ffffff;
            border-radius: 999px;
            padding: 4px 12px;
            font-size: 0.76rem;
            font-weight: 700;
        }

        .teacher-list-scroll {
            max-height: 410px;
            overflow-y: auto;
            scrollbar-width: thin;
        }

        .teacher-list-scroll::-webkit-scrollbar { width: 5px; }
        .teacher-list-scroll::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }

        .teacher-item-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 12px 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .teacher-item-card:hover {
            border-color: rgba(13, 148, 136, 0.4);
            box-shadow: 0 6px 14px -4px rgba(15, 23, 42, 0.06);
        }

        .teacher-avatar-wrap {
            position: relative;
            width: 46px;
            height: 46px;
            flex-shrink: 0;
        }

        .teacher-avatar-img,
        .teacher-avatar-initials {
            width: 46px;
            height: 46px;
            border-radius: 50%;
            object-fit: cover;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 1.05rem;
            background: linear-gradient(135deg, #f0fdfa, #ccfbf1);
            color: #1a4d2e;
            border: 2px solid #e2e8f0;
        }

        .online-status-dot {
            position: absolute;
            bottom: 0;
            right: 0;
            width: 13px;
            height: 13px;
            border-radius: 50%;
            border: 2px solid #ffffff;
        }

        .online-status-dot.online { background: #22c55e; }
        .online-status-dot.offline { background: #94a3b8; }

        /* --- Form Inputs & Live 30-Min Preview --- */
        .custom-input {
            border: 1px solid #e2e8f0;
            border-radius: 10px !important;
            padding: 10px 14px;
            background-color: #f8fafc;
            font-weight: 600;
        }

        .custom-input:focus {
            background-color: #ffffff;
            border-color: var(--cat-primary);
            box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.12);
        }

        .half-hour-preview-strip {
            background: #f0fdfa;
            border: 1px dashed #5eead4;
            border-radius: 12px;
            padding: 12px 14px;
            margin-top: 16px;
        }

        .half-hour-preview-strip .preview-title {
            font-size: 0.78rem;
            font-weight: 800;
            color: #0f766e;
            margin-bottom: 8px;
        }

        .preview-pill {
            background: #ffffff;
            border: 1px solid #ccfbf1;
            border-radius: 10px;
            padding: 6px 10px;
            text-align: center;
            font-size: 0.78rem;
            font-weight: 700;
            color: #1e293b;
        }

        /* --- Executive Toast Notifications --- */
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
            animation: slideInRight 0.45s cubic-bezier(0.68, -0.55, 0.265, 1.55);
            direction: rtl;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
        }

        .custom-toast.success { border-left-color: #0d9488; }
        .custom-toast.error { border-left-color: #e11d48; }
        .toast-content { padding: 14px 16px; display: flex; align-items: center; gap: 12px; }
        .toast-icon { font-size: 1.45rem; }
        .success .toast-icon { color: #0d9488; }
        .error .toast-icon { color: #e11d48; }
        .toast-body { flex-grow: 1; text-align: right; }
        .toast-title { display: block; font-weight: 800; font-size: 0.88rem; color: #1e293b; }
        .toast-message { margin: 0; font-size: 0.8rem; color: #64748b; }
        .toast-close { background: none; border: none; font-size: 1.2rem; color: #94a3b8; cursor: pointer; order: -1; }
        .toast-progress { height: 3px; width: 100%; background: #f1f5f9; position: absolute; bottom: 0; right: 0; }
        .toast-progress::before { content: ""; position: absolute; bottom: 0; right: 0; height: 100%; width: 100%; }
        .success .toast-progress::before { background: #0d9488; animation: progressRun 5s linear forwards; }
        .error .toast-progress::before { background: #e11d48; animation: progressRun 5s linear forwards; }

        @keyframes progressRun { from { width: 100%; } to { width: 0%; } }
        @keyframes slideInRight { from { transform: translateX(120%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
        @keyframes slideOutRight { from { transform: translateX(0); opacity: 1; } to { transform: translateX(120%); opacity: 0; } }

        @media (max-width: 768px) {
            .fixed-alert-container { right: 10px; left: 10px; top: 10px; width: auto; max-width: none; }
        }
    </style>
@endsection

@section('title')
    <h5 class="m-0 fw-bold fs-5 text-dark">إدارة فئات المعلمين</h5>
@endsection

@section('content')
    @php
        $formatRate = static function ($value): string {
            $formatted = number_format((float) $value, 2, '.', '');

            return rtrim(rtrim($formatted, '0'), '.');
        };
    @endphp

    {{-- Auto-Dismissing Executive Toasts --}}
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
                        <span class="toast-title">تنبيه</span>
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
                        <span class="toast-title">تحقق من البيانات المدخلة</span>
                        <p class="toast-message">{{ $errors->first() }}</p>
                    </div>
                    <div class="toast-icon"><i class="fa-solid fa-triangle-exclamation"></i></div>
                </div>
                <div class="toast-progress"></div>
            </div>
        @endif
    </div>

    <div class="container-fluid p-3 p-md-4">

        {{-- 1. Executive KPI Summary Row --}}
        <div class="row g-3 mb-4">
            <div class="col-12 col-sm-6 col-xl-3">
                <div class="kpi-card d-flex align-items-center justify-content-between gap-3">
                    <div class="text-start">
                        <small class="text-muted fw-bold d-block mb-1">إجمالي الفئات</small>
                        <h3 class="m-0 fw-bold text-dark">{{ number_format($stats['total_categories']) }}</h3>
                        <small class="text-muted d-block mt-1" style="font-size: 0.74rem;">شرائح تسعير مفعّلة</small>
                    </div>
                    <div class="kpi-icon" style="background: #f0fdfa; color: #0d9488;">
                        <i class="fa-solid fa-layer-group"></i>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="kpi-card d-flex align-items-center justify-content-between gap-3">
                    <div class="text-start">
                        <small class="text-muted fw-bold d-block mb-1">المعلمون الموزّعون</small>
                        <h3 class="m-0 fw-bold text-dark">{{ number_format($stats['total_assigned_teachers']) }}</h3>
                        @if ($stats['unassigned_teachers_count'] > 0)
                            @if (Route::has('teachers.index'))
                                <a href="{{ route('teachers.index') }}" class="kpi-pill bg-warning-subtle text-warning-emphasis mt-2">
                                    <i class="fa-solid fa-triangle-exclamation"></i>
                                    {{ number_format($stats['unassigned_teachers_count']) }} بدون فئة
                                </a>
                            @else
                                <span class="kpi-pill bg-warning-subtle text-warning-emphasis mt-2">
                                    <i class="fa-solid fa-triangle-exclamation"></i>
                                    {{ number_format($stats['unassigned_teachers_count']) }} بدون فئة
                                </span>
                            @endif
                        @else
                            <span class="kpi-pill bg-success-subtle text-success mt-2">
                                <i class="fa-solid fa-check"></i> جميع المعلمين مصنّفون
                            </span>
                        @endif
                    </div>
                    <div class="kpi-icon" style="background: #eff6ff; color: #2563eb;">
                        <i class="fa-solid fa-chalkboard-user"></i>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="kpi-card d-flex flex-column justify-content-between gap-2">
                    <div class="d-flex align-items-center justify-content-between">
                        <small class="text-muted fw-bold">متوسط سعر الساعة (ج.م)</small>
                        <i class="fa-solid fa-scale-balanced text-success"></i>
                    </div>
                    <div class="d-flex flex-wrap gap-1 mt-1">
                        <span class="kpi-pill bg-light text-dark border">مصري: {{ $formatRate($stats['avg_egypt_rate']) }}</span>
                        <span class="kpi-pill bg-light text-dark border">عربي: {{ $formatRate($stats['avg_arab_rate']) }}</span>
                        <span class="kpi-pill bg-light text-dark border">أجنبي: {{ $formatRate($stats['avg_foreign_rate']) }}</span>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="kpi-card d-flex align-items-center justify-content-between gap-3">
                    <div class="text-start">
                        <small class="text-muted fw-bold d-block mb-1">أعلى فئة تسعيراً</small>
                        <h5 class="m-0 fw-bold text-dark">
                            {{ $stats['highest_category_name'] ?? '—' }}
                        </h5>
                        @if ($stats['highest_category_name'])
                            <small class="text-success fw-bold d-block mt-1" style="font-size: 0.78rem;">
                                حتى {{ $formatRate($stats['highest_category_max_rate']) }} ج.م / ساعة
                            </small>
                        @else
                            <small class="text-muted d-block mt-1" style="font-size: 0.74rem;">لا توجد فئات بعد</small>
                        @endif
                    </div>
                    <div class="kpi-icon" style="background: #fef3c7; color: #d97706;">
                        <i class="fa-solid fa-crown"></i>
                    </div>
                </div>
            </div>
        </div>

        {{-- 2. Pricing Matrix Card (Desktop Table + Mobile Cards) --}}
        <div class="pricing-card">
            <div class="pricing-card-header d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
                <div>
                    <h5 class="pricing-card-title">
                        <span class="pricing-card-icon"><i class="fa-solid fa-globe"></i></span>
                        <span>مصفوفة تسعير فئات المعلمين حسب الدولة</span>
                    </h5>
                    <small class="text-muted d-block mt-1">
                        اضغط على شارة المعلمين في أي فئة لاستعراض قائمة المعلمين وتفاصيلهم فوراً
                    </small>
                </div>
                <button type="button" class="btn btn-premium js-open-add-modal">
                    <i class="fa-solid fa-plus me-1"></i> إضافة فئة جديدة
                </button>
            </div>

            @if ($categories->isEmpty())
                <div class="text-center py-5 px-3 text-muted">
                    <i class="fa-solid fa-folder-open fs-1 opacity-25 mb-3 d-block"></i>
                    <h6 class="fw-bold text-dark">لا توجد فئات معلمين مضافة حتى الآن</h6>
                    <p class="small mb-3">ابدأ بإنشاء أول فئة تسعير لتحديد أرباح المعلمين لكل دولة.</p>
                    <button type="button" class="btn btn-premium btn-sm js-open-add-modal">
                        <i class="fa-solid fa-plus me-1"></i> إضافة أول فئة
                    </button>
                </div>
            @else
                {{-- Desktop Matrix Table (d-none d-md-block) --}}
                <div class="d-none d-md-block table-responsive">
                    <table class="premium-table">
                        <thead>
                            <tr>
                                <th>الفئة وعدد المعلمين</th>
                                <th>مصري (ساعة / 30 د)</th>
                                <th>عربي (ساعة / 30 د)</th>
                                <th>غير عربي (ساعة / 30 د)</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($categories as $category)
                                @php
                                    $egyptHalf = round((float) $category->egypt_rate / 2, 2);
                                    $arabHalf = round((float) $category->arab_rate / 2, 2);
                                    $foreignHalf = round((float) $category->foreign_rate / 2, 2);
                                @endphp
                                <tr>
                                    <td>
                                        <div class="d-flex flex-column align-items-start gap-2">
                                            <span class="cat-name-text">{{ $category->name }}</span>
                                            <button type="button" class="teacher-count-pill js-open-teachers-modal"
                                                data-category-id="{{ $category->id }}">
                                                <i class="fa-solid fa-users"></i>
                                                <span>{{ number_format($category->teachers_count) }} معلم</span>
                                                <span class="opacity-75">&bull; عرض المعلمين</span>
                                            </button>
                                        </div>
                                    </td>

                                    <td>
                                        <div class="rate-hourly">
                                            {{ $formatRate($category->egypt_rate) }} <span class="rate-unit">ج.م / ساعة</span>
                                        </div>
                                        <span class="rate-half-badge">30 د: {{ $formatRate($egyptHalf) }} ج.م</span>
                                    </td>

                                    <td>
                                        <div class="rate-hourly">
                                            {{ $formatRate($category->arab_rate) }} <span class="rate-unit">ج.م / ساعة</span>
                                        </div>
                                        <span class="rate-half-badge">30 د: {{ $formatRate($arabHalf) }} ج.م</span>
                                    </td>

                                    <td>
                                        <div class="rate-hourly">
                                            {{ $formatRate($category->foreign_rate) }} <span class="rate-unit">ج.م / ساعة</span>
                                        </div>
                                        <span class="rate-half-badge">30 د: {{ $formatRate($foreignHalf) }} ج.م</span>
                                    </td>

                                    <td>
                                        <div class="d-inline-flex align-items-center gap-1">
                                            <button type="button" class="action-icon-btn btn-view js-open-teachers-modal"
                                                data-category-id="{{ $category->id }}" title="عرض المعلمين">
                                                <i class="fa-solid fa-users-viewfinder"></i>
                                            </button>
                                            <button type="button" class="action-icon-btn btn-edit js-open-edit-modal"
                                                data-category-id="{{ $category->id }}" title="تعديل الفئة">
                                                <i class="fa-solid fa-pen"></i>
                                            </button>
                                            <button type="button" class="action-icon-btn btn-del js-open-delete-modal"
                                                data-category-id="{{ $category->id }}"
                                                @if ($category->teachers_count > 0) disabled title="لا يمكن الحذف لوجود {{ $category->teachers_count }} معلم مرتبط" @else title="حذف الفئة" @endif>
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Responsive Stacked Cards (d-block d-md-none) --}}
                <div class="d-block d-md-none p-3 bg-light bg-opacity-50">
                    @foreach ($categories as $category)
                        @php
                            $egyptHalf = round((float) $category->egypt_rate / 2, 2);
                            $arabHalf = round((float) $category->arab_rate / 2, 2);
                            $foreignHalf = round((float) $category->foreign_rate / 2, 2);
                        @endphp
                        <div class="mobile-cat-card">
                            <div class="d-flex justify-content-between align-items-center mb-3 gap-2">
                                <span class="cat-name-text">{{ $category->name }}</span>
                                <button type="button" class="teacher-count-pill js-open-teachers-modal"
                                    data-category-id="{{ $category->id }}">
                                    <i class="fa-solid fa-users"></i>
                                    <span>{{ number_format($category->teachers_count) }} معلم</span>
                                </button>
                            </div>

                            <div class="row g-2 mb-3">
                                <div class="col-4">
                                    <div class="mobile-rate-box">
                                        <div class="region-lbl">مصري</div>
                                        <div class="hourly-val">{{ $formatRate($category->egypt_rate) }} ج.م</div>
                                        <div class="half-val">30 د: {{ $formatRate($egyptHalf) }}</div>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="mobile-rate-box">
                                        <div class="region-lbl">عربي</div>
                                        <div class="hourly-val">{{ $formatRate($category->arab_rate) }} ج.م</div>
                                        <div class="half-val">30 د: {{ $formatRate($arabHalf) }}</div>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="mobile-rate-box">
                                        <div class="region-lbl">غير عربي</div>
                                        <div class="hourly-val">{{ $formatRate($category->foreign_rate) }} ج.م</div>
                                        <div class="half-val">30 د: {{ $formatRate($foreignHalf) }}</div>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-sm btn-outline-success rounded-pill flex-grow-1 fw-bold js-open-teachers-modal"
                                    data-category-id="{{ $category->id }}">
                                    <i class="fa-solid fa-users me-1"></i> المعلمون
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill flex-grow-1 fw-bold js-open-edit-modal"
                                    data-category-id="{{ $category->id }}">
                                    <i class="fa-solid fa-pen me-1"></i> تعديل
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-danger rounded-pill fw-bold px-3 js-open-delete-modal"
                                    data-category-id="{{ $category->id }}"
                                    @if ($category->teachers_count > 0) disabled title="لا يمكن الحذف لوجود معلمين مرتبطين" @endif>
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endsection

{{-- ALL MODALS STRICTLY OUTSIDE TABLE / CONTENT --}}
@section('modals')
    {{-- 1. Category Teachers Modal --}}
    <div class="modal fade" id="categoryTeachersModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
                <div class="teachers-modal-header">
                    <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3 shadow-none"
                        data-bs-dismiss="modal" aria-label="Close"></button>
                    <div class="d-flex align-items-center flex-wrap gap-2 mb-2">
                        <h5 class="fw-bold m-0" id="tmCategoryName">معلمو الفئة</h5>
                        <span class="badge bg-white text-success rounded-pill px-3 py-1 fw-bold" id="tmTeacherCountBadge">0 معلم</span>
                    </div>
                    <div class="d-flex flex-wrap gap-2 mt-2" id="tmRatesContainer">
                        <span class="modal-rate-pill" id="tmEgyptRate"></span>
                        <span class="modal-rate-pill" id="tmArabRate"></span>
                        <span class="modal-rate-pill" id="tmForeignRate"></span>
                    </div>
                </div>

                <div class="modal-body p-4 bg-light bg-opacity-50">
                    {{-- Toolbar: Live Search + Online Toggle + Counter --}}
                    <div class="row g-2 align-items-center mb-3">
                        <div class="col-12 col-md-7">
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0 text-muted" style="border-radius: 0 12px 12px 0;">
                                    <i class="fa-solid fa-magnifying-glass"></i>
                                </span>
                                <input type="text" id="tmSearchInput" class="form-control border-start-0 bg-white"
                                    style="border-radius: 12px 0 0 12px;"
                                    placeholder="ابحث باسم المعلم، البريد، أو الهاتف...">
                            </div>
                        </div>
                        <div class="col-12 col-md-5 d-flex justify-content-between justify-content-md-end align-items-center gap-3">
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input" type="checkbox" role="switch" id="tmOnlineOnlyToggle">
                                <label class="form-check-label small fw-bold text-dark" for="tmOnlineOnlyToggle">
                                    المتصلون الآن فقط
                                </label>
                            </div>
                            <span class="badge bg-white text-muted border rounded-pill px-3 py-2" id="tmFilterCounter"></span>
                        </div>
                    </div>

                    {{-- Scrollable Teachers List --}}
                    <div class="teacher-list-scroll d-flex flex-column gap-2" id="tmTeachersList"></div>
                </div>

                <div class="modal-footer border-0 bg-white d-flex justify-content-between align-items-center px-4 py-3">
                    @if (Route::has('teachers.index'))
                        <a href="{{ route('teachers.index') }}" class="btn btn-sm btn-outline-success rounded-pill px-3 fw-bold">
                            <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> إدارة كل المعلمين
                        </a>
                    @else
                        <span></span>
                    @endif
                    <button type="button" class="btn btn-light rounded-pill px-4 fw-bold" data-bs-dismiss="modal">إغلاق</button>
                </div>
            </div>
        </div>
    </div>

    {{-- 2. Reusable Add Category Modal --}}
    <div class="modal fade" id="addCategoryModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
                <div class="modal-header bg-light border-0 p-4 pb-3 rounded-top-4">
                    <h5 class="modal-title fw-bold">
                        <i class="fa-solid fa-layer-group text-success me-2"></i> إضافة فئة معلمين جديدة
                    </h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('teacher-categories.store') }}" method="POST" id="addCategoryForm">
                    @csrf
                    <input type="hidden" name="_form_context" value="add">
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label fw-bold text-muted small" for="add_name">اسم الفئة</label>
                            <input type="text" name="name" id="add_name" class="form-control custom-input"
                                placeholder="مثال: الفئة الأولى"
                                value="{{ old('_form_context') === 'add' ? old('name') : '' }}" required>
                        </div>

                        <div class="row g-3">
                            <div class="col-12 col-md-4">
                                <label class="form-label fw-bold text-muted small" for="add_egypt_rate">سعر مصري / ساعة</label>
                                <div class="input-group">
                                    <input type="number" name="egypt_rate" id="add_egypt_rate"
                                        class="form-control custom-input border-end-0 js-add-rate"
                                        step="0.01" min="0" max="100000" placeholder="100"
                                        value="{{ old('_form_context') === 'add' ? old('egypt_rate') : '' }}" required>
                                    <span class="input-group-text bg-light text-muted border-start-0" style="font-size: 0.78rem;">ج.م</span>
                                </div>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label fw-bold text-muted small" for="add_arab_rate">سعر عربي / ساعة</label>
                                <div class="input-group">
                                    <input type="number" name="arab_rate" id="add_arab_rate"
                                        class="form-control custom-input border-end-0 js-add-rate"
                                        step="0.01" min="0" max="100000" placeholder="125"
                                        value="{{ old('_form_context') === 'add' ? old('arab_rate') : '' }}" required>
                                    <span class="input-group-text bg-light text-muted border-start-0" style="font-size: 0.78rem;">ج.م</span>
                                </div>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label fw-bold text-muted small" for="add_foreign_rate">سعر غير عربي / ساعة</label>
                                <div class="input-group">
                                    <input type="number" name="foreign_rate" id="add_foreign_rate"
                                        class="form-control custom-input border-end-0 js-add-rate"
                                        step="0.01" min="0" max="100000" placeholder="150"
                                        value="{{ old('_form_context') === 'add' ? old('foreign_rate') : '' }}" required>
                                    <span class="input-group-text bg-light text-muted border-start-0" style="font-size: 0.78rem;">ج.م</span>
                                </div>
                            </div>
                        </div>

                        <div class="half-hour-preview-strip">
                            <div class="preview-title">
                                <i class="fa-regular fa-clock me-1"></i> معاينة أرباح حصة 30 دقيقة (تلقائياً):
                            </div>
                            <div class="row g-2">
                                <div class="col-4"><div class="preview-pill">مصري: <span id="add_half_egypt">0</span> ج.م</div></div>
                                <div class="col-4"><div class="preview-pill">عربي: <span id="add_half_arab">0</span> ج.م</div></div>
                                <div class="col-4"><div class="preview-pill">أجنبي: <span id="add_half_foreign">0</span> ج.م</div></div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0">
                        <button type="button" class="btn btn-light rounded-pill px-4 fw-bold" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-premium px-4">إضافة الفئة</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- 3. Reusable Edit Category Modal --}}
    <div class="modal fade" id="editCategoryModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
                <div class="modal-header bg-light border-0 p-4 pb-3 rounded-top-4">
                    <h5 class="modal-title fw-bold">
                        <i class="fa-solid fa-pen-to-square text-success me-2"></i>
                        <span id="editModalTitle">تعديل الفئة</span>
                    </h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="" method="POST" id="editCategoryForm">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_form_context" value="edit">
                    <input type="hidden" name="_edit_category_id" id="edit_category_id_hidden" value="{{ old('_edit_category_id') }}">
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label fw-bold text-muted small" for="edit_name">اسم الفئة</label>
                            <input type="text" name="name" id="edit_name" class="form-control custom-input" required>
                        </div>

                        <div class="row g-3">
                            <div class="col-12 col-md-4">
                                <label class="form-label fw-bold text-muted small" for="edit_egypt_rate">سعر مصري / ساعة</label>
                                <div class="input-group">
                                    <input type="number" name="egypt_rate" id="edit_egypt_rate"
                                        class="form-control custom-input border-end-0 js-edit-rate"
                                        step="0.01" min="0" max="100000" required>
                                    <span class="input-group-text bg-light text-muted border-start-0" style="font-size: 0.78rem;">ج.م</span>
                                </div>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label fw-bold text-muted small" for="edit_arab_rate">سعر عربي / ساعة</label>
                                <div class="input-group">
                                    <input type="number" name="arab_rate" id="edit_arab_rate"
                                        class="form-control custom-input border-end-0 js-edit-rate"
                                        step="0.01" min="0" max="100000" required>
                                    <span class="input-group-text bg-light text-muted border-start-0" style="font-size: 0.78rem;">ج.م</span>
                                </div>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label fw-bold text-muted small" for="edit_foreign_rate">سعر غير عربي / ساعة</label>
                                <div class="input-group">
                                    <input type="number" name="foreign_rate" id="edit_foreign_rate"
                                        class="form-control custom-input border-end-0 js-edit-rate"
                                        step="0.01" min="0" max="100000" required>
                                    <span class="input-group-text bg-light text-muted border-start-0" style="font-size: 0.78rem;">ج.م</span>
                                </div>
                            </div>
                        </div>

                        <div class="half-hour-preview-strip">
                            <div class="preview-title">
                                <i class="fa-regular fa-clock me-1"></i> معاينة أرباح حصة 30 دقيقة (تلقائياً):
                            </div>
                            <div class="row g-2">
                                <div class="col-4"><div class="preview-pill">مصري: <span id="edit_half_egypt">0</span> ج.م</div></div>
                                <div class="col-4"><div class="preview-pill">عربي: <span id="edit_half_arab">0</span> ج.م</div></div>
                                <div class="col-4"><div class="preview-pill">أجنبي: <span id="edit_half_foreign">0</span> ج.م</div></div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0">
                        <button type="button" class="btn btn-light rounded-pill px-4 fw-bold" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" class="btn btn-premium px-4">حفظ التغييرات</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- 4. Reusable Delete Confirmation Modal --}}
    <div class="modal fade" id="deleteCategoryModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
                <div class="modal-body p-4 text-center">
                    <div class="mb-3">
                        <i class="fa-solid fa-triangle-exclamation text-danger" style="font-size: 3rem;"></i>
                    </div>
                    <h5 class="fw-bold mb-2">حذف الفئة</h5>
                    <p class="text-muted small mb-4">
                        هل أنت متأكد من حذف فئة <strong class="text-dark" id="deleteCategoryName"></strong>؟ لا يمكن التراجع عن هذا الإجراء.
                    </p>
                    <form action="" method="POST" id="deleteCategoryForm">
                        @csrf
                        @method('DELETE')
                        <div class="d-flex justify-content-center gap-2">
                            <button type="button" class="btn btn-light rounded-pill px-4 fw-bold" data-bs-dismiss="modal">إلغاء</button>
                            <button type="submit" class="btn btn-danger rounded-pill px-4 fw-bold">تأكيد الحذف</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        (function () {
            const CATEGORIES_MAP = @js($categoriesPayload ?? []);
            const UPDATE_URL_TEMPLATE = @js(route('teacher-categories.update', ['teacher_category' => '__ID__']));
            const DESTROY_URL_TEMPLATE = @js(route('teacher-categories.destroy', ['teacher_category' => '__ID__']));
            const VALIDATION_CONTEXT = @js($errors->any() ? old('_form_context') : null);
            const OLD_EDIT_ID = @js(old('_edit_category_id'));
            const OLD_INPUT = @js([
                'name' => old('name'),
                'egypt_rate' => old('egypt_rate'),
                'arab_rate' => old('arab_rate'),
                'foreign_rate' => old('foreign_rate'),
            ]);

            let currentCategoryForTeachers = null;

            function escapeHtml(value) {
                return String(value ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            }

            function formatNum(value) {
                const n = Number(value);
                if (!Number.isFinite(n) || n < 0) return '0';
                return Number(n.toFixed(2)).toString();
            }

            function getCategory(id) {
                return CATEGORIES_MAP[String(id)] || CATEGORIES_MAP[Number(id)] || null;
            }

            function updateHalfHourPreview(prefix) {
                const egypt = Number(document.getElementById(`${prefix}_egypt_rate`)?.value || 0);
                const arab = Number(document.getElementById(`${prefix}_arab_rate`)?.value || 0);
                const foreign = Number(document.getElementById(`${prefix}_foreign_rate`)?.value || 0);

                document.getElementById(`${prefix}_half_egypt`).textContent = formatNum(egypt / 2);
                document.getElementById(`${prefix}_half_arab`).textContent = formatNum(arab / 2);
                document.getElementById(`${prefix}_half_foreign`).textContent = formatNum(foreign / 2);
            }

            // --- Category Teachers Modal Rendering & Live Filtering ---
            function renderTeachersList() {
                if (!currentCategoryForTeachers) return;

                const allTeachers = Array.isArray(currentCategoryForTeachers.teachers)
                    ? currentCategoryForTeachers.teachers
                    : [];
                const query = (document.getElementById('tmSearchInput').value || '').trim().toLowerCase();
                const onlineOnly = Boolean(document.getElementById('tmOnlineOnlyToggle').checked);

                const filtered = allTeachers.filter(teacher => {
                    if (onlineOnly && !teacher.is_online) {
                        return false;
                    }
                    if (query !== '') {
                        const haystack = `${teacher.name} ${teacher.email} ${teacher.phone}`.toLowerCase();
                        return haystack.includes(query);
                    }
                    return true;
                });

                document.getElementById('tmFilterCounter').textContent =
                    `عرض ${filtered.length} من ${allTeachers.length} معلم`;

                const listContainer = document.getElementById('tmTeachersList');

                if (allTeachers.length === 0) {
                    listContainer.innerHTML = `
                        <div class="text-center py-5 text-muted bg-white rounded-4 border">
                            <i class="fa-solid fa-user-slash fs-2 opacity-25 mb-2 d-block"></i>
                            <h6 class="fw-bold text-dark mb-1">لا يوجد معلمون مسجلون في هذه الفئة حالياً</h6>
                            <p class="small mb-0">يمكنك تعيين المعلمين لهذه الفئة من صفحة إدارة المعلمين.</p>
                        </div>`;
                    return;
                }

                if (filtered.length === 0) {
                    listContainer.innerHTML = `
                        <div class="text-center py-5 text-muted bg-white rounded-4 border">
                            <i class="fa-solid fa-magnifying-glass fs-2 opacity-25 mb-2 d-block"></i>
                            <h6 class="fw-bold text-dark mb-1">لا توجد نتائج تطابق الفلتر الحالي</h6>
                            <p class="small mb-0">جرّب تعديل كلمة البحث أو إلغاء فلتر المتصلين فقط.</p>
                        </div>`;
                    return;
                }

                listContainer.innerHTML = filtered.map(teacher => {
                    const avatarHtml = teacher.photo_url
                        ? `<img src="${escapeHtml(teacher.photo_url)}" alt="${escapeHtml(teacher.name)}" class="teacher-avatar-img">`
                        : `<div class="teacher-avatar-initials">${escapeHtml(teacher.initials)}</div>`;

                    const statusDotClass = teacher.is_online ? 'online' : 'offline';
                    const statusLabel = teacher.is_online
                        ? '<span class="badge bg-success-subtle text-success rounded-pill" style="font-size: 0.68rem;">متصل الآن</span>'
                        : '<span class="badge bg-secondary-subtle text-secondary rounded-pill" style="font-size: 0.68rem;">غير متصل</span>';

                    const phoneHtml = teacher.phone
                        ? `<span class="text-muted small"><i class="fa-solid fa-phone me-1"></i><span dir="ltr">${escapeHtml(teacher.phone)}</span></span>`
                        : '';

                    const balanceFormatted = Number(teacher.balance || 0).toLocaleString('en-US', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2,
                    });

                    return `
                        <div class="teacher-item-card">
                            <div class="d-flex align-items-center gap-3">
                                <div class="teacher-avatar-wrap">
                                    ${avatarHtml}
                                    <span class="online-status-dot ${statusDotClass}" title="${teacher.is_online ? 'متصل' : 'غير متصل'}"></span>
                                </div>
                                <div class="text-start">
                                    <div class="d-flex align-items-center flex-wrap gap-2">
                                        <span class="fw-bold text-dark">${escapeHtml(teacher.name)}</span>
                                        ${statusLabel}
                                    </div>
                                    <div class="d-flex flex-wrap gap-3 mt-1">
                                        <span class="text-muted small"><i class="fa-solid fa-envelope me-1"></i>${escapeHtml(teacher.email || '—')}</span>
                                        ${phoneHtml}
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-2 ms-auto">
                                <span class="badge bg-success-subtle text-success rounded-pill px-3 py-2 fw-bold">
                                    <i class="fa-solid fa-wallet me-1"></i> ${balanceFormatted} ج.م
                                </span>
                                <span class="badge bg-light text-dark border rounded-pill px-3 py-2 fw-bold">
                                    <i class="fa-regular fa-clock me-1"></i> ${Number(teacher.minutes || 0).toLocaleString()} دقيقة
                                </span>
                            </div>
                        </div>`;
                }).join('');
            }

            function openTeachersModal(categoryId) {
                const cat = getCategory(categoryId);
                if (!cat) return;

                currentCategoryForTeachers = cat;

                document.getElementById('tmCategoryName').textContent = `معلمو ${cat.name}`;
                document.getElementById('tmTeacherCountBadge').textContent = `${cat.teachers_count} معلم`;
                document.getElementById('tmEgyptRate').textContent = `مصري: ${formatNum(cat.egypt_rate)} ج.م/س`;
                document.getElementById('tmArabRate').textContent = `عربي: ${formatNum(cat.arab_rate)} ج.م/س`;
                document.getElementById('tmForeignRate').textContent = `غير عربي: ${formatNum(cat.foreign_rate)} ج.م/س`;

                document.getElementById('tmSearchInput').value = '';
                document.getElementById('tmOnlineOnlyToggle').checked = false;

                renderTeachersList();
                bootstrap.Modal.getOrCreateInstance(document.getElementById('categoryTeachersModal')).show();
            }

            function openEditModal(categoryId, overrideValues = null) {
                const cat = getCategory(categoryId);
                if (!cat) return;

                document.getElementById('editCategoryForm').action =
                    UPDATE_URL_TEMPLATE.replace('__ID__', encodeURIComponent(cat.id));
                document.getElementById('edit_category_id_hidden').value = String(cat.id);
                document.getElementById('editModalTitle').textContent = `تعديل ${cat.name}`;

                document.getElementById('edit_name').value = overrideValues?.name ?? cat.name;
                document.getElementById('edit_egypt_rate').value = overrideValues?.egypt_rate ?? formatNum(cat.egypt_rate);
                document.getElementById('edit_arab_rate').value = overrideValues?.arab_rate ?? formatNum(cat.arab_rate);
                document.getElementById('edit_foreign_rate').value = overrideValues?.foreign_rate ?? formatNum(cat.foreign_rate);

                updateHalfHourPreview('edit');
                bootstrap.Modal.getOrCreateInstance(document.getElementById('editCategoryModal')).show();
            }

            function openDeleteModal(categoryId) {
                const cat = getCategory(categoryId);
                if (!cat || cat.teachers_count > 0) return;

                document.getElementById('deleteCategoryForm').action =
                    DESTROY_URL_TEMPLATE.replace('__ID__', encodeURIComponent(cat.id));
                document.getElementById('deleteCategoryName').textContent = cat.name;

                bootstrap.Modal.getOrCreateInstance(document.getElementById('deleteCategoryModal')).show();
            }

            document.addEventListener('DOMContentLoaded', () => {
                // Auto-dismiss toasts after 5 seconds
                setTimeout(() => {
                    document.querySelectorAll('.custom-toast').forEach(toast => {
                        toast.style.animation = 'slideOutRight 0.5s ease-in forwards';
                        setTimeout(() => toast.remove(), 500);
                    });
                }, 5000);

                // Modal triggers
                document.querySelectorAll('.js-open-add-modal').forEach(btn => {
                    btn.addEventListener('click', () => {
                        updateHalfHourPreview('add');
                        bootstrap.Modal.getOrCreateInstance(document.getElementById('addCategoryModal')).show();
                    });
                });

                document.querySelectorAll('.js-open-teachers-modal').forEach(btn => {
                    btn.addEventListener('click', () => openTeachersModal(btn.dataset.categoryId));
                });

                document.querySelectorAll('.js-open-edit-modal').forEach(btn => {
                    btn.addEventListener('click', () => openEditModal(btn.dataset.categoryId));
                });

                document.querySelectorAll('.js-open-delete-modal').forEach(btn => {
                    btn.addEventListener('click', () => openDeleteModal(btn.dataset.categoryId));
                });

                // Live 30-min earnings preview listeners
                document.querySelectorAll('.js-add-rate').forEach(input => {
                    input.addEventListener('input', () => updateHalfHourPreview('add'));
                });
                document.querySelectorAll('.js-edit-rate').forEach(input => {
                    input.addEventListener('input', () => updateHalfHourPreview('edit'));
                });

                // Category Teachers Modal search & online toggle
                document.getElementById('tmSearchInput').addEventListener('input', renderTeachersList);
                document.getElementById('tmOnlineOnlyToggle').addEventListener('change', renderTeachersList);

                // Auto-reopen modal on validation failure preserving old() values
                if (VALIDATION_CONTEXT === 'add') {
                    updateHalfHourPreview('add');
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('addCategoryModal')).show();
                } else if (VALIDATION_CONTEXT === 'edit' && OLD_EDIT_ID) {
                    openEditModal(OLD_EDIT_ID, OLD_INPUT);
                }
            });
        })();
    </script>
@endsection
