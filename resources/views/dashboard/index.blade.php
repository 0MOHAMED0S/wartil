@extends('dashboard.layouts.master')

@section('styles')
<style>
    :root {
        --brand-primary: #0d9488;
        --brand-secondary: #1a4d2e;
        --brand-soft: #f0fdfa;
        --bg-color: #f3f4f6;
        --card-bg: #ffffff;
        --border-subtle: #e5e7eb;
        --text-muted-custom: #64748b;
    }

    .dashboard-container {
        padding: 24px;
        background-color: var(--bg-color);
        min-height: calc(100vh - 70px);
    }

    /* --- Executive Header Banner --- */
    .exec-header {
        background: linear-gradient(135deg, #1a4d2e 0%, #0d9488 65%, #14b8a6 100%);
        border-radius: 22px;
        padding: 24px 28px;
        color: #ffffff;
        margin-bottom: 28px;
        box-shadow: 0 12px 28px -8px rgba(13, 148, 136, 0.35);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 18px;
        position: relative;
        overflow: hidden;
    }

    .exec-header::after {
        content: '';
        position: absolute;
        left: -40px;
        top: -40px;
        width: 180px;
        height: 180px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.08);
        pointer-events: none;
    }

    .exec-greeting h2 {
        font-size: 1.45rem;
        font-weight: 800;
        margin: 0 0 6px 0;
    }

    .exec-date {
        font-size: 0.9rem;
        color: rgba(255, 255, 255, 0.85);
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .exec-pills {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 12px;
        position: relative;
        z-index: 1;
    }

    .exec-pill {
        background: rgba(255, 255, 255, 0.16);
        backdrop-filter: blur(8px);
        border: 1px solid rgba(255, 255, 255, 0.22);
        border-radius: 14px;
        padding: 10px 16px;
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 0.88rem;
        font-weight: 700;
        color: #ffffff;
        text-decoration: none;
        transition: background 0.2s ease, transform 0.2s ease;
    }

    .exec-pill:hover {
        background: rgba(255, 255, 255, 0.24);
        color: #ffffff;
        transform: translateY(-2px);
    }

    .exec-pill .pill-num {
        font-family: 'Cairo', sans-serif;
        font-weight: 800;
        font-size: 1rem;
    }

    .pulse-dot {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        background: #4ade80;
        box-shadow: 0 0 0 0 rgba(74, 222, 128, 0.75);
        animation: livePulse 1.8s infinite;
        display: inline-block;
        flex-shrink: 0;
    }

    .pulse-dot-danger {
        background: #f87171;
        box-shadow: 0 0 0 0 rgba(248, 113, 113, 0.75);
    }

    @keyframes livePulse {
        0% { box-shadow: 0 0 0 0 rgba(74, 222, 128, 0.7); }
        70% { box-shadow: 0 0 0 9px rgba(74, 222, 128, 0); }
        100% { box-shadow: 0 0 0 0 rgba(74, 222, 128, 0); }
    }

    /* --- Section Titles --- */
    .section-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 18px;
        gap: 12px;
    }

    .section-title {
        font-weight: 800;
        color: #1e293b;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 1.15rem;
    }

    .section-title i {
        color: var(--brand-primary);
        background: #ccfbf1;
        padding: 9px;
        border-radius: 11px;
        font-size: 0.95rem;
    }

    .section-hint {
        font-size: 0.82rem;
        color: var(--text-muted-custom);
        font-weight: 600;
    }

    /* --- KPI Grid --- */
    .kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(265px, 1fr));
        gap: 20px;
        margin-bottom: 32px;
    }

    .kpi-grid-hero {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 20px;
        margin-bottom: 20px;
    }

    .stat-card-link {
        text-decoration: none;
        color: inherit;
        display: block;
    }

    .stat-card {
        background: var(--card-bg);
        border-radius: 18px;
        padding: 22px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 14px;
        box-shadow: 0 6px 16px -4px rgba(15, 23, 42, 0.05);
        transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
        border: 1px solid #edf2f7;
        position: relative;
        overflow: hidden;
        height: 100%;
    }

    .stat-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 16px 28px -8px rgba(15, 23, 42, 0.1);
        border-color: rgba(13, 148, 136, 0.28);
    }

    .stat-top {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 14px;
    }

    .stat-info {
        position: relative;
        z-index: 1;
        min-width: 0;
    }

    .stat-title {
        color: var(--text-muted-custom);
        font-size: 0.9rem;
        font-weight: 700;
        margin-bottom: 8px;
    }

    .stat-value {
        color: #0f172a;
        font-size: 1.65rem;
        font-weight: 800;
        line-height: 1.2;
        display: inline-flex;
        align-items: baseline;
        gap: 5px;
    }

    .stat-currency {
        font-size: 0.85rem;
        font-weight: 700;
        color: var(--text-muted-custom);
    }

    .stat-meta {
        font-size: 0.78rem;
        color: var(--text-muted-custom);
        font-weight: 600;
        border-top: 1px dashed #e2e8f0;
        padding-top: 10px;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
    }

    .stat-icon {
        width: 52px;
        height: 52px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.35rem;
        flex-shrink: 0;
    }

    .icon-blue { background: #eff6ff; color: #2563eb; }
    .icon-green { background: #f0fdf4; color: #16a34a; }
    .icon-teal { background: #f0fdfa; color: #0d9488; }
    .icon-orange { background: #fff7ed; color: #d97706; }
    .icon-purple { background: #faf5ff; color: #7c3aed; }
    .icon-red { background: #fef2f2; color: #dc2626; }
    .icon-slate { background: #f1f5f9; color: #334155; }

    /* --- Hero Revenue Card --- */
    .card-highlight {
        background: linear-gradient(135deg, var(--brand-secondary) 0%, var(--brand-primary) 100%);
        color: #ffffff;
        border: none;
    }

    .card-highlight .stat-title,
    .card-highlight .stat-value,
    .card-highlight .stat-currency {
        color: #ffffff;
    }

    .card-highlight .stat-title {
        color: rgba(255, 255, 255, 0.85);
    }

    .card-highlight .stat-icon {
        background: rgba(255, 255, 255, 0.18);
        color: #ffffff;
    }

    .card-highlight .stat-meta {
        border-top-color: rgba(255, 255, 255, 0.22);
        color: rgba(255, 255, 255, 0.92);
    }

    .hero-sub-badge {
        background: rgba(255, 255, 255, 0.16);
        border-radius: 8px;
        padding: 4px 10px;
        font-size: 0.78rem;
        font-weight: 700;
    }

    /* --- Panels (Charts & Actionable Feeds) --- */
    .panel-card {
        background: #ffffff;
        border-radius: 18px;
        border: 1px solid #edf2f7;
        box-shadow: 0 6px 16px -4px rgba(15, 23, 42, 0.05);
        padding: 22px;
        height: 100%;
    }

    .panel-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 16px;
        gap: 10px;
        border-bottom: 1px solid #f1f5f9;
        padding-bottom: 12px;
    }

    .panel-title {
        font-size: 1rem;
        font-weight: 800;
        color: #1e293b;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .panel-title i {
        color: var(--brand-primary);
    }

    .chart-wrapper {
        position: relative;
        height: 270px;
        width: 100%;
    }

    .feed-table {
        margin-bottom: 0;
        font-size: 0.86rem;
    }

    .feed-table thead th {
        color: var(--text-muted-custom);
        font-weight: 700;
        font-size: 0.78rem;
        border-bottom: 1px solid #e2e8f0;
        background: #f8fafc;
        white-space: nowrap;
    }

    .feed-table tbody td {
        vertical-align: middle;
        border-color: #f1f5f9;
        padding-top: 10px;
        padding-bottom: 10px;
    }

    .empty-feed {
        text-align: center;
        padding: 32px 12px;
        color: #94a3b8;
        font-size: 0.88rem;
        font-weight: 600;
    }

    .empty-feed i {
        font-size: 1.75rem;
        margin-bottom: 8px;
        display: block;
        opacity: 0.55;
    }

    /* --- Interactive Online Teachers Card & Calm RTL Modal --- */
    .online-teachers-trigger {
        cursor: pointer;
    }

    .online-teachers-trigger:focus-visible {
        outline: 2px solid var(--brand-primary);
        outline-offset: 2px;
    }

    .online-teachers-card-cta {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.76rem;
        font-weight: 700;
        color: #0f766e;
        background: #f0fdfa;
        border: 1px solid #ccfbf1;
        padding: 4px 10px;
        border-radius: 999px;
        transition: background 0.18s ease, color 0.18s ease, border-color 0.18s ease;
    }

    .stat-card.online-teachers-trigger:hover .online-teachers-card-cta {
        background: #0d9488;
        color: #ffffff;
        border-color: #0d9488;
    }

    .ot-modal-content {
        border: 1px solid #e2e8f0;
        border-radius: 20px;
        box-shadow: 0 24px 48px -16px rgba(15, 23, 42, 0.16);
        overflow: hidden;
        background: #ffffff;
    }

    .ot-modal-header {
        padding: 20px 22px 16px;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        background: #ffffff;
    }

    .ot-title-wrap {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
    }

    .ot-live-indicator {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        background: #22c55e;
        box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.55);
        animation: livePulse 2s infinite;
        flex-shrink: 0;
    }

    .ot-modal-title {
        font-size: 1.05rem;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
    }

    .ot-header-actions {
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .ot-icon-btn {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        color: #64748b;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: background 0.15s ease, color 0.15s ease, border-color 0.15s ease;
    }

    .ot-icon-btn:hover {
        background: #f8fafc;
        color: #0f766e;
        border-color: #cbd5e1;
    }

    .ot-icon-btn.is-spinning i {
        animation: otSpin 0.8s linear infinite;
    }

    @keyframes otSpin {
        to { transform: rotate(360deg); }
    }

    .ot-controls-bar {
        padding: 14px 22px;
        background: #fbfcfd;
        border-bottom: 1px solid #f1f5f9;
    }

    .ot-segmented {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 6px;
        background: #f1f5f9;
        padding: 4px;
        border-radius: 14px;
    }

    .ot-seg-btn {
        border: none;
        background: transparent;
        border-radius: 10px;
        padding: 8px 10px;
        font-size: 0.84rem;
        font-weight: 700;
        color: #475569;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        cursor: pointer;
        transition: background 0.18s ease, color 0.18s ease, box-shadow 0.18s ease;
    }

    .ot-seg-btn:hover {
        color: #0f172a;
    }

    .ot-seg-btn.active {
        background: #ffffff;
        color: #0f766e;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.06);
    }

    .ot-seg-count {
        font-size: 0.74rem;
        font-weight: 800;
        padding: 2px 8px;
        border-radius: 999px;
        background: rgba(100, 116, 139, 0.12);
        color: #475569;
        line-height: 1.3;
    }

    .ot-seg-btn.active .ot-seg-count {
        background: #f0fdfa;
        color: #0f766e;
    }

    .ot-list-body {
        max-height: 420px;
        overflow-y: auto;
        padding: 8px 14px;
        background: #ffffff;
    }

    .ot-teacher-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 12px 10px;
        border-radius: 14px;
        border-bottom: 1px solid #f1f5f9;
        transition: background 0.15s ease;
    }

    .ot-teacher-row:last-child {
        border-bottom: none;
    }

    .ot-teacher-row:hover {
        background: #f8fafc;
    }

    .ot-teacher-main {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
        flex: 1;
    }

    .ot-avatar-wrap {
        position: relative;
        width: 44px;
        height: 44px;
        flex-shrink: 0;
    }

    .ot-avatar-img {
        width: 44px;
        height: 44px;
        border-radius: 50%;
        object-fit: cover;
        border: 1.5px solid #e2e8f0;
        background: #f8fafc;
    }

    .ot-avatar-initials {
        width: 44px;
        height: 44px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 0.9rem;
        color: #ffffff;
        background: linear-gradient(135deg, #1a4d2e, #0d9488);
    }

    .ot-online-dot {
        position: absolute;
        bottom: 1px;
        left: 1px;
        width: 11px;
        height: 11px;
        border-radius: 50%;
        background: #22c55e;
        border: 2px solid #ffffff;
    }

    .ot-teacher-info {
        min-width: 0;
        flex: 1;
    }

    .ot-teacher-name {
        font-size: 0.92rem;
        font-weight: 800;
        color: #0f172a;
        text-decoration: none;
        display: block;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    a.ot-teacher-name:hover {
        color: #0d9488;
    }

    .ot-teacher-sub {
        font-size: 0.77rem;
        color: #64748b;
        font-weight: 600;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        margin-top: 2px;
    }

    .ot-gender-pill {
        font-size: 0.74rem;
        font-weight: 700;
        padding: 4px 11px;
        border-radius: 999px;
        white-space: nowrap;
        flex-shrink: 0;
    }

    .ot-gender-male {
        background: #eff6ff;
        color: #1d4ed8;
        border: 1px solid #dbeafe;
    }

    .ot-gender-female {
        background: #fdf2f8;
        color: #be185d;
        border: 1px solid #fce7f3;
    }

    .ot-gender-unknown {
        background: #f1f5f9;
        color: #475569;
        border: 1px solid #e2e8f0;
    }

    .ot-state-box {
        text-align: center;
        padding: 40px 20px;
        color: #64748b;
    }

    .ot-state-icon {
        width: 52px;
        height: 52px;
        margin: 0 auto 12px;
        border-radius: 16px;
        background: #f1f5f9;
        color: #94a3b8;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.3rem;
    }

    .ot-skeleton-row {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 10px;
    }

    .ot-skel {
        background: linear-gradient(90deg, #f1f5f9 25%, #e2e8f0 50%, #f1f5f9 75%);
        background-size: 200% 100%;
        animation: otShimmer 1.3s infinite;
        border-radius: 8px;
    }

    .ot-skel-circle {
        width: 44px;
        height: 44px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    @keyframes otShimmer {
        0% { background-position: 200% 0; }
        100% { background-position: -200% 0; }
    }

    .ot-modal-footer {
        padding: 12px 22px;
        border-top: 1px solid #f1f5f9;
        background: #fbfcfd;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        font-size: 0.78rem;
        color: #64748b;
    }

    @media (max-width: 768px) {
        .dashboard-container {
            padding: 14px;
        }

        .exec-header {
            padding: 18px;
        }

        .stat-value {
            font-size: 1.4rem;
        }
    }
</style>
@endsection

@section('title')
    <h4 class="m-0 fw-bold">نظرة عامة تنفيذية</h4>
@endsection

@section('content')
<div class="dashboard-container">

    {{-- 1. Executive Welcome & Live Status Header --}}
    <div class="exec-header">
        <div class="exec-greeting">
            <h2>مرحباً، {{ Auth::user()->name ?? 'المدير العام' }}</h2>
            <div class="exec-date">
                <i class="fa-regular fa-calendar"></i>
                <span>{{ now()->format('Y-m-d') }} &bull; ملخص الأداء المالي والعمليات الحية لمنصة ورتل</span>
            </div>
        </div>

        <div class="exec-pills">
            <div class="exec-pill online-teachers-trigger"
                 role="button"
                 tabindex="0"
                 data-online-teachers-trigger
                 aria-label="عرض قائمة المعلمين المتصلين الآن">
                <span class="pulse-dot"></span>
                <span>معلمون متصلون:</span>
                <span class="pill-num">
                    <span id="headerOnlineTeachersCount">{{ number_format($stats['online_teachers']) }}</span> / {{ number_format($stats['total_teachers']) }}
                </span>
            </div>

            <div class="exec-pill">
                <span class="pulse-dot {{ $stats['live_calls'] > 0 ? 'pulse-dot-danger' : '' }}"></span>
                <span>جلسات جارية:</span>
                <span class="pill-num">{{ number_format($stats['live_calls']) }}</span>
            </div>

            <div class="exec-pill">
                <i class="fa-solid fa-coins"></i>
                <span>إيراد اليوم:</span>
                <span class="pill-num">{{ number_format($stats['today_revenue'], 2) }} ج.م</span>
            </div>
        </div>
    </div>

    {{-- 2. Primary Financial Overview & Reconciliation --}}
    <div class="section-header">
        <h3 class="section-title"><i class="fa-solid fa-scale-balanced"></i> الأداء المالي والمطابقة المحاسبية</h3>
        <span class="section-hint">جميع القيم بالجنيه المصري (ج.م) دون ازدواجية في الإيرادات</span>
    </div>

    {{-- Top Row: Core 4 Financial Position KPIs --}}
    <div class="kpi-grid-hero">
        {{-- Gross Revenue Hero --}}
        <div class="stat-card card-highlight">
            <div class="stat-top">
                <div class="stat-info">
                    <div class="stat-title">إجمالي الإيرادات المحصّلة</div>
                    <div class="stat-value">
                        <span>{{ number_format($stats['total_revenue'], 2) }}</span>
                        <span class="stat-currency">ج.م</span>
                    </div>
                </div>
                <div class="stat-icon">
                    <i class="fa-solid fa-sack-dollar"></i>
                </div>
            </div>
            <div class="stat-meta">
                <span class="hero-sub-badge">الشهر: {{ number_format($stats['monthly_revenue'], 2) }} ج.م</span>
                <span class="hero-sub-badge">اليوم: {{ number_format($stats['today_revenue'], 2) }} ج.م</span>
            </div>
        </div>

        {{-- Net Platform Profit --}}
        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-info">
                    <div class="stat-title">صافي أرباح المنصة</div>
                    <div class="stat-value {{ $stats['net_platform_revenue'] < 0 ? 'text-danger' : 'text-success' }}">
                        <span>{{ number_format($stats['net_platform_revenue'], 2) }}</span>
                        <span class="stat-currency">ج.م</span>
                    </div>
                </div>
                <div class="stat-icon {{ $stats['net_platform_revenue'] < 0 ? 'icon-red' : 'icon-green' }}">
                    <i class="fa-solid fa-chart-line"></i>
                </div>
            </div>
            <div class="stat-meta">
                <span>الإيرادات − إجمالي مستحقات المعلمين</span>
                <span class="fw-bold text-dark">{{ number_format($stats['total_teacher_earnings'], 2) }} ج.م</span>
            </div>
        </div>

        {{-- Available Cash Balance --}}
        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-info">
                    <div class="stat-title">السيولة المتاحة حالياً</div>
                    <div class="stat-value">
                        <span>{{ number_format($stats['net_cash_balance'], 2) }}</span>
                        <span class="stat-currency">ج.م</span>
                    </div>
                </div>
                <div class="stat-icon icon-teal">
                    <i class="fa-solid fa-vault"></i>
                </div>
            </div>
            <div class="stat-meta">
                <span>الإيرادات − السحوبات المدفوعة</span>
                <span class="text-muted">قبل سداد التزامات المعلمين</span>
            </div>
        </div>

        {{-- Total Teacher Liabilities Remaining --}}
        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-info">
                    <div class="stat-title">مستحقات المعلمين (رصيد + معلق)</div>
                    <div class="stat-value text-warning">
                        <span>{{ number_format($stats['total_teacher_liabilities'], 2) }}</span>
                        <span class="stat-currency">ج.م</span>
                    </div>
                </div>
                <div class="stat-icon icon-orange">
                    <i class="fa-solid fa-hand-holding-dollar"></i>
                </div>
            </div>
            <div class="stat-meta">
                <span>في المحافظ: {{ number_format($stats['teachers_current_balance'], 2) }} ج.م</span>
                <span>|</span>
                <span>سحب معلق: {{ number_format($stats['pending_withdrawals_amount'], 2) }} ج.م</span>
            </div>
        </div>
    </div>

    {{-- Second Financial Row: Payouts, Pending Withdrawals, Orders, Gift Cards --}}
    <div class="kpi-grid">
        {{-- Approved / Paid Withdrawals --}}
        @if(Route::has('admin.withdrawals.index'))
            <a href="{{ route('admin.withdrawals.index') }}" class="stat-card-link">
        @endif
        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-info">
                    <div class="stat-title">السحوبات المدفوعة للمعلمين</div>
                    <div class="stat-value">
                        <span>{{ number_format($stats['approved_withdrawals_amount'], 2) }}</span>
                        <span class="stat-currency">ج.م</span>
                    </div>
                </div>
                <div class="stat-icon icon-slate">
                    <i class="fa-solid fa-money-check-dollar"></i>
                </div>
            </div>
            <div class="stat-meta">
                <span>عدد العمليات المعتمدة</span>
                <span class="badge bg-success-subtle text-success rounded-pill">{{ number_format($stats['approved_withdrawals_count']) }} عملية</span>
            </div>
        </div>
        @if(Route::has('admin.withdrawals.index'))
            </a>
        @endif

        {{-- Pending Withdrawals --}}
        @if(Route::has('admin.withdrawals.index'))
            <a href="{{ route('admin.withdrawals.index') }}" class="stat-card-link">
        @endif
        <div class="stat-card {{ $stats['pending_withdrawals'] > 0 ? 'border-warning border-opacity-50' : '' }}">
            <div class="stat-top">
                <div class="stat-info">
                    <div class="stat-title">طلبات السحب المعلقة</div>
                    <div class="stat-value">
                        <span>{{ number_format($stats['pending_withdrawals']) }}</span>
                        <span class="stat-currency">طلب</span>
                    </div>
                </div>
                <div class="stat-icon icon-orange">
                    <i class="fa-solid fa-money-bill-transfer"></i>
                </div>
            </div>
            <div class="stat-meta">
                <span>إجمالي المبلغ المعلق</span>
                <span class="fw-bold text-warning">{{ number_format($stats['pending_withdrawals_amount'], 2) }} ج.م</span>
            </div>
        </div>
        @if(Route::has('admin.withdrawals.index'))
            </a>
        @endif

        {{-- Paid Orders --}}
        @if(Route::has('admin.subscriptions'))
            <a href="{{ route('admin.subscriptions') }}" class="stat-card-link">
        @endif
        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-info">
                    <div class="stat-title">الباقات المباعة (مدفوعة)</div>
                    <div class="stat-value">
                        <span>{{ number_format($stats['total_orders']) }}</span>
                        <span class="stat-currency">طلب</span>
                    </div>
                </div>
                <div class="stat-icon icon-teal">
                    <i class="fa-solid fa-cart-shopping"></i>
                </div>
            </div>
            <div class="stat-meta">
                <span>إيراد الطلبات المدفوعة</span>
                <span class="fw-bold text-dark">{{ number_format($stats['orders_revenue'], 2) }} ج.م</span>
            </div>
        </div>
        @if(Route::has('admin.subscriptions'))
            </a>
        @endif

        {{-- Paid Gift Cards --}}
        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-info">
                    <div class="stat-title">بطاقات الهدايا المدفوعة</div>
                    <div class="stat-value">
                        <span>{{ number_format($stats['total_gifts']) }}</span>
                        <span class="stat-currency">بطاقة</span>
                    </div>
                </div>
                <div class="stat-icon icon-purple">
                    <i class="fa-solid fa-gift"></i>
                </div>
            </div>
            <div class="stat-meta">
                <span>قيمة بطاقات الهدايا</span>
                <span class="fw-bold text-dark">{{ number_format($stats['gifts_revenue'], 2) }} ج.م</span>
            </div>
        </div>
    </div>

    {{-- 3. Interactive Charts Row (Last 7 Days) --}}
    <div class="section-header">
        <h3 class="section-title"><i class="fa-solid fa-chart-area"></i> التحليلات اليومية (آخر 7 أيام)</h3>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-12 col-lg-7">
            <div class="panel-card">
                <div class="panel-header">
                    <h5 class="panel-title">
                        <i class="fa-solid fa-coins"></i> الإيرادات اليومية (آخر 7 أيام)
                    </h5>
                    <span class="badge bg-success-subtle text-success rounded-pill px-3 py-2">ج.م</span>
                </div>
                <div class="chart-wrapper">
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-5">
            <div class="panel-card">
                <div class="panel-header">
                    <h5 class="panel-title">
                        <i class="fa-solid fa-headset"></i> نشاط الجلسات (آخر 7 أيام)
                    </h5>
                    <span class="badge bg-info-subtle text-primary rounded-pill px-3 py-2">فوري ومجدول</span>
                </div>
                <div class="chart-wrapper">
                    <canvas id="sessionsChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    {{-- 4. Live Operations & Platform Users Grid --}}
    <div class="section-header">
        <h3 class="section-title"><i class="fa-solid fa-tower-broadcast"></i> العمليات الحية والمستخدمون</h3>
    </div>

    <div class="kpi-grid">
        {{-- Live Sessions Now --}}
        @if(Route::has('calls.index'))
            <a href="{{ route('calls.index') }}" class="stat-card-link">
        @endif
        <div class="stat-card {{ $stats['live_calls'] > 0 ? 'border-danger border-opacity-25' : '' }}">
            <div class="stat-top">
                <div class="stat-info">
                    <div class="stat-title">جلسات جارية الآن</div>
                    <div class="stat-value text-danger">{{ number_format($stats['live_calls']) }}</div>
                </div>
                <div class="stat-icon icon-red">
                    <i class="fa-solid fa-phone-volume {{ $stats['live_calls'] > 0 ? 'fa-beat' : '' }}"></i>
                </div>
            </div>
            <div class="stat-meta">
                <span>فوري: {{ number_format($stats['live_instant_calls']) }}</span>
                <span>|</span>
                <span>مجدول: {{ number_format($stats['live_booked_sessions']) }}</span>
            </div>
        </div>
        @if(Route::has('calls.index'))
            </a>
        @endif

        {{-- Online Teachers (Interactive — Opens Live Breakdown Modal) --}}
        <div class="stat-card online-teachers-trigger"
             id="onlineTeachersCardTrigger"
             role="button"
             tabindex="0"
             data-online-teachers-trigger
             data-endpoint="{{ route('admin.dashboard.online-teachers') }}"
             aria-label="عرض المعلمين المتصلين الآن">
            <div class="stat-top">
                <div class="stat-info">
                    <div class="stat-title">المعلمون المتصلون</div>
                    <div class="stat-value">
                        <span class="text-success" id="kpiOnlineTeachersCount">{{ number_format($stats['online_teachers']) }}</span>
                        <span class="stat-currency">/ {{ number_format($stats['total_teachers']) }}</span>
                    </div>
                </div>
                <div class="stat-icon icon-teal">
                    <i class="fa-solid fa-chalkboard-user"></i>
                </div>
            </div>
            <div class="stat-meta">
                <span>إجمالي المعلمين المعتمدين</span>
                <span class="online-teachers-card-cta">
                    <span>عرض المتصلين</span>
                    <i class="fa-solid fa-chevron-left" style="font-size: 0.68rem;"></i>
                </span>
            </div>
        </div>

        {{-- Upcoming Scheduled Bookings --}}
        @if(Route::has('admin.bookings.index'))
            <a href="{{ route('admin.bookings.index') }}" class="stat-card-link">
        @endif
        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-info">
                    <div class="stat-title">المواعيد المجدولة (القادمة)</div>
                    <div class="stat-value">{{ number_format($stats['scheduled_bookings']) }}</div>
                </div>
                <div class="stat-icon icon-green">
                    <i class="fa-regular fa-calendar-check"></i>
                </div>
            </div>
            <div class="stat-meta">
                <span>الحصص المجدولة المكتملة</span>
                <span class="fw-bold text-dark">{{ number_format($stats['completed_bookings']) }}</span>
            </div>
        </div>
        @if(Route::has('admin.bookings.index'))
            </a>
        @endif

        {{-- Total Instant Calls --}}
        @if(Route::has('calls.index'))
            <a href="{{ route('calls.index') }}" class="stat-card-link">
        @endif
        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-info">
                    <div class="stat-title">إجمالي المكالمات الفورية</div>
                    <div class="stat-value">{{ number_format($stats['total_calls']) }}</div>
                </div>
                <div class="stat-icon icon-blue">
                    <i class="fa-solid fa-phone"></i>
                </div>
            </div>
            <div class="stat-meta">
                <span>أرباح الجلسات المسجلة</span>
                <span class="fw-bold text-dark">{{ number_format($stats['session_recorded_teacher_earnings'], 2) }} ج.م</span>
            </div>
        </div>
        @if(Route::has('calls.index'))
            </a>
        @endif

        {{-- Total Students --}}
        @if(Route::has('admin.students'))
            <a href="{{ route('admin.students') }}" class="stat-card-link">
        @endif
        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-info">
                    <div class="stat-title">إجمالي الطلاب</div>
                    <div class="stat-value">{{ number_format($stats['total_students']) }}</div>
                </div>
                <div class="stat-icon icon-blue">
                    <i class="fa-solid fa-user-graduate"></i>
                </div>
            </div>
            <div class="stat-meta">
                <span>إدارة حسابات الطلاب والتابعين</span>
                <i class="fa-solid fa-arrow-left text-muted"></i>
            </div>
        </div>
        @if(Route::has('admin.students'))
            </a>
        @endif

        {{-- Pending Teacher Applications --}}
        @if(Route::has('teachers.index'))
            <a href="{{ route('teachers.index') }}" class="stat-card-link">
        @endif
        <div class="stat-card {{ $stats['pending_applications'] > 0 ? 'border-warning border-opacity-50' : '' }}">
            <div class="stat-top">
                <div class="stat-info">
                    <div class="stat-title">طلبات التوظيف المعلقة</div>
                    <div class="stat-value">{{ number_format($stats['pending_applications']) }}</div>
                </div>
                <div class="stat-icon icon-orange">
                    <i class="fa-solid fa-file-signature"></i>
                </div>
            </div>
            <div class="stat-meta">
                <span>بانتظار مراجعة واعتماد الإدارة</span>
                <i class="fa-solid fa-arrow-left text-muted"></i>
            </div>
        </div>
        @if(Route::has('teachers.index'))
            </a>
        @endif

        {{-- Active Packages --}}
        @if(Route::has('packages.index'))
            <a href="{{ route('packages.index') }}" class="stat-card-link">
        @endif
        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-info">
                    <div class="stat-title">الباقات المعروضة للبيع</div>
                    <div class="stat-value">{{ number_format($stats['active_packages']) }}</div>
                </div>
                <div class="stat-icon icon-purple">
                    <i class="fa-solid fa-box-open"></i>
                </div>
            </div>
            <div class="stat-meta">
                <span>الباقات النشطة في المتجر</span>
                <i class="fa-solid fa-arrow-left text-muted"></i>
            </div>
        </div>
        @if(Route::has('packages.index'))
            </a>
        @endif
    </div>

    {{-- 5. Actionable Quick Lists Row --}}
    <div class="section-header">
        <h3 class="section-title"><i class="fa-solid fa-bolt"></i> أحدث العمليات والطلبات التي تحتاج مراجعة</h3>
    </div>

    <div class="row g-4">
        {{-- Recent Pending Withdrawals --}}
        <div class="col-12 col-xl-4">
            <div class="panel-card">
                <div class="panel-header">
                    <h5 class="panel-title">
                        <i class="fa-solid fa-money-bill-transfer"></i> أحدث طلبات السحب المعلقة
                    </h5>
                    @if(Route::has('admin.withdrawals.index'))
                        <a href="{{ route('admin.withdrawals.index') }}" class="btn btn-sm btn-outline-success rounded-pill px-3">
                            مراجعة الكل
                        </a>
                    @endif
                </div>

                @if($recent_pending_withdrawals->isEmpty())
                    <div class="empty-feed">
                        <i class="fa-regular fa-circle-check"></i>
                        لا توجد طلبات سحب معلقة حالياً
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table feed-table align-middle">
                            <thead>
                                <tr>
                                    <th>المعلم</th>
                                    <th>المبلغ</th>
                                    <th>الحساب / التاريخ</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($recent_pending_withdrawals as $withdrawal)
                                    <tr>
                                        <td class="fw-bold text-dark">
                                            {{ optional(optional($withdrawal->teacher)->user)->name ?? 'معلم #' . $withdrawal->teacher_id }}
                                        </td>
                                        <td>
                                            <span class="badge bg-warning-subtle text-warning-emphasis fw-bold">
                                                {{ number_format((float) $withdrawal->amount, 2) }} ج.م
                                            </span>
                                        </td>
                                        <td>
                                            <div class="small text-dark">{{ $withdrawal->account_number ?: '—' }}</div>
                                            <div class="text-muted" style="font-size: 0.72rem;">
                                                {{ optional($withdrawal->created_at)->format('Y-m-d H:i') }}
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        {{-- Recent Pending Teacher Applications --}}
        <div class="col-12 col-xl-4">
            <div class="panel-card">
                <div class="panel-header">
                    <h5 class="panel-title">
                        <i class="fa-solid fa-user-plus"></i> أحدث طلبات توظيف المعلمين
                    </h5>
                    @if(Route::has('teachers.index'))
                        <a href="{{ route('teachers.index') }}" class="btn btn-sm btn-outline-success rounded-pill px-3">
                            مراجعة الكل
                        </a>
                    @endif
                </div>

                @if($recent_pending_applications->isEmpty())
                    <div class="empty-feed">
                        <i class="fa-regular fa-folder-open"></i>
                        لا توجد طلبات توظيف معلقة حالياً
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table feed-table align-middle">
                            <thead>
                                <tr>
                                    <th>المتقدم</th>
                                    <th>الهاتف</th>
                                    <th>التاريخ</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($recent_pending_applications as $application)
                                    <tr>
                                        <td class="fw-bold text-dark">
                                            {{ $application->name ?? 'متقدم #' . $application->id }}
                                        </td>
                                        <td class="text-muted">{{ $application->phone ?: '—' }}</td>
                                        <td class="text-muted" style="font-size: 0.75rem;">
                                            {{ optional($application->created_at)->format('Y-m-d') }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        {{-- Recent Paid Orders --}}
        <div class="col-12 col-xl-4">
            <div class="panel-card">
                <div class="panel-header">
                    <h5 class="panel-title">
                        <i class="fa-solid fa-receipt"></i> آخر عمليات الشراء المدفوعة
                    </h5>
                    @if(Route::has('admin.subscriptions'))
                        <a href="{{ route('admin.subscriptions') }}" class="btn btn-sm btn-outline-success rounded-pill px-3">
                            عرض السجل
                        </a>
                    @endif
                </div>

                @if($recent_paid_orders->isEmpty())
                    <div class="empty-feed">
                        <i class="fa-regular fa-credit-card"></i>
                        لا توجد عمليات شراء مدفوعة حتى الآن
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table feed-table align-middle">
                            <thead>
                                <tr>
                                    <th>الطالب</th>
                                    <th>الباقة</th>
                                    <th>المبلغ</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($recent_paid_orders as $order)
                                    <tr>
                                        <td>
                                            <div class="fw-bold text-dark">{{ optional($order->user)->name ?? 'طالب #' . $order->user_id }}</div>
                                            <div class="text-muted" style="font-size: 0.72rem;">
                                                {{ optional($order->created_at)->format('Y-m-d H:i') }}
                                            </div>
                                        </td>
                                        <td class="text-muted">
                                            {{ optional($order->package)->name ?? ($order->is_gift ? 'بطاقة هدية' : 'باقة دقائق') }}
                                        </td>
                                        <td>
                                            <span class="badge bg-success-subtle text-success fw-bold">
                                                {{ number_format((float) $order->amount, 2) }} {{ $order->currency ?: 'ج.م' }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>

</div>
@endsection

@section('modals')
{{-- Calm, Minimal RTL Modal: Currently Online Teachers Breakdown --}}
<div class="modal fade" id="onlineTeachersModal" tabindex="-1" aria-labelledby="onlineTeachersModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 560px;">
        <div class="modal-content ot-modal-content">
            <div class="ot-modal-header">
                <div class="ot-title-wrap">
                    <span class="ot-live-indicator" aria-hidden="true"></span>
                    <h5 class="ot-modal-title" id="onlineTeachersModalTitle">المعلمون المتصلون الآن</h5>
                </div>
                <div class="ot-header-actions">
                    <button type="button" class="ot-icon-btn" id="refreshOnlineTeachersBtn" title="تحديث القائمة" aria-label="تحديث القائمة">
                        <i class="fa-solid fa-rotate-right"></i>
                    </button>
                    <button type="button" class="ot-icon-btn" data-bs-dismiss="modal" title="إغلاق" aria-label="إغلاق">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
            </div>

            <div class="ot-controls-bar">
                <div class="ot-segmented" role="tablist" aria-label="تصفية المعلمين المتصلين حسب النوع">
                    <button type="button" class="ot-seg-btn active" role="tab" aria-selected="true" data-ot-filter="all">
                        <span>الكل</span>
                        <span class="ot-seg-count" id="otCountAll">{{ number_format($stats['online_teachers']) }}</span>
                    </button>
                    <button type="button" class="ot-seg-btn" role="tab" aria-selected="false" data-ot-filter="male">
                        <span>الذكور</span>
                        <span class="ot-seg-count" id="otCountMale">0</span>
                    </button>
                    <button type="button" class="ot-seg-btn" role="tab" aria-selected="false" data-ot-filter="female">
                        <span>الإناث</span>
                        <span class="ot-seg-count" id="otCountFemale">0</span>
                    </button>
                </div>
            </div>

            <div class="ot-list-body" id="onlineTeachersListBody" aria-live="polite">
                {{-- Populated safely via JS --}}
            </div>

            <div class="ot-modal-footer">
                <span id="otLastUpdatedText">تحديث مباشر للحالة</span>
                @if(Route::has('teachers.index'))
                    <a href="{{ route('teachers.index') }}" class="text-decoration-none fw-bold" style="color: #0d9488;">
                        إدارة المعلمين <i class="fa-solid fa-arrow-left me-1"></i>
                    </a>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof Chart === 'undefined') {
            return;
        }

        const chartData = @json($chartData);
        Chart.defaults.font.family = "'Cairo', sans-serif";
        Chart.defaults.color = '#64748b';

        // 1. Daily Revenue Gradient Area Chart
        const revenueCanvas = document.getElementById('revenueChart');
        if (revenueCanvas) {
            const ctx = revenueCanvas.getContext('2d');
            const gradient = ctx.createLinearGradient(0, 0, 0, 260);
            gradient.addColorStop(0, 'rgba(13, 148, 136, 0.32)');
            gradient.addColorStop(1, 'rgba(13, 148, 136, 0.01)');

            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: chartData.labels || [],
                    datasets: [{
                        label: 'الإيرادات (ج.م)',
                        data: chartData.revenue || [],
                        borderColor: '#0d9488',
                        backgroundColor: gradient,
                        borderWidth: 3,
                        fill: true,
                        tension: 0.35,
                        pointBackgroundColor: '#1a4d2e',
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 2,
                        pointRadius: 5,
                        pointHoverRadius: 7
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            rtl: true,
                            callbacks: {
                                label: function (context) {
                                    const val = Number(context.parsed.y || 0).toLocaleString('en-US', {
                                        minimumFractionDigits: 2,
                                        maximumFractionDigits: 2
                                    });
                                    return 'الإيراد: ' + val + ' ج.م';
                                }
                            }
                        }
                    },
                    scales: {
                        x: { grid: { display: false } },
                        y: {
                            beginAtZero: true,
                            grid: { color: '#f1f5f9' },
                            ticks: {
                                callback: function (value) {
                                    return value + ' ج.م';
                                }
                            }
                        }
                    }
                }
            });
        }

        // 2. Daily Sessions Bar Chart (Instant Calls vs. Booked Slots)
        const sessionsCanvas = document.getElementById('sessionsChart');
        if (sessionsCanvas) {
            new Chart(sessionsCanvas.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: chartData.labels || [],
                    datasets: [
                        {
                            label: 'مكالمات فورية',
                            data: chartData.instant_calls || [],
                            backgroundColor: '#0d9488',
                            borderRadius: 6,
                            maxBarThickness: 22
                        },
                        {
                            label: 'حصص مجدولة',
                            data: chartData.booked_sessions || [],
                            backgroundColor: '#1a4d2e',
                            borderRadius: 6,
                            maxBarThickness: 22
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            rtl: true,
                            labels: { usePointStyle: true, padding: 16 }
                        },
                        tooltip: { rtl: true }
                    },
                    scales: {
                        x: { grid: { display: false } },
                        y: {
                            beginAtZero: true,
                            grid: { color: '#f1f5f9' },
                            ticks: { precision: 0 }
                        }
                    }
                }
            });
        }
    });

    // ============================================================
    // Interactive Online Teachers Modal (Live Fetch + Gender Filter)
    // ============================================================
    document.addEventListener('DOMContentLoaded', function () {
        const modalEl = document.getElementById('onlineTeachersModal');
        const listBody = document.getElementById('onlineTeachersListBody');
        const refreshBtn = document.getElementById('refreshOnlineTeachersBtn');
        const countAllEl = document.getElementById('otCountAll');
        const countMaleEl = document.getElementById('otCountMale');
        const countFemaleEl = document.getElementById('otCountFemale');
        const lastUpdatedEl = document.getElementById('otLastUpdatedText');
        const kpiCountEl = document.getElementById('kpiOnlineTeachersCount');
        const headerCountEl = document.getElementById('headerOnlineTeachersCount');
        const triggers = document.querySelectorAll('[data-online-teachers-trigger]');
        const filterButtons = document.querySelectorAll('[data-ot-filter]');

        if (!modalEl || !listBody) {
            return;
        }

        const endpointUrl = @json(route('admin.dashboard.online-teachers'));
        const countryLabels = {
            EG: 'مصر', SA: 'السعودية', AE: 'الإمارات', KW: 'الكويت', QA: 'قطر',
            BH: 'البحرين', OM: 'عمان', JO: 'الأردن', MA: 'المغرب', DZ: 'الجزائر',
            TN: 'تونس', PS: 'فلسطين', IQ: 'العراق', LB: 'لبنان', LY: 'ليبيا',
            SD: 'السودان', YE: 'اليمن', SY: 'سوريا', TR: 'تركيا', MY: 'ماليزيا',
            ID: 'إندونيسيا', PK: 'باكستان', US: 'الولايات المتحدة', GB: 'المملكة المتحدة',
            CA: 'كندا', DE: 'ألمانيا', FR: 'فرنسا', AU: 'أستراليا'
        };

        let cachedTeachers = [];
        let activeFilter = 'all';
        let isLoading = false;
        let bsModal = null;

        function getModalInstance() {
            if (!bsModal && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                bsModal = bootstrap.Modal.getOrCreateInstance(modalEl);
            }
            return bsModal;
        }

        function formatCountry(code) {
            if (!code) return '';
            const upper = String(code).trim().toUpperCase();
            return countryLabels[upper] || String(code).trim();
        }

        function getInitials(name) {
            const parts = String(name || '').trim().split(/\s+/).filter(Boolean);
            if (parts.length === 0) return 'م';
            if (parts.length === 1) return parts[0].slice(0, 2);
            return (parts[0][0] || '') + (parts[1][0] || '');
        }

        function renderSkeleton() {
            listBody.replaceChildren();
            for (let i = 0; i < 4; i++) {
                const row = document.createElement('div');
                row.className = 'ot-skeleton-row';

                const avatar = document.createElement('div');
                avatar.className = 'ot-skel ot-skel-circle';

                const lines = document.createElement('div');
                lines.style.flex = '1';

                const line1 = document.createElement('div');
                line1.className = 'ot-skel';
                line1.style.height = '13px';
                line1.style.width = '52%';
                line1.style.marginBottom = '8px';

                const line2 = document.createElement('div');
                line2.className = 'ot-skel';
                line2.style.height = '10px';
                line2.style.width = '36%';

                lines.appendChild(line1);
                lines.appendChild(line2);

                const badge = document.createElement('div');
                badge.className = 'ot-skel';
                badge.style.width = '48px';
                badge.style.height = '24px';
                badge.style.borderRadius = '999px';

                row.appendChild(avatar);
                row.appendChild(lines);
                row.appendChild(badge);
                listBody.appendChild(row);
            }
        }

        function renderEmptyState() {
            listBody.replaceChildren();
            const box = document.createElement('div');
            box.className = 'ot-state-box';

            const iconWrap = document.createElement('div');
            iconWrap.className = 'ot-state-icon';
            const icon = document.createElement('i');
            icon.className = 'fa-regular fa-user';
            iconWrap.appendChild(icon);

            const msg = document.createElement('p');
            msg.className = 'mb-0 fw-bold small';
            msg.textContent = 'لا يوجد معلمون متصلون حالياً في هذا التصنيف';

            box.appendChild(iconWrap);
            box.appendChild(msg);
            listBody.appendChild(box);
        }

        function renderErrorState() {
            listBody.replaceChildren();
            const box = document.createElement('div');
            box.className = 'ot-state-box';

            const iconWrap = document.createElement('div');
            iconWrap.className = 'ot-state-icon';
            iconWrap.style.background = '#fef2f2';
            iconWrap.style.color = '#dc2626';
            const icon = document.createElement('i');
            icon.className = 'fa-solid fa-triangle-exclamation';
            iconWrap.appendChild(icon);

            const msg = document.createElement('p');
            msg.className = 'mb-3 fw-bold small text-dark';
            msg.textContent = 'تعذر تحميل قائمة المعلمين المتصلين حالياً.';

            const retryBtn = document.createElement('button');
            retryBtn.type = 'button';
            retryBtn.className = 'btn btn-sm btn-outline-success rounded-pill px-3 fw-bold';
            retryBtn.textContent = 'إعادة المحاولة';
            retryBtn.addEventListener('click', fetchOnlineTeachers);

            box.appendChild(iconWrap);
            box.appendChild(msg);
            box.appendChild(retryBtn);
            listBody.appendChild(box);
        }

        function renderTeachers() {
            const filtered = activeFilter === 'all'
                ? cachedTeachers
                : cachedTeachers.filter(function (t) { return t.gender === activeFilter; });

            if (filtered.length === 0) {
                renderEmptyState();
                return;
            }

            listBody.replaceChildren();
            const frag = document.createDocumentFragment();

            filtered.forEach(function (teacher) {
                const row = document.createElement('div');
                row.className = 'ot-teacher-row';

                const main = document.createElement('div');
                main.className = 'ot-teacher-main';

                const avatarWrap = document.createElement('div');
                avatarWrap.className = 'ot-avatar-wrap';

                const buildInitials = function () {
                    const fallback = document.createElement('div');
                    fallback.className = 'ot-avatar-initials';
                    fallback.textContent = getInitials(teacher.name);
                    return fallback;
                };

                if (teacher.photo_url) {
                    const img = document.createElement('img');
                    img.className = 'ot-avatar-img';
                    img.src = teacher.photo_url;
                    img.alt = teacher.name || 'معلم';
                    img.loading = 'lazy';
                    img.addEventListener('error', function () {
                        img.replaceWith(buildInitials());
                    });
                    avatarWrap.appendChild(img);
                } else {
                    avatarWrap.appendChild(buildInitials());
                }

                const dot = document.createElement('span');
                dot.className = 'ot-online-dot';
                dot.setAttribute('aria-hidden', 'true');
                avatarWrap.appendChild(dot);

                const info = document.createElement('div');
                info.className = 'ot-teacher-info';

                const nameEl = teacher.profile_url ? document.createElement('a') : document.createElement('span');
                nameEl.className = 'ot-teacher-name';
                nameEl.textContent = teacher.name || 'معلم';
                if (teacher.profile_url) {
                    nameEl.href = teacher.profile_url;
                }

                const subtitleParts = [];
                const countryName = formatCountry(teacher.country);
                if (countryName) {
                    subtitleParts.push(countryName);
                }
                if (Array.isArray(teacher.specialties) && teacher.specialties.length > 0) {
                    subtitleParts.push(teacher.specialties.slice(0, 2).join(' • '));
                }

                const sub = document.createElement('div');
                sub.className = 'ot-teacher-sub';
                sub.textContent = subtitleParts.length > 0 ? subtitleParts.join(' — ') : 'متاح لاستقبال الجلسات';

                info.appendChild(nameEl);
                info.appendChild(sub);

                main.appendChild(avatarWrap);
                main.appendChild(info);

                const pill = document.createElement('span');
                pill.className = 'ot-gender-pill ' + (
                    teacher.gender === 'male'
                        ? 'ot-gender-male'
                        : (teacher.gender === 'female' ? 'ot-gender-female' : 'ot-gender-unknown')
                );
                pill.textContent = teacher.gender_label || 'غير محدد';

                row.appendChild(main);
                row.appendChild(pill);
                frag.appendChild(row);
            });

            listBody.appendChild(frag);
        }

        function setActiveFilter(filter) {
            activeFilter = filter;
            filterButtons.forEach(function (btn) {
                const isSelected = btn.getAttribute('data-ot-filter') === filter;
                btn.classList.toggle('active', isSelected);
                btn.setAttribute('aria-selected', isSelected ? 'true' : 'false');
            });
            if (!isLoading) {
                renderTeachers();
            }
        }

        async function fetchOnlineTeachers() {
            if (isLoading) return;
            isLoading = true;
            if (refreshBtn) refreshBtn.classList.add('is-spinning');
            renderSkeleton();

            try {
                const response = await fetch(endpointUrl, {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    credentials: 'same-origin'
                });

                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }

                const payload = await response.json();
                if (!payload || payload.status !== true || !payload.data) {
                    throw new Error('Invalid payload');
                }

                const counts = payload.data.counts || {};
                const total = Number(counts.total || 0);
                const male = Number(counts.male || 0);
                const female = Number(counts.female || 0);
                cachedTeachers = Array.isArray(payload.data.teachers) ? payload.data.teachers : [];

                if (countAllEl) countAllEl.textContent = total.toLocaleString('en-US');
                if (countMaleEl) countMaleEl.textContent = male.toLocaleString('en-US');
                if (countFemaleEl) countFemaleEl.textContent = female.toLocaleString('en-US');

                // Keep homepage KPI card & header pill synced with live count
                if (kpiCountEl) kpiCountEl.textContent = total.toLocaleString('en-US');
                if (headerCountEl) headerCountEl.textContent = total.toLocaleString('en-US');

                if (lastUpdatedEl) {
                    const nowTime = new Date().toLocaleTimeString('ar-EG', { hour: '2-digit', minute: '2-digit' });
                    lastUpdatedEl.textContent = 'آخر تحديث: ' + nowTime;
                }

                isLoading = false;
                renderTeachers();
            } catch (err) {
                isLoading = false;
                renderErrorState();
            } finally {
                if (refreshBtn) refreshBtn.classList.remove('is-spinning');
            }
        }

        function openOnlineTeachersModal() {
            const modal = getModalInstance();
            if (modal) {
                modal.show();
            }
            fetchOnlineTeachers();
        }

        triggers.forEach(function (trigger) {
            trigger.addEventListener('click', openOnlineTeachersModal);
            trigger.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    openOnlineTeachersModal();
                }
            });
        });

        filterButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                setActiveFilter(btn.getAttribute('data-ot-filter') || 'all');
            });
        });

        if (refreshBtn) {
            refreshBtn.addEventListener('click', fetchOnlineTeachers);
        }
    });
</script>
@endsection
