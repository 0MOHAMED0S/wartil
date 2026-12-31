@extends('dashboard.layouts.master')

@section('title')
    <h4 class="m-0 fw-bold">أداء المعلمين</h4>
@endsection

@section('styles')
<style>
    :root {
        --tm-primary: #0d9488;
        --tm-deep: #1a4d2e;
        --tm-soft: #f0fdfa;
        --tm-bg: #f8fafc;
        --tm-border: #e2e8f0;
        --tm-muted: #64748b;
    }

    .tm-page {
        padding: 22px;
        background: var(--tm-bg);
        min-height: calc(100vh - 70px);
    }

    /* Executive Header */
    .tm-hero {
        background: linear-gradient(135deg, #1a4d2e 0%, #0d9488 70%, #14b8a6 100%);
        border-radius: 20px;
        padding: 22px 26px;
        color: #fff;
        margin-bottom: 22px;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        box-shadow: 0 10px 26px -10px rgba(13, 148, 136, 0.35);
    }

    .tm-hero h2 {
        font-size: 1.35rem;
        font-weight: 800;
        margin: 0 0 5px;
    }

    .tm-hero-sub {
        font-size: 0.86rem;
        color: rgba(255, 255, 255, 0.86);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
    }

    .tm-period-badge {
        background: rgba(255, 255, 255, 0.18);
        border: 1px solid rgba(255, 255, 255, 0.28);
        padding: 4px 12px;
        border-radius: 999px;
        font-weight: 700;
        font-size: 0.8rem;
    }

    .tm-hero-btn {
        background: rgba(255, 255, 255, 0.16);
        color: #fff;
        border: 1px solid rgba(255, 255, 255, 0.28);
        border-radius: 12px;
        padding: 9px 16px;
        font-size: 0.85rem;
        font-weight: 700;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: background 0.18s ease, transform 0.18s ease;
    }

    .tm-hero-btn:hover {
        background: rgba(255, 255, 255, 0.26);
        color: #fff;
        transform: translateY(-1px);
    }

    /* Top KPI Strip */
    .tm-kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
        gap: 16px;
        margin-bottom: 20px;
    }

    .tm-kpi-card {
        background: #fff;
        border: 1px solid #edf2f7;
        border-radius: 16px;
        padding: 18px 20px;
        box-shadow: 0 4px 12px -4px rgba(15, 23, 42, 0.04);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 10px;
    }

    .tm-kpi-top {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 10px;
    }

    .tm-kpi-label {
        font-size: 0.82rem;
        font-weight: 700;
        color: var(--tm-muted);
        margin-bottom: 4px;
    }

    .tm-kpi-val {
        font-size: 1.45rem;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.2;
    }

    .tm-kpi-icon {
        width: 42px;
        height: 42px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.1rem;
        flex-shrink: 0;
    }

    .tm-kpi-foot {
        font-size: 0.76rem;
        color: var(--tm-muted);
        font-weight: 600;
        border-top: 1px dashed #e2e8f0;
        padding-top: 8px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
    }

    /* Smart Filter Toolbar */
    .tm-toolbar {
        background: #fff;
        border: 1px solid #edf2f7;
        border-radius: 18px;
        padding: 18px 20px;
        margin-bottom: 20px;
        box-shadow: 0 4px 12px -4px rgba(15, 23, 42, 0.04);
    }

    .tm-period-pills {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
    }

    .tm-period-pill {
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        color: #475569;
        border-radius: 999px;
        padding: 6px 14px;
        font-size: 0.82rem;
        font-weight: 700;
        text-decoration: none;
        cursor: pointer;
        transition: all 0.16s ease;
    }

    .tm-period-pill:hover {
        border-color: var(--tm-primary);
        color: var(--tm-primary);
        background: var(--tm-soft);
    }

    .tm-period-pill.active {
        background: var(--tm-deep);
        border-color: var(--tm-deep);
        color: #fff;
    }

    .tm-gender-switch {
        display: inline-flex;
        background: #f1f5f9;
        padding: 4px;
        border-radius: 12px;
        gap: 4px;
    }

    .tm-gender-btn {
        border: none;
        background: transparent;
        color: #475569;
        padding: 6px 12px;
        border-radius: 9px;
        font-size: 0.82rem;
        font-weight: 700;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.16s ease;
    }

    .tm-gender-btn.active {
        background: #fff;
        color: #0f766e;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.07);
    }

    .tm-gender-count {
        font-size: 0.72rem;
        padding: 1px 7px;
        border-radius: 999px;
        background: rgba(100, 116, 139, 0.12);
    }

    .tm-gender-btn.active .tm-gender-count {
        background: #f0fdfa;
        color: #0f766e;
    }

    /* Main Performance Table */
    .tm-table-card {
        background: #fff;
        border: 1px solid #edf2f7;
        border-radius: 18px;
        box-shadow: 0 6px 16px -6px rgba(15, 23, 42, 0.05);
        overflow: hidden;
    }

    .tm-table {
        margin: 0;
        font-size: 0.86rem;
    }

    .tm-table thead th {
        background: #f8fafc;
        color: #475569;
        font-weight: 800;
        font-size: 0.78rem;
        border-bottom: 1px solid #e2e8f0;
        padding: 13px 14px;
        white-space: nowrap;
    }

    .tm-table tbody td {
        padding: 14px;
        vertical-align: middle;
        border-color: #f1f5f9;
    }

    .tm-table tbody tr:hover {
        background: #fbfdfe;
    }

    /* Teacher Identity Cell */
    .tm-teacher-cell {
        display: flex;
        align-items: center;
        gap: 11px;
        min-width: 220px;
    }

    .tm-avatar-wrap {
        position: relative;
        width: 44px;
        height: 44px;
        flex-shrink: 0;
    }

    .tm-avatar {
        width: 44px;
        height: 44px;
        border-radius: 50%;
        object-fit: cover;
        border: 1.5px solid #e2e8f0;
    }

    .tm-online-dot {
        position: absolute;
        bottom: 1px;
        left: 1px;
        width: 11px;
        height: 11px;
        border-radius: 50%;
        background: #22c55e;
        border: 2px solid #fff;
        box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.6);
        animation: tmPulse 1.8s infinite;
    }

    @keyframes tmPulse {
        0% { box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.6); }
        70% { box-shadow: 0 0 0 7px rgba(34, 197, 94, 0); }
        100% { box-shadow: 0 0 0 0 rgba(34, 197, 94, 0); }
    }

    .tm-chip {
        display: inline-block;
        font-size: 0.7rem;
        font-weight: 700;
        padding: 2px 8px;
        border-radius: 999px;
        background: #f1f5f9;
        color: #475569;
    }

    .tm-chip-male { background: #eff6ff; color: #1d4ed8; }
    .tm-chip-female { background: #fdf2f8; color: #be185d; }
    .tm-chip-cat { background: #f0fdfa; color: #0f766e; border: 1px solid #ccfbf1; }

    /* Interactive Metric Buttons */
    .tm-metric-trigger {
        border: 1px solid transparent;
        background: transparent;
        padding: 6px 9px;
        border-radius: 10px;
        cursor: pointer;
        text-align: right;
        transition: all 0.16s ease;
        display: inline-flex;
        flex-direction: column;
        gap: 3px;
    }

    .tm-metric-trigger:hover {
        background: #f0fdfa;
        border-color: #99f6e4;
    }

    .tm-sub-trigger {
        border: 1px solid transparent;
        background: transparent;
        padding: 3px 7px;
        margin-right: -7px;
        border-radius: 8px;
        cursor: pointer;
        font-size: 0.73rem;
        color: #64748b;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        transition: all 0.16s ease;
    }

    .tm-sub-trigger:hover {
        background: #f0fdfa;
        border-color: #99f6e4;
        color: #0f766e;
    }

    .tm-export-group {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    .tm-export-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 13px;
        border-radius: 10px;
        font-size: 0.78rem;
        font-weight: 700;
        text-decoration: none;
        border: 1px solid #e2e8f0;
        background: #fff;
        transition: all 0.16s ease;
        white-space: nowrap;
    }

    .tm-export-btn.excel {
        color: #15803d;
        border-color: #bbf7d0;
        background: #f0fdf4;
    }

    .tm-export-btn.excel:hover {
        background: #15803d;
        border-color: #15803d;
        color: #fff;
    }

    .tm-export-btn.pdf {
        color: #b91c1c;
        border-color: #fecaca;
        background: #fef2f2;
    }

    .tm-export-btn.pdf:hover {
        background: #b91c1c;
        border-color: #b91c1c;
        color: #fff;
    }

    .tm-pill-btn {
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        color: #334155;
        font-size: 0.74rem;
        font-weight: 700;
        padding: 3px 9px;
        border-radius: 999px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        transition: all 0.16s ease;
    }

    .tm-pill-btn:hover {
        background: var(--tm-primary);
        border-color: var(--tm-primary);
        color: #fff;
    }

    .tm-progress {
        height: 5px;
        background: #e2e8f0;
        border-radius: 999px;
        overflow: hidden;
        width: 96px;
    }

    .tm-progress-bar {
        height: 100%;
        background: linear-gradient(90deg, #0d9488, #14b8a6);
        border-radius: 999px;
    }

    /* Contact Buttons */
    .tm-contact-group {
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    .tm-contact-btn {
        width: 32px;
        height: 32px;
        border-radius: 9px;
        border: 1px solid #e2e8f0;
        background: #fff;
        color: #475569;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        cursor: pointer;
        font-size: 0.85rem;
        transition: all 0.15s ease;
    }

    .tm-contact-btn.wa:hover { background: #dcfce7; border-color: #86efac; color: #15803d; }
    .tm-contact-btn.call:hover { background: #dbeafe; border-color: #93c5fd; color: #1d4ed8; }
    .tm-contact-btn.copy:hover { background: #f1f5f9; border-color: #cbd5e1; color: #0f172a; }

    /* Drill-Down Modal Chrome */
    .tm-modal-content {
        border: 1px solid #e2e8f0;
        border-radius: 20px;
        box-shadow: 0 24px 48px -16px rgba(15, 23, 42, 0.18);
        overflow: hidden;
    }

    .tm-modal-header {
        padding: 18px 22px;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        background: #fff;
    }

    .tm-modal-body {
        padding: 18px 22px;
        max-height: 68vh;
        overflow-y: auto;
        background: #fff;
    }

    .tm-tab-bar {
        display: inline-flex;
        flex-wrap: wrap;
        gap: 6px;
        background: #f1f5f9;
        padding: 4px;
        border-radius: 12px;
        margin-bottom: 16px;
    }

    .tm-tab-btn {
        border: none;
        background: transparent;
        color: #475569;
        font-size: 0.82rem;
        font-weight: 700;
        padding: 7px 14px;
        border-radius: 9px;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .tm-tab-btn.active {
        background: #fff;
        color: #0f766e;
        box-shadow: 0 2px 5px rgba(15, 23, 42, 0.06);
    }

    .tm-item-row {
        border: 1px solid #f1f5f9;
        border-radius: 14px;
        padding: 13px 15px;
        margin-bottom: 10px;
        background: #fbfcfd;
    }

    .tm-audio-player {
        height: 34px;
        width: 100%;
        max-width: 280px;
    }

    /* Subtle Copy Toast */
    .tm-toast {
        position: fixed;
        bottom: 24px;
        left: 24px;
        background: #0f172a;
        color: #fff;
        padding: 10px 18px;
        border-radius: 12px;
        font-size: 0.84rem;
        font-weight: 700;
        box-shadow: 0 12px 24px rgba(15, 23, 42, 0.25);
        z-index: 2000;
        opacity: 0;
        transform: translateY(12px);
        pointer-events: none;
        transition: opacity 0.2s ease, transform 0.2s ease;
    }

    .tm-toast.show {
        opacity: 1;
        transform: translateY(0);
    }

    @media (max-width: 768px) {
        .tm-page { padding: 14px; }
        .tm-hero { padding: 16px; }
    }
</style>
@endsection

@section('content')
<div class="tm-page" id="teacherManagementHub"
     data-period="{{ $dateRange['period'] }}"
     data-date-from="{{ $dateRange['date_from'] ?? '' }}"
     data-date-to="{{ $dateRange['date_to'] ?? '' }}">

    {{-- 1. Executive Header --}}
    <div class="tm-hero">
        <div>
            <h1 class="h4 fw-bold mb-1 text-white"><i class="fa-solid fa-chart-line ms-2"></i> أداء المعلمين (360°)</h1>
            <div class="tm-hero-sub">
                <span>متابعة التواجد أونلاين، الجلسات، التسجيلات، ديموغرافيا الطلاب، والمحفظة المالية</span>
                <span class="tm-period-badge"><i class="fa-regular fa-calendar ms-1"></i> {{ $dateRange['label'] }}</span>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if(Route::has('teachers.index'))
                <a href="{{ route('teachers.index') }}" class="tm-hero-btn">
                    <i class="fa-solid fa-user-check"></i> قائمة وطلبات المعلمين
                </a>
            @endif
        </div>
    </div>

    {{-- 2. Dynamic KPI Summary Bar --}}
    <div class="tm-kpi-grid">
        <div class="tm-kpi-card">
            <div class="tm-kpi-top">
                <div>
                    <div class="tm-kpi-label">إجمالي المعلمين</div>
                    <div class="tm-kpi-val">{{ number_format($kpis['total_teachers']) }}</div>
                </div>
                <div class="tm-kpi-icon" style="background:#eff6ff;color:#2563eb;"><i class="fa-solid fa-chalkboard-user"></i></div>
            </div>
            <div class="tm-kpi-foot">
                <span>ذكور: <strong>{{ number_format($kpis['male_teachers']) }}</strong></span>
                <span>إناث: <strong>{{ number_format($kpis['female_teachers']) }}</strong></span>
            </div>
        </div>

        <div class="tm-kpi-card">
            <div class="tm-kpi-top">
                <div>
                    <div class="tm-kpi-label">المتصلون الآن</div>
                    <div class="tm-kpi-val text-success">{{ number_format($kpis['online_now']) }}</div>
                </div>
                <div class="tm-kpi-icon" style="background:#f0fdf4;color:#16a34a;"><i class="fa-solid fa-signal"></i></div>
            </div>
            <div class="tm-kpi-foot">
                <span>نسبة التواجد الحالي</span>
                <strong>{{ $kpis['total_teachers'] > 0 ? round(($kpis['online_now'] / $kpis['total_teachers']) * 100) : 0 }}%</strong>
            </div>
        </div>

        <div class="tm-kpi-card">
            <div class="tm-kpi-top">
                <div>
                    <div class="tm-kpi-label">إجمالي التواجد أونلاين</div>
                    <div class="tm-kpi-val" style="color:#0f766e;">{{ $kpis['total_online_formatted'] }}</div>
                </div>
                <div class="tm-kpi-icon" style="background:#f0fdfa;color:#0d9488;"><i class="fa-regular fa-clock"></i></div>
            </div>
            <div class="tm-kpi-foot">
                <span>خلال الفترة المحددة</span>
                <strong>{{ number_format($kpis['total_online_hours'], 1) }} ساعة</strong>
            </div>
        </div>

        <div class="tm-kpi-card">
            <div class="tm-kpi-top">
                <div>
                    <div class="tm-kpi-label">إجمالي الجلسات والتدريس</div>
                    <div class="tm-kpi-val">{{ number_format($kpis['total_sessions']) }}</div>
                </div>
                <div class="tm-kpi-icon" style="background:#faf5ff;color:#7c3aed;"><i class="fa-solid fa-headset"></i></div>
            </div>
            <div class="tm-kpi-foot">
                <span>مكالمات {{ $kpis['total_calls'] }} &bull; حجوزات {{ $kpis['total_bookings'] }} &bull; مقرأة {{ $kpis['total_maqra'] }}</span>
                <strong>{{ number_format($kpis['total_teaching_hours'], 1) }} س</strong>
            </div>
        </div>

        <div class="tm-kpi-card">
            <div class="tm-kpi-top">
                <div>
                    <div class="tm-kpi-label">متوسط التقييم العام</div>
                    <div class="tm-kpi-val" style="color:#d97706;">
                        {{ number_format($kpis['overall_avg_rating'], 1) }} <i class="fa-solid fa-star fs-6"></i>
                    </div>
                </div>
                <div class="tm-kpi-icon" style="background:#fff7ed;color:#d97706;"><i class="fa-solid fa-star"></i></div>
            </div>
            <div class="tm-kpi-foot">
                <span>عدد التقييمات في الفترة</span>
                <strong>{{ number_format($kpis['total_reviews']) }} تقييم</strong>
            </div>
        </div>
    </div>

    {{-- 3. Smart Filter & Control Toolbar --}}
    <div class="tm-toolbar">
        <form method="GET" action="{{ route('admin.teachers.management') }}" id="tmFilterForm">
            <input type="hidden" name="period" id="tmPeriodInput" value="{{ $dateRange['period'] }}">
            <input type="hidden" name="gender" id="tmGenderInput" value="{{ $filters['gender'] }}">

            {{-- Row 1: Dynamic Date Period Pills + Custom Range --}}
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 pb-3 mb-3 border-bottom">
                <div class="tm-period-pills">
                    @php
                        $periodOptions = [
                            'today' => 'اليوم',
                            'week' => 'آخر 7 أيام',
                            'month' => 'آخر 30 يوم',
                            'all' => 'منذ الانضمام',
                            'custom' => 'فترة مخصصة',
                        ];
                    @endphp
                    @foreach($periodOptions as $pKey => $pLabel)
                        <button type="button"
                            class="tm-period-pill {{ $dateRange['period'] === $pKey ? 'active' : '' }}"
                            data-period-btn="{{ $pKey }}">
                            {{ $pLabel }}
                        </button>
                    @endforeach
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2 {{ $dateRange['period'] === 'custom' ? '' : 'd-none' }}" id="tmCustomDateWrap">
                    <div class="input-group input-group-sm" style="width: auto;">
                        <span class="input-group-text bg-light fw-bold">من</span>
                        <input type="date" name="date_from" class="form-control" value="{{ $dateRange['date_from'] }}">
                    </div>
                    <div class="input-group input-group-sm" style="width: auto;">
                        <span class="input-group-text bg-light fw-bold">إلى</span>
                        <input type="date" name="date_to" class="form-control" value="{{ $dateRange['date_to'] }}">
                    </div>
                    <button type="submit" class="btn btn-sm btn-success rounded-pill px-3 fw-bold">تطبيق</button>
                </div>

                {{-- Gender Segmented Switch --}}
                <div class="tm-gender-switch">
                    @foreach(['all' => 'الكل', 'male' => 'الذكور', 'female' => 'الإناث'] as $gKey => $gLabel)
                        <button type="button"
                            class="tm-gender-btn {{ $filters['gender'] === $gKey ? 'active' : '' }}"
                            data-gender-btn="{{ $gKey }}">
                            <span>{{ $gLabel }}</span>
                            <span class="tm-gender-count">{{ number_format($genderCounts[$gKey] ?? 0) }}</span>
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Row 2: Search, Online Status, Track, Category, Sort By, Per Page --}}
            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-3">
                    <label class="form-label small fw-bold text-muted mb-1">بحث سريع</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                        <input type="text" name="search" class="form-control" value="{{ $filters['search'] }}" placeholder="الاسم، البريد، أو الهاتف...">
                    </div>
                </div>

                <div class="col-6 col-md-2">
                    <label class="form-label small fw-bold text-muted mb-1">حالة التواجد</label>
                    <select name="online_status" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="all" {{ $filters['online_status'] === 'all' ? 'selected' : '' }}>الكل</option>
                        <option value="online" {{ $filters['online_status'] === 'online' ? 'selected' : '' }}>متصل الآن</option>
                        <option value="offline" {{ $filters['online_status'] === 'offline' ? 'selected' : '' }}>غير متصل</option>
                    </select>
                </div>

                <div class="col-6 col-md-2">
                    <label class="form-label small fw-bold text-muted mb-1">المسار</label>
                    <select name="track_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">جميع المسارات</option>
                        @foreach($tracks as $track)
                            <option value="{{ $track->id }}" {{ (int) $filters['track_id'] === (int) $track->id ? 'selected' : '' }}>
                                {{ $track->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-md-3">
                    <label class="form-label small fw-bold text-muted mb-1">الترتيب حسب</label>
                    <div class="input-group input-group-sm">
                        <select name="sort_by" class="form-select" onchange="this.form.submit()">
                            <option value="teaching_hours" {{ $filters['sort_by'] === 'teaching_hours' ? 'selected' : '' }}>ساعات التدريس الفعلي (الأعلى أولاً — الافتراضي)</option>
                            <option value="online_hours" {{ $filters['sort_by'] === 'online_hours' ? 'selected' : '' }}>ساعات التواجد أونلاين</option>
                            <option value="rating" {{ $filters['sort_by'] === 'rating' ? 'selected' : '' }}>التقييم</option>
                            <option value="total_sessions" {{ $filters['sort_by'] === 'total_sessions' ? 'selected' : '' }}>إجمالي الجلسات</option>
                            <option value="calls_count" {{ $filters['sort_by'] === 'calls_count' ? 'selected' : '' }}>المكالمات الخاصة</option>
                            <option value="bookings_count" {{ $filters['sort_by'] === 'bookings_count' ? 'selected' : '' }}>الحجوزات</option>
                            <option value="maqra_count" {{ $filters['sort_by'] === 'maqra_count' ? 'selected' : '' }}>جلسات المقرأة</option>
                            <option value="balance" {{ $filters['sort_by'] === 'balance' ? 'selected' : '' }}>رصيد المحفظة</option>
                            <option value="students_count" {{ $filters['sort_by'] === 'students_count' ? 'selected' : '' }}>عدد الطلاب</option>
                            <option value="joined_at" {{ $filters['sort_by'] === 'joined_at' ? 'selected' : '' }}>تاريخ الانضمام</option>
                        </select>
                        <select name="sort_dir" class="form-select" style="max-width: 105px;" onchange="this.form.submit()">
                            <option value="desc" {{ $filters['sort_dir'] === 'desc' ? 'selected' : '' }}>الأعلى أولاً</option>
                            <option value="asc" {{ $filters['sort_dir'] === 'asc' ? 'selected' : '' }}>الأقل أولاً</option>
                        </select>
                    </div>
                </div>

                <div class="col-12 col-md-2 d-flex gap-2">
                    <div class="flex-grow-1">
                        <label class="form-label small fw-bold text-muted mb-1">عرض</label>
                        <select name="per_page" class="form-select form-select-sm" onchange="this.form.submit()">
                            @foreach($allowedPerPage as $pp)
                                <option value="{{ $pp }}" {{ (int) $filters['per_page'] === (int) $pp ? 'selected' : '' }}>{{ $pp }} / صفحة</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="btn btn-sm btn-success px-3 fw-bold align-self-end">بحث</button>
                </div>
            </div>

            {{-- Export Strip (Full Filtered Dataset — Ignores Pagination) --}}
            @php
                $exportQuery = request()->except(['page', 'per_page']);
            @endphp
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-3 mt-3 border-top">
                <div class="small text-muted fw-semibold">
                    <i class="fa-solid fa-layer-group ms-1 text-success"></i>
                    إجمالي المطابق للتصفية: <strong class="text-dark">{{ number_format($teachers->total()) }}</strong> معلم
                    <span class="me-1">(التصدير يشمل كافة السجلات المطابقة بدون تقييد الصفحات)</span>
                </div>
                <div class="tm-export-group">
                    <a href="{{ route('admin.teachers.management.export.excel', $exportQuery) }}"
                       class="tm-export-btn excel"
                       id="tmExportExcelBtn"
                       title="تصدير كافة المعلمين المطابقين للفلاتر الحالية إلى Excel">
                        <i class="fa-solid fa-file-excel"></i> تصدير Excel
                    </a>
                    <a href="{{ route('admin.teachers.management.export.pdf', $exportQuery) }}"
                       class="tm-export-btn pdf"
                       id="tmExportPdfBtn"
                       title="تصدير كافة المعلمين المطابقين للفلاتر الحالية إلى PDF">
                        <i class="fa-solid fa-file-pdf"></i> تصدير PDF
                    </a>
                </div>
            </div>
        </form>
    </div>

    {{-- 4. Interactive Teachers Table --}}
    <div class="tm-table-card">
        <div class="table-responsive">
            <table class="table tm-table align-middle">
                <thead>
                    <tr>
                        <th>المعلم</th>
                        <th>التدريس الفعلي</th>
                        <th>الجلسات والتسجيلات</th>
                        <th>الطلاب (ديموغرافيا)</th>
                        <th>المحفظة</th>
                        <th>التقييم</th>
                        <th class="text-center">التواصل</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($teachers as $teacher)
                        <tr>
                            {{-- 1. Identity --}}
                            <td>
                                <div class="tm-teacher-cell">
                                    <div class="tm-avatar-wrap">
                                        <img src="{{ $teacher->photo_url }}" alt="{{ $teacher->name }}" class="tm-avatar" loading="lazy">
                                        @if($teacher->is_online)
                                            <span class="tm-online-dot" title="متصل الآن"></span>
                                        @endif
                                    </div>
                                    <div class="min-w-0">
                                        <div class="fw-bold text-dark text-truncate" style="max-width: 200px;">{{ $teacher->name }}</div>
                                        <div class="d-flex flex-wrap align-items-center gap-1 mt-1">
                                            <span class="tm-chip {{ $teacher->gender === 'male' ? 'tm-chip-male' : ($teacher->gender === 'female' ? 'tm-chip-female' : '') }}">
                                                {{ $teacher->gender_label }}
                                            </span>
                                            @if($teacher->category_name)
                                                <span class="tm-chip tm-chip-cat">{{ $teacher->category_name }}</span>
                                            @endif
                                            @foreach(array_slice($teacher->tracks, 0, 2) as $tName)
                                                <span class="tm-chip">{{ $tName }}</span>
                                            @endforeach
                                        </div>
                                        <div class="text-muted mt-1" style="font-size: 0.72rem;">
                                            انضم: {{ $teacher->joined_at }}
                                        </div>
                                    </div>
                                </div>
                            </td>

                            {{-- 2. Actual Teaching Hours (Clickable -> Activities Modal) --}}
                            <td>
                                <button type="button"
                                    class="tm-metric-trigger"
                                    data-drill="activities"
                                    data-tab="calls"
                                    data-url="{{ route('admin.teachers.management.activities', $teacher->id) }}"
                                    title="عرض تفاصيل الجلسات وساعات التدريس الفعلي">
                                    <span class="fw-bold" style="color:#0f766e;">
                                        <i class="fa-solid fa-book-open-reader ms-1"></i>{{ $teacher->teaching_formatted }}
                                    </span>
                                    <div class="tm-progress">
                                        <div class="tm-progress-bar" style="width: {{ $teacher->teaching_progress_pct }}%;"></div>
                                    </div>
                                    <span class="text-muted" style="font-size:0.71rem;">{{ number_format($teacher->teaching_hours, 1) }} ساعة</span>
                                </button>
                            </td>

                            {{-- 3. Activity Breakdown (3 Clickable Pills + Clickable Online Availability Sub-line) --}}
                            <td>
                                <div class="d-flex flex-wrap gap-1 mb-1">
                                    <button type="button" class="tm-pill-btn"
                                        data-drill="activities"
                                        data-tab="calls"
                                        data-url="{{ route('admin.teachers.management.activities', $teacher->id) }}">
                                        <i class="fa-solid fa-phone" style="font-size:0.68rem;"></i>
                                        مكالمات: {{ $teacher->calls_count }}
                                    </button>
                                    <button type="button" class="tm-pill-btn"
                                        data-drill="activities"
                                        data-tab="bookings"
                                        data-url="{{ route('admin.teachers.management.activities', $teacher->id) }}">
                                        <i class="fa-regular fa-calendar-check" style="font-size:0.68rem;"></i>
                                        حجوزات: {{ $teacher->bookings_count }}
                                    </button>
                                    <button type="button" class="tm-pill-btn"
                                        data-drill="activities"
                                        data-tab="maqra"
                                        data-url="{{ route('admin.teachers.management.activities', $teacher->id) }}">
                                        <i class="fa-solid fa-book-quran" style="font-size:0.68rem;"></i>
                                        مقرأة: {{ $teacher->maqra_count }}
                                    </button>
                                </div>
                                <button type="button"
                                    class="tm-sub-trigger"
                                    data-drill="online-logs"
                                    data-url="{{ route('admin.teachers.management.online_logs', $teacher->id) }}"
                                    title="عرض سجل ساعات التواجد أونلاين">
                                    <i class="fa-regular fa-clock"></i>
                                    <span>تواجد أونلاين: <strong class="text-dark">{{ $teacher->online_formatted }}</strong> ({{ number_format($teacher->online_hours, 1) }} س)</span>
                                </button>
                            </td>

                            {{-- 4. Student Demographics (Clickable) --}}
                            <td>
                                <button type="button"
                                    class="tm-metric-trigger"
                                    data-drill="students"
                                    data-url="{{ route('admin.teachers.management.students', $teacher->id) }}"
                                    title="عرض تفاصيل الطلاب">
                                    <span class="fw-bold text-dark">{{ number_format($teacher->total_students_count) }} طالب</span>
                                    <span class="text-muted" style="font-size:0.73rem;">
                                        مصري: <strong>{{ $teacher->egyptian_students_count }}</strong> &bull;
                                        عربي: <strong>{{ $teacher->arab_students_count }}</strong>
                                        @if($teacher->other_students_count > 0)
                                            &bull; أخرى: <strong>{{ $teacher->other_students_count }}</strong>
                                        @endif
                                    </span>
                                </button>
                            </td>

                            {{-- 5. Wallet Balance (Clickable) --}}
                            <td>
                                @if($teacher->balance_hidden)
                                    <span class="badge bg-secondary-subtle text-secondary rounded-pill">مخفي</span>
                                @else
                                    <button type="button"
                                        class="tm-metric-trigger"
                                        data-drill="financials"
                                        data-url="{{ route('admin.teachers.management.financials', $teacher->id) }}"
                                        title="عرض تفاصيل المحفظة والسحوبات">
                                        <span class="fw-bold text-dark">{{ number_format((float) $teacher->balance, 2) }} <small class="text-muted">ج.م</small></span>
                                        <span class="text-success" style="font-size:0.71rem;">عرض المحفظة <i class="fa-solid fa-chevron-left"></i></span>
                                    </button>
                                @endif
                            </td>

                            {{-- 6. Ratings (Clickable) --}}
                            <td>
                                <button type="button"
                                    class="tm-metric-trigger"
                                    data-drill="ratings"
                                    data-url="{{ route('admin.teachers.management.ratings', $teacher->id) }}"
                                    title="عرض التقييمات والمراجعات">
                                    <span class="fw-bold" style="color:#d97706;">
                                        <i class="fa-solid fa-star ms-1"></i>{{ number_format($teacher->avg_rating, 1) }}
                                    </span>
                                    <span class="text-muted" style="font-size:0.72rem;">({{ number_format($teacher->reviews_count) }} تقييم)</span>
                                </button>
                            </td>

                            {{-- 7. Direct Contact Actions --}}
                            <td class="text-center">
                                @if($teacher->phone)
                                    <div class="tm-contact-group">
                                        @if($teacher->whatsapp_url)
                                            <a href="{{ $teacher->whatsapp_url }}" target="_blank" rel="noopener noreferrer"
                                               class="tm-contact-btn wa" title="تواصل واتساب">
                                                <i class="fa-brands fa-whatsapp"></i>
                                            </a>
                                        @endif
                                        @if($teacher->tel_url)
                                            <a href="{{ $teacher->tel_url }}" class="tm-contact-btn call" title="اتصال هاتفي">
                                                <i class="fa-solid fa-phone"></i>
                                            </a>
                                        @endif
                                        <button type="button" class="tm-contact-btn copy"
                                                data-copy-phone="{{ $teacher->phone }}" title="نسخ رقم الهاتف">
                                            <i class="fa-regular fa-copy"></i>
                                        </button>
                                    </div>
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="fa-regular fa-folder-open fs-2 d-block mb-2 opacity-50"></i>
                                لا يوجد معلمون مطابقون لمعايير البحث والتصفية الحالية.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($teachers->hasPages())
            <div class="p-3 border-top bg-light d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="small text-muted fw-semibold">
                    عرض {{ $teachers->firstItem() }} – {{ $teachers->lastItem() }} من أصل {{ number_format($teachers->total()) }} معلم
                </div>
                <div>{{ $teachers->links() }}</div>
            </div>
        @endif
    </div>
</div>

<div class="tm-toast" id="tmCopyToast">تم نسخ رقم الهاتف بنجاح</div>
@endsection

@section('modals')
{{-- 1. Ratings Drill-Down Modal --}}
<div class="modal fade" id="tmRatingsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content tm-modal-content">
            <div class="tm-modal-header">
                <h5 class="m-0 fw-bold" id="tmRatingsTitle">تقييمات المعلم</h5>
                <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="إغلاق"></button>
            </div>
            <div class="tm-modal-body" id="tmRatingsBody"></div>
        </div>
    </div>
</div>

{{-- 2. Sessions & Recordings Drill-Down Modal --}}
<div class="modal fade" id="tmActivitiesModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content tm-modal-content">
            <div class="tm-modal-header">
                <h5 class="m-0 fw-bold" id="tmActivitiesTitle">سجل الجلسات والتسجيلات</h5>
                <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="إغلاق"></button>
            </div>
            <div class="tm-modal-body" id="tmActivitiesBody"></div>
        </div>
    </div>
</div>

{{-- 3. Online Hours Log Modal --}}
<div class="modal fade" id="tmOnlineLogsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content tm-modal-content">
            <div class="tm-modal-header">
                <h5 class="m-0 fw-bold" id="tmOnlineLogsTitle">سجل ساعات التواجد أونلاين</h5>
                <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="إغلاق"></button>
            </div>
            <div class="tm-modal-body" id="tmOnlineLogsBody"></div>
        </div>
    </div>
</div>

{{-- 4. Students Demographics Modal --}}
<div class="modal fade" id="tmStudentsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content tm-modal-content">
            <div class="tm-modal-header">
                <h5 class="m-0 fw-bold" id="tmStudentsTitle">الطلاب وديموغرافيا التدريس</h5>
                <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="إغلاق"></button>
            </div>
            <div class="tm-modal-body" id="tmStudentsBody"></div>
        </div>
    </div>
</div>

{{-- 5. Wallet & Financials Modal --}}
<div class="modal fade" id="tmFinancialsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content tm-modal-content">
            <div class="tm-modal-header">
                <h5 class="m-0 fw-bold" id="tmFinancialsTitle">المحفظة والمعاملات المالية</h5>
                <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="إغلاق"></button>
            </div>
            <div class="tm-modal-body" id="tmFinancialsBody"></div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const hub = document.getElementById('teacherManagementHub');
    const filterForm = document.getElementById('tmFilterForm');
    const periodInput = document.getElementById('tmPeriodInput');
    const genderInput = document.getElementById('tmGenderInput');
    const customDateWrap = document.getElementById('tmCustomDateWrap');
    const toastEl = document.getElementById('tmCopyToast');

    // Period pills
    document.querySelectorAll('[data-period-btn]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const p = btn.getAttribute('data-period-btn');
            periodInput.value = p;
            if (p === 'custom') {
                document.querySelectorAll('[data-period-btn]').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                customDateWrap.classList.remove('d-none');
            } else {
                filterForm.submit();
            }
        });
    });

    // Gender switch
    document.querySelectorAll('[data-gender-btn]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            genderInput.value = btn.getAttribute('data-gender-btn');
            filterForm.submit();
        });
    });

    // Copy phone toast
    let toastTimer = null;
    function showToast(message) {
        if (!toastEl) return;
        toastEl.textContent = message;
        toastEl.classList.add('show');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toastEl.classList.remove('show'), 2200);
    }

    document.querySelectorAll('[data-copy-phone]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const phone = btn.getAttribute('data-copy-phone') || '';
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(phone).then(() => showToast('تم نسخ الرقم: ' + phone));
            } else {
                showToast(phone);
            }
        });
    });

    // Helper: append active period query params to drill-down URLs
    function withPeriodParams(baseUrl) {
        const u = new URL(baseUrl, window.location.origin);
        const period = hub.getAttribute('data-period') || 'month';
        const dFrom = hub.getAttribute('data-date-from') || '';
        const dTo = hub.getAttribute('data-date-to') || '';
        u.searchParams.set('period', period);
        if (period === 'custom') {
            if (dFrom) u.searchParams.set('date_from', dFrom);
            if (dTo) u.searchParams.set('date_to', dTo);
        }
        return u.toString();
    }

    function el(tag, className, text) {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined && text !== null) node.textContent = String(text);
        return node;
    }

    function renderLoading(container) {
        container.replaceChildren();
        const wrap = el('div', 'text-center py-5 text-muted');
        const spin = el('div', 'spinner-border text-success mb-2');
        spin.setAttribute('role', 'status');
        wrap.appendChild(spin);
        wrap.appendChild(el('div', 'small fw-bold', 'جاري تحميل البيانات...'));
        container.appendChild(wrap);
    }

    function renderEmpty(container, message) {
        container.replaceChildren();
        const wrap = el('div', 'text-center py-5 text-muted');
        wrap.appendChild(el('i', 'fa-regular fa-folder-open fs-2 d-block mb-2 opacity-50'));
        wrap.appendChild(el('div', 'small fw-bold', message));
        container.appendChild(wrap);
    }

    function renderError(container, retryFn) {
        container.replaceChildren();
        const wrap = el('div', 'text-center py-5');
        wrap.appendChild(el('div', 'text-danger fw-bold mb-3', 'تعذر تحميل التفاصيل، يرجى المحاولة مرة أخرى.'));
        const btn = el('button', 'btn btn-sm btn-outline-success rounded-pill px-3 fw-bold', 'إعادة المحاولة');
        btn.type = 'button';
        btn.addEventListener('click', retryFn);
        wrap.appendChild(btn);
        container.appendChild(wrap);
    }

    async function fetchJson(url) {
        const res = await fetch(withPeriodParams(url), {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        });
        if (!res.ok) throw new Error('HTTP ' + res.status);
        const json = await res.json();
        if (!json || json.status !== true) throw new Error('Invalid payload');
        return json.data;
    }

    // 1. Render Ratings Modal
    function renderRatingsModal(body, data) {
        body.replaceChildren();

        const summaryRow = el('div', 'row g-3 mb-4 align-items-center');
        const leftCol = el('div', 'col-md-4 text-center p-3 rounded-4 border bg-light');
        leftCol.appendChild(el('div', 'fs-1 fw-bold text-warning', Number(data.average || 0).toFixed(1) + ' ★'));
        leftCol.appendChild(el('div', 'small fw-bold text-dark', (data.total || 0) + ' تقييم'));
        leftCol.appendChild(el('div', 'text-muted', data.period_label || ''));
        summaryRow.appendChild(leftCol);

        const rightCol = el('div', 'col-md-8');
        (data.distribution || []).forEach(function (d) {
            const line = el('div', 'd-flex align-items-center gap-2 mb-2');
            line.appendChild(el('span', 'small fw-bold text-nowrap', d.stars + ' ★'));
            const barWrap = el('div', 'progress flex-grow-1');
            barWrap.style.height = '8px';
            const bar = el('div', 'progress-bar bg-warning');
            bar.style.width = (d.percent || 0) + '%';
            barWrap.appendChild(bar);
            line.appendChild(barWrap);
            line.appendChild(el('span', 'small text-muted text-nowrap', d.count + ' (' + d.percent + '%)'));
            rightCol.appendChild(line);
        });
        summaryRow.appendChild(rightCol);
        body.appendChild(summaryRow);

        const reviews = data.reviews || [];
        if (reviews.length === 0) {
            body.appendChild(el('div', 'text-center text-muted py-4 small fw-bold', 'لا توجد تقييمات خلال هذه الفترة.'));
            return;
        }

        reviews.forEach(function (r) {
            const card = el('div', 'tm-item-row');
            const top = el('div', 'd-flex justify-content-between align-items-center gap-2 mb-1');
            top.appendChild(el('span', 'fw-bold text-dark', r.student_name));
            top.appendChild(el('span', 'badge bg-warning-subtle text-warning-emphasis rounded-pill', r.rating + ' ★'));
            card.appendChild(top);
            if (r.comment) {
                card.appendChild(el('p', 'mb-1 small text-secondary', r.comment));
            }
            const meta = el('div', 'text-muted', r.session_type_label + ' • ' + r.date);
            meta.style.fontSize = '0.73rem';
            card.appendChild(meta);
            body.appendChild(card);
        });
    }

    // 2. Render Activities & Recordings Modal
    function renderActivitiesModal(body, data, initialTab) {
        let activeTab = initialTab || 'calls';
        const counts = data.counts || { calls: 0, bookings: 0, maqra: 0 };

        function draw() {
            body.replaceChildren();
            const tabBar = el('div', 'tm-tab-bar');
            [
                ['calls', 'المكالمات الخاصة (' + counts.calls + ')'],
                ['bookings', 'الحجوزات (' + counts.bookings + ')'],
                ['maqra', 'جلسات المقرأة (' + counts.maqra + ')']
            ].forEach(function (pair) {
                const btn = el('button', 'tm-tab-btn' + (activeTab === pair[0] ? ' active' : ''), pair[1]);
                btn.type = 'button';
                btn.addEventListener('click', function () {
                    activeTab = pair[0];
                    draw();
                });
                tabBar.appendChild(btn);
            });
            body.appendChild(tabBar);

            const items = data[activeTab] || [];
            if (items.length === 0) {
                body.appendChild(el('div', 'text-center text-muted py-4 small fw-bold', 'لا توجد جلسات مسجلة في هذا القسم خلال الفترة المحددة.'));
                return;
            }

            items.forEach(function (item) {
                const card = el('div', 'tm-item-row');
                const head = el('div', 'd-flex flex-wrap justify-content-between align-items-center gap-2 mb-2');
                const primaryLabel = activeTab === 'maqra'
                    ? (item.title + ' (' + (item.attendees_count || 0) + ' طالب)')
                    : item.student_name;
                head.appendChild(el('span', 'fw-bold text-dark', '#' + item.id + ' — ' + primaryLabel));
                head.appendChild(el('span', 'badge bg-success-subtle text-success rounded-pill', item.status_label));
                card.appendChild(head);

                const sub = el('div', 'd-flex flex-wrap justify-content-between align-items-center gap-2 small text-muted mb-2');
                sub.appendChild(el('span', '', item.date + ' • المدة: ' + item.duration_minutes + ' دقيقة'));
                if (item.earnings !== undefined && Number(item.earnings) > 0) {
                    sub.appendChild(el('span', 'fw-bold text-success', Number(item.earnings).toFixed(2) + ' ج.م'));
                }
                card.appendChild(sub);

                if (item.recording_url) {
                    const recWrap = el('div', 'd-flex flex-wrap align-items-center gap-2 pt-2 border-top');
                    const audio = document.createElement('audio');
                    audio.controls = true;
                    audio.preload = 'none';
                    audio.className = 'tm-audio-player';
                    audio.src = item.recording_url;
                    recWrap.appendChild(audio);

                    const openLink = el('a', 'btn btn-sm btn-outline-success rounded-pill px-3 fw-bold', 'فتح / تحميل التسجيل');
                    openLink.href = item.recording_url;
                    openLink.target = '_blank';
                    openLink.rel = 'noopener noreferrer';
                    recWrap.appendChild(openLink);
                    card.appendChild(recWrap);
                } else {
                    card.appendChild(el('div', 'small text-muted opacity-75', 'لا يوجد تسجيل متاح لهذه الجلسة'));
                }

                body.appendChild(card);
            });
        }

        draw();
    }

    // 3. Render Online Logs Modal
    function renderOnlineLogsModal(body, data) {
        body.replaceChildren();
        const banner = el('div', 'p-3 rounded-4 border bg-light d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3');
        banner.appendChild(el('div', 'fw-bold text-dark', 'إجمالي التواجد: ' + (data.total_formatted || '0 د') + ' (' + (data.total_hours || 0) + ' ساعة)'));
        banner.appendChild(el('span', 'badge ' + (data.is_online ? 'bg-success' : 'bg-secondary') + ' rounded-pill px-3 py-2', data.is_online ? 'متصل الآن' : 'غير متصل حالياً'));
        body.appendChild(banner);

        const logs = data.logs || [];
        if (logs.length === 0) {
            renderEmpty(body, 'لا توجد جلسات تواجد مسجلة خلال هذه الفترة.');
            return;
        }

        logs.forEach(function (log) {
            const card = el('div', 'tm-item-row d-flex flex-wrap justify-content-between align-items-center gap-2');
            const left = el('div', '');
            left.appendChild(el('div', 'fw-bold text-dark small', 'من: ' + log.started_at));
            left.appendChild(el('div', 'text-muted small', log.is_active ? 'إلى: الآن (جلسة نشطة)' : 'إلى: ' + log.ended_at));
            card.appendChild(left);

            const right = el('div', 'd-flex align-items-center gap-2');
            if (log.is_active) {
                right.appendChild(el('span', 'badge bg-success-subtle text-success rounded-pill', 'مباشر الآن'));
            }
            right.appendChild(el('span', 'fw-bold text-dark small', log.duration_formatted));
            card.appendChild(right);
            body.appendChild(card);
        });
    }

    // 4. Render Students Demographics Modal
    function renderStudentsModal(body, data) {
        let activeRegion = 'all';
        const counts = data.counts || { total: 0, egyptian: 0, arab: 0, other: 0 };

        function draw() {
            body.replaceChildren();
            const tabBar = el('div', 'tm-tab-bar');
            [
                ['all', 'الكل (' + counts.total + ')'],
                ['egyptian', 'مصريون (' + counts.egyptian + ')'],
                ['arab', 'عرب (' + counts.arab + ')'],
                ['other', 'أخرى (' + counts.other + ')']
            ].forEach(function (pair) {
                const btn = el('button', 'tm-tab-btn' + (activeRegion === pair[0] ? ' active' : ''), pair[1]);
                btn.type = 'button';
                btn.addEventListener('click', function () {
                    activeRegion = pair[0];
                    draw();
                });
                tabBar.appendChild(btn);
            });
            body.appendChild(tabBar);

            const rows = activeRegion === 'all'
                ? (data.students || [])
                : (data.students || []).filter(s => s.region === activeRegion);

            if (rows.length === 0) {
                body.appendChild(el('div', 'text-center text-muted py-4 small fw-bold', 'لا يوجد طلاب في هذا التصنيف خلال الفترة المحددة.'));
                return;
            }

            rows.forEach(function (st) {
                const card = el('div', 'tm-item-row d-flex flex-wrap justify-content-between align-items-center gap-2');
                const left = el('div', '');
                left.appendChild(el('div', 'fw-bold text-dark', st.name));
                left.appendChild(el('div', 'small text-muted', (st.country_name || 'غير محدد') + ' • آخر جلسة: ' + st.last_session_at));
                card.appendChild(left);

                const right = el('div', 'd-flex align-items-center gap-2');
                right.appendChild(el('span', 'badge bg-info-subtle text-info-emphasis rounded-pill', st.region_label));
                right.appendChild(el('span', 'badge bg-light text-dark border rounded-pill', st.total_sessions + ' جلسة'));
                card.appendChild(right);
                body.appendChild(card);
            });
        }

        draw();
    }

    // 5. Render Financials Modal
    function renderFinancialsModal(body, data) {
        body.replaceChildren();
        if (data.hidden || !data.summary) {
            renderEmpty(body, 'البيانات المالية محجوبة وفق صلاحيات حسابك.');
            return;
        }

        const s = data.summary;
        const grid = el('div', 'row g-2 mb-4');
        [
            ['الرصيد الحالي', Number(s.current_balance).toFixed(2) + ' ج.م', 'text-success'],
            ['أرباح الفترة', Number(s.period_earnings).toFixed(2) + ' ج.م', 'text-primary'],
            ['سحوبات معتمدة', Number(s.approved_withdrawals).toFixed(2) + ' ج.م', 'text-dark'],
            ['سحوبات معلقة', Number(s.pending_withdrawals).toFixed(2) + ' ج.م', 'text-warning']
        ].forEach(function (cardDef) {
            const col = el('div', 'col-6 col-md-3');
            const box = el('div', 'p-3 rounded-4 border bg-light text-center');
            box.appendChild(el('div', 'small text-muted fw-bold mb-1', cardDef[0]));
            box.appendChild(el('div', 'fw-bold ' + cardDef[2], cardDef[1]));
            col.appendChild(box);
            grid.appendChild(col);
        });
        body.appendChild(grid);

        const txns = data.transactions || [];
        if (txns.length === 0) {
            body.appendChild(el('div', 'text-center text-muted py-4 small fw-bold', 'لا توجد حركات مالية خلال هذه الفترة.'));
            return;
        }

        txns.forEach(function (t) {
            const card = el('div', 'tm-item-row d-flex flex-wrap justify-content-between align-items-center gap-2');
            const left = el('div', '');
            left.appendChild(el('div', 'fw-bold text-dark small', t.title));
            left.appendChild(el('div', 'text-muted', t.date)).style.fontSize = '0.73rem';
            card.appendChild(left);

            const sign = t.type === 'credit' ? '+' : '−';
            const cls = t.type === 'credit' ? 'text-success' : 'text-danger';
            card.appendChild(el('span', 'fw-bold ' + cls, sign + ' ' + Number(t.amount).toFixed(2) + ' ج.م'));
            body.appendChild(card);
        });
    }

    // Wire all drill-down triggers
    const modalMap = {
        'ratings': { id: 'tmRatingsModal', titleId: 'tmRatingsTitle', bodyId: 'tmRatingsBody', label: 'تقييمات المعلم' },
        'activities': { id: 'tmActivitiesModal', titleId: 'tmActivitiesTitle', bodyId: 'tmActivitiesBody', label: 'الجلسات والتسجيلات' },
        'online-logs': { id: 'tmOnlineLogsModal', titleId: 'tmOnlineLogsTitle', bodyId: 'tmOnlineLogsBody', label: 'سجل التواجد أونلاين' },
        'students': { id: 'tmStudentsModal', titleId: 'tmStudentsTitle', bodyId: 'tmStudentsBody', label: 'الطلاب وديموغرافيا التدريس' },
        'financials': { id: 'tmFinancialsModal', titleId: 'tmFinancialsTitle', bodyId: 'tmFinancialsBody', label: 'المحفظة والمعاملات المالية' }
    };

    document.querySelectorAll('[data-drill]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const kind = btn.getAttribute('data-drill');
            const url = btn.getAttribute('data-url');
            const initialTab = btn.getAttribute('data-tab') || 'calls';
            const cfg = modalMap[kind];
            if (!cfg || !url) return;

            const modalEl = document.getElementById(cfg.id);
            const titleEl = document.getElementById(cfg.titleId);
            const bodyEl = document.getElementById(cfg.bodyId);

            if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            }

            async function load() {
                renderLoading(bodyEl);
                try {
                    const data = await fetchJson(url);
                    if (titleEl && data.teacher && data.teacher.name) {
                        titleEl.textContent = cfg.label + ' — ' + data.teacher.name;
                    }
                    if (kind === 'ratings') renderRatingsModal(bodyEl, data);
                    else if (kind === 'activities') renderActivitiesModal(bodyEl, data, initialTab);
                    else if (kind === 'online-logs') renderOnlineLogsModal(bodyEl, data);
                    else if (kind === 'students') renderStudentsModal(bodyEl, data);
                    else if (kind === 'financials') renderFinancialsModal(bodyEl, data);
                } catch (e) {
                    renderError(bodyEl, load);
                }
            }

            load();
        });
    });
});
</script>
@endsection

