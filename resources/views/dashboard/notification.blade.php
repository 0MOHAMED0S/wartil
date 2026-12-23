@extends('dashboard.layouts.master')

@section('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
        :root {
            --wartil-deep: #1a4d2e;
            --wartil-teal: #0d9488;
            --wartil-emerald: #2d8a74;
            --wartil-gold: #d4a753;
            --wartil-bg: #f8fafc;
            --wartil-card: #ffffff;
            --wartil-text: #0f172a;
            --wartil-muted: #64748b;
            --wartil-border: #e2e8f0;
        }

        .broadcast-hub {
            max-width: 1280px;
            margin: 0 auto;
            padding: 20px 12px 48px;
        }

        /* Executive Hero Header */
        .exec-hero {
            background: linear-gradient(135deg, var(--wartil-deep) 0%, var(--wartil-emerald) 60%, var(--wartil-teal) 100%);
            border-radius: 22px;
            padding: 26px 28px;
            color: #ffffff;
            position: relative;
            overflow: hidden;
            margin-bottom: 24px;
            box-shadow: 0 14px 32px -12px rgba(26, 77, 46, 0.35);
        }
        .exec-hero::after {
            content: '';
            position: absolute;
            top: -50px;
            left: -50px;
            width: 220px;
            height: 220px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(212, 167, 83, 0.25) 0%, rgba(212, 167, 83, 0) 70%);
            pointer-events: none;
        }
        .exec-hero-title {
            font-size: 1.45rem;
            font-weight: 800;
            margin: 0 0 6px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .exec-hero-subtitle {
            color: rgba(255, 255, 255, 0.86);
            font-size: 0.92rem;
            margin: 0;
        }
        .hero-badge-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 14px;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 700;
            background: rgba(255, 255, 255, 0.16);
            border: 1px solid rgba(255, 255, 255, 0.26);
            color: #fff;
        }

        /* KPI Strip */
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }
        @media (max-width: 991px) {
            .kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 575px) {
            .kpi-grid { grid-template-columns: 1fr; }
        }
        .kpi-card {
            background: var(--wartil-card);
            border: 1px solid var(--wartil-border);
            border-radius: 18px;
            padding: 18px 20px;
            display: flex;
            align-items: center;
            gap: 14px;
            box-shadow: 0 4px 12px -6px rgba(15, 23, 42, 0.06);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .kpi-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -10px rgba(15, 23, 42, 0.12);
        }
        .kpi-icon {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            flex-shrink: 0;
        }
        .kpi-icon-emerald { background: #ecfdf5; color: var(--wartil-deep); }
        .kpi-icon-teal { background: #f0fdfa; color: var(--wartil-teal); }
        .kpi-icon-gold { background: #fefce8; color: #b45309; }
        .kpi-icon-indigo { background: #eef2ff; color: #4338ca; }
        .kpi-value {
            font-size: 1.35rem;
            font-weight: 800;
            color: var(--wartil-text);
            line-height: 1.2;
        }
        .kpi-label {
            font-size: 0.8rem;
            color: var(--wartil-muted);
            font-weight: 600;
        }

        /* Executive Surface Card */
        .exec-card {
            background: var(--wartil-card);
            border: 1px solid var(--wartil-border);
            border-radius: 20px;
            box-shadow: 0 8px 24px -14px rgba(15, 23, 42, 0.08);
            overflow: hidden;
        }
        .exec-card-header {
            padding: 18px 24px;
            background: linear-gradient(to left, #f8fafc, #ffffff);
            border-bottom: 1px solid var(--wartil-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
        }
        .exec-card-title {
            margin: 0;
            font-size: 1.08rem;
            font-weight: 800;
            color: var(--wartil-text);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .exec-card-body {
            padding: 24px;
        }

        /* Audience Selector Cards */
        .audience-grid {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 10px;
        }
        @media (max-width: 767px) {
            .audience-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        .audience-radio { display: none; }
        .audience-tile {
            border: 2px solid var(--wartil-border);
            border-radius: 14px;
            padding: 12px 8px;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s ease;
            background: #ffffff;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 6px;
            height: 100%;
        }
        .audience-tile i {
            font-size: 1.25rem;
            color: var(--wartil-muted);
            transition: color 0.2s ease;
        }
        .audience-tile-title {
            font-size: 0.8rem;
            font-weight: 800;
            color: var(--wartil-text);
        }
        .audience-tile-sub {
            font-size: 0.7rem;
            color: var(--wartil-muted);
        }
        .audience-tile:hover {
            border-color: #99f6e4;
            background: #f8fffe;
        }
        .audience-radio:checked + .audience-tile {
            border-color: var(--wartil-teal);
            background: linear-gradient(180deg, #f0fdfa 0%, #ffffff 100%);
            box-shadow: 0 6px 16px -8px rgba(13, 148, 136, 0.35);
        }
        .audience-radio:checked + .audience-tile i,
        .audience-radio:checked + .audience-tile .audience-tile-title {
            color: var(--wartil-deep);
        }

        /* Inputs */
        .wartil-label {
            font-weight: 700;
            font-size: 0.88rem;
            color: #1e293b;
            margin-bottom: 6px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .char-counter {
            font-size: 0.75rem;
            font-weight: 700;
            color: var(--wartil-muted);
        }
        .char-counter.near-limit { color: #d97706; }
        .wartil-input {
            border-radius: 12px;
            border: 1.5px solid #cbd5e1;
            padding: 11px 14px;
            font-size: 0.92rem;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
            background: #ffffff;
        }
        .wartil-input:focus {
            border-color: var(--wartil-teal);
            box-shadow: 0 0 0 4px rgba(13, 148, 136, 0.12);
            outline: none;
        }

        .dynamic-target-box {
            background: #f8fafc;
            border: 1.5px dashed #cbd5e1;
            border-radius: 14px;
            padding: 14px 16px;
            margin-top: 12px;
            display: none;
        }
        .dynamic-target-box.is-visible { display: block; }

        /* Submit Button */
        .btn-broadcast-submit {
            background: linear-gradient(135deg, var(--wartil-deep) 0%, var(--wartil-teal) 100%);
            color: #ffffff;
            border: none;
            border-radius: 14px;
            padding: 14px 24px;
            font-weight: 800;
            font-size: 0.96rem;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: all 0.25s ease;
            box-shadow: 0 10px 20px -10px rgba(26, 77, 46, 0.45);
        }
        .btn-broadcast-submit:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 14px 24px -10px rgba(13, 148, 136, 0.55);
            color: #ffffff;
        }
        .btn-broadcast-submit:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
        }

        /* Live Delivery Result Banner */
        .delivery-summary-banner {
            background: linear-gradient(135deg, #ecfdf5 0%, #f0fdfa 100%);
            border: 1.5px solid #99f6e4;
            border-radius: 16px;
            padding: 16px 18px;
            margin-bottom: 18px;
        }
        .delivery-metrics {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 10px;
            margin-top: 12px;
        }
        @media (max-width: 575px) {
            .delivery-metrics { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        .delivery-metric-pill {
            background: #ffffff;
            border: 1px solid #ccfbf1;
            border-radius: 12px;
            padding: 10px 12px;
            text-align: center;
        }
        .delivery-metric-num {
            font-size: 1.15rem;
            font-weight: 800;
            color: var(--wartil-deep);
        }
        .delivery-metric-lbl {
            font-size: 0.74rem;
            color: var(--wartil-muted);
            font-weight: 700;
        }

        /* Live Mobile Notification Preview */
        .preview-stage {
            position: sticky;
            top: 20px;
        }
        .phone-frame {
            background: linear-gradient(160deg, #0f172a 0%, #1e293b 55%, #113425 100%);
            border-radius: 30px;
            padding: 18px 16px 24px;
            box-shadow: 0 22px 45px -18px rgba(15, 23, 42, 0.45);
            border: 4px solid #334155;
            color: #ffffff;
        }
        .phone-status-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.75rem;
            color: rgba(255, 255, 255, 0.78);
            margin-bottom: 14px;
            padding: 0 6px;
        }
        .phone-clock {
            text-align: center;
            margin-bottom: 18px;
        }
        .phone-clock-time {
            font-size: 2.1rem;
            font-weight: 800;
            letter-spacing: 1px;
            line-height: 1.1;
        }
        .phone-clock-date {
            font-size: 0.78rem;
            color: rgba(255, 255, 255, 0.72);
        }
        .push-banner-card {
            background: rgba(255, 255, 255, 0.96);
            color: var(--wartil-text);
            border-radius: 18px;
            padding: 14px;
            box-shadow: 0 12px 24px -8px rgba(0, 0, 0, 0.35);
            text-align: right;
        }
        .push-banner-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 8px;
        }
        .push-app-identity {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .push-app-logo {
            width: 24px;
            height: 24px;
            border-radius: 6px;
            object-fit: contain;
            background: #f0fdfa;
            padding: 2px;
        }
        .push-app-name {
            font-size: 0.78rem;
            font-weight: 800;
            color: var(--wartil-deep);
        }
        .push-channel-badge {
            font-size: 0.68rem;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 999px;
            background: #f0fdfa;
            color: var(--wartil-teal);
            border: 1px solid #ccfbf1;
        }
        .push-preview-title {
            font-size: 0.92rem;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 4px;
            word-break: break-word;
        }
        .push-preview-body {
            font-size: 0.82rem;
            color: #475569;
            line-height: 1.5;
            margin-bottom: 0;
            word-break: break-word;
            white-space: pre-line;
        }
        .push-preview-image-wrap {
            margin-top: 10px;
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid #e2e8f0;
            display: none;
        }
        .push-preview-image-wrap.has-image { display: block; }
        .push-preview-image-wrap img {
            width: 100%;
            max-height: 165px;
            object-fit: cover;
            display: block;
        }
        .preview-meta-chips {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 14px;
        }
        .preview-chip {
            font-size: 0.74rem;
            font-weight: 700;
            padding: 5px 10px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.12);
            color: rgba(255, 255, 255, 0.92);
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        /* Admin Inbox List */
        .inbox-card {
            background: #ffffff;
            border: 1px solid var(--wartil-border);
            border-radius: 16px;
            padding: 16px 18px;
            margin-bottom: 12px;
            display: flex;
            align-items: flex-start;
            gap: 14px;
            transition: all 0.2s ease;
            position: relative;
        }
        .inbox-card:hover {
            border-color: #cbd5e1;
            box-shadow: 0 8px 20px -12px rgba(15, 23, 42, 0.12);
        }
        .inbox-card.is-unread {
            background: #f4fdfb;
            border-color: #99f6e4;
        }
        .unread-dot {
            position: absolute;
            top: 18px;
            left: 18px;
            width: 9px;
            height: 9px;
            border-radius: 50%;
            background: #ef4444;
        }
        .notif-icon-wrap {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            flex-shrink: 0;
        }
        .icon-student { background: #eff6ff; color: #2563eb; }
        .icon-order { background: #ecfdf5; color: #16a34a; }
        .icon-withdrawal { background: #fff7ed; color: #ea580c; }
        .icon-teacher { background: #faf5ff; color: #9333ea; }
        .icon-cancel { background: #fef2f2; color: #dc2626; }
        .icon-broadcast { background: #f0fdfa; color: var(--wartil-teal); }
        .inbox-title {
            font-size: 0.95rem;
            font-weight: 800;
            color: var(--wartil-text);
            margin: 0 0 4px;
        }
        .inbox-msg {
            font-size: 0.86rem;
            color: var(--wartil-muted);
            margin: 0 0 10px;
            line-height: 1.5;
        }
        .inbox-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.78rem;
            color: #94a3b8;
            padding-top: 8px;
            border-top: 1px solid #f1f5f9;
        }
        .btn-mark-single {
            background: none;
            border: none;
            color: var(--wartil-teal);
            font-weight: 700;
            padding: 0;
        }
        .btn-mark-single:hover {
            color: var(--wartil-deep);
            text-decoration: underline;
        }
        .btn-mark-all {
            background: #ffffff;
            color: var(--wartil-deep);
            border: 1.5px solid var(--wartil-border);
            border-radius: 12px;
            padding: 8px 16px;
            font-weight: 700;
            font-size: 0.84rem;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s ease;
        }
        .btn-mark-all:hover {
            border-color: var(--wartil-teal);
            color: var(--wartil-teal);
        }
        .empty-inbox {
            text-align: center;
            padding: 48px 20px;
            border-radius: 16px;
            border: 2px dashed var(--wartil-border);
            background: #fafcff;
        }

        /* Tabs & Filter Bar */
        .notif-nav-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            border-bottom: 1.5px solid var(--wartil-border);
            padding: 16px 24px 0;
            background: #fbfdfb;
        }
        .notif-tab-btn {
            border: none;
            background: transparent;
            color: var(--wartil-muted);
            font-weight: 800;
            font-size: 0.94rem;
            padding: 12px 18px;
            border-bottom: 3px solid transparent;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s ease;
            cursor: pointer;
            margin-bottom: -1.5px;
        }
        .notif-tab-btn:hover {
            color: var(--wartil-deep);
        }
        .notif-tab-btn.active {
            color: var(--wartil-deep);
            border-bottom-color: var(--wartil-teal);
            background: #ffffff;
            border-radius: 12px 12px 0 0;
        }
        .filter-bar-box {
            background: #f8fafc;
            border: 1px solid var(--wartil-border);
            border-radius: 14px;
            padding: 14px 16px;
            margin-bottom: 18px;
        }
        .filter-bar-box .form-control,
        .filter-bar-box .form-select {
            border-radius: 10px;
            font-size: 0.84rem;
            border-color: #cbd5e1;
        }
        .history-table th {
            font-size: 0.78rem;
            font-weight: 800;
            color: #475569;
            background: #f8fafc;
            border-bottom: 1.5px solid var(--wartil-border);
            padding: 12px 14px;
            white-space: nowrap;
        }
        .history-table td {
            font-size: 0.84rem;
            vertical-align: middle;
            padding: 13px 14px;
        }
        .read-rate-track {
            width: 84px;
            height: 6px;
            background: #e2e8f0;
            border-radius: 999px;
            overflow: hidden;
        }
        .read-rate-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--wartil-deep), var(--wartil-teal));
            border-radius: 999px;
        }
        .btn-delete-notif {
            background: none;
            border: none;
            color: #dc2626;
            font-weight: 700;
            font-size: 0.8rem;
            padding: 2px 6px;
            border-radius: 6px;
        }
        .btn-delete-notif:hover {
            background: #fef2f2;
            color: #b91c1c;
        }
        .details-kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 10px;
        }
        @media (max-width: 575px) {
            .details-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        .details-kpi-pill {
            background: #f8fafc;
            border: 1px solid var(--wartil-border);
            border-radius: 12px;
            padding: 12px;
            text-align: center;
        }
        .details-kpi-num {
            font-size: 1.2rem;
            font-weight: 800;
            color: var(--wartil-deep);
        }
        .details-kpi-lbl {
            font-size: 0.74rem;
            color: var(--wartil-muted);
            font-weight: 700;
        }
    </style>
@endsection

@section('title')
    <h4 class="m-0 fw-bold">مركز الإشعارات والبث الجماعي</h4>
@endsection

@section('content')
<div class="container-fluid">
    <div class="broadcast-hub">

        {{-- SweetAlert Flash Messages --}}
        @if(session('success'))
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'تم بنجاح', text: @json(session('success')), showConfirmButton: false, timer: 4500 });
                });
            </script>
        @endif
        @if(session('error') || $errors->any())
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    Swal.fire({ toast: true, position: 'top-end', icon: 'error', title: 'تنبيه', text: @json(session('error') ?? $errors->first()), showConfirmButton: false, timer: 5000 });
                });
            </script>
        @endif

        {{-- Executive Hero --}}
        <div class="exec-hero">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div>
                    <h2 class="exec-hero-title">
                        <i class="fa-solid fa-tower-broadcast"></i>
                        مركز الإشعارات والبث الجماعي — ورتّل
                    </h2>
                    <p class="exec-hero-subtitle">
                        إرسال إشعارات فورية موحّدة (داخل التطبيق + FCM HTTP v1 Push) بدقة استهداف عالية وصور غنية وسجل تدقيق كامل.
                    </p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <span class="hero-badge-pill">
                        <i class="fa-solid fa-bell"></i> In-App + FCM HTTP v1
                    </span>
                    <span class="hero-badge-pill">
                        <i class="fa-solid fa-shield-halved"></i> مسجّل في سجل التدقيق
                    </span>
                </div>
            </div>
        </div>

        {{-- KPI Cards (Platform Delivery Analytics + Admin Overview) --}}
        <div class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-icon kpi-icon-emerald"><i class="fa-solid fa-layer-group"></i></div>
                <div class="flex-grow-1">
                    <div class="kpi-value">{{ number_format($stats['total_campaigns'] ?? 0) }}</div>
                    <div class="kpi-label">إجمالي الإشعارات / الحملات</div>
                    <small class="text-success fw-bold" style="font-size: 0.72rem;">
                        إشعارات اليوم: {{ number_format($stats['today_count'] ?? 0) }}
                    </small>
                </div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon kpi-icon-teal"><i class="fa-solid fa-users-rays"></i></div>
                <div class="flex-grow-1">
                    <div class="kpi-value">{{ number_format($stats['total_reached'] ?? 0) }}</div>
                    <div class="kpi-label">إجمالي المستلمين / الوصول</div>
                    <small class="text-muted fw-semibold" style="font-size: 0.72rem;">
                        أجهزة FCM النشطة: {{ number_format($stats['active_tokens'] ?? 0) }}
                    </small>
                </div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon kpi-icon-gold"><i class="fa-solid fa-chart-pie"></i></div>
                <div class="flex-grow-1">
                    <div class="d-flex align-items-baseline justify-content-between gap-2">
                        <div class="kpi-value">{{ number_format((float) ($stats['read_rate'] ?? 0), 1) }}%</div>
                        <span class="badge bg-success-subtle text-success rounded-pill" style="font-size: 0.68rem;">نسبة القراءة</span>
                    </div>
                    <div class="kpi-label">
                        مقروء: <strong class="text-success">{{ number_format($stats['read_count'] ?? 0) }}</strong>
                        • غير مقروء: <strong class="text-danger">{{ number_format($stats['unread_count'] ?? 0) }}</strong>
                    </div>
                    <div class="read-rate-track mt-1" style="width: 100%;">
                        <div class="read-rate-fill" style="width: {{ min(100, max(0, (float) ($stats['read_rate'] ?? 0))) }}%;"></div>
                    </div>
                </div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon kpi-icon-indigo"><i class="fa-solid fa-envelope-open-text"></i></div>
                <div class="flex-grow-1">
                    <div class="kpi-value">{{ number_format($stats['unread_admin_count'] ?? 0) }}</div>
                    <div class="kpi-label">تنبيهات الإدارة غير المقروءة</div>
                    <small class="text-muted fw-semibold" style="font-size: 0.72rem;">
                        طلاب: {{ number_format($stats['total_students'] ?? 0) }} • معلمون: {{ number_format($stats['total_teachers'] ?? 0) }}
                    </small>
                </div>
            </div>
        </div>

        {{-- Broadcast Composer Section (Gated by settings.edit) --}}
        @canPerm('settings', 'edit')
        <div class="row g-4 mb-4">
            {{-- Composer Form --}}
            <div class="col-lg-7">
                <div class="exec-card">
                    <div class="exec-card-header">
                        <h3 class="exec-card-title">
                            <span class="badge rounded-pill" style="background:#ecfdf5;color:#1a4d2e;padding:8px 10px;">
                                <i class="fa-solid fa-paper-plane"></i>
                            </span>
                            إنشاء وإرسال بث إشعار جديد
                        </h3>
                        <span class="badge bg-light text-secondary border fw-bold">بث فوري موحّد</span>
                    </div>

                    <div class="exec-card-body">
                        {{-- Live Delivery Summary Result Banner --}}
                        @php $flashSummary = session('broadcast_summary'); @endphp
                        <div id="deliverySummaryBanner" class="delivery-summary-banner {{ $flashSummary ? '' : 'd-none' }}">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div class="fw-bold" style="color: var(--wartil-deep);">
                                    <i class="fa-solid fa-circle-check text-success me-1"></i>
                                    <span id="summaryHeadline">
                                        @if($flashSummary)
                                            تم إرسال الإشعار إلى {{ $flashSummary['audience_label'] ?? '' }}
                                        @else
                                            تقرير الإرسال الفوري
                                        @endif
                                    </span>
                                </div>
                                <button type="button" class="btn-close btn-sm" aria-label="إغلاق" onclick="document.getElementById('deliverySummaryBanner').classList.add('d-none')"></button>
                            </div>
                            <div class="delivery-metrics">
                                <div class="delivery-metric-pill">
                                    <div class="delivery-metric-num" id="sumUsersTargeted">{{ $flashSummary['users_targeted'] ?? 0 }}</div>
                                    <div class="delivery-metric-lbl">المستهدفون</div>
                                </div>
                                <div class="delivery-metric-pill">
                                    <div class="delivery-metric-num" id="sumTokensTargeted">{{ $flashSummary['tokens_targeted'] ?? 0 }}</div>
                                    <div class="delivery-metric-lbl">الأجهزة النشطة</div>
                                </div>
                                <div class="delivery-metric-pill">
                                    <div class="delivery-metric-num text-success" id="sumPushSent">{{ $flashSummary['push_sent'] ?? 0 }}</div>
                                    <div class="delivery-metric-lbl">تم الإرسال</div>
                                </div>
                                <div class="delivery-metric-pill">
                                    <div class="delivery-metric-num text-danger" id="sumPushFailed">{{ $flashSummary['push_failed'] ?? 0 }}</div>
                                    <div class="delivery-metric-lbl">فشل الإرسال</div>
                                </div>
                            </div>
                        </div>

                        <form action="{{ route('admin.notifications.broadcast') }}" method="POST" enctype="multipart/form-data" id="broadcastForm">
                            @csrf

                            {{-- Step 1: Audience Selector --}}
                            <div class="mb-4">
                                <label class="wartil-label">
                                    <span>1. الجمهور المستهدف <span class="text-danger">*</span></span>
                                </label>
                                <div class="audience-grid">
                                    <div>
                                        <input type="radio" name="audience" id="aud_all" value="all" class="audience-radio" {{ old('audience', 'all') === 'all' ? 'checked' : '' }}>
                                        <label for="aud_all" class="audience-tile">
                                            <i class="fa-solid fa-users"></i>
                                            <span class="audience-tile-title">الكل</span>
                                            <span class="audience-tile-sub">طلاب ومعلمون</span>
                                        </label>
                                    </div>
                                    <div>
                                        <input type="radio" name="audience" id="aud_students" value="students" class="audience-radio" {{ old('audience') === 'students' ? 'checked' : '' }}>
                                        <label for="aud_students" class="audience-tile">
                                            <i class="fa-solid fa-user-graduate"></i>
                                            <span class="audience-tile-title">الطلاب</span>
                                            <span class="audience-tile-sub">تطبيق الطالب</span>
                                        </label>
                                    </div>
                                    <div>
                                        <input type="radio" name="audience" id="aud_teachers" value="teachers" class="audience-radio" {{ old('audience') === 'teachers' ? 'checked' : '' }}>
                                        <label for="aud_teachers" class="audience-tile">
                                            <i class="fa-solid fa-chalkboard-user"></i>
                                            <span class="audience-tile-title">المعلمون</span>
                                            <span class="audience-tile-sub">تطبيق المعلم</span>
                                        </label>
                                    </div>
                                    <div>
                                        <input type="radio" name="audience" id="aud_country" value="country" class="audience-radio" {{ old('audience') === 'country' ? 'checked' : '' }}>
                                        <label for="aud_country" class="audience-tile">
                                            <i class="fa-solid fa-earth-africa"></i>
                                            <span class="audience-tile-title">حسب الدولة</span>
                                            <span class="audience-tile-sub">نطاق جغرافي</span>
                                        </label>
                                    </div>
                                    <div>
                                        <input type="radio" name="audience" id="aud_specific_user" value="specific_user" class="audience-radio" {{ old('audience') === 'specific_user' ? 'checked' : '' }}>
                                        <label for="aud_specific_user" class="audience-tile">
                                            <i class="fa-solid fa-user-check"></i>
                                            <span class="audience-tile-title">مستخدم محدد</span>
                                            <span class="audience-tile-sub">إشعار فردي</span>
                                        </label>
                                    </div>
                                </div>

                                {{-- Dynamic Country Picker --}}
                                <div id="countryPickerBox" class="dynamic-target-box {{ old('audience') === 'country' ? 'is-visible' : '' }}">
                                    <label for="country_id" class="wartil-label">
                                        <span>اختر الدولة المستهدفة <span class="text-danger">*</span></span>
                                    </label>
                                    <select name="country_id" id="country_id" class="form-select wartil-input">
                                        <option value="">-- اختر الدولة --</option>
                                        @foreach($countries as $country)
                                            <option value="{{ $country->id }}" {{ (string) old('country_id') === (string) $country->id ? 'selected' : '' }}>
                                                {{ $country->name }} ({{ $country->code }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                {{-- Dynamic Specific User Picker --}}
                                <div id="specificUserPickerBox" class="dynamic-target-box {{ old('audience') === 'specific_user' ? 'is-visible' : '' }}">
                                    <label for="userSearchFilter" class="wartil-label">
                                        <span>ابحث واختر المستخدم المستهدف <span class="text-danger">*</span></span>
                                    </label>
                                    <input type="text" id="userSearchFilter" class="form-control wartil-input mb-2" placeholder="ابحث بالاسم أو البريد الإلكتروني...">
                                    <select name="user_id" id="user_id" class="form-select wartil-input">
                                        <option value="">-- اختر المستخدم --</option>
                                        @foreach($targetUsers as $tUser)
                                            <option value="{{ $tUser->id }}"
                                                data-search="{{ mb_strtolower($tUser->name . ' ' . $tUser->email . ' ' . $tUser->role) }}"
                                                {{ (string) old('user_id') === (string) $tUser->id ? 'selected' : '' }}>
                                                {{ $tUser->name }} ({{ $tUser->role === 'teacher' ? 'معلم' : 'طالب' }} — {{ $tUser->email }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            {{-- Step 2: Title & Body --}}
                            <div class="mb-3">
                                <label for="notifTitleInput" class="wartil-label">
                                    <span>2. عنوان الإشعار <span class="text-danger">*</span></span>
                                    <span class="char-counter" id="titleCharCounter">0 / 120</span>
                                </label>
                                <input type="text" name="title" id="notifTitleInput" class="form-control wartil-input"
                                    value="{{ old('title') }}" maxlength="120" required
                                    placeholder="مثال: عرض خاص من ورتّل بمناسبة الشهر الفضيل 🌙">
                            </div>

                            <div class="mb-3">
                                <label for="notifBodyInput" class="wartil-label">
                                    <span>3. نص الرسالة <span class="text-danger">*</span></span>
                                    <span class="char-counter" id="bodyCharCounter">0 / 500</span>
                                </label>
                                <textarea name="body" id="notifBodyInput" class="form-control wartil-input" rows="4"
                                    maxlength="500" required
                                    placeholder="اكتب محتوى الإشعار بوضوح وجاذبية ليظهر في شاشة الهاتف وداخل التطبيق...">{{ old('body') }}</textarea>
                            </div>

                            {{-- Step 3: Channel & Action URL --}}
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label for="channelSelect" class="wartil-label">
                                        <span>4. قناة الإشعار (Android Channel)</span>
                                    </label>
                                    <select name="channel_id" id="channelSelect" class="form-select wartil-input">
                                        @foreach($channels as $chKey => $chLabel)
                                            <option value="{{ $chKey }}" {{ old('channel_id', 'wartil_general') === $chKey ? 'selected' : '' }}>
                                                {{ $chLabel }} ({{ $chKey }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label for="actionUrlInput" class="wartil-label">
                                        <span>رابط التوجيه / Deep Link (اختياري)</span>
                                    </label>
                                    <input type="text" name="action_url" id="actionUrlInput" class="form-control wartil-input"
                                        value="{{ old('action_url') }}" maxlength="255"
                                        placeholder="مثال: wartil://packages أو https://wartil.com">
                                </div>
                            </div>

                            {{-- Step 4: Rich Push Image (URL or File Upload) --}}
                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <label for="imageUrlInput" class="wartil-label">
                                        <span>5. رابط صورة الإشعار (Rich Push - اختياري)</span>
                                    </label>
                                    <input type="url" name="image_url" id="imageUrlInput" class="form-control wartil-input"
                                        value="{{ old('image_url') }}" maxlength="500"
                                        placeholder="https://wartil.com/images/promo.jpg">
                                </div>
                                <div class="col-md-6">
                                    <label for="imageFileInput" class="wartil-label">
                                        <span>أو رفع صورة من جهازك (حتى 2MB)</span>
                                    </label>
                                    <div class="d-flex gap-2 align-items-center">
                                        <input type="file" name="image" id="imageFileInput" class="form-control wartil-input" accept="image/png,image/jpeg,image/webp">
                                        <button type="button" id="clearImageBtn" class="btn btn-outline-secondary btn-sm d-none" title="مسح الصورة" style="border-radius:10px;padding:10px 12px;">
                                            <i class="fa-solid fa-xmark"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <button type="submit" class="btn-broadcast-submit" id="submitBroadcastBtn">
                                <i class="fa-solid fa-paper-plane" id="submitBtnIcon"></i>
                                <span id="submitBtnText">إرسال الإشعار الموحّد الآن</span>
                                <span class="spinner-border spinner-border-sm d-none" id="submitBtnSpinner" role="status" aria-hidden="true"></span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Live Mobile Push Notification Preview --}}
            <div class="col-lg-5">
                <div class="preview-stage">
                    <div class="exec-card">
                        <div class="exec-card-header">
                            <h3 class="exec-card-title">
                                <i class="fa-solid fa-mobile-screen text-success"></i>
                                معاينة حية على شاشة الهاتف
                            </h3>
                            <span class="badge rounded-pill" style="background:#fefce8;color:#92400e;border:1px solid #fde68a;">Live Preview</span>
                        </div>
                        <div class="exec-card-body">
                            <div class="phone-frame">
                                <div class="phone-status-bar">
                                    <span>5G <i class="fa-solid fa-wifi ms-1"></i></span>
                                    <span><i class="fa-solid fa-battery-three-quarters"></i> 92%</span>
                                </div>
                                <div class="phone-clock">
                                    <div class="phone-clock-time" id="previewClock">09:41</div>
                                    <div class="phone-clock-date">معاينة شاشة القفل — ورتّل</div>
                                </div>

                                <div class="push-banner-card">
                                    <div class="push-banner-head">
                                        <div class="push-app-identity">
                                            <img src="{{ asset('images/mainlogo.png') }}" alt="Wartil" class="push-app-logo">
                                            <span class="push-app-name">ورتّل • الآن</span>
                                        </div>
                                        <span class="push-channel-badge" id="previewChannelBadge">إشعارات عامة</span>
                                    </div>
                                    <div class="push-preview-title" id="previewTitle">عنوان الإشعار سيظهر هنا...</div>
                                    <p class="push-preview-body" id="previewBody">اكتب نص الرسالة لترى كيف سيظهر للمستخدمين على أجهزتهم الفورية وداخل صندوق الإشعارات.</p>
                                    <div class="push-preview-image-wrap" id="previewImageWrap">
                                        <img src="" alt="Rich Push Preview" id="previewImageTag">
                                    </div>
                                </div>

                                <div class="preview-meta-chips">
                                    <span class="preview-chip">
                                        <i class="fa-solid fa-bullseye" style="color: var(--wartil-gold);"></i>
                                        <span id="previewAudienceChip">الجمهور: الكل</span>
                                    </span>
                                    <span class="preview-chip d-none" id="previewActionChipWrap">
                                        <i class="fa-solid fa-link" style="color: #5eead4;"></i>
                                        <span id="previewActionChip"></span>
                                    </span>
                                </div>
                            </div>

                            <div class="mt-3 p-3 rounded-3" style="background:#f8fafc;border:1px solid #e2e8f0;font-size:0.82rem;color:#475569;">
                                <div class="fw-bold text-dark mb-1"><i class="fa-solid fa-circle-info text-teal me-1"></i> ملاحظات الإرسال:</div>
                                <ul class="mb-0 ps-3">
                                    <li>يُحفظ الإشعار تلقائياً في صندوق <strong>إشعارات التطبيق (In-App)</strong> لجميع المستهدفين.</li>
                                    <li>يُرسل الإشعار الفوري عبر <strong>FCM HTTP v1</strong> لكل الأجهزة النشطة، مع تنظيف التوكنات المنتهية تلقائياً.</li>
                                    <li>تُوثّق كل حملة بث جماعي تلقائياً في <strong>سجل التدقيق التنفيذي</strong>.</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endcanPerm

        {{-- Tabbed Admin Inbox & Sent Notification Delivery History --}}
        @php
            $currentTab = $activeTab ?? 'inbox';
            $inboxFilterValues = $inboxFilters ?? ['status' => 'all', 'type' => 'all', 'search' => '', 'from' => '', 'to' => ''];
            $historyFilterValues = $historyFilters ?? ['type' => 'all', 'channel' => 'all', 'status' => 'all', 'search' => '', 'from' => '', 'to' => ''];
            $typesList = $typeCatalog ?? [];
            $channelsList = $allFilterChannels ?? ($channels ?? []);
        @endphp

        <div class="exec-card" id="notificationsTabsCard">
            {{-- Tab Navigation --}}
            <div class="notif-nav-tabs" role="tablist">
                <button type="button"
                    class="notif-tab-btn {{ $currentTab === 'inbox' ? 'active' : '' }}"
                    id="tabBtnInbox"
                    data-bs-toggle="tab"
                    data-bs-target="#tabPaneInbox"
                    role="tab"
                    aria-controls="tabPaneInbox"
                    aria-selected="{{ $currentTab === 'inbox' ? 'true' : 'false' }}">
                    <i class="fa-solid fa-inbox text-success"></i>
                    <span>إشعاراتي / الوارد</span>
                    @if(($stats['unread_admin_count'] ?? 0) > 0)
                        <span class="badge bg-danger rounded-pill">{{ $stats['unread_admin_count'] }}</span>
                    @endif
                </button>

                <button type="button"
                    class="notif-tab-btn {{ $currentTab === 'history' ? 'active' : '' }}"
                    id="tabBtnHistory"
                    data-bs-toggle="tab"
                    data-bs-target="#tabPaneHistory"
                    role="tab"
                    aria-controls="tabPaneHistory"
                    aria-selected="{{ $currentTab === 'history' ? 'true' : 'false' }}">
                    <i class="fa-solid fa-chart-bar text-success"></i>
                    <span>سجل الإشعارات المرسلة وتفاصيل الوصول</span>
                    <span class="badge bg-success-subtle text-success rounded-pill">{{ number_format($stats['total_campaigns'] ?? 0) }}</span>
                </button>
            </div>

            <div class="tab-content exec-card-body">
                {{-- TAB 1: ADMIN INBOX --}}
                <div class="tab-pane fade {{ $currentTab === 'inbox' ? 'show active' : '' }}" id="tabPaneInbox" role="tabpanel" aria-labelledby="tabBtnInbox">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                        <div>
                            <h5 class="fw-bold text-dark m-0">صندوق تنبيهات الإدارة</h5>
                            <small class="text-muted">إشعارات التسجيل والطلبات والسحوبات والتنبيهات الواردة لحسابك.</small>
                        </div>
                        @if(($stats['unread_admin_count'] ?? 0) > 0)
                            <form action="{{ route('admin.notifications.readAll') }}" method="POST" class="m-0">
                                @csrf
                                <button type="submit" class="btn-mark-all" onclick="this.innerHTML='<i class=\'fa-solid fa-spinner fa-spin\'></i> جاري التحديث...'; this.style.pointerEvents='none';">
                                    <i class="fa-solid fa-check-double text-success"></i> تحديد الكل كمقروء
                                </button>
                            </form>
                        @endif
                    </div>

                    {{-- Inbox Filter Bar --}}
                    <form action="{{ route('admin.notifications.index') }}" method="GET" class="filter-bar-box" id="inboxFilterForm">
                        <input type="hidden" name="tab" value="inbox">
                        <div class="row g-2 align-items-end">
                            <div class="col-12 col-md-3">
                                <label class="form-label small fw-bold text-muted mb-1">بحث في العنوان أو النص</label>
                                <input type="text" name="inbox_search" class="form-control" value="{{ $inboxFilterValues['search'] }}" placeholder="ابحث بكلمة مفتاحية...">
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label small fw-bold text-muted mb-1">الحالة</label>
                                <select name="inbox_status" class="form-select">
                                    <option value="all" {{ $inboxFilterValues['status'] === 'all' ? 'selected' : '' }}>الكل</option>
                                    <option value="unread" {{ $inboxFilterValues['status'] === 'unread' ? 'selected' : '' }}>غير مقروء</option>
                                    <option value="read" {{ $inboxFilterValues['status'] === 'read' ? 'selected' : '' }}>مقروء</option>
                                </select>
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label small fw-bold text-muted mb-1">النوع</label>
                                <select name="inbox_type" class="form-select">
                                    <option value="all">جميع الأنواع</option>
                                    @foreach($typesList as $tKey => $tMeta)
                                        <option value="{{ $tKey }}" {{ $inboxFilterValues['type'] === $tKey ? 'selected' : '' }}>
                                            {{ $tMeta['label'] }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label small fw-bold text-muted mb-1">من تاريخ</label>
                                <input type="date" name="inbox_from" class="form-control" value="{{ $inboxFilterValues['from'] }}">
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label small fw-bold text-muted mb-1">إلى تاريخ</label>
                                <input type="date" name="inbox_to" class="form-control" value="{{ $inboxFilterValues['to'] }}">
                            </div>
                            <div class="col-12 col-md-1 d-flex gap-1">
                                <button type="submit" class="btn btn-success btn-sm w-100 fw-bold" style="border-radius:10px;padding:7px 10px;" title="تصفية">
                                    <i class="fa-solid fa-filter"></i>
                                </button>
                                <a href="{{ route('admin.notifications.index', ['tab' => 'inbox']) }}" class="btn btn-outline-secondary btn-sm fw-bold" style="border-radius:10px;padding:7px 10px;" title="إعادة ضبط">
                                    <i class="fa-solid fa-rotate-left"></i>
                                </a>
                            </div>
                        </div>
                    </form>

                    <div id="notificationsWrapper">
                        @forelse($notifications as $notification)
                            @php
                                $data = is_array($notification->data) ? $notification->data : [];
                                $type = $data['type'] ?? 'default';
                                $isUnread = is_null($notification->read_at);

                                $icons = [
                                    'new_student' => ['icon' => 'fa-user-graduate', 'class' => 'icon-student'],
                                    'new_order' => ['icon' => 'fa-sack-dollar', 'class' => 'icon-order'],
                                    'new_withdrawal' => ['icon' => 'fa-money-bill-transfer', 'class' => 'icon-withdrawal'],
                                    'withdrawal_cancelled' => ['icon' => 'fa-ban', 'class' => 'icon-cancel'],
                                    'new_teacher_application' => ['icon' => 'fa-chalkboard-user', 'class' => 'icon-teacher'],
                                    'admin_broadcast' => ['icon' => 'fa-bullhorn', 'class' => 'icon-broadcast'],
                                ];
                                $iconData = $icons[$type] ?? ['icon' => 'fa-bell', 'class' => 'bg-light text-secondary'];
                                $typeMeta = $typesList[$type] ?? ['label' => 'تنبيه نظام', 'badge_class' => 'bg-secondary-subtle text-secondary'];
                            @endphp

                            <div class="inbox-card {{ $isUnread ? 'is-unread' : '' }}">
                                @if($isUnread) <span class="unread-dot"></span> @endif

                                <div class="notif-icon-wrap {{ $iconData['class'] }}">
                                    <i class="fa-solid {{ $iconData['icon'] }}"></i>
                                </div>

                                <div class="flex-grow-1">
                                    <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                        <h4 class="inbox-title m-0">{{ $data['title'] ?? 'تنبيه نظام' }}</h4>
                                        <span class="badge rounded-pill {{ $typeMeta['badge_class'] }}" style="font-size: 0.7rem;">
                                            {{ $typeMeta['label'] }}
                                        </span>
                                    </div>
                                    <p class="inbox-msg">{{ $data['body'] ?? ($data['message'] ?? '') }}</p>

                                    <div class="inbox-footer flex-wrap gap-2">
                                        <span>
                                            <i class="fa-regular fa-clock me-1"></i>
                                            {{ $notification->created_at ? $notification->created_at->diffForHumans() : '' }}
                                            <span class="ms-1 text-muted">({{ $notification->created_at ? $notification->created_at->format('Y-m-d h:i A') : '' }})</span>
                                        </span>

                                        <div class="d-flex align-items-center gap-3">
                                            @if($isUnread)
                                                <form action="{{ route('admin.notifications.read', $notification->id) }}" method="POST" class="m-0">
                                                    @csrf
                                                    <button type="submit" class="btn-mark-single" onclick="this.innerHTML='<i class=\'fa-solid fa-spinner fa-spin\'></i>'; this.style.pointerEvents='none';">
                                                        تحديد كمقروء <i class="fa-solid fa-check ms-1"></i>
                                                    </button>
                                                </form>
                                            @else
                                                <span class="text-success fw-bold"><i class="fa-solid fa-check-double me-1"></i> مقروء</span>
                                            @endif

                                            <form action="{{ route('admin.notifications.destroy', $notification->id) }}" method="POST" class="m-0" onsubmit="return confirm('هل تريد حذف هذا الإشعار من صندوقك؟');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn-delete-notif" title="حذف الإشعار">
                                                    <i class="fa-regular fa-trash-can me-1"></i> حذف
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="empty-inbox" id="emptyStateBox">
                                <i class="fa-regular fa-bell-slash fa-2x text-muted mb-2"></i>
                                <h5 class="fw-bold text-dark mb-1">لا توجد تنبيهات مطابقة حالياً</h5>
                                <p class="text-muted small mb-0">ستظهر هنا جميع تنبيهات التسجيل والطلبات والسحوبات فور حدوثها.</p>
                            </div>
                        @endforelse
                    </div>

                    @if($notifications->hasPages())
                        <div class="mt-4 d-flex justify-content-center">
                            {!! $notifications->links('pagination::bootstrap-5') !!}
                        </div>
                    @endif
                </div>

                {{-- TAB 2: SENT & SYSTEM NOTIFICATION HISTORY + DELIVERY ANALYTICS --}}
                <div class="tab-pane fade {{ $currentTab === 'history' ? 'show active' : '' }}" id="tabPaneHistory" role="tabpanel" aria-labelledby="tabBtnHistory">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                        <div>
                            <h5 class="fw-bold text-dark m-0">سجل الإشعارات المرسلة وتفاصيل الوصول</h5>
                            <small class="text-muted">تجميع ذكي لجميع الإشعارات الجماعية وإشعارات النظام مع نسب القراءة والمستلمين.</small>
                        </div>
                        <span class="badge bg-light text-dark border rounded-pill px-3 py-2 fw-bold">
                            إجمالي الحملات: {{ number_format($sentHistory->total()) }}
                        </span>
                    </div>

                    {{-- History Filter Bar --}}
                    <form action="{{ route('admin.notifications.index') }}" method="GET" class="filter-bar-box" id="historyFilterForm">
                        <input type="hidden" name="tab" value="history">
                        <div class="row g-2 align-items-end">
                            <div class="col-12 col-lg-3">
                                <label class="form-label small fw-bold text-muted mb-1">بحث في العنوان أو الرسالة</label>
                                <input type="text" name="history_search" class="form-control" value="{{ $historyFilterValues['search'] }}" placeholder="ابحث بعنوان أو محتوى الإشعار...">
                            </div>
                            <div class="col-6 col-md-3 col-lg-2">
                                <label class="form-label small fw-bold text-muted mb-1">النوع / التصنيف</label>
                                <select name="history_type" class="form-select">
                                    <option value="all">جميع الأنواع</option>
                                    @foreach($typesList as $tKey => $tMeta)
                                        <option value="{{ $tKey }}" {{ $historyFilterValues['type'] === $tKey ? 'selected' : '' }}>
                                            {{ $tMeta['label'] }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6 col-md-3 col-lg-2">
                                <label class="form-label small fw-bold text-muted mb-1">القناة</label>
                                <select name="history_channel" class="form-select">
                                    <option value="all">جميع القنوات</option>
                                    @foreach($channelsList as $cKey => $cLabel)
                                        <option value="{{ $cKey }}" {{ $historyFilterValues['channel'] === $cKey ? 'selected' : '' }}>
                                            {{ $cLabel }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6 col-md-2 col-lg-2">
                                <label class="form-label small fw-bold text-muted mb-1">حالة القراءة</label>
                                <select name="history_status" class="form-select">
                                    <option value="all" {{ $historyFilterValues['status'] === 'all' ? 'selected' : '' }}>الكل</option>
                                    <option value="has_unread" {{ $historyFilterValues['status'] === 'has_unread' ? 'selected' : '' }}>بها غير مقروء</option>
                                    <option value="all_read" {{ $historyFilterValues['status'] === 'all_read' ? 'selected' : '' }}>مقروءة بالكامل</option>
                                    <option value="unread_only" {{ $historyFilterValues['status'] === 'unread_only' ? 'selected' : '' }}>لم تُقرأ بعد</option>
                                </select>
                            </div>
                            <div class="col-6 col-md-2 col-lg-1">
                                <label class="form-label small fw-bold text-muted mb-1">من</label>
                                <input type="date" name="history_from" class="form-control px-2" value="{{ $historyFilterValues['from'] }}">
                            </div>
                            <div class="col-6 col-md-2 col-lg-1">
                                <label class="form-label small fw-bold text-muted mb-1">إلى</label>
                                <input type="date" name="history_to" class="form-control px-2" value="{{ $historyFilterValues['to'] }}">
                            </div>
                            <div class="col-6 col-md-12 col-lg-1 d-flex gap-1">
                                <button type="submit" class="btn btn-success btn-sm w-100 fw-bold" style="border-radius:10px;padding:7px 10px;" title="تصفية">
                                    <i class="fa-solid fa-filter"></i>
                                </button>
                                <a href="{{ route('admin.notifications.index', ['tab' => 'history']) }}" class="btn btn-outline-secondary btn-sm fw-bold" style="border-radius:10px;padding:7px 10px;" title="إعادة ضبط">
                                    <i class="fa-solid fa-rotate-left"></i>
                                </a>
                            </div>
                        </div>
                    </form>

                    @if($sentHistory->count() > 0)
                        <div class="table-responsive border rounded-4">
                            <table class="table table-hover align-middle mb-0 history-table">
                                <thead>
                                    <tr>
                                        <th>الإشعار والمحتوى</th>
                                        <th>النوع / التصنيف</th>
                                        <th>الوصول</th>
                                        <th>القراءة</th>
                                        <th>نسبة القراءة</th>
                                        <th>تاريخ الإرسال</th>
                                        <th class="text-center">التفاصيل</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($sentHistory as $item)
                                        <tr>
                                            <td style="max-width: 310px;">
                                                <div class="fw-bold text-dark text-truncate" title="{{ $item->title }}">{{ $item->title }}</div>
                                                <div class="text-muted small text-truncate" title="{{ $item->body }}">
                                                    {{ \Illuminate\Support\Str::limit($item->body, 78) }}
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge rounded-pill px-2 py-1 {{ $item->badge_class }}">
                                                    <i class="fa-solid {{ $item->icon }} me-1"></i>
                                                    {{ $item->type_label }}
                                                </span>
                                                <div class="small text-muted mt-1" style="font-size: 0.72rem;">
                                                    {{ $item->category_label }} • {{ $item->channel_label }}
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-light text-dark border rounded-pill px-3 py-1 fw-bold">
                                                    وصلت لـ {{ number_format($item->reached_count) }} مستخدم
                                                </span>
                                            </td>
                                            <td>
                                                <div class="d-flex flex-column gap-1" style="font-size: 0.78rem;">
                                                    <span class="text-success fw-bold">
                                                        <i class="fa-solid fa-check-double me-1"></i> قرأها {{ number_format($item->read_count) }}
                                                    </span>
                                                    <span class="text-muted">
                                                        <i class="fa-regular fa-envelope me-1"></i> غير مقروء {{ number_format($item->unread_count) }}
                                                    </span>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="fw-bold text-dark small mb-1">{{ number_format($item->read_rate, 1) }}%</div>
                                                <div class="read-rate-track">
                                                    <div class="read-rate-fill" style="width: {{ min(100, max(0, $item->read_rate)) }}%;"></div>
                                                </div>
                                            </td>
                                            <td class="text-muted small" style="white-space: nowrap;">
                                                <div class="fw-semibold text-dark">{{ $item->sent_at_formatted }}</div>
                                                <span style="font-size: 0.72rem;">{{ $item->sent_at_human }}</span>
                                            </td>
                                            <td class="text-center">
                                                <button type="button"
                                                    class="btn btn-sm btn-outline-success rounded-pill px-3 fw-bold js-open-details-modal"
                                                    data-details-url="{{ route('admin.notifications.history.details', $item->sample_id) }}">
                                                    <i class="fa-regular fa-eye me-1"></i> عرض التفاصيل
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        @if($sentHistory->hasPages())
                            <div class="mt-4 d-flex justify-content-center">
                                {!! $sentHistory->links('pagination::bootstrap-5') !!}
                            </div>
                        @endif
                    @else
                        <div class="empty-inbox">
                            <i class="fa-regular fa-folder-open fa-2x text-muted mb-2"></i>
                            <h5 class="fw-bold text-dark mb-1">لا توجد إشعارات مرسلة مطابقة للبحث</h5>
                            <p class="text-muted small mb-0">جرب تغيير الفلاتر أو أرسل أول بث جماعي ليظهر هنا مع تحليلات الوصول والقراءة.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<audio id="notifSound" src="https://assets.mixkit.co/active_storage/sfx/2869/2869-preview.mp3" preload="auto"></audio>
@endsection

@section('modals')
    {{-- Notification Delivery Details & Recipients Breakdown Modal --}}
    <div class="modal fade" id="notificationDetailsModal" tabindex="-1" aria-labelledby="notificationDetailsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">
                <div class="modal-header text-white border-0" style="background: linear-gradient(135deg, #1a4d2e 0%, #0d9488 100%); padding: 18px 24px;">
                    <div class="d-flex align-items-center gap-2">
                        <i class="fa-solid fa-chart-column fs-5"></i>
                        <h5 class="modal-title fw-bold m-0" id="notificationDetailsModalLabel">تفاصيل الإشعار والوصول</h5>
                    </div>
                    <button type="button" class="btn-close btn-close-white m-0" data-bs-dismiss="modal" aria-label="إغلاق"></button>
                </div>

                <div class="modal-body p-4">
                    <div id="detailsModalLoader" class="text-center py-5">
                        <div class="spinner-border text-success mb-2" role="status"></div>
                        <div class="text-muted small fw-bold">جاري تحميل تفاصيل الإشعار والمستلمين...</div>
                    </div>

                    <div id="detailsModalError" class="alert alert-danger rounded-3 d-none"></div>

                    <div id="detailsModalContent" class="d-none">
                        {{-- Full Title, Badges & Body --}}
                        <div class="bg-light border rounded-4 p-3 mb-3">
                            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                                <h5 class="fw-bold text-dark m-0" id="detTitle"></h5>
                                <div class="d-flex gap-2 flex-wrap">
                                    <span class="badge rounded-pill px-2 py-1" id="detTypeBadge"></span>
                                    <span class="badge bg-white text-dark border rounded-pill px-2 py-1" id="detChannelBadge"></span>
                                </div>
                            </div>
                            <p class="text-secondary mb-2" id="detBody" style="white-space: pre-line; line-height: 1.6;"></p>
                            <div id="detImageWrap" class="mb-2 d-none">
                                <img id="detImage" src="" alt="صورة الإشعار" class="img-fluid rounded-3 border" style="max-height: 200px; object-fit: cover;">
                            </div>
                            <div class="d-flex flex-wrap gap-3 small text-muted pt-2 border-top">
                                <span><i class="fa-regular fa-clock me-1"></i> <strong id="detSentAt"></strong></span>
                                <span id="detActionWrap" class="d-none"><i class="fa-solid fa-link me-1"></i> <code id="detActionUrl"></code></span>
                            </div>
                        </div>

                        {{-- Exact Delivery Stats --}}
                        <div class="details-kpi-grid mb-4">
                            <div class="details-kpi-pill">
                                <div class="details-kpi-num" id="detStatReached">0</div>
                                <div class="details-kpi-lbl">إجمالي الوصول</div>
                            </div>
                            <div class="details-kpi-pill">
                                <div class="details-kpi-num text-success" id="detStatRead">0</div>
                                <div class="details-kpi-lbl">قرأها</div>
                            </div>
                            <div class="details-kpi-pill">
                                <div class="details-kpi-num text-danger" id="detStatUnread">0</div>
                                <div class="details-kpi-lbl">غير مقروء</div>
                            </div>
                            <div class="details-kpi-pill">
                                <div class="details-kpi-num text-primary" id="detStatRate">0%</div>
                                <div class="details-kpi-lbl">نسبة القراءة</div>
                            </div>
                        </div>

                        {{-- Recipients Filter & Table --}}
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                            <h6 class="fw-bold text-dark m-0">
                                <i class="fa-solid fa-users text-success me-1"></i>
                                قائمة المستلمين وحالة القراءة
                            </h6>
                            <div class="btn-group btn-group-sm" role="group" id="detStatusFilterGroup">
                                <button type="button" class="btn btn-success js-det-status-btn active" data-status="all">الكل</button>
                                <button type="button" class="btn btn-outline-success js-det-status-btn" data-status="read">مقروء</button>
                                <button type="button" class="btn btn-outline-success js-det-status-btn" data-status="unread">غير مقروء</button>
                            </div>
                        </div>

                        <div class="table-responsive border rounded-3">
                            <table class="table table-sm table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>المستخدم</th>
                                        <th>الدور</th>
                                        <th>الحالة</th>
                                        <th>وقت القراءة</th>
                                    </tr>
                                </thead>
                                <tbody id="detRecipientsBody"></tbody>
                            </table>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mt-3" id="detPaginationBar">
                            <small class="text-muted" id="detPaginationInfo"></small>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" id="detPrevBtn" disabled>السابق</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" id="detNextBtn" disabled>التالي</button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-top bg-light">
                    <button type="button" class="btn btn-secondary btn-sm rounded-pill px-4 fw-bold" data-bs-dismiss="modal">إغلاق</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
<script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/laravel-echo@1.15.3/dist/echo.iife.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('broadcastForm');

    if (form) {
        const audienceRadios = form.querySelectorAll('input[name="audience"]');
        const countryBox = document.getElementById('countryPickerBox');
        const userBox = document.getElementById('specificUserPickerBox');
        const countrySelect = document.getElementById('country_id');
        const userSelect = document.getElementById('user_id');
        const userSearchFilter = document.getElementById('userSearchFilter');

        const titleInput = document.getElementById('notifTitleInput');
        const bodyInput = document.getElementById('notifBodyInput');
        const channelSelect = document.getElementById('channelSelect');
        const actionUrlInput = document.getElementById('actionUrlInput');
        const imageUrlInput = document.getElementById('imageUrlInput');
        const imageFileInput = document.getElementById('imageFileInput');
        const clearImageBtn = document.getElementById('clearImageBtn');

        const titleCounter = document.getElementById('titleCharCounter');
        const bodyCounter = document.getElementById('bodyCharCounter');

        const previewTitle = document.getElementById('previewTitle');
        const previewBody = document.getElementById('previewBody');
        const previewChannelBadge = document.getElementById('previewChannelBadge');
        const previewAudienceChip = document.getElementById('previewAudienceChip');
        const previewActionChipWrap = document.getElementById('previewActionChipWrap');
        const previewActionChip = document.getElementById('previewActionChip');
        const previewImageWrap = document.getElementById('previewImageWrap');
        const previewImageTag = document.getElementById('previewImageTag');

        const submitBtn = document.getElementById('submitBroadcastBtn');
        const submitBtnIcon = document.getElementById('submitBtnIcon');
        const submitBtnText = document.getElementById('submitBtnText');
        const submitBtnSpinner = document.getElementById('submitBtnSpinner');

        const summaryBanner = document.getElementById('deliverySummaryBanner');
        const summaryHeadline = document.getElementById('summaryHeadline');
        const sumUsersTargeted = document.getElementById('sumUsersTargeted');
        const sumTokensTargeted = document.getElementById('sumTokensTargeted');
        const sumPushSent = document.getElementById('sumPushSent');
        const sumPushFailed = document.getElementById('sumPushFailed');

        const audienceLabels = {
            all: 'الجمهور: الكل (طلاب ومعلمون)',
            students: 'الجمهور: الطلاب فقط',
            teachers: 'الجمهور: المعلمون فقط',
            country: 'الجمهور: حسب الدولة',
            specific_user: 'الجمهور: مستخدم محدد',
        };

        // Live clock inside phone preview
        const previewClock = document.getElementById('previewClock');
        if (previewClock) {
            const now = new Date();
            previewClock.textContent = now.toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' });
        }

        function syncAudienceUI() {
            const selected = form.querySelector('input[name="audience"]:checked')?.value || 'all';
            countryBox.classList.toggle('is-visible', selected === 'country');
            userBox.classList.toggle('is-visible', selected === 'specific_user');

            if (countrySelect) countrySelect.required = (selected === 'country');
            if (userSelect) userSelect.required = (selected === 'specific_user');

            let chipText = audienceLabels[selected] || audienceLabels.all;
            if (selected === 'country' && countrySelect && countrySelect.value) {
                chipText = 'الدولة: ' + countrySelect.options[countrySelect.selectedIndex].text.trim();
            } else if (selected === 'specific_user' && userSelect && userSelect.value) {
                chipText = 'مستخدم: ' + userSelect.options[userSelect.selectedIndex].text.split('(')[0].trim();
            }
            previewAudienceChip.textContent = chipText;
        }

        function syncTextPreview() {
            const tVal = titleInput.value.trim();
            const bVal = bodyInput.value.trim();

            titleCounter.textContent = `${titleInput.value.length} / 120`;
            titleCounter.classList.toggle('near-limit', titleInput.value.length >= 100);

            bodyCounter.textContent = `${bodyInput.value.length} / 500`;
            bodyCounter.classList.toggle('near-limit', bodyInput.value.length >= 430);

            previewTitle.textContent = tVal !== '' ? tVal : 'عنوان الإشعار سيظهر هنا...';
            previewBody.textContent = bVal !== '' ? bVal : 'اكتب نص الرسالة لترى كيف سيظهر للمستخدمين على أجهزتهم الفورية وداخل صندوق الإشعارات.';

            const selectedChannelText = channelSelect.options[channelSelect.selectedIndex]?.text || 'إشعارات عامة';
            previewChannelBadge.textContent = selectedChannelText.split('(')[0].trim();

            const actVal = actionUrlInput.value.trim();
            if (actVal !== '') {
                previewActionChip.textContent = actVal;
                previewActionChipWrap.classList.remove('d-none');
            } else {
                previewActionChipWrap.classList.add('d-none');
            }
        }

        function showPreviewImage(src) {
            if (src) {
                previewImageTag.src = src;
                previewImageWrap.classList.add('has-image');
                clearImageBtn.classList.remove('d-none');
            } else {
                previewImageTag.src = '';
                previewImageWrap.classList.remove('has-image');
                clearImageBtn.classList.add('d-none');
            }
        }

        audienceRadios.forEach((radio) => radio.addEventListener('change', syncAudienceUI));
        if (countrySelect) countrySelect.addEventListener('change', syncAudienceUI);
        if (userSelect) userSelect.addEventListener('change', syncAudienceUI);

        if (userSearchFilter && userSelect) {
            userSearchFilter.addEventListener('input', function () {
                const term = this.value.trim().toLowerCase();
                Array.from(userSelect.options).forEach((opt, idx) => {
                    if (idx === 0) return;
                    const hay = opt.dataset.search || opt.text.toLowerCase();
                    opt.hidden = term !== '' && !hay.includes(term);
                });
            });
        }

        titleInput.addEventListener('input', syncTextPreview);
        bodyInput.addEventListener('input', syncTextPreview);
        channelSelect.addEventListener('change', syncTextPreview);
        actionUrlInput.addEventListener('input', syncTextPreview);

        imageUrlInput.addEventListener('input', function () {
            const url = this.value.trim();
            if (url !== '' && /^https?:\/\//i.test(url)) {
                showPreviewImage(url);
            } else if (!imageFileInput.files.length) {
                showPreviewImage('');
            }
        });

        imageFileInput.addEventListener('change', function () {
            const file = this.files && this.files[0];
            if (!file) {
                showPreviewImage(imageUrlInput.value.trim());
                return;
            }
            const reader = new FileReader();
            reader.onload = (ev) => showPreviewImage(ev.target.result);
            reader.readAsDataURL(file);
        });

        clearImageBtn.addEventListener('click', function () {
            imageFileInput.value = '';
            imageUrlInput.value = '';
            showPreviewImage('');
        });

        // Initial sync
        syncAudienceUI();
        syncTextPreview();
        if (imageUrlInput.value.trim() !== '') {
            showPreviewImage(imageUrlInput.value.trim());
        }

        // AJAX Broadcast Submission with Live Delivery Summary
        form.addEventListener('submit', async function (e) {
            e.preventDefault();
            if (submitBtn.disabled) return;

            submitBtn.disabled = true;
            submitBtnIcon.classList.add('d-none');
            submitBtnSpinner.classList.remove('d-none');
            submitBtnText.textContent = 'جاري إرسال الإشعار الموحّد...';

            try {
                const formData = new FormData(form);
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || form.querySelector('input[name="_token"]')?.value;

                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrfToken || '',
                    },
                    body: formData,
                });

                const result = await response.json().catch(() => ({}));

                if (!response.ok || !result.status) {
                    const firstValidationError = result.errors ? Object.values(result.errors).flat()[0] : null;
                    const errMsg = firstValidationError || result.message || 'تعذر إرسال الإشعار. يرجى مراجعة البيانات.';
                    Swal.fire({ icon: 'error', title: 'تعذر الإرسال', text: errMsg, confirmButtonColor: '#1a4d2e' });
                    return;
                }

                const summary = result.summary || {};
                summaryHeadline.textContent = `تم الإرسال بنجاح إلى: ${summary.audience_label || 'الفئة المستهدفة'}`;
                sumUsersTargeted.textContent = summary.users_targeted ?? 0;
                sumTokensTargeted.textContent = summary.tokens_targeted ?? 0;
                sumPushSent.textContent = summary.push_sent ?? 0;
                sumPushFailed.textContent = summary.push_failed ?? 0;
                summaryBanner.classList.remove('d-none');
                summaryBanner.scrollIntoView({ behavior: 'smooth', block: 'nearest' });

                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: 'تم الإرسال بنجاح',
                    text: result.message || 'تم بث الإشعار بنجاح.',
                    showConfirmButton: false,
                    timer: 4500,
                });

                // Reset text & image inputs cleanly while preserving delivery summary
                titleInput.value = '';
                bodyInput.value = '';
                actionUrlInput.value = '';
                imageUrlInput.value = '';
                imageFileInput.value = '';
                showPreviewImage('');
                syncTextPreview();
            } catch (err) {
                Swal.fire({ icon: 'error', title: 'خطأ في الاتصال', text: 'تعذر الاتصال بالسيرفر، يرجى المحاولة مرة أخرى.', confirmButtonColor: '#1a4d2e' });
            } finally {
                submitBtn.disabled = false;
                submitBtnIcon.classList.remove('d-none');
                submitBtnSpinner.classList.add('d-none');
                submitBtnText.textContent = 'إرسال الإشعار الموحّد الآن';
            }
        });
    }

    // Real-time Admin Inbox via Pusher/Echo (safe config-based check)
    const pusherKey = @json(config('broadcasting.connections.pusher.key'));
    const pusherCluster = @json(config('broadcasting.connections.pusher.options.cluster'));
    if (pusherKey && typeof Echo !== 'undefined') {
        try {
            window.Echo = new Echo({
                broadcaster: 'pusher',
                key: pusherKey,
                cluster: pusherCluster || 'mt1',
                forceTLS: true,
                authEndpoint: '/broadcasting/auth',
                auth: { headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '' } }
            });

            const adminId = {{ (int) auth()->id() }};
            const alertSound = document.getElementById('notifSound');

            window.Echo.private(`admin.${adminId}`)
                .listen('.NewStudent', (e) => renderNewNotification('طالب جديد 🎉', `سجل الطالب ${e.student?.student_name || ''} للتو.`, 'fa-user-graduate', 'icon-student'))
                .listen('.NewOrder', (e) => renderNewNotification('عملية شراء 💰', `قام الطالب ${e.order?.student_name || ''} بشراء باقة.`, 'fa-sack-dollar', 'icon-order'))
                .listen('.NewTeacherApplication', (e) => renderNewNotification('طلب انضمام معلم 📝', `قدم ${e.application?.full_name || ''} طلب جديد.`, 'fa-chalkboard-user', 'icon-teacher'));

            function renderNewNotification(title, message, icon, colorClass) {
                if (alertSound) alertSound.play().catch(() => {});
                Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: title, text: message, showConfirmButton: false, timer: 4000 });
                const emptyBox = document.getElementById('emptyStateBox');
                if (emptyBox) emptyBox.style.display = 'none';

                const wrapper = document.getElementById('notificationsWrapper');
                if (!wrapper) return;
                const card = document.createElement('div');
                card.className = 'inbox-card is-unread';
                card.innerHTML = `
                    <span class="unread-dot"></span>
                    <div class="notif-icon-wrap ${colorClass}"><i class="fa-solid ${icon}"></i></div>
                    <div class="flex-grow-1">
                        <h4 class="inbox-title"></h4>
                        <p class="inbox-msg"></p>
                        <div class="inbox-footer"><span class="text-primary fw-bold"><i class="fa-solid fa-bolt me-1"></i> الآن</span></div>
                    </div>`;
                card.querySelector('.inbox-title').textContent = title;
                card.querySelector('.inbox-msg').textContent = message;
                wrapper.prepend(card);
            }
        } catch (e) {
            console.warn('Echo initialization skipped:', e);
        }
    }

    // --- Delivery Analytics Details Modal (Safe DOM Rendering, Zero N+1 AJAX) ---
    const detailsModalEl = document.getElementById('notificationDetailsModal');
    if (detailsModalEl) {
        let activeDetailsUrl = null;
        let activeStatus = 'all';
        let activePage = 1;

        const loaderEl = document.getElementById('detailsModalLoader');
        const errorEl = document.getElementById('detailsModalError');
        const contentEl = document.getElementById('detailsModalContent');
        const tbodyEl = document.getElementById('detRecipientsBody');
        const prevBtn = document.getElementById('detPrevBtn');
        const nextBtn = document.getElementById('detNextBtn');
        const pageInfoEl = document.getElementById('detPaginationInfo');

        async function loadDetails(url, status = 'all', page = 1) {
            activeDetailsUrl = url;
            activeStatus = status;
            activePage = page;

            loaderEl.classList.remove('d-none');
            errorEl.classList.add('d-none');
            contentEl.classList.add('d-none');

            try {
                const separator = url.includes('?') ? '&' : '?';
                const res = await fetch(`${url}${separator}status=${encodeURIComponent(status)}&page=${encodeURIComponent(page)}`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                });
                const json = await res.json().catch(() => ({}));
                if (!res.ok || !json.status || !json.data) {
                    throw new Error(json.message || 'تعذر تحميل تفاصيل الإشعار.');
                }

                const d = json.data;
                document.getElementById('detTitle').textContent = d.title || '';
                document.getElementById('detBody').textContent = d.body || '';
                document.getElementById('detSentAt').textContent = `${d.sent_at || ''} (${d.sent_at_human || ''})`;

                const typeBadge = document.getElementById('detTypeBadge');
                typeBadge.textContent = d.type_label || d.type || '';
                typeBadge.className = `badge rounded-pill px-2 py-1 ${d.badge_class || 'bg-secondary-subtle text-secondary'}`;

                document.getElementById('detChannelBadge').textContent = `القناة: ${d.channel_label || d.channel_id || ''}`;

                const imgWrap = document.getElementById('detImageWrap');
                const imgEl = document.getElementById('detImage');
                if (d.image_url) {
                    imgEl.src = d.image_url;
                    imgWrap.classList.remove('d-none');
                } else {
                    imgEl.src = '';
                    imgWrap.classList.add('d-none');
                }

                const actWrap = document.getElementById('detActionWrap');
                const actCode = document.getElementById('detActionUrl');
                if (d.action_url) {
                    actCode.textContent = d.action_url;
                    actWrap.classList.remove('d-none');
                } else {
                    actWrap.classList.add('d-none');
                }

                const st = d.stats || {};
                document.getElementById('detStatReached').textContent = Number(st.reached_count || 0).toLocaleString();
                document.getElementById('detStatRead').textContent = Number(st.read_count || 0).toLocaleString();
                document.getElementById('detStatUnread').textContent = Number(st.unread_count || 0).toLocaleString();
                document.getElementById('detStatRate').textContent = `${Number(st.read_rate || 0).toFixed(1)}%`;

                // Render recipients safely via DOM APIs (XSS-safe)
                tbodyEl.innerHTML = '';
                const recipients = Array.isArray(d.recipients) ? d.recipients : [];
                if (recipients.length === 0) {
                    const tr = document.createElement('tr');
                    const td = document.createElement('td');
                    td.colSpan = 4;
                    td.className = 'text-center text-muted py-4 small';
                    td.textContent = 'لا يوجد مستلمون مطابقون لهذا الفلتر.';
                    tr.appendChild(td);
                    tbodyEl.appendChild(tr);
                } else {
                    recipients.forEach((r) => {
                        const tr = document.createElement('tr');

                        const tdUser = document.createElement('td');
                        const nameDiv = document.createElement('div');
                        nameDiv.className = 'fw-bold text-dark small';
                        nameDiv.textContent = r.name || '';
                        const emailDiv = document.createElement('div');
                        emailDiv.className = 'text-muted';
                        emailDiv.style.fontSize = '0.74rem';
                        emailDiv.textContent = r.email || '';
                        tdUser.appendChild(nameDiv);
                        tdUser.appendChild(emailDiv);

                        const tdRole = document.createElement('td');
                        const roleSpan = document.createElement('span');
                        roleSpan.className = 'badge bg-light text-dark border rounded-pill';
                        roleSpan.textContent = r.role_label || r.role || '';
                        tdRole.appendChild(roleSpan);

                        const tdStatus = document.createElement('td');
                        const statusSpan = document.createElement('span');
                        statusSpan.className = r.is_read
                            ? 'badge bg-success-subtle text-success rounded-pill px-2'
                            : 'badge bg-danger-subtle text-danger rounded-pill px-2';
                        statusSpan.textContent = r.status_label || '';
                        tdStatus.appendChild(statusSpan);

                        const tdReadAt = document.createElement('td');
                        tdReadAt.className = 'small text-muted';
                        tdReadAt.textContent = r.read_at ? r.read_at : '—';

                        tr.appendChild(tdUser);
                        tr.appendChild(tdRole);
                        tr.appendChild(tdStatus);
                        tr.appendChild(tdReadAt);
                        tbodyEl.appendChild(tr);
                    });
                }

                const pg = d.pagination || { total: recipients.length, current_page: 1, last_page: 1 };
                pageInfoEl.textContent = `صفحة ${pg.current_page} من ${pg.last_page} (الإجمالي: ${Number(pg.total).toLocaleString()})`;
                prevBtn.disabled = pg.current_page <= 1;
                nextBtn.disabled = pg.current_page >= pg.last_page;

                document.querySelectorAll('.js-det-status-btn').forEach((btn) => {
                    const isActive = btn.dataset.status === activeStatus;
                    btn.classList.toggle('btn-success', isActive);
                    btn.classList.toggle('btn-outline-success', !isActive);
                    btn.classList.toggle('active', isActive);
                });

                loaderEl.classList.add('d-none');
                contentEl.classList.remove('d-none');
            } catch (err) {
                loaderEl.classList.add('d-none');
                errorEl.textContent = err.message || 'حدث خطأ أثناء تحميل التفاصيل.';
                errorEl.classList.remove('d-none');
            }
        }

        document.querySelectorAll('.js-open-details-modal').forEach((btn) => {
            btn.addEventListener('click', () => {
                const url = btn.dataset.detailsUrl;
                if (!url) return;
                const modal = bootstrap.Modal.getOrCreateInstance(detailsModalEl);
                modal.show();
                loadDetails(url, 'all', 1);
            });
        });

        document.querySelectorAll('.js-det-status-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (!activeDetailsUrl) return;
                loadDetails(activeDetailsUrl, btn.dataset.status || 'all', 1);
            });
        });

        prevBtn?.addEventListener('click', () => {
            if (activeDetailsUrl && activePage > 1) {
                loadDetails(activeDetailsUrl, activeStatus, activePage - 1);
            }
        });

        nextBtn?.addEventListener('click', () => {
            if (activeDetailsUrl) {
                loadDetails(activeDetailsUrl, activeStatus, activePage + 1);
            }
        });
    }
});
</script>
@endsection
