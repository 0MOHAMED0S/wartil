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
            <div class="exec-pill">
                <span class="pulse-dot"></span>
                <span>معلمون متصلون:</span>
                <span class="pill-num">{{ number_format($stats['online_teachers']) }} / {{ number_format($stats['total_teachers']) }}</span>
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

        {{-- Online Teachers --}}
        @if(Route::has('teachers.index'))
            <a href="{{ route('teachers.index') }}" class="stat-card-link">
        @endif
        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-info">
                    <div class="stat-title">المعلمون المتصلون</div>
                    <div class="stat-value">
                        <span class="text-success">{{ number_format($stats['online_teachers']) }}</span>
                        <span class="stat-currency">/ {{ number_format($stats['total_teachers']) }}</span>
                    </div>
                </div>
                <div class="stat-icon icon-teal">
                    <i class="fa-solid fa-chalkboard-user"></i>
                </div>
            </div>
            <div class="stat-meta">
                <span>إجمالي المعلمين المعتمدين</span>
                <span class="badge bg-success-subtle text-success rounded-pill">متاح الآن</span>
            </div>
        </div>
        @if(Route::has('teachers.index'))
            </a>
        @endif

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
</script>
@endsection
