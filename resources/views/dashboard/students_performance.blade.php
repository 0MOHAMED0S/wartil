@extends('dashboard.layouts.master')

@section('title')
    <h4 class="m-0 fw-bold">أداء الطلاب</h4>
@endsection

@section('styles')
<style>
    :root {
        --sp-primary: #0d9488;
        --sp-deep: #1a4d2e;
        --sp-soft: #f0fdfa;
        --sp-bg: #f8fafc;
        --sp-muted: #64748b;
    }

    .sp-page {
        padding: 22px;
        background: var(--sp-bg);
        min-height: calc(100vh - 70px);
    }

    .sp-hero {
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

    .sp-hero-sub {
        font-size: 0.86rem;
        color: rgba(255, 255, 255, 0.86);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
    }

    .sp-period-badge {
        background: rgba(255, 255, 255, 0.18);
        border: 1px solid rgba(255, 255, 255, 0.28);
        padding: 4px 12px;
        border-radius: 999px;
        font-weight: 700;
        font-size: 0.8rem;
    }

    .sp-hero-btn {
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

    .sp-hero-btn:hover {
        background: rgba(255, 255, 255, 0.26);
        color: #fff;
        transform: translateY(-1px);
    }

    .sp-kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
        gap: 16px;
        margin-bottom: 20px;
    }

    .sp-kpi-card {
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

    .sp-kpi-top {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 10px;
    }

    .sp-kpi-label {
        font-size: 0.82rem;
        font-weight: 700;
        color: var(--sp-muted);
        margin-bottom: 4px;
    }

    .sp-kpi-val {
        font-size: 1.45rem;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.2;
    }

    .sp-kpi-icon {
        width: 42px;
        height: 42px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.1rem;
        flex-shrink: 0;
    }

    .sp-kpi-foot {
        font-size: 0.76rem;
        color: var(--sp-muted);
        font-weight: 600;
        border-top: 1px dashed #e2e8f0;
        padding-top: 8px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
    }

    .sp-toolbar {
        background: #fff;
        border: 1px solid #edf2f7;
        border-radius: 18px;
        padding: 18px 20px;
        margin-bottom: 20px;
        box-shadow: 0 4px 12px -4px rgba(15, 23, 42, 0.04);
    }

    .sp-period-pills {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
    }

    .sp-period-pill {
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        color: #475569;
        border-radius: 999px;
        padding: 6px 14px;
        font-size: 0.82rem;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.16s ease;
    }

    .sp-period-pill:hover {
        border-color: var(--sp-primary);
        color: var(--sp-primary);
        background: var(--sp-soft);
    }

    .sp-period-pill.active {
        background: var(--sp-deep);
        border-color: var(--sp-deep);
        color: #fff;
    }

    .sp-gender-switch {
        display: inline-flex;
        background: #f1f5f9;
        padding: 4px;
        border-radius: 12px;
        gap: 4px;
    }

    .sp-gender-btn {
        border: none;
        background: transparent;
        color: #475569;
        padding: 6px 12px;
        border-radius: 9px;
        font-size: 0.82rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        cursor: pointer;
        transition: all 0.16s ease;
    }

    .sp-gender-btn.active {
        background: #fff;
        color: #0f766e;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.07);
    }

    .sp-gender-count {
        font-size: 0.72rem;
        padding: 1px 7px;
        border-radius: 999px;
        background: rgba(100, 116, 139, 0.12);
    }

    .sp-gender-btn.active .sp-gender-count {
        background: #f0fdfa;
        color: #0f766e;
    }

    .sp-table-card {
        background: #fff;
        border: 1px solid #edf2f7;
        border-radius: 18px;
        box-shadow: 0 6px 16px -6px rgba(15, 23, 42, 0.05);
        overflow: hidden;
    }

    .sp-table {
        margin: 0;
        font-size: 0.86rem;
    }

    .sp-table thead th {
        background: #f8fafc;
        color: #475569;
        font-weight: 800;
        font-size: 0.78rem;
        border-bottom: 1px solid #e2e8f0;
        padding: 13px 14px;
        white-space: nowrap;
    }

    .sp-table tbody td {
        padding: 14px;
        vertical-align: middle;
        border-color: #f1f5f9;
    }

    .sp-table tbody tr:hover {
        background: #fbfdfe;
    }

    .sp-student-cell {
        display: flex;
        align-items: center;
        gap: 11px;
        min-width: 215px;
    }

    .sp-avatar {
        width: 42px;
        height: 42px;
        border-radius: 50%;
        object-fit: cover;
        border: 1.5px solid #e2e8f0;
        flex-shrink: 0;
    }

    .sp-chip {
        display: inline-block;
        font-size: 0.7rem;
        font-weight: 700;
        padding: 2px 8px;
        border-radius: 999px;
        background: #f1f5f9;
        color: #475569;
    }

    .sp-chip-male { background: #eff6ff; color: #1d4ed8; }
    .sp-chip-female { background: #fdf2f8; color: #be185d; }
    .sp-chip-eg { background: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0; }
    .sp-chip-arab { background: #eff6ff; color: #0369a1; border: 1px solid #bae6fd; }
    .sp-chip-other { background: #f8fafc; color: #475569; border: 1px solid #e2e8f0; }

    .sp-metric-trigger {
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

    .sp-metric-trigger:hover {
        background: #f0fdfa;
        border-color: #99f6e4;
    }

    .sp-export-group {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    .sp-export-btn {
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

    .sp-export-btn.excel {
        color: #15803d;
        border-color: #bbf7d0;
        background: #f0fdf4;
    }

    .sp-export-btn.excel:hover {
        background: #15803d;
        border-color: #15803d;
        color: #fff;
    }

    .sp-export-btn.pdf {
        color: #b91c1c;
        border-color: #fecaca;
        background: #fef2f2;
    }

    .sp-export-btn.pdf:hover {
        background: #b91c1c;
        border-color: #b91c1c;
        color: #fff;
    }

    .sp-pill-btn {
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

    .sp-pill-btn:hover {
        background: var(--sp-primary);
        border-color: var(--sp-primary);
        color: #fff;
    }

    .sp-progress {
        height: 5px;
        background: #e2e8f0;
        border-radius: 999px;
        overflow: hidden;
        width: 96px;
    }

    .sp-progress-bar {
        height: 100%;
        background: linear-gradient(90deg, #0d9488, #14b8a6);
        border-radius: 999px;
    }

    .sp-contact-group {
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    .sp-contact-btn {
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

    .sp-contact-btn.wa:hover { background: #dcfce7; border-color: #86efac; color: #15803d; }
    .sp-contact-btn.call:hover { background: #dbeafe; border-color: #93c5fd; color: #1d4ed8; }
    .sp-contact-btn.copy:hover { background: #f1f5f9; border-color: #cbd5e1; color: #0f172a; }

    .sp-modal-content {
        border: 1px solid #e2e8f0;
        border-radius: 20px;
        box-shadow: 0 24px 48px -16px rgba(15, 23, 42, 0.18);
        overflow: hidden;
    }

    .sp-modal-header {
        padding: 18px 22px;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        background: #fff;
    }

    .sp-modal-body {
        padding: 18px 22px;
        max-height: 68vh;
        overflow-y: auto;
        background: #fff;
    }

    .sp-tab-bar {
        display: inline-flex;
        flex-wrap: wrap;
        gap: 6px;
        background: #f1f5f9;
        padding: 4px;
        border-radius: 12px;
        margin-bottom: 16px;
    }

    .sp-tab-btn {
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

    .sp-tab-btn.active {
        background: #fff;
        color: #0f766e;
        box-shadow: 0 2px 5px rgba(15, 23, 42, 0.06);
    }

    .sp-item-row {
        border: 1px solid #f1f5f9;
        border-radius: 14px;
        padding: 13px 15px;
        margin-bottom: 10px;
        background: #fbfcfd;
    }

    .sp-audio-player {
        height: 34px;
        width: 100%;
        max-width: 280px;
    }

    .sp-toast {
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

    .sp-toast.show {
        opacity: 1;
        transform: translateY(0);
    }

    @media (max-width: 768px) {
        .sp-page { padding: 14px; }
        .sp-hero { padding: 16px; }
    }
</style>
@endsection

@section('content')
<div class="sp-page" id="studentPerformanceHub"
     data-period="{{ $dateRange['period'] }}"
     data-date-from="{{ $dateRange['date_from'] ?? '' }}"
     data-date-to="{{ $dateRange['date_to'] ?? '' }}">

    {{-- 1. Executive Header --}}
    <div class="sp-hero">
        <div>
            <h1 class="h4 fw-bold mb-1 text-white"><i class="fa-solid fa-user-graduate ms-2"></i> أداء الطلاب (360°)</h1>
            <div class="sp-hero-sub">
                <span>متابعة ساعات التعلم، الجلسات والتسجيلات، المعلمين، التقييمات المقدمة، والاشتراكات</span>
                <span class="sp-period-badge"><i class="fa-regular fa-calendar ms-1"></i> {{ $dateRange['label'] }}</span>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if(Route::has('admin.students'))
                <a href="{{ route('admin.students') }}" class="sp-hero-btn">
                    <i class="fa-solid fa-users"></i> قائمة الطلاب
                </a>
            @endif
        </div>
    </div>

    {{-- 2. Top Dynamic KPI Summary Bar --}}
    <div class="sp-kpi-grid">
        <div class="sp-kpi-card">
            <div class="sp-kpi-top">
                <div>
                    <div class="sp-kpi-label">إجمالي الطلاب</div>
                    <div class="sp-kpi-val">{{ number_format($kpis['total_students']) }}</div>
                </div>
                <div class="sp-kpi-icon" style="background:#eff6ff;color:#2563eb;"><i class="fa-solid fa-users"></i></div>
            </div>
            <div class="sp-kpi-foot">
                <span>ذكور: <strong>{{ number_format($kpis['male_students']) }}</strong></span>
                <span>إناث: <strong>{{ number_format($kpis['female_students']) }}</strong></span>
            </div>
        </div>

        <div class="sp-kpi-card">
            <div class="sp-kpi-top">
                <div>
                    <div class="sp-kpi-label">الطلاب النشطون في الفترة</div>
                    <div class="sp-kpi-val text-success">{{ number_format($kpis['active_students_in_period']) }}</div>
                </div>
                <div class="sp-kpi-icon" style="background:#f0fdf4;color:#16a34a;"><i class="fa-solid fa-bolt"></i></div>
            </div>
            <div class="sp-kpi-foot">
                <span>نسبة النشاط</span>
                <strong>{{ $kpis['total_students'] > 0 ? round(($kpis['active_students_in_period'] / $kpis['total_students']) * 100) : 0 }}%</strong>
            </div>
        </div>

        <div class="sp-kpi-card">
            <div class="sp-kpi-top">
                <div>
                    <div class="sp-kpi-label">إجمالي ساعات التعلم</div>
                    <div class="sp-kpi-val" style="color:#0f766e;">{{ $kpis['total_learning_formatted'] }}</div>
                </div>
                <div class="sp-kpi-icon" style="background:#f0fdfa;color:#0d9488;"><i class="fa-regular fa-clock"></i></div>
            </div>
            <div class="sp-kpi-foot">
                <span>خلال الفترة المحددة</span>
                <strong>{{ number_format($kpis['total_learning_hours'], 1) }} ساعة</strong>
            </div>
        </div>

        <div class="sp-kpi-card">
            <div class="sp-kpi-top">
                <div>
                    <div class="sp-kpi-label">إجمالي الجلسات</div>
                    <div class="sp-kpi-val">{{ number_format($kpis['total_sessions']) }}</div>
                </div>
                <div class="sp-kpi-icon" style="background:#faf5ff;color:#7c3aed;"><i class="fa-solid fa-headset"></i></div>
            </div>
            <div class="sp-kpi-foot">
                <span>مكالمات {{ $kpis['total_calls'] }} &bull; حجوزات {{ $kpis['total_bookings'] }} &bull; مقرأة {{ $kpis['total_maqra'] }}</span>
            </div>
        </div>

        <div class="sp-kpi-card">
            <div class="sp-kpi-top">
                <div>
                    <div class="sp-kpi-label">التقييمات المقدمة</div>
                    <div class="sp-kpi-val" style="color:#d97706;">{{ number_format($kpis['total_ratings_given']) }}</div>
                </div>
                <div class="sp-kpi-icon" style="background:#fff7ed;color:#d97706;"><i class="fa-solid fa-star"></i></div>
            </div>
            <div class="sp-kpi-foot">
                <span>متوسط التقييم الممنوح</span>
                <strong>{{ number_format($kpis['overall_avg_rating_given'], 1) }} ★</strong>
            </div>
        </div>
    </div>

    {{-- 3. Two-Row Filter & Control Toolbar --}}
    <div class="sp-toolbar">
        <form method="GET" action="{{ route('admin.students.performance') }}" id="spFilterForm">
            <input type="hidden" name="period" id="spPeriodInput" value="{{ $dateRange['period'] }}">
            <input type="hidden" name="gender" id="spGenderInput" value="{{ $filters['gender'] }}">

            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 pb-3 mb-3 border-bottom">
                <div class="sp-period-pills">
                    @foreach(['today' => 'اليوم', 'week' => 'آخر 7 أيام', 'month' => 'آخر 30 يوم', 'all' => 'منذ الانضمام', 'custom' => 'فترة مخصصة'] as $pKey => $pLabel)
                        <button type="button"
                            class="sp-period-pill {{ $dateRange['period'] === $pKey ? 'active' : '' }}"
                            data-period-btn="{{ $pKey }}">
                            {{ $pLabel }}
                        </button>
                    @endforeach
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2 {{ $dateRange['period'] === 'custom' ? '' : 'd-none' }}" id="spCustomDateWrap">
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

                <div class="sp-gender-switch">
                    @foreach(['all' => 'الكل', 'male' => 'الذكور', 'female' => 'الإناث'] as $gKey => $gLabel)
                        <button type="button"
                            class="sp-gender-btn {{ $filters['gender'] === $gKey ? 'active' : '' }}"
                            data-gender-btn="{{ $gKey }}">
                            <span>{{ $gLabel }}</span>
                            <span class="sp-gender-count">{{ number_format($genderCounts[$gKey] ?? 0) }}</span>
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-3">
                    <label class="form-label small fw-bold text-muted mb-1">بحث سريع</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                        <input type="text" name="search" class="form-control" value="{{ $filters['search'] }}" placeholder="اسم الطالب، البريد، أو الهاتف...">
                    </div>
                </div>

                <div class="col-6 col-md-2">
                    <label class="form-label small fw-bold text-muted mb-1">المنطقة / الجنسية</label>
                    <select name="region" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="all" {{ $filters['region'] === 'all' ? 'selected' : '' }}>الكل</option>
                        <option value="egyptian" {{ $filters['region'] === 'egyptian' ? 'selected' : '' }}>مصريون</option>
                        <option value="arab" {{ $filters['region'] === 'arab' ? 'selected' : '' }}>عرب</option>
                        <option value="other" {{ $filters['region'] === 'other' ? 'selected' : '' }}>أخرى</option>
                    </select>
                </div>

                <div class="col-6 col-md-2">
                    <label class="form-label small fw-bold text-muted mb-1">حالة الاشتراك</label>
                    <select name="subscription_status" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="all" {{ $filters['subscription_status'] === 'all' ? 'selected' : '' }}>الكل</option>
                        <option value="active" {{ $filters['subscription_status'] === 'active' ? 'selected' : '' }}>مشترك نشط</option>
                        <option value="inactive" {{ $filters['subscription_status'] === 'inactive' ? 'selected' : '' }}>غير مشترك / منتهي</option>
                    </select>
                </div>

                <div class="col-12 col-md-3">
                    <label class="form-label small fw-bold text-muted mb-1">الترتيب حسب</label>
                    <div class="input-group input-group-sm">
                        <select name="sort_by" class="form-select" onchange="this.form.submit()">
                            <option value="learning_hours" {{ $filters['sort_by'] === 'learning_hours' ? 'selected' : '' }}>ساعات التعلم الفعلية</option>
                            <option value="total_sessions" {{ $filters['sort_by'] === 'total_sessions' ? 'selected' : '' }}>إجمالي الجلسات</option>
                            <option value="calls_count" {{ $filters['sort_by'] === 'calls_count' ? 'selected' : '' }}>المكالمات الخاصة</option>
                            <option value="bookings_count" {{ $filters['sort_by'] === 'bookings_count' ? 'selected' : '' }}>الحجوزات</option>
                            <option value="maqra_count" {{ $filters['sort_by'] === 'maqra_count' ? 'selected' : '' }}>حضور المقرأة</option>
                            <option value="ratings_given_count" {{ $filters['sort_by'] === 'ratings_given_count' ? 'selected' : '' }}>التقييمات المقدمة</option>
                            <option value="remaining_minutes" {{ $filters['sort_by'] === 'remaining_minutes' ? 'selected' : '' }}>الدقائق المتبقية</option>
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
                    إجمالي المطابق للتصفية: <strong class="text-dark">{{ number_format($students->total()) }}</strong> طالب
                    <span class="me-1">(التصدير يشمل كافة السجلات المطابقة بدون تقييد الصفحات)</span>
                </div>
                <div class="sp-export-group">
                    <a href="{{ route('admin.students.performance.export.excel', $exportQuery) }}"
                       class="sp-export-btn excel"
                       id="spExportExcelBtn"
                       title="تصدير كافة الطلاب المطابقين للفلاتر الحالية إلى Excel">
                        <i class="fa-solid fa-file-excel"></i> تصدير Excel
                    </a>
                    <a href="{{ route('admin.students.performance.export.pdf', $exportQuery) }}"
                       class="sp-export-btn pdf"
                       id="spExportPdfBtn"
                       title="تصدير كافة الطلاب المطابقين للفلاتر الحالية إلى PDF">
                        <i class="fa-solid fa-file-pdf"></i> تصدير PDF
                    </a>
                </div>
            </div>
        </form>
    </div>

    {{-- 4. Interactive Students Performance Table --}}
    <div class="sp-table-card">
        <div class="table-responsive">
            <table class="table sp-table align-middle">
                <thead>
                    <tr>
                        <th>الطالب</th>
                        <th>ساعات التعلم</th>
                        <th>الجلسات والتسجيلات</th>
                        <th>المعلمون</th>
                        <th>التقييمات المقدمة</th>
                        <th>الاشتراك والرصيد</th>
                        <th class="text-center">التواصل</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($students as $student)
                        <tr>
                            {{-- 1. Identity --}}
                            <td>
                                <div class="sp-student-cell">
                                    <img src="{{ $student->photo_url }}" alt="{{ $student->name }}" class="sp-avatar" loading="lazy">
                                    <div class="min-w-0">
                                        <div class="fw-bold text-dark text-truncate" style="max-width: 195px;">{{ $student->name }}</div>
                                        <div class="d-flex flex-wrap align-items-center gap-1 mt-1">
                                            <span class="sp-chip {{ $student->gender === 'male' ? 'sp-chip-male' : ($student->gender === 'female' ? 'sp-chip-female' : '') }}">
                                                {{ $student->gender_label }}
                                            </span>
                                            <span class="sp-chip {{ $student->region === 'egyptian' ? 'sp-chip-eg' : ($student->region === 'arab' ? 'sp-chip-arab' : 'sp-chip-other') }}">
                                                {{ $student->region_label }}
                                                @if($student->country_name && $student->country_name !== 'غير محدد')
                                                    ({{ $student->country_name }})
                                                @endif
                                            </span>
                                        </div>
                                        <div class="text-muted mt-1" style="font-size: 0.72rem;">
                                            انضم: {{ $student->joined_at }}
                                        </div>
                                    </div>
                                </div>
                            </td>

                            {{-- 2. Learning Hours (Clickable -> Activities Modal) --}}
                            <td>
                                <button type="button"
                                    class="sp-metric-trigger"
                                    data-drill="activities"
                                    data-tab="calls"
                                    data-url="{{ route('admin.students.performance.activities', $student->id) }}"
                                    title="عرض الجلسات وساعات التعلم">
                                    <span class="fw-bold" style="color:#0f766e;">
                                        <i class="fa-regular fa-clock ms-1"></i>{{ $student->learning_formatted }}
                                    </span>
                                    <div class="sp-progress">
                                        <div class="sp-progress-bar" style="width: {{ $student->learning_progress_pct }}%;"></div>
                                    </div>
                                    <span class="text-muted" style="font-size:0.71rem;">{{ number_format($student->learning_hours, 1) }} ساعة</span>
                                </button>
                            </td>

                            {{-- 3. Activity Breakdown (3 Clickable Pills) --}}
                            <td>
                                <div class="d-flex flex-wrap gap-1 mb-1">
                                    <button type="button" class="sp-pill-btn"
                                        data-drill="activities"
                                        data-tab="calls"
                                        data-url="{{ route('admin.students.performance.activities', $student->id) }}">
                                        <i class="fa-solid fa-phone" style="font-size:0.68rem;"></i>
                                        مكالمات: {{ $student->calls_count }}
                                    </button>
                                    <button type="button" class="sp-pill-btn"
                                        data-drill="activities"
                                        data-tab="bookings"
                                        data-url="{{ route('admin.students.performance.activities', $student->id) }}">
                                        <i class="fa-regular fa-calendar-check" style="font-size:0.68rem;"></i>
                                        حجوزات: {{ $student->bookings_count }}
                                    </button>
                                    <button type="button" class="sp-pill-btn"
                                        data-drill="activities"
                                        data-tab="maqra"
                                        data-url="{{ route('admin.students.performance.activities', $student->id) }}">
                                        <i class="fa-solid fa-book-quran" style="font-size:0.68rem;"></i>
                                        مقرأة: {{ $student->maqra_count }}
                                    </button>
                                </div>
                                <div class="text-muted" style="font-size: 0.72rem;">
                                    إجمالي الجلسات: <strong class="text-dark">{{ number_format($student->total_sessions) }}</strong>
                                </div>
                            </td>

                            {{-- 4. Distinct Teachers Learned With (Clickable) --}}
                            <td>
                                <button type="button"
                                    class="sp-metric-trigger"
                                    data-drill="teachers"
                                    data-url="{{ route('admin.students.performance.teachers', $student->id) }}"
                                    title="عرض المعلمين الذين تعلم معهم">
                                    <span class="fw-bold text-dark">{{ number_format($student->teachers_count) }} معلم</span>
                                    <span class="text-success" style="font-size:0.71rem;">عرض القائمة <i class="fa-solid fa-chevron-left"></i></span>
                                </button>
                            </td>

                            {{-- 5. Ratings Given (Clickable) --}}
                            <td>
                                <button type="button"
                                    class="sp-metric-trigger"
                                    data-drill="ratings"
                                    data-url="{{ route('admin.students.performance.ratings', $student->id) }}"
                                    title="عرض التقييمات التي قدمها الطالب">
                                    <span class="fw-bold" style="color:#d97706;">
                                        <i class="fa-solid fa-star ms-1"></i>{{ number_format($student->avg_rating_given, 1) }}
                                    </span>
                                    <span class="text-muted" style="font-size:0.72rem;">({{ number_format($student->ratings_given_count) }} تقييم)</span>
                                </button>
                            </td>

                            {{-- 6. Subscription & Remaining Minutes (Clickable) --}}
                            <td>
                                @if($student->balance_hidden)
                                    <span class="badge bg-secondary-subtle text-secondary rounded-pill">مخفي</span>
                                @else
                                    <button type="button"
                                        class="sp-metric-trigger"
                                        data-drill="subscriptions"
                                        data-url="{{ route('admin.students.performance.subscriptions', $student->id) }}"
                                        title="عرض الباقات والمدفوعات">
                                        <span class="badge {{ $student->has_active_subscription ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }} rounded-pill align-self-start">
                                            {{ $student->package_name }}
                                        </span>
                                        <span class="fw-bold text-dark small mt-1">{{ number_format((int) $student->remaining_minutes) }} دقيقة متبقية</span>
                                    </button>
                                @endif
                            </td>

                            {{-- 7. Direct Contact Actions --}}
                            <td class="text-center">
                                @if($student->phone)
                                    <div class="sp-contact-group">
                                        @if($student->whatsapp_url)
                                            <a href="{{ $student->whatsapp_url }}" target="_blank" rel="noopener noreferrer"
                                               class="sp-contact-btn wa" title="تواصل واتساب">
                                                <i class="fa-brands fa-whatsapp"></i>
                                            </a>
                                        @endif
                                        @if($student->tel_url)
                                            <a href="{{ $student->tel_url }}" class="sp-contact-btn call" title="اتصال هاتفي">
                                                <i class="fa-solid fa-phone"></i>
                                            </a>
                                        @endif
                                        <button type="button" class="sp-contact-btn copy"
                                                data-copy-phone="{{ $student->phone }}" title="نسخ رقم الهاتف">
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
                                لا يوجد طلاب مطابقون لمعايير البحث والتصفية الحالية.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($students->hasPages())
            <div class="p-3 border-top bg-light d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="small text-muted fw-semibold">
                    عرض {{ $students->firstItem() }} – {{ $students->lastItem() }} من أصل {{ number_format($students->total()) }} طالب
                </div>
                <div>{{ $students->links() }}</div>
            </div>
        @endif
    </div>
</div>

<div class="sp-toast" id="spCopyToast">تم نسخ رقم الهاتف بنجاح</div>
@endsection

@section('modals')
{{-- 1. Activities & Recordings Modal --}}
<div class="modal fade" id="spActivitiesModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content sp-modal-content">
            <div class="sp-modal-header">
                <h5 class="m-0 fw-bold" id="spActivitiesTitle">جلسات وتسجيلات الطالب</h5>
                <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="إغلاق"></button>
            </div>
            <div class="sp-modal-body" id="spActivitiesBody"></div>
        </div>
    </div>
</div>

{{-- 2. Ratings Given Modal --}}
<div class="modal fade" id="spRatingsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content sp-modal-content">
            <div class="sp-modal-header">
                <h5 class="m-0 fw-bold" id="spRatingsTitle">التقييمات المقدمة من الطالب</h5>
                <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="إغلاق"></button>
            </div>
            <div class="sp-modal-body" id="spRatingsBody"></div>
        </div>
    </div>
</div>

{{-- 3. Teachers Learned With Modal --}}
<div class="modal fade" id="spTeachersModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content sp-modal-content">
            <div class="sp-modal-header">
                <h5 class="m-0 fw-bold" id="spTeachersTitle">المعلمون الذين تعلم معهم الطالب</h5>
                <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="إغلاق"></button>
            </div>
            <div class="sp-modal-body" id="spTeachersBody"></div>
        </div>
    </div>
</div>

{{-- 4. Subscriptions & Payments Modal --}}
<div class="modal fade" id="spSubscriptionsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content sp-modal-content">
            <div class="sp-modal-header">
                <h5 class="m-0 fw-bold" id="spSubscriptionsTitle">الباقات والمدفوعات</h5>
                <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="إغلاق"></button>
            </div>
            <div class="sp-modal-body" id="spSubscriptionsBody"></div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const hub = document.getElementById('studentPerformanceHub');
    const filterForm = document.getElementById('spFilterForm');
    const periodInput = document.getElementById('spPeriodInput');
    const genderInput = document.getElementById('spGenderInput');
    const customDateWrap = document.getElementById('spCustomDateWrap');
    const toastEl = document.getElementById('spCopyToast');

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

    document.querySelectorAll('[data-gender-btn]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            genderInput.value = btn.getAttribute('data-gender-btn');
            filterForm.submit();
        });
    });

    let toastTimer = null;
    function showToast(msg) {
        if (!toastEl) return;
        toastEl.textContent = msg;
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

    // 1. Activities & Recordings Modal
    function renderActivitiesModal(body, data, initialTab) {
        let activeTab = initialTab || 'calls';
        const counts = data.counts || { calls: 0, bookings: 0, maqra: 0 };

        function draw() {
            body.replaceChildren();
            const tabBar = el('div', 'sp-tab-bar');
            [
                ['calls', 'المكالمات الخاصة (' + counts.calls + ')'],
                ['bookings', 'الحجوزات (' + counts.bookings + ')'],
                ['maqra', 'حضور المقرأة (' + counts.maqra + ')']
            ].forEach(function (pair) {
                const btn = el('button', 'sp-tab-btn' + (activeTab === pair[0] ? ' active' : ''), pair[1]);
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
                const card = el('div', 'sp-item-row');
                const head = el('div', 'd-flex flex-wrap justify-content-between align-items-center gap-2 mb-2');
                const label = activeTab === 'maqra'
                    ? (item.title + ' — ' + item.teacher_name)
                    : ('مع المعلم: ' + item.teacher_name);
                head.appendChild(el('span', 'fw-bold text-dark', '#' + item.id + ' — ' + label));
                head.appendChild(el('span', 'badge bg-success-subtle text-success rounded-pill', item.status_label));
                card.appendChild(head);

                card.appendChild(el('div', 'small text-muted mb-2', item.date + ' • المدة: ' + item.duration_minutes + ' دقيقة'));

                if (item.recording_url) {
                    const recWrap = el('div', 'd-flex flex-wrap align-items-center gap-2 pt-2 border-top');
                    const audio = document.createElement('audio');
                    audio.controls = true;
                    audio.preload = 'none';
                    audio.className = 'sp-audio-player';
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

    // 2. Ratings Given Modal
    function renderRatingsModal(body, data) {
        body.replaceChildren();
        const summaryRow = el('div', 'row g-3 mb-4 align-items-center');
        const leftCol = el('div', 'col-md-4 text-center p-3 rounded-4 border bg-light');
        leftCol.appendChild(el('div', 'fs-1 fw-bold text-warning', Number(data.average || 0).toFixed(1) + ' ★'));
        leftCol.appendChild(el('div', 'small fw-bold text-dark', (data.total || 0) + ' تقييم مقدم'));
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
            body.appendChild(el('div', 'text-center text-muted py-4 small fw-bold', 'لم يقدم الطالب تقييمات خلال هذه الفترة.'));
            return;
        }

        reviews.forEach(function (r) {
            const card = el('div', 'sp-item-row');
            const top = el('div', 'd-flex justify-content-between align-items-center gap-2 mb-1');
            top.appendChild(el('span', 'fw-bold text-dark', r.teacher_name));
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

    // 3. Teachers Learned With Modal
    function renderTeachersModal(body, data) {
        body.replaceChildren();
        const teachers = data.teachers || [];
        if (teachers.length === 0) {
            renderEmpty(body, 'لم يحضر الطالب جلسات مع أي معلم خلال هذه الفترة.');
            return;
        }

        teachers.forEach(function (t) {
            const card = el('div', 'sp-item-row d-flex flex-wrap justify-content-between align-items-center gap-2');
            const left = el('div', 'd-flex align-items-center gap-3');
            const img = document.createElement('img');
            img.src = t.photo_url;
            img.alt = t.name;
            img.className = 'sp-avatar';
            left.appendChild(img);

            const info = el('div', '');
            info.appendChild(el('div', 'fw-bold text-dark', t.name));
            info.appendChild(el('div', 'small text-muted', 'مكالمات: ' + t.calls_count + ' • حجوزات: ' + t.bookings_count + ' • مقرأة: ' + t.maqra_count));
            left.appendChild(info);
            card.appendChild(left);

            const right = el('div', 'd-flex align-items-center gap-2');
            right.appendChild(el('span', 'badge bg-success-subtle text-success rounded-pill', t.total_sessions + ' جلسة'));
            right.appendChild(el('span', 'badge bg-light text-dark border rounded-pill', t.total_minutes + ' دقيقة'));
            card.appendChild(right);
            body.appendChild(card);
        });
    }

    // 4. Subscriptions & Payments Modal
    function renderSubscriptionsModal(body, data) {
        body.replaceChildren();
        if (data.hidden || !data.summary) {
            renderEmpty(body, 'بيانات الاشتراكات والمدفوعات محجوبة وفق صلاحيات حسابك.');
            return;
        }

        const s = data.summary;
        const grid = el('div', 'row g-2 mb-4');
        [
            ['الدقائق المتبقية', s.remaining_minutes + ' دقيقة', 'text-success'],
            ['الباقات النشطة', s.active_packages_count + ' باقة', 'text-primary'],
            ['المدفوع في الفترة', Number(s.period_paid_amount).toFixed(2) + ' ج.م', 'text-dark'],
            ['الطلبات المدفوعة', s.total_orders_in_period + ' طلب', 'text-warning']
        ].forEach(function (cardDef) {
            const col = el('div', 'col-6 col-md-3');
            const box = el('div', 'p-3 rounded-4 border bg-light text-center');
            box.appendChild(el('div', 'small text-muted fw-bold mb-1', cardDef[0]));
            box.appendChild(el('div', 'fw-bold ' + cardDef[2], cardDef[1]));
            col.appendChild(box);
            grid.appendChild(col);
        });
        body.appendChild(grid);

        body.appendChild(el('h6', 'fw-bold text-dark mb-2', 'باقات الطالب'));
        const pkgs = data.packages || [];
        if (pkgs.length === 0) {
            body.appendChild(el('div', 'small text-muted mb-3', 'لا توجد باقات مسجلة لهذا الطالب.'));
        } else {
            pkgs.forEach(function (p) {
                const card = el('div', 'sp-item-row d-flex flex-wrap justify-content-between align-items-center gap-2');
                const left = el('div', '');
                left.appendChild(el('div', 'fw-bold text-dark small', p.name));
                left.appendChild(el('div', 'text-muted', 'ينتهي: ' + p.expires_at)).style.fontSize = '0.73rem';
                card.appendChild(left);

                const right = el('div', 'd-flex align-items-center gap-2');
                right.appendChild(el('span', 'badge ' + (p.status === 'active' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary') + ' rounded-pill', p.status_label));
                right.appendChild(el('span', 'fw-bold small text-dark', p.remaining_minutes + ' د'));
                card.appendChild(right);
                body.appendChild(card);
            });
        }

        body.appendChild(el('h6', 'fw-bold text-dark mt-3 mb-2', 'سجل المدفوعات في الفترة'));
        const orders = data.orders || [];
        if (orders.length === 0) {
            body.appendChild(el('div', 'small text-muted', 'لا توجد مدفوعات خلال هذه الفترة.'));
        } else {
            orders.forEach(function (o) {
                const card = el('div', 'sp-item-row d-flex flex-wrap justify-content-between align-items-center gap-2');
                const left = el('div', '');
                left.appendChild(el('div', 'fw-bold text-dark small', '#' + o.id + ' — ' + o.package_name));
                left.appendChild(el('div', 'text-muted', o.date)).style.fontSize = '0.73rem';
                card.appendChild(left);

                const right = el('div', 'd-flex align-items-center gap-2');
                right.appendChild(el('span', 'badge ' + (o.status === 'paid' ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis') + ' rounded-pill', o.status_label));
                right.appendChild(el('span', 'fw-bold small text-dark', Number(o.amount).toFixed(2) + ' ' + o.currency));
                card.appendChild(right);
                body.appendChild(card);
            });
        }
    }

    const modalMap = {
        'activities': { id: 'spActivitiesModal', titleId: 'spActivitiesTitle', bodyId: 'spActivitiesBody', label: 'جلسات وتسجيلات' },
        'ratings': { id: 'spRatingsModal', titleId: 'spRatingsTitle', bodyId: 'spRatingsBody', label: 'تقييمات مقدمة من' },
        'teachers': { id: 'spTeachersModal', titleId: 'spTeachersTitle', bodyId: 'spTeachersBody', label: 'معلمو' },
        'subscriptions': { id: 'spSubscriptionsModal', titleId: 'spSubscriptionsTitle', bodyId: 'spSubscriptionsBody', label: 'باقات ومدفوعات' }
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
                    if (titleEl && data.student && data.student.name) {
                        titleEl.textContent = cfg.label + ' — ' + data.student.name;
                    }
                    if (kind === 'activities') renderActivitiesModal(bodyEl, data, initialTab);
                    else if (kind === 'ratings') renderRatingsModal(bodyEl, data);
                    else if (kind === 'teachers') renderTeachersModal(bodyEl, data);
                    else if (kind === 'subscriptions') renderSubscriptionsModal(bodyEl, data);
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

