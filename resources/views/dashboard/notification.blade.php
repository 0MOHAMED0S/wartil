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

        {{-- KPI Cards --}}
        <div class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-icon kpi-icon-emerald"><i class="fa-solid fa-user-graduate"></i></div>
                <div>
                    <div class="kpi-value">{{ number_format($stats['total_students'] ?? 0) }}</div>
                    <div class="kpi-label">الطلاب النشطون</div>
                </div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon kpi-icon-teal"><i class="fa-solid fa-chalkboard-user"></i></div>
                <div>
                    <div class="kpi-value">{{ number_format($stats['total_teachers'] ?? 0) }}</div>
                    <div class="kpi-label">المعلمون النشطون</div>
                </div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon kpi-icon-gold"><i class="fa-solid fa-mobile-screen-button"></i></div>
                <div>
                    <div class="kpi-value">{{ number_format($stats['active_tokens'] ?? 0) }}</div>
                    <div class="kpi-label">الأجهزة المسجّلة (FCM)</div>
                </div>
            </div>
            <div class="kpi-card">
                <div class="kpi-icon kpi-icon-indigo"><i class="fa-solid fa-envelope-open-text"></i></div>
                <div>
                    <div class="kpi-value">{{ number_format($stats['unread_admin_count'] ?? 0) }}</div>
                    <div class="kpi-label">تنبيهات الإدارة غير المقروءة</div>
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

        {{-- Admin Inbox Section --}}
        <div class="exec-card">
            <div class="exec-card-header">
                <h3 class="exec-card-title">
                    <i class="fa-solid fa-inbox text-success"></i>
                    صندوق تنبيهات الإدارة
                </h3>
                @if(auth()->user()->unreadNotifications->count() > 0)
                    <form action="{{ route('admin.notifications.readAll') }}" method="POST" class="m-0">
                        @csrf
                        <button type="submit" class="btn-mark-all" onclick="this.innerHTML='<i class=\'fa-solid fa-spinner fa-spin\'></i> جاري التحديث...'; this.style.pointerEvents='none';">
                            <i class="fa-solid fa-check-double text-success"></i> تحديد الكل كمقروء
                        </button>
                    </form>
                @endif
            </div>

            <div class="exec-card-body">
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
                        @endphp

                        <div class="inbox-card {{ $isUnread ? 'is-unread' : '' }}">
                            @if($isUnread) <span class="unread-dot"></span> @endif

                            <div class="notif-icon-wrap {{ $iconData['class'] }}">
                                <i class="fa-solid {{ $iconData['icon'] }}"></i>
                            </div>

                            <div class="flex-grow-1">
                                <h4 class="inbox-title">{{ $data['title'] ?? 'تنبيه نظام' }}</h4>
                                <p class="inbox-msg">{{ $data['body'] ?? ($data['message'] ?? '') }}</p>

                                <div class="inbox-footer">
                                    <span><i class="fa-regular fa-clock me-1"></i> {{ $notification->created_at->diffForHumans() }}</span>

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
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="empty-inbox" id="emptyStateBox">
                            <i class="fa-regular fa-bell-slash fa-2x text-muted mb-2"></i>
                            <h5 class="fw-bold text-dark mb-1">لا توجد تنبيهات إدارية حالياً</h5>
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
        </div>
    </div>
</div>

<audio id="notifSound" src="https://assets.mixkit.co/active_storage/sfx/2869/2869-preview.mp3" preload="auto"></audio>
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
});
</script>
@endsection
