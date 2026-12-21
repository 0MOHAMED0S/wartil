@extends('dashboard.layouts.master')

@section('styles')
    <style>
        :root {
            --trk-primary: #0d9488;
            --trk-dark: #1a4d2e;
            --trk-soft: #f0fdfa;
            --trk-border: #e2e8f0;
            --trk-muted: #64748b;
        }

        /* --- Executive Toasts (Includes slideOutRight) --- */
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

        .online-pulse-dot {
            width: 8px;
            height: 8px;
            background: #16a34a;
            border-radius: 50%;
            display: inline-block;
            animation: pulseOnline 1.6s infinite;
        }

        @keyframes pulseOnline {
            0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(22, 163, 74, 0.65); }
            70% { transform: scale(1); box-shadow: 0 0 0 6px rgba(22, 163, 74, 0); }
            100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(22, 163, 74, 0); }
        }

        .btn-premium {
            background: linear-gradient(135deg, var(--trk-dark) 0%, var(--trk-primary) 100%);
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

        /* --- Track Filter Pills --- */
        .pills-wrap {
            display: flex;
            gap: 8px;
            overflow-x: auto;
            padding-bottom: 4px;
            scrollbar-width: none;
        }

        .pills-wrap::-webkit-scrollbar { display: none; }

        .pill-btn {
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

        .pill-btn:hover:not(.active) {
            border-color: var(--trk-primary);
            color: var(--trk-primary);
            background: var(--trk-soft);
        }

        .pill-btn.active {
            background: linear-gradient(135deg, var(--trk-dark), var(--trk-primary));
            color: #ffffff;
            border-color: transparent;
            box-shadow: 0 4px 10px rgba(13, 148, 136, 0.22);
        }

        .pill-count {
            background: rgba(15, 23, 42, 0.08);
            border-radius: 999px;
            padding: 1px 8px;
            font-size: 0.72rem;
            font-weight: 800;
        }

        .pill-btn.active .pill-count {
            background: rgba(255, 255, 255, 0.22);
        }

        /* --- Track Cards --- */
        .track-card {
            background: #ffffff;
            border-radius: 20px;
            border: 1px solid var(--trk-border);
            padding: 20px;
            height: 100%;
            display: flex;
            flex-direction: column;
            position: relative;
            transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
            box-shadow: 0 6px 16px -4px rgba(15, 23, 42, 0.04);
        }

        .track-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 16px 28px -8px rgba(13, 148, 136, 0.14);
            border-color: rgba(13, 148, 136, 0.4);
        }

        .track-card.is-stopped {
            background: #f8fafc;
            opacity: 0.85;
        }

        .track-icon-box {
            width: 58px;
            height: 58px;
            border-radius: 16px;
            background: var(--trk-soft);
            color: var(--trk-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.6rem;
            overflow: hidden;
            border: 1px solid #ccfbf1;
            flex-shrink: 0;
        }

        .track-icon-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .marketing-pill {
            background: linear-gradient(135deg, #f59e0b, #d97706);
            color: #ffffff;
            font-size: 0.7rem;
            font-weight: 800;
            padding: 3px 10px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .teachers-count-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 999px;
            background: #f0fdfa;
            color: #0f766e;
            border: 1px solid #99f6e4;
            font-size: 0.78rem;
            font-weight: 700;
            text-decoration: none;
            transition: all 0.18s ease;
        }

        .teachers-count-link:hover {
            background: #0d9488;
            color: #ffffff;
            border-color: #0d9488;
        }

        .add-track-card {
            border: 2px dashed #cbd5e1;
            border-radius: 20px;
            background: #ffffff;
            min-height: 240px;
            height: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            padding: 24px;
            text-align: center;
            transition: all 0.22s ease;
        }

        .add-track-card:hover {
            border-color: var(--trk-primary);
            background: var(--trk-soft);
            transform: translateY(-4px);
        }

        /* --- Teachers Filter Panel & Table --- */
        .filter-panel {
            background: #ffffff;
            border-radius: 18px;
            padding: 18px 20px;
            border: 1px solid var(--trk-border);
            box-shadow: 0 4px 12px -4px rgba(15, 23, 42, 0.04);
            margin-bottom: 18px;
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
            border-color: var(--trk-primary);
            box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.12);
        }

        .table-card {
            border-radius: 18px;
            overflow: hidden;
            border: 1px solid var(--trk-border);
            box-shadow: 0 8px 22px -6px rgba(15, 23, 42, 0.05);
            background: #ffffff;
        }

        .teachers-table {
            width: 100%;
            margin-bottom: 0;
        }

        .teachers-table th {
            padding: 15px 16px;
            font-size: 0.8rem;
            font-weight: 800;
            color: #475569;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            white-space: nowrap;
        }

        .teachers-table td {
            padding: 15px 16px;
            vertical-align: middle;
            border-bottom: 1px solid #f1f5f9;
        }

        .teachers-table tbody tr:hover td {
            background-color: #f8fafc;
        }

        .avatar-wrapper {
            position: relative;
            display: inline-flex;
            flex-shrink: 0;
        }

        .teacher-avatar-box {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            overflow: hidden;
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
            object-position: center top;
        }

        .presence-dot {
            width: 11px;
            height: 11px;
            border-radius: 50%;
            border: 2px solid #ffffff;
            position: absolute;
            bottom: -2px;
            left: -2px;
        }

        .presence-dot.online { background: #16a34a; }
        .presence-dot.offline { background: #94a3b8; }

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
            background: var(--trk-soft);
            border-color: var(--trk-primary);
            color: var(--trk-primary);
            transform: translateY(-1px);
        }

        .icon-action-btn.btn-del { color: #ef4444; }
        .icon-action-btn.btn-del:hover { background: #fef2f2; border-color: #ef4444; color: #dc2626; }

        /* --- Mobile Teacher Cards --- */
        .mobile-teacher-card {
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid var(--trk-border);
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

        .form-control-pro {
            border-radius: 11px;
            padding: 10px 14px;
            border: 1.5px solid #e2e8f0;
            background-color: #f8fafc;
            font-size: 0.9rem;
            font-weight: 600;
        }

        .form-control-pro:focus {
            background-color: #ffffff;
            border-color: var(--trk-primary);
            box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.12);
        }

        .image-preview-box {
            width: 86px;
            height: 86px;
            border-radius: 16px;
            border: 2px dashed #cbd5e1;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            background: #f8fafc;
            margin: 0 auto 10px;
        }

        .image-preview-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .track-checkbox-label {
            display: flex;
            align-items: center;
            gap: 10px;
            border: 1.5px solid #e2e8f0;
            border-radius: 12px;
            padding: 11px 14px;
            cursor: pointer;
            background: #ffffff;
            transition: all 0.18s ease;
            height: 100%;
        }

        .track-checkbox-label:has(input:checked) {
            border-color: var(--trk-primary);
            background: var(--trk-soft);
        }

        .profile-cover-strip {
            height: 76px;
            background: linear-gradient(135deg, #1a4d2e 0%, #0d9488 70%, #14b8a6 100%);
            position: relative;
        }

        .modal-avatar-lg {
            width: 104px;
            height: 104px;
            border-radius: 50%;
            border: 4px solid #ffffff;
            box-shadow: 0 8px 20px rgba(15, 23, 42, 0.14);
            background: linear-gradient(135deg, #ccfbf1, #99f6e4);
            color: #115e59;
            margin: -52px auto 12px;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 2.1rem;
            position: relative;
            z-index: 2;
        }

        .modal-avatar-lg img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center top;
        }

        .detail-card {
            background: #f8fafc;
            border-radius: 14px;
            padding: 16px;
            border: 1px solid #e2e8f0;
            height: 100%;
        }

        .rate-pill-box {
            background: #ffffff;
            border: 1px solid #ccfbf1;
            border-radius: 12px;
            padding: 10px 12px;
            text-align: center;
        }

        @media (max-width: 768px) {
            .fixed-alert-container { right: 10px; left: 10px; top: 10px; width: auto; max-width: none; }
            .profile-cover-strip { height: 64px; }
            .modal-avatar-lg { width: 88px; height: 88px; margin-top: -44px; font-size: 1.8rem; }
        }
    </style>
@endsection

@section('title')
    <h5 class="m-0 fw-bold fs-5 text-dark">إدارة المسارات وطاقم المعلمين</h5>
@endsection

@section('content')
    @php
        $currentTrackFilter = request('track_id', 'all');
        $currentCategoryFilter = request('category_id', 'all');
        $currentOnlineFilter = request('online', 'all');
        $hasActiveTeacherFilters = ($currentTrackFilter !== 'all')
            || ($currentCategoryFilter !== 'all')
            || ($currentOnlineFilter !== 'all')
            || request()->filled('search')
            || ((int) request('per_page', 15) !== 15);
    @endphp

    {{-- Executive Toast Container (Success + Error + Validation Errors) --}}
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
            @foreach ($errors->all() as $error)
                <div class="custom-toast error shadow-lg" role="alert">
                    <div class="toast-content">
                        <i class="fa-solid fa-triangle-exclamation text-danger fs-4"></i>
                        <div class="flex-grow-1">
                            <span class="toast-title">تحقق من البيانات</span>
                            <p class="toast-message">{{ $error }}</p>
                        </div>
                        <button type="button" class="btn-close" onclick="this.closest('.custom-toast').remove()"></button>
                    </div>
                </div>
            @endforeach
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
                        <li class="breadcrumb-item small active text-success fw-bold">المسارات التعليمية</li>
                    </ol>
                </nav>
                <h4 class="fw-bold text-dark m-0">المسارات التعليمية وتوزيع طاقم المعلمين</h4>
                <p class="text-muted small mt-1 mb-0">
                    إدارة مناهج التلاوة والحفظ، متابعة فئات التسعير بالجنيه المصري، وإسناد المسارات للمعلمين.
                </p>
            </div>
            @canPerm('tracks', 'create')
                <button type="button" class="btn btn-premium" data-bs-toggle="modal" data-bs-target="#addTrackModal">
                    <i class="fa-solid fa-plus me-2"></i> إضافة مسار جديد
                </button>
            @endcanPerm
        </div>

        {{-- 1. Executive 4-Card KPI Row --}}
        <div class="row g-3 mb-4">
            <div class="col-6 col-xl-3">
                <div class="kpi-card d-flex flex-column justify-content-between gap-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted fw-bold">المسارات التعليمية</small>
                        <span class="kpi-icon" style="background: #f0fdfa; color: #0d9488;">
                            <i class="fa-solid fa-layer-group"></i>
                        </span>
                    </div>
                    <div>
                        <h3 class="m-0 fw-bold text-dark">{{ number_format($stats['total_tracks']) }} <small class="fs-6 fw-normal text-muted">مسار</small></h3>
                        <small class="text-muted" style="font-size: 0.74rem;">
                            <span class="text-success fw-bold">{{ $stats['active_tracks'] }} نشط</span> &bull; {{ $stats['stopped_tracks'] }} متوقف
                        </small>
                    </div>
                </div>
            </div>

            <div class="col-6 col-xl-3">
                <div class="kpi-card d-flex flex-column justify-content-between gap-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted fw-bold">طاقم المعلمين</small>
                        <span class="kpi-icon" style="background: #eff6ff; color: #2563eb;">
                            <i class="fa-solid fa-chalkboard-user"></i>
                        </span>
                    </div>
                    <div>
                        <h3 class="m-0 fw-bold text-dark">{{ number_format($stats['total_teachers']) }} <small class="fs-6 fw-normal text-muted">معلم</small></h3>
                        <small class="text-success fw-bold d-inline-flex align-items-center gap-1" style="font-size: 0.74rem;">
                            @if ($stats['online_teachers'] > 0)
                                <span class="online-pulse-dot"></span>
                            @endif
                            <span>{{ number_format($stats['online_teachers']) }} متصل الآن</span>
                        </small>
                    </div>
                </div>
            </div>

            <div class="col-6 col-xl-3">
                <div class="kpi-card d-flex flex-column justify-content-between gap-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted fw-bold">توزيع الفئات</small>
                        <span class="kpi-icon" style="background: #faf5ff; color: #7c3aed;">
                            <i class="fa-solid fa-tags"></i>
                        </span>
                    </div>
                    <div>
                        <h3 class="m-0 fw-bold text-dark">{{ number_format($stats['categorized_teachers']) }} <small class="fs-6 fw-normal text-muted">مصنّف</small></h3>
                        @if ($stats['unassigned_category_teachers'] > 0)
                            <a href="{{ route('tracks.index', ['category_id' => 'unassigned']) }}#teachersSection"
                                class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill text-decoration-none mt-1"
                                style="font-size: 0.7rem;">
                                <i class="fa-solid fa-triangle-exclamation me-1"></i> {{ $stats['unassigned_category_teachers'] }} بدون فئة
                            </a>
                        @else
                            <small class="text-success fw-bold" style="font-size: 0.74rem;">جميع المعلمين مصنّفون</small>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-6 col-xl-3">
                <div class="kpi-card d-flex flex-column justify-content-between gap-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted fw-bold">محافظ وأرصدة المعلمين</small>
                        <span class="kpi-icon" style="background: #fef3c7; color: #d97706;">
                            <i class="fa-solid fa-wallet"></i>
                        </span>
                    </div>
                    <div>
                        <h3 class="m-0 fw-bold text-success">
                            {{ number_format($stats['total_teachers_balance'], 2) }} <small class="fs-6 fw-normal text-muted">ج.م</small>
                        </h3>
                        <small class="text-muted fw-bold" style="font-size: 0.74rem;">
                            <i class="fa-regular fa-clock me-1"></i> {{ number_format($stats['total_teachers_minutes']) }} دقيقة
                        </small>
                    </div>
                </div>
            </div>
        </div>

        {{-- 2. Track Cards Section --}}
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
            <h5 class="fw-bold m-0 text-dark">
                <i class="fa-solid fa-book-quran text-success me-2"></i> شبكة المسارات التعليمية
            </h5>
            <div class="pills-wrap">
                <button type="button" class="pill-btn js-track-status-pill active" data-filter="all">
                    <span>الكل</span>
                    <span class="pill-count">{{ $stats['total_tracks'] }}</span>
                </button>
                <button type="button" class="pill-btn js-track-status-pill" data-filter="active">
                    <span>النشطة</span>
                    <span class="pill-count">{{ $stats['active_tracks'] }}</span>
                </button>
                <button type="button" class="pill-btn js-track-status-pill" data-filter="stopped">
                    <span>المتوقفة</span>
                    <span class="pill-count">{{ $stats['stopped_tracks'] }}</span>
                </button>
            </div>
        </div>

        <div class="row g-3 mb-5" id="tracksGrid">
            @canPerm('tracks', 'create')
                <div class="col-12 col-md-6 col-lg-4 col-xl-3">
                    <div class="add-track-card" data-bs-toggle="modal" data-bs-target="#addTrackModal">
                        <div class="kpi-icon mb-3" style="width: 56px; height: 56px; border-radius: 50%; background: #f0fdfa; color: #0d9488; font-size: 1.4rem;">
                            <i class="fa-solid fa-plus"></i>
                        </div>
                        <h6 class="fw-bold text-dark mb-1">إضافة مسار جديد</h6>
                        <small class="text-muted">إنشاء منهج تعليمي جديد للمنصة</small>
                    </div>
                </div>
            @endcanPerm

            @foreach ($tracks as $track)
                <div class="col-12 col-md-6 col-lg-4 col-xl-3 js-track-item" data-status="{{ $track->status }}">
                    <div class="track-card {{ $track->status === 'stopped' ? 'is-stopped' : '' }}">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                            <div class="track-icon-box">
                                @if ($track->resolved_icon_url)
                                    <img src="{{ $track->resolved_icon_url }}" alt="{{ $track->name }}" class="js-icon-img">
                                    <i class="fa-solid fa-book-open-reader d-none"></i>
                                @else
                                    <i class="fa-solid fa-book-open-reader"></i>
                                @endif
                            </div>

                            <div class="d-flex align-items-center gap-1">
                                @canPerm('tracks', 'edit')
                                    <button type="button" class="icon-action-btn js-open-edit-track"
                                        data-track-id="{{ $track->id }}" title="تعديل المسار">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                @endcanPerm
                                @canPerm('tracks', 'delete')
                                    <button type="button" class="icon-action-btn btn-del js-open-delete-track"
                                        data-track-id="{{ $track->id }}" title="حذف المسار">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                @endcanPerm
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-1 mb-2">
                            @if ($track->marketing_value)
                                <span class="marketing-pill"><i class="fa-solid fa-bolt"></i> {{ $track->marketing_value }}</span>
                            @endif
                            @if ($track->target_group)
                                <span class="badge bg-light text-secondary border rounded-pill px-2 py-1" style="font-size: 0.7rem;">
                                    <i class="fa-solid fa-users-viewfinder me-1 text-success"></i>{{ $track->target_group }}
                                </span>
                            @endif
                        </div>

                        <h6 class="fw-bold text-dark mb-2">{{ $track->name }}</h6>
                        <p class="text-muted small mb-3 flex-grow-1">{{ \Illuminate\Support\Str::limit($track->description, 85, '...') }}</p>

                        <div class="mb-3">
                            <a href="{{ route('tracks.index', ['track_id' => $track->id]) }}#teachersSection"
                                class="teachers-count-link" title="تصفية جدول المعلمين حسب هذا المسار">
                                <i class="fa-solid fa-chalkboard-user"></i>
                                <span>{{ $track->teachers_count ?? 0 }} معلم مسجل</span>
                            </a>
                        </div>

                        <div class="pt-3 border-top d-flex justify-content-between align-items-center">
                            <span class="badge rounded-pill px-3 py-1 fw-bold {{ $track->status === 'active' ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-secondary-subtle text-secondary border border-secondary-subtle' }}">
                                {{ $track->status === 'active' ? 'نشط' : 'متوقف' }}
                            </span>

                            <form action="{{ route('tracks.update', $track->id) }}" method="POST" class="m-0">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="name" value="{{ $track->name }}">
                                <input type="hidden" name="description" value="{{ $track->description }}">
                                <input type="hidden" name="target_group" value="{{ $track->target_group }}">
                                <input type="hidden" name="marketing_value" value="{{ $track->marketing_value }}">
                                <input type="hidden" name="status" value="{{ $track->status === 'active' ? 'stopped' : 'active' }}">
                                <div class="form-check form-switch m-0 p-0" title="تبديل حالة المسار">
                                    <input class="form-check-input m-0 shadow-none" type="checkbox" role="switch"
                                        onchange="this.form.submit()" {{ $track->status === 'active' ? 'checked' : '' }}
                                        style="width: 2.6rem; height: 1.35rem; cursor: pointer;">
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- 3. Server-Side Filtered & Paginated Teachers Section --}}
        <div id="teachersSection" class="pt-2">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h5 class="fw-bold m-0 text-dark">
                    <i class="fa-solid fa-chalkboard-user text-success me-2"></i> طاقم المعلمين والمسارات المسندة
                </h5>
                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-2 fw-bold">
                    {{ number_format($teachers->total()) }} معلم مطابق
                </span>
            </div>

            {{-- Server-Side Filter Bar --}}
            <form action="{{ route('tracks.index') }}#teachersSection" method="GET" id="teachersFilterForm" class="filter-panel">
                <div class="row g-2 align-items-end">
                    <div class="col-12 col-md-6 col-xl-3">
                        <label class="form-label small fw-bold text-muted mb-1" for="teacherSearchInput">بحث سريع</label>
                        <input type="text" name="search" id="teacherSearchInput" class="form-control filter-input"
                            placeholder="الاسم، البريد، الهاتف، أو #المعرف..." value="{{ request('search') }}">
                    </div>

                    <div class="col-6 col-md-3 col-xl-2">
                        <label class="form-label small fw-bold text-muted mb-1" for="trackFilter">المسار</label>
                        <select name="track_id" id="trackFilter" class="form-select filter-input js-auto-submit">
                            <option value="all" {{ $currentTrackFilter === 'all' ? 'selected' : '' }}>كل المسارات</option>
                            @foreach ($tracks as $t)
                                <option value="{{ $t->id }}" {{ (string) $currentTrackFilter === (string) $t->id ? 'selected' : '' }}>
                                    {{ $t->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-6 col-md-3 col-xl-2">
                        <label class="form-label small fw-bold text-muted mb-1" for="categoryFilter">فئة التسعير</label>
                        <select name="category_id" id="categoryFilter" class="form-select filter-input js-auto-submit">
                            <option value="all" {{ $currentCategoryFilter === 'all' ? 'selected' : '' }}>كل الفئات</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}" {{ (string) $currentCategoryFilter === (string) $cat->id ? 'selected' : '' }}>
                                    {{ $cat->name }}
                                </option>
                            @endforeach
                            <option value="unassigned" {{ $currentCategoryFilter === 'unassigned' ? 'selected' : '' }}>بدون فئة</option>
                        </select>
                    </div>

                    <div class="col-6 col-md-4 col-xl-2">
                        <label class="form-label small fw-bold text-muted mb-1" for="onlineFilter">حالة الاتصال</label>
                        <select name="online" id="onlineFilter" class="form-select filter-input js-auto-submit">
                            <option value="all" {{ $currentOnlineFilter === 'all' ? 'selected' : '' }}>الكل</option>
                            <option value="online" {{ $currentOnlineFilter === 'online' ? 'selected' : '' }}>متصل الآن</option>
                            <option value="offline" {{ $currentOnlineFilter === 'offline' ? 'selected' : '' }}>غير متصل</option>
                        </select>
                    </div>

                    <div class="col-6 col-md-4 col-xl-1" style="min-width: 92px;">
                        <label class="form-label small fw-bold text-muted mb-1" for="perPageFilter">لكل صفحة</label>
                        <select name="per_page" id="perPageFilter" class="form-select filter-input js-auto-submit">
                            @foreach ($allowedPerPage as $size)
                                <option value="{{ $size }}" {{ $perPage === $size ? 'selected' : '' }}>{{ $size }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12 col-md-4 col-xl-auto d-flex gap-2">
                        <button type="submit" class="btn btn-success rounded-pill px-4 fw-bold">
                            <i class="fa-solid fa-filter me-1"></i> تطبيق
                        </button>
                        @if ($hasActiveTeacherFilters)
                            <a href="{{ route('tracks.index') }}#teachersSection" class="btn btn-outline-secondary rounded-pill px-3 fw-bold">
                                <i class="fa-solid fa-rotate-left me-1"></i> إعادة ضبط الفلاتر
                            </a>
                        @endif
                    </div>
                </div>
            </form>

            {{-- Dual Responsive Teachers Table / Mobile Cards --}}
            <div class="table-card mb-5">
                @if ($teachers->isEmpty())
                    <div class="text-center py-5 px-3 text-muted">
                        <i class="fa-solid fa-user-slash fs-1 opacity-25 mb-3 d-block"></i>
                        <h6 class="fw-bold text-dark">لا يوجد معلمون يطابقون الفلاتر الحالية</h6>
                        <p class="small mb-3">جرب تغيير خيارات البحث أو الفئة أو المسار.</p>
                        @if ($hasActiveTeacherFilters)
                            <a href="{{ route('tracks.index') }}#teachersSection" class="btn btn-outline-success btn-sm rounded-pill px-4 fw-bold">
                                عرض جميع المعلمين
                            </a>
                        @endif
                    </div>
                @else
                    {{-- Desktop Table (d-none d-lg-block) --}}
                    <div class="d-none d-lg-block table-responsive">
                        <table class="table teachers-table align-middle">
                            <thead>
                                <tr>
                                    <th class="text-start">المعلم والمعرف</th>
                                    <th class="text-start">الفئة والتسعير (ج.م)</th>
                                    <th class="text-center">المحفظة والرصيد الزمني</th>
                                    <th class="text-start" style="width: 26%;">المسارات المسندة</th>
                                    <th class="text-end">الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($teachers as $teacher)
                                    @php
                                        $item = $teacher->display;
                                        $cat = $item->category;
                                    @endphp
                                    <tr>
                                        {{-- Teacher Real Photo + Online Dot --}}
                                        <td class="text-start">
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="avatar-wrapper">
                                                    <div class="teacher-avatar-box">
                                                        @if ($item->photo_url)
                                                            <img src="{{ $item->photo_url }}" alt="{{ $item->name }}" class="js-avatar-img">
                                                            <span class="d-none">{{ $item->initials }}</span>
                                                        @else
                                                            <span>{{ $item->initials }}</span>
                                                        @endif
                                                    </div>
                                                    <span class="presence-dot {{ $item->is_online ? 'online' : 'offline' }}"
                                                        title="{{ $item->is_online ? 'متصل الآن' : 'غير متصل' }}"></span>
                                                </div>
                                                <div class="min-w-0">
                                                    <div class="fw-bold text-dark small text-truncate" style="max-width: 185px;">
                                                        {{ $item->name }}
                                                    </div>
                                                    <div class="d-flex align-items-center gap-2">
                                                        <span class="badge bg-light text-secondary border font-monospace" style="font-size: 0.68rem;">#{{ $item->id }}</span>
                                                        <small class="text-muted text-truncate" style="max-width: 145px; font-size: 0.72rem;">{{ $item->email }}</small>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>

                                        {{-- Teacher Category & EGP Pricing (Replaces Legacy USD Salary) --}}
                                        <td class="text-start">
                                            @if ($cat)
                                                <div class="mb-1">
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1 fw-bold">
                                                        <i class="fa-solid fa-award me-1"></i> {{ $cat['name'] }}
                                                    </span>
                                                </div>
                                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-muted fw-bold js-open-teacher-details"
                                                    data-teacher-id="{{ $item->id }}" style="font-size: 0.72rem;">
                                                    <i class="fa-solid fa-coins text-success me-1"></i>
                                                    {{ number_format($cat['egypt_rate'], 0) }} / {{ number_format($cat['arab_rate'], 0) }} / {{ number_format($cat['foreign_rate'], 0) }} ج.م — تفاصيل التسعير
                                                </button>
                                            @else
                                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-2 py-1 fw-bold">
                                                    بدون فئة
                                                </span>
                                            @endif
                                        </td>

                                        {{-- Actual EGP Wallet Balance & Minutes --}}
                                        <td class="text-center">
                                            <div class="fw-bold text-success small">{{ $item->balance_formatted }} ج.م</div>
                                            <span class="badge bg-primary-subtle text-primary rounded-pill mt-1 px-2" style="font-size: 0.72rem;">
                                                <i class="fa-regular fa-clock me-1"></i> {{ number_format($item->minutes) }} دقيقة
                                            </span>
                                        </td>

                                        {{-- Assigned Tracks --}}
                                        <td class="text-start">
                                            <div class="d-flex flex-wrap gap-1">
                                                @forelse ($item->tracks as $t)
                                                    <span class="badge bg-light text-dark border rounded-pill px-2 py-1 fw-bold" style="font-size: 0.7rem;">
                                                        {{ $t['name'] }}
                                                    </span>
                                                @empty
                                                    <span class="text-muted small">غير مسند</span>
                                                @endforelse
                                            </div>
                                        </td>

                                        {{-- Actions --}}
                                        <td class="text-end">
                                            <div class="d-inline-flex align-items-center gap-1">
                                                @canPerm('tracks', 'assign')
                                                    <button type="button" class="icon-action-btn text-warning js-open-teacher-tracks"
                                                        data-teacher-id="{{ $item->id }}" title="تعديل المسارات">
                                                        <i class="fa-solid fa-layer-group"></i>
                                                    </button>
                                                @endcanPerm
                                                <button type="button" class="icon-action-btn text-success js-open-teacher-details"
                                                    data-teacher-id="{{ $item->id }}" title="عرض الملف الكامل">
                                                    <i class="fa-solid fa-id-card"></i>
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
                        @foreach ($teachers as $teacher)
                            @php
                                $item = $teacher->display;
                                $cat = $item->category;
                            @endphp
                            <div class="mobile-teacher-card">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                    <div class="d-flex align-items-center gap-2 min-w-0">
                                        <div class="avatar-wrapper">
                                            <div class="teacher-avatar-box">
                                                @if ($item->photo_url)
                                                    <img src="{{ $item->photo_url }}" alt="{{ $item->name }}" class="js-avatar-img">
                                                    <span class="d-none">{{ $item->initials }}</span>
                                                @else
                                                    <span>{{ $item->initials }}</span>
                                                @endif
                                            </div>
                                            <span class="presence-dot {{ $item->is_online ? 'online' : 'offline' }}"></span>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="fw-bold text-dark small text-truncate">{{ $item->name }}</div>
                                            <small class="text-muted d-block text-truncate">#{{ $item->id }} &bull; {{ $item->email }}</small>
                                        </div>
                                    </div>
                                    @if ($cat)
                                        <span class="badge bg-success-subtle text-success rounded-pill px-2 py-1 fw-bold" style="font-size: 0.7rem;">
                                            {{ $cat['name'] }}
                                        </span>
                                    @else
                                        <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill px-2 py-1 fw-bold" style="font-size: 0.7rem;">
                                            بدون فئة
                                        </span>
                                    @endif
                                </div>

                                <div class="d-flex justify-content-between align-items-center bg-light rounded-3 px-3 py-2 mb-2 small">
                                    <span class="fw-bold text-success">{{ $item->balance_formatted }} ج.م</span>
                                    <span class="fw-bold text-primary">{{ number_format($item->minutes) }} دقيقة</span>
                                </div>

                                <div class="d-flex flex-wrap gap-1 mb-3">
                                    @forelse ($item->tracks as $t)
                                        <span class="badge bg-light text-dark border rounded-pill px-2 py-1" style="font-size: 0.68rem;">{{ $t['name'] }}</span>
                                    @empty
                                        <span class="text-muted small">لا توجد مسارات مسندة</span>
                                    @endforelse
                                </div>

                                <div class="d-flex gap-2">
                                    @canPerm('tracks', 'assign')
                                        <button type="button" class="btn btn-sm btn-outline-warning text-dark rounded-pill flex-grow-1 fw-bold js-open-teacher-tracks"
                                            data-teacher-id="{{ $item->id }}">
                                            <i class="fa-solid fa-layer-group me-1"></i> تعديل المسارات
                                        </button>
                                    @endcanPerm
                                    <button type="button" class="btn btn-sm btn-outline-success rounded-pill flex-grow-1 fw-bold js-open-teacher-details"
                                        data-teacher-id="{{ $item->id }}">
                                        <i class="fa-solid fa-id-card me-1"></i> الملف الكامل
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- Professional Pagination Footer --}}
                    <div class="p-3 border-top bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div class="small text-muted fw-bold">
                            عرض {{ number_format($teachers->firstItem()) }} - {{ number_format($teachers->lastItem()) }}
                            من إجمالي {{ number_format($teachers->total()) }} معلم
                            <span class="badge bg-light text-dark border rounded-pill ms-2">{{ $perPage }} / صفحة</span>
                        </div>
                        <div class="laravel-pagination">
                            {{ $teachers->fragment('teachersSection')->links('pagination::bootstrap-5') }}
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

{{-- ONLY 5 CLEAN REUSABLE MODALS STRICTLY OUTSIDE ALL LOOPS / TABLES --}}
@section('modals')
    {{-- 1. Add Track Modal --}}
    <div class="modal fade" id="addTrackModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <form method="POST" action="{{ route('tracks.store') }}" enctype="multipart/form-data"
                class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">
                @csrf
                <div class="exec-modal-header">
                    <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3 shadow-none"
                        data-bs-dismiss="modal" aria-label="Close"></button>
                    <h5 class="fw-bold m-0"><i class="fa-solid fa-plus-circle me-2"></i> إنشاء مسار تعليمي جديد</h5>
                </div>
                <div class="modal-body p-4">
                    <div class="text-center mb-3">
                        <label class="form-label small fw-bold text-muted d-block">أيقونة المسار (اختياري)</label>
                        <div class="image-preview-box">
                            <i id="addIconPlaceholder" class="fa-solid fa-image fs-2 text-muted opacity-50"></i>
                            <img id="addIconPreview" src="" alt="Preview" class="d-none">
                        </div>
                        <input type="file" name="icon" id="addIconInput" class="form-control form-control-sm form-control-pro mx-auto w-75" accept="image/*">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small" for="addTrackName">اسم المسار <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="addTrackName" class="form-control form-control-pro"
                            value="{{ old('name') }}" placeholder="مثال: مسار التجويد المتقدم" required>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold small" for="addTargetGroup">الفئة المستهدفة</label>
                            <input type="text" name="target_group" id="addTargetGroup" class="form-control form-control-pro"
                                value="{{ old('target_group') }}" placeholder="مثال: كافة الأعمار">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small" for="addMarketingValue">بطاقة التسويق</label>
                            <input type="text" name="marketing_value" id="addMarketingValue" class="form-control form-control-pro"
                                value="{{ old('marketing_value') }}" placeholder="مثال: الأكثر طلباً">
                        </div>
                    </div>

                    <div class="mb-0">
                        <label class="form-label fw-bold small" for="addTrackDesc">الوصف <span class="text-danger">*</span></label>
                        <textarea name="description" id="addTrackDesc" class="form-control form-control-pro" rows="3"
                            placeholder="اشرح تفاصيل وأهداف هذا المسار..." required>{{ old('description') }}</textarea>
                    </div>
                    <input type="hidden" name="status" value="active">
                </div>
                <div class="modal-footer border-0 bg-light px-4 py-3">
                    <button type="button" class="btn btn-light border rounded-pill px-4 fw-bold" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-premium px-4">حفظ ونشر المسار</button>
                </div>
            </form>
        </div>
    </div>

    {{-- 2. Reusable Edit Track Modal --}}
    <div class="modal fade" id="editTrackModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <form method="POST" action="" id="editTrackForm" enctype="multipart/form-data"
                class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">
                @csrf
                @method('PUT')
                <div class="exec-modal-header">
                    <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3 shadow-none"
                        data-bs-dismiss="modal" aria-label="Close"></button>
                    <h5 class="fw-bold m-0"><i class="fa-solid fa-pen-to-square me-2"></i> تعديل المسار</h5>
                </div>
                <div class="modal-body p-4">
                    <div class="text-center mb-3">
                        <label class="form-label small fw-bold text-muted d-block">تحديث الأيقونة (اختياري)</label>
                        <div class="image-preview-box">
                            <i id="editIconPlaceholder" class="fa-solid fa-image fs-2 text-muted opacity-50"></i>
                            <img id="editIconPreview" src="" alt="Preview" class="d-none">
                        </div>
                        <input type="file" name="icon" id="editIconInput" class="form-control form-control-sm form-control-pro mx-auto w-75" accept="image/*">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small" for="editTrackName">اسم المسار <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="editTrackName" class="form-control form-control-pro" required>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold small" for="editTargetGroup">الفئة المستهدفة</label>
                            <input type="text" name="target_group" id="editTargetGroup" class="form-control form-control-pro">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small" for="editMarketingValue">بطاقة التسويق</label>
                            <input type="text" name="marketing_value" id="editMarketingValue" class="form-control form-control-pro">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small" for="editTrackDesc">الوصف <span class="text-danger">*</span></label>
                        <textarea name="description" id="editTrackDesc" class="form-control form-control-pro" rows="3" required></textarea>
                    </div>

                    <div class="mb-0">
                        <label class="form-label fw-bold small" for="editTrackStatus">الحالة</label>
                        <select name="status" id="editTrackStatus" class="form-select form-control-pro">
                            <option value="active">نشط</option>
                            <option value="stopped">متوقف</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-0 bg-light px-4 py-3">
                    <button type="button" class="btn btn-light border rounded-pill px-4 fw-bold" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-premium px-4">حفظ التعديلات</button>
                </div>
            </form>
        </div>
    </div>

    {{-- 3. Reusable Delete Track Modal --}}
    <div class="modal fade" id="deleteTrackModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 shadow-lg text-center" style="border-radius: 20px;">
                <div class="modal-body p-4">
                    <i class="fa-solid fa-triangle-exclamation text-danger mb-3" style="font-size: 3rem;"></i>
                    <h5 class="fw-bold mb-2">حذف المسار</h5>
                    <p class="text-muted small mb-3">
                        هل أنت متأكد من حذف مسار <strong class="text-dark" id="deleteTrackName"></strong> نهائياً؟
                    </p>
                    <div class="alert alert-warning small rounded-3 text-start d-none mb-3" id="deleteTrackBlockedNotice">
                        <i class="fa-solid fa-lock me-1"></i>
                        لا يمكن حذف هذا المسار لارتباطه بـ <strong id="deleteTrackTeachersCount">0</strong> معلم نشط. يمكنك إيقافه بدلاً من الحذف.
                    </div>
                    <form action="" method="POST" id="deleteTrackForm">
                        @csrf
                        @method('DELETE')
                        <div class="d-flex justify-content-center gap-2">
                            <button type="button" class="btn btn-light border rounded-pill px-4 fw-bold" data-bs-dismiss="modal">تراجع</button>
                            <button type="submit" class="btn btn-danger rounded-pill px-4 fw-bold" id="deleteTrackConfirmBtn">تأكيد الحذف</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- 4. Reusable Edit Teacher Tracks Modal --}}
    <div class="modal fade" id="editTeacherTracksModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <form action="" method="POST" id="editTeacherTracksForm"
                class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">
                @csrf
                @method('PUT')
                <div class="exec-modal-header">
                    <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3 shadow-none"
                        data-bs-dismiss="modal" aria-label="Close"></button>
                    <div class="d-flex align-items-center justify-content-between pe-4 flex-wrap gap-2">
                        <div>
                            <h5 class="fw-bold m-0"><i class="fa-solid fa-layer-group me-2"></i> تعديل مسارات المعلم</h5>
                            <small class="text-white text-opacity-90" id="ettTeacherName"></small>
                        </div>
                        <span class="badge bg-white text-success rounded-pill px-3 py-1 fw-bold" id="ettSelectedCounter">تم تحديد 0 مسارات</span>
                    </div>
                </div>
                <div class="modal-body p-4">
                    <p class="text-muted small mb-3">اختر المسارات المسموح للمعلم بتدريسها (مسار واحد على الأقل):</p>
                    <div class="row g-2" style="max-height: 320px; overflow-y: auto;" id="ettCheckboxesContainer">
                        @foreach ($tracks as $t)
                            <div class="col-12 col-sm-6">
                                <label class="track-checkbox-label">
                                    <input type="checkbox" name="tracks[]" value="{{ $t->id }}" class="form-check-input m-0 js-ett-checkbox">
                                    <span class="fw-bold small text-dark">{{ $t->name }}</span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="modal-footer border-0 bg-light px-4 py-3">
                    <button type="button" class="btn btn-light border rounded-pill px-4 fw-bold" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-premium px-4">حفظ المسارات</button>
                </div>
            </form>
        </div>
    </div>

    {{-- 5. Reusable 360° Teacher Details & Category Pricing Modal (Zero USD $) --}}
    <div class="modal fade" id="teacherDetailsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 22px; overflow: hidden;">
                <div class="exec-modal-header py-3 px-4 d-flex align-items-center justify-content-between gap-2">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <h6 class="fw-bold m-0 text-white"><i class="fa-solid fa-id-card me-2"></i> الملف الشخصي للمعلم</h6>
                        <span class="badge rounded-pill px-3 py-1 fw-bold" id="tdOnlineBadge"></span>
                    </div>
                    <button type="button" class="btn-close btn-close-white shadow-none m-0"
                        data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body p-0 pb-4 bg-white">
                    <div class="profile-cover-strip"></div>
                    <div class="text-center px-3">
                        <div class="modal-avatar-lg" id="tdAvatarBox"></div>
                        <h4 class="fw-bold text-dark mb-1" id="tdName"></h4>
                        <span class="badge bg-light text-secondary border rounded-pill font-monospace px-3 py-1" id="tdId"></span>
                    </div>

                    <div class="px-4 mt-4">
                        {{-- Financial & Category Pricing Strip (100% EGP) --}}
                        <div class="row g-3 mb-4">
                            <div class="col-12 col-lg-6">
                                <div class="detail-card" style="background: #f0fdfa; border-color: #99f6e4;">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="small fw-bold text-success"><i class="fa-solid fa-award me-1"></i> فئة التسعير (ج.م / ساعة)</span>
                                        <span class="badge bg-success text-white rounded-pill px-3 py-1" id="tdCategoryName">بدون فئة</span>
                                    </div>
                                    <div class="row g-2" id="tdCategoryRatesRow"></div>
                                </div>
                            </div>
                            <div class="col-6 col-lg-3">
                                <div class="detail-card text-center d-flex flex-column justify-content-center">
                                    <small class="text-muted fw-bold mb-1">الرصيد المتاح</small>
                                    <h4 class="m-0 fw-bold text-success" id="tdBalance">0.00 ج.م</h4>
                                </div>
                            </div>
                            <div class="col-6 col-lg-3">
                                <div class="detail-card text-center d-flex flex-column justify-content-center">
                                    <small class="text-muted fw-bold mb-1">الرصيد الزمني</small>
                                    <h4 class="m-0 fw-bold text-primary" id="tdMinutes">0 دقيقة</h4>
                                </div>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-12 col-lg-4">
                                <div class="detail-card">
                                    <h6 class="fw-bold text-dark border-bottom pb-2 mb-3"><i class="fa-solid fa-address-card text-success me-1"></i> البيانات الشخصية والتواصل</h6>
                                    <div class="mb-2"><small class="text-muted d-block">البريد الإلكتروني</small><strong class="small text-dark" id="tdEmail">—</strong></div>
                                    <div class="mb-2"><small class="text-muted d-block">رقم الهاتف</small><strong class="small text-dark" id="tdPhone" dir="ltr">—</strong></div>
                                    <div class="mb-2"><small class="text-muted d-block">الجنس</small><strong class="small text-dark" id="tdGender">—</strong></div>
                                    <div class="mb-2"><small class="text-muted d-block">بلد الأصل</small><strong class="small text-dark" id="tdOrigin">—</strong></div>
                                    <div><small class="text-muted d-block">الإقامة الحالية</small><strong class="small text-dark" id="tdResidence">—</strong></div>
                                </div>
                            </div>

                            <div class="col-12 col-lg-4">
                                <div class="detail-card">
                                    <h6 class="fw-bold text-dark border-bottom pb-2 mb-3"><i class="fa-solid fa-graduation-cap text-success me-1"></i> المؤهلات والخبرات</h6>
                                    <div class="mb-2"><small class="text-muted d-block">المؤهل الأكاديمي</small><strong class="small text-dark" id="tdQualification">—</strong></div>
                                    <div class="mb-2"><small class="text-muted d-block">اللغات</small><strong class="small text-dark" id="tdLanguages">—</strong></div>
                                    <div class="mb-2"><small class="text-muted d-block">سنوات الخبرة</small><strong class="small text-dark" id="tdExpYears">0 سنوات</strong></div>
                                    <div><small class="text-muted d-block">ساعات التفرغ</small><strong class="small text-dark" id="tdWorkHours">0 ساعة / أسبوع</strong></div>
                                </div>
                            </div>

                            <div class="col-12 col-lg-4">
                                <div class="detail-card">
                                    <h6 class="fw-bold text-dark border-bottom pb-2 mb-3"><i class="fa-solid fa-laptop text-success me-1"></i> القدرات التقنية والسيرة الذاتية</h6>
                                    <div class="mb-2"><small class="text-muted d-block">التعليم عن بعد</small><strong class="small text-dark" id="tdOnlineExp">—</strong></div>
                                    <div class="mb-2"><small class="text-muted d-block">المهارات التقنية</small><strong class="small text-dark" id="tdTechSkills">—</strong></div>
                                    <div class="mb-3"><small class="text-muted d-block">جودة الإنترنت</small><strong class="small text-dark" id="tdInternet">—</strong></div>
                                    <div id="tdCvWrap"></div>
                                </div>
                            </div>

                            <div class="col-12">
                                <div class="detail-card bg-white">
                                    <div class="row g-3">
                                        <div class="col-md-5 border-end">
                                            <h6 class="fw-bold text-dark mb-2"><i class="fa-solid fa-layer-group text-success me-1"></i> المسارات المسندة</h6>
                                            <div class="d-flex flex-wrap gap-2" id="tdTracksList"></div>
                                        </div>
                                        <div class="col-md-7">
                                            <h6 class="fw-bold text-dark mb-2"><i class="fa-solid fa-certificate text-success me-1"></i> الإجازات والأسانيد</h6>
                                            <div class="bg-light rounded-3 p-3 small text-dark border" id="tdIjazas" style="white-space: pre-wrap; max-height: 150px; overflow-y: auto;"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-0 bg-light px-4 py-3 d-flex justify-content-between flex-wrap gap-2">
                    <button type="button" class="btn btn-outline-success rounded-pill px-4 fw-bold" id="tdJumpToTracksBtn">
                        <i class="fa-solid fa-layer-group me-1"></i> تعديل مسارات المعلم
                    </button>
                    <button type="button" class="btn btn-light border rounded-pill px-4 fw-bold" data-bs-dismiss="modal">إغلاق الملف</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        (function () {
            const TRACKS_MAP = @js($tracksPayload ?? []);
            const TEACHERS_MAP = @js($teachersPayload ?? []);
            const UPDATE_TRACK_URL = @js(route('tracks.update', ['track' => '__ID__']));
            const DESTROY_TRACK_URL = @js(route('tracks.destroy', ['track' => '__ID__']));
            const UPDATE_TEACHER_TRACKS_URL = @js(route('teachers.tracks.update', ['teacher' => '__ID__']));

            const DICT_GENDER = { male: 'ذكر', female: 'أنثى' };
            const DICT_LEVELS = { beginner: 'مبتدئ', intermediate: 'متوسط', advanced: 'متقدم', expert: 'خبير' };
            const DICT_NET = { weak: 'ضعيف', acceptable: 'مقبول', good: 'جيد', excellent: 'ممتاز' };

            let activeDetailsTeacherId = null;

            function escapeHtml(value) {
                return String(value ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            }

            function getTrack(id) {
                return TRACKS_MAP[String(id)] || TRACKS_MAP[Number(id)] || null;
            }

            function getTeacher(id) {
                return TEACHERS_MAP[String(id)] || TEACHERS_MAP[Number(id)] || null;
            }

            function attachImageFallbacks(root) {
                root.querySelectorAll('.js-avatar-img, .js-icon-img').forEach(img => {
                    img.addEventListener('error', () => {
                        img.classList.add('d-none');
                        const next = img.nextElementSibling;
                        if (next) next.classList.remove('d-none');
                    });
                });
            }

            function bindFilePreview(inputId, previewId, placeholderId) {
                const input = document.getElementById(inputId);
                if (!input) return;
                input.addEventListener('change', () => {
                    const file = input.files && input.files[0];
                    if (!file) return;
                    const reader = new FileReader();
                    reader.onload = () => {
                        const img = document.getElementById(previewId);
                        const ph = document.getElementById(placeholderId);
                        if (ph) ph.classList.add('d-none');
                        if (img) {
                            img.src = reader.result;
                            img.classList.remove('d-none');
                        }
                    };
                    reader.readAsDataURL(file);
                });
            }

            // --- Reusable Edit Track Modal ---
            function openEditTrackModal(trackId) {
                const t = getTrack(trackId);
                if (!t) return;

                document.getElementById('editTrackForm').action = UPDATE_TRACK_URL.replace('__ID__', encodeURIComponent(t.id));
                document.getElementById('editTrackName').value = t.name;
                document.getElementById('editTargetGroup').value = t.target_group;
                document.getElementById('editMarketingValue').value = t.marketing_value;
                document.getElementById('editTrackDesc').value = t.description;
                document.getElementById('editTrackStatus').value = t.status === 'stopped' ? 'stopped' : 'active';
                document.getElementById('editIconInput').value = '';

                const preview = document.getElementById('editIconPreview');
                const placeholder = document.getElementById('editIconPlaceholder');
                if (t.icon_url) {
                    preview.src = t.icon_url;
                    preview.classList.remove('d-none');
                    placeholder.classList.add('d-none');
                } else {
                    preview.src = '';
                    preview.classList.add('d-none');
                    placeholder.classList.remove('d-none');
                }

                bootstrap.Modal.getOrCreateInstance(document.getElementById('editTrackModal')).show();
            }

            // --- Reusable Delete Track Modal ---
            function openDeleteTrackModal(trackId) {
                const t = getTrack(trackId);
                if (!t) return;

                document.getElementById('deleteTrackForm').action = DESTROY_TRACK_URL.replace('__ID__', encodeURIComponent(t.id));
                document.getElementById('deleteTrackName').textContent = t.name;

                const notice = document.getElementById('deleteTrackBlockedNotice');
                const confirmBtn = document.getElementById('deleteTrackConfirmBtn');
                if (t.teachers_count > 0) {
                    document.getElementById('deleteTrackTeachersCount').textContent = t.teachers_count;
                    notice.classList.remove('d-none');
                    confirmBtn.disabled = true;
                } else {
                    notice.classList.add('d-none');
                    confirmBtn.disabled = false;
                }

                bootstrap.Modal.getOrCreateInstance(document.getElementById('deleteTrackModal')).show();
            }

            // --- Reusable Edit Teacher Tracks Modal ---
            function updateSelectedTracksCounter() {
                const count = document.querySelectorAll('#ettCheckboxesContainer .js-ett-checkbox:checked').length;
                document.getElementById('ettSelectedCounter').textContent = `تم تحديد ${count} مسارات`;
            }

            function openEditTeacherTracksModal(teacherId) {
                const teacher = getTeacher(teacherId);
                if (!teacher) return;

                document.getElementById('editTeacherTracksForm').action =
                    UPDATE_TEACHER_TRACKS_URL.replace('__ID__', encodeURIComponent(teacher.id));
                document.getElementById('ettTeacherName').textContent = teacher.name;

                const assignedSet = new Set((teacher.track_ids || []).map(Number));
                document.querySelectorAll('#ettCheckboxesContainer .js-ett-checkbox').forEach(cb => {
                    cb.checked = assignedSet.has(Number(cb.value));
                });

                updateSelectedTracksCounter();
                bootstrap.Modal.getOrCreateInstance(document.getElementById('editTeacherTracksModal')).show();
            }

            // --- Reusable 360° Teacher Details Modal ---
            function openTeacherDetailsModal(teacherId) {
                const teacher = getTeacher(teacherId);
                if (!teacher) return;
                activeDetailsTeacherId = teacher.id;

                const onlineBadge = document.getElementById('tdOnlineBadge');
                if (teacher.is_online) {
                    onlineBadge.className = 'badge rounded-pill px-3 py-1 fw-bold bg-white text-success';
                    onlineBadge.innerHTML = '<span class="online-pulse-dot me-1"></span> متصل الآن';
                } else {
                    onlineBadge.className = 'badge rounded-pill px-3 py-1 fw-bold bg-dark bg-opacity-25 text-white';
                    onlineBadge.textContent = 'غير متصل';
                }

                const avatarBox = document.getElementById('tdAvatarBox');
                if (teacher.photo_url) {
                    avatarBox.innerHTML = `<img src="${escapeHtml(teacher.photo_url)}" alt="${escapeHtml(teacher.name)}" class="js-avatar-img"><span class="d-none">${escapeHtml(teacher.initials)}</span>`;
                    attachImageFallbacks(avatarBox);
                } else {
                    avatarBox.innerHTML = `<span>${escapeHtml(teacher.initials)}</span>`;
                }

                document.getElementById('tdName').textContent = teacher.name;
                document.getElementById('tdId').textContent = `معرف المعلم: #${teacher.id}`;
                document.getElementById('tdBalance').textContent = `${teacher.balance_formatted} ج.م`;
                document.getElementById('tdMinutes').textContent = `${Number(teacher.minutes || 0).toLocaleString()} دقيقة`;

                // Category & Regional EGP Rates
                const catNameEl = document.getElementById('tdCategoryName');
                const ratesRow = document.getElementById('tdCategoryRatesRow');
                if (teacher.category) {
                    const c = teacher.category;
                    catNameEl.textContent = c.name;
                    catNameEl.className = 'badge bg-success text-white rounded-pill px-3 py-1';
                    ratesRow.innerHTML = `
                        <div class="col-4">
                            <div class="rate-pill-box">
                                <small class="text-muted d-block fw-bold">مصري</small>
                                <div class="fw-bold text-dark small">${Number(c.egypt_rate).toFixed(2)} ج.م</div>
                                <small class="text-success" style="font-size:0.68rem;">30 د: ${Number(c.egypt_30m).toFixed(2)} ج.م</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="rate-pill-box">
                                <small class="text-muted d-block fw-bold">عربي</small>
                                <div class="fw-bold text-dark small">${Number(c.arab_rate).toFixed(2)} ج.م</div>
                                <small class="text-success" style="font-size:0.68rem;">30 د: ${Number(c.arab_30m).toFixed(2)} ج.م</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="rate-pill-box">
                                <small class="text-muted d-block fw-bold">غير عربي</small>
                                <div class="fw-bold text-dark small">${Number(c.foreign_rate).toFixed(2)} ج.م</div>
                                <small class="text-success" style="font-size:0.68rem;">30 د: ${Number(c.foreign_30m).toFixed(2)} ج.م</small>
                            </div>
                        </div>`;
                } else {
                    catNameEl.textContent = 'بدون فئة';
                    catNameEl.className = 'badge bg-warning-subtle text-warning-emphasis rounded-pill px-3 py-1';
                    ratesRow.innerHTML = '<div class="col-12 small text-muted">لم يتم تعيين فئة تسعير لهذا المعلم بعد.</div>';
                }

                // Application details
                const app = teacher.application || {};
                document.getElementById('tdEmail').textContent = teacher.email || '—';
                document.getElementById('tdPhone').textContent = teacher.phone || 'غير مسجل';
                document.getElementById('tdGender').textContent = DICT_GENDER[app.gender] || '—';
                document.getElementById('tdOrigin').textContent = app.origin_country || '—';
                document.getElementById('tdResidence').textContent = app.residence_location || '—';
                document.getElementById('tdQualification').textContent = app.qualification || '—';
                document.getElementById('tdLanguages').textContent = Array.isArray(app.languages) && app.languages.length ? app.languages.join('، ') : '—';
                document.getElementById('tdExpYears').textContent = `${app.experience_years || 0} سنوات`;
                document.getElementById('tdWorkHours').textContent = `${app.work_hours || 0} ساعة / أسبوع`;
                document.getElementById('tdOnlineExp').textContent = DICT_LEVELS[app.online_experience] || '—';
                document.getElementById('tdTechSkills').textContent = DICT_LEVELS[app.tech_skills] || '—';
                document.getElementById('tdInternet').textContent = DICT_NET[app.internet_quality] || '—';
                document.getElementById('tdIjazas').textContent = app.ijazas_text || 'لم يتم إرفاق تفاصيل إجازات.';

                const cvWrap = document.getElementById('tdCvWrap');
                if (app.cv_url) {
                    cvWrap.innerHTML = `<a href="${escapeHtml(app.cv_url)}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-success rounded-pill px-3 fw-bold"><i class="fa-solid fa-file-pdf me-1"></i> عرض السيرة الذاتية (CV)</a>`;
                } else {
                    cvWrap.innerHTML = '<span class="text-muted small">لم يتم إرفاق ملف PDF</span>';
                }

                const tracksList = document.getElementById('tdTracksList');
                if (Array.isArray(teacher.tracks) && teacher.tracks.length > 0) {
                    tracksList.innerHTML = teacher.tracks.map(t =>
                        `<span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-2 fw-bold"><i class="fa-solid fa-check me-1"></i>${escapeHtml(t.name)}</span>`
                    ).join('');
                } else {
                    tracksList.innerHTML = '<span class="text-muted small">لا توجد مسارات مسندة حالياً.</span>';
                }

                bootstrap.Modal.getOrCreateInstance(document.getElementById('teacherDetailsModal')).show();
            }

            document.addEventListener('DOMContentLoaded', () => {
                setTimeout(() => {
                    document.querySelectorAll('.custom-toast').forEach(toast => {
                        toast.style.animation = 'slideOutRight 0.4s ease forwards';
                        setTimeout(() => toast.remove(), 400);
                    });
                }, 5000);

                attachImageFallbacks(document);
                bindFilePreview('addIconInput', 'addIconPreview', 'addIconPlaceholder');
                bindFilePreview('editIconInput', 'editIconPreview', 'editIconPlaceholder');

                // Client-side Track status pills
                document.querySelectorAll('.js-track-status-pill').forEach(btn => {
                    btn.addEventListener('click', () => {
                        document.querySelectorAll('.js-track-status-pill').forEach(b => b.classList.remove('active'));
                        btn.classList.add('active');
                        const filter = btn.dataset.filter || 'all';
                        document.querySelectorAll('.js-track-item').forEach(card => {
                            const match = filter === 'all' || card.dataset.status === filter;
                            card.classList.toggle('d-none', !match);
                        });
                    });
                });

                // Server-side teachers auto-submit dropdowns
                document.querySelectorAll('.js-auto-submit').forEach(el => {
                    el.addEventListener('change', () => document.getElementById('teachersFilterForm').submit());
                });

                // Modal triggers
                document.querySelectorAll('.js-open-edit-track').forEach(btn => {
                    btn.addEventListener('click', () => openEditTrackModal(btn.dataset.trackId));
                });

                document.querySelectorAll('.js-open-delete-track').forEach(btn => {
                    btn.addEventListener('click', () => openDeleteTrackModal(btn.dataset.trackId));
                });

                document.querySelectorAll('.js-open-teacher-tracks').forEach(btn => {
                    btn.addEventListener('click', () => openEditTeacherTracksModal(btn.dataset.teacherId));
                });

                document.querySelectorAll('.js-open-teacher-details').forEach(btn => {
                    btn.addEventListener('click', () => openTeacherDetailsModal(btn.dataset.teacherId));
                });

                document.querySelectorAll('#ettCheckboxesContainer .js-ett-checkbox').forEach(cb => {
                    cb.addEventListener('change', updateSelectedTracksCounter);
                });

                document.getElementById('tdJumpToTracksBtn')?.addEventListener('click', () => {
                    if (!activeDetailsTeacherId) return;
                    const teacherId = activeDetailsTeacherId;
                    const detailsModalEl = document.getElementById('teacherDetailsModal');
                    detailsModalEl.addEventListener('hidden.bs.modal', () => {
                        openEditTeacherTracksModal(teacherId);
                    }, { once: true });
                    bootstrap.Modal.getOrCreateInstance(detailsModalEl).hide();
                });
            });
        })();
    </script>
@endsection
